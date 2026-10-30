<?php
// ==============================================================================
// Thread & Tale - Production REST API: Send OTP
// Endpoint: POST /api/send-otp.php
// Dispatches a 6-digit OTP code to registered email via Gmail SMTP (Google Passkey)
// Supports JSON payload, headers: X-API-KEY, Content-Type: application/json
// ==============================================================================

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');

// CORS Support for all clients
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
        'message' => 'Only POST requests are supported on /api/send-otp.php'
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

// Optional API Key Verification
$apiKeyRequired = env('API_AUTH_REQUIRED', false);
if ($apiKeyRequired) {
    $configuredKey = env('API_KEY', 'tt_live_2026_wumpgpcknkpfblza_sec');
    $providedKey = $_SERVER['HTTP_X_API_KEY'] ?? $_SERVER['HTTP_AUTHORIZATION'] ?? ($payload['api_key'] ?? '');
    $providedKey = str_replace('Bearer ', '', $providedKey);

    if (empty($providedKey) || $providedKey !== $configuredKey) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'status' => 401,
            'error' => 'Unauthorized',
            'message' => 'Invalid or missing API Key. Pass header "X-API-Key: ' . $configuredKey . '"'
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }
}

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
