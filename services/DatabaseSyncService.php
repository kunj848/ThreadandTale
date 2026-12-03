<?php
/**
 * Thread & Tale - Unified Dual-Database Synchronization Service
 *
 * Synchronizes Client Website and Admin Panel mutations from primary
 * MongoDB Atlas into secondary relational MySQL (`threadtale`).
 *
 * Guarantees:
 * - MongoDB Atlas remains the primary source of truth.
 * - MySQL sync never modifies or blocks MongoDB Atlas operations.
 * - Sensitive credentials/URIs are never exposed in logs or snapshots.
 */

require_once __DIR__ . '/MySQLService.php';
require_once __DIR__ . '/MongoDBService.php';

class DatabaseSyncService {
    private static ?DatabaseSyncService $instance = null;
    private static bool $isSyncing = false;
    private ?string $lastSyncError = null;

    public const SYNC_COLLECTIONS = [
        'users',
        'admins',
        'admin_otps',
        'categories',
        'products',
        'product_images',
        'inventory_logs',
        'orders',
        'wishlists',
        'shipment_tracking',
        'textile_suppliers',
        'audit_logs',
        'login_logs',
        'mail_logs',
        'user_security_logs',
        'app_sync',
    ];

    private function __construct() {}

    public static function getInstance(): DatabaseSyncService {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getLastSyncError(): ?string {
        return $this->lastSyncError;
    }

    /**
     * Hook invoked after a successful MongoDB write mutation.
     * Fails silently into internal error state so MongoDB requests never fail.
     */
    public function syncMutation(string $collection, string $operation, array $context = []): void {
        if (self::$isSyncing || !in_array($collection, self::SYNC_COLLECTIONS, true)) {
            return;
        }

        $mysql = MySQLService::getInstance();
        if (!$mysql->isEnabled() || !$mysql->isConnected()) {
            $this->lastSyncError = $mysql->getLastError() ?: 'MySQL unavailable';
            return;
        }

        self::$isSyncing = true;
        try {
            switch ($operation) {
                case 'insertOne':
                    $doc = $this->normalizeDocument($context['document'] ?? []);
                    if (empty($doc['_id']) && !empty($context['inserted_id'])) {
                        $doc['_id'] = (string)$context['inserted_id'];
                    }
                    $ok = $this->syncDocument($collection, $doc);
                    $this->recordSyncLog($collection, 'insert', $this->extractRecordKey($collection, $doc), $ok ? 'success' : 'failed', $ok ? null : $mysql->getLastError());
                    break;

                case 'insertMany':
                    $docs = $context['documents'] ?? [];
                    $okCount = 0;
                    $failCount = 0;
                    foreach ($docs as $rawDoc) {
                        $doc = $this->normalizeDocument($rawDoc);
                        if ($this->syncDocument($collection, $doc)) {
                            $okCount++;
                        } else {
                            $failCount++;
                        }
                    }
                    $status = $failCount === 0 ? 'success' : ($okCount > 0 ? 'partial' : 'failed');
                    $this->recordSyncLog($collection, 'insert_many', "batch:{$okCount}/" . count($docs), $status, $failCount > 0 ? $mysql->getLastError() : null);
                    break;

                case 'update':
                case 'updateOne':
                    $filter = $this->normalizeDocument($context['filter'] ?? []);
                    $updateData = $this->normalizeDocument($context['updateData'] ?? []);
                    $matched = [];
                    $mongo = MongoDBService::getInstance();
                    if ($mongo->isConnected()) {
                        $matched = $mongo->find($collection, $filter, ['limit' => 50]);
                    }
                    if (!empty($matched)) {
                        $allOk = true;
                        $lastKey = null;
                        foreach ($matched as $doc) {
                            $norm = $this->normalizeDocument($doc);
                            $lastKey = $this->extractRecordKey($collection, $norm);
                            if (!$this->syncDocument($collection, $norm)) {
                                $allOk = false;
                            }
                        }
                        $this->recordSyncLog($collection, 'update', $lastKey, $allOk ? 'success' : 'failed', $allOk ? null : $mysql->getLastError());
                    } else {
                        // Direct fallback update when MongoDB readback returns empty
                        $merged = $this->buildFallbackUpdatedDoc($filter, $updateData);
                        if (!empty($merged)) {
                            $ok = $this->syncDocument($collection, $merged);
                            $this->recordSyncLog($collection, 'update_fallback', $this->extractRecordKey($collection, $merged), $ok ? 'success' : 'failed', $ok ? null : $mysql->getLastError());
                        }
                    }
                    break;

                case 'delete':
                    $filter = $this->normalizeDocument($context['filter'] ?? []);
                    $deleted = $this->deleteByFilter($collection, $filter);
                    $this->recordSyncLog($collection, 'delete', $this->extractRecordKey($collection, $filter), 'success', $deleted >= 0 ? null : $mysql->getLastError());
                    break;
            }
        } catch (\Throwable $e) {
            $this->lastSyncError = $e->getMessage();
            error_log("[Thread&Tale][DatabaseSyncService] {$collection}.{$operation} sync error: " . $e->getMessage());
            $this->recordSyncLog($collection, $operation, null, 'failed', $e->getMessage());
        } finally {
            self::$isSyncing = false;
        }
    }

    /**
     * Backfills/synchronizes all or selected collections from MongoDB Atlas into MySQL.
     * Strictly read-only on MongoDB Atlas; never writes to MongoDB.
     */
    public function fullSyncFromMongo(array $collections = []): array {
        $targets = !empty($collections) ? array_values(array_intersect($collections, self::SYNC_COLLECTIONS)) : self::SYNC_COLLECTIONS;
        $mongo = MongoDBService::getInstance();
        $mysql = MySQLService::getInstance();

        $summary = [
            'ok' => false,
            'mongo_connected' => $mongo->isConnected(),
            'mysql_connected' => $mysql->isConnected(),
            'started_at' => date('Y-m-d H:i:s'),
            'collections' => [],
            'total_synced' => 0,
            'total_failed' => 0,
            'error' => null,
        ];

        if (!$mongo->isConnected()) {
            $summary['error'] = 'MongoDB Atlas is unreachable: ' . ($mongo->getLastError() ?: 'unknown connection error');
            return $summary;
        }
        if (!$mysql->isConnected()) {
            $summary['error'] = 'MySQL is unreachable: ' . ($mysql->getLastError() ?: 'unknown connection error');
            return $summary;
        }

        self::$isSyncing = true;
        try {
            foreach ($targets as $collection) {
                $docs = $mongo->find($collection, [], ['limit' => 5000]);
                $synced = 0;
                $failed = 0;
                $lastErr = null;

                foreach ($docs as $rawDoc) {
                    $doc = $this->normalizeDocument($rawDoc);
                    if ($this->syncDocument($collection, $doc)) {
                        $synced++;
                    } else {
                        $failed++;
                        $lastErr = $mysql->getLastError();
                    }
                }

                $summary['collections'][$collection] = [
                    'mongo_records' => count($docs),
                    'synced' => $synced,
                    'failed' => $failed,
                    'error' => $lastErr,
                ];
                $summary['total_synced'] += $synced;
                $summary['total_failed'] += $failed;

                $this->recordSyncLog(
                    $collection,
                    'full_sync',
                    "count:{$synced}/" . count($docs),
                    $failed === 0 ? 'success' : ($synced > 0 ? 'partial' : 'failed'),
                    $lastErr
                );
            }

            $this->syncDocument('app_sync', [
                'sync_key' => 'last_full_sync',
                'version' => date('Y-m-d H:i:s'),
                'synced_records' => $summary['total_synced'],
                'failed_records' => $summary['total_failed'],
            ]);

            $summary['ok'] = true;
            $summary['completed_at'] = date('Y-m-d H:i:s');
        } catch (\Throwable $e) {
            $summary['error'] = $e->getMessage();
            $this->lastSyncError = $e->getMessage();
        } finally {
            self::$isSyncing = false;
        }

        return $summary;
    }

    /**
     * Upserts a single normalized MongoDB document into the corresponding MySQL table.
     */
    public function syncDocument(string $collection, array $doc): bool {
        $mysql = MySQLService::getInstance();
        if (!$mysql->isConnected()) {
            return false;
        }

        $doc = $this->normalizeDocument($doc);
        $mongoId = $this->extractMongoId($doc);
        $rawJson = $this->encodeSafeJson($doc);
        $createdAt = isset($doc['created_at']) ? substr((string)$doc['created_at'], 0, 32) : date('Y-m-d H:i:s');

        switch ($collection) {
            case 'users':
                $email = trim((string)($doc['email'] ?? ''));
                if ($email === '') {
                    return false;
                }
                $provider = (string)($doc['auth_provider'] ?? (!empty($doc['google_id']) ? 'google' : 'standard'));
                return $mysql->upsert('users', [
                    'mongo_id' => $mongoId,
                    'customer_uid' => $this->nullableStr($doc['customer_uid'] ?? $doc['uid'] ?? null, 64),
                    'username' => $this->str($doc['username'] ?? $doc['name'] ?? explode('@', $email)[0], 120),
                    'email' => substr($email, 0, 190),
                    'phone' => $this->nullableStr($doc['phone'] ?? $doc['mobile'] ?? null, 32),
                    'password_hash' => $this->nullableStr($doc['password_hash'] ?? $doc['password'] ?? null, 255),
                    'auth_provider' => substr($provider, 0, 40),
                    'is_verified' => !empty($doc['is_verified']) || !empty($doc['email_verified']) ? 1 : 0,
                    'is_active' => isset($doc['is_active']) ? ((bool)$doc['is_active'] ? 1 : 0) : 1,
                    'last_login_at' => $this->nullableStr($doc['last_login_at'] ?? null, 32),
                    'last_login_ip' => $this->nullableStr($doc['last_login_ip'] ?? null, 64),
                    'raw_json' => $rawJson,
                    'created_at' => $createdAt,
                ]);

            case 'admins':
                $email = trim((string)($doc['email'] ?? ''));
                if ($email === '') {
                    return false;
                }
                return $mysql->upsert('admins', [
                    'mongo_id' => $mongoId,
                    'username' => $this->nullableStr($doc['username'] ?? null, 120),
                    'name' => $this->nullableStr($doc['name'] ?? $doc['full_name'] ?? null, 150),
                    'email' => substr($email, 0, 190),
                    'role' => $this->str($doc['role'] ?? 'admin', 50),
                    'is_active' => isset($doc['is_active']) ? ((bool)$doc['is_active'] ? 1 : 0) : 1,
                    'raw_json' => $rawJson,
                    'created_at' => $createdAt,
                ]);

            case 'admin_otps':
                $email = trim((string)($doc['email'] ?? ''));
                if ($email === '') {
                    return false;
                }
                return $mysql->upsert('admin_otps', [
                    'mongo_id' => $mongoId,
                    'email' => substr($email, 0, 190),
                    'purpose' => $this->nullableStr($doc['purpose'] ?? 'admin_login', 64),
                    'expires_at' => $this->nullableStr($doc['expires_at'] ?? null, 32),
                    'raw_json' => $rawJson,
                    'created_at' => $createdAt,
                ]);

            case 'categories':
                $name = $this->str($doc['name'] ?? '', 150);
                $slug = $this->str($doc['slug'] ?? $this->slugify($name ?: ($mongoId ?? uniqid('cat-', true))), 160);
                return $mysql->upsert('categories', [
                    'legacy_id' => $this->nullableInt($doc['id'] ?? $doc['legacy_id'] ?? null),
                    'mongo_id' => $mongoId,
                    'name' => $name,
                    'slug' => $slug,
                    'description' => isset($doc['description']) ? (string)$doc['description'] : null,
                    'image_url' => $this->nullableStr($doc['image_url'] ?? $doc['image'] ?? null, 500),
                    'is_active' => isset($doc['is_active']) ? ((bool)$doc['is_active'] ? 1 : 0) : 1,
                    'raw_json' => $rawJson,
                    'created_at' => $createdAt,
                ]);

            case 'products':
                $name = $this->str($doc['name'] ?? '', 255);
                $slug = $this->str($doc['slug'] ?? $this->slugify($name ?: ($mongoId ?? uniqid('prod-', true))), 255);
                $variants = $doc['variants'] ?? $doc['sizes'] ?? null;
                return $mysql->upsert('products', [
                    'legacy_id' => $this->nullableInt($doc['id'] ?? $doc['legacy_id'] ?? null),
                    'mongo_id' => $mongoId,
                    'sku' => $this->nullableStr($doc['sku'] ?? null, 100),
                    'name' => $name,
                    'slug' => $slug,
                    'category_name' => $this->nullableStr($doc['category_name'] ?? $doc['category'] ?? null, 120),
                    'price' => round((float)($doc['price'] ?? 0), 2),
                    'sale_price' => isset($doc['sale_price']) && $doc['sale_price'] !== '' ? round((float)$doc['sale_price'], 2) : null,
                    'stock_quantity' => (int)($doc['stock_quantity'] ?? $doc['stock'] ?? 0),
                    'status' => $this->str($doc['status'] ?? (!empty($doc['is_active']) || !isset($doc['is_active']) ? 'active' : 'inactive'), 40),
                    'image_url' => $this->nullableStr($doc['image_url'] ?? $doc['image'] ?? ($doc['images'][0] ?? null), 500),
                    'description' => isset($doc['description']) ? (string)$doc['description'] : null,
                    'variants_json' => $variants !== null ? json_encode($variants, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : null,
                    'raw_json' => $rawJson,
                    'created_at' => $createdAt,
                ]);

            case 'product_images':
                return $mysql->upsert('product_images', [
                    'mongo_id' => $mongoId,
                    'product_id' => $this->nullableStr($doc['product_id'] ?? null, 64),
                    'file_name' => $this->nullableStr($doc['file_name'] ?? $doc['filename'] ?? null, 255),
                    'image_url' => $this->nullableStr($doc['image_url'] ?? $doc['url'] ?? null, 500),
                    'raw_json' => $rawJson,
                    'created_at' => $createdAt,
                ]);

            case 'inventory_logs':
                return $mysql->upsert('inventory_logs', [
                    'mongo_id' => $mongoId,
                    'product_id' => $this->nullableStr($doc['product_id'] ?? null, 64),
                    'sku' => $this->nullableStr($doc['sku'] ?? null, 100),
                    'previous_stock' => (int)($doc['previous_stock'] ?? $doc['old_stock'] ?? 0),
                    'new_stock' => (int)($doc['new_stock'] ?? $doc['stock'] ?? 0),
                    'reason' => $this->nullableStr($doc['reason'] ?? $doc['action'] ?? $doc['note'] ?? null, 255),
                    'actor' => $this->nullableStr($doc['actor'] ?? $doc['admin_email'] ?? $doc['updated_by'] ?? null, 150),
                    'raw_json' => $rawJson,
                    'created_at' => $createdAt,
                ]);

            case 'orders':
                $orderNumber = trim((string)($doc['order_number'] ?? ''));
                if ($orderNumber === '') {
                    return false;
                }
                $ok = $mysql->upsert('orders', [
                    'mongo_id' => $mongoId,
                    'order_number' => substr($orderNumber, 0, 64),
                    'user_id' => $this->nullableInt($doc['user_id'] ?? null),
                    'customer_name' => $this->str($doc['customer_name'] ?? $doc['full_name'] ?? '', 160),
                    'customer_email' => $this->str($doc['customer_email'] ?? $doc['email'] ?? '', 190),
                    'customer_phone' => $this->str($doc['customer_phone'] ?? $doc['phone'] ?? $doc['mobile'] ?? '', 32),
                    'shipping_address' => isset($doc['shipping_address']) ? (string)$doc['shipping_address'] : null,
                    'permanent_address' => isset($doc['permanent_address']) ? (string)$doc['permanent_address'] : null,
                    'state' => $this->nullableStr($doc['state'] ?? null, 100),
                    'district' => $this->nullableStr($doc['district'] ?? null, 100),
                    'taluka' => $this->nullableStr($doc['taluka'] ?? null, 100),
                    'postal_code' => $this->nullableStr($doc['postal_code'] ?? $doc['pincode'] ?? null, 20),
                    'total_amount' => round((float)($doc['total_amount'] ?? $doc['total'] ?? 0), 2),
                    'status' => $this->str($doc['status'] ?? $doc['order_status'] ?? 'confirmed', 50),
                    'payment_status' => $this->str($doc['payment_status'] ?? 'cod', 50),
                    'payment_method' => $this->str($doc['payment_method'] ?? 'COD', 50),
                    'invoice_pdf' => $this->nullableStr($doc['invoice_pdf'] ?? $doc['invoice_url'] ?? null, 500),
                    'raw_json' => $rawJson,
                    'created_at' => $createdAt,
                ]);

                if ($ok && isset($doc['items']) && is_array($doc['items'])) {
                    $this->syncOrderItems($orderNumber, $doc['items']);
                }
                return $ok;

            case 'wishlists':
                $email = trim((string)($doc['user_email'] ?? $doc['email'] ?? ''));
                $productId = trim((string)($doc['product_id'] ?? $doc['product_slug'] ?? ''));
                if ($email === '' || $productId === '') {
                    return false;
                }
                return $mysql->upsert('wishlists', [
                    'mongo_id' => $mongoId,
                    'user_id' => $this->nullableStr($doc['user_id'] ?? null, 64),
                    'user_email' => substr($email, 0, 190),
                    'product_id' => substr($productId, 0, 64),
                    'product_slug' => $this->nullableStr($doc['product_slug'] ?? null, 255),
                    'product_name' => $this->nullableStr($doc['product_name'] ?? $doc['name'] ?? null, 255),
                    'product_price' => round((float)($doc['product_price'] ?? $doc['price'] ?? 0), 2),
                    'product_image' => $this->nullableStr($doc['product_image'] ?? $doc['image_url'] ?? null, 500),
                    'raw_json' => $rawJson,
                    'created_at' => $createdAt,
                ]);

            case 'shipment_tracking':
                $orderNumber = trim((string)($doc['order_number'] ?? ''));
                if ($orderNumber === '') {
                    return false;
                }
                return $mysql->upsert('shipment_tracking', [
                    'mongo_id' => $mongoId,
                    'order_number' => substr($orderNumber, 0, 64),
                    'tracking_number' => $this->nullableStr($doc['tracking_number'] ?? $doc['awb_number'] ?? null, 100),
                    'courier_provider' => $this->nullableStr($doc['courier_provider'] ?? $doc['courier'] ?? null, 100),
                    'current_status' => $this->nullableStr($doc['current_status'] ?? $doc['status'] ?? null, 80),
                    'current_location' => $this->nullableStr($doc['current_location'] ?? $doc['location'] ?? null, 190),
                    'estimated_delivery' => $this->nullableStr($doc['estimated_delivery'] ?? null, 64),
                    'raw_json' => $rawJson,
                ]);

            case 'textile_suppliers':
                return $mysql->upsert('textile_suppliers', [
                    'mongo_id' => $mongoId,
                    'name' => $this->str($doc['name'] ?? $doc['company_name'] ?? '', 180),
                    'email' => $this->nullableStr($doc['email'] ?? null, 190),
                    'phone' => $this->nullableStr($doc['phone'] ?? null, 40),
                    'city' => $this->nullableStr($doc['city'] ?? $doc['location'] ?? null, 120),
                    'raw_json' => $rawJson,
                    'created_at' => $createdAt,
                ]);

            case 'audit_logs':
                return $mysql->upsert('audit_logs', [
                    'mongo_id' => $mongoId,
                    'action' => $this->nullableStr($doc['action'] ?? null, 120),
                    'actor' => $this->nullableStr($doc['actor'] ?? $doc['admin_email'] ?? null, 150),
                    'details' => $this->flattenToText($doc['details'] ?? $doc['message'] ?? null),
                    'ip_address' => $this->nullableStr($doc['ip_address'] ?? $doc['ip'] ?? null, 64),
                    'raw_json' => $rawJson,
                    'created_at' => $createdAt,
                ]);

            case 'login_logs':
                return $mysql->upsert('login_logs', [
                    'mongo_id' => $mongoId,
                    'email' => $this->nullableStr($doc['email'] ?? null, 190),
                    'status' => $this->nullableStr($doc['status'] ?? null, 40),
                    'ip_address' => $this->nullableStr($doc['ip_address'] ?? $doc['ip'] ?? null, 64),
                    'raw_json' => $rawJson,
                    'created_at' => $createdAt,
                ]);

            case 'mail_logs':
                return $mysql->upsert('mail_logs', [
                    'mongo_id' => $mongoId,
                    'recipient' => $this->nullableStr($doc['recipient'] ?? $doc['to'] ?? null, 190),
                    'subject' => $this->nullableStr($doc['subject'] ?? null, 255),
                    'status' => $this->nullableStr($doc['status'] ?? null, 40),
                    'raw_json' => $rawJson,
                    'created_at' => $createdAt,
                ]);

            case 'user_security_logs':
                return $mysql->upsert('user_security_logs', [
                    'mongo_id' => $mongoId,
                    'user_id' => $this->nullableInt($doc['user_id'] ?? null),
                    'email' => $this->nullableStr($doc['email'] ?? null, 190),
                    'action' => $this->nullableStr($doc['action'] ?? $doc['event'] ?? null, 80),
                    'status' => $this->nullableStr($doc['status'] ?? null, 40),
                    'ip_address' => $this->nullableStr($doc['ip_address'] ?? $doc['ip'] ?? null, 64),
                    'details' => $this->flattenToText($doc['details'] ?? $doc['message'] ?? null),
                    'raw_json' => $rawJson,
                    'created_at' => $createdAt,
                ]);

            case 'app_sync':
                $syncKey = $this->nullableStr($doc['sync_key'] ?? $doc['key'] ?? null, 120);
                if ($syncKey === null && $mongoId === null) {
                    return false;
                }
                return $mysql->upsert('app_sync', [
                    'mongo_id' => $mongoId,
                    'sync_key' => $syncKey,
                    'version' => $this->nullableStr($doc['version'] ?? null, 64),
                    'raw_json' => $rawJson,
                ]);
        }

        return false;
    }

    /**
     * Read-only health and synchronization snapshot for Admin Database Monitoring.
     * Never exposes credentials, URIs, or sensitive customer fields.
     */
    public function getMonitoringSnapshot(): array {
        $mongo = MongoDBService::getInstance();
        $mysql = MySQLService::getInstance();

        $mongoConnected = $mongo->isConnected();
        $mysqlPing = $mysql->ping();
        $mysqlConnected = (bool)($mysqlPing['connected'] ?? false);

        $counts = [];
        $totalMongoRecords = 0;
        $totalMysqlRecords = 0;

        foreach (self::SYNC_COLLECTIONS as $collection) {
            $mongoCount = null;
            if ($mongoConnected) {
                try {
                    $mongoCount = $mongo->count($collection, []);
                    $totalMongoRecords += $mongoCount;
                } catch (\Throwable $e) {
                    $mongoCount = null;
                }
            }

            $mysqlCount = $mysqlConnected ? $mysql->getTableCount($collection) : null;
            if ($mysqlCount !== null) {
                $totalMysqlRecords += $mysqlCount;
            }

            $syncState = 'unknown';
            if ($mongoConnected && $mysqlConnected && $mongoCount !== null && $mysqlCount !== null) {
                if ($mongoCount === $mysqlCount) {
                    $syncState = 'in_sync';
                } elseif ($mysqlCount < $mongoCount) {
                    $syncState = 'pending_backfill';
                } else {
                    $syncState = 'ahead_or_archived';
                }
            } elseif (!$mongoConnected && $mysqlConnected) {
                $syncState = 'mongo_offline';
            } elseif ($mongoConnected && !$mysqlConnected) {
                $syncState = 'mysql_offline';
            }

            $counts[] = [
                'collection' => $collection,
                'mysql_table' => $collection,
                'mongo_count' => $mongoCount,
                'mysql_count' => $mysqlCount,
                'delta' => ($mongoCount !== null && $mysqlCount !== null) ? ($mongoCount - $mysqlCount) : null,
                'sync_state' => $syncState,
            ];
        }

        $orderItemsCount = $mysqlConnected ? $mysql->getTableCount('order_items') : null;

        $syncStats = [
            'total_synced_events' => 0,
            'failed_events' => 0,
            'pending_events' => 0,
            'last_sync_at' => null,
            'last_full_sync_at' => null,
            'last_error' => null,
            'recent_logs' => [],
        ];

        if ($mysqlConnected) {
            $rowTotal = $mysql->fetchOne("SELECT COUNT(*) AS cnt, MAX(synced_at) AS last_at FROM `sync_logs` WHERE `status` IN ('success', 'partial')");
            $rowFail = $mysql->fetchOne("SELECT COUNT(*) AS cnt FROM `sync_logs` WHERE `status` = 'failed'");
            $rowPending = $mysql->fetchOne("SELECT COUNT(*) AS cnt FROM `sync_logs` WHERE `status` = 'pending'");
            $lastErrRow = $mysql->fetchOne("SELECT `collection_name`, `operation`, `record_key`, `error_message`, `synced_at` FROM `sync_logs` WHERE `status` = 'failed' ORDER BY `id` DESC LIMIT 1");
            $fullSyncRow = $mysql->fetchOne("SELECT `version`, `updated_at` FROM `app_sync` WHERE `sync_key` = 'last_full_sync' LIMIT 1");
            $recent = $mysql->fetchAll("SELECT `id`, `collection_name`, `operation`, `record_key`, `status`, `error_message`, `synced_at` FROM `sync_logs` ORDER BY `id` DESC LIMIT 20");

            $syncStats['total_synced_events'] = (int)($rowTotal['cnt'] ?? 0);
            $syncStats['last_sync_at'] = $rowTotal['last_at'] ?? null;
            $syncStats['failed_events'] = (int)($rowFail['cnt'] ?? 0);
            $syncStats['pending_events'] = (int)($rowPending['cnt'] ?? 0);
            $syncStats['last_error'] = $lastErrRow ? [
                'collection' => $lastErrRow['collection_name'] ?? '',
                'operation' => $lastErrRow['operation'] ?? '',
                'record_key' => $lastErrRow['record_key'] ?? '',
                'message' => $this->redactMessage((string)($lastErrRow['error_message'] ?? '')),
                'synced_at' => $lastErrRow['synced_at'] ?? '',
            ] : null;
            $syncStats['last_full_sync_at'] = $fullSyncRow['version'] ?? ($fullSyncRow['updated_at'] ?? null);
            $syncStats['recent_logs'] = array_map(function ($r) {
                $r['error_message'] = isset($r['error_message']) ? $this->redactMessage((string)$r['error_message']) : null;
                return $r;
            }, $recent);
        } else {
            $syncStats['last_error'] = [
                'collection' => 'mysql',
                'operation' => 'connect',
                'record_key' => null,
                'message' => $this->redactMessage((string)($mysqlPing['error'] ?? $mysql->getLastError() ?? 'MySQL not connected')),
                'synced_at' => date('Y-m-d H:i:s'),
            ];
        }

        // Pending backfill count across collections if both DBs are online
        $pendingDrift = 0;
        if ($mongoConnected && $mysqlConnected) {
            foreach ($counts as $c) {
                if (($c['delta'] ?? 0) > 0) {
                    $pendingDrift += (int)$c['delta'];
                }
            }
        }

        $overallHealth = 'offline';
        if ($mongoConnected && $mysqlConnected) {
            $overallHealth = ($syncStats['failed_events'] > 0 && $syncStats['total_synced_events'] === 0) ? 'degraded' : 'healthy';
        } elseif ($mongoConnected || $mysqlConnected) {
            $overallHealth = 'degraded';
        }

        return [
            'checked_at' => date('Y-m-d H:i:s'),
            'overall_health' => $overallHealth,
            'mongodb' => [
                'role' => 'primary',
                'connected' => $mongoConnected,
                'database' => 'threadandteals',
                'total_records' => $mongoConnected ? $totalMongoRecords : null,
                'error' => $mongoConnected ? null : $this->redactMessage((string)($mongo->getLastError() ?: 'Unreachable')),
            ],
            'mysql' => [
                'role' => 'secondary',
                'enabled' => (bool)($mysqlPing['enabled'] ?? false),
                'connected' => $mysqlConnected,
                'database' => (string)($mysqlPing['database'] ?? 'threadtale'),
                'latency_ms' => $mysqlPing['latency_ms'] ?? null,
                'server_version' => $mysqlPing['server_version'] ?? null,
                'total_records' => $mysqlConnected ? $totalMysqlRecords : null,
                'order_items_count' => $orderItemsCount,
                'error' => $mysqlConnected ? null : $this->redactMessage((string)($mysqlPing['error'] ?? 'Unreachable')),
            ],
            'sync' => [
                'total_synced_events' => $syncStats['total_synced_events'],
                'failed_events' => $syncStats['failed_events'],
                'pending_events' => $syncStats['pending_events'] + $pendingDrift,
                'pending_backfill_records' => $pendingDrift,
                'last_sync_at' => $syncStats['last_sync_at'],
                'last_full_sync_at' => $syncStats['last_full_sync_at'],
                'last_error' => $syncStats['last_error'],
                'recent_logs' => $syncStats['recent_logs'],
            ],
            'collections' => $counts,
        ];
    }

    private function syncOrderItems(string $orderNumber, array $items): void {
        $mysql = MySQLService::getInstance();
        $pdo = $mysql->getPdo();
        if (!$pdo) {
            return;
        }

        $mysql->deleteWhere('order_items', '`order_number` = ?', [$orderNumber]);

        $sql = 'INSERT INTO `order_items` (`order_number`, `product_id`, `product_name`, `sku`, `size`, `color`, `unit_price`, `quantity`, `total_price`, `image_url`) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
        try {
            $stmt = $pdo->prepare($sql);
            foreach ($items as $rawItem) {
                $item = $this->normalizeDocument($rawItem);
                $qty = max(1, (int)($item['quantity'] ?? 1));
                $unitPrice = round((float)($item['unit_price'] ?? $item['price'] ?? 0), 2);
                $totalPrice = isset($item['total_price']) ? round((float)$item['total_price'], 2) : round($unitPrice * $qty, 2);

                $stmt->execute([
                    substr($orderNumber, 0, 64),
                    $this->nullableStr($item['product_id'] ?? $item['id'] ?? null, 64),
                    $this->str($item['product_name'] ?? $item['name'] ?? 'Product', 255),
                    $this->nullableStr($item['sku'] ?? null, 100),
                    $this->nullableStr($item['size'] ?? null, 32),
                    $this->nullableStr($item['color'] ?? null, 64),
                    $unitPrice,
                    $qty,
                    $totalPrice,
                    $this->nullableStr($item['image_url'] ?? $item['image'] ?? null, 500),
                ]);
            }
        } catch (\Throwable $e) {
            error_log('[Thread&Tale][DatabaseSyncService] syncOrderItems error: ' . $e->getMessage());
        }
    }

    private function deleteByFilter(string $collection, array $filter): int {
        $mysql = MySQLService::getInstance();
        if (empty($filter)) {
            return 0;
        }

        $whereParts = [];
        $params = [];

        if (isset($filter['_id'])) {
            $whereParts[] = '`mongo_id` = ?';
            $params[] = $this->extractMongoId(['_id' => $filter['_id']]);
        }
        if (isset($filter['id']) && in_array($collection, ['categories', 'products'], true)) {
            $whereParts[] = '`legacy_id` = ?';
            $params[] = (int)$filter['id'];
        }
        if (isset($filter['order_number']) && in_array($collection, ['orders', 'shipment_tracking'], true)) {
            $orderNo = (string)$filter['order_number'];
            $whereParts[] = '`order_number` = ?';
            $params[] = $orderNo;
            if ($collection === 'orders') {
                $mysql->deleteWhere('order_items', '`order_number` = ?', [$orderNo]);
            }
        }
        if (isset($filter['slug']) && in_array($collection, ['categories', 'products'], true)) {
            $whereParts[] = '`slug` = ?';
            $params[] = (string)$filter['slug'];
        }
        if (isset($filter['email']) && in_array($collection, ['users', 'admins', 'admin_otps'], true)) {
            $whereParts[] = '`email` = ?';
            $params[] = (string)$filter['email'];
        }
        if ($collection === 'wishlists') {
            if (isset($filter['user_email'])) {
                $whereParts[] = '`user_email` = ?';
                $params[] = (string)$filter['user_email'];
            }
            if (isset($filter['product_id'])) {
                $whereParts[] = '`product_id` = ?';
                $params[] = (string)$filter['product_id'];
            }
        }
        if ($collection === 'product_images' && isset($filter['product_id'])) {
            $whereParts[] = '`product_id` = ?';
            $params[] = (string)$filter['product_id'];
        }

        if (empty($whereParts)) {
            return 0;
        }

        return $mysql->deleteWhere($collection, implode(' AND ', $whereParts), $params);
    }

    private function buildFallbackUpdatedDoc(array $filter, array $updateData): array {
        $setFields = [];
        if (isset($updateData['$set']) && is_array($updateData['$set'])) {
            $setFields = $updateData['$set'];
        } else {
            foreach ($updateData as $k => $v) {
                if (!str_starts_with((string)$k, '$')) {
                    $setFields[$k] = $v;
                }
            }
        }
        return array_merge($filter, $setFields);
    }

    private function recordSyncLog(string $collection, string $operation, ?string $recordKey, string $status, ?string $errorMessage): void {
        $mysql = MySQLService::getInstance();
        if (!$mysql->isConnected()) {
            return;
        }
        $mysql->execute(
            'INSERT INTO `sync_logs` (`collection_name`, `operation`, `record_key`, `status`, `error_message`, `synced_at`) VALUES (?, ?, ?, ?, ?, ?)',
            [
                substr($collection, 0, 80),
                substr($operation, 0, 32),
                $recordKey !== null ? substr($recordKey, 0, 190) : null,
                substr($status, 0, 24),
                $errorMessage !== null ? $this->redactMessage($errorMessage) : null,
                date('Y-m-d H:i:s'),
            ]
        );
    }

    private function normalizeDocument($value) {
        if (is_object($value)) {
            if ($value instanceof \MongoDB\BSON\ObjectId) {
                return (string)$value;
            }
            if (method_exists($value, 'toDateTime')) {
                return $value->toDateTime()->format('Y-m-d H:i:s');
            }
            $value = (array)$value;
        }
        if (!is_array($value)) {
            return $value;
        }
        $out = [];
        foreach ($value as $k => $v) {
            $out[$k] = $this->normalizeDocument($v);
        }
        return $out;
    }

    private function extractMongoId(array $doc): ?string {
        if (!isset($doc['_id'])) {
            return null;
        }
        $id = $doc['_id'];
        if (is_array($id) && isset($id['$oid'])) {
            return substr((string)$id['$oid'], 0, 64);
        }
        $str = trim((string)$id);
        return $str === '' ? null : substr($str, 0, 64);
    }

    private function extractRecordKey(string $collection, array $doc): ?string {
        foreach (['order_number', 'slug', 'email', 'sku', 'sync_key', 'id', '_id'] as $candidate) {
            if (!empty($doc[$candidate]) && is_scalar($doc[$candidate])) {
                return substr((string)$doc[$candidate], 0, 190);
            }
        }
        return $collection;
    }

    private function encodeSafeJson(array $doc): ?string {
        // Redact raw secret keys if present before persisting audit snapshot JSON
        $clean = $doc;
        foreach (['password', 'otp', 'otp_code', 'token', 'secret', 'client_secret'] as $sensitive) {
            if (array_key_exists($sensitive, $clean)) {
                $clean[$sensitive] = '[REDACTED]';
            }
        }
        $json = json_encode($clean, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return $json === false ? null : $json;
    }

    private function redactMessage(string $message): string {
        $redacted = preg_replace('/mongodb(\+srv)?:\/\/[^\s]+/i', 'mongodb://[REDACTED]', $message) ?? $message;
        return preg_replace('/(password|pwd|secret|token)=[^\s;]+/i', '$1=[REDACTED]', $redacted) ?? $redacted;
    }

    private function flattenToText($val): ?string {
        if ($val === null) {
            return null;
        }
        if (is_scalar($val)) {
            return (string)$val;
        }
        $json = json_encode($val, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return $json === false ? null : $json;
    }

    private function str($val, int $maxLen): string {
        return mb_substr(trim((string)$val), 0, $maxLen);
    }

    private function nullableStr($val, int $maxLen): ?string {
        if ($val === null) {
            return null;
        }
        $s = trim((string)$val);
        return $s === '' ? null : mb_substr($s, 0, $maxLen);
    }

    private function nullableInt($val): ?int {
        if ($val === null || $val === '' || is_bool($val)) {
            return null;
        }
        return is_numeric($val) ? (int)$val : null;
    }

    private function slugify(string $text): string {
        $s = strtolower(trim($text));
        $s = preg_replace('/[^a-z0-9]+/', '-', $s) ?? $s;
        return trim($s, '-') ?: uniqid('item-', true);
    }
}
