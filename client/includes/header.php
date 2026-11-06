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
    <!-- Google Identity Services SDK -->
    <script src="https://accounts.google.com/gsi/client" async defer></script>

    <!-- Real-Time Atelier Hot Reload & Live Sync Listener -->
    <script>
        (function() {
            let currentVersion = null;
            let isSyncing = false;
            const syncUrl = (window.BASE_URL ? window.BASE_URL.replace(/\/+$/, '') : window.location.origin) + '/api/v1/sync/catalog_version.php';

            async function checkCatalogSync() {
                if (isSyncing) return;
                try {
                    const res = await fetch(syncUrl + '?t=' + Date.now(), { cache: 'no-store' });
                    if (!res.ok) return;
                    const data = await res.json();
                    if (!data || !data.version) return;

                    if (currentVersion === null) {
                        currentVersion = data.version;
                        return;
                    }

                    if (data.version !== currentVersion) {
                        isSyncing = true;
                        currentVersion = data.version;
                        console.log('⚡ [Live Sync] Catalog change detected from Atelier:', data.version);

                        // Show luxury animated sync toast
                        let toast = document.getElementById('ttLiveSyncToast');
                        if (!toast) {
                            toast = document.createElement('div');
                            toast.id = 'ttLiveSyncToast';
                            toast.innerHTML = '<i class="fas fa-sync-alt fa-spin" style="margin-right:10px; color:#C59B27; font-size:15px;"></i> <span>Live Sync: Updating Atelier Catalog...</span>';
                            toast.style.cssText = 'position:fixed; bottom:28px; right:28px; z-index:999999; background:rgba(26,18,11,0.96); color:#FBF8F3; padding:12px 22px; border-radius:50px; border:1.5px solid #C59B27; font-family:"Montserrat",sans-serif; font-size:13px; font-weight:600; box-shadow:0 12px 35px rgba(0,0,0,0.5), 0 0 20px rgba(197,155,39,0.3); display:flex; align-items:center; backdrop-filter:blur(12px); transition:all 0.3s ease;';
                            document.body.appendChild(toast);
                        }

                        // Smoothly reload page to display latest products without manual user intervention
                        setTimeout(function() {
                            window.location.reload();
                        }, 1000);
                    }
                } catch(e) {}
            }

            // Check every 3.5 seconds
            setInterval(checkCatalogSync, 3500);
            setTimeout(checkCatalogSync, 1200);
        })();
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

<?php
// Haute Couture Luxury Preloader / Splash Guard
require_once __DIR__ . '/preloader.php';
?>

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
                    <span class="header-badge" id="headerCartCount" style="display: none;">0</span>
                </a>

                <!-- Profile / Account Button (Triggers Atelier Popup) -->
                <a href="javascript:void(0)" onclick="openAtelierAuthModal()" class="user-profile-circle" title="My Profile / Account">
                    <i class="fas fa-user"></i>
                </a>
            </div>
        </div>

        <!-- Mobile Expandable Search Bar -->
        <div class="mobile-search-bar" id="mobileSearchBar">
            <form action="<?= base_url('client/search.php') ?>" method="GET" class="mobile-search-form">
                <i class="fas fa-search"></i>
                <input type="text" name="q" placeholder="Search kurtis, dresses, mens, child..." value="<?= e($_GET['q'] ?? '') ?>">
            </form>
        </div>
    </div>
</header>
