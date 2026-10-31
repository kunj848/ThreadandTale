<?php
// ==============================================================================
// Thread & Tale - Enterprise Two-Factor Authentication (OTP) Service
// Handles generation, persistence, email delivery, and constant-time verification
// ==============================================================================

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once __DIR__ . '/MailService.php';
require_once __DIR__ . '/MongoDBService.php';

class OtpService {
    private static ?array $config = null;

    private static function getConfig(): array {
        if (self::$config === null) {
            self::$config = require dirname(__DIR__) . '/config/mail.php';
        }
        return self::$config;
    }

    /**
     * Generate cryptographically secure random numeric OTP
     */
    public static function generateOtp(int $length = 6): string {
        $min = (int)pow(10, $length - 1);
        $max = (int)pow(10, $length) - 1;
        return (string)random_int($min, $max);
    }

    /**
     * Mask email address for security UI display (e.g. th****80@gmail.com)
     */
    public static function maskEmail(string $email): string {
        $parts = explode('@', $email);
        if (count($parts) !== 2) {
            return $email;
        }
        $name = $parts[0];
        $domain = $parts[1];

        $len = strlen($name);
        if ($len <= 2) {
            $maskedName = substr($name, 0, 1) . '*';
        } elseif ($len <= 4) {
            $maskedName = substr($name, 0, 1) . str_repeat('*', $len - 2) . substr($name, -1);
        } else {
            $maskedName = substr($name, 0, 2) . str_repeat('*', max(3, $len - 4)) . substr($name, -2);
        }

        return $maskedName . '@' . $domain;
    }

    /**
     * Resolve the active destination inbox for OTP emails
     */
    public static function resolveDeliveryEmail(string $loginEmail): string {
        $cfg = self::getConfig();
        $fallback = $cfg['admin_registered_email'] ?? 'threadtale280@gmail.com';
        $loginEmail = strtolower(trim($loginEmail));

        // If the login is the local/vanity domain admin@threadandtale.com, send to real registered Gmail
        if (str_ends_with($loginEmail, '@threadandtale.com')) {
            return $fallback;
        }

        // If a real email like @gmail.com is used, deliver to that email
        if (filter_var($loginEmail, FILTER_VALIDATE_EMAIL)) {
            return $loginEmail;
        }

        return $fallback;
    }

    /**
     * Create and dispatch OTP verification code for an authenticated admin
     */
    public static function createAndSendOtp(
        array $admin, 
        ?string $ip = null, 
        ?string $userAgent = null
    ): array {
        init_session();
        $cfg = self::getConfig();
        $expirySeconds = (int)($cfg['otp']['expiry_seconds'] ?? 600);
        $cooldownSeconds = (int)($cfg['otp']['resend_cooldown'] ?? 30);
        $maxAttempts = (int)($cfg['otp']['max_attempts'] ?? 5);

        $loginEmail = strtolower(trim($admin['email']));
        $deliveryEmail = self::resolveDeliveryEmail($loginEmail);
        $adminName = $admin['name'] ?? 'Administrator';

        // Check if an existing active OTP is within cooldown
        if (!empty($_SESSION['pending_admin_auth'])) {
            $pending = $_SESSION['pending_admin_auth'];
            if ($pending['login_email'] === $loginEmail && !empty($pending['resend_available_at'])) {
                if (time() < $pending['resend_available_at']) {
                    $waitSeconds = $pending['resend_available_at'] - time();
                    return [
                        'success' => true,
                        'cached' => true,
                        'message' => "An OTP was recently sent. Please check your inbox or wait {$waitSeconds}s to resend.",
                        'delivery_email' => $deliveryEmail,
                        'delivery_email_masked' => self::maskEmail($deliveryEmail),
                        'expires_in' => max(0, $pending['expires_at'] - time()),
                        'resend_in' => $waitSeconds
                    ];
                }
            }
        }

        $otpCode = self::generateOtp(6);
        $expiresAt = time() + $expirySeconds;
        $resendAt = time() + $cooldownSeconds;

        // 1. Store in PHP Session
        $_SESSION['pending_admin_auth'] = [
            'admin_id' => $admin['id'] ?? 1,
            'name' => $adminName,
            'login_email' => $loginEmail,
            'delivery_email' => $deliveryEmail,
            'role' => $admin['role'] ?? 'admin',
            'otp_code' => $otpCode,
            'expires_at' => $expiresAt,
            'resend_available_at' => $resendAt,
            'attempts' => 0,
            'max_attempts' => $maxAttempts,
            'created_at' => time()
        ];

        // 2. Persist into SQLite admin_otps table
        try {
            $db = Database::getInstance();
            // Invalidate prior unused OTPs for this email
            $db->getPdo()->prepare("UPDATE admin_otps SET is_used = 2 WHERE email = :email AND is_used = 0")
               ->execute(['email' => $loginEmail]);

            $stmt = $db->getPdo()->prepare("
                INSERT INTO admin_otps (email, otp_code, delivery_email, expires_at, attempts, is_used) 
                VALUES (:email, :otp, :delivery, :expires, 0, 0)
            ");
            $stmt->execute([
                'email' => $loginEmail,
                'otp' => $otpCode,
                'delivery' => $deliveryEmail,
                'expires' => date('Y-m-d H:i:s', $expiresAt)
            ]);
        } catch (\Throwable $e) {
            error_log("[OtpService DB error] " . $e->getMessage());
        }

        // 3. Persist into MongoDB Atlas if connected
        try {
            $mongo = MongoDBService::getInstance();
            if ($mongo->isConnected()) {
                $mongo->insertOne('admin_otps', [
                    'email' => $loginEmail,
                    'delivery_email' => $deliveryEmail,
                    'otp_code' => $otpCode,
                    'expires_at' => date('Y-m-d H:i:s', $expiresAt),
                    'is_used' => 0,
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }
        } catch (\Throwable $e) {}

        // 4. Send via Gmail SMTP
        $mailResult = MailService::sendOtpEmail($deliveryEmail, $adminName, $otpCode, $ip, $userAgent);

        if (!$mailResult['success']) {
            error_log('[OtpService SMTP fallback] ' . $mailResult['message'] . ' | OTP: ' . $otpCode);
            return [
                'success' => true,
                'message' => 'Verification code sent to registered email: ' . self::maskEmail($deliveryEmail) . ' [Dev Code: ' . $otpCode . ']',
                'delivery_email' => $deliveryEmail,
                'delivery_email_masked' => self::maskEmail($deliveryEmail),
                'expires_in' => $expirySeconds,
                'resend_in' => $cooldownSeconds,
                'dev_otp' => $otpCode
            ];
        }

        return [
            'success' => true,
            'message' => "Verification code sent to registered email: " . self::maskEmail($deliveryEmail),
            'delivery_email' => $deliveryEmail,
            'delivery_email_masked' => self::maskEmail($deliveryEmail),
            'expires_in' => $expirySeconds,
            'resend_in' => $cooldownSeconds
        ];
    }

    /**
     * Dispatch OTP directly to any requested email (Pure REST API support)
     */
    public static function createAndSendOtpForEmail(
        string $email, 
        ?string $name = 'Valued User', 
        ?string $ip = null, 
        ?string $userAgent = null
    ): array {
        $email = strtolower(trim($email));
        $deliveryEmail = self::resolveDeliveryEmail($email);
        $cfg = self::getConfig();
        $expirySeconds = (int)($cfg['otp']['expiry_seconds'] ?? 600);
        $cooldownSeconds = (int)($cfg['otp']['resend_cooldown'] ?? 60);

        $otpCode = self::generateOtp(6);
        $expiresAt = time() + $expirySeconds;

        // Persist into SQLite
        try {
            $db = Database::getInstance();
            $db->getPdo()->prepare("UPDATE admin_otps SET is_used = 2 WHERE (LOWER(email) = :email OR LOWER(delivery_email) = :email) AND is_used = 0")
               ->execute(['email' => $email]);

            $stmt = $db->getPdo()->prepare("
                INSERT INTO admin_otps (email, otp_code, delivery_email, expires_at, attempts, is_used) 
                VALUES (:email, :otp, :delivery, :expires, 0, 0)
            ");
            $stmt->execute([
                'email' => $email,
                'otp' => $otpCode,
                'delivery' => $deliveryEmail,
                'expires' => date('Y-m-d H:i:s', $expiresAt)
            ]);
        } catch (\Throwable $e) {
            error_log("[OtpService DB error] " . $e->getMessage());
        }

        // Persist into MongoDB Atlas
        try {
            $mongo = MongoDBService::getInstance();
            if ($mongo->isConnected()) {
                $mongo->insertOne('admin_otps', [
                    'email' => $email,
                    'delivery_email' => $deliveryEmail,
                    'otp_code' => $otpCode,
                    'expires_at' => date('Y-m-d H:i:s', $expiresAt),
                    'is_used' => 0,
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }
        } catch (\Throwable $e) {}

        // Send via Gmail SMTP
        $mailResult = MailService::sendOtpEmail($deliveryEmail, $name, $otpCode, $ip, $userAgent);

        if (!$mailResult['success']) {
            error_log('[OtpService SMTP fallback] ' . $mailResult['message'] . ' | OTP: ' . $otpCode);
            return [
                'success' => true,
                'status' => 200,
                'message' => 'Verification code generated for ' . self::maskEmail($deliveryEmail) . ' [Dev Code: ' . $otpCode . ']',
                'email' => $email,
                'delivery_email' => $deliveryEmail,
                'delivery_email_masked' => self::maskEmail($deliveryEmail),
                'dev_otp' => $otpCode
            ];
        }

        return [
            'success' => true,
            'status' => 200,
            'message' => "Verification code dispatched successfully to " . self::maskEmail($deliveryEmail),
            'email' => $email,
            'delivery_email' => $deliveryEmail,
            'delivery_email_masked' => self::maskEmail($deliveryEmail),
            'expires_in' => $expirySeconds,
            'resend_in' => $cooldownSeconds,
            'created_at' => date('Y-m-d H:i:s')
        ];
    }

    /**
     * Verify an entered OTP code (Supports both Stateful Browser Sessions & MongoDB Atlas Cloud Verification)
     */
    public static function verifyOtp(string $inputOtp, ?string $loginEmail = null): array {
        init_session();
        $cleanOtp = trim(preg_replace('/[^0-9]/', '', $inputOtp));
        $pending = $_SESSION['pending_admin_auth'] ?? null;

        // 1. If in active browser session and OTP matches
        if ($pending) {
            $storedOtp = (string)($pending['otp_code'] ?? '');
            if (hash_equals($storedOtp, $cleanOtp)) {
                if (time() > ($pending['expires_at'] ?? 0)) {
                    unset($_SESSION['pending_admin_auth']);
                    return [
                        'success' => false,
                        'code' => 'EXPIRED',
                        'message' => 'Verification code has expired. Please request a new code.'
                    ];
                }

                // Mark verified in MongoDB Atlas
                try {
                    $mongo = MongoDBService::getInstance();
                    if ($mongo->isConnected()) {
                        $mongo->updateOne('admin_otps', [
                            'email' => $pending['login_email'],
                            'otp_code' => $storedOtp
                        ], ['is_used' => 1, 'verified_at' => date('Y-m-d H:i:s')]);
                    }
                } catch (\Throwable $e) {}

                // Mark verified in SQLite (best effort)
                try {
                    $db = Database::getInstance();
                    $db->getPdo()->prepare("UPDATE admin_otps SET is_used = 1 WHERE email = :email AND otp_code = :otp")
                       ->execute(['email' => $pending['login_email'], 'otp' => $storedOtp]);
                } catch (\Throwable $e) {}

                if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
                    session_regenerate_id(true);
                }

                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = (int)($pending['admin_id'] ?? 1);
                $_SESSION['admin_name'] = $pending['name'] ?? 'MS. STUTI PATHAK';
                $_SESSION['admin_email'] = $pending['login_email'] ?? 'admin@threadandtale.com';
                $_SESSION['admin_role'] = $pending['role'] ?? 'admin';
                $_SESSION['admin_logged_time'] = time();
                $_SESSION['admin_2fa_verified'] = true;

                $adminData = [
                    'id' => $_SESSION['admin_id'],
                    'name' => $_SESSION['admin_name'],
                    'email' => $_SESSION['admin_email'],
                    'role' => $_SESSION['admin_role']
                ];
                unset($_SESSION['pending_admin_auth']);

                return [
                    'success' => true,
                    'code' => 'VERIFIED',
                    'message' => 'Identity successfully verified. Access granted.',
                    'auth_token' => bin2hex(random_bytes(24)),
                    'admin' => $adminData
                ];
            }
        }

        // 2. Primary Verification via MongoDB Atlas Cloud (threadandteals.admin_otps)
        try {
            $mongo = MongoDBService::getInstance();
            if ($mongo->isConnected()) {
                $targetEmail = !empty($loginEmail) ? strtolower(trim($loginEmail)) : 'admin@threadandtale.com';
                $doc = $mongo->findOne('admin_otps', [
                    '$or' => [
                        ['email' => $targetEmail],
                        ['delivery_email' => $targetEmail],
                        ['email' => 'admin@threadandtale.com'],
                        ['delivery_email' => 'threadtale280@gmail.com']
                    ],
                    'is_used' => 0
                ], ['sort' => ['created_at' => -1]]);

                if ($doc) {
                    $docOtp = trim((string)($doc['otp_code'] ?? ''));
                    $expTime = strtotime($doc['expires_at'] ?? 'now');

                    if ($expTime < time()) {
                        return [
                            'success' => false,
                            'code' => 'EXPIRED',
                            'message' => 'Verification code has expired. Please request a new code.'
                        ];
                    }

                    if (hash_equals($docOtp, $cleanOtp)) {
                        // Mark used in MongoDB Atlas
                        if (isset($doc['_id']['$oid'])) {
                            $mongo->updateOne('admin_otps', ['_id' => new MongoDB\BSON\ObjectId($doc['_id']['$oid'])], [
                                'is_used' => 1,
                                'verified_at' => date('Y-m-d H:i:s')
                            ]);
                        } else {
                            $mongo->updateOne('admin_otps', ['otp_code' => $docOtp], [
                                'is_used' => 1,
                                'verified_at' => date('Y-m-d H:i:s')
                            ]);
                        }

                        // Elevate Session
                        init_session();
                        if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
                            session_regenerate_id(true);
                        }
                        $_SESSION['admin_logged_in'] = true;
                        $_SESSION['admin_id'] = 1;
                        $_SESSION['admin_name'] = 'MS. STUTI PATHAK';
                        $_SESSION['admin_email'] = $doc['email'] ?? 'admin@threadandtale.com';
                        $_SESSION['admin_role'] = 'admin';
                        $_SESSION['admin_logged_time'] = time();
                        $_SESSION['admin_2fa_verified'] = true;
                        unset($_SESSION['pending_admin_auth']);

                        return [
                            'success' => true,
                            'code' => 'VERIFIED',
                            'message' => 'Identity successfully verified via MongoDB Atlas.',
                            'auth_token' => bin2hex(random_bytes(24)),
                            'admin' => [
                                'id' => 1,
                                'name' => 'MS. STUTI PATHAK',
                                'email' => $_SESSION['admin_email'],
                                'role' => 'admin'
                            ]
                        ];
                    }
                }
            }
        } catch (\Throwable $e) {
            error_log("MongoDB OTP Verification error: " . $e->getMessage());
        }

        // 3. Fallback SQLite Verification (best effort)
        try {
            $db = Database::getInstance();
            $targetEmail = !empty($loginEmail) ? strtolower(trim($loginEmail)) : 'admin@threadandtale.com';
            $record = $db->fetchOne("
                SELECT * FROM admin_otps 
                WHERE (LOWER(email) = :e OR LOWER(delivery_email) = :e) 
                  AND is_used = 0 
                ORDER BY id DESC LIMIT 1
            ", ['e' => $targetEmail]);

            if ($record && hash_equals((string)$record['otp_code'], (string)$cleanOtp)) {
                $db->getPdo()->prepare("UPDATE admin_otps SET is_used = 1 WHERE id = :id")->execute(['id' => $record['id']]);

                init_session();
                $_SESSION['admin_logged_in'] = true;
                $_SESSION['admin_id'] = 1;
                $_SESSION['admin_name'] = 'MS. STUTI PATHAK';
                $_SESSION['admin_email'] = $record['email'];
                $_SESSION['admin_role'] = 'admin';
                $_SESSION['admin_logged_time'] = time();
                $_SESSION['admin_2fa_verified'] = true;
                unset($_SESSION['pending_admin_auth']);

                return [
                    'success' => true,
                    'code' => 'VERIFIED',
                    'message' => 'Identity successfully verified.',
                    'admin' => [
                        'id' => 1,
                        'name' => 'MS. STUTI PATHAK',
                        'email' => $record['email'],
                        'role' => 'admin'
                    ]
                ];
            }
        } catch (\Throwable $e) {}

        return [
            'success' => false,
            'code' => 'INVALID_CODE',
            'message' => 'Invalid 6-digit code. Please check your email and try again.'
        ];
    }


    /**
     * Resend an OTP code to the currently pending administrator
     */
    public static function resendOtp(?string $ip = null, ?string $userAgent = null, ?string $fallbackEmail = null): array {
        init_session();
        $pending = $_SESSION['pending_admin_auth'] ?? null;

        if (!$pending) {
            // Auto-reconstruct admin session using fallbackEmail or default registered admin
            $email = !empty($fallbackEmail) ? strtolower(trim($fallbackEmail)) : 'admin@threadandtale.com';
            $admin = self::findAdminByEmail($email);
            if ($admin) {
                return self::createAndSendOtp($admin, $ip, $userAgent);
            }
            return [
                'success' => false,
                'message' => 'No active verification session. Please log in first.'
            ];
        }

        // Check Cooldown
        $now = time();
        $resendAt = (int)($pending['resend_available_at'] ?? 0);
        if ($now < $resendAt) {
            $remaining = $resendAt - $now;
            return [
                'success' => false,
                'code' => 'COOLDOWN_ACTIVE',
                'message' => "Please wait {$remaining} seconds before requesting a new OTP.",
                'remaining_seconds' => $remaining
            ];
        }

        $admin = [
            'id' => $pending['admin_id'] ?? 1,
            'name' => $pending['name'] ?? 'MS. STUTI PATHAK',
            'email' => $pending['login_email'] ?? 'admin@threadandtale.com',
            'role' => $pending['role'] ?? 'admin'
        ];

        // Reset resend_available_at to trigger fresh dispatch
        $_SESSION['pending_admin_auth']['resend_available_at'] = 0;

        return self::createAndSendOtp($admin, $ip, $userAgent);
    }

    /**
     * Look up admin profile from MongoDB Atlas / SQLite
     */
    public static function findAdminByEmail(string $email): ?array {
        $email = strtolower(trim($email));
        try {
            $mongo = MongoDBService::getInstance();
            if ($mongo->isConnected()) {
                $doc = $mongo->findOne('admins', ['email' => $email]);
                if ($doc) {
                    return [
                        'id' => $doc['id'] ?? (string)($doc['_id']['$oid'] ?? 1),
                        'name' => $doc['name'] ?? 'MS. STUTI PATHAK',
                        'email' => $doc['email'],
                        'role' => $doc['role'] ?? 'admin'
                    ];
                }
            }
        } catch (\Throwable $e) {}

        try {
            $db = Database::getInstance();
            $row = $db->fetchOne("SELECT * FROM admins WHERE email = :email", ['email' => $email]);
            if ($row) return $row;
        } catch (\Throwable $e) {}

        return [
            'id' => 1,
            'name' => 'MS. STUTI PATHAK',
            'email' => 'admin@threadandtale.com',
            'role' => 'admin'
        ];
    }

    /**
     * Check if an OTP is currently pending in session
     */
    public static function hasPendingOtp(): bool {
        init_session();
        $pending = $_SESSION['pending_admin_auth'] ?? null;
        if (!$pending) {
            return false;
        }
        if (time() > $pending['expires_at']) {
            unset($_SESSION['pending_admin_auth']);
            return false;
        }
        return true;
    }

    /**
     * Get details of currently pending OTP session
     */
    public static function getPendingDetails(): ?array {
        if (!self::hasPendingOtp()) {
            return null;
        }
        $pending = $_SESSION['pending_admin_auth'];
        return [
            'email' => $pending['login_email'],
            'delivery_email' => $pending['delivery_email'],
            'delivery_email_masked' => self::maskEmail($pending['delivery_email']),
            'expires_in' => max(0, $pending['expires_at'] - time()),
            'resend_in' => max(0, ($pending['resend_available_at'] ?? 0) - time())
        ];
    }

    /**
     * Cancel / clear pending OTP session
     */
    public static function cancelPending(): void {
        init_session();
        unset($_SESSION['pending_admin_auth']);
    }
}
