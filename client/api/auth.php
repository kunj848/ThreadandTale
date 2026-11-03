<?php
// ==============================================================================
// Thread & Tale - Client Authentication API
// Provides REST endpoints for:
// - /client/api/auth.php?action=check_status
// - /client/api/auth.php?action=register
// - /client/api/auth.php?action=login
// - /client/api/auth.php?action=verify_otp
// - /client/api/auth.php?action=resend_otp
// - /client/api/auth.php?action=logout
// ==============================================================================

header('Content-Type: application/json; charset=UTF-8');
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/services/UserAuthService.php';

$action = $_GET['action'] ?? $_POST['action'] ?? '';

// Rate limiting check
if (!UserAuthService::checkRateLimit($action, 20, 60)) {
    echo json_encode([
        'success' => false,
        'message' => 'Too many requests. Please slow down and try again shortly.'
    ]);
    exit;
}

switch ($action) {
    case 'check_status':
        echo json_encode([
            'success' => true,
            'is_logged_in' => UserAuthService::check(),
            'user' => UserAuthService::user()
        ]);
        exit;

    case 'register':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $username = trim($input['username'] ?? '');
        $email = trim($input['email'] ?? '');
        $password = $input['password'] ?? '';
        $phone = trim($input['phone'] ?? '');
        $turnstileToken = $input['cf_turnstile_response'] ?? null;

        if (!UserAuthService::verifyTurnstile($turnstileToken)) {
            echo json_encode(['success' => false, 'message' => 'Bot challenge validation failed. Please refresh.']);
            exit;
        }

        $result = UserAuthService::register($username, $email, $password, $phone);
        echo json_encode($result);
        exit;

    case 'verify_otp':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $email = trim($input['email'] ?? '');
        $otp = trim($input['otp'] ?? '');

        $result = UserAuthService::verifyOtp($email, $otp);
        echo json_encode($result);
        exit;

    case 'resend_otp':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $email = trim($input['email'] ?? '');

        $result = UserAuthService::resendOtp($email);
        echo json_encode($result);
        exit;

    case 'login':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $email = trim($input['email'] ?? '');
        $password = $input['password'] ?? '';
        $remember = !empty($input['remember']);
        $turnstileToken = $input['cf_turnstile_response'] ?? null;

        if (!UserAuthService::verifyTurnstile($turnstileToken)) {
            echo json_encode(['success' => false, 'message' => 'Bot challenge verification failed.']);
            exit;
        }

        $result = UserAuthService::login($email, $password, $remember);
        echo json_encode($result);
        exit;

    case 'google_auth':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $email = trim($input['email'] ?? '');
        $name = trim($input['name'] ?? '');
        $googleId = trim($input['google_id'] ?? '');

        if (empty($email)) {
            echo json_encode(['success' => false, 'message' => 'Google account email is required.']);
            exit;
        }

        $result = UserAuthService::initiateGoogleAuth($email, $name, $googleId);
        echo json_encode($result);
        exit;

    case 'verify_google_otp':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $email = trim($input['email'] ?? '');
        $otp = trim($input['otp'] ?? '');

        $result = UserAuthService::verifyGoogleOtp($email, $otp);
        echo json_encode($result);
        exit;

    case 'logout':
        UserAuthService::logout();
        echo json_encode(['success' => true, 'message' => 'Logged out successfully.']);
        exit;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action endpoint.']);
        exit;
}

