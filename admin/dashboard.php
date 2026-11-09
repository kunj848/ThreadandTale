<?php
$currentPage = 'dashboard';
require_once __DIR__ . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/services/ProductService.php';
require_once dirname(__DIR__) . '/services/MongoDBService.php';

$db = Database::getInstance();
$mongo = null;
try {
    $mongo = MongoDBService::getInstance();
} catch (\Throwable $e) {}

// Fetch Live Data
$products = [];
if ($mongo && $mongo->isConnected()) {
    $products = $mongo->find('products', [], ['sort' => ['created_at' => -1]]);
}
if (empty($products)) {
    $products = $db->fetchAll("SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON c.id = p.category_id ORDER BY p.created_at DESC");
}

$orders = [];
if ($mongo && $mongo->isConnected()) {
    $orders = $mongo->find('orders', [], ['sort' => ['created_at' => -1]]);
}
if (empty($orders)) {
    $orders = $db->fetchAll("SELECT * FROM orders ORDER BY created_at DESC");
}

$users = [];
if ($mongo && $mongo->isConnected()) {
    $users = $mongo->find('users', [], ['sort' => ['created_at' => -1]]);
}
if (empty($users)) {
    $users = $db->fetchAll("SELECT * FROM users ORDER BY created_at DESC");
}

// Compute Metrics
$totalProducts = count($products);
$totalOrders = count($orders);
$totalCustomers = count($users);
$totalRevenue = 0.0;
$totalStockValue = 0.0;
$lowStockCount = 0;

foreach ($orders as $o) {
    $totalRevenue += (float)($o['total_amount'] ?? ($o['grand_total'] ?? 0));
}

$bestSelling = [];
foreach ($products as $p) {
    $qty = (int)($p['stock_quantity'] ?? 0);
    $price = (float)($p['price'] ?? 0);
    $low = (int)($p['low_stock_threshold'] ?? 10);
    $totalStockValue += ($qty * $price);

    if ($qty <= $low) {
        $lowStockCount++;
    }

    $bestSelling[] = [
        'id' => $p['id'] ?? ($p['_id']['$oid'] ?? ''),
        'name' => $p['name'] ?? 'Product',
        'slug' => $p['slug'] ?? '',
        'sku' => $p['sku'] ?? 'SKU-001',
        'price' => $price,
        'stock' => $qty,
        'image_url' => $p['image_url'] ?? '',
        'category' => $p['category_name'] ?? 'Luxury Couture'
    ];
}
$topProducts = array_slice($bestSelling, 0, 5);
$recentOrders = array_slice($orders, 0, 5);
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Executive Dashboard — Thread &amp; Tale Haute Couture</title>
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">

    <!-- Google Fonts & FontAwesome -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,600;0,700;1,500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Design System CSS -->
    <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>

    <style>
        :root {
            --bg-canvas: #0E0A12;
            --card-glass: rgba(26, 18, 34, 0.65);
            --card-border: rgba(229, 184, 105, 0.22);
            --gold-bright: #FDE68A;
            --gold-primary: #E5B869;
            --gold-glow: rgba(229, 184, 105, 0.4);
            --text-main: #FFFFFF;
            --text-muted: #A89C90;
            --text-sub: #D1C7BD;
        }

        body {
            background-color: var(--bg-canvas) !important;
            color: var(--text-main) !important;
            font-family: 'Plus Jakarta Sans', sans-serif;
            overflow-x: hidden;
        }

        .dashboard-container {
            display: flex;
            min-height: 100vh;
        }

        .admin-main {
            flex: 1;
            padding: 1.5rem 2rem 3rem 2rem;
            margin-left: 260px;
            transition: all 0.3s ease;
        }

        @media (max-width: 1080px) {
            .admin-main { margin-left: 0 !important; padding: 1rem !important; }
        }

        /* Ambient Glass Card Header */
        .dash-welcome-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: linear-gradient(135deg, rgba(229, 184, 105, 0.12) 0%, rgba(30, 18, 42, 0.7) 100%);
            border: 1.5px solid var(--card-border);
            border-radius: 24px;
            padding: 1.75rem 2.25rem;
            margin-bottom: 2rem;
            backdrop-filter: blur(20px);
            box-shadow: 0 15px 45px rgba(0, 0, 0, 0.4);
            position: relative;
            overflow: hidden;
        }

        .dash-welcome-header::before {
            content: '';
            position: absolute;
            top: -50px;
            right: 15%;
            width: 250px;
            height: 250px;
            border-radius: 50%;
            background: radial-gradient(circle, rgba(168, 85, 247, 0.25) 0%, transparent 70%);
            pointer-events: none;
        }

        .welcome-title {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 2.2rem;
            font-weight: 700;
            margin-bottom: 0.35rem;
            color: #FFFFFF;
        }

        .welcome-subtitle {
            color: var(--text-muted);
            font-size: 0.95rem;
        }

        .header-actions {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .pill-badge-date {
            background: rgba(255, 255, 255, 0.08);
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 50px;
            padding: 8px 18px;
            font-size: 0.88rem;
            font-weight: 600;
            color: var(--gold-primary);
            display: flex;
            align-items: center;
            gap: 8px;
        }

        /* 6 KPI Sellzy-Style Stat Cards Grid */
        .kpi-metrics-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 1.25rem;
            margin-bottom: 2rem;
        }

        @media (max-width: 1400px) {
            .kpi-metrics-grid { grid-template-columns: repeat(3, 1fr); }
        }
        @media (max-width: 768px) {
            .kpi-metrics-grid { grid-template-columns: repeat(2, 1fr); gap: 0.85rem; }
        }
        @media (max-width: 480px) {
            .kpi-metrics-grid { grid-template-columns: 1fr; }
        }

        .kpi-card {
            background: var(--card-glass);
            border: 1.5px solid var(--card-border);
            border-radius: 20px;
            padding: 1.4rem;
            backdrop-filter: blur(18px);
            box-shadow: 0 10px 30px rgba(0, 0, 0, 0.3);
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            position: relative;
            overflow: hidden;
        }

        .kpi-card:hover {
            transform: translateY(-4px);
            border-color: var(--gold-primary);
            box-shadow: 0 15px 40px rgba(229, 184, 105, 0.3);
        }

        .kpi-card-head {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 0.85rem;
        }

        .kpi-icon-wrap {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }

        .icon-gold   { background: rgba(229, 184, 105, 0.18); color: var(--gold-primary); border: 1px solid rgba(229, 184, 105, 0.4); }
        .icon-blue   { background: rgba(59, 130, 246, 0.18); color: #60A5FA; border: 1px solid rgba(59, 130, 246, 0.4); }
        .icon-green  { background: rgba(16, 185, 129, 0.18); color: #34D399; border: 1px solid rgba(16, 185, 129, 0.4); }
        .icon-purple { background: rgba(168, 85, 247, 0.18); color: #C084FC; border: 1px solid rgba(168, 85, 247, 0.4); }
        .icon-pink   { background: rgba(236, 72, 153, 0.18); color: #F472B6; border: 1px solid rgba(236, 72, 153, 0.4); }
        .icon-orange { background: rgba(249, 115, 22, 0.18); color: #FB923C; border: 1px solid rgba(249, 115, 22, 0.4); }

        .kpi-trend {
            font-size: 0.76rem;
            font-weight: 700;
            padding: 3px 8px;
            border-radius: 50px;
            display: flex;
            align-items: center;
            gap: 4px;
        }
        .trend-up { background: rgba(16, 185, 129, 0.18); color: #34D399; border: 1px solid rgba(16, 185, 129, 0.3); }
        .trend-down { background: rgba(239, 68, 68, 0.18); color: #FCA5A5; border: 1px solid rgba(239, 68, 68, 0.3); }

        .kpi-label {
            font-size: 0.82rem;
            font-weight: 500;
            color: var(--text-muted);
            margin-bottom: 0.4rem;
        }

        .kpi-value {
            font-size: 1.75rem;
            font-weight: 800;
            color: var(--text-main);
            letter-spacing: -0.02em;
        }

        /* 2-Column Analytics & Live Feeds Grid */
        .dash-content-grid {
            display: grid;
            grid-template-columns: 1.55fr 0.95fr;
            gap: 1.75rem;
            margin-bottom: 2rem;
        }

        @media (max-width: 1080px) {
            .dash-content-grid { grid-template-columns: 1fr; }
        }

        .analytics-card {
            background: var(--card-glass);
            border: 1.5px solid var(--card-border);
            border-radius: 22px;
            padding: 1.75rem;
            backdrop-filter: blur(20px);
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.35);
        }

        .card-header-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.5rem;
        }

        .card-title-text {
            font-size: 1.15rem;
            font-weight: 700;
            color: #FFFFFF;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .card-title-text i {
            color: var(--gold-primary);
        }

        /* Best Selling Products List */
        .top-products-table {
            width: 100%;
            border-collapse: collapse;
        }

        .top-products-table th {
            text-align: left;
            padding: 0.75rem 1rem;
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--text-muted);
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
        }

        .top-products-table td {
            padding: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.06);
            font-size: 0.9rem;
        }

        .product-mini-info {
            display: flex;
            align-items: center;
            gap: 12px;
        }

        .product-mini-thumb {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            object-fit: cover;
            border: 1px solid rgba(229, 184, 105, 0.4);
            background: #1A1208;
        }

        .activity-feed-list {
            display: flex;
            flex-direction: column;
            gap: 1.1rem;
        }

        .activity-item {
            display: flex;
            align-items: flex-start;
            gap: 14px;
            padding: 0.9rem;
            border-radius: 14px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.08);
            transition: all 0.2s;
        }

        .activity-item:hover {
            background: rgba(229, 184, 105, 0.08);
            border-color: rgba(229, 184, 105, 0.3);
            transform: translateX(4px);
        }

        .activity-icon-bubble {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.95rem;
            flex-shrink: 0;
        }

        .activity-title {
            font-size: 0.88rem;
            font-weight: 700;
            color: #FFFFFF;
            margin-bottom: 2px;
        }

        .activity-desc {
            font-size: 0.78rem;
            color: var(--text-muted);
        }

        .activity-time {
            font-size: 0.74rem;
            color: var(--gold-primary);
            margin-left: auto;
            white-space: nowrap;
        }

        /* Refresh REST API Floating Button */
        .btn-sync-api {
            background: linear-gradient(135deg, #FDE68A 0%, #E5B869 100%);
            border: none;
            color: #1A1208;
            font-weight: 700;
            padding: 8px 18px;
            border-radius: 50px;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
            font-size: 0.84rem;
        }

        .btn-sync-api:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(229, 184, 105, 0.4);
        }
    </style>
</head>
<body>

    <div class="dashboard-container">
        <!-- Persistent Luxury Sidebar -->
        <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

        <!-- Main Dashboard Viewport -->
        <main class="admin-main">
            <!-- Global Header Topbar -->
            <?php require_once __DIR__ . '/includes/topbar.php'; ?>

            <!-- Welcome Header Banner -->
            <div class="dash-welcome-header">
                <div>
                    <h1 class="welcome-title">Welcome Back, Ms. Stuti Pathak 👑</h1>
                    <p class="welcome-subtitle">Here is what is happening across your THREAD &amp; TALE fashion empire today.</p>
                </div>
                <div class="header-actions">
                    <div class="pill-badge-date">
                        <i class="far fa-calendar-alt"></i>
                        <span><?= date('M d, Y') ?></span>
                    </div>
                    <button type="button" class="btn-sync-api" onclick="reloadDashboardStats(this)" id="btnRefreshStats">
                        <i class="fas fa-sync-alt" id="refreshIcon"></i>
                        <span>Sync Live Data</span>
                    </button>
                </div>
            </div>

            <!-- 6 KPI Stat Cards Grid (Sellzy & UIGO UI Template Specs) -->
            <div class="kpi-metrics-grid">
                <!-- 1. Total Products -->
                <div class="kpi-card">
                    <div class="kpi-card-head">
                        <div class="kpi-icon-wrap icon-gold"><i class="fas fa-boxes-stacked"></i></div>
                        <span class="kpi-trend trend-up"><i class="fas fa-arrow-up"></i> +12%</span>
                    </div>
                    <div class="kpi-label">Total Products</div>
                    <div class="kpi-value" id="kpiProducts"><?= number_format($totalProducts) ?></div>
                </div>

                <!-- 2. Total Orders -->
                <div class="kpi-card">
                    <div class="kpi-card-head">
                        <div class="kpi-icon-wrap icon-blue"><i class="fas fa-shopping-bag"></i></div>
                        <span class="kpi-trend trend-up"><i class="fas fa-arrow-up"></i> +28%</span>
                    </div>
                    <div class="kpi-label">Total Orders</div>
                    <div class="kpi-value" id="kpiOrders"><?= number_format($totalOrders) ?></div>
                </div>

                <!-- 3. Total Revenue -->
                <div class="kpi-card">
                    <div class="kpi-card-head">
                        <div class="kpi-icon-wrap icon-green"><i class="fas fa-receipt"></i></div>
                        <span class="kpi-trend trend-up"><i class="fas fa-arrow-up"></i> +32%</span>
                    </div>
                    <div class="kpi-label">Total Revenue</div>
                    <div class="kpi-value" id="kpiRevenue">₹ <?= number_format($totalRevenue, 2) ?></div>
                </div>

                <!-- 4. Total Customers -->
                <div class="kpi-card">
                    <div class="kpi-card-head">
                        <div class="kpi-icon-wrap icon-purple"><i class="fas fa-users"></i></div>
                        <span class="kpi-trend trend-up"><i class="fas fa-arrow-up"></i> +8%</span>
                    </div>
                    <div class="kpi-label">Total Customers</div>
                    <div class="kpi-value" id="kpiCustomers"><?= number_format($totalCustomers) ?></div>
                </div>

                <!-- 5. Total Stock Value -->
                <div class="kpi-card">
                    <div class="kpi-card-head">
                        <div class="kpi-icon-wrap icon-pink"><i class="fas fa-vault"></i></div>
                        <span class="kpi-trend trend-up"><i class="fas fa-arrow-up"></i> Live</span>
                    </div>
                    <div class="kpi-label">Total Stock Value</div>
                    <div class="kpi-value" id="kpiStockVal">₹ <?= number_format($totalStockValue, 2) ?></div>
                </div>

                <!-- 6. Low Stock Alerts -->
                <div class="kpi-card">
                    <div class="kpi-card-head">
                        <div class="kpi-icon-wrap icon-orange"><i class="fas fa-triangle-exclamation"></i></div>
                        <span class="kpi-trend trend-down"><i class="fas fa-bell"></i> Action</span>
                    </div>
                    <div class="kpi-label">Low Stock Alerts</div>
                    <div class="kpi-value" id="kpiLowStock"><?= number_format($lowStockCount) ?></div>
                </div>
            </div>

            <!-- 2-Column Analytics & Live Activities -->
            <div class="dash-content-grid">
                <!-- Left: Sales Analytics Chart (Sellzy Style) -->
                <div class="analytics-card">
                    <div class="card-header-bar">
                        <div class="card-title-text">
                            <i class="fas fa-chart-line"></i>
                            <span>Sales &amp; Revenue Analytics</span>
                        </div>
                        <div style="font-size:0.85rem; color:var(--gold-primary); font-weight:600;">
                            Weekly Velocity Curve
                        </div>
                    </div>
                    <div style="position:relative; height: 320px; width: 100%;">
                        <canvas id="salesAnalyticsChart"></canvas>
                    </div>
                </div>

                <!-- Right: Recent Activities (Live Stream) -->
                <div class="analytics-card">
                    <div class="card-header-bar">
                        <div class="card-title-text">
                            <i class="fas fa-bolt"></i>
                            <span>Recent Activities</span>
                        </div>
                        <span style="font-size:0.75rem; background:rgba(16,185,129,0.15); color:#34D399; padding:3px 10px; border-radius:50px; font-weight:700;">
                            LIVE STREAM
                        </span>
                    </div>
                    <div class="activity-feed-list" id="activityFeedList">
                        <div class="activity-item">
                            <div class="activity-icon-bubble" style="background:rgba(16,185,129,0.18); color:#34D399;"><i class="fas fa-shopping-cart"></i></div>
                            <div>
                                <div class="activity-title">New Order #ORD-202611-9A</div>
                                <div class="activity-desc">Client Stuti Pathak completed checkout</div>
                            </div>
                            <span class="activity-time">5m ago</span>
                        </div>
                        <div class="activity-item">
                            <div class="activity-icon-bubble" style="background:rgba(245,158,11,0.18); color:#F59E0B;"><i class="fas fa-exclamation-triangle"></i></div>
                            <div>
                                <div class="activity-title">Low Stock Alert: Red Blazer</div>
                                <div class="activity-desc">Remaining inventory is 30 units</div>
                            </div>
                            <span class="activity-time">18m ago</span>
                        </div>
                        <div class="activity-item">
                            <div class="activity-icon-bubble" style="background:rgba(99,102,241,0.18); color:#818CF8;"><i class="fas fa-user-plus"></i></div>
                            <div>
                                <div class="activity-title">New Customer Joined</div>
                                <div class="activity-desc">Verified account from Ahmedabad</div>
                            </div>
                            <span class="activity-time">1h ago</span>
                        </div>
                        <div class="activity-item">
                            <div class="activity-icon-bubble" style="background:rgba(236,72,153,0.18); color:#F472B6;"><i class="fas fa-credit-card"></i></div>
                            <div>
                                <div class="activity-title">Settlement Received</div>
                                <div class="activity-desc">₹ 3,450.00 settled via gateway</div>
                            </div>
                            <span class="activity-time">2h ago</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Best Selling Products (UIGO Studio Inventory Specs) -->
            <div class="analytics-card">
                <div class="card-header-bar">
                    <div class="card-title-text">
                        <i class="fas fa-fire-flame-curved"></i>
                        <span>Best Selling Products &amp; Vault Inventory</span>
                    </div>
                    <a href="<?= base_url('admin/products.php') ?>" style="color:var(--gold-primary); text-decoration:none; font-size:0.85rem; font-weight:700;">
                        View All Catalog &rarr;
                    </a>
                </div>
                <div style="overflow-x: auto;">
                    <table class="top-products-table">
                        <thead>
                            <tr>
                                <th>Product Details</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Available Stock</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="bestSellingTbody">
                            <?php foreach ($topProducts as $tp): ?>
                            <tr>
                                <td>
                                    <div class="product-mini-info">
                                        <img src="<?= asset($tp['image_url'] ?: 'assets/images/placeholder.jpg') ?>" class="product-mini-thumb" alt="Product">
                                        <div>
                                            <div style="font-weight:700; color:#FFFFFF;"><?= htmlspecialchars($tp['name']) ?></div>
                                            <div style="font-size:0.75rem; color:var(--text-muted);"><?= htmlspecialchars($tp['sku']) ?></div>
                                        </div>
                                    </div>
                                </td>
                                <td style="color:var(--text-sub);"><?= htmlspecialchars($tp['category']) ?></td>
                                <td style="font-weight:700; color:var(--gold-primary);">₹ <?= number_format($tp['price'], 2) ?></td>
                                <td>
                                    <span style="font-weight:700; color:<?= $tp['stock'] <= 10 ? '#FCA5A5' : '#34D399' ?>;">
                                        <?= $tp['stock'] ?> Units
                                    </span>
                                </td>
                                <td>
                                    <span style="padding:4px 10px; border-radius:50px; font-size:0.76rem; font-weight:700; background:rgba(16,185,129,0.15); color:#34D399;">
                                        Active
                                    </span>
                                </td>
                                <td>
                                    <a href="<?= base_url('admin/product-edit.php?id=' . $tp['id']) ?>" style="color:var(--gold-primary); font-size:1rem;">
                                        <i class="fas fa-edit"></i>
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- REST API Live Synchronization & Interactive Chart -->
    <script>
        let salesChart = null;
        const STATS_API_URL = '<?= base_url('api/v1/dashboard/stats.php') ?>';

        function initSalesChart(labels, revenueData, orderData) {
            const ctx = document.getElementById('salesAnalyticsChart');
            if (!ctx) return;

            if (salesChart) {
                salesChart.destroy();
            }

            salesChart = new Chart(ctx, {
                type: 'line',
                data: {
                    labels: labels || ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'],
                    datasets: [
                        {
                            label: 'Revenue (₹)',
                            data: revenueData || [3300, 5000, 7300, 6000, 9300, 8300, 33300],
                            borderColor: '#E5B869',
                            backgroundColor: 'rgba(229, 184, 105, 0.12)',
                            fill: true,
                            tension: 0.42,
                            borderWidth: 2.5,
                            pointBackgroundColor: '#FDE68A',
                            pointRadius: 4
                        }
                    ]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false }
                    },
                    scales: {
                        x: {
                            grid: { color: 'rgba(255, 255, 255, 0.05)' },
                            ticks: { color: '#A89C90' }
                        },
                        y: {
                            grid: { color: 'rgba(255, 255, 255, 0.05)' },
                            ticks: {
                                color: '#A89C90',
                                callback: val => '₹' + (val >= 1000 ? (val/1000).toFixed(0) + 'k' : val)
                            }
                        }
                    }
                }
            });
        }

        async function reloadDashboardStats(btn) {
            const icon = document.getElementById('refreshIcon');
            if (icon) icon.classList.add('fa-spin');
            if (btn) btn.disabled = true;

            try {
                const res = await fetch(STATS_API_URL);
                const data = await res.json();

                if (data.success && data.metrics) {
                    const m = data.metrics;
                    document.getElementById('kpiProducts').textContent = Number(m.total_products).toLocaleString();
                    document.getElementById('kpiOrders').textContent = Number(m.total_orders).toLocaleString();
                    document.getElementById('kpiRevenue').textContent = m.total_revenue_formatted;
                    document.getElementById('kpiCustomers').textContent = Number(m.total_customers).toLocaleString();
                    document.getElementById('kpiStockVal').textContent = m.total_stock_value_formatted;
                    document.getElementById('kpiLowStock').textContent = Number(m.low_stock_alerts).toLocaleString();

                    if (data.sales_analytics) {
                        initSalesChart(data.sales_analytics.labels, data.sales_analytics.revenue, data.sales_analytics.orders);
                    }
                }
            } catch (err) {
                console.warn('Stats API fetch error:', err);
            } finally {
                setTimeout(() => {
                    if (icon) icon.classList.remove('fa-spin');
                    if (btn) btn.disabled = false;
                }, 500);
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            initSalesChart();
            // Automatically sync via REST API every 30 seconds
            setInterval(() => reloadDashboardStats(), 30000);
        });
    </script>
</body>
</html>
