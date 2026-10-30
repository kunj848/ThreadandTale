<?php
// ==============================================================================
// Thread & Tale - Production REST API: Verify OTP
// Endpoint: POST /api/verify-otp.php
// Validates 6-digit OTP code against database & elevates admin session
// Supports JSON payload, headers: X-API-KEY, Content-Type: application/json
// ==============================================================================

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

$origin = $_SERVER['HTTP_ORIGIN'] ?? '*';
header("Access-Control-Allow-Origin: {$origin}");
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-API-Key, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    echo json_encode(['status' => 'OK']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'status' => 405,
        'error' => 'Method Not Allowed',
        'message' => 'Only POST requests are supported on /api/verify-otp.php'
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/services/OtpService.php';

// Parse Request Payload
$rawInput = file_get_contents('php://input');
$payload = json_decode($rawInput, true);
if (!is_array($payload)) {
    $payload = $_POST;
}

$otpCode = trim((string)($payload['otp'] ?? $payload['otp_code'] ?? ''));
$email = trim(strtolower((string)($payload['email'] ?? 'admin@threadandtale.com')));

if (empty($otpCode)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'status' => 400,
        'error' => 'Bad Request',
        'message' => 'The 6-digit "otp" code is required.'
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

// Perform verification
$result = OtpService::verifyOtp($otpCode, $email);

if ($result['success']) {
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'status' => 200,
        'message' => $result['message'],
        'data' => [
            'email' => $email,
            'verified' => true,
            'auth_token' => $result['auth_token'] ?? ('tt_tok_' . bin2hex(random_bytes(24))),
            'redirect' => base_url('admin/dashboard.php'),
            'admin' => $result['admin'] ?? [
                'email' => $email,
                'role' => 'admin'
            ],
            'verified_at' => date('Y-m-d H:i:s')
        ]
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
} else {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'status' => 400,
        'error' => $result['code'] ?? 'INVALID_OTP',
        'message' => $result['message'],
        'remaining_attempts' => $result['remaining_attempts'] ?? null,
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
}
