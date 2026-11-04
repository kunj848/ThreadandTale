<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/services/ProductService.php';
require_once dirname(__DIR__) . '/services/ImageStorageService.php';

// Check CSRF token via GET parameter or POST (if token provided, validate it)
$token = $_GET['csrf_token'] ?? $_POST['csrf_token'] ?? '';
if (!empty($token) && !hash_equals($_SESSION['csrf_token'] ?? '', $token)) {
    http_response_code(403);
    die('Security Error: Invalid or expired CSRF token.');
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
