<?php
// ==============================================================================
// Thread & Tale - Enterprise Automated Notification Service
// Sends instant alerts to Administrator registered email:
// 1. New Order Placed Alert
// 2. Low Stock Warning Alert
// 3. Out of Stock Critical Alert
// 4. Return Request Alert
// 5. Daily Summary Digest
// ==============================================================================

require_once __DIR__ . '/MailService.php';
require_once dirname(__DIR__) . '/config/app.php';

class NotificationAlertService {

    private static function getAdminEmail(): string {
        return env('ADMIN_ALERT_EMAIL', env('MAIL_TO_ADDRESS', 'admin@threadandtale.com'));
    }

    /**
     * 1. Auto-trigger on New Order
     */
    public static function triggerNewOrderAlert(array $orderData): array {
        $adminEmail = self::getAdminEmail();
        $orderNumber = $orderData['order_number'] ?? ($orderData['id'] ?? 'ORD-' . time());
        $customerName = $orderData['customer_name'] ?? ($orderData['shipping_name'] ?? 'Guest Client');
        $totalAmount = number_format((float)($orderData['total_amount'] ?? 0), 2);
        $itemCount = count($orderData['items'] ?? []);

        $subject = "👑 [Thread & Tale] New Order Received: #{$orderNumber} (₹ {$totalAmount})";

        $html = "
        <div style='background:#120D18; color:#FFFFFF; font-family:sans-serif; padding:30px; border-radius:18px; max-width:600px; margin:auto; border:1.5px solid #E5B869;'>
            <div style='text-align:center; margin-bottom:20px;'>
                <h1 style='color:#E5B869; margin:0; font-size:24px; letter-spacing:2px;'>THREAD &amp; TALE</h1>
                <p style='color:#A89C90; margin:5px 0 0; font-size:12px; letter-spacing:1px;'>EXECUTIVE NOTIFICATION ALERT</p>
            </div>
            <div style='background:rgba(255,255,255,0.05); padding:20px; border-radius:12px; border:1px solid rgba(229,184,105,0.3);'>
                <h2 style='color:#34D399; margin-top:0;'>✨ New Order Confirmed</h2>
                <p style='margin:8px 0; color:#E2D9CE;'><strong>Order ID:</strong> #{$orderNumber}</p>
                <p style='margin:8px 0; color:#E2D9CE;'><strong>Customer:</strong> {$customerName}</p>
                <p style='margin:8px 0; color:#E2D9CE;'><strong>Items Ordered:</strong> {$itemCount}</p>
                <p style='margin:8px 0; font-size:18px; color:#FDE68A;'><strong>Total Revenue:</strong> ₹ {$totalAmount}</p>
                <p style='margin:8px 0; color:#A89C90; font-size:13px;'>Time: " . date('d M Y, h:i A') . "</p>
            </div>
            <div style='text-align:center; margin-top:25px;'>
                <a href='" . base_url('admin/orders.php') . "' style='background:linear-gradient(135deg, #FDE68A 0%, #E5B869 100%); color:#120D18; padding:12px 28px; border-radius:50px; text-decoration:none; font-weight:bold; display:inline-block;'>View Order in Admin Panel &rarr;</a>
            </div>
        </div>";

        $plain = "New Order Received: #{$orderNumber}\nCustomer: {$customerName}\nTotal Amount: ₹ {$totalAmount}\nManage at: " . base_url('admin/orders.php');

        return MailService::sendMail($adminEmail, 'Thread & Tale Administrator', $subject, $html, $plain);
    }

    /**
     * 2. Auto-trigger on Low Stock
     */
    public static function triggerLowStockAlert(array $productData): array {
        $adminEmail = self::getAdminEmail();
        $name = $productData['name'] ?? 'Product';
        $sku = $productData['sku'] ?? 'N/A';
        $stock = (int)($productData['stock_quantity'] ?? 0);
        $threshold = (int)($productData['low_stock_threshold'] ?? 10);

        $isOutOfStock = ($stock <= 0);
        $statusText = $isOutOfStock ? "CRITICAL: OUT OF STOCK" : "LOW STOCK WARNING";
        $badgeColor = $isOutOfStock ? "#EF4444" : "#F59E0B";

        $subject = "⚠️ [Thread & Tale Inventory] {$statusText}: {$name} ({$stock} Left)";

        $html = "
        <div style='background:#120D18; color:#FFFFFF; font-family:sans-serif; padding:30px; border-radius:18px; max-width:600px; margin:auto; border:1.5px solid {$badgeColor};'>
            <div style='text-align:center; margin-bottom:20px;'>
                <h1 style='color:#E5B869; margin:0; font-size:24px; letter-spacing:2px;'>THREAD &amp; TALE</h1>
                <p style='color:#A89C90; margin:5px 0 0; font-size:12px;'>INVENTORY INTELLIGENCE ALERT</p>
            </div>
            <div style='background:rgba(255,255,255,0.05); padding:20px; border-radius:12px; border:1px solid rgba(255,255,255,0.1);'>
                <span style='background:{$badgeColor}; color:#120D18; padding:4px 12px; border-radius:50px; font-size:12px; font-weight:bold;'>{$statusText}</span>
                <h2 style='color:#FFFFFF; margin:15px 0 8px 0;'>{$name}</h2>
                <p style='margin:6px 0; color:#E2D9CE;'><strong>SKU:</strong> {$sku}</p>
                <p style='margin:6px 0; font-size:18px; color:{$badgeColor};'><strong>Available Stock:</strong> {$stock} Units</p>
                <p style='margin:6px 0; color:#A89C90; font-size:13px;'>Threshold: {$threshold} units | Action: Restock immediately to prevent lost sales</p>
            </div>
            <div style='text-align:center; margin-top:25px;'>
                <a href='" . base_url('admin/inventory.php') . "' style='background:linear-gradient(135deg, #FDE68A 0%, #E5B869 100%); color:#120D18; padding:12px 28px; border-radius:50px; text-decoration:none; font-weight:bold; display:inline-block;'>Manage Stock in Inventory &rarr;</a>
            </div>
        </div>";

        $plain = "{$statusText}: {$name} (SKU: {$sku})\nCurrent Stock: {$stock} units (Threshold: {$threshold})\nUpdate stock at: " . base_url('admin/inventory.php');

        return MailService::sendMail($adminEmail, 'Thread & Tale Administrator', $subject, $html, $plain);
    }
}

