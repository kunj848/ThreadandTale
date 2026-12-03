<?php
/**
 * Thread & Tale - MongoDB Atlas -> MySQL Backfill & Synchronization Script
 *
 * Strictly CLI / Admin-initiated one-way synchronization:
 * Reads existing records from primary MongoDB Atlas and upserts them
 * into secondary `threadtale` without modifying MongoDB Atlas.
 *
 * Usage:
 *   php database/synchronization/sync_all_collections.php
 *   php database/synchronization/sync_all_collections.php --collections=products,orders
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Forbidden: CLI execution only.\n");
}

require_once __DIR__ . '/../../services/DatabaseSyncService.php';

$collections = [];
foreach ($argv as $arg) {
    if (str_starts_with($arg, '--collections=')) {
        $raw = substr($arg, strlen('--collections='));
        $collections = array_filter(array_map('trim', explode(',', $raw)));
    }
}

$sync = DatabaseSyncService::getInstance();
$result = $sync->fullSyncFromMongo($collections);

echo "=== Thread & Tale Dual-Database Synchronization ===\n";
echo "Started: " . ($result['started_at'] ?? '-') . "\n";
echo "MongoDB Atlas Connected: " . ($result['mongo_connected'] ? 'YES' : 'NO') . "\n";
echo "MySQL Connected:         " . ($result['mysql_connected'] ? 'YES' : 'NO') . "\n";

if (!empty($result['error'])) {
    echo "Status: ABORTED - " . $result['error'] . "\n";
    exit(1);
}

foreach ($result['collections'] as $name => $stats) {
    printf(
        "  %-20s mongo=%-5d synced=%-5d failed=%-3d%s\n",
        $name,
        $stats['mongo_records'],
        $stats['synced'],
        $stats['failed'],
        !empty($stats['error']) ? (' (' . $stats['error'] . ')') : ''
    );
}

echo "Total Synced: " . $result['total_synced'] . " | Total Failed: " . $result['total_failed'] . "\n";
echo "Completed:    " . ($result['completed_at'] ?? '-') . "\n";
exit($result['total_failed'] > 0 ? 2 : 0);
