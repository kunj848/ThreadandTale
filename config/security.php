<?php
// ==============================================================================
// Thread & Tale — Central Security & Session Kernel
// Hardens Cookies, CSRF, CORS, CSP, NoSQL Injection, XSS, Rate Limiting & RBAC
// ==============================================================================

if (!defined('TT_SECURITY_LOADED')) {
    define('TT_SECURITY_LOADED', true);

    // 1. Secure Session Initialization
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        $cfVisitor = isset($_SERVER['HTTP_CF_VISITOR']) ? json_decode((string)$_SERVER['HTTP_CF_VISITOR'], true) : null;
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
            || (isset($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_SSL']) === 'on')
            || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
            || (!empty($cfVisitor['scheme']) && $cfVisitor['scheme'] === 'https');

        @ini_set('session.use_only_cookies', '1');
        @ini_set('session.use_strict_mode', '1');
        @ini_set('session.cookie_httponly', '1');
        @ini_set('session.cookie_samesite', 'Lax');
        if ($isHttps) {
            @ini_set('session.cookie_secure', '1');
        }

        // 2-hour session lifetime
        @session_set_cookie_params([
            'lifetime' => 7200,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);

        @session_start();

        // Regenerate session ID periodically to prevent fixation
        if (!isset($_SESSION['tt_created_at'])) {
            $_SESSION['tt_created_at'] = time();
        } elseif (time() - $_SESSION['tt_created_at'] > 1800) {
            @session_regenerate_id(true);
            $_SESSION['tt_created_at'] = time();
        }

        // Idle timeout (120 minutes)
        if (isset($_SESSION['tt_last_activity']) && (time() - $_SESSION['tt_last_activity'] > 7200)) {
            session_unset();
            session_destroy();
            @session_start();
        }
        $_SESSION['tt_last_activity'] = time();
    }

    // 2. Unified Strict HTTP Security Headers & Content Security Policy
    function tt_send_security_headers() {
        if (headers_sent()) {
            return;
        }

        header("X-Content-Type-Options: nosniff");
        header("X-Frame-Options: SAMEORIGIN");
        header("X-XSS-Protection: 1; mode=block");
        header("Referrer-Policy: strict-origin-when-cross-origin");
        header("Permissions-Policy: camera=(), microphone=(), geolocation=(), interest-cohort=(), browsing-topics=()");
        header("Cross-Origin-Opener-Policy: same-origin-allow-popups");

        // Strict HTTPS-only external origins (no http: wildcard, no unsafe-eval, object-src 'none')
        $csp = implode('; ', [
            "default-src 'self'",
            "base-uri 'self'",
            "object-src 'none'",
            "frame-ancestors 'self'",
            "form-action 'self' https://accounts.google.com",
            "script-src 'self' 'unsafe-inline' https://cdnjs.cloudflare.com https://cdn.jsdelivr.net https://accounts.google.com https://challenges.cloudflare.com",
            "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com https://cdn.jsdelivr.net https://accounts.google.com",
            "font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com data:",
            "img-src 'self' https://ik.imagekit.io https://res.cloudinary.com https://lh3.googleusercontent.com https://*.tile.openstreetmap.org https: data: blob:",
            "connect-src 'self' https://accounts.google.com https://oauth2.googleapis.com https://www.googleapis.com https://challenges.cloudflare.com https://api.postalpincode.in ws://localhost:5000 wss://localhost:5000",
            "frame-src 'self' https://accounts.google.com https://challenges.cloudflare.com"
        ]);
        header("Content-Security-Policy: " . $csp);

        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https');
        if ($isHttps) {
            header("Strict-Transport-Security: max-age=31536000; includeSubDomains; preload");
        }
    }

    tt_send_security_headers();

    // 3. Strict CORS Allowlist Engine (Replaces Access-Control-Allow-Origin: * / Reflected Credentials)
    function tt_apply_cors(array $methods = ['GET', 'POST', 'OPTIONS'], array $extraHeaders = []) {
        if (headers_sent()) {
            return;
        }
        $origin = trim((string)($_SERVER['HTTP_ORIGIN'] ?? ''));
        if ($origin !== '') {
            $allowed = [];
            $host = (string)($_SERVER['HTTP_HOST'] ?? '');
            if ($host !== '') {
                $allowed[] = 'https://' . $host;
                $allowed[] = 'http://' . $host;
            }
            $appUrl = function_exists('env') ? trim((string)env('APP_URL', '')) : '';
            if ($appUrl !== '') {
                $parsed = parse_url($appUrl);
                if (!empty($parsed['scheme']) && !empty($parsed['host'])) {
                    $allowed[] = $parsed['scheme'] . '://' . $parsed['host'] . (!empty($parsed['port']) ? ':' . $parsed['port'] : '');
                }
            }
            $extra = function_exists('env') ? trim((string)env('CORS_ALLOWED_ORIGINS', '')) : '';
            if ($extra !== '') {
                foreach (explode(',', $extra) as $item) {
                    $item = rtrim(trim($item), '/');
                    if ($item !== '') {
                        $allowed[] = $item;
                    }
                }
            }
            $isLocalDev = (bool)preg_match('#^https?://(localhost|127\.0\.0\.1)(:\d+)?$#i', $origin);
            $normOrigin = rtrim($origin, '/');
            if ($isLocalDev || in_array($normOrigin, $allowed, true)) {
                header("Access-Control-Allow-Origin: {$normOrigin}");
                header('Vary: Origin');
                header('Access-Control-Allow-Credentials: true');
            }
        }
        $baseHeaders = ['Content-Type', 'Authorization', 'X-Requested-With', 'X-CSRF-Token', 'X-API-Key'];
        $mergedHeaders = array_unique(array_merge($baseHeaders, $extraHeaders));
        header('Access-Control-Allow-Methods: ' . implode(', ', $methods));
        header('Access-Control-Allow-Headers: ' . implode(', ', $mergedHeaders));
    }

    // 4. Central CSRF Protection Engine (POST, PUT, PATCH, DELETE)
    function tt_csrf_token() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    function tt_csrf_field() {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(tt_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    function tt_verify_csrf(array $parsedBody = []) {
        $method = strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? 'GET'));
        if (in_array($method, ['POST', 'PUT', 'PATCH', 'DELETE'], true)) {
            $submittedToken = (string)($_POST['csrf_token']
                ?? $parsedBody['csrf_token']
                ?? $_SERVER['HTTP_X_CSRF_TOKEN']
                ?? '');
            $sessionToken = (string)($_SESSION['csrf_token'] ?? '');

            if ($submittedToken === '' || $sessionToken === '' || !hash_equals($sessionToken, $submittedToken)) {
                tt_log_security_event('CSRF_VALIDATION_FAILED', 'WARNING', ['method' => $method, 'uri' => $_SERVER['REQUEST_URI'] ?? '']);
                http_response_code(403);
                header('Content-Type: application/json; charset=UTF-8');
                echo json_encode([
                    'success' => false,
                    'error' => 'Security Error: Invalid or expired CSRF token. Please refresh and try again.'
                ]);
                exit;
            }
        }
    }

    // 5. Request Body Size Limit & Safe JSON Reader
    function tt_read_json_body(int $maxBytes = 1048576): array {
        $contentLength = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
        if ($contentLength > $maxBytes) {
            tt_log_security_event('PAYLOAD_TOO_LARGE', 'WARNING', ['bytes' => $contentLength]);
            http_response_code(413);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['success' => false, 'message' => 'Request payload exceeds maximum allowed size.']);
            exit;
        }
        $raw = (string)file_get_contents('php://input', false, null, 0, $maxBytes + 1);
        if (strlen($raw) > $maxBytes) {
            http_response_code(413);
            header('Content-Type: application/json; charset=UTF-8');
            echo json_encode(['success' => false, 'message' => 'Request payload exceeds maximum allowed size.']);
            exit;
        }
        if (trim($raw) === '') {
            return [];
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return [];
        }
        return $decoded;
    }

    // 6. Central Admin Session OR API Key Gate for REST Endpoints
    function tt_require_admin_or_api_key(?string $permission = null, bool $requireCsrfForSession = true, array $parsedBody = []): void {
        $hasAdminSession = !empty($_SESSION['admin_logged_in']) && !empty($_SESSION['admin_id']);
        $role = strtolower((string)($_SESSION['admin_role'] ?? ''));

        if ($hasAdminSession && in_array($role, ['admin', 'super_admin', 'product_manager', 'order_manager', 'payment_manager'], true)) {
            if ($permission !== null && class_exists('RBAC')) {
                RBAC::requirePermission($permission);
            }
            if ($requireCsrfForSession) {
                tt_verify_csrf($parsedBody);
            }
            return;
        }

        // Check explicit machine API key header (never trust empty keys or fallback literal)
        $configuredKey = function_exists('env') ? trim((string)env('API_KEY', '')) : trim((string)getenv('API_KEY'));
        $providedKey = trim((string)($_SERVER['HTTP_X_API_KEY'] ?? ''));
        if ($providedKey === '' && !empty($_SERVER['HTTP_AUTHORIZATION'])) {
            $auth = trim((string)$_SERVER['HTTP_AUTHORIZATION']);
            if (stripos($auth, 'Bearer ') === 0) {
                $providedKey = trim(substr($auth, 7));
            }
        }

        if ($configuredKey !== '' && $providedKey !== '' && hash_equals($configuredKey, $providedKey)) {
            return;
        }

        tt_log_security_event('UNAUTHORIZED_API_ACCESS', 'WARNING', [
            'uri' => $_SERVER['REQUEST_URI'] ?? '',
            'method' => $_SERVER['REQUEST_METHOD'] ?? 'GET'
        ]);
        http_response_code(401);
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode([
            'success' => false,
            'error' => 'Unauthorized',
            'message' => 'Administrator authentication or valid API credentials required.'
        ]);
        exit;
    }

    // 7. Rate Limiting Protection (Session + File-Backed Shared Counter per IP & Action)
    function tt_rate_limit($action = 'general', $maxAttempts = 15, $decaySeconds = 60) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $hashKey = md5($action . '_' . $ip);
        $currentTime = time();

        // Persistent per-IP rate bucket under storage/mail_queue (works even if client drops cookies!)
        $rateDir = dirname(__DIR__) . '/storage/logs/ratelimits';
        if (!is_dir($rateDir)) {
            @mkdir($rateDir, 0755, true);
        }
        $rateFile = $rateDir . '/rl_' . $hashKey . '.json';
        $bucket = ['attempts' => 0, 'first_attempt' => $currentTime];
        if (is_file($rateFile)) {
            $raw = @file_get_contents($rateFile);
            $decoded = $raw !== false ? json_decode($raw, true) : null;
            if (is_array($decoded) && ($currentTime - (int)($decoded['first_attempt'] ?? 0)) <= $decaySeconds) {
                $bucket = $decoded;
            }
        }

        $bucket['attempts'] = (int)($bucket['attempts'] ?? 0) + 1;
        @file_put_contents($rateFile, json_encode($bucket), LOCK_EX);

        if ($bucket['attempts'] > $maxAttempts) {
            tt_log_security_event('RATE_LIMIT_EXCEEDED', 'WARNING', ['action' => $action]);
            http_response_code(429);
            header('Content-Type: application/json; charset=UTF-8');
            header('Retry-After: ' . max(1, $decaySeconds - ($currentTime - (int)$bucket['first_attempt'])));
            echo json_encode([
                'success' => false,
                'message' => 'Too Many Requests: Please wait a moment before trying again.',
                'error' => 'Too Many Requests: Please wait a moment before trying again.'
            ]);
            exit;
        }

        return true;
    }

    // 8. NoSQL & Parameter Input Sanitization
    function tt_sanitize_input($data) {
        if (is_array($data)) {
            $cleaned = [];
            foreach ($data as $key => $value) {
                // Strip MongoDB operator injection keys ($where, $gt, etc.) and null bytes
                if (is_string($key) && (str_starts_with($key, '$') || str_contains($key, "\0"))) {
                    continue;
                }
                $cleaned[$key] = tt_sanitize_input($value);
            }
            return $cleaned;
        }
        if (is_string($data)) {
            $data = str_replace("\0", '', $data);
            return trim(strip_tags($data));
        }
        return $data;
    }

    // 9. Safe Same-Origin URL & Redirect Validator (Prevents Open Redirects)
    function tt_validate_redirect_url(string $url, string $fallback = '/'): string {
        $url = trim(str_replace(["\r", "\n", "\0"], '', $url));
        if ($url === '' || str_starts_with($url, '//') || preg_match('/^[a-z][a-z0-9+\-.]*:/i', $url) && !preg_match('#^https?://#i', $url)) {
            return $fallback;
        }
        // Relative paths inside the site are safe
        if (str_starts_with($url, '/') && !str_starts_with($url, '//')) {
            return $url;
        }
        if (!preg_match('#^https?://#i', $url)) {
            return $url;
        }

        $targetHost = strtolower((string)parse_url($url, PHP_URL_HOST));
        $currentHost = strtolower((string)parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? 'localhost'), PHP_URL_HOST));
        $appHost = '';
        if (function_exists('env')) {
            $appHost = strtolower((string)parse_url((string)env('APP_URL', ''), PHP_URL_HOST));
        }

        if ($targetHost !== '' && ($targetHost === $currentHost || ($appHost !== '' && $targetHost === $appHost) || in_array($targetHost, ['localhost', '127.0.0.1'], true))) {
            return $url;
        }
        return $fallback;
    }

    // 10. Signed Order Invoice Token Helpers (Prevents Invoice IDOR while Preserving Email Links)
    function tt_invoice_token(string $orderNumber): string {
        $secret = function_exists('env') ? (string)env('CSRF_SECRET', 'tt_invoice_secret_2026') : 'tt_invoice_secret_2026';
        return hash_hmac('sha256', strtoupper(trim($orderNumber)), $secret);
    }

    function tt_verify_invoice_token(string $orderNumber, string $token): bool {
        if ($orderNumber === '' || $token === '') {
            return false;
        }
        return hash_equals(tt_invoice_token($orderNumber), trim($token));
    }

    // 11. Secure Password Hashing (Argon2id with bcrypt fallback)
    function tt_hash_password($password) {
        if (defined('PASSWORD_ARGON2ID')) {
            return password_hash($password, PASSWORD_ARGON2ID, [
                'memory_cost' => 65536,
                'time_cost' => 4,
                'threads' => 1
            ]);
        }
        return password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);
    }

    function tt_verify_password($password, $hash) {
        return password_verify($password, $hash);
    }

    // 12. Sanitized Security Event & Audit Logger (Never Logs Passwords, OTPs, Session IDs, or DB URIs)
    function tt_redact_sensitive_array(array $data): array {
        $sensitiveKeys = ['password', 'pass', 'pwd', 'otp', 'otp_code', 'token', 'secret', 'api_key', 'client_secret', 'authorization', 'session_id', 'mongodb_uri'];
        $clean = [];
        foreach ($data as $k => $v) {
            $lk = strtolower((string)$k);
            $matched = false;
            foreach ($sensitiveKeys as $sk) {
                if (str_contains($lk, $sk)) {
                    $matched = true;
                    break;
                }
            }
            if ($matched) {
                $clean[$k] = '[REDACTED]';
            } elseif (is_array($v)) {
                $clean[$k] = tt_redact_sensitive_array($v);
            } else {
                $clean[$k] = $v;
            }
        }
        return $clean;
    }

    function tt_log_security_event(string $event, string $severity = 'INFO', array $context = []): void {
        try {
            $logDir = dirname(__DIR__) . '/storage/logs';
            if (!is_dir($logDir)) {
                @mkdir($logDir, 0755, true);
            }
            $logFile = $logDir . '/security_' . date('Y_m_d') . '.log';
            $entry = [
                'timestamp' => date('c'),
                'event' => $event,
                'severity' => strtoupper($severity),
                'ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                'actor' => $_SESSION['admin_email'] ?? $_SESSION['user_email'] ?? 'guest',
                'context' => tt_redact_sensitive_array($context),
            ];
            @file_put_contents($logFile, json_encode($entry) . PHP_EOL, FILE_APPEND | LOCK_EX);
        } catch (\Throwable $e) {}
    }

    function tt_audit_log($action, $resource, $resourceId = null, $status = 'SUCCESS', $details = []) {
        try {
            $logDir = dirname(__DIR__) . '/storage/logs';
            if (!is_dir($logDir)) {
                @mkdir($logDir, 0755, true);
            }
            $logFile = $logDir . '/audit_' . date('Y_m_d') . '.log';
            $entry = [
                'timestamp' => date('c'),
                'ip' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                'user_id' => $_SESSION['customer_id'] ?? $_SESSION['admin_id'] ?? 'guest',
                'role' => $_SESSION['admin_role'] ?? 'customer',
                'action' => $action,
                'resource' => $resource,
                'resource_id' => $resourceId,
                'status' => $status,
                'details' => is_array($details) ? tt_redact_sensitive_array($details) : $details
            ];
            @file_put_contents($logFile, json_encode($entry) . PHP_EOL, FILE_APPEND | LOCK_EX);
        } catch (\Throwable $e) {}
    }
}
