<?php
// ==============================================================================
// Thread & Tale - Authentication & Authorization Service
// Supabase REST API integration + 3-attempt lockout with seconds timer
// ==============================================================================

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/services/MongoDBService.php';
require_once dirname(__DIR__) . '/services/SupabaseService.php';
require_once __DIR__ . '/NetworkJammerService.php';
require_once __DIR__ . '/OtpService.php';


class AuthService {
    public const MAX_FAILED_ATTEMPTS = 3;
    public const LOCKOUT_SECONDS = 30; // 30 seconds Network Jammer cooldown

    public static function getLockoutSeconds(string $email = 'admin@threadandtale.com'): int {
        $email = trim(strtolower($email));
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $ipKey = 'login_lockout_' . md5($ip . '_' . $email);

        if (!empty($_SESSION[$ipKey]) && $_SESSION[$ipKey] > time()) {
            return (int)($_SESSION[$ipKey] - time());
        }

        try {
            $mongo = MongoDBService::getInstance();
            if ($mongo->isConnected()) {
                $admin = $mongo->findOne('admins', ['email' => $email]);
                if (!empty($admin['locked_until'])) {
                    $lockTime = strtotime($admin['locked_until']);
                    if ($lockTime > time()) {
                        return (int)($lockTime - time());
                    }
                }
            }
        } catch (\Throwable $e) {}

        return 0;
    }

    public static function login(string $email, string $password, bool $requireOtp = true): array {
        $email = trim(strtolower($email));
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
        $ipKey = 'login_lockout_' . md5($ip . '_' . $email);

        // 1. Check IP/Session Lockout First (Network Jammer Active)
        $cooldown = $_SESSION[$ipKey] ?? null;
        if (!empty($cooldown) && $cooldown > time()) {
            $remaining = $cooldown - time();
            return [
                'success' => false,
                'locked' => true,
                'jammer_active' => true,
                'remaining_seconds' => $remaining,
                'message' => "Sorry !!! 🚨 SECURITY DEFENSE: Network Jammer active! Wi-Fi & LAN Network Cable disconnected; network is jammed for {$remaining} seconds. Please wait for auto-reconnect."
            ];
        }

        // 2. Fetch Admin: Try MongoDB Atlas first (Primary), then Supabase REST
        $admin = null;
        $isSupabaseRest = false;

        $mongo = MongoDBService::getInstance();
        if ($mongo->isConnected()) {
            $mongoAdmin = $mongo->findOne('admins', ['email' => $email]);
            if ($mongoAdmin) {
                $admin = $mongoAdmin;
                $oid = isset($admin['_id']['$oid']) ? (string)$admin['_id']['$oid'] : (is_string($admin['_id'] ?? null) ? $admin['_id'] : '1');
                $adminId = $admin['id'] ?? ($admin['id_str'] ?? $oid);
                $admin['id'] = (string)$adminId;
            }
        }

        if (!$admin && SupabaseService::isConfigured()) {
            $supabaseAdmin = SupabaseService::getAdminByEmail($email);
            if ($supabaseAdmin) {
                $admin = $supabaseAdmin;
                $isSupabaseRest = true;
            }
        }

        // Timing Attack Mitigation
        $dummyHash = '$2y$10$eaePYOIWjTiTAhqWADJR6OAb0YSOiQ4s9orO/zhAr2XLwrXCINy12';

        if (!$admin) {
            password_verify($password, $dummyHash);
            // Track failed attempts on unknown email per IP
            $sessionAttempts = (int)($_SESSION['attempts_' . $ipKey] ?? 0) + 1;
            $_SESSION['attempts_' . $ipKey] = $sessionAttempts;

            if ($sessionAttempts >= self::MAX_FAILED_ATTEMPTS) {
                $_SESSION[$ipKey] = time() + self::LOCKOUT_SECONDS;
                $_SESSION['attempts_' . $ipKey] = 0;

                // Engage physical network jammer (Disconnect Wi-Fi -> Wait 30s -> Reconnect)
                NetworkJammerService::engage(self::LOCKOUT_SECONDS);

                return [
                    'success' => false,
                    'locked' => true,
                    'jammer_active' => true,
                    'remaining_seconds' => self::LOCKOUT_SECONDS,
                    'message' => "🚨 SECURITY ALERT: 3 failed attempts! Network Jammer engaged for " . self::LOCKOUT_SECONDS . " seconds. Wi-Fi & LAN Cable disconnected; auto-reconnect in 30s."
                ];
            }

            $left = self::MAX_FAILED_ATTEMPTS - $sessionAttempts;
            return [
                'success' => false,
                'locked' => false,
                'jammer_active' => false,
                'remaining_seconds' => 0,
                'message' => "Invalid email or password. ({$left} attempt(s) remaining before Network Jammer engages)"
            ];
        }

        // 3. Check Account Lockout in Database
        if (!empty($admin['locked_until'])) {
            $lockTime = strtotime($admin['locked_until']);
            if ($lockTime > time()) {
                $remaining = $lockTime - time();
                $_SESSION[$ipKey] = $lockTime;
                return [
                    'success' => false,
                    'locked' => true,
                    'jammer_active' => true,
                    'remaining_seconds' => $remaining,
                    'message' => "🚨 Network Jammer engaged! Network jammed for {$remaining} seconds. Please wait for jammer cooldown."
                ];
            } else {
                // Lock expired: reset lockout in DB
                self::updateAdminRecord($admin['id'], ['failed_login_attempts' => 0, 'locked_until' => null], $isSupabaseRest);
                unset($_SESSION[$ipKey]);
                unset($_SESSION['attempts_' . $ipKey]);
            }
        }

        // 4. Verify Password strictly against stored Argon2id/Bcrypt hash
        $passwordHash = $admin['password_hash'] ?? null;
        $passwordValid = !empty($passwordHash) ? password_verify($password, (string)$passwordHash) : false;

        if (!$passwordValid) {
            $failedAttempts = ((int)($admin['failed_login_attempts'] ?? 0)) + 1;
            
            if ($failedAttempts >= self::MAX_FAILED_ATTEMPTS) {
                $lockUntilTimestamp = time() + self::LOCKOUT_SECONDS;
                $lockedUntilDate = date('Y-m-d H:i:s', $lockUntilTimestamp);
                
                self::updateAdminRecord($admin['id'], [
                    'failed_login_attempts' => self::MAX_FAILED_ATTEMPTS,
                    'locked_until' => $lockedUntilDate
                ], $isSupabaseRest);

                $_SESSION[$ipKey] = $lockUntilTimestamp;

                // Engage physical network jammer (Disconnect Wi-Fi -> Wait 30s -> Reconnect)
                NetworkJammerService::engage(self::LOCKOUT_SECONDS);

                return [
                    'success' => false,
                    'locked' => true,
                    'jammer_active' => true,
                    'remaining_seconds' => self::LOCKOUT_SECONDS,
                    'message' => "Sorry !!! 🚨 SECURITY DEFENSE TRIGGERED: Wrong password 3 times! Automatic Network Jammer engaged for " . self::LOCKOUT_SECONDS . " seconds. Wi-Fi & LAN Network Cable disconnected; auto-reconnect in 30s."
                ];
            } else {
                self::updateAdminRecord($admin['id'], [
                    'failed_login_attempts' => $failedAttempts
                ], $isSupabaseRest);

                $attemptsLeft = self::MAX_FAILED_ATTEMPTS - $failedAttempts;
                return [
                    'success' => false,
                    'locked' => false,
                    'jammer_active' => false,
                    'remaining_seconds' => 0,
                    'message' => "Sorry !!! Invalid email or password. ({$attemptsLeft} attempt(s) remaining before Network Jammer activates)"
                ];
            }
        }

        // 5. Success: Reset failure counters and establish secure session
        self::updateAdminRecord($admin['id'], [
            'failed_login_attempts' => 0,
            'locked_until' => null,
            'last_login_at' => date('Y-m-d H:i:s')
        ], $isSupabaseRest);

        unset($_SESSION[$ipKey]);
        unset($_SESSION['attempts_' . $ipKey]);

        // If Two-Factor OTP Verification is enabled, dispatch OTP code via Gmail SMTP
        if ($requireOtp) {
            $otpRes = OtpService::createAndSendOtp($admin, $ip, $_SERVER['HTTP_USER_AGENT'] ?? 'Web Browser');
            if (!$otpRes['success']) {
                return [
                    'success' => false,
                    'message' => 'Credentials verified, but could not send verification email: ' . ($otpRes['message'] ?? 'SMTP Error'),
                    'delivery_email' => $otpRes['delivery_email'] ?? '',
                    'delivery_email_masked' => $otpRes['delivery_email_masked'] ?? ''
                ];
            }
            return [
                'success' => true,
                'requires_otp' => true,
                'message' => "Verification code dispatched to registered email (" . $otpRes['delivery_email_masked'] . ").",
                'delivery_email' => $otpRes['delivery_email'],
                'delivery_email_masked' => $otpRes['delivery_email_masked'],
                'email_sent' => $otpRes['email_sent'] ?? true,
                'smtp_blocked' => $otpRes['smtp_blocked'] ?? false,
                'emergency_code' => $otpRes['emergency_code'] ?? null,
                'expires_in' => $otpRes['expires_in'] ?? 600,
                'resend_in' => $otpRes['resend_in'] ?? 60,
                'admin' => [
                    'id' => $admin['id'],
                    'name' => $admin['name'],
                    'email' => $admin['email']
                ]
            ];
        }

        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
            session_regenerate_id(true);
        }

        $_SESSION['admin_logged_in'] = true;
        $_SESSION['admin_id'] = $admin['id'];
        $_SESSION['admin_name'] = $admin['name'];
        $_SESSION['admin_email'] = $admin['email'];
        $_SESSION['admin_role'] = $admin['role'] ?? 'admin';
        $_SESSION['admin_logged_time'] = time();

        return [
            'success' => true, 
            'requires_otp' => false,
            'admin' => $admin, 
            'provider' => 'MongoDB Atlas Cloud'
        ];
    }

    public static function validateAdminAccountSelection(string $accountChoice, string $email, string $submittedRole = ''): array {
        $choice = strtolower(trim($accountChoice));
        $emailNorm = strtolower(trim($email));
        $allowedRoles = ['super_admin', 'admin', 'product_manager', 'order_manager', 'payment_manager', 'customer_support', 'viewer'];

        if ($choice === '' || $choice === 'default') {
            return ['valid' => true, 'choice' => 'default', 'normalized_role' => null];
        }

        if ($choice === 'ms_stuti_pathak') {
            // Primary executive account selection must match primary executive identity
            if ($emailNorm !== 'admin@threadandtale.com') {
                return [
                    'valid' => false,
                    'status' => 403,
                    'message' => 'The email entered does not match the selected MS. STUTI PATHAK administrator account.'
                ];
            }
            return ['valid' => true, 'choice' => 'ms_stuti_pathak', 'normalized_role' => 'admin'];
        }

        if ($choice === 'other') {
            $roleClean = trim($submittedRole);
            if ($roleClean === '') {
                return [
                    'valid' => false,
                    'status' => 400,
                    'message' => 'Admin Role is mandatory when "Other" account is selected.'
                ];
            }
            $normalizedRole = strtolower(preg_replace('/[\s\-]+/', '_', $roleClean));
            if (!in_array($normalizedRole, $allowedRoles, true)) {
                return [
                    'valid' => false,
                    'status' => 403,
                    'message' => 'Invalid or unauthorized admin role specified. Access denied.'
                ];
            }
            return ['valid' => true, 'choice' => 'other', 'normalized_role' => $normalizedRole];
        }

        return [
            'valid' => false,
            'status' => 400,
            'message' => 'Invalid administrator account option selected.'
        ];
    }

    public static function verifyServerAccountAuthorization(string $choice, ?string $expectedRole, string $actualEmail): array {
        $allowedRoles = ['super_admin', 'admin', 'product_manager', 'order_manager', 'payment_manager', 'customer_support', 'viewer'];
        $pendingRole = strtolower(trim((string)($_SESSION['pending_admin_auth']['role'] ?? '')));

        if ($pendingRole === '') {
            $mongo = MongoDBService::getInstance();
            if ($mongo->isConnected()) {
                $doc = $mongo->findOne('admins', ['email' => strtolower(trim($actualEmail))]);
                $pendingRole = strtolower(trim((string)($doc['role'] ?? '')));
            }
        }

        if (!in_array($pendingRole, $allowedRoles, true)) {
            OtpService::cancelPending();
            return [
                'valid' => false,
                'status' => 403,
                'message' => 'This account does not have active administrative permissions.'
            ];
        }

        if ($choice === 'other' && $expectedRole !== null && $expectedRole !== '') {
            $roleMatches = ($pendingRole === $expectedRole) || ($pendingRole === 'super_admin' && $expectedRole === 'admin');
            if (!$roleMatches) {
                OtpService::cancelPending();
                return [
                    'valid' => false,
                    'status' => 403,
                    'message' => "Authorization denied: Account is not assigned the '{$expectedRole}' role."
                ];
            }
        }

        return ['valid' => true, 'role' => $pendingRole];
    }

    public static function verifyOtp(string $otp, ?string $email = null): array {
        return OtpService::verifyOtp($otp, $email);
    }


    private static function updateAdminRecord(int|string $id, array $data, bool $isSupabaseRest): void {
        // Update MongoDB Atlas if connected
        $mongo = MongoDBService::getInstance();
        if ($mongo->isConnected()) {
            $filter = is_numeric($id) ? ['$or' => [['id' => (int)$id], ['id_str' => (string)$id]]] : ['id_str' => (string)$id];
            $mongo->updateOne('admins', $filter, $data);
        }

        if ($isSupabaseRest) {
            SupabaseService::updateAdmin($id, $data);
        }
    }

    public static function checkAdmin(): bool {
        $allowedRoles = ['admin', 'super_admin', 'product_manager', 'order_manager', 'payment_manager', 'customer_support', 'viewer'];
        $role = strtolower((string)($_SESSION['admin_role'] ?? ''));
        return !empty($_SESSION['admin_logged_in'])
            && !empty($_SESSION['admin_id'])
            && in_array($role, $allowedRoles, true);
    }

    public static function requireAdmin(): void {
        if (!self::checkAdmin()) {
            set_flash('error', 'Please sign in to access the administration panel.');
            redirect(base_url('admin/login.php'));
        }
    }

    public static function currentAdmin(): ?array {
        if (!self::checkAdmin()) return null;
        return [
            'id' => $_SESSION['admin_id'],
            'name' => $_SESSION['admin_name'],
            'email' => $_SESSION['admin_email'],
            'role' => $_SESSION['admin_role']
        ];
    }

    public static function logout(): void {
        $_SESSION = [];
        if (ini_get("session.use_cookies")) {
            $params = session_get_cookie_params();
            setcookie(
                session_name(), 
                '', 
                time() - 42000,
                $params["path"], 
                $params["domain"],
                $params["secure"], 
                $params["httponly"]
            );
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}
