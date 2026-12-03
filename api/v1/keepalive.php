<?php
// ==============================================================================
// Thread & Tale - Ultra-Fast Zero-Overhead Keep-Alive Endpoint
// Prevents Render.com Free Tier Sleep / Cold Start Spin-Down
// ==============================================================================

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, HEAD, OPTIONS');

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'OPTIONS') {
    http_response_code(200);
    exit;
}

http_response_code(200);
echo json_encode([
    'status' => 'awake',
    'service' => 'Thread & Tale Production Engine',
    'timestamp' => time(),
    'datetime' => date('Y-m-d H:i:s T'),
    'uptime_state' => 'active'
], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
exit;
