
<?php
if (empty($currentPage)) {
    $currentPage = basename($_SERVER['PHP_SELF'], '.php');
}
?>
<!-- Mobile Sidebar Overlay Backdrop -->
<div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleAdminSidebar(false)"></div>

<aside class="admin-sidebar" id="adminSidebar">
    <!-- Header with Golden Thread & Tale Monogram Logo matching mockup -->
    <div class="sidebar-header">
        <div class="sidebar-logo-frame">
            <img src="<?= asset('assets/images/logo.jpg') ?>" alt="Thread &amp; Tale Logo" class="tt-sidebar-monogram-circle" style="object-fit: cover; border: 2px solid #C5A059; box-shadow: 0 4px 15px rgba(197, 160, 89, 0.4);">
        </div>
        <div class="sidebar-brand-name">THREAD &amp; TALE</div>
        <div class="sidebar-brand-sub">— FASHION STORIES FOR EVERY YOU —</div>
        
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

        <a href="<?= base_url('admin/products.php') ?>" class="sidebar-link <?= in_array($currentPage, ['products', 'product-add', 'product-edit']) ? 'active' : '' ?>">
            <i class="fas fa-box"></i>
            <span>Products</span>
        </a>

        <a href="<?= base_url('admin/categories.php') ?>" class="sidebar-link <?= $currentPage === 'categories' ? 'active' : '' ?>">
            <i class="fas fa-th-large"></i>
            <span>Categories</span>
        </a>

        <a href="<?= base_url('admin/inventory.php') ?>" class="sidebar-link <?= $currentPage === 'inventory' ? 'active' : '' ?>">
            <i class="fas fa-warehouse"></i>
            <span>Inventory</span>
        </a>

        <a href="<?= base_url('admin/orders.php') ?>" class="sidebar-link <?= $currentPage === 'orders' ? 'active' : '' ?>">
            <i class="fas fa-shopping-cart"></i>
            <span>Orders</span>
            <span class="sidebar-badge">12</span>
        </a>

        <a href="#" class="sidebar-link" onclick="alert('Suppliers management available in enterprise suite.'); return false;">
            <i class="fas fa-truck"></i>
            <span>Suppliers</span>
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

        <a href="<?= base_url('admin/settings.php') ?>" class="sidebar-link <?= $currentPage === 'settings' ? 'active' : '' ?>">
            <i class="fas fa-cog"></i>
            <span>Settings</span>
        </a>
    </nav>

    <!-- Bottom "Upgrade to Pro" Card matching mockup -->
    <div class="sidebar-bottom-banner">
        <div class="pro-upgrade-card">
            <div class="pro-card-title">
                <i class="fas fa-crown" style="color: #F5D77F;"></i>
                <span>Upgrade to Pro</span>
            </div>
            <p class="pro-card-desc">Unlock advanced features and grow your business.</p>
            <button type="button" class="pro-upgrade-btn" onclick="alert('Thread & Tale Haute Couture Pro Suite is active.')">
                <span>Upgrade Now</span> <i class="fas fa-arrow-right"></i>
            </button>
        </div>
    </div>
</aside>

<!-- Global Admin Mobile Drawer Sidebar Controller -->
<script>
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
