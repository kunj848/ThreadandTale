<?php
// ==============================================================================
// Thread & Tale - Real-Time Catalog Sync & Hot Reload Version Endpoint
// ==============================================================================
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');
header('Access-Control-Allow-Origin: *');

require_once dirname(__DIR__, 3) . '/config/app.php';
require_once dirname(__DIR__, 3) . '/services/MongoDBService.php';

try {
    $mongo = MongoDBService::getInstance();
    $version = null;
    $timestamp = null;
    $count = 0;

    if ($mongo->isConnected()) {
        $syncDoc = $mongo->findOne('app_sync', ['key' => 'catalog_version']);
        if ($syncDoc && !empty($syncDoc['version'])) {
            $version = $syncDoc['version'];
            $timestamp = $syncDoc['timestamp'] ?? time();
        }

        // Fallback: If no explicit sync doc, derive version from latest product updated_at/created_at
        if (!$version) {
            $latest = $mongo->findOne('products', [], ['sort' => ['created_at' => -1]]);
            $count = $mongo->count('products');
            $version = ($latest['_id']['$oid'] ?? '') . '_' . ($latest['created_at'] ?? '') . '_cnt' . $count;
            $timestamp = time();
        } else {
            $count = $mongo->count('products');
        }
    } else {
        // SQLite fallback
        $db = Database::getInstance();
        $row = $db->fetchOne("SELECT MAX(id) as max_id, COUNT(*) as cnt FROM products");
        $version = 'sql_' . ($row['max_id'] ?? 0) . '_cnt' . ($row['cnt'] ?? 0);
        $timestamp = time();
        $count = (int)($row['cnt'] ?? 0);
    }

    echo json_encode([
        'success' => true,
        'version' => (string)$version,
        'timestamp' => $timestamp,
        'product_count' => $count
    ]);
} catch (\Throwable $e) {
    echo json_encode([
        'success' => false,
        'version' => 'fallback_' . time(),
        'error' => $e->getMessage()
    ]);
}

