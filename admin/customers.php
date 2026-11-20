<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/services/UserAuthService.php';

// Handle direct POST Actions (Update & Delete) with instant flash and redirect
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    $uid = trim($_POST['customer_uid'] ?? '');

    if ($action === 'update' && !empty($uid)) {
        $res = UserAuthService::updateCustomer($uid, [
            'username'    => $_POST['username'] ?? '',
            'email'       => $_POST['email'] ?? '',
            'phone'       => $_POST['phone'] ?? '',
            'is_verified' => isset($_POST['is_verified']) ? (int)$_POST['is_verified'] : 1
        ]);
        set_flash($res['success'] ? 'success' : 'error', $res['message']);
        redirect(base_url('admin/customers.php'));
    }

    if ($action === 'delete' && !empty($uid)) {
        $res = UserAuthService::deleteCustomer($uid);
        set_flash($res['success'] ? 'success' : 'error', $res['message']);
        redirect(base_url('admin/customers.php'));
    }
}

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = max(5, min(100, (int)($_GET['per_page'] ?? 15)));
$search = trim($_GET['search'] ?? '');
$status = $_GET['status'] ?? 'all';
$orderFilter = $_GET['orders'] ?? 'all';

$result = UserAuthService::getCustomers([
    'search' => $search,
    'status' => $status
], $page, $perPage);

$customers = $result['customers'] ?? [];

// Client-side order filter if requested
if ($orderFilter === 'with_orders') {
    $customers = array_filter($customers, fn($c) => ($c['order_count'] ?? 0) > 0);
} elseif ($orderFilter === 'no_orders') {
    $customers = array_filter($customers, fn($c) => ($c['order_count'] ?? 0) === 0);
}

$total = $result['total'] ?? 0;
$totalPages = $result['total_pages'] ?? 1;

// Global Metrics (calculated across all users so KPI cards accurately reflect the database)
$allCustResult = UserAuthService::getCustomers(['status' => 'all'], 1, 1000);
$allCustomersList = $allCustResult['customers'] ?? [];
$totalUsers = !empty($allCustomersList) ? count($allCustomersList) : UserAuthService::getTotalCustomersCount();
$verifiedCount = 0;
$activeBuyers = 0;
$recentlyRegisteredCount = 0;
$sevenDaysAgo = date('Y-m-d H:i:s', strtotime('-7 days'));

foreach ($allCustomersList as $c) {
    if (!empty($c['is_verified'])) $verifiedCount++;
    if (!empty($c['order_count']) && $c['order_count'] > 0) $activeBuyers++;
    if (!empty($c['created_at']) && $c['created_at'] >= $sevenDaysAgo) $recentlyRegisteredCount++;
}

$flashes = get_flashes();
$currentPage = 'customers';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Management — Thread &amp; Tale Admin</title>
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= asset('assets/css/design-tokens.css') ?>">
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
            flex-shrink: 0;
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
            text-decoration: none;
        }

        /* Metric Cards */
        .metric-cards-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.25rem;
            margin-bottom: 1.5rem;
        }
        .metric-card {
            background: #FFFFFF;
            border: 1px solid #E8DFD1;
            border-radius: 16px;
            padding: 1.25rem 1.4rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 4px 16px rgba(0,0,0,0.03);
            transition: transform 0.2s, box-shadow 0.2s;
        }
        .metric-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(0,0,0,0.06);
        }
        .metric-icon-box {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }

        /* Search Filter */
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

        /* Action Buttons */
        .btn-row-action {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            border: 1px solid #E8DFD1;
            background: #FAF8F5;
            color: #5A4736;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
            font-size: 0.85rem;
        }
        .btn-row-action:hover {
            background: #E8DFD1;
            color: #1A120B;
            transform: translateY(-1px);
        }
        .btn-row-action.edit:hover {
            background: #EFF6FF;
            color: #2563EB;
            border-color: #BFDBFE;
        }
        .btn-row-action.delete:hover {
            background: #FEE2E2;
            color: #DC2626;
            border-color: #FCA5A5;
        }

        /* Modal Styles */
        .tt-modal-backdrop {
            display: none;
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(26, 18, 11, 0.65);
            backdrop-filter: blur(6px);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }
        .tt-modal-backdrop.active {
            display: flex;
        }
        .tt-modal-card {
            background: #FFFFFF;
            border: 1.5px solid #E8DFD1;
            border-radius: 20px;
            width: 90%;
            max-width: 540px;
            padding: 2rem;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
            animation: fadeInModal 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        }
        @keyframes fadeInModal {
            from { opacity: 0; transform: scale(0.95) translateY(10px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }
        .form-label {
            font-size: 0.82rem;
            font-weight: 700;
            color: #5A4736;
            margin-bottom: 5px;
            display: block;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .form-control {
            width: 100%;
            padding: 9px 12px;
            border-radius: 10px;
            border: 1.5px solid #E8DFD1;
            background: #FAF8F5;
            font-size: 0.9rem;
            color: #1A120B;
            outline: none;
            transition: all 0.2s;
            box-sizing: border-box;
            margin-bottom: 1rem;
        }
        .form-control:focus {
            border-color: #B68620;
            background: #FFFFFF;
        }
        .btn-gold {
            background: linear-gradient(135deg, #B68620 0%, #C59B27 100%);
            color: #FFFFFF;
            border-radius: 10px;
            padding: 9px 20px;
            font-weight: 700;
            font-size: 0.88rem;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 4px 12px rgba(182, 134, 32, 0.25);
            transition: all 0.2s;
        }
        .btn-gold:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(182, 134, 32, 0.35);
        }

        @media (max-width: 992px) {
            .metric-cards-grid { grid-template-columns: 1fr 1fr; }
        }
        @media (max-width: 576px) {
            .metric-cards-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body class="admin-body">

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

        <!-- Metric Summary Cards -->
        <div class="metric-cards-grid">
            <div class="metric-card">
                <div>
                    <div style="font-size: 0.82rem; color: #796856; font-weight: 600; text-transform: uppercase;">Total Customers</div>
                    <div style="font-size: 1.75rem; font-weight: 800; color: #1A120B; margin-top: 4px;"><?= number_format($totalUsers) ?></div>
                </div>
                <div class="metric-icon-box" style="background: rgba(182, 134, 32, 0.12); color: #B68620;">
                    <i class="fas fa-users"></i>
                </div>
            </div>
            <div class="metric-card">
                <div>
                    <div style="font-size: 0.82rem; color: #796856; font-weight: 600; text-transform: uppercase;">Verified Clients</div>
                    <div style="font-size: 1.75rem; font-weight: 800; color: #059669; margin-top: 4px;"><?= number_format($verifiedCount) ?></div>
                </div>
                <div class="metric-icon-box" style="background: rgba(5, 150, 105, 0.12); color: #059669;">
                    <i class="fas fa-user-check"></i>
                </div>
            </div>
            <div class="metric-card">
                <div>
                    <div style="font-size: 0.82rem; color: #796856; font-weight: 600; text-transform: uppercase;">Active Buyers</div>
                    <div style="font-size: 1.75rem; font-weight: 800; color: #2563EB; margin-top: 4px;"><?= number_format($activeBuyers) ?></div>
                </div>
                <div class="metric-icon-box" style="background: rgba(37, 99, 235, 0.1); color: #2563EB;">
                    <i class="fas fa-shopping-bag"></i>
                </div>
            </div>
            <div class="metric-card">
                <div>
                    <div style="font-size: 0.82rem; color: #796856; font-weight: 600; text-transform: uppercase;">Recent 7 Days</div>
                    <div style="font-size: 1.75rem; font-weight: 800; color: #D97706; margin-top: 4px;"><?= number_format($recentlyRegisteredCount) ?></div>
                </div>
                <div class="metric-icon-box" style="background: rgba(217, 119, 6, 0.12); color: #D97706;">
                    <i class="fas fa-user-plus"></i>
                </div>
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

                <select name="orders" onchange="this.form.submit()" style="padding: 9px 14px; border-radius: 10px; border: 1.5px solid #E8DFD1; background: #FAF8F5; font-size: 0.88rem; font-weight: 600; color: #1A120B; cursor: pointer;">
                    <option value="all" <?= $orderFilter === 'all' ? 'selected' : '' ?>>All Buyers</option>
                    <option value="with_orders" <?= $orderFilter === 'with_orders' ? 'selected' : '' ?>>With Orders</option>
                    <option value="no_orders" <?= $orderFilter === 'no_orders' ? 'selected' : '' ?>>Without Orders</option>
                </select>

                <button type="submit" class="btn-gold">
                    Filter
                </button>

                <?php if (!empty($search) || $status !== 'all' || $orderFilter !== 'all'): ?>
                    <a href="<?= base_url('admin/customers.php') ?>" style="color: #796856; text-decoration: none; font-size: 0.88rem; font-weight: 600; padding: 8px 12px;">
                        Reset
                    </a>
                <?php endif; ?>
            </div>
        </form>

        <!-- Customers Table -->
        <div class="table-card" style="overflow: hidden; padding: 1.25rem 1.5rem;">
            <div class="table-responsive-wrapper">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th style="white-space: nowrap;">Client ID</th>
                            <th style="white-space: nowrap;">Client Name</th>
                            <th style="white-space: nowrap;">Email Address</th>
                            <th style="white-space: nowrap;">Phone</th>
                            <th style="white-space: nowrap;">Provider</th>
                            <th style="text-align: center; white-space: nowrap;">Orders</th>
                            <th style="white-space: nowrap;">Total Spend</th>
                            <th style="white-space: nowrap;">Status</th>
                            <th style="white-space: nowrap;">Registered Date</th>
                            <th style="text-align: center; white-space: nowrap;">Actions</th>
                        </tr>
                    </thead>
                <tbody id="customersTableBody">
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
                            <tr id="cust-row-<?= e($c['customer_uid']) ?>">
                                <td>
                                    <strong style="color: #B68620; letter-spacing: 0.5px;"><?= e($c['customer_uid']) ?></strong>
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <div class="cust-avatar"><?= $initial ?></div>
                                        <div>
                                            <div style="font-weight: 700; color: #1A120B;" class="cell-username"><?= e($c['username']) ?></div>
                                            <div style="font-size: 0.75rem; color: #796856;">Client</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <a href="mailto:<?= e($c['email']) ?>" class="cell-email" style="color: #1A120B; font-weight: 600; text-decoration: underline; text-decoration-color: #E8DFD1;">
                                        <?= e($c['email']) ?>
                                    </a>
                                </td>
                                <td class="cell-phone"><?= e($c['phone'] ?: '—') ?></td>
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
                                <td style="text-align: center;">
                                    <div style="display: inline-flex; align-items: center; gap: 6px;">
                                        <!-- Edit Customer -->
                                        <button type="button" class="btn-row-action edit" title="Edit Customer" onclick="openCustomerEditModal('<?= e($c['customer_uid']) ?>', '<?= e(addslashes($c['username'])) ?>', '<?= e(addslashes($c['email'])) ?>', '<?= e(addslashes($c['phone'])) ?>', <?= (int)$c['is_verified'] ?>)">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <!-- Delete Customer -->
                                        <button type="button" class="btn-row-action delete" title="Delete / Archive Customer" onclick="openCustomerDeleteModal('<?= e($c['customer_uid']) ?>', '<?= e(addslashes($c['username'])) ?>', <?= (int)$c['order_count'] ?>)">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
            </div>
        </div>

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div style="display: flex; justify-content: flex-end; gap: 8px; margin-top: 1.5rem;">
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <a href="?page=<?= $p ?>&search=<?= urlencode($search) ?>&status=<?= urlencode($status) ?>&orders=<?= urlencode($orderFilter) ?>" 
                       style="padding: 7px 14px; border-radius: 8px; border: 1.5px solid <?= $p === $page ? '#B68620' : '#E8DFD1' ?>; background: <?= $p === $page ? '#B68620' : '#FFFFFF' ?>; color: <?= $p === $page ? '#FFFFFF' : '#1A120B' ?>; text-decoration: none; font-weight: 700; font-size: 0.88rem;">
                        <?= $p ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>

    </main>
</div>

<!-- ==============================================================================
     MODAL 1: EDIT / UPDATE CUSTOMER MODAL
     ============================================================================== -->
<div id="modalCustomerEdit" class="tt-modal-backdrop">
    <div class="tt-modal-card">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
            <div>
                <h3 style="font-family: 'Playfair Display', Georgia, serif; font-size: 1.5rem; color: #1A120B; margin: 0 0 4px 0; font-weight: 700;">
                    <i class="fas fa-user-edit" style="color: #C59B27;"></i> Edit Customer Profile
                </h3>
                <span style="font-size: 0.8rem; color: #796856;" id="editModalSubtitle">Update registered account credentials and verification</span>
            </div>
            <button type="button" onclick="closeCustomerModal('modalCustomerEdit')" style="background:none; border:none; font-size:1.4rem; cursor:pointer; color:#796856;">&times;</button>
        </div>

        <form method="POST" action="<?= base_url('admin/customers.php') ?>" id="formCustomerEdit">
            <input type="hidden" name="action" value="update">
            <input type="hidden" name="customer_uid" id="editCustomerUid">

            <div>
                <label class="form-label">Client Full Name *</label>
                <input type="text" name="username" id="editUsername" required class="form-control" placeholder="e.g. Kunju Khatri">
            </div>

            <div>
                <label class="form-label">Email Address *</label>
                <input type="email" name="email" id="editEmail" required class="form-control" placeholder="client@email.com">
            </div>

            <div>
                <label class="form-label">Phone Number</label>
                <input type="text" name="phone" id="editPhone" class="form-control" placeholder="+91 98250 12345">
            </div>

            <div>
                <label class="form-label">Verification Status</label>
                <select name="is_verified" id="editIsVerified" class="form-control">
                    <option value="1">Verified (Full Access)</option>
                    <option value="0">Pending / Unverified</option>
                </select>
            </div>

            <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 1rem;">
                <button type="button" class="btn" style="background:#FAF8F5; border:1px solid #E8DFD1; color:#5A4736; padding:8px 16px; border-radius:10px; font-weight:600;" onclick="closeCustomerModal('modalCustomerEdit')">
                    Cancel
                </button>
                <button type="submit" class="btn-gold">
                    <i class="fas fa-save"></i> Save Profile
                </button>
            </div>
        </form>
    </div>
</div>

<!-- ==============================================================================
     MODAL 2: DELETE / ARCHIVE CONFIRMATION MODAL
     ============================================================================== -->
<div id="modalCustomerDelete" class="tt-modal-backdrop">
    <div class="tt-modal-card" style="max-width: 460px; text-align: center;">
        <div style="width: 64px; height: 64px; border-radius: 50%; background: rgba(239, 68, 68, 0.12); border: 2px solid #EF4444; color: #EF4444; display: flex; align-items: center; justify-content: center; font-size: 1.8rem; margin: 0 auto 1.25rem;">
            <i class="fas fa-exclamation-triangle"></i>
        </div>
        <h3 style="font-family: 'Playfair Display', Georgia, serif; font-size: 1.55rem; color: #1A120B; margin: 0 0 0.5rem 0; font-weight: 700;">Confirm Safe Removal</h3>
        <p style="color: #6B5B4E; font-size: 0.92rem; line-height: 1.6; margin: 0 0 1.5rem 0;" id="deleteModalMessage">
            Are you sure you want to delete this customer?
        </p>

        <form method="POST" action="<?= base_url('admin/customers.php') ?>">
            <input type="hidden" name="action" value="delete">
            <input type="hidden" name="customer_uid" id="deleteCustomerUid">

            <div style="display: flex; gap: 10px; justify-content: center;">
                <button type="button" class="btn" style="background:#FAF8F5; border:1px solid #E8DFD1; color:#5A4736; padding:9px 18px; border-radius:10px; font-weight:600;" onclick="closeCustomerModal('modalCustomerDelete')">
                    Cancel
                </button>
                <button type="submit" style="padding: 9px 20px; border-radius: 10px; background: #DC2626; color: #FFFFFF; border: none; font-weight: 700; font-size: 0.88rem; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                    <i class="fas fa-trash-alt"></i> Proceed Safe Removal
                </button>
            </div>
        </form>
    </div>
</div>

<script>
function closeCustomerModal(id) {
    var el = document.getElementById(id);
    if (el) el.classList.remove('active');
}

function openCustomerEditModal(uid, username, email, phone, isVerified) {
    document.getElementById('editCustomerUid').value = uid;
    document.getElementById('editUsername').value = username || '';
    document.getElementById('editEmail').value = email || '';
    document.getElementById('editPhone').value = phone || '';
    document.getElementById('editIsVerified').value = isVerified ? '1' : '0';
    document.getElementById('editModalSubtitle').innerText = 'Client ID: ' + uid;

    document.getElementById('modalCustomerEdit').classList.add('active');
}

function openCustomerDeleteModal(uid, username, orderCount) {
    document.getElementById('deleteCustomerUid').value = uid;
    var msg = 'Are you sure you want to delete client <strong>' + username + '</strong> (ID: ' + uid + ')?';
    if (orderCount > 0) {
        msg += '<br><br><span style="color:#B68620; font-weight:700;"><i class="fas fa-shield-alt"></i> Safe Policy Active:</span> Client has ' + orderCount + ' historical order(s). Account will be safely archived without deleting order financial records.';
    } else {
        msg += '<br><br>No purchase dependencies exist. Account will be safely removed.';
    }
    document.getElementById('deleteModalMessage').innerHTML = msg;
    document.getElementById('modalCustomerDelete').classList.add('active');
}
</script>

</body>
</html>
