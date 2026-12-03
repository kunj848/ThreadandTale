<?php
// ==============================================================================
// REST API: POST /api/admin/tracking/update.php
// Admin-Only Tracking Configuration & Manual Event Entry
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
$input = tt_sanitize_input($input);

$orderRef = strtoupper(trim((string)($input['order_reference'] ?? '')));
if ($orderRef === '') {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Order reference number is required.']);
    exit;
}

$admin = AuthService::currentAdmin();
$adminIdentity = (string)($admin['email'] ?? ($admin['id'] ?? 'admin'));

$result = CourierTrackingService::updateTrackingByAdmin($orderRef, $input, $adminIdentity);
if (empty($result['success'])) {
    http_response_code(400);
}
echo json_encode($result);
