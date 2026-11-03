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
            'description' => $description
        ];

        // Check SKU uniqueness if changed
        if ($sku !== $product['sku'] && SkuService::skuExists($sku, $id)) {
            $error = "SKU \"{$sku}\" is already used by another product.";
        }

        // Handle image replacement if a new image was chosen
        if (!$error && !empty($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $cloudKey = env('CLOUDINARY_API_KEY', '');
            if (!empty($cloudKey) && $cloudKey !== 'YOUR_ROTATED_API_KEY' && !empty(env('CLOUDINARY_API_SECRET', ''))) {
                $uploadResult = CloudinaryService::uploadProductImage($_FILES['image'], $name);
                if ($uploadResult['success']) {
                    $updateData['image_url'] = $uploadResult['secure_url'];
                    $updateData['cloudinary_secure_url'] = $uploadResult['secure_url'];
                    $updateData['cloudinary_public_id'] = $uploadResult['public_id'];
                } else {
                    $uploadResult = ImageStorageService::uploadProductImage($_FILES['image']);
                    if ($uploadResult['success']) {
                        $updateData['image_url'] = $uploadResult['image_url'];
                    } else {
                        $error = $uploadResult['message'];
                    }
                }
            } else {
                $uploadResult = ImageStorageService::uploadProductImage($_FILES['image']);
                if ($uploadResult['success']) {
                    $oldImageUrl = $product['image_url'];
                    $updateData['image_url'] = $uploadResult['image_url'];
                    if (!str_contains($oldImageUrl, 'assets/images/')) {
                        ImageStorageService::deleteImage($oldImageUrl);
                    }
                } else {
                    $error = $uploadResult['message'];
                }
            }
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

/* Image card right */
.epi-img-wrap {
    position: relative;
    border-radius: 14px;
    overflow: hidden;
    border: 1.5px solid var(--card-border);
    margin-bottom: 1.1rem;
    background: #F5EFE6;
}
.epi-img-wrap img {
    width: 100%;
    height: 200px;
    object-fit: cover;
    display: block;
    transition: transform 0.35s ease;
}
.epi-img-wrap:hover img { transform: scale(1.04); }
.epi-img-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(to top, rgba(20,14,10,0.52) 0%, transparent 55%);
    display: flex; align-items: flex-end;
    padding: 0.85rem;
}
.epi-img-overlay-tag {
    font-size: 0.72rem;
    color: rgba(255,255,255,0.88);
    font-weight: 700;
    letter-spacing: 0.04em;
}
.epi-change-img-btn {
    width: 100%;
    display: flex; align-items: center; justify-content: center;
    gap: 0.5rem;
    padding: 0.72rem 1rem;
    background: linear-gradient(135deg, #FAF0DC, #F5E4C0);
    border: 1.5px dashed rgba(197,160,89,0.65);
    border-radius: 11px;
    color: var(--gold-dark);
    font-size: 0.88rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.2s;
    font-family: var(--font-body);
    margin-bottom: 0.6rem;
}
.epi-change-img-btn:hover {
    background: linear-gradient(135deg, #F5E4C0, #EDD89A);
    border-color: var(--gold);
    transform: translateY(-1px);
    box-shadow: 0 4px 12px rgba(197,160,89,0.2);
}
.epi-new-preview {
    border-radius: 11px;
    overflow: hidden;
    border: 2px solid #10B981;
    margin-top: 0.75rem;
}
.epi-new-preview-label {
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

                    <!-- Image Card -->
                    <div class="epi-card">
                        <div class="epi-section-head" style="margin-bottom:1.1rem;">
                            <div class="epi-section-icon"><i class="far fa-image"></i></div>
                            <div>
                                <div class="epi-section-title">Product Image</div>
                                <div class="epi-section-sub">Current live product photo</div>
                            </div>
                        </div>

                        <div class="epi-img-wrap">
                            <img src="<?= asset($product['image_url']) ?>" alt="<?= e($product['name']) ?>">
                            <div class="epi-img-overlay">
                                <span class="epi-img-overlay-tag">
                                    <i class="fas fa-image" style="margin-right:0.3rem;"></i>Current Image
                                </span>
                            </div>
                        </div>

                        <input type="file" name="image" id="productImageUpload"
                            accept="image/jpeg,image/png,image/webp" style="display:none;"
                            onchange="previewEditImage(this)">

                        <button type="button" class="epi-change-img-btn"
                            onclick="document.getElementById('productImageUpload').click()">
                            <i class="fas fa-camera"></i> Replace Image
                        </button>

                        <div id="editNewPreview" class="epi-new-preview" style="display:none;">
                            <div class="epi-new-preview-label">
                                <i class="fas fa-check-circle"></i> New Image Selected
                            </div>
                            <img id="editNewPreviewImg" src="" alt="New Preview">
                        </div>

                        <div style="margin-top:0.75rem; font-size:0.72rem; color:var(--text-light); text-align:center;">
                            Supports: JPG &middot; PNG &middot; WebP &nbsp;|&nbsp; Max: 5 MB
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
// ── Image preview on file select ──
function previewEditImage(input) {
    if (input.files && input.files[0]) {
        const reader = new FileReader();
        reader.onload = function(e) {
            document.getElementById('editNewPreviewImg').src = e.target.result;
            document.getElementById('editNewPreview').style.display = 'block';
        };
        reader.readAsDataURL(input.files[0]);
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
