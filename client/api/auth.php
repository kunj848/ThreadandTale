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

// Enforce strict rate limiting (file + IP backed) on client authentication actions
tt_rate_limit('client_auth_' . ($action ?: 'general'), 20, 60);

// Sanitize & read bounded payload (max 1MB) + verify CSRF for state-changing browser actions
$jsonInput = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $jsonInput = tt_read_json_body(1048576);
    $_POST = tt_sanitize_input($_POST);
    if (!empty($_SESSION['csrf_token']) && in_array($action, ['register', 'login', 'verify_otp', 'resend_otp', 'google_auth', 'verify_google_otp', 'google_token_login', 'logout'], true)) {
        tt_verify_csrf($jsonInput);
    }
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
        $phone = trim($input['phone'] ?? '');

        if (empty($email)) {
            echo json_encode(['success' => false, 'message' => 'Google account email is required.']);
            exit;
        }

        $result = UserAuthService::initiateGoogleAuth($email, $name, $googleId, $phone);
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

    case 'google_token_login':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
            exit;
        }

        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $token = trim($input['access_token'] ?? '');
        if (empty($token)) {
            echo json_encode(['success' => false, 'message' => 'Google Access Token required.']);
            exit;
        }

        // Fetch user profile from Google UserInfo API with TLS certificate verification enabled
        $userInfoUrl = 'https://www.googleapis.com/oauth2/v3/userinfo';
        $ch = curl_init($userInfoUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $token,
            'Accept: application/json'
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        $userResponse = curl_exec($ch);
        curl_close($ch);

        $userData = json_decode((string)$userResponse, true);
        if (empty($userData['email']) || empty($userData['email_verified'])) {
            echo json_encode(['success' => false, 'message' => 'Failed to verify Google profile.']);
            exit;
        }

        $email = strtolower(trim($userData['email']));
        $name = trim($userData['name'] ?? '');
        $googleSub = trim($userData['sub'] ?? '');

        $db = Database::getInstance();
        $user = $db->fetchOne("SELECT * FROM users WHERE LOWER(email) = :e", ['e' => $email]);

        if (!$user) {
            $username = !empty($name) ? $name : explode('@', $email)[0];
            $custId = UserAuthService::generate12DigitUniqueId();
            $randomPass = bin2hex(random_bytes(16));
            $hashAlgo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
            $hashedPass = password_hash($randomPass, $hashAlgo);

            $db->query(
                "INSERT INTO users (username, email, password_hash, customer_uid, raw_temp_pass, auth_provider, google_id, is_verified, created_at, updated_at) 
                 VALUES (:u, :e, :p, :c, NULL, 'google', :gid, 1, datetime('now'), datetime('now'))",
                [
                    'u' => $username,
                    'e' => $email,
                    'p' => $hashedPass,
                    'c' => $custId,
                    'gid' => $googleSub
                ]
            );
            $user = $db->fetchOne("SELECT * FROM users WHERE LOWER(email) = :e", ['e' => $email]);
            $isExistingUser = false;
        } else {
            $isExistingUser = true;
            $custId = (!empty($user['customer_uid']) && preg_match('/^\d{12}$/', $user['customer_uid']))
                ? $user['customer_uid']
                : UserAuthService::generate12DigitUniqueId();

            $db->query(
                "UPDATE users SET is_verified = 1, auth_provider = 'google', google_id = :gid, customer_uid = :c, raw_temp_pass = NULL, updated_at = datetime('now') WHERE id = :id",
                [
                    'gid' => $googleSub ?: ($user['google_id'] ?? ''),
                    'c' => $custId,
                    'id'  => $user['id']
                ]
            );
            $user['customer_uid'] = $custId;
            unset($user['raw_temp_pass']);
        }

        UserAuthService::establishSession($user);

        try {
            UserAuthService::syncUserToMongo($user);
        } catch (Exception $e) {}

        // Send Sign-In/Registration Email with 12-digit Client ID only (never plaintext password)
        UserAuthService::sendCredentialsEmail($email, $user['username'], $custId, '', $isExistingUser ? 'login' : 'registration');

        echo json_encode([
            'success' => true,
            'message' => 'Signed in with Google successfully.',
            'user' => [
                'id' => $user['id'],
                'username' => $user['username'],
                'email' => $user['email']
            ]
        ]);
        exit;

    case 'logout':
        UserAuthService::logout();
        echo json_encode(['success' => true, 'message' => 'Logged out successfully.']);
        exit;

    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action endpoint.']);
        exit;
}

