<?php
// ==============================================================================
// REST API: POST /api/tracking/webhook.php
// Provider-Authenticated Courier Webhook Ingestion Endpoint
// ==============================================================================

header('Content-Type: application/json; charset=UTF-8');

require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/services/MongoDBService.php';
require_once dirname(__DIR__, 2) . '/includes/tracking/CourierTrackingService.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

$rawPayload = file_get_contents('php://input');
$headers = function_exists('getallheaders') ? getallheaders() : [];
$providerKey = strtolower(trim((string)($_GET['provider'] ?? (function_exists('env') ? env('COURIER_PROVIDER', 'manual') : 'manual'))));

$provider = CourierTrackingService::getProvider($providerKey);
if (!$provider->verifyWebhook((string)$rawPayload, is_array($headers) ? $headers : [])) {
    error_log("[Tracking Webhook Rejected] Invalid signature for provider={$providerKey}");
    http_response_code(401);
    echo json_encode(['success' => false, 'message' => 'Unauthorized webhook signature.']);
    exit;
}

$payload = json_decode((string)$rawPayload, true);
if (!is_array($payload)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid JSON payload.']);
    exit;
}

$awb = trim((string)($payload['awb'] ?? ($payload['awb_number'] ?? '')));
$orderRef = strtoupper(trim((string)($payload['order_id'] ?? ($payload['order_reference'] ?? ''))));
$rawStatus = trim((string)($payload['current_status'] ?? ($payload['status'] ?? '')));
$location = trim((string)($payload['location'] ?? ''));
$desc = trim((string)($payload['description'] ?? 'Courier scan update'));
$timestamp = trim((string)($payload['timestamp'] ?? (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s')));

$mongo = MongoDBService::getInstance();
if (!$mongo->isConnected()) {
    http_response_code(503);
    echo json_encode(['success' => false, 'message' => 'Database unavailable.']);
    exit;
}

$filter = $awb !== '' ? ['awb_number' => $awb] : ['order_reference' => $orderRef];
$tracking = $mongo->findOne('shipment_tracking', $filter);
if (!$tracking) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Shipment not found.']);
    exit;
}

$normalized = CourierTrackingService::normalizeStatus($rawStatus, $provider);
$events = is_array($tracking['tracking_events'] ?? null) ? $tracking['tracking_events'] : [];
$dupKey = $normalized . '|' . strtolower($location) . '|' . substr($timestamp, 0, 16);
foreach ($events as $ev) {
    $evKey = ($ev['status'] ?? '') . '|' . strtolower($ev['location_name'] ?? '') . '|' . substr((string)($ev['event_timestamp'] ?? ''), 0, 16);
    if ($evKey === $dupKey) {
        echo json_encode(['success' => true, 'message' => 'Duplicate event ignored.']);
        exit;
    }
}

$events[] = [
    'status' => $normalized,
    'label' => CourierTrackingService::getStatusLabel($normalized),
    'description' => $desc,
    'location_name' => $location,
    'latitude' => isset($payload['latitude']) && is_numeric($payload['latitude']) ? (float)$payload['latitude'] : null,
    'longitude' => isset($payload['longitude']) && is_numeric($payload['longitude']) ? (float)$payload['longitude'] : null,
    'event_timestamp' => $timestamp,
    'source' => $providerKey,
    'verified' => true
];

$curStatus = (string)($tracking['shipment_status'] ?? 'ORDER_PLACED');
$oldRank = CourierTrackingService::STANDARD_STATUSES[$curStatus]['rank'] ?? 0;
$newRank = CourierTrackingService::STANDARD_STATUSES[$normalized]['rank'] ?? 0;
if ($newRank >= $oldRank) {
    $curStatus = $normalized;
}

$nowIst = (new DateTime('now', new DateTimeZone('Asia/Kolkata')))->format('Y-m-d H:i:s');
$mongo->updateOne('shipment_tracking', ['order_reference' => (string)$tracking['order_reference']], [
    'shipment_status' => $curStatus,
    'last_location' => $location !== '' ? $location : ($tracking['last_location'] ?? ''),
    'tracking_events' => $events,
    'last_synced_at' => $nowIst,
    'updated_at' => $nowIst
]);

echo json_encode(['success' => true, 'message' => 'Webhook processed.']);
