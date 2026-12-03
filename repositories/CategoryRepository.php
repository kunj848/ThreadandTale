<?php
/**
 * Thread & Tale - Shared Category Repository
 * Primary: MongoDB Atlas | Secondary Sync: MySQL (threadtale)
 */

require_once __DIR__ . '/../services/MongoDBService.php';
require_once __DIR__ . '/../services/MySQLService.php';
require_once __DIR__ . '/../services/DatabaseSyncService.php';

class CategoryRepository {
    private MongoDBService $mongo;
    private MySQLService $mysql;

    public function __construct() {
        $this->mongo = MongoDBService::getInstance();
        $this->mysql = MySQLService::getInstance();
    }

    public function findAll(bool $activeOnly = true): array {
        if ($this->mongo->isConnected()) {
            $filter = $activeOnly ? ['is_active' => true] : [];
            return $this->mongo->find('categories', $filter, ['sort' => ['name' => 1]]);
        }
        $sql = $activeOnly
            ? 'SELECT * FROM `categories` WHERE `is_active` = 1 ORDER BY `name` ASC'
            : 'SELECT * FROM `categories` ORDER BY `name` ASC';
        return $this->mysql->fetchAll($sql);
    }

    public function findBySlug(string $slug): ?array {
        if ($this->mongo->isConnected()) {
            return $this->mongo->findOne('categories', ['slug' => $slug]);
        }
        return $this->mysql->fetchOne('SELECT * FROM `categories` WHERE `slug` = ? LIMIT 1', [$slug]);
    }

    public function saveCategory(array $data, ?array $filter = null): bool {
        if ($filter !== null && !empty($filter)) {
            return $this->mongo->updateOne('categories', $filter, $data) >= 0;
        }
        return $this->mongo->insertOne('categories', $data) !== null;
    }

    public function deleteBySlug(string $slug): int {
        return $this->mongo->delete('categories', ['slug' => $slug], ['limit' => 1]);
    }
}
