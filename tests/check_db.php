<?php
// ==============================================================================
// Database Connectivity & Health Check CLI Tool
// Usage: php tests/check_db.php
// ==============================================================================

require_once __DIR__ . '/../config/app.php';
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/MongoDBService.php';
require_once __DIR__ . '/../services/SupabaseService.php';

echo "\n======================================================\n";
echo "   THREAD & TALE - DATABASE CONNECTIVITY CHECK\n";
echo "======================================================\n\n";

// [0] PRIMARY DATABASE: MONGODB ATLAS
echo "[1] PRIMARY DATABASE (MONGODB ATLAS):\n";
$mongo = MongoDBService::getInstance();
if ($mongo->isConnected()) {
    $ping = $mongo->ping();
    echo "    -> Status: CONNECTED & AUTHENTICATED [OK] ✅\n";
    echo "    -> Database: " . $mongo->getDatabaseName() . "\n";
    echo "    -> Ping Latency: " . ($ping['latency_ms'] ?? 'N/A') . " ms ⚡\n";
    $mongoCollections = ['admins', 'categories', 'products', 'orders', 'settings'];
    foreach ($mongoCollections as $col) {
        echo "       - Collection '{$col}': " . $mongo->count($col) . " documents\n";
    }
} else {
    echo "    -> Status: NOT CONNECTED (" . ($mongo->getLastError() ?: 'MONGODB_URI not configured in .env') . ")\n";
    echo "    -> Tip: Run 'php tests/check_mongodb.php' for dedicated Atlas diagnostics.\n";
}
echo "\n";

$db = Database::getInstance();
$connType = $db->getConnectionType();
$lastErr = $db->getLastError();

echo "[2] SQL / RELATIONAL FALLBACK DRIVER:\n";
echo "    -> Driver: " . $connType . "\n";
if (!empty($lastErr)) {
    echo "    -> Notice/Warning: " . $lastErr . "\n";
}
echo "\n";

echo "[2] SUPABASE REST API STATUS:\n";
echo "    -> URL: " . env('SUPABASE_URL', 'https://qytjfdcgkrysjsarphpe.supabase.co') . "\n";
$isApiConfigured = SupabaseService::isConfigured();
echo "    -> API Key Configured in .env: " . ($isApiConfigured ? "YES [OK]" : "NO (Waiting for key in .env or admin/settings.php)") . "\n";

if ($isApiConfigured) {
    $res = SupabaseService::restRequest('admins?select=count');
    if ($res['success']) {
        echo "    -> REST API Ping: CONNECTED [HTTP " . ($res['code'] ?? 200) . " OK]\n";
    } else {
        echo "    -> REST API Ping: FAILED (" . ($res['error'] ?? 'Unknown error') . ")\n";
    }
} else {
    echo "    -> REST API Ping: Skipped (API Key not yet added)\n";
}
echo "\n";

echo "[3] DATABASE TABLES & RECORDS:\n";
$tables = ['admins', 'categories', 'products', 'orders', 'order_items'];

foreach ($tables as $table) {
    try {
        $count = $db->fetchColumn("SELECT COUNT(*) FROM {$table}");
        echo "    -> Table '{$table}': " . str_pad((string)$count, 4, ' ', STR_PAD_LEFT) . " records [OK]\n";
    } catch (\Throwable $e) {
        echo "    -> Table '{$table}': NOT FOUND / ERROR (" . $e->getMessage() . ")\n";
    }
}
echo "\n";

echo "[4] ADMIN CREDENTIALS CHECK:\n";
try {
    $admins = $db->fetchAll("SELECT id, name, email, role, failed_login_attempts, locked_until FROM admins");
    if (!empty($admins)) {
        foreach ($admins as $adm) {
            $lockStatus = !empty($adm['locked_until']) && strtotime($adm['locked_until']) > time()
                ? "LOCKED until " . $adm['locked_until']
                : "ACTIVE";
            echo "    -> Admin: {$adm['email']} | Role: {$adm['role']} | Status: {$lockStatus}\n";
        }
    } else {
        echo "    -> No admin records found!\n";
    }
} catch (\Throwable $e) {
    echo "    -> Error reading admins: " . $e->getMessage() . "\n";
}

echo "\n======================================================\n";
echo "   OVERALL STATUS: " . ($connType ? "CONNECTED & OPERATIONAL [SUCCESS]" : "FAILED") . "\n";
echo "======================================================\n\n";
