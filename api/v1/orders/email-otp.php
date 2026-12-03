<?php
// ==============================================================================
// REST API Endpoint: POST /api/v1/orders/email-otp.php
// Google / Registered Account Email OTP Verification for Checkout
// ==============================================================================

header('Content-Type: application/json; charset=utf-8');
require_once dirname(__DIR__, 3) . '/config/app.php';
require_once dirname(__DIR__, 3) . '/services/UserAuthService.php';
require_once dirname(__DIR__, 3) . '/services/MailService.php';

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

if ($action === 'reset') {
    unset(
        $_SESSION['checkout_email_otp'],
        $_SESSION['checkout_verified_email'],
        $_SESSION['checkout_verified_email_at'],
        $_SESSION['checkout_verified_email_uid']
    );
    echo json_encode(['success' => true, 'message' => 'Email verification state cleared.']);
    exit;
}

// 2. Server-side Authenticated User & Registered Email Detection (NEVER trust frontend email)
$user = UserAuthService::user();
if (!$user || empty($user['email'])) {
    http_response_code(401);
    echo json_encode([
        'success' => false,
        'need_auth' => true,
        'message' => 'Please sign in with Google or your verified account to receive a checkout Email OTP.'
    ]);
    exit;
}

$sessionEmail = strtolower(trim((string)$user['email']));
$sessionUid = (string)($user['id'] ?? '');
$customerRecord = UserAuthService::getCustomerById($sessionEmail);
$customerName = trim((string)($customerRecord['username'] ?? ($user['username'] ?? 'Customer')));
$isAccountVerified = ((int)($customerRecord['is_verified'] ?? ($user['is_verified'] ?? 0)) === 1);

if (!filter_var($sessionEmail, FILTER_VALIDATE_EMAIL) || !$isAccountVerified) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'need_auth' => true,
        'message' => 'Please complete email verification or sign in with Google before requesting a checkout OTP.'
    ]);
    exit;
}

$now = time();
$ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
$rateDir = dirname(__DIR__, 3) . '/storage/mail_queue';
if (!is_dir($rateDir)) {
    @mkdir($rateDir, 0777, true);
}
$rateFile = $rateDir . '/email_otp_rate_' . md5($ip . '_' . $sessionEmail) . '.json';

if ($action === 'send' || $action === 'resend') {
    $existing = $_SESSION['checkout_email_otp'] ?? null;
    if (
        is_array($existing)
        && ($existing['email'] ?? '') === $sessionEmail
        && !empty($existing['resend_at'])
        && $now < (int)$existing['resend_at']
    ) {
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
            'message' => 'Too many OTP requests. Please try again after 10 minutes.'
        ]);
        exit;
    }

    // Generate cryptographically secure 6-digit OTP and invalidate any previous OTP / verification
    $otp = (string)random_int(100000, 999999);
    $_SESSION['checkout_email_otp'] = [
        'email' => $sessionEmail,
        'uid' => $sessionUid,
        'hash' => password_hash($otp, PASSWORD_DEFAULT),
        'expires_at' => $now + 300, // 5 minutes
        'resend_at' => $now + 60,   // 60 seconds cooldown
        'attempts' => 0,
        'max_attempts' => 5
    ];
    unset($_SESSION['checkout_verified_email'], $_SESSION['checkout_verified_email_at'], $_SESSION['checkout_verified_email_uid']);

    $mailRes = MailService::sendCheckoutOtpEmail($sessionEmail, $customerName, $otp);
    if (empty($mailRes['success'])) {
        unset($_SESSION['checkout_email_otp']);
        http_response_code(502);
        echo json_encode([
            'success' => false,
            'message' => $mailRes['message'] ?? 'Unable to deliver verification email. Please check SMTP configuration.'
        ]);
        exit;
    }

    $rateData['count'] = (int)$rateData['count'] + 1;
    @file_put_contents($rateFile, json_encode($rateData));

    echo json_encode([
        'success' => true,
        'destination_email' => $sessionEmail,
        'cooldown_seconds' => 60,
        'expires_in_seconds' => 300,
        'message' => 'OTP sent successfully.'
    ]);
    exit;
}

if ($action === 'verify') {
    $enteredOtp = trim((string)($input['otp'] ?? ''));
    $record = $_SESSION['checkout_email_otp'] ?? null;

    if (!is_array($record) || ($record['email'] ?? '') !== $sessionEmail || ($record['uid'] ?? '') !== $sessionUid) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'No active OTP found for your account. Please click Send Email OTP.']);
        exit;
    }

    if ($now > (int)($record['expires_at'] ?? 0)) {
        unset($_SESSION['checkout_email_otp']);
        http_response_code(400);
        echo json_encode(['success' => false, 'expired' => true, 'message' => 'OTP expired.']);
        exit;
    }

    $attempts = (int)($record['attempts'] ?? 0);
    $maxAttempts = (int)($record['max_attempts'] ?? 5);
    if ($attempts >= $maxAttempts) {
        unset($_SESSION['checkout_email_otp']);
        http_response_code(429);
        echo json_encode(['success' => false, 'message' => 'Too many incorrect attempts.']);
        exit;
    }

    if (!preg_match('/^[0-9]{6}$/', $enteredOtp) || !password_verify($enteredOtp, (string)($record['hash'] ?? ''))) {
        $_SESSION['checkout_email_otp']['attempts'] = $attempts + 1;
        if (($attempts + 1) >= $maxAttempts) {
            unset($_SESSION['checkout_email_otp']);
            http_response_code(429);
            echo json_encode(['success' => false, 'message' => 'Too many incorrect attempts.']);
            exit;
        }
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid OTP.']);
        exit;
    }

    // Invalidate OTP immediately after successful verification & bind to current account/email
    unset($_SESSION['checkout_email_otp']);
    $_SESSION['checkout_verified_email'] = $sessionEmail;
    $_SESSION['checkout_verified_email_at'] = date('Y-m-d H:i:s');
    $_SESSION['checkout_verified_email_uid'] = $sessionUid;

    echo json_encode([
        'success' => true,
        'verified_email' => $sessionEmail,
        'verified_at' => $_SESSION['checkout_verified_email_at'],
        'message' => 'Email verification successful.'
    ]);
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'message' => 'Invalid action.']);
