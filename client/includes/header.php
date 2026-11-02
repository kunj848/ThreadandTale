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
    <title><?= e($pageTitle ?? 'Thread & Tale — Haute Couture & Trending Fashion') ?></title>
    <meta name="description" content="Thread & Tale: Upgrade Your Style with handcrafted ethnic wear, trendy menswear, footwear, and luxury accessories.">
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">

    <!-- Google Fonts & Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- 3D Luxury Golden Theme CSS -->
    <link rel="stylesheet" href="<?= asset('assets/css/stylekart.css') ?>">
    <!-- Premium Animation Enhancement Layer (Zero UI Regression) -->
    <link rel="stylesheet" href="<?= asset('assets/css/animations.css') ?>">

    <!-- Base URL for Dynamic Scripts -->
    <script>
        window.BASE_URL = "<?= rtrim(base_url(), '/') ?>";
    </script>

    <!-- Non-Flashing Theme Loader -->
    <script>
        (function() {
            try {
                const savedTheme = localStorage.getItem('tt_theme') || 
                    (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
                document.documentElement.setAttribute('data-theme', savedTheme);
            } catch(e) {}
        })();
    </script>
</head>
<body>

<!-- 1. Top Festive Promo Announcement Bar (Matching Reference Mockup) -->
<div class="top-promo-bar">
    <div class="container top-promo-container">
        <div class="top-promo-center">
            <span>✦ Diwali Mega Sale ✦ Up to 60% OFF on All Products | Use Code:</span>
            <span class="top-promo-code">DIWALI60</span>
        </div>
        <div class="top-promo-right">
            <span><i class="fas fa-truck"></i> Free Shipping above ₹999</span>
        </div>
    </div>
</div>

<!-- 2. Clean Header (Preserving Original Thread & Tale Logo) -->
<header class="main-header">
    <div class="container">
        <div class="header-inner">
            <!-- Brand Logo (Original Thread & Tale Branding) -->
            <a href="<?= base_url('client/index.php') ?>" class="brand-logo">
                <img src="<?= asset('assets/images/logo.jpg') ?>" alt="Thread & Tale Logo" class="brand-logo-img">
                <div class="brand-text-block">
                    <div class="brand-name">Thread & Tale</div>
                    <div class="brand-tagline">Fashion Stories For Every You</div>
                </div>
            </a>

            <!-- Navigation Links -->
            <ul class="nav-menu">
                <li><a href="<?= base_url('client/index.php') ?>" class="nav-item-link <?= $activeNav === 'home' ? 'active' : '' ?>">Home</a></li>
                <li><a href="<?= base_url('client/about.php') ?>" class="nav-item-link <?= $activeNav === 'about' ? 'active' : '' ?>">About</a></li>
                
                <!-- Collections Dropdown: Men, Women, Child -->
                <li class="nav-dropdown-item">
                    <a href="<?= base_url('client/products.php') ?>" class="nav-item-link <?= $activeNav === 'collections' ? 'active' : '' ?>">
                        Collection <i class="fas fa-chevron-down nav-arrow"></i>
                    </a>
                    <div class="nav-dropdown-menu">
                        <a href="<?= base_url('client/category.php?slug=men') ?>" class="dropdown-link">
                            <i class="fas fa-male dropdown-icon"></i> Mens Collection
                        </a>
                        <a href="<?= base_url('client/category.php?slug=women') ?>" class="dropdown-link">
                            <i class="fas fa-female dropdown-icon"></i> Women Collection
                        </a>
                        <a href="<?= base_url('client/category.php?slug=child') ?>" class="dropdown-link">
                            <i class="fas fa-child dropdown-icon"></i> Child Collection
                        </a>
                    </div>
                </li>

                <li><a href="<?= base_url('client/products.php?sort=newest') ?>" class="nav-item-link">New Arrivals</a></li>
                <li>
                    <a href="<?= base_url('client/products.php') ?>" class="nav-item-link">
                        Offers <span class="hot-badge">Hot</span>
                    </a>
                </li>
            </ul>

            <!-- Search Bar -->
            <form action="<?= base_url('client/search.php') ?>" method="GET" class="search-wrapper">
                <i class="fas fa-search search-icon"></i>
                <input type="text" name="q" class="search-input" placeholder="Search for dresses, kurtis, brands..." value="<?= e($_GET['q'] ?? '') ?>" aria-label="Search">
            </form>

            <!-- Actions Icons (Search Toggle for Mobile, Theme Switcher, Wishlist, Cart & Profile) -->
            <div class="header-actions">
                <!-- Mobile Search Button -->
                <button type="button" class="header-action-btn mobile-search-btn" id="mobileSearchToggle" title="Search" aria-label="Search">
                    <i class="fas fa-search"></i>
                </button>

                <!-- Light / Dark Mode Toggle Button -->
                <button type="button" class="header-action-btn" id="themeToggleBtn" title="Toggle Light / Dark Theme" aria-label="Toggle Theme">
                    <i class="fas fa-moon" id="themeToggleIcon"></i>
                </button>

                <!-- Cart Button -->
                <a href="<?= base_url('client/cart.php') ?>" class="header-action-btn" title="Shopping Cart">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="header-badge" id="headerCartCount">2</span>
                </a>

                <!-- Profile / Account Button -->
                <a href="<?= base_url('admin/login.php') ?>" class="user-profile-circle" title="My Profile / Account">
                    <i class="fas fa-user"></i>
                </a>

                <!-- Mobile Hamburger Menu Button -->
                <button type="button" class="mobile-menu-toggle" id="mobileMenuToggle" aria-label="Open Navigation Menu">
                    <i class="fas fa-bars"></i>
                </button>
            </div>
        </div>

        <!-- Mobile Expandable Search Bar -->
        <div class="mobile-search-bar" id="mobileSearchBar">
            <form action="<?= base_url('client/search.php') ?>" method="GET" class="mobile-search-form">
                <i class="fas fa-search"></i>
                <input type="text" name="q" placeholder="Search kurtis, dresses, mens, child..." value="<?= e($_GET['q'] ?? '') ?>">
            </form>
        </div>

        <!-- Mobile Drawer Navigation Menu -->
        <div class="mobile-nav-drawer" id="mobileNavDrawer">
            <div class="drawer-header">
                <div class="brand-name" style="font-size:1.15rem;">Thread &amp; Tale</div>
                <button type="button" class="drawer-close-btn" id="drawerCloseBtn"><i class="fas fa-times"></i></button>
            </div>
            <ul class="drawer-links">
                <li><a href="<?= base_url('client/index.php') ?>"><i class="fas fa-home"></i> Home</a></li>
                <li><a href="<?= base_url('client/about.php') ?>"><i class="fas fa-info-circle"></i> About</a></li>
                <li class="drawer-group-title">Collections</li>
                <li><a href="<?= base_url('client/category.php?slug=men') ?>"><i class="fas fa-male"></i> Mens Collection</a></li>
                <li><a href="<?= base_url('client/category.php?slug=women') ?>"><i class="fas fa-female"></i> Women Collection</a></li>
                <li><a href="<?= base_url('client/category.php?slug=child') ?>"><i class="fas fa-child"></i> Child Collection</a></li>
                <li class="drawer-group-title">Account &amp; Orders</li>
                <li><a href="<?= base_url('client/cart.php') ?>"><i class="fas fa-shopping-cart"></i> Cart</a></li>
                <li><a href="<?= base_url('admin/login.php') ?>"><i class="fas fa-user"></i> Profile / Admin Login</a></li>
            </ul>
        </div>
        <div class="drawer-backdrop" id="drawerBackdrop"></div>
                    <i class="fas fa-user"></i>
                </a>
            </div>
        </div>
    </div>
</header>
