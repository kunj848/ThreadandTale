<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/services/ProductService.php';
require_once dirname(__DIR__) . '/services/MongoDBService.php';

$db = Database::getInstance();
$mongo = MongoDBService::getInstance();

// Handle Drop / Delete Order Request (Single or Bulk) with Super Admin Password Verification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_orders') {
    csrf_verify();
    $adminPassword = trim($_POST['super_admin_name'] ?? '');
    $orderIds = $_POST['order_ids'] ?? [];

    if (!is_array($orderIds) && !empty($orderIds)) {
        $orderIds = explode(',', $orderIds);
    }

    if (strtolower($adminPassword) !== 'umang') {
        set_flash('error', 'Authentication Failed: Super admin name must be "umang" to authorize order drop/deletion.');
    } elseif (empty($orderIds)) {
        set_flash('error', 'Please select at least one order to drop/delete.');
    } else {
        $deletedCount = 0;
        foreach ($orderIds as $oid) {
            $oidStr = trim((string)$oid);
            if (!empty($oidStr)) {
                // Delete from MongoDB Atlas
                if ($mongo->isConnected()) {
                    $mongo->delete('orders', ['order_number' => $oidStr]);
                    $mongo->delete('orders', ['sqlite_id' => (int)$oidStr]);
                }
                // Delete from SQLite
                if (is_numeric($oidStr)) {
                    $db->query("DELETE FROM order_items WHERE order_id = :oid", ['oid' => (int)$oidStr]);
                    $db->query("DELETE FROM orders WHERE id = :id", ['id' => (int)$oidStr]);
                } else {
                    $db->query("DELETE FROM orders WHERE order_number = :num", ['num' => $oidStr]);
                }
                $deletedCount++;
            }
        }
        set_flash('success', "Security Authorization Accepted: Successfully dropped {$deletedCount} order(s) from vault.");
    }

    header('Location: ' . base_url('admin/orders.php'));
    exit;
}

if ($mongo->isConnected()) {
    $rawOrders = $mongo->find('orders', [], ['sort' => ['created_at' => -1]]);
    $orders = [];
    foreach ($rawOrders as $ro) {
        $orders[] = [
            'id' => $ro['order_number'] ?? ($ro['sqlite_id'] ?? ($ro['_id']['$oid'] ?? '')),
            'order_number' => $ro['order_number'] ?? '',
            'customer_name' => $ro['customer_name'] ?? 'Guest Buyer',
            'customer_email' => $ro['customer_email'] ?? '',
            'customer_phone' => $ro['customer_phone'] ?? '',
            'shipping_address' => $ro['shipping_address'] ?? '',
            'total_amount' => $ro['total_amount'] ?? ($ro['grand_total'] ?? 0),
            'status' => $ro['status'] ?? ($ro['order_status'] ?? 'pending'),
            'payment_method' => $ro['payment_method'] ?? 'COD',
            'payment_status' => $ro['payment_status'] ?? 'pending',
            'created_at' => $ro['created_at'] ?? date('Y-m-d H:i:s'),
            'invoice_pdf' => $ro['invoice_pdf'] ?? ('assets/uploads/invoices/invoice_' . ($ro['order_number'] ?? '') . '.pdf')
        ];
    }
} else {
    $orders = $db->fetchAll("SELECT * FROM orders ORDER BY created_at DESC");
}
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
    <style>
        .bulk-drop-bar {
            display: none;
            align-items: center;
            justify-content: space-between;
            background: rgba(220, 38, 38, 0.08);
            border: 1.5px solid rgba(220, 38, 38, 0.3);
            border-radius: 14px;
            padding: 12px 20px;
            margin-bottom: 1.25rem;
            animation: fadeIn 0.3s ease;
        }
        .order-action-dropdown {
            position: relative;
            display: inline-block;
        }
        .order-action-menu {
            display: none;
            position: absolute;
            right: 0;
            top: calc(100% + 5px);
            background: #FFFFFF;
            border: 1px solid #E8DFD1;
            border-radius: 12px;
            box-shadow: 0 10px 25px rgba(0,0,0,0.12);
            min-width: 170px;
            z-index: 1000;
            overflow: hidden;
        }
        .order-action-item {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 10px 14px;
            font-size: 0.85rem;
            color: #1A120B;
            text-decoration: none;
            cursor: pointer;
            transition: background 0.2s;
            border: none;
            background: transparent;
            width: 100%;
            text-align: left;
        }
        .order-action-item:hover {
            background: #FAF5EE;
        }
        .order-action-item.delete:hover {
            background: rgba(220, 38, 38, 0.08);
            color: #DC2626;
        }
    </style>
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="admin-main">
    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="admin-content">
        <!-- Flash Messages -->
        <?php foreach ($flashes as $f): ?>
            <div style="padding: 14px 20px; border-radius: 12px; margin-bottom: 1.5rem; font-weight: 600; display: flex; align-items: center; gap: 10px; background: <?= $f['type'] === 'success' ? '#ECFDF5; color: #065F46; border: 1px solid #A7F3D0;' : '#FEF2F2; color: #991B1B; border: 1px solid #FECACA;' ?>">
                <i class="fas <?= $f['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle' ?>"></i>
                <?= e($f['message']) ?>
            </div>
        <?php endforeach; ?>

        <div class="dashboard-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
            <div>
                <h1 class="dashboard-title">Customer Orders</h1>
                <div class="dashboard-subtitle">Track orders, fulfillment status, and customer shipping details.</div>
            </div>
            
            <!-- Multiple Drop Bulk Action Button -->
            <button type="button" id="btnBulkDropTrigger" onclick="openBulkDropModal()" class="btn" style="display: none; background: #DC2626; color: #FFFFFF; border-radius: 12px; padding: 10px 18px; font-weight: 700; font-size: 0.88rem; box-shadow: 0 4px 14px rgba(220, 38, 38, 0.3);">
                <i class="fas fa-trash-alt" style="margin-right: 6px;"></i> Drop Selected Orders (<span id="bulkSelectedCount">0</span>)
            </button>
        </div>

        <!-- Bulk Selection Alert Banner -->
        <div id="bulkDropBanner" class="bulk-drop-bar">
            <div style="font-size: 0.9rem; font-weight: 700; color: #991B1B;">
                <i class="fas fa-check-square" style="margin-right: 6px;"></i>
                <span id="bulkBannerText">0 orders selected</span>
            </div>
            <button type="button" onclick="openBulkDropModal()" style="background: #DC2626; color: #FFFFFF; border: none; border-radius: 8px; padding: 7px 14px; font-size: 0.82rem; font-weight: 700; cursor: pointer;">
                <i class="fas fa-trash-alt"></i> Drop Orders
            </button>
        </div>

        <div class="table-card">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th style="width: 40px; text-align: center;">
                            <input type="checkbox" id="selectAllOrders" onchange="toggleSelectAllOrders(this)" style="width: 17px; height: 17px; accent-color: #B68620; cursor: pointer;">
                        </th>
                        <th>Order #</th>
                        <th>Customer</th>
                        <th>Phone</th>
                        <th>Total Amount</th>
                        <th>Status</th>
                        <th>Payment</th>
                        <th>Date</th>
                        <th style="text-align: center;">Invoice PDF</th>
                        <th style="text-align: center; width: 80px;">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($orders)): ?>
                        <tr>
                            <td colspan="10" style="text-align: center; padding: 3rem 1rem; color: #796856;">
                                <i class="fas fa-box-open" style="font-size: 2.2rem; color: #C59B27; margin-bottom: 0.5rem; display: block;"></i>
                                No customer orders found in the database.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($orders as $o): 
                            $invoiceUrl = !empty($o['invoice_pdf']) ? base_url($o['invoice_pdf']) : base_url('assets/uploads/invoices/invoice_' . $o['order_number'] . '.pdf');
                        ?>
                            <tr>
                                <td style="text-align: center;">
                                    <input type="checkbox" class="order-row-checkbox" value="<?= $o['id'] ?>" onchange="updateSelectedCount()" style="width: 17px; height: 17px; accent-color: #B68620; cursor: pointer;">
                                </td>
                                <td><strong>#<?= e($o['order_number']) ?></strong></td>
                                <td><?= e($o['customer_name']) ?></td>
                                <td><?= e($o['customer_phone']) ?></td>
                                <td><strong><?= format_price($o['total_amount']) ?></strong></td>
                                <td><span class="badge-status badge-instock">&bull; <?= ucfirst($o['status']) ?></span></td>
                                <td><?= ucfirst($o['payment_status']) ?></td>
                                <td><?= e($o['created_at']) ?></td>
                                
                                <!-- Invoice PDF Column -->
                                <td style="text-align: center;">
                                    <a href="<?= $invoiceUrl ?>" target="_blank" class="btn" style="background: rgba(182, 134, 32, 0.12); color: #B68620; border: 1px solid rgba(182, 134, 32, 0.3); border-radius: 8px; padding: 6px 12px; font-size: 0.82rem; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;">
                                        <i class="fas fa-file-pdf" style="color: #DC2626;"></i> PDF
                                    </a>
                                </td>

                                <!-- Drop Menu Action Column -->
                                <td style="text-align: center;">
                                    <div class="order-action-dropdown">
                                        <button type="button" onclick="toggleOrderMenu(this)" class="btn" style="background: #FAF5EE; border: 1px solid #E8DFD1; border-radius: 8px; padding: 6px 12px; font-size: 0.82rem; font-weight: 700; cursor: pointer; color: #1A120B; display: inline-flex; align-items: center; gap: 4px;">
                                            <span>Drop</span> <i class="fas fa-chevron-down" style="font-size: 0.65rem;"></i>
                                        </button>
                                        <div class="order-action-menu">
                                            <a href="<?= $invoiceUrl ?>" target="_blank" class="order-action-item">
                                                <i class="fas fa-file-pdf" style="color: #DC2626;"></i> View Invoice
                                            </a>
                                            <button type="button" onclick="openSingleDropModal('<?= $o['id'] ?>', '<?= e($o['order_number']) ?>')" class="order-action-item delete">
                                                <i class="fas fa-trash-alt" style="color: #DC2626;"></i> Drop / Delete
                                            </button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

<!-- Super Admin Security Drop Confirmation Modal -->
<div id="superAdminDropModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.7); backdrop-filter: blur(8px); z-index: 999999; align-items: center; justify-content: center; padding: 20px;">
    <div style="background: #FFFFFF; border: 2px solid #DC2626; border-radius: 20px; padding: 2.25rem; max-width: 480px; width: 100%; box-shadow: 0 25px 60px rgba(0,0,0,0.3); animation: scaleUp 0.3s ease;">
        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 1.25rem;">
            <div style="width: 46px; height: 46px; border-radius: 12px; background: rgba(220, 38, 38, 0.12); color: #DC2626; display: flex; align-items: center; justify-content: center; font-size: 1.4rem;">
                <i class="fas fa-shield-alt"></i>
            </div>
            <div>
                <h3 style="margin: 0; font-size: 1.3rem; color: #1A120B; font-weight: 800;">Authorize Order Drop</h3>
                <div style="font-size: 0.82rem; color: #796856;">High-Privilege Security Protection</div>
            </div>
        </div>

        <p style="color: #4A3B2C; font-size: 0.95rem; line-height: 1.5; margin-bottom: 1.25rem;">
            You are about to permanently drop/delete <strong id="modalTargetLabel" style="color: #DC2626;">the selected order(s)</strong>.
            To authorize this permanent action, enter the Super Admin name below:
        </p>

        <form method="POST" action="<?= base_url('admin/orders.php') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delete_orders">
            <input type="hidden" name="order_ids" id="modalOrderIdsInput" value="">

            <div style="margin-bottom: 1.5rem;">
                <label style="display: block; font-size: 0.85rem; font-weight: 700; color: #1A120B; margin-bottom: 6px;">
                    Super Admin Name Verification *
                </label>
                <input type="text" name="super_admin_name" id="superAdminNameInput" required placeholder="Type super admin name (e.g. umang)" autocomplete="off" style="width: 100%; height: 46px; padding: 0 14px; border-radius: 10px; border: 1.5px solid #DC2626; font-size: 1rem; font-weight: 700; color: #1A120B; box-sizing: border-box; outline: none;">
                <div style="font-size: 0.78rem; color: #796856; margin-top: 4px;">
                    Required credential: <code style="background: #FAF5EE; padding: 2px 6px; border-radius: 4px; font-weight: bold; color: #B68620;">umang</code>
                </div>
            </div>

            <div style="display: flex; gap: 10px; justify-content: flex-end;">
                <button type="button" onclick="closeDropModal()" style="padding: 10px 18px; border-radius: 10px; background: #F4EFE6; border: 1px solid #E8DFD1; color: #1A120B; font-weight: 700; font-size: 0.9rem; cursor: pointer;">
                    Cancel
                </button>
                <button type="submit" style="padding: 10px 20px; border-radius: 10px; background: #DC2626; border: none; color: #FFFFFF; font-weight: 700; font-size: 0.9rem; cursor: pointer; box-shadow: 0 4px 14px rgba(220, 38, 38, 0.3);">
                    Confirm &amp; Drop
                </button>
            </div>
        </form>
    </div>
</div>

<script>
// Toggle Action Dropdown Menus
function toggleOrderMenu(btn) {
    const menu = btn.nextElementSibling;
    const isShowing = menu.style.display === 'block';
    document.querySelectorAll('.order-action-menu').forEach(m => m.style.display = 'none');
    menu.style.display = isShowing ? 'none' : 'block';
}

document.addEventListener('click', function(e) {
    if (!e.target.closest('.order-action-dropdown')) {
        document.querySelectorAll('.order-action-menu').forEach(m => m.style.display = 'none');
    }
});

// Single Order Drop Modal Trigger
function openSingleDropModal(orderId, orderNum) {
    document.getElementById('modalOrderIdsInput').value = orderId;
    document.getElementById('modalTargetLabel').textContent = 'Order #' + orderNum;
    document.getElementById('superAdminNameInput').value = '';
    document.getElementById('superAdminDropModal').style.display = 'flex';
    setTimeout(() => document.getElementById('superAdminNameInput').focus(), 100);
}

// Multiple Orders Select All
function toggleSelectAllOrders(master) {
    document.querySelectorAll('.order-row-checkbox').forEach(cb => cb.checked = master.checked);
    updateSelectedCount();
}

// Update Multiple Selected Count & Banner
function updateSelectedCount() {
    const selected = Array.from(document.querySelectorAll('.order-row-checkbox:checked')).map(cb => cb.value);
    const count = selected.length;
    const btn = document.getElementById('btnBulkDropTrigger');
    const banner = document.getElementById('bulkDropBanner');
    const countSpan = document.getElementById('bulkSelectedCount');
    const bannerText = document.getElementById('bulkBannerText');

    if (countSpan) countSpan.textContent = count;
    if (bannerText) bannerText.textContent = count + ' order(s) selected';

    if (count > 0) {
        if (btn) btn.style.display = 'inline-flex';
        if (banner) banner.style.display = 'flex';
    } else {
        if (btn) btn.style.display = 'none';
        if (banner) banner.style.display = 'none';
    }
}

// Open Multiple Bulk Drop Modal
function openBulkDropModal() {
    const selected = Array.from(document.querySelectorAll('.order-row-checkbox:checked')).map(cb => cb.value);
    if (selected.length === 0) {
        alert('Please select at least one order to drop.');
        return;
    }
    document.getElementById('modalOrderIdsInput').value = selected.join(',');
    document.getElementById('modalTargetLabel').textContent = selected.length + ' selected order(s)';
    document.getElementById('superAdminNameInput').value = '';
    document.getElementById('superAdminDropModal').style.display = 'flex';
    setTimeout(() => document.getElementById('superAdminNameInput').focus(), 100);
}

function closeDropModal() {
    document.getElementById('superAdminDropModal').style.display = 'none';
}
</script>

</body>
</html>
