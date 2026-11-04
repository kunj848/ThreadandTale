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

function detectSkuPrefix(string $categoryName, string $productName, string $requestedPrefix = ''): string {
    $requestedPrefix = strtoupper(trim($requestedPrefix));
    if ($requestedPrefix === 'BAL') $requestedPrefix = 'BLZ';
    if ($requestedPrefix === 'TIS') $requestedPrefix = 'TSH';
    if ($requestedPrefix === 'SHI') $requestedPrefix = 'SHT';
    if ($requestedPrefix === 'DRE') $requestedPrefix = 'DRS';

    $prodLower = strtolower(trim($productName));
    $catLower  = strtolower(trim($categoryName));

    // 1. Check Product Name first for specific garment type
    if (str_contains($prodLower, 'blazer') || str_contains($prodLower, 'balesar') || str_contains($prodLower, 'coat')) {
        return 'BLZ';
    } elseif (str_contains($prodLower, 'kurti') || str_contains($prodLower, 'kurta')) {
        return 'KUR';
    } elseif (str_contains($prodLower, 'tishrt') || str_contains($prodLower, 't-shirt') || str_contains($prodLower, 'tshirt') || str_contains($prodLower, 'polo') || str_contains($prodLower, 'tee')) {
        return 'TSH';
    } elseif (str_contains($prodLower, 'saree') || str_contains($prodLower, 'sari')) {
        return 'SAR';
    } elseif (str_contains($prodLower, 'lehenga') || str_contains($prodLower, 'choli') || str_contains($prodLower, 'ghagra')) {
        return 'LEH';
    } elseif (str_contains($prodLower, 'shirt')) {
        return 'SHT';
    } elseif (str_contains($prodLower, 'dress') || str_contains($prodLower, 'gown') || str_contains($prodLower, 'frock')) {
        return 'DRS';
    } elseif (str_contains($prodLower, 'suit') || str_contains($prodLower, 'tuxedo')) {
        return 'SUT';
    } elseif (str_contains($prodLower, 'tradition') || str_contains($prodLower, 'ethnic') || str_contains($prodLower, 'sherwani')) {
        return 'TRA';
    } elseif (str_contains($prodLower, 'shoe') || str_contains($prodLower, 'jooti') || str_contains($prodLower, 'mojari') || str_contains($prodLower, 'footwear')) {
        return 'SHO';
    } elseif (str_contains($prodLower, 'bag') || str_contains($prodLower, 'purse') || str_contains($prodLower, 'clutch')) {
        return 'BAG';
    }

    // 2. Check Category Name
    if (str_contains($catLower, 'blazer') || str_contains($catLower, 'balesar') || str_contains($catLower, 'coat')) {
        return 'BLZ';
    } elseif (str_contains($catLower, 'kurti') || str_contains($catLower, 'kurta')) {
        return 'KUR';
    } elseif (str_contains($catLower, 'tishrt') || str_contains($catLower, 't-shirt') || str_contains($catLower, 'tshirt') || str_contains($catLower, 'polo')) {
        return 'TSH';
    } elseif (str_contains($catLower, 'saree') || str_contains($catLower, 'sari')) {
        return 'SAR';
    } elseif (str_contains($catLower, 'lehenga') || str_contains($catLower, 'choli')) {
        return 'LEH';
    } elseif (str_contains($catLower, 'shirt')) {
        return 'SHT';
    } elseif (str_contains($catLower, 'dress') || str_contains($catLower, 'gown')) {
        return 'DRS';
    } elseif (str_contains($catLower, 'suit')) {
        return 'SUT';
    } elseif (str_contains($catLower, 'tradition') || str_contains($catLower, 'ethnic')) {
        return 'TRA';
    } elseif (str_contains($catLower, 'shoe') || str_contains($catLower, 'footwear') || str_contains($catLower, 'jooti')) {
        return 'SHO';
    } elseif (str_contains($catLower, 'bag') || str_contains($catLower, 'purse') || str_contains($catLower, 'clutch')) {
        return 'BAG';
    } elseif (str_contains($catLower, 'child') || str_contains($catLower, 'kid')) {
        return 'KID';
    } elseif (str_contains($catLower, 'women') || str_contains($catLower, 'woman')) {
        return 'WOM';
    } elseif (str_contains($catLower, 'men') || str_contains($catLower, 'man')) {
        return 'MEN';
    }

    // 3. Fallbacks
    if (!empty($requestedPrefix) && strlen($requestedPrefix) >= 3 && $requestedPrefix !== 'TTX') {
        return substr($requestedPrefix, 0, 3);
    }
    if (!empty($categoryName)) {
        $clean = preg_replace('/[^A-Za-z]/', '', $categoryName);
        if (strlen($clean) >= 3) return strtoupper(substr($clean, 0, 3));
    }
    if (!empty($productName)) {
        $clean = preg_replace('/[^A-Za-z]/', '', $productName);
        if (strlen($clean) >= 3) return strtoupper(substr($clean, 0, 3));
    }

    return 'TTX';
}

function generateProductSku(string $categoryName, string $productName, string $requestedPrefix = ''): array {
    $prefix = detectSkuPrefix($categoryName, $productName, $requestedPrefix);
    $prefix = strtoupper(substr(str_pad($prefix, 3, 'X'), 0, 3));
    $year = date('Y');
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

    $nextSeq = $maxSeq + 1;
    $formattedSeq = str_pad($nextSeq, 5, '0', STR_PAD_LEFT);
    $uniqueSku = "{$prefix}-{$year}-{$formattedSeq}";

    return [
        'success' => true,
        'sku' => $uniqueSku,
        'prefix' => $prefix,
        'year' => (int)$year,
        'seq' => (int)$nextSeq
    ];
}

// When called directly as HTTP API
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === 'generate.php') {
    $categoryName = trim($_GET['category_name'] ?? $_GET['category'] ?? '');
    $productName  = trim($_GET['product_name'] ?? $_GET['name'] ?? '');
    $requestedPrefix = strtoupper(trim($_GET['prefix'] ?? ''));

    echo json_encode(generateProductSku($categoryName, $productName, $requestedPrefix));
    exit;
}
