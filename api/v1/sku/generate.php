<?php
header('Content-Type: application/json; charset=UTF-8');
require_once dirname(dirname(dirname(__DIR__))) . '/config/app.php';
require_once dirname(dirname(dirname(__DIR__))) . '/config/database.php';

$categoryName = trim($_GET['category_name'] ?? $_GET['category'] ?? '');
$prefix = strtoupper(trim($_GET['prefix'] ?? ''));

// Map known luxury categories to standard 3-letter codes
$catMap = [
    'balesar' => 'BAL',
    'blazer' => 'BAL',
    't-shirt' => 'TIS',
    'tshirt' => 'TIS',
    'tishrt' => 'TIS',
    'shirt' => 'SHI',
    'kurti' => 'KUR',
    'dress' => 'DRE',
    'saree' => 'SAR',
    'lehenga' => 'LEH',
    'shoe' => 'SHO',
    'shoes' => 'SHO',
    'bag' => 'BAG',
    'watch' => 'WAT',
    'accessory' => 'ACC',
    'accessories' => 'ACC',
    'women' => 'WOM',
    'men' => 'MEN',
    'child' => 'CHD',
    'tradition' => 'TRA',
    'traditional' => 'TRA'
];

if (empty($prefix) && !empty($categoryName)) {
    $lower = strtolower($categoryName);
    foreach ($catMap as $k => $p) {
        if (strpos($lower, $k) !== false) {
            $prefix = $p;
            break;
        }
    }
    if (empty($prefix)) {
        $clean = preg_replace('/[^A-Za-z]/', '', $categoryName);
        $prefix = strtoupper(substr($clean, 0, 3));
    }
}

if (strlen($prefix) < 3) {
    $prefix = str_pad($prefix, 3, 'X');
}

$year = date('Y');
$seq = null;

try {
    $db = Database::getInstance();
    $pdo = $db->getPdo();
    if ($pdo) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS sku_counters (prefix TEXT PRIMARY KEY, year INT, last_seq INT)");
        $row = $db->fetchOne("SELECT last_seq FROM sku_counters WHERE prefix = ? AND year = ?", [$prefix, $year]);
        if ($row) {
            $seq = (int)$row['last_seq'] + 1;
            $db->update('sku_counters', ['last_seq' => $seq], 'prefix = :p AND year = :y', ['p' => $prefix, 'y' => $year]);
        } else {
            $seq = 1;
            $db->insert('sku_counters', ['prefix' => $prefix, 'year' => $year, 'last_seq' => $seq]);
        }
    } else {
        $seq = rand(100, 999);
    }
} catch (Exception $e) {
    $seq = rand(100, 999);
}

$formattedSeq = str_pad($seq, 5, '0', STR_PAD_LEFT);
$sku = "{$prefix}-{$year}-{$formattedSeq}";

echo json_encode([
    'success' => true,
    'sku' => $sku,
    'prefix' => $prefix,
    'year' => (int)$year,
    'seq' => (int)$seq
]);
exit;
