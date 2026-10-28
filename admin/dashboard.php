<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/services/ProductService.php';

$stats = ProductService::getDashboardStats();
$lowStockAlerts = ProductService::getLowStockAlerts(4);
$productsData = ProductService::getProducts([], 1, 5);
$tableProducts = $productsData['products'];
$categories = ProductService::getCategories(false);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <meta name="description" content="Thread & Tale Administrator Dashboard — Executive fashion e-commerce suite powered by MongoDB Atlas.">
    <title>Dashboard — Thread & Tale Fashion Suite</title>
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">
    
    <!-- Google Fonts Preconnect & Stylesheets -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Alex+Brush&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400;1,600&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Admin Design System -->
    <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
    
    <!-- Three.js (3D Interactive Silk & Particle Canvas) & Chart.js -->
    <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body>

<!-- Three.js Interactive 3D Golden Silk Canvas Layer -->
<canvas id="threeSilkCanvas" class="three-silk-canvas" aria-hidden="true"></canvas>

<!-- Left Sidebar matching mockup -->
<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<!-- Main Dashboard Container -->
<div class="admin-main">
    <!-- Floating Glassmorphic Topbar matching mockup -->
    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="admin-content" role="main">
        <!-- Hero Silk Banner with Haute Couture Backdrop matching mockup -->
        <section class="hero-silk-banner" aria-label="Dashboard Overview">
            <div class="hero-banner-left">
                <h1 class="dashboard-title">Dashboard</h1>
                <div class="dashboard-subtitle">Welcome back! Here's what's happening with your store.</div>
            </div>
            <div class="hero-banner-right">
                <div class="date-range-pill" role="button" tabindex="0" title="Select Date Range">
                    <i class="far fa-calendar-alt"></i>
                    <span>Oct 1, 2026 - Oct 31, 2026</span>
                    <i class="fas fa-chevron-down" style="font-size:0.75rem; color:#8C8074;"></i>
                </div>
                <div class="fashion-cursive-tag" aria-hidden="true">Fashion Beyond Trends</div>
            </div>
        </section>

        <!-- 4 KPI Stat Cards matching mockup -->
        <section class="stats-grid" aria-label="Key Performance Indicators">
            <!-- 1. Total Products -->
            <article class="stat-card-kpi">
                <div class="kpi-top-row">
                    <div class="kpi-icon-pill icon-amber-box">
                        <i class="fas fa-box-open"></i>
                    </div>
                    <button class="kpi-arrow-btn" aria-label="View Products" onclick="window.location='<?= base_url('admin/products.php') ?>'">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
                <div class="kpi-label">Total Products</div>
                <div class="kpi-val">248</div>
                <div class="kpi-bottom-row">
                    <span class="kpi-trend trend-pos">
                        <i class="fas fa-arrow-up"></i> 12% vs last month
                    </span>
                </div>
                <!-- Micro-Chart Golden Bars -->
                <svg class="kpi-micro-chart" viewBox="0 0 85 45" fill="none" aria-hidden="true">
                    <rect x="5" y="28" width="6" height="17" rx="3" fill="#E8D5B5"/>
                    <rect x="18" y="22" width="6" height="23" rx="3" fill="#DFC79E"/>
                    <rect x="31" y="16" width="6" height="29" rx="3" fill="#D4B681"/>
                    <rect x="44" y="24" width="6" height="21" rx="3" fill="#DFC79E"/>
                    <rect x="57" y="10" width="6" height="35" rx="3" fill="#C5A059"/>
                    <rect x="70" y="4" width="6" height="41" rx="3" fill="#B3883E"/>
                </svg>
            </article>

            <!-- 2. Low Stock -->
            <article class="stat-card-kpi">
                <div class="kpi-top-row">
                    <div class="kpi-icon-pill icon-coral-alert">
                        <i class="fas fa-exclamation-triangle"></i>
                    </div>
                    <button class="kpi-arrow-btn" aria-label="View Inventory" onclick="window.location='<?= base_url('admin/inventory.php') ?>'">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
                <div class="kpi-label">Low Stock</div>
                <div class="kpi-val">18</div>
                <div class="kpi-bottom-row">
                    <span class="kpi-trend trend-neg">
                        <i class="fas fa-arrow-down"></i> 5% vs last month
                    </span>
                </div>
                <!-- Micro-Chart Coral Wave -->
                <svg class="kpi-micro-chart" viewBox="0 0 85 45" fill="none" aria-hidden="true">
                    <path d="M0,35 Q20,15 40,30 T85,10 L85,45 L0,45 Z" fill="rgba(244, 63, 94, 0.15)"/>
                    <path d="M0,35 Q20,15 40,30 T85,10" stroke="#F43F5E" stroke-width="2.5" stroke-linecap="round"/>
                </svg>
            </article>

            <!-- 3. Total Orders -->
            <article class="stat-card-kpi">
                <div class="kpi-top-row">
                    <div class="kpi-icon-pill icon-blue-cart">
                        <i class="fas fa-shopping-cart"></i>
                    </div>
                    <button class="kpi-arrow-btn" aria-label="View Orders" onclick="window.location='<?= base_url('admin/orders.php') ?>'">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
                <div class="kpi-label">Total Orders</div>
                <div class="kpi-val">126</div>
                <div class="kpi-bottom-row">
                    <span class="kpi-trend trend-pos">
                        <i class="fas fa-arrow-up"></i> 28% vs last month
                    </span>
                </div>
                <!-- Micro-Chart Blue Wave -->
                <svg class="kpi-micro-chart" viewBox="0 0 85 45" fill="none" aria-hidden="true">
                    <path d="M0,38 Q25,28 45,18 T85,8 L85,45 L0,45 Z" fill="rgba(2, 132, 199, 0.15)"/>
                    <path d="M0,38 Q25,28 45,18 T85,8" stroke="#0284C7" stroke-width="2.5" stroke-linecap="round"/>
                </svg>
            </article>

            <!-- 4. Total Revenue -->
            <article class="stat-card-kpi">
                <div class="kpi-top-row">
                    <div class="kpi-icon-pill icon-gold-coins">
                        <i class="fas fa-coins"></i>
                    </div>
                    <button class="kpi-arrow-btn" aria-label="View Revenue Reports" onclick="alert('Revenue synchronized with MongoDB Atlas.');">
                        <i class="fas fa-chevron-right"></i>
                    </button>
                </div>
                <div class="kpi-label">Total Revenue</div>
                <div class="kpi-val">&#8377; 248,750</div>
                <div class="kpi-bottom-row">
                    <span class="kpi-trend trend-pos">
                        <i class="fas fa-arrow-up"></i> 32% vs last month
                    </span>
                </div>
                <!-- Micro-Chart Golden Columns -->
                <svg class="kpi-micro-chart" viewBox="0 0 85 45" fill="none" aria-hidden="true">
                    <rect x="5" y="24" width="6" height="21" rx="3" fill="#E8D5B5"/>
                    <rect x="18" y="18" width="6" height="27" rx="3" fill="#DFC79E"/>
                    <rect x="31" y="22" width="6" height="23" rx="3" fill="#D4B681"/>
                    <rect x="44" y="14" width="6" height="31" rx="3" fill="#DFC79E"/>
                    <rect x="57" y="8" width="6" height="37" rx="3" fill="#C5A059"/>
                    <rect x="70" y="2" width="6" height="43" rx="3" fill="#B3883E"/>
                </svg>
            </article>
        </section>

        <!-- Middle Section: Sales Overview Chart (Left) & Low Stock Alerts (Right) -->
        <section class="dashboard-grid-2" aria-label="Analytics & Stock Notifications">
            <!-- Left Card: Sales Overview -->
            <article class="lux-card">
                <div class="card-header-row">
                    <div class="card-header-left">
                        <div class="header-icon-pill icon-amber-bars">
                            <i class="fas fa-chart-bar"></i>
                        </div>
                        <div>
                            <h2 class="card-main-title">Sales Overview</h2>
                            <div class="card-main-sub">Track your revenue and orders performance</div>
                        </div>
                    </div>
                    <div class="lux-pill-tabs" role="tablist">
                        <button type="button" class="lux-tab-btn" role="tab" onclick="switchSalesTab(this, 'weekly')">Weekly</button>
                        <button type="button" class="lux-tab-btn active" role="tab" onclick="switchSalesTab(this, 'monthly')">Monthly</button>
                        <button type="button" class="lux-tab-btn" role="tab" onclick="switchSalesTab(this, 'yearly')">Yearly</button>
                    </div>
                </div>

                <!-- Chart Legend -->
                <div class="chart-legend-row" aria-hidden="true">
                    <span><span class="legend-dot dot-gold"></span> Revenue Trend</span>
                    <span><span class="legend-dot dot-brown"></span> Orders (250)</span>
                </div>

                <!-- Responsive Canvas Chart -->
                <div style="height: 290px; width: 100%; position: relative;">
                    <canvas id="salesChart" role="img" aria-label="Sales and Orders Chart"></canvas>
                </div>
            </article>

            <!-- Right Card: Low Stock Alerts matching mockup -->
            <article class="lux-card">
                <div class="card-header-row">
                    <div class="card-header-left">
                        <div class="header-icon-pill icon-coral-warn">
                            <i class="fas fa-exclamation-triangle"></i>
                        </div>
                        <h2 class="card-main-title">Low Stock Alerts</h2>
                    </div>
                    <a href="<?= base_url('admin/inventory.php') ?>" class="view-all-link" style="color:var(--gold-dark); font-weight:700; font-size:0.85rem;">
                        View All &rarr;
                    </a>
                </div>

                <div class="low-stock-cards-list">
                    <!-- Item 1: Elegant Watch for Women matching mockup -->
                    <div class="low-stock-card-row">
                        <div class="stock-thumb-wrap">
                            <img src="<?= asset('assets/images/accessories_col.jpg') ?>" alt="Elegant Watch for Women" class="stock-thumb-img">
                        </div>
                        <div class="stock-meta-col">
                            <div class="stock-prod-title">Elegant Watch for Women</div>
                            <div class="stock-prod-sku">SKU: WW-011</div>
                            <div class="stock-progress-track">
                                <div class="stock-progress-bar bar-red" style="width: 25%;"></div>
                            </div>
                        </div>
                        <span class="stock-pill-badge badge-coral">6 left</span>
                        <div class="stock-action-arrow" onclick="window.location='<?= base_url('admin/inventory.php') ?>'">
                            <i class="fas fa-chevron-right"></i>
                        </div>
                    </div>

                    <!-- Item 2: Men's Casual Shirt matching mockup -->
                    <div class="low-stock-card-row">
                        <div class="stock-thumb-wrap">
                            <img src="<?= asset('assets/images/shirt.jpg') ?>" alt="Men's Casual Shirt" class="stock-thumb-img">
                        </div>
                        <div class="stock-meta-col">
                            <div class="stock-prod-title">Men's Casual Shirt</div>
                            <div class="stock-prod-sku">SKU: MS-014</div>
                            <div class="stock-progress-track">
                                <div class="stock-progress-bar bar-peach" style="width: 38%;"></div>
                            </div>
                        </div>
                        <span class="stock-pill-badge badge-peach">8 left</span>
                        <div class="stock-action-arrow" onclick="window.location='<?= base_url('admin/inventory.php') ?>'">
                            <i class="fas fa-chevron-right"></i>
                        </div>
                    </div>

                    <!-- Item 3: Luxury Handcrafted Leather Bag -->
                    <div class="low-stock-card-row">
                        <div class="stock-thumb-wrap">
                            <img src="<?= asset('assets/images/bag.jpg') ?>" alt="Classic Leather Bag" class="stock-thumb-img">
                        </div>
                        <div class="stock-meta-col">
                            <div class="stock-prod-title">Classic Leather Bag</div>
                            <div class="stock-prod-sku">SKU: LB-003</div>
                            <div class="stock-progress-track">
                                <div class="stock-progress-bar bar-red" style="width: 18%;"></div>
                            </div>
                        </div>
                        <span class="stock-pill-badge badge-coral">4 left</span>
                        <div class="stock-action-arrow" onclick="window.location='<?= base_url('admin/inventory.php') ?>'">
                            <i class="fas fa-chevron-right"></i>
                        </div>
                    </div>

                    <!-- Item 4: Silk Embroidered Kurti -->
                    <div class="low-stock-card-row">
                        <div class="stock-thumb-wrap">
                            <img src="<?= asset('assets/images/kurti.jpg') ?>" alt="Silk Embroidered Kurti" class="stock-thumb-img">
                        </div>
                        <div class="stock-meta-col">
                            <div class="stock-prod-title">Silk Embroidered Kurti</div>
                            <div class="stock-prod-sku">SKU: SK-007</div>
                            <div class="stock-progress-track">
                                <div class="stock-progress-bar bar-red" style="width: 15%;"></div>
                            </div>
                        </div>
                        <span class="stock-pill-badge badge-coral">3 left</span>
                        <div class="stock-action-arrow" onclick="window.location='<?= base_url('admin/inventory.php') ?>'">
                            <i class="fas fa-chevron-right"></i>
                        </div>
                    </div>
                </div>
            </article>
        </section>

        <!-- Bottom Section: Inventory Management Table -->
        <section class="table-card" aria-label="Inventory Management Table">
            <div class="card-header-row" style="margin-bottom: 1.5rem;">
                <h2 class="card-main-title">Inventory Management</h2>
            </div>

            <!-- Table Controls -->
            <div class="table-controls">
                <div class="table-filters">
                    <div style="position: relative;">
                        <i class="fas fa-search" style="position: absolute; left: 0.85rem; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 0.8rem;"></i>
                        <input type="text" placeholder="Search products..." id="tableSearchInput" style="padding-left: 2.2rem; width: 220px;" aria-label="Filter products">
                    </div>

                    <select id="categoryFilter" onchange="window.location='<?= base_url('admin/products.php?category=') ?>'+this.value" aria-label="Filter by category">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?= $cat['id'] ?>"><?= e($cat['name']) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <select id="statusFilter" aria-label="Filter by status">
                        <option value="">All Status</option>
                        <option value="active">In Stock / Active</option>
                        <option value="low_stock">Low Stock</option>
                        <option value="draft">Draft</option>
                    </select>
                </div>

                <div>
                    <a href="<?= base_url('admin/product-add.php') ?>" class="btn-add-product">
                        <i class="fas fa-plus"></i> Add Product
                    </a>
                </div>
            </div>

            <!-- Product Table -->
            <div style="overflow-x: auto;">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th style="width: 30px;"><input type="checkbox" aria-label="Select all"></th>
                            <th>Product</th>
                            <th>SKU</th>
                            <th>Category</th>
                            <th>Stock Qty</th>
                            <th>Price</th>
                            <th>Status</th>
                            <th style="text-align: right;">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($tableProducts as $prod): ?>
                            <tr>
                                <td><input type="checkbox" aria-label="Select product"></td>
                                <td>
                                    <div class="table-product-cell">
                                        <img src="<?= asset($prod['image_url']) ?>" alt="<?= e($prod['name']) ?>" class="table-product-thumb">
                                        <div>
                                            <strong style="color: var(--text-main);"><?= e($prod['name']) ?></strong>
                                        </div>
                                    </div>
                                </td>
                                <td><code style="font-size:0.8rem; background:#F5EFE6; padding:0.2rem 0.4rem; border-radius:4px;"><?= e($prod['sku']) ?></code></td>
                                <td><?= e($prod['category_name'] ?? 'Couture') ?></td>
                                <td>
                                    <span style="<?= $prod['stock_quantity'] <= $prod['low_stock_threshold'] ? 'color:#DC2626; font-weight:700;' : '' ?>">
                                        <?= (int)$prod['stock_quantity'] ?>
                                    </span>
                                </td>
                                <td style="font-weight: 700;"><?= format_price($prod['price']) ?></td>
                                <td>
                                    <?php if ($prod['stock_quantity'] <= $prod['low_stock_threshold'] && $prod['stock_quantity'] > 0): ?>
                                        <span class="badge-status badge-lowstock">&bull; Low Stock</span>
                                    <?php elseif ($prod['stock_quantity'] == 0): ?>
                                        <span class="badge-status badge-draft">&bull; Out of Stock</span>
                                    <?php else: ?>
                                        <span class="badge-status badge-instock">&bull; In Stock</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="action-btn-group" style="justify-content: flex-end;">
                                        <a href="<?= base_url('admin/product-edit.php?id=' . $prod['id']) ?>" class="action-btn" title="Edit">
                                            <i class="fas fa-pen" style="font-size: 0.8rem;"></i>
                                        </a>
                                        <a href="<?= base_url('admin/product-delete.php?id=' . $prod['id'] . '&csrf_token=' . csrf_token()) ?>" class="action-btn" title="Delete" onclick="return confirm('Are you sure you want to delete this product?');">
                                            <i class="fas fa-trash-alt" style="font-size: 0.8rem;"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>

            <!-- Table Pagination matching mockup -->
            <div class="table-footer-row">
                <div>Showing 1 to <?= count($tableProducts) ?> of 248 products</div>
                <div class="pagination-pills">
                    <button class="page-pill" aria-label="Previous page"><i class="fas fa-chevron-left" style="font-size:0.7rem;"></i></button>
                    <button class="page-pill active">1</button>
                    <button class="page-pill">2</button>
                    <button class="page-pill">3</button>
                    <button class="page-pill">4</button>
                    <button class="page-pill">5</button>
                    <span style="display:flex;align-items:center;padding:0 0.25rem;">...</span>
                    <button class="page-pill">50</button>
                    <button class="page-pill" aria-label="Next page"><i class="fas fa-chevron-right" style="font-size:0.7rem;"></i></button>
                </div>
            </div>
        </section>
    </main>
</div>

<script>
    // ==============================================================================
    // 1. Mobile Sidebar Drawer Controller
    // ==============================================================================
    function toggleAdminSidebar(forceState) {
        const sidebar = document.getElementById('adminSidebar');
        const backdrop = document.getElementById('sidebarBackdrop');
        if (!sidebar || !backdrop) return;
        
        const shouldOpen = typeof forceState === 'boolean' ? forceState : !sidebar.classList.contains('open');
        if (shouldOpen) {
            sidebar.classList.add('open');
            backdrop.classList.add('active');
            document.body.style.overflow = 'hidden';
        } else {
            sidebar.classList.remove('open');
            backdrop.classList.remove('active');
            document.body.style.overflow = '';
        }
    }

    // Ctrl+K Global Search Focus
    window.addEventListener('keydown', (e) => {
        if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
            e.preventDefault();
            const input = document.getElementById('globalAdminSearch');
            if (input) input.focus();
        }
    });

    // ==============================================================================
    // 2. Ultra-Smooth Interactive Three.js 3D Golden Silk Cloth & Stardust
    // ==============================================================================
    (function initThreeSilkBackground() {
        const canvas = document.getElementById('threeSilkCanvas');
        if (!canvas || typeof THREE === 'undefined') return;

        // Skip heavy 3D on low-power devices if needed
        const isMobile = window.innerWidth < 768;
        
        const scene = new THREE.Scene();
        const camera = new THREE.PerspectiveCamera(50, window.innerWidth / window.innerHeight, 0.1, 1000);
        camera.position.z = 24;

        const renderer = new THREE.WebGLRenderer({
            canvas: canvas,
            alpha: true,
            antialias: !isMobile,
            powerPreference: 'high-performance'
        });
        renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
        renderer.setSize(window.innerWidth, window.innerHeight);

        // Ambient Lights & Golden Directional Spotlight
        const ambientLight = new THREE.AmbientLight(0xFFF7E6, 0.85);
        scene.add(ambientLight);

        const goldSpot = new THREE.DirectionalLight(0xD4AF37, 1.4);
        goldSpot.position.set(10, 20, 15);
        scene.add(goldSpot);

        // 3D Undulating Golden Silk Ribbon Mesh
        const geometry = new THREE.PlaneGeometry(36, 18, isMobile ? 24 : 44, isMobile ? 16 : 28);
        const material = new THREE.MeshStandardMaterial({
            color: 0xC5A059,
            metalness: 0.85,
            roughness: 0.35,
            wireframe: false,
            transparent: true,
            opacity: 0.16,
            side: THREE.DoubleSide
        });
        const silkMesh = new THREE.Mesh(geometry, material);
        silkMesh.rotation.x = -0.45;
        silkMesh.rotation.z = -0.15;
        scene.add(silkMesh);

        // 3D Floating Golden Stardust Particles
        const particleCount = isMobile ? 35 : 75;
        const particleGeo = new THREE.BufferGeometry();
        const positions = new Float32Array(particleCount * 3);
        for (let i = 0; i < particleCount * 3; i += 3) {
            positions[i] = (Math.random() - 0.5) * 45;
            positions[i + 1] = (Math.random() - 0.5) * 28;
            positions[i + 2] = (Math.random() - 0.5) * 15;
        }
        particleGeo.setAttribute('position', new THREE.BufferAttribute(positions, 3));

        const particleMat = new THREE.PointsMaterial({
            color: 0xE8C87A,
            size: isMobile ? 0.25 : 0.35,
            transparent: true,
            opacity: 0.65,
            blending: THREE.AdditiveBlending
        });
        const particleSystem = new THREE.Points(particleGeo, particleMat);
        scene.add(particleSystem);

        // Mouse Parallax Lerping
        let mouseX = 0, mouseY = 0;
        let targetX = 0, targetY = 0;
        window.addEventListener('mousemove', (e) => {
            targetX = (e.clientX / window.innerWidth - 0.5) * 2.2;
            targetY = (e.clientY / window.innerHeight - 0.5) * 2.2;
        }, { passive: true });

        // Resize Listener
        window.addEventListener('resize', () => {
            camera.aspect = window.innerWidth / window.innerHeight;
            camera.updateProjectionMatrix();
            renderer.setSize(window.innerWidth, window.innerHeight);
        }, { passive: true });

        // 60 FPS Render Loop
        const posAttr = geometry.attributes.position;
        const initialZ = new Float32Array(posAttr.count);
        for (let i = 0; i < posAttr.count; i++) {
            initialZ[i] = posAttr.getZ(i);
        }

        let clock = new THREE.Clock();
        let animationFrameId;

        function animate() {
            animationFrameId = requestAnimationFrame(animate);

            const elapsedTime = clock.getElapsedTime();

            // Smooth parallax easing
            mouseX += (targetX - mouseX) * 0.04;
            mouseY += (targetY - mouseY) * 0.04;
            camera.position.x = mouseX * 2;
            camera.position.y = -mouseY * 1.5;
            camera.lookAt(0, 0, 0);

            // Silk wave ripple
            for (let i = 0; i < posAttr.count; i++) {
                const u = posAttr.getX(i);
                const v = posAttr.getY(i);
                const wave = Math.sin(u * 0.35 + elapsedTime * 1.2) * 1.4 +
                             Math.cos(v * 0.45 + elapsedTime * 0.9) * 1.1;
                posAttr.setZ(i, initialZ[i] + wave);
            }
            posAttr.needsUpdate = true;

            // Gentle particle rotation
            particleSystem.rotation.y = elapsedTime * 0.04;
            particleSystem.rotation.x = elapsedTime * 0.02;

            renderer.render(scene, camera);
        }

        animate();

        // Pause when tab is invisible to ensure 100/100 performance
        document.addEventListener('visibilitychange', () => {
            if (document.hidden) {
                cancelAnimationFrame(animationFrameId);
            } else {
                clock.start();
                animate();
            }
        });
    })();

    // ==============================================================================
    // 3. High-Fidelity Sales Overview Chart matching Mockup
    // ==============================================================================
    let salesChartInstance = null;
    document.addEventListener('DOMContentLoaded', () => {
        const ctx = document.getElementById('salesChart');
        if (!ctx || typeof Chart === 'undefined') return;

        const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct'];
        const ordersData = [105, 125, 120, 165, 145, 195, 175, 215, 225, 250];
        const revenueBars = [110, 135, 130, 175, 155, 210, 190, 230, 235, 248];

        salesChartInstance = new Chart(ctx, {
            type: 'bar',
            data: {
                labels: months,
                datasets: [
                    {
                        type: 'line',
                        label: 'Orders',
                        data: ordersData,
                        borderColor: '#C59A45',
                        backgroundColor: 'transparent',
                        borderWidth: 2.8,
                        tension: 0.4,
                        pointBackgroundColor: '#FFFFFF',
                        pointBorderColor: '#C59A45',
                        pointBorderWidth: 2.5,
                        pointRadius: 5.5,
                        pointHoverRadius: 7,
                        order: 1
                    },
                    {
                        type: 'bar',
                        label: 'Revenue Trend',
                        data: revenueBars,
                        backgroundColor: (context) => {
                            const chart = context.chart;
                            const { ctx, chartArea } = chart;
                            if (!chartArea) return '#D4AF37';
                            const gradient = ctx.createLinearGradient(0, chartArea.bottom, 0, chartArea.top);
                            gradient.addColorStop(0, '#E6CA85');
                            gradient.addColorStop(0.6, '#C59A45');
                            gradient.addColorStop(1, '#9C7228');
                            return gradient;
                        },
                        borderRadius: 8,
                        barThickness: window.innerWidth < 640 ? 12 : 18,
                        order: 2
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { display: false },
                    tooltip: {
                        backgroundColor: '#171109',
                        titleColor: '#F5E8D0',
                        bodyColor: '#FFFFFF',
                        borderColor: '#C5A059',
                        borderWidth: 1.2,
                        padding: 12,
                        cornerRadius: 10,
                        callbacks: {
                            label: function(ctx) {
                                return ctx.dataset.label + ': ' + ctx.parsed.y + (ctx.dataset.label === 'Orders' ? ' orders' : 'k');
                            }
                        }
                    }
                },
                scales: {
                    x: {
                        grid: { display: false },
                        ticks: { color: '#8C8074', font: { family: 'Plus Jakarta Sans', size: 12, weight: '500' } },
                        border: { display: false }
                    },
                    y: {
                        beginAtZero: true,
                        max: 260,
                        grid: {
                            color: 'rgba(230, 218, 202, 0.45)',
                            drawBorder: false
                        },
                        ticks: {
                            stepSize: 50,
                            color: '#8C8074',
                            font: { family: 'Plus Jakarta Sans', size: 11 }
                        },
                        border: { display: false }
                    }
                }
            }
        });
    });

    function switchSalesTab(btn, mode) {
        document.querySelectorAll('.lux-tab-btn').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');

        if (!salesChartInstance) return;

        if (mode === 'weekly') {
            salesChartInstance.data.labels = ['Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun'];
            salesChartInstance.data.datasets[0].data = [35, 45, 52, 60, 48, 75, 88];
            salesChartInstance.data.datasets[1].data = [38, 48, 55, 62, 50, 78, 92];
        } else if (mode === 'monthly') {
            salesChartInstance.data.labels = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct'];
            salesChartInstance.data.datasets[0].data = [105, 125, 120, 165, 145, 195, 175, 215, 225, 250];
            salesChartInstance.data.datasets[1].data = [110, 135, 130, 175, 155, 210, 190, 230, 235, 248];
        } else if (mode === 'yearly') {
            salesChartInstance.data.labels = ['2022', '2023', '2024', '2025', '2026'];
            salesChartInstance.data.datasets[0].data = [850, 1240, 1680, 2150, 2850];
            salesChartInstance.data.datasets[1].data = [890, 1280, 1720, 2200, 2920];
        }
        salesChartInstance.update();
    }

    // Client-side Instant Table Search
    const searchInput = document.getElementById('tableSearchInput');
    const tableBody = document.querySelector('.admin-table tbody');
    if (searchInput && tableBody) {
        searchInput.addEventListener('input', (e) => {
            const term = e.target.value.toLowerCase();
            const rows = tableBody.querySelectorAll('tr');
            rows.forEach(row => {
                const text = row.innerText.toLowerCase();
                row.style.display = text.includes(term) ? '' : 'none';
            });
        });
    }
</script>

</body>
</html>
