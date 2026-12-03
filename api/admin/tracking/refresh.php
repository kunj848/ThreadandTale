<?php
// ==============================================================================
// REST API: POST /api/admin/tracking/refresh.php
// Admin-Only Tracking Provider Sync Trigger
// ==============================================================================

header('Content-Type: application/json; charset=UTF-8');

require_once dirname(__DIR__, 3) . '/config/app.php';
require_once dirname(__DIR__, 3) . '/services/AuthService.php';
require_once dirname(__DIR__, 3) . '/includes/tracking/CourierTrackingService.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

if (!AuthService::checkAdmin()) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized: Admin access required.']);
    exit;
}

tt_verify_csrf();

$raw = file_get_contents('php://input');
$decoded = !empty($raw) ? json_decode($raw, true) : null;
$input = is_array($decoded) ? $decoded : $_POST;
$orderRef = strtoupper(trim((string)($input['order_reference'] ?? '')));

$order = CourierTrackingService::findOrderByReferenceForAdmin($orderRef);
if (!$order) {
    http_response_code(404);
    echo json_encode(['success' => false, 'message' => 'Order not found.']);
    exit;
}

$tracking = CourierTrackingService::getTrackingForOrder($order);
$providerKey = (string)($tracking['courier_provider'] ?? 'manual');
$provider = CourierTrackingService::getProvider($providerKey);
$awb = (string)($tracking['awb_number'] ?? '');

if (!$provider->isConfigured()) {
    echo json_encode([
        'success' => false,
        'message' => $provider->getProviderName() . ' is not configured with live API credentials yet.'
    ]);
    exit;
}

$syncRes = $provider->fetchTracking($awb, ['order_reference' => $orderRef]);
echo json_encode($syncRes);
