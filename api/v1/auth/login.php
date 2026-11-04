<?php
// ==============================================================================
// REST API: Admin Sign-In & Authentication
// Synchronizes Sign-In requests directly with MongoDB Atlas `admins` & `login_logs`
// ==============================================================================

ob_start();

header('Content-Type: application/json; charset=UTF-8');
require_once dirname(dirname(dirname(__DIR__))) . '/config/app.php';
require_once dirname(dirname(dirname(__DIR__))) . '/services/AuthService.php';
require_once dirname(dirname(dirname(__DIR__))) . '/services/MongoDBService.php';

// Accept JSON or form-encoded POST
$input = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $raw = file_get_contents('php://input');
    if (!empty($raw)) {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            $input = $decoded;
        }
    }
    if (empty($input)) {
        $input = $_POST;
    }
}

$email = strtolower(trim($input['email'] ?? ''));
$password = (string)($input['password'] ?? '');

if (empty($email) || empty($password)) {
    http_response_code(400);
    if (ob_get_length()) ob_clean();
    echo json_encode([
        'success' => false,
        'message' => 'Email and password are required.'
    ]);
    exit;
}

$mongo = MongoDBService::getInstance();
$clientIp = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown';

// 1. Process Authentication via AuthService
$authResult = AuthService::login($email, $password, true);

// 2. Log Authentication Attempt to MongoDB Atlas `login_logs`
try {
    if ($mongo->isConnected()) {
        $mongo->insertOne('login_logs', [
            'email' => $email,
            'success' => $authResult['success'],
            'status' => $authResult['success'] ? 'authenticated' : 'failed',
            'requires_otp' => !empty($authResult['requires_otp']),
            'ip_address' => $clientIp,
            'user_agent' => $userAgent,
            'attempted_at' => date('Y-m-d H:i:s')
        ]);

        // If successful, update or sync admin profile into MongoDB Atlas `admins` collection
        if ($authResult['success']) {
            $existingAdmin = $mongo->findOne('admins', ['email' => $email]);
            if ($existingAdmin) {
                // Update last login using updateOne
                $mongo->updateOne('admins', ['email' => $email], [
                    'last_login_at' => date('Y-m-d H:i:s'),
                    'last_login_ip' => $clientIp
                ]);
            } else {
                // Insert admin record in Atlas with password hash
                $mongo->insertOne('admins', [
                    'name' => 'Admin Administrator',
                    'email' => $email,
                    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
                    'role' => 'admin',
                    'last_login_at' => date('Y-m-d H:i:s'),
                    'last_login_ip' => $clientIp,
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }
        }
    }
} catch (Exception $e) {
    error_log("MongoDB Atlas Login Sync Warning: " . $e->getMessage());
}

if ($authResult['success']) {
    if (ob_get_length()) ob_clean();
    echo json_encode([
        'success' => true,
        'message' => $authResult['message'] ?? 'Sign-In successful.',
        'requires_otp' => !empty($authResult['requires_otp']),
        'delivery_email_masked' => $authResult['delivery_email_masked'] ?? null,
        'email_sent' => $authResult['email_sent'] ?? true,
        'smtp_blocked' => $authResult['smtp_blocked'] ?? false,
        'emergency_code' => $authResult['emergency_code'] ?? null,
        'expires_in' => $authResult['expires_in'] ?? 600,
        'resend_in' => $authResult['resend_in'] ?? 30,
        'redirect_url' => !empty($authResult['requires_otp']) ? null : base_url('admin/dashboard.php'),
        'atlas_synced' => $mongo->isConnected(),
            ]);
} else {
    http_response_code(401);
    if (ob_get_length()) ob_clean();
    echo json_encode([
        'success' => false,
        'message' => $authResult['message'],
        'locked' => !empty($authResult['locked']),
        'remaining_seconds' => $authResult['remaining_seconds'] ?? 0,
        'atlas_synced' => $mongo->isConnected()
    ]);
}
exit;
