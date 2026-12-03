<?php
// ==============================================================================
// Thread & Tale - Application Core Configuration & Security Helpers
// ==============================================================================

// Ensure standard error reporting
error_reporting(E_ALL);
ini_set('display_errors', '0');
ini_set('log_errors', '1');

// Simple .env Loader
function load_env($filePath) {
    if (!file_exists($filePath)) {
        return;
    }
    $lines = file($filePath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '' || str_starts_with($line, '#')) {
            continue;
        }
        $parts = explode('=', $line, 2);
        if (count($parts) === 2) {
            $name = trim($parts[0]);
            $value = trim($parts[1]);
            // Remove quotes if present
            if ((str_starts_with($value, '"') && str_ends_with($value, '"')) ||
                (str_starts_with($value, "'") && str_ends_with($value, "'"))) {
                $value = substr($value, 1, -1);
            }
            if (!array_key_exists($name, $_SERVER) && !array_key_exists($name, $_ENV)) {
                putenv("{$name}={$value}");
                $_ENV[$name] = $value;
                $_SERVER[$name] = $value;
            }
        }
    }
}

// Load environment configurations
if (file_exists(dirname(__DIR__) . '/.env')) {
    load_env(dirname(__DIR__) . '/.env');
}
if (file_exists(dirname(__DIR__) . '/.env.production')) {
    load_env(dirname(__DIR__) . '/.env.production');
}

// Load Central Security Kernel (Cookies, Headers, CSRF, NoSQL Defense, Rate Limits)
require_once __DIR__ . '/security.php';

// Helper to read env variables
function env($key, $default = null) {
    $val = getenv($key);
    if ($val === false) {
        $val = $_ENV[$key] ?? $_SERVER[$key] ?? $default;
    }
    if ($val === 'true' || $val === '(true)') return true;
    if ($val === 'false' || $val === '(false)') return false;
    if ($val === 'null' || $val === '(null)') return null;
    return $val;
}

// Global Application Constants
define('APP_NAME', env('APP_NAME', 'Thread & Tale'));
define('APP_TAGLINE', 'Fashion Stories for Every You');
define('APP_ENV', env('APP_ENV', 'development'));
define('APP_DEBUG', env('APP_DEBUG', true));
define('ROOT_PATH', dirname(__DIR__));

// Detect Base URL
function base_url($path = '') {
    $host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost:8080';

    // Cloud / Cloudflare / Render / Production Reverse Proxy HTTPS Detection
    $cfVisitor = isset($_SERVER['HTTP_CF_VISITOR']) ? json_decode($_SERVER['HTTP_CF_VISITOR'], true) : null;
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
        || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
        || (isset($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower($_SERVER['HTTP_X_FORWARDED_SSL']) === 'on')
        || (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443)
        || (!empty($cfVisitor['scheme']) && $cfVisitor['scheme'] === 'https')
        || (strpos($host, 'threadtale.com') !== false)
        || (strpos($host, 'trycloudflare.com') !== false)
        || (strpos($host, 'onrender.com') !== false)
        || (strpos($host, 'vercel.app') !== false);

    $protocol = $isHttps ? "https://" : "http://";

    // Production Root Host Override (threadtale.com is always served at the canonical root)
    if (str_contains($host, 'threadtale.com')) {
        $base = $protocol . $host;
        return rtrim($base, '/') . '/' . ltrim($path, '/');
    }
    
    // Auto-detect if root or subfolder based on current script URL or request URI
    $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
    $requestUri = $_SERVER['REQUEST_URI'] ?? '';
    $projectDirName = basename(ROOT_PATH);
    
    if (strpos($scriptDir, '/s_website') !== false || strpos($requestUri, '/s_website') !== false) {
        $base = $protocol . $host . '/s_website';
    } elseif (strpos($scriptDir, '/' . $projectDirName) !== false || strpos($requestUri, '/' . $projectDirName) !== false) {
        $base = $protocol . $host . '/' . $projectDirName;
    } else {
        $base = $protocol . $host;
    }
    
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

// Initialize secure session
function init_session() {
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        $host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? '';
        $isSecure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
            || (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https')
            || (isset($_SERVER['HTTP_X_FORWARDED_SSL']) && strtolower($_SERVER['HTTP_X_FORWARDED_SSL']) === 'on')
            || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443)
            || (strpos($host, 'onrender.com') !== false)
            || (strpos($host, 'vercel.app') !== false);
        
        @ini_set('session.use_only_cookies', '1');
        @ini_set('session.use_strict_mode', '1');
        
        @session_set_cookie_params([
            'lifetime' => 0, // Expire when browser closes
            'path' => '/',
            'domain' => '',
            'secure' => $isSecure,
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
        
        @session_start();
        
        // Idle session expiration check (2 hours)
        $idleLimit = 7200;
        if (isset($_SESSION['LAST_ACTIVITY']) && (time() - $_SESSION['LAST_ACTIVITY'] > $idleLimit)) {
            session_unset();
            session_destroy();
            @session_start();
        }
        $_SESSION['LAST_ACTIVITY'] = time();
    }
}

// Send standard security headers & Block third-party tracking cookies
function send_security_headers() {
    if (function_exists('tt_send_security_headers')) {
        tt_send_security_headers();
        return;
    }
    if (!headers_sent()) {
        header("X-Content-Type-Options: nosniff");
        header("X-Frame-Options: SAMEORIGIN");
        header("X-XSS-Protection: 1; mode=block");
        header("Referrer-Policy: strict-origin-when-cross-origin");
        header("Permissions-Policy: camera=(), microphone=(), geolocation=(), interest-cohort=(), browsing-topics=()");
    }
}

// Initialize session & security headers immediately
init_session();
send_security_headers();

// CSRF Token Generation & Verification
function csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field() {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

function csrf_verify() {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $token = $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '';
        if (empty($token) || !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
            http_response_code(403);
            die('<!DOCTYPE html><html><head><title>Security Error</title><link rel="stylesheet" href="' . base_url('assets/css/style.css') . '"></head><body style="background:#16110D;color:#fff;display:flex;align-items:center;justify-content:center;height:100vh;font-family:sans-serif;text-align:center;"><div><h1 style="color:#C5A059;">Invalid or Expired CSRF Token</h1><p>Please refresh the page and try submitting your request again.</p><a href="' . base_url('client/index.php') . '" style="color:#C5A059;text-decoration:underline;">Return to Home</a></div></body></html>');
        }
    }
}

// XSS Protection Helper
function e($value) {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

// Currency Formatter
function format_price($amount) {
    return '₹ ' . number_format((float)$amount, 0, '.', ',');
}

// Asset URL Helper with cache-busting timestamp
function asset($path) {
    if (empty($path)) return '';
    if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://') || str_starts_with($path, '//')) {
        return $path;
    }
    $fullPath = ROOT_PATH . '/' . ltrim($path, '/');
    $version = file_exists($fullPath) ? filemtime($fullPath) : '1.0';
    return base_url($path) . '?v=' . $version;
}

// Flash Messages
function set_flash($type, $message) {
    $_SESSION['flash_messages'][] = ['type' => $type, 'message' => $message];
}

function get_flashes() {
    $messages = $_SESSION['flash_messages'] ?? [];
    unset($_SESSION['flash_messages']);
    if (!empty($_SESSION['admin_logged_in'])) {
        $messages = array_values(array_filter($messages, function($f) {
            return stripos($f['message'] ?? '', 'Please sign in') === false;
        }));
    }
    return $messages;
}

// Slugifier
function slugify($text) {
    $text = preg_replace('~[^\pL\d]+~u', '-', $text);
    $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    $text = preg_replace('~[^-\w]+~', '', $text);
    $text = trim($text, '-');
    $text = preg_replace('~-+~', '-', $text);
    $text = strtolower($text);
    return empty($text) ? 'n-a' : $text;
}

// Safe Redirect (Blocks Open Redirects)
function redirect($url) {
    $fallback = base_url('client/index.php');
    $safeUrl = function_exists('tt_validate_redirect_url')
        ? tt_validate_redirect_url((string)$url, $fallback)
        : (string)$url;
    header("Location: " . $safeUrl);
    exit;
}
