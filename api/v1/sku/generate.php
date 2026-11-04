<?php
// ==============================================================================
// Thread & Tale - Enterprise Unique SKU Generator
// Predicts prefix from Category & Garment Type and ensures 100% database uniqueness
// ==============================================================================

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

require_once dirname(dirname(dirname(__DIR__))) . '/config/app.php';
require_once dirname(dirname(dirname(__DIR__))) . '/config/database.php';
require_once dirname(dirname(dirname(__DIR__))) . '/services/MongoDBService.php';

$categoryName = trim($_GET['category_name'] ?? $_GET['category'] ?? '');
$productName  = trim($_GET['product_name'] ?? $_GET['name'] ?? '');
$requestedPrefix = strtoupper(trim($_GET['prefix'] ?? ''));

// 1. Intelligent Prefix Detection
$prefix = $requestedPrefix;

if (empty($prefix) || strlen($prefix) < 3) {
    $combinedText = strtolower($categoryName . ' ' . $productName);

    if (str_contains($combinedText, 'kurti') || str_contains($combinedText, 'kurta')) {
        $prefix = 'KUR';
    } elseif (str_contains($combinedText, 'balesar') || str_contains($combinedText, 'blazer') || str_contains($combinedText, 'coat')) {
        $prefix = 'BAL';
    } elseif (str_contains($combinedText, 'tishrt') || str_contains($combinedText, 't-shirt') || str_contains($combinedText, 'tshirt') || str_contains($combinedText, 'polo')) {
        $prefix = 'TIS';
    } elseif (str_contains($combinedText, 'saree') || str_contains($combinedText, 'sari')) {
        $prefix = 'SAR';
    } elseif (str_contains($combinedText, 'lehenga') || str_contains($combinedText, 'choli')) {
        $prefix = 'LEH';
    } elseif (str_contains($combinedText, 'shirt')) {
        $prefix = 'SHI';
    } elseif (str_contains($combinedText, 'dress') || str_contains($combinedText, 'gown')) {
        $prefix = 'DRE';
    } elseif (str_contains($combinedText, 'suit')) {
        $prefix = 'SUT';
    } elseif (str_contains($combinedText, 'tradition')) {
        $prefix = 'TRA';
    } elseif (str_contains($combinedText, 'shoe') || str_contains($combinedText, 'jooti') || str_contains($combinedText, 'mojari')) {
        $prefix = 'SHO';
    } elseif (str_contains($combinedText, 'bag') || str_contains($combinedText, 'clutch')) {
        $prefix = 'BAG';
    } elseif (!empty($categoryName)) {
        $clean = preg_replace('/[^A-Za-z]/', '', $categoryName);
        $prefix = strtoupper(substr($clean, 0, 3));
    } else {
        $clean = preg_replace('/[^A-Za-z]/', '', $productName);
        $prefix = strtoupper(substr($clean, 0, 3));
    }
}

if (strlen($prefix) < 3) {
    $prefix = str_pad($prefix, 3, 'X');
}
$prefix = substr($prefix, 0, 3);
$year = date('Y');

// 2. Discover Highest Existing Sequence across MongoDB Atlas & SQLite
$maxSeq = 0;

// A. Check MongoDB Atlas
try {
    $mongo = MongoDBService::getInstance();
    if ($mongo->isConnected()) {
        $regexPattern = "^{$prefix}-{$year}-";
        $existingProds = $mongo->find('products', [
            'sku' => new MongoDB\BSON\Regex($regexPattern, 'i')
        ]);
        foreach ($existingProds as $ep) {
            $existingSku = trim($ep['sku'] ?? '');
            if (preg_match("/^{$prefix}-{$year}-0*([0-9]+)$/i", $existingSku, $m)) {
                $num = (int)$m[1];
                if ($num > $maxSeq) $maxSeq = $num;
            }
        }
    }
} catch (\Throwable $e) {
    error_log("[SKU Gen Mongo Error] " . $e->getMessage());
}

// B. Check SQLite Database
try {
    $db = Database::getInstance();
    $rows = $db->fetchAll("SELECT sku FROM products WHERE sku LIKE :pattern", ['pattern' => "{$prefix}-{$year}-%"]);
    foreach ($rows as $r) {
        $existingSku = trim($r['sku'] ?? '');
        if (preg_match("/^{$prefix}-{$year}-0*([0-9]+)$/i", $existingSku, $m)) {
            $num = (int)$m[1];
            if ($num > $maxSeq) $maxSeq = $num;
        }
    }
} catch (\Throwable $e) {}

// C. Check & Advance Persistent Counter Table in SQLite
try {
    $db = Database::getInstance();
    $pdo = $db->getPdo();
    if ($pdo) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS sku_counters (prefix TEXT PRIMARY KEY, year INT, last_seq INT)");
        $counterRow = $db->fetchOne("SELECT last_seq FROM sku_counters WHERE prefix = ? AND year = ?", [$prefix, (int)$year]);
        if ($counterRow) {
            $counterSeq = (int)$counterRow['last_seq'];
            if ($counterSeq > $maxSeq) $maxSeq = $counterSeq;
        }
    }
} catch (\Throwable $e) {}

$nextSeq = $maxSeq + 1;

// Update persistent counter table
try {
    if (isset($db)) {
        $db->exec("INSERT INTO sku_counters (prefix, year, last_seq) VALUES (:p, :y, :s) ON CONFLICT(prefix) DO UPDATE SET last_seq = :s, year = :y", [
            'p' => $prefix,
            'y' => (int)$year,
            's' => $nextSeq
        ]);
    }
} catch (\Throwable $e) {}

$formattedSeq = str_pad($nextSeq, 5, '0', STR_PAD_LEFT);
$uniqueSku = "{$prefix}-{$year}-{$formattedSeq}";

echo json_encode([
    'success' => true,
    'sku' => $uniqueSku,
    'prefix' => $prefix,
    'year' => (int)$year,
    'seq' => (int)$nextSeq
]);
exit;
