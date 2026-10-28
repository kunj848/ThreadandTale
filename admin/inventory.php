<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/services/ProductService.php';

$db = Database::getInstance();

// Quick stock adjustment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['adjust_stock'])) {
    csrf_verify();
    $productId = (int)$_POST['product_id'];
    $newStock = max(0, (int)$_POST['stock_quantity']);
    $db->update('products', ['stock_quantity' => $newStock], 'id = :id', ['id' => $productId]);
    set_flash('success', 'Stock level updated.');
    redirect(base_url('admin/inventory.php'));
}

$products = $db->fetchAll("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.stock_quantity ASC");
$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Inventory Management — Thread & Tale Admin</title>
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="admin-main">
    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="admin-content">
        <?php foreach ($flashes as $flash): ?>
            <div style="background: #DEF7EC; border: 1px solid #03543F; color: #03543F; padding: 0.85rem 1.25rem; border-radius: 8px; margin-bottom: 1.5rem;">
                <i class="fas fa-check-circle"></i> <?= e($flash['message']) ?>
            </div>
        <?php endforeach; ?>

        <div class="dashboard-header">
            <div>
                <h1 class="dashboard-title">Inventory & Stock Tracking</h1>
                <div class="dashboard-subtitle">Monitor stock quantities, replenish low inventory, and track stock alerts.</div>
            </div>
        </div>

        <div class="table-card">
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
                    <?php foreach ($products as $prod): ?>
                        <tr>
                            <td>
                                <div class="table-product-cell">
                                    <img src="<?= asset($prod['image_url']) ?>" alt="" class="table-product-thumb">
                                    <strong><?= e($prod['name']) ?></strong>
                                </div>
                            </td>
                            <td><code><?= e($prod['sku']) ?></code></td>
                            <td><?= e($prod['category_name'] ?? 'Couture') ?></td>
                            <td>
                                <strong style="font-size:1.1rem; <?= $prod['stock_quantity'] <= $prod['low_stock_threshold'] ? 'color:#DC2626;' : '' ?>">
                                    <?= (int)$prod['stock_quantity'] ?>
                                </strong>
                            </td>
                            <td><?= (int)$prod['low_stock_threshold'] ?> units</td>
                            <td>
                                <?php if ($prod['stock_quantity'] <= $prod['low_stock_threshold']): ?>
                                    <span class="badge-status badge-lowstock">&bull; Low Stock Alert</span>
                                <?php else: ?>
                                    <span class="badge-status badge-instock">&bull; Healthy Stock</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <form method="POST" style="display:flex; align-items:center; gap:0.5rem;">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="adjust_stock" value="1">
                                    <input type="hidden" name="product_id" value="<?= $prod['id'] ?>">
                                    <input type="number" name="stock_quantity" value="<?= $prod['stock_quantity'] ?>" style="width: 70px; padding: 0.35rem 0.5rem; border-radius:6px; border:1px solid var(--card-border); outline:none;">
                                    <button type="submit" class="action-btn" title="Save Stock">
                                        <i class="fas fa-check"></i>
                                    </button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

</body>
</html>
