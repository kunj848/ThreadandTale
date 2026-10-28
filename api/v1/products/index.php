<?php
// ==============================================================================
// Thread & Tale - Products REST API Endpoint
// Supports:
// - GET  /api/v1/products/index.php  (List products with filters & pagination)
// - POST /api/v1/products/index.php (Single or Bulk Multi-Product Creation)
// - OPTIONS /api/v1/products/index.php (CORS Preflight)
// ==============================================================================

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once dirname(__DIR__, 3) . '/config/app.php';
require_once dirname(__DIR__, 3) . '/services/ProductService.php';
require_once dirname(__DIR__, 3) . '/services/ImageStorageService.php';

$method = $_SERVER['REQUEST_METHOD'];

try {
    if ($method === 'GET') {
        $search = trim($_GET['search'] ?? '');
        $categoryId = !empty($_GET['category_id']) ? (int)$_GET['category_id'] : null;
        $status = $_GET['status'] ?? 'all';
        $page = max(1, (int)($_GET['page'] ?? 1));
        $perPage = max(1, min(100, (int)($_GET['per_page'] ?? 20)));

        $result = ProductService::getProducts([
            'search' => $search,
            'category_id' => $categoryId,
            'status' => $status
        ], $page, $perPage);

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'data' => $result['products'],
            'pagination' => [
                'total' => $result['total'],
                'current_page' => $result['current_page'],
                'total_pages' => $result['total_pages'],
                'per_page' => $result['per_page']
            ]
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }

    if ($method === 'POST') {
        // Parse JSON or Multipart/Urlencoded input
        $contentType = $_SERVER['CONTENT-TYPE'] ?? '';
        $rawInput = file_get_contents('php://input');
        $data = null;

        if (str_contains($contentType, 'application/json') || (!empty($rawInput) && $rawInput[0] === '{' || !empty($rawInput) && $rawInput[0] === '[')) {
            $data = json_decode($rawInput, true);
        } else {
            $data = $_POST;
        }

        if (empty($data)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'Invalid or empty request payload. Expected JSON object or array of products.'
            ]);
            exit;
        }

        // Determine if input is a single product or multiple products
        $productsToInsert = [];
        if (isset($data['products']) && is_array($data['products'])) {
            $productsToInsert = $data['products'];
        } elseif (array_is_list($data) && !empty($data) && is_array($data[0])) {
            $productsToInsert = $data;
        } else {
            $productsToInsert = [$data];
        }

        if (empty($productsToInsert)) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'error' => 'No products found to process.'
            ]);
            exit;
        }

        $createdProducts = [];
        $errors = [];

        // Fetch categories lookup for name-to-id resolution
        $categoriesList = ProductService::getCategories(false);
        $categoryMap = [];
        foreach ($categoriesList as $cat) {
            $categoryMap[strtolower(trim($cat['name']))] = (int)$cat['id'];
            $categoryMap[strtolower(trim($cat['slug']))] = (int)$cat['id'];
        }

        // Default luxury images list for automatic fallback
        $defaultImages = [
            'assets/images/kurti.jpg',
            'assets/images/shirt.jpg',
            'assets/images/bag.jpg',
            'assets/images/watch.jpg',
            'assets/images/kurti_2.jpg',
            'assets/images/shirt_2.jpg'
        ];

        foreach ($productsToInsert as $index => $item) {
            $rowNum = $index + 1;
            $name = trim($item['name'] ?? '');
            $sku = strtoupper(trim($item['sku'] ?? ''));
            $price = (float)($item['price'] ?? 0);

            if (empty($name)) {
                $errors[] = "Item #{$rowNum}: Product Name is required.";
                continue;
            }

            if (empty($sku)) {
                $sku = 'TT-' . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 3)) . '-' . rand(100, 999);
            }

            if ($price <= 0) {
                $errors[] = "Item #{$rowNum} (\"{$name}\"): Valid price greater than 0 is required.";
                continue;
            }

            // Resolve Category
            $categoryId = !empty($item['category_id']) ? (int)$item['category_id'] : null;
            if (!$categoryId && !empty($item['category'])) {
                $catKey = strtolower(trim($item['category']));
                if (isset($categoryMap[$catKey])) {
                    $categoryId = $categoryMap[$catKey];
                }
            }

            // Resolve Image
            $imageUrl = trim($item['image_url'] ?? '');
            if (empty($imageUrl)) {
                $imageUrl = $defaultImages[$index % count($defaultImages)];
            }

            $salePrice = !empty($item['sale_price']) ? (float)$item['sale_price'] : null;
            $stockQuantity = isset($item['stock_quantity']) ? (int)$item['stock_quantity'] : 15;
            $lowStockThreshold = isset($item['low_stock_threshold']) ? (int)$item['low_stock_threshold'] : 10;
            $status = in_array(strtolower($item['status'] ?? ''), ['active', 'draft', 'archived']) ? strtolower($item['status']) : 'active';
            $isFeatured = !empty($item['is_featured']) ? 1 : 0;
            $shortDescription = trim($item['short_description'] ?? '');
            $description = trim($item['description'] ?? '');

            try {
                $newId = ProductService::createProduct([
                    'name' => $name,
                    'sku' => $sku,
                    'category_id' => $categoryId,
                    'price' => $price,
                    'sale_price' => $salePrice,
                    'stock_quantity' => $stockQuantity,
                    'low_stock_threshold' => $lowStockThreshold,
                    'status' => $status,
                    'is_featured' => $isFeatured,
                    'image_url' => $imageUrl,
                    'short_description' => $shortDescription,
                    'description' => $description
                ]);

                $createdProducts[] = [
                    'id' => $newId,
                    'name' => $name,
                    'sku' => $sku,
                    'category_id' => $categoryId,
                    'price' => $price,
                    'sale_price' => $salePrice,
                    'stock_quantity' => $stockQuantity,
                    'status' => $status,
                    'is_featured' => $isFeatured,
                    'image_url' => $imageUrl
                ];
            } catch (\Throwable $e) {
                $errors[] = "Item #{$rowNum} (\"{$name}\"): Database error - " . $e->getMessage();
            }
        }

        if (count($createdProducts) > 0) {
            http_response_code(201); // Created
            echo json_encode([
                'success' => true,
                'message' => count($createdProducts) . ' product(s) successfully created and stored in database via REST API.',
                'count' => count($createdProducts),
                'products' => $createdProducts,
                'errors' => $errors
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        } else {
            http_response_code(422); // Unprocessable Entity
            echo json_encode([
                'success' => false,
                'error' => 'Failed to create products.',
                'details' => $errors
            ], JSON_PRETTY_PRINT);
        }
        exit;
    }

    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method Not Allowed']);
} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Internal Server Error: ' . $e->getMessage()
    ]);
}
