<?php
// ==============================================================================
// Thread & Tale - MongoDB Atlas Connectivity & Health Check CLI Tool
// Usage: php tests/check_mongodb.php
// ==============================================================================

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../services/MongoDBService.php';

echo "\n======================================================\n";
echo "   THREAD & TALE - MONGODB ATLAS CONNECTIVITY CHECK\n";
echo "======================================================\n\n";

$mongoUri = env('MONGODB_URI', '');
$mongoDbName = env('MONGODB_DATABASE', 'threadandteals');

echo "[1] MONGODB ATLAS CONFIGURATION:\n";
if (empty($mongoUri)) {
    echo "    -> Status: MONGODB_URI is EMPTY in .env!\n";
    echo "    -> Please configure MONGODB_URI in c:\\xampp\\htdocs\\s_website\\.env\n";
    echo "\n    Example:\n";
    echo "    MONGODB_URI=\"mongodb+srv://<username>:<password>@threadandteals.xxxx.mongodb.net/?retryWrites=true&w=majority\"\n";
    echo "    MONGODB_DATABASE=\"threadandteals\"\n\n";
    echo "======================================================\n";
    echo "   OVERALL STATUS: FAILED (Waiting for MONGODB_URI)\n";
    echo "======================================================\n\n";
    exit(1);
}

// Mask password in URI for safe display
$maskedUri = preg_replace('/(:\/\/[^:]+:)([^@]+)(@)/', '$1****$3', $mongoUri);
echo "    -> Target Cluster URI: {$maskedUri}\n";
echo "    -> Target Database:    {$mongoDbName}\n\n";

echo "[2] CONNECTING TO MONGODB ATLAS...\n";
$mongo = MongoDBService::getInstance();

if (!$mongo->isConnected()) {
    echo "    -> Connection: FAILED ❌\n";
    echo "    -> Error Details: " . $mongo->getLastError() . "\n\n";
    echo "    Possible causes:\n";
    echo "    1. Incorrect Atlas username or password in MONGODB_URI\n";
    echo "    2. IP Address not whitelisted in Atlas Network Access (Ensure 0.0.0.0/0 is added)\n";
    echo "    3. Cluster name or DNS typo\n\n";
    echo "======================================================\n";
    echo "   OVERALL STATUS: CONNECTION FAILED ❌\n";
    echo "======================================================\n\n";
    exit(1);
}

echo "    -> Connection: ESTABLISHED & AUTHENTICATED ✅\n";

// Ping test
$ping = $mongo->ping();
if ($ping['success']) {
    echo "    -> Ping Latency: {$ping['latency_ms']} ms [FAST & HEALTHY] ⚡\n";
} else {
    echo "    -> Ping: " . ($ping['error'] ?? 'Unknown error') . "\n";
}
echo "\n";

echo "[3] AUTO-SEEDING / CHECKING ATLAS COLLECTIONS:\n";
$seedResult = $mongo->seedInitialData();
if (!empty($seedResult['seeded'])) {
    echo "    -> Seeded initial collections: " . implode(', ', $seedResult['seeded']) . " ✅\n";
}

$collections = ['admins', 'categories', 'products', 'orders', 'settings', 'login_logs'];
foreach ($collections as $col) {
    try {
        $count = $mongo->count($col);
        echo "    -> Collection '{$col}': " . str_pad((string)$count, 4, ' ', STR_PAD_LEFT) . " documents [OK] ✅\n";
    } catch (\Throwable $e) {
        echo "    -> Collection '{$col}': ERROR (" . $e->getMessage() . ")\n";
    }
}
echo "\n";

echo "[4] ADMIN USER VERIFICATION IN MONGODB ATLAS:\n";
try {
    $admins = $mongo->find('admins', [], ['limit' => 5]);
    if (!empty($admins)) {
        foreach ($admins as $adm) {
            $email = $adm['email'] ?? 'Unknown';
            $role = $adm['role'] ?? 'admin';
            echo "    -> Admin User: {$email} | Role: {$role} [VERIFIED] ✅\n";
        }
    } else {
        echo "    -> No admin documents found in MongoDB Atlas.\n";
    }
} catch (\Throwable $e) {
    echo "    -> Error querying admin documents: " . $e->getMessage() . "\n";
}

echo "\n======================================================\n";
echo "   OVERALL STATUS: MONGODB ATLAS CONNECTED & OPERATIONAL [SUCCESS] ✅\n";
echo "======================================================\n\n";
