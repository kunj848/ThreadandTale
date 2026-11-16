<?php
// ==============================================================================
// Thread & Tale - Enterprise Catalog & Inventory Management Service
// Primary Database: MongoDB Atlas (threadandteals)
// Secondary Resilience: PostgreSQL / SQLite
// ==============================================================================

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/services/MongoDBService.php';
require_once dirname(__DIR__) . '/services/SkuService.php';

class ProductService {

    // -------------------------------------------------------------------------
    // 1. Get Paginated Product List with dynamic filters (MongoDB Atlas Primary)
    // -------------------------------------------------------------------------
    public static function getProducts(array $filters = [], int $page = 1, int $perPage = 12): array {
        $mongo = MongoDBService::getInstance();

        if ($mongo->isConnected()) {
            return self::getProductsFromMongo($mongo, $filters, $page, $perPage);
        }

        // Fallback to SQL Database
        $db = Database::getInstance();
        $conditions = [];
        $params = [];

        if (isset($filters['status']) && $filters['status'] !== 'all' && $filters['status'] !== '') {
            $conditions[] = "p.status = :status";
            $params['status'] = $filters['status'];
        }
        // AUTOMATIC OUT OF STOCK FILTER FOR CLIENT-SIDE
        if (!empty($filters['in_stock_only'])) {
            $conditions[] = "p.stock_quantity > 0 AND p.stock_status != 'out_of_stock'";
        }
        if (!empty($filters['category_id'])) {
            $conditions[] = "p.category_id = :category_id";
            $params['category_id'] = (int)$filters['category_id'];
        }
        if (!empty($filters['search'])) {
            $conditions[] = "(p.name LIKE :search OR p.sku LIKE :search_sku OR p.description LIKE :search_desc)";
            $searchTerm = '%' . trim($filters['search']) . '%';
            $params['search'] = $searchTerm;
            $params['search_sku'] = $searchTerm;
            $params['search_desc'] = $searchTerm;
        }

        $whereClause = count($conditions) > 0 ? "WHERE " . implode(" AND ", $conditions) : "";
        $countSql = "SELECT COUNT(*) as total FROM products p {$whereClause}";
        $totalRow = $db->fetchOne($countSql, $params);
        $total = (int)($totalRow['total'] ?? 0);

        $offset = max(0, ($page - 1) * $perPage);
        $sql = "SELECT p.*, c.name as category_name, c.slug as category_slug
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                {$whereClause}
                ORDER BY p.created_at DESC
                LIMIT {$perPage} OFFSET {$offset}";

        $products = $db->fetchAll($sql, $params);
        $totalPages = ceil(max(1, $total) / max(1, $perPage));

        return [
            'products'     => $products,
            'total'        => $total,
            'current_page' => $page,
            'total_pages'  => (int)$totalPages,
            'per_page'     => $perPage
        ];
    }

    private static function getProductsFromMongo(MongoDBService $mongo, array $filters, int $page, int $perPage): array {
        $queryFilter = [];

        if (isset($filters['status']) && $filters['status'] !== 'all' && $filters['status'] !== '') {
            $queryFilter['status'] = $filters['status'];
        }
        // AUTOMATIC OUT OF STOCK TRIGGER & FILTER FOR CLIENT-SIDE
        if (!empty($filters['in_stock_only'])) {
            $queryFilter['stock_quantity'] = ['$gt' => 0];
            $queryFilter['stock_status'] = ['$ne' => 'out_of_stock'];
        }
        if (!empty($filters['category_id'])) {
            $queryFilter['category_id'] = (int)$filters['category_id'];
        }
        if (!empty($filters['search'])) {
            $search = trim($filters['search']);
            $queryFilter['$or'] = [
                ['name' => new MongoDB\BSON\Regex($search, 'i')],
                ['sku'  => new MongoDB\BSON\Regex($search, 'i')],
                ['description' => new MongoDB\BSON\Regex($search, 'i')]
            ];
        }

        // Fetch all categories for lookup
        $allCategories = $mongo->find('categories');
        $catMap = [];
        foreach ($allCategories as $c) {
            $cid = $c['id'] ?? (string)($c['_id']['$oid'] ?? '');
            $catMap[$cid] = $c['name'] ?? 'Couture';
            if (isset($c['_id']['$oid'])) {
                $catMap[$c['_id']['$oid']] = $c['name'] ?? 'Couture';
            }
        }

        $total = $mongo->count('products', $queryFilter);
        $offset = max(0, ($page - 1) * $perPage);

        $options = [
            'sort'  => ['created_at' => -1],
            'skip'  => $offset,
            'limit' => $perPage
        ];

        $rawProducts = $mongo->find('products', $queryFilter, $options);
        $products = [];

        foreach ($rawProducts as $doc) {
            $idStr = $doc['_id']['$oid'] ?? (string)($doc['sqlite_id'] ?? rand(1000, 9999));
            $catId = $doc['category_id'] ?? null;
            $catName = $catMap[$catId] ?? ($catMap[$idStr] ?? 'Luxury Couture');

            $stock = (int)($doc['stock_quantity'] ?? 0);
            $thresh = (int)($doc['low_stock_threshold'] ?? 10);
            $stockStatus = $stock <= 0 ? 'out_of_stock' : ($stock <= $thresh ? 'low_stock' : 'in_stock');

            $products[] = [
                'id'                  => $doc['sqlite_id'] ?? $idStr,
                'mongo_id'            => $idStr,
                'name'                => $doc['name'] ?? 'Product',
                'slug'                => $doc['slug'] ?? 'product',
                'sku'                 => $doc['sku'] ?? 'N/A',
                'category_id'         => $catId,
                'category_name'       => $catName,
                'description'         => $doc['description'] ?? '',
                'short_description'   => $doc['short_description'] ?? '',
                'price'               => (float)($doc['price'] ?? 0),
                'sale_price'          => !empty($doc['sale_price']) ? (float)$doc['sale_price'] : null,
                'stock_quantity'      => $stock,
                'low_stock_threshold' => $thresh,
                'stock_status'        => $stockStatus,
                'status'              => $doc['status'] ?? 'active',
                'image_url'           => $doc['image_url'] ?? 'assets/images/placeholder.jpg',
                'gallery_images'      => json_encode($doc['gallery_images'] ?? []),
                'sizes'               => json_encode($doc['sizes'] ?? []),
                'variants'            => json_encode($doc['variants'] ?? []),
                'colors'              => json_encode($doc['colors'] ?? []),
                'is_featured'         => !empty($doc['is_featured']) ? 1 : 0,
                'rating'              => (float)($doc['rating'] ?? 5.0),
                'review_count'        => (int)($doc['review_count'] ?? 0),
                'created_at'          => $doc['created_at'] ?? date('Y-m-d H:i:s')
            ];
        }

        $totalPages = ceil(max(1, $total) / max(1, $perPage));

        return [
            'products'     => $products,
            'total'        => $total,
            'current_page' => $page,
            'total_pages'  => (int)$totalPages,
            'per_page'     => $perPage
        ];
    }

    // -------------------------------------------------------------------------
    // 2. Fetch Single Product
    // -------------------------------------------------------------------------
    public static function getProductBySlug(string $slug): ?array {
        $slug = trim($slug);
        if (empty($slug)) return null;

        $mongo = MongoDBService::getInstance();
        if ($mongo->isConnected()) {
            $doc = $mongo->findOne('products', [
                '$or' => [
                    ['slug' => $slug],
                    ['name' => new MongoDB\BSON\Regex('^' . preg_quote($slug, '/') . '$', 'i')]
                ]
            ]);
            if ($doc) {
                $doc['id'] = $doc['sqlite_id'] ?? ($doc['_id']['$oid'] ?? (string)$doc['_id']);
                return $doc;
            }
        }

        $db = Database::getInstance();
        $res = $db->fetchOne("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.slug = :slug", ['slug' => $slug]);
        if ($res) return $res;

        // Fallback: match by name or common variations (e.g. blzer <-> blazer)
        $cleanSlug = str_replace('-', ' ', $slug);
        $fuzzySlug = str_replace(['blzer', 'balesar', 'tishrt'], ['blazer', 'blazer', 'tshirt'], $slug);
        $fuzzyName = str_replace('-', ' ', $fuzzySlug);

        return $db->fetchOne("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE LOWER(p.slug) = LOWER(:fuzzyslug) OR LOWER(p.name) = LOWER(:clean) OR LOWER(p.name) = LOWER(:fuzzyname)", [
            'fuzzyslug' => $fuzzySlug,
            'clean' => $cleanSlug,
            'fuzzyname' => $fuzzyName
        ]);
    }

    public static function getProductById($id): ?array {
        $idStr = trim((string)$id);
        if ($idStr === '') return null;

        $mongo = MongoDBService::getInstance();
        if ($mongo->isConnected()) {
            $orList = [];
            if (is_numeric($idStr)) {
                $orList[] = ['sqlite_id' => (int)$idStr];
                $orList[] = ['id' => (int)$idStr];
            }
            if (preg_match('/^[a-f\d]{24}$/i', $idStr)) {
                try {
                    $orList[] = ['_id' => new MongoDB\BSON\ObjectId($idStr)];
                } catch (\Throwable $e) {}
            }
            $orList[] = ['_id' => $idStr];
            $orList[] = ['id_str' => $idStr];
            $orList[] = ['sku' => $idStr];
            $orList[] = ['slug' => $idStr];

            $doc = $mongo->findOne('products', ['$or' => $orList]);
            if ($doc) {
                $doc['id'] = $doc['sqlite_id'] ?? ($doc['_id']['$oid'] ?? ($doc['id_str'] ?? $idStr));
                return $doc;
            }
        }

        $db = Database::getInstance();
        $prod = $db->fetchOne("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.id = :id OR p.sku = :sku", [
            'id' => is_numeric($idStr) ? (int)$idStr : 0,
            'sku' => $idStr
        ]);
        return $prod ?: null;
    }

    // -------------------------------------------------------------------------
    // 3. Create Product (Live Atlas insert + Inventory Log)
    // -------------------------------------------------------------------------
    public static function createProduct(array $data): ?string {
        $mongo = MongoDBService::getInstance();

        $stock = (int)($data['stock_quantity'] ?? 0);
        $thresh = (int)($data['low_stock_threshold'] ?? 10);
        $stockStatus = $stock <= 0 ? 'out_of_stock' : ($stock <= $thresh ? 'low_stock' : 'in_stock');
        $sku = !empty($data['sku']) ? strtoupper(trim($data['sku'])) : SkuService::generate('PRD');

        $doc = [
            'name'                => trim($data['name']),
            'slug'                => slugify($data['slug'] ?? $data['name']),
            'sku'                 => $sku,
            'category_id'         => !empty($data['category_id']) ? (int)$data['category_id'] : null,
            'description'         => $data['description'] ?? '',
            'highlights'          => $data['highlights'] ?? [],
            'short_description'   => $data['short_description'] ?? '',
            'price'               => (float)$data['price'],
            'sale_price'          => !empty($data['sale_price']) ? (float)$data['sale_price'] : null,
            'stock_quantity'      => $stock,
            'low_stock_threshold' => $thresh,
            'stock_status'        => $stockStatus,
            'status'              => $data['status'] ?? 'active',
            'image_url'           => $data['image_url'] ?? 'assets/images/placeholder.jpg',
            'gallery_images'      => $data['gallery_images'] ?? [],
            'sizes'               => $data['sizes'] ?? [],
            'variants'            => $data['variants'] ?? [],
            'colors'              => $data['colors'] ?? [],
            'is_featured'         => !empty($data['is_featured']) ? 1 : 0,
            'rating'              => 5.0,
            'review_count'        => 0,
            'last_restocked_at'   => date('Y-m-d H:i:s'),
            'created_at'          => date('Y-m-d H:i:s'),
            'updated_at'          => date('Y-m-d H:i:s')
        ];

        $insertedId = null;
        if ($mongo->isConnected()) {
            $insertedId = $mongo->insertOne('products', $doc);

            // Create initial Inventory Log entry
            self::logStockMovement([
                'product_id'         => $insertedId,
                'product_name'       => $doc['name'],
                'sku'                => $doc['sku'],
                'change_type'        => 'initial_stock',
                'quantity_before'    => 0,
                'quantity_change'    => $stock,
                'quantity_after'     => $stock,
                'threshold_snapshot' => $thresh,
                'status_snapshot'    => $stockStatus,
                'notes'              => 'Initial product stock creation',
                'created_by'         => $_SESSION['admin_name'] ?? 'MS. STUTI PATHAK'
            ]);
        }

        // Secondary SQLite sync
        try {
            $db = Database::getInstance();
            $db->insert('products', [
                'name'                => $doc['name'],
                'slug'                => $doc['slug'],
                'sku'                 => $doc['sku'],
                'category_id'         => $doc['category_id'],
                'description'         => $doc['description'],
                'short_description'   => $doc['short_description'],
                'price'               => $doc['price'],
                'sale_price'          => $doc['sale_price'],
                'stock_quantity'      => $doc['stock_quantity'],
                'low_stock_threshold' => $doc['low_stock_threshold'],
                'status'              => $doc['status'],
                'image_url'           => $doc['image_url'],
                'gallery_images'      => json_encode($doc['gallery_images'] ?? []),
                'sizes'               => json_encode($doc['sizes'] ?? []),
                'variants'            => json_encode($doc['variants'] ?? []),
                'colors'              => json_encode($doc['colors'] ?? []),
                'is_featured'         => $doc['is_featured']
            ]);
        } catch (\Throwable $e) {}

        self::triggerLiveSync('product_created');
        return $insertedId;
    }

    // -------------------------------------------------------------------------
    // 4. Update Stock Quantity & Log to inventory_logs (Dedicated Stock Schema)
    // -------------------------------------------------------------------------
    public static function updateStock($productId, int $newStock, string $notes = 'Quick Restock', string $createdBy = 'MS. STUTI PATHAK'): bool {
        $mongo = MongoDBService::getInstance();
        $newStock = max(0, $newStock);

        if ($mongo->isConnected()) {
            // Find existing product in MongoDB
            $filter = ['$or' => []];
            if (is_numeric($productId)) {
                $filter['$or'][] = ['sqlite_id' => (int)$productId];
                $filter['$or'][] = ['id' => (int)$productId];
            }
            if (is_string($productId) && preg_match('/^[a-f\d]{24}$/i', $productId)) {
                $filter['$or'][] = ['_id' => new MongoDB\BSON\ObjectId($productId)];
            }
            if (empty($filter['$or'])) {
                $filter = ['sku' => (string)$productId];
            }

            $product = $mongo->findOne('products', $filter);
            if ($product) {
                $qtyBefore = (int)($product['stock_quantity'] ?? 0);
                $qtyChange = $newStock - $qtyBefore;
                $thresh = (int)($product['low_stock_threshold'] ?? 10);
                $statusSnapshot = $newStock <= 0 ? 'out_of_stock' : ($newStock <= $thresh ? 'low_stock' : 'in_stock');
                $changeType = $qtyChange >= 0 ? 'restock' : 'adjustment';

                // Target match for update
                $updateFilter = [];
                if (isset($product['_id']['$oid'])) {
                    $updateFilter['_id'] = new MongoDB\BSON\ObjectId($product['_id']['$oid']);
                } else {
                    $updateFilter['sku'] = $product['sku'];
                }

                $mongo->updateOne('products', $updateFilter, [
                    'stock_quantity'    => $newStock,
                    'stock_status'      => $statusSnapshot,
                    'last_restocked_at' => date('Y-m-d H:i:s'),
                    'updated_at'        => date('Y-m-d H:i:s')
                ]);

                // Auto Trigger: If product reaches 0 stock, broadcast real-time OUT_OF_STOCK event
                if ($newStock <= 0) {
                    try {
                        $wsPayload = [
                            'type' => 'PRODUCT_OUT_OF_STOCK',
                            'product_id' => $product['_id']['$oid'] ?? (string)$productId,
                            'sku' => $product['sku'] ?? '',
                            'name' => $product['name'] ?? '',
                            'timestamp' => date('Y-m-d H:i:s')
                        ];
                        $ch = curl_init('http://localhost:5000/api/admin/broadcast-order');
                        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
                        curl_setopt($ch, CURLOPT_POST, true);
                        curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($wsPayload));
                        curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
                        curl_setopt($ch, CURLOPT_TIMEOUT_MS, 600);
                        @curl_exec($ch);
                        @curl_close($ch);
                    } catch (\Throwable $e) {}
                }

                // Insert into dedicated MongoDB Atlas inventory_logs collection
                self::logStockMovement([
                    'product_id'         => $product['_id']['$oid'] ?? (string)$productId,
                    'product_name'       => $product['name'] ?? 'Product',
                    'sku'                => $product['sku'] ?? 'N/A',
                    'change_type'        => $changeType,
                    'quantity_before'    => $qtyBefore,
                    'quantity_change'    => $qtyChange,
                    'quantity_after'     => $newStock,
                    'threshold_snapshot' => $thresh,
                    'status_snapshot'    => $statusSnapshot,
                    'notes'              => $notes,
                    'created_by'         => $createdBy
                ]);

                return true;
            }
        }

        // Secondary SQLite fallback
        try {
            $db = Database::getInstance();
            $row = $db->fetchOne("SELECT * FROM products WHERE id = :id", ['id' => $productId]);
            if ($row) {
                $db->update('products', [
                    'stock_quantity'    => $newStock,
                    'updated_at'        => date('Y-m-d H:i:s')
                ], 'id = :id', ['id' => $productId]);

                $db->insert('inventory_logs', [
                    'product_id'         => (string)$productId,
                    'product_name'       => $row['name'],
                    'sku'                => $row['sku'],
                    'change_type'        => 'restock',
                    'quantity_before'    => (int)$row['stock_quantity'],
                    'quantity_change'    => $newStock - (int)$row['stock_quantity'],
                    'quantity_after'     => $newStock,
                    'threshold_snapshot' => (int)$row['low_stock_threshold'],
                    'status_snapshot'    => $newStock <= (int)$row['low_stock_threshold'] ? 'low_stock' : 'in_stock',
                    'notes'              => $notes,
                    'created_by'         => $createdBy
                ]);
                return true;
            }
        } catch (\Throwable $e) {}

        return false;
    }

    // -------------------------------------------------------------------------
    // 4b. Update Product (MongoDB Atlas + SQL fallback)
    // -------------------------------------------------------------------------
    public static function updateProduct($id, array $data): bool {
        $mongo = MongoDBService::getInstance();

        $updateFields = [];
        if (isset($data['name'])) {
            $updateFields['name'] = trim($data['name']);
            $updateFields['slug'] = slugify($data['slug'] ?? $data['name']);
        }
        if (isset($data['sku'])) $updateFields['sku'] = strtoupper(trim($data['sku']));
        if (isset($data['category_id'])) $updateFields['category_id'] = !empty($data['category_id']) ? (int)$data['category_id'] : null;
        if (isset($data['description'])) $updateFields['description'] = $data['description'];
        if (isset($data['short_description'])) $updateFields['short_description'] = $data['short_description'];
        if (isset($data['price'])) $updateFields['price'] = (float)$data['price'];
        if (isset($data['sale_price'])) $updateFields['sale_price'] = !empty($data['sale_price']) ? (float)$data['sale_price'] : null;
        if (isset($data['stock_quantity'])) {
            $stock = (int)$data['stock_quantity'];
            $thresh = (int)($data['low_stock_threshold'] ?? 10);
            $updateFields['stock_quantity'] = $stock;
            $updateFields['stock_status'] = $stock <= 0 ? 'out_of_stock' : ($stock <= $thresh ? 'low_stock' : 'in_stock');
        }
        if (isset($data['low_stock_threshold'])) $updateFields['low_stock_threshold'] = (int)$data['low_stock_threshold'];
        if (isset($data['status'])) $updateFields['status'] = $data['status'];
        if (isset($data['is_featured'])) $updateFields['is_featured'] = !empty($data['is_featured']) ? 1 : 0;
        if (!empty($data['image_url'])) $updateFields['image_url'] = $data['image_url'];
        if (isset($data['gallery_images'])) $updateFields['gallery_images'] = $data['gallery_images'];
        if (isset($data['sizes'])) $updateFields['sizes'] = $data['sizes'];
        if (isset($data['variants'])) $updateFields['variants'] = $data['variants'];
        if (isset($data['colors'])) $updateFields['colors'] = $data['colors'];
        $updateFields['updated_at'] = date('Y-m-d H:i:s');

        $updated = false;
        if ($mongo->isConnected()) {
            $product = self::getProductById($id);
            if ($product) {
                $filter = [];
                if (isset($product['_id']['$oid'])) {
                    $filter['_id'] = new MongoDB\BSON\ObjectId($product['_id']['$oid']);
                } else {
                    $filter['sku'] = $product['sku'];
                }
                $mongo->updateOne('products', $filter, $updateFields);
                $updated = true;
            }
        }

        // Secondary SQL update
        try {
            $db = Database::getInstance();
            $sqlFields = $updateFields;
            if (isset($sqlFields['gallery_images'])) {
                $sqlFields['gallery_images'] = is_array($sqlFields['gallery_images']) ? json_encode($sqlFields['gallery_images']) : $sqlFields['gallery_images'];
            }
            if (isset($sqlFields['sizes'])) {
                $sqlFields['sizes'] = is_array($sqlFields['sizes']) ? json_encode($sqlFields['sizes']) : $sqlFields['sizes'];
            }
            if (isset($sqlFields['variants'])) {
                $sqlFields['variants'] = is_array($sqlFields['variants']) ? json_encode($sqlFields['variants']) : $sqlFields['variants'];
            }
            if (isset($sqlFields['colors'])) {
                $sqlFields['colors'] = is_array($sqlFields['colors']) ? json_encode($sqlFields['colors']) : $sqlFields['colors'];
            }
            unset($sqlFields['stock_status']);
            $db->update('products', $sqlFields, 'id = :id', ['id' => is_numeric($id) ? (int)$id : 0]);
            $updated = true;
        } catch (\Throwable $e) {}

        if ($updated) {
            self::triggerLiveSync('product_updated');
        }

        return $updated;
    }

    // -------------------------------------------------------------------------
    // 4c. Delete Product (MongoDB Atlas + SQL fallback)
    // -------------------------------------------------------------------------
    public static function deleteProduct($id): bool {
        $idStr = trim((string)$id);
        if ($idStr === '') return false;

        $mongo = MongoDBService::getInstance();
        $deleted = false;

        if ($mongo->isConnected()) {
            $product = self::getProductById($idStr);
            $deletedCount = 0;

            // 1. Try deleting by BSON ObjectId
            $oidStr = $product['_id']['$oid'] ?? ($product['id_str'] ?? (preg_match('/^[a-f\d]{24}$/i', $idStr) ? $idStr : null));
            if ($oidStr) {
                try {
                    $deletedCount += $mongo->delete('products', ['_id' => new MongoDB\BSON\ObjectId($oidStr)], ['limit' => 1]);
                } catch (\Throwable $e) {}
                try {
                    $deletedCount += $mongo->delete('products', ['_id' => $oidStr], ['limit' => 1]);
                } catch (\Throwable $e) {}
                try {
                    $deletedCount += $mongo->delete('products', ['id_str' => $oidStr], ['limit' => 1]);
                } catch (\Throwable $e) {}
            }

            // 2. Try deleting by SKU
            if (!empty($product['sku'])) {
                try {
                    $deletedCount += $mongo->delete('products', ['sku' => (string)$product['sku']], ['limit' => 1]);
                } catch (\Throwable $e) {}
            }

            // 3. Try deleting by sqlite_id
            if (!empty($product['sqlite_id'])) {
                try {
                    $deletedCount += $mongo->delete('products', ['sqlite_id' => (int)$product['sqlite_id']], ['limit' => 1]);
                } catch (\Throwable $e) {}
            }

            // Direct fallback filter
            if ($deletedCount === 0) {
                try {
                    $deletedCount += $mongo->delete('products', ['_id' => $idStr], ['limit' => 1]);
                } catch (\Throwable $e) {}
            }

            if ($deletedCount > 0) {
                $deleted = true;
            }
        }

        try {
            $db = Database::getInstance();
            $sku = $product['sku'] ?? $idStr;
            $db->delete('products', 'id = :id OR sku = :sku', [
                'id' => is_numeric($idStr) ? (int)$idStr : 0,
                'sku' => $sku
            ]);
            $deleted = true;
        } catch (\Throwable $e) {}

        if ($deleted) {
            self::triggerLiveSync('product_deleted');
        }

        return $deleted;
    }

    /**
     * Broadcast live catalog change event to MongoDB Atlas for client-side Hot Reload
     */
    public static function triggerLiveSync(string $action = 'catalog_updated'): void {
        try {
            $mongo = MongoDBService::getInstance();
            if ($mongo->isConnected()) {
                $syncDoc = [
                    'key' => 'catalog_version',
                    'version' => time() . '_' . bin2hex(random_bytes(3)),
                    'timestamp' => microtime(true),
                    'action' => $action,
                    'updated_at' => date('Y-m-d H:i:s')
                ];
                $mongo->delete('app_sync', ['key' => 'catalog_version']);
                $mongo->insertOne('app_sync', $syncDoc);
            }
        } catch (\Throwable $e) {
            error_log("[LiveSync Error] " . $e->getMessage());
        }
    }

    // -------------------------------------------------------------------------
    // 5. Dedicated Stock Log Writer (MongoDB Atlas: inventory_logs)
    // -------------------------------------------------------------------------
    public static function logStockMovement(array $data): void {
        try {
            $mongo = MongoDBService::getInstance();
            if ($mongo->isConnected()) {
                $doc = [
                    'product_id'         => (string)($data['product_id'] ?? ''),
                    'product_name'       => $data['product_name'] ?? 'Product',
                    'sku'                => $data['sku'] ?? 'N/A',
                    'change_type'        => $data['change_type'] ?? 'restock',
                    'quantity_before'    => (int)($data['quantity_before'] ?? 0),
                    'quantity_change'    => (int)($data['quantity_change'] ?? 0),
                    'quantity_after'     => (int)($data['quantity_after'] ?? 0),
                    'threshold_snapshot' => (int)($data['threshold_snapshot'] ?? 10),
                    'status_snapshot'    => $data['status_snapshot'] ?? 'in_stock',
                    'notes'              => $data['notes'] ?? '',
                    'created_by'         => $data['created_by'] ?? 'MS. STUTI PATHAK',
                    'created_at'         => date('Y-m-d H:i:s')
                ];
                $mongo->insertOne('inventory_logs', $doc);
            }
        } catch (\Throwable $e) {
            error_log("Failed to write to inventory_logs: " . $e->getMessage());
        }
    }

    // -------------------------------------------------------------------------
    // 6. Fetch Inventory Products (Sorted by stock with categories)
    // -------------------------------------------------------------------------
    public static function getInventoryProducts(): array {
        $mongo = MongoDBService::getInstance();

        if ($mongo->isConnected()) {
            $allCategories = $mongo->find('categories');
            $catMap = [];
            foreach ($allCategories as $c) {
                $cid = $c['id'] ?? (string)($c['_id']['$oid'] ?? '');
                $catMap[$cid] = $c['name'] ?? 'Couture';
                if (isset($c['_id']['$oid'])) {
                    $catMap[$c['_id']['$oid']] = $c['name'] ?? 'Couture';
                }
            }

            $rawProducts = $mongo->find('products', [], ['sort' => ['stock_quantity' => 1]]);
            $products = [];
            foreach ($rawProducts as $doc) {
                $idStr = $doc['_id']['$oid'] ?? (string)($doc['sqlite_id'] ?? '');
                $catId = $doc['category_id'] ?? null;
                $catName = $catMap[$catId] ?? 'Accessories Collection';

                $stock = (int)($doc['stock_quantity'] ?? 0);
                $thresh = (int)($doc['low_stock_threshold'] ?? 10);
                $status = $stock <= 0 ? 'Out of Stock' : ($stock <= $thresh ? 'Low Stock Alert' : 'Healthy Stock');

                $products[] = [
                    'id'                  => $idStr,
                    'name'                => $doc['name'] ?? 'Product',
                    'sku'                 => $doc['sku'] ?? 'N/A',
                    'category_name'       => $catName,
                    'stock_quantity'      => $stock,
                    'low_stock_threshold' => $thresh,
                    'status_label'        => $status,
                    'is_low'              => $stock <= $thresh,
                    'image_url'           => $doc['image_url'] ?? 'assets/images/placeholder.jpg'
                ];
            }
            return $products;
        }

        $db = Database::getInstance();
        $sql = "SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.stock_quantity ASC";
        $raw = $db->fetchAll($sql);
        $products = [];
        foreach ($raw as $p) {
            $stock = (int)($p['stock_quantity'] ?? 0);
            $thresh = (int)($p['low_stock_threshold'] ?? 10);
            $p['status_label'] = $stock <= 0 ? 'Out of Stock' : ($stock <= $thresh ? 'Low Stock Alert' : 'Healthy Stock');
            $p['is_low'] = $stock <= $thresh;
            $products[] = $p;
        }
        return $products;
    }

    // -------------------------------------------------------------------------
    // 7. Get Recent Inventory Logs (MongoDB Atlas: inventory_logs)
    // -------------------------------------------------------------------------
    public static function getInventoryLogs(int $limit = 15): array {
        $mongo = MongoDBService::getInstance();
        if ($mongo->isConnected()) {
            return $mongo->find('inventory_logs', [], [
                'sort'  => ['created_at' => -1],
                'limit' => $limit
            ]);
        }

        try {
            $db = Database::getInstance();
            return $db->fetchAll("SELECT * FROM inventory_logs ORDER BY created_at DESC LIMIT {$limit}");
        } catch (\Throwable $e) {
            return [];
        }
    }

    // -------------------------------------------------------------------------
    // 8. Categories List with Live Product Counts
    // -------------------------------------------------------------------------
    public static function getCategories(bool $onlyActive = true): array {
        $mongo = MongoDBService::getInstance();

        if ($mongo->isConnected()) {
            $filter = [];
            if ($onlyActive) {
                $filter['$or'] = [
                    ['isActive' => true],
                    ['isActive' => 1],
                    ['is_active' => true],
                    ['is_active' => 1]
                ];
            }
            $categories = $mongo->find('categories', $filter, ['sort' => ['name' => 1]]);

            // Dynamically calculate product count for each category from MongoDB
            foreach ($categories as &$c) {
                $cid = $c['id'] ?? (string)($c['_id']['$oid'] ?? '');
                $prodCount = $mongo->count('products', [
                    '$or' => [
                        ['category_id' => (int)$cid],
                        ['category_id' => $cid]
                    ]
                ]);
                $c['product_count'] = $prodCount;
                $c['id'] = $cid;
            }
            unset($c);
            return $categories;
        }

        $db = Database::getInstance();
        $where = $onlyActive ? "WHERE is_active = 1" : "";
        $sql = "SELECT c.*, COUNT(p.id) as product_count
                FROM categories c
                LEFT JOIN products p ON c.id = p.category_id
                {$where}
                GROUP BY c.id
                ORDER BY c.display_order ASC, c.name ASC";
        return $db->fetchAll($sql);
    }

    // -------------------------------------------------------------------------
    // 9. Purely Dynamic Dashboard KPIs (MongoDB Atlas Primary - NO STATIC DATA)
    // -------------------------------------------------------------------------
    public static function getDashboardStats(): array {
        $mongo = MongoDBService::getInstance();

        if ($mongo->isConnected()) {
            $allProducts = $mongo->find('products');
            $totalProducts = count($allProducts);
            $activeProducts = 0;
            $lowStockProducts = 0;
            $inStockProducts = 0;
            $outOfStockProducts = 0;

            foreach ($allProducts as $p) {
                if (($p['status'] ?? 'active') === 'active') {
                    $activeProducts++;
                }
                $stock = (int)($p['stock_quantity'] ?? 0);
                $thresh = (int)($p['low_stock_threshold'] ?? 10);
                if ($stock <= 0) {
                    $outOfStockProducts++;
                } elseif ($stock <= $thresh) {
                    $lowStockProducts++;
                } else {
                    $inStockProducts++;
                }
            }

            $totalCategories = $mongo->count('categories');
            $allOrders = $mongo->find('orders');
            $totalOrders = count($allOrders);
            $totalRevenue = 0.0;
            foreach ($allOrders as $o) {
                $totalRevenue += (float)($o['total_amount'] ?? 0);
            }

            return [
                'total_products'     => $totalProducts,
                'active_products'    => $activeProducts,
                'in_stock'           => $inStockProducts,
                'low_stock_products' => $lowStockProducts,
                'out_of_stock'       => $outOfStockProducts,
                'total_categories'   => $totalCategories,
                'total_orders'       => $totalOrders,
                'total_revenue'      => $totalRevenue
            ];
        }

        // Secondary SQL fallback
        $db = Database::getInstance();
        $totalProducts    = (int)($db->fetchOne("SELECT COUNT(*) as c FROM products")['c'] ?? 0);
        $activeProducts   = (int)($db->fetchOne("SELECT COUNT(*) as c FROM products WHERE status = 'active'")['c'] ?? 0);
        $lowStockProducts = (int)($db->fetchOne("SELECT COUNT(*) as c FROM products WHERE stock_quantity > 0 AND stock_quantity <= low_stock_threshold")['c'] ?? 0);
        $inStockProducts  = (int)($db->fetchOne("SELECT COUNT(*) as c FROM products WHERE stock_quantity > low_stock_threshold")['c'] ?? 0);
        $outOfStockProducts = (int)($db->fetchOne("SELECT COUNT(*) as c FROM products WHERE stock_quantity <= 0")['c'] ?? 0);
        $totalCategories  = (int)($db->fetchOne("SELECT COUNT(*) as c FROM categories")['c'] ?? 0);
        $totalOrders      = (int)($db->fetchOne("SELECT COUNT(*) as c FROM orders")['c'] ?? 0);
        $totalRevenue     = (float)($db->fetchOne("SELECT SUM(total_amount) as s FROM orders")['s'] ?? 0.0);

        return [
            'total_products'     => $totalProducts,
            'active_products'    => $activeProducts,
            'in_stock'           => $inStockProducts,
            'low_stock_products' => $lowStockProducts,
            'out_of_stock'       => $outOfStockProducts,
            'total_categories'   => $totalCategories,
            'total_orders'       => $totalOrders,
            'total_revenue'      => $totalRevenue
        ];
    }

    // -------------------------------------------------------------------------
    // 10. Low Stock Alerts List (MongoDB Atlas Primary)
    // -------------------------------------------------------------------------
    public static function getLowStockAlerts(int $limit = 5): array {
        $mongo = MongoDBService::getInstance();

        if ($mongo->isConnected()) {
            $all = $mongo->find('products');
            $alerts = [];
            foreach ($all as $p) {
                $stock = (int)($p['stock_quantity'] ?? 0);
                $thresh = (int)($p['low_stock_threshold'] ?? 10);
                if ($stock <= $thresh) {
                    $alerts[] = [
                        'id'                  => $p['_id']['$oid'] ?? (string)($p['sqlite_id'] ?? ''),
                        'name'                => $p['name'] ?? 'Product',
                        'sku'                 => $p['sku'] ?? 'N/A',
                        'stock_quantity'      => $stock,
                        'low_stock_threshold' => $thresh,
                        'image_url'           => $p['image_url'] ?? 'assets/images/placeholder.jpg'
                    ];
                }
            }

            // Sort ascending by stock
            usort($alerts, fn($a, $b) => $a['stock_quantity'] <=> $b['stock_quantity']);
            return array_slice($alerts, 0, $limit);
        }

        $db = Database::getInstance();
        $sql = "SELECT p.*, c.name as category_name
                FROM products p
                LEFT JOIN categories c ON p.category_id = c.id
                WHERE p.stock_quantity <= p.low_stock_threshold
                ORDER BY p.stock_quantity ASC
                LIMIT {$limit}";
        return $db->fetchAll($sql);
    }

    // -------------------------------------------------------------------------
    // 11. Dynamic Sales Analytics Calculated Directly from Database Orders
    // -------------------------------------------------------------------------
    public static function getSalesAnalytics(): array {
        $mongo = MongoDBService::getInstance();
        $orders = [];

        if ($mongo->isConnected()) {
            $orders = $mongo->find('orders');
        } else {
            try {
                $db = Database::getInstance();
                $orders = $db->fetchAll("SELECT * FROM orders");
            } catch (\Throwable $e) {}
        }

        $totalOrderCount = count($orders);
        $totalRevenueSum = 0;
        foreach ($orders as $o) {
            $totalRevenueSum += (float)($o['total_amount'] ?? 0);
        }

        $months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
        $monthlyOrders = array_fill(0, 12, 0);
        $monthlyRevenue = array_fill(0, 12, 0);

        foreach ($orders as $o) {
            $date = strtotime($o['created_at'] ?? 'now');
            $mIdx = (int)date('n', $date) - 1;
            if ($mIdx >= 0 && $mIdx < 12) {
                $monthlyOrders[$mIdx]++;
                $monthlyRevenue[$mIdx] += (float)($o['total_amount'] ?? 0);
            }
        }

        $weeklyDays = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
        $weeklyOrders = array_fill(0, 7, 0);
        $weeklyRevenue = array_fill(0, 7, 0);

        foreach ($orders as $o) {
            $date = strtotime($o['created_at'] ?? 'now');
            $dIdx = (int)date('N', $date) - 1; // 1 (Mon) - 7 (Sun)
            if ($dIdx >= 0 && $dIdx < 7) {
                $weeklyOrders[$dIdx]++;
                $weeklyRevenue[$dIdx] += (float)($o['total_amount'] ?? 0);
            }
        }

        $years = ['2023', '2024', '2025', '2026'];
        $yearlyOrders = array_fill(0, 4, 0);
        $yearlyRevenue = array_fill(0, 4, 0);

        foreach ($orders as $o) {
            $yr = date('Y', strtotime($o['created_at'] ?? 'now'));
            $yIdx = array_search($yr, $years);
            if ($yIdx !== false) {
                $yearlyOrders[$yIdx]++;
                $yearlyRevenue[$yIdx] += (float)($o['total_amount'] ?? 0);
            }
        }

        return [
            'weekly' => [
                'labels'  => $weeklyDays,
                'orders'  => $weeklyOrders,
                'revenue' => $weeklyRevenue
            ],
            'monthly' => [
                'labels'  => $months,
                'orders'  => $monthlyOrders,
                'revenue' => $monthlyRevenue
            ],
            'yearly' => [
                'labels'  => $years,
                'orders'  => $yearlyOrders,
                'revenue' => $yearlyRevenue
            ],
            'current_orders'  => $totalOrderCount,
            'current_revenue' => $totalRevenueSum
        ];
    }
}
