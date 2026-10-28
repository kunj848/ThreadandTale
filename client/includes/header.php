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
    <title><?= e($pageTitle ?? 'Thread & Tale — Haute Couture & Luxury Fashion') ?></title>
    <meta name="description" content="<?= e($pageDescription ?? 'Discover Thread & Tale - luxury fashion stories crafted for every you. Explore our handcrafted ethnic couture, bespoke menswear, and luxury accessories.') ?>">
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">
    <!-- Google Fonts & Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Luxury Client Stylesheet -->
    <link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>">
</head>
<body>

<header class="site-header">
    <div class="container">
        <nav class="navbar">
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

            <!-- Search & Actions -->
            <div class="nav-actions">
                <form action="<?= base_url('client/search.php') ?>" method="GET" class="nav-search">
                    <i class="fas fa-search nav-search-icon"></i>
                    <input type="text" name="q" placeholder="Search for dresses, tops, accessories..." value="<?= e($_GET['q'] ?? '') ?>">
                </form>

                <a href="<?= base_url('client/products.php') ?>" class="nav-icon-btn" title="Wishlist">
                    <i class="far fa-heart"></i>
                </a>

                <a href="<?= base_url('admin/login.php') ?>" class="nav-icon-btn" title="Admin Portal / Account">
                    <i class="far fa-user"></i>
                </a>

                <a href="<?= base_url('client/cart.php') ?>" class="nav-icon-btn" title="Shopping Bag">
                    <i class="fas fa-shopping-bag"></i>
                    <span class="nav-badge">2</span>
                </a>
            </div>
        </nav>
    </div>
</header>
