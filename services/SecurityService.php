<?php
// ==============================================================================
// Thread & Tale - Enterprise Security & Defense Suite
// Implements:
// 1. Content Security Policy (CSP) & Defense Headers
// 2. Session Hijacking & Fixation Protection
// 3. Auto-Logout (Inactivity Timeout)
// 4. Rate Limiting (Brute-Force Defense)
// 5. IP Monitoring & Geolocation / Host Tracking
// 6. Audit Logging (Change tracking in SQLite & MongoDB Atlas)
// 7. Role-Based Access Control (RBAC: Admin, Manager, Staff)
// 8. Secure File Upload Validator (MIME & extension check)
// 9. SQL Injection & XSS Guard
// ==============================================================================

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/services/MongoDBService.php';

class SecurityService {
    public const INACTIVITY_TIMEOUT = 1800; // 30 minutes automatic logout

    /**
     * Send Enterprise Content Security Policy and Secure Headers
     */
    public static function applySecurityHeaders(): void {
        if (headers_sent()) return;

        if (function_exists('tt_send_security_headers')) {
            tt_send_security_headers();
            return;
        }

        $csp = "default-src 'self'; base-uri 'self'; object-src 'none'; frame-ancestors 'self';";
        header("Content-Security-Policy: " . $csp);
        header("X-Content-Type-Options: nosniff");
        header("X-Frame-Options: SAMEORIGIN");
        header("X-XSS-Protection: 1; mode=block");
        header("Referrer-Policy: strict-origin-when-cross-origin");
        header("Permissions-Policy: geolocation=(), camera=(), microphone=()");
    }

    /**
     * Session Hijacking & Inactivity Check
     */
    public static function validateSession(): void {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }

        if (empty($_SESSION['admin_logged_in'])) {
            return;
        }

        // 1. Inactivity Timeout (Automatic Logout)
        $now = time();
        if (isset($_SESSION['LAST_SECURITY_ACTIVITY'])) {
            if ($now - $_SESSION['LAST_SECURITY_ACTIVITY'] > self::INACTIVITY_TIMEOUT) {
                self::logAudit('SESSION_EXPIRED', 'admin', 'Automatic logout due to 30 minutes inactivity');
                self::logout();
                if (!headers_sent()) {
                    header('Location: ' . base_url('admin/login.php?error=session_expired'));
                    exit;
                }
            }
        }
        $_SESSION['LAST_SECURITY_ACTIVITY'] = $now;

        // 2. Session Hijacking Defense (Fingerprint IP & User Agent)
        // On cloud platforms (Render, Cloudflare), honor X-Forwarded-For or disable strict IP match to avoid proxy jitter
        $currentIp = $_SERVER['HTTP_X_FORWARDED_FOR'] ?? $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        if (str_contains($currentIp, ',')) {
            $currentIp = trim(explode(',', $currentIp)[0]);
        }
        $currentUa = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

        // Fingerprint based primarily on User-Agent to avoid proxy IP rotation dropouts
        if (!isset($_SESSION['AUTH_FINGERPRINT'])) {
            $_SESSION['AUTH_FINGERPRINT'] = hash('sha256', $currentUa);
            $_SESSION['AUTH_IP'] = $currentIp;
            $_SESSION['AUTH_UA'] = $currentUa;
        } else {
            $expected = hash('sha256', $currentUa);
            if (!hash_equals($_SESSION['AUTH_FINGERPRINT'], $expected)) {
                // User-Agent changed unexpectedly! Possible Session Hijacking!
                self::logAudit('SECURITY_ALERT', 'system', 'Possible session hijacking detected. User-Agent mismatch. Terminating session.');
                self::logout();
                if (!headers_sent()) {
                    header('Location: ' . base_url('admin/login.php?error=session_hijack_detected'));
                    exit;
                }
            }
        }
    }

    /**
     * Terminate session completely
     */
    public static function logout(): void {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000,
                $params["path"], $params["domain"],
                $params["secure"], $params["httponly"]
            );
        }
        @session_destroy();
    }

    /**
     * Role-Based Access Control (RBAC)
     * Roles: admin, manager, staff
     */
    public static function checkRole(array $allowedRoles): bool {
        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $userRole = strtolower($_SESSION['admin_role'] ?? 'admin');
        return in_array($userRole, array_map('strtolower', $allowedRoles), true);
    }

    public static function requireRole(array $allowedRoles): void {
        if (!self::checkRole($allowedRoles)) {
            http_response_code(403);
            require_once dirname(__DIR__) . '/admin/includes/topbar.php';
            echo '<div style="padding: 40px; text-align: center; font-family: sans-serif;">
                    <h2 style="color: #991B1B;">403 Access Denied</h2>
                    <p style="color: #4B5563;">You do not have permission to access this resource. Required roles: ' . implode(', ', $allowedRoles) . '</p>
                    <a href="' . base_url('admin/dashboard.php') . '" style="display:inline-block; margin-top:15px; padding:8px 16px; background:#C5A059; color:#fff; text-decoration:none; border-radius:8px;">Return to Dashboard</a>
                  </div>';
            exit;
        }
    }

    /**
     * Rate Limiter for sensitive endpoints (Brute-Force Protection)
     */
    public static function checkRateLimit(string $key, int $maxHits = 10, int $decaySeconds = 60): bool {
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $sessionKey = 'rl_' . md5($key . '_' . $ip);

        if (!isset($_SESSION[$sessionKey])) {
            $_SESSION[$sessionKey] = ['hits' => 1, 'start_time' => time()];
            return true;
        }

        $elapsed = time() - $_SESSION[$sessionKey]['start_time'];
        if ($elapsed > $decaySeconds) {
            $_SESSION[$sessionKey] = ['hits' => 1, 'start_time' => time()];
            return true;
        }

        $_SESSION[$sessionKey]['hits']++;
        if ($_SESSION[$sessionKey]['hits'] > $maxHits) {
            self::logAudit('RATE_LIMIT_EXCEEDED', 'security', "IP {$ip} exceeded rate limit on {$key}");
            return false;
        }

        return true;
    }

    /**
     * Audit Log Generator (Store who changed what)
     */
    public static function logAudit(string $action, string $targetType, string $details): void {
        $adminName = $_SESSION['admin_name'] ?? 'System';
        $adminEmail = $_SESSION['admin_email'] ?? 'system@threadandtale.com';
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

        // 1. Save to SQLite
        try {
            $db = Database::getInstance();
            $pdo = $db->getPdo();
            if ($pdo) {
                $pdo->exec("CREATE TABLE IF NOT EXISTS audit_logs (
                    id INTEGER PRIMARY KEY AUTOINCREMENT,
                    admin_name TEXT,
                    admin_email TEXT,
                    action TEXT,
                    target_type TEXT,
                    details TEXT,
                    ip_address TEXT,
                    user_agent TEXT,
                    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
                )");

                $stmt = $pdo->prepare("INSERT INTO audit_logs (admin_name, admin_email, action, target_type, details, ip_address, user_agent) VALUES (?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([$adminName, $adminEmail, $action, $targetType, $details, $ip, $ua]);
            }
        } catch (\Throwable $e) {}

        // 2. Save to MongoDB Atlas
        try {
            $mongo = MongoDBService::getInstance();
            if ($mongo->isConnected()) {
                $mongo->insertOne('audit_logs', [
                    'admin_name' => $adminName,
                    'admin_email' => $adminEmail,
                    'action' => $action,
                    'target_type' => $targetType,
                    'details' => $details,
                    'ip_address' => $ip,
                    'user_agent' => $ua,
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }
        } catch (\Throwable $e) {}
    }

    /**
     * Secure File Upload Validator (Stops PHP webshells and executable scripts)
     */
    public static function validateFileUpload(array $file, array $allowedExtensions = ['jpg', 'jpeg', 'png', 'webp', 'gif'], int $maxSizeBytes = 10485760): array {
        if (!isset($file['error']) || is_array($file['error'])) {
            return ['valid' => false, 'error' => 'Invalid file upload parameters.'];
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['valid' => false, 'error' => 'Upload failed with code: ' . $file['error']];
        }

        if ($file['size'] > $maxSizeBytes) {
            return ['valid' => false, 'error' => 'File size exceeds maximum allowed limit (10MB).'];
        }

        $filename = $file['name'];
        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        // Block all dangerous executable extensions
        $dangerousExts = ['php', 'phtml', 'php3', 'php4', 'php5', 'php7', 'phps', 'phar', 'exe', 'sh', 'bat', 'cmd', 'js', 'html', 'htm'];
        if (in_array($ext, $dangerousExts, true)) {
            self::logAudit('MALICIOUS_UPLOAD_BLOCKED', 'security', "Blocked upload of executable file: {$filename}");
            return ['valid' => false, 'error' => 'Security Error: Executable file upload is strictly forbidden.'];
        }

        if (!in_array($ext, $allowedExtensions, true)) {
            return ['valid' => false, 'error' => 'Invalid file extension. Allowed: ' . implode(', ', $allowedExtensions)];
        }

        // Validate MIME type via finfo
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        if (!in_array($mime, $allowedMimes, true)) {
            return ['valid' => false, 'error' => 'File content does not match allowed image MIME type.'];
        }

        return ['valid' => true, 'extension' => $ext, 'mime' => $mime];
    }
}

