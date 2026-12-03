<?php
// ==============================================================================
// Google OAuth 2.0 Official Callback Handler
// ==============================================================================

require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/services/UserAuthService.php';

init_session();

$clientId = env('GOOGLE_CLIENT_ID', '');
$clientSecret = env('GOOGLE_CLIENT_SECRET', '');
$redirectUri = base_url('client/api/google_callback.php');

$code = $_GET['code'] ?? '';
$error = $_GET['error'] ?? '';
$state = $_GET['state'] ?? '';

// Validate state against CSRF (mandatory when state was issued)
$sessionState = (string)($_SESSION['google_oauth_state'] ?? '');
if ($sessionState === '' || $state === '' || !hash_equals($sessionState, $state)) {
    header('Location: ' . base_url('client/index.php?auth_error=' . urlencode('Security validation failed (OAuth state mismatch). Please try again.')));
    exit;
}
unset($_SESSION['google_oauth_state']);

if (!empty($error) || empty($code)) {
    header('Location: ' . base_url('client/index.php?auth_error=' . urlencode($error ?: 'Google authentication was cancelled.')));
    exit;
}

// Exchange authorization code for access token via Google Token endpoint (TLS Verified)
$tokenUrl = 'https://oauth2.googleapis.com/token';
$postData = [
    'code'          => $code,
    'client_id'     => $clientId,
    'client_secret' => $clientSecret,
    'redirect_uri'  => $redirectUri,
    'grant_type'    => 'authorization_code'
];

$ch = curl_init($tokenUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
curl_setopt($ch, CURLOPT_TIMEOUT, 15);
$tokenResponse = curl_exec($ch);
curl_close($ch);

$tokenData = json_decode((string)$tokenResponse, true);
$accessToken = $tokenData['access_token'] ?? '';
$idToken = $tokenData['id_token'] ?? '';

$email = '';
$name = '';
$googleSub = '';

if (!empty($accessToken)) {
    // Fetch profile from Google UserInfo endpoint (TLS Verified)
    $userInfoUrl = 'https://www.googleapis.com/oauth2/v3/userinfo';
    $ch = curl_init($userInfoUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $accessToken,
        'Accept: application/json'
    ]);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 2);
    curl_setopt($ch, CURLOPT_TIMEOUT, 15);
    $userResponse = curl_exec($ch);
    curl_close($ch);

    $userData = json_decode($userResponse, true);
    if (!empty($userData['email'])) {
        $email = strtolower(trim($userData['email']));
        $name = trim($userData['name'] ?? '');
        $googleSub = trim($userData['sub'] ?? '');
    }
} elseif (!empty($idToken)) {
    // Decode ID token payload fallback
    $parts = explode('.', $idToken);
    if (count($parts) >= 2) {
        $payload = json_decode(base64_decode(str_replace(['-', '_'], ['+', '/'], $parts[1])), true);
        if (!empty($payload['email'])) {
            $email = strtolower(trim($payload['email']));
            $name = trim($payload['name'] ?? '');
            $googleSub = trim($payload['sub'] ?? '');
        }
    }
}

if (empty($email)) {
    header('Location: ' . base_url('client/index.php?auth_error=' . urlencode('Failed to retrieve verified Google profile.')));
    exit;
}

// Ensure database connection
$db = Database::getInstance();
$user = $db->fetchOne("SELECT * FROM users WHERE LOWER(email) = :e", ['e' => $email]);

if (!$user) {
    // Auto-register new client from Google
    $username = !empty($name) ? $name : explode('@', $email)[0];
    $custId = 'TT-USER-' . strtoupper(substr(md5(uniqid($email, true)), 0, 6));
    $tempPass = 'TT@' . random_int(1000, 9999) . '!G' . strtoupper(substr(bin2hex(random_bytes(2)), 0, 3));
    $hashAlgo = defined('PASSWORD_ARGON2ID') ? PASSWORD_ARGON2ID : PASSWORD_DEFAULT;
    $hashedPass = password_hash($tempPass, $hashAlgo);

    $db->insert('users', [
        'username'      => $username,
        'email'         => $email,
        'customer_uid'  => $custId,
        'password_hash' => $hashedPass,
        'raw_temp_pass' => null,
        'auth_provider' => 'google',
        'is_verified'   => 1,
        'created_at'    => date('Y-m-d H:i:s'),
        'updated_at'    => date('Y-m-d H:i:s')
    ]);

    $user = $db->fetchOne("SELECT * FROM users WHERE LOWER(email) = :e", ['e' => $email]);
} else {
    // Existing client - update provider status
    $db->update('users', [
        'is_verified'   => 1,
        'auth_provider' => 'google',
        'last_login_at' => date('Y-m-d H:i:s'),
        'updated_at'    => date('Y-m-d H:i:s')
    ], 'id = :id', ['id' => $user['id']]);

    $user = $db->fetchOne("SELECT * FROM users WHERE id = :id", ['id' => $user['id']]);
}

// Establish complete secure session
UserAuthService::establishSession($user);

// Real-time synchronization to MongoDB Atlas
try {
    UserAuthService::syncUserToMongo($user);
} catch (\Throwable $mEx) {
    error_log("[Google Callback Mongo Sync Error] " . $mEx->getMessage());
}

header('Location: ' . base_url('client/index.php?auth_success=1'));
exit;

