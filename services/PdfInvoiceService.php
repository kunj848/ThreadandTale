<?php
// ==============================================================================
// Thread & Tale - Enterprise PDF & Invoice Generator
// Pure PHP Lightweight PDF Generator conforming to PDF-1.4 specifications
// Zero external composer/binary dependencies
// ==============================================================================

class PdfInvoiceService {

    /**
     * Generate pure PDF-1.4 binary file for an Order Invoice
     */
    public static function generateOrderPdf(array $order, array $items, string $outputPath): bool {
        $dir = dirname($outputPath);
        if (!is_dir($dir)) {
            mkdir($dir, 0777, true);
        }

        $orderNum = $order['order_number'] ?? 'ORD-0000';
        $buyerName = $order['customer_name'] ?? 'Valued Customer';
        $email = $order['customer_email'] ?? 'N/A';
        $phone = $order['customer_phone'] ?? 'N/A';
        $shippingAddr = $order['shipping_address'] ?? 'N/A';
        $permAddr = $order['permanent_address'] ?? $shippingAddr;
        $state = $order['state'] ?? 'N/A';
        $district = $order['district'] ?? ($order['city'] ?? 'N/A');
        $taluka = $order['taluka'] ?? 'N/A';
        $pincode = $order['postal_code'] ?? 'N/A';
        $date = $order['created_at'] ?? date('Y-m-d H:i:s');
        $totalAmount = number_format((float)($order['total_amount'] ?? 0), 2);
        $payMethod = strtoupper($order['payment_status'] ?? 'CASH ON DELIVERY');

        // Build clean formatted text stream
        $lines = [];
        $lines[] = "THREAD & TALE ATELIER - OFFICIAL TAX INVOICE";
        $lines[] = "================================================================================";
        $lines[] = "Invoice / Order No: {$orderNum}               Date: {$date}";
        $lines[] = "Payment Mode:       CASH ON DELIVERY (White-Glove Handover Verified)";
        $lines[] = "Status:             CONFIRMED - ORDER WITHIN 7 DAYS DISPATCH";
        $lines[] = "--------------------------------------------------------------------------------";
        $lines[] = "CUSTOMER / BUYER DETAILS:";
        $lines[] = "Full Name:          {$buyerName}";
        $lines[] = "Contact Phone:      {$phone}";
        $lines[] = "Email Address:      {$email}";
        $lines[] = "Shipping Address:   {$shippingAddr}";
        $lines[] = "Permanent Address:  {$permAddr}";
        $lines[] = "Location Hierarchy: {$taluka}, {$district}, {$state} - PIN: {$pincode}";
        $lines[] = "--------------------------------------------------------------------------------";
        $lines[] = sprintf("%-4s %-36s %-8s %-12s %-14s", "No.", "Product Name", "Qty", "Price (INR)", "Total (INR)");
        $lines[] = "--------------------------------------------------------------------------------";

        $idx = 1;
        $subtotal = 0;
        foreach ($items as $item) {
            $name = substr($item['name'] ?? ($item['product_name'] ?? 'Product'), 0, 34);
            $qty = (int)($item['quantity'] ?? 1);
            $price = (float)($item['price'] ?? ($item['unit_price'] ?? 0));
            $rowTotal = $qty * $price;
            $subtotal += $rowTotal;

            $lines[] = sprintf("%-4d %-36s %-8d %-12.2f %-14.2f", $idx++, $name, $qty, $price, $rowTotal);
        }

        $lines[] = "--------------------------------------------------------------------------------";
        $lines[] = sprintf("%-62s %-14.2f", "Subtotal:", $subtotal);
        $lines[] = sprintf("%-62s %-14s", "White-Glove Shipping & Handling:", "FREE / 0.00");
        $lines[] = "================================================================================";
        $lines[] = sprintf("%-62s INR %-14s", "GRAND TOTAL (INCL. ALL TAXES):", $totalAmount);
        $lines[] = "================================================================================";
        $lines[] = "";
        $lines[] = "DELIVERY NOTICE:";
        $lines[] = "Your bespoke attire order will arrive within 7 days.";
        $lines[] = "Please keep exact cash ready for the White-Glove concierge delivery.";
        $lines[] = "";
        $lines[] = "Certified Authentic - Handcrafted in Pure Festive & Haute Couture Fabrics.";
        $lines[] = "Thank you for shopping with Thread & Tale. Fashion Stories For Every You.";

        // Construct standard PDF 1.4 stream
        $content = "BT\n/F1 10 Tf\n40 760 Td\n14 TL\n";
        foreach ($lines as $line) {
            // Escape special chars for PDF string literal
            $escaped = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
            $content .= "({$escaped}) '\n";
        }
        $content .= "ET\n";

        $pdf = self::assemblePdfDocument($content);
        return file_put_contents($outputPath, $pdf) !== false;
    }

    /**
     * Assemble low-level valid PDF document
     */
    private static function assemblePdfDocument(string $streamContent): string {
        $objects = [];
        $streamLen = strlen($streamContent);

        // Object 1: Catalog
        $objects[1] = "<< /Type /Catalog /Pages 2 0 R >>";
        // Object 2: Pages
        $objects[2] = "<< /Type /Pages /Kids [3 0 R] /Count 1 >>";
        // Object 3: Page
        $objects[3] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>";
        // Object 4: Contents Stream
        $objects[4] = "<< /Length {$streamLen} >>\nstream\n{$streamContent}endstream";
        // Object 5: Standard Built-in Monospace Courier Font
        $objects[5] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        $currentOffset = strlen($pdf);

        for ($i = 1; $i <= 5; $i++) {
            $offsets[$i] = $currentOffset;
            $objStr = "{$i} 0 obj\n" . $objects[$i] . "\nendobj\n";
            $pdf .= $objStr;
            $currentOffset += strlen($objStr);
        }

        // Cross Reference Table
        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 6\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= 5; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size 6 /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";
        return $pdf;
    }
}
?>
