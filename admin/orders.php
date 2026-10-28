<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/services/ProductService.php';

$db = Database::getInstance();
$orders = $db->fetchAll("SELECT * FROM orders ORDER BY created_at DESC");
$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Orders — Thread & Tale Admin</title>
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
                <h1 class="dashboard-title">Customer Orders</h1>
                <div class="dashboard-subtitle">Track orders, fulfillment status, and customer shipping details.</div>
            </div>
        </div>

        <div class="table-card">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Total Amount</th>
                        <th>Status</th>
                        <th>Payment</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <!-- Sample recent demonstration orders matching stat cards -->
                        <tr>
                            <td><strong>#TT-8921</strong></td>
                            <td>Ananya Sharma</td>
                            <td>+91 98201 22341</td>
                            <td><strong><?= format_price(2798) ?></strong></td>
                            <td><span class="badge-status badge-instock">&bull; Completed</span></td>
                            <td><span style="color:#10B981;font-weight:600;">Paid (Card)</span></td>
                            <td>Today, 2:45 PM</td>
                        </tr>
                        <tr>
                            <td><strong>#TT-8920</strong></td>
                            <td>Rohan Malhotra</td>
                            <td>+91 97112 55920</td>
                            <td><strong><?= format_price(1299) ?></strong></td>
                            <td><span class="badge-status badge-lowstock">&bull; Processing</span></td>
                            <td><span style="color:#10B981;font-weight:600;">Paid (UPI)</span></td>
                            <td>Today, 11:20 AM</td>
                        </tr>
                        <tr>
                            <td><strong>#TT-8919</strong></td>
                            <td>Kavita Desai</td>
                            <td>+91 99044 11204</td>
                            <td><strong><?= format_price(4398) ?></strong></td>
                            <td><span class="badge-status badge-instock">&bull; Completed</span></td>
                            <td><span style="color:#10B981;font-weight:600;">Paid (Net Banking)</span></td>
                            <td>Yesterday</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($orders as $o): ?>
                            <tr>
                                <td><strong>#<?= e($o['order_number']) ?></strong></td>
                                <td><?= e($o['customer_name']) ?></td>
                                <td><?= e($o['customer_phone']) ?></td>
                                <td><strong><?= format_price($o['total_amount']) ?></strong></td>
                                <td><span class="badge-status badge-instock">&bull; <?= ucfirst($o['status']) ?></span></td>
                                <td><?= ucfirst($o['payment_status']) ?></td>
                                <td><?= e($o['created_at']) ?></td>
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
