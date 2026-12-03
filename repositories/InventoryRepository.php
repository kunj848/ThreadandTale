<?php
/**
 * Thread & Tale - Shared Inventory Repository
 * Primary: MongoDB Atlas | Secondary Sync: MySQL (products + inventory_logs)
 */

require_once __DIR__ . '/../services/MongoDBService.php';
require_once __DIR__ . '/../services/MySQLService.php';
require_once __DIR__ . '/../services/DatabaseSyncService.php';

class InventoryRepository {
    private MongoDBService $mongo;
    private MySQLService $mysql;

    public function __construct() {
        $this->mongo = MongoDBService::getInstance();
        $this->mysql = MySQLService::getInstance();
    }

    public function adjustStock(string $slug, int $newStock, string $reason, string $actor): bool {
        $product = $this->mongo->findOne('products', ['slug' => $slug]);
        if (!$product) {
            return false;
        }
        $prevStock = (int)($product['stock_quantity'] ?? $product['stock'] ?? 0);
        $this->mongo->updateOne('products', ['slug' => $slug], ['stock_quantity' => max(0, $newStock)]);
        $this->mongo->insertOne('inventory_logs', [
            'product_id' => (string)($product['id'] ?? $product['_id'] ?? $slug),
            'sku' => (string)($product['sku'] ?? ''),
            'previous_stock' => $prevStock,
            'new_stock' => max(0, $newStock),
            'reason' => $reason,
            'actor' => $actor,
            'created_at' => date('Y-m-d H:i:s'),
        ]);
        return true;
    }

    public function getLogs(int $limit = 100): array {
        if ($this->mongo->isConnected()) {
            return $this->mongo->find('inventory_logs', [], ['sort' => ['created_at' => -1], 'limit' => $limit]);
        }
        return $this->mysql->fetchAll('SELECT * FROM `inventory_logs` ORDER BY `id` DESC LIMIT ' . max(1, $limit));
    }

    public function getLowStockFromMySQL(int $threshold = 5): array {
        return $this->mysql->fetchAll(
            'SELECT `id`, `sku`, `name`, `slug`, `stock_quantity`, `status` FROM `products` WHERE `stock_quantity` <= ? ORDER BY `stock_quantity` ASC',
            [$threshold]
        );
    }
}
