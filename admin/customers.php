<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/services/UserAuthService.php';

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = max(5, min(100, (int)($_GET['per_page'] ?? 15)));
$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? 'all';

$result = UserAuthService::getCustomers([
    'search' => $search,
    'status' => $status
], $page, $perPage);

$customers = $result['customers'] ?? [];
$total = $result['total'] ?? 0;
$totalPages = $result['total_pages'] ?? 1;

// Metrics
$totalUsers = UserAuthService::getTotalCustomersCount();
$verifiedCount = 0;
$activeBuyers = 0;
foreach ($customers as $c) {
    if (!empty($c['is_verified'])) $verifiedCount++;
    if (!empty($c['order_count']) && $c['order_count'] > 0) $activeBuyers++;
}
$flashes = get_flashes();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Management — Thread &amp; Tale Admin</title>
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
    <style>
        .cust-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: linear-gradient(135deg, #FAF5EE 0%, #E8DFD1 100%);
            border: 1.5px solid #C59B27;
            color: #1A120B;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 0.9rem;
            text-transform: uppercase;
        }
        .cust-badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 50px;
            font-size: 0.78rem;
            font-weight: 700;
        }
        .badge-verified {
            background: rgba(16, 185, 129, 0.12);
            color: #059669;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }
        .badge-pending {
            background: rgba(245, 158, 11, 0.12);
            color: #D97706;
            border: 1px solid rgba(245, 158, 11, 0.3);
        }
        .badge-google {
            background: rgba(66, 133, 244, 0.1);
            color: #1A73E8;
            border: 1px solid rgba(66, 133, 244, 0.3);
        }
        .badge-orders {
            background: rgba(182, 134, 32, 0.12);
            color: #B68620;
            border: 1px solid rgba(182, 134, 32, 0.3);
            font-weight: 800;
        }
        .search-filter-card {
            background: #FFFFFF;
            border: 1px solid #E8DFD1;
            border-radius: 16px;
            padding: 1.25rem 1.5rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
            box-shadow: 0 4px 16px rgba(0,0,0,0.03);
        }
        .search-input-box {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #FAF8F5;
            border: 1.5px solid #E8DFD1;
            border-radius: 12px;
            padding: 8px 14px;
            flex: 1;
            max-width: 420px;
        }
        .search-input-box input {
            border: none;
            background: transparent;
            outline: none;
            width: 100%;
            font-size: 0.9rem;
            color: #1A120B;
        }
    </style>
</head>
<body>

<?php 
$currentPage = 'customers';
require_once __DIR__ . '/includes/sidebar.php'; 
?>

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

        <!-- Header -->
        <div class="dashboard-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
            <div>
                <h1 class="dashboard-title">Customer Management</h1>
                <div class="dashboard-subtitle">Monitor globally registered client accounts, authentication status, and order history from MongoDB Atlas.</div>
            </div>
            <div>
                <span style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: 50px; background: rgba(5, 150, 105, 0.12); color: #059669; font-weight: 700; font-size: 0.85rem; border: 1px solid rgba(5, 150, 105, 0.25);">
                    <i class="fas fa-database"></i> Live MongoDB Atlas Sync
                </span>
            </div>
        </div>

        <!-- Filter & Search Bar -->
        <form method="GET" action="<?= base_url('admin/customers.php') ?>" class="search-filter-card">
            <div class="search-input-box">
                <i class="fas fa-search" style="color: #A39281;"></i>
                <input type="text" name="search" placeholder="Search by name, email, phone or Client ID..." value="<?= e($search) ?>">
            </div>

            <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                <select name="status" onchange="this.form.submit()" style="padding: 9px 14px; border-radius: 10px; border: 1.5px solid #E8DFD1; background: #FAF8F5; font-size: 0.88rem; font-weight: 600; color: #1A120B; cursor: pointer;">
                    <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>All Verification Status</option>
                    <option value="1" <?= $status === '1' ? 'selected' : '' ?>>Verified Only</option>
                    <option value="0" <?= $status === '0' ? 'selected' : '' ?>>Pending / Unverified</option>
                </select>

                <button type="submit" class="btn" style="background: linear-gradient(135deg, #B68620 0%, #C59B27 100%); color: #FFFFFF; border-radius: 10px; padding: 9px 18px; font-weight: 700; font-size: 0.88rem;">
                    Filter
                </button>

                <?php if (!empty($search) || $status !== 'all'): ?>
                    <a href="<?= base_url('admin/customers.php') ?>" style="color: #796856; text-decoration: none; font-size: 0.88rem; font-weight: 600; padding: 8px 12px;">
                        Reset
                    </a>
                <?php endif; ?>
            </div>
        </form>

        <!-- Customers Table -->
        <div class="table-card">
            <table class="admin-table">
                <thead>
                    <tr>
                        <th>Client ID</th>
                        <th>Client Name</th>
                        <th>Email Address</th>
                        <th>Phone</th>
                        <th>Provider</th>
                        <th style="text-align: center;">Orders</th>
                        <th>Total Spend</th>
                        <th>Status</th>
                        <th>Registered Date &amp; Time</th>
                        <th>Last Login Date &amp; Time</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($customers)): ?>
                        <tr>
                            <td colspan="10" style="text-align: center; padding: 3.5rem 1rem; color: #796856;">
                                <i class="fas fa-users-slash" style="font-size: 2.5rem; color: #C59B27; margin-bottom: 0.75rem; display: block;"></i>
                                No customer accounts found matching criteria.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($customers as $c): 
                            $initial = strtoupper(substr($c['username'] ?: ($c['email'] ?: 'U'), 0, 1));
                        ?>
                            <tr>
                                <td>
                                    <strong style="color: #B68620; letter-spacing: 0.5px;"><?= e($c['customer_uid']) ?></strong>
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <div class="cust-avatar"><?= $initial ?></div>
                                        <div>
                                            <div style="font-weight: 700; color: #1A120B;"><?= e($c['username']) ?></div>
                                            <div style="font-size: 0.75rem; color: #796856;">Client</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <a href="mailto:<?= e($c['email']) ?>" style="color: #1A120B; font-weight: 600; text-decoration: underline; text-decoration-color: #E8DFD1;">
                                        <?= e($c['email']) ?>
                                    </a>
                                </td>
                                <td><?= e($c['phone'] ?: '—') ?></td>
                                <td>
                                    <?php if (($c['auth_provider'] ?? '') === 'google'): ?>
                                        <span class="cust-badge badge-google"><i class="fab fa-google"></i> Google</span>
                                    <?php else: ?>
                                        <span class="cust-badge" style="background:#F3F4F6; color:#4B5563;"><i class="fas fa-envelope"></i> Email</span>
                                    <?php endif; ?>
                                </td>
                                <td style="text-align: center;">
                                    <?php if ($c['order_count'] > 0): ?>
                                        <a href="<?= base_url('admin/orders.php') ?>" class="cust-badge badge-orders" title="View customer orders">
                                            <i class="fas fa-shopping-bag"></i> <?= $c['order_count'] ?> orders
                                        </a>
                                    <?php else: ?>
                                        <span style="color: #A39281; font-size: 0.85rem;">0</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <strong style="color: #1A120B;">
                                        <?= format_price($c['total_spent']) ?>
                                    </strong>
                                </td>
                                <td>
                                    <?php if (!empty($c['is_verified'])): ?>
                                        <span class="cust-badge badge-verified"><i class="fas fa-check-circle"></i> Verified</span>
                                    <?php else: ?>
                                        <span class="cust-badge badge-pending"><i class="fas fa-clock"></i> Pending</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div style="font-weight: 700; color: #1A120B;">
                                        <?= !empty($c['created_at']) ? date('M d, Y', strtotime($c['created_at'])) : '—' ?>
                                    </div>
                                    <div style="font-size: 0.75rem; color: #796856;">
                                        <i class="far fa-clock"></i> <?= !empty($c['created_at']) ? date('h:i:s A', strtotime($c['created_at'])) : '' ?>
                                    </div>
                                </td>
                                <td>
                                    <?php if (!empty($c['last_login_at'])): ?>
                                        <div style="font-weight: 700; color: #059669;">
                                            <?= date('M d, Y', strtotime($c['last_login_at'])) ?>
                                        </div>
                                        <div style="font-size: 0.75rem; color: #796856;">
                                            <i class="far fa-clock"></i> <?= date('h:i:s A', strtotime($c['last_login_at'])) ?>
                                        </div>
                                    <?php else: ?>
                                        <span style="color: #A39281; font-size: 0.85rem;">Never logged in</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 1.5rem;">
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <a href="?page=<?= $p ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>" 
                       style="padding: 7px 14px; border-radius: 8px; border: 1.5px solid <?= $p === $page ? '#B68620' : '#E8DFD1' ?>; background: <?= $p === $page ? '#B68620' : '#FFFFFF' ?>; color: <?= $p === $page ? '#FFFFFF' : '#1A120B' ?>; text-decoration: none; font-weight: 700; font-size: 0.88rem;">
                        <?= $p ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>

    </main>
</div>

</body>
</html>

