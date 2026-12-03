<?php
// ==============================================================================
// Dynamic Order Invoice PDF Streamer & Auto-Generator (IDOR Protected)
// GET /api/v1/orders/invoice.php?order_num=ORD-XXXXX[&token=HMAC]
// ==============================================================================

require_once dirname(__DIR__, 3) . '/config/app.php';
require_once dirname(__DIR__, 3) . '/config/database.php';
require_once dirname(__DIR__, 3) . '/services/PdfInvoiceService.php';
require_once dirname(__DIR__, 3) . '/services/AuthService.php';
require_once dirname(__DIR__, 3) . '/services/UserAuthService.php';
require_once dirname(__DIR__, 3) . '/services/MongoDBService.php';

$rawOrder = trim((string)($_GET['order_num'] ?? ($_GET['order_id'] ?? ($_GET['num'] ?? ($_GET['id'] ?? ($_GET['order'] ?? ''))))));
$orderNum = ltrim($rawOrder, '#');

// Prevent path traversal and malformed order numbers
if ($orderNum === '' || !preg_match('/^[A-Za-z0-9\-]{4,40}$/', $orderNum)) {
    http_response_code(400);
    die("Valid Order Number is required.");
}

// Fetch canonical order from MongoDB Atlas or SQLite BEFORE streaming any file
$order = null;
$items = [];
try {
    $mongo = MongoDBService::getInstance();
    if ($mongo->isConnected()) {
        $mOrder = $mongo->findOne('orders', ['order_number' => $orderNum]);
        if ($mOrder) {
            $order = $mOrder;
            $items = is_array($mOrder['items'] ?? null) ? $mOrder['items'] : [];
        }
    }
} catch (\Throwable $e) {}

$db = Database::getInstance();
if (!$order) {
    $order = $db->fetchOne("SELECT * FROM orders WHERE order_number = :num OR id = :id", ['num' => $orderNum, 'id' => (int)$orderNum]);
}

if (!$order) {
    http_response_code(404);
    die("Order not found.");
}

$actualOrderNum = (string)($order['order_number'] ?? $orderNum);

// Enforce Ownership / Admin / Signed Invoice Token Authorization (Blocks IDOR)
$isAdmin = AuthService::checkAdmin();
$currentUser = UserAuthService::user();
$sessionEmail = strtolower(trim((string)($currentUser['email'] ?? ($_SESSION['user_email'] ?? ''))));
$sessionUid = (string)($currentUser['customer_uid'] ?? ($_SESSION['customer_uid'] ?? ''));
$orderEmail = strtolower(trim((string)($order['customer_email'] ?? '')));
$orderUid = (string)($order['customer_uid'] ?? '');
$providedToken = trim((string)($_GET['token'] ?? ''));

$isOwner = ($sessionEmail !== '' && $orderEmail !== '' && hash_equals($orderEmail, $sessionEmail))
    || ($sessionUid !== '' && $orderUid !== '' && hash_equals($orderUid, $sessionUid));
$hasValidToken = function_exists('tt_verify_invoice_token')
    && (tt_verify_invoice_token($actualOrderNum, $providedToken) || tt_verify_invoice_token($orderNum, $providedToken));

if (!$isAdmin && !$isOwner && !$hasValidToken) {
    if (function_exists('tt_log_security_event')) {
        tt_log_security_event('INVOICE_IDOR_BLOCKED', 'WARNING', ['order_number' => $actualOrderNum]);
    }
    http_response_code(403);
    die("Unauthorized: You do not have permission to access this invoice.");
}

// Validate canonical basename strictly under assets/uploads/invoices
$baseDir = dirname(__DIR__, 3);
$invoicesDir = $baseDir . '/assets/uploads/invoices';
if (!is_dir($invoicesDir)) {
    @mkdir($invoicesDir, 0755, true);
}

$safeFile = 'invoice_' . basename($actualOrderNum) . '.pdf';
$targetPath = $invoicesDir . '/' . $safeFile;

if (!file_exists($targetPath)) {
    if (empty($items) && !empty($order['id'])) {
        $items = $db->fetchAll("SELECT * FROM order_items WHERE order_id = :oid", ['oid' => $order['id']]);
    }
    if (empty($items)) {
        $items = [[
            'product_name' => 'Handcrafted Haute Couture Ensemble',
            'quantity' => 1,
            'unit_price' => $order['total_amount'] ?? 0.00,
            'total_price' => $order['total_amount'] ?? 0.00
        ]];
    }
    PdfInvoiceService::generateOrderPdf($order, $items, $targetPath);
}

if (file_exists($targetPath)) {
    header('Content-Type: application/pdf');
    header('X-Content-Type-Options: nosniff');
    header('Content-Disposition: inline; filename="' . basename($targetPath) . '"');
    header('Content-Length: ' . filesize($targetPath));
    header('Cache-Control: private, max-age=3600');
    readfile($targetPath);
    exit;
}

http_response_code(500);
die("Unable to render invoice PDF.");
