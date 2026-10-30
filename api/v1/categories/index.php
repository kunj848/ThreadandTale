<?php
// ==============================================================================
// Thread & Tale - Categories REST API Endpoint
// GET /api/v1/categories/index.php (or /api/categories.php)
// Returns all active categories with stable 2-digit SKU codes
// ==============================================================================

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once dirname(__DIR__, 3) . '/config/app.php';
require_once dirname(__DIR__, 3) . '/services/ProductService.php';
require_once dirname(__DIR__, 3) . '/services/SkuService.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method Not Allowed']);
    exit;
}

try {
    $includeInactive = !empty($_GET['all']);
    $categories = ProductService::getCategories(!$includeInactive);

    // Augment with stable 2-digit SKU category codes
    $data = array_map(function($cat) {
        $code = SkuService::getCategoryCode((int)$cat['id']);
        $cat['category_code'] = $code;
        return $cat;
    }, $categories);

    http_response_code(200);
    echo json_encode([
        'success' => true,
        'count' => count($data),
        'data' => $data
    ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to fetch categories: ' . $e->getMessage()]);
}

