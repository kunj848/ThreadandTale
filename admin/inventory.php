<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/services/ProductService.php';
require_once dirname(__DIR__) . '/services/StockPdfService.php';

// Quick stock adjustment (Live MongoDB Atlas update & Automatic PDF Email Dispatch)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adjust_stock'])) {
    csrf_verify();
    $productId = trim($_POST['product_id'] ?? '');
    $newStock = max(0, (int)($_POST['stock_quantity'] ?? 0));
    $adminName = $_SESSION['admin_name'] ?? 'MS. STUTI PATHAK';
    $notes = trim($_POST['notes'] ?? 'Quick Restock via Admin Portal');

    // Fetch existing product to calculate delta
    $existingProduct = ProductService::getProductById($productId);
    $qtyBefore = (int)($existingProduct['stock_quantity'] ?? 0);

    $updated = ProductService::updateStock($productId, $newStock, $notes, $adminName);
    if ($updated) {
        // Automatically generate and send Stock Summary PDF to Admin Email
        $emailResult = StockPdfService::sendStockUpdateEmail([
            'product_id'      => $productId,
            'product_name'    => $existingProduct['name'] ?? 'Product',
            'sku'             => $existingProduct['sku'] ?? 'N/A',
            'quantity_before' => $qtyBefore,
            'new_stock'       => $newStock,
            'admin_name'      => $adminName,
            'notes'           => $notes
        ]);

        $recipientEmail = $emailResult['recipient'] ?? 'threadtale280@gmail.com';
        if (!empty($emailResult['success'])) {
            set_flash('success', "Stock updated to {$newStock} units. A summary PDF audit report has been automatically sent to {$recipientEmail}.");
        } else {
            set_flash('success', "Stock updated to {$newStock} units. (PDF report generated and archived in storage/reports).");
        }
    } else {
        set_flash('error', "Could not update stock for product ID {$productId}.");
    }
    redirect(base_url('admin/inventory.php'));
}

$products = ProductService::getInventoryProducts();
$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Management &amp; Stock Tracking — Thread &amp; Tale Admin</title>
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
    <style>
        .inventory-header-flex {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        .db-sync-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.45rem 0.9rem;
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.3);
            color: #065F46;
            border-radius: 999px;
            font-size: 0.8rem;
            font-weight: 600;
        }
        .db-sync-dot {
            width: 8px;
            height: 8px;
            border-radius: 50%;
            background: #10B981;
            box-shadow: 0 0 8px rgba(16, 185, 129, 0.8);
            animation: pulseDot 2s infinite ease-in-out;
        }
        @keyframes pulseDot {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.3); opacity: 0.7; }
        }
    </style>
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="admin-main">
    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="admin-content">
        <?php foreach ($flashes as $flash): ?>
            <div style="background: <?= $flash['type'] === 'error' ? '#FEE2E2' : '#DEF7EC' ?>; border: 1px solid <?= $flash['type'] === 'error' ? '#991B1B' : '#03543F' ?>; color: <?= $flash['type'] === 'error' ? '#991B1B' : '#03543F' ?>; padding: 0.85rem 1.25rem; border-radius: 8px; margin-bottom: 1.5rem; display: flex; align-items: center; gap: 0.75rem;">
                <i class="fas <?= $flash['type'] === 'error' ? 'fa-exclamation-circle' : 'fa-check-circle' ?>"></i> <?= e($flash['message']) ?>
            </div>
        <?php endforeach; ?>

        <div class="inventory-header-flex">
            <div>
                <h1 class="dashboard-title">Inventory &amp; Stock Tracking</h1>
                <div class="dashboard-subtitle">Monitor stock quantities, replenish low inventory, and track stock alerts in real-time.</div>
            </div>
            <div class="db-sync-pill">
                <span class="db-sync-dot"></span>
                <span>MongoDB Atlas: <code>threadandteals.products</code></span>
            </div>
        </div>

        <!-- Current Inventory Table -->
        <div class="table-card">
            <div style="padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--card-border); display: flex; justify-content: space-between; align-items: center;">
                <h3 style="font-family:'Playfair Display',serif; font-size: 1.15rem; margin:0; color:var(--text-primary);">
                    Live Stock Inventory (<?= count($products) ?> Items)
                </h3>
                <span style="font-size: 0.85rem; color: var(--text-secondary);">Direct Cloud Sync &bull; Automated PDF Reporting</span>
            </div>

            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Product</th>
                        <th>SKU</th>
                        <th>Category</th>
                        <th>Current Stock</th>
                        <th>Alert Threshold</th>
                        <th>Status</th>
                        <th>Quick Restock</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($products)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 3rem 1rem; color: var(--text-secondary);">
                                <i class="fas fa-boxes" style="font-size: 2.5rem; margin-bottom: 1rem; opacity: 0.4;"></i>
                                <p style="margin: 0; font-size: 1rem;">No products found in MongoDB Atlas. Click <strong>Add New Product</strong> to initialize catalog stock.</p>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($products as $prod): ?>
                            <tr>
                                <td>
                                    <div class="table-product-cell">
                                        <img src="<?= asset($prod['image_url']) ?>" alt="<?= e($prod['name']) ?>" class="table-product-thumb" onerror="this.src='<?= asset('assets/images/logo.jpg') ?>'">
                                        <strong><?= e($prod['name']) ?></strong>
                                    </div>
                                </td>
                                <td><code><?= e($prod['sku']) ?></code></td>
                                <td><?= e($prod['category_name'] ?? 'Luxury Couture') ?></td>
                                <td>
                                    <strong style="font-size:1.15rem; <?= $prod['is_low'] ? 'color:#DC2626;' : 'color:#03543F;' ?>">
                                        <?= (int)$prod['stock_quantity'] ?>
                                    </strong>
                                </td>
                                <td><?= (int)$prod['low_stock_threshold'] ?> units</td>
                                <td>
                                    <?php if ($prod['stock_quantity'] <= 0): ?>
                                        <span class="badge-status badge-outofstock">&bull; Out of Stock</span>
                                    <?php elseif ($prod['is_low']): ?>
                                        <span class="badge-status badge-lowstock">&bull; Low Stock Alert</span>
                                    <?php else: ?>
                                        <span class="badge-status badge-instock">&bull; Healthy Stock</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <form method="POST" style="display:flex; align-items:center; gap:0.5rem;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="adjust_stock" value="1">
                                        <input type="hidden" name="product_id" value="<?= e($prod['id']) ?>">
                                        <input type="number" name="stock_quantity" min="0" value="<?= (int)$prod['stock_quantity'] ?>" style="width: 80px; padding: 0.4rem 0.6rem; border-radius:6px; border:1px solid var(--card-border); outline:none; font-weight: 600;">
                                        <button type="submit" class="action-btn" title="Update Stock &amp; Send Summary PDF" style="background: #171109; color: #FFF; width: 34px; height: 34px; border-radius: 6px; display: inline-flex; align-items: center; justify-content: center; cursor: pointer;">
                                            <i class="fas fa-check"></i>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </main>
</div>

</body>
</html>
