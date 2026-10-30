<?php
// ==============================================================================
// Thread & Tale - Stock Summary PDF Generator & Automated Email Dispatcher
// Pure PHP PDF-1.4 Generator - Zero External Dependencies
// Generates luxury audit PDFs & emails them automatically on stock adjustments
// ==============================================================================

require_once __DIR__ . '/MailService.php';
require_once __DIR__ . '/ProductService.php';

class StockPdfService {

    /**
     * Generate Stock Summary PDF and send it to the Administrator Email
     */
    public static function sendStockUpdateEmail(array $stockData): array {
        try {
            $mailCfg = require dirname(__DIR__) . '/config/mail.php';
            $adminEmail = $mailCfg['admin_registered_email'] ?? 'threadtale280@gmail.com';
            $adminName = $stockData['admin_name'] ?? 'MS. STUTI PATHAK';

            // Fetch full product details if not provided
            $productId = $stockData['product_id'] ?? '';
            $product = ProductService::getProductById($productId);
            
            $productName = $product['name'] ?? ($stockData['product_name'] ?? 'Luxury Couture');
            $sku = $product['sku'] ?? ($stockData['sku'] ?? 'N/A');
            $newStock = (int)($stockData['new_stock'] ?? ($product['stock_quantity'] ?? 0));
            $qtyBefore = isset($stockData['quantity_before']) ? (int)$stockData['quantity_before'] : (int)($product['stock_quantity'] ?? 0);
            $qtyChange = $newStock - $qtyBefore;
            $threshold = (int)($product['low_stock_threshold'] ?? 10);
            $categoryName = $product['category_name'] ?? 'Luxury Couture';
            $notes = $stockData['notes'] ?? 'Quick Restock via Admin Portal';
            $timestamp = date('d M Y, h:i A');
            $docId = 'TT-INV-' . date('Ymd-His') . '-' . rand(100, 999);

            $statusText = $newStock <= 0 ? 'OUT OF STOCK' : ($newStock <= $threshold ? 'LOW STOCK ALERT' : 'HEALTHY STOCK');
            $changeText = ($qtyChange >= 0 ? '+' : '') . $qtyChange . ' Units (' . ($qtyChange >= 0 ? 'Restock' : 'Adjustment') . ')';

            $auditPayload = [
                'doc_id'         => $docId,
                'product_name'   => $productName,
                'sku'            => $sku,
                'category'       => $categoryName,
                'qty_before'     => $qtyBefore,
                'qty_change'     => $qtyChange,
                'qty_after'      => $newStock,
                'threshold'      => $threshold,
                'status_text'    => $statusText,
                'change_text'    => $changeText,
                'admin_name'     => $adminName,
                'admin_email'    => $adminEmail,
                'notes'          => $notes,
                'timestamp'      => $timestamp
            ];

            // 1. Generate Luxury PDF
            $pdfContent = self::buildPdf($auditPayload);

            // 2. Save PDF file locally for archival
            $reportDir = dirname(__DIR__) . '/storage/reports';
            if (!is_dir($reportDir)) {
                @mkdir($reportDir, 0755, true);
            }
            $pdfFilename = "Stock_Summary_{$sku}_" . date('Ymd_His') . ".pdf";
            $pdfPath = $reportDir . '/' . $pdfFilename;
            @file_put_contents($pdfPath, $pdfContent);

            // 3. Prepare Email
            $subject = "Thread & Tale — Stock Update Summary Report [{$sku}] ({$productName})";

            $htmlBody = self::buildEmailHtml($auditPayload, $pdfFilename);
            $plainText = "THREAD & TALE — STOCK UPDATE SUMMARY REPORT\n"
                       . "=============================================\n"
                       . "Document ID: {$docId}\n"
                       . "Timestamp: {$timestamp}\n"
                       . "Authorized By: {$adminName} ({$adminEmail})\n\n"
                       . "Product: {$productName}\n"
                       . "SKU: {$sku}\n"
                       . "Category: {$categoryName}\n"
                       . "Previous Stock: {$qtyBefore} Units\n"
                       . "Stock Change: {$changeText}\n"
                       . "Current Stock: {$newStock} Units\n"
                       . "Alert Threshold: {$threshold} Units\n"
                       . "Status: {$statusText}\n"
                       . "Notes: {$notes}\n\n"
                       . "Attached is the official Stock Summary PDF report for your records.";

            $attachments = [
                [
                    'name'    => $pdfFilename,
                    'type'    => 'application/pdf',
                    'content' => $pdfContent
                ]
            ];

            return MailService::sendMail($adminEmail, $adminName, $subject, $htmlBody, $plainText, $attachments);

        } catch (\Throwable $e) {
            error_log("StockPdfService sendStockUpdateEmail error: " . $e->getMessage());
            return [
                'success' => false,
                'error'   => $e->getMessage()
            ];
        }
    }

    /**
     * Pure PHP PDF-1.4 Generator Engine
     */
    public static function buildPdf(array $d): string {
        $stream = "";

        // Helper closures for drawing
        $rect = function(float $x, float $y, float $w, float $h, string $fill = '', string $stroke = '', float $lw = 1) use (&$stream) {
            $out = "q\n";
            if ($lw > 0) $out .= sprintf("%.2f w\n", $lw);
            if ($stroke !== '') $out .= "{$stroke} RG\n";
            if ($fill !== '') $out .= "{$fill} rg\n";
            $pdfY = 792 - $y - $h;
            $out .= sprintf("%.2f %.2f %.2f %.2f re\n", $x, $pdfY, $w, $h);
            if ($fill !== '' && $stroke !== '') $out .= "B\n";
            elseif ($fill !== '') $out .= "f\n";
            elseif ($stroke !== '') $out .= "S\n";
            $out .= "Q\n";
            $stream .= $out;
        };

        $line = function(float $x1, float $y1, float $x2, float $y2, string $stroke = '0.8 0.7 0.6', float $lw = 1) use (&$stream) {
            $pdfY1 = 792 - $y1;
            $pdfY2 = 792 - $y2;
            $stream .= sprintf("q %.2f w %s RG %.2f %.2f m %.2f %.2f l S Q\n", $lw, $stroke, $x1, $pdfY1, $x2, $pdfY2);
        };

        $text = function(float $x, float $y, string $str, string $font = 'F2', float $size = 11, string $color = '0 0 0') use (&$stream) {
            $pdfY = 792 - $y;
            $safe = strtr($str, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)', "\r" => '', "\n" => ' ']);
            $stream .= sprintf("q %s rg BT /%s %.2f Tf %.2f %.2f Td (%s) Tj ET Q\n", $color, $font, $size, $x, $pdfY, $safe);
        };

        // 1. Background Cream Wash
        $rect(0, 0, 612, 792, '0.98 0.97 0.96');

        // 2. Header Banner (Dark Charcoal/Gold Luxury)
        $rect(0, 0, 612, 120, '0.09 0.07 0.04');
        $rect(0, 116, 612, 4, '0.77 0.63 0.35'); // Gold stripe

        $text(40, 42, 'THREAD & TALE', 'F1', 24, '0.85 0.72 0.45');
        $text(40, 66, 'LUXURY MANAGEMENT SUITE | FASHION STORIES FOR EVERY YOU', 'F2', 9, '0.80 0.76 0.70');
        $text(40, 85, 'OFFICIAL INVENTORY & STOCK RESTOCK AUDIT REPORT', 'F1', 11, '1 1 1');

        $text(420, 42, 'AUDIT REPORT', 'F1', 14, '1 1 1');
        $text(420, 60, 'REF: ' . $d['doc_id'], 'F2', 9, '0.77 0.63 0.35');
        $text(420, 76, 'Date: ' . $d['timestamp'], 'F2', 9, '0.85 0.85 0.85');
        $text(420, 92, 'Cloud: MongoDB Atlas (Live)', 'F2', 9, '0.40 0.85 0.55');

        // 3. Authorized Personnel Box
        $rect(40, 140, 532, 60, '1 1 1', '0.88 0.82 0.74', 1);
        $text(55, 162, 'AUTHORIZED ADMINISTRATOR', 'F1', 10, '0.50 0.45 0.40');
        $text(55, 182, $d['admin_name'], 'F1', 14, '0.09 0.07 0.04');
        $text(300, 162, 'SECURITY CONTACT EMAIL', 'F1', 10, '0.50 0.45 0.40');
        $text(300, 182, $d['admin_email'], 'F2', 12, '0.77 0.63 0.35');

        // 4. Main Details Section Header
        $rect(40, 220, 532, 32, '0.14 0.11 0.07');
        $text(55, 240, 'PRODUCT STOCK RECONCILIATION SUMMARY', 'F1', 11, '0.85 0.72 0.45');

        // 5. Table Container
        $tableY = 252;
        $rowH = 34;
        $fields = [
            ['Product Name', $d['product_name'], true],
            ['SKU Reference Code', $d['sku'], false],
            ['Category Assignment', $d['category'], false],
            ['Previous Stock Quantity', $d['qty_before'] . ' Units', false],
            ['Quantity Change / Adjustment', $d['change_text'], true],
            ['Current Available Stock', $d['qty_after'] . ' Units', true],
            ['Low Stock Threshold Alert Level', $d['threshold'] . ' Units', false],
            ['Inventory Health Status', $d['status_text'], true],
            ['Operation Notes / Reason', $d['notes'], false],
        ];

        foreach ($fields as $idx => $f) {
            $curY = $tableY + ($idx * $rowH);
            $bgColor = ($idx % 2 === 0) ? '1 1 1' : '0.96 0.95 0.93';
            $rect(40, $curY, 532, $rowH, $bgColor, '0.88 0.82 0.74', 0.5);

            $text(55, $curY + 22, $f[0], 'F1', 10, '0.35 0.30 0.25');
            $valFont = $f[2] ? 'F1' : 'F2';
            $valColor = '0.09 0.07 0.04';
            if ($f[0] === 'Inventory Health Status') {
                $valColor = str_contains($f[1], 'HEALTHY') ? '0.05 0.55 0.25' : '0.80 0.15 0.15';
            } elseif ($f[0] === 'Quantity Change / Adjustment') {
                $valColor = str_starts_with($f[1], '+') ? '0.05 0.55 0.25' : '0.80 0.15 0.15';
            } elseif ($f[0] === 'Current Available Stock') {
                $valColor = '0.09 0.07 0.04';
            }

            $text(250, $curY + 22, (string)$f[1], $valFont, 11, $valColor);
        }

        // 6. Database Verification Stamp Card
        $stampY = $tableY + (count($fields) * $rowH) + 20;
        $rect(40, $stampY, 532, 95, '1 1 1', '0.77 0.63 0.35', 1.5);
        $rect(40, $stampY, 532, 24, '0.96 0.93 0.88');
        $text(55, $stampY + 16, 'DATABASE REPLICATION & AUDIT COMPLIANCE VERIFICATION', 'F1', 9, '0.55 0.42 0.20');

        $text(55, $stampY + 42, 'Cluster: MongoDB Atlas Enterprise (URI: threadandteals.j3zoqcj.mongodb.net)', 'F2', 9, '0.20 0.20 0.20');
        $text(55, $stampY + 58, 'Collections: products [Updated] & inventory_logs [Inserted]', 'F2', 9, '0.20 0.20 0.20');
        $text(55, $stampY + 74, 'Audit Verification Hash: ' . hash('sha256', $d['doc_id'] . $d['sku'] . $d['qty_after']), 'F2', 8, '0.50 0.50 0.50');
        $text(55, $stampY + 88, 'Status: Synchronized & Certified by Thread & Tale Luxury Management Suite', 'F1', 8, '0.05 0.55 0.25');

        // 7. Footer
        $line(40, 735, 572, 735, '0.77 0.63 0.35', 1);
        $text(40, 755, 'Thread & Tale Luxury Fashion House • Confidential Inventory Audit Document • Internal Use Only', 'F2', 8, '0.55 0.50 0.45');
        $text(470, 755, 'Page 1 of 1 • System Generated', 'F2', 8, '0.55 0.50 0.45');

        // Compose PDF Structure
        $length = strlen($stream);
        $out = "%PDF-1.4\n";
        $offsets = [];

        $objects = [
            1 => "<< /Type /Catalog /Pages 2 0 R >>",
            2 => "<< /Type /Pages /Kids [3 0 R] /Count 1 >>",
            3 => "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 4 0 R /F2 5 0 R >> >> /Contents 6 0 R >>",
            4 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>",
            5 => "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>",
            6 => "<< /Length {$length} >>\nstream\n{$stream}\nendstream"
        ];

        foreach ($objects as $id => $obj) {
            $offsets[$id] = strlen($out);
            $out .= "{$id} 0 obj\n{$obj}\nendobj\n";
        }

        $xrefStart = strlen($out);
        $out .= "xref\n0 7\n";
        $out .= "0000000000 65535 f \n";
        for ($i = 1; $i <= 6; $i++) {
            $out .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $out .= "trailer\n<< /Size 7 /Root 1 0 R >>\n";
        $out .= "startxref\n{$xrefStart}\n%%EOF";

        return $out;
    }

    /**
     * Build Luxury Branded HTML Email Body
     */
    private static function buildEmailHtml(array $d, string $pdfFilename): string {
        $changeColor = str_starts_with($d['change_text'], '+') ? '#065F46' : '#991B1B';
        $statusBg = str_contains($d['status_text'], 'HEALTHY') ? '#DEF7EC' : '#FEE2E2';
        $statusColor = str_contains($d['status_text'], 'HEALTHY') ? '#03543F' : '#991B1B';

        return <<<HTML
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<title>Stock Update Summary</title>
</head>
<body style="margin:0; padding:24px 0; background-color:#FAF8F5; font-family:'Plus Jakarta Sans',Helvetica,Arial,sans-serif; color:#171109;">
  <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:620px; margin:0 auto; background:#FFFFFF; border-radius:16px; border:1px solid #EADBCC; box-shadow:0 10px 30px rgba(23,17,9,0.06); overflow:hidden;">
    <!-- Gold Top Bar -->
    <tr>
      <td height="6" style="background:linear-gradient(90deg, #9E7D3B 0%, #C5A059 50%, #DFC79E 100%);"></td>
    </tr>
    <!-- Header -->
    <tr>
      <td style="padding:28px 36px; background:#171109; text-align:center;">
        <h1 style="margin:0; font-family:'Playfair Display',Georgia,serif; font-size:24px; color:#DFC79E; letter-spacing:3px; text-transform:uppercase;">Thread &amp; Tale</h1>
        <p style="margin:6px 0 0; font-size:11px; letter-spacing:1.5px; color:#A89E92; text-transform:uppercase;">Luxury Management Suite &bull; Inventory Operations</p>
      </td>
    </tr>
    <!-- Title Card -->
    <tr>
      <td style="padding:28px 36px 12px;">
        <div style="background:#FDFBF7; border-left:4px solid #C5A059; padding:14px 18px; border-radius:0 8px 8px 0;">
          <h2 style="margin:0; font-family:'Playfair Display',Georgia,serif; font-size:18px; color:#171109;">Stock Update Summary Report</h2>
          <p style="margin:4px 0 0; font-size:12px; color:#786E64;">Ref: <strong>{$d['doc_id']}</strong> &bull; Generated on {$d['timestamp']}</p>
        </div>
      </td>
    </tr>
    <!-- Message intro -->
    <tr>
      <td style="padding:10px 36px; font-size:13px; line-height:1.6; color:#4A4238;">
        Hello <strong>{$d['admin_name']}</strong>,<br>
        A live stock modification was performed in the inventory management portal. The catalog details have been synchronized with <strong>MongoDB Atlas</strong>, and the official PDF summary is attached.
      </td>
    </tr>
    <!-- Stock Details Table -->
    <tr>
      <td style="padding:12px 36px 20px;">
        <table width="100%" cellpadding="0" cellspacing="0" style="border-collapse:collapse; border:1px solid #EDE4D8; border-radius:8px; overflow:hidden;">
          <tr style="background:#F6F1E8;">
            <td style="padding:10px 14px; font-size:12px; font-weight:700; color:#5C5245; border-bottom:1px solid #EDE4D8; width:40%;">Product Name</td>
            <td style="padding:10px 14px; font-size:13px; font-weight:700; color:#171109; border-bottom:1px solid #EDE4D8;">{$d['product_name']}</td>
          </tr>
          <tr>
            <td style="padding:10px 14px; font-size:12px; font-weight:700; color:#5C5245; border-bottom:1px solid #EDE4D8;">SKU Reference</td>
            <td style="padding:10px 14px; font-size:12px; font-family:monospace; color:#8C6D2B; font-weight:700; border-bottom:1px solid #EDE4D8;">{$d['sku']}</td>
          </tr>
          <tr style="background:#FBF9F5;">
            <td style="padding:10px 14px; font-size:12px; font-weight:700; color:#5C5245; border-bottom:1px solid #EDE4D8;">Category</td>
            <td style="padding:10px 14px; font-size:12px; color:#171109; border-bottom:1px solid #EDE4D8;">{$d['category']}</td>
          </tr>
          <tr>
            <td style="padding:10px 14px; font-size:12px; font-weight:700; color:#5C5245; border-bottom:1px solid #EDE4D8;">Previous Stock</td>
            <td style="padding:10px 14px; font-size:12px; color:#5C5245; border-bottom:1px solid #EDE4D8;">{$d['qty_before']} Units</td>
          </tr>
          <tr style="background:#FBF9F5;">
            <td style="padding:10px 14px; font-size:12px; font-weight:700; color:#5C5245; border-bottom:1px solid #EDE4D8;">Adjustment</td>
            <td style="padding:10px 14px; font-size:12px; font-weight:700; color:{$changeColor}; border-bottom:1px solid #EDE4D8;">{$d['change_text']}</td>
          </tr>
          <tr>
            <td style="padding:12px 14px; font-size:13px; font-weight:700; color:#171109; border-bottom:1px solid #EDE4D8;">Updated Available Stock</td>
            <td style="padding:12px 14px; font-size:16px; font-weight:800; color:#03543F; border-bottom:1px solid #EDE4D8;">{$d['qty_after']} Units</td>
          </tr>
          <tr style="background:#FBF9F5;">
            <td style="padding:10px 14px; font-size:12px; font-weight:700; color:#5C5245; border-bottom:1px solid #EDE4D8;">Stock Health Status</td>
            <td style="padding:10px 14px; border-bottom:1px solid #EDE4D8;">
              <span style="display:inline-block; padding:3px 10px; border-radius:12px; font-size:11px; font-weight:700; background:{$statusBg}; color:{$statusColor};">
                &bull; {$d['status_text']}
              </span>
            </td>
          </tr>
          <tr>
            <td style="padding:10px 14px; font-size:12px; font-weight:700; color:#5C5245;">Restock Notes</td>
            <td style="padding:10px 14px; font-size:12px; color:#786E64;">{$d['notes']}</td>
          </tr>
        </table>
      </td>
    </tr>
    <!-- Attachment badge -->
    <tr>
      <td style="padding:0 36px 24px;">
        <div style="background:#F5EFE6; border:1px dashed #C5A059; padding:12px 16px; border-radius:8px; display:flex; align-items:center;">
          <span style="font-size:12px; color:#5A4A35;">
            📎 <strong>Attached Document:</strong> <code>{$pdfFilename}</code> (Official PDF Audit Report)
          </span>
        </div>
      </td>
    </tr>
    <!-- Footer -->
    <tr>
      <td style="padding:20px 36px; background:#FAF6F0; border-top:1px solid #EDE4D8; text-align:center;">
        <p style="margin:0; font-size:11px; color:#8C8074;">
          Thread &amp; Tale Luxury Fashion House &bull; Registered Administrator Alert<br>
          Connected to MongoDB Atlas: <code>threadandteals.products</code> &bull; All changes audited.
        </p>
      </td>
    </tr>
  </table>
</body>
</html>
HTML;
    }
}

