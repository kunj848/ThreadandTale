<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/services/ProductService.php';
require_once dirname(__DIR__) . '/services/MongoDBService.php';

$mongo = MongoDBService::getInstance();

// Handle Drop / Delete Order Request (Single or Bulk) with RBAC + Admin Password Re-Verification
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_orders') {
    RBAC::requirePermission('orders.cancel');
    csrf_verify();
    $adminPassword = (string)($_POST['super_admin_name'] ?? $_POST['admin_password'] ?? '');
    $orderIds = $_POST['order_ids'] ?? [];

    if (!is_array($orderIds) && !empty($orderIds)) {
        $orderIds = explode(',', $orderIds);
    }

    // Verify password strictly against current authenticated admin record in MongoDB Atlas / SQLite
    $verifiedAdminPass = false;
    $currentAdminEmail = strtolower(trim((string)($_SESSION['admin_email'] ?? '')));
    if ($adminPassword !== '' && $currentAdminEmail !== '') {
        try {
            if ($mongo->isConnected()) {
                $admDoc = $mongo->findOne('admins', ['email' => $currentAdminEmail]);
                if (!empty($admDoc['password_hash']) && password_verify($adminPassword, (string)$admDoc['password_hash'])) {
                    $verifiedAdminPass = true;
                }
            }
            if (!$verifiedAdminPass) {
                $admSql = Database::getInstance()->fetchOne("SELECT password_hash FROM admins WHERE LOWER(email) = :e LIMIT 1", ['e' => $currentAdminEmail]);
                if (!empty($admSql['password_hash']) && password_verify($adminPassword, (string)$admSql['password_hash'])) {
                    $verifiedAdminPass = true;
                }
            }
        } catch (\Throwable $e) {}
    }

    if (!$verifiedAdminPass) {
        tt_log_security_event('ORDER_DELETE_AUTH_FAILED', 'WARNING', ['admin_email' => $currentAdminEmail]);
        set_flash('error', 'Authentication Failed: Valid administrator password verification is required to drop/delete orders.');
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
                    $mongo->delete('orders', ['id_str' => $oidStr]);
                    if (preg_match('/^[a-f\d]{24}$/i', $oidStr)) {
                        try {
                            $mongo->delete('orders', ['_id' => new MongoDB\BSON\ObjectId($oidStr)]);
                        } catch (\Throwable $e) {}
                    }
                    if (is_numeric($oidStr)) {
                        $mongo->delete('orders', ['sqlite_id' => (int)$oidStr]);
                        $mongo->delete('orders', ['id' => (int)$oidStr]);
                    }
                }
                $deletedCount++;
            }
        }
        set_flash('success', "Security Authorization Accepted: Successfully dropped {$deletedCount} order(s) from vault.");
    }

    header('Location: ' . base_url('admin/orders.php'));
    exit;
}

// Fetch orders exclusively from MongoDB Atlas
$orders = [];
if ($mongo->isConnected()) {
    $rawOrders = $mongo->find('orders', [], ['sort' => ['created_at' => -1]]);
    foreach ($rawOrders as $ro) {
        $orders[] = [
            'id' => $ro['order_number'] ?? ($ro['sqlite_id'] ?? ($ro['_id']['$oid'] ?? '')),
            'order_number' => $ro['order_number'] ?? '',
            'customer_name' => $ro['customer_name'] ?? 'Guest Buyer',
            'customer_email' => $ro['customer_email'] ?? '',
            'customer_phone' => $ro['customer_phone'] ?? '',
            'shipping_address' => $ro['shipping_address'] ?? '',
            'total_amount' => $ro['total_amount'] ?? ($ro['grand_total'] ?? 0),
            'status' => $ro['status'] ?? ($ro['order_status'] ?? 'confirmed'),
            'payment_method' => $ro['payment_method'] ?? 'COD',
            'payment_status' => $ro['payment_status'] ?? 'cod',
            'created_at' => $ro['created_at'] ?? date('Y-m-d H:i:s'),
            'invoice_pdf' => $ro['invoice_pdf'] ?? ('assets/uploads/invoices/invoice_' . ($ro['order_number'] ?? '') . '.pdf')
        ];
    }
}

// Compute Metrics & Status Breakdown
$totalOrders = count($orders);
$totalRevenue = 0;
$statusCounts = [
    'all' => $totalOrders,
    'confirmed' => 0,
    'pending' => 0,
    'delivered' => 0,
    'cancelled' => 0
];
$activeCount = 0;
$completedCount = 0;

foreach ($orders as $o) {
    $totalRevenue += (float)($o['total_amount'] ?? 0);
    $st = strtolower(trim($o['status'] ?? 'confirmed'));
    if (!isset($statusCounts[$st])) {
        $statusCounts[$st] = 0;
    }
    $statusCounts[$st]++;

    if (in_array($st, ['confirmed', 'pending', 'processing'])) {
        $activeCount++;
    } elseif (in_array($st, ['completed', 'delivered'])) {
        $completedCount++;
    }
}

$flashes = get_flashes();

// Smart Customer Grouping: Unify customers who placed multiple orders
$groupedOrders = [];
foreach ($orders as $o) {
    $email = strtolower(trim($o['customer_email'] ?? ''));
    $name = trim($o['customer_name'] ?? '');
    $custKey = !empty($email) ? $email : strtolower($name);
    if (empty($custKey)) {
        $custKey = 'guest_' . $o['id'];
    }

    if (!isset($groupedOrders[$custKey])) {
        $groupedOrders[$custKey] = [
            'key' => $custKey,
            'name' => !empty($name) ? $name : 'Guest Customer',
            'email' => $o['customer_email'] ?? '',
            'phone' => $o['customer_phone'] ?? '',
            'total_spent' => 0.0,
            'orders' => []
        ];
    }

    // Pick a cleaner title-case display name if available
    if (!empty($name) && ($groupedOrders[$custKey]['name'] === 'Guest Customer' || strlen($name) > strlen($groupedOrders[$custKey]['name']))) {
        $groupedOrders[$custKey]['name'] = $name;
    }
    if (empty($groupedOrders[$custKey]['phone']) && !empty($o['customer_phone'])) {
        $groupedOrders[$custKey]['phone'] = $o['customer_phone'];
    }

    $groupedOrders[$custKey]['total_spent'] += (float)($o['total_amount'] ?? 0);
    $groupedOrders[$custKey]['orders'][] = $o;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Customer Orders — Thread &amp; Tale Admin</title>
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,600&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
    <style>
        /* Haute Couture Luxury Orders Design System */
        .orders-page-wrap {
            width: 100%;
            max-width: 100%;
        }

        /* 1. Summary Metrics Cards */
        .orders-metrics-grid {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 1.25rem;
            margin-bottom: 1.75rem;
        }
        .order-metric-card {
            background: var(--card-bg, #FFFFFF);
            border: 1px solid var(--card-border, #E8DFD1);
            border-radius: 20px;
            padding: 1.25rem 1.4rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 4px 20px rgba(45, 30, 18, 0.04);
            transition: all 0.25s ease;
        }
        .order-metric-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 26px rgba(182, 134, 32, 0.12);
            border-color: #C5A059;
        }
        .metric-content .metric-label {
            font-size: 0.76rem;
            font-weight: 700;
            color: #8C8074;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            margin-bottom: 4px;
        }
        .metric-content .metric-number {
            font-size: 1.65rem;
            font-weight: 800;
            color: #1A120B;
            font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
            font-variant-numeric: tabular-nums;
            line-height: 1.2;
        }
        .metric-icon-box {
            width: 48px;
            height: 48px;
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            flex-shrink: 0;
        }
        .icon-gold { background: rgba(197, 160, 89, 0.15); color: #C5A059; border: 1px solid rgba(197, 160, 89, 0.3); }
        .icon-emerald { background: rgba(16, 185, 129, 0.12); color: #059669; border: 1px solid rgba(16, 185, 129, 0.25); }
        .icon-amber { background: rgba(245, 158, 11, 0.12); color: #D97706; border: 1px solid rgba(245, 158, 11, 0.25); }
        .icon-blue { background: rgba(59, 130, 246, 0.12); color: #2563EB; border: 1px solid rgba(59, 130, 246, 0.25); }

        /* 2. Controls & Search Bar */
        .order-filter-card {
            background: var(--card-bg, #FFFFFF);
            border: 1px solid var(--card-border, #E8DFD1);
            border-radius: 20px;
            padding: 1rem 1.35rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
            box-shadow: 0 4px 18px rgba(45, 30, 18, 0.03);
        }
        .order-search-wrap {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #FAF8F5;
            border: 1.5px solid #E8DFD1;
            border-radius: 12px;
            padding: 8px 14px;
            flex: 1 1 260px;
            max-width: 380px;
            transition: all 0.2s ease;
        }
        .order-search-wrap:focus-within {
            border-color: #C5A059;
            background: #FFFFFF;
            box-shadow: 0 0 0 3px rgba(197, 160, 89, 0.15);
        }
        .order-search-wrap input {
            border: none;
            background: transparent;
            outline: none;
            width: 100%;
            font-size: 0.88rem;
            color: #1A120B;
            font-family: inherit;
        }
        .controls-right-group {
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
            flex-shrink: 0;
        }
        .status-pills-row {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-wrap: wrap;
        }
        .status-pill-btn {
            padding: 6px 14px;
            border-radius: 50px;
            border: 1.5px solid #E8DFD1;
            background: #FAF8F5;
            font-size: 0.8rem;
            font-weight: 700;
            color: #796856;
            cursor: pointer;
            transition: all 0.2s ease;
            white-space: nowrap;
        }
        .status-pill-btn:hover {
            border-color: #C5A059;
            color: #1A120B;
        }
        .status-pill-btn.active {
            background: #1A120B;
            border-color: #1A120B;
            color: #FFFFFF;
            box-shadow: 0 2px 8px rgba(0,0,0,0.15);
        }
        .view-switcher-box {
            display: inline-flex;
            background: #FAF8F5;
            border: 1.5px solid #E8DFD1;
            border-radius: 12px;
            padding: 3px;
            gap: 3px;
            flex-shrink: 0;
            white-space: nowrap;
        }
        .view-switch-btn {
            border: none;
            background: transparent;
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 0.8rem;
            font-weight: 700;
            color: #796856;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
            white-space: nowrap;
        }
        .view-switch-btn.active {
            background: #FFFFFF;
            color: #1A120B;
            box-shadow: 0 2px 8px rgba(0,0,0,0.06);
            border: 1px solid rgba(197, 160, 89, 0.4);
        }

        /* 3. Bulk Selection Drop Banner */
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

        /* 4. Luxury Table Container */
        .orders-table-card {
            background: var(--card-bg, #FFFFFF);
            border-radius: 22px;
            border: 1px solid var(--card-border, #E8DFD1);
            box-shadow: 0 8px 30px rgba(45, 30, 18, 0.04);
            overflow: hidden;
            margin-bottom: 2rem;
        }
        .orders-scroll-container {
            width: 100%;
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .orders-scroll-container::-webkit-scrollbar {
            height: 7px;
        }
        .orders-scroll-container::-webkit-scrollbar-track {
            background: #FAF8F5;
        }
        .orders-scroll-container::-webkit-scrollbar-thumb {
            background: #C5A059;
            border-radius: 10px;
        }

        /* Strict Table Formatting - Zero Overflow & Perfect Fitting */
        .luxury-orders-table {
            width: 100%;
            min-width: 900px;
            table-layout: auto;
            border-collapse: separate;
            border-spacing: 0;
            text-align: left;
        }
        .luxury-orders-table th {
            padding: 0.75rem 0.65rem;
            font-size: 0.72rem;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #8C8074;
            background: #FAF8F5;
            border-bottom: 1px solid var(--card-border, #E8DFD1);
            font-weight: 700;
            white-space: nowrap;
        }
        .luxury-orders-table td {
            padding: 0.75rem 0.65rem;
            font-size: 0.84rem;
            border-bottom: 1px solid rgba(230, 218, 202, 0.45);
            vertical-align: middle;
            white-space: nowrap;
        }
        .luxury-orders-table tr:last-child td {
            border-bottom: none;
        }
        .luxury-orders-table tbody tr:hover td {
            background: rgba(250, 245, 238, 0.6);
        }

        /* Customer Group Master Header Styling */
        .customer-group-header-row td {
            background: linear-gradient(90deg, #FBF8F3 0%, #FFFFFF 100%) !important;
            border-top: 1.5px solid #DFC79E !important;
            border-bottom: 1px solid #E8DFD1 !important;
            padding: 0.65rem 0.9rem !important;
        }
        .cust-group-banner-inner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 10px;
        }
        .cust-group-left {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .table-cust-avatar.cust-avatar-gold {
            width: 32px;
            height: 32px;
            font-size: 0.82rem;
            background: linear-gradient(135deg, #FBF4E4 0%, #EBD5A7 100%);
            border: 1.5px solid #DFC79E;
            color: #8C6A29;
            box-shadow: 0 2px 6px rgba(197, 160, 89, 0.2);
        }
        .cust-group-name-row {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .cust-name-title {
            font-weight: 800;
            font-size: 0.92rem;
            color: #1A120B;
            font-family: 'Playfair Display', Georgia, serif;
        }
        .cust-count-badge {
            background: #F4EFE6;
            color: #8C6A29;
            border: 1px solid #DFC79E;
            padding: 2px 8px;
            border-radius: 12px;
            font-size: 0.72rem;
            font-weight: 700;
            display: inline-flex;
            align-items: center;
            gap: 4px;
        }
        .cust-email-sub {
            font-size: 0.75rem;
            color: #796856;
            margin-top: 2px;
        }
        .cust-dot-sep {
            margin: 0 5px;
            color: #C5A059;
        }
        .cust-total-badge {
            font-size: 0.78rem;
            color: #796856;
            background: rgba(255, 255, 255, 0.85);
            border: 1px solid #E8DFD1;
            padding: 3px 10px;
            border-radius: 20px;
        }
        .cust-total-val {
            color: #1A120B;
            font-size: 0.88rem;
            margin-left: 4px;
            font-variant-numeric: tabular-nums;
        }

        /* Order child row styling */
        .order-child-row td {
            background: rgba(255, 255, 255, 0.95);
        }
        .order-child-row:hover td {
            background: #FAF6F0 !important;
        }
        .order-num-flex {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .order-branch-arrow {
            color: #C5A059;
            font-weight: 700;
            font-size: 0.95rem;
            line-height: 1;
        }
        .order-num-text {
            color: #1A120B;
            font-size: 0.86rem;
            letter-spacing: 0.2px;
        }
        .cust-common-cell {
            display: flex;
            flex-direction: column;
        }
        .cust-common-name {
            font-weight: 600;
            font-size: 0.84rem;
            color: #1A120B;
        }
        .cust-order-seq {
            font-size: 0.7rem;
            color: #8C6A29;
            font-weight: 600;
        }
        .order-phone-link {
            color: #B68620;
            font-weight: 600;
            text-decoration: none;
            font-size: 0.82rem;
        }
        .order-phone-link i {
            font-size: 0.7rem;
            margin-right: 4px;
        }
        .order-empty-dash {
            color: #9E9083;
        }
        .order-amount-text {
            font-size: 0.9rem;
            color: #1A120B;
            font-variant-numeric: tabular-nums;
        }
        .order-date-text {
            font-weight: 600;
            color: #1A120B;
            font-size: 0.8rem;
        }
        .order-time-text {
            font-size: 0.72rem;
            color: #8C8074;
        }

        /* Checkbox Styling */
        .order-custom-checkbox {
            width: 18px;
            height: 18px;
            accent-color: #B68620;
            cursor: pointer;
            margin: 0;
            vertical-align: middle;
        }

        /* Copy Button */
        .order-copy-pill {
            background: #FAF8F5;
            border: 1px solid #E8DFD1;
            border-radius: 6px;
            padding: 3px 6px;
            font-size: 0.72rem;
            color: #8C8074;
            cursor: pointer;
            transition: all 0.2s;
        }
        .order-copy-pill:hover {
            color: #1A120B;
            border-color: #C5A059;
            background: #FFFFFF;
        }

        /* Customer Cell Avatar */
        .table-cust-avatar {
            width: 36px;
            height: 36px;
            border-radius: 50%;
            background: linear-gradient(135deg, #FAF5EE 0%, #E8DFD1 100%);
            border: 1.5px solid #C59B27;
            color: #1A120B;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 0.85rem;
            flex-shrink: 0;
        }

        /* Badges */
        .badge-status {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 50px;
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: capitalize;
            white-space: nowrap;
        }
        .badge-confirmed {
            background: rgba(197, 160, 89, 0.15);
            color: #8C6A29;
            border: 1px solid rgba(197, 160, 89, 0.35);
        }
        .badge-pending {
            background: rgba(245, 158, 11, 0.12);
            color: #D97706;
            border: 1px solid rgba(245, 158, 11, 0.3);
        }
        .badge-completed, .badge-delivered {
            background: rgba(16, 185, 129, 0.12);
            color: #059669;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }
        .badge-processing {
            background: rgba(59, 130, 246, 0.12);
            color: #2563EB;
            border: 1px solid rgba(59, 130, 246, 0.3);
        }
        .badge-cancelled {
            background: rgba(220, 38, 38, 0.1);
            color: #DC2626;
            border: 1px solid rgba(220, 38, 38, 0.25);
        }

        .badge-payment {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 9px;
            border-radius: 8px;
            font-size: 0.78rem;
            font-weight: 700;
            white-space: nowrap;
        }
        .payment-cod {
            background: rgba(139, 92, 246, 0.1);
            color: #7C3AED;
            border: 1px solid rgba(139, 92, 246, 0.25);
        }
        .payment-paid {
            background: #ECFDF5;
            color: #065F46;
            border: 1px solid #A7F3D0;
        }
        .payment-pending {
            background: #FEF3C7;
            color: #92400E;
            border: 1px solid #FDE68A;
        }

        /* Action Buttons */
        .btn-pdf-pill {
            background: rgba(220, 38, 38, 0.08);
            color: #DC2626;
            border: 1px solid rgba(220, 38, 38, 0.25);
            border-radius: 8px;
            padding: 6px 12px;
            font-size: 0.8rem;
            font-weight: 700;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
            white-space: nowrap;
        }
        .btn-pdf-pill:hover {
            background: #DC2626;
            color: #FFFFFF;
        }

        .btn-drop-action {
            background: #FAF8F5;
            border: 1px solid #E8DFD1;
            border-radius: 8px;
            padding: 6px 12px;
            font-size: 0.8rem;
            font-weight: 700;
            cursor: pointer;
            color: #796856;
            display: inline-flex;
            align-items: center;
            gap: 5px;
            transition: all 0.2s;
            white-space: nowrap;
        }
        .btn-drop-action:hover {
            background: rgba(220, 38, 38, 0.08);
            border-color: rgba(220, 38, 38, 0.3);
            color: #DC2626;
        }

        /* Cards View Customer Grouping Styles */
        .order-group-card {
            background: #FFFFFF;
            border: 1.5px solid #DFC79E;
            box-shadow: 0 6px 24px rgba(197, 160, 89, 0.08);
        }
        .card-group-top {
            padding-bottom: 1rem;
            border-bottom: 1.5px solid #E8DFD1;
            margin-bottom: 1rem;
        }
        .card-group-total-banner {
            margin-top: 0.75rem;
            background: #FBF8F3;
            border: 1px solid #E8DFD1;
            border-radius: 12px;
            padding: 8px 14px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 0.85rem;
            color: #796856;
        }
        .card-nested-orders-wrap {
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
        }
        .nested-order-row-item {
            background: #FAF8F5;
            border: 1px solid rgba(230, 218, 202, 0.85);
            border-radius: 14px;
            padding: 1rem;
            transition: all 0.2s;
        }
        .nested-order-row-item:hover {
            background: #FFFFFF;
            border-color: #C5A059;
            box-shadow: 0 4px 14px rgba(45, 30, 18, 0.04);
        }
        .nested-ord-top-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.65rem;
        }
        .nested-ord-meta-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.5rem;
            font-size: 0.82rem;
            padding: 0.5rem 0;
            border-top: 1px dashed rgba(230, 218, 202, 0.7);
            border-bottom: 1px dashed rgba(230, 218, 202, 0.7);
            margin-bottom: 0.65rem;
        }
        .meta-label {
            font-size: 0.7rem;
            color: #8C8074;
            text-transform: uppercase;
            font-weight: 700;
            display: block;
        }

        /* 5. Mobile Cards View */
        .orders-mobile-card-list {
            display: none;
            flex-direction: column;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        .order-single-card {
            background: var(--card-bg, #FFFFFF);
            border: 1.5px solid var(--card-border, #E8DFD1);
            border-radius: 20px;
            padding: 1.25rem;
            box-shadow: 0 4px 18px rgba(45, 30, 18, 0.03);
            transition: border-color 0.2s;
        }
        .order-single-card:hover {
            border-color: #C5A059;
        }
        .card-header-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding-bottom: 0.85rem;
            border-bottom: 1px solid rgba(230, 218, 202, 0.6);
            margin-bottom: 0.85rem;
        }
        .card-ord-box {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .card-ord-text {
            font-size: 0.95rem;
            font-weight: 800;
            color: #1A120B;
        }
        .card-cust-section {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 0.85rem;
        }
        .card-cust-info {
            flex: 1;
            min-width: 0;
        }
        .card-cust-name {
            font-weight: 700;
            font-size: 0.95rem;
            color: #1A120B;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
        }
        .card-cust-sub {
            font-size: 0.8rem;
            color: #796856;
            margin-top: 2px;
        }
        .card-cust-sub a {
            color: #B68620;
            font-weight: 600;
            text-decoration: none;
        }
        .card-stats-box {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.75rem;
            background: #FAF8F5;
            border-radius: 12px;
            padding: 0.85rem 1rem;
            margin-bottom: 0.85rem;
            border: 1px solid rgba(230, 218, 202, 0.6);
        }
        .card-stat-mini .mini-label {
            font-size: 0.72rem;
            font-weight: 700;
            color: #8C8074;
            text-transform: uppercase;
        }
        .card-stat-mini .mini-val {
            font-size: 0.95rem;
            font-weight: 800;
            color: #1A120B;
            margin-top: 2px;
        }
        .card-buttons-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
        }

        /* Empty State */
        .orders-empty-state {
            text-align: center;
            padding: 3.5rem 1.5rem;
            color: #796856;
        }
        .orders-empty-state i {
            font-size: 2.8rem;
            color: #C59B27;
            margin-bottom: 0.85rem;
            display: block;
        }

        /* Responsive Breakpoints */
        @media (max-width: 1100px) {
            .orders-metrics-grid {
                grid-template-columns: repeat(2, 1fr);
            }
        }
        @media (max-width: 768px) {
            .orders-metrics-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 0.75rem;
            }
            .order-metric-card {
                padding: 1rem;
            }
            .metric-content .metric-number {
                font-size: 1.35rem;
            }
            .order-search-wrap {
                max-width: 100%;
                width: 100%;
            }
            .controls-right-group {
                width: 100%;
                justify-content: space-between;
            }
        }
        @media (max-width: 560px) {
            .orders-metrics-grid {
                grid-template-columns: 1fr;
            }
        }

        /* Dark Theme Support */
        html[data-theme="dark"] .order-metric-card,
        html[data-theme="dark"] .order-filter-card,
        html[data-theme="dark"] .orders-table-card,
        html[data-theme="dark"] .order-single-card,
        body.dark-theme .order-metric-card,
        body.dark-theme .order-filter-card,
        body.dark-theme .orders-table-card,
        body.dark-theme .order-single-card {
            background: rgba(22, 15, 10, 0.94) !important;
            border-color: rgba(197, 160, 89, 0.3) !important;
        }
        html[data-theme="dark"] .luxury-orders-table th,
        body.dark-theme .luxury-orders-table th {
            background: #1A120B !important;
            color: #DFC79E !important;
            border-color: rgba(197, 160, 89, 0.35) !important;
        }
        html[data-theme="dark"] .luxury-orders-table td,
        body.dark-theme .luxury-orders-table td {
            color: #FBF7F0 !important;
            border-color: rgba(197, 160, 89, 0.18) !important;
        }
        html[data-theme="dark"] .luxury-orders-table tbody tr:hover td,
        body.dark-theme .luxury-orders-table tbody tr:hover td {
            background: rgba(197, 160, 89, 0.08) !important;
        }
        html[data-theme="dark"] .customer-group-header-row td,
        body.dark-theme .customer-group-header-row td {
            background: linear-gradient(90deg, #1F1710 0%, #160F0A 100%) !important;
            border-color: rgba(197, 160, 89, 0.4) !important;
        }
        html[data-theme="dark"] .cust-name-title,
        body.dark-theme .cust-name-title {
            color: #DFC79E !important;
        }
        html[data-theme="dark"] .cust-total-badge,
        body.dark-theme .cust-total-badge {
            background: #1A120B !important;
            border-color: rgba(197, 160, 89, 0.3) !important;
        }
        html[data-theme="dark"] .cust-total-val,
        body.dark-theme .cust-total-val {
            color: #FBF7F0 !important;
        }
        html[data-theme="dark"] .order-group-card,
        body.dark-theme .order-group-card {
            background: #160F0A !important;
            border-color: rgba(197, 160, 89, 0.4) !important;
        }
        html[data-theme="dark"] .nested-order-row-item,
        body.dark-theme .nested-order-row-item {
            background: #1F1710 !important;
            border-color: rgba(197, 160, 89, 0.25) !important;
        }
        html[data-theme="dark"] .card-group-total-banner,
        body.dark-theme .card-group-total-banner {
            background: #1A120B !important;
            border-color: rgba(197, 160, 89, 0.3) !important;
        }
        html[data-theme="dark"] .order-search-wrap,
        html[data-theme="dark"] .status-pill-btn,
        html[data-theme="dark"] .view-switcher-box,
        html[data-theme="dark"] .card-stats-box,
        body.dark-theme .order-search-wrap,
        body.dark-theme .status-pill-btn,
        body.dark-theme .view-switcher-box,
        body.dark-theme .card-stats-box {
            background: #1A120B !important;
            border-color: rgba(197, 160, 89, 0.3) !important;
        }
        html[data-theme="dark"] .metric-content .metric-number,
        html[data-theme="dark"] .card-ord-text,
        html[data-theme="dark"] .card-cust-name,
        body.dark-theme .metric-content .metric-number,
        body.dark-theme .card-ord-text,
        body.dark-theme .card-cust-name {
            color: #FBF7F0 !important;
        }
    </style>
</head>
<body>

<?php 
$currentPage = 'orders';
require_once __DIR__ . '/includes/sidebar.php'; 
?>

<div class="admin-main">
    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="admin-content">
        <div class="orders-page-wrap">
            <!-- Flash Messages -->
            <?php foreach ($flashes as $f): ?>
                <div style="padding: 14px 20px; border-radius: 12px; margin-bottom: 1.5rem; font-weight: 600; display: flex; align-items: center; gap: 10px; background: <?= $f['type'] === 'success' ? '#ECFDF5; color: #065F46; border: 1px solid #A7F3D0;' : '#FEF2F2; color: #991B1B; border: 1px solid #FECACA;' ?>">
                    <i class="fas <?= $f['type'] === 'success' ? 'fa-check-circle' : 'fa-exclamation-triangle' ?>"></i>
                    <?= e($f['message']) ?>
                </div>
            <?php endforeach; ?>

            <!-- Page Title Header -->
            <div class="dashboard-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
                <div>
                    <h1 class="dashboard-title">Customer Orders</h1>
                    <div class="dashboard-subtitle">Track orders, fulfillment status, and customer shipping details.</div>
                </div>
                
                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <a href="<?= base_url('admin/tracking.php') ?>" class="btn" style="background: linear-gradient(135deg, #F0DEC0 0%, #D6B77A 100%); color: #171513; border-radius: 12px; padding: 10px 18px; font-weight: 700; font-size: 0.88rem; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;">
                        <i class="fas fa-shipping-fast"></i> Manage Live Tracking
                    </a>
                    <!-- Bulk Drop Trigger Button -->
                    <button type="button" id="btnBulkDropTrigger" onclick="openBulkDropModal()" class="btn" style="display: none; background: #DC2626; color: #FFFFFF; border-radius: 12px; padding: 10px 18px; font-weight: 700; font-size: 0.88rem; box-shadow: 0 4px 14px rgba(220, 38, 38, 0.3);">
                        <i class="fas fa-trash-alt" style="margin-right: 6px;"></i> Drop Selected Orders (<span id="bulkSelectedCount">0</span>)
                    </button>
                </div>
            </div>

            <!-- 1. Executive Summary Metric Cards -->
            <div class="orders-metrics-grid">
                <div class="order-metric-card">
                    <div class="metric-content">
                        <div class="metric-label">Total Orders</div>
                        <div class="metric-number"><?= number_format($totalOrders) ?></div>
                    </div>
                    <div class="metric-icon-box icon-gold">
                        <i class="fas fa-box-open"></i>
                    </div>
                </div>

                <div class="order-metric-card">
                    <div class="metric-content">
                        <div class="metric-label">Gross Revenue</div>
                        <div class="metric-number" style="color: #059669;">₹<?= number_format($totalRevenue, 2) ?></div>
                    </div>
                    <div class="metric-icon-box icon-emerald">
                        <i class="fas fa-coins"></i>
                    </div>
                </div>

                <div class="order-metric-card">
                    <div class="metric-content">
                        <div class="metric-label">Active / Confirmed</div>
                        <div class="metric-number" style="color: #D97706;"><?= number_format($activeCount) ?></div>
                    </div>
                    <div class="metric-icon-box icon-amber">
                        <i class="fas fa-clock"></i>
                    </div>
                </div>

                <div class="order-metric-card">
                    <div class="metric-content">
                        <div class="metric-label">Completed / Delivered</div>
                        <div class="metric-number" style="color: #2563EB;"><?= number_format($completedCount) ?></div>
                    </div>
                    <div class="metric-icon-box icon-blue">
                        <i class="fas fa-check-double"></i>
                    </div>
                </div>
            </div>

            <!-- 2. Search, Status Filters & View Toggle Bar -->
            <div class="order-filter-card">
                <!-- Instant Search -->
                <div class="order-search-wrap">
                    <i class="fas fa-search" style="color: #A39281;"></i>
                    <input type="text" id="orderSearchInput" oninput="applyOrderFilters()" placeholder="Search order #, customer, phone, date..." autocomplete="off">
                    <button type="button" onclick="clearOrderSearch()" id="clearSearchBtn" style="display:none; background:none; border:none; color:#8C8074; cursor:pointer;" title="Clear search">
                        <i class="fas fa-times-circle"></i>
                    </button>

                <!-- Right Controls: Status Pills + View Toggle -->
                <div class="controls-right-group">
                    <div class="status-pills-row">
                        <button type="button" class="status-pill-btn active" onclick="setOrderStatusFilter('all', this)">
                            All (<?= $totalOrders ?>)
                        </button>
                        <?php if (!empty($statusCounts['confirmed'])): ?>
                            <button type="button" class="status-pill-btn" onclick="setOrderStatusFilter('confirmed', this)">
                                Confirmed (<?= $statusCounts['confirmed'] ?>)
                            </button>
                        <?php endif; ?>
                        <?php if (!empty($statusCounts['pending'])): ?>
                            <button type="button" class="status-pill-btn" onclick="setOrderStatusFilter('pending', this)">
                                Pending (<?= $statusCounts['pending'] ?>)
                            </button>
                        <?php endif; ?>
                        <?php if (!empty($completedCount)): ?>
                            <button type="button" class="status-pill-btn" onclick="setOrderStatusFilter('completed', this)">
                                Completed (<?= $completedCount ?>)
                            </button>
                        <?php endif; ?>
                    </div>

                    <!-- Layout Switcher -->
                    <div class="view-switcher-box" title="Switch layout display">
                        <button type="button" class="view-switch-btn active" id="btnViewTable" onclick="switchViewMode('table')">
                            <i class="fas fa-table"></i> Table
                        </button>
                        <button type="button" class="view-switch-btn" id="btnViewCards" onclick="switchViewMode('cards')">
                            <i class="fas fa-th-large"></i> Cards
                        </button>
                    </div>
                </div>
            </div>

            <!-- Bulk Selection Alert Banner -->
            <div id="bulkDropBanner" class="bulk-drop-bar">
                <div style="font-size: 0.9rem; font-weight: 700; color: #991B1B;">
                    <i class="fas fa-check-square" style="margin-right: 6px;"></i>
                    <span id="bulkBannerText">0 orders selected</span>
                </div>
                <button type="button" onclick="openBulkDropModal()" style="background: #DC2626; color: #FFFFFF; border: none; border-radius: 8px; padding: 7px 14px; font-size: 0.82rem; font-weight: 700; cursor: pointer; display: inline-flex; align-items: center; gap: 6px;">
                    <i class="fas fa-trash-alt"></i> Drop Orders
                </button>
            </div>

            <!-- 3. Desktop & Responsive Table View -->
            <div id="ordersTableView" class="orders-table-card">
                <div class="orders-scroll-container">
                    <table class="luxury-orders-table">
                        <thead>
                            <tr>
                                <th style="width: 36px; text-align: center;">
                                    <input type="checkbox" id="selectAllOrders" onchange="toggleSelectAllOrders(this)" class="order-custom-checkbox" title="Select all orders">
                                </th>
                                <th style="width: 155px;">Order #</th>
                                <th style="width: 145px;">Customer</th>
                                <th style="width: 110px;">Phone</th>
                                <th style="width: 95px;">Total Amount</th>
                                <th style="width: 95px; text-align: center;">Status</th>
                                <th style="width: 85px; text-align: center;">Payment</th>
                                <th style="width: 105px;">Date &amp; Time</th>
                                <th style="width: 65px; text-align: center;">Invoice</th>
                                <th style="width: 65px; text-align: center;">Action</th>
                            </tr>
                        </thead>
                        <tbody id="ordersTableBody">
                            <?php if (empty($orders)): ?>
                                <tr class="no-orders-row">
                                    <td colspan="10">
                                        <div class="orders-empty-state">
                                            <i class="fas fa-box-open"></i>
                                            <div style="font-size: 1.15rem; font-weight: 700; color: #1A120B; margin-bottom: 4px;">No customer orders found</div>
                                            <div>There are currently no customer orders placed in the database.</div>
                                        </div>
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($groupedOrders as $gKey => $group): 
                                    $commonCustomerName = $group['name'];
                                    $commonEmail = $group['email'];
                                    $customerOrders = $group['orders'];
                                    $orderCount = count($customerOrders);
                                    $initial = strtoupper(substr(trim($commonCustomerName ?: 'C'), 0, 1));
                                    $hasMultiple = ($orderCount > 1);
                                ?>
                                    <?php if ($hasMultiple): ?>
                                        <!-- Master Customer Header Row (Shown ONCE for multiple-order customers) -->
                                        <tr class="customer-group-header-row" data-customer-key="<?= e($gKey) ?>" data-customer="<?= strtolower(e($commonCustomerName)) ?> <?= strtolower(e($commonEmail)) ?>">
                                            <td colspan="10" class="cust-group-cell">
                                                <div class="cust-group-banner-inner">
                                                    <div class="cust-group-left">
                                                        <div class="table-cust-avatar cust-avatar-gold"><?= $initial ?></div>
                                                        <div class="cust-group-text">
                                                            <div class="cust-group-name-row">
                                                                <span class="cust-name-title"><?= e($commonCustomerName) ?></span>
                                                                <span class="cust-count-badge">
                                                                    <i class="fas fa-shopping-bag"></i> <?= $orderCount ?> Orders Combined
                                                                </span>
                                                            </div>
                                                            <div class="cust-email-sub">
                                                                <?= e($commonEmail) ?>
                                                                <?php if (!empty($group['phone'])): ?>
                                                                    <span class="cust-dot-sep">&bull;</span> <span><i class="fas fa-phone-alt" style="font-size: 0.68rem;"></i> <?= e($group['phone']) ?></span>
                                                                <?php endif; ?>
                                                            </div>
                                                        </div>
                                                    </div>
                                                    <div class="cust-group-right">
                                                        <div class="cust-total-badge">
                                                            <span class="cust-total-label">Combined Orders:</span>
                                                            <strong class="cust-total-val">₹<?= number_format($group['total_spent'], 2) ?></strong>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endif; ?>

                                    <?php foreach ($customerOrders as $idx => $o): 
                                        $invoiceUrl = base_url("api/v1/orders/invoice.php?order_num=" . urlencode($o['order_number']));
                                        $statusLower = strtolower($o['status'] ?? 'confirmed');
                                        $payStatusLower = strtolower($o['payment_status'] ?? 'cod');
                                        
                                        $badgeStatusClass = 'badge-confirmed';
                                        if ($statusLower === 'pending') $badgeStatusClass = 'badge-pending';
                                        elseif ($statusLower === 'processing') $badgeStatusClass = 'badge-processing';
                                        elseif ($statusLower === 'completed' || $statusLower === 'delivered') $badgeStatusClass = 'badge-completed';
                                        elseif ($statusLower === 'cancelled') $badgeStatusClass = 'badge-cancelled';

                                        $badgePayClass = 'payment-cod';
                                        $payLabel = 'COD';
                                        if ($payStatusLower === 'paid') {
                                            $badgePayClass = 'payment-paid';
                                            $payLabel = 'Paid';
                                        } elseif ($payStatusLower === 'pending') {
                                            $badgePayClass = 'payment-pending';
                                            $payLabel = 'Unpaid';
                                        } else {
                                            $payLabel = 'COD';
                                        }
                                        
                                        $createdTime = strtotime($o['created_at']);
                                        $dateFormatted = $createdTime ? date('M d, Y', $createdTime) : e($o['created_at']);
                                        $timeFormatted = $createdTime ? date('h:i A', $createdTime) : '';
                                    ?>
                                        <tr class="order-table-row <?= $hasMultiple ? 'order-child-row' : 'order-single-row' ?>" 
                                            data-group-key="<?= e($gKey) ?>"
                                            data-order-num="<?= strtolower(e($o['order_number'])) ?>" 
                                            data-customer="<?= strtolower(e($commonCustomerName)) ?> <?= strtolower(e($commonEmail)) ?>" 
                                            data-phone="<?= strtolower(e($o['customer_phone'])) ?>" 
                                            data-status="<?= $statusLower ?>"
                                            data-date="<?= strtolower(e($o['created_at'])) ?>">
                                            
                                            <!-- 1. Checkbox -->
                                            <td style="text-align: center;">
                                                <input type="checkbox" class="order-row-checkbox order-custom-checkbox" value="<?= $o['id'] ?>" onchange="updateSelectedCount()">
                                            </td>

                                            <!-- 2. Order # -->
                                            <td>
                                                <div class="order-num-flex">
                                                    <?php if ($hasMultiple): ?>
                                                        <span class="order-branch-arrow" title="Order #<?= $idx + 1 ?> of <?= $orderCount ?> for <?= e($commonCustomerName) ?>">↳</span>
                                                    <?php endif; ?>
                                                    <strong class="order-num-text">#<?= e($o['order_number']) ?></strong>
                                                    <button type="button" class="order-copy-pill" onclick="copyOrderNum('<?= e($o['order_number']) ?>', this)" title="Copy Order ID">
                                                        <i class="far fa-copy"></i>
                                                    </button>
                                                </div>
                                            </td>

                                            <!-- 3. Customer (Common Customer Name) -->
                                            <td>
                                                <?php if ($hasMultiple): ?>
                                                    <div class="cust-common-cell">
                                                        <span class="cust-common-name"><?= e($commonCustomerName) ?></span>
                                                        <span class="cust-order-seq">Order <?= $idx + 1 ?> of <?= $orderCount ?></span>
                                                    </div>
                                                <?php else: ?>
                                                    <div style="display: flex; align-items: center; gap: 8px;">
                                                        <div class="table-cust-avatar" style="width: 28px; height: 28px; font-size: 0.78rem;"><?= $initial ?></div>
                                                        <div style="overflow: hidden; max-width: 125px;">
                                                            <div style="font-weight: 700; color: #1A120B; font-size: 0.85rem; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;"><?= e($commonCustomerName) ?></div>
                                                            <?php if (!empty($commonEmail)): ?>
                                                                <div style="font-size: 0.73rem; color: #796856; text-overflow: ellipsis; overflow: hidden; white-space: nowrap;"><?= e($commonEmail) ?></div>
                                                            <?php endif; ?>
                                                        </div>
                                                    </div>
                                                <?php endif; ?>
                                            </td>

                                            <!-- 4. Phone -->
                                            <td>
                                                <?php if (!empty($o['customer_phone'])): ?>
                                                    <a href="tel:<?= e($o['customer_phone']) ?>" class="order-phone-link">
                                                        <i class="fas fa-phone-alt"></i><?= e($o['customer_phone']) ?>
                                                    </a>
                                                <?php else: ?>
                                                    <span class="order-empty-dash">—</span>
                                                <?php endif; ?>
                                            </td>

                                            <!-- 5. Total Amount -->
                                            <td>
                                                <strong class="order-amount-text">₹<?= number_format((float)$o['total_amount'], 2) ?></strong>
                                            </td>

                                            <!-- 6. Status -->
                                            <td style="text-align: center;">
                                                <span class="badge-status <?= $badgeStatusClass ?>">
                                                    <i class="fas <?= $statusLower === 'confirmed' ? 'fa-check' : ($statusLower === 'cancelled' ? 'fa-times' : 'fa-clock') ?>" style="font-size: 0.68rem;"></i>
                                                    <?= ucfirst($o['status']) ?>
                                                </span>
                                            </td>

                                            <!-- 7. Payment -->
                                            <td style="text-align: center;">
                                                <span class="badge-payment <?= $badgePayClass ?>" title="Payment Method: <?= $payStatusLower === 'paid' ? 'Paid Online' : 'Cash on Delivery' ?>">
                                                    <i class="fas <?= $badgePayClass === 'payment-cod' ? 'fa-hand-holding-usd' : 'fa-check-circle' ?>" style="font-size: 0.68rem;"></i>
                                                    <?= $payLabel ?>
                                                </span>
                                            </td>

                                            <!-- 8. Date & Time -->
                                            <td>
                                                <div class="order-date-text"><?= $dateFormatted ?></div>
                                                <div class="order-time-text"><?= $timeFormatted ?></div>
                                            </td>
                                            
                                            <!-- 9. Invoice PDF -->
                                            <td style="text-align: center;">
                                                <a href="<?= $invoiceUrl ?>" target="_blank" class="btn-pdf-pill" title="Open PDF Invoice">
                                                    <i class="fas fa-file-pdf"></i> PDF
                                                </a>
                                            </td>

                                            <!-- 10. Action Drop -->
                                            <td style="text-align: center;">
                                                <button type="button" onclick="openSingleDropModal('<?= $o['id'] ?>', '<?= e($o['order_number']) ?>')" class="btn-drop-action" title="Drop this order">
                                                    <i class="fas fa-trash-alt"></i> Drop
                                                </button>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- 4. Modern Mobile Cards View (Grouped by Customer & Zero Overflow) -->
            <div id="ordersCardsView" class="orders-mobile-card-list">
                <?php if (empty($orders)): ?>
                    <div class="order-single-card">
                        <div class="orders-empty-state">
                            <i class="fas fa-box-open"></i>
                            <div style="font-size: 1.15rem; font-weight: 700; color: #1A120B; margin-bottom: 4px;">No customer orders found</div>
                            <div>There are currently no customer orders placed in the database.</div>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($groupedOrders as $gKey => $group): 
                        $commonCustomerName = $group['name'];
                        $commonEmail = $group['email'];
                        $customerOrders = $group['orders'];
                        $orderCount = count($customerOrders);
                        $initial = strtoupper(substr(trim($commonCustomerName ?: 'C'), 0, 1));
                        $hasMultiple = ($orderCount > 1);
                    ?>
                        <?php if ($hasMultiple): ?>
                            <!-- Multi-Order Grouped Customer Card (One Common Customer Name) -->
                            <div class="order-single-card order-group-card" data-customer-key="<?= e($gKey) ?>">
                                <!-- Card Customer Master Header -->
                                <div class="card-group-top">
                                    <div class="card-cust-section" style="margin-bottom: 0;">
                                        <div class="table-cust-avatar cust-avatar-gold"><?= $initial ?></div>
                                        <div class="card-cust-info">
                                            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px;">
                                                <div class="card-cust-name" style="font-size: 1.05rem;"><?= e($commonCustomerName) ?></div>
                                                <span class="cust-count-badge" style="font-size: 0.76rem;">
                                                    <i class="fas fa-shopping-bag"></i> <?= $orderCount ?> Orders Combined
                                                </span>
                                            </div>
                                            <div class="card-cust-sub">
                                                <?= e($commonEmail) ?>
                                                <?php if (!empty($group['phone'])): ?>
                                                    <span class="cust-dot-sep">&bull;</span>
                                                    <a href="tel:<?= e($group['phone']) ?>"><i class="fas fa-phone-alt" style="font-size: 0.68rem;"></i> <?= e($group['phone']) ?></a>
                                                <?php endif; ?>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-group-total-banner">
                                        <span>Total Cumulative Orders:</span>
                                        <strong style="color: #1A120B; font-size: 1rem; font-variant-numeric: tabular-nums;">₹<?= number_format($group['total_spent'], 2) ?></strong>
                                    </div>
                                </div>

                                <!-- List of Distinct Orders for this Customer -->
                                <div class="card-nested-orders-wrap">
                                    <?php foreach ($customerOrders as $idx => $o): 
                                        $invoiceUrl = base_url("api/v1/orders/invoice.php?order_num=" . urlencode($o['order_number']));
                                        $statusLower = strtolower($o['status'] ?? 'confirmed');
                                        $payStatusLower = strtolower($o['payment_status'] ?? 'cod');
                                        
                                        $badgeStatusClass = 'badge-confirmed';
                                        if ($statusLower === 'pending') $badgeStatusClass = 'badge-pending';
                                        elseif ($statusLower === 'processing') $badgeStatusClass = 'badge-processing';
                                        elseif ($statusLower === 'completed' || $statusLower === 'delivered') $badgeStatusClass = 'badge-completed';
                                        elseif ($statusLower === 'cancelled') $badgeStatusClass = 'badge-cancelled';

                                        $badgePayClass = 'payment-cod';
                                        $payLabel = 'COD';
                                        if ($payStatusLower === 'paid') {
                                            $badgePayClass = 'payment-paid';
                                            $payLabel = 'Paid';
                                        } elseif ($payStatusLower === 'pending') {
                                            $badgePayClass = 'payment-pending';
                                            $payLabel = 'Unpaid';
                                        } else {
                                            $payLabel = 'COD';
                                        }
                                        
                                        $createdTime = strtotime($o['created_at']);
                                        $dateFormatted = $createdTime ? date('M d, Y', $createdTime) : e($o['created_at']);
                                        $timeFormatted = $createdTime ? date('h:i A', $createdTime) : '';
                                    ?>
                                        <div class="nested-order-row-item order-card-item"
                                             data-group-key="<?= e($gKey) ?>"
                                             data-order-num="<?= strtolower(e($o['order_number'])) ?>" 
                                             data-customer="<?= strtolower(e($commonCustomerName)) ?> <?= strtolower(e($commonEmail)) ?>" 
                                             data-phone="<?= strtolower(e($o['customer_phone'])) ?>" 
                                             data-status="<?= $statusLower ?>"
                                             data-date="<?= strtolower(e($o['created_at'])) ?>">
                                            
                                            <div class="nested-ord-top-bar">
                                                <div class="card-ord-box">
                                                    <input type="checkbox" class="order-row-checkbox order-custom-checkbox" value="<?= $o['id'] ?>" onchange="syncCardCheckbox(this)">
                                                    <span class="card-ord-text">#<?= e($o['order_number']) ?></span>
                                                    <button type="button" class="order-copy-pill" onclick="copyOrderNum('<?= e($o['order_number']) ?>', this)" title="Copy Order ID">
                                                        <i class="far fa-copy"></i>
                                                    </button>
                                                    <span style="font-size: 0.72rem; color: #8C6A29; font-weight: 700; margin-left: 2px;">(<?= $idx + 1 ?> of <?= $orderCount ?>)</span>
                                                </div>
                                                <span class="badge-status <?= $badgeStatusClass ?>">
                                                    <i class="fas <?= $statusLower === 'confirmed' ? 'fa-check' : 'fa-clock' ?>" style="font-size: 0.65rem;"></i>
                                                    <?= ucfirst($o['status']) ?>
                                                </span>
                                            </div>

                                            <div class="nested-ord-meta-grid">
                                                <div>
                                                    <span class="meta-label">Amount</span>
                                                    <strong style="color: #059669; font-size: 0.95rem; font-variant-numeric: tabular-nums;">₹<?= number_format((float)$o['total_amount'], 2) ?></strong>
                                                </div>
                                                <div>
                                                    <span class="meta-label">Payment Mode</span>
                                                    <span class="badge-payment <?= $badgePayClass ?>"><?= $payLabel ?></span>
                                                </div>
                                                <div style="grid-column: span 2;">
                                                    <span class="meta-label">Ordered On</span>
                                                    <span style="color: #796856; font-size: 0.8rem;"><i class="far fa-clock" style="margin-right: 4px;"></i><?= $dateFormatted ?> <?= $timeFormatted ?></span>
                                                </div>
                                            </div>

                                            <div class="card-buttons-bar" style="margin-top: 8px;">
                                                <a href="<?= $invoiceUrl ?>" target="_blank" class="btn-pdf-pill" style="flex: 1; justify-content: center; padding: 7px 12px; font-size: 0.8rem;">
                                                    <i class="fas fa-file-pdf"></i> View PDF Invoice
                                                </a>
                                                <button type="button" onclick="openSingleDropModal('<?= $o['id'] ?>', '<?= e($o['order_number']) ?>')" class="btn-drop-action" style="padding: 7px 12px; font-size: 0.8rem;">
                                                    <i class="fas fa-trash-alt"></i> Drop
                                                </button>
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                            </div>
                        <?php else: ?>
                            <!-- Single Order Customer Card -->
                            <?php 
                                $o = $customerOrders[0];
                                $invoiceUrl = base_url("api/v1/orders/invoice.php?order_num=" . urlencode($o['order_number']));
                                $statusLower = strtolower($o['status'] ?? 'confirmed');
                                $payStatusLower = strtolower($o['payment_status'] ?? 'cod');
                                
                                $badgeStatusClass = 'badge-confirmed';
                                if ($statusLower === 'pending') $badgeStatusClass = 'badge-pending';
                                elseif ($statusLower === 'processing') $badgeStatusClass = 'badge-processing';
                                elseif ($statusLower === 'completed' || $statusLower === 'delivered') $badgeStatusClass = 'badge-completed';
                                elseif ($statusLower === 'cancelled') $badgeStatusClass = 'badge-cancelled';

                                $badgePayClass = 'payment-cod';
                                $payLabel = 'COD';
                                if ($payStatusLower === 'paid') {
                                    $badgePayClass = 'payment-paid';
                                    $payLabel = 'Paid';
                                } elseif ($payStatusLower === 'pending') {
                                    $badgePayClass = 'payment-pending';
                                    $payLabel = 'Unpaid';
                                } else {
                                    $payLabel = 'COD';
                                }
                                $createdTime = strtotime($o['created_at']);
                                $dateFormatted = $createdTime ? date('M d, Y', $createdTime) : e($o['created_at']);
                                $timeFormatted = $createdTime ? date('h:i A', $createdTime) : '';
                            ?>
                            <div class="order-single-card order-card-item"
                                 data-order-num="<?= strtolower(e($o['order_number'])) ?>" 
                                 data-customer="<?= strtolower(e($commonCustomerName)) ?> <?= strtolower(e($commonEmail)) ?>" 
                                 data-phone="<?= strtolower(e($o['customer_phone'])) ?>" 
                                 data-status="<?= $statusLower ?>"
                                 data-date="<?= strtolower(e($o['created_at'])) ?>">
                                
                                <div class="card-header-bar">
                                    <div class="card-ord-box">
                                        <input type="checkbox" class="order-row-checkbox order-custom-checkbox" value="<?= $o['id'] ?>" onchange="syncCardCheckbox(this)">
                                        <span class="card-ord-text">#<?= e($o['order_number']) ?></span>
                                        <button type="button" class="order-copy-pill" onclick="copyOrderNum('<?= e($o['order_number']) ?>', this)" title="Copy Order ID">
                                            <i class="far fa-copy"></i>
                                        </button>
                                    </div>
                                    <span class="badge-status <?= $badgeStatusClass ?>">
                                        <i class="fas <?= $statusLower === 'confirmed' ? 'fa-check' : 'fa-clock' ?>" style="font-size: 0.7rem;"></i>
                                        <?= ucfirst($o['status']) ?>
                                    </span>
                                </div>

                                <div class="card-cust-section">
                                    <div class="table-cust-avatar"><?= $initial ?></div>
                                    <div class="card-cust-info">
                                        <div class="card-cust-name"><?= e($commonCustomerName) ?></div>
                                        <div class="card-cust-sub">
                                            <?php if (!empty($o['customer_phone'])): ?>
                                                <a href="tel:<?= e($o['customer_phone']) ?>">
                                                    <i class="fas fa-phone-alt"></i> <?= e($o['customer_phone']) ?>
                                                </a>
                                            <?php endif; ?>
                                            <?php if (!empty($commonEmail)): ?>
                                                <span>&bull; <?= e($commonEmail) ?></span>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="card-stats-box">
                                    <div class="card-stat-mini">
                                        <div class="mini-label">Total Amount</div>
                                        <div class="mini-val" style="color: #059669; font-variant-numeric: tabular-nums;">₹<?= number_format((float)$o['total_amount'], 2) ?></div>
                                    </div>
                                    <div class="card-stat-mini">
                                        <div class="mini-label">Payment Mode</div>
                                        <div class="mini-val">
                                            <span class="badge-payment <?= $badgePayClass ?>">
                                                <?= $payLabel ?>
                                            </span>
                                        </div>
                                    </div>
                                    <div class="card-stat-mini" style="grid-column: span 2;">
                                        <div class="mini-label">Order Timestamp</div>
                                        <div style="font-size: 0.82rem; color: #796856; margin-top: 2px;">
                                            <i class="far fa-clock" style="margin-right: 4px;"></i><?= $dateFormatted ?> <?= $timeFormatted ?>
                                        </div>
                                    </div>
                                </div>

                                <div class="card-buttons-bar">
                                    <a href="<?= $invoiceUrl ?>" target="_blank" class="btn-pdf-pill" style="flex: 1; justify-content: center; padding: 9px 14px;">
                                        <i class="fas fa-file-pdf"></i> View PDF Invoice
                                    </a>
                                    <button type="button" onclick="openSingleDropModal('<?= $o['id'] ?>', '<?= e($o['order_number']) ?>')" class="btn-drop-action" style="padding: 9px 14px; color: #DC2626; border-color: rgba(220, 38, 38, 0.3);">
                                        <i class="fas fa-trash-alt"></i> Drop
                                    </button>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

            <!-- Empty Search State -->
            <div id="filterEmptyState" class="orders-table-card" style="display: none; text-align: center; padding: 3.5rem 1.5rem;">
                <div class="orders-empty-state" style="padding: 0;">
                    <i class="fas fa-search"></i>
                    <div style="font-size: 1.15rem; font-weight: 700; color: #1A120B; margin-bottom: 6px;">No orders match your search criteria</div>
                    <div style="color: #796856; margin-bottom: 1.25rem;">Try refining your search keyword or clearing the active status filter.</div>
                    <button type="button" onclick="resetAllOrderFilters()" class="btn" style="background: linear-gradient(135deg, #B68620, #C59B27); color: #FFFFFF; border: none; border-radius: 10px; padding: 9px 18px; font-weight: 700; font-size: 0.88rem; cursor: pointer;">
                        Reset All Filters
                    </button>
                </div>
            </div>
        </div>
    </main>
</div>

<!-- Super Admin Security Drop Confirmation Modal -->
<div id="superAdminDropModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.7); backdrop-filter: blur(8px); z-index: 999999; align-items: center; justify-content: center; padding: 16px;">
    <div style="background: #FFFFFF; border: 2px solid #DC2626; border-radius: 20px; padding: 2rem; max-width: 480px; width: 100%; box-shadow: 0 25px 60px rgba(0,0,0,0.3); animation: scaleUp 0.3s ease; box-sizing: border-box;">
        <div style="display: flex; align-items: center; gap: 12px; margin-bottom: 1.25rem;">
            <div style="width: 46px; height: 46px; border-radius: 12px; background: rgba(220, 38, 38, 0.12); color: #DC2626; display: flex; align-items: center; justify-content: center; font-size: 1.4rem; flex-shrink: 0;">
                <i class="fas fa-shield-alt"></i>
            </div>
            <div>
                <h3 style="margin: 0; font-size: 1.25rem; color: #1A120B; font-weight: 800;">Authorize Order Drop</h3>
                <div style="font-size: 0.82rem; color: #796856;">High-Privilege Security Protection</div>
            </div>
        </div>

        <p style="color: #4A3B2C; font-size: 0.92rem; line-height: 1.5; margin-bottom: 1.25rem;">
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

            <div style="display: flex; gap: 10px; justify-content: flex-end; flex-wrap: wrap;">
                <button type="button" onclick="closeDropModal()" style="padding: 10px 18px; border-radius: 10px; background: #F4EFE6; border: 1px solid #E8DFD1; color: #1A120B; font-weight: 700; font-size: 0.88rem; cursor: pointer;">
                    Cancel
                </button>
                <button type="submit" style="padding: 10px 20px; border-radius: 10px; background: #DC2626; border: none; color: #FFFFFF; font-weight: 700; font-size: 0.88rem; cursor: pointer; box-shadow: 0 4px 14px rgba(220, 38, 38, 0.3);">
                    Confirm &amp; Drop
                </button>
            </div>
        </form>
    </div>
</div>

<script>
let currentStatusFilter = 'all';
let activeView = window.innerWidth <= 768 ? 'cards' : 'table';

// Initialize View Mode on Load
document.addEventListener('DOMContentLoaded', function() {
    const savedView = localStorage.getItem('tt_admin_orders_view');
    if (savedView === 'cards' || savedView === 'table') {
        activeView = savedView;
    }
    switchViewMode(activeView, false);
});

// Switch Between Table and Cards View
function switchViewMode(mode, save = true) {
    activeView = mode;
    if (save) {
        try { localStorage.setItem('tt_admin_orders_view', mode); } catch(e){}
    }

    const tableView = document.getElementById('ordersTableView');
    const cardsView = document.getElementById('ordersCardsView');
    const btnTable = document.getElementById('btnViewTable');
    const btnCards = document.getElementById('btnViewCards');

    if (mode === 'cards') {
        if (tableView) tableView.style.display = 'none';
        if (cardsView) cardsView.style.display = 'flex';
        if (btnCards) btnCards.classList.add('active');
        if (btnTable) btnTable.classList.remove('active');
    } else {
        if (tableView) tableView.style.display = 'block';
        if (cardsView) cardsView.style.display = 'none';
        if (btnTable) btnTable.classList.add('active');
        if (btnCards) btnCards.classList.remove('active');
    }
    applyOrderFilters();
}

// Order Status Filter Pill Trigger
function setOrderStatusFilter(status, btn) {
    currentStatusFilter = status;
    document.querySelectorAll('.status-pill-btn').forEach(p => p.classList.remove('active'));
    btn.classList.add('active');
    applyOrderFilters();
}

// Instant Live Search & Filter Logic
function applyOrderFilters() {
    const searchVal = (document.getElementById('orderSearchInput').value || '').trim().toLowerCase();
    const clearBtn = document.getElementById('clearSearchBtn');
    if (clearBtn) clearBtn.style.display = searchVal.length > 0 ? 'inline-block' : 'none';

    let visibleCount = 0;

    // Filter Table Rows
    const tableRows = document.querySelectorAll('.order-table-row');
    tableRows.forEach(row => {
        const oNum = row.getAttribute('data-order-num') || '';
        const cust = row.getAttribute('data-customer') || '';
        const phone = row.getAttribute('data-phone') || '';
        const date = row.getAttribute('data-date') || '';
        const status = row.getAttribute('data-status') || '';

        const matchSearch = !searchVal || oNum.includes(searchVal) || cust.includes(searchVal) || phone.includes(searchVal) || date.includes(searchVal);
        const matchStatus = currentStatusFilter === 'all' || status === currentStatusFilter;

        if (matchSearch && matchStatus) {
            row.style.display = '';
            visibleCount++;
        } else {
            row.style.display = 'none';
        }
    });

    // Update Customer Group Header Rows Visibility
    document.querySelectorAll('.customer-group-header-row').forEach(header => {
        const groupKey = header.getAttribute('data-customer-key');
        const childRows = document.querySelectorAll(`.order-table-row[data-group-key="${groupKey}"]`);
        const anyChildVisible = Array.from(childRows).some(r => r.style.display !== 'none');
        header.style.display = anyChildVisible ? '' : 'none';
    });

    // Filter Mobile Cards & Grouped Cards
    const singleCards = document.querySelectorAll('.orders-mobile-card-list > .order-card-item');
    singleCards.forEach(card => {
        const oNum = card.getAttribute('data-order-num') || '';
        const cust = card.getAttribute('data-customer') || '';
        const phone = card.getAttribute('data-phone') || '';
        const date = card.getAttribute('data-date') || '';
        const status = card.getAttribute('data-status') || '';

        const matchSearch = !searchVal || oNum.includes(searchVal) || cust.includes(searchVal) || phone.includes(searchVal) || date.includes(searchVal);
        const matchStatus = currentStatusFilter === 'all' || status === currentStatusFilter;

        card.style.display = (matchSearch && matchStatus) ? 'block' : 'none';
    });

    document.querySelectorAll('.order-group-card').forEach(gCard => {
        const nestedItems = gCard.querySelectorAll('.nested-order-row-item');
        let anyVisible = false;
        nestedItems.forEach(item => {
            const oNum = item.getAttribute('data-order-num') || '';
            const cust = item.getAttribute('data-customer') || '';
            const phone = item.getAttribute('data-phone') || '';
            const date = item.getAttribute('data-date') || '';
            const status = item.getAttribute('data-status') || '';

            const matchSearch = !searchVal || oNum.includes(searchVal) || cust.includes(searchVal) || phone.includes(searchVal) || date.includes(searchVal);
            const matchStatus = currentStatusFilter === 'all' || status === currentStatusFilter;

            if (matchSearch && matchStatus) {
                item.style.display = 'block';
                anyVisible = true;
            } else {
                item.style.display = 'none';
            }
        });
        gCard.style.display = anyVisible ? 'block' : 'none';
    });

    // Show/hide empty state
    const filterEmpty = document.getElementById('filterEmptyState');
    const hasOriginalOrders = tableRows.length > 0;
    if (filterEmpty) {
        if (hasOriginalOrders && visibleCount === 0) {
            filterEmpty.style.display = 'block';
            if (activeView === 'cards') {
                document.getElementById('ordersCardsView').style.display = 'none';
            } else {
                document.getElementById('ordersTableView').style.display = 'none';
            }
        } else {
            filterEmpty.style.display = 'none';
            if (activeView === 'cards') {
                document.getElementById('ordersCardsView').style.display = 'flex';
            } else {
                document.getElementById('ordersTableView').style.display = 'block';
            }
        }
    }
}

function clearOrderSearch() {
    const input = document.getElementById('orderSearchInput');
    if (input) {
        input.value = '';
        input.focus();
    }
    applyOrderFilters();
}

function resetAllOrderFilters() {
    const input = document.getElementById('orderSearchInput');
    if (input) input.value = '';
    currentStatusFilter = 'all';
    document.querySelectorAll('.status-pill-btn').forEach((p, idx) => {
        if (idx === 0) p.classList.add('active');
        else p.classList.remove('active');
    });
    applyOrderFilters();
}

// Copy Order # to Clipboard with Visual Tooltip
function copyOrderNum(text, btn) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(() => {
            const originalHtml = btn.innerHTML;
            btn.innerHTML = '<i class="fas fa-check" style="color:#059669;"></i>';
            setTimeout(() => { btn.innerHTML = originalHtml; }, 1500);
        });
    } else {
        const temp = document.createElement('input');
        temp.value = text;
        document.body.appendChild(temp);
        temp.select();
        document.execCommand('copy');
        document.body.removeChild(temp);
        const originalHtml = btn.innerHTML;
        btn.innerHTML = '<i class="fas fa-check" style="color:#059669;"></i>';
        setTimeout(() => { btn.innerHTML = originalHtml; }, 1500);
    }
}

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

// Synchronize Checkbox Between Table & Mobile Cards
function syncCardCheckbox(cb) {
    const val = cb.value;
    document.querySelectorAll(`.order-row-checkbox[value="${val}"]`).forEach(other => {
        other.checked = cb.checked;
    });
    updateSelectedCount();
}

// Update Multiple Selected Count & Banner
function updateSelectedCount() {
    const checkedBoxes = Array.from(document.querySelectorAll('.order-row-checkbox:checked'));
    const uniqueVals = Array.from(new Set(checkedBoxes.map(cb => cb.value)));
    const count = uniqueVals.length;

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
    const checkedBoxes = Array.from(document.querySelectorAll('.order-row-checkbox:checked'));
    const uniqueVals = Array.from(new Set(checkedBoxes.map(cb => cb.value)));

    if (uniqueVals.length === 0) {
        alert('Please select at least one order to drop.');
        return;
    }
    document.getElementById('modalOrderIdsInput').value = uniqueVals.join(',');
    document.getElementById('modalTargetLabel').textContent = uniqueVals.length + ' selected order(s)';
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
