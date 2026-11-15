<?php
/**
 * Thread & Tale - Client Dynamic Recolor API Endpoint
 * Provides client-side dynamic garment recolor on demand when a user clicks a color swatch
 * that does not have a pre-uploaded image.
 */

header('Content-Type: application/json; charset=utf-8');

require_once dirname(dirname(__DIR__)) . '/config/app.php';
require_once dirname(dirname(__DIR__)) . '/services/ProductService.php';
require_once dirname(dirname(__DIR__)) . '/services/RecolorService.php';

$productId = trim($_POST['product_id'] ?? $_GET['product_id'] ?? '');
$slug = trim($_POST['slug'] ?? $_GET['slug'] ?? '');
$targetHex = trim($_POST['target_hex'] ?? $_GET['target_hex'] ?? '');
$colorName = trim($_POST['color_name'] ?? $_GET['color_name'] ?? '');

if (empty($targetHex)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'target_hex is required.']);
    exit;
}

$product = null;
if (!empty($slug)) {
    $product = \ProductService::getProductBySlug($slug);
} elseif (!empty($productId)) {
    $product = \ProductService::getProductById($productId);
}

if (!$product) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Product not found.']);
    exit;
}

$origImage = $product['image_url'] ?? '';
if (empty($origImage)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Product does not have a primary base image.']);
    exit;
}

// Generate cached AI recolored output for this color and product
$root = dirname(dirname(__DIR__));
$cleanHex = str_replace('#', '', strtolower($targetHex));
$cachedFileName = "prod_ai_recolor_{$product['id']}_{$cleanHex}.webp";
$cachedRelPath = "assets/uploads/products/{$cachedFileName}";
$cachedAbsPath = $root . '/' . $cachedRelPath;

if (file_exists($cachedAbsPath) && filesize($cachedAbsPath) > 1000) {
    echo json_encode([
        'success' => true,
        'image_url' => $cachedRelPath,
        'cached' => true,
        'color_name' => $colorName,
        'target_hex' => $targetHex
    ]);
    exit;
}

// Recolor using AI engine
$res = \Services\RecolorService::generateRecolorPreview($origImage, $targetHex, $colorName);

if (!empty($res['success']) && !empty($res['preview_url'])) {
    $previewAbs = $root . '/' . $res['preview_url'];
    if (file_exists($previewAbs)) {
        copy($previewAbs, $cachedAbsPath);
    }

    echo json_encode([
        'success' => true,
        'image_url' => $cachedRelPath,
        'cached' => false,
        'color_name' => $colorName,
        'target_hex' => $targetHex
    ]);
    exit;
}

echo json_encode($res);
exit;
