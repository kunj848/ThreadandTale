<?php
// ==============================================================================
// REST API: POST /api/tracking/lookup.php
// Secure Customer Order Tracking Lookup (Order Reference + Registered Email)
// ==============================================================================

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-store, no-cache, must-revalidate');

require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/includes/tracking/CourierTrackingService.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed.']);
    exit;
}

// 1. CSRF Verification & Rate Limiting
tt_verify_csrf();
tt_rate_limit('tracking_lookup', 15, 60);

// 2. Parse & Sanitize Input
$raw = file_get_contents('php://input');
$decoded = !empty($raw) ? json_decode($raw, true) : null;
$input = is_array($decoded) ? $decoded : $_POST;
$input = tt_sanitize_input($input);

$orderRef = ltrim(strtoupper(trim((string)($input['order_reference'] ?? ''))), '#');
$email = strtolower(trim((string)($input['email'] ?? '')));

if ($orderRef === '' || $email === '') {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Please enter both your Order Reference Number and Registered Email Address.'
    ]);
    exit;
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Please enter a valid email address.'
    ]);
    exit;
}

// 3. Server-side Order + Email Ownership Verification
$order = CourierTrackingService::verifyAndGetOrder($orderRef, $email);
if (!$order) {
    // Generic message — never reveal whether an order reference exists for another email
    if (function_exists('tt_log_security')) {
        tt_log_security('tracking_lookup_mismatch', 'WARNING', ['order_reference' => $orderRef]);
    }
    http_response_code(404);
    echo json_encode([
        'success' => false,
        'message' => 'We could not find an order matching that Reference Number and Email Address.'
    ]);
    exit;
}

// 4. Fetch Tracking & Return Sanitized Payload
$tracking = CourierTrackingService::getTrackingForOrder($order);
$sanitized = CourierTrackingService::sanitizeTrackingResponse($order, $tracking);

echo json_encode([
    'success' => true,
    'tracking' => $sanitized
]);
