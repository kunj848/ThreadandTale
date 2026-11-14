<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/services/ProductService.php';

$activeNav = $activeNav ?? 'home';
$clientConfig = file_exists(dirname(__DIR__, 2) . '/config/client.php') 
    ? require dirname(__DIR__, 2) . '/config/client.php' 
    : [];

$announcements = $clientConfig['announcements'] ?? [
    ['text' => '✦ Artisanal Luxury Edit ✦ Handcrafted Ethnic & Contemporary Silhouettes', 'code' => 'ROYAL20', 'discount' => '20% OFF']
];

$categories = ProductService::getCategories(true);
$cartCount = 0;
?>
<!DOCTYPE html>
<html lang="en" data-theme="light">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? 'Thread & Tale — Haute Couture & Luxury Fashion') ?></title>
    <meta name="description" content="Thread & Tale: Premium Handcrafted Indian Luxury Fashion, Kurtis, Blazers, Silks, and Bespoke Menswear.">
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">

    <!-- Preconnect Google Fonts for High Performance & Zero Render Block -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Central Luxury Theme Stylesheet -->
    <link rel="stylesheet" href="<?= asset('assets/css/theme-luxury.css') ?>">
    <!-- Legacy & Animation Compatibility Layer -->
    <link rel="stylesheet" href="<?= asset('assets/css/animations.css') ?>">

    <!-- Base URL for Dynamic Scripts -->
    <script>
        window.BASE_URL = "<?= rtrim(base_url(), '/') ?>";
    </script>
</head>
<body>

<?php
// Haute Couture Luxury Preloader / Splash Guard (Auto-dismiss in <1s)
require_once __DIR__ . '/preloader.php';
?>

<!-- ==============================================================================
     1. ROTATING & DISMISSIBLE ANNOUNCEMENT BAR
     ============================================================================== -->
<aside class="tt-announcement-bar" id="ttAnnouncementBar" aria-label="Announcement">
    <div class="tt-announcement-inner">
        <div class="tt-announcement-slider">
            <?php foreach ($announcements as $idx => $ann): ?>
                <div class="tt-announcement-item <?= $idx === 0 ? 'active' : '' ?>">
                    <span><?= e($ann['text']) ?></span>
                    <?php if (!empty($ann['code'])): ?>
                        <span class="tt-announcement-code">CODE: <?= e($ann['code']) ?></span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <button type="button" class="tt-announcement-close" onclick="dismissAnnouncement()" aria-label="Dismiss announcement">
            <i class="fas fa-times"></i>
        </button>
    </div>
</aside>

<!-- ==============================================================================
     2. MAIN STICKY HEADER (SHRINK-ON-SCROLL)
     ============================================================================== -->
<header class="tt-header">
    <div class="container">
        <div class="tt-header-inner">
            <!-- Left: Primary Navigation -->
            <nav class="tt-nav" aria-label="Main Navigation">
                <ul class="tt-nav-list">
                    <li><a href="<?= base_url('client/index.php') ?>" class="tt-nav-link <?= $activeNav === 'home' ? 'active' : '' ?>">Home</a></li>
                    <li><a href="<?= base_url('client/category.php?slug=men') ?>" class="tt-nav-link <?= $activeNav === 'men' ? 'active' : '' ?>">Men</a></li>
                    <li><a href="<?= base_url('client/category.php?slug=women') ?>" class="tt-nav-link <?= $activeNav === 'women' ? 'active' : '' ?>">Women</a></li>
                    <li><a href="<?= base_url('client/category.php?slug=child') ?>" class="tt-nav-link <?= $activeNav === 'child' ? 'active' : '' ?>">Kids</a></li>
                    
                    <!-- Collections Dropdown -->
                    <li class="tt-nav-dropdown">
                        <a href="<?= base_url('client/products.php') ?>" class="tt-nav-link <?= $activeNav === 'collections' ? 'active' : '' ?>">
                            Collections <i class="fas fa-chevron-down" style="font-size: 10px; margin-left: 2px;"></i>
                        </a>
                        <div class="tt-dropdown-menu">
                            <a href="<?= base_url('client/products.php?sort=newest') ?>" class="tt-dropdown-link">
                                <i class="fas fa-sparkles" style="color: var(--tt-gold); font-size: 12px;"></i> New Arrivals
                            </a>
                            <a href="<?= base_url('client/category.php?slug=women') ?>" class="tt-dropdown-link">
                                <i class="fas fa-female" style="color: var(--tt-gold); font-size: 12px;"></i> Women's Haute Couture
                            </a>
                            <a href="<?= base_url('client/category.php?slug=men') ?>" class="tt-dropdown-link">
                                <i class="fas fa-male" style="color: var(--tt-gold); font-size: 12px;"></i> Men's Royal Wardrobe
                            </a>
                            <a href="<?= base_url('client/category.php?slug=child') ?>" class="tt-dropdown-link">
                                <i class="fas fa-child" style="color: var(--tt-gold); font-size: 12px;"></i> Kids Festive Edit
                            </a>
                        </div>
                    </li>
                    <li><a href="<?= base_url('client/about.php') ?>" class="tt-nav-link <?= $activeNav === 'about' ? 'active' : '' ?>">About</a></li>
                </ul>

                <!-- Mobile Hamburger Button -->
                <button type="button" class="tt-hamburger-btn" onclick="toggleMobileDrawer(true)" aria-label="Open menu">
                    <span class="tt-hamburger-bar"></span>
                    <span class="tt-hamburger-bar"></span>
                    <span class="tt-hamburger-bar"></span>
                </button>
            </nav>

            <!-- Center: Brand Logo & Tagline -->
            <a href="<?= base_url('client/index.php') ?>" class="tt-brand">
                <img src="<?= asset('assets/images/logo.jpg') ?>" alt="Thread & Tale" class="tt-brand-logo">
                <span class="tt-brand-title">Thread &amp; Tale</span>
                <span class="tt-brand-subtitle">Fashion Stories For Every You</span>
            </a>

            <!-- Right: Action Icons (Search, Wishlist, Account, Bag) -->
            <div class="tt-actions">
                <!-- Search Button (Opens Fullscreen Live Search) -->
                <button type="button" class="tt-action-btn" onclick="openSearchOverlay()" aria-label="Search Catalog" title="Search">
                    <i class="fas fa-search"></i>
                </button>

                <!-- Wishlist Button -->
                <a href="<?= base_url('client/products.php') ?>" class="tt-action-btn" aria-label="Wishlist" title="Wishlist">
                    <i class="far fa-heart"></i>
                    <span class="tt-badge-count" id="headerWishlistCount" style="display: none;">0</span>
                </a>

                <!-- Account / Authentication Modal -->
                <button type="button" class="tt-action-btn" onclick="openAtelierAuthModal()" aria-label="Account Login" title="Account">
                    <i class="far fa-user"></i>
                </button>

                <!-- Cart Button (Opens Slide-In Drawer) -->
                <button type="button" class="tt-action-btn" onclick="openCartDrawer()" aria-label="Shopping Bag" title="Shopping Bag">
                    <i class="fas fa-shopping-bag"></i>
                    <span class="tt-badge-count tt-cart-badge" id="headerCartCount" style="display: none;">0</span>
                </button>
            </div>
        </div>
    </div>
</header>

<!-- ==============================================================================
     3. LIVE SEARCH OVERLAY
     ============================================================================== -->
<div class="tt-search-overlay" id="ttSearchOverlay" onclick="if(event.target === this) closeSearchOverlay();" role="dialog" aria-modal="true" aria-label="Live Search">
    <div class="tt-search-card">
        <div class="tt-search-input-wrap">
            <i class="fas fa-search"></i>
            <input type="text" id="ttLiveSearchInput" class="tt-search-input" placeholder="Search kurtis, royal suits, silks, blazers..." autocomplete="off">
            <button type="button" class="tt-search-close" onclick="closeSearchOverlay()" aria-label="Close search">&times;</button>
        </div>
        <div class="tt-search-results" id="ttSearchResults">
            <div style="padding: 24px; text-align: center; color: var(--tt-muted); font-size: 13px;">
                Type at least 2 characters to explore the collection...
            </div>
        </div>
    </div>
</div>

<!-- ==============================================================================
     4. MOBILE HAMBURGER SLIDE-IN DRAWER
     ============================================================================== -->
<div class="tt-drawer-backdrop" id="ttMobileNavBackdrop" onclick="toggleMobileDrawer(false)"></div>
<div class="tt-cart-drawer" id="ttMobileNavDrawer" style="left: 0; right: auto; transform: translateX(-100%);">
    <div class="tt-drawer-header">
        <div class="tt-drawer-title">
            <span>Explore Thread &amp; Tale</span>
        </div>
        <button type="button" class="tt-drawer-close" onclick="toggleMobileDrawer(false)">&times;</button>
    </div>
    <div class="tt-drawer-body">
        <ul style="list-style: none; display: flex; flex-direction: column; gap: 16px; padding: 20px 0;">
            <li><a href="<?= base_url('client/index.php') ?>" style="font-weight: 600; font-size: 16px; text-transform: uppercase;">Home</a></li>
            <li><a href="<?= base_url('client/category.php?slug=men') ?>" style="font-weight: 600; font-size: 16px; text-transform: uppercase;">Men</a></li>
            <li><a href="<?= base_url('client/category.php?slug=women') ?>" style="font-weight: 600; font-size: 16px; text-transform: uppercase;">Women</a></li>
            <li><a href="<?= base_url('client/category.php?slug=child') ?>" style="font-weight: 600; font-size: 16px; text-transform: uppercase;">Kids</a></li>
            <li><a href="<?= base_url('client/products.php') ?>" style="font-weight: 600; font-size: 16px; text-transform: uppercase;">All Collections</a></li>
            <li><a href="<?= base_url('client/about.php') ?>" style="font-weight: 600; font-size: 16px; text-transform: uppercase;">About Atelier</a></li>
        </ul>
        <div style="margin-top: 32px; padding-top: 24px; border-top: 1px solid var(--tt-border);">
            <button type="button" onclick="toggleMobileDrawer(false); openAtelierAuthModal();" class="tt-btn-gold" style="width: 100%; justify-content: center;">
                <i class="far fa-user"></i> My Account / Login
            </button>
        </div>
    </div>
</div>

<?php
// Include QuickView Modal & Cart Drawer Components
require_once __DIR__ . '/components/quickview_and_drawer.php';
?>
