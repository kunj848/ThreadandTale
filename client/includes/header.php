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

<!-- 1. Top Festive Promo Announcement Bar -->
<div class="top-promo-bar">
    <div class="top-promo-content">
        <span><i class="fas fa-gift"></i> <strong>Diwali Mega Sale 🔥</strong> Up to 60% OFF on All Products | Use Code:</span>
        <span class="top-promo-code">DIWALI60</span>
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
                <li><a href="<?= base_url('client/products.php') ?>" class="nav-item-link <?= $activeNav === 'shop' ? 'active' : '' ?>">Shop <i class="fas fa-chevron-down" style="font-size:0.7rem;"></i></a></li>
                <li><a href="<?= base_url('client/category.php?slug=women') ?>" class="nav-item-link <?= $activeNav === 'categories' ? 'active' : '' ?>">Categories <i class="fas fa-chevron-down" style="font-size:0.7rem;"></i></a></li>
                <li><a href="<?= base_url('client/products.php?sort=newest') ?>" class="nav-item-link">New Arrivals</a></li>
                <li>
                    <a href="<?= base_url('client/products.php') ?>" class="nav-item-link">
                        Offers <span class="hot-badge">Hot</span>
                    </a>
                </li>
                <li><a href="<?= base_url('client/about.php') ?>" class="nav-item-link <?= $activeNav === 'about' ? 'active' : '' ?>">About</a></li>
            </ul>

            <!-- Search Bar -->
            <form action="<?= base_url('client/search.php') ?>" method="GET" class="search-wrapper">
                <i class="fas fa-search search-icon"></i>
                <input type="text" name="q" class="search-input" placeholder="Search for dresses, kurtis, brands..." value="<?= e($_GET['q'] ?? '') ?>" aria-label="Search">
            </form>

            <!-- Actions Icons (Theme Switcher, Wishlist, Cart & Profile) -->
            <div class="header-actions">
                <!-- Light / Dark Mode Toggle Button -->
                <button type="button" class="header-action-btn" id="themeToggleBtn" title="Toggle Light / Dark Theme" aria-label="Toggle Theme">
                    <i class="fas fa-moon" id="themeToggleIcon"></i>
                </button>

                <a href="<?= base_url('client/products.php') ?>" class="header-action-btn" title="Wishlist">
                    <i class="far fa-heart"></i>
                </a>

                <a href="<?= base_url('client/cart.php') ?>" class="header-action-btn" title="Cart">
                    <i class="fas fa-shopping-cart"></i>
                    <span class="header-badge" id="headerCartCount">2</span>
                </a>

                <a href="<?= base_url('admin/login.php') ?>" class="user-profile-circle" title="Admin Portal / Account">
                    <i class="fas fa-user"></i>
                </a>
            </div>
        </div>
    </div>
</header>
