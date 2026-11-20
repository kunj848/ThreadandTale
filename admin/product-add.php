<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/services/ProductService.php';
require_once dirname(__DIR__) . '/services/ImageStorageService.php';

$error = null;
$success = null;
$categories = ProductService::getCategories(false);

// Handle standard single POST form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['save_product'])) {
    csrf_verify();

    $name = trim($_POST['name'] ?? '');
    $sku = strtoupper(trim($_POST['sku'] ?? ''));
    $categoryId = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $brand = trim($_POST['brand'] ?? 'Thread & Tale');
    $shortSummary = trim($_POST['short_summary'] ?? '');
    
    // Pricing
    $regularPrice = (float)($_POST['regular_price'] ?? 0);
    $salePrice = !empty($_POST['sale_price']) ? (float)$_POST['sale_price'] : null;
    $sellingPrice = (float)($_POST['selling_price'] ?? ($salePrice ?: $regularPrice));
    $stockQuantity = (int)($_POST['stock_quantity'] ?? 0);
    $lowStockThreshold = (int)($_POST['low_stock_threshold'] ?? 10);
    
    $status = $_POST['status'] ?? 'active';
    $isFeatured = isset($_POST['is_featured']) ? 1 : 0;
    $allowReviews = isset($_POST['allow_reviews']) ? 1 : 0;
    $tags = trim($_POST['tags'] ?? '');
    $description = trim($_POST['description'] ?? '');

    // Variants handling with Incremental Size Pricing
    // S: +5, M: +10, L: +15, XL: +20, XXL: +25
    $sizeIncrementMap = [
        'S' => 5.0,
        'M' => 10.0,
        'L' => 15.0,
        'XL' => 20.0,
        'XXL' => 25.0
    ];

    $enableVariants = isset($_POST['enable_variants']) ? 1 : 0;
    $variants = [];
    $sizePrices = [];
    if ($enableVariants && !empty($_POST['sizes']) && is_array($_POST['sizes'])) {
        $variantStock = $_POST['variant_stock'] ?? [];
        $variantPrice = $_POST['variant_price'] ?? [];
        $totalVariantStock = 0;
        foreach ($_POST['sizes'] as $size) {
            $upperSize = strtoupper(trim($size));
            $increment = $sizeIncrementMap[$upperSize] ?? 0.0;
            
            // Check if user entered a custom price for this size
            if (isset($variantPrice[$size]) && is_numeric($variantPrice[$size]) && (float)$variantPrice[$size] > 0) {
                $customPrice = round((float)$variantPrice[$size], 2);
                $calculatedSizePrice = $customPrice;
                $increment = round($customPrice - $sellingPrice, 2);
            } else {
                $calculatedSizePrice = round($sellingPrice + $increment, 2);
            }

            $sizePrices[$upperSize] = $calculatedSizePrice;

            $stk = isset($variantStock[$size]) ? (int)$variantStock[$size] : 10;
            $variants[] = [
                'size' => $upperSize,
                'stock' => $stk,
                'price_delta' => $increment,
                'price' => $calculatedSizePrice
            ];
            $totalVariantStock += $stk;
        }
        if ($totalVariantStock > 0) {
            $stockQuantity = $totalVariantStock;
        }
    }

    // Color Variants handling with Multi-Image Support
    $colors = [];
    if (!empty($_POST['colors']) && is_array($_POST['colors'])) {
        foreach ($_POST['colors'] as $cKey => $c) {
            $cName = trim($c['name'] ?? '');
            $cHex = trim($c['hex'] ?? '#000000');
            $cImage = trim($c['image'] ?? '');
            $cGallery = !empty($c['gallery']) ? (is_array($c['gallery']) ? $c['gallery'] : json_decode($c['gallery'], true)) : [];
            if (!is_array($cGallery)) $cGallery = [];
            
            // Check if file was uploaded for this color
            if (!empty($_FILES['color_images']['tmp_name'][$cKey])) {
                $cFile = [
                    'name' => $_FILES['color_images']['name'][$cKey],
                    'type' => $_FILES['color_images']['type'][$cKey],
                    'tmp_name' => $_FILES['color_images']['tmp_name'][$cKey],
                    'error' => $_FILES['color_images']['error'][$cKey],
                    'size' => $_FILES['color_images']['size'][$cKey]
                ];
                $upRes = ImageStorageService::uploadProductImage($cFile);
                if (!empty($upRes['success']) && !empty($upRes['image_url'])) {
                    $cImage = $upRes['image_url'];
                    array_unshift($cGallery, $cImage);
                }
            }

            $cSizes = !empty($c['sizes']) && is_array($c['sizes']) ? $c['sizes'] : [];

            if ($cName !== '') {
                $colors[] = [
                    'name' => $cName,
                    'hex' => $cHex,
                    'image' => $cImage,
                    'sizes' => $cSizes,
                    'gallery' => array_values(array_unique(array_filter($cGallery)))
                ];
            }
        }
    }

    // Validation
    if (empty($name) || empty($sku) || $sellingPrice <= 0) {
        $error = 'Please fill in all required fields (Product Name, SKU, and valid Price).';
    } else {
        // Multi-image upload handling
        $imageUrl = "";
        $galleryImages = [];

        // Check if pre-uploaded Cloudinary URL passed
        if (!empty($_POST['cloudinary_secure_url'])) {
            $imageUrl = filter_var($_POST['cloudinary_secure_url'], FILTER_SANITIZE_URL);
            $galleryImages[] = [
                'secure_url' => $imageUrl,
                'public_id' => $_POST['cloudinary_public_id'] ?? null,
                'is_primary' => true
            ];
        }

        // Process uploaded files
        $uploadedList = [];
        if (!empty($_FILES['product_images']['tmp_name']) && is_array($_FILES['product_images']['tmp_name'])) {
            for ($i = 0; $i < count($_FILES['product_images']['tmp_name']); $i++) {
                if (empty($_FILES['product_images']['tmp_name'][$i])) continue;
                $singleFile = [
                    'name' => $_FILES['product_images']['name'][$i],
                    'type' => $_FILES['product_images']['type'][$i],
                    'tmp_name' => $_FILES['product_images']['tmp_name'][$i],
                    'error' => $_FILES['product_images']['error'][$i],
                    'size' => $_FILES['product_images']['size'][$i]
                ];
                $upRes = ImageStorageService::uploadProductImage($singleFile);
                if ($upRes['success']) {
                    $uploadedList[] = [
                        'secure_url' => $upRes['image_url'],
                        'public_id' => $upRes['cloudinary']['public_id'] ?? null
                    ];
                }
            }
        }

        $chosenPrimary = isset($_POST['primary_image_index']) ? (int)$_POST['primary_image_index'] : 0;
        foreach ($uploadedList as $uIdx => $uItem) {
            $isPrimary = ($uIdx === $chosenPrimary);
            if ($isPrimary || empty($imageUrl)) {
                $imageUrl = $uItem['secure_url'];
            }
            $galleryImages[] = [
                'secure_url' => $uItem['secure_url'],
                'public_id' => $uItem['public_id'],
                'is_primary' => $isPrimary
            ];
        }

        // Fallback default image if none uploaded
        if (empty($imageUrl)) {
            $imageUrl = 'assets/images/women_col.jpg';
        }

        try {


            // Extract Product Highlights array
            $cleanHighlights = [];
            if (!empty($_POST['highlights']) && is_array($_POST['highlights'])) {
                foreach ($_POST['highlights'] as $hlItem) {
                    $val = trim(strip_tags($hlItem));
                    if (!empty($val)) {
                        $cleanHighlights[] = $val;
                    }
                }
            }

            $productId = ProductService::createProduct([
                'name' => $name,
                'sku' => $sku,
                'category_id' => $categoryId,
                'price' => $sellingPrice,
                'sale_price' => ($salePrice && $salePrice < $regularPrice) ? $salePrice : null,
                'stock_quantity' => $stockQuantity,
                'low_stock_threshold' => $lowStockThreshold,
                'status' => $status,
                'is_featured' => $isFeatured,
                'image_url' => $imageUrl,
                'short_description' => $shortSummary,
                'description' => $description,
                'highlights' => $cleanHighlights,
                'sizes' => !empty($_POST['sizes']) && is_array($_POST['sizes']) ? array_values($_POST['sizes']) : [],
                'variants' => $variants,
                'size_prices' => $sizePrices,
                'colors' => $colors,
                'gallery_images' => $galleryImages
            ]);

            set_flash('success', 'Product "' . $name . '" was successfully created and published.');
            redirect(base_url('admin/products.php'));
        } catch (Exception $e) {
            $error = 'Database Error: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Add New Product — Thread & Tale Luxury Admin</title>
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Alex+Brush&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400;1,600&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">

    <style>
        .padd-container {
            display: flex;
            flex-direction: column;
            gap: 20px;
        }

        /* Breadcrumbs */
        .padd-breadcrumbs {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: #6B7280;
            font-weight: 500;
        }
        .padd-breadcrumbs a {
            color: #6B7280;
            text-decoration: none;
            transition: color 0.2s;
        }
        .padd-breadcrumbs a:hover {
            color: #7C3AED;
        }
        .padd-breadcrumbs span.curr {
            color: #111827;
            font-weight: 700;
        }

        /* Top Action Bar with Title & Discard/Save Buttons */
        .padd-topbar-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 2px;
        }
        .padd-title-group {
            display: flex;
            align-items: center;
            gap: 14px;
        }
        .padd-title-icon-box {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            background: #EDE9FE;
            border: 1px solid #DDD6FE;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #7C3AED;
            font-size: 22px;
            box-shadow: 0 4px 14px rgba(124, 58, 237, 0.12);
        }
        .padd-title-h1 {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            font-size: 28px;
            font-weight: 800;
            color: #111827;
            margin: 0;
            letter-spacing: -0.5px;
        }
        .padd-title-sub {
            font-size: 13.5px;
            color: #6B7280;
            margin: 3px 0 0 0;
        }
        .padd-header-actions {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .btn-padd-discard {
            background: #ffffff;
            color: #374151;
            border: 1px solid #D1D5DB;
            border-radius: 12px;
            padding: 10px 24px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.2s;
        }
        .btn-padd-discard:hover {
            background: #F3F4F6;
            color: #111827;
        }
        .btn-padd-save {
            background: linear-gradient(135deg, #7C3AED 0%, #6D28D9 100%);
            color: #ffffff;
            border: none;
            border-radius: 12px;
            padding: 10px 26px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.25s;
            box-shadow: 0 6px 20px rgba(124, 58, 237, 0.35);
        }
        .btn-padd-save:hover {
            background: linear-gradient(135deg, #6D28D9 0%, #5B21B6 100%);
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(124, 58, 237, 0.45);
        }

        /* 2-Column Main Layout Grid strictly matching mockup 2 */
        .padd-grid {
            display: grid;
            grid-template-columns: minmax(0, 1.65fr) minmax(310px, 1fr);
            gap: 20px;
            align-items: start;
            width: 100%;
            min-width: 0;
            box-sizing: border-box;
        }
        .padd-col-left, .padd-col-right {
            display: flex;
            flex-direction: column;
            gap: 24px;
        }

        /* Reusable Card */
        .padd-card {
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid #E5E7EB;
            padding: 24px 28px;
            box-shadow: 0 4px 20px rgba(124, 58, 237, 0.04);
        }
        .padd-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 20px;
        }
        .padd-card-title-left {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .padd-card-icon {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            background: #F5F3FF;
            border: 1px solid #EDE9FE;
            color: #7C3AED;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 16px;
        }
        .padd-card-title {
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            font-size: 18px;
            font-weight: 800;
            color: #111827;
            margin: 0;
        }
        .padd-card-sub {
            font-size: 12.5px;
            color: #6B7280;
            margin: 2px 0 0 0;
        }

        /* Header Right Buttons */
        .btn-add-multiple-items {
            background: #F5F3FF;
            border: 1px solid #DDD6FE;
            border-radius: 10px;
            padding: 6px 14px;
            font-size: 12.5px;
            font-weight: 700;
            color: #7C3AED;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
        }
        .btn-add-multiple-items:hover {
            background: #7C3AED;
            color: #ffffff;
            border-color: #7C3AED;
        }

        /* Form Fields */
        .padd-field-group {
            margin-bottom: 18px;
        }
        .padd-label {
            display: block;
            font-size: 13px;
            font-weight: 700;
            color: #1F2937;
            margin-bottom: 7px;
        }
        .padd-label span.req {
            color: #EF4444;
        }
        .padd-input-wrap {
            position: relative;
        }
        .padd-input-wrap i.field-icon {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 14px;
            color: #8B5CF6;
        }
        .padd-input-wrap input,
        .padd-input-wrap select,
        .padd-input-wrap textarea {
            width: 100%;
            border-radius: 12px;
            background: #F8F7FD;
            border: 1px solid #E5E7EB;
            padding: 11px 14px 11px 40px;
            font-size: 13.5px;
            color: #111827;
            outline: none;
            transition: all 0.2s;
            font-family: inherit;
        }
        .padd-input-wrap input:focus,
        .padd-input-wrap select:focus,
        .padd-input-wrap textarea:focus {
            background: #ffffff;
            border-color: #7C3AED;
            box-shadow: 0 0 0 3px rgba(124, 58, 237, 0.15);
        }

        /* Row Grids */
        .grid-3-col {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 16px;
        }
        .grid-4-col {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 14px;
        }

        /* Tip Callout Note */
        .padd-tip-box {
            background: #F5F3FF;
            border: 1px solid #DDD6FE;
            border-radius: 12px;
            padding: 10px 14px;
            display: flex;
            align-items: center;
            gap: 10px;
            font-size: 12px;
            color: #6D28D9;
            margin-top: 14px;
        }
        .padd-tip-box i {
            color: #7C3AED;
        }

        /* Size Variants Pills matching mockup */
        .size-pills-row {
            display: flex;
            align-items: center;
            gap: 10px;
            flex-wrap: wrap;
            margin-top: 12px;
        }
        .size-pill-label {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            min-width: 44px;
            height: 38px;
            padding: 0 12px;
            border-radius: 10px;
            background: #F8F7FD;
            border: 1px solid #E5E7EB;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            color: #374151;
            transition: all 0.2s;
            user-select: none;
        }
        .size-pill-label input {
            display: none;
        }
        .size-pill-label.active,
        .size-pill-label:has(input:checked) {
            background: #7C3AED;
            color: #ffffff;
            border-color: #7C3AED;
            box-shadow: 0 4px 12px rgba(124, 58, 237, 0.3);
        }
        .btn-custom-size {
            background: #F5F3FF;
            border: 1px dashed #7C3AED;
            color: #6D28D9;
            border-radius: 10px;
            height: 38px;
            padding: 0 14px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
        }
        .btn-custom-size:hover {
            background: #EDE9FE;
            color: #5B21B6;
        }

        /* Neumorphic Modern Color Variant Row matching reference UI */
        .color-variant-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            background: #FFFFFF;
            padding: 12px 16px;
            border-radius: 20px;
            border: 1px solid #F0EEF8;
            box-shadow: 0 10px 30px rgba(124, 58, 237, 0.05), 0 1px 3px rgba(0,0,0,0.02);
            position: relative;
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
            flex-wrap: nowrap;
            width: 100%;
            box-sizing: border-box;
            min-width: 0;
            overflow: visible;
        }
        .color-variant-row:hover {
            border-color: #DDD6FE;
            box-shadow: 0 14px 38px rgba(124, 58, 237, 0.09);
            transform: translateY(-2px);
        }
        .color-row-left {
            display: flex;
            align-items: center;
            gap: 10px;
            min-width: 0;
            flex: 1 1 auto;
        }
        .color-row-checkbox {
            width: 18px;
            height: 18px;
            border-radius: 6px;
            border: 1.5px solid #D1D5DB;
            cursor: pointer;
            accent-color: #7C3AED;
        }
        .color-avatar-img-wrap {
            width: 58px;
            height: 58px;
            border-radius: 14px;
            overflow: hidden;
            background: #F3F4F6;
            border: 1px solid #EDE9FE;
            box-shadow: 0 4px 10px rgba(0,0,0,0.04);
            flex-shrink: 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .color-avatar-img-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .color-avatar-img-wrap svg {
            width: 38px;
            height: 38px;
        }
        .color-circle-and-name {
            display: flex;
            flex-direction: column;
            gap: 6px;
        }
        .color-circle-title-row {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .color-circle-dot {
            width: 26px;
            height: 26px;
            border-radius: 50%;
            border: 2px solid #FFFFFF;
            box-shadow: 0 2px 8px rgba(0,0,0,0.18);
            cursor: pointer;
            position: relative;
            flex-shrink: 0;
            transition: transform 0.2s;
        }
        .color-circle-dot:hover {
            transform: scale(1.15);
        }
        .color-name-text {
            font-size: 14px;
            font-weight: 800;
            color: #1F2937;
            border: none;
            outline: none;
            background: transparent;
            font-family: inherit;
            width: 105px;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .color-status-dropdown-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #EDFDF5;
            color: #059669;
            border: 1px solid #A7F3D0;
            padding: 3px 10px;
            border-radius: 20px;
            font-size: 11.5px;
            font-weight: 700;
            width: fit-content;
            cursor: pointer;
        }
        .color-status-dropdown-pill .dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #10B981;
        }

        /* Center Section: Size & Stock Card */
        /* Compact Size & Stock Dropdown Pill Card */
        .color-size-stock-card {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .color-size-dropdown-wrap {
            display: flex;
            align-items: center;
            gap: 8px;
            background: #FAF9FD;
            border: 1.5px solid #EDE9FE;
            border-radius: 14px;
            padding: 6px 14px;
            box-shadow: 0 2px 6px rgba(124, 58, 237, 0.04);
            transition: all 0.2s;
        }
        .color-size-dropdown-wrap:hover, .color-size-dropdown-wrap:focus-within {
            border-color: #C4B5FD;
            box-shadow: 0 4px 12px rgba(139, 92, 246, 0.12);
        }
        .color-size-select {
            height: 32px;
            border: 1.5px solid #DDD6FE;
            border-radius: 8px;
            background: #FFFFFF;
            padding: 0 8px;
            font-size: 13px;
            font-weight: 700;
            color: #5B21B6;
            outline: none;
            cursor: pointer;
        }
        .color-size-stock-input-box {
            display: flex;
            align-items: center;
            gap: 6px;
            background: #FFFFFF;
            border: 1.5px solid #E5E7EB;
            border-radius: 8px;
            padding: 0 8px;
            height: 32px;
        }
        .color-size-stock-input-box:focus-within {
            border-color: #8B5CF6;
        }
        
        .color-size-low-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 2px 7px;
            border-radius: 4px;
            font-size: 10.5px;
            font-weight: 800;
            background: #FEE2E2;
            color: #DC2626;
            border: 1px solid #FCA5A5;
            white-space: nowrap;
            letter-spacing: 0.5px;
            text-transform: uppercase;
        }
        .color-size-select option:disabled {
            color: #9CA3AF;
            background: #F3F4F6;
        }

        .color-size-stock-input-box span {
            font-size: 11px;
            font-weight: 700;
            color: #6B7280;
            text-transform: uppercase;
        }
        .color-size-stock-input-box input {
            width: 48px;
            border: none;
            outline: none;
            font-size: 13px;
            font-weight: 800;
            color: #111827;
            text-align: center;
            background: transparent;
        }

        /* Total Stock Pill */
        .color-total-stock-pill {
            background: #FAF7FD;
            border: 1.5px solid #EDE9FE;
            border-radius: 14px;
            padding: 5px 10px;
            display: flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 2px 6px rgba(124, 58, 237, 0.04);
            flex-shrink: 0;
        }
        .color-total-stock-icon {
            font-size: 16px;
            color: #8B5CF6;
        }
        .color-total-stock-label {
            font-size: 10px;
            font-weight: 700;
            color: #6B7280;
            line-height: 1.1;
        }
        .color-total-stock-val {
            font-size: 16px;
            font-weight: 900;
            color: #111827;
            line-height: 1.1;
        }

        /* Actions Pill Group */
        .color-action-pill-group {
            display: flex;
            align-items: center;
            gap: 8px;
            background: #FAF9FD;
            border: 1.5px solid #F0EEF8;
            padding: 4px 6px;
            border-radius: 14px;
            flex-shrink: 0;
        }
        .color-action-icon-btn {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            background: transparent;
            border: none;
            color: #6B7280;
            font-size: 13px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }
        .color-action-icon-btn:hover {
            background: #FFFFFF;
            color: #7C3AED;
            box-shadow: 0 2px 8px rgba(124, 58, 237, 0.12);
        }
        .color-action-icon-btn.trash-btn:hover {
            background: #FEF2F2;
            color: #EF4444;
            box-shadow: 0 2px 8px rgba(239, 68, 68, 0.15);
        }
            position: relative;
        }
        .color-preview-tshirt-svg {
            width: 38px;
            height: 38px;
            transition: transform 0.25s ease;
        }
        .color-variant-row:hover .color-preview-tshirt-svg {
            transform: scale(1.08);
        }
        .color-status-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #ECFDF5;
            color: #059669;
            border: 1px solid #A7F3D0;
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 12px;
            font-weight: 700;
            flex-shrink: 0;
        }
        .color-status-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: #10B981;
            box-shadow: 0 0 6px #10B981;
        }
        .color-action-btn-group {
            display: flex;
            align-items: center;
            gap: 8px;
            flex-shrink: 0;
        }
        .color-act-btn {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: #FAF8F5;
            border: 1px solid #EDE6DB;
            color: #6B7280;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 13px;
            cursor: pointer;
            transition: all 0.2s ease;
        }
        .color-act-btn.eye-btn:hover {
            background: #EDE9FE;
            color: #7C3AED;
            border-color: #DDD6FE;
        }
        .color-act-btn.edit-btn:hover {
            background: #EDE9FE;
            color: #7C3AED;
            border-color: #DDD6FE;
        }
        .color-act-btn.trash-btn {
            color: #EF4444;
            background: #FEF2F2;
            border-color: #FEE2E2;
        }
        .color-act-btn.trash-btn:hover {
            background: #FEE2E2;
            color: #DC2626;
            border-color: #FCA5A5;
            transform: scale(1.05);
        }
        .variant-stock-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(140px, 1fr));
            gap: 12px;
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px dashed #E5E7EB;
        }
        .variant-stock-item {
            background: #FAF8F5;
            border: 1.5px solid #E8DFD4;
            border-radius: 12px;
            padding: 10px 12px;
            text-align: center;
            transition: all 0.2s ease;
        }
        .variant-stock-item:hover {
            border-color: #B68620;
            box-shadow: 0 4px 12px rgba(182, 134, 32, 0.08);
        }
        .variant-stock-title {
            font-size: 12px;
            font-weight: 800;
            color: #1a120c;
            margin-bottom: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
        }
        .variant-input-group {
            margin-bottom: 6px;
            text-align: left;
        }
        .variant-input-label {
            font-size: 9.5px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #7A6958;
            margin-bottom: 3px;
            display: block;
        }
        .variant-price-input {
            width: 100%;
            height: 30px;
            border-radius: 6px;
            border: 1.5px solid #D9CBBA;
            text-align: center;
            font-size: 13px;
            font-weight: 700;
            color: #1a120c;
            background: #ffffff;
            outline: none;
            transition: border-color 0.2s;
        }
        .variant-price-input:focus {
            border-color: #B68620;
            box-shadow: 0 0 0 2px rgba(182, 134, 32, 0.15);
        }
        .variant-stock-input {
            width: 100%;
            height: 30px;
            border-radius: 6px;
            border: 1px solid #D9CBBA;
            text-align: center;
            font-size: 12.5px;
            font-weight: 600;
            color: #1a120c;
            background: #ffffff;
            outline: none;
        }
        .variant-stock-input:focus {
            border-color: #B68620;
        }

        /* Description Card & WYSIWYG Editor */
        .desc-editor-container {
            border: 1.5px solid #F3EDFF;
            border-radius: 16px;
            overflow: hidden;
            background: #FFFFFF;
            transition: all 0.2s ease;
            box-shadow: 0 4px 15px rgba(124, 58, 237, 0.03);
        }
        .desc-editor-container:focus-within {
            border-color: #8B5CF6;
            box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.15);
        }
        .desc-toolbar {
            display: flex;
            align-items: center;
            gap: 6px;
            padding: 8px 14px;
            background: #FBF9FE;
            border-bottom: 1.5px solid #F3EDFF;
            flex-wrap: wrap;
            position: relative;
        }
        .desc-tool-btn {
            background: none;
            border: none;
            color: #4B5563;
            padding: 6px 10px;
            border-radius: 8px;
            cursor: pointer;
            font-size: 13.5px;
            transition: all 0.18s ease;
            display: inline-flex;
            align-items: center;
            justify-content: center;
        }
        .desc-tool-btn:hover {
            background: #EDE9FE;
            color: #7C3AED;
        }
        .desc-tool-btn.active {
            background: #EDE9FE;
            color: #7C3AED;
            font-weight: 700;
        }
        .desc-toolbar-divider {
            width: 1px;
            height: 18px;
            background: #E5E7EB;
            margin: 0 4px;
        }
        .desc-paragraph-select {
            border: 1px solid #E5E7EB;
            background: #FFFFFF;
            padding: 4px 8px;
            border-radius: 6px;
            font-size: 12.5px;
            font-weight: 600;
            color: #374151;
            outline: none;
            cursor: pointer;
        }
        .desc-wysiwyg-content {
            min-height: 140px;
            max-height: 400px;
            overflow-y: auto;
            padding: 14px 18px;
            font-size: 14px;
            line-height: 1.6;
            color: #1F2937;
            outline: none;
            font-family: inherit;
        }
        .desc-wysiwyg-content:empty::before {
            content: attr(placeholder);
            color: #9CA3AF;
            pointer-events: none;
            display: block;
        }
        .desc-wysiwyg-content p {
            margin-bottom: 10px;
        }
        .desc-wysiwyg-content ul, .desc-wysiwyg-content ol {
            padding-left: 24px;
            margin-bottom: 10px;
        }
        .desc-wysiwyg-content code {
            background: #F3F4F6;
            padding: 2px 6px;
            border-radius: 4px;
            font-family: monospace;
            font-size: 12.5px;
            color: #7C3AED;
        }

        /* Image Dropzone matching mockup 2 */
        .padd-dropzone {
            border: 1.5px dashed #C4B5FD;
            background: #F8F7FD;
            border-radius: 16px;
            padding: 28px 18px;
            text-align: center;
            cursor: pointer;
            transition: all 0.2s;
            position: relative;
        }
        .padd-dropzone:hover {
            background: #EDE9FE;
            border-color: #7C3AED;
        }
        .padd-dropzone-cloud-icon {
            font-size: 34px;
            color: #8B5CF6;
            margin-bottom: 8px;
        }
        .padd-dropzone-title {
            font-size: 13.5px;
            font-weight: 700;
            color: #111827;
            margin-bottom: 2px;
        }
        .padd-dropzone-title span.click-browse {
            color: #7C3AED;
            text-decoration: underline;
        }
        .padd-dropzone-sub {
            font-size: 11px;
            color: #6B7280;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 6px;
            margin-top: 6px;
        }
        .padd-dropzone-sub i {
            color: #10B981;
        }

        /* Gallery Thumbnails Grid matching mockup 2 */
        .padd-gallery-preview-grid {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 14px;
            margin-top: 14px;
        }
        .padd-gallery-thumb-box {
            position: relative;
            aspect-ratio: 1/1;
            max-height: 110px;
            border-radius: 14px;
            overflow: hidden;
            border: 1.5px solid rgba(139, 92, 246, 0.2);
            background: #F9FAFB;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.04);
            transition: all 0.2s ease;
        }
        .padd-gallery-thumb-box:hover {
            border-color: #8B5CF6;
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(139, 92, 246, 0.15);
        }
        .padd-gallery-thumb-box img {
            width: 100%;
            height: 100%;
            object-fit: contain;
            background: #F8F9FA;
            padding: 4px;
        }
        .padd-thumb-main-badge {
            position: absolute;
            top: 6px;
            left: 6px;
            background: #7C3AED;
            color: #ffffff;
            font-size: 9.5px;
            font-weight: 700;
            padding: 2px 6px;
            border-radius: 6px;
        }
        .padd-thumb-trash-btn {
            position: absolute;
            bottom: 6px;
            right: 6px;
            width: 22px;
            height: 22px;
            border-radius: 6px;
            background: #ffffff;
            color: #EF4444;
            border: 1px solid #E5E7EB;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 10px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .padd-thumb-trash-btn:hover {
            background: #EF4444;
            color: #ffffff;
        }

        /* Switch Toggle */
        .switch-toggle {
            position: relative;
            display: inline-block;
            width: 44px;
            height: 24px;
        }
        .switch-toggle input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        .switch-slider {
            position: absolute;
            cursor: pointer;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #D1D5DB;
            transition: .3s;
            border-radius: 24px;
        }
        .switch-slider:before {
            position: absolute;
            content: "";
            height: 18px;
            width: 18px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: .3s;
            border-radius: 50%;
            box-shadow: 0 2px 4px rgba(0,0,0,0.15);
        }
        .switch-toggle input:checked + .switch-slider {
            background-color: #7C3AED;
        }
        .switch-toggle input:checked + .switch-slider:before {
            transform: translateX(20px);
        }

        /* Right Column Setting Item */
        .padd-setting-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 12px 0;
            border-bottom: 1px solid #F3F4F6;
        }
        .padd-setting-row:last-child {
            border-bottom: none;
            padding-bottom: 0;
        }
        .padd-setting-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .padd-setting-title {
            font-size: 13px;
            font-weight: 600;
            color: #111827;
        }
        .padd-setting-sub {
            font-size: 11px;
            color: #6B7280;
        }

        /* Fashion Tag Chip Badges */
        .tag-chip {
            background: #F5F3FF;
            border: 1px solid #DDD6FE;
            color: #6D28D9;
            padding: 4px 10px;
            border-radius: 8px;
            font-size: 11.5px;
            font-weight: 600;
            cursor: pointer;
            user-select: none;
            transition: all 0.2s;
        }
        .tag-chip:hover {
            background: #7C3AED;
            color: #ffffff;
            border-color: #7C3AED;
            transform: translateY(-1px);
        }
        .tag-chip.active {
            background: #7C3AED;
            color: #ffffff;
            border-color: #7C3AED;
        }

        @media (max-width: 1024px) {
            .padd-grid {
                grid-template-columns: 1fr;
            }
            .grid-3-col, .grid-4-col {
                grid-template-columns: 1fr 1fr;
            }
        }
        @media (max-width: 640px) {
            .grid-3-col, .grid-4-col {
                grid-template-columns: 1fr;
            }
            .padd-topbar-header {
                flex-direction: column;
                align-items: flex-start;
                gap: 14px;
            }
            .padd-header-actions {
                width: 100%;
            }
            .btn-padd-discard, .btn-padd-save {
                flex: 1;
                text-align: center;
                justify-content: center;
            }
        }
    
        /* === ULTRA-PREMIUM GLASSMORPHIC ADMIN THEME & HIGHLIGHTS STYLING === */
        .admin-content {
            padding: 1.25rem 1.5rem 2rem !important;
            overflow-x: hidden !important;
            box-sizing: border-box !important;
        }

        .padd-container {
            width: 100%;
            max-width: 100% !important;
            margin: 0 auto;
            box-sizing: border-box;
        }
        
        .padd-card {
            background: rgba(255, 255, 255, 0.88) !important;
            backdrop-filter: blur(16px) saturate(180%) !important;
            -webkit-backdrop-filter: blur(16px) saturate(180%) !important;
            border: 1.5px solid rgba(255, 255, 255, 0.6) !important;
            box-shadow: 0 8px 24px -4px rgba(99, 102, 241, 0.06), 0 2px 8px rgba(0, 0, 0, 0.02) !important;
            border-radius: 18px !important;
            padding: 18px 22px !important;
            box-sizing: border-box !important;
            transition: transform 0.2s ease, box-shadow 0.2s ease;
        }

        .padd-card:hover {
            box-shadow: 0 14px 36px -5px rgba(99, 102, 241, 0.12), 0 6px 16px rgba(0, 0, 0, 0.04) !important;
        }

        /* Product Highlights Card Styles matching mockup */
        .padd-highlights-card {
            border: 1.5px solid rgba(139, 92, 246, 0.22) !important;
        }

        .highlight-items-list {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .highlight-row-item {
            display: flex;
            align-items: center;
            gap: 12px;
            background: #FFFFFF;
            border: 1.5px solid #F1F3F5;
            padding: 8px 14px;
            border-radius: 14px;
            transition: all 0.2s ease;
        }

        .highlight-row-item:hover {
            border-color: #C4B5FD;
            box-shadow: 0 4px 12px rgba(124, 58, 237, 0.06);
            transform: translateX(2px);
        }

        .hl-drag-handle {
            color: #9CA3AF;
            cursor: grab;
            font-size: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 2px 4px;
        }

        .hl-drag-handle:hover {
            color: #6B7280;
        }

        .hl-feature-icon {
            width: 34px;
            height: 34px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
            flex-shrink: 0;
        }

        .hl-input-field {
            flex: 1;
            border: none !important;
            outline: none !important;
            background: transparent !important;
            font-size: 13.5px !important;
            font-weight: 500 !important;
            color: #1F2937 !important;
            padding: 6px 4px !important;
            font-family: inherit !important;
        }

        .hl-input-field::placeholder {
            color: #9CA3AF !important;
        }

        .hl-delete-btn {
            background: transparent;
            border: none;
            color: #EF4444;
            opacity: 0.6;
            cursor: pointer;
            padding: 6px;
            font-size: 15px;
            border-radius: 8px;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .hl-delete-btn:hover {
            opacity: 1;
            background: #FEE2E2;
            color: #DC2626;
        }

        .btn-add-highlight {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #FFFFFF;
            border: 1.5px dashed #C4B5FD;
            color: #7C3AED;
            font-size: 13px;
            font-weight: 700;
            padding: 8px 18px;
            border-radius: 12px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .btn-add-highlight:hover {
            background: #F5F3FF;
            border-color: #7C3AED;
            transform: translateY(-1px);
        }



    </style>
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="admin-main">

    <main class="admin-content" role="main">
        <div class="padd-container">

            <!-- Breadcrumbs -->
            <div class="padd-breadcrumbs">
                <a href="<?= base_url('admin/dashboard.php') ?>"><i class="fas fa-home"></i> Home</a>
                <i class="fas fa-chevron-right" style="font-size: 10px; opacity: 0.5;"></i>
                <a href="<?= base_url('admin/products.php') ?>">Products</a>
                <i class="fas fa-chevron-right" style="font-size: 10px; opacity: 0.5;"></i>
                <span class="curr">Add New Product</span>
            </div>

            <!-- Top Header Action Bar -->
            <div class="padd-topbar-header">
                <div class="padd-title-group">
                    <div class="padd-title-icon-box"><i class="fas fa-box-open"></i></div>
                    <div>
                        <h1 class="padd-title-h1">Add New Product</h1>
                        <p class="padd-title-sub">Create a new product and add it to your catalog</p>
                    </div>
                </div>

                <div class="padd-header-actions">
                    <a href="<?= base_url('admin/products.php') ?>" class="btn-padd-discard">Discard</a>
                    <button type="submit" form="singleProductForm" class="btn-padd-save">
                        <i class="fas fa-save"></i> Save Product
                    </button>
                </div>
            </div>

            <?php if (!empty($error)): ?>
                <div class="alert alert-danger" style="background: #fde8e8; border: 1px solid #f8b4b4; color: #9b1c1c; padding: 12px 18px; border-radius: 12px; font-size: 13.5px;">
                    <i class="fas fa-exclamation-circle"></i> <?= e($error) ?>
                </div>
            <?php endif; ?>

            <!-- Form Start -->
            <form action="<?= base_url('admin/product-add.php') ?>" method="POST" enctype="multipart/form-data" id="singleProductForm">
                <?= csrf_field() ?>
                <input type="hidden" name="save_product" value="1">
                <input type="hidden" name="cloudinary_secure_url" id="cloudinarySecureUrl">
                <input type="hidden" name="cloudinary_public_id" id="cloudinaryPublicId">

                <div class="padd-grid">
                    
                    <!-- Left Column (2fr) -->
                    <div class="padd-col-left">
                        
                        <!-- 1. Basic Information Card -->
                        <div class="padd-card">
                            <div class="padd-card-header">
                                <div class="padd-card-title-left">
                                    <div class="padd-card-icon"><i class="fas fa-archive"></i></div>
                                    <div>
                                        <h2 class="padd-card-title">Basic Information</h2>
                                        <p class="padd-card-sub">Enter the primary details of your product</p>
                                    </div>
                                </div>

                                <button type="button" class="btn-add-multiple-items" onclick="promptBulkItems()">
                                    <i class="fas fa-plus"></i> Add Multiple Items
                                </button>
                            </div>

                            <!-- Product Name * with Live Spell Correction -->
                            <div class="padd-field-group">
                                <div style="display: flex; align-items: center; justify-content: space-between;">
                                    <label class="padd-label" for="pName" style="margin-bottom: 0;">Product Name <span class="req">*</span></label>
                                    <span id="spellCheckBadge" style="display: none; font-size: 11.5px; font-weight: 700; color: #10B981; background: #ECFDF5; border: 1px solid #A7F3D0; padding: 2px 10px; border-radius: 50px;">
                                        <i class="fas fa-magic"></i> Spelling Auto-Corrected
                                    </span>
                                </div>
                                <div class="padd-input-wrap" style="position: relative; margin-top: 6px;">
                                    <i class="fas fa-tag field-icon"></i>
                                    <input type="text" name="name" id="pName" placeholder="e.g. Embroidered Royal Kurti" required oninput="handleProductNameInput(this.value)" onblur="autoCorrectSpellNameNow(this.value)">
                                    <span id="spellSuggestionPill" style="display: none; position: absolute; right: 12px; top: 50%; transform: translateY(-50%); font-size: 11.5px; color: #7C3AED; background: #F3EDFF; border: 1px solid #DDD6FE; padding: 3px 10px; border-radius: 8px; cursor: pointer;" onclick="acceptSpellSuggestion()">
                                        <i class="fas fa-check-circle"></i> <span id="spellSuggestionText"></span>
                                    </span>
                                </div>
                            </div>

                            <!-- 3 Columns: SKU *, Category *, Brand -->
                            <div class="grid-3-col">
                                <div class="padd-field-group">
                                    <label class="padd-label" for="pSku">
                                        SKU (Unique Code) <span class="req">*</span>
                                        <button type="button" onclick="handleCategorySelect()" style="margin-left: 8px; background: none; border: 1px solid #C59B27; border-radius: 6px; padding: 2px 8px; font-size: 11px; font-weight: 600; color: #B68620; cursor: pointer; display: inline-flex; align-items: center; gap: 4px;">
                                            <i class="fas fa-magic"></i> Auto SKU
                                        </button>
                                    </label>
                                    <div class="padd-input-wrap">
                                        <i class="fas fa-barcode field-icon"></i>
                                        <input type="text" name="sku" id="pSku" placeholder="Select category to generate 12-digit SKU" required>
                                    </div>
                                </div>

                                <div class="padd-field-group">
                                    <label class="padd-label" for="pCategory">Category <span class="req">*</span></label>
                                    <div class="padd-input-wrap">
                                        <i class="fas fa-th-large field-icon"></i>
                                        <select name="category_id" id="pCategory" required onchange="handleCategorySelect(this)">
                                            <option value="">Select Category</option>
                                            <?php foreach ($categories as $cat): ?>
                                                <option value="<?= $cat['id'] ?>" data-name="<?= e($cat['name']) ?>"><?= e($cat['name']) ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </div>
                                </div>

                                <div class="padd-field-group">
                                    <label class="padd-label" for="pBrand">Brand</label>
                                    <div class="padd-input-wrap">
                                        <i class="fas fa-copyright field-icon"></i>
                                        <input type="text" name="brand" id="pBrand" value="Thread & Tale" placeholder="e.g. Thread & Tale">
                                    </div>
                                </div>
                            </div>

                            <!-- Short Summary (Highlights) * -->
                            <div class="padd-field-group" style="margin-bottom: 0;">
                                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 7px;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <label class="padd-label" for="pSummary" style="margin: 0;">Short Summary (Highlights) <span class="req">*</span></label>
                                        <button type="button" onclick="triggerAiSummary()" id="aiGenBtn" style="background: linear-gradient(135deg, #FAF3E6 0%, #F5ECE0 100%); border: 1px solid #D6BA95; color: #9D7524; font-size: 11px; font-weight: 700; padding: 2px 8px; border-radius: 8px; cursor: pointer; display: inline-flex; align-items: center; gap: 4px; transition: all 0.2s;" title="Regenerate with AI">
                                            <i class="fas fa-magic"></i> AI Generate
                                        </button>
                                    </div>
                                    <span id="summaryCounter" style="font-size: 11.5px; color: #9e8975;">0/150</span>
                                </div>
                                <div class="padd-input-wrap">
                                    <i class="fas fa-file-alt field-icon"></i>
                                    <input type="text" name="short_summary" id="pSummary" maxlength="150" placeholder="e.g. Premium quality, Soft fabric, Perfect for festive wear" required oninput="document.getElementById('summaryCounter').textContent = this.value.length + '/150'">
                                </div>
                            </div>

                        </div>

                        <!-- 2. Pricing & Stock Card -->
                        <div class="padd-card">
                            <div class="padd-card-header">
                                <div class="padd-card-title-left">
                                    <div class="padd-card-icon"><i class="fas fa-cube"></i></div>
                                    <div>
                                        <h2 class="padd-card-title">Pricing & Stock</h2>
                                        <p class="padd-card-sub">Set pricing and inventory details</p>
                                    </div>
                                </div>
                            </div>

                            <div class="grid-4-col">
                                <div class="padd-field-group">
                                    <label class="padd-label" for="pRegPrice">Regular Price (₹) <span class="req">*</span></label>
                                    <div class="padd-input-wrap">
                                        <i class="fas fa-rupee-sign field-icon"></i>
                                        <input type="number" step="0.01" min="0" name="regular_price" id="pRegPrice" placeholder="0.00" required oninput="calcDiscount()">
                                    </div>
                                </div>

                                <div class="padd-field-group">
                                    <label class="padd-label" for="pSalePrice">Sale / Original Price (₹)</label>
                                    <div class="padd-input-wrap">
                                        <i class="fas fa-tag field-icon"></i>
                                        <input type="number" step="0.01" min="0" name="sale_price" id="pSalePrice" placeholder="0.00" oninput="calcDiscount()">
                                    </div>
                                </div>

                                <div class="padd-field-group">
                                    <label class="padd-label" for="pSellingPrice">Selling Price (₹) <span class="req">*</span></label>
                                    <div class="padd-input-wrap">
                                        <i class="fas fa-rupee-sign field-icon"></i>
                                        <input type="number" step="0.01" min="0" name="selling_price" id="pSellingPrice" placeholder="0.00" required>
                                    </div>
                                </div>

                                <div class="padd-field-group">
                                    <label class="padd-label" for="pStock">Stock Quantity <span class="req">*</span></label>
                                    <div class="padd-input-wrap">
                                        <i class="fas fa-boxes field-icon"></i>
                                        <input type="number" min="0" name="stock_quantity" id="pStock" value="50" placeholder="0" required>
                                    </div>
                                </div>
                            </div>

                            <div class="padd-tip-box" id="discountTipBox">
                                <i class="fas fa-lightbulb"></i>
                                <span id="discountTipText">If you are running a discount, set the original price higher than the selling price.</span>
                            </div>

                        </div>

                        <!-- 3. Sizes & Variants Card -->
                        <div class="padd-card">
                            <div class="padd-card-header">
                                <div class="padd-card-title-left">
                                    <div class="padd-card-icon"><i class="fas fa-tshirt"></i></div>
                                    <div>
                                        <h2 class="padd-card-title">Sizes &amp; Variants</h2>
                                        <p class="padd-card-sub">Select available sizes for this product</p>
                                    </div>
                                </div>

                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <span style="font-size: 12.5px; font-weight: 600; color: #4a3b2c;">Enable Size Variants</span>
                                    <label class="switch-toggle">
                                        <input type="checkbox" name="enable_variants" id="enableVariantsToggle" value="1" checked onchange="toggleVariantsUI(this.checked)">
                                        <span class="switch-slider"></span>
                                    </label>
                                </div>
                            </div>

                            <!-- Variant container visible by default with sizes S, M, L, XL, XXL -->
                            <div id="variantsContainer" style="display: block;">
                                <div class="size-pills-row">
                                    <?php foreach (['S', 'M', 'L', 'XL', 'XXL'] as $sz): ?>
                                        <label class="size-pill-label">
                                            <input type="checkbox" name="sizes[]" value="<?= $sz ?>" onchange="toggleSizeStockBox('<?= $sz ?>', this.checked)">
                                            <span><?= $sz ?></span>
                                        </label>
                                    <?php endforeach; ?>

                                    <button type="button" class="btn-custom-size" onclick="addCustomSizePrompt()">
                                        <i class="fas fa-plus"></i> Custom Size
                                    </button>
                                </div>

                                <!-- Dynamic price & stock inputs per size -->
                                <div class="variant-stock-grid" id="variantStockGrid">
                                    <?php foreach (['S', 'M', 'L', 'XL', 'XXL'] as $sz): ?>
                                        <div class="variant-stock-item" id="stockBox_<?= $sz ?>" style="display: none;">
                                            <div class="variant-stock-title"><i class="fas fa-tag" style="color:#B68620; font-size:10px;"></i> Size <?= $sz ?></div>
                                            <div class="variant-input-group">
                                                <label class="variant-input-label">Price (₹)</label>
                                                <input type="number" step="0.01" min="0" name="variant_price[<?= $sz ?>]" id="variantPrice_<?= $sz ?>" class="variant-price-input" placeholder="₹0.00" data-size="<?= $sz ?>" data-user-edited="false" oninput="onSizePriceManualChange('<?= $sz ?>')">
                                            </div>
                                            <div class="variant-input-group" style="margin-bottom:0;">
                                                <label class="variant-input-label">Stock Qty</label>
                                                <input type="number" min="0" name="variant_stock[<?= $sz ?>]" id="variantStock_<?= $sz ?>" value="10" class="variant-stock-input" oninput="recalcTotalVariantStock()">
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                        </div>

                        <!-- 3b. Color Variants Card matching Mockup -->
                        <div class="padd-card">
                            <div class="padd-card-header" style="align-items: center; margin-bottom: 16px;">
                                <div class="padd-card-title-left">
                                    <div class="padd-card-icon" style="background: #EDE9FE; color: #7C3AED;"><i class="fas fa-palette"></i></div>
                                    <div>
                                        <h2 class="padd-card-title" style="font-size: 19px; font-weight: 800;">Color Variants</h2>
                                        <p class="padd-card-sub" style="font-size: 12.5px;">Add and manage product color options with live preview</p>
                                    </div>
                                </div>
                                <button type="button" class="btn-padd-save" onclick="handleUserAddColorVariantClick()" style="padding: 9px 20px; font-size: 13.5px; border-radius: 12px; background: linear-gradient(135deg, #8B5CF6 0%, #6D28D9 100%);">
                                    <i class="fas fa-plus"></i> Add Color Variant
                                </button>
                            </div>

                            <div id="colorsContainer" style="display: flex; flex-direction: column; gap: 12px;">
                                <!-- Dynamic Color Variant rows will appear here when added by admin or AI -->
                            </div>
                        </div>

                        <!-- 4. Product Description Card with Interactive WYSIWYG Editor -->
                        <div class="padd-card">
                            <div class="padd-card-header" style="margin-bottom: 14px;">
                                <div class="padd-card-title-left">
                                    <div class="padd-card-icon" style="background: #EDE9FE; color: #7C3AED;"><i class="fas fa-file-invoice"></i></div>
                                    <div>
                                        <h2 class="padd-card-title">Product Description</h2>
                                        <p class="padd-card-sub">Write detailed information about your product</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Interactive Formatting Toolbar matching mockup -->
                            <div class="desc-editor-container">
                                <div class="desc-toolbar">
                                    <select class="desc-paragraph-select" onchange="formatDoc('formatBlock', this.value); this.selectedIndex=0;" title="Text Format">
                                        <option value="p">Paragraph</option>
                                        <option value="h1">Heading 1</option>
                                        <option value="h2">Heading 2</option>
                                        <option value="h3">Heading 3</option>
                                        <option value="blockquote">Quote Block</option>
                                    </select>
                                    
                                    <span class="desc-toolbar-divider"></span>
                                    
                                    <button type="button" class="desc-tool-btn" id="btnBold" title="Bold (Ctrl+B)" onclick="formatDoc('bold')">
                                        <i class="fas fa-bold"></i>
                                    </button>
                                    <button type="button" class="desc-tool-btn" id="btnItalic" title="Italic (Ctrl+I)" onclick="formatDoc('italic')">
                                        <i class="fas fa-italic"></i>
                                    </button>
                                    <button type="button" class="desc-tool-btn" id="btnUnderline" title="Underline (Ctrl+U)" onclick="formatDoc('underline')">
                                        <i class="fas fa-underline"></i>
                                    </button>
                                    
                                    <span class="desc-toolbar-divider"></span>
                                    
                                    <button type="button" class="desc-tool-btn" title="Bullet List" onclick="formatDoc('insertUnorderedList')">
                                        <i class="fas fa-list-ul"></i>
                                    </button>
                                    <button type="button" class="desc-tool-btn" title="Numbered List" onclick="formatDoc('insertOrderedList')">
                                        <i class="fas fa-list-ol"></i>
                                    </button>
                                    
                                    <span class="desc-toolbar-divider"></span>
                                    
                                    <button type="button" class="desc-tool-btn" title="Insert Link" onclick="insertLinkInDoc()">
                                        <i class="fas fa-link"></i>
                                    </button>
                                    <button type="button" class="desc-tool-btn" title="Insert Image" onclick="insertImageInDoc()">
                                        <i class="fas fa-image"></i>
                                    </button>
                                    <button type="button" class="desc-tool-btn" title="Code Format" onclick="formatCodeBlock()">
                                        <i class="fas fa-code"></i>
                                    </button>
                                </div>

                                <!-- Live Rich Editable Content Area -->
                                <div class="desc-wysiwyg-content" id="wysiwygEditor" contenteditable="true" placeholder="Write detailed product description..." oninput="syncEditorToTextarea()">Indulge in effortless sophistication with the Royal Collection. Cut from superior hand-picked textiles, this piece balances modern comfort with classical grandeur.</div>
                                
                                <!-- Hidden form textarea synchronized for PHP $_POST['description'] -->
                                <textarea name="description" id="descriptionInput" style="display: none;">Indulge in effortless sophistication with the Royal Collection. Cut from superior hand-picked textiles, this piece balances modern comfort with classical grandeur.</textarea>
                            </div>
                        </div>

                        <!-- 5. Product Highlights Card (Matches mockup exactly with drag grip, icons, trash, + Add Highlight, Max 10) -->
                        <div class="padd-card padd-highlights-card" id="highlightsCard">
                            <div class="padd-card-header">
                                <div class="padd-card-title-left">
                                    <div class="padd-card-icon" style="background: linear-gradient(135deg, rgba(139, 92, 246, 0.15), rgba(168, 85, 247, 0.2)); color: #7C3AED;">
                                        <i class="fas fa-star"></i>
                                    </div>
                                    <div>
                                        <h2 class="padd-card-title">Product Highlights</h2>
                                        <p class="padd-card-sub">Add key features of this product (shown on product page)</p>
                                    </div>
                                </div>
                                <span class="highlight-count-pill" id="highlightCounterBadge" style="font-size: 12px; font-weight: 700; color: #7C3AED; background: #F3E8FF; padding: 4px 10px; border-radius: 9999px;">
                                    <i class="fas fa-list-check" style="margin-right: 4px;"></i> <span id="highlightCountNumber">6</span>/10 Highlights
                                </span>
                            </div>

                            <div class="highlight-items-list" id="highlightItemsList">
                                <!-- Default Item 1 -->
                                <div class="highlight-row-item">
                                    <div class="hl-drag-handle" title="Drag to reorder"><i class="fas fa-grip-vertical"></i></div>
                                    <div class="hl-feature-icon" style="background: #EDE9FE; color: #7C3AED;"><i class="fas fa-seedling"></i></div>
                                    <input type="text" name="highlights[]" class="hl-input-field" value="Premium Cotton Fabric" placeholder="e.g. 100% Pure Organic Cotton" maxlength="120" oninput="updateHighlightCounter()">
                                    <button type="button" class="hl-delete-btn" onclick="removeHighlightRow(this)" title="Delete highlight"><i class="fas fa-trash-alt"></i></button>
                                </div>

                                <!-- Default Item 2 -->
                                <div class="highlight-row-item">
                                    <div class="hl-drag-handle" title="Drag to reorder"><i class="fas fa-grip-vertical"></i></div>
                                    <div class="hl-feature-icon" style="background: #E0E7FF; color: #4F46E5;"><i class="fas fa-feather-alt"></i></div>
                                    <input type="text" name="highlights[]" class="hl-input-field" value="Comfortable Regular Fit" placeholder="e.g. Breathable tailored silhouette" maxlength="120" oninput="updateHighlightCounter()">
                                    <button type="button" class="hl-delete-btn" onclick="removeHighlightRow(this)" title="Delete highlight"><i class="fas fa-trash-alt"></i></button>
                                </div>

                                <!-- Default Item 3 -->
                                <div class="highlight-row-item">
                                    <div class="hl-drag-handle" title="Drag to reorder"><i class="fas fa-grip-vertical"></i></div>
                                    <div class="hl-feature-icon" style="background: #FCE7F3; color: #DB2777;"><i class="fas fa-palette"></i></div>
                                    <input type="text" name="highlights[]" class="hl-input-field" value="Elegant Solid Color Palette" placeholder="e.g. Vibrant rich color contrast" maxlength="120" oninput="updateHighlightCounter()">
                                    <button type="button" class="hl-delete-btn" onclick="removeHighlightRow(this)" title="Delete highlight"><i class="fas fa-trash-alt"></i></button>
                                </div>

                                <!-- Default Item 4 -->
                                <div class="highlight-row-item">
                                    <div class="hl-drag-handle" title="Drag to reorder"><i class="fas fa-grip-vertical"></i></div>
                                    <div class="hl-feature-icon" style="background: #FEF3C7; color: #D97706;"><i class="fas fa-tshirt"></i></div>
                                    <input type="text" name="highlights[]" class="hl-input-field" value="Half Sleeve Design" placeholder="e.g. Modern collar & placket" maxlength="120" oninput="updateHighlightCounter()">
                                    <button type="button" class="hl-delete-btn" onclick="removeHighlightRow(this)" title="Delete highlight"><i class="fas fa-trash-alt"></i></button>
                                </div>

                                <!-- Default Item 5 -->
                                <div class="highlight-row-item">
                                    <div class="hl-drag-handle" title="Drag to reorder"><i class="fas fa-grip-vertical"></i></div>
                                    <div class="hl-feature-icon" style="background: #CCFBF1; color: #0D9488;"><i class="fas fa-soap"></i></div>
                                    <input type="text" name="highlights[]" class="hl-input-field" value="Easy Machine Wash Care" placeholder="e.g. Hand & gentle machine wash" maxlength="120" oninput="updateHighlightCounter()">
                                    <button type="button" class="hl-delete-btn" onclick="removeHighlightRow(this)" title="Delete highlight"><i class="fas fa-trash-alt"></i></button>
                                </div>

                                <!-- Default Item 6 -->
                                <div class="highlight-row-item">
                                    <div class="hl-drag-handle" title="Drag to reorder"><i class="fas fa-grip-vertical"></i></div>
                                    <div class="hl-feature-icon" style="background: #DCFCE7; color: #16A34A;"><i class="fas fa-shield-alt"></i></div>
                                    <input type="text" name="highlights[]" class="hl-input-field" value="Perfect for Casual & Festive Wear" placeholder="e.g. Durable double-stitched hem" maxlength="120" oninput="updateHighlightCounter()">
                                    <button type="button" class="hl-delete-btn" onclick="removeHighlightRow(this)" title="Delete highlight"><i class="fas fa-trash-alt"></i></button>
                                </div>
                            </div>

                            <!-- Bottom Action Row with "+ Add Highlight" and "Max 10 highlights" -->
                            <div class="highlight-bottom-actions" style="display: flex; align-items: center; justify-content: space-between; margin-top: 16px; padding-top: 14px; border-top: 1px dashed rgba(139, 92, 246, 0.2);">
                                <button type="button" class="btn-add-highlight" id="btnAddHighlight" onclick="addNewHighlightRow()">
                                    <i class="fas fa-plus" style="margin-right: 6px;"></i> Add Highlight
                                </button>
                                <span class="highlight-max-hint" style="font-size: 12px; color: #8C7866; font-weight: 500;">
                                    <i class="fas fa-info-circle" style="color: #7C3AED; margin-right: 4px;"></i> Max 10 highlights
                                </span>
                            </div>
                        </div>

                    </div>

                    <!-- Right Column (1fr) -->
                    <div class="padd-col-right">
                        
                        <!-- 1. Product Images Card -->
                        <div class="padd-card">
                            <div class="padd-card-header" style="margin-bottom: 14px;">
                                <div class="padd-card-title-left">
                                    <div class="padd-card-icon"><i class="fas fa-image"></i></div>
                                    <div>
                                        <h2 class="padd-card-title">Product Images</h2>
                                        <p class="padd-card-sub">Upload high quality images to showcase your product</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Cloud Upload Dropzone with Multiple Image Support -->
                            <div class="padd-dropzone" id="imageDropzone" onclick="document.getElementById('multiImageInput').click();">
                                <div class="padd-dropzone-cloud-icon"><i class="fas fa-cloud-upload-alt"></i></div>
                                <div class="padd-dropzone-title">Drag &amp; Drop Multiple Images Here</div>
                                <div class="padd-dropzone-title" style="font-weight: 500; font-size: 12px; margin-top: 2px;">
                                    or <span class="click-browse" style="font-weight: 700; text-decoration: underline;">browse multiple files</span>
                                </div>
                                <div class="padd-dropzone-sub" style="margin-top: 6px;">
                                    <i class="fas fa-check-circle" style="color: #10B981;"></i> Supports multiple: JPG, PNG, WebP | Max: 5MB
                                </div>
                            </div>
                            <input type="file" id="multiImageInput" style="display: none;" multiple accept="image/*" onchange="handleMultiImageSelect(this)">
                            <input type="hidden" name="primary_image_index" id="primaryImageIndex" value="0">

                            <!-- Top action bar above gallery preview -->
                            <div id="galleryActionsBar" style="display: none; align-items: center; justify-content: space-between; margin-top: 14px; padding: 6px 4px;">
                                <span style="font-size: 12px; font-weight: 700; color: #4B5563;">
                                    <i class="fas fa-images" style="color: #7C3AED; margin-right: 4px;"></i> Uploaded (<span id="galleryUploadedCount">0</span> images)
                                </span>
                                <button type="button" onclick="document.getElementById('multiImageInput').click();" style="background: #F3E8FF; border: 1px dashed #A78BFA; color: #6D28D9; font-size: 11.5px; font-weight: 700; padding: 4px 10px; border-radius: 8px; cursor: pointer; display: inline-flex; align-items: center; gap: 5px;">
                                    <i class="fas fa-plus"></i> Add More
                                </button>
                            </div>

                            <!-- Gallery Preview Grid matching mockup 2 -->
                            <div class="padd-gallery-preview-grid" id="galleryPreviewGrid">
                                <!-- Populated dynamically when user uploads or selects images -->
                            </div>
                        </div>

                        <!-- Product Status Default Values (Active, Featured, Reviews) -->
                        <input type="hidden" name="status" value="active">
                        <input type="hidden" name="is_featured" value="1">
                        <input type="hidden" name="allow_reviews" value="1">

                        <!-- 3. Additional Settings Card -->
                        <div class="padd-card">
                            <div class="padd-card-header" style="margin-bottom: 14px;">
                                <div class="padd-card-title-left">
                                    <div class="padd-card-icon"><i class="fas fa-sliders-h"></i></div>
                                    <div>
                                        <h2 class="padd-card-title">Additional Settings</h2>
                                        <p class="padd-card-sub">More options for your product</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Low Stock Threshold -->
                            <div class="padd-field-group">
                                <label class="padd-label" for="pLowStock">Low Stock Threshold</label>
                                <div class="padd-input-wrap">
                                    <i class="fas fa-exclamation-triangle field-icon" style="color: #d97706;"></i>
                                    <input type="number" min="1" name="low_stock_threshold" id="pLowStock" value="10">
                                </div>
                                <div style="font-size: 11px; color: #8c7866; margin-top: 4px;">Get notified when stock is below this number</div>
                            </div>

                            <!-- Tags (Optional) -->
                            <div class="padd-field-group" style="margin-bottom: 0;">
                                <label class="padd-label" for="pTags">Tags (Optional)</label>
                                <div class="padd-input-wrap">
                                    <i class="fas fa-tags field-icon"></i>
                                    <input type="text" name="tags" id="pTags" placeholder="e.g. designer, wedding, ethnic wear" autocomplete="off" list="fashionTagsList">
                                    <datalist id="fashionTagsList">
                                        <option value="Wedding Wear">
                                        <option value="Bridal Collection">
                                        <option value="Festive Edition">
                                        <option value="Ethnic Wear">
                                        <option value="Handcrafted Embroidery">
                                        <option value="Pure Silk">
                                        <option value="Georgette">
                                        <option value="Cotton Comfort">
                                        <option value="Traditional">
                                        <option value="Party Wear">
                                        <option value="Casual Chic">
                                        <option value="Summer Special">
                                        <option value="New Arrival">
                                        <option value="Best Seller">
                                        <option value="Trending">
                                        <option value="Handloom">
                                        <option value="Zari Work">
                                        <option value="Cocktail Evening">
                                    </datalist>
                                </div>
                                <div style="font-size: 11px; color: #8c7866; margin-top: 5px; display: flex; justify-content: space-between;">
                                    <span>Click tags below to auto-add:</span>
                                </div>
                                <!-- Clickable Luxury Clothing Tag Chips -->
                                <div class="fashion-tag-chips" style="display: flex; flex-wrap: wrap; gap: 6px; margin-top: 8px;">
                                    <span class="tag-chip" onclick="addTagChip('Wedding Wear')">+ Wedding</span>
                                    <span class="tag-chip" onclick="addTagChip('Festive Edition')">+ Festive</span>
                                    <span class="tag-chip" onclick="addTagChip('Ethnic Wear')">+ Ethnic</span>
                                    <span class="tag-chip" onclick="addTagChip('Pure Silk')">+ Pure Silk</span>
                                    <span class="tag-chip" onclick="addTagChip('Handcrafted')">+ Handcrafted</span>
                                    <span class="tag-chip" onclick="addTagChip('Zari Work')">+ Zari Work</span>
                                    <span class="tag-chip" onclick="addTagChip('Party Wear')">+ Party Wear</span>
                                    <span class="tag-chip" onclick="addTagChip('Casual Chic')">+ Casual</span>
                                    <span class="tag-chip" onclick="addTagChip('New Arrival')">+ New Arrival</span>
                                    <span class="tag-chip" onclick="addTagChip('Trending')">+ Trending</span>
                                    <span class="tag-chip" onclick="addTagChip('Summer Special')">+ Summer</span>
                                </div>
                            </div>

                        </div>

                    </div>

                </div>
            </form>

        </div>
    </main>
</div>

<script>
    // Tag Chip Adder Helper
    function addTagChip(tag) {
        var inp = document.getElementById('pTags');
        if (!inp) return;
        var curr = inp.value.trim();
        var existingTags = curr ? curr.split(',').map(function(t) { return t.trim(); }) : [];
        if (!existingTags.includes(tag)) {
            existingTags.push(tag);
            inp.value = existingTags.join(', ');
        }
    }

    // Product Name Live Spell Checker & AI Summary Handler
    var spellDebounceTimer = null;
    var currentSpellSuggestion = '';

    
    function promptBulkItems() {
        var items = prompt('Enter multiple item / variant names separated by commas (e.g. Cotton Shirt, Linen Kurti, Silk Sherwani):');
        if (items && items.trim()) {
            var pName = document.getElementById('pName');
            if (pName) {
                pName.value = items.trim();
                handleProductNameInput(pName.value);
            }
        }
    }

    function handleProductNameInput(val) {
        clearTimeout(spellDebounceTimer);
        var badge = document.getElementById('spellCheckBadge');
        var pill = document.getElementById('spellSuggestionPill');
        if (badge) badge.style.display = 'none';
        if (pill) pill.style.display = 'none';

        if (!val || val.trim().length < 3) return;

        // Debounce spell correction check
        spellDebounceTimer = setTimeout(function() {
            checkAndAutoCorrectSpelling(val);
        }, 800);

        // Also trigger summary AI debounce
        debounceAiSummary(val);
    }

    function checkAndAutoCorrectSpelling(val) {
        if (!val || val.trim().length < 2) return;

        fetch('<?= base_url("api/v1/ai/spell_check_product_name.php") ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: 'name=' + encodeURIComponent(val)
        })
        .then(function(res) { return res.json(); })
        .then(function(data) {
            if (data && data.success && data.has_correction && data.corrected) {
                var nameInput = document.getElementById('pName');
                var badge = document.getElementById('spellCheckBadge');
                var pill = document.getElementById('spellSuggestionPill');
                var text = document.getElementById('spellSuggestionText');

                currentSpellSuggestion = data.corrected;

                // If user stopped typing, auto-replace smoothly
                if (nameInput && nameInput.value.trim().toLowerCase() === val.trim().toLowerCase()) {
                    nameInput.value = data.corrected;
                    if (badge) {
                        badge.style.display = 'inline-flex';
                        setTimeout(function() { badge.style.display = 'none'; }, 3000);
                    }
                    // Trigger summary update with clean spelling
                    triggerAiSummary();
                } else if (pill && text) {
                    text.textContent = 'Fix to: ' + data.corrected;
                    pill.style.display = 'inline-flex';
                }
            }
        })
        .catch(function(err) { console.error('Spellcheck error:', err); });
    }

    function autoCorrectSpellNameNow(val) {
        if (!val || val.trim().length < 2) return;
        checkAndAutoCorrectSpelling(val);
    }

    function acceptSpellSuggestion() {
        if (currentSpellSuggestion) {
            var nameInput = document.getElementById('pName');
            var pill = document.getElementById('spellSuggestionPill');
            var badge = document.getElementById('spellCheckBadge');

            if (nameInput) nameInput.value = currentSpellSuggestion;
            if (pill) pill.style.display = 'none';
            if (badge) {
                badge.style.display = 'inline-flex';
                setTimeout(function() { badge.style.display = 'none'; }, 2500);
            }
            triggerAiSummary();
        }
    }

    // AI Auto-Generated Summary & Description Engine
    var aiDebounceTimer = null;
    function debounceAiSummary(val) {
        clearTimeout(aiDebounceTimer);
        if (!val || val.trim().length < 3) return;
        aiDebounceTimer = setTimeout(function() {
            triggerAiSummary();
        }, 600);
    }

    function triggerAiSummary() {
        var nameInput = document.getElementById('pName');
        var val = nameInput ? nameInput.value.trim() : '';
        if (!val || val.length < 3) return;

        var btn = document.getElementById('aiGenBtn');
        var summaryInput = document.getElementById('pSummary');
        var descInput = document.getElementById('descriptionInput');
        var counter = document.getElementById('summaryCounter');

        if (btn) {
            btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating...';
            btn.style.opacity = '0.7';
        }

        var catSel = document.getElementById('pCategory');
        var catName = (catSel && catSel.selectedIndex > 0) ? catSel.options[catSel.selectedIndex].text : '';

        fetch('<?= base_url("api/v1/ai/generate_summary.php") ?>?name=' + encodeURIComponent(val) + '&category=' + encodeURIComponent(catName))
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data && data.success && data.summary) {
                    if (summaryInput) {
                        summaryInput.value = data.summary;
                        if (counter) counter.textContent = data.summary.length + '/150';
                        summaryInput.style.borderColor = '#10B981';
                        setTimeout(function() { summaryInput.style.borderColor = ''; }, 1200);
                    }
                    if (descInput) {
                        var editor = document.getElementById('wysiwygEditor');
                        if (editor && (!editor.textContent || editor.textContent.trim() === '' || editor.textContent.includes('Indulge in effortless sophistication'))) {
                            editor.innerHTML = '<p>' + (data.description || '') + '</p>';
                            descInput.value = editor.innerHTML;
                        } else if (!descInput.value || descInput.value.trim() === '') {
                            descInput.value = data.description || '';
                            if (editor) editor.innerHTML = '<p>' + descInput.value + '</p>';
                        }
                    }
                }
            })
            .catch(function(e) {
                console.error('AI Summary generation error:', e);
            })
            .finally(function() {
                if (btn) {
                    btn.innerHTML = '<i class="fas fa-magic"></i> AI Generate';
                    btn.style.opacity = '1';
                }
            });
    }

    // Automatic Category-Based 12-Character Unique SKU Generation
    // Triggered ONLY when a Category is selected (not on typing product name)
    function handleCategorySelect(sel) {
        if (!sel) sel = document.getElementById('pCategory');
        if (!sel) return;

        var opt = sel.options ? sel.options[sel.selectedIndex] : null;
        var catName = opt ? (opt.getAttribute('data-name') || opt.text || '') : '';
        var catVal = sel.value || '';
        var skuInput = document.getElementById('pSku');
        if (!skuInput) return;

        // If no category selected, do not show any SKU code
        if (!catVal || catName.includes('Select') || catName.trim() === '') {
            skuInput.value = '';
            skuInput.placeholder = 'Select category to generate 12-digit SKU';
            if (sel && sel.tagName === 'SELECT') {
                sel.focus();
                sel.style.borderColor = '#C59B27';
                setTimeout(function() { sel.style.borderColor = ''; }, 1200);
            }
            return;
        }

        var catLower = catName.toLowerCase().trim();
        var prefix = '';

        // Detect 3-letter prefix solely from selected Category
        if (catLower.includes('blazer') || catLower.includes('balesar') || catLower.includes('coat')) prefix = 'BLZ';
        else if (catLower.includes('kurti') || catLower.includes('kurta')) prefix = 'KUR';
        else if (catLower.includes('tishrt') || catLower.includes('t-shirt') || catLower.includes('tshirt') || catLower.includes('polo')) prefix = 'TSH';
        else if (catLower.includes('saree') || catLower.includes('sari')) prefix = 'SAR';
        else if (catLower.includes('lehenga') || catLower.includes('choli')) prefix = 'LEH';
        else if (catLower.includes('shirt')) prefix = 'SHT';
        else if (catLower.includes('dress') || catLower.includes('gown')) prefix = 'DRS';
        else if (catLower.includes('suit')) prefix = 'SUT';
        else if (catLower.includes('tradition') || catLower.includes('ethnic')) prefix = 'TRA';
        else if (catLower.includes('shoe') || catLower.includes('footwear') || catLower.includes('jooti')) prefix = 'SHO';
        else if (catLower.includes('bag') || catLower.includes('purse') || catLower.includes('clutch')) prefix = 'BAG';
        else if (catLower.includes('kid') || catLower.includes('child')) prefix = 'KID';
        else if (catLower.includes('women') || catLower.includes('woman')) prefix = 'WOM';
        else if (catLower.includes('men') || catLower.includes('man')) prefix = 'MEN';
        else {
            var cleanCat = catName.replace(/[^a-zA-Z]/g, '').toUpperCase();
            prefix = cleanCat.substring(0, 3);
        }

        if (!prefix || prefix.length < 3) {
            prefix = ((prefix || 'TTX') + 'XXX').substring(0, 3);
        }
        prefix = prefix.toUpperCase();

        var year = new Date().getFullYear();

        // Visual loading feedback
        skuInput.style.borderColor = '#C59B27';
        skuInput.style.background = '#FAF7EE';

        // Query server for exact 12-character unique sequence (e.g. BLZ-2026-003)
        var apiEndpoints = [
            '../api/v1/sku/generate.php',
            '/api/v1/sku/generate.php',
            (window.BASE_URL ? window.BASE_URL.replace(/\/+$/, '') : window.location.origin) + '/api/v1/sku/generate.php'
        ];

        function tryFetchSku(idx) {
            if (idx >= apiEndpoints.length) {
                // Offline fallback: exactly 12 characters (3 + 1 + 4 + 1 + 3 = 12)
                skuInput.value = prefix + '-' + year + '-001';
                skuInput.style.borderColor = '';
                skuInput.style.background = '';
                return;
            }
            var endpoint = apiEndpoints[idx];
            if (!endpoint) return tryFetchSku(idx + 1);

            var queryParams = '?category_name=' + encodeURIComponent(catName) +
                              '&prefix=' + encodeURIComponent(prefix) +
                              '&t=' + Date.now();

            fetch(endpoint + queryParams)
                .then(function(r) {
                    if (!r.ok) throw new Error('HTTP ' + r.status);
                    return r.json();
                })
                .then(function(data) {
                    if (data && data.sku) {
                        skuInput.value = data.sku;
                        skuInput.style.borderColor = '#10B981';
                        skuInput.style.background = '#F0FDF4';
                        setTimeout(function() {
                            skuInput.style.borderColor = '';
                            skuInput.style.background = '';
                        }, 1200);
                    }
                })
                .catch(function() {
                    tryFetchSku(idx + 1);
                });
        }

        tryFetchSku(0);
    }

    // Attach automated category event listeners ONLY (never on typing product name)
    document.addEventListener('DOMContentLoaded', function() {
        var catSel = document.getElementById('pCategory');
        if (catSel) {
            catSel.addEventListener('change', function() { handleCategorySelect(this); });
            // Only trigger if an actual category is already pre-selected
            if (catSel.value && catSel.selectedIndex > 0) {
                handleCategorySelect(catSel);
            }
        }
    });

    // Standard size price increments: S (+5), M (+10), L (+15), XL (+20), XXL (+25), custom (+30)
    const SIZE_INCREMENTS = {
        'S': 5.0,
        'M': 10.0,
        'L': 15.0,
        'XL': 20.0,
        'XXL': 25.0,
        'XS': 0.0,
        '3XL': 30.0
    };

    function onSizePriceManualChange(size) {
        var input = document.getElementById('variantPrice_' + size);
        if (input) {
            input.setAttribute('data-user-edited', 'true');
            input.style.borderColor = '#B68620';
            input.style.backgroundColor = '#FFFDF5';
        }
    }

    function syncSizePricesFromBase(sellingPrice) {
        var base = parseFloat(sellingPrice) || 0;
        if (base <= 0) return;

        var priceInputs = document.querySelectorAll('.variant-price-input');
        priceInputs.forEach(function(inp) {
            var sz = inp.getAttribute('data-size');
            var isUserEdited = inp.getAttribute('data-user-edited') === 'true';
            // Only update if not manually edited by user or field is currently empty
            if (!isUserEdited || !inp.value || parseFloat(inp.value) === 0) {
                var inc = SIZE_INCREMENTS[sz] !== undefined ? SIZE_INCREMENTS[sz] : 10.0;
                var calculated = (base + inc).toFixed(2);
                inp.value = calculated;
            }
        });
    }

    // Discount percentage auto-calculation
    function calcDiscount() {
        var reg = parseFloat(document.getElementById('pRegPrice').value) || 0;
        var sale = parseFloat(document.getElementById('pSalePrice').value) || 0;
        var sellingInput = document.getElementById('pSellingPrice');
        var tipBox = document.getElementById('discountTipBox');
        var tipText = document.getElementById('discountTipText');

        if (sale > 0 && reg > 0) {
            sellingInput.value = sale.toFixed(2);
            syncSizePricesFromBase(sale);
            if (reg > sale) {
                var pct = Math.round(((reg - sale) / reg) * 100);
                tipBox.style.background = '#ECFDF5';
                tipBox.style.borderColor = '#A7F3D0';
                tipText.innerHTML = '<span style="color: #065F46; font-weight: 700;"><i class="fas fa-tags"></i> Great Deal! ' + pct + '% OFF</span> (Customer saves ₹' + (reg - sale).toFixed(2) + ')';
            } else {
                tipBox.style.background = '#FDF9F2';
                tipBox.style.borderColor = '#F0E3D1';
                tipText.textContent = 'Original price is lower than sale price.';
            }
        } else if (reg > 0) {
            sellingInput.value = reg.toFixed(2);
            syncSizePricesFromBase(reg);
            tipBox.style.background = '#FDF9F2';
            tipBox.style.borderColor = '#F0E3D1';
            tipText.textContent = 'If you are running a discount, set the original price higher than the selling price.';
        }
    }

    // Toggle Size Variants
    function toggleVariantsUI(enabled) {
        var container = document.getElementById('variantsContainer');
        if (container) {
            container.style.display = enabled ? 'block' : 'none';
        }
    }

    function toggleSizeStockBox(size, checked) {
        var box = document.getElementById('stockBox_' + size);
        if (box) {
            box.style.display = checked ? 'block' : 'none';
        }
        // Sync active class on parent label
        var cb = document.querySelector('input[name="sizes[]"][value="' + size + '"]');
        if (cb && cb.parentElement) {
            cb.parentElement.classList.toggle('active', checked);
        }
        if (checked) {
            var pInp = document.getElementById('variantPrice_' + size);
            if (pInp && (!pInp.value || parseFloat(pInp.value) === 0)) {
                var base = parseFloat(document.getElementById('pSellingPrice') ? document.getElementById('pSellingPrice').value : 0) || 0;
                if (base > 0) {
                    var inc = SIZE_INCREMENTS[size] !== undefined ? SIZE_INCREMENTS[size] : 10.0;
                    pInp.value = (base + inc).toFixed(2);
                }
            }
        }
        recalcTotalVariantStock();
        // Dynamically update Color Variants dropdown sizes
        syncColorVariantsWithSelectedSizes();
    }

    function recalcTotalVariantStock() {
        var inputs = document.querySelectorAll('.variant-stock-input');
        var total = 0;
        inputs.forEach(function(inp) {
            if (inp.offsetParent !== null) {
                total += parseInt(inp.value) || 0;
            }
        });
        var stockInput = document.getElementById('pStock');
        if (stockInput && total > 0) {
            stockInput.value = total;
        }
    }

    // Color Dictionary for Automatic Name Detection
    const COLOR_DICTIONARY = [
        { name: "Pure White", hex: "#FFFFFF" },
        { name: "Snow White", hex: "#FFFAFA" },
        { name: "Ivory Silk", hex: "#FFFFF0" },
        { name: "Cream", hex: "#FFFDD0" },
        { name: "Champagne Gold", hex: "#F7E7CE" },
        { name: "Antique Gold", hex: "#C9A227" },
        { name: "Royal Gold", hex: "#D4AF37" },
        { name: "Metallic Gold", hex: "#FFD700" },
        { name: "Mustard Yellow", hex: "#E1AD01" },
        { name: "Golden Yellow", hex: "#FBBF24" },
        { name: "Amber", hex: "#F59E0B" },
        { name: "Sunset Orange", hex: "#F97316" },
        { name: "Rust Copper", hex: "#B45309" },
        { name: "Coral Peach", hex: "#FB7185" },
        { name: "Crimson Red", hex: "#DC2626" },
        { name: "Ruby Red", hex: "#991B1B" },
        { name: "Maroon Velvet", hex: "#800000" },
        { name: "Burgundy Wine", hex: "#831843" },
        { name: "Rose Pink", hex: "#F43F5E" },
        { name: "Hot Pink", hex: "#EC4899" },
        { name: "Pastel Pink", hex: "#F472B6" },
        { name: "Blush Lilac", hex: "#E879F9" },
        { name: "Lavender Violet", hex: "#A855F7" },
        { name: "Royal Purple", hex: "#7C3AED" },
        { name: "Deep Violet", hex: "#5B21B6" },
        { name: "Indigo", hex: "#4338CA" },
        { name: "Electric Indigo", hex: "#4400FF" },
        { name: "Cobalt Blue", hex: "#0047AB" },
        { name: "Royal Blue", hex: "#4169E1" },
        { name: "Royal Navy Blue", hex: "#162D88" },
        { name: "Navy Blue", hex: "#1E3A8A" },
        { name: "Midnight Blue", hex: "#0F172A" },
        { name: "Sapphire Blue", hex: "#2563EB" },
        { name: "Sky Blue", hex: "#38BDF8" },
        { name: "Baby Blue", hex: "#93C5FD" },
        { name: "Cyan Teal", hex: "#06B6D4" },
        { name: "Ocean Turquoise", hex: "#0D9488" },
        { name: "Emerald Green", hex: "#059669" },
        { name: "Forest Green", hex: "#15803D" },
        { name: "Olive Green", hex: "#4D7C0F" },
        { name: "Sage Mint", hex: "#10B981" },
        { name: "Mint Green", hex: "#34D399" },
        { name: "Khaki Beige", hex: "#D4C5B9" },
        { name: "Warm Taupe", hex: "#A89F91" },
        { name: "Chocolate Brown", hex: "#78350F" },
        { name: "Espresso", hex: "#451A03" },
        { name: "Silver Grey", hex: "#9CA3AF" },
        { name: "Slate Grey", hex: "#64748B" },
        { name: "Charcoal Grey", hex: "#374151" },
        { name: "Obsidian Black", hex: "#111827" },
        { name: "Jet Black", hex: "#000000" }
    ];

    function hexToRgb(hex) {
        hex = hex.replace('#', '');
        if (hex.length === 3) {
            hex = hex.split('').map(c => c + c).join('');
        }
        var intVal = parseInt(hex, 16);
        return {
            r: (intVal >> 16) & 255,
            g: (intVal >> 8) & 255,
            b: intVal & 255
        };
    }

    function getClosestColorName(hex) {
        var targetRgb = hexToRgb(hex);
        var closest = COLOR_DICTIONARY[0];
        var minDistance = Infinity;

        for (var i = 0; i < COLOR_DICTIONARY.length; i++) {
            var currRgb = hexToRgb(COLOR_DICTIONARY[i].hex);
            // Euclidean distance in RGB color space
            var dist = Math.sqrt(
                Math.pow(targetRgb.r - currRgb.r, 2) +
                Math.pow(targetRgb.g - currRgb.g, 2) +
                Math.pow(targetRgb.b - currRgb.b, 2)
            );
            if (dist < minDistance) {
                minDistance = dist;
                closest = COLOR_DICTIONARY[i];
            }
        }
        return closest.name;
    }

    function updateColorRow(idx, hexVal) {
        var swatch = document.getElementById('colorSwatch_' + idx);
        var hexText = document.getElementById('colorHexText_' + idx);
        var nameInput = document.getElementById('colorName_' + idx);
        var tshirtSvg = document.getElementById('tshirtSvg_' + idx);

        if (swatch) swatch.style.backgroundColor = hexVal;
        if (hexText) hexText.textContent = hexVal.toUpperCase();
        if (tshirtSvg) tshirtSvg.setAttribute('fill', hexVal);

        // Auto-detect and populate color name based on selected hex
        var detectedName = getClosestColorName(hexVal);
        if (nameInput) {
            nameInput.value = detectedName;
            // flash highlight animation to show user it auto-updated
            nameInput.style.transition = 'color 0.2s';
            nameInput.style.color = '#7C3AED';
            setTimeout(function() {
                nameInput.style.color = '#111827';
            }, 600);
        }
    }

    function handleUserAddColorVariantClick() {
        if (uploadedMasterImageBase64) {
            showAiColorVariantPrompt(uploadedMasterImageBase64);
        } else {
            // Check if there is an image uploaded in galleryPreviewGrid
            var firstThumb = document.querySelector('#galleryPreviewGrid .padd-gallery-thumb-box img');
            if (firstThumb && firstThumb.src) {
                uploadedMasterImageBase64 = firstThumb.src;
                showAiColorVariantPrompt(firstThumb.src);
            } else {
                // Prompt user to upload clothes product image first
                alert('⚠️ Please upload a clothing product image first in "Product Images" section above.\nમહેરબાની કરીને પહેલાં પ્રોડક્ટ ઈમેજ અપલોડ કરો જેથી AI કલર વેરિઅન્ટ જનરેટ કરી શકે.');
                var dropzone = document.getElementById('imageDropzone');
                if (dropzone) {
                    dropzone.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    dropzone.style.transition = 'all 0.3s ease';
                    dropzone.style.borderColor = '#8B5CF6';
                    dropzone.style.boxShadow = '0 0 0 4px rgba(139,92,246,0.3)';
                    setTimeout(function() {
                        dropzone.style.borderColor = '';
                        dropzone.style.boxShadow = '';
                    }, 2000);
                }
            }
        }
    }

    function getSelectedSizesList() {
        var sizes = [];
        var checkedBoxes = document.querySelectorAll('input[name="sizes[]"]:checked');
        if (checkedBoxes.length > 0) {
            checkedBoxes.forEach(function(cb) {
                if (cb.value) sizes.push(cb.value);
            });
        }
        if (sizes.length === 0) {
            sizes = ['M'];
        }
        return sizes;
    }

    function buildSizeStockHtml(idx) {
        var sizes = getSelectedSizesList();
        var activeSize = sizes[0] || 'M';
        var totalStock = 0;

        // Dropdown options for selected sizes with real-time < 5 check
        var optionsHtml = '';
        var hiddenInputsHtml = '';
        sizes.forEach(function(sz, sIdx) {
            var defaultVal = 10;
            totalStock += defaultVal;
            var isLow = defaultVal < 5;
            var label = isLow ? `Size ${sz} (Low Stock - Disabled)` : `Size ${sz}`;
            optionsHtml += `<option value="${sz}" ${sz === activeSize ? 'selected' : ''} ${isLow ? 'disabled' : ''}>${label}</option>`;
            hiddenInputsHtml += `<input type="hidden" id="sizeStock_${idx}_${sz}" name="colors[${idx}][sizes][${sz}]" value="${defaultVal}">`;
        });

        var html = `
            <div class="color-size-stock-card">
                <div class="color-size-dropdown-wrap">
                    <select class="color-size-select" id="sizeSelect_${idx}" onchange="handleVariantSizeChange('${idx}', this.value)" title="Select active size">
                        ${optionsHtml}
                    </select>
                    <div class="color-size-stock-input-box">
                        <span>Stock:</span>
                        <input type="number" min="0" id="sizeStockInput_${idx}" value="10" oninput="handleVariantSizeStockInput('${idx}')">
                    </div>
                    <span id="lowStockBadge_${idx}" class="color-size-low-badge" style="display: none;">
                        <i class="fas fa-exclamation-triangle"></i> Low Stock (&lt; 5)
                    </span>
                    <div id="hiddenSizeInputs_${idx}">
                        ${hiddenInputsHtml}
                    </div>
                </div>
            </div>
            <div class="color-total-stock-pill" id="totalStockPill_${idx}">
                <i class="fas fa-box-open color-total-stock-icon"></i>
                <div>
                    <div class="color-total-stock-label">Total Stock</div>
                    <div class="color-total-stock-val" id="totalStockVal_${idx}">${totalStock}</div>
                </div>
            </div>
        `;
        return html;
    }

    function handleVariantSizeChange(idx, size) {
        var hiddenInput = document.getElementById(`sizeStock_${idx}_${size}`);
        var stockDisplayInput = document.getElementById(`sizeStockInput_${idx}`);
        var lowBadge = document.getElementById(`lowStockBadge_${idx}`);
        if (hiddenInput && stockDisplayInput) {
            var val = parseInt(hiddenInput.value, 10) || 0;
            stockDisplayInput.value = val;

            if (val < 5) {
                if (lowBadge) {
                    lowBadge.style.display = 'inline-flex';
                    lowBadge.innerHTML = val === 0 
                        ? '<i class="fas fa-ban"></i> OUT OF STOCK' 
                        : `<i class="fas fa-exclamation-triangle"></i> LOW STOCK (${val} Left)`;
                }
            } else {
                if (lowBadge) lowBadge.style.display = 'none';
            }
        }
    }

    function handleVariantSizeStockInput(idx) {
        var select = document.getElementById(`sizeSelect_${idx}`);
        var stockDisplayInput = document.getElementById(`sizeStockInput_${idx}`);
        var lowBadge = document.getElementById(`lowStockBadge_${idx}`);
        if (!select || !stockDisplayInput) return;

        var activeSize = select.value;
        var currentVal = parseInt(stockDisplayInput.value, 10);
        if (isNaN(currentVal)) currentVal = 0;

        var hiddenInput = document.getElementById(`sizeStock_${idx}_${activeSize}`);
        if (hiddenInput) {
            hiddenInput.value = currentVal;
        }

        // Check if stock < 5: Disable size & show low stock badge
        var opt = select.querySelector(`option[value="${activeSize}"]`);
        if (currentVal < 5) {
            if (lowBadge) {
                lowBadge.style.display = 'inline-flex';
                lowBadge.innerHTML = currentVal === 0 
                    ? '<i class="fas fa-ban"></i> OUT OF STOCK' 
                    : `<i class="fas fa-exclamation-triangle"></i> LOW STOCK (${currentVal} Left)`;
            }
            if (opt) {
                opt.disabled = true;
                opt.textContent = `Size ${activeSize} (Low Stock: ${currentVal})`;
            }

            // Automatically dispatch out-of-stock / low-stock email alert to registered email
            triggerLowStockEmailAlert(idx, activeSize, currentVal);
        } else {
            if (lowBadge) lowBadge.style.display = 'none';
            if (opt) {
                opt.disabled = false;
                opt.textContent = `Size ${activeSize}`;
            }
        }

        updateRowTotalStock(idx);
    }

    var _stockAlertDebounce = {};
    function triggerLowStockEmailAlert(idx, size, stock) {
        var pNameInput = document.getElementById('pName');
        var productName = pNameInput ? pNameInput.value.trim() : 'Thread & Tale Couture Cloths';
        if (!productName) productName = 'Couture Garment';

        // Variant Color Name
        var colInput = document.querySelector(`input[name="colors[${idx}][name]"]`);
        var colorName = colInput ? colInput.value.trim() : 'Variant';

        // Variant Image
        var imgThumb = document.querySelector(`#tshirtWrap_${idx} img`);
        var imageUrl = imgThumb ? imgThumb.src : '';

        var alertKey = `${productName}_${colorName}_${size}_${stock}`;
        if (_stockAlertDebounce[alertKey]) return;
        _stockAlertDebounce[alertKey] = true;

        fetch('../api/v1/notify-low-stock.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                product_name: productName,
                size: size,
                color_name: colorName,
                stock: stock,
                image_url: imageUrl
            })
        }).then(r => r.json()).then(data => {
            console.log('Low stock alert dispatched to registered email:', data);
        }).catch(err => console.warn('Alert dispatch note:', err));
    }

    function updateRowTotalStock(idx) {
        var inputs = document.querySelectorAll(`input[name^="colors[${idx}][sizes]"]`);
        var sum = 0;
        inputs.forEach(function(inp) {
            var v = parseInt(inp.value, 10);
            if (!isNaN(v) && v > 0) sum += v;
        });
        var valElem = document.getElementById('totalStockVal_' + idx);
        if (valElem) valElem.textContent = sum;
    }

    function syncColorVariantsWithSelectedSizes() {
        var currentSizes = getSelectedSizesList();
        var allRows = document.querySelectorAll('#colorsContainer .color-variant-row');
        allRows.forEach(function(row) {
            var rId = row.id.replace('colorRow_', '');
            var select = document.getElementById(`sizeSelect_${rId}`);
            var hiddenContainer = document.getElementById(`hiddenSizeInputs_${rId}`);
            if (!select || !hiddenContainer) return;

            var prevSelectedSize = select.value;
            // Preserve existing stock values
            var existingStock = {};
            currentSizes.forEach(function(sz) {
                var inp = document.getElementById(`sizeStock_${rId}_${sz}`);
                existingStock[sz] = inp ? inp.value : 10;
            });

            // Rebuild options
            var optionsHtml = '';
            var hiddenHtml = '';
            currentSizes.forEach(function(sz) {
                var val = existingStock[sz] || 10;
                optionsHtml += `<option value="${sz}">${sz}</option>`;
                hiddenHtml += `<input type="hidden" id="sizeStock_${rId}_${sz}" name="colors[${rId}][sizes][${sz}]" value="${val}">`;
            });

            select.innerHTML = optionsHtml;
            hiddenContainer.innerHTML = hiddenHtml;

            // Restore selection or pick first
            if (currentSizes.includes(prevSelectedSize)) {
                select.value = prevSelectedSize;
            } else if (currentSizes.length > 0) {
                select.value = currentSizes[0];
            }
            handleVariantSizeChange(rId, select.value);
            updateRowTotalStock(rId);
        });
    }

    function addColorRow() {
        var container = document.getElementById('colorsContainer');
        var idx = new Date().getTime(); // unique index
        var defaultHex = '#8B5CF6';
        var autoName = getClosestColorName(defaultHex);
        var sizeStockHtml = buildSizeStockHtml(idx);

        // Check if master image is uploaded so we display it instead of blank SVG
        var currentImgSrc = uploadedMasterImageBase64;
        if (!currentImgSrc) {
            var firstThumb = document.querySelector('#galleryPreviewGrid .padd-gallery-thumb-box img');
            if (firstThumb && firstThumb.src) {
                currentImgSrc = firstThumb.src;
            }
        }

        var avatarContent = currentImgSrc 
            ? `<img src="${currentImgSrc}" alt="${autoName}" style="width:100%; height:100%; object-fit:cover; border-radius:10px;">`
            : `<svg viewBox="0 0 100 100" fill="${defaultHex}">
                    <path d="M 32 18 C 36 28 64 28 68 18 L 84 28 L 74 44 L 66 38 L 66 82 C 66 84 64 86 62 86 L 38 86 C 36 86 34 84 34 82 L 34 38 L 26 44 L 16 28 Z" id="tshirtSvg_${idx}"/>
               </svg>`;

        var div = document.createElement('div');
        div.className = 'color-variant-row';
        div.id = 'colorRow_' + idx;
        div.innerHTML = `
            <div class="color-row-left">
                <input type="checkbox" class="color-row-checkbox" checked title="Select variant">
                <div class="color-avatar-img-wrap" id="tshirtWrap_${idx}">
                    ${avatarContent}
                </div>
                <div class="color-circle-and-name">
                    <div class="color-circle-title-row">
                        <div class="color-circle-dot" id="colorSwatch_${idx}" style="background-color: ${defaultHex};" onclick="document.getElementById('colorInput_${idx}').click()" title="Click to pick color">
                            <input type="color" name="colors[${idx}][hex]" id="colorInput_${idx}" value="${defaultHex}" style="position: absolute; opacity: 0; pointer-events: none; width: 1px; height: 1px;" onchange="updateColorRow('${idx}', this.value)">
                        </div>
                        <input type="text" name="colors[${idx}][name]" id="colorName_${idx}" value="${autoName}" placeholder="Color Name" class="color-name-text" required>
                    </div>
                    <div class="color-status-dropdown-pill" onclick="toggleColorVariantStatus('${idx}')" title="Click to toggle status">
                        <span class="dot"></span>
                        <span id="colorStatusText_${idx}">Active</span>
                        <i class="fas fa-chevron-down" style="font-size: 9px; margin-left: 2px;"></i>
                    </div>
                </div>
            </div>

            ${sizeStockHtml}

            <div class="color-action-pill-group">
                <button type="button" class="color-action-icon-btn eye-btn" onclick="previewColorInModal('${idx}')" title="Preview Swatch"><i class="fas fa-eye"></i></button>
                <button type="button" class="color-action-icon-btn edit-btn" onclick="openAiRecolorForVariant('${idx}')" title="Pick Color with AI"><i class="fas fa-pen"></i></button>
                <button type="button" class="color-action-icon-btn trash-btn" onclick="this.closest('.color-variant-row').remove()" title="Delete variant"><i class="fas fa-trash-alt"></i></button>
            </div>
        `;
        container.appendChild(div);
    }

    function toggleColorVariantStatus(idx) {
        var textElem = document.getElementById('colorStatusText_' + idx);
        var pill = textElem ? textElem.closest('.color-status-dropdown-pill') : null;
        if (!textElem || !pill) return;
        var dot = pill.querySelector('.dot');
        if (textElem.textContent.trim() === 'Active') {
            textElem.textContent = 'Inactive';
            pill.style.background = '#FEF2F2';
            pill.style.borderColor = '#FCA5A5';
            pill.style.color = '#DC2626';
            if (dot) dot.style.background = '#EF4444';
        } else {
            textElem.textContent = 'Active';
            pill.style.background = '#EDFDF5';
            pill.style.borderColor = '#A7F3D0';
            pill.style.color = '#059669';
            if (dot) dot.style.background = '#10B981';
        }
    }

    function duplicateColorRow(idx) {
        var nameElem = document.getElementById('colorName_' + idx);
        var hexElem = document.getElementById('colorInput_' + idx);
        var imgElem = document.querySelector(`input[name="colors[${idx}][image]"]`);
        var name = (nameElem ? nameElem.value : 'Variant') + ' Copy';
        var hex = hexElem ? hexElem.value : '#8B5CF6';
        var img = imgElem ? imgElem.value : '';

        if (img) {
            addColorRowWithImage(name, hex, img);
        } else {
            addColorRow();
        }
    }

    function copyColorHex(hex) {
        if (navigator.clipboard) {
            navigator.clipboard.writeText(hex).then(function() {
                alert('Copied ' + hex + ' to clipboard!');
            });
        }
    }

    function previewColorInModal(idx) {
        var hexInput = document.getElementById('colorInput_' + idx);
        var nameInput = document.getElementById('colorName_' + idx);
        var hex = hexInput ? hexInput.value : '#162D88';
        var name = nameInput ? nameInput.value : 'Color Variant';
        alert('Color Variant Preview:\n' + name + ' (' + hex + ')');
    }

    function filterColorVariants(query) {
        query = (query || '').toLowerCase().trim();
        var rows = document.querySelectorAll('#colorsContainer .color-variant-row');
        rows.forEach(function(r) {
            var text = r.textContent.toLowerCase();
            var input = r.querySelector('.color-name-input');
            if (input) text += ' ' + input.value.toLowerCase();
            r.style.display = (!query || text.indexOf(query) !== -1) ? 'flex' : 'none';
        });
    }

    function addCustomSizePrompt() {
        var size = prompt('Enter custom size code (e.g. 3XL, XS, 32, 34):');
        if (size && size.trim()) {
            size = size.trim().toUpperCase();
            var row = document.querySelector('.size-pills-row');
            var btn = document.querySelector('.btn-custom-size');
            
            var label = document.createElement('label');
            label.className = 'size-pill-label active';
            label.innerHTML = '<input type="checkbox" name="sizes[]" value="' + size + '" checked onchange="toggleSizeStockBox(\'' + size + '\', this.checked)"><span>' + size + '</span>';
            row.insertBefore(label, btn);

            var base = parseFloat(document.getElementById('pSellingPrice') ? document.getElementById('pSellingPrice').value : 0) || 0;
            var inc = SIZE_INCREMENTS[size] !== undefined ? SIZE_INCREMENTS[size] : 30.0;
            var initPrice = base > 0 ? (base + inc).toFixed(2) : '';

            var grid = document.getElementById('variantStockGrid');
            var box = document.createElement('div');
            box.className = 'variant-stock-item';
            box.id = 'stockBox_' + size;
            box.innerHTML = `
                <div class="variant-stock-title"><i class="fas fa-tag" style="color:#B68620; font-size:10px;"></i> Size ${size}</div>
                <div class="variant-input-group">
                    <label class="variant-input-label">Price (₹)</label>
                    <input type="number" step="0.01" min="0" name="variant_price[${size}]" id="variantPrice_${size}" value="${initPrice}" class="variant-price-input" placeholder="₹0.00" data-size="${size}" data-user-edited="false" oninput="onSizePriceManualChange('${size}')">
                </div>
                <div class="variant-input-group" style="margin-bottom:0;">
                    <label class="variant-input-label">Stock Qty</label>
                    <input type="number" min="0" name="variant_stock[${size}]" id="variantStock_${size}" value="10" class="variant-stock-input" oninput="recalcTotalVariantStock()">
                </div>
            `;
            grid.appendChild(box);

            recalcTotalVariantStock();
            syncColorVariantsWithSelectedSizes();
        }
    }

    document.addEventListener('DOMContentLoaded', function() {
        var dropzone = document.querySelector('.padd-dropzone');
        var fileInput = document.getElementById('multiImageInput');
        if (dropzone && fileInput) {
            ['dragenter', 'dragover'].forEach(function(eventName) {
                dropzone.addEventListener(eventName, function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    dropzone.style.borderColor = '#B68620';
                    dropzone.style.background = '#FBF7EE';
                }, false);
            });

            ['dragleave', 'drop'].forEach(function(eventName) {
                dropzone.addEventListener(eventName, function(e) {
                    e.preventDefault();
                    e.stopPropagation();
                    dropzone.style.borderColor = '';
                    dropzone.style.background = '';
                }, false);
            });

            dropzone.addEventListener('drop', function(e) {
                var dt = e.dataTransfer;
                if (dt && dt.files && dt.files.length > 0) {
                    fileInput.files = dt.files;
                    handleMultiImageSelect(fileInput);
                }
            }, false);
        }

        var spInput = document.getElementById('pSellingPrice');
        if (spInput) {
            spInput.addEventListener('input', function() {
                syncSizePricesFromBase(this.value);
            });
            spInput.addEventListener('change', function() {
                syncSizePricesFromBase(this.value);
            });
        }
    });

    var uploadedMasterImageBase64 = null;
    var accumulatedProductFiles = []; // Persistent store for all selected/uploaded files

    function syncAccumulatedFilesToForm() {
        var form = document.getElementById('productForm') || document.querySelector('form');
        if (!form) return;

        // Remove old hidden file inputs
        var oldInputs = form.querySelectorAll('input.synced-product-file');
        oldInputs.forEach(function(el) { el.remove(); });

        var dt = new DataTransfer();
        accumulatedProductFiles.forEach(function(f) {
            dt.items.add(f);
        });

        // Create or update real form input with all accumulated files
        var existingReal = document.getElementById('realProductFilesInput');
        if (!existingReal) {
            existingReal = document.createElement('input');
            existingReal.type = 'file';
            existingReal.name = 'product_images[]';
            existingReal.id = 'realProductFilesInput';
            existingReal.multiple = true;
            existingReal.style.display = 'none';
            form.appendChild(existingReal);
        }
        existingReal.files = dt.files;

        // Update count badge & show/hide action bar
        var countSpan = document.getElementById('galleryUploadedCount');
        var actionsBar = document.getElementById('galleryActionsBar');
        if (countSpan) countSpan.textContent = accumulatedProductFiles.length;
        if (actionsBar) {
            actionsBar.style.display = accumulatedProductFiles.length > 0 ? 'flex' : 'none';
        }
    }

    function handleMultiImageSelect(input) {
        if (!input || !input.files || input.files.length === 0) return;

        var newFiles = Array.from(input.files);
        // Reset picker so same file can be re-selected if needed
        input.value = '';

        // Validate first new file for garment verification
        var primaryCandidate = newFiles[0];
        var valReader = new FileReader();
        valReader.onload = function(ve) {
            var base64Data = ve.target.result;

            var dropzone = document.getElementById('imageDropzone');
            var originalDropzoneHtml = dropzone ? dropzone.innerHTML : '';
            if (dropzone) {
                dropzone.innerHTML = `
                    <div style="padding: 16px 0; text-align: center;">
                        <i class="fas fa-microchip fa-spin" style="font-size: 28px; color: #8B5CF6; margin-bottom: 8px;"></i>
                        <div style="font-size: 13px; font-weight: 700; color: #1F2937;">AI Checking Garment Images...</div>
                        <div style="font-size: 11.5px; color: #6B7280; margin-top: 3px;">કપડાં (Clothing) ની ઇમેજ વેરિફાય થઈ રહી છે...</div>
                    </div>
                `;
            }

            var vfd = new FormData();
            vfd.append('image_base64', base64Data);

            fetch('<?= base_url('admin/api/validate_garment.php') ?>', { method: 'POST', body: vfd })
                .then(r => r.json())
                .then(res => {
                    if (dropzone) dropzone.innerHTML = originalDropzoneHtml;

                    if (res.success && res.is_garment === false) {
                        alert('❌ AI Validation Error:\nઆ ઈમેજ કપડાં (Clothing/Garments) ની નથી!\n' +
                              (res.message || 'માત્ર કપડાં ની ઇમેજ જ અપલોડ કરી શકાશે.'));
                        return;
                    }

                    // Append new files to accumulated list
                    newFiles.forEach(function(f) {
                        accumulatedProductFiles.push(f);
                    });
                    renderAccumulatedGalleryPreviews();
                })
                .catch(err => {
                    if (dropzone) dropzone.innerHTML = originalDropzoneHtml;
                    newFiles.forEach(function(f) {
                        accumulatedProductFiles.push(f);
                    });
                    renderAccumulatedGalleryPreviews();
                });
        };
        valReader.readAsDataURL(primaryCandidate);
    }

    function renderAccumulatedGalleryPreviews() {
        var grid = document.getElementById('galleryPreviewGrid');
        if (!grid) return;

        grid.innerHTML = '';
        var pIdxInput = document.getElementById('primaryImageIndex');
        var primaryIdx = parseInt(pIdxInput ? pIdxInput.value : 0) || 0;
        if (primaryIdx >= accumulatedProductFiles.length) {
            primaryIdx = 0;
            if (pIdxInput) pIdxInput.value = '0';
        }

        accumulatedProductFiles.forEach(function(file, idx) {
            var reader = new FileReader();
            reader.onload = function(e) {
                var isPrimary = (idx === primaryIdx);
                var box = document.createElement('div');
                box.className = 'padd-gallery-thumb-box' + (isPrimary ? ' is-primary' : '');
                box.id = 'thumb_box_' + idx;
                box.setAttribute('data-idx', idx);
                box.onclick = function() { setPrimaryImage(idx); };
                box.innerHTML = '<img src="' + e.target.result + '" alt="Upload Preview">' +
                    '<span class="padd-thumb-main-badge" id="badge_' + idx + '" style="' + (isPrimary ? 'background:#7C3AED;' : 'background:rgba(0,0,0,0.6);') + '">' + (isPrimary ? 'Main' : 'Gallery') + '</span>' +
                    '<button type="button" class="padd-thumb-trash-btn" onclick="event.stopPropagation(); removeThumbBoxByIdx(' + idx + ')"><i class="fas fa-trash-alt"></i></button>';
                grid.appendChild(box);

                // If primary image, trigger auto-copy & recolor assistant
                if (isPrimary) {
                    uploadedMasterImageBase64 = e.target.result;
                    updateColorVariantsPreviewWithUploadedImage(e.target.result);
                    autoGenerateCopyFromImage(file.name, e.target.result);
                }
            };
            reader.readAsDataURL(file);
        });

        syncAccumulatedFilesToForm();
    }

    function removeThumbBoxByIdx(idx) {
        if (idx >= 0 && idx < accumulatedProductFiles.length) {
            accumulatedProductFiles.splice(idx, 1);
            renderAccumulatedGalleryPreviews();
        }
    }

    // Function to update the small garment preview in Color Variants with uploaded clothes image
    function updateColorVariantsPreviewWithUploadedImage(imgSrc) {
        if (!imgSrc) return;
        var wraps = document.querySelectorAll('.color-avatar-img-wrap, .color-preview-tshirt-wrap');
        wraps.forEach(function(wrap) {
            // Only update if it currently contains an SVG (i.e. has not yet been given a specific recolor)
            if (wrap.querySelector('svg')) {
                wrap.innerHTML = '<img src="' + imgSrc + '" style="width:100%; height:100%; object-fit:cover; border-radius:10px;">';
            }
        });
    }

    // AI Recolor Assistant Prompt Dialog
    function showAiColorVariantPrompt(imgSrc) {
        if (!imgSrc) {
            var firstThumb = document.querySelector('#galleryPreviewGrid .padd-gallery-thumb-box img');
            if (firstThumb && firstThumb.src) {
                imgSrc = firstThumb.src;
            }
        }

        if (imgSrc) {
            uploadedMasterImageBase64 = imgSrc;
        }

        let oldModal = document.getElementById('aiRecolorAssistantModal');
        if (oldModal) {
            oldModal.remove();
        }

        let modal = document.createElement('div');
        modal.id = 'aiRecolorAssistantModal';
        modal.style.cssText = 'position:fixed; inset:0; background:rgba(0,0,0,0.75); backdrop-filter:blur(6px); display:flex; align-items:center; justify-content:center; z-index:9999999;';
        modal.innerHTML = `
            <div style="background:#FFF; width:640px; max-width:92vw; border-radius:22px; overflow:hidden; box-shadow:0 25px 60px rgba(0,0,0,0.45); border:1.5px solid #8B5CF6; font-family:'Plus Jakarta Sans',sans-serif;">
                <div style="background:linear-gradient(135deg, #2E1065 0%, #4C1D95 100%); padding:20px 24px; display:flex; align-items:center; justify-content:space-between; border-bottom:1.5px solid #8B5CF6;">
                    <div style="display:flex; align-items:center; gap:12px;">
                        <div style="width:38px; height:38px; border-radius:10px; background:rgba(139,92,246,0.3); border:1px solid #C4B5FD; display:flex; align-items:center; justify-content:center; color:#DDD6FE; font-size:17px;">
                            <i class="fas fa-magic"></i>
                        </div>
                        <div>
                            <div style="font-weight:800; font-size:16px; color:#FAF5EE; letter-spacing:0.5px;">AI Color Variant Generator</div>
                            <div style="font-size:12px; color:#C4B5FD;">તમારે કેવા કલરમાં આ કપડાંની ઇમેજ જનરેટ કરાવવી છે?</div>
                        </div>
                    </div>
                    <button type="button" onclick="closeAiAssistantModal()" style="background:none; border:none; color:#C4B5FD; font-size:24px; cursor:pointer;">&times;</button>
                </div>

                <div style="padding:24px; max-height:82vh; overflow-y:auto;">
                    <div style="display:flex; gap:18px; align-items:center; background:#FAF9FD; padding:14px; border-radius:14px; border:1px solid #EDE9FE; margin-bottom:18px;">
                        <img id="aiAssistantSourcePreview" src="${imgSrc}" style="width:75px; height:95px; object-fit:cover; border-radius:10px; border:1.5px solid #C4B5FD; box-shadow:0 4px 10px rgba(0,0,0,0.08);">
                        <div style="flex:1;">
                            <div style="font-weight:700; font-size:13.5px; color:#1F2937; margin-bottom:4px;">✨ Universal Fashion AI Active</div>
                            <div style="font-size:12px; color:#6B7280; line-height:1.45;">SegFormer Deep Learning મોડલ ફેબ્રિક ડિટેક્ટ કરે છે. સ્કીન, હેર, ચહેરો અને બેકગ્રાઉન્ડ ૧૦૦% સુરક્ષિત રહે છે.</div>
                            <div id="aiDetectedGarmentsBox" style="margin-top:10px; display:none;">
                                <div style="font-size:11.5px; font-weight:800; color:#6D28D9; margin-bottom:6px; display:flex; align-items:center; gap:5px;">
                                    <i class="fas fa-crosshairs"></i> Select Garment to Recolor:
                                </div>
                                <div id="aiDetectedGarmentsChips" style="display:flex; flex-wrap:wrap; gap:8px;"></div>
                            </div>
                        </div>
                    </div>

                    <!-- Multi-Color Batch Selection Bar -->
                    <div style="background:#FDFBFF; border:1.5px solid #DDD6FE; border-radius:14px; padding:14px; margin-bottom:18px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:8px;">
                            <label style="font-size:12.5px; font-weight:800; color:#4C1D95; display:flex; align-items:center; gap:6px;">
                                <i class="fas fa-layer-group"></i> Multiple Color Variants (એકસાથે ઘણા કલર્સ પસંદ કરો):
                            </label>
                            <span id="batchCountBadge" style="background:#8B5CF6; color:#FFF; font-size:11px; font-weight:700; padding:2px 8px; border-radius:10px;">0 Selected</span>
                        </div>
                        <div style="display:flex; flex-wrap:wrap; gap:8px;" id="aiMultiColorPills">
                            <label class="ai-batch-chip" style="padding:6px 12px; border-radius:20px; border:1.5px solid #FCA5A5; background:#FFF; font-size:12px; font-weight:700; cursor:pointer; display:flex; align-items:center; gap:6px;">
                                <input type="checkbox" value="#DC2626" data-name="Crimson Red" onchange="updateBatchSelection()" style="cursor:pointer;">
                                <span style="width:10px; height:10px; border-radius:50%; background:#DC2626;"></span> Crimson Red
                            </label>
                            <label class="ai-batch-chip" style="padding:6px 12px; border-radius:20px; border:1.5px solid #FED7AA; background:#FFF; font-size:12px; font-weight:700; cursor:pointer; display:flex; align-items:center; gap:6px;">
                                <input type="checkbox" value="#CB9F01" data-name="Mustard Yellow" onchange="updateBatchSelection()" style="cursor:pointer;">
                                <span style="width:10px; height:10px; border-radius:50%; background:#CB9F01;"></span> Mustard Yellow
                            </label>
                            <label class="ai-batch-chip" style="padding:6px 12px; border-radius:20px; border:1.5px solid #A7F3D0; background:#FFF; font-size:12px; font-weight:700; cursor:pointer; display:flex; align-items:center; gap:6px;">
                                <input type="checkbox" value="#10B981" data-name="Emerald Green" onchange="updateBatchSelection()" style="cursor:pointer;">
                                <span style="width:10px; height:10px; border-radius:50%; background:#10B981;"></span> Emerald Green
                            </label>
                            <label class="ai-batch-chip" style="padding:6px 12px; border-radius:20px; border:1.5px solid #BFDBFE; background:#FFF; font-size:12px; font-weight:700; cursor:pointer; display:flex; align-items:center; gap:6px;">
                                <input type="checkbox" value="#4400FF" data-name="Electric Indigo" onchange="updateBatchSelection()" style="cursor:pointer;">
                                <span style="width:10px; height:10px; border-radius:50%; background:#4400FF;"></span> Electric Indigo
                            </label>
                            <label class="ai-batch-chip" style="padding:6px 12px; border-radius:20px; border:1.5px solid #93C5FD; background:#FFF; font-size:12px; font-weight:700; cursor:pointer; display:flex; align-items:center; gap:6px;">
                                <input type="checkbox" value="#1D4ED8" data-name="Royal Navy Blue" onchange="updateBatchSelection()" style="cursor:pointer;">
                                <span style="width:10px; height:10px; border-radius:50%; background:#1D4ED8;"></span> Royal Navy
                            </label>
                            <label class="ai-batch-chip" style="padding:6px 12px; border-radius:20px; border:1.5px solid #DDD6FE; background:#FFF; font-size:12px; font-weight:700; cursor:pointer; display:flex; align-items:center; gap:6px;">
                                <input type="checkbox" value="#8B5CF6" data-name="Lavender Violet" onchange="updateBatchSelection()" style="cursor:pointer;">
                                <span style="width:10px; height:10px; border-radius:50%; background:#8B5CF6;"></span> Lavender
                            </label>
                            <label class="ai-batch-chip" style="padding:6px 12px; border-radius:20px; border:1.5px solid #D1D5DB; background:#FFF; font-size:12px; font-weight:700; cursor:pointer; display:flex; align-items:center; gap:6px;">
                                <input type="checkbox" value="#000000" data-name="Jet Black" onchange="updateBatchSelection()" style="cursor:pointer;">
                                <span style="width:10px; height:10px; border-radius:50%; background:#000000;"></span> Jet Black
                            </label>
                            <label class="ai-batch-chip" style="padding:6px 12px; border-radius:20px; border:1.5px solid #E5E7EB; background:#FFF; font-size:12px; font-weight:700; cursor:pointer; display:flex; align-items:center; gap:6px;">
                                <input type="checkbox" value="#FFFFFF" data-name="Pure White" onchange="updateBatchSelection()" style="cursor:pointer;">
                                <span style="width:10px; height:10px; border-radius:50%; background:#FFFFFF; border:1px solid #CCC;"></span> Pure White
                            </label>
                        </div>
                        <button type="button" id="btnRunBatchAi" onclick="generateAndSaveBatchAiVariants()" style="display:none; margin-top:12px; width:100%; height:40px; background:linear-gradient(135deg, #059669 0%, #047857 100%); color:#FFF; font-weight:800; font-size:13.5px; border:none; border-radius:10px; cursor:pointer; align-items:center; justify-content:center; gap:8px;">
                            <i class="fas fa-magic"></i> Generate &amp; Store All Selected Variants at Once
                        </button>
                    </div>

                    <!-- Single / Custom Color Input with Add to Multiple Selection -->
                    <div style="background:#F9FAFB; border:1.5px dashed #C4B5FD; border-radius:14px; padding:14px; margin-bottom:18px;">
                        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                            <span style="font-size:12.5px; font-weight:800; color:#4C1D95; display:flex; align-items:center; gap:6px;">
                                <i class="fas fa-palette"></i> કસ્ટમ કલર બનાવો (Custom Color Picker):
                            </span>
                            <button type="button" onclick="addCustomColorToBatchList()" style="background:#EDE9FE; border:1.5px solid #8B5CF6; color:#6D28D9; font-size:11.5px; font-weight:800; border-radius:8px; padding:4px 10px; cursor:pointer; display:flex; align-items:center; gap:4px;">
                                <i class="fas fa-plus-circle"></i> Add to Multiple List
                            </button>
                        </div>

                        <!-- Target Color input -->
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:12px;">
                            <div>
                                <label style="font-size:12px; font-weight:700; color:#374151; display:block; margin-bottom:6px;">Target Color Name:</label>
                                <input type="text" id="aiAssistantColorName" class="padd-input" style="width:100%; height:40px; font-weight:600;" value="Cyan Teal">
                            </div>
                            <div>
                                <label style="font-size:12px; font-weight:700; color:#374151; display:block; margin-bottom:6px;">Target HEX Color:</label>
                                <div style="display:flex; gap:10px; align-items:center;">
                                    <input type="color" id="aiAssistantColorHex" value="#2FA8C6" style="width:40px; height:40px; border-radius:8px; border:1.5px solid #D1D5DB; cursor:pointer;" oninput="onAiTargetColorInput(this.value)" onchange="onAiTargetColorInput(this.value)">
                                    <input type="text" id="aiAssistantHexText" value="#2FA8C6" class="padd-input" style="flex:1; height:40px; font-family:monospace; font-weight:700;" oninput="onAiTargetHexTextInput(this.value)" onchange="onAiTargetHexTextInput(this.value)">
                                </div>
                            </div>
                        </div>

                        <button type="button" id="btnRunAiAssistant" onclick="generateAiVariantFromUploadedImage()" style="width:100%; height:42px; background:linear-gradient(135deg, #8B5CF6 0%, #6D28D9 100%); color:#FFF; font-weight:700; font-size:13.5px; border:none; border-radius:10px; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:8px;">
                            <i class="fas fa-sparkles"></i> Generate AI Preview for This Custom Color
                        </button>
                    </div>

                    <div id="aiAssistantLoader" style="display:none; text-align:center; padding:18px;">
                        <i class="fas fa-circle-notch fa-spin" style="font-size:26px; color:#8B5CF6;"></i>
                        <div style="margin-top:8px; font-size:13px; font-weight:600; color:#4B5563;">AI Computer Vision Engine is segmenting fabric &amp; generating recolored clothing...</div>
                    </div>

                    <!-- Side by Side Preview Section -->
                    <div id="aiAssistantResultSection" style="display:none; margin-top:20px; border-top:1px solid #E5E7EB; padding-top:16px;">
                        <div style="font-weight:700; font-size:13px; color:#111827; margin-bottom:12px; display:flex; align-items:center; justify-content:space-between;">
                            <span>Side-by-Side Comparison:</span>
                            <span style="font-size:11.5px; color:#059669; font-weight:700;"><i class="fas fa-shield-alt"></i> Model &amp; Background 100% Preserved</span>
                        </div>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                            <div style="text-align:center;">
                                <div style="font-size:11.5px; font-weight:700; color:#6B7280; margin-bottom:6px;">Original Image</div>
                                <img id="aiAssistImgOrig" src="${imgSrc}" style="width:100%; aspect-ratio:4/5; object-fit:cover; border-radius:12px; border:1px solid #E5E7EB;">
                            </div>
                            <div style="text-align:center;">
                                <div style="font-size:11.5px; font-weight:700; color:#8B5CF6; margin-bottom:6px;">Generated Color Variant</div>
                                <img id="aiAssistImgResult" src="" style="width:100%; aspect-ratio:4/5; object-fit:cover; border-radius:12px; border:2px solid #8B5CF6; box-shadow:0 8px 20px rgba(139,92,246,0.25);">
                            </div>
                        </div>

                        <!-- Multi-View Previews Container -->
                        <div id="aiMultiViewPreviewsContainer" style="display:none; margin-top:14px; background:#F8F7FD; border:1.5px solid #DDD6FE; border-radius:14px; padding:12px 14px;">
                            <div style="font-size:12px; font-weight:800; color:#5B21B6; margin-bottom:8px; display:flex; align-items:center; justify-content:space-between;">
                                <span><i class="fas fa-images"></i> Multi-View Angles Recolored (<span id="multiViewCountText">0 Views</span>)</span>
                                <span style="font-size:11px; color:#059669; font-weight:700;"><i class="fas fa-check-circle"></i> All Angles Ready</span>
                            </div>
                            <div id="aiMultiViewThumbStrip" style="display:flex; gap:10px; overflow-x:auto; padding-bottom:4px;"></div>
                        </div>
                        <div style="display:flex; gap:12px; margin-top:18px;">
                            <button type="button" onclick="closeAiAssistantModal()" style="flex:1; height:42px; background:#F3F4F6; border:1px solid #D1D5DB; color:#4B5563; font-weight:700; border-radius:10px; cursor:pointer;">Discard</button>
                            <button type="button" onclick="approveAndStoreAiVariant()" style="flex:1; height:42px; background:#059669; border:none; color:#FFF; font-weight:700; border-radius:10px; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:8px;">
                                <i class="fas fa-check"></i> Approve &amp; Add To Color Variants
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
        modal.style.display = 'flex';

        selectedTargetGarmentId = null;
        // Background detect garment instances (Top wear, Bottom wear, Dress, Dupatta)
        var detectFd = new FormData();
        detectFd.append('action', 'detect_garments');
        detectFd.append('image_base64', imgSrc);
        fetch('api/ai_recolor_action.php', { method: 'POST', body: detectFd })
            .then(r => r.json())
            .then(d => {
                if (d && d.success && d.garments && d.garments.length > 0) {
                    var box = document.getElementById('aiDetectedGarmentsBox');
                    var chipsContainer = document.getElementById('aiDetectedGarmentsChips');
                    if (box && chipsContainer) {
                        chipsContainer.innerHTML = '';
                        d.garments.forEach(function(g, idx) {
                            var btn = document.createElement('button');
                            btn.type = 'button';
                            btn.className = 'ai-garment-select-chip';
                            btn.dataset.gid = g.garment_id;
                            var isSelected = (idx === 0);
                            if (isSelected) selectedTargetGarmentId = g.garment_id;
                            btn.style.cssText = isSelected 
                                ? 'padding:5px 12px; border-radius:20px; border:2px solid #6D28D9; background:#7C3AED; color:#FFF; font-size:11px; font-weight:700; cursor:pointer;'
                                : 'padding:5px 12px; border-radius:20px; border:1.5px solid #DDD6FE; background:#FFF; color:#4C1D95; font-size:11px; font-weight:700; cursor:pointer;';
                            btn.innerHTML = `<i class="fas fa-tshirt"></i> ${g.label} (${Math.round((g.confidence || 0.95)*100)}%)`;
                            btn.onclick = function() {
                                document.querySelectorAll('.ai-garment-select-chip').forEach(c => {
                                    c.style.borderColor = '#DDD6FE';
                                    c.style.background = '#FFF';
                                    c.style.color = '#4C1D95';
                                });
                                btn.style.borderColor = '#6D28D9';
                                btn.style.background = '#7C3AED';
                                btn.style.color = '#FFF';
                                selectedTargetGarmentId = g.garment_id;
                            };
                            chipsContainer.appendChild(btn);
                        });
                        if (d.garments.length > 1) {
                            box.style.display = 'block';
                        }
                    }
                }
            })
            .catch(() => {});
    }

    function addCustomColorToBatchList() {
        var nameInput = document.getElementById('aiAssistantColorName');
        var hexInput = document.getElementById('aiAssistantHexText');
        var name = (nameInput ? nameInput.value.trim() : '') || 'Custom Color';
        var hex = (hexInput ? hexInput.value.trim() : '') || '#2FA8C6';
        if (!hex.startsWith('#')) hex = '#' + hex;

        var container = document.getElementById('aiMultiColorPills');
        if (!container) return;

        // Check if already in list
        var existing = container.querySelector(`input[value="${hex}"]`);
        if (existing) {
            existing.checked = true;
            updateBatchSelection();
            alert('Custom Color "' + name + '" is already in the list and has been selected!');
            return;
        }

        var label = document.createElement('label');
        label.className = 'ai-batch-chip';
        label.style.cssText = 'padding:6px 12px; border-radius:20px; border:2px solid #8B5CF6; background:#F5F3FF; font-size:12px; font-weight:700; cursor:pointer; display:flex; align-items:center; gap:6px;';
        label.innerHTML = `
            <input type="checkbox" value="${hex}" data-name="${name}" checked onchange="updateBatchSelection()" style="cursor:pointer;">
            <span style="width:10px; height:10px; border-radius:50%; background:${hex}; border:1px solid #CCC;"></span> ${name}
        `;
        container.appendChild(label);
        updateBatchSelection();
        alert('✨ Added "' + name + ' (' + hex + ')" to Multiple Color Variants list!');
    }

    function closeAiAssistantModal() {
        var modal = document.getElementById('aiRecolorAssistantModal');
        if (modal) modal.style.display = 'none';
    }

    function onAiTargetColorInput(hexVal) {
        var hexInput = document.getElementById('aiAssistantHexText');
        var nameInput = document.getElementById('aiAssistantColorName');
        if (hexInput) hexInput.value = hexVal.toUpperCase();
        if (nameInput) {
            var autoName = getClosestColorName(hexVal);
            nameInput.value = autoName;
        }
    }

    function onAiTargetHexTextInput(val) {
        if (!val.startsWith('#')) val = '#' + val;
        var colorInput = document.getElementById('aiAssistantColorHex');
        var nameInput = document.getElementById('aiAssistantColorName');
        if (/^#[0-9A-F]{6}$/i.test(val)) {
            if (colorInput) colorInput.value = val;
            if (nameInput) {
                var autoName = getClosestColorName(val);
                nameInput.value = autoName;
            }
        }
    }

    function selectAiColorSuggestion(name, hex) {
        document.getElementById('aiAssistantColorName').value = name;
        document.getElementById('aiAssistantColorHex').value = hex;
        document.getElementById('aiAssistantHexText').value = hex.toUpperCase();
    }

    function updateBatchSelection() {
        var checked = document.querySelectorAll('#aiMultiColorPills input[type="checkbox"]:checked');
        var countBadge = document.getElementById('batchCountBadge');
        var runBtn = document.getElementById('btnRunBatchAi');
        if (countBadge) {
            countBadge.textContent = checked.length + ' Selected';
        }
        if (runBtn) {
            if (checked.length > 0) {
                runBtn.style.display = 'flex';
                runBtn.innerHTML = `<i class="fas fa-magic"></i> Generate & Store ${checked.length} Variants at Once`;
            } else {
                runBtn.style.display = 'none';
            }
        }
    }

    function getAllUploadedImagesList() {
        var list = [];
        var thumbs = document.querySelectorAll('#galleryPreviewGrid .padd-gallery-thumb-box img');
        thumbs.forEach(function(img) {
            if (img && img.src && (img.src.startsWith('data:') || img.src.startsWith('http') || img.src.includes('assets/'))) {
                list.push(img.src);
            }
        });
        if (list.length === 0 && uploadedMasterImageBase64) {
            list.push(uploadedMasterImageBase64);
        }
        return list;
    }

    function generateAndSaveBatchAiVariants() {
        var checked = document.querySelectorAll('#aiMultiColorPills input[type="checkbox"]:checked');
        if (checked.length === 0) {
            alert('Please select at least one color variant.');
            return;
        }

        var allImages = getAllUploadedImagesList();
        if (allImages.length === 0 && !uploadedMasterImageBase64) {
            alert('Please upload a clothing product image first.');
            return;
        }

        var variants = [];
        checked.forEach(function(cb) {
            variants.push({
                hex: cb.value,
                name: cb.getAttribute('data-name') || getClosestColorName(cb.value)
            });
        });

        var btn = document.getElementById('btnRunBatchAi');
        var loader = document.getElementById('aiAssistantLoader');
        if (btn) btn.style.display = 'none';
        if (loader) {
            loader.style.display = 'block';
            loader.innerHTML = `
                <i class="fas fa-circle-notch fa-spin" style="font-size:26px; color:#8B5CF6;"></i>
                <div style="margin-top:8px; font-size:13px; font-weight:700; color:#4B5563;">
                    Generating ${variants.length} AI color variants across all view angles and storing them into Color Variants table...
                </div>
            `;
        }

        var fd = new FormData();
        fd.append('action', 'batch_preview');
        if (allImages.length > 0) {
            fd.append('images_base64', JSON.stringify(allImages));
        } else {
            fd.append('image_base64', uploadedMasterImageBase64);
        }
        fd.append('variants', JSON.stringify(variants));

        fetch('api/ai_recolor_action.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                if (loader) loader.style.display = 'none';
                if (btn) btn.style.display = 'flex';
                if (data.success && data.variants && data.variants.length > 0) {
                    data.variants.forEach(function(v) {
                        addColorRowWithImage(v.color_name, v.hex, v.image_url, v.gallery || [v.image_url]);
                    });
                    closeAiAssistantModal();
                    alert(`🎉 Success! ${data.variants.length} AI Color Variants with all angle views generated & stored!`);
                } else {
                    alert('Error generating batch variants: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(err => {
                if (loader) loader.style.display = 'none';
                if (btn) btn.style.display = 'flex';
                alert('Server error processing batch recolor: ' + err.message);
            });
    }

    var currentAiGeneratedData = null;

    function generateAiVariantFromUploadedImage() {
        var allImages = getAllUploadedImagesList();
        if (allImages.length === 0 && !uploadedMasterImageBase64) {
            alert('Please upload a product image first.');
            return;
        }

        var colName = document.getElementById('aiAssistantColorName').value;
        var colHex = document.getElementById('aiAssistantHexText').value;

        var btn = document.getElementById('btnRunAiAssistant');
        var loader = document.getElementById('aiAssistantLoader');
        var resSec = document.getElementById('aiAssistantResultSection');

        btn.style.display = 'none';
        loader.style.display = 'block';
        resSec.style.display = 'none';

        var fd = new FormData();
        fd.append('action', 'preview');
        fd.append('target_hex', colHex);
        fd.append('color_name', colName);
        if (allImages.length > 0) {
            fd.append('images_base64', JSON.stringify(allImages));
        } else {
            fd.append('image_base64', uploadedMasterImageBase64);
        }
        if (selectedTargetGarmentId) {
            fd.append('garment_id', selectedTargetGarmentId);
        }

        fetch('api/ai_recolor_action.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                loader.style.display = 'none';
                btn.style.display = 'flex';
                if (data.success) {
                    currentAiGeneratedData = data;
                    var origSrc = data.original_url ? (data.original_url.startsWith('data:') ? data.original_url : ('../' + data.original_url)) : uploadedMasterImageBase64;
                    document.getElementById('aiAssistImgOrig').src = origSrc;
                    document.getElementById('aiAssistImgResult').src = '../' + data.preview_url + '?t=' + new Date().getTime();

                    // Render multi-view strip
                    var multiBox = document.getElementById('aiMultiViewPreviewsContainer');
                    var multiStrip = document.getElementById('aiMultiViewThumbStrip');
                    var countText = document.getElementById('multiViewCountText');
                    if (data.gallery_previews && data.gallery_previews.length > 1) {
                        if (multiBox) multiBox.style.display = 'block';
                        if (countText) countText.textContent = data.gallery_previews.length + ' Views';
                        if (multiStrip) {
                            multiStrip.innerHTML = '';
                            data.gallery_previews.forEach(function(pv, pIdx) {
                                var vBtn = document.createElement('div');
                                vBtn.style.cssText = 'flex-shrink:0; cursor:pointer; text-align:center; padding:4px; border:2px solid ' + (pIdx === 0 ? '#8B5CF6' : '#DDD6FE') + '; border-radius:10px; background:#FFF; transition:all 0.2s;';
                                var vOrigSrc = pv.original_url.startsWith('data:') ? pv.original_url : ('../' + pv.original_url);
                                var recolorSrc = '../' + pv.preview_url + '?t=' + new Date().getTime();
                                vBtn.innerHTML = `
                                    <img src="${recolorSrc}" style="width:65px; height:80px; object-fit:cover; border-radius:6px; display:block;">
                                    <span style="font-size:10px; font-weight:700; color:#5B21B6; display:block; margin-top:3px;">View ${pIdx + 1}</span>
                                `;
                                vBtn.onclick = function() {
                                    document.getElementById('aiAssistImgOrig').src = vOrigSrc;
                                    document.getElementById('aiAssistImgResult').src = recolorSrc;
                                    multiStrip.querySelectorAll('div').forEach(function(d) { d.style.borderColor = '#DDD6FE'; });
                                    vBtn.style.borderColor = '#8B5CF6';
                                };
                                multiStrip.appendChild(vBtn);
                            });
                        }
                    } else if (multiBox) {
                        multiBox.style.display = 'none';
                    }

                    resSec.style.display = 'block';
                } else {
                    alert('AI Generation error: ' + (data.message || 'Unknown error'));
                }
            })
            .catch(err => {
                loader.style.display = 'none';
                btn.style.display = 'flex';
                alert('Server error generating AI recolor: ' + err.message);
            });
    }

    var activeEditingVariantRowId = null;

    function openAiRecolorForVariant(rowId) {
        activeEditingVariantRowId = rowId;
        
        // Find existing row's color & name if present
        var hexInput = document.getElementById('colorInput_' + rowId);
        var nameInput = document.getElementById('colorName_' + rowId);
        var existingHex = hexInput ? hexInput.value : '#DC2626';
        var existingName = nameInput ? nameInput.value : 'Crimson Red';

        // Check if master image is ready
        if (!uploadedMasterImageBase64) {
            var firstThumb = document.querySelector('#galleryPreviewGrid .padd-gallery-thumb-box img');
            if (firstThumb && firstThumb.src) {
                uploadedMasterImageBase64 = firstThumb.src;
            }
        }

        if (!uploadedMasterImageBase64) {
            alert('⚠️ Please upload a clothing product image first in "Product Images" section above.\nમહેરબાની કરીને પહેલાં ઉપર પ્રોડક્ટ ઈમેજ અપલોડ કરો જેથી AI દ્વારા કલર વેરિઅન્ટ જનરેટ કરી શકાય.');
            var dropzone = document.getElementById('imageDropzone');
            if (dropzone) {
                dropzone.scrollIntoView({ behavior: 'smooth', block: 'center' });
                dropzone.style.borderColor = '#8B5CF6';
                dropzone.style.boxShadow = '0 0 0 4px rgba(139,92,246,0.3)';
                setTimeout(function() {
                    dropzone.style.borderColor = '';
                    dropzone.style.boxShadow = '';
                }, 2000);
            }
            return;
        }

        // Show AI modal
        showAiColorVariantPrompt(uploadedMasterImageBase64);

        // Prepopulate with this row's color
        setTimeout(function() {
            var mName = document.getElementById('aiAssistantColorName');
            var mHex = document.getElementById('aiAssistantColorHex');
            var mText = document.getElementById('aiAssistantHexText');
            if (mName && existingName) mName.value = existingName;
            if (mHex && existingHex) mHex.value = existingHex;
            if (mText && existingHex) mText.value = existingHex.toUpperCase();
        }, 50);
    }

    function approveAndStoreAiVariant() {
        if (!currentAiGeneratedData) return;

        var fd = new FormData();
        fd.append('action', 'approve');
        fd.append('target_hex', currentAiGeneratedData.target_hex);
        fd.append('color_name', currentAiGeneratedData.color_name);

        if (currentAiGeneratedData.gallery_previews && currentAiGeneratedData.gallery_previews.length > 0) {
            var prevList = currentAiGeneratedData.gallery_previews.map(function(p) { return p.preview_url; });
            fd.append('preview_urls', JSON.stringify(prevList));
        } else {
            fd.append('preview_url', currentAiGeneratedData.preview_url);
        }

        fetch('api/ai_recolor_action.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    var gallery = data.gallery || [data.image_url];
                    if (activeEditingVariantRowId !== null && document.getElementById('colorRow_' + activeEditingVariantRowId)) {
                        // Update existing row
                        var rId = activeEditingVariantRowId;
                        var swatch = document.getElementById('colorSwatch_' + rId);
                        if (swatch) swatch.style.backgroundColor = data.hex;
                        var colInput = document.getElementById('colorInput_' + rId);
                        if (colInput) colInput.value = data.hex;
                        var colName = document.getElementById('colorName_' + rId);
                        if (colName) colName.value = data.color_name;
                        var colHexTxt = document.getElementById('colorHexText_' + rId);
                        if (colHexTxt) colHexTxt.textContent = data.hex.toUpperCase();

                        // Update thumbnail preview
                        var wrap = document.getElementById('tshirtWrap_' + rId);
                        if (wrap) {
                            var imgSrc = (data.image_url.startsWith('http://') || data.image_url.startsWith('https://')) ? data.image_url : ('../' + data.image_url.replace(/^\.\.\//, '').replace(/^\//, ''));
                            wrap.innerHTML = `<img src="${imgSrc}" alt="${data.color_name}" style="width:100%; height:100%; object-fit:cover; border-radius:10px;">`;
                        }

                        // Update hidden image and gallery inputs
                        var hiddenImg = document.querySelector(`input[name="colors[${rId}][image]"]`);
                        if (hiddenImg) {
                            hiddenImg.value = data.image_url;
                        } else {
                            var infoCol = document.querySelector(`#colorRow_${rId} .color-circle-and-name`);
                            if (infoCol) {
                                var newHidden = document.createElement('input');
                                newHidden.type = 'hidden';
                                newHidden.name = `colors[${rId}][image]`;
                                newHidden.value = data.image_url;
                                infoCol.appendChild(newHidden);
                            }
                        }
                        var hiddenGal = document.querySelector(`input[name="colors[${rId}][gallery]"]`);
                        if (hiddenGal) {
                            hiddenGal.value = JSON.stringify(gallery);
                        } else {
                            var infoCol2 = document.querySelector(`#colorRow_${rId} .color-circle-and-name`);
                            if (infoCol2) {
                                var newHiddenGal = document.createElement('input');
                                newHiddenGal.type = 'hidden';
                                newHiddenGal.name = `colors[${rId}][gallery]`;
                                newHiddenGal.value = JSON.stringify(gallery);
                                infoCol2.appendChild(newHiddenGal);
                            }
                        }

                        closeAiAssistantModal();
                        alert('✨ Success! Row updated with AI generated ' + data.color_name + ' garment across all ' + gallery.length + ' views!');
                        activeEditingVariantRowId = null;
                    } else {
                        // Add this approved color variant row in Color Variants card with the generated multi-view images
                        addColorRowWithImage(data.color_name, data.hex, data.image_url, gallery);
                        closeAiAssistantModal();
                        alert('✨ Success! ' + data.color_name + ' variant with all ' + gallery.length + ' recolored views has been stored and added to Color Variants!');
                    }
                } else {
                    alert('Error saving variant: ' + data.message);
                }
            })
            .catch(err => {
                alert('Save error: ' + err.message);
            });
    }

    // Function to add a color row with an actual image preview, gallery, and hidden inputs
    function addColorRowWithImage(name, hex, imgUrl, galleryUrls) {
        var container = document.getElementById('colorsContainer');
        var idx = new Date().getTime() + Math.floor(Math.random() * 1000);
        var sizeStockHtml = buildSizeStockHtml(idx);
        var div = document.createElement('div');
        div.className = 'color-variant-row';
        div.id = 'colorRow_' + idx;
        var validImgSrc = (imgUrl && (imgUrl.startsWith('http://') || imgUrl.startsWith('https://'))) 
            ? imgUrl 
            : ('../' + (imgUrl || '').replace(/^\.\.\//, '').replace(/^\//, ''));

        var galleryArr = Array.isArray(galleryUrls) ? galleryUrls : (imgUrl ? [imgUrl] : []);
        var galleryJson = JSON.stringify(galleryArr).replace(/"/g, '&quot;');
        var multiBadge = galleryArr.length > 1 ? `<span style="display:inline-block; font-size:10px; font-weight:700; color:#059669; background:#ECFDF5; border:1px solid #A7F3D0; padding:1px 6px; border-radius:6px;"><i class="fas fa-layer-group"></i> ${galleryArr.length} Views</span>` : '';

        div.innerHTML = `
            <div class="color-row-left">
                <input type="checkbox" class="color-row-checkbox" checked title="Select variant">
                <div class="color-avatar-img-wrap" id="tshirtWrap_${idx}">
                    <img src="${validImgSrc}" alt="${name}" style="width:100%; height:100%; object-fit:cover; border-radius:10px;">
                </div>
                <div class="color-circle-and-name">
                    <div class="color-circle-title-row">
                        <div class="color-circle-dot" id="colorSwatch_${idx}" style="background-color: ${hex};" onclick="document.getElementById('colorInput_${idx}').click()" title="Click to pick color">
                            <input type="color" name="colors[${idx}][hex]" id="colorInput_${idx}" value="${hex}" style="position: absolute; opacity: 0; pointer-events: none; width: 1px; height: 1px;" onchange="updateColorRow('${idx}', this.value)">
                        </div>
                        <input type="text" name="colors[${idx}][name]" id="colorName_${idx}" value="${name}" placeholder="Color Name" class="color-name-text" required>
                    </div>
                    <div style="display:flex; align-items:center; gap:6px;">
                        <div class="color-status-dropdown-pill" onclick="toggleColorVariantStatus('${idx}')" title="Click to toggle status">
                            <span class="dot"></span>
                            <span id="colorStatusText_${idx}">Active</span>
                            <i class="fas fa-chevron-down" style="font-size: 9px; margin-left: 2px;"></i>
                        </div>
                        ${multiBadge}
                    </div>
                </div>
                <input type="hidden" name="colors[${idx}][image]" value="${imgUrl}">
                <input type="hidden" name="colors[${idx}][gallery]" value="${galleryJson}">
            </div>

            ${sizeStockHtml}

            <div class="color-action-pill-group">
                <button type="button" class="color-action-icon-btn eye-btn" onclick="previewColorInModal('${idx}')" title="Preview Swatch"><i class="fas fa-eye"></i></button>
                <button type="button" class="color-action-icon-btn edit-btn" onclick="openAiRecolorForVariant('${idx}')" title="Pick Color with AI"><i class="fas fa-pen"></i></button>
                <button type="button" class="color-action-icon-btn trash-btn" onclick="this.closest('.color-variant-row').remove()" title="Delete variant"><i class="fas fa-trash-alt"></i></button>
            </div>
        `;
        container.appendChild(div);
    }

    function setPrimaryImage(idx) {
        document.getElementById('primaryImageIndex').value = idx;
        var allBadges = document.querySelectorAll('.padd-gallery-preview-grid .padd-thumb-main-badge');
        allBadges.forEach(function(badge) {
            badge.textContent = 'Gallery';
            badge.style.background = 'rgba(0,0,0,0.6)';
        });
        var activeBadge = document.getElementById('badge_' + idx);
        if (activeBadge) {
            activeBadge.textContent = 'Main';
            activeBadge.style.background = '#1c140e';
        }
        var allBoxes = document.querySelectorAll('.padd-gallery-preview-grid .padd-gallery-thumb-box');
        allBoxes.forEach(function(b) { b.classList.remove('is-primary'); });
        var targetBox = document.getElementById('thumb_box_' + idx);
        if (targetBox) targetBox.classList.add('is-primary');
    }

    function removeThumbBox(btn) {
        var box = btn.closest('.padd-gallery-thumb-box');
        if (box) {
            var wasPrimary = box.querySelector('.padd-thumb-main-badge').textContent === 'Main';
            box.remove();
            if (wasPrimary) {
                var firstRemaining = document.querySelector('.padd-gallery-preview-grid .padd-gallery-thumb-box');
                if (firstRemaining) {
                    var idx = firstRemaining.getAttribute('data-idx');
                    setPrimaryImage(idx);
                }
            }
        }
    }

    // WYSIWYG Live Formatting Engine for Product Description
    function formatDoc(cmd, val = null) {
        var editor = document.getElementById('wysiwygEditor');
        if (editor) editor.focus();
        document.execCommand(cmd, false, val);
        syncEditorToTextarea();
        updateToolbarState();
    }

    function formatCodeBlock() {
        var editor = document.getElementById('wysiwygEditor');
        if (!editor) return;
        var selection = window.getSelection();
        if (selection.rangeCount > 0) {
            var range = selection.getRangeAt(0);
            var selectedText = range.toString();
            if (selectedText) {
                var codeNode = document.createElement('code');
                codeNode.textContent = selectedText;
                range.deleteContents();
                range.insertNode(codeNode);
            } else {
                document.execCommand('formatBlock', false, 'pre');
            }
        }
        syncEditorToTextarea();
    }

    function insertLinkInDoc() {
        var url = prompt('Enter website link URL:', 'https://');
        if (url && url.trim()) {
            formatDoc('createLink', url.trim());
        }
    }

    function insertImageInDoc() {
        var url = prompt('Enter public image URL to embed:', 'https://');
        if (url && url.trim()) {
            formatDoc('insertImage', url.trim());
        }
    }

    function syncEditorToTextarea() {
        var editor = document.getElementById('wysiwygEditor');
        var input = document.getElementById('descriptionInput');
        if (editor && input) {
            input.value = editor.innerHTML;
        }
    }

    function updateToolbarState() {
        var btnB = document.getElementById('btnBold');
        var btnI = document.getElementById('btnItalic');
        var btnU = document.getElementById('btnUnderline');
        if (btnB) btnB.classList.toggle('active', document.queryCommandState('bold'));
        if (btnI) btnI.classList.toggle('active', document.queryCommandState('italic'));
        if (btnU) btnU.classList.toggle('active', document.queryCommandState('underline'));
    }

    document.addEventListener('DOMContentLoaded', function() {
        var editor = document.getElementById('wysiwygEditor');
        if (editor) {
            ['keyup', 'mouseup', 'click'].forEach(function(evt) {
                editor.addEventListener(evt, updateToolbarState);
            });
        }
    });

    function wrapText(id, before, after) {
        var area = document.getElementById(id);
        if (!area) return;
        var start = area.selectionStart;
        var end = area.selectionEnd;
        var val = area.value;
        var sel = val.substring(start, end);
        area.value = val.substring(0, start) + before + sel + after + val.substring(end);
        area.focus();
    }

    function insertLinkPrompt() {
        var url = prompt('Enter destination URL:', 'https://');
        if (url) {
            wrapText('descriptionInput', '<a href="' + url + '" target="_blank">', '</a>');
        }
    }


    // =========================================================================
    // PRODUCT HIGHLIGHTS INTERACTIVE LOGIC (Add, Delete, Max 10, Counter)
    // =========================================================================
    var highlightFeatureIcons = [
        { icon: 'fas fa-seedling', bg: '#EDE9FE', color: '#7C3AED' },
        { icon: 'fas fa-feather-alt', bg: '#E0E7FF', color: '#4F46E5' },
        { icon: 'fas fa-palette', bg: '#FCE7F3', color: '#DB2777' },
        { icon: 'fas fa-tshirt', bg: '#FEF3C7', color: '#D97706' },
        { icon: 'fas fa-soap', bg: '#CCFBF1', color: '#0D9488' },
        { icon: 'fas fa-shield-alt', bg: '#DCFCE7', color: '#16A34A' },
        { icon: 'fas fa-gem', bg: '#F3E8FF', color: '#9333EA' },
        { icon: 'fas fa-magic', bg: '#FFE4E6', color: '#E11D48' },
        { icon: 'fas fa-crown', bg: '#FEF9C3', color: '#CA8A04' }
    ];

    
    // =========================================================================
    // AI FASHION VISION & AUTOMATED DESCRIPTION + HIGHLIGHTS GENERATOR
    // =========================================================================
    function autoPopulateHighlightsList(highlightsArray) {
        var list = document.getElementById('highlightItemsList');
        if (!list || !Array.isArray(highlightsArray) || highlightsArray.length === 0) return;

        list.innerHTML = '';
        highlightsArray.slice(0, 10).forEach(function(hlText) {
            addNewHighlightRow(hlText);
        });
        updateHighlightCounter();
    }

    function autoGenerateCopyFromImage(filename, base64Data) {
        var nameInput = document.getElementById('pName');
        var currName = nameInput ? nameInput.value.trim() : '';

        // If product name is empty, auto-detect product title from image
        var pNameParam = currName;
        if (!pNameParam && filename) {
            var clean = filename.replace(/\.[^/.]+$/, '').replace(/[-_]/g, ' ');
            pNameParam = clean;
        }

        var fd = new FormData();
        fd.append('name', pNameParam);
        fd.append('filename', filename || '');
        if (base64Data && base64Data.indexOf('data:image') === 0) {
            fd.append('image_base64', base64Data);
        }

        var catSel = document.getElementById('pCategory');
        if (catSel && catSel.selectedIndex > 0) {
            fd.append('category', catSel.options[catSel.selectedIndex].text);
        }

        // Visual pulsing indicator on Description & Highlights
        var editor = document.getElementById('wysiwygEditor');
        var hCard = document.getElementById('highlightsCard');
        if (editor) editor.style.opacity = '0.6';
        if (hCard) hCard.style.opacity = '0.7';

        fetch('<?= base_url("api/v1/ai/generate_summary.php") ?>', {
            method: 'POST',
            body: fd
        })
        .then(function(r) { return r.json(); })
        .then(function(res) {
            if (res && res.success) {
                // 1. Auto-fill Product Name if currently empty
                if (nameInput && (!nameInput.value || nameInput.value.trim() === '')) {
                    if (res.product_name) {
                        nameInput.value = res.product_name;
                        // flash soft gold highlight
                        nameInput.style.borderColor = '#10B981';
                        setTimeout(function() { nameInput.style.borderColor = ''; }, 1500);
                    }
                }

                // 2. Auto-fill Short Summary
                var summaryInput = document.getElementById('pSummary');
                var counter = document.getElementById('summaryCounter');
                if (summaryInput && res.summary) {
                    summaryInput.value = res.summary;
                    if (counter) counter.textContent = res.summary.length + '/150';
                    summaryInput.style.borderColor = '#10B981';
                    setTimeout(function() { summaryInput.style.borderColor = ''; }, 1500);
                }

                // 3. Auto-fill Rich Product Description
                var descInput = document.getElementById('descriptionInput');
                if (editor && res.description) {
                    editor.innerHTML = '<p>' + res.description + '</p>';
                    if (descInput) descInput.value = editor.innerHTML;
                    editor.style.borderColor = '#10B981';
                    setTimeout(function() { editor.style.borderColor = ''; }, 1500);
                }

                // 4. Auto-fill Product Highlights list
                if (res.highlights && Array.isArray(res.highlights)) {
                    autoPopulateHighlightsList(res.highlights);
                }
            }
        })
        .catch(function(err) {
            console.error('Auto AI copy generation error:', err);
        })
        .finally(function() {
            if (editor) editor.style.opacity = '1';
            if (hCard) hCard.style.opacity = '1';
        });
    }

    function updateHighlightCounter() {
        var list = document.getElementById('highlightItemsList');
        var badge = document.getElementById('highlightCounterBadge');
        var num = document.getElementById('highlightCountNumber');
        var addBtn = document.getElementById('btnAddHighlight');
        if (!list) return;

        var count = list.querySelectorAll('.highlight-row-item').length;
        if (num) num.textContent = count;
        if (badge) {
            badge.style.color = count >= 10 ? '#DC2626' : '#7C3AED';
            badge.style.background = count >= 10 ? '#FEE2E2' : '#F3E8FF';
        }
        if (addBtn) {
            if (count >= 10) {
                addBtn.disabled = true;
                addBtn.style.opacity = '0.5';
                addBtn.style.cursor = 'not-allowed';
            } else {
                addBtn.disabled = false;
                addBtn.style.opacity = '1';
                addBtn.style.cursor = 'pointer';
            }
        }
    }

    function addNewHighlightRow(customText) {
        var list = document.getElementById('highlightItemsList');
        if (!list) return;

        var currentItems = list.querySelectorAll('.highlight-row-item');
        if (currentItems.length >= 10) {
            alert('મહત્તમ 10 હાઈલાઈટ્સ ઉમેરી શકાય છે (Max 10 highlights reached).');
            return;
        }

        var randIcon = highlightFeatureIcons[currentItems.length % highlightFeatureIcons.length];
        var itemDiv = document.createElement('div');
        itemDiv.className = 'highlight-row-item';
        itemDiv.innerHTML = `
            <div class="hl-drag-handle" title="Drag to reorder"><i class="fas fa-grip-vertical"></i></div>
            <div class="hl-feature-icon" style="background: ${randIcon.bg}; color: ${randIcon.color};"><i class="${randIcon.icon}"></i></div>
            <input type="text" name="highlights[]" class="hl-input-field" value="${customText || ''}" placeholder="Enter product feature highlight..." maxlength="120" oninput="updateHighlightCounter()">
            <button type="button" class="hl-delete-btn" onclick="removeHighlightRow(this)" title="Delete highlight"><i class="fas fa-trash-alt"></i></button>
        `;
        list.appendChild(itemDiv);
        updateHighlightCounter();

        var input = itemDiv.querySelector('.hl-input-field');
        if (input && !customText) input.focus();
    }

    function removeHighlightRow(btn) {
        var row = btn.closest('.highlight-row-item');
        if (row) {
            row.style.transition = 'all 0.2s ease';
            row.style.opacity = '0';
            row.style.transform = 'scale(0.9)';
            setTimeout(function() {
                if (row.parentNode) row.parentNode.removeChild(row);
                updateHighlightCounter();
            }, 200);
        }
    }

</script>

</body>
</html>
