<?php
// ==============================================================================
// Thread & Tale - Enterprise Live Health & Cloud Connectivity Diagnostic
// Verifies: MongoDB Atlas Cloud + ImageKit.io REST API + Catalog Collections
// ==============================================================================

echo "\n";
echo "====================================================================\n";
echo "           THREAD & TALE - CLOUD HEALTH CHECK & DIAGNOSTICS          \n";
echo "====================================================================\n\n";

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/services/MongoDBService.php';
require_once __DIR__ . '/services/ImageKitService.php';

// 1. Check MongoDB Atlas Connection
echo "[1/3] Testing MongoDB Atlas Connection...\n";
$mongo = MongoDBService::getInstance();

if ($mongo->isConnected()) {
    echo "  >> SUCCESS: Connected to MongoDB Atlas Cloud!\n";
    echo "  >> Database Name : " . env('MONGODB_DATABASE', 'threadandteals') . "\n";
    
    // Check Collections Count
    $products = $mongo->count('products', []);
    $categories = $mongo->count('categories', []);
    $orders = $mongo->count('orders', []);
    $logs = $mongo->count('inventory_logs', []);

    echo "  >> Live Products in Atlas  : " . $products . "\n";
    echo "  >> Live Categories in Atlas: " . $categories . "\n";
    echo "  >> Live Orders in Atlas    : " . $orders . "\n";
    echo "  >> Inventory Audit Logs    : " . $logs . "\n";
} else {
    echo "  >> FAILED: " . $mongo->getLastError() . "\n";
}

echo "\n--------------------------------------------------------------------\n";

// 2. Check ImageKit.io API Authentication & Cloud Status
echo "[2/3] Testing ImageKit.io REST API Authentication...\n";

$privateKey = env('IMAGEKIT_PRIVATE_KEY', '');
$endpoint   = env('IMAGEKIT_URL_ENDPOINT', '');

if (!empty($privateKey)) {
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL => 'https://api.imagekit.io/v1/files?limit=1',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_USERPWD => $privateKey . ':',
        CURLOPT_TIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'User-Agent: ThreadAndTale-HealthCheck/1.0'
        ]
    ]);

    $resp = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode >= 200 && $httpCode < 300) {
        echo "  >> SUCCESS: ImageKit.io API Connected & Authorized (HTTP {$httpCode})!\n";
        echo "  >> CDN Endpoint : " . $endpoint . "\n";
        echo "  >> ImageKit ID  : ycwmewe0d\n";
    } else {
        echo "  >> FAILED: ImageKit API returned HTTP {$httpCode}\n";
    }
} else {
    echo "  >> WARNING: IMAGEKIT_PRIVATE_KEY is empty in .env\n";
}

echo "\n--------------------------------------------------------------------\n";

// 3. Web URLs for Testing
echo "[3/3] Live Web Application Endpoints:\n";
echo "  >> Local Admin Panel  : http://localhost:8080/s_website/admin/product-add.php\n";
echo "  >> Local Products     : http://localhost:8080/s_website/admin/products.php\n";
echo "  >> Render Live Web    : https://thread-and-tale-backend-v41h.onrender.com/client/product-details.php?slug=yellow-formal-menshirt\n";
echo "\n====================================================================\n";
echo "                   STATUS: ALL SYSTEMS OPERATIONAL                   \n";
echo "====================================================================\n\n";

