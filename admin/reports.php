<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/services/ProductService.php';
require_once dirname(__DIR__) . '/services/MongoDBService.php';

$mongo = MongoDBService::getInstance();

// Pure dynamic queries directly from MongoDB Atlas
$orders = [];
$stockLogs = [];
if ($mongo->isConnected()) {
    $orders = $mongo->find('orders', [
        'invoice_pdf' => ['$ne' => '']
    ], ['sort' => ['created_at' => -1], 'limit' => 100]);

    $stockLogs = $mongo->find('inventory_logs', [], [
        'sort' => ['created_at' => -1],
        'limit' => 50
    ]);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reports &amp; Invoices — Thread &amp; Tale Admin</title>
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="admin-main">
    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="admin-content">
        <div class="dashboard-header" style="margin-bottom: 2rem;">
            <div>
                <h1 class="dashboard-title">Official Tax Invoices &amp; Reports</h1>
                <div class="dashboard-subtitle">Download certified order PDF invoices and track real-time stock movements.</div>
            </div>
        </div>

        <!-- Invoices Table Card -->
        <div class="table-card" style="margin-bottom: 2.5rem;">
            <div style="padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--card-border); display: flex; justify-content: space-between; align-items: center;">
                <h2 style="font-size: 1.15rem; font-weight: 700; color: var(--text-primary); margin: 0; display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-file-invoice" style="color: #B68620;"></i> Generated Order Tax Invoices (PDF)
                </h2>
                <span class="badge-status badge-instock">&bull; <?= count($orders) ?> Generated Invoices</span>
            </div>

            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Buyer Name</th>
                        <th>Contact / Email</th>
                        <th>Location</th>
                        <th>Amount</th>
                        <th>Date</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 3rem; color: #796856;">
                                <i class="fas fa-file-pdf" style="font-size: 2.5rem; color: #D4B681; margin-bottom: 1rem; display: block;"></i>
                                No customer orders placed yet. As soon as a client checks out, their generated PDF invoice will show here.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($orders as $o): ?>
                            <tr>
                                <td><strong>#<?= e($o['order_number']) ?></strong></td>
                                <td><?= e($o['customer_name']) ?></td>
                                <td>
                                    <div><?= e($o['customer_phone']) ?></div>
                                    <small style="color: #796856;"><?= e($o['customer_email']) ?></small>
                                </td>
                                <td>
                                    <?= e($o['taluka'] ?? '') ?>, <?= e($o['district'] ?? ($o['city'] ?? '')) ?><br>
                                    <small style="color: #796856;"><?= e($o['state'] ?? '') ?> - PIN: <?= e($o['postal_code'] ?? '') ?></small>
                                </td>
                                <td><strong style="color: #10B981;"><?= format_price($o['total_amount']) ?></strong></td>
                                <td><?= e($o['created_at']) ?></td>
                                <td>
                                    <a href="<?= base_url($o['invoice_pdf']) ?>" target="_blank" style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: 8px; background: #1A120B; color: #C59B27; text-decoration: none; font-weight: 700; font-size: 0.82rem;">
                                        <i class="fas fa-download"></i> View PDF
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Stock Movements Card -->
        <div class="table-card">
            <div style="padding: 1.25rem 1.5rem; border-bottom: 1px solid var(--card-border);">
                <h2 style="font-size: 1.15rem; font-weight: 700; color: var(--text-primary); margin: 0; display: flex; align-items: center; gap: 8px;">
                    <i class="fas fa-boxes" style="color: #B68620;"></i> Real-Time Inventory &amp; Stock Deduction Log
                </h2>
            </div>
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Product &amp; SKU</th>
                        <th>Type</th>
                        <th>Previous Stock</th>
                        <th>Qty Changed</th>
                        <th>Running Stock</th>
                        <th>Notes / Trigger</th>
                        <th>Timestamp</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($stockLogs)): ?>
                        <tr>
                            <td colspan="7" style="text-align: center; padding: 2rem; color: #796856;">No stock movements recorded yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($stockLogs as $log): ?>
                            <tr>
                                <td><strong><?= e($log['product_name']) ?></strong> (<?= e($log['sku']) ?>)</td>
                                <td><span class="badge-status badge-instock"><?= e($log['change_type']) ?></span></td>
                                <td><?= (int)$log['quantity_before'] ?></td>
                                <td style="color: <?= (int)$log['quantity_change'] < 0 ? '#DC2626' : '#10B981' ?>; font-weight: 700;">
                                    <?= (int)$log['quantity_change'] > 0 ? '+' : '' ?><?= (int)$log['quantity_change'] ?>
                                </td>
                                <td><strong><?= (int)$log['quantity_after'] ?></strong></td>
                                <td><?= e($log['notes'] ?? 'Order Placement') ?></td>
                                <td><?= e($log['created_at']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<script src="<?= asset('assets/js/admin.js') ?>"></script>
</body>
</html>
