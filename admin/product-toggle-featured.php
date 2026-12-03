<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/services/ProductService.php';

header('Content-Type: application/json; charset=UTF-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
    exit;
}

RBAC::requirePermission('products.edit');
$input = tt_read_json_body(65536);
if (empty($input)) {
    $input = $_POST;
}
tt_verify_csrf($input);
$id = $input['id'] ?? null;
$isFeatured = !empty($input['is_featured']) ? 1 : 0;

if (!$id) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => 'Missing product ID']);
    exit;
}

$success = ProductService::updateProduct($id, ['is_featured' => $isFeatured]);

if ($success) {
    echo json_encode([
        'success' => true,
        'message' => 'Product featured status updated successfully',
        'is_featured' => $isFeatured
    ]);
} else {
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Failed to update featured status']);
}

