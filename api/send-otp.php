<?php
// ==============================================================================
// Thread & Tale - Production REST API: Send OTP
// Endpoint: POST /api/send-otp.php
// Dispatches a 6-digit OTP code to registered email via Gmail SMTP (Google Passkey)
// Supports JSON payload, headers: X-API-KEY, Content-Type: application/json
// ==============================================================================

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/rbac.php';
require_once dirname(__DIR__) . '/services/AuthService.php';
require_once dirname(__DIR__) . '/services/OtpService.php';

tt_apply_cors(['POST', 'OPTIONS']);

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
        'message' => 'Only POST requests are supported on /api/send-otp.php'
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

tt_rate_limit('api_send_otp', 10, 60);

// Parse bounded request payload (max 64KB)
$payload = tt_read_json_body(65536);
if (empty($payload)) {
    $payload = $_POST;
}

// Enforce authenticated admin session OR timing-safe configured API Key (never leak expected key!)
tt_require_admin_or_api_key(null, false, $payload);

$email = trim((string)($payload['email'] ?? 'admin@threadandtale.com'));
$name = trim((string)($payload['name'] ?? 'Thread & Tale Administrator'));

if (empty($email)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'status' => 400,
        'error' => 'Bad Request',
        'message' => 'The "email" field is required in JSON payload.'
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

$ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'REST-API-Client/2.0';

// Dispatch OTP via Gmail SMTP
$result = OtpService::createAndSendOtpForEmail($email, $name, $ip, $userAgent);

$statusCode = $result['status'] ?? ($result['success'] ? 200 : 400);
http_response_code($statusCode);

echo json_encode([
    'success' => $result['success'],
    'status' => $statusCode,
    'message' => $result['message'],
    'data' => [
        'email' => $email,
        'delivery_email' => $result['delivery_email'] ?? $email,
        'delivery_email_masked' => $result['delivery_email_masked'] ?? '',
        'expires_in' => $result['expires_in'] ?? 600,
        'resend_in' => $result['resend_in'] ?? 60,
        'created_at' => $result['created_at'] ?? date('Y-m-d H:i:s')
    ]
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
