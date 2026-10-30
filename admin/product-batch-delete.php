<?php
require_once __DIR__ . "/includes/auth_check.php";
require_once dirname(__DIR__) . "/services/ProductService.php";
require_once dirname(__DIR__) . "/services/ImageStorageService.php";
require_once dirname(__DIR__) . "/services/MongoDBService.php";

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    die("Invalid request method");
}

$token = $_POST["csrf_token"] ?? "";
if (empty($token) || !hash_equals($_SESSION["csrf_token"] ?? "", $token)) {
    http_response_code(403);
    die("Security Error: Invalid or expired CSRF token.");
}

$rawIds = $_POST["ids"] ?? [];
if (is_string($rawIds)) {
    $rawIds = explode(",", $rawIds);
}

if (!is_array($rawIds) || empty($rawIds)) {
    set_flash("error", "Please select at least one product to delete.");
    redirect(base_url("admin/products.php"));
}

$deletedCount = 0;
$mongo = MongoDBService::getInstance();

foreach ($rawIds as $val) {
    $id = (int)$val;
    if ($id <= 0) continue;
    
    $product = ProductService::getProductById($id);
    if ($product) {
        if (!str_contains($product["image_url"], "assets/images/")) {
            ImageStorageService::deleteImage($product["image_url"]);
        }
        
        ProductService::deleteProduct($id);

        if ($mongo->isConnected()) {
            $mongo->delete("products", ["sku" => $product["sku"]], ["limit" => 1]);
        }
        $deletedCount++;
    }
}

if ($deletedCount > 0) {
    set_flash("success", "Successfully deleted " . $deletedCount . " product(s) from catalog.");
} else {
    set_flash("error", "No matching products were found to delete.");
}

redirect(base_url("admin/products.php"));