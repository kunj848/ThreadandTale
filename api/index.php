<?php
// ==============================================================================
// Thread & Tale - Enterprise Vercel Serverless Gateway & Front Controller
// Handles all routing for Admin Portal, Storefront & REST APIs on Vercel
// ==============================================================================

// Ensure standard error handling
error_reporting(E_ALL);
ini_set('display_errors', '0');

// Detect project root directory across local & Vercel Lambda environments
$rootDir = realpath(dirname(__DIR__)) ?: dirname(__DIR__);
if (!file_exists($rootDir . '/admin/login.php')) {
    $cwd = getcwd();
    if ($cwd && file_exists($cwd . '/admin/login.php')) {
        $rootDir = $cwd;
    } elseif (isset($_SERVER['LAMBDA_TASK_ROOT']) && file_exists($_SERVER['LAMBDA_TASK_ROOT'] . '/admin/login.php')) {
        $rootDir = $_SERVER['LAMBDA_TASK_ROOT'];
    }
}

$rawUri = $_SERVER['REQUEST_URI'] ?? '/';
$path = parse_url($rawUri, PHP_URL_PATH) ?: '/';
$path = '/' . ltrim($path, '/');

// Handle root URL: Default to Admin Portal for dedicated Admin deployment
if ($path === '/' || $path === '/index.php' || $path === '/admin' || $path === '/admin/') {
    $targetScript = $rootDir . '/admin/login.php';
    $_SERVER['SCRIPT_NAME'] = '/admin/login.php';
    $_SERVER['PHP_SELF'] = '/admin/login.php';
} elseif (str_starts_with($path, '/admin/')) {
    $subPath = substr($path, 7);
    $targetScript = $rootDir . '/admin/' . $subPath;
    $_SERVER['SCRIPT_NAME'] = $path;
    $_SERVER['PHP_SELF'] = $path;
} elseif (str_starts_with($path, '/client/')) {
    $subPath = substr($path, 8);
    $targetScript = $rootDir . '/client/' . $subPath;
    $_SERVER['SCRIPT_NAME'] = $path;
    $_SERVER['PHP_SELF'] = $path;
} elseif (str_starts_with($path, '/api/')) {
    $subPath = substr($path, 5);
    // Avoid recursive self-inclusion
    if ($subPath === 'index.php') {
        $targetScript = $rootDir . '/admin/login.php';
    } else {
        $targetScript = $rootDir . '/api/' . $subPath;
    }
    $_SERVER['SCRIPT_NAME'] = $path;
    $_SERVER['PHP_SELF'] = $path;
} elseif (str_starts_with($path, '/assets/')) {
    // Fallback static asset server for serverless runtimes
    $assetPath = $rootDir . $path;
    if (file_exists($assetPath) && !is_dir($assetPath)) {
        $ext = strtolower(pathinfo($assetPath, PATHINFO_EXTENSION));
        $mimeTypes = [
            'css' => 'text/css',
            'js' => 'application/javascript',
            'jpg' => 'image/jpeg',
            'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'gif' => 'image/gif',
            'webp' => 'image/webp',
            'svg' => 'image/svg+xml',
            'ico' => 'image/x-icon',
            'woff' => 'font/woff',
            'woff2' => 'font/woff2',
            'ttf' => 'font/ttf',
            'pdf' => 'application/pdf',
            'json' => 'application/json'
        ];
        $contentType = $mimeTypes[$ext] ?? 'application/octet-stream';
        header('Content-Type: ' . $contentType);
        header('Cache-Control: public, max-age=31536000, immutable');
        readfile($assetPath);
        exit;
    }
    http_response_code(404);
    echo "Asset not found: " . htmlspecialchars($path);
    exit;
} else {
    // Check if directly under root
    $direct = $rootDir . $path;
    if (file_exists($direct) && !is_dir($direct) && str_ends_with($direct, '.php')) {
        $targetScript = $direct;
        $_SERVER['SCRIPT_NAME'] = $path;
        $_SERVER['PHP_SELF'] = $path;
    } else {
        $targetScript = $rootDir . '/admin/login.php';
        $_SERVER['SCRIPT_NAME'] = '/admin/login.php';
        $_SERVER['PHP_SELF'] = '/admin/login.php';
    }
}

// Auto-append .php extension if omitted (e.g., /admin/dashboard -> /admin/dashboard.php)
if (!file_exists($targetScript) && file_exists($targetScript . '.php')) {
    $targetScript .= '.php';
}

// If file exists, execute it
if (file_exists($targetScript) && !is_dir($targetScript)) {
    $_SERVER['SCRIPT_FILENAME'] = $targetScript;
    chdir(dirname($targetScript));
    require $targetScript;
    exit;
}

// 404 Fallback
http_response_code(404);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>404 — Page Not Found</title>
    <style>
        body { font-family: sans-serif; background: #0C1322; color: #fff; text-align: center; padding: 50px 20px; }
        h1 { color: #D4AF37; }
        a { color: #EED79D; text-decoration: none; border-bottom: 1px dotted #D4AF37; }
    </style>
</head>
<body>
    <h1>404 Not Found</h1>
    <p>The requested endpoint <code><?= htmlspecialchars($path) ?></code> could not be located.</p>
    <p><a href="/admin/login.php">Go to Administrator Portal &rarr;</a></p>
</body>
</html>
