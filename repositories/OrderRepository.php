<?php
/**
 * Thread & Tale - Shared Order Repository
 * Used by Client Checkout/Orders/Tracking & Admin Order/Invoice Management.
 * Primary: MongoDB Atlas | Secondary Sync: MySQL (orders + order_items)
 */

require_once __DIR__ . '/../services/MongoDBService.php';
require_once __DIR__ . '/../services/MySQLService.php';
require_once __DIR__ . '/../services/DatabaseSyncService.php';

class OrderRepository {
    private MongoDBService $mongo;
    private MySQLService $mysql;

    public function __construct() {
        $this->mongo = MongoDBService::getInstance();
        $this->mysql = MySQLService::getInstance();
    }

    public function findByOrderNumber(string $orderNumber): ?array {
        if ($this->mongo->isConnected()) {
            return $this->mongo->findOne('orders', ['order_number' => $orderNumber]);
        }
        return $this->mysql->fetchOne('SELECT * FROM `orders` WHERE `order_number` = ? LIMIT 1', [$orderNumber]);
    }

    public function findByCustomerEmail(string $email, int $limit = 50): array {
        if ($this->mongo->isConnected()) {
            return $this->mongo->find('orders', ['customer_email' => $email], ['sort' => ['created_at' => -1], 'limit' => $limit]);
        }
        return $this->mysql->fetchAll('SELECT * FROM `orders` WHERE `customer_email` = ? ORDER BY `id` DESC LIMIT ' . max(1, $limit), [$email]);
    }

    public function findAll(array $filter = [], int $limit = 100): array {
        if ($this->mongo->isConnected()) {
            return $this->mongo->find('orders', $filter, ['sort' => ['created_at' => -1], 'limit' => $limit]);
        }
        return $this->mysql->fetchAll('SELECT * FROM `orders` ORDER BY `id` DESC LIMIT ' . max(1, $limit));
    }

    public function createOrder(array $orderDocument): ?string {
        return $this->mongo->insertOne('orders', $orderDocument);
    }

    public function updateOrderStatus(string $orderNumber, array $fields): bool {
        return $this->mongo->updateOne('orders', ['order_number' => $orderNumber], $fields) >= 0;
    }

    public function getOrderItemsFromMySQL(string $orderNumber): array {
        return $this->mysql->fetchAll('SELECT * FROM `order_items` WHERE `order_number` = ? ORDER BY `id` ASC', [$orderNumber]);
    }
}
