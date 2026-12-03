<?php
// ==============================================================================
// Thread & Tale - Products REST API Endpoint
// Supports:
// - GET    /api/v1/products/index.php        (List products with filters & pagination)
// - GET    /api/v1/products/index.php?id={id}(Retrieve single product)
// - POST   /api/v1/products/index.php        (Single or Bulk Multi-Product Creation)
// - PUT    /api/v1/products/index.php?id={id}(Update product)
// - OPTIONS/api/v1/products/index.php        (CORS Preflight)
// ==============================================================================

header('Content-Type: application/json; charset=UTF-8');

require_once dirname(__DIR__, 3) . '/config/app.php';
require_once dirname(__DIR__, 3) . '/config/rbac.php';
require_once dirname(__DIR__, 3) . '/services/AuthService.php';
require_once dirname(__DIR__, 3) . '/services/ProductService.php';
require_once dirname(__DIR__, 3) . '/services/ImageStorageService.php';
require_once dirname(__DIR__, 3) . '/services/SkuService.php';

tt_apply_cors(['GET', 'POST', 'PUT', 'OPTIONS']);

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

$method = $_SERVER['REQUEST_METHOD'];
tt_rate_limit('products_api_' . strtolower($method), 60, 60);
if (in_array($method, ['POST', 'PUT'], true)) {
    $parsedBody = tt_read_json_body(1048576);
    tt_require_admin_or_api_key($method === 'POST' ? 'products.create' : 'products.edit', true, $parsedBody);
}

try {
    // -------------------------------------------------------------------------
    // GET: Single product or paginated list
    // -------------------------------------------------------------------------
    if ($method === 'GET') {
        // Single Product by ID
        if (!empty($_GET['id'])) {
            $id = (int)$_GET['id'];
            $product = ProductService::getProductById($id);
            if (!$product) {
                http_response_code(404);
                echo json_encode(['success' => false, 'error' => "Product with ID {$id} not found."]);
                exit;
            }
            http_response_code(200);
            echo json_encode([
                'success' => true,
                'data' => $product
            ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            exit;
        }

        // List with filters & pagination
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

    // -------------------------------------------------------------------------
    // PUT: Update an existing product
    // -------------------------------------------------------------------------
    if ($method === 'PUT') {
        $rawInput = file_get_contents('php://input');
        $data = json_decode($rawInput, true) ?? [];
        $id = (int)($_GET['id'] ?? $data['id'] ?? 0);

        if ($id <= 0) {
            http_response_code(400);
            echo json_encode(['success' => false, 'error' => 'Product ID is required for update.']);
            exit;
        }

        $existing = ProductService::getProductById($id);
        if (!$existing) {
            http_response_code(404);
            echo json_encode(['success' => false, 'error' => "Product with ID {$id} not found."]);
            exit;
        }

        // Validate SKU if changed
        if (!empty($data['sku']) && $data['sku'] !== $existing['sku']) {
            if (SkuService::skuExists($data['sku'], $id)) {
                http_response_code(422);
                echo json_encode(['success' => false, 'error' => "SKU \"{$data['sku']}\" is already in use by another product."]);
                exit;
            }
        }

        // Merge update
        $updatePayload = array_merge($existing, $data);
        ProductService::updateProduct($id, $updatePayload);
        $updatedProduct = ProductService::getProductById($id);

        http_response_code(200);
        echo json_encode([
            'success' => true,
            'message' => 'Product successfully updated.',
            'data' => $updatedProduct
        ], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        exit;
    }

    // -------------------------------------------------------------------------
    // POST: Create single or multiple products
    // -------------------------------------------------------------------------
    if ($method === 'POST') {
        $contentType = $_SERVER['CONTENT-TYPE'] ?? '';
        $rawInput = file_get_contents('php://input');
        $data = null;

        if (str_contains($contentType, 'application/json') || (!empty($rawInput) && ($rawInput[0] === '{' || $rawInput[0] === '['))) {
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

        // Single or array of products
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
            echo json_encode(['success' => false, 'error' => 'No products found to process.']);
            exit;
        }

        $createdProducts = [];
        $errors = [];

        // Categories map for name-to-id resolution
        $categoriesList = ProductService::getCategories(false);
        $categoryMap = [];
        foreach ($categoriesList as $cat) {
            $categoryMap[strtolower(trim($cat['name']))] = (int)$cat['id'];
            $categoryMap[strtolower(trim($cat['slug']))] = (int)$cat['id'];
        }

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

            // Automatic 12-Digit SKU generation if empty or requested
            if (empty($sku)) {
                if ($categoryId) {
                    try {
                        $sku = SkuService::generateSku($categoryId);
                    } catch (Throwable $e) {
                        $sku = 'TT-' . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 3)) . '-' . rand(100, 999);
                    }
                } else {
                    $sku = 'TT-' . strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $name), 0, 3)) . '-' . rand(100, 999);
                }
            } else {
                // If 12-digit numeric SKU, validate category prefix
                if (ctype_digit($sku) && strlen($sku) === 12 && $categoryId) {
                    if (!SkuService::validateSku($sku, $categoryId)) {
                        $errors[] = "Item #{$rowNum} (\"{$name}\"): SKU \"{$sku}\" does not match category ID {$categoryId}.";
                        continue;
                    }
                }
                // Check uniqueness
                if (SkuService::skuExists($sku)) {
                    $errors[] = "Item #{$rowNum} (\"{$name}\"): SKU \"{$sku}\" already exists.";
                    continue;
                }
            }

            // Image resolution
            $imageUrl = trim($item['cloudinary_secure_url'] ?? $item['image_url'] ?? '');
            if (empty($imageUrl)) {
                $imageUrl = $defaultImages[$index % count($defaultImages)];
            }
            $cloudinaryPublicId = $item['cloudinary_public_id'] ?? null;
            $galleryImages = $item['gallery_images'] ?? [];
            $variants = $item['variants'] ?? [];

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
                    'cloudinary_secure_url' => ($imageUrl !== $defaultImages[$index % count($defaultImages)]) ? $imageUrl : null,
                    'cloudinary_public_id' => $cloudinaryPublicId,
                    'gallery_images' => $galleryImages,
                    'variants' => $variants,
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
                    'image_url' => $imageUrl,
                    'cloudinary_public_id' => $cloudinaryPublicId
                ];
            } catch (Throwable $e) {
                $errors[] = "Item #{$rowNum} (\"{$name}\"): Error - " . $e->getMessage();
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
            http_response_code(422); // Unprocessable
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
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => 'Internal Server Error: ' . $e->getMessage()
    ]);
}
