<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/services/ProductService.php';

$activeNav = $activeNav ?? 'home';
$categories = ProductService::getCategories(true);
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Thread & Tale — Haute Couture & Luxury Fashion') ?></title>
    <meta name="description" content="<?= e($pageDescription ?? 'Discover Thread & Tale - luxury fashion stories crafted for every you. Explore our handcrafted ethnic couture, bespoke menswear, and luxury accessories.') ?>">
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">
    
    <!-- Google Fonts & Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Swiper CSS for Luxury Sliders -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />
    
    <!-- Luxury Client Stylesheet -->
    <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
    
    <!-- Instant Non-Flashing Theme Initialization Script -->
    <script>
        (function() {
            try {
                const savedTheme = localStorage.getItem('tt_theme');
                if (savedTheme) {
                    document.documentElement.setAttribute('data-theme', savedTheme);
                } else if (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) {
                    document.documentElement.setAttribute('data-theme', 'dark');
                }
            } catch(e) {}
        })();
    </script>
</head>
<body>

<!-- Mobile Drawer Overlay -->
<div class="drawer-overlay" id="drawerOverlay"></div>

<!-- Mobile Navigation Drawer -->
<div class="mobile-drawer" id="mobileDrawer">
    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:2rem;">
        <div style="display:flex; align-items:center; gap:0.65rem;">
            <img src="<?= asset('assets/images/logo.jpg') ?>" alt="Thread & Tale" style="width:38px;height:38px;border-radius:50%;border:1px solid #C9A45C;">
            <span class="font-brand" style="font-weight:700;font-size:1.1rem;color:var(--text-primary);">Thread & Tale</span>
        </div>
        <button id="closeDrawerBtn" style="background:none;border:none;font-size:1.25rem;color:var(--text-primary);cursor:pointer;" aria-label="Close menu">
            <i class="fas fa-times"></i>
        </button>
    </div>

    <!-- Mobile Navigation Links -->
    <ul style="list-style:none; display:flex; flex-direction:column; gap:1.25rem; margin-bottom:2rem;">
        <li><a href="<?= base_url('client/index.php') ?>" style="font-size:1.1rem;font-weight:600;color:var(--text-primary);">Home</a></li>
        <li><a href="<?= base_url('client/products.php') ?>" style="font-size:1.1rem;font-weight:600;color:var(--text-primary);">Shop All Collections</a></li>
        <li><a href="<?= base_url('client/category.php?slug=women') ?>" style="font-size:1.1rem;font-weight:600;color:var(--text-primary);">Women Couture</a></li>
        <li><a href="<?= base_url('client/category.php?slug=men') ?>" style="font-size:1.1rem;font-weight:600;color:var(--text-primary);">Men Bespoke</a></li>
        <li><a href="<?= base_url('client/category.php?slug=accessories') ?>" style="font-size:1.1rem;font-weight:600;color:var(--text-primary);">Accessories</a></li>
        <li><a href="<?= base_url('client/about.php') ?>" style="font-size:1.1rem;font-weight:600;color:var(--text-primary);">Artisan Story</a></li>
    </ul>

    <!-- Theme Switcher in Mobile Drawer -->
    <div style="margin-top:auto; padding-top:1.5rem; border-top:1px solid var(--card-border); display:flex; justify-content:space-between; align-items:center;">
        <span style="font-size:0.9rem;font-weight:600;color:var(--text-secondary);">Switch Theme</span>
        <button id="mobileThemeToggle" class="nav-icon-btn" title="Toggle Theme" aria-label="Toggle Theme">
            <i class="fas fa-moon"></i>
        </button>
    </div>
</div>

<!-- Floating Liquid Glass Navbar -->
<header class="site-header" id="siteHeader">
    <div class="container">
        <nav class="navbar">
            <!-- Mobile Menu Trigger -->
            <button class="mobile-menu-btn" id="mobileMenuBtn" aria-label="Open mobile navigation">
                <i class="fas fa-bars"></i>
            </button>

            <!-- Brand Logo -->
            <a href="<?= base_url('client/index.php') ?>" class="nav-brand">
                <img src="<?= asset('assets/images/logo.jpg') ?>" alt="Thread & Tale Logo" class="nav-logo-img">
                <div>
                    <div class="nav-brand-title">Thread & Tale</div>
                    <div class="nav-brand-tagline">Fashion Stories For Every You</div>
                </div>
            </a>

            <!-- Navigation Links -->
            <ul class="nav-links">
                <li><a href="<?= base_url('client/index.php') ?>" class="nav-link <?= $activeNav === 'home' ? 'active' : '' ?>">Home</a></li>
                <li><a href="<?= base_url('client/products.php') ?>" class="nav-link <?= $activeNav === 'shop' ? 'active' : '' ?>">Shop</a></li>
                <li><a href="<?= base_url('client/category.php?slug=women') ?>" class="nav-link <?= $activeNav === 'collections' ? 'active' : '' ?>">Collections</a></li>
                <li><a href="<?= base_url('client/about.php') ?>" class="nav-link <?= $activeNav === 'about' ? 'active' : '' ?>">About</a></li>
            </ul>

            <!-- Search, Actions & Theme Switcher -->
            <div class="nav-actions">
                <form action="<?= base_url('client/search.php') ?>" method="GET" class="nav-search">
                    <i class="fas fa-search nav-search-icon"></i>
                    <input type="text" name="q" placeholder="Search for dresses, kurtis, couture..." value="<?= e($_GET['q'] ?? '') ?>" aria-label="Search Catalog">
                </form>

                <!-- Light / Dark Mode Toggle Button -->
                <button type="button" class="nav-icon-btn" id="themeToggleBtn" title="Toggle Light / Dark Mode" aria-label="Toggle Theme">
                    <i class="fas fa-moon" id="themeToggleIcon"></i>
                </button>

                <a href="<?= base_url('client/products.php') ?>" class="nav-icon-btn" title="Saved Wishlist" aria-label="Wishlist">
                    <i class="far fa-heart"></i>
                </a>

                <a href="<?= base_url('admin/login.php') ?>" class="nav-icon-btn" title="Administrator Portal" aria-label="Account">
                    <i class="far fa-user"></i>
                </a>

                <a href="<?= base_url('client/cart.php') ?>" class="nav-icon-btn" title="Shopping Bag" aria-label="Shopping Cart">
                    <i class="fas fa-shopping-bag"></i>
                    <span class="nav-badge" id="navCartBadge">2</span>
                </a>
            </div>
        </nav>
    </div>
</header>
