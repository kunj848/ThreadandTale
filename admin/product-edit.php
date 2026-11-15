<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/services/ProductService.php';
require_once dirname(__DIR__) . '/services/ImageStorageService.php';
require_once dirname(__DIR__) . '/services/CloudinaryService.php';
require_once dirname(__DIR__) . '/services/SkuService.php';

$id = $_GET['id'] ?? ($_POST['id'] ?? 0);
$product = ProductService::getProductById($id);

if (!$product) {
    set_flash('error', 'Product not found.');
    redirect(base_url('admin/products.php'));
}

$error = null;
$categories = ProductService::getCategories(false);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    $name = trim($_POST['name'] ?? '');
    $sku = strtoupper(trim($_POST['sku'] ?? ''));
    $categoryId = !empty($_POST['category_id']) ? (int)$_POST['category_id'] : null;
    $price = (float)($_POST['price'] ?? 0);
    $salePrice = !empty($_POST['sale_price']) ? (float)$_POST['sale_price'] : null;
    $stockQuantity = (int)($_POST['stock_quantity'] ?? 0);
    $lowStockThreshold = (int)($_POST['low_stock_threshold'] ?? 10);
    $status = $_POST['status'] ?? 'active';
    $isFeatured = !empty($_POST['is_featured']) ? 1 : 0;
    $shortDescription = trim($_POST['short_description'] ?? '');
    $description = trim($_POST['description'] ?? '');

    if (empty($name) || empty($sku) || $price <= 0) {
        $error = 'Please fill in all required fields (Product Name, SKU, and a valid Price).';
    } else {
        // Handle Colors with Multi-Image Support
        $colors = [];
        if (!empty($_POST['colors']) && is_array($_POST['colors'])) {
            foreach ($_POST['colors'] as $cKey => $c) {
                $cName = trim($c['name'] ?? '');
                $cHex = trim($c['hex'] ?? '#000000');
                $cImage = trim($c['image'] ?? '');
                $cGallery = !empty($c['gallery']) ? (is_array($c['gallery']) ? $c['gallery'] : json_decode($c['gallery'], true)) : [];
                if (!is_array($cGallery)) $cGallery = [];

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

                if ($cName !== '') {
                    $colors[] = [
                        'name' => $cName,
                        'hex' => $cHex,
                        'image' => $cImage,
                        'gallery' => array_values(array_unique(array_filter($cGallery)))
                    ];
                }
            }
        }

        $updateData = [
            'name' => $name,
            'sku' => $sku,
            'category_id' => $categoryId,
            'price' => $price,
            'sale_price' => $salePrice,
            'stock_quantity' => $stockQuantity,
            'low_stock_threshold' => $lowStockThreshold,
            'status' => $status,
            'is_featured' => $isFeatured,
            'short_description' => $shortDescription,
            'description' => $description,
            'sizes' => !empty($_POST['sizes']) && is_array($_POST['sizes']) ? array_values($_POST['sizes']) : [],
            'colors' => $colors
        ];

        // Check SKU uniqueness if changed
        if ($sku !== $product['sku'] && SkuService::skuExists($sku, $product['id'] ?? $id)) {
            $error = "SKU \"{$sku}\" is already used by another product.";
        }

        // Handle multiple images and primary selection
        $existingGallery = !empty($product['gallery_images']) ? (is_array($product['gallery_images']) ? $product['gallery_images'] : json_decode($product['gallery_images'], true)) : [];
        if (!is_array($existingGallery)) $existingGallery = [];

        // Check if user kept or deleted existing images
        $keptImages = $_POST['kept_gallery'] ?? null;
        $finalGallery = [];
        if ($keptImages !== null && is_array($keptImages)) {
            foreach ($existingGallery as $eg) {
                $url = is_array($eg) ? ($eg['secure_url'] ?? '') : $eg;
                if (in_array($url, $keptImages)) {
                    $finalGallery[] = [
                        'secure_url' => $url,
                        'public_id' => is_array($eg) ? ($eg['public_id'] ?? null) : null,
                        'is_primary' => false
                    ];
                }
            }
        } elseif (!empty($product['image_url'])) {
            $finalGallery[] = [
                'secure_url' => $product['image_url'],
                'public_id' => $product['cloudinary_public_id'] ?? null,
                'is_primary' => true
            ];
        }

        // Handle newly uploaded files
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
                    $finalGallery[] = [
                        'secure_url' => $upRes['image_url'],
                        'public_id' => $upRes['cloudinary']['public_id'] ?? null,
                        'is_primary' => false
                    ];
                }
            }
        }

        // Single legacy image upload support
        if (!empty($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $upRes = ImageStorageService::uploadProductImage($_FILES['image']);
            if ($upRes['success']) {
                array_unshift($finalGallery, [
                    'secure_url' => $upRes['image_url'],
                    'public_id' => $upRes['cloudinary']['public_id'] ?? null,
                    'is_primary' => true
                ]);
            }
        }

        // Apply primary image selection
        $chosenPrimary = isset($_POST['primary_image_index']) ? (int)$_POST['primary_image_index'] : 0;
        if (!empty($finalGallery)) {
            if ($chosenPrimary < 0 || $chosenPrimary >= count($finalGallery)) {
                $chosenPrimary = 0;
            }
            foreach ($finalGallery as $fgIdx => &$fgItem) {
                $fgItem['is_primary'] = ($fgIdx === $chosenPrimary);
            }
            unset($fgItem);

            $updateData['image_url'] = $finalGallery[$chosenPrimary]['secure_url'];
            $updateData['gallery_images'] = $finalGallery;
        }

        if (!$error) {
            try {
                ProductService::updateProduct($id, $updateData);
                set_flash('success', "Product \"{$name}\" was successfully updated.");
                redirect(base_url('admin/products.php'));
            } catch (\Throwable $e) {
                $error = 'Database Error: ' . $e->getMessage();
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Product — Thread &amp; Tale Admin</title>
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Alex+Brush&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400;1,600&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
<style>
/* =====================================================================
   Thread & Tale — Improved Product Information UI (Edit Product Page)
   Matches existing admin.css design system (gold/champagne/espresso)
   ===================================================================== */

.edit-prod-header {
    display: flex;
    align-items: flex-start;
    justify-content: space-between;
    margin-bottom: 2rem;
    gap: 1rem;
}
.edit-prod-page-title {
    font-family: var(--font-heading);
    font-size: 1.6rem;
    font-weight: 700;
    color: var(--text-main);
    display: flex;
    align-items: center;
    gap: 0.65rem;
    flex-wrap: wrap;
}
.edit-prod-page-title .title-gold { color: var(--gold-dark); }
.edit-prod-page-sub {
    font-size: 0.83rem;
    color: var(--text-muted);
    margin-top: 0.3rem;
}
.edit-back-btn {
    display: inline-flex;
    align-items: center;
    gap: 0.5rem;
    padding: 0.6rem 1.25rem;
    border: 1.5px solid var(--card-border);
    border-radius: 10px;
    font-size: 0.85rem;
    font-weight: 600;
    color: var(--text-muted);
    background: var(--card-bg);
    transition: all 0.2s;
    white-space: nowrap;
}
.edit-back-btn:hover { border-color: var(--gold); color: var(--gold-dark); }

/* Main layout */
.edit-prod-layout {
    display: grid;
    grid-template-columns: 1fr 360px;
    gap: 1.75rem;
    align-items: start;
}

/* Shared card */
.epi-card {
    background: var(--card-bg);
    border: 1.5px solid var(--card-border);
    border-radius: 20px;
    padding: 1.85rem 2rem;
    box-shadow: var(--card-shadow);
    position: relative;
    overflow: hidden;
    margin-bottom: 1.5rem;
}
.epi-card::before {
    content: '';
    position: absolute;
    top: 0; left: 0; right: 0;
    height: 3px;
    background: linear-gradient(90deg, #C5A059 0%, #E5BA6C 50%, #C5A059 100%);
}

/* Section head row */
.epi-section-head {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 1.6rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid rgba(230, 218, 202, 0.6);
}
.epi-section-icon {
    width: 38px; height: 38px;
    background: linear-gradient(135deg, #FAF0DC, #F5E4C0);
    border: 1.5px solid rgba(197,160,89,0.3);
    border-radius: 10px;
    display: flex; align-items: center; justify-content: center;
    color: var(--gold-dark);
    font-size: 0.9rem;
    flex-shrink: 0;
}
.epi-section-title { font-size: 1rem; font-weight: 700; color: var(--text-main); font-family: var(--font-heading); }
.epi-section-sub   { font-size: 0.76rem; color: var(--text-muted); margin-top: 0.1rem; }

/* Field */
.epi-field { margin-bottom: 1.3rem; }
.epi-field:last-child { margin-bottom: 0; }
.epi-label {
    display: block;
    font-size: 0.77rem;
    font-weight: 700;
    color: var(--text-muted);
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-bottom: 0.42rem;
}
.epi-label .req { color: #E11D48; margin-left: 1px; }

.epi-input-wrap { position: relative; }
.epi-icon {
    position: absolute;
    left: 0.95rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--gold);
    font-size: 0.78rem;
    pointer-events: none;
}
.epi-icon-top { top: 0.9rem; transform: none; }

.epi-input,
.epi-select,
.epi-textarea {
    width: 100%;
    padding: 0.72rem 1rem 0.72rem 2.45rem;
    border: 1.5px solid var(--card-border);
    border-radius: 11px;
    font-size: 0.88rem;
    font-family: var(--font-body);
    color: var(--text-main);
    background: #FDFBF8;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s, background 0.2s;
}
.epi-input:focus,
.epi-select:focus,
.epi-textarea:focus {
    border-color: var(--gold);
    box-shadow: 0 0 0 3.5px rgba(197,160,89,0.13);
    background: #FFFDF9;
}
.epi-textarea {
    resize: vertical;
    min-height: 130px;
    line-height: 1.65;
    padding-top: 0.85rem;
}
.epi-select {
    cursor: pointer;
    -webkit-appearance: none;
    appearance: none;
}
.epi-chevron {
    position: absolute;
    right: 0.95rem;
    top: 50%;
    transform: translateY(-50%);
    color: var(--text-muted);
    font-size: 0.72rem;
    pointer-events: none;
}

.epi-grid-2 {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1rem;
}
.epi-char-hint {
    font-size: 0.72rem;
    color: var(--text-light);
    text-align: right;
    margin-top: 0.28rem;
}

/* Status chips */
.epi-status-chips {
    display: flex;
    gap: 0.6rem;
    flex-wrap: wrap;
    margin-bottom: 1.25rem;
}
.epi-chip {
    display: inline-flex;
    align-items: center;
    gap: 0.38rem;
    padding: 0.48rem 1rem;
    border-radius: 50px;
    border: 1.5px solid var(--card-border);
    font-size: 0.8rem;
    font-weight: 600;
    cursor: pointer;
    background: #FDFBF8;
    color: var(--text-muted);
    transition: all 0.18s;
    user-select: none;
}
.epi-chip:hover { border-color: var(--gold); color: var(--gold-dark); }
.epi-chip.chip-sel-active  { border-color: #10B981; background: #ECFDF5; color: #065F46; font-weight: 800; box-shadow: 0 2px 8px rgba(16,185,129,0.12); }
.epi-chip.chip-sel-draft   { border-color: #F59E0B; background: #FFFBEB; color: #92400E; font-weight: 800; box-shadow: 0 2px 8px rgba(245,158,11,0.12); }
.epi-chip.chip-sel-archived{ border-color: #6B7280; background: #F3F4F6; color: #374151; font-weight: 800; box-shadow: 0 2px 8px rgba(107,114,128,0.1); }

/* Featured toggle */
.epi-toggle-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 1rem;
    padding: 0.9rem 1.1rem;
    background: #FAF7F2;
    border: 1.5px solid var(--card-border);
    border-radius: 12px;
}
.epi-toggle-info {}
.epi-toggle-name { font-size: 0.88rem; font-weight: 700; color: var(--text-main); }
.epi-toggle-desc { font-size: 0.74rem; color: var(--text-muted); margin-top: 0.1rem; }
.epi-switch { position: relative; width: 44px; height: 24px; flex-shrink: 0; }
.epi-switch input { opacity: 0; width: 0; height: 0; position: absolute; }
.epi-slider {
    position: absolute; inset: 0;
    background: #D1D5DB;
    border-radius: 50px;
    cursor: pointer;
    transition: background 0.25s;
}
.epi-slider::before {
    content: '';
    position: absolute;
    width: 18px; height: 18px;
    left: 3px; top: 3px;
    background: #FFF;
    border-radius: 50%;
    transition: transform 0.25s;
    box-shadow: 0 1px 3px rgba(0,0,0,0.2);
}
.epi-switch input:checked + .epi-slider { background: var(--gold); }
.epi-switch input:checked + .epi-slider::before { transform: translateX(20px); }

/* Multiple Product Images Dropzone matching mockup */
.padd-dropzone {
    border: 1.5px dashed #D6C2AA;
    background: #FAF7F2;
    border-radius: 16px;
    padding: 24px 16px;
    text-align: center;
    cursor: pointer;
    transition: all 0.2s;
    position: relative;
    margin-bottom: 14px;
}
.padd-dropzone:hover {
    background: #F5EFE6;
    border-color: #b5832e;
}
.padd-dropzone-cloud-icon {
    font-size: 32px;
    color: #CCA36D;
    margin-bottom: 6px;
}
.padd-dropzone-title {
    font-size: 13.5px;
    font-weight: 700;
    color: #23180F;
    margin-bottom: 2px;
}
.padd-dropzone-title span.click-browse {
    color: #b5832e;
    text-decoration: underline;
}
.padd-dropzone-sub {
    font-size: 11px;
    color: #927e6b;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    margin-top: 6px;
}
.padd-dropzone-sub i {
    color: #16a34a;
}
.padd-gallery-preview-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 10px;
    margin-top: 14px;
}
/* Size variants pills styling */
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
    background: #FAF8F5;
    border: 1px solid #E0D3C3;
    cursor: pointer;
    font-size: 13px;
    font-weight: 600;
    color: #3e2f20;
    transition: all 0.2s;
    user-select: none;
}
.size-pill-label input {
    display: none;
}
.size-pill-label.active,
.size-pill-label:has(input:checked) {
    background: #23180F;
    color: #ffffff;
    border-color: #23180F;
}
.padd-gallery-thumb-box {
    position: relative;
    aspect-ratio: 3/4;
    border-radius: 12px;
    overflow: hidden;
    border: 1.5px solid #EADBCC;
    background: #FAF8F5;
    cursor: pointer;
    transition: all 0.2s;
}
.padd-gallery-thumb-box.is-primary {
    border-color: #C5A059;
    box-shadow: 0 0 0 2px #C5A059;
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
    background: #23180F;
    color: #ffffff;
    font-size: 9.5px;
    font-weight: 700;
    padding: 2px 7px;
    border-radius: 6px;
    transition: all 0.2s;
}
.padd-thumb-trash-btn {
    position: absolute;
    bottom: 6px;
    right: 6px;
    width: 24px;
    height: 24px;
    border-radius: 6px;
    background: #ffffff;
    color: #dc2626;
    border: 1px solid #EADCCB;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 10.5px;
    cursor: pointer;
    transition: all 0.2s;
}
.padd-thumb-trash-btn:hover {
    background: #dc2626;
    color: #ffffff;
}
    display: flex; align-items: center; gap: 0.35rem;
    font-size: 0.74rem; font-weight: 700; color: #065F46;
    background: #ECFDF5;
    padding: 0.38rem 0.75rem;
}
.epi-new-preview img { width: 100%; height: 140px; object-fit: cover; display: block; }

/* Save button */
.epi-save-btn {
    width: 100%;
    display: flex; align-items: center; justify-content: center;
    gap: 0.65rem;
    padding: 0.92rem 1.5rem;
    background: linear-gradient(135deg, #C5A059 0%, #9C7228 100%);
    color: #FFF;
    border: none;
    border-radius: 13px;
    font-size: 1rem;
    font-weight: 700;
    font-family: var(--font-body);
    cursor: pointer;
    transition: all 0.2s;
    box-shadow: 0 4px 16px rgba(197,160,89,0.38);
    letter-spacing: 0.02em;
    margin-bottom: 0.85rem;
}
.epi-save-btn:hover {
    background: linear-gradient(135deg, #D4B06B 0%, #A87D30 100%);
    transform: translateY(-2px);
    box-shadow: 0 6px 22px rgba(197,160,89,0.48);
}
.epi-view-store-link {
    display: block;
    text-align: center;
    font-size: 0.8rem;
    color: var(--text-muted);
    text-decoration: underline;
    text-underline-offset: 3px;
    transition: color 0.2s;
}
.epi-view-store-link:hover { color: var(--gold-dark); }

@media (max-width: 920px) {
    .edit-prod-layout { grid-template-columns: 1fr; }
    .epi-grid-2 { grid-template-columns: 1fr; }
}
</style>
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="admin-main">
    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="admin-content">

        <!-- ── Page Header ── -->
        <div class="edit-prod-header">
            <div>
                <div class="edit-prod-page-title">
                    <i class="fas fa-edit" style="color: var(--gold); font-size: 1.3rem;"></i>
                    Edit &nbsp;<span class="title-gold"><?= e($product['name']) ?></span>
                </div>
                <div class="edit-prod-page-sub">
                    <i class="fas fa-barcode" style="margin-right:0.3rem;"></i> SKU: <strong><?= e($product['sku']) ?></strong>
                    &nbsp;&middot;&nbsp;
                    Update product details, pricing, stock, or replace the image.
                </div>
            </div>
            <a href="<?= base_url('admin/products.php') ?>" class="edit-back-btn">
                <i class="fas fa-arrow-left"></i> Back to Catalog
            </a>
        </div>

        <?php if (!empty($error)): ?>
            <div style="background:#FDE8E8; border:1.5px solid #9B1C1C; color:#9B1C1C; padding:1rem 1.25rem; border-radius:13px; margin-bottom:1.75rem; display:flex; align-items:center; gap:0.65rem; font-weight:600;">
                <i class="fas fa-exclamation-circle" style="font-size:1.1rem;"></i> <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="<?= base_url('admin/product-edit.php?id=' . urlencode($id)) ?>" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <input type="hidden" name="id" value="<?= e($id) ?>">

            <div class="edit-prod-layout">

                <!-- ══════════════════════════════════════
                     LEFT COLUMN: Product Information
                     ══════════════════════════════════════ -->
                <div>

                    <!-- Card 1: General Information -->
                    <div class="epi-card">
                        <div class="epi-section-head">
                            <div class="epi-section-icon"><i class="fas fa-box-open"></i></div>
                            <div>
                                <div class="epi-section-title">General Information</div>
                                <div class="epi-section-sub">Product identity and classification</div>
                            </div>
                        </div>

                        <!-- Product Name -->
                        <div class="epi-field">
                            <label class="epi-label">Product Name <span class="req">*</span></label>
                            <div class="epi-input-wrap">
                                <i class="fas fa-tag epi-icon"></i>
                                <input type="text" name="name" required class="epi-input"
                                    placeholder="e.g. Embroidered Royal Kurti"
                                    value="<?= e($product['name']) ?>">
                            </div>
                        </div>

                        <!-- SKU & Category -->
                        <div class="epi-grid-2">
                            <div class="epi-field">
                                <label class="epi-label">SKU (Unique Code) <span class="req">*</span></label>
                                <div class="epi-input-wrap">
                                    <i class="fas fa-barcode epi-icon"></i>
                                    <input type="text" name="sku" required class="epi-input"
                                        placeholder="e.g. WK-099"
                                        value="<?= e($product['sku']) ?>">
                                </div>
                            </div>
                            <div class="epi-field">
                                <label class="epi-label">Category</label>
                                <div class="epi-input-wrap">
                                    <i class="fas fa-th-large epi-icon"></i>
                                    <select name="category_id" class="epi-select epi-input">
                                        <option value="">Select Category</option>
                                        <?php foreach ($categories as $cat): ?>
                                            <option value="<?= $cat['id'] ?>" <?= (int)$product['category_id'] === (int)$cat['id'] ? 'selected' : '' ?>>
                                                <?= e($cat['name']) ?>
                                            </option>
                                        <?php endforeach; ?>
                                    </select>
                                    <i class="fas fa-chevron-down epi-chevron"></i>
                                </div>
                            </div>
                        </div>

                        <!-- Short Summary -->
                        <div class="epi-field" style="margin-bottom:0;">
                            <label class="epi-label">Short Summary / Highlights</label>
                            <div class="epi-input-wrap">
                                <i class="fas fa-align-left epi-icon"></i>
                                <input type="text" name="short_description" id="editShortDesc"
                                    class="epi-input" maxlength="150"
                                    placeholder="Brief 1-line luxury summary (max 150 chars)"
                                    value="<?= e($product['short_description']) ?>"
                                    oninput="document.getElementById('editShortCount').textContent=this.value.length">
                            </div>
                            <div class="epi-char-hint"><span id="editShortCount"><?= strlen($product['short_description'] ?? '') ?></span> / 150</div>
                        </div>
                    </div>

                    <!-- Card 2: Pricing & Stock -->
                    <div class="epi-card">
                        <div class="epi-section-head">
                            <div class="epi-section-icon"><i class="fas fa-rupee-sign"></i></div>
                            <div>
                                <div class="epi-section-title">Pricing &amp; Stock</div>
                                <div class="epi-section-sub">Set pricing tiers and manage inventory levels</div>
                            </div>
                        </div>

                        <!-- Prices row -->
                        <div class="epi-grid-2">
                            <div class="epi-field">
                                <label class="epi-label">Regular Price (₹) <span class="req">*</span></label>
                                <div class="epi-input-wrap">
                                    <i class="fas fa-rupee-sign epi-icon"></i>
                                    <input type="number" step="0.01" name="price" required class="epi-input"
                                        placeholder="1499.00" value="<?= e($product['price']) ?>">
                                </div>
                            </div>
                            <div class="epi-field">
                                <label class="epi-label">Sale / Original Price (₹)</label>
                                <div class="epi-input-wrap">
                                    <i class="fas fa-tags epi-icon"></i>
                                    <input type="number" step="0.01" name="sale_price" class="epi-input"
                                        placeholder="2499.00" value="<?= e($product['sale_price'] ?? '') ?>">
                                </div>
                            </div>
                        </div>

                        <!-- Stock row -->
                        <div class="epi-grid-2" style="margin-bottom:0;">
                            <div class="epi-field" style="margin-bottom:0;">
                                <label class="epi-label">Stock Quantity</label>
                                <div class="epi-input-wrap">
                                    <i class="fas fa-boxes epi-icon"></i>
                                    <input type="number" name="stock_quantity" class="epi-input"
                                        placeholder="25" value="<?= (int)$product['stock_quantity'] ?>">
                                </div>
                            </div>
                            <div class="epi-field" style="margin-bottom:0;">
                                <label class="epi-label">Low Stock Alert Threshold</label>
                                <div class="epi-input-wrap">
                                    <i class="fas fa-exclamation-triangle epi-icon"></i>
                                    <input type="number" name="low_stock_threshold" class="epi-input"
                                        placeholder="10" value="<?= (int)$product['low_stock_threshold'] ?>">
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Sizes & Variants Card in Edit Page -->
                    <?php
                        $savedSizes = [];
                        if (!empty($product['sizes'])) {
                            $savedSizes = is_array($product['sizes']) ? $product['sizes'] : json_decode($product['sizes'], true);
                        }
                        if (!is_array($savedSizes)) $savedSizes = [];

                        $savedColors = [];
                        if (!empty($product['colors'])) {
                            $savedColors = is_array($product['colors']) ? $product['colors'] : json_decode($product['colors'], true);
                        }
                        if (!is_array($savedColors)) $savedColors = [];
                        if (empty($savedColors)) {
                            $savedColors = [
                                ['name' => 'Royal Navy Blue', 'hex' => '#1E3A8A'],
                                ['name' => 'Antique Gold', 'hex' => '#B68620']
                            ];
                        }
                    ?>
                    <div class="epi-card">
                        <div class="epi-section-head">
                            <div class="epi-section-icon"><i class="fas fa-tshirt"></i></div>
                            <div>
                                <div class="epi-section-title">Sizes &amp; Inventory Variants</div>
                                <div class="epi-section-sub">Select available sizes for this luxury piece</div>
                            </div>
                        </div>

                        <div class="size-pills-row" style="margin-top: 0.5rem;">
                            <?php foreach (['XS', 'S', 'M', 'L', 'XL', 'XXL'] as $sz): ?>
                                <label class="size-pill-label <?= in_array($sz, $savedSizes) ? 'active' : '' ?>">
                                    <input type="checkbox" name="sizes[]" value="<?= $sz ?>" <?= in_array($sz, $savedSizes) ? 'checked' : '' ?> onchange="this.parentElement.classList.toggle('active', this.checked)">
                                    <span><?= $sz ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Colors Card in Edit Page with AI Recoloring & Image Variant Support -->
                    <div class="epi-card">
                        <div class="epi-section-head" style="display: flex; justify-content: space-between; align-items: center;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <div class="epi-section-icon"><i class="fas fa-palette"></i></div>
                                <div>
                                    <div class="epi-section-title">Color Variants &amp; AI Recoloring</div>
                                    <div class="epi-section-sub">Add garment colors, upload color-specific images or generate realistic AI recolored variants</div>
                                </div>
                            </div>
                            <div style="display: flex; gap: 8px;">
                                <button type="button" class="btn-custom-size" onclick="openAiRecolorModal()" style="margin:0; height:34px; font-size:12px; background: linear-gradient(135deg, #1C140E 0%, #3B2A1D 100%); color: #ECC880; border: 1px solid #C5A059;">
                                    <i class="fas fa-magic"></i> AI Recolor Variant
                                </button>
                                <button type="button" class="btn-custom-size" onclick="addEditColorRow()" style="margin:0; height:34px; font-size:12px;">
                                    <i class="fas fa-plus"></i> Add Color
                                </button>
                            </div>
                        </div>

                        <div id="editColorsContainer" style="display: flex; flex-direction: column; gap: 12px; margin-top: 10px;">
                            <?php foreach ($savedColors as $cIdx => $col): 
                                $hexVal = !empty($col['hex']) ? $col['hex'] : '#162D88';
                                $colName = !empty($col['name']) ? $col['name'] : '';
                                $colImg = !empty($col['image']) ? $col['image'] : '';
                            ?>
                                <div class="color-variant-row" id="editColorRow_<?= $cIdx ?>" style="display: flex; flex-direction: column; gap: 8px; background: #F8F7FD; padding: 12px 16px; border-radius: 12px; border: 1px solid #EDE9FE;">
                                    <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px;">
                                        <div class="color-swatch-box" id="editColorSwatch_<?= $cIdx ?>" style="width: 38px; height: 28px; border-radius: 6px; border: 1px solid rgba(0,0,0,0.15); box-shadow: 0 2px 6px rgba(0,0,0,0.08); flex-shrink: 0; cursor: pointer; background-color: <?= htmlspecialchars($hexVal) ?>;" onclick="document.getElementById('editColorInput_<?= $cIdx ?>').click()" title="Click to pick color"></div>
                                        <input type="color" name="colors[<?= $cIdx ?>][hex]" id="editColorInput_<?= $cIdx ?>" value="<?= htmlspecialchars($hexVal) ?>" style="display: none;" onchange="updateEditColorRow('<?= $cIdx ?>', this.value)">
                                        <input type="text" name="colors[<?= $cIdx ?>][name]" value="<?= htmlspecialchars($colName) ?>" placeholder="Color Name" class="epi-input" style="flex: 1; border: none; background: transparent; font-weight: 600; outline: none;" required>
                                        <span class="color-hex-tag" id="editColorHexText_<?= $cIdx ?>" onclick="document.getElementById('editColorInput_<?= $cIdx ?>').click()" style="font-family: monospace; font-size: 12px; font-weight: 600; color: #6B7280; background: rgba(255,255,255,0.7); padding: 4px 10px; border-radius: 6px; border: 1px solid #E5E7EB; cursor: pointer;"><?= strtoupper(htmlspecialchars($hexVal)) ?></span>
                                        <button type="button" class="color-trash-btn" onclick="this.closest('.color-variant-row').remove()" style="background: none; border: none; color: #EF4444; cursor: pointer; font-size: 15px; padding: 6px 8px; border-radius: 6px;" title="Delete color"><i class="fas fa-trash-alt"></i></button>
                                    </div>
                                    <div style="display: flex; align-items: center; gap: 12px; border-top: 1px dashed #E5E7EB; padding-top: 8px;">
                                        <div style="font-size: 11.5px; color: #6B7280; font-weight: 600;">Variant Image:</div>
                                        <input type="text" name="colors[<?= $cIdx ?>][image]" id="editColorImgVal_<?= $cIdx ?>" value="<?= htmlspecialchars($colImg) ?>" placeholder="assets/uploads/products/..." class="epi-input" style="flex: 1; height: 30px; font-size: 11.5px; background: #FFF;">
                                        <?php if (!empty($colImg)): ?>
                                            <img src="<?= asset($colImg) ?>" id="editColorImgThumb_<?= $cIdx ?>" style="width: 28px; height: 28px; object-fit: cover; border-radius: 4px; border: 1px solid #D1D5DB;">
                                        <?php endif; ?>
                                        <input type="file" name="color_images[<?= $cIdx ?>]" accept="image/*" style="font-size: 11px; max-width: 170px;">
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Card 3: Full Description -->
                    <div class="epi-card" style="margin-bottom:0;">
                        <div class="epi-section-head">
                            <div class="epi-section-icon"><i class="fas fa-file-alt"></i></div>
                            <div>
                                <div class="epi-section-title">Full Couture Description</div>
                                <div class="epi-section-sub">Detailed narrative shown on the product listing page</div>
                            </div>
                        </div>
                        <div class="epi-field" style="margin-bottom:0;">
                            <div class="epi-input-wrap">
                                <i class="fas fa-pen epi-icon epi-icon-top"></i>
                                <textarea name="description" rows="6" class="epi-textarea"
                                    placeholder="Describe fabric, craftsmanship, fit, occasion — bring the product to life..."><?= e($product['description']) ?></textarea>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ══════════════════════════════════════
                     RIGHT COLUMN: Image, Status, Save
                     ══════════════════════════════════════ -->
                <div>

                    <!-- Product Images Card matching mockup -->
                    <div class="epi-card">
                        <div class="epi-section-head" style="margin-bottom:1.1rem;">
                            <div class="epi-section-icon"><i class="fas fa-images"></i></div>
                            <div>
                                <div class="epi-section-title">Product Images</div>
                                <div class="epi-section-sub">Upload high quality images to showcase your product</div>
                            </div>
                        </div>

                        <!-- Dropzone -->
                        <div class="padd-dropzone" onclick="document.getElementById('multiImageInput').click();">
                            <div class="padd-dropzone-cloud-icon"><i class="fas fa-cloud-upload-alt"></i></div>
                            <div class="padd-dropzone-title">Drag &amp; Drop Images Here</div>
                            <div class="padd-dropzone-title" style="font-weight: 500; font-size: 12.5px;">or <span class="click-browse">click to browse</span></div>
                            <div class="padd-dropzone-sub">
                                <i class="fas fa-check-circle"></i> Supports: JPG, PNG, WebP | Max Size: 5MB per image
                            </div>
                        </div>
                        <input type="file" name="product_images[]" id="multiImageInput" style="display: none;" multiple accept="image/*" onchange="handleMultiImageSelect(this)">
                        <input type="hidden" name="primary_image_index" id="primaryImageIndex" value="0">

                        <!-- Gallery Thumbnails Preview Grid -->
                        <?php
                            $prodGallery = [];
                            if (!empty($product['gallery_images'])) {
                                $rawGal = is_array($product['gallery_images']) ? $product['gallery_images'] : json_decode($product['gallery_images'], true);
                                if (is_array($rawGal)) {
                                    $prodGallery = $rawGal;
                                }
                            }
                            if (empty($prodGallery) && !empty($product['image_url'])) {
                                $prodGallery[] = [
                                    'secure_url' => $product['image_url'],
                                    'is_primary' => true
                                ];
                            }
                        ?>
                        <div class="padd-gallery-preview-grid" id="galleryPreviewGrid">
                            <?php foreach ($prodGallery as $gIdx => $gItem): ?>
                                <?php
                                    $gUrl = is_array($gItem) ? ($gItem['secure_url'] ?? '') : $gItem;
                                    $isPrim = is_array($gItem) ? (!empty($gItem['is_primary']) || $gUrl === $product['image_url']) : ($gUrl === $product['image_url']);
                                ?>
                                <div class="padd-gallery-thumb-box <?= $isPrim ? 'is-primary' : '' ?>" id="thumb_box_<?= $gIdx ?>" data-idx="<?= $gIdx ?>" onclick="setPrimaryImage(<?= $gIdx ?>)">
                                    <img src="<?= asset($gUrl) ?>" alt="Product Preview">
                                    <input type="hidden" name="kept_gallery[]" value="<?= e($gUrl) ?>">
                                    <span class="padd-thumb-main-badge" id="badge_<?= $gIdx ?>" style="<?= $isPrim ? 'background:#1c140e;' : 'background:rgba(0,0,0,0.6);' ?>">
                                        <?= $isPrim ? 'Main' : 'Gallery' ?>
                                    </span>
                                    <button type="button" class="padd-thumb-trash-btn" onclick="event.stopPropagation(); removeThumbBox(this)"><i class="fas fa-trash-alt"></i></button>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Status & Featured Card -->
                    <div class="epi-card">
                        <div class="epi-section-head" style="margin-bottom:1.1rem;">
                            <div class="epi-section-icon"><i class="fas fa-toggle-on"></i></div>
                            <div>
                                <div class="epi-section-title">Status &amp; Visibility</div>
                                <div class="epi-section-sub">Control storefront visibility</div>
                            </div>
                        </div>

                        <!-- Status chips -->
                        <label class="epi-label" style="margin-bottom:0.55rem;">Catalog Status</label>
                        <input type="hidden" name="status" id="statusHidden" value="<?= e($product['status']) ?>">
                        <div class="epi-status-chips" id="statusChips">
                            <button type="button" class="epi-chip <?= $product['status'] === 'active'   ? 'chip-sel-active'   : '' ?>" data-val="active">
                                <i class="fas fa-circle" style="font-size:0.5rem;"></i> Active
                            </button>
                            <button type="button" class="epi-chip <?= $product['status'] === 'draft'    ? 'chip-sel-draft'    : '' ?>" data-val="draft">
                                <i class="fas fa-pencil-alt" style="font-size:0.65rem;"></i> Draft
                            </button>
                            <button type="button" class="epi-chip <?= $product['status'] === 'archived' ? 'chip-sel-archived' : '' ?>" data-val="archived">
                                <i class="fas fa-archive" style="font-size:0.65rem;"></i> Archived
                            </button>
                        </div>

                        <!-- Featured toggle -->
                        <div class="epi-toggle-row">
                            <div class="epi-toggle-info">
                                <div class="epi-toggle-name">
                                    <i class="fas fa-star" style="color:var(--gold); margin-right:0.35rem;"></i>Featured Product
                                </div>
                                <div class="epi-toggle-desc">Highlight on homepage featured grid</div>
                            </div>
                            <label class="epi-switch">
                                <input type="checkbox" name="is_featured" value="1" id="featuredToggle"
                                    <?= !empty($product['is_featured']) ? 'checked' : '' ?>>
                                <span class="epi-slider"></span>
                            </label>
                        </div>
                    </div>

                    <!-- Save Button -->
                    <button type="submit" class="epi-save-btn">
                        <i class="fas fa-save"></i> Save Changes
                    </button>

                    <a href="<?= base_url('client/product-details.php?slug=' . urlencode($product['slug'] ?? '')) ?>"
                       target="_blank" class="epi-view-store-link">
                        <i class="fas fa-external-link-alt" style="margin-right:0.3rem;"></i> View on Live Store
                    </a>
                </div>

            </div>
        </form>

    </main>
</div>

<script src="<?= asset('assets/js/admin.js') ?>"></script>
<script>
// ── Multiple Image Dropzone & Preview Handler ──
function handleMultiImageSelect(input) {
    if (input.files && input.files.length > 0) {
        var firstFile = input.files[0];
        if (firstFile && firstFile.name) {
            var rawName = firstFile.name.replace(/\.[^/.]+$/, "");
            var cleanName = rawName.replace(/[-_.]+/g, " ").trim();
            cleanName = cleanName.replace(/\b\w/g, function(l){ return l.toUpperCase(); });
            
            var nameInput = document.querySelector('input[name="name"]');
            if (nameInput) {
                nameInput.value = cleanName;
                nameInput.style.transition = 'all 0.3s ease';
                nameInput.style.borderColor = '#10B981';
                nameInput.style.boxShadow = '0 0 10px rgba(16, 185, 129, 0.25)';
                setTimeout(function() {
                    nameInput.style.borderColor = '';
                    nameInput.style.boxShadow = '';
                }, 1500);
            }
        }
    }
    var grid = document.getElementById('galleryPreviewGrid');
    if (input.files && input.files.length > 0) {
        var baseIdx = grid.querySelectorAll('.padd-gallery-thumb-box').length;
        for (var i = 0; i < input.files.length; i++) {
            (function(file, idx) {
                var reader = new FileReader();
                reader.onload = function(e) {
                    var box = document.createElement('div');
                    box.className = 'padd-gallery-thumb-box' + (baseIdx === 0 && idx === 0 ? ' is-primary' : '');
                    var boxIdx = baseIdx + idx;
                    box.id = 'thumb_box_' + boxIdx;
                    box.setAttribute('data-idx', boxIdx);
                    box.onclick = function() { setPrimaryImage(boxIdx); };
                    box.innerHTML = '<img src="' + e.target.result + '" alt="Upload Preview">' +
                        '<span class="padd-thumb-main-badge" id="badge_' + boxIdx + '" style="' + (baseIdx === 0 && idx === 0 ? 'background:#1c140e;' : 'background:rgba(0,0,0,0.6);') + '">' + (baseIdx === 0 && idx === 0 ? 'Main' : 'Gallery') + '</span>' +
                        '<button type="button" class="padd-thumb-trash-btn" onclick="event.stopPropagation(); removeThumbBox(this)"><i class="fas fa-trash-alt"></i></button>';
                    grid.appendChild(box);
                };
                reader.readAsDataURL(file);
            })(input.files[i], i);
        }
    }
}

function updateEditColorRow(idx, hexVal) {
    var swatch = document.getElementById('editColorSwatch_' + idx);
    var hexTag = document.getElementById('editColorHexText_' + idx);
    if (swatch) swatch.style.backgroundColor = hexVal;
    if (hexTag) hexTag.textContent = hexVal.toUpperCase();
}

function addEditColorRow(colName = '', hexVal = '#7C3AED', imgVal = '') {
    var container = document.getElementById('editColorsContainer');
    var idx = new Date().getTime();
    var defaultHex = hexVal || '#7C3AED';
    var div = document.createElement('div');
    div.className = 'color-variant-row';
    div.id = 'editColorRow_' + idx;
    div.style.cssText = 'display: flex; flex-direction: column; gap: 8px; background: #F8F7FD; padding: 12px 16px; border-radius: 12px; border: 1px solid #EDE9FE;';
    div.innerHTML = `
        <div style="display: flex; align-items: center; justify-content: space-between; gap: 12px;">
            <div class="color-swatch-box" id="editColorSwatch_${idx}" style="width: 38px; height: 28px; border-radius: 6px; border: 1px solid rgba(0,0,0,0.15); box-shadow: 0 2px 6px rgba(0,0,0,0.08); flex-shrink: 0; cursor: pointer; background-color: ${defaultHex};" onclick="document.getElementById('editColorInput_${idx}').click()" title="Click to pick color"></div>
            <input type="color" name="colors[${idx}][hex]" id="editColorInput_${idx}" value="${defaultHex}" style="display: none;" onchange="updateEditColorRow('${idx}', this.value)">
            <input type="text" name="colors[${idx}][name]" value="${colName}" placeholder="Color Name" class="epi-input" style="flex: 1; border: none; background: transparent; font-weight: 600; outline: none;" required>
            <span class="color-hex-tag" id="editColorHexText_${idx}" onclick="document.getElementById('editColorInput_${idx}').click()" style="font-family: monospace; font-size: 12px; font-weight: 600; color: #6B7280; background: rgba(255,255,255,0.7); padding: 4px 10px; border-radius: 6px; border: 1px solid #E5E7EB; cursor: pointer;">${defaultHex.toUpperCase()}</span>
            <button type="button" class="color-trash-btn" onclick="this.closest('.color-variant-row').remove()" style="background: none; border: none; color: #EF4444; cursor: pointer; font-size: 15px; padding: 6px 8px; border-radius: 6px;" title="Delete color"><i class="fas fa-trash-alt"></i></button>
        </div>
        <div style="display: flex; align-items: center; gap: 12px; border-top: 1px dashed #E5E7EB; padding-top: 8px;">
            <div style="font-size: 11.5px; color: #6B7280; font-weight: 600;">Variant Image:</div>
            <input type="text" name="colors[${idx}][image]" id="editColorImgVal_${idx}" value="${imgVal}" placeholder="assets/uploads/products/..." class="epi-input" style="flex: 1; height: 30px; font-size: 11.5px; background: #FFF;">
            ${imgVal ? `<img src="../${imgVal}" id="editColorImgThumb_${idx}" style="width: 28px; height: 28px; object-fit: cover; border-radius: 4px; border: 1px solid #D1D5DB;">` : ''}
            <input type="file" name="color_images[${idx}]" accept="image/*" style="font-size: 11px; max-width: 170px;">
        </div>
    `;
    container.appendChild(div);
}

// ── AI Garment Recolor Studio Modal & Logic ──
function openAiRecolorModal() {
    let modal = document.getElementById('aiRecolorModal');
    if (!modal) {
        modal = document.createElement('div');
        modal.id = 'aiRecolorModal';
        modal.style.cssText = 'position:fixed; inset:0; background:rgba(0,0,0,0.75); backdrop-filter:blur(6px); display:flex; align-items:center; justify-content:center; z-index:999999;';
        modal.innerHTML = `
            <div style="background:#FFF; width:680px; max-width:92vw; border-radius:20px; overflow:hidden; box-shadow:0 25px 60px rgba(0,0,0,0.4); border:1.5px solid #C5A059; font-family:'Plus Jakarta Sans',sans-serif;">
                <div style="background:linear-gradient(135deg, #1C140E 0%, #2A1D13 100%); padding:20px 24px; display:flex; align-items:center; justify-content:space-between; border-bottom:1px solid #C5A059;">
                    <div style="display:flex; align-items:center; gap:12px;">
                        <div style="width:36px; height:36px; border-radius:10px; background:rgba(197,160,89,0.2); border:1px solid #C5A059; display:flex; align-items:center; justify-content:center; color:#ECC880; font-size:16px;">
                            <i class="fas fa-magic"></i>
                        </div>
                        <div>
                            <div style="font-weight:700; font-size:16px; color:#FAF5EE; letter-spacing:0.5px;">Thread &amp; Tale AI Recolor Studio</div>
                            <div style="font-size:12px; color:#A89887;">Intelligent fabric fold &amp; texture preserving garment recoloring</div>
                        </div>
                    </div>
                    <button type="button" onclick="closeAiRecolorModal()" style="background:none; border:none; color:#C5A059; font-size:20px; cursor:pointer;">&times;</button>
                </div>
                <div style="padding:24px; max-height:80vh; overflow-y:auto;">
                    <div style="margin-bottom:16px;">
                        <label style="font-size:12px; font-weight:700; color:#374151; display:block; margin-bottom:6px;">Select Original Garment Image:</label>
                        <select id="aiRecolorSourceImg" class="epi-input" style="width:100%; height:40px; font-weight:600;">
                            <?php if (!empty($product['image_url'])): ?>
                                <option value="<?= htmlspecialchars($product['image_url']) ?>">Primary Image: <?= htmlspecialchars(basename($product['image_url'])) ?></option>
                            <?php endif; ?>
                            <?php foreach ($galleryImages as $gImg): ?>
                                <option value="<?= htmlspecialchars($gImg) ?>">Gallery: <?= htmlspecialchars(basename($gImg)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px; margin-bottom:16px;">
                        <div>
                            <label style="font-size:12px; font-weight:700; color:#374151; display:block; margin-bottom:6px;">Target Color Name:</label>
                            <input type="text" id="aiRecolorColorName" placeholder="e.g. Royal Emerald Green" class="epi-input" style="width:100%; height:40px; font-weight:600;" value="Emerald Green">
                        </div>
                        <div>
                            <label style="font-size:12px; font-weight:700; color:#374151; display:block; margin-bottom:6px;">Target HEX Color:</label>
                            <div style="display:flex; gap:10px; align-items:center;">
                                <input type="color" id="aiRecolorColorHex" value="#10B981" style="width:40px; height:40px; border-radius:8px; border:1px solid #D1D5DB; cursor:pointer;" onchange="document.getElementById('aiRecolorHexText').value = this.value.toUpperCase()">
                                <input type="text" id="aiRecolorHexText" value="#10B981" class="epi-input" style="flex:1; height:40px; font-family:monospace; font-weight:700;" onchange="document.getElementById('aiRecolorColorHex').value = this.value">
                            </div>
                        </div>
                    </div>
                    <button type="button" id="btnRunAiRecolor" onclick="executeAiRecolor()" style="width:100%; height:44px; background:linear-gradient(135deg, #C5A059 0%, #A27B38 100%); color:#FFF; font-weight:700; font-size:14px; border:none; border-radius:10px; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:8px;">
                        <i class="fas fa-sparkles"></i> Run AI Garment Recoloring
                    </button>
                    <div id="aiRecolorLoader" style="display:none; text-align:center; padding:20px;">
                        <i class="fas fa-circle-notch fa-spin" style="font-size:28px; color:#C5A059;"></i>
                        <div style="margin-top:8px; font-size:13px; font-weight:600; color:#4B5563;">Segmenting fabric folds &amp; generating realistic color blend...</div>
                    </div>
                    <div id="aiRecolorPreviewSection" style="display:none; margin-top:20px; border-top:1px solid #E5E7EB; padding-top:16px;">
                        <div style="font-weight:700; font-size:13px; color:#111827; margin-bottom:12px; display:flex; align-items:center; justify-content:space-between;">
                            <span>Side-by-Side Verification:</span>
                            <span style="font-size:11.5px; color:#059669; font-weight:600;"><i class="fas fa-check-circle"></i> AI Model &amp; Skin Preserved</span>
                        </div>
                        <div style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
                            <div style="text-align:center;">
                                <div style="font-size:11px; font-weight:600; color:#6B7280; margin-bottom:6px;">Original Photo</div>
                                <img id="aiImgOrig" src="" style="width:100%; aspect-ratio:4/5; object-fit:cover; border-radius:10px; border:1px solid #E5E7EB;">
                            </div>
                            <div style="text-align:center;">
                                <div style="font-size:11px; font-weight:600; color:#C5A059; margin-bottom:6px;">AI Recolored Variant</div>
                                <img id="aiImgResult" src="" style="width:100%; aspect-ratio:4/5; object-fit:cover; border-radius:10px; border:2px solid #C5A059; box-shadow:0 6px 18px rgba(197,160,89,0.25);">
                            </div>
                        </div>
                        <div style="display:flex; gap:12px; margin-top:20px;">
                            <button type="button" onclick="rejectAiRecolor()" style="flex:1; height:42px; background:#F3F4F6; border:1px solid #D1D5DB; color:#4B5563; font-weight:700; border-radius:10px; cursor:pointer;">Reject &amp; Discard</button>
                            <button type="button" onclick="approveAiRecolor()" style="flex:1; height:42px; background:#059669; border:none; color:#FFF; font-weight:700; border-radius:10px; cursor:pointer; display:flex; align-items:center; justify-content:center; gap:8px;">
                                <i class="fas fa-check"></i> Approve &amp; Add To Color Variants
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        `;
        document.body.appendChild(modal);
    }
    modal.style.display = 'flex';
}

function closeAiRecolorModal() {
    var modal = document.getElementById('aiRecolorModal');
    if (modal) modal.style.display = 'none';
}

var currentAiRecolorData = null;

function executeAiRecolor() {
    var inImg = document.getElementById('aiRecolorSourceImg').value;
    var colName = document.getElementById('aiRecolorColorName').value;
    var colHex = document.getElementById('aiRecolorHexText').value;

    var btn = document.getElementById('btnRunAiRecolor');
    var loader = document.getElementById('aiRecolorLoader');
    var preview = document.getElementById('aiRecolorPreviewSection');

    btn.style.display = 'none';
    loader.style.display = 'block';
    preview.style.display = 'none';

    var fd = new FormData();
    fd.append('action', 'preview');
    fd.append('input_image', inImg);
    fd.append('target_hex', colHex);
    fd.append('color_name', colName);

    fetch('api/ai_recolor_action.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            loader.style.display = 'none';
            btn.style.display = 'flex';
            if (data.success) {
                currentAiRecolorData = data;
                document.getElementById('aiImgOrig').src = '../' + data.original_url;
                document.getElementById('aiImgResult').src = '../' + data.preview_url + '?t=' + new Date().getTime();
                preview.style.display = 'block';
            } else {
                alert('AI Recolor failed: ' + (data.message || 'Unknown error'));
            }
        })
        .catch(err => {
            loader.style.display = 'none';
            btn.style.display = 'flex';
            alert('Server error executing AI recoloring: ' + err.message);
        });
}

function rejectAiRecolor() {
    document.getElementById('aiRecolorPreviewSection').style.display = 'none';
    currentAiRecolorData = null;
}

function approveAiRecolor() {
    if (!currentAiRecolorData) return;
    var fd = new FormData();
    fd.append('action', 'approve');
    fd.append('preview_url', currentAiRecolorData.preview_url);
    fd.append('target_hex', currentAiRecolorData.target_hex);
    fd.append('color_name', currentAiRecolorData.color_name);

    fetch('api/ai_recolor_action.php', { method: 'POST', body: fd })
        .then(r => r.json())
        .then(data => {
            if (data.success) {
                addEditColorRow(data.color_name, data.hex, data.image_url);
                closeAiRecolorModal();
                alert('✨ AI Recolor Variant successfully approved and added to product colors! Click "Save Changes" to publish.');
            } else {
                alert('Error approving variant: ' + data.message);
            }
        })
        .catch(err => {
            alert('Approval error: ' + err.message);
        });
}

function setPrimaryImage(idx) {
    document.getElementById('primaryImageIndex').value = idx;
    var allBadges = document.querySelectorAll('#galleryPreviewGrid .padd-thumb-main-badge');
    allBadges.forEach(function(badge) {
        badge.textContent = 'Gallery';
        badge.style.background = 'rgba(0,0,0,0.6)';
    });
    var activeBadge = document.getElementById('badge_' + idx);
    if (activeBadge) {
        activeBadge.textContent = 'Main';
        activeBadge.style.background = '#1c140e';
    }
    var allBoxes = document.querySelectorAll('#galleryPreviewGrid .padd-gallery-thumb-box');
    allBoxes.forEach(function(b) { b.classList.remove('is-primary'); });
    var targetBox = document.getElementById('thumb_box_' + idx);
    if (targetBox) targetBox.classList.add('is-primary');
}

function removeThumbBox(btn) {
    var box = btn.closest('.padd-gallery-thumb-box');
    if (box) {
        var badge = box.querySelector('.padd-thumb-main-badge');
        var wasPrimary = badge && badge.textContent === 'Main';
        box.remove();
        if (wasPrimary) {
            var firstRemaining = document.querySelector('#galleryPreviewGrid .padd-gallery-thumb-box');
            if (firstRemaining) {
                var idx = firstRemaining.getAttribute('data-idx');
                setPrimaryImage(idx);
            }
        }
    }
}

// ── Status chip selector ──
(function() {
    const chips  = document.querySelectorAll('#statusChips .epi-chip');
    const hidden = document.getElementById('statusHidden');

    chips.forEach(chip => {
        chip.addEventListener('click', function() {
            const val = this.dataset.val;
            // Reset all chips
            chips.forEach(c => {
                c.classList.remove('chip-sel-active', 'chip-sel-draft', 'chip-sel-archived');
            });
            // Apply active class
            if (val === 'active')    this.classList.add('chip-sel-active');
            if (val === 'draft')     this.classList.add('chip-sel-draft');
            if (val === 'archived')  this.classList.add('chip-sel-archived');
            hidden.value = val;
        });
    });
})();
</script>
</body>
</html>
