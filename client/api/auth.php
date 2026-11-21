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
// - /client/api/auth.php?action=google_auth
// - /client/api/auth.php?action=verify_google_otp
// - /client/api/auth.php?action=google_token_login
// ==============================================================================

if (!headers_sent()) {
    header('Content-Type: application/json; charset=UTF-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('Pragma: no-cache');
}

require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/services/UserAuthService.php';

$action = trim($_GET['action'] ?? $_POST['action'] ?? '');

// Global action rate limit (max 25 requests per 60 seconds per IP)
if (!UserAuthService::checkRateLimit('client_api_global', 25, 60)) {
    http_response_code(429);
    echo json_encode([
        'success' => false,
        'message' => 'Too many requests. For your security, please wait a moment before trying again.'
    ]);
    exit;
}

// Safely parse and sanitize incoming payload (supports both JSON body & form-encoded POST)
$input = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $rawBody = file_get_contents('php://input');
    $decoded = !empty($rawBody) ? json_decode($rawBody, true) : null;
    $input = is_array($decoded) ? $decoded : $_POST;
    $input = tt_sanitize_input($input);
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
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
            exit;
        }

        // Dedicated registration rate limit (5 attempts per 5 minutes per IP)
        if (!UserAuthService::checkRateLimit('register', 5, 300)) {
            http_response_code(429);
            echo json_encode(['success' => false, 'message' => 'Too many registration attempts. Please try again in a few minutes.']);
            exit;
        }

        $username = isset($input['username']) && is_string($input['username']) ? trim($input['username']) : '';
        $email = isset($input['email']) && is_string($input['email']) ? strtolower(trim($input['email'])) : '';
        $password = isset($input['password']) && is_string($input['password']) ? $input['password'] : '';
        $phone = isset($input['phone']) && is_string($input['phone']) ? trim($input['phone']) : '';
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
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
            exit;
        }

        // Dedicated OTP verification rate limit (10 attempts per 2 minutes)
        if (!UserAuthService::checkRateLimit('verify_otp', 10, 120)) {
            http_response_code(429);
            echo json_encode(['success' => false, 'message' => 'Too many verification attempts. Please wait a moment.']);
            exit;
        }

        $email = isset($input['email']) && is_string($input['email']) ? strtolower(trim($input['email'])) : '';
        $otp = isset($input['otp']) && is_string($input['otp']) ? trim($input['otp']) : '';

        if (empty($email) || empty($otp)) {
            echo json_encode(['success' => false, 'message' => 'Email address and 6-digit passcode are required.']);
            exit;
        }

        $result = UserAuthService::verifyOtp($email, $otp);
        echo json_encode($result);
        exit;

    case 'resend_otp':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
            exit;
        }

        // Dedicated Resend OTP rate limit (3 attempts per 3 minutes)
        if (!UserAuthService::checkRateLimit('resend_otp', 3, 180)) {
            http_response_code(429);
            echo json_encode(['success' => false, 'message' => 'Please wait before requesting another verification code.']);
            exit;
        }

        $email = isset($input['email']) && is_string($input['email']) ? strtolower(trim($input['email'])) : '';
        if (empty($email)) {
            echo json_encode(['success' => false, 'message' => 'Email address is required.']);
            exit;
        }

        $result = UserAuthService::resendOtp($email);
        echo json_encode($result);
        exit;

    case 'login':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
            exit;
        }

        // Dedicated login rate limit (10 attempts per 60 seconds per IP)
        if (!UserAuthService::checkRateLimit('login', 10, 60)) {
            http_response_code(429);
            echo json_encode(['success' => false, 'message' => 'Too many sign-in attempts. Please wait 1 minute before trying again.']);
            exit;
        }

        $email = isset($input['email']) && is_string($input['email']) ? trim($input['email']) : '';
        $password = isset($input['password']) && is_string($input['password']) ? $input['password'] : '';
        $remember = !empty($input['remember']);
        $turnstileToken = $input['cf_turnstile_response'] ?? null;

        if (empty($email) || empty($password)) {
            echo json_encode(['success' => false, 'message' => 'Invalid email/username or password.']);
            exit;
        }

        if (!UserAuthService::verifyTurnstile($turnstileToken)) {
            echo json_encode(['success' => false, 'message' => 'Bot challenge verification failed.']);
            exit;
        }

        $result = UserAuthService::login($email, $password, $remember);
        echo json_encode($result);
        exit;

    case 'google_auth':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
            exit;
        }

        $email = isset($input['email']) && is_string($input['email']) ? strtolower(trim($input['email'])) : '';
        $name = isset($input['name']) && is_string($input['name']) ? trim($input['name']) : '';
        $googleId = isset($input['google_id']) && is_string($input['google_id']) ? trim($input['google_id']) : '';
        $phone = isset($input['phone']) && is_string($input['phone']) ? trim($input['phone']) : '';

        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            echo json_encode(['success' => false, 'message' => 'Valid Google account email is required.']);
            exit;
        }

        $result = UserAuthService::initiateGoogleAuth($email, $name, $googleId, $phone);
        echo json_encode($result);
        exit;

    case 'verify_google_otp':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
            exit;
        }

        $email = isset($input['email']) && is_string($input['email']) ? strtolower(trim($input['email'])) : '';
        $otp = isset($input['otp']) && is_string($input['otp']) ? trim($input['otp']) : '';

        if (empty($email) || empty($otp)) {
            echo json_encode(['success' => false, 'message' => 'Email and verification code are required.']);
            exit;
        }

        $result = UserAuthService::verifyGoogleOtp($email, $otp);
        echo json_encode($result);
        exit;

    case 'google_token_login':
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
            exit;
        }

        $token = isset($input['access_token']) && is_string($input['access_token']) ? trim($input['access_token']) : '';
        if (empty($token)) {
            echo json_encode(['success' => false, 'message' => 'Google Access Token required.']);
            exit;
        }

        // Fetch user profile from Google UserInfo API
        $userInfoUrl = 'https://www.googleapis.com/oauth2/v3/userinfo';
        $ch = curl_init($userInfoUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Authorization: Bearer ' . $token,
            'Accept: application/json'
        ]);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        $userResponse = curl_exec($ch);
        curl_close($ch);

        $userData = !empty($userResponse) ? json_decode($userResponse, true) : null;
        if (empty($userData['email'])) {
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
            $tempPass = 'TT@' . random_int(1000, 9999) . '!G' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 3));
            $hashedPass = tt_hash_password($tempPass);

            $db->query(
                "INSERT INTO users (username, email, password_hash, customer_uid, raw_temp_pass, auth_provider, google_id, is_verified, created_at, updated_at) 
                 VALUES (:u, :e, :p, :c, :rtp, 'google', :gid, 1, datetime('now'), datetime('now'))",
                [
                    'u' => $username,
                    'e' => $email,
                    'p' => $hashedPass,
                    'c' => $custId,
                    'rtp' => $tempPass,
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
            $tempPass = !empty($user['raw_temp_pass']) ? $user['raw_temp_pass'] : ('TT@' . random_int(1000, 9999) . '!Atelier');

            $db->query(
                "UPDATE users SET is_verified = 1, auth_provider = 'google', google_id = :gid, customer_uid = :c, raw_temp_pass = :rtp, updated_at = datetime('now') WHERE id = :id",
                [
                    'gid' => $googleSub ?: ($user['google_id'] ?? ''),
                    'c' => $custId,
                    'rtp' => $tempPass,
                    'id'  => $user['id']
                ]
            );
            $user['customer_uid'] = $custId;
            $user['raw_temp_pass'] = $tempPass;
        }

        UserAuthService::establishSession($user);

        try {
            UserAuthService::syncUserToMongo($user);
        } catch (\Throwable $e) {}

        // Send Credentials Email to registered email address
        UserAuthService::sendCredentialsEmail($email, $user['username'], $custId, $tempPass, $isExistingUser ? 'login' : 'registration');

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
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
            exit;
        }
        UserAuthService::logout();
        echo json_encode(['success' => true, 'message' => 'Logged out successfully.']);
        exit;

    default:
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid action endpoint.']);
        exit;
}
