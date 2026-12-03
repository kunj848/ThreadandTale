<?php
// ==============================================================================
// REST API Endpoint: POST /api/v1/orders/mobile-otp.php
// Secure Server-Side Checkout Mobile Ownership OTP & Aadhaar Provider Status
// ==============================================================================

header('Content-Type: application/json; charset=utf-8');
require_once dirname(__DIR__, 3) . '/config/app.php';
require_once dirname(__DIR__, 3) . '/services/SmsService.php';

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || !is_array($input)) {
    $input = $_POST;
}

// 1. CSRF Protection
if (!empty($_SESSION['csrf_token'])) {
    $submittedCsrf = (string)($input['csrf_token'] ?? $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (empty($submittedCsrf) || !hash_equals((string)$_SESSION['csrf_token'], $submittedCsrf)) {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Invalid or expired security token. Please refresh the page.']);
        exit;
    }
}

$action = strtolower(trim((string)($input['action'] ?? 'send')));
$mobile = (string)($input['mobile'] ?? '');

$isValidIndianMobile = static function (string $num): bool {
    return preg_match('/^[6-9][0-9]{9}$/', $num) === 1;
};

// Aadhaar-linked mobile verification status check (UIDAI-compliant provider required)
if ($action === 'aadhaar_status') {
    $provider = trim((string)env('AADHAAR_KYC_PROVIDER', ''));
    $apiKey = trim((string)env('AADHAAR_API_KEY', ''));
    $configured = ($provider !== '' && $apiKey !== '');
    echo json_encode([
        'success' => true,
        'available' => $configured,
        'message' => $configured
            ? 'Authorized UIDAI-compliant verification provider configured.'
            : 'Aadhaar-linked mobile verification is currently unavailable.'
    ]);
    exit;
}

// Reset verification when user changes mobile number
if ($action === 'reset') {
    unset($_SESSION['checkout_mobile_otp'], $_SESSION['checkout_verified_mobile'], $_SESSION['checkout_verified_mobile_at'], $_SESSION['checkout_verified_mobile_method']);
    echo json_encode(['success' => true, 'message' => 'Mobile verification reset.']);
    exit;
}

if (!$isValidIndianMobile($mobile)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => strlen($mobile) > 0 && preg_match('/^[0-9]{1,9}$/', $mobile)
            ? 'Mobile number must contain exactly 10 digits.'
            : 'Please enter a valid 10-digit Indian mobile number.'
    ]);
    exit;
}

$ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
$now = time();

// Rate limit by IP + Mobile (max 6 requests per 10 minutes)
$rateDir = dirname(__DIR__, 3) . '/storage/mail_queue';
if (!is_dir($rateDir)) {
    @mkdir($rateDir, 0777, true);
}
$rateFile = $rateDir . '/otp_rate_' . md5($ip . '_' . $mobile) . '.json';

if ($action === 'send' || $action === 'resend') {
    $existing = $_SESSION['checkout_mobile_otp'] ?? null;
    if (is_array($existing) && ($existing['mobile'] ?? '') === $mobile && !empty($existing['resend_at']) && $now < (int)$existing['resend_at']) {
        $wait = (int)$existing['resend_at'] - $now;
        http_response_code(429);
        echo json_encode([
            'success' => false,
            'cooldown_remaining' => $wait,
            'message' => "Please wait {$wait} seconds before requesting another OTP."
        ]);
        exit;
    }

    $rateData = ['count' => 0, 'window_start' => $now];
    if (is_file($rateFile)) {
        $decodedRate = json_decode((string)@file_get_contents($rateFile), true);
        if (is_array($decodedRate) && ($now - (int)($decodedRate['window_start'] ?? 0)) < 600) {
            $rateData = $decodedRate;
        }
    }
    if ((int)$rateData['count'] >= 6) {
        http_response_code(429);
        echo json_encode([
            'success' => false,
            'message' => 'Too many OTP requests for this number. Please try again after 10 minutes.'
        ]);
        exit;
    }

    $otp = (string)random_int(100000, 999999);
    $smsRes = SmsService::sendOtpSms('+91' . $mobile, $otp);

    if (!empty($smsRes['simulated'])) {
        echo json_encode([
            'success' => false,
            'provider_configured' => false,
            'message' => 'SMS OTP provider is not configured in .env (FAST2SMS_API_KEY, TWILIO_SID, or SMS_WEBHOOK_URL required).'
        ]);
        exit;
    }

    if (empty($smsRes['success'])) {
        http_response_code(502);
        echo json_encode([
            'success' => false,
            'provider_configured' => true,
            'message' => $smsRes['message'] ?? 'Unable to send OTP SMS right now.'
        ]);
        exit;
    }

    $_SESSION['checkout_mobile_otp'] = [
        'mobile' => $mobile,
        'hash' => password_hash($otp, PASSWORD_DEFAULT),
        'expires_at' => $now + 300, // 5 minutes
        'resend_at' => $now + 45,   // 45 seconds cooldown
        'attempts' => 0,
        'max_attempts' => 5
    ];
    unset($_SESSION['checkout_verified_mobile'], $_SESSION['checkout_verified_mobile_at'], $_SESSION['checkout_verified_mobile_method']);

    $rateData['count'] = (int)$rateData['count'] + 1;
    @file_put_contents($rateFile, json_encode($rateData));

    echo json_encode([
        'success' => true,
        'provider_configured' => true,
        'cooldown_seconds' => 45,
        'expires_in_seconds' => 300,
        'message' => 'OTP sent to +91 ' . $mobile . '. Valid for 5 minutes.'
    ]);
    exit;
}

if ($action === 'verify') {
    $enteredOtp = trim((string)($input['otp'] ?? ''));
    $record = $_SESSION['checkout_mobile_otp'] ?? null;

    if (!is_array($record) || ($record['mobile'] ?? '') !== $mobile) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'No active OTP found for this mobile number. Please request a new OTP.']);
        exit;
    }

    if ($now > (int)($record['expires_at'] ?? 0)) {
        unset($_SESSION['checkout_mobile_otp']);
        http_response_code(400);
        echo json_encode(['success' => false, 'expired' => true, 'message' => 'OTP has expired after 5 minutes. Please request a new OTP.']);
        exit;
    }

    $attempts = (int)($record['attempts'] ?? 0);
    $maxAttempts = (int)($record['max_attempts'] ?? 5);
    if ($attempts >= $maxAttempts) {
        unset($_SESSION['checkout_mobile_otp']);
        http_response_code(429);
        echo json_encode(['success' => false, 'message' => 'Maximum 5 incorrect attempts exceeded. Please request a new OTP.']);
        exit;
    }

    if (!preg_match('/^[0-9]{6}$/', $enteredOtp) || !password_verify($enteredOtp, (string)($record['hash'] ?? ''))) {
        $_SESSION['checkout_mobile_otp']['attempts'] = $attempts + 1;
        $remaining = max(0, $maxAttempts - ($attempts + 1));
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'attempts_remaining' => $remaining,
            'message' => $remaining > 0
                ? "Invalid OTP. {$remaining} attempt(s) remaining."
                : 'Maximum 5 incorrect attempts exceeded. Please request a new OTP.'
        ]);
        exit;
    }

    // Invalidate OTP immediately after verification
    unset($_SESSION['checkout_mobile_otp']);
    $_SESSION['checkout_verified_mobile'] = $mobile;
    $_SESSION['checkout_verified_mobile_at'] = date('Y-m-d H:i:s');
    $_SESSION['checkout_verified_mobile_method'] = 'sms_otp';

    echo json_encode([
        'success' => true,
        'verified_mobile' => $mobile,
        'verified_at' => $_SESSION['checkout_verified_mobile_at'],
        'method' => 'sms_otp',
        'message' => 'Mobile Number Verified'
    ]);
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Invalid action.']);
