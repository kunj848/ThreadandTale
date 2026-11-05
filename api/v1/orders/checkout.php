<?php
// ==============================================================================
// REST API Endpoint: POST /api/v1/orders/checkout.php
// Place Order, Deduct Stock, Generate PDF Invoice, Notify WebSockets, Send Emails
// ==============================================================================

header('Content-Type: application/json; charset=utf-8');
require_once dirname(__DIR__, 3) . '/config/app.php';
require_once dirname(__DIR__, 3) . '/config/database.php';
require_once dirname(__DIR__, 3) . '/services/ProductService.php';
require_once dirname(__DIR__, 3) . '/services/MongoDBService.php';
require_once dirname(__DIR__, 3) . '/services/MailService.php';
require_once dirname(__DIR__, 3) . '/services/PdfInvoiceService.php';
require_once dirname(__DIR__, 3) . '/services/UserAuthService.php';
require_once dirname(__DIR__, 3) . '/services/SmsService.php';

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method Not Allowed']);
    exit;
}

try {

$input = json_decode(file_get_contents('php://input'), true);
if (!$input || !is_array($input)) {
    $input = $_POST;
}

// 1. Validate Buyer Details
$loggedInUser = class_exists('UserAuthService') ? UserAuthService::user() : null;
$registeredEmail = '';
$userId = !empty($input['user_id']) ? (int)$input['user_id'] : 0;
if ($loggedInUser) {
    if ($userId <= 0) $userId = (int)($loggedInUser['id'] ?? 0);
    $registeredEmail = trim($loggedInUser['email'] ?? '');
} elseif (!empty($_SESSION['user_email'])) {
    $registeredEmail = trim($_SESSION['user_email']);
}

$customerName = trim($input['customer_name'] ?? '');
$customerEmail = trim($input['customer_email'] ?? '');
if (empty($customerEmail) && !empty($registeredEmail)) {
    $customerEmail = $registeredEmail;
}
$customerPhone = trim($input['customer_phone'] ?? '');
$shippingAddress = trim($input['shipping_address'] ?? '');
$permanentAddress = trim($input['permanent_address'] ?? $shippingAddress);
$state = trim($input['state'] ?? '');
$district = trim($input['district'] ?? ($input['city'] ?? ''));
$taluka = trim($input['taluka'] ?? '');
$postalCode = trim($input['postal_code'] ?? ($input['zip'] ?? ''));
$paymentMethod = 'cod'; // Only Cash on Delivery allowed

if (empty($customerName) || empty($customerEmail) || empty($customerPhone) || empty($shippingAddress) || empty($state) || empty($district) || empty($postalCode)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Please provide full buyer details: Name, Email, Contact Phone, Shipping Address, State, District and Postal PIN Code.'
    ]);
    exit;
}

// 2. Validate Items Array
$items = $input['items'] ?? [];
if (is_string($items)) {
    $items = json_decode($items, true) ?: [];
}

if (empty($items) || !is_array($items)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Your shopping bag is empty. Please select products to purchase.'
    ]);
    exit;
}

// 3. Compute Totals & Prepare Order Items
$subtotal = 0.0;
$orderItemsToInsert = [];
$stockDeductionSummary = [];

foreach ($items as $item) {
    $pId = $item['id'] ?? ($item['product_id'] ?? 0);
    $qty = max(1, (int)($item['quantity'] ?? 1));
    $price = (float)($item['price'] ?? ($item['unit_price'] ?? 0));
    $name = trim($item['name'] ?? ($item['product_name'] ?? 'Handcrafted Couture Ensemble'));
    $size = strtoupper(trim($item['size'] ?? ''));
    $color = trim($item['color'] ?? '');
    $sku = trim($item['sku'] ?? 'TT-SKU');
    
    $displayName = $name;
    if (!empty($size)) {
        $displayName .= " (Size: {$size}" . (!empty($color) && strtolower($color) !== 'standard' ? ", Color: {$color}" : "") . ")";
    }

    $rowTotal = $qty * $price;
    $subtotal += $rowTotal;

    $itemImg = $item['image'] ?? ($item['image_url'] ?? ($item['imageUrl'] ?? ''));
    if (empty($itemImg) && class_exists('ProductService')) {
        $pObj = ProductService::getProductById($pId);
        if ($pObj) {
            $itemImg = $pObj['image_url'] ?? ($pObj['imageUrl'] ?? ($pObj['images'][0] ?? ''));
        }
    }

    $orderItemsToInsert[] = [
        'product_id' => $pId,
        'product_name' => $displayName,
        'image_url' => $itemImg,
        'size' => $size,
        'color' => $color,
        'sku' => $sku,
        'unit_price' => $price,
        'quantity' => $qty,
        'total_price' => $rowTotal
    ];
}

$shipping = $subtotal >= 999 ? 0.00 : 99.00;
$totalAmount = $subtotal + $shipping;

$orderNumber = 'ORD-' . date('Ymd') . '-' . strtoupper(substr(bin2hex(random_bytes(3)), 0, 5));
$now = date('Y-m-d H:i:s');

// 4. Generate Official Tax Invoice PDF
$pdfFileName = "invoice_{$orderNumber}.pdf";
$pdfRelativePath = "assets/uploads/invoices/{$pdfFileName}";
$pdfFullPath = dirname(__DIR__, 3) . "/{$pdfRelativePath}";

$orderDataForPdf = [
    'order_number' => $orderNumber,
    'customer_name' => $customerName,
    'customer_email' => $customerEmail,
    'customer_phone' => $customerPhone,
    'shipping_address' => $shippingAddress,
    'permanent_address' => $permanentAddress,
    'state' => $state,
    'district' => $district,
    'taluka' => $taluka,
    'postal_code' => $postalCode,
    'total_amount' => $totalAmount,
    'payment_status' => 'Cash On Delivery',
    'created_at' => $now
];

try {
    PdfInvoiceService::generateOrderPdf($orderDataForPdf, $orderItemsToInsert, $pdfFullPath);
} catch (\Throwable $pdfEx) {
    error_log("[PdfInvoiceService Error] " . $pdfEx->getMessage());
}

// 5. Store in SQLite Database
$db = Database::getInstance();
$rawOrderData = [
    'user_id' => $userId > 0 ? $userId : null,
    'order_number' => $orderNumber,
    'customer_name' => $customerName,
    'customer_email' => $customerEmail,
    'customer_phone' => $customerPhone,
    'shipping_address' => $shippingAddress,
    'permanent_address' => $permanentAddress,
    'city' => $district,
    'state' => $state,
    'district' => $district,
    'taluka' => $taluka,
    'postal_code' => $postalCode,
    'total_amount' => $totalAmount,
    'status' => 'confirmed',
    'payment_status' => 'cod',
    'invoice_pdf' => $pdfRelativePath,
    'created_at' => $now
];

$orderDbId = 0;
try {
    // Dynamically filter fields to match existing table schema
    $colList = array_column($db->fetchAll("PRAGMA table_info(orders)"), 'name');
    $filteredOrderData = [];
    foreach ($rawOrderData as $k => $v) {
        if (empty($colList) || in_array($k, $colList, true)) {
            $filteredOrderData[$k] = $v;
        }
    }
    $db->insert('orders', $filteredOrderData);
    $orderDbId = $db->lastInsertId();
} catch (\Throwable $dbEx) {
    error_log("[SQLite Order Insert Error] " . $dbEx->getMessage());
    $orderDbId = time();
}

// Insert Order Items & Deduct Stock
foreach ($orderItemsToInsert as &$oi) {
    try {
        $db->insert('order_items', [
            'order_id' => $orderDbId,
            'product_id' => is_numeric($oi['product_id']) ? (int)$oi['product_id'] : 0,
            'product_name' => $oi['product_name'],
            'unit_price' => $oi['unit_price'],
            'quantity' => $oi['quantity'],
            'total_price' => $oi['total_price']
        ]);
    } catch (\Throwable $e) {}

    // 6. DEDUCT CURRENT STOCK IN DATABASE (e.g. Current = 100, Buy = 20 => Remaining = 80)
    $prod = ProductService::getProductById($oi['product_id']);
    if ($prod) {
        $currentStock = (int)($prod['stock_quantity'] ?? 0);
        $newStock = max(0, $currentStock - $oi['quantity']);
        ProductService::updateStock($oi['product_id'], $newStock, "Order #{$orderNumber} Deducted", $customerName);
        
        $stockDeductionSummary[] = [
            'name' => $prod['name'],
            'sku' => $prod['sku'],
            'bought_qty' => $oi['quantity'],
            'previous_stock' => $currentStock,
            'running_stock' => $newStock,
            'date' => $now
        ];
    }
}
unset($oi);

// 7. Store in MongoDB Atlas (if connected)
try {
    $mongo = MongoDBService::getInstance();
    if ($mongo->isConnected()) {
        $mongoRes = $mongo->insertOne('orders', [
            'sqlite_id' => (int)$orderDbId,
            'order_number' => $orderNumber,
            'customer_name' => $customerName,
            'customer_email' => $customerEmail,
            'customer_phone' => $customerPhone,
            'shipping_address' => $shippingAddress,
            'permanent_address' => $permanentAddress,
            'state' => $state,
            'district' => $district,
            'taluka' => $taluka,
            'postal_code' => $postalCode,
            'total_amount' => (float)$totalAmount,
            'status' => 'confirmed',
            'payment_status' => 'cod',
            'item_image' => $orderItemsToInsert[0]['image_url'] ?? '',
            'items' => $orderItemsToInsert,
            'stock_deductions' => $stockDeductionSummary,
            'invoice_pdf' => $pdfRelativePath,
            'created_at' => $now
        ]);
        error_log("[MongoDB Atlas] Order #{$orderNumber} inserted into MongoDB Atlas successfully. ID: " . ($mongoRes ?: 'OK'));
    } else {
        error_log("[MongoDB Atlas] Notice: MongoDB not connected: " . $mongo->getLastError());
    }
} catch (\Throwable $e) {
    error_log("[MongoDB Atlas Exception] " . $e->getMessage());
}

// 8. WebSocket Notification to Node.js server (Real-Time Admin Pop-up & Alert)
try {
    $wsPayload = [
        'type' => 'NEW_ORDER_PLACED',
        'order_number' => $orderNumber,
        'customer_name' => $customerName,
        'customer_phone' => $customerPhone,
        'total_amount' => $totalAmount,
        'item_count' => count($orderItemsToInsert),
        'district' => $district,
        'taluka' => $taluka,
        'invoice_url' => base_url($pdfRelativePath),
        'timestamp' => $now
    ];

    $ch = curl_init('http://localhost:5000/api/admin/broadcast-order');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($wsPayload));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_TIMEOUT_MS, 1500);
    @curl_exec($ch);
    @curl_close($ch);
} catch (\Throwable $e) {}

// 9. Send Email Notifications with Attachments
// Ensure PDF file exists on disk
if (!file_exists($pdfFullPath)) {
    try {
        PdfInvoiceService::generateOrderPdf($orderDataForPdf, $orderItemsToInsert, $pdfFullPath);
    } catch (\Throwable $pdfGenErr) {
        error_log("[PdfInvoiceService Checkout Generation Error] " . $pdfGenErr->getMessage());
    }
}

// Prepare PDF Attachment array
$pdfAttachment = [];
if (file_exists($pdfFullPath)) {
    $pdfAttachment[] = [
        'path' => $pdfFullPath,
        'name' => "Tax_Invoice_{$orderNumber}.pdf",
        'type' => 'application/pdf'
    ];
}

// A. Email to Client / Registered User with Delivery Notice & Attached PDF Invoice
try {
    $clientSubject = "Order Confirmed: #{$orderNumber} - Your Bespoke Attire Will Arrive in 1-2 Days!";
    $clientBody = "
    <div style='font-family: Arial, sans-serif; background: #FAF5EE; padding: 30px; border-radius: 16px; color: #1A120B;'>
        <h2 style='color: #B68620;'>Thank You For Your Couture Order, {$customerName}!</h2>
        <p style='font-size: 15px;'><strong>Your order will be delivered within 1 or 2 days arrival.</strong></p>
        <div style='background: #FFFFFF; padding: 20px; border-radius: 12px; border: 1px solid #E5D8C7; margin: 20px 0;'>
            <p><strong>Order Number:</strong> {$orderNumber}</p>
            <p><strong>Total Amount (COD):</strong> &#8377;" . number_format($totalAmount, 2) . "</p>
            <p><strong>Delivery Destination:</strong> {$shippingAddress}, {$taluka}, {$district}, {$state} - {$postalCode}</p>
            <p><strong>Permanent Address:</strong> {$permanentAddress}</p>
            <p><strong>Payment Mode:</strong> Cash On Delivery</p>
        </div>
        <p>Your official tax invoice PDF has been attached to this email and can also be downloaded from: <br>
           <a href='" . base_url($pdfRelativePath) . "' style='color: #B68620; font-weight: bold;'>Download Official Invoice PDF</a>
        </p>
        <p style='font-size: 13px; color: #7A6958;'>Certified Authentic & Handcrafted &bull; Thread &amp; Tale Atelier</p>
    </div>";

    // 1. Primary dispatch to checkout buyer email
    if (!empty($customerEmail)) {
        MailService::sendMail(
            $customerEmail,
            $customerName,
            $clientSubject,
            $clientBody,
            "Your order #{$orderNumber} is confirmed and will be delivered within 1-2 days. Invoice attached. Direct download: " . base_url($pdfRelativePath),
            $pdfAttachment
        );
    }

    // 2. Guaranteed dispatch to logged-in user registered email if different
    if (!empty($registeredEmail) && strtolower($registeredEmail) !== strtolower($customerEmail)) {
        MailService::sendMail(
            $registeredEmail,
            $customerName,
            $clientSubject,
            $clientBody,
            "Your order #{$orderNumber} is confirmed and will be delivered within 1-2 days. Invoice attached. Direct download: " . base_url($pdfRelativePath),
            $pdfAttachment
        );
    }

    // 3. Dispatch SMS Order Confirmation
    if (!empty($customerPhone) && class_exists('SmsService')) {
        @SmsService::sendOtpSms($customerPhone, "Thread & Tale: Order #{$orderNumber} confirmed! Delivery within 1-2 days. Tax Invoice PDF dispatched to {$customerEmail}.");
    }
} catch (\Throwable $e) {
    error_log("[Checkout Email Notification Error] " . $e->getMessage());
}

// B. Email to Administrator with Full Order Details & Stock Summary
try {
    $mailConfig = require dirname(__DIR__, 3) . '/config/mail.php';
    $adminEmail = $mailConfig['admin_registered_email'] ?? env('ADMIN_REGISTERED_EMAIL', 'threadtale280@gmail.com');
    $adminSubject = "🚨 New Order #{$orderNumber} Received - Real-Time Stock & Buyer Notification";
    $stockRowsHtml = '';
    foreach ($stockDeductionSummary as $s) {
        $stockRowsHtml .= "<tr>
            <td style='padding: 8px; border: 1px solid #ddd;'>{$s['name']} ({$s['sku']})</td>
            <td style='padding: 8px; border: 1px solid #ddd; text-align: center;'>{$s['previous_stock']}</td>
            <td style='padding: 8px; border: 1px solid #ddd; text-align: center; color: red;'>-{$s['bought_qty']}</td>
            <td style='padding: 8px; border: 1px solid #ddd; text-align: center; font-weight: bold; color: green;'>{$s['running_stock']}</td>
        </tr>";
    }

    $adminBody = "
    <div style='font-family: Arial, sans-serif; background: #FFFDF9; padding: 30px; border-radius: 16px; color: #1A120B;'>
        <h2 style='color: #B68620;'>New Customer Order #{$orderNumber} Placed</h2>
        <h3>Buyer Information:</h3>
        <ul>
            <li><strong>Full Name:</strong> {$customerName}</li>
            <li><strong>Phone:</strong> {$customerPhone}</li>
            <li><strong>Email:</strong> {$customerEmail}</li>
            <li><strong>Shipping Address:</strong> {$shippingAddress}</li>
            <li><strong>Permanent Address:</strong> {$permanentAddress}</li>
            <li><strong>Location:</strong> {$taluka}, {$district}, {$state} - {$postalCode}</li>
            <li><strong>Total Amount:</strong> &#8377;" . number_format($totalAmount, 2) . " (Cash on Delivery)</li>
        </ul>

        <h3>Real-Time Running Stock Status:</h3>
        <table style='width: 100%; border-collapse: collapse; margin-top: 10px;'>
            <thead>
                <tr style='background: #F4EFE6;'>
                    <th style='padding: 8px; border: 1px solid #ddd;'>Product</th>
                    <th style='padding: 8px; border: 1px solid #ddd;'>Prev Stock</th>
                    <th style='padding: 8px; border: 1px solid #ddd;'>Bought</th>
                    <th style='padding: 8px; border: 1px solid #ddd;'>Running Stock</th>
                </tr>
            </thead>
            <tbody>
                {$stockRowsHtml}
            </tbody>
        </table>

        <p style='margin-top: 20px;'>Official Tax Invoice PDF Attached & Downloadable: <br>
           <a href='" . base_url($pdfRelativePath) . "' style='color: #B68620; font-weight: bold;'>View Order Tax Invoice PDF</a>
        </p>
    </div>";

    MailService::sendMail(
        $adminEmail,
        'Thread & Tale Administrator',
        $adminSubject,
        $adminBody,
        "New order #{$orderNumber} received from {$customerName}. Running stock has been updated.",
        $pdfAttachment
    );
} catch (\Throwable $e) {}

    // Return JSON Response
    echo json_encode([
        'success' => true,
        'message' => 'Order placed successfully! Delivery within 1-2 days.',
        'order_number' => $orderNumber,
        'order_id' => $orderDbId,
        'total_amount' => $totalAmount,
        'invoice_url' => base_url($pdfRelativePath),
        'stock_updates' => $stockDeductionSummary
    ]);
} catch (\Throwable $globalEx) {
    error_log("[Global Checkout Exception] " . $globalEx->getMessage());
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Order processing error: ' . $globalEx->getMessage()
    ]);
}
?>
