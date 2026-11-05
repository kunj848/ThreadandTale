<?php
// ==============================================================================
// Dynamic Order Invoice PDF Streamer & Auto-Generator
// GET /api/v1/orders/invoice.php?order_num=ORD-XXXXX
// ==============================================================================

require_once dirname(__DIR__, 3) . '/config/app.php';
require_once dirname(__DIR__, 3) . '/config/database.php';
require_once dirname(__DIR__, 3) . '/services/PdfInvoiceService.php';

$orderNum = trim($_GET['order_num'] ?? ($_GET['num'] ?? ($_GET['id'] ?? '')));
if (empty($orderNum)) {
    http_response_code(400);
    die("Order Number required.");
}

$db = Database::getInstance();
$order = $db->fetchOne("SELECT * FROM orders WHERE order_number = :num OR id = :id", ['num' => $orderNum, 'id' => (int)$orderNum]);

if (!$order) {
    http_response_code(404);
    die("Order not found in database.");
}

$actualOrderNum = $order['order_number'];
$pdfRelativePath = "assets/uploads/invoices/invoice_{$actualOrderNum}.pdf";
$pdfFullPath = dirname(__DIR__, 3) . "/{$pdfRelativePath}";

if (!file_exists($pdfFullPath)) {
    $items = $db->fetchAll("SELECT * FROM order_items WHERE order_id = :oid", ['oid' => $order['id']]);
    if (empty($items)) {
        $items = [
            [
                'product_name' => 'Handcrafted Haute Couture Ensemble',
                'quantity' => 1,
                'unit_price' => $order['total_amount'],
                'total_price' => $order['total_amount']
            ]
        ];
    }
    PdfInvoiceService::generateOrderPdf($order, $items, $pdfFullPath);
}

if (file_exists($pdfFullPath)) {
    header('Content-Type: application/pdf');
    header('Content-Disposition: inline; filename="Invoice_' . $actualOrderNum . '.pdf"');
    header('Content-Length: ' . filesize($pdfFullPath));
    readfile($pdfFullPath);
    exit;
} else {
    http_response_code(500);
    die("Unable to render invoice PDF.");
}

