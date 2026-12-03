<?php
/**
 * Thread & Tale - Shared Product Repository
 * Used by Client storefront & Admin product management.
 * Primary: MongoDB Atlas | Secondary Sync: MySQL (threadtale)
 */

require_once __DIR__ . '/../services/MongoDBService.php';
require_once __DIR__ . '/../services/MySQLService.php';
require_once __DIR__ . '/../services/DatabaseSyncService.php';

class ProductRepository {
    private MongoDBService $mongo;
    private MySQLService $mysql;

    public function __construct() {
        $this->mongo = MongoDBService::getInstance();
        $this->mysql = MySQLService::getInstance();
    }

    public function findAll(array $filter = [], array $options = []): array {
        if ($this->mongo->isConnected()) {
            return $this->mongo->find('products', $filter, $options);
        }
        // Read-only relational fallback when primary Atlas is unreachable
        $limit = max(1, (int)($options['limit'] ?? 100));
        return $this->mysql->fetchAll(
            'SELECT `legacy_id` AS `id`, `mongo_id`, `sku`, `name`, `slug`, `category_name`, `price`, `sale_price`, `stock_quantity`, `status`, `image_url`, `description`, `variants_json`, `created_at` FROM `products` ORDER BY `id` DESC LIMIT ' . $limit
        );
    }

    public function findBySlug(string $slug): ?array {
        if ($this->mongo->isConnected()) {
            return $this->mongo->findOne('products', ['slug' => $slug]);
        }
        return $this->mysql->fetchOne('SELECT * FROM `products` WHERE `slug` = ? LIMIT 1', [$slug]);
    }

    public function saveProduct(array $data, ?array $filter = null): bool {
        if ($filter !== null && !empty($filter)) {
            $updated = $this->mongo->updateOne('products', $filter, $data);
            return $updated >= 0;
        }
        return $this->mongo->insertOne('products', $data) !== null;
    }

    public function deleteByFilter(array $filter): int {
        return $this->mongo->delete('products', $filter, ['limit' => 1]);
    }

    public function count(array $filter = []): int {
        if ($this->mongo->isConnected()) {
            return $this->mongo->count('products', $filter);
        }
        return $this->mysql->getTableCount('products') ?? 0;
    }

    public function syncToMySQL(array $document): bool {
        return DatabaseSyncService::getInstance()->syncDocument('products', $document);
    }
}
