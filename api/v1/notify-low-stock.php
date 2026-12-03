<?php
// ==============================================================================
// REST API: Trigger Automated Low Stock & Out of Stock Notification
// Dispatches email to registered admin when any size/color variant stock < 5
// ==============================================================================

ob_start();
header('Content-Type: application/json; charset=UTF-8');
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/config/rbac.php';
require_once dirname(__DIR__, 2) . '/services/AuthService.php';
require_once dirname(__DIR__, 2) . '/services/MailService.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    if (ob_get_length()) ob_clean();
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

$data = tt_read_json_body(65536);
if (empty($data)) {
    $data = $_POST;
}
tt_rate_limit('notify_low_stock', 20, 60);
tt_require_admin_or_api_key('inventory.view', true, $data);

$productName = trim($data['product_name'] ?? 'Luxury Couture Cloths');
$sizeName = trim($data['size'] ?? 'M');
$stockRemaining = (int)($data['stock'] ?? 0);
$productImageUrl = trim($data['image_url'] ?? '');
$colorName = trim($data['color_name'] ?? '');

if ($stockRemaining > 5) {
    if (ob_get_length()) ob_clean();
    echo json_encode([
        'success' => false,
        'message' => 'Stock is above threshold (5). No alert required.'
    ]);
    exit;
}

// Rate limiting cache check to avoid spamming the same product/size repeatedly
$cacheKey = 'alert_sent_' . md5($productName . '_' . $sizeName . '_' . $colorName . '_' . $stockRemaining);
init_session();
if (!empty($_SESSION[$cacheKey]) && (time() - $_SESSION[$cacheKey] < 300)) {
    if (ob_get_length()) ob_clean();
    echo json_encode([
        'success' => true,
        'cached' => true,
        'message' => 'Alert already dispatched recently for this item.'
    ]);
    exit;
}

$mailRes = MailService::sendLowStockAlertEmail($productName, $sizeName, $stockRemaining, $productImageUrl, $colorName);
$_SESSION[$cacheKey] = time();

if (ob_get_length()) ob_clean();
echo json_encode([
    'success' => $mailRes['success'],
    'message' => $mailRes['message'] ?? 'Alert dispatched to registered email.',
    'product' => $productName,
    'size' => $sizeName,
    'stock' => $stockRemaining,
    'image' => $productImageUrl
]);
exit;

