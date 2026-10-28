<?php
// ==============================================================================
// Thread & Tale - Enterprise REST API: Admin Authentication
// Endpoint: POST /api/v1/auth/login.php
// Directly authenticates against and logs events to MongoDB Atlas
// ==============================================================================

header('Content-Type: application/json; charset=UTF-8');
header('X-Content-Type-Options: nosniff');
// Handle CORS & Origin dynamically for browser fetch
$origin = $_SERVER['HTTP_ORIGIN'] ?? '';
if (!empty($origin)) {
    header("Access-Control-Allow-Origin: {$origin}");
    header('Access-Control-Allow-Credentials: true');
} else {
    header('Access-Control-Allow-Origin: *');
}
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-CSRF-Token');

// Handle CORS Preflight
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    echo json_encode(['status' => 'OK']);
    exit;
}

// Ensure POST only
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'status' => 405,
        'error' => 'Method Not Allowed',
        'message' => 'Only POST requests are supported on this endpoint.'
    ], JSON_PRETTY_PRINT);
    exit;
}

require_once dirname(__DIR__, 3) . '/config/app.php';
require_once dirname(__DIR__, 3) . '/services/AuthService.php';
require_once dirname(__DIR__, 3) . '/services/MongoDBService.php';

// Parse incoming request (JSON or Form-data)
$rawBody = file_get_contents('php://input');
$payload = json_decode($rawBody, true);

if (!is_array($payload)) {
    $payload = $_POST;
}

$email = trim(strtolower($payload['email'] ?? ''));
$password = (string)($payload['password'] ?? '');
$ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';
$userAgent = $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown Client';
$timestamp = date('Y-m-d H:i:s');

// 1. Validate Input
if (empty($email) || empty($password)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'status' => 400,
        'error' => 'Bad Request',
        'message' => 'Both email and password are required fields.'
    ], JSON_PRETTY_PRINT);
    exit;
}

// 2. Perform Authentication via AuthService
$authResult = AuthService::login($email, $password);
$mongo = MongoDBService::getInstance();

// 3. Store Login Event Directly Into MongoDB Atlas collection 'login_logs'
$logEntry = [
    'email' => $email,
    'ip_address' => $ip,
    'user_agent' => $userAgent,
    'status' => $authResult['success'] ? 'SUCCESS' : (!empty($authResult['locked']) ? 'NETWORK_JAMMER_ENGAGED' : 'FAILED'),
    'message' => $authResult['message'] ?? ($authResult['success'] ? 'Authenticated successfully' : 'Authentication failed'),
    'database' => 'MongoDB Atlas (threadandteals)',
    'created_at' => $timestamp
];

$storedLogId = null;
if ($mongo->isConnected()) {
    $storedLogId = $mongo->insertOne('login_logs', $logEntry);

    // If login is successful, update admin record with last_login timestamp and IP
    if ($authResult['success']) {
        $mongo->updateOne('admins', ['email' => $email], [
            'last_login_at' => $timestamp,
            'last_login_ip' => $ip,
            'failed_login_attempts' => 0
        ]);
    }
} else {
    // If Apache web process doesn't have native MongoDB loaded yet, dispatch via PHP CLI bridge
    $payloadB64 = base64_encode(json_encode($logEntry));
    $bridgeScript = dirname(__DIR__, 3) . '/services/record_login_cli.php';
    if (file_exists($bridgeScript)) {
        if (PHP_OS_FAMILY === 'Windows') {
            exec("php \"{$bridgeScript}\" \"{$payloadB64}\" > NUL 2>&1");
        } else {
            exec("php \"{$bridgeScript}\" \"{$payloadB64}\" > /dev/null 2>&1 &");
        }
        $storedLogId = 'Atlas-CLI-Bridge';
    }
}

// 4. Append to Live Terminal API Log file
$logLine = sprintf(
    "[%s] [REST API] %s %s | IP: %s | Email: %s | Status: %s | MongoDB Log ID: %s\n",
    $timestamp,
    $_SERVER['REQUEST_METHOD'],
    $_SERVER['REQUEST_URI'] ?? '/api/v1/auth/login.php',
    $ip,
    $email,
    $authResult['success'] ? '200 OK (AUTHENTICATED)' : '401/423 (REJECTED)',
    $storedLogId ?: 'Local'
);
@file_put_contents(dirname(__DIR__, 3) . '/logs/api.log', $logLine, FILE_APPEND);

// Ensure session data is saved immediately
if (session_status() === PHP_SESSION_ACTIVE) {
    session_write_close();
}

// 5. Output JSON API Response
if ($authResult['success']) {
    http_response_code(200);
    echo json_encode([
        'success' => true,
        'status' => 200,
        'message' => 'Authentication successful via MongoDB Atlas.',
        'database' => [
            'provider' => 'MongoDB Atlas',
            'cluster' => 'ThreadandTeals',
            'database' => $mongo->getDatabaseName(),
            'event_logged' => true,
            'log_id' => $storedLogId
        ],
        'redirect' => base_url('admin/dashboard.php'),
        'admin' => [
            'id' => $authResult['admin']['id'] ?? 1,
            'name' => $authResult['admin']['name'] ?? 'Administrator',
            'email' => $email,
            'role' => $authResult['admin']['role'] ?? 'admin',
            'last_login' => $timestamp
        ],
        'timestamp' => $timestamp
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
} else {
    $isJammer = !empty($authResult['locked']);
    $statusCode = $isJammer ? 429 : 401; // 429 Too Many Requests / Jammed
    http_response_code($statusCode);
    echo json_encode([
        'success' => false,
        'status' => $statusCode,
        'error' => $isJammer ? 'Network Jammed' : 'Unauthorized',
        'jammer_active' => $isJammer,
        'message' => $authResult['message'],
        'locked' => $isJammer,
        'remaining_seconds' => $authResult['remaining_seconds'] ?? 0,
        'database' => [
            'provider' => 'MongoDB Atlas',
            'event_logged' => true,
            'log_id' => $storedLogId
        ],
        'timestamp' => $timestamp
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
}
