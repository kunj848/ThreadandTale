<?php
// ==============================================================================
// Safe Public Health Check Endpoint (GET /health)
// Never exposes credentials, internal paths, or stack traces
// ==============================================================================

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once __DIR__ . '/config/app.php';
require_once __DIR__ . '/services/MongoDBService.php';

$checks = [
    'php' => version_compare(PHP_VERSION, '8.1.0', '>='),
    'ext_curl' => extension_loaded('curl'),
    'ext_openssl' => extension_loaded('openssl'),
    'ext_gd' => extension_loaded('gd'),
    'ext_pdo_sqlite' => extension_loaded('pdo_sqlite'),
    'uploads_dir' => is_dir(__DIR__ . '/assets/uploads/invoices'),
    'storage_dir' => is_dir(__DIR__ . '/storage')
];

$mongoOk = false;
try {
    $mongo = MongoDBService::getInstance();
    $mongoOk = $mongo->isConnected();
} catch (\Throwable $e) {
    $mongoOk = false;
}
$checks['mongodb_atlas'] = $mongoOk;

$coreHealthy = $checks['php'] && $checks['ext_curl'] && $checks['ext_openssl'] && $checks['ext_gd'];
$status = ($coreHealthy && $mongoOk) ? 'healthy' : ($coreHealthy ? 'degraded' : 'unhealthy');

http_response_code($coreHealthy ? 200 : 503);
echo json_encode([
    'status' => $status,
    'service' => 'thread-and-tale-storefront',
    'timestamp' => gmdate('c'),
    'checks' => $checks
]);
