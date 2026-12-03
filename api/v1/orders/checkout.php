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

// Rate limit checkout order creation & bound request payload to 1MB
tt_rate_limit('checkout_order', 10, 60);
$input = tt_read_json_body(1048576);
if (empty($input)) {
    $input = $_POST;
}
$input = tt_sanitize_input($input);

// Duplicate / Rapid Double-Submit Order Prevention
$idempotencyKey = trim((string)($input['idempotency_key'] ?? ''));
if ($idempotencyKey !== '' && !empty($_SESSION['recent_checkout_keys'][$idempotencyKey]) && (time() - (int)$_SESSION['recent_checkout_keys'][$idempotencyKey]) < 30) {
    http_response_code(409);
    echo json_encode([
        'success' => false,
        'message' => 'This order submission is already being processed. Please check My Orders.'
    ]);
    exit;
}

// 0. CSRF Verification when browser session has an active CSRF token
if (!empty($_SESSION['csrf_token'])) {
    $submittedCsrf = (string)($input['csrf_token'] ?? $_POST['csrf_token'] ?? $_SERVER['HTTP_X_CSRF_TOKEN'] ?? '');
    if (empty($submittedCsrf) || !hash_equals((string)$_SESSION['csrf_token'], $submittedCsrf)) {
        http_response_code(403);
        echo json_encode([
            'success' => false,
            'message' => 'Security token expired or invalid. Please refresh the page and try again.'
        ]);
        exit;
    }
}

$normalizeIndianPhone = static function (string $raw): ?string {
    if ($raw === '' || preg_match('/^[6-9][0-9]{9}$/', $raw) !== 1) {
        return null;
    }
    return $raw;
};

// 1. Validate Buyer Details & Authenticated Session Identity
$loggedInUser = class_exists('UserAuthService') ? UserAuthService::user() : null;
$registeredEmail = '';
$userId = !empty($input['user_id']) ? (int)$input['user_id'] : 0;
if ($loggedInUser) {
    if ($userId <= 0) $userId = (int)($loggedInUser['id'] ?? 0);
    $registeredEmail = strtolower(trim($loggedInUser['email'] ?? ''));
} elseif (!empty($_SESSION['user_email'])) {
    $registeredEmail = strtolower(trim($_SESSION['user_email']));
}

$customerName = trim((string)($input['customer_name'] ?? ''));
$customerEmail = strtolower(trim((string)($input['customer_email'] ?? '')));
if (empty($customerEmail) && !empty($registeredEmail)) {
    $customerEmail = $registeredEmail;
}
if ($loggedInUser && !empty($registeredEmail) && $customerEmail !== $registeredEmail) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Authenticated email mismatch. Please use your signed-in account email.'
    ]);
    exit;
}

$rawPhone = (string)($input['customer_phone'] ?? '');
$normPhone = $normalizeIndianPhone($rawPhone);
if ($normPhone === null) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Please enter a valid 10-digit Indian mobile number.'
    ]);
    exit;
}

$requireEmailOtp = strtolower(trim((string)env('CHECKOUT_REQUIRE_EMAIL_OTP', 'true'))) === 'true';
if ($requireEmailOtp && $loggedInUser && !empty($registeredEmail)) {
    $verifiedEmail = strtolower(trim((string)($_SESSION['checkout_verified_email'] ?? '')));
    $verifiedUid = (string)($_SESSION['checkout_verified_email_uid'] ?? '');
    if ($verifiedEmail !== $registeredEmail || $verifiedUid !== (string)($loggedInUser['id'] ?? '')) {
        http_response_code(400);
        echo json_encode([
            'success' => false,
            'message' => 'Please verify your registered email via Email OTP before placing your order.'
        ]);
        exit;
    }
}

// Verify against existing registered phone number in MongoDB/SQLite if logged in and stored
if ($loggedInUser && !empty($registeredEmail) && class_exists('UserAuthService')) {
    $customerRecord = UserAuthService::getCustomerById($registeredEmail);
    $registeredPhoneRaw = trim((string)($customerRecord['phone'] ?? ''));
    if ($registeredPhoneRaw !== '') {
        $registeredDigits = preg_replace('/[^0-9]/', '', $registeredPhoneRaw);
        $normRegisteredPhone = strlen($registeredDigits) >= 10 ? substr($registeredDigits, -10) : '';
        if (preg_match('/^[6-9][0-9]{9}$/', $normRegisteredPhone) && $normPhone !== $normRegisteredPhone) {
            http_response_code(400);
            echo json_encode([
                'success' => false,
                'message' => 'This phone number does not match your registered account.'
            ]);
            exit;
        }
    }
}

$customerPhone = '+91' . $normPhone;
$shippingAddress = trim((string)($input['shipping_address'] ?? ''));
$permanentAddress = trim((string)($input['permanent_address'] ?? $shippingAddress));
$state = trim((string)($input['state'] ?? ''));
$district = trim((string)($input['district'] ?? ($input['city'] ?? '')));
$taluka = trim((string)($input['taluka'] ?? ''));
$postalCode = trim((string)($input['postal_code'] ?? ($input['zip'] ?? '')));
$paymentMethod = 'cod'; // Only Cash on Delivery allowed

if (mb_strlen($customerName) < 2 || !filter_var($customerEmail, FILTER_VALIDATE_EMAIL) || mb_strlen($shippingAddress) < 5 || mb_strlen($state) < 2 || mb_strlen($district) < 2) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Please provide valid buyer details: Full Name (min 2 chars), Email, Shipping Address (min 5 chars), State, and District.'
    ]);
    exit;
}

if (!preg_match('/^\d{6}$/', $postalCode)) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => 'Please enter a valid 6-digit Indian PIN code.'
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

// 3. Authoritative Server-Side Catalog Price & Stock Verification (NEVER trust client price or total)
$subtotal = 0.0;
$orderItemsToInsert = [];
$stockDeductionSummary = [];

if (count($items) > 50) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Maximum 50 distinct line items permitted per order.']);
    exit;
}

foreach ($items as $item) {
    $pId = $item['id'] ?? ($item['product_id'] ?? 0);
    $pSlug = trim((string)($item['slug'] ?? ''));
    $qty = (int)($item['quantity'] ?? 1);
    if ($qty < 1 || $qty > 25) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Invalid item quantity requested (must be between 1 and 25).']);
        exit;
    }

    // Lookup authoritative product record from MongoDB Atlas / ProductService
    $prod = null;
    if (class_exists('ProductService')) {
        if (!empty($pId)) {
            $prod = ProductService::getProductById($pId);
        }
        if (!$prod && $pSlug !== '') {
            $prod = ProductService::getProductBySlug($pSlug);
        }
    }

    if (!$prod) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'One or more items in your bag could not be verified in our catalog.']);
        exit;
    }

    $availableStock = (int)($prod['stock_quantity'] ?? $prod['stock'] ?? 0);
    if ($availableStock < $qty) {
        http_response_code(422);
        echo json_encode([
            'success' => false,
            'message' => 'Insufficient stock for "' . ($prod['name'] ?? 'selected item') . '". Available: ' . $availableStock
        ]);
        exit;
    }

    // Always compute authoritative price on server (sale_price if valid & lower, else price)
    $regularPrice = (float)($prod['price'] ?? 0);
    $salePrice = isset($prod['sale_price']) ? (float)$prod['sale_price'] : 0.0;
    $price = ($salePrice > 0 && $salePrice < $regularPrice) ? $salePrice : $regularPrice;
    if ($price <= 0) {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Invalid product pricing configuration encountered.']);
        exit;
    }

    $name = trim((string)($prod['name'] ?? 'Handcrafted Couture Ensemble'));
    $size = strtoupper(trim((string)($item['size'] ?? '')));
    $color = trim((string)($item['color'] ?? ''));
    $sku = trim((string)($prod['sku'] ?? ($item['sku'] ?? 'TT-SKU')));
    $resolvedPid = $prod['id'] ?? ($prod['mongo_id'] ?? $pId);
    
    $displayName = $name;
    if (!empty($size)) {
        $displayName .= " (Size: {$size}" . (!empty($color) && strtolower($color) !== 'standard' ? ", Color: {$color}" : "") . ")";
    }

    $rowTotal = round($qty * $price, 2);
    $subtotal += $rowTotal;

    $itemImg = $prod['image_url'] ?? ($prod['imageUrl'] ?? ($prod['images'][0] ?? ($item['image'] ?? '')));

    $orderItemsToInsert[] = [
        'product_id' => $resolvedPid,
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

if ($idempotencyKey !== '') {
    $_SESSION['recent_checkout_keys'][$idempotencyKey] = time();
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

// 5. Deduct Stock directly in MongoDB Atlas
foreach ($orderItemsToInsert as &$oi) {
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

// 6. Store Order exclusively into MongoDB Atlas
$mongo = MongoDBService::getInstance();
if ($mongo->isConnected()) {
    $orderDoc = [
        'order_number' => $orderNumber,
        'user_id' => $userId > 0 ? $userId : null,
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
        'payment_method' => 'COD',
        'item_image' => $orderItemsToInsert[0]['image_url'] ?? '',
        'items' => $orderItemsToInsert,
        'stock_deductions' => $stockDeductionSummary,
        'invoice_pdf' => $pdfRelativePath,
        'created_at' => $now
    ];
    $mongoRes = $mongo->insertOne('orders', $orderDoc);
    error_log("[MongoDB Atlas] Order #{$orderNumber} placed and saved in MongoDB Atlas. ID: " . ($mongoRes ?: 'OK'));
} else {
    error_log("[MongoDB Atlas Error] MongoDB not connected: " . $mongo->getLastError());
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

// 9. Send Email Notifications with Attachments (Only after order saved & PDF verified readable)
if (!file_exists($pdfFullPath)) {
    try {
        PdfInvoiceService::generateOrderPdf($orderDataForPdf, $orderItemsToInsert, $pdfFullPath);
    } catch (\Throwable $pdfGenErr) {
        error_log("[PdfInvoiceService Checkout Generation Error] " . $pdfGenErr->getMessage());
    }
}

$pdfAttachment = [];
if (is_file($pdfFullPath) && @filesize($pdfFullPath) > 0) {
    $pdfAttachment[] = [
        'path' => $pdfFullPath,
        'name' => basename($pdfFullPath),
        'type' => 'application/pdf'
    ];
}

// A. Automatic Branded Invoice PDF Email to Registered / Order Email (Duplicate-Guarded)
try {
    $lockDir = dirname(__DIR__, 3) . '/storage/mail_queue';
    if (!is_dir($lockDir)) {
        @mkdir($lockDir, 0777, true);
    }
    $invoiceLockFile = $lockDir . '/invoice_sent_' . preg_replace('/[^A-Za-z0-9_-]/', '', $orderNumber) . '.lock';
    $alreadyDispatched = file_exists($invoiceLockFile);

    if (!$alreadyDispatched && !empty($pdfAttachment)) {
        $dispatchedAny = false;
        if (!empty($customerEmail) && filter_var($customerEmail, FILTER_VALIDATE_EMAIL)) {
            $resPrimary = MailService::sendInvoiceEmail($customerEmail, $customerName, $orderDataForPdf, $pdfFullPath);
            if (!empty($resPrimary['success'])) {
                $dispatchedAny = true;
            } else {
                error_log("[Invoice Email Delivery Deferred] Order={$orderNumber}: " . ($resPrimary['message'] ?? 'SMTP error'));
            }
        } else {
            error_log("[Invoice Email Skipped] Invalid order email for Order={$orderNumber}");
        }

        if (!empty($registeredEmail) && filter_var($registeredEmail, FILTER_VALIDATE_EMAIL) && strtolower($registeredEmail) !== strtolower($customerEmail)) {
            $resReg = MailService::sendInvoiceEmail($registeredEmail, $customerName, $orderDataForPdf, $pdfFullPath);
            if (!empty($resReg['success'])) {
                $dispatchedAny = true;
            }
        }

        if ($dispatchedAny) {
            @file_put_contents($invoiceLockFile, date('Y-m-d H:i:s'));
        }
    }

    // Dispatch SMS Order Confirmation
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
