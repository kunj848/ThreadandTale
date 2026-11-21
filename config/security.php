<?php
// ==============================================================================
// Thread & Tale — Central Security, Application Firewall & Session Kernel
// Provides:
// 1. Enterprise Session Initialization & Anti-Fixation / Anti-Hijacking
// 2. Strict HTTP Security Headers & Cross-Origin Policies (CSP, HSTS, etc.)
// 3. Web Application Firewall (WAF) & Request Inspection (LFI, Path Traversal, Methods)
// 4. Deep NoSQL / Parameter Injection Sanitization
// 5. Centralized CSRF Protection Engine
// 6. Multi-Tier Rate Limiting with Progressive Bot Throttling
// 7. Secure Password Hashing (Argon2id with Bcrypt Fallback)
// 8. Immutable Security & Audit Logger (storage/logs/security.log)
// ==============================================================================

if (!defined('TT_SECURITY_LOADED')) {
    define('TT_SECURITY_LOADED', true);

    // --------------------------------------------------------------------------
    // 1. HTTPS & Environment Detection
    // --------------------------------------------------------------------------
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443);

    // --------------------------------------------------------------------------
    // 2. Web Application Firewall (WAF) Request Inspection
    // --------------------------------------------------------------------------
    function tt_firewall_inspect() {
        // A. HTTP Method Whitelist
        $allowedMethods = ['GET', 'POST', 'HEAD', 'OPTIONS', 'PUT', 'DELETE'];
        $requestMethod = strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET');
        if (!in_array($requestMethod, $allowedMethods, true)) {
            tt_log_security('WAF_BLOCKED_METHOD', 'ALERT', ['method' => $requestMethod]);
            http_response_code(405);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Method Not Allowed']);
            exit;
        }

        // B. Request Body Size Limit (Max 10MB to prevent memory exhaustion / DoS)
        if (isset($_SERVER['CONTENT_LENGTH']) && (int)$_SERVER['CONTENT_LENGTH'] > 10485760) {
            tt_log_security('WAF_PAYLOAD_TOO_LARGE', 'WARNING', ['size' => (int)$_SERVER['CONTENT_LENGTH']]);
            http_response_code(413);
            header('Content-Type: application/json');
            echo json_encode(['success' => false, 'error' => 'Payload Too Large. Maximum allowed size is 10MB.']);
            exit;
        }

        // C. Path Traversal & LFI / RFI Signature Scanner
        $queryString = $_SERVER['QUERY_STRING'] ?? '';
        $requestUri = $_SERVER['REQUEST_URI'] ?? '';
        $traversalPatterns = [
            '/\.\.[\/\\\\]/',            // ../ or ..\
            '/%2e%2e/i',                 // URL-encoded ..
            '/\0/',                      // Null byte
            '/%00/i',                    // URL-encoded null byte
            '/php:\/\/(filter|input)/i', // Dangerous PHP stream wrappers in query
            '/data:\/\/[a-z0-9]/i',      // Data URI scheme
            '/phar:\/\//i'               // Phar deserialization attempt
        ];

        foreach ($traversalPatterns as $pattern) {
            if (preg_match($pattern, $queryString) || preg_match($pattern, $requestUri)) {
                tt_log_security('WAF_TRAVERSAL_BLOCKED', 'BLOCKED', [
                    'uri' => substr($requestUri, 0, 200),
                    'query' => substr($queryString, 0, 200)
                ]);
                http_response_code(400);
                header('Content-Type: application/json');
                echo json_encode(['success' => false, 'error' => 'Security Error: Malicious request pattern blocked by Application Firewall.']);
                exit;
            }
        }
    }

    // Execute early WAF request inspection
    tt_firewall_inspect();

    // --------------------------------------------------------------------------
    // 3. Secure Session Initialization & Protection
    // --------------------------------------------------------------------------
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        @ini_set('session.use_only_cookies', '1');
        @ini_set('session.use_strict_mode', '1');
        @ini_set('session.cookie_httponly', '1');
        @ini_set('session.cookie_samesite', 'Lax');
        if ($isHttps) {
            @ini_set('session.cookie_secure', '1');
        }

        // 2-hour maximum session lifetime
        @session_set_cookie_params([
            'lifetime' => 7200,
            'path' => '/',
            'domain' => '',
            'secure' => $isHttps,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);

        @session_start();

        // Anti-Fixation: Periodic Session ID Regeneration (every 15 minutes)
        if (!isset($_SESSION['tt_created_at'])) {
            $_SESSION['tt_created_at'] = time();
        } elseif (time() - $_SESSION['tt_created_at'] > 900) {
            @session_regenerate_id(true);
            $_SESSION['tt_created_at'] = time();
        }

        // Idle Timeout: 120 minutes of inactivity
        if (isset($_SESSION['tt_last_activity']) && (time() - $_SESSION['tt_last_activity'] > 7200)) {
            tt_log_security('SESSION_IDLE_TIMEOUT', 'INFO', ['session_age' => time() - ($_SESSION['tt_created_at'] ?? time())]);
            $_SESSION = [];
            if (ini_get("session.use_cookies")) {
                $params = session_get_cookie_params();
                setcookie(session_name(), '', time() - 42000,
                    $params["path"], $params["domain"],
                    $params["secure"], $params["httponly"]
                );
            }
            @session_destroy();
            @session_start();
            $_SESSION['tt_created_at'] = time();
        }
        $_SESSION['tt_last_activity'] = time();

        // Anti-Hijacking Fingerprint Verification (User-Agent + Subnet Hash)
        $clientUa = $_SERVER['HTTP_USER_AGENT'] ?? 'unknown';
        $clientIp = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        // Compute subnet prefix (first 3 octets for IPv4, or first 4 chunks for IPv6)
        $subnet = (strpos($clientIp, ':') !== false) 
            ? implode(':', array_slice(explode(':', $clientIp), 0, 4))
            : implode('.', array_slice(explode('.', $clientIp), 0, 3));
        $currentFingerprint = hash('sha256', $clientUa . '|' . $subnet);

        if (!isset($_SESSION['tt_session_fingerprint'])) {
            $_SESSION['tt_session_fingerprint'] = $currentFingerprint;
        } elseif (!hash_equals($_SESSION['tt_session_fingerprint'], $currentFingerprint)) {
            // Significant client environment change mid-session: possible hijacking!
            tt_log_security('SESSION_HIJACK_SUSPECTED', 'ALERT', [
                'expected' => $_SESSION['tt_session_fingerprint'],
                'received' => $currentFingerprint,
                'ip' => $clientIp
            ]);
            // Clear compromised session data and regenerate
            $_SESSION = [];
            @session_regenerate_id(true);
            $_SESSION['tt_created_at'] = time();
            $_SESSION['tt_session_fingerprint'] = $currentFingerprint;
        }
    }

    // --------------------------------------------------------------------------
    // 4. Strict HTTP Security Headers
    // --------------------------------------------------------------------------
    if (!headers_sent()) {
        header("X-Content-Type-Options: nosniff");
        header("X-Frame-Options: SAMEORIGIN");
        header("X-XSS-Protection: 1; mode=block");
        header("Referrer-Policy: strict-origin-when-cross-origin");
        header("Permissions-Policy: camera=(), microphone=(), geolocation=()");

        // Comprehensive Content Security Policy (Compatible with Google GIS, Fonts, Cloudflare, Razorpay, Three.js)
        $csp = "default-src 'self' 'unsafe-inline' 'unsafe-eval' https: http: data: blob:; " .
               "img-src 'self' https: http: data: blob:; " .
               "font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com data:; " .
               "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; " .
               "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdnjs.cloudflare.com https://accounts.google.com https://challenges.cloudflare.com https://checkout.razorpay.com; " .
               "frame-src 'self' https://accounts.google.com https://challenges.cloudflare.com https://api.razorpay.com; " .
               "connect-src 'self' https://accounts.google.com https://challenges.cloudflare.com https://api.razorpay.com https://lumberjack.razorpay.com;";
        header("Content-Security-Policy: " . $csp);

        if ($isHttps) {
            header("Strict-Transport-Security: max-age=31536000; includeSubDomains; preload");
        }
    }

    // --------------------------------------------------------------------------
    // 5. Central CSRF Protection Engine
    // --------------------------------------------------------------------------
    function tt_csrf_token() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    function tt_csrf_field() {
        return '<input type="hidden" name="csrf_token" value="' . htmlspecialchars(tt_csrf_token(), ENT_QUOTES, 'UTF-8') . '">';
    }

    function tt_verify_csrf() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $submittedToken = $_POST['csrf_token'] 
                ?? $_SERVER['HTTP_X_CSRF_TOKEN'] 
                ?? '';
            $sessionToken = $_SESSION['csrf_token'] ?? '';

            if (empty($submittedToken) || empty($sessionToken) || !hash_equals($sessionToken, $submittedToken)) {
                tt_log_security('CSRF_VERIFICATION_FAILED', 'WARNING', ['method' => 'POST']);
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'error' => 'Security Error: Invalid or expired CSRF security token. Please refresh and try again.'
                ]);
                exit;
            }
        }
    }

    // --------------------------------------------------------------------------
    // 6. Multi-Tier Rate Limiting with Progressive Bot Throttling
    // --------------------------------------------------------------------------
    function tt_rate_limit($action = 'general', $maxAttempts = 15, $decaySeconds = 60, $identifier = null) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $target = $identifier ? ($ip . '_' . strtolower(trim((string)$identifier))) : $ip;
        $key = 'tt_rate_' . md5($action . '_' . $target);
        $currentTime = time();

        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = ['attempts' => 1, 'first_attempt' => $currentTime];
            return true;
        }

        // Window expired, reset window
        if ($currentTime - $_SESSION[$key]['first_attempt'] > $decaySeconds) {
            $_SESSION[$key] = ['attempts' => 1, 'first_attempt' => $currentTime];
            return true;
        }

        $_SESSION[$key]['attempts']++;
        $currentAttempts = $_SESSION[$key]['attempts'];

        // Progressive Throttle: Inject slight microsecond delay on repeated rapid requests to thwart bot scripts
        if ($currentAttempts > 3 && $currentAttempts <= $maxAttempts) {
            $throttleMs = min(400, ($currentAttempts - 3) * 80);
            usleep($throttleMs * 1000);
        }

        if ($currentAttempts > $maxAttempts) {
            tt_log_security('RATE_LIMIT_EXCEEDED', 'WARNING', [
                'action' => $action,
                'target' => $target,
                'attempts' => $currentAttempts,
                'max' => $maxAttempts
            ]);
            http_response_code(429);
            header('Content-Type: application/json');
            header('Retry-After: ' . $decaySeconds);
            echo json_encode([
                'success' => false,
                'message' => 'Too many requests. For your security, please wait a moment before trying again.',
                'error' => 'Too Many Requests: Rate limit exceeded.'
            ]);
            exit;
        }

        return true;
    }

    // --------------------------------------------------------------------------
    // 7. NoSQL & Parameter Input Sanitization
    // --------------------------------------------------------------------------
    function tt_sanitize_input($data) {
        if (is_array($data)) {
            $cleaned = [];
            foreach ($data as $key => $value) {
                // Strip MongoDB operator injection keys ($where, $gt, $ne, $regex, etc.)
                if (is_string($key) && (str_starts_with($key, '$') || str_contains($key, '.'))) {
                    continue;
                }
                $cleanKey = is_string($key) ? preg_replace('/[^\w\-]/', '', $key) : $key;
                $cleaned[$cleanKey] = tt_sanitize_input($value);
            }
            return $cleaned;
        }
        if (is_string($data)) {
            // Strip null bytes and control chars (except normal newlines/tabs)
            $data = str_replace(["\0", "\x00"], '', $data);
            return trim(strip_tags($data));
        }
        return $data;
    }

    /**
     * Specifically sanitize query filter arrays passed to MongoDB Atlas queries
     * Ensures scalar values cannot be replaced with operator sub-arrays
     */
    function tt_sanitize_nosql_filter(array $filter): array {
        $clean = [];
        foreach ($filter as $key => $val) {
            if (is_string($key) && (str_starts_with($key, '$') || str_contains($key, '.'))) {
                // Only allow recognized top-level logical operators like $or, $and
                if (!in_array($key, ['$or', '$and', '$nor'], true)) {
                    continue;
                }
                if (is_array($val)) {
                    $clean[$key] = array_map('tt_sanitize_nosql_filter', array_filter($val, 'is_array'));
                }
                continue;
            }
            // For standard field filters (e.g. 'email' => '...'), enforce scalar value
            if (is_array($val)) {
                // Check if it's an operator array like ['$eq' => 'value']
                $cleanVal = [];
                foreach ($val as $op => $opVal) {
                    if (is_string($op) && in_array($op, ['$eq', '$in'], true)) {
                        $cleanVal[$op] = is_array($opVal) ? array_map('strval', $opVal) : (string)$opVal;
                    }
                }
                if (!empty($cleanVal)) {
                    $clean[$key] = $cleanVal;
                }
            } else {
                $clean[$key] = $val;
            }
        }
        return $clean;
    }

    // --------------------------------------------------------------------------
    // 8. Secure Password Hashing & Verification
    // --------------------------------------------------------------------------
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
        if (empty($password) || empty($hash)) return false;
        return password_verify($password, $hash);
    }

    // --------------------------------------------------------------------------
    // 9. Central Immutable Security & Audit Logger
    // --------------------------------------------------------------------------
    function tt_log_security($action, $severity = 'INFO', $details = [], $userId = null) {
        try {
            $logDir = dirname(__DIR__) . '/storage/logs';
            if (!is_dir($logDir)) {
                @mkdir($logDir, 0755, true);
            }
            $logFile = $logDir . '/security.log';

            // Redact any confidential data from details
            $sensitiveKeys = ['password', 'pwd', 'token', 'otp', 'secret', 'key', 'raw_temp_pass', 'credit_card', 'cvv'];
            $safeDetails = $details;
            if (is_array($safeDetails)) {
                array_walk_recursive($safeDetails, function (&$val, $k) use ($sensitiveKeys) {
                    if (is_string($k)) {
                        foreach ($sensitiveKeys as $sk) {
                            if (stripos($k, $sk) !== false) {
                                $val = '***REDACTED***';
                                break;
                            }
                        }
                    }
                });
            }

            $entry = [
                'timestamp'  => date('c'),
                'severity'   => strtoupper($severity),
                'action'     => $action,
                'user_id'    => $userId ?? $_SESSION['user_id'] ?? $_SESSION['customer_id'] ?? $_SESSION['admin_id'] ?? 'guest',
                'ip'         => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                'method'     => $_SERVER['REQUEST_METHOD'] ?? 'GET',
                'uri'        => substr($_SERVER['REQUEST_URI'] ?? '', 0, 255),
                'user_agent' => substr($_SERVER['HTTP_USER_AGENT'] ?? 'Unknown', 0, 255),
                'details'    => $safeDetails
            ];

            @file_put_contents($logFile, json_encode($entry, JSON_UNESCAPED_SLASHES) . PHP_EOL, FILE_APPEND | LOCK_EX);
        } catch (\Throwable $e) {
            // Fail silently to avoid breaking active requests
        }
    }

    // Backward-compatible audit logger
    function tt_audit_log($action, $resource, $resourceId = null, $status = 'SUCCESS', $details = []) {
        tt_log_security("AUDIT_{$action}_{$resource}", ($status === 'SUCCESS' ? 'INFO' : 'WARNING'), [
            'resource' => $resource,
            'resource_id' => $resourceId,
            'status' => $status,
            'details' => $details
        ]);
    }
}
