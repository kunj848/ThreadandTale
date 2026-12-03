<?php
// ==============================================================================
// Thread & Tale - Luxury Boutique PDF-1.4 Invoice Generator
// Pure PHP Multi-Page A4 Generator with Editorial Typography, RGB Palette,
// BILL TO Only Customer Card, 9-Column Product Table & Embedded Thumbnails
// ==============================================================================

class PdfInvoiceService {

    private const PAGE_W = 595.0;
    private const PAGE_H = 842.0;
    private const MARGIN_L = 40.0;
    private const MARGIN_R = 555.0;
    private const CONTENT_W = 515.0;

    private static function esc(string $text): string {
        $text = str_replace(
            ['₹', '–', '—', '•', '’', '‘', '“', '”', "\r", "\n", "\t"],
            ['INR ', '-', '-', '-', "'", "'", '"', '"', ' ', ' ', ' '],
            $text
        );
        $text = preg_replace('/[^\x20-\x7E]/', '', $text) ?? '';
        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $text);
    }

    private static function drawText(float $x, float $y, string $text, string $font = 'F1', float $size = 9.0, string $rgb = '0.188 0.145 0.122'): string {
        $e = self::esc($text);
        return "BT\n{$rgb} rg\n/{$font} {$size} Tf\n{$x} {$y} Td\n({$e}) Tj\nET\n";
    }

    private static function approxWidth(string $text, float $size, string $font = 'F1'): float {
        $text = self::esc($text);
        $factor = ($font === 'F2' || $font === 'F3') ? 0.54 : 0.49;
        $w = 0.0;
        $len = strlen($text);
        for ($i = 0; $i < $len; $i++) {
            $ch = $text[$i];
            if ($ch === ' ' || $ch === '.' || $ch === ',' || $ch === ':' || $ch === 'i' || $ch === 'l' || $ch === 'I') {
                $w += $size * 0.28;
            } elseif ($ch === 'W' || $ch === 'M' || $ch === 'm' || $ch === 'w') {
                $w += $size * 0.72;
            } elseif (ctype_upper($ch)) {
                $w += $size * 0.62;
            } else {
                $w += $size * $factor;
            }
        }
        return $w;
    }

    private static function drawRightText(float $rightX, float $y, string $text, string $font = 'F1', float $size = 9.0, string $rgb = '0.188 0.145 0.122'): string {
        $w = self::approxWidth($text, $size, $font);
        return self::drawText(max(self::MARGIN_L, $rightX - $w), $y, $text, $font, $size, $rgb);
    }

    private static function wrapLines(string $text, int $maxChars): array {
        $clean = trim((string)preg_replace('/\s+/', ' ', str_replace(["\r", "\n"], ' ', $text)));
        if ($clean === '') {
            return [];
        }
        return explode("\n", wordwrap($clean, $maxChars, "\n", true));
    }

    private static function drawRectFill(float $x, float $y, float $w, float $h, string $rgb): string {
        return "{$rgb} rg\n{$x} {$y} {$w} {$h} re f\n";
    }

    private static function drawRectStroke(float $x, float $y, float $w, float $h, string $rgb, float $lineW = 0.6): string {
        return "{$lineW} w\n{$rgb} RG\n{$x} {$y} {$w} {$h} re S\n";
    }

    private static function drawHLine(float $x1, float $x2, float $y, string $rgb, float $lineW = 0.6): string {
        return "{$lineW} w\n{$rgb} RG\n{$x1} {$y} m {$x2} {$y} l S\n";
    }

    private static function loadJpegForPdf(string $imageRef, int $targetSize = 72): ?array {
        $imageRef = trim($imageRef);
        if ($imageRef === '' || !function_exists('imagecreatefromstring') || !function_exists('imagejpeg')) {
            return null;
        }

        $rawBytes = null;
        $rootDir = dirname(__DIR__);

        if (preg_match('#^https?://(?:localhost|127\.0\.0\.1)(?::\d+)?/s_website/(.+)$#i', $imageRef, $m)) {
            $rel = ltrim(str_replace('\\', '/', $m[1]), '/');
            $candidate = $rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
            if (is_file($candidate)) {
                $rawBytes = @file_get_contents($candidate);
            }
        }

        if (empty($rawBytes) && preg_match('#^https?://#i', $imageRef)) {
            $ctx = stream_context_create(['http' => ['timeout' => 2], 'https' => ['timeout' => 2]]);
            $rawBytes = @file_get_contents($imageRef, false, $ctx);
        } elseif (empty($rawBytes)) {
            $rel = ltrim(str_replace('\\', '/', $imageRef), '/');
            $rel = preg_replace('#^s_website/#i', '', $rel);
            $candidate = $rootDir . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
            if (is_file($candidate)) {
                $rawBytes = @file_get_contents($candidate);
            }
        }

        if (empty($rawBytes)) {
            return null;
        }

        $src = @imagecreatefromstring($rawBytes);
        if (!$src) {
            return null;
        }

        $w = imagesx($src);
        $h = imagesy($src);
        $dst = imagecreatetruecolor($targetSize, $targetSize);
        $white = imagecolorallocate($dst, 255, 255, 255);
        imagefill($dst, 0, 0, $white);
        imagecopyresampled($dst, $src, 0, 0, 0, 0, $targetSize, $targetSize, $w, $h);

        ob_start();
        imagejpeg($dst, null, 88);
        $jpegData = ob_get_clean();

        imagedestroy($src);
        imagedestroy($dst);

        if (empty($jpegData)) {
            return null;
        }

        return [
            'width' => $targetSize,
            'height' => $targetSize,
            'data' => $jpegData
        ];
    }

    private static function fmtInr(float $amt): string {
        return 'INR ' . number_format($amt, 2);
    }

    private static function drawPageHeader(array $meta, bool $isFirstPage, ?string $logoImName): array {
        $espresso = '0.188 0.145 0.122'; // #30251F
        $taupe = '0.455 0.416 0.376';    // #746A60
        $gold = '0.722 0.584 0.353';     // #B8955A
        $lightGold = '0.839 0.718 0.478';// #D6B77A

        $s = '';
        $s .= self::drawRectFill(0, 838, self::PAGE_W, 4, $lightGold);

        if (!$isFirstPage) {
            $s .= self::drawText(self::MARGIN_L, 806, 'THREAD & TALE', 'F3', 13, $espresso);
            $s .= self::drawText(self::MARGIN_L, 793, 'Crafted for Your Style', 'F4', 8.5, $gold);
            $s .= self::drawRightText(self::MARGIN_R, 806, 'INVOICE ' . $meta['invoice_number'] . ' (Continued)', 'F2', 9.5, $espresso);
            $s .= self::drawRightText(self::MARGIN_R, 793, 'Order ID: ' . $meta['order_number'], 'F1', 8.5, $taupe);
            $s .= self::drawHLine(self::MARGIN_L, self::MARGIN_R, 780, $lightGold, 0.75);
            return ['stream' => $s, 'y' => 760.0];
        }

        $textX = self::MARGIN_L;
        if ($logoImName !== null) {
            $s .= "q\n36 0 0 36 " . self::MARGIN_L . " 776 cm\n/{$logoImName} Do\nQ\n";
            $s .= self::drawRectStroke(self::MARGIN_L, 776, 36, 36, $lightGold, 0.75);
            $textX = self::MARGIN_L + 46;
        }
        $s .= self::drawText($textX, 799, 'THREAD & TALE', 'F3', 19, $espresso);
        $s .= self::drawText($textX, 783, 'Crafted for Your Style', 'F4', 9.5, $gold);

        $s .= self::drawRightText(self::MARGIN_R, 801, 'INVOICE', 'F3', 21, $espresso);
        $s .= self::drawRightText(self::MARGIN_R, 786, 'Invoice Number: ' . $meta['invoice_number'], 'F2', 8.5, $espresso);
        $s .= self::drawRightText(self::MARGIN_R, 774, 'Invoice Date: ' . $meta['invoice_date'], 'F1', 8.5, $taupe);
        $s .= self::drawRightText(self::MARGIN_R, 762, 'Order ID: ' . $meta['order_number'], 'F1', 8.5, $taupe);

        $s .= self::drawHLine(self::MARGIN_L, self::MARGIN_R, 748, $lightGold, 0.85);
        return ['stream' => $s, 'y' => 732.0];
    }

    private static function drawProductTableHeader(float $y): array {
        $ivory = '0.973 0.961 0.937';     // #F8F5EF
        $taupe = '0.455 0.416 0.376';     // #746A60
        $lightGold = '0.839 0.718 0.478'; // #D6B77A

        $s = '';
        $s .= self::drawRectFill(self::MARGIN_L, $y - 18, self::CONTENT_W, 22, $ivory);
        $s .= self::drawHLine(self::MARGIN_L, self::MARGIN_R, $y + 4, $lightGold, 0.6);
        $s .= self::drawHLine(self::MARGIN_L, self::MARGIN_R, $y - 18, $lightGold, 0.8);

        $ty = $y - 10;
        $s .= self::drawText(46, $ty, 'SR.', 'F2', 7.2, $taupe);
        $s .= self::drawText(68, $ty, 'PRODUCT NAME', 'F2', 7.2, $taupe);
        $s .= self::drawText(224, $ty, 'SKU', 'F2', 7.2, $taupe);
        $s .= self::drawText(286, $ty, 'SIZE', 'F2', 7.2, $taupe);
        $s .= self::drawRightText(334, $ty, 'QTY', 'F2', 7.2, $taupe);
        $s .= self::drawRightText(394, $ty, 'UNIT PRICE', 'F2', 7.2, $taupe);
        $s .= self::drawRightText(446, $ty, 'DISCOUNT', 'F2', 7.2, $taupe);
        $s .= self::drawRightText(492, $ty, 'TAX', 'F2', 7.2, $taupe);
        $s .= self::drawRightText(549, $ty, 'TOTAL', 'F2', 7.2, $taupe);

        return ['stream' => $s, 'y' => $y - 32];
    }

    private static function drawPageFooter(int $pageNum, int $totalPages): string {
        $espresso = '0.188 0.145 0.122';
        $taupe = '0.455 0.416 0.376';
        $gold = '0.722 0.584 0.353';
        $lightGold = '0.839 0.718 0.478';

        $s = '';
        $s .= self::drawHLine(self::MARGIN_L, self::MARGIN_R, 68, $lightGold, 0.75);

        $title = 'THANK YOU FOR CHOOSING THREAD & TALE';
        $tw = self::approxWidth($title, 9.5, 'F3');
        $s .= self::drawText((self::PAGE_W - $tw) / 2, 54, $title, 'F3', 9.5, $espresso);

        $sub = 'Your style, our passion.';
        $sw = self::approxWidth($sub, 8.5, 'F4');
        $s .= self::drawText((self::PAGE_W - $sw) / 2, 42, $sub, 'F4', 8.5, $gold);

        $site = 'www.threadandtale.com  |  7-Day Return Policy';
        $sw2 = self::approxWidth($site, 7.2, 'F1');
        $s .= self::drawText((self::PAGE_W - $sw2) / 2, 29, $site, 'F1', 7.2, $taupe);

        $s .= self::drawRightText(self::MARGIN_R, 29, "Page {$pageNum} of {$totalPages}", 'F1', 7.2, $taupe);
        return $s;
    }

    /**
     * Generate Luxury Multi-Page PDF-1.4 Binary File (BILL TO Only, No Seller GSTIN)
     */
    public static function generateOrderPdf(array $order, array $items, string $outputPath): bool {
        $dir = dirname($outputPath);
        if (!is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }

        $ivory = '0.973 0.961 0.937';      // #F8F5EF
        $mutedBg = '0.945 0.929 0.902';    // #F1EDE6
        $espresso = '0.188 0.145 0.122';   // #30251F
        $taupe = '0.455 0.416 0.376';      // #746A60
        $gold = '0.722 0.584 0.353';       // #B8955A
        $lightGold = '0.839 0.718 0.478';  // #D6B77A
        $border = '0.914 0.875 0.816';     // #E9DFD0
        $white = '1.000 1.000 1.000';      // #FFFFFF

        $orderNum = (string)($order['order_number'] ?? 'ORD-0000');
        $invoiceNum = (string)($order['invoice_number'] ?? ('INV-' . ltrim($orderNum, 'ORD-')));
        $rawDate = (string)($order['created_at'] ?? date('Y-m-d H:i:s'));
        $formattedDate = date('d M Y, h:i A', strtotime($rawDate) ?: time());

        // Customer Details (Actual DB/Order Data Only — Omit Unavailable Fields Cleanly)
        $buyerName = trim((string)($order['customer_name'] ?? ''));
        $email = trim((string)($order['customer_email'] ?? ''));
        $phone = trim((string)($order['customer_phone'] ?? ''));
        $shippingAddr = trim((string)($order['shipping_address'] ?? ''));
        $state = trim((string)($order['state'] ?? ''));
        $district = trim((string)($order['district'] ?? ($order['city'] ?? '')));
        $taluka = trim((string)($order['taluka'] ?? ''));
        $pincode = trim((string)($order['postal_code'] ?? ''));
        $locParts = array_filter([$taluka, $district, $state]);
        $locLine = implode(', ', $locParts) . ($pincode !== '' ? ' - ' . $pincode : '');
        $fullShipping = trim($shippingAddr . ($locLine !== '' ? ', ' . $locLine : ''), ', ');
        $permAddr = trim((string)($order['permanent_address'] ?? ''));

        $payMethodRaw = strtoupper(trim((string)($order['payment_method'] ?? 'COD')));
        $payMethod = ($payMethodRaw === 'COD') ? 'Cash On Delivery' : $payMethodRaw;
        $payStatusRaw = strtoupper(trim((string)($order['payment_status'] ?? 'PENDING')));
        if ($payStatusRaw === 'COD' || $payStatusRaw === 'CASH ON DELIVERY' || $payStatusRaw === 'PENDING') {
            $payStatusLabel = 'PENDING (COD)';
            $badgeFill = '0.996 0.969 0.902';
            $badgeText = '0.706 0.325 0.035';
        } elseif ($payStatusRaw === 'PAID' || $payStatusRaw === 'COMPLETED') {
            $payStatusLabel = 'PAID';
            $badgeFill = '0.925 0.976 0.945';
            $badgeText = '0.082 0.451 0.251';
        } elseif ($payStatusRaw === 'FAILED') {
            $payStatusLabel = 'FAILED';
            $badgeFill = '0.996 0.937 0.937';
            $badgeText = '0.725 0.110 0.110';
        } elseif ($payStatusRaw === 'REFUNDED') {
            $payStatusLabel = 'REFUNDED';
            $badgeFill = $mutedBg;
            $badgeText = $taupe;
        } else {
            $payStatusLabel = $payStatusRaw;
            $badgeFill = '0.996 0.969 0.902';
            $badgeText = '0.706 0.325 0.035';
        }

        $txnId = trim((string)($order['transaction_id'] ?? ($order['payment_id'] ?? '')));
        $payDateRaw = trim((string)($order['payment_date'] ?? ''));
        $payDate = $payDateRaw !== '' ? date('d M Y, h:i A', strtotime($payDateRaw) ?: time()) : '';

        $meta = [
            'order_number' => $orderNum,
            'invoice_number' => $invoiceNum,
            'invoice_date' => $formattedDate
        ];

        $embeddedImages = [];
        $imgCounter = 1;
        $logoImName = null;
        $logoJpeg = self::loadJpegForPdf('assets/images/logo.jpg', 96);
        if ($logoJpeg !== null) {
            $logoImName = "Im{$imgCounter}";
            $embeddedImages[$logoImName] = $logoJpeg;
            $imgCounter++;
        }

        $pages = [];
        $hdr = self::drawPageHeader($meta, true, $logoImName);
        $cur = $hdr['stream'];
        $y = $hdr['y'];

        // 1. BILL TO Section ONLY (No BILL FROM, No Seller Details, No GSTIN)
        $leftRows = [];
        if ($buyerName !== '') $leftRows[] = ['label' => 'Customer Name', 'val' => $buyerName, 'bold' => true];
        if ($email !== '') $leftRows[] = ['label' => 'Email Address', 'val' => $email, 'bold' => false];
        if ($phone !== '') $leftRows[] = ['label' => 'Mobile Number', 'val' => $phone, 'bold' => false];

        $rightAddrLines = [];
        if ($permAddr !== '') {
            $bLines = self::wrapLines($permAddr, 44);
            foreach ($bLines as $idx => $bl) {
                $rightAddrLines[] = ($idx === 0 ? 'Billing Address: ' : '                 ') . $bl;
            }
        }
        if ($fullShipping !== '' && strtolower($fullShipping) !== strtolower($permAddr)) {
            $sLines = self::wrapLines($fullShipping, 44);
            foreach ($sLines as $idx => $sl) {
                $rightAddrLines[] = ($idx === 0 ? 'Shipping Address: ' : '                  ') . $sl;
            }
        }

        $leftNeed = 28.0 + (count($leftRows) * 14.0);
        $rightNeed = 28.0 + (count($rightAddrLines) * 12.0);
        $billBoxH = max(72.0, $leftNeed, $rightNeed) + 12.0;
        $billBoxY = $y - $billBoxH;

        $cur .= self::drawRectFill(self::MARGIN_L, $billBoxY, self::CONTENT_W, $billBoxH, $ivory);
        $cur .= self::drawRectStroke(self::MARGIN_L, $billBoxY, self::CONTENT_W, $billBoxH, $border, 0.75);

        $by = $y - 16;
        $cur .= self::drawText(self::MARGIN_L + 14, $by, 'BILL TO', 'F2', 8.0, $gold);
        $ly = $by - 15;
        foreach ($leftRows as $lr) {
            $txt = $lr['bold'] ? $lr['val'] : ($lr['label'] . ': ' . $lr['val']);
            $cur .= self::drawText(self::MARGIN_L + 14, $ly, $txt, $lr['bold'] ? 'F2' : 'F1', $lr['bold'] ? 9.5 : 8.3, $lr['bold'] ? $espresso : $taupe);
            $ly -= 14;
        }

        $ry = $by - 15;
        foreach ($rightAddrLines as $ral) {
            $cur .= self::drawText(285, $ry, $ral, 'F1', 8.1, $taupe);
            $ry -= 12;
        }

        $y = $billBoxY - 12;

        // 2. Payment & Order Information Strip
        $infoH = ($txnId !== '' || $payDate !== '') ? 52.0 : 40.0;
        $infoY = $y - $infoH;
        $cur .= self::drawRectFill(self::MARGIN_L, $infoY, self::CONTENT_W, $infoH, $white);
        $cur .= self::drawHLine(self::MARGIN_L, self::MARGIN_R, $y, $border, 0.7);
        $cur .= self::drawHLine(self::MARGIN_L, self::MARGIN_R, $infoY, $border, 0.7);

        $lblY = $y - 13;
        $valY = $y - 27;
        $cur .= self::drawText(48, $lblY, 'ORDER DATE', 'F2', 7.0, $taupe);
        $cur .= self::drawText(48, $valY, date('d M Y', strtotime($rawDate) ?: time()), 'F1', 8.4, $espresso);

        $cur .= self::drawText(160, $lblY, 'PAYMENT METHOD', 'F2', 7.0, $taupe);
        $cur .= self::drawText(160, $valY, $payMethod, 'F1', 8.4, $espresso);

        $cur .= self::drawText(300, $lblY, 'PAYMENT STATUS', 'F2', 7.0, $taupe);
        $cur .= self::drawRectFill(300, $valY - 4, 88, 15, $badgeFill);
        $cur .= self::drawText(306, $valY, $payStatusLabel, 'F2', 7.2, $badgeText);

        if ($txnId !== '') {
            $cur .= self::drawText(405, $lblY, 'TRANSACTION ID', 'F2', 7.0, $taupe);
            $cur .= self::drawText(405, $valY, substr($txnId, 0, 24), 'F1', 8.0, $espresso);
        } elseif ($payDate !== '') {
            $cur .= self::drawText(405, $lblY, 'PAYMENT DATE', 'F2', 7.0, $taupe);
            $cur .= self::drawText(405, $valY, $payDate, 'F1', 8.0, $espresso);
        }

        $y = $infoY - 16;

        // 3. 9-Column Product Table
        $tblHdr = self::drawProductTableHeader($y);
        $cur .= $tblHdr['stream'];
        $y = $tblHdr['y'];

        $calcSubtotal = 0.0;
        $calcProductDiscount = 0.0;
        $srNo = 1;

        foreach ($items as $item) {
            $rawName = (string)($item['name'] ?? ($item['product_name'] ?? 'Couture Piece'));
            $sku = trim((string)($item['sku'] ?? '-'));
            $size = strtoupper(trim((string)($item['size'] ?? '-')));
            if ($size === '' && preg_match('/\(Size:\s*([A-Za-z0-9]+)/i', $rawName, $sm)) {
                $size = strtoupper($sm[1]);
            }
            $qty = max(1, (int)($item['quantity'] ?? 1));
            $unitPrice = (float)($item['unit_price'] ?? ($item['price'] ?? 0));
            $itemDisc = (float)($item['discount'] ?? 0);
            $itemTax = (float)($item['tax'] ?? ($item['gst'] ?? 0));
            $rowTotal = isset($item['total_price']) ? (float)$item['total_price'] : max(0.0, ($qty * $unitPrice) - $itemDisc + $itemTax);
            $calcSubtotal += ($qty * $unitPrice);
            $calcProductDiscount += $itemDisc;

            $imgRef = (string)($item['image_url'] ?? ($item['image'] ?? ''));
            $jpeg = ($imgCounter <= 14) ? self::loadJpegForPdf($imgRef, 64) : null;
            $nameMaxChars = ($jpeg !== null) ? 22 : 28;
            $nameLines = array_slice(self::wrapLines($rawName, $nameMaxChars), 0, 3);
            $rowH = max(32.0, count($nameLines) * 11.5 + 14.0);

            if ($y - $rowH < 92.0) {
                $pages[] = $cur;
                $cont = self::drawPageHeader($meta, false, null);
                $cur = $cont['stream'];
                $tblCont = self::drawProductTableHeader($cont['y']);
                $cur .= $tblCont['stream'];
                $y = $tblCont['y'];
            }

            $cur .= self::drawText(46, $y - 2, (string)$srNo++, 'F1', 8.2, $taupe);

            $textStartX = 68.0;
            if ($jpeg !== null) {
                $imName = "Im{$imgCounter}";
                $embeddedImages[$imName] = $jpeg;
                $imgCounter++;
                $cur .= "q\n22 0 0 22 68 " . ($y - 15) . " cm\n/{$imName} Do\nQ\n";
                $cur .= self::drawRectStroke(68, $y - 15, 22, 22, $border, 0.5);
                $textStartX = 95.0;
            }

            $ny = $y - 2;
            foreach ($nameLines as $nl) {
                $cur .= self::drawText($textStartX, $ny, $nl, 'F2', 8.2, $espresso);
                $ny -= 11;
            }

            $cur .= self::drawText(224, $y - 2, substr($sku ?: '-', 0, 11), 'F1', 7.6, $taupe);
            $cur .= self::drawText(286, $y - 2, substr($size ?: '-', 0, 5), 'F2', 8.0, $espresso);
            $cur .= self::drawRightText(334, $y - 2, (string)$qty, 'F1', 8.2, $espresso);
            $cur .= self::drawRightText(394, $y - 2, self::fmtInr($unitPrice), 'F1', 7.8, $taupe);
            $cur .= self::drawRightText(446, $y - 2, $itemDisc > 0 ? '-' . self::fmtInr($itemDisc) : '-', 'F1', 7.6, $taupe);
            $cur .= self::drawRightText(492, $y - 2, $itemTax > 0 ? self::fmtInr($itemTax) : '-', 'F1', 7.6, $taupe);
            $cur .= self::drawRightText(549, $y - 2, self::fmtInr($rowTotal), 'F2', 8.2, $espresso);

            $sepY = $y - $rowH + 6;
            $cur .= self::drawHLine(self::MARGIN_L, self::MARGIN_R, $sepY, $border, 0.5);
            $y -= $rowH;
        }

        // 4. Price Summary (Exact Existing Order Totals)
        $subtotal = isset($order['subtotal']) ? (float)$order['subtotal'] : $calcSubtotal;
        $productDiscount = isset($order['discount_amount']) ? (float)$order['discount_amount'] : $calcProductDiscount;
        $couponDiscount = (float)($order['coupon_discount'] ?? 0);
        $shipping = isset($order['shipping_fee']) ? (float)$order['shipping_fee'] : (isset($order['shipping_amount']) ? (float)$order['shipping_amount'] : ($subtotal >= 999 || $subtotal === 0.0 ? 0.0 : 99.0));
        $gstTax = (float)($order['tax_amount'] ?? ($order['gst_amount'] ?? 0));
        $extraCharges = (float)($order['additional_charges'] ?? 0);
        $grandTotal = isset($order['total_amount']) ? (float)$order['total_amount'] : max(0.0, $subtotal - $productDiscount - $couponDiscount + $shipping + $gstTax + $extraCharges);

        $summaryNeedH = 148.0;
        if ($y - $summaryNeedH < 82.0) {
            $pages[] = $cur;
            $cont = self::drawPageHeader($meta, false, null);
            $cur = $cont['stream'];
            $y = $cont['y'];
        }

        $sumX = 325.0;
        $sumW = 230.0;
        $sy = $y - 10;

        $summaryRows = [
            ['Subtotal', self::fmtInr($subtotal)],
            ['Product Discount', $productDiscount > 0 ? '-' . self::fmtInr($productDiscount) : self::fmtInr(0)],
            ['Coupon Discount', $couponDiscount > 0 ? '-' . self::fmtInr($couponDiscount) : self::fmtInr(0)],
            ['Shipping Charges', $shipping <= 0 ? 'FREE' : self::fmtInr($shipping)],
            ['GST / Tax', self::fmtInr($gstTax)],
            ['Additional Charges', self::fmtInr($extraCharges)]
        ];

        foreach ($summaryRows as $sr) {
            $cur .= self::drawText($sumX, $sy, $sr[0], 'F1', 8.5, $taupe);
            $cur .= self::drawRightText(self::MARGIN_R - 8, $sy, $sr[1], 'F2', 8.5, $espresso);
            $sy -= 15;
        }

        $gtBoxY = $sy - 20;
        $cur .= self::drawRectFill($sumX - 8, $gtBoxY, $sumW + 8, 28, $ivory);
        $cur .= self::drawRectStroke($sumX - 8, $gtBoxY, $sumW + 8, 28, $lightGold, 0.9);
        $cur .= self::drawText($sumX, $gtBoxY + 10, 'GRAND TOTAL', 'F2', 10.0, $espresso);
        $cur .= self::drawRightText(self::MARGIN_R - 8, $gtBoxY + 10, self::fmtInr($grandTotal), 'F2', 11.5, $espresso);

        $pages[] = $cur;

        $totalPages = count($pages);
        for ($i = 0; $i < $totalPages; $i++) {
            $pages[$i] .= self::drawPageFooter($i + 1, $totalPages);
        }

        $pdf = self::assemblePdfDocument($pages, $embeddedImages);
        return file_put_contents($outputPath, $pdf) !== false;
    }

    private static function assemblePdfDocument(array $pageStreams, array $embeddedImages = []): string {
        $objects = [];
        $pageCount = count($pageStreams);

        $objects[1] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>";
        $objects[2] = "<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold >>";
        $objects[3] = "<< /Type /Font /Subtype /Type1 /BaseFont /Times-Bold >>";
        $objects[4] = "<< /Type /Font /Subtype /Type1 /BaseFont /Times-Italic >>";
        $objects[5] = "<< /Type /Catalog /Pages 6 0 R >>";

        $nextId = 7;
        $xObjEntries = [];
        foreach ($embeddedImages as $imName => $imgInfo) {
            $objId = $nextId++;
            $xObjEntries[] = "/{$imName} {$objId} 0 R";
            $imgLen = strlen($imgInfo['data']);
            $w = (int)$imgInfo['width'];
            $h = (int)$imgInfo['height'];
            $objects[$objId] = "<< /Type /XObject /Subtype /Image /Width {$w} /Height {$h} /ColorSpace /DeviceRGB /BitsPerComponent 8 /Filter /DCTDecode /Length {$imgLen} >>\nstream\n{$imgInfo['data']}\nendstream";
        }
        $xObjDict = !empty($xObjEntries) ? (" /XObject << " . implode(' ', $xObjEntries) . " >>") : "";

        $kidRefs = [];
        foreach ($pageStreams as $streamContent) {
            $pageId = $nextId++;
            $contentId = $nextId++;
            $kidRefs[] = "{$pageId} 0 R";
            $len = strlen($streamContent);

            $objects[$pageId] = "<< /Type /Page /Parent 6 0 R /MediaBox [0 0 595 842] /Contents {$contentId} 0 R /Resources << /Font << /F1 1 0 R /F2 2 0 R /F3 3 0 R /F4 4 0 R >>{$xObjDict} >> >>";
            $objects[$contentId] = "<< /Length {$len} >>\nstream\n{$streamContent}endstream";
        }

        $objects[6] = "<< /Type /Pages /Kids [" . implode(' ', $kidRefs) . "] /Count {$pageCount} >>";

        ksort($objects);
        $maxId = max(array_keys($objects));

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        $currentOffset = strlen($pdf);

        for ($id = 1; $id <= $maxId; $id++) {
            $body = $objects[$id];
            $offsets[$id] = $currentOffset;
            $objStr = "{$id} 0 obj\n{$body}\nendobj\n";
            $pdf .= $objStr;
            $currentOffset += strlen($objStr);
        }

        $xrefOffset = strlen($pdf);
        $size = $maxId + 1;
        $pdf .= "xref\n0 {$size}\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= $maxId; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }

        $pdf .= "trailer\n<< /Size {$size} /Root 5 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";
        return $pdf;
    }
}
?>
