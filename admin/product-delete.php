<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/services/ProductService.php';
require_once dirname(__DIR__) . '/services/ImageStorageService.php';

RBAC::requirePermission('products.delete');

// Mandatory CSRF verification (blocks CSRF delete attacks via GET or POST)
$token = (string)($_POST['csrf_token'] ?? $_GET['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
if ($token === '' || !hash_equals((string)($_SESSION['csrf_token'] ?? ''), $token)) {
    tt_log_security_event('PRODUCT_DELETE_CSRF_BLOCKED', 'WARNING', []);
    http_response_code(403);
    die('Security Error: Invalid or missing CSRF token.');
}

$id = trim((string)($_GET['id'] ?? $_POST['id'] ?? ''));
if ($id === '') {
    set_flash('error', 'Invalid product identifier.');
    redirect(base_url('admin/products.php'));
}

$product = ProductService::getProductById($id);

if ($product) {
    // Delete associated custom image if it was local upload
    if (!empty($product['image_url']) && !str_contains($product['image_url'], 'assets/images/')) {
        ImageStorageService::deleteImage($product['image_url']);
    }

    ProductService::deleteProduct($id);
    set_flash('success', "Product \"{$product['name']}\" was successfully removed from the catalog.");
} else {
    // Attempt deletion directly in case lookup failed
    $deleted = ProductService::deleteProduct($id);
    if ($deleted) {
        set_flash('success', "Product was successfully removed from the catalog.");
    } else {
        set_flash('error', 'Product could not be found.');
    }
}

redirect(base_url('admin/products.php'));
