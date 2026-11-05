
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
            <div class="tt-sidebar-monogram-circle">
                <span>T&amp;T</span>
            </div>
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
