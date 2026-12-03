<?php
/**
 * Thread & Tale - Shared User / Customer Repository
 * Primary: MongoDB Atlas | Secondary Sync: MySQL (threadtale)
 */

require_once __DIR__ . '/../services/MongoDBService.php';
require_once __DIR__ . '/../services/MySQLService.php';
require_once __DIR__ . '/../services/DatabaseSyncService.php';

class UserRepository {
    private MongoDBService $mongo;
    private MySQLService $mysql;

    public function __construct() {
        $this->mongo = MongoDBService::getInstance();
        $this->mysql = MySQLService::getInstance();
    }

    public function findByEmail(string $email): ?array {
        if ($this->mongo->isConnected()) {
            return $this->mongo->findOne('users', ['email' => strtolower(trim($email))]);
        }
        return $this->mysql->fetchOne('SELECT * FROM `users` WHERE `email` = ? LIMIT 1', [strtolower(trim($email))]);
    }

    public function findAll(int $limit = 200): array {
        if ($this->mongo->isConnected()) {
            return $this->mongo->find('users', [], ['sort' => ['created_at' => -1], 'limit' => $limit]);
        }
        return $this->mysql->fetchAll('SELECT `id`, `mongo_id`, `customer_uid`, `username`, `email`, `phone`, `auth_provider`, `is_verified`, `is_active`, `last_login_at`, `created_at` FROM `users` ORDER BY `id` DESC LIMIT ' . max(1, $limit));
    }

    public function upsertUser(array $data): bool {
        $email = strtolower(trim((string)($data['email'] ?? '')));
        if ($email === '') {
            return false;
        }
        $data['email'] = $email;
        $existing = $this->mongo->findOne('users', ['email' => $email]);
        if ($existing) {
            return $this->mongo->updateOne('users', ['email' => $email], $data) >= 0;
        }
        return $this->mongo->insertOne('users', $data) !== null;
    }

    public function updateLastLogin(string $email, string $ip): void {
        $this->mongo->updateOne('users', ['email' => strtolower(trim($email))], [
            'last_login_at' => date('Y-m-d H:i:s'),
            'last_login_ip' => $ip,
        ]);
    }
}
