<?php
// ==============================================================================
// REST API: Create Category & Store in MongoDB Atlas + SQLite
// Endpoint: POST /api/v1/categories/create.php
// ==============================================================================

ob_start();

header('Content-Type: application/json; charset=UTF-8');
require_once dirname(dirname(dirname(__DIR__))) . '/config/app.php';
require_once dirname(dirname(dirname(__DIR__))) . '/config/rbac.php';
require_once dirname(dirname(dirname(__DIR__))) . '/services/AuthService.php';
require_once dirname(dirname(dirname(__DIR__))) . '/services/ProductService.php';
require_once dirname(dirname(dirname(__DIR__))) . '/services/MongoDBService.php';
require_once dirname(dirname(dirname(__DIR__))) . '/services/ImageStorageService.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    if (ob_get_length()) ob_clean();
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

tt_rate_limit('categories_create', 20, 60);
tt_require_admin_or_api_key('products.create');

$name = trim($_POST['name'] ?? $_POST['category_name'] ?? '');
$slug = trim($_POST['slug'] ?? '');
$desc = trim($_POST['description'] ?? '');
$parentId = (!empty($_POST['parent_id']) && is_numeric($_POST['parent_id'])) ? (int)$_POST['parent_id'] : null;
$isActive = isset($_POST['is_active']) ? 1 : 0;

if (empty($name)) {
    http_response_code(400);
    if (ob_get_length()) ob_clean();
    echo json_encode(['success' => false, 'message' => 'Category Name is required.']);
    exit;
}

if (empty($slug)) {
    $slug = function_exists('slugify') ? slugify($name) : strtolower(preg_replace('/[^a-zA-Z0-9]+/', '-', $name));
}

// 1. Generate category prefix for SKU (e.g. Kurtis -> KUR, T-Shirts -> TSH)
$cleanName = preg_replace('/[^A-Za-z]/', '', $name);
$prefix = strtoupper(substr($cleanName, 0, 3));
if (strlen($prefix) < 3) $prefix = str_pad($prefix, 3, 'X');

// 2. Image Processing via Cloudinary with Local Fallback
$imageUrl = 'assets/images/women_col.jpg';
$cloudinaryData = null;

$imgFile = !empty($_FILES['category_image']['tmp_name']) ? $_FILES['category_image'] : (!empty($_FILES['image']['tmp_name']) ? $_FILES['image'] : null);
if ($imgFile) {
    try {
        $up = ImageStorageService::uploadCategoryImage($imgFile);
        if (!empty($up['success']) && !empty($up['image_url'])) {
            $imageUrl = $up['image_url'];
            $cloudinaryData = $up['cloudinary'] ?? null;
        }
    } catch (\Throwable $e) {
        error_log("Category image upload notice: " . $e->getMessage());
    }
}

$db = Database::getInstance();
$mongo = MongoDBService::getInstance();

try {
    // 3. SQLite Persistence
    $existing = $db->fetchOne("SELECT id FROM categories WHERE slug = ?", [$slug]);
    if ($existing) {
        $slug .= '-' . rand(100, 999);
    }
    
    // Check if parent_id column exists
    $insertData = [
        'name' => $name,
        'slug' => $slug,
        'description' => $desc,
        'image_url' => $imageUrl,
        'is_active' => $isActive
    ];

    try {
        $cols = $db->fetchAll("PRAGMA table_info(categories)");
        $colNames = array_column($cols, 'name');
        if (in_array('parent_id', $colNames)) {
            $insertData['parent_id'] = $parentId;
        }
    } catch (\Throwable $e) {}

    $localId = $db->insert('categories', $insertData);

    // 4. MongoDB Atlas Live Schema Persistence
    $atlasId = null;
    if ($mongo && $mongo->isConnected()) {
        $mongoDoc = [
            'id' => (int)$localId,
            'name' => $name,
            'slug' => $slug,
            'prefix' => $prefix,
            'description' => $desc,
            'parent_id' => $parentId,
            'imageUrl' => $imageUrl,
            'cloudinary' => $cloudinaryData,
            'isActive' => (bool)$isActive,
            'productsCount' => 0,
            'createdAt' => date('Y-m-d H:i:s'),
            'updatedAt' => date('Y-m-d H:i:s')
        ];
        $atlasId = $mongo->insertOne('categories', $mongoDoc);
    }

    if (ob_get_length()) ob_clean();
    echo json_encode([
        'success' => true,
        'message' => "Category '{$name}' created and saved successfully!",
        'data' => [
            'id' => $localId,
            'atlas_id' => $atlasId,
            'name' => $name,
            'slug' => $slug,
            'prefix' => $prefix,
            'imageUrl' => $imageUrl
        ]
    ]);
} catch (Exception $e) {
    http_response_code(500);
    if (ob_get_length()) ob_clean();
    echo json_encode(['success' => false, 'message' => 'Database operation failed: ' . $e->getMessage()]);
}
exit;
