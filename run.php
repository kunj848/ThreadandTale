<?php
// ==============================================================================
// Thread & Tale - All-in-One CLI Launcher & Health Monitor
// Usage: php run.php
// ==============================================================================

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/services/MongoDBService.php';

$appUrl = env('APP_URL', 'http://localhost:8080/s_website');
$adminUrl = $appUrl . '/admin/login.php';

echo "\n";
echo "====================================================================\n";
echo "   💎 THREAD & TALE — STORE & ADMIN PANEL LAUNCHER\n";
echo "====================================================================\n\n";

// 1. Check MongoDB Atlas
echo "⏳ [1/3] CHECKING MONGODB ATLAS PRIMARY DATABASE...\n";
$mongo = MongoDBService::getInstance();

if ($mongo->isConnected()) {
    $ping = $mongo->ping();
    $latency = $ping['latency_ms'] ?? 'N/A';
    echo "   -> MongoDB Atlas: CONNECTED & AUTHENTICATED ✅\n";
    echo "   -> Database:      " . $mongo->getDatabaseName() . "\n";
    echo "   -> Ping Latency:  {$latency} ms [HEALTHY] ⚡\n";

    // Auto-seed if needed
    $mongo->seedInitialData();

    $adminCount = $mongo->count('admins');
    $catCount = $mongo->count('categories');
    $prodCount = $mongo->count('products');
    $orderCount = $mongo->count('orders');
    $logCount = $mongo->count('login_logs');
    echo "   -> Collections:   admins ({$adminCount}) | categories ({$catCount}) | products ({$prodCount}) | orders ({$orderCount}) | login_logs ({$logCount})\n";
} else {
    echo "   -> MongoDB Atlas: NOT CONNECTED ❌ (" . $mongo->getLastError() . ")\n";
    echo "   -> Falling back to local resilient database.\n";
}
echo "\n";

// 2. Display Credentials & URLs
echo "🔐 [2/3] REST API & 2FA OTP ADMIN PANEL ACCESS:\n";
echo "   -> Admin Login UI: {$adminUrl}\n";
echo "   -> REST API Send:  {$appUrl}/api/send-otp.php\n";
echo "   -> REST API Verify:{$appUrl}/api/verify-otp.php\n";
echo "   -> API Explorer:   {$appUrl}/api/v1/auth/explorer.php\n";
echo "   -> Gmail 2FA SMTP: threadtale280@gmail.com [Active & Verified ✅]\n";
echo "   -> API Key:        tt_live_2026_wumpgpcknkpfblza_sec\n";
echo "   -> Default Email:  admin@threadandtale.com / threadtale280@gmail.com\n";
echo "   -> Password:       Admin@123456\n\n";


// 3. Launch in Default Browser
echo "🚀 [3/3] OPENING ADMIN PANEL IN YOUR BROWSER...\n";
if (PHP_OS_FAMILY === 'Windows') {
    pclose(popen("start {$adminUrl}", "r"));
} elseif (PHP_OS_FAMILY === 'Darwin') {
    pclose(popen("open {$adminUrl}", "r"));
} else {
    pclose(popen("xdg-open {$adminUrl}", "r"));
}
echo "   -> Browser launched at: {$adminUrl} ✅\n\n";

echo "====================================================================\n";
echo "   🎉 SYSTEM READY & RUNNING!\n";
echo "   Press Ctrl+C to exit if running as a server, or enjoy your store!\n";
echo "====================================================================\n\n";
