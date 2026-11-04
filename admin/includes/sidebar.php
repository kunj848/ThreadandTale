<?php
$currentPage = basename($_SERVER['PHP_SELF'], '.php');
?>
<!-- Mobile Sidebar Overlay Backdrop -->
<div class="sidebar-backdrop" id="sidebarBackdrop" onclick="toggleAdminSidebar(false)"></div>

<aside class="admin-sidebar" id="adminSidebar">
    <!-- Corner Etched Gold Floral Line Art -->
    <svg class="sidebar-filigree top-right" viewBox="0 0 100 100" fill="none" stroke="currentColor">
        <path d="M0,0 Q60,10 90,90 Q40,40 0,0" stroke-width="1.2" />
        <circle cx="85" cy="85" r="3" fill="currentColor" />
        <circle cx="65" cy="55" r="2" fill="currentColor" />
        <circle cx="45" cy="25" r="1.5" fill="currentColor" />
    </svg>

    <!-- Header with Golden Thread & Tale Emblem Logo matching mockup -->
    <div class="sidebar-header">
        <div class="sidebar-logo-frame">
            <img src="<?= asset('assets/images/logo.jpg') ?>" alt="Thread & Tale Logo" class="sidebar-logo">
        </div>
        <div class="sidebar-brand-name">Thread & Tale</div>
        <div class="sidebar-brand-sub">FASHION STORIES FOR EVERY YOU</div>
        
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
            <i class="fas fa-box-open"></i>
            <span>Products</span>
            <?php if (in_array($currentPage, ['products', 'product-add', 'product-edit'])): ?>
                <i class="fas fa-chevron-right sidebar-chevron"></i>
            <?php endif; ?>
        </a>

        <a href="<?= base_url('admin/categories.php') ?>" class="sidebar-link <?= $currentPage === 'categories' ? 'active' : '' ?>">
            <i class="fas fa-th-large"></i>
            <span>Categories</span>
            <?php if ($currentPage === 'categories'): ?>
                <i class="fas fa-chevron-right sidebar-chevron"></i>
            <?php endif; ?>
        </a>

        <a href="<?= base_url('admin/inventory.php') ?>" class="sidebar-link <?= $currentPage === 'inventory' ? 'active' : '' ?>">
            <i class="fas fa-warehouse"></i>
            <span>Inventory</span>
            <?php if ($currentPage === 'inventory'): ?>
                <i class="fas fa-chevron-right sidebar-chevron"></i>
            <?php endif; ?>
        </a>

        <a href="<?= base_url('admin/orders.php') ?>" class="sidebar-link <?= $currentPage === 'orders' ? 'active' : '' ?>">
            <i class="fas fa-shopping-cart"></i>
            <span>Orders</span>
            <span class="sidebar-badge">12</span>
            <?php if ($currentPage === 'orders'): ?>
                <i class="fas fa-chevron-right sidebar-chevron"></i>
            <?php endif; ?>
        </a>

        <a href="#" class="sidebar-link" onclick="alert('Suppliers module available in enterprise suite.'); return false;">
            <i class="fas fa-truck-loading"></i>
            <span>Suppliers</span>
        </a>

        <a href="<?= base_url('admin/customers.php') ?>" class="sidebar-link <?= ($currentPage ?? '') === 'customers' ? 'active' : '' ?>">
            <i class="fas fa-user-friends"></i>
            <span>Customers</span>
            <?php if (($currentPage ?? '') === 'customers'): ?>
                <i class="fas fa-chevron-right sidebar-chevron"></i>
            <?php endif; ?>
        </a>

        <a href="#" class="sidebar-link" onclick="alert('Analytics & Reports generated from MongoDB Atlas orders.'); return false;">
            <i class="fas fa-chart-line"></i>
            <span>Reports</span>
        </a>

        <a href="<?= base_url('admin/audit-logs.php') ?>" class="sidebar-link <?= $currentPage === 'audit-logs' ? 'active' : '' ?>">
            <i class="fas fa-shield-alt"></i>
            <span>Security Logs</span>
            <?php if ($currentPage === 'audit-logs'): ?>
                <i class="fas fa-chevron-right sidebar-chevron"></i>
            <?php endif; ?>
        </a>

        <a href="<?= base_url('admin/settings.php') ?>" class="sidebar-link <?= $currentPage === 'settings' ? 'active' : '' ?>">
            <i class="fas fa-cog"></i>
            <span>Settings</span>
            <?php if ($currentPage === 'settings'): ?>
                <i class="fas fa-chevron-right sidebar-chevron"></i>
            <?php endif; ?>
        </a>
    </nav>

    <!-- Bottom Style Card matching mockup ("Style Manage Grow") -->
    <div class="sidebar-bottom-banner">
        <div class="style-manage-content">
            <div class="style-manage-left">
                <div class="crown-icon"><i class="fas fa-crown"></i></div>
                <div class="style-text">
                    <span>Style</span>
                    <span>Manage</span>
                    <span>Grow</span>
                </div>
            </div>
            <div class="style-arrow-btn">
                <i class="fas fa-arrow-right"></i>
            </div>
        </div>
    </div>
</aside>
