<?php
// ==============================================================================
// Thread & Tale - Enterprise 12-Character Unique SKU Generator
// Generates exact 12-character unique SKU based on Selected Category & Current Year
// Format: XXX-YYYY-ZZZ (3 prefix + 1 dash + 4 year + 1 dash + 3 seq = 12 characters)
// ==============================================================================

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

require_once dirname(dirname(dirname(__DIR__))) . '/config/app.php';
require_once dirname(dirname(dirname(__DIR__))) . '/config/database.php';
require_once dirname(dirname(dirname(__DIR__))) . '/services/MongoDBService.php';

function detectSkuPrefix(string $categoryName, string $productName = '', string $requestedPrefix = ''): string {
    $requestedPrefix = strtoupper(trim($requestedPrefix));
    if ($requestedPrefix === 'BAL') $requestedPrefix = 'BLZ';
    if ($requestedPrefix === 'TIS') $requestedPrefix = 'TSH';
    if ($requestedPrefix === 'SHI') $requestedPrefix = 'SHT';
    if ($requestedPrefix === 'DRE') $requestedPrefix = 'DRS';

    $catLower  = strtolower(trim($categoryName));
    $prodLower = strtolower(trim($productName));

    // 1. Category is Primary Source for SKU
    if (!empty($catLower)) {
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
    }

    // 2. Secondary fallback to Product Name if category was unmapped
    if (!empty($prodLower)) {
        if (str_contains($prodLower, 'blazer') || str_contains($prodLower, 'balesar') || str_contains($prodLower, 'coat')) {
            return 'BLZ';
        } elseif (str_contains($prodLower, 'kurti') || str_contains($prodLower, 'kurta')) {
            return 'KUR';
        } elseif (str_contains($prodLower, 'tishrt') || str_contains($prodLower, 't-shirt') || str_contains($prodLower, 'tshirt') || str_contains($prodLower, 'polo')) {
            return 'TSH';
        } elseif (str_contains($prodLower, 'saree') || str_contains($prodLower, 'sari')) {
            return 'SAR';
        } elseif (str_contains($prodLower, 'lehenga') || str_contains($prodLower, 'choli')) {
            return 'LEH';
        } elseif (str_contains($prodLower, 'shirt')) {
            return 'SHT';
        } elseif (str_contains($prodLower, 'dress') || str_contains($prodLower, 'gown')) {
            return 'DRS';
        } elseif (str_contains($prodLower, 'suit')) {
            return 'SUT';
        } elseif (str_contains($prodLower, 'tradition') || str_contains($prodLower, 'ethnic')) {
            return 'TRA';
        }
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

function generateProductSku(string $categoryName, string $productName = '', string $requestedPrefix = ''): array {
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
    // Exactly 3 digits for sequence -> Total SKU is 3 + 1 + 4 + 1 + 3 = 12 characters!
    $formattedSeq = str_pad($nextSeq, 3, '0', STR_PAD_LEFT);
    $uniqueSku = "{$prefix}-{$year}-{$formattedSeq}";

    return [
        'success' => true,
        'sku' => $uniqueSku,
        'length' => strlen($uniqueSku),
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
