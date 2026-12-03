<?php
// ==============================================================================
// Thread & Tale - MongoDB Atlas Enterprise Service
// Native High-Performance MongoDB Driver Integration for PHP 8.1
// ==============================================================================

require_once dirname(__DIR__) . '/config/app.php';

class MongoDBService {
    private static ?MongoDBService $instance = null;
    private ?MongoDB\Driver\Manager $manager = null;
    private string $databaseName = 'threadandteals';
    private string $connectionUri = '';
    private bool $isConnected = false;
    private ?string $lastError = null;

    private function __construct() {
        $this->connect();
    }

    public static function getInstance(): MongoDBService {
        if (self::$instance === null) {
            self::$instance = new MongoDBService();
        }
        return self::$instance;
    }

    private function connect(): void {
        $uri = env('MONGODB_URI', '');
        $this->databaseName = env('MONGODB_DATABASE', 'threadandteals');
        $this->connectionUri = $uri;

        if (empty($uri)) {
            $this->lastError = "MongoDB Atlas URI is not configured in .env (MONGODB_URI).";
            return;
        }

        // Optional Direct Shard Replica Set Fallback configured via environment
        $shardUri = (string)env('MONGODB_SHARD_URI', '');

        $urisToTry = array_values(array_filter([$uri, $shardUri], static function ($u) {
            return is_string($u) && trim($u) !== '';
        }));
        foreach ($urisToTry as $u) {
            try {
                $this->manager = new MongoDB\Driver\Manager($u, [
                    'serverSelectionTimeoutMS' => 4000,
                    'connectTimeoutMS' => 4000,
                ]);

                $cmd = new MongoDB\Driver\Command(['ping' => 1]);
                $this->manager->executeCommand($this->databaseName, $cmd);
                $this->isConnected = true;
                $this->lastError = null;
                $this->connectionUri = $u;
                return;
            } catch (\Throwable $e) {
                $this->isConnected = false;
                $this->lastError = $e->getMessage();
            }
        }
        error_log("MongoDB Atlas Connection Failed: " . $this->lastError);
    }

    public function isConnected(): bool {
        return $this->isConnected;
    }

    public function getLastError(): ?string {
        return $this->lastError;
    }

    public function getDatabaseName(): string {
        return $this->databaseName;
    }

    public function getManager(): ?MongoDB\Driver\Manager {
        return $this->manager;
    }

    /**
     * Ping the Atlas cluster and return status + latency in milliseconds
     */
    public function ping(): array {
        if (!$this->isConnected || !$this->manager) {
            return [
                'success' => false,
                'error' => $this->lastError ?: 'MongoDB Manager not initialized'
            ];
        }

        $startTime = microtime(true);
        try {
            $cmd = new MongoDB\Driver\Command(['ping' => 1]);
            $cursor = $this->manager->executeCommand($this->databaseName, $cmd);
            $response = current($cursor->toArray());
            $latency = round((microtime(true) - $startTime) * 1000, 2);

            return [
                'success' => true,
                'latency_ms' => $latency,
                'response' => (array)$response
            ];
        } catch (\Throwable $e) {
            return [
                'success' => false,
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * Execute a database command (e.g. buildInfo, collStats)
     */
    public function executeCommand(array $command): array {
        if (!$this->manager) return [];
        $cmd = new MongoDB\Driver\Command($command);
        $cursor = $this->manager->executeCommand($this->databaseName, $cmd);
        $result = $cursor->toArray();
        return json_decode(json_encode($result), true);
    }

    /**
     * List all collections in the current database
     */
    public function listCollections(): array {
        if (!$this->isConnected) return [];
        try {
            $cmd = new MongoDB\Driver\Command(['listCollections' => 1]);
            $cursor = $this->manager->executeCommand($this->databaseName, $cmd);
            $names = [];
            foreach ($cursor as $coll) {
                $names[] = $coll->name;
            }
            return $names;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Find documents in a collection
     */
    public function find(string $collection, array $filter = [], array $options = []): array {
        if (!$this->isConnected || !$this->manager) return [];
        try {
            $query = new MongoDB\Driver\Query($filter, $options);
            $namespace = "{$this->databaseName}.{$collection}";
            $cursor = $this->manager->executeQuery($namespace, $query);
            $results = [];
            foreach ($cursor as $doc) {
                $item = json_decode(json_encode($doc), true);
                if (isset($item['_id']['$oid'])) {
                    $item['id_str'] = $item['_id']['$oid'];
                }
                $results[] = $item;
            }
            return $results;
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            return [];
        }
    }

    /**
     * Find a single document
     */
    public function findOne(string $collection, array $filter = [], array $options = []): ?array {
        $options['limit'] = 1;
        $results = $this->find($collection, $filter, $options);
        return !empty($results) ? $results[0] : null;
    }

    /**
     * Insert a single document
     */
    public function insertOne(string $collection, array $document): ?string {
        if (!$this->isConnected || !$this->manager) return null;
        try {
            $bulk = new MongoDB\Driver\BulkWrite();
            if (!isset($document['created_at'])) {
                $document['created_at'] = date('Y-m-d H:i:s');
            }
            $oid = $bulk->insert($document);
            $namespace = "{$this->databaseName}.{$collection}";
            $this->manager->executeBulkWrite($namespace, $bulk);
            $this->notifySecondarySync($collection, 'insertOne', [
                'document' => $document,
                'inserted_id' => (string)$oid,
            ]);
            return (string)$oid;
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            return null;
        }
    }

    /**
     * Insert multiple documents
     */
    public function insertMany(string $collection, array $documents): int {
        if (!$this->isConnected || !$this->manager || empty($documents)) return 0;
        try {
            $bulk = new MongoDB\Driver\BulkWrite();
            $docsToSync = [];
            foreach ($documents as $doc) {
                if (!isset($doc['created_at'])) {
                    $doc['created_at'] = date('Y-m-d H:i:s');
                }
                $oid = $bulk->insert($doc);
                if (!isset($doc['_id'])) {
                    $doc['_id'] = (string)$oid;
                }
                $docsToSync[] = $doc;
            }
            $namespace = "{$this->databaseName}.{$collection}";
            $result = $this->manager->executeBulkWrite($namespace, $bulk);
            $insertedCount = $result->getInsertedCount();
            if ($insertedCount > 0) {
                $this->notifySecondarySync($collection, 'insertMany', [
                    'documents' => $docsToSync,
                ]);
            }
            return $insertedCount;
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            return 0;
        }
    }

    /**
     * Update documents matching filter
     */
    public function update(string $collection, array $filter, array $updateData, array $options = []): int {
        if (!$this->isConnected || !$this->manager) return 0;
        try {
            $bulk = new MongoDB\Driver\BulkWrite();
            $updateOptions = array_merge(['multi' => false, 'upsert' => false], $options);
            $payload = isset($updateData['$set']) ? $updateData : ['$set' => $updateData];
            $bulk->update($filter, $payload, $updateOptions);
            $namespace = "{$this->databaseName}.{$collection}";
            $result = $this->manager->executeBulkWrite($namespace, $bulk);
            $modified = $result->getModifiedCount();
            if ($modified > 0 || $result->getUpsertedCount() > 0) {
                $this->notifySecondarySync($collection, 'update', [
                    'filter' => $filter,
                    'updateData' => $payload,
                ]);
            }
            return $modified;
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            return 0;
        }
    }

    public function updateOne(string $collection, array $filter, array $updateData, array $options = []): int {
        if (!$this->isConnected || !$this->manager) return 0;
        try {
            $bulk = new MongoDB\Driver\BulkWrite();
            $updateOptions = array_merge(['multi' => false, 'upsert' => false], $options);
            $bulk->update($filter, ['$set' => $updateData], $updateOptions);
            $namespace = "{$this->databaseName}.{$collection}";
            $result = $this->manager->executeBulkWrite($namespace, $bulk);
            $modified = $result->getModifiedCount();
            if ($modified > 0 || $result->getUpsertedCount() > 0) {
                $this->notifySecondarySync($collection, 'updateOne', [
                    'filter' => $filter,
                    'updateData' => ['$set' => $updateData],
                ]);
            }
            return $modified;
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            return 0;
        }
    }

    /**
     * Delete documents matching filter
     */
    public function delete(string $collection, array $filter, array $options = []): int {
        if (!$this->isConnected || !$this->manager) return 0;
        try {
            $bulk = new MongoDB\Driver\BulkWrite();
            $limit = $options['limit'] ?? 0;
            $bulk->delete($filter, ['limit' => $limit]);
            $namespace = "{$this->databaseName}.{$collection}";
            $result = $this->manager->executeBulkWrite($namespace, $bulk);
            $deleted = $result->getDeletedCount();
            if ($deleted > 0) {
                $this->notifySecondarySync($collection, 'delete', [
                    'filter' => $filter,
                ]);
            }
            return $deleted;
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            return 0;
        }
    }

    /**
     * Trigger non-blocking secondary MySQL synchronization after MongoDB mutations.
     */
    private function notifySecondarySync(string $collection, string $operation, array $context = []): void {
        try {
            $syncFile = __DIR__ . '/DatabaseSyncService.php';
            if (file_exists($syncFile)) {
                require_once $syncFile;
                DatabaseSyncService::getInstance()->syncMutation($collection, $operation, $context);
            }
        } catch (\Throwable $e) {
            error_log('[Thread&Tale][MongoDBService] Secondary MySQL sync error (ignored): ' . $e->getMessage());
        }
    }

    /**
     * Run an aggregation pipeline on a collection
     */
    public function aggregate(string $collection, array $pipeline): array {
        if (!$this->isConnected || !$this->manager) return [];
        try {
            $cmd = new MongoDB\Driver\Command([
                'aggregate' => $collection,
                'pipeline'  => $pipeline,
                'cursor'    => new \stdClass()
            ]);
            $cursor = $this->manager->executeCommand($this->databaseName, $cmd);
            $results = [];
            foreach ($cursor as $doc) {
                $item = json_decode(json_encode($doc), true);
                if (isset($item['_id']['$oid'])) {
                    $item['id_str'] = $item['_id']['$oid'];
                }
                $results[] = $item;
            }
            return $results;
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            error_log("MongoDB aggregate error on {$collection}: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Create index on a collection
     */
    public function createIndex(string $collection, array $keys, array $options = []): bool {
        if (!$this->isConnected || !$this->manager) return false;
        try {
            $indexName = $options['name'] ?? implode('_', array_keys($keys)) . '_idx';
            $indexDoc = [
                'key' => (object)$keys,
                'name' => $indexName
            ];
            if (!empty($options['unique'])) {
                $indexDoc['unique'] = true;
            }
            $cmd = new MongoDB\Driver\Command([
                'createIndexes' => $collection,
                'indexes' => [$indexDoc]
            ]);
            $this->manager->executeCommand($this->databaseName, $cmd);
            return true;
        } catch (\Throwable $e) {
            $this->lastError = $e->getMessage();
            error_log("MongoDB createIndex error on {$collection}: " . $e->getMessage());
            return false;
        }
    }

    /**
     * Count documents in a collection
     */
    public function count(string $collection, array $filter = []): int {
        if (!$this->isConnected || !$this->manager) return 0;
        try {
            $cmd = new MongoDB\Driver\Command([
                'count' => $collection,
                'query' => (object)$filter
            ]);
            $cursor = $this->manager->executeCommand($this->databaseName, $cmd);
            $res = current($cursor->toArray());
            return (int)($res->n ?? 0);
        } catch (\Throwable $e) {
            return 0;
        }
    }

    /**
     * Seed initial collections into MongoDB Atlas (Admins, Categories, Products, Settings)
     */
    public function seedInitialData(): array {
        if (!$this->isConnected) {
            return ['success' => false, 'error' => 'MongoDB not connected'];
        }

        $seeded = [];

        // 1. Admins
        if ($this->count('admins') === 0) {
            $seedPassword = (string)env('SEED_ADMIN_PASSWORD', '');
            if ($seedPassword === '') {
                $seedPassword = bin2hex(random_bytes(16));
            }
            $adminHash = password_hash($seedPassword, PASSWORD_DEFAULT);
            $this->insertOne('admins', [
                'id' => 1,
                'name' => 'MS. STUTI PATHAK',
                'email' => env('SEED_ADMIN_EMAIL', 'admin@threadandtale.com'),
                'password_hash' => $adminHash,
                'role' => 'admin',
                'failed_login_attempts' => 0,
                'locked_until' => null,
                'last_login_at' => null,
                'created_at' => date('Y-m-d H:i:s')
            ]);
            $seeded[] = 'admins (seeded from environment)';
        }

        // 2. Categories
        if ($this->count('categories') === 0) {
            $categories = [
                [
                    'id' => 1,
                    'name' => 'Women Collection',
                    'slug' => 'women',
                    'description' => 'Exquisite Indian couture, embroidered Anarkali kurtis, designer sarees, and modern ethnic silhouettes.',
                    'image_url' => 'assets/images/women_col.jpg',
                    'is_active' => 1,
                    'display_order' => 1
                ],
                [
                    'id' => 2,
                    'name' => 'Men Collection',
                    'slug' => 'men',
                    'description' => 'Refined casual shirts, tailored jackets, timeless kurtas, and luxury menswear.',
                    'image_url' => 'assets/images/men_col.jpg',
                    'is_active' => 1,
                    'display_order' => 2
                ],
                [
                    'id' => 3,
                    'name' => 'Accessories Collection',
                    'slug' => 'accessories',
                    'description' => 'Handcrafted leather bags, gold-accented timepieces, and artisan statement jewelry.',
                    'image_url' => 'assets/images/accessories_col.jpg',
                    'is_active' => 1,
                    'display_order' => 3
                ]
            ];
            $this->insertMany('categories', $categories);
            $seeded[] = 'categories (3 categories)';
        }

        // 3. Products
        if ($this->count('products') === 0) {
            $products = [
                [
                    'id' => 1,
                    'category_id' => 1,
                    'name' => 'Embroidered Anarkali Kurti',
                    'slug' => 'embroidered-anarkali-kurti',
                    'sku' => 'WK-001',
                    'description' => 'Indulge in royal sophistication with our hand-embroidered Anarkali Kurti. Meticulously handcrafted from premium rich georgette silk with shimmering antique zari embroidery.',
                    'short_description' => 'Royal maroon georgette kurti with intricate gold zari embroidery and matching dupatta.',
                    'price' => 1499.00,
                    'sale_price' => 2499.00,
                    'stock_quantity' => 25,
                    'low_stock_threshold' => 10,
                    'status' => 'active',
                    'image_url' => 'assets/images/kurti.jpg',
                    'gallery_images' => '[]',
                    'is_featured' => 1,
                    'rating' => 5.0,
                    'review_count' => 24
                ],
                [
                    'id' => 2,
                    'category_id' => 2,
                    'name' => 'Men\'s Casual Shirt',
                    'slug' => 'mens-casual-shirt',
                    'sku' => 'MS-014',
                    'description' => 'Crafted from the finest breathable Egyptian cotton blend with a tailored luxury fit. Features mother-of-pearl buttons.',
                    'short_description' => 'Tailored luxury brown casual shirt with fine cotton blend and premium button finish.',
                    'price' => 1299.00,
                    'sale_price' => 1899.00,
                    'stock_quantity' => 8,
                    'low_stock_threshold' => 10,
                    'status' => 'active',
                    'image_url' => 'assets/images/shirt.jpg',
                    'gallery_images' => '[]',
                    'is_featured' => 1,
                    'rating' => 4.8,
                    'review_count' => 18
                ],
                [
                    'id' => 3,
                    'category_id' => 3,
                    'name' => 'Luxury Hand Bag',
                    'slug' => 'luxury-hand-bag',
                    'sku' => 'HB-003',
                    'description' => 'An epitome of elegance sculpted from supple full-grain Italian leather in warm cream, appointed with bespoke 24k gold-plated turn-lock hardware.',
                    'short_description' => 'Structured Italian leather handbag with gold turn-lock hardware and suede interior.',
                    'price' => 2499.00,
                    'sale_price' => 3999.00,
                    'stock_quantity' => 15,
                    'low_stock_threshold' => 10,
                    'status' => 'active',
                    'image_url' => 'assets/images/bag.jpg',
                    'gallery_images' => '[]',
                    'is_featured' => 1,
                    'rating' => 4.9,
                    'review_count' => 32
                ],
                [
                    'id' => 4,
                    'category_id' => 3,
                    'name' => 'Elegant Watch for Women',
                    'slug' => 'elegant-watch-for-women',
                    'sku' => 'WW-011',
                    'description' => 'A timeless jewellery timepiece featuring a mother-of-pearl dial with diamond-cut hour markers, encased in brushed champagne gold stainless steel.',
                    'short_description' => 'Champagne gold stainless steel timepiece with mother-of-pearl dial.',
                    'price' => 1899.00,
                    'sale_price' => 2999.00,
                    'stock_quantity' => 6,
                    'low_stock_threshold' => 10,
                    'status' => 'active',
                    'image_url' => 'assets/images/watch.jpg',
                    'gallery_images' => '[]',
                    'is_featured' => 1,
                    'rating' => 4.9,
                    'review_count' => 39
                ],
                [
                    'id' => 5,
                    'category_id' => 2,
                    'name' => 'Men\'s Denim Jacket',
                    'slug' => 'mens-denim-jacket',
                    'sku' => 'MJ-021',
                    'description' => 'Modern urban luxury denim jacket with bespoke brass buttons and a comfortable regular fit. Stone-washed for supreme softness.',
                    'short_description' => 'Classic stone-washed denim jacket with custom brass finish.',
                    'price' => 1999.00,
                    'sale_price' => 2799.00,
                    'stock_quantity' => 32,
                    'low_stock_threshold' => 10,
                    'status' => 'active',
                    'image_url' => 'assets/images/shirt_2.jpg',
                    'gallery_images' => '[]',
                    'is_featured' => 0,
                    'rating' => 4.7,
                    'review_count' => 15
                ],
                [
                    'id' => 6,
                    'category_id' => 1,
                    'name' => 'Chanderi Silk Saree',
                    'slug' => 'chanderi-silk-saree',
                    'sku' => 'WS-009',
                    'description' => 'Handwoven pure Chanderi silk saree with rich golden border and intricate pallu work. Lightweight yet regal, suitable for grand celebrations.',
                    'short_description' => 'Pure handwoven Chanderi silk saree with traditional gold border.',
                    'price' => 3499.00,
                    'sale_price' => 4999.00,
                    'stock_quantity' => 12,
                    'low_stock_threshold' => 10,
                    'status' => 'active',
                    'image_url' => 'assets/images/kurti_2.jpg',
                    'gallery_images' => '[]',
                    'is_featured' => 1,
                    'rating' => 5.0,
                    'review_count' => 41
                ]
            ];
            $this->insertMany('products', $products);
            $seeded[] = 'products (6 products)';
        }

        // 4. Settings
        if ($this->count('settings') === 0) {
            $settings = [
                ['key' => 'store_name', 'value' => 'Thread & Tale'],
                ['key' => 'store_tagline', 'value' => 'Fashion Stories for Every You'],
                ['key' => 'currency_symbol', 'value' => '₹']
            ];
            $this->insertMany('settings', $settings);
            $seeded[] = 'settings';
        }

        return [
            'success' => true,
            'seeded' => $seeded
        ];
    }
}
