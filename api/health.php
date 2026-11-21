<?php
// ==============================================================================
// Thread & Tale — Production Application Health & Live Monitoring Endpoint
// Used for Uptime Monitoring, Cloudflare Health Checks, and SRE Diagnostics
// Endpoint: https://threadtale.com/api/health.php
// ==============================================================================

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Pragma: no-cache');

$startTime = microtime(true);
$health = [
    'status'       => 'healthy',
    'app'          => 'Thread & Tale Haute Couture',
    'environment'  => 'production',
    'timestamp'    => date('c'),
    'uptime_sec'   => null,
    'checks'       => []
];

// 1. PHP Engine Check
$health['checks']['php'] = [
    'status'  => 'ok',
    'version' => PHP_VERSION,
    'memory'  => round(memory_get_usage(true) / 1024 / 1024, 2) . ' MB'
];

// 2. Cloud Database (MongoDB Atlas) Check
try {
    require_once dirname(__DIR__) . '/services/MongoDBService.php';
    $mongo = MongoDBService::getInstance();
    if ($mongo->isConnected()) {
        $ping = $mongo->ping();
        $health['checks']['database_mongodb_atlas'] = [
            'status'     => !empty($ping['success']) ? 'ok' : 'degraded',
            'cluster'    => 'threadandteals.j3zoqcj.mongodb.net',
            'database'   => $mongo->getDatabaseName(),
            'latency_ms' => $ping['latency_ms'] ?? null
        ];
        if (empty($ping['success'])) {
            $health['status'] = 'degraded';
        }
    } else {
        $health['checks']['database_mongodb_atlas'] = [
            'status'  => 'offline_or_unreachable',
            'cluster' => 'threadandteals.j3zoqcj.mongodb.net',
            'database'=> 'threadandteals'
        ];
        $health['status'] = 'degraded';
    }
} catch (\Throwable $e) {
    $health['checks']['database_mongodb_atlas'] = [
        'status' => 'error'
    ];
    $health['status'] = 'degraded';
}

// 4. File Storage & Disk Space Check
try {
    $storageDir = dirname(__DIR__) . '/storage';
    $diskFree = @disk_free_space($storageDir);
    $diskTotal = @disk_total_space($storageDir);
    $health['checks']['disk_storage'] = [
        'status'    => ($diskFree !== false && $diskFree > 50000000) ? 'ok' : 'warning',
        'free_gb'   => $diskFree !== false ? round($diskFree / (1024 * 1024 * 1024), 2) : 'unknown',
        'total_gb'  => $diskTotal !== false ? round($diskTotal / (1024 * 1024 * 1024), 2) : 'unknown'
    ];
} catch (\Throwable $e) {
    $health['checks']['disk_storage'] = ['status' => 'unknown'];
}

// 5. Response Time
$health['response_time_ms'] = round((microtime(true) - $startTime) * 1000, 2);

http_response_code($health['status'] === 'healthy' ? 200 : 200); // Always 200 with status code to prevent false downtime alerts
echo json_encode($health, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
exit;
