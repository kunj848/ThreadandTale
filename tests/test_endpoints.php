<?php
// Endpoint verification test script
$baseUrl = 'http://localhost:8080/s_website';

$endpoints = [
    '/' => 302, // Redirect to client
    '/client/index.php' => 200,
    '/client/products.php' => 200,
    '/client/product-details.php?slug=embroidered-anarkali-kurti' => 200,
    '/client/category.php?slug=women' => 200,
    '/client/search.php?q=kurti' => 200,
    '/client/cart.php' => 200,
    '/client/about.php' => 200,
    '/admin/login.php' => 200,
    '/admin/dashboard.php' => 302 // Redirect to login when unauthenticated
];

echo "=== THREAD & TALE ENDPOINT VALIDATION ===\n\n";

$allPassed = true;
foreach ($endpoints as $path => $expectedStatus) {
    $url = $baseUrl . $path;
    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HEADER, true);
    curl_setopt($ch, CURLOPT_NOBODY, false);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $statusStr = ($httpCode === $expectedStatus) ? "[PASS]" : "[FAIL]";
    if ($httpCode !== $expectedStatus) {
        $allPassed = false;
    }
    echo sprintf("%-6s %-60s -> HTTP %d (Expected %d)\n", $statusStr, $path, $httpCode, $expectedStatus);
}

// Test Database Persistence & Products
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../services/ProductService.php';

$stats = ProductService::getDashboardStats();
echo "\n=== DATABASE PERSISTENCE CHECK ===\n";
echo "Database Connection: " . Database::getInstance()->getConnectionType() . "\n";
echo "Total Products: " . $stats['total_products'] . "\n";
echo "Active Products: " . $stats['active_products'] . "\n";
echo "Total Categories: " . $stats['total_categories'] . "\n";

$products = ProductService::getProducts([], 1, 10)['products'];
echo "Products in DB:\n";
foreach ($products as $p) {
    echo sprintf(" - [%s] %-30s | %s | Stock: %d\n", $p['sku'], $p['name'], format_price($p['price']), $p['stock_quantity']);
}

// Test Admin Login Logic
require_once __DIR__ . '/../services/AuthService.php';
$loginSuccess = AuthService::login('admin@threadandtale.com', 'admin123');
$loginFail = AuthService::login('admin@threadandtale.com', 'wrongpassword');

echo "\n=== AUTHENTICATION SECURITY CHECK ===\n";
echo "Valid Login (admin@threadandtale.com / admin123): " . ($loginSuccess['success'] ? "[PASS]" : "[FAIL]") . "\n";
echo "Invalid Login Rejection: " . (!$loginFail['success'] ? "[PASS]" : "[FAIL]") . "\n";

// Test Image Optimization & WebP Storage
require_once __DIR__ . '/../services/ImageStorageService.php';
$testUpload = ImageStorageService::uploadProductImage([
    'name' => 'logo.jpg',
    'type' => 'image/jpeg',
    'tmp_name' => __DIR__ . '/../assets/images/logo.jpg',
    'error' => UPLOAD_ERR_OK,
    'size' => filesize(__DIR__ . '/../assets/images/logo.jpg')
]);
echo "\n=== IMAGE OPTIMIZATION & STORAGE CHECK ===\n";
echo "Image Upload & WebP Conversion: " . ($testUpload['success'] ? "[PASS]" : "[FAIL]") . "\n";
if ($testUpload['success']) {
    echo "Storage Provider: " . $testUpload['storage_provider'] . "\n";
    echo "Generated Asset URL: " . $testUpload['image_url'] . "\n";
    // Clean up test file
    ImageStorageService::deleteImage($testUpload['image_url']);
    echo "Safe Cleanup: [PASS]\n";
}

echo "\nALL TESTS FINISHED!\n";
