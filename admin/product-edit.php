<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/services/ProductService.php';
require_once dirname(__DIR__) . '/services/ImageStorageService.php';

$id = (int)($_GET['id'] ?? 0);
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

        // Handle image replacement if a new image was chosen
        if (!empty($_FILES['image']) && $_FILES['image']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadResult = ImageStorageService::uploadProductImage($_FILES['image']);
            if ($uploadResult['success']) {
                $oldImageUrl = $product['image_url'];
                $updateData['image_url'] = $uploadResult['image_url'];
                // Clean up previous image safely if it was local
                if (!str_contains($oldImageUrl, 'assets/images/')) {
                    ImageStorageService::deleteImage($oldImageUrl);
                }
            } else {
                $error = $uploadResult['message'];
            }
        }

        if (!$error) {
            try {
                ProductService::updateProduct($id, $updateData);
                set_flash('success', "Product \"{$name}\" was successfully updated.");
                redirect(base_url('admin/products.php'));
            } catch (Exception $e) {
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
    <title>Edit Product — Thread & Tale Admin</title>
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="admin-main">
    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="admin-content">
        <div class="dashboard-header">
            <div>
                <h1 class="dashboard-title">Edit Product: <?= e($product['name']) ?></h1>
                <div class="dashboard-subtitle">Update details, stock availability, or replace image.</div>
            </div>
            <div>
                <a href="<?= base_url('admin/products.php') ?>" class="action-btn" style="width: auto; padding: 0.5rem 1rem; border-radius: 8px;">
                    &larr; Back to Catalog
                </a>
            </div>
        </div>

        <?php if (!empty($error)): ?>
            <div style="background: #FDE8E8; border: 1px solid #9B1C1C; color: #9B1C1C; padding: 1rem 1.25rem; border-radius: 8px; margin-bottom: 1.5rem;">
                <i class="fas fa-exclamation-circle"></i> <?= e($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" enctype="multipart/form-data" class="table-card" style="max-width: 900px;">
            <?= csrf_field() ?>

            <div style="display: grid; grid-template-columns: 2fr 1fr; gap: 2rem;">
                <!-- Left Details -->
                <div>
                    <div style="margin-bottom: 1.25rem;">
                        <label style="display:block; font-size:0.85rem; font-weight:600; margin-bottom:0.4rem;">Product Name *</label>
                        <input type="text" name="name" required value="<?= e($product['name']) ?>" style="width:100%; padding:0.65rem 1rem; border:1px solid var(--card-border); border-radius:8px; font-size:0.9rem; outline:none;">
                    </div>

                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.25rem;">
                        <div>
                            <label style="display:block; font-size:0.85rem; font-weight:600; margin-bottom:0.4rem;">SKU (Unique Code) *</label>
                            <input type="text" name="sku" required value="<?= e($product['sku']) ?>" style="width:100%; padding:0.65rem 1rem; border:1px solid var(--card-border); border-radius:8px; font-size:0.9rem; outline:none;">
                        </div>
                        <div>
                            <label style="display:block; font-size:0.85rem; font-weight:600; margin-bottom:0.4rem;">Category</label>
                            <select name="category_id" style="width:100%; padding:0.65rem 1rem; border:1px solid var(--card-border); border-radius:8px; font-size:0.9rem; outline:none; background:#FFF;">
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?= $cat['id'] ?>" <?= (int)$product['category_id'] === (int)$cat['id'] ? 'selected' : '' ?>><?= e($cat['name']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>

                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.25rem;">
                        <div>
                            <label style="display:block; font-size:0.85rem; font-weight:600; margin-bottom:0.4rem;">Regular Price (₹) *</label>
                            <input type="number" step="0.01" name="price" required value="<?= e($product['price']) ?>" style="width:100%; padding:0.65rem 1rem; border:1px solid var(--card-border); border-radius:8px; font-size:0.9rem; outline:none;">
                        </div>
                        <div>
                            <label style="display:block; font-size:0.85rem; font-weight:600; margin-bottom:0.4rem;">Sale / Original Price (₹)</label>
                            <input type="number" step="0.01" name="sale_price" value="<?= e($product['sale_price'] ?? '') ?>" style="width:100%; padding:0.65rem 1rem; border:1px solid var(--card-border); border-radius:8px; font-size:0.9rem; outline:none;">
                        </div>
                    </div>

                    <div style="display:grid; grid-template-columns: 1fr 1fr; gap: 1rem; margin-bottom: 1.25rem;">
                        <div>
                            <label style="display:block; font-size:0.85rem; font-weight:600; margin-bottom:0.4rem;">Stock Quantity</label>
                            <input type="number" name="stock_quantity" value="<?= (int)$product['stock_quantity'] ?>" style="width:100%; padding:0.65rem 1rem; border:1px solid var(--card-border); border-radius:8px; font-size:0.9rem; outline:none;">
                        </div>
                        <div>
                            <label style="display:block; font-size:0.85rem; font-weight:600; margin-bottom:0.4rem;">Low Stock Threshold</label>
                            <input type="number" name="low_stock_threshold" value="<?= (int)$product['low_stock_threshold'] ?>" style="width:100%; padding:0.65rem 1rem; border:1px solid var(--card-border); border-radius:8px; font-size:0.9rem; outline:none;">
                        </div>
                    </div>

                    <div style="margin-bottom: 1.25rem;">
                        <label style="display:block; font-size:0.85rem; font-weight:600; margin-bottom:0.4rem;">Short Summary</label>
                        <input type="text" name="short_description" value="<?= e($product['short_description']) ?>" style="width:100%; padding:0.65rem 1rem; border:1px solid var(--card-border); border-radius:8px; font-size:0.9rem; outline:none;">
                    </div>

                    <div style="margin-bottom: 1.25rem;">
                        <label style="display:block; font-size:0.85rem; font-weight:600; margin-bottom:0.4rem;">Full Couture Description</label>
                        <textarea name="description" rows="5" style="width:100%; padding:0.75rem 1rem; border:1px solid var(--card-border); border-radius:8px; font-size:0.9rem; outline:none;"><?= e($product['description']) ?></textarea>
                    </div>
                </div>

                <!-- Right Side: Image Management & Status -->
                <div>
                    <div style="border: 1px solid var(--card-border); border-radius: 14px; padding: 1.25rem; background: #FAF7F2; margin-bottom: 1.5rem; text-align: center;">
                        <div style="font-size: 0.85rem; font-weight: 600; margin-bottom: 0.75rem;">Current Product Image</div>
                        <img src="<?= asset($product['image_url']) ?>" alt="Current Image" style="width: 100%; height: 180px; object-fit: cover; border-radius: 8px; border: 1px solid var(--card-border); margin-bottom: 1rem;">
                        
                        <p style="font-size: 0.75rem; color: var(--text-muted); margin-bottom: 0.75rem;">
                            To replace this image with an optimized WebP variant:
                        </p>
                        <input type="file" name="image" id="productImageUpload" accept="image/jpeg,image/png,image/webp" style="display:none;">
                        <button type="button" onclick="document.getElementById('productImageUpload').click()" class="action-btn" style="width:auto; padding:0.45rem 1rem; margin:0 auto; font-size:0.85rem;">
                            <i class="fas fa-camera"></i> Change Image
                        </button>
                        <div id="imagePreviewContainer" style="margin-top: 1rem; display: none;">
                            <div style="font-size: 0.75rem; font-weight: 600; color: #10B981; margin-bottom: 0.25rem;">New Image Selected:</div>
                            <img id="imagePreviewEl" src="" alt="New Preview" style="width: 100%; height: 140px; object-fit: cover; border-radius: 8px; border: 1px solid #10B981;">
                        </div>
                    </div>

                    <div style="margin-bottom: 1.25rem;">
                        <label style="display:block; font-size:0.85rem; font-weight:600; margin-bottom:0.4rem;">Catalog Status</label>
                        <select name="status" style="width:100%; padding:0.65rem 1rem; border:1px solid var(--card-border); border-radius:8px; font-size:0.9rem; outline:none; background:#FFF;">
                            <option value="active" <?= $product['status'] === 'active' ? 'selected' : '' ?>>Active (Visible on Store)</option>
                            <option value="draft" <?= $product['status'] === 'draft' ? 'selected' : '' ?>>Draft (Admin only)</option>
                            <option value="archived" <?= $product['status'] === 'archived' ? 'selected' : '' ?>>Archived</option>
                        </select>
                    </div>

                    <div style="margin-bottom: 2rem;">
                        <label style="display:flex; align-items:center; gap:0.5rem; font-size:0.9rem; cursor:pointer;">
                            <input type="checkbox" name="is_featured" value="1" <?= !empty($product['is_featured']) ? 'checked' : '' ?>>
                            <span>Show in Featured Products grid</span>
                        </label>
                    </div>

                    <button type="submit" class="btn-add-product" style="width: 100%; justify-content: center; padding: 0.85rem; font-size: 1rem;">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </div>
            </div>
        </form>
    </main>
</div>

<script src="<?= asset('assets/js/admin.js') ?>"></script>
</body>
</html>
