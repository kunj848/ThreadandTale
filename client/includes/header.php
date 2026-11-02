<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/services/ProductService.php';

$activeNav = $activeNav ?? 'home';
$categories = ProductService::getCategories(true);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'StyleKart — Discover Latest Trends in Fashion, Footwear & Accessories') ?></title>
    <meta name="description" content="StyleKart: Upgrade Your Style with handcrafted ethnic wear, trendy menswear, footwear, and luxury accessories.">
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">

    <!-- Google Fonts & Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- StyleKart Golden Luxe CSS -->
    <link rel="stylesheet" href="<?= asset('assets/css/stylekart.css') ?>">
</head>
<body>

<!-- 1. Top Festive Promo Announcement Bar -->
<div class="top-promo-bar">
    <div class="top-promo-content">
        <span><i class="fas fa-gift"></i> <strong>Diwali Mega Sale 🔥</strong> Up to 60% OFF on All Products | Use Code:</span>
        <span class="top-promo-code">DIWALI60</span>
    </div>
</div>

<!-- 2. Clean StyleKart Header -->
<header class="main-header">
    <div class="container">
        <div class="header-inner">
            <!-- Brand Logo -->
            <a href="<?= base_url('client/index.php') ?>" class="brand-logo">
                <i class="fas fa-shopping-bag brand-icon"></i>
                <div class="brand-name">Style<span>Kart</span></div>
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
                <input type="text" name="q" class="search-input" placeholder="Search for products, brands..." value="<?= e($_GET['q'] ?? '') ?>" aria-label="Search">
            </form>

            <!-- Actions Icons -->
            <div class="header-actions">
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
