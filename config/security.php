<?php
// ==============================================================================
// Thread & Tale — Central Security & Session Kernel
// Hardens Cookies, CSRF, NoSQL Injection, XSS, Rate Limiting & Access Control
// ==============================================================================

if (!defined('TT_SECURITY_LOADED')) {
    define('TT_SECURITY_LOADED', true);

    // 1. Secure Session Initialization
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
            || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);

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

    // 2. Strict HTTP Security Headers
    if (!headers_sent()) {
        header("X-Content-Type-Options: nosniff");
        header("X-Frame-Options: SAMEORIGIN");
        header("X-XSS-Protection: 1; mode=block");
        header("Referrer-Policy: strict-origin-when-cross-origin");
        header("Permissions-Policy: camera=(), microphone=(), geolocation=()");
        
        $csp = "default-src 'self' 'unsafe-inline' 'unsafe-eval' https: data: blob:; " .
               "img-src 'self' https: data: blob:; " .
               "font-src 'self' https://fonts.gstatic.com https://cdnjs.cloudflare.com data:; " .
               "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com https://cdnjs.cloudflare.com; " .
               "script-src 'self' 'unsafe-inline' 'unsafe-eval' https://cdnjs.cloudflare.com https://accounts.google.com https://checkout.razorpay.com;";
        header("Content-Security-Policy: " . $csp);

        if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
            header("Strict-Transport-Security: max-age=31536000; includeSubDomains; preload");
        }
    }

    // 3. Central CSRF Protection Engine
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
            $submittedToken = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
            $sessionToken = $_SESSION['csrf_token'] ?? '';

            if (empty($submittedToken) || empty($sessionToken) || !hash_equals($sessionToken, $submittedToken)) {
                http_response_code(403);
                header('Content-Type: application/json');
                echo json_encode([
                    'success' => false,
                    'error' => 'Security Error: Invalid or expired CSRF token. Please refresh and try again.'
                ]);
                exit;
            }
        }
    }

    // 4. Rate Limiting Protection (In-Memory per Session / IP)
    function tt_rate_limit($action = 'general', $maxAttempts = 15, $decaySeconds = 60) {
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'unknown';
        $key = 'rate_' . md5($action . '_' . $ip);
        $currentTime = time();

        if (!isset($_SESSION[$key])) {
            $_SESSION[$key] = ['attempts' => 1, 'first_attempt' => $currentTime];
            return true;
        }

        if ($currentTime - $_SESSION[$key]['first_attempt'] > $decaySeconds) {
            $_SESSION[$key] = ['attempts' => 1, 'first_attempt' => $currentTime];
            return true;
        }

        $_SESSION[$key]['attempts']++;

        if ($_SESSION[$key]['attempts'] > $maxAttempts) {
            http_response_code(429);
            header('Content-Type: application/json');
            echo json_encode([
                'success' => false,
                'error' => 'Too Many Requests: Please wait a moment before trying again.'
            ]);
            exit;
        }

        return true;
    }

    // 5. NoSQL & Parameter Input Sanitization
    function tt_sanitize_input($data) {
        if (is_array($data)) {
            $cleaned = [];
            foreach ($data as $key => $value) {
                // Strip MongoDB operator injection keys ($where, $gt, etc.)
                if (is_string($key) && str_starts_with($key, '$')) {
                    continue;
                }
                $cleaned[$key] = tt_sanitize_input($value);
            }
            return $cleaned;
        }
        if (is_string($data)) {
            return trim(strip_tags($data));
        }
        return $data;
    }

    // 6. Secure Password Hashing (Argon2id with bcrypt fallback)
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

    // 7. Immutable Audit Logger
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
                'details' => $details
            ];
            @file_put_contents($logFile, json_encode($entry) . PHP_EOL, FILE_APPEND | LOCK_EX);
        } catch (Exception $e) {
            // Fail silently to prevent service outage
        }
    }
}

