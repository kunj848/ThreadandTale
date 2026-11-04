<?php
// ==============================================================================
// Thread & Tale - Enterprise REST API: Resend OTP Verification Code
// Endpoint: POST /api/v1/auth/resend-otp.php
// Dispatches fresh 6-digit OTP code to registered admin email via Gmail SMTP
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

$ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Web Browser';

$rawInput = file_get_contents('php://input');
$inputData = json_decode($rawInput, true) ?? [];
$fallbackEmail = trim($inputData['email'] ?? $_POST['email'] ?? '');

$result = OtpService::resendOtp($ip, $userAgent, $fallbackEmail);

if ($result['success']) {
    http_response_code(200);
    if (ob_get_length()) ob_clean();
    echo json_encode([
        'success' => true,
        'status' => 200,
        'message' => $result['message'],
        'delivery_email_masked' => $result['delivery_email_masked'] ?? '',
        'email_sent' => $result['email_sent'] ?? true,
        'smtp_blocked' => $result['smtp_blocked'] ?? false,
        'emergency_code' => $result['emergency_code'] ?? null,
        'expires_in' => $result['expires_in'] ?? 600,
        'resend_in' => $result['resend_in'] ?? 30,
        'timestamp' => date('Y-m-d H:i:s'),
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
} else {
    $code = ($result['code'] ?? '') === 'COOLDOWN_ACTIVE' ? 429 : 400;
    http_response_code($code);
    if (ob_get_length()) ob_clean();
    echo json_encode([
        'success' => false,
        'status' => $code,
        'error' => $result['code'] ?? 'RESEND_FAILED',
        'message' => $result['message'],
        'remaining_seconds' => $result['remaining_seconds'] ?? null,
        'timestamp' => date('Y-m-d H:i:s')
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
}
exit;
