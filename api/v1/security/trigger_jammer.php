<?php
// ==============================================================================
// Thread & Tale - Security Endpoint: Trigger Physical Network Jammer
// POST /api/v1/security/trigger_jammer.php
// ==============================================================================

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    echo json_encode(['status' => 'OK']);
    exit;
}

require_once dirname(__DIR__, 2) . '/services/NetworkJammerService.php';

$rawInput = file_get_contents('php://input');
$payload = json_decode($rawInput, true);
$duration = (int)($payload['duration'] ?? 30);
if ($duration <= 0) $duration = 30;

$result = NetworkJammerService::engage($duration);

http_response_code(200);
echo json_encode([
    'success' => $result['success'] ?? false,
    'jammer_engaged' => true,
    'duration_seconds' => $duration,
    'action' => 'DISCONNECT_WIFI_THEN_RECONNECT',
    'timestamp' => date('Y-m-d H:i:s'),
    'message' => $result['message'] ?? 'Network Jammer active for 30s'
], JSON_PRETTY_PRINT);
