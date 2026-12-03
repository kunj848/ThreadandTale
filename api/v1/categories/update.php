<?php
ob_start();
header('Content-Type: application/json; charset=UTF-8');
require_once dirname(__DIR__, 3) . '/config/app.php';
require_once dirname(__DIR__, 3) . '/config/rbac.php';
require_once dirname(__DIR__, 3) . '/services/AuthService.php';
require_once dirname(__DIR__, 3) . '/config/database.php';
require_once dirname(__DIR__, 3) . '/services/MongoDBService.php';
require_once dirname(__DIR__, 3) . '/services/ImageStorageService.php';

if (!in_array($_SERVER['REQUEST_METHOD'] ?? 'GET', ['POST', 'PUT'], true)) {
    http_response_code(405);
    if (ob_get_length()) ob_clean();
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

$jsonBody = tt_read_json_body(1048576);
tt_rate_limit('categories_update', 20, 60);
tt_require_admin_or_api_key('products.edit', true, $jsonBody);

$db = Database::getInstance();
$mongo = MongoDBService::getInstance();

$id = trim($_POST['id'] ?? $jsonBody['id'] ?? '');
$name = trim($_POST['name'] ?? $jsonBody['name'] ?? '');
$slug = trim($_POST['slug'] ?? $jsonBody['slug'] ?? '');
$description = trim($_POST['description'] ?? $jsonBody['description'] ?? '');
$isActive = isset($_POST['is_active']) ? (int)$_POST['is_active'] : (isset($jsonBody['is_active']) ? (int)$jsonBody['is_active'] : 0);

if (empty($id) || empty($name)) {
    if (ob_get_length()) ob_clean();
    echo json_encode(['success' => false, 'message' => 'Category ID and Name are required.']);
    exit;
}

if (empty($slug)) {
    $slug = strtolower(trim(preg_replace('/[^A-Za-z0-9-]+/', '-', $name)));
}

// Check for image upload using valid ImageStorageService method
$imageUrl = null;
$imgFile = !empty($_FILES['category_image']['tmp_name']) ? $_FILES['category_image'] : (!empty($_FILES['image']['tmp_name']) ? $_FILES['image'] : null);
if ($imgFile) {
    try {
        $uploadRes = ImageStorageService::uploadCategoryImage($imgFile);
        if (!empty($uploadRes['success']) && !empty($uploadRes['image_url'])) {
            $imageUrl = $uploadRes['image_url'];
        }
    } catch (\Throwable $e) {
        error_log("Category update image upload notice: " . $e->getMessage());
    }
}

try {
    // 1. Update SQLite
    $updateData = [
        'name' => $name,
        'slug' => $slug,
        'description' => $description,
        'is_active' => $isActive
    ];
    if ($imageUrl) {
        $updateData['image_url'] = $imageUrl;
    }

    if (is_numeric($id)) {
        $db->update('categories', $updateData, 'id = :id', ['id' => (int)$id]);
    } else {
        // In case id is non-numeric, try matching slug or id
        try {
            $db->update('categories', $updateData, 'slug = :slug', ['slug' => $slug]);
        } catch (\Throwable $t) {}
    }

    // 2. Update MongoDB Atlas
    if ($mongo && $mongo->isConnected()) {
        $mongoData = [
            'name' => $name,
            'slug' => $slug,
            'description' => $description,
            'isActive' => (bool)$isActive,
            'updatedAt' => date('Y-m-d H:i:s')
        ];
        if ($imageUrl) {
            $mongoData['imageUrl'] = $imageUrl;
            $mongoData['image_url'] = $imageUrl;
        }

        $mongo->update('categories', ['_id' => $id], ['$set' => $mongoData]);
        if (is_numeric($id)) {
            $mongo->update('categories', ['id' => (int)$id], ['$set' => $mongoData]);
        }
    }

    if (ob_get_length()) ob_clean();
    echo json_encode([
        'success' => true,
        'message' => "Category '{$name}' updated successfully in Database!"
    ]);
    exit;
} catch (\Throwable $e) {
    if (ob_get_length()) ob_clean();
    echo json_encode([
        'success' => false,
        'message' => 'Update failed: ' . $e->getMessage()
    ]);
    exit;
}

