<?php
require_once __DIR__ . "/includes/auth_check.php";
require_once dirname(__DIR__) . "/services/ProductService.php";
require_once dirname(__DIR__) . "/services/ImageStorageService.php";

$isJson = strpos($_SERVER["CONTENT_TYPE"] ?? '', 'application/json') !== false;

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    http_response_code(405);
    if ($isJson) {
        echo json_encode(['success' => false, 'message' => 'Invalid request method']);
    } else {
        die("Invalid request method");
    }
    exit;
}

// Support both form POST and JSON payload
$input = $isJson ? (json_decode(file_get_contents('php://input'), true) ?? []) : $_POST;

$token = $input["csrf_token"] ?? $_POST["csrf_token"] ?? '';
if (!empty($token) && !hash_equals($_SESSION["csrf_token"] ?? "", $token)) {
    http_response_code(403);
    if ($isJson) {
        echo json_encode(['success' => false, 'message' => 'Security Error: Invalid or expired CSRF token.']);
    } else {
        die("Security Error: Invalid or expired CSRF token.");
    }
    exit;
}

$rawIds = $input["ids"] ?? [];
if (is_string($rawIds)) {
    $rawIds = explode(",", $rawIds);
}

if (!is_array($rawIds) || empty($rawIds)) {
    if ($isJson) {
        echo json_encode(['success' => false, 'message' => 'Please select at least one product to delete.']);
    } else {
        set_flash("error", "Please select at least one product to delete.");
        redirect(base_url("admin/products.php"));
    }
    exit;
}

$deletedCount = 0;

foreach ($rawIds as $val) {
    $id = (int)$val;
    if ($id <= 0) continue;
    
    $product = ProductService::getProductById($id);
    if ($product) {
        if (!empty($product["image_url"]) && !str_contains($product["image_url"], "assets/images/")) {
            ImageStorageService::deleteImage($product["image_url"]);
        }
        
        if (ProductService::deleteProduct($id)) {
            $deletedCount++;
        }
    }
}

if ($deletedCount > 0) {
    if ($isJson) {
        echo json_encode(['success' => true, 'message' => "Successfully deleted {$deletedCount} product(s).", 'deleted' => $deletedCount]);
    } else {
        set_flash("success", "Successfully deleted " . $deletedCount . " product(s) from catalog.");
        redirect(base_url("admin/products.php"));
    }
} else {
    if ($isJson) {
        echo json_encode(['success' => false, 'message' => 'No matching products were found to delete.']);
    } else {
        set_flash("error", "No matching products were found to delete.");
        redirect(base_url("admin/products.php"));
    }
}
