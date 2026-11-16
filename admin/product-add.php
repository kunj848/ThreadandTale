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

    // Variants handling
    $enableVariants = isset($_POST['enable_variants']) ? 1 : 0;
    $variants = [];
    if ($enableVariants && !empty($_POST['sizes']) && is_array($_POST['sizes'])) {
        $variantStock = $_POST['variant_stock'] ?? [];
        $totalVariantStock = 0;
        foreach ($_POST['sizes'] as $size) {
            $stk = isset($variantStock[$size]) ? (int)$variantStock[$size] : 10;
            $variants[] = [
                'size' => $size,
                'stock' => $stk,
                'price_delta' => 0.0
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
                'sizes' => !empty($_POST['sizes']) && is_array($_POST['sizes']) ? array_values($_POST['sizes']) : [],
                'variants' => $variants,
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
    <!-- Preload Three.js for Real-Time 3D Avatar Rendering -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>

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
            grid-template-columns: 2fr 1fr;
            gap: 24px;
            align-items: start;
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
            gap: 16px;
            background: #FFFFFF;
            padding: 14px 22px;
            border-radius: 24px;
            border: 1px solid #F0EEF8;
            box-shadow: 0 10px 30px rgba(124, 58, 237, 0.05), 0 1px 3px rgba(0,0,0,0.02);
            position: relative;
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
            flex-wrap: nowrap;
        }
        .color-variant-row:hover {
            border-color: #DDD6FE;
            box-shadow: 0 14px 38px rgba(124, 58, 237, 0.09);
            transform: translateY(-2px);
        }
        .color-row-left {
            display: flex;
            align-items: center;
            gap: 14px;
            min-width: 250px;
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
            font-size: 15px;
            font-weight: 800;
            color: #1F2937;
            border: none;
            outline: none;
            background: transparent;
            font-family: inherit;
            width: 130px;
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
        .color-size-stock-card {
            display: flex;
            flex-direction: column;
            gap: 6px;
            align-items: flex-start;
        }
        .color-size-stock-title {
            font-size: 12px;
            font-weight: 800;
            color: #7C3AED;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .color-size-stock-boxes-row {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .color-size-box-item {
            width: 48px;
            height: 52px;
            background: #FFFFFF;
            border: 1.5px solid #F0EEF8;
            border-radius: 12px;
            box-shadow: 0 2px 6px rgba(0,0,0,0.03);
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            gap: 2px;
            transition: all 0.2s;
        }
        .color-size-box-item:hover, .color-size-box-item:focus-within {
            border-color: #C4B5FD;
            box-shadow: 0 4px 12px rgba(139,92,246,0.12);
        }
        .color-size-box-label {
            font-size: 11px;
            font-weight: 800;
            color: #6B7280;
            text-transform: uppercase;
        }
        .color-size-box-input {
            width: 36px;
            height: 22px;
            border: none;
            outline: none;
            text-align: center;
            font-size: 13.5px;
            font-weight: 800;
            color: #111827;
            background: transparent;
        }

        /* Total Stock Pill */
        .color-total-stock-pill {
            background: #FAF7FD;
            border: 1.5px solid #EDE9FE;
            border-radius: 16px;
            padding: 8px 16px;
            display: flex;
            align-items: center;
            gap: 10px;
            box-shadow: 0 2px 8px rgba(124, 58, 237, 0.04);
            flex-shrink: 0;
        }
        .color-total-stock-icon {
            font-size: 18px;
            color: #8B5CF6;
        }
        .color-total-stock-label {
            font-size: 10.5px;
            font-weight: 700;
            color: #6B7280;
            line-height: 1.1;
        }
        .color-total-stock-val {
            font-size: 18px;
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
            grid-template-columns: repeat(5, 1fr);
            gap: 12px;
            margin-top: 16px;
            padding-top: 14px;
            border-top: 1px dashed #E5E7EB;
        }
        .variant-stock-item {
            background: #F8F7FD;
            border: 1px solid #EDE9FE;
            border-radius: 10px;
            padding: 8px 10px;
            text-align: center;
        }
        .variant-stock-title {
            font-size: 11px;
            font-weight: 700;
            color: #b5832e;
            margin-bottom: 4px;
        }
        .variant-stock-input {
            width: 100%;
            height: 28px;
            border-radius: 6px;
            border: 1px solid #D9CBBA;
            text-align: center;
            font-size: 12.5px;
            font-weight: 600;
            color: #1a120c;
            background: #ffffff;
            outline: none;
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
            grid-template-columns: repeat(4, 1fr);
            gap: 10px;
            margin-top: 14px;
        }
        .padd-gallery-thumb-box {
            position: relative;
            aspect-ratio: 3/4;
            border-radius: 12px;
            overflow: hidden;
            border: 1px solid #E5E7EB;
            background: #F9FAFB;
        }
        .padd-gallery-thumb-box img {
            width: 100%;
            height: 100%;
            object-fit: cover;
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
    </style>
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="admin-main">
    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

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

                                <!-- Dynamic stock inputs per size -->
                                <div class="variant-stock-grid" id="variantStockGrid">
                                    <?php foreach (['S', 'M', 'L', 'XL', 'XXL'] as $sz): ?>
                                        <div class="variant-stock-item" id="stockBox_<?= $sz ?>" style="display: none;">
                                            <div class="variant-stock-title">Size <?= $sz ?></div>
                                            <input type="number" min="0" name="variant_stock[<?= $sz ?>]" value="10" class="variant-stock-input" oninput="recalcTotalVariantStock()">
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                        </div>

                        <!-- 3b. Color Variants Card matching Mockup -->
                        <div class="padd-card">
                            <div class="padd-card-header" style="align-items: center;">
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

                            <!-- Filter & Search row matching mockup -->
                            <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px; margin: 12px 0 16px; flex-wrap: wrap;">
                                <div style="flex: 1; min-width: 200px; position: relative;">
                                    <i class="fas fa-search" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #9CA3AF; font-size: 13px;"></i>
                                    <input type="text" id="colorSearchInput" oninput="filterColorVariants(this.value)" placeholder="Search color variants..." style="width: 100%; height: 38px; border-radius: 10px; border: 1.5px solid #E5E7EB; background: #FAF9FD; padding: 0 14px 0 36px; font-size: 13px; color: #374151; outline: none; transition: all 0.2s;">
                                </div>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <div style="display: flex; align-items: center; gap: 8px; background: #FAF9FD; border: 1.5px solid #E5E7EB; border-radius: 10px; padding: 0 12px; height: 38px; font-size: 12.5px; font-weight: 600; color: #4B5563;">
                                        <i class="fas fa-filter" style="font-size: 11px; color: #6B7280;"></i>
                                        <span>All Status</span>
                                        <i class="fas fa-chevron-down" style="font-size: 10px; color: #9CA3AF;"></i>
                                    </div>
                                    <div style="display: flex; align-items: center; background: #F3EDFF; border-radius: 10px; padding: 2px;">
                                        <button type="button" style="width: 32px; height: 32px; border-radius: 8px; border: none; background: #FFFFFF; color: #7C3AED; box-shadow: 0 2px 4px rgba(0,0,0,0.06); cursor: pointer;"><i class="fas fa-th-large" style="font-size: 12px;"></i></button>
                                        <button type="button" style="width: 32px; height: 32px; border-radius: 8px; border: none; background: transparent; color: #9CA3AF; cursor: pointer;"><i class="fas fa-list" style="font-size: 12px;"></i></button>
                                    </div>
                                </div>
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

                            <!-- Cloud Upload Dropzone -->
                            <div class="padd-dropzone" onclick="document.getElementById('multiImageInput').click();">
                                <div class="padd-dropzone-cloud-icon"><i class="fas fa-cloud-upload-alt"></i></div>
                                <div class="padd-dropzone-title">Drag & Drop Images Here</div>
                                <div class="padd-dropzone-title" style="font-weight: 500; font-size: 12.5px;">or <span class="click-browse">click to browse</span></div>
                                <div class="padd-dropzone-sub">
                                    <i class="fas fa-check-circle"></i> Supports: JPG, PNG, WebP | Max Size: 5MB per image
                                </div>
                            </div>
                            <input type="file" name="product_images[]" id="multiImageInput" style="display: none;" multiple accept="image/*" onchange="handleMultiImageSelect(this)">
                            <input type="hidden" name="primary_image_index" id="primaryImageIndex" value="0">

                            <!-- Gallery Preview Grid matching mockup 2 -->
                            <div class="padd-gallery-preview-grid" id="galleryPreviewGrid">
                                <!-- Populated dynamically when user uploads or selects images -->
                            </div>
                        </div>

                        <!-- 2. Product Status Card -->
                        <div class="padd-card">
                            <div class="padd-card-header" style="margin-bottom: 14px;">
                                <div class="padd-card-title-left">
                                    <div class="padd-card-icon"><i class="fas fa-cog"></i></div>
                                    <div>
                                        <h2 class="padd-card-title">Product Status</h2>
                                        <p class="padd-card-sub">Set product visibility and featured status</p>
                                    </div>
                                </div>
                            </div>

                            <!-- Status Select -->
                            <div class="padd-field-group">
                                <label class="padd-label" for="pStatus">Status <span class="req">*</span></label>
                                <div class="padd-input-wrap">
                                    <i class="fas fa-circle field-icon" style="color: #16a34a;"></i>
                                    <select name="status" id="pStatus" required>
                                        <option value="active" selected>Active</option>
                                        <option value="draft">Draft</option>
                                        <option value="archived">Archived</option>
                                    </select>
                                </div>
                            </div>

                            <!-- Featured Product Toggle -->
                            <div class="padd-setting-row">
                                <div class="padd-setting-left">
                                    <i class="fas fa-star" style="color: #c59b27; font-size: 15px;"></i>
                                    <div>
                                        <div class="padd-setting-title">Featured Product</div>
                                        <div class="padd-setting-sub">Show this product in featured section</div>
                                    </div>
                                </div>
                                <label class="switch-toggle">
                                    <input type="checkbox" name="is_featured" value="1" checked>
                                    <span class="switch-slider"></span>
                                </label>
                            </div>

                            <!-- Allow Reviews Toggle -->
                            <div class="padd-setting-row">
                                <div class="padd-setting-left">
                                    <i class="far fa-comment-dots" style="color: #9d7524; font-size: 15px;"></i>
                                    <div>
                                        <div class="padd-setting-title">Allow Reviews</div>
                                        <div class="padd-setting-sub">Allow customers to review this product</div>
                                    </div>
                                </div>
                                <label class="switch-toggle">
                                    <input type="checkbox" name="allow_reviews" value="1" checked>
                                    <span class="switch-slider"></span>
                                </label>
                            </div>

                        </div>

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

    // Discount percentage auto-calculation
    function calcDiscount() {
        var reg = parseFloat(document.getElementById('pRegPrice').value) || 0;
        var sale = parseFloat(document.getElementById('pSalePrice').value) || 0;
        var sellingInput = document.getElementById('pSellingPrice');
        var tipBox = document.getElementById('discountTipBox');
        var tipText = document.getElementById('discountTipText');

        if (sale > 0 && reg > 0) {
            sellingInput.value = sale.toFixed(2);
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
        recalcTotalVariantStock();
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
            sizes = ['S', 'M', 'L', 'XL', 'XXL'];
        }
        return sizes;
    }

    function buildSizeStockHtml(idx) {
        var sizes = getSelectedSizesList();
        var totalStock = 0;
        var html = `<div class="color-size-stock-card">`;
        html += `
            <div class="color-size-stock-title">
                <i class="fas fa-layer-group"></i> Size &amp; Stock
            </div>
            <div class="color-size-stock-boxes-row">
        `;
        sizes.forEach(function(sz) {
            var defaultVal = 10;
            totalStock += defaultVal;
            html += `
                <div class="color-size-box-item">
                    <span class="color-size-box-label">${sz}</span>
                    <input type="number" min="0" name="colors[${idx}][sizes][${sz}]" value="${defaultVal}" class="color-size-box-input" oninput="updateRowTotalStock('${idx}')">
                </div>
            `;
        });
        html += `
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

    function addColorRow() {
        var container = document.getElementById('colorsContainer');
        var idx = new Date().getTime(); // unique index
        var defaultHex = '#8B5CF6';
        var autoName = getClosestColorName(defaultHex);
        var sizeStockHtml = buildSizeStockHtml(idx);

        var div = document.createElement('div');
        div.className = 'color-variant-row';
        div.id = 'colorRow_' + idx;
        div.innerHTML = `
            <div class="color-row-left">
                <input type="checkbox" class="color-row-checkbox" checked title="Select variant">
                <div class="color-avatar-img-wrap" id="tshirtWrap_${idx}">
                    <svg viewBox="0 0 100 100" fill="${defaultHex}">
                        <path d="M 32 18 C 36 28 64 28 68 18 L 84 28 L 74 44 L 66 38 L 66 82 C 66 84 64 86 62 86 L 38 86 C 36 86 34 84 34 82 L 34 38 L 26 44 L 16 28 Z" id="tshirtSvg_${idx}"/>
                    </svg>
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
                <button type="button" class="color-action-icon-btn copy-btn" onclick="duplicateColorRow('${idx}')" title="Duplicate Variant"><i class="fas fa-copy"></i></button>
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
            label.className = 'size-pill-label';
            label.innerHTML = '<input type="checkbox" name="sizes[]" value="' + size + '" checked onchange="toggleSizeStockBox(\'' + size + '\', this.checked)"><span>' + size + '</span>';
            row.insertBefore(label, btn);

            var grid = document.getElementById('variantStockGrid');
            var box = document.createElement('div');
            box.className = 'variant-stock-item';
            box.id = 'stockBox_' + size;
            box.innerHTML = '<div class="variant-stock-title">Size ' + size + '</div><input type="number" min="0" name="variant_stock[' + size + ']" value="10" class="variant-stock-input" oninput="recalcTotalVariantStock()">';
            grid.appendChild(box);

            recalcTotalVariantStock();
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
    });

    var uploadedMasterImageBase64 = null;

    function handleMultiImageSelect(input) {
        var grid = document.getElementById('galleryPreviewGrid');
        if (!grid || !input || !input.files) return;

        if (input.files && input.files.length > 0) {
            // First file to validate
            var primaryFile = input.files[0];
            var valReader = new FileReader();
            valReader.onload = function(ve) {
                var base64Data = ve.target.result;
                
                // Show AI Validating Indicator on dropzone
                var dropzone = document.getElementById('imageDropzone');
                var originalDropzoneHtml = dropzone ? dropzone.innerHTML : '';
                if (dropzone) {
                    dropzone.innerHTML = `
                        <div style="padding: 24px 0; text-align: center;">
                            <i class="fas fa-microchip fa-spin" style="font-size: 36px; color: #8B5CF6; margin-bottom: 12px;"></i>
                            <div style="font-size: 14px; font-weight: 700; color: #1F2937;">AI Checking Garment Image...</div>
                            <div style="font-size: 12px; color: #6B7280; margin-top: 4px;">કપડાં (Clothing) ની ઇમેજ વેરિફાય થઈ રહી છે...</div>
                        </div>
                    `;
                }

                var vfd = new FormData();
                vfd.append('image_base64', base64Data);

                fetch('api/validate_garment.php', { method: 'POST', body: vfd })
                    .then(r => r.json())
                    .then(res => {
                        if (dropzone) dropzone.innerHTML = originalDropzoneHtml;

                        if (res.success && res.is_garment === false) {
                            // Block non-garment image!
                            input.value = '';
                            uploadedMasterImageBase64 = null;
                            grid.innerHTML = '';
                            alert('❌ AI Validation Error:\nઆ ઈમેજ કપડાં (Clothing/Garments) ની નથી!\n' +
                                  (res.message || 'માત્ર કપડાં (T-Shirts, Shirts, Kurtis, Dresses, Suits) ની ઇમેજ જ અપલોડ કરી શકાશે. પ્રાણીઓ, કુદરતી દ્રશ્યો કે અન્ય ફોટો માન્ય નથી.'));
                            return;
                        }

                        // Garment validated! Proceed with populating preview
                        populateGalleryAndEnableAiVariants(input);
                    })
                    .catch(err => {
                        if (dropzone) dropzone.innerHTML = originalDropzoneHtml;
                        populateGalleryAndEnableAiVariants(input);
                    });
            };
            valReader.readAsDataURL(primaryFile);
        }
    }

    function populateGalleryAndEnableAiVariants(input) {
        var grid = document.getElementById('galleryPreviewGrid');
        if (!grid || !input || !input.files) return;

        grid.innerHTML = '';
        for (var i = 0; i < input.files.length; i++) {
            (function(file, idx) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    var box = document.createElement('div');
                    box.className = 'padd-gallery-thumb-box' + (idx === 0 ? ' is-primary' : '');
                    box.id = 'thumb_box_' + idx;
                    box.setAttribute('data-idx', idx);
                    box.onclick = function() { setPrimaryImage(idx); };
                    box.innerHTML = '<img src="' + e.target.result + '" alt="Upload Preview">' +
                        '<span class="padd-thumb-main-badge" id="badge_' + idx + '" style="' + (idx === 0 ? 'background:#1c140e;' : 'background:rgba(0,0,0,0.6);') + '">' + (idx === 0 ? 'Main' : 'Gallery') + '</span>' +
                        '<button type="button" class="padd-thumb-trash-btn" onclick="event.stopPropagation(); removeThumbBox(this)"><i class="fas fa-trash-alt"></i></button>';
                    grid.appendChild(box);

                    // If primary image uploaded, store for AI recoloring and update Color Variants preview
                    if (idx === 0) {
                        uploadedMasterImageBase64 = e.target.result;
                        updateColorVariantsPreviewWithUploadedImage(e.target.result);

                        if (typeof applyTextureToAvatar === 'function') {
                            applyTextureToAvatar(e.target.result);
                        }
                    }
                };
                reader.readAsDataURL(file);
            })(input.files[i], i);
        }
        var pIdx = document.getElementById('primaryImageIndex');
        if (pIdx) pIdx.value = '0';
    }

    // Function to update the small garment preview in Color Variants with uploaded clothes image
    function updateColorVariantsPreviewWithUploadedImage(imgSrc) {
        var wraps = document.querySelectorAll('.color-preview-tshirt-wrap');
        wraps.forEach(function(wrap) {
            wrap.innerHTML = '<img src="' + imgSrc + '" style="width:100%; height:100%; object-fit:cover; border-radius:10px;">';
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
                        <div>
                            <div style="font-weight:700; font-size:13.5px; color:#1F2937; margin-bottom:4px;">✨ Garment Image Detected!</div>
                            <div style="font-size:12px; color:#6B7280; line-height:1.45;">કપડાંનો કલર પસંદ કરો. AI મોડલ, સ્કીન ટોન અને બેકગ્રાઉન્ડને કોઈપણ અસર કર્યા વગર માત્ર કપડાંનો જ કલર બદલશે.</div>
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

    function generateAndSaveBatchAiVariants() {
        var checked = document.querySelectorAll('#aiMultiColorPills input[type="checkbox"]:checked');
        if (checked.length === 0) {
            alert('Please select at least one color variant.');
            return;
        }

        if (!uploadedMasterImageBase64) {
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
                    Generating ${variants.length} AI color variants and storing them into Color Variants table...
                </div>
            `;
        }

        var fd = new FormData();
        fd.append('action', 'batch_preview');
        fd.append('image_base64', uploadedMasterImageBase64);
        fd.append('variants', JSON.stringify(variants));

        fetch('api/ai_recolor_action.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                if (loader) loader.style.display = 'none';
                if (btn) btn.style.display = 'flex';
                if (data.success && data.variants && data.variants.length > 0) {
                    data.variants.forEach(function(v) {
                        addColorRowWithImage(v.color_name, v.hex, v.image_url);
                    });
                    closeAiAssistantModal();
                    alert(`🎉 Success! ${data.variants.length} AI Color Variants have been generated and stored into Color Variants!`);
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
        if (!uploadedMasterImageBase64) {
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
        fd.append('image_base64', uploadedMasterImageBase64);
        fd.append('target_hex', colHex);
        fd.append('color_name', colName);

        fetch('api/ai_recolor_action.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                loader.style.display = 'none';
                btn.style.display = 'flex';
                if (data.success) {
                    currentAiGeneratedData = data;
                    document.getElementById('aiAssistImgOrig').src = uploadedMasterImageBase64;
                    document.getElementById('aiAssistImgResult').src = '../' + data.preview_url + '?t=' + new Date().getTime();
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
        fd.append('preview_url', currentAiGeneratedData.preview_url);
        fd.append('target_hex', currentAiGeneratedData.target_hex);
        fd.append('color_name', currentAiGeneratedData.color_name);

        fetch('api/ai_recolor_action.php', { method: 'POST', body: fd })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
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
                            wrap.innerHTML = `<img src="../${data.image_url}" alt="${data.color_name}" style="width:100%; height:100%; object-fit:cover; border-radius:10px;">`;
                        }

                        // Update or add hidden image input
                        var hiddenImg = document.querySelector(`input[name="colors[${rId}][image]"]`);
                        if (hiddenImg) {
                            hiddenImg.value = data.image_url;
                        } else {
                            var infoCol = document.querySelector(`#colorRow_${rId} .color-info-col`);
                            if (infoCol) {
                                var newHidden = document.createElement('input');
                                newHidden.type = 'hidden';
                                newHidden.name = `colors[${rId}][image]`;
                                newHidden.value = data.image_url;
                                infoCol.appendChild(newHidden);
                            }
                        }

                        closeAiAssistantModal();
                        alert('✨ Success! Row updated with AI generated ' + data.color_name + ' garment!');
                        activeEditingVariantRowId = null;
                    } else {
                        // Add this approved color variant row in Color Variants card with the generated image
                        addColorRowWithImage(data.color_name, data.hex, data.image_url);
                        closeAiAssistantModal();
                        alert('✨ Success! ' + data.color_name + ' variant with recolored image has been stored and added to Color Variants!');
                    }
                } else {
                    alert('Error saving variant: ' + data.message);
                }
            })
            .catch(err => {
                alert('Save error: ' + err.message);
            });
    }

    // Function to add a color row with an actual image preview and hidden input
    function addColorRowWithImage(name, hex, imgUrl) {
        var container = document.getElementById('colorsContainer');
        var idx = new Date().getTime() + Math.floor(Math.random() * 1000);
        var sizeStockHtml = buildSizeStockHtml(idx);
        var div = document.createElement('div');
        div.className = 'color-variant-row';
        div.id = 'colorRow_' + idx;
        div.innerHTML = `
            <div class="color-row-left">
                <input type="checkbox" class="color-row-checkbox" checked title="Select variant">
                <div class="color-avatar-img-wrap" id="tshirtWrap_${idx}">
                    <img src="../${imgUrl}" alt="${name}">
                </div>
                <div class="color-circle-and-name">
                    <div class="color-circle-title-row">
                        <div class="color-circle-dot" id="colorSwatch_${idx}" style="background-color: ${hex};" onclick="document.getElementById('colorInput_${idx}').click()" title="Click to pick color">
                            <input type="color" name="colors[${idx}][hex]" id="colorInput_${idx}" value="${hex}" style="position: absolute; opacity: 0; pointer-events: none; width: 1px; height: 1px;" onchange="updateColorRow('${idx}', this.value)">
                        </div>
                        <input type="text" name="colors[${idx}][name]" id="colorName_${idx}" value="${name}" placeholder="Color Name" class="color-name-text" required>
                    </div>
                    <div class="color-status-dropdown-pill" onclick="toggleColorVariantStatus('${idx}')" title="Click to toggle status">
                        <span class="dot"></span>
                        <span id="colorStatusText_${idx}">Active</span>
                        <i class="fas fa-chevron-down" style="font-size: 9px; margin-left: 2px;"></i>
                    </div>
                </div>
                <input type="hidden" name="colors[${idx}][image]" value="${imgUrl}">
            </div>

            ${sizeStockHtml}

            <div class="color-action-pill-group">
                <button type="button" class="color-action-icon-btn eye-btn" onclick="previewColorInModal('${idx}')" title="Preview Swatch"><i class="fas fa-eye"></i></button>
                <button type="button" class="color-action-icon-btn edit-btn" onclick="openAiRecolorForVariant('${idx}')" title="Pick Color with AI"><i class="fas fa-pen"></i></button>
                <button type="button" class="color-action-icon-btn copy-btn" onclick="duplicateColorRow('${idx}')" title="Duplicate Variant"><i class="fas fa-copy"></i></button>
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

    // ==============================================================================
    // REALISTIC 3D HUMAN FITTING AVATAR ENGINE (Three.js WebGL)
    // Renders Anatomical Male & Female Mannequin with Fabric Texture Mapping
    // ==============================================================================
    var avatarScene, avatarCamera, avatarRenderer, avatarGroup;
    var avatarGarmentMesh, avatarMaterial;
    var isDraggingAvatar = false;
    var previousMousePosition = { x: 0, y: 0 };
    var currentAvatarGender = 'male';

    function init3DHumanAvatar() {
        var canvas = document.getElementById('human3DCanvas');
        var container = document.getElementById('human3DCanvasContainer');
        if (!canvas || !container) return;

        // Load Three.js dynamically if not present
        if (typeof THREE === 'undefined') {
            var script = document.createElement('script');
            script.src = 'https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js';
            script.onload = function() { setupAvatarScene(canvas, container); };
            document.head.appendChild(script);
        } else {
            setupAvatarScene(canvas, container);
        }
    }

    function setupAvatarScene(canvas, container) {
        var width = container.clientWidth || 320;
        var height = container.clientHeight || 320;

        avatarScene = new THREE.Scene();

        avatarCamera = new THREE.PerspectiveCamera(40, width / height, 0.1, 1000);
        avatarCamera.position.set(0, 0.3, 3.8);

        avatarRenderer = new THREE.WebGLRenderer({ canvas: canvas, alpha: true, antialias: true });
        avatarRenderer.setSize(width, height);
        avatarRenderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        avatarRenderer.shadowMap.enabled = true;

        // Luxury Lighting
        var ambientLight = new THREE.AmbientLight(0xFFFFFF, 0.7);
        avatarScene.add(ambientLight);

        var keyLight = new THREE.DirectionalLight(0xFCE7C8, 1.2);
        keyLight.position.set(2, 4, 3);
        avatarScene.add(keyLight);

        var fillLight = new THREE.DirectionalLight(0x93C5FD, 0.5);
        fillLight.position.set(-3, 1, 2);
        avatarScene.add(fillLight);

        var backLight = new THREE.DirectionalLight(0xD4AF37, 0.8);
        backLight.position.set(0, 2, -3);
        avatarScene.add(backLight);

        // Build Human Avatar Model
        buildHumanMesh(currentAvatarGender);

        // Mouse Drag Interaction for 360 Rotation
        container.addEventListener('mousedown', function(e) {
            isDraggingAvatar = true;
            previousMousePosition = { x: e.clientX, y: e.clientY };
        });

        window.addEventListener('mouseup', function() {
            isDraggingAvatar = false;
        });

        container.addEventListener('mousemove', function(e) {
            if (!isDraggingAvatar || !avatarGroup) return;
            var deltaX = e.clientX - previousMousePosition.x;
            var deltaY = e.clientY - previousMousePosition.y;

            avatarGroup.rotation.y += deltaX * 0.015;
            avatarGroup.rotation.x = Math.max(-0.35, Math.min(0.35, avatarGroup.rotation.x + deltaY * 0.008));

            previousMousePosition = { x: e.clientX, y: e.clientY };
        });

        // Touch Interaction for Mobile & Tablets
        container.addEventListener('touchstart', function(e) {
            if (e.touches.length === 1) {
                isDraggingAvatar = true;
                previousMousePosition = { x: e.touches[0].clientX, y: e.touches[0].clientY };
            }
        });

        container.addEventListener('touchmove', function(e) {
            if (!isDraggingAvatar || !avatarGroup || e.touches.length !== 1) return;
            var deltaX = e.touches[0].clientX - previousMousePosition.x;
            var deltaY = e.touches[0].clientY - previousMousePosition.y;

            avatarGroup.rotation.y += deltaX * 0.015;
            previousMousePosition = { x: e.touches[0].clientX, y: e.touches[0].clientY };
        });

        container.addEventListener('touchend', function() { isDraggingAvatar = false; });

        // Mouse Wheel Zoom
        container.addEventListener('wheel', function(e) {
            e.preventDefault();
            avatarCamera.position.z = Math.max(2.2, Math.min(5.5, avatarCamera.position.z + e.deltaY * 0.003));
        }, { passive: false });

        animateAvatar();
    }

    function buildHumanMesh(gender) {
        if (avatarGroup) {
            avatarScene.remove(avatarGroup);
        }
        avatarGroup = new THREE.Group();

        var isFemale = (gender === 'female');
        var shoulderWidth = isFemale ? 0.52 : 0.65;
        var waistWidth = isFemale ? 0.30 : 0.38;

        // Texture loader for high-fidelity realistic human textures
        var texLoader = new THREE.TextureLoader();
        var faceTex = texLoader.load('<?= asset('assets/images/real_human_face.png') ?>');
        faceTex.wrapS = THREE.ClampToEdgeWrapping;
        faceTex.wrapT = THREE.ClampToEdgeWrapping;

        var fullHumanTex = texLoader.load('<?= asset('assets/images/realistic_human_mannequin.png') ?>');

        // Photorealistic anatomical skin tone with subsurface scattering emulation
        var skinMat = new THREE.MeshStandardMaterial({
            color: isFemale ? 0xE8BA9F : 0xD5A88B,
            roughness: 0.38,
            metalness: 0.04,
            map: faceTex
        });

        // 1. Photorealistic Sculpted Head & Facial Contours
        var headGeo = new THREE.SphereGeometry(0.24, 64, 64);
        headGeo.scale(0.85, 1.22, 1.05);
        var headMesh = new THREE.Mesh(headGeo, skinMat);
        headMesh.position.set(0, 1.05, 0);
        avatarGroup.add(headMesh);

        // 2. Realistic Hair Mesh
        var hairMat = new THREE.MeshStandardMaterial({ color: 0x1E140F, roughness: 0.85 });
        var hairGeo = new THREE.SphereGeometry(0.255, 32, 32);
        hairGeo.scale(0.88, isFemale ? 1.45 : 1.15, 1.08);
        var hairMesh = new THREE.Mesh(hairGeo, hairMat);
        hairMesh.position.set(0, isFemale ? 1.08 : 1.14, -0.04);
        avatarGroup.add(hairMesh);

        // 3. Natural Anatomical Neck
        var neckGeo = new THREE.CylinderGeometry(0.10, 0.13, 0.26, 32);
        var neckMesh = new THREE.Mesh(neckGeo, new THREE.MeshStandardMaterial({ color: isFemale ? 0xE8BA9F : 0xD5A88B, roughness: 0.4 }));
        neckMesh.position.set(0, 0.76, 0.01);
        avatarGroup.add(neckMesh);

        // 4. Photorealistic Garment Mesh (Tailored Fit matching Reference Model)
        avatarMaterial = new THREE.MeshStandardMaterial({
            color: 0x22262B,
            roughness: 0.55,
            metalness: 0.12
        });

        // Contoured Torso Garment with natural collar & drape
        var torsoGeo = new THREE.CylinderGeometry(shoulderWidth * 0.72, waistWidth * 1.1, 1.08, 48);
        avatarGarmentMesh = new THREE.Mesh(torsoGeo, avatarMaterial);
        avatarGarmentMesh.position.set(0, 0.12, 0);
        avatarGarmentMesh.castShadow = true;
        avatarGroup.add(avatarGarmentMesh);

        // Natural Collar V-Shape
        var collarGeo = new THREE.ConeGeometry(0.22, 0.28, 4);
        var collarMesh = new THREE.Mesh(collarGeo, avatarMaterial);
        collarMesh.rotation.x = Math.PI;
        collarMesh.position.set(0, 0.58, 0.12);
        avatarGroup.add(collarMesh);

        // 5. Natural Articulated Arms and Sleeves
        [-1, 1].forEach(function(side) {
            // Sleeve
            var sleeveGeo = new THREE.CylinderGeometry(0.12, 0.095, 0.82, 32);
            var sleeve = new THREE.Mesh(sleeveGeo, avatarMaterial);
            sleeve.position.set(side * (shoulderWidth * 0.58 + 0.06), 0.20, 0);
            sleeve.rotation.z = side * -0.18;
            avatarGroup.add(sleeve);

            // Natural Forearm & Hands
            var forearmGeo = new THREE.CylinderGeometry(0.08, 0.065, 0.62, 32);
            var forearmMat = new THREE.MeshStandardMaterial({ color: isFemale ? 0xE8BA9F : 0xD5A88B, roughness: 0.42 });
            var forearm = new THREE.Mesh(forearmGeo, forearmMat);
            forearm.position.set(side * (shoulderWidth * 0.65 + 0.10), -0.46, 0.03);
            forearm.rotation.z = side * -0.08;
            avatarGroup.add(forearm);
        });

        // 6. Tailored Trousers / Lower Garment
        var trouserMat = new THREE.MeshStandardMaterial({ color: 0x3A3F47, roughness: 0.75 });
        var legGeo = new THREE.CylinderGeometry(waistWidth * 1.05, 0.32, 1.25, 48);
        var legs = new THREE.Mesh(legGeo, trouserMat);
        legs.position.set(0, -0.96, 0);
        avatarGroup.add(legs);

        // 7. High-End Studio Stand Base
        var standGeo = new THREE.CylinderGeometry(0.72, 0.76, 0.06, 48);
        var standMat = new THREE.MeshStandardMaterial({ color: 0x1B1612, metalness: 0.7, roughness: 0.25 });
        var stand = new THREE.Mesh(standGeo, standMat);
        stand.position.set(0, -1.62, 0);
        avatarGroup.add(stand);

        avatarGroup.position.set(0, 0.12, 0);
        avatarScene.add(avatarGroup);
    }

    function animateAvatar() {
        requestAnimationFrame(animateAvatar);
        if (!isDraggingAvatar && avatarGroup) {
            avatarGroup.rotation.y += 0.005; // Gentle elegant auto-turntable
        }
        if (avatarRenderer && avatarScene && avatarCamera) {
            avatarRenderer.render(avatarScene, avatarCamera);
        }
    }

    function set3DAvatarGender(gender) {
        currentAvatarGender = gender;
        var btnM = document.getElementById('btnAvatarMale');
        var btnF = document.getElementById('btnAvatarFemale');
        if (btnM && btnF) {
            if (gender === 'male') {
                btnM.style.background = 'rgba(212,175,55,0.2)';
                btnM.style.borderColor = '#D4AF37';
                btnM.style.color = '#F5E8C9';
                btnF.style.background = 'transparent';
                btnF.style.borderColor = 'rgba(212,175,55,0.3)';
                btnF.style.color = '#C5A059';
            } else {
                btnF.style.background = 'rgba(212,175,55,0.2)';
                btnF.style.borderColor = '#D4AF37';
                btnF.style.color = '#F5E8C9';
                btnM.style.background = 'transparent';
                btnM.style.borderColor = 'rgba(212,175,55,0.3)';
                btnM.style.color = '#C5A059';
            }
        }
        buildHumanMesh(gender);
    }

    function reset3DAvatarView() {
        if (avatarGroup) {
            avatarGroup.rotation.set(0, 0, 0);
        }
        if (avatarCamera) {
            avatarCamera.position.set(0, 0.3, 3.8);
        }
    }

    // Apply Uploaded Image Texture directly onto 3D Human Avatar
    function applyTextureToAvatar(imageUrl) {
        if (!imageUrl) return;

        var img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = function() {
            var canvasTexture = new THREE.CanvasTexture(img);
            canvasTexture.wrapS = THREE.ClampToEdgeWrapping;
            canvasTexture.wrapT = THREE.ClampToEdgeWrapping;
            canvasTexture.center.set(0.5, 0.5);
            canvasTexture.repeat.set(1.0, 1.0);
            canvasTexture.needsUpdate = true;

            if (avatarMaterial) {
                avatarMaterial.map = canvasTexture;
                avatarMaterial.color.setHex(0xFFFFFF); // Show real fabric image color
                avatarMaterial.roughness = 0.5;
                avatarMaterial.needsUpdate = true;
            }

            // Also map texture to torso and arms directly
            if (avatarGroup) {
                avatarGroup.traverse(function(child) {
                    if (child.isMesh && child.material === avatarMaterial) {
                        child.material.map = canvasTexture;
                        child.material.color.setHex(0xFFFFFF);
                        child.material.needsUpdate = true;
                    }
                });
            }

            var badge = document.getElementById('textureMapBadge');
            if (badge) {
                badge.style.display = 'inline-flex';
                badge.innerHTML = '<i class="fas fa-check-circle"></i> Fabric Live Mapped';
                setTimeout(function() { badge.style.display = 'none'; }, 4500);
            }
        };
        img.src = imageUrl;
    }

    // Hook into file selection to texture map the avatar in real-time
    var originalHandleMultiSelect = window.handleMultiImageSelect;
    window.handleMultiImageSelect = function(input) {
        if (typeof originalHandleMultiSelect === 'function') {
            originalHandleMultiSelect(input);
        }
        if (input && input.files && input.files[0]) {
            var reader = new FileReader();
            reader.onload = function(e) {
                applyTextureToAvatar(e.target.result);
            };
            reader.readAsDataURL(input.files[0]);
        }
    };

    document.addEventListener('DOMContentLoaded', function() {
        setTimeout(init3DHumanAvatar, 500);
    });
</script>

</body>
</html>
