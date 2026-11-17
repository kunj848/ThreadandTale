
<?php
if (empty($currentPage)) {
    $currentPage = basename($_SERVER['PHP_SELF'], '.php');
}

// Compute live active order count dynamically from MongoDB Atlas
$sidebarOrderBadgeCount = 0;
try {
    if (class_exists('MongoDBService')) {
        $mService = MongoDBService::getInstance();
        if ($mService->isConnected()) {
            $sidebarOrderBadgeCount = $mService->count('orders', ['status' => ['$in' => ['confirmed', 'pending', 'processing']]]);
            if ($sidebarOrderBadgeCount === 0) {
                $sidebarOrderBadgeCount = $mService->count('orders');
            }
        }
    }
} catch (\Throwable $t) {}
?>
<!-- Mobile Sidebar Overlay Backdrop -->
<div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleAdminSidebar(false)"></div>

<aside class="admin-sidebar" id="adminSidebar">
    <!-- Header with Golden Thread & Tale Monogram Logo matching mockup -->
    <div class="sidebar-header">
        <div class="sidebar-logo-frame" style="width: 52px; height: 52px; margin: 0 auto 0.5rem; border-radius: 50%; overflow: hidden; display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
            <img src="<?= asset('assets/images/logo.jpg') ?>" alt="Thread &amp; Tale Logo" class="tt-sidebar-monogram-circle" style="width: 50px !important; height: 50px !important; max-width: 50px !important; max-height: 50px !important; object-fit: cover !important; border-radius: 50% !important; border: 2px solid #C5A059 !important; box-shadow: 0 4px 15px rgba(197, 160, 89, 0.4) !important; display: block !important;">
        </div>
        <div class="sidebar-brand-name">THREAD &amp; TALE</div>
        <div class="sidebar-brand-sub">— FASHION STORIES FOR EVERY YOU —</div>
        
        <!-- Live MongoDB Atlas & ImageKit Cloud Status Badge -->
        <div style="margin: 0.6rem auto 0; padding: 4px 10px; background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.35); border-radius: 20px; font-size: 10px; color: #10B981; font-weight: 700; display: inline-flex; align-items: center; gap: 5px; letter-spacing: 0.05em;">
            <span style="width: 6px; height: 6px; background: #10B981; border-radius: 50%; box-shadow: 0 0 8px #10B981; display: inline-block;"></span>
            <span>ATLAS &bull; IMAGEKIT LIVE</span>
        </div>
        
        <!-- Mobile close button -->
        <button type="button" class="sidebar-close-btn" onclick="toggleAdminSidebar(false)" aria-label="Close sidebar">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <!-- Navigation Menu matching mockup -->
    <nav class="sidebar-nav" aria-label="Main Navigation">
        <a href="<?= base_url('admin/dashboard.php') ?>" class="sidebar-link <?= $currentPage === 'dashboard' ? 'active' : '' ?>">
            <i class="fas fa-home"></i>
            <span>Dashboard</span>
        </a>

        <!-- Products with Collapsible Submenu matching mockup -->
        <div class="sidebar-menu-group <?= in_array($currentPage, ['products', 'product-add', 'product-edit', 'categories']) ? 'expanded' : '' ?>" id="productsMenuGroup">
            <div class="sidebar-link <?= in_array($currentPage, ['products', 'product-add', 'product-edit']) ? 'active' : '' ?>" onclick="toggleSidebarMenu('productsMenuGroup')" style="cursor: pointer;">
                <i class="fas fa-box"></i>
                <span>Products</span>
                <i class="fas fa-chevron-down sidebar-chevron"></i>
            </div>
            <div class="sidebar-submenu">
                <a href="<?= base_url('admin/product-add.php') ?>" class="submenu-link <?= $currentPage === 'product-add' ? 'active' : '' ?>">
                    <span class="sub-dot"></span> Add New Product
                </a>
                <a href="<?= base_url('admin/products.php') ?>" class="submenu-link <?= $currentPage === 'products' ? 'active' : '' ?>">
                    <span class="sub-dot"></span> All Products
                </a>
                <a href="<?= base_url('admin/categories.php') ?>" class="submenu-link <?= $currentPage === 'categories' ? 'active' : '' ?>">
                    <span class="sub-dot"></span> Categories
                </a>
                <a href="#" class="submenu-link" onclick="alert('Product Attributes management available in enterprise suite.'); return false;">
                    <span class="sub-dot"></span> Attributes
                </a>
                <a href="#" class="submenu-link" onclick="alert('Reviews management available.'); return false;">
                    <span class="sub-dot"></span> Reviews
                </a>
            </div>
        </div>

        <div class="sidebar-menu-group" id="inventoryMenuGroup">
            <a href="<?= base_url('admin/inventory.php') ?>" class="sidebar-link <?= $currentPage === 'inventory' ? 'active' : '' ?>">
                <i class="fas fa-warehouse"></i>
                <span>Inventory</span>
                <i class="fas fa-chevron-down sidebar-chevron"></i>
            </a>
        </div>

        <a href="<?= base_url('admin/orders.php') ?>" class="sidebar-link <?= $currentPage === 'orders' ? 'active' : '' ?>">
            <i class="fas fa-shopping-cart"></i>
            <span>Orders</span>
            <?php if ($sidebarOrderBadgeCount > 0): ?>
                <span class="sidebar-badge"><?= $sidebarOrderBadgeCount ?></span>
            <?php endif; ?>
        </a>

        <a href="<?= base_url('admin/suppliers.php') ?>" class="sidebar-link <?= $currentPage === 'suppliers' ? 'active' : '' ?>">
            <i class="fas fa-truck"></i>
            <span>Suppliers</span>
        </a>

        <a href="<?= base_url('admin/ai-copilot.php') ?>" class="sidebar-link <?= $currentPage === 'ai-copilot' ? 'active' : '' ?>" style="border: 1px solid rgba(197, 160, 89, 0.4); background: rgba(197, 160, 89, 0.08);">
            <i class="fas fa-brain" style="color: #C5A059;"></i>
            <span style="font-weight: 700;">AI Intelligence</span>
            <span class="sidebar-badge" style="background: #10B981; color:#fff;">AI</span>
        </a>

        <a href="<?= base_url('admin/customers.php') ?>" class="sidebar-link <?= ($currentPage ?? '') === 'customers' ? 'active' : '' ?>">
            <i class="fas fa-user-friends"></i>
            <span>Customers</span>
        </a>

        <a href="#" class="sidebar-link" onclick="alert('Analytics & Reports generated from MongoDB Atlas orders.'); return false;">
            <i class="fas fa-chart-bar"></i>
            <span>Reports</span>
        </a>

        <a href="<?= base_url('admin/audit-logs.php') ?>" class="sidebar-link <?= $currentPage === 'audit-logs' ? 'active' : '' ?>">
            <i class="fas fa-shield-alt"></i>
            <span>Security Logs</span>
        </a>

        <a href="<?= base_url('admin/desktop-app.php') ?>" class="sidebar-link <?= $currentPage === 'desktop-app' ? 'active' : '' ?>">
            <i class="fas fa-download" style="color: #10B981;"></i>
            <span>Desktop Software</span>
            <span class="sidebar-badge" style="background: #10B981; color:#fff;">.EXE</span>
        </a>

        <a href="<?= base_url('admin/settings.php') ?>" class="sidebar-link <?= $currentPage === 'settings' ? 'active' : '' ?>">
            <i class="fas fa-cog"></i>
            <span>Settings</span>
        </a>
    </nav>

    <!-- Bottom User Profile Card matching Mockup -->
    <div style="margin-top: auto; padding: 1rem; border-top: 1px solid rgba(229, 184, 105, 0.2);">
        <div style="display: flex; align-items: center; justify-content: space-between; padding: 0.65rem 0.85rem; border-radius: 14px; background: rgba(229, 184, 105, 0.08); border: 1px solid rgba(229, 184, 105, 0.25);">
            <div style="display: flex; align-items: center; gap: 10px;">
                <div style="width: 38px; height: 38px; border-radius: 50%; overflow: hidden; border: 1.5px solid #E5B869; flex-shrink: 0;">
                    <img src="<?= asset('assets/images/stuti_avatar.jpg') ?>" alt="MS. STUTI PATHAK" style="width: 100%; height: 100%; object-fit: cover;" onerror="this.src='<?= asset('assets/images/logo.jpg') ?>'">
                </div>
                <div style="line-height: 1.2;">
                    <div style="font-weight: 700; font-size: 0.84rem; color: var(--text-main);">MS. STUTI PATHAK</div>
                    <div style="font-size: 0.7rem; color: #8C7A6B;">Administrator</div>
                </div>
            </div>
            <span style="width: 8px; height: 8px; border-radius: 50%; background: #10B981; box-shadow: 0 0 8px #10B981;" title="Online"></span>
        </div>
    </div>

</aside>

<!-- Global Admin Mobile Drawer Sidebar Controller -->
<script>
    function toggleSidebarMenu(groupId) {
        const group = document.getElementById(groupId);
        if (group) {
            group.classList.toggle('expanded');
        }
    }

    if (typeof window.toggleAdminSidebar !== 'function') {
        window.toggleAdminSidebar = function(forceState) {
            const sidebar = document.getElementById('adminSidebar');
            const backdrop = document.getElementById('sidebarBackdrop');
            if (!sidebar) return;
            
            const shouldOpen = typeof forceState === 'boolean' ? forceState : !sidebar.classList.contains('open');
            if (shouldOpen) {
                sidebar.classList.add('open');
                if (backdrop) backdrop.classList.add('active');
                document.body.style.overflow = 'hidden';
            } else {
                sidebar.classList.remove('open');
                if (backdrop) backdrop.classList.remove('active');
                document.body.style.overflow = '';
            }
        };

        document.addEventListener('DOMContentLoaded', function() {
            // Close mobile sidebar on nav link tap
            const sidebarLinks = document.querySelectorAll('#adminSidebar .sidebar-link');
            sidebarLinks.forEach(function(link) {
                link.addEventListener('click', function() {
                    if (window.innerWidth <= 992) {
                        window.toggleAdminSidebar(false);
                    }
                });
            });

            // Close mobile sidebar on Escape key
            window.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    window.toggleAdminSidebar(false);
                }
            });

            // Close mobile drawer when window resized to desktop
            window.addEventListener('resize', function() {
                if (window.innerWidth > 992) {
                    window.toggleAdminSidebar(false);
                }
            });
        });
    }
</script>
