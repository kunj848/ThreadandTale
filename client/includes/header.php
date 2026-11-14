<?php
// Central Client Header — Preserves original Thread & Tale Logo and Navigation Structure
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/services/ProductService.php';

$activeNav = $activeNav ?? 'home';
$categories = ProductService::getCategories(true);
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Thread & Tale — Haute Couture & Trending Fashion') ?></title>
    <meta name="description" content="Thread & Tale: Upgrade Your Style with handcrafted ethnic wear, trendy menswear, footwear, and luxury accessories.">
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">

    <!-- Google Fonts & Font Awesome Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Central Luxury Theme Stylesheet -->
    <link rel="stylesheet" href="<?= asset('assets/css/theme-luxury.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/stylekart.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/animations.css') ?>">

    <!-- Base URL for Dynamic Scripts -->
    <script>
        window.BASE_URL = "<?= rtrim(base_url(), '/') ?>";
    </script>

    <!-- Theme & Accessibility Loader (No Flash) -->
    <script>
        (function() {
            try {
                const savedTheme = localStorage.getItem('tt_theme') || 'dark';
                document.documentElement.setAttribute('data-theme', savedTheme);
                const savedFontScale = localStorage.getItem('tt_font_scale') || '100%';
                document.documentElement.style.setProperty('--tt-font-scale', savedFontScale);
            } catch(e) {}
        })();
    </script>
</head>
<body>

<!-- Skip to content link for WCAG 2.2 AA -->
<a href="#main-content" class="skip-link" style="position: absolute; top: -100px; left: 1rem; background: #C5A059; color: #140727; padding: 0.5rem 1rem; border-radius: 4px; z-index: 9999999; font-weight: 700; text-decoration: none;" onfocus="this.style.top='10px'" onblur="this.style.top='-100px'">Skip to Content</a>

<!-- ==============================================================================
     1. TOP PROMO BAR (Festive Sale, Free Shipping, Easy Returns, Socials)
     ============================================================================== -->
<div class="top-promo-bar" style="background: rgba(15, 5, 28, 0.95); border-bottom: 1px solid rgba(229, 184, 105, 0.15); padding: 0.45rem 0; font-size: 0.8rem; color: #D4C7B8;">
    <div class="container" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 0.5rem;">
        <div style="display: flex; align-items: center; gap: 0.5rem;">
            <span style="color: #ECC880; font-weight: 600;">Thread &amp; Tale — Haute Couture</span>
        </div>
        
        <div style="display: flex; align-items: center; gap: 1.5rem; flex-wrap: wrap;">
            <span><i class="fas fa-gift" style="color: #ECC880; margin-right: 4px;"></i> Festive Sale Flat 20% OFF</span>
            <span style="opacity: 0.4;">|</span>
            <span><i class="fas fa-truck" style="color: #ECC880; margin-right: 4px;"></i> Free Shipping Above ₹999</span>
            <span style="opacity: 0.4;">|</span>
            <span><i class="fas fa-sync-alt" style="color: #ECC880; margin-right: 4px;"></i> Easy Returns Within 7 Days</span>
        </div>

        <div style="display: flex; align-items: center; gap: 1rem;">
            <a href="https://instagram.com" target="_blank" rel="noopener" style="color: #D4C7B8; text-decoration: none;" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
            <a href="https://facebook.com" target="_blank" rel="noopener" style="color: #D4C7B8; text-decoration: none;" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
            <a href="https://youtube.com" target="_blank" rel="noopener" style="color: #D4C7B8; text-decoration: none;" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
        </div>
    </div>
</div>

<!-- ==============================================================================
     2. MAIN STICKY HEADER (Exact Original Logo, Clean Links, Search & Actions)
     ============================================================================== -->
<header class="main-header" style="background: rgba(20, 7, 39, 0.88); backdrop-filter: blur(20px); border-bottom: 1px solid rgba(229, 184, 105, 0.2); position: sticky; top: 0; z-index: 1000;">
    <div class="container">
        <div class="header-inner" style="display: flex; align-items: center; justify-content: space-between; padding: 0.85rem 0;">
            <!-- Brand Logo (Original Logo Unchanged) -->
            <a href="<?= base_url('client/index.php') ?>" class="brand-logo" style="display: flex; align-items: center; gap: 0.75rem; text-decoration: none;">
                <img src="<?= asset('assets/images/logo.jpg') ?>" alt="Thread & Tale Logo" class="brand-logo-img" style="width: 44px; height: 44px; border-radius: 50%; border: 1.5px solid #C5A059; object-fit: cover;">
                <div class="brand-text-block">
                    <div class="brand-name" style="font-family: var(--tt-font-heading); font-size: 1.35rem; font-weight: 700; color: #FAF5EE; letter-spacing: 0.05em; line-height: 1.1;">Thread &amp; Tale</div>
                    <div class="brand-tagline" style="font-size: 0.65rem; color: #C5A059; letter-spacing: 0.15em; text-transform: uppercase; font-weight: 600;">Haute Couture</div>
                </div>
            </a>

            <!-- Navigation Links -->
            <nav class="nav-menu-wrap" aria-label="Primary Navigation">
                <ul class="nav-menu" style="display: flex; align-items: center; gap: 1.75rem; list-style: none; margin: 0; padding: 0;">
                    <li>
                        <a href="<?= base_url('client/index.php') ?>" class="nav-item-link <?= $activeNav === 'home' ? 'active' : '' ?>" style="display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.45rem 1rem; border-radius: var(--tt-radius-full); background: <?= $activeNav === 'home' ? 'rgba(197, 160, 89, 0.25)' : 'transparent' ?>; color: <?= $activeNav === 'home' ? '#ECC880' : '#D4C7B8' ?>; font-weight: 500; text-decoration: none; border: 1px solid <?= $activeNav === 'home' ? '#C5A059' : 'transparent' ?>;">
                            <i class="fas fa-home" style="font-size: 0.85rem;"></i> Home
                        </a>
                    </li>
                    <li><a href="<?= base_url('client/about.php') ?>" class="nav-item-link" style="color: #D4C7B8; text-decoration: none; font-weight: 500;">About</a></li>
                    
                    <!-- Collections Dropdown -->
                    <li class="nav-dropdown-item" style="position: relative;">
                        <a href="<?= base_url('client/products.php') ?>" class="nav-item-link" style="color: #D4C7B8; text-decoration: none; font-weight: 500; display: inline-flex; align-items: center; gap: 0.35rem;">
                            Collections <i class="fas fa-chevron-down" style="font-size: 0.7rem; color: #C5A059;"></i>
                        </a>
                    </li>
                    <li><a href="<?= base_url('client/category.php?slug=men') ?>" class="nav-item-link" style="color: #D4C7B8; text-decoration: none; font-weight: 500;">Men</a></li>
                    <li><a href="<?= base_url('client/category.php?slug=women') ?>" class="nav-item-link" style="color: #D4C7B8; text-decoration: none; font-weight: 500;">Women</a></li>
                    <li><a href="<?= base_url('client/category.php?slug=child') ?>" class="nav-item-link" style="color: #D4C7B8; text-decoration: none; font-weight: 500;">Child</a></li>
                </ul>
            </nav>

            <!-- Search Bar -->
            <form action="<?= base_url('client/search.php') ?>" method="GET" class="search-wrapper" style="position: relative; width: 280px;">
                <i class="fas fa-search" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: #C5A059; font-size: 0.85rem;"></i>
                <input type="text" name="q" placeholder="Search kurtas, sarees, sets..." value="<?= e($_GET['q'] ?? '') ?>" style="width: 100%; padding: 0.6rem 1rem 0.6rem 2.4rem; border-radius: var(--tt-radius-full); background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(229, 184, 105, 0.3); color: #FAF5EE; font-family: var(--tt-font-body); font-size: 0.88rem; outline: none;" aria-label="Search Catalog">
            </form>

            <!-- Accessibility & Actions Controls -->
            <div class="header-actions" style="display: flex; align-items: center; gap: 1rem;">
                <!-- Font Scale Controls (A- / A / A+) -->
                <div class="tt-a11y-bar" title="Adjust text size">
                    <button type="button" class="tt-a11y-btn" onclick="setFontScale('85%')" aria-label="Decrease Font Size">A-</button>
                    <button type="button" class="tt-a11y-btn active" onclick="setFontScale('100%')" aria-label="Default Font Size">A</button>
                    <button type="button" class="tt-a11y-btn" onclick="setFontScale('115%')" aria-label="Increase Font Size">A+</button>
                </div>

                <!-- Theme Toggle Button -->
                <button type="button" class="tt-a11y-btn" onclick="toggleTheme()" title="Toggle Light / Dark Mode" aria-label="Toggle Theme" style="background: rgba(255, 255, 255, 0.08); border-radius: 50%; width: 34px; height: 34px;">
                    <i class="fas fa-moon" id="ttThemeIcon" style="color: #C5A059;"></i>
                </button>

                <!-- Wishlist -->
                <a href="<?= base_url('client/products.php') ?>" style="color: #FAF5EE; text-decoration: none; position: relative; font-size: 1.1rem;" title="Wishlist" aria-label="Wishlist">
                    <i class="far fa-heart"></i>
                    <span style="position: absolute; top: -6px; right: -8px; background: #C5A059; color: #140727; font-size: 0.65rem; font-weight: 700; width: 16px; height: 16px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">0</span>
                </a>

                <!-- Account Modal Trigger -->
                <a href="javascript:void(0)" onclick="openAtelierAuthModal()" style="color: #FAF5EE; text-decoration: none; font-size: 1.1rem;" title="Account / Sign In" aria-label="Account">
                    <i class="far fa-user"></i>
                </a>

                <!-- Cart Bag -->
                <a href="<?= base_url('client/cart.php') ?>" style="color: #FAF5EE; text-decoration: none; position: relative; font-size: 1.1rem;" title="Shopping Bag" aria-label="Shopping Bag">
                    <i class="fas fa-shopping-bag"></i>
                    <span id="headerCartCount" style="position: absolute; top: -6px; right: -8px; background: #C5A059; color: #140727; font-size: 0.65rem; font-weight: 700; width: 16px; height: 16px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">0</span>
                </a>
            </div>
        </div>
    </div>
</header>

<main id="main-content">
