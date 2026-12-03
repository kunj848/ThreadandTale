<?php
// ==============================================================================
// Thread & Tale - Security Endpoint: Trigger Physical Network Jammer
// POST /api/v1/security/trigger_jammer.php
// ==============================================================================

header('Content-Type: application/json; charset=UTF-8');

require_once dirname(__DIR__, 3) . '/config/app.php';
require_once dirname(__DIR__, 3) . '/config/rbac.php';
require_once dirname(__DIR__, 3) . '/services/AuthService.php';
require_once dirname(__DIR__, 3) . '/services/NetworkJammerService.php';

tt_apply_cors(['POST', 'OPTIONS']);

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    echo json_encode(['status' => 'OK']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

$payload = tt_read_json_body(65536);
tt_require_admin_or_api_key('settings.manage', true, $payload);

$duration = (int)($payload['duration'] ?? 30);
if ($duration < 5) $duration = 5;
if ($duration > 60) $duration = 60;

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
