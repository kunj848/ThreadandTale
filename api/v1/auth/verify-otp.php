<?php
// ==============================================================================
// Thread & Tale - Enterprise REST API: OTP Verification
// Endpoint: POST /api/v1/auth/verify-otp.php
// Validates 6-digit OTP code, elevates session, and logs audit events
// ==============================================================================

ob_start();

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (!empty($origin)) {
    header("Access-Control-Allow-Origin: {$origin}");
    header('Access-Control-Allow-Credentials: true');
} else {
    header('Access-Control-Allow-Origin: *');
}
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-CSRF-Token');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    if (ob_get_length()) ob_clean();
    echo json_encode(['status' => 'OK']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    if (ob_get_length()) ob_clean();
    echo json_encode([
        'success' => false,
        'status' => 405,
        'error' => 'Method Not Allowed',
        'message' => 'Only POST requests are supported on this endpoint.'
    ], JSON_PRETTY_PRINT);
    exit;
}

require_once dirname(__DIR__, 3) . '/config/app.php';
require_once dirname(__DIR__, 3) . '/services/OtpService.php';
require_once dirname(__DIR__, 3) . '/services/MongoDBService.php';

try {
    $rawBody = file_get_contents('php://input');
    $payload = json_decode($rawBody, true);
    if (!is_array($payload)) {
        $payload = $_POST;
    }

    $otpCode = trim((string)($payload['otp'] ?? $payload['otp_code'] ?? ''));
    $email = trim(strtolower((string)($payload['email'] ?? '')));

    if (empty($otpCode)) {
        http_response_code(400);
        if (ob_get_length()) ob_clean();
        echo json_encode([
            'success' => false,
            'status' => 400,
            'error' => 'Bad Request',
            'message' => 'The 6-digit OTP verification code is required.'
        ], JSON_PRETTY_PRINT);
        exit;
    }

    $verifyResult = OtpService::verifyOtp($otpCode, !empty($email) ? $email : null);
    $mongo = MongoDBService::getInstance();
    $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
    $timestamp = date('Y-m-d H:i:s');

    if ($verifyResult['success']) {
        // Log successful OTP verification to MongoDB Atlas
        if ($mongo->isConnected()) {
            try {
                $mongo->insertOne('login_logs', [
                    'email' => $verifyResult['admin']['email'] ?? $email,
                    'delivery_email' => $verifyResult['admin']['delivery_email'] ?? '',
                    'ip_address' => $ip,
                    'status' => 'SUCCESS_2FA',
                    'message' => 'Two-factor OTP authentication verified successfully.',
                    'database' => 'MongoDB Atlas (threadandteals)',
                    'created_at' => $timestamp
                ]);
            } catch (\Throwable $e) {}
        }

        http_response_code(200);
        if (ob_get_length()) ob_clean();
        echo json_encode([
            'success' => true,
            'status' => 200,
            'message' => 'Two-factor authentication successful. Access granted.',
            'redirect' => base_url('admin/dashboard.php'),
            'admin' => $verifyResult['admin'],
            'timestamp' => $timestamp
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    } else {
        http_response_code(400);
        if (ob_get_length()) ob_clean();
        echo json_encode([
            'success' => false,
            'status' => 400,
            'error' => $verifyResult['code'] ?? 'VERIFICATION_FAILED',
            'message' => $verifyResult['message'],
            'remaining_attempts' => $verifyResult['remaining_attempts'] ?? null,
            'timestamp' => $timestamp
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    }
} catch (\Throwable $e) {
    http_response_code(500);
    if (ob_get_length()) ob_clean();
    echo json_encode([
        'success' => false,
        'status' => 500,
        'error' => 'SERVER_ERROR',
        'message' => 'Verification server error: ' . $e->getMessage()
    ], JSON_PRETTY_PRINT);
}
exit;
