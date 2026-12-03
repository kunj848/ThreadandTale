<?php
// Central Client Header — Preserves original Thread & Tale Logo and Navigation Structure
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/services/ProductService.php';
require_once dirname(__DIR__, 2) . '/services/UserAuthService.php';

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
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" crossorigin="anonymous" referrerpolicy="no-referrer">
    
    <!-- Central Luxury Theme Stylesheet -->
    <link rel="stylesheet" href="<?= asset('assets/css/theme-luxury.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/stylekart.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/animations.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/luxury-3d-redesign.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/brand-system.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/tt-motion.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/tt-search.css') ?>">

    <!-- Google Identity Services (GIS) Library -->
    <script src="https://accounts.google.com/gsi/client" async defer></script>

    <!-- Base URL, CSRF Token & Global Client Authentication Context -->
    <?php
        $headerUser = class_exists('UserAuthService') ? UserAuthService::user() : null;
        $headerCsrf = function_exists('tt_csrf_token') ? tt_csrf_token() : csrf_token();
    ?>
    <meta name="csrf-token" content="<?= e($headerCsrf) ?>">
    <script>
        window.BASE_URL = "<?= rtrim(base_url(), '/') ?>";
        window.TT_CSRF_TOKEN = <?= json_encode($headerCsrf) ?>;
        window.IS_USER_LOGGED_IN = <?= !empty($headerUser) ? 'true' : 'false' ?>;
        window.LOGGED_IN_USER_EMAIL = <?= !empty($headerUser['email']) ? json_encode($headerUser['email']) : 'null' ?>;
        window.LOGGED_IN_USER_UID = <?= !empty($headerUser['customer_uid']) ? json_encode($headerUser['customer_uid']) : 'null' ?>;
        (function() {
            if (typeof window.fetch !== 'function' || !window.TT_CSRF_TOKEN) return;
            var origFetch = window.fetch.bind(window);
            window.fetch = function(input, init) {
                init = init ? Object.assign({}, init) : {};
                var method = (init.method || (input && input.method) || 'GET').toUpperCase();
                if (method === 'POST' || method === 'PUT' || method === 'PATCH' || method === 'DELETE') {
                    try {
                        var urlStr = typeof input === 'string' ? input : (input && input.url ? input.url : '');
                        var parsed = new URL(urlStr, window.location.origin);
                        if (parsed.origin === window.location.origin) {
                            var headers = new Headers(init.headers || (input && input.headers) || {});
                            if (!headers.has('X-CSRF-Token')) {
                                headers.set('X-CSRF-Token', window.TT_CSRF_TOKEN);
                            }
                            init.headers = headers;
                        }
                    } catch (e) {}
                }
                return origFetch(input, init);
            };
        })();
    </script>

    <!-- Theme & Accessibility Loader (No Flash, Respects System Preference) -->
    <script>
        (function() {
            try {
                let savedTheme = localStorage.getItem('tt_theme');
                if (!savedTheme) {
                    savedTheme = (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches) ? 'dark' : 'light';
                }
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
<div class="top-promo-bar" style="background: rgba(14, 8, 5, 0.95); border-bottom: 1px solid rgba(212, 175, 55, 0.2); padding: 0.45rem 0; font-size: 0.8rem; color: #D4C7B8;">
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
<header class="main-header" id="mainHeaderElement">
    <div class="container">
        <div class="header-inner" style="display: flex; align-items: center; justify-content: space-between; padding: 0.85rem 0;">
            
            <div style="display: flex; align-items: center; gap: 1rem;">
                <!-- Left Sidebar Toggle Hamburger Button (Mobile & Responsive) -->
                <button type="button" class="mobile-menu-btn" onclick="openLeftSidebarMenu()" style="cursor: pointer;" title="Open Menu" aria-label="Open Left Navigation Menu">
                    <i class="fas fa-bars"></i>
                </button>

                <!-- Brand Logo (Original Logo Unchanged) -->
                <a href="<?= base_url('client/index.php') ?>" class="brand-logo" style="display: flex; align-items: center; gap: 0.75rem; text-decoration: none;">
                    <img src="<?= asset('assets/images/logo.jpg') ?>" alt="Thread & Tale Logo" class="brand-logo-img" style="width: 44px; height: 44px; border-radius: 50%; border: 1.5px solid var(--tt-accent-primary); object-fit: cover;">
                    <div class="brand-text-block">
                        <div class="brand-name" style="font-size: 1.35rem; font-weight: 700; letter-spacing: 0.05em; line-height: 1.1;">Thread &amp; Tale</div>
                        <div class="brand-tagline" style="font-size: 0.65rem; letter-spacing: 0.15em; text-transform: uppercase; font-weight: 600;">Haute Couture</div>
                    </div>
                </a>
            </div>

            <!-- Navigation Links (Home, About, Collections <Men, Women, Child>) -->
            <nav class="nav-menu-wrap" aria-label="Primary Navigation">
                <ul class="nav-menu" style="display: flex; align-items: center; gap: 1.5rem; list-style: none; margin: 0; padding: 0;">
                    <li>
                        <a href="<?= base_url('client/index.php') ?>" class="nav-item-link <?= $activeNav === 'home' ? 'active' : '' ?>" style="display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.45rem 1rem; border-radius: var(--tt-radius-full); font-weight: 500; text-decoration: none;">
                            <i class="fas fa-home" style="font-size: 0.85rem;"></i> Home
                        </a>
                    </li>
                    <li><a href="<?= base_url('client/about.php') ?>" class="nav-item-link <?= $activeNav === 'about' ? 'active' : '' ?>" style="text-decoration: none; font-weight: 500;">About</a></li>
                    
                    <!-- Collections Dropdown with Direct Men, Women, Child Options -->
                    <li class="nav-dropdown-item" style="position: relative;" onmouseenter="var d=this.querySelector('.nav-submenu-dropdown'); if(d) d.style.display='block';" onmouseleave="var d=this.querySelector('.nav-submenu-dropdown'); if(d) d.style.display='none';">
                        <a href="<?= base_url('client/products.php') ?>" class="nav-item-link <?= $activeNav === 'collections' ? 'active' : '' ?>" style="text-decoration: none; font-weight: 500; display: inline-flex; align-items: center; gap: 0.35rem; cursor: pointer;">
                            Collections <i class="fas fa-chevron-down" style="font-size: 0.7rem;"></i>
                        </a>
                        <ul class="nav-submenu-dropdown" style="display: none; position: absolute; top: 100%; left: 0; border-radius: 14px; padding: 10px 0; min-width: 210px; list-style: none; z-index: 9999;">
                            <li><a href="<?= base_url('client/category.php?slug=men') ?>" style="display: flex; align-items: center; gap: 10px; padding: 10px 18px; text-decoration: none; font-size: 0.88rem; font-weight: 600;"><i class="fas fa-male" style="width: 16px;"></i> Men (Formal Suits)</a></li>
                            <li><a href="<?= base_url('client/category.php?slug=women') ?>" style="display: flex; align-items: center; gap: 10px; padding: 10px 18px; text-decoration: none; font-size: 0.88rem; font-weight: 600;"><i class="fas fa-female" style="width: 16px;"></i> Women (Traditional)</a></li>
                            <li><a href="<?= base_url('client/category.php?slug=child') ?>" style="display: flex; align-items: center; gap: 10px; padding: 10px 18px; text-decoration: none; font-size: 0.88rem; font-weight: 600;"><i class="fas fa-child" style="width: 16px;"></i> Child (Festive Wear)</a></li>
                            <li style="border-top: 1px solid var(--tt-border-color); margin-top: 6px; padding-top: 6px;"><a href="<?= base_url('client/products.php') ?>" style="display: flex; align-items: center; gap: 10px; padding: 8px 18px; text-decoration: none; font-size: 0.82rem; font-weight: 700;"><i class="fas fa-th-large" style="width: 16px;"></i> View All Collections</a></li>
                        </ul>
                    </li>
                    <li>
                        <a href="<?= base_url('client/track-order.php') ?>" class="nav-item-link <?= $activeNav === 'track' ? 'active' : '' ?>" style="text-decoration: none; font-weight: 500; display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.45rem 1rem; border-radius: var(--tt-radius-full);">
                            <i class="fas fa-truck" style="font-size: 0.85rem;"></i> Track Order
                        </a>
                    </li>
                    <li>
                        <a href="<?= base_url('client/contact.php') ?>" class="nav-item-link <?= $activeNav === 'contact' ? 'active' : '' ?>" style="text-decoration: none; font-weight: 500; display: inline-flex; align-items: center; gap: 0.4rem; padding: 0.45rem 1rem; border-radius: var(--tt-radius-full);">
                            <i class="far fa-envelope" style="font-size: 0.85rem;"></i> Contact Us
                        </a>
                    </li>
                </ul>
            </nav>

            <!-- Small Search Bar Icon / Input Form with Live Product Search -->
            <form action="<?= base_url('client/search.php') ?>" method="GET" id="ttHeaderSearchForm" class="search-wrapper" style="position: relative; width: 220px;" role="search">
                <button type="submit" class="tt-search-submit-btn search-icon" aria-label="Search Catalog" title="Search Catalog">
                    <i class="fas fa-search"></i>
                </button>
                <input type="text" name="q" id="ttHeaderSearchInput" placeholder="Search products..." value="<?= e($_GET['q'] ?? '') ?>" autocomplete="off" style="width: 100%; padding: 0.5rem 2rem 0.5rem 2.2rem; border-radius: var(--tt-radius-full); font-size: 0.85rem; outline: none;" aria-label="Search Catalog" aria-autocomplete="list" aria-controls="ttHeaderSearchDropdown">
                <button type="button" id="ttHeaderSearchClear" class="tt-search-clear-btn" aria-label="Clear search" title="Clear">
                    <i class="fas fa-times"></i>
                </button>
                <div id="ttHeaderSearchDropdown" class="tt-header-search-dropdown" role="listbox" aria-label="Product search results"></div>
            </form>

            <!-- Actions Controls: Theme Toggle, User Profile, Checkout & Cart -->
            <div class="header-actions" style="display: flex; align-items: center; gap: 0.85rem;">
                <!-- Luxury Light / Dark Mode Toggle Button with Micro-Interactions -->
                <button type="button" id="clientThemeToggleBtn" onclick="toggleClientTheme()" class="theme-toggle-btn" title="Toggle Dark / Light Mode" aria-label="Toggle Dark / Light Mode">
                    <span class="theme-icon-container">
                        <i class="fas fa-sun" id="themeToggleSunIcon"></i>
                        <i class="fas fa-moon" id="themeToggleMoonIcon"></i>
                    </span>
                    <span class="theme-btn-halo"></span>
                </button>
                <!-- User Profile Option (Shows User Email/Name when logged in with Interactive Dropdown) -->
                <?php 
                $isHeaderLoggedIn = !empty($headerUser);
                if ($isHeaderLoggedIn): 
                    // Always prioritize showing the user's registered Email Address in the header pill
                    if (!empty($headerUser['email'])) {
                        $displayUserLabel = $headerUser['email'];
                    } elseif (!empty($headerUser['username'])) {
                        $displayUserLabel = $headerUser['username'];
                    } elseif (!empty($headerUser['customer_uid'])) {
                        $displayUserLabel = $headerUser['customer_uid'];
                    } else {
                        $displayUserLabel = 'Patron';
                    }
                    $userInitial = strtoupper(substr($displayUserLabel ?: 'U', 0, 1));
                ?>
                    <div class="user-profile-dropdown-wrapper" style="position: relative;">
                        <button type="button" class="user-pill-btn" style="border-radius: 50px; padding: 5px 12px; display: inline-flex; align-items: center; gap: 8px; cursor: pointer; font-family: inherit; font-size: 0.88rem; font-weight: 700; transition: all 0.25s;" title="Atelier Account: <?= e($displayUserLabel) ?>">
                            <span class="user-avatar-badge" style="width: 26px; height: 26px; border-radius: 50%; background: linear-gradient(135deg, #F5D77F 0%, #D4AF37 100%); color: #120C08; display: inline-flex; align-items: center; justify-content: center; font-size: 0.8rem; font-weight: 800; box-shadow: 0 2px 6px rgba(0,0,0,0.3);">
                                <?= $userInitial ?>
                            </span>
                            <span class="user-pill-email" style="max-width: 140px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-weight: 600;">
                                <?= e($displayUserLabel) ?>
                            </span>
                            <i class="fas fa-chevron-down" style="font-size: 0.65rem; color: #ECC880; transition: transform 0.2s;"></i>
                        </button>
                        
                        <!-- Premium Frosted Glass Dropdown Menu -->
                        <div class="user-profile-menu">
                            <div style="padding: 10px 16px 8px; border-bottom: 1px solid rgba(212,175,55,0.2); margin-bottom: 4px;">
                                <div class="dropdown-signed-label" style="font-size: 0.72rem; color: #ECC880; text-transform: uppercase; letter-spacing: 0.08em; font-weight: 700;">Signed in as</div>
                                <div class="dropdown-user-email" style="font-size: 0.86rem; color: #FAF5EE; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;"><?= e($displayUserLabel) ?></div>
                                <?php if (!empty($headerUser['customer_uid']) && $displayUserLabel !== $headerUser['customer_uid']): ?>
                                    <div style="font-size: 0.72rem; color: #ECC880; margin-top: 3px; font-weight: 600;">ID: <?= e($headerUser['customer_uid']) ?></div>
                                <?php endif; ?>
                            </div>
                            
                            <a href="<?= base_url('client/profile.php') ?>" class="user-menu-link" style="display: flex; align-items: center; gap: 10px; padding: 10px 18px; color: #FAF5EE; text-decoration: none; font-size: 0.88rem; font-weight: 600; transition: background 0.15s;">
                                <i class="fas fa-user-circle" style="color: #ECC880; width: 16px; font-size: 1rem;"></i> My Profile
                            </a>
                            
                            <a href="<?= base_url('client/profile.php#wishlist') ?>" class="user-menu-link" style="display: flex; align-items: center; gap: 10px; padding: 10px 18px; color: #FAF5EE; text-decoration: none; font-size: 0.88rem; font-weight: 600; transition: background 0.15s;">
                                <i class="fas fa-heart" style="color: #E11D48; width: 16px; font-size: 1rem;"></i> My Wishlist
                            </a>

                            <a href="<?= base_url('client/profile.php#orders') ?>" class="user-menu-link" style="display: flex; align-items: center; gap: 10px; padding: 10px 18px; color: #FAF5EE; text-decoration: none; font-size: 0.88rem; font-weight: 600; transition: background 0.15s;">
                                <i class="fas fa-shopping-bag" style="color: #ECC880; width: 16px; font-size: 1rem;"></i> My Orders
                            </a>

                            <a href="<?= base_url('client/checkout.php') ?>" class="user-menu-link" style="display: flex; align-items: center; gap: 10px; padding: 10px 18px; color: #FAF5EE; text-decoration: none; font-size: 0.88rem; font-weight: 600; transition: background 0.15s;">
                                <i class="fas fa-credit-card" style="color: #ECC880; width: 16px; font-size: 1rem;"></i> View Salon Bag
                            </a>

                            <div style="border-top: 1px solid rgba(212,175,55,0.2); margin: 6px 0;"></div>

                            <a href="javascript:void(0)" onclick="confirmAtelierLogout()" class="user-menu-logout" style="display: flex; align-items: center; gap: 10px; padding: 10px 18px; color: #EF4444; text-decoration: none; font-size: 0.88rem; font-weight: 700; transition: background 0.15s;">
                                <i class="fas fa-sign-out-alt" style="color: #EF4444; width: 16px; font-size: 1rem;"></i> Sign Out
                            </a>
                        </div>
                    </div>
                <?php else: ?>
                    <!-- Guest Profile Icon with Dynamic Client Fallback -->
                    <div id="headerGuestProfileWrap" style="display: inline-flex; align-items: center;">
                        <a href="<?= base_url('client/profile.php') ?>" onclick="if(typeof openAtelierAuthModal === 'function' && !window.IS_USER_LOGGED_IN){ openAtelierAuthModal(); return false; }" class="client-auth-trigger-btn" style="color: #FAF5EE; text-decoration: none; font-size: 1.1rem; display: flex; align-items: center; gap: 6px;" title="User Profile / Sign In" aria-label="User Profile">
                            <i class="far fa-user"></i>
                            <span style="font-size: 0.82rem; font-weight: 600; color: #D4C7B8; display: none;" class="profile-label">Profile</span>
                        </a>
                    </div>
                    <!-- Instant Client-Side Fallback Pill if Session Cookie was Restored -->
                    <script>
                        (function() {
                            try {
                                const activeUser = localStorage.getItem('tt_user_email');
                                if (activeUser && activeUser.includes('@') && !window.IS_USER_LOGGED_IN) {
                                    const guestWrap = document.getElementById('headerGuestProfileWrap');
                                    if (guestWrap) {
                                        const initial = activeUser.charAt(0).toUpperCase();
                                        const cleanEmail = activeUser.replace(/</g, '&lt;').replace(/>/g, '&gt;');
                                        guestWrap.innerHTML = `
                                            <div class="user-profile-dropdown-wrapper" style="position: relative;">
                                                <button type="button" class="user-pill-btn" style="border-radius: 50px; padding: 5px 12px; display: inline-flex; align-items: center; gap: 8px; cursor: pointer; font-family: inherit; font-size: 0.88rem; font-weight: 700; transition: all 0.25s;" title="Atelier Account: ${cleanEmail}">
                                                    <span class="user-avatar-badge" style="width: 26px; height: 26px; border-radius: 50%; background: linear-gradient(135deg, #F5D77F 0%, #D4AF37 100%); color: #120C08; display: inline-flex; align-items: center; justify-content: center; font-size: 0.8rem; font-weight: 800; box-shadow: 0 2px 6px rgba(0,0,0,0.3);">
                                                        ${initial}
                                                    </span>
                                                    <span class="user-pill-email" style="max-width: 140px; white-space: nowrap; overflow: hidden; text-overflow: ellipsis; font-weight: 600;">
                                                        ${cleanEmail}
                                                    </span>
                                                    <i class="fas fa-chevron-down" style="font-size: 0.65rem; color: #ECC880; transition: transform 0.2s;"></i>
                                                </button>
                                                <div class="user-profile-menu">
                                                    <div style="padding: 10px 16px 8px; border-bottom: 1px solid rgba(212,175,55,0.2); margin-bottom: 4px;">
                                                        <div class="dropdown-signed-label" style="font-size: 0.72rem; color: #ECC880; text-transform: uppercase; letter-spacing: 0.08em; font-weight: 700;">Signed in as</div>
                                                        <div class="dropdown-user-email" style="font-size: 0.86rem; color: #FAF5EE; font-weight: 700; white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${cleanEmail}</div>
                                                    </div>
                                                    <a href="${window.BASE_URL}/client/profile.php" class="user-menu-link" style="display: flex; align-items: center; gap: 10px; padding: 10px 18px; color: #FAF5EE; text-decoration: none; font-size: 0.88rem; font-weight: 600;">
                                                        <i class="fas fa-user-circle" style="color: #ECC880; width: 16px; font-size: 1rem;"></i> My Profile
                                                    </a>
                                                    <a href="${window.BASE_URL}/client/profile.php#orders" class="user-menu-link" style="display: flex; align-items: center; gap: 10px; padding: 10px 18px; color: #FAF5EE; text-decoration: none; font-size: 0.88rem; font-weight: 600;">
                                                        <i class="fas fa-shopping-bag" style="color: #ECC880; width: 16px; font-size: 1rem;"></i> My Orders
                                                    </a>
                                                    <div style="border-top: 1px solid rgba(212,175,55,0.2); margin: 6px 0;"></div>
                                                    <a href="javascript:void(0)" onclick="confirmAtelierLogout()" class="user-menu-logout" style="display: flex; align-items: center; gap: 10px; padding: 10px 18px; color: #EF4444; text-decoration: none; font-size: 0.88rem; font-weight: 700;">
                                                        <i class="fas fa-sign-out-alt" style="color: #EF4444; width: 16px; font-size: 1rem;"></i> Sign Out
                                                    </a>
                                                </div>
                                            </div>
                                        `;
                                    }
                                }
                            } catch(e) {}
                        })();
                    </script>
                <?php endif; ?>

                <!-- Checkout / Shopping Bag Option -->
                <a href="<?= base_url('client/checkout.php') ?>" class="header-checkout-btn" style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; background: rgba(212,175,55,0.15); border: 1px solid #C5A059; border-radius: 50px; color: #ECC880; font-size: 0.82rem; font-weight: 700; text-decoration: none;" title="Checkout" aria-label="Proceed to Checkout">
                    <i class="fas fa-credit-card"></i>
                    <span>Checkout</span>
                </a>

                <!-- Wishlist Heart Icon with Live Server Badge -->
                <a href="<?= base_url('client/profile.php#wishlist') ?>" class="header-cart-icon header-wishlist-icon" id="headerWishlistIconWrap" style="color: #FAF5EE; text-decoration: none; position: relative; font-size: 1.08rem;" title="My Wishlist" aria-label="My Wishlist">
                    <i class="far fa-heart"></i>
                    <span id="headerWishlistCount" style="position: absolute; top: -6px; right: -8px; background: #E11D48; color: #FFFFFF; font-size: 0.65rem; font-weight: 800; width: 17px; height: 17px; border-radius: 50%; display: none; align-items: center; justify-content: center;">0</span>
                </a>

                <!-- Cart Bag Icon with Live Badge -->
                <a href="<?= base_url('client/cart.php') ?>" class="header-cart-icon" id="headerCartIconWrap" style="color: #FAF5EE; text-decoration: none; position: relative; font-size: 1.15rem;" title="Shopping Bag" aria-label="Shopping Bag">
                    <i class="fas fa-shopping-bag"></i>
                    <span id="headerCartCount" style="position: absolute; top: -6px; right: -8px; background: #C5A059; color: #140727; font-size: 0.65rem; font-weight: 700; width: 16px; height: 16px; border-radius: 50%; display: flex; align-items: center; justify-content: center;">0</span>
                </a>
            </div>
        </div>
    </div>
</header>

<script>
// Universal User-Isolated CartStore for Thread & Tale Atelier
if (!window.CartStore || !window.CartStore.getStorageKey) {
    window.CartStore = {
        BASE_STORAGE_KEY: 'tt_shopping_cart',
        getStorageKey: function() {
            try {
                const activeUser = localStorage.getItem('tt_active_cart_user');
                return activeUser ? `tt_shopping_cart_${activeUser}` : this.BASE_STORAGE_KEY;
            } catch (e) {
                return this.BASE_STORAGE_KEY;
            }
        },
        getItems: function() {
            try {
                const data = localStorage.getItem(this.getStorageKey());
                return data ? JSON.parse(data) : [];
            } catch (e) { return []; }
        },
        saveItems: function(items) {
            try { localStorage.setItem(this.getStorageKey(), JSON.stringify(items)); } catch(e){}
            this.updateBadges();
        },
        migrateGuestCart: function(userEmail) {
            if (!userEmail) return;
            const normalizedEmail = String(userEmail).toLowerCase().trim();
            const guestKey = this.BASE_STORAGE_KEY;
            const userKey = `tt_shopping_cart_${normalizedEmail}`;

            try {
                const guestRaw = localStorage.getItem(guestKey);
                let guestItems = guestRaw ? JSON.parse(guestRaw) : [];
                if (!Array.isArray(guestItems)) guestItems = [];

                if (guestItems.length > 0) {
                    const userRaw = localStorage.getItem(userKey);
                    let userItems = userRaw ? JSON.parse(userRaw) : [];
                    if (!Array.isArray(userItems)) userItems = [];

                    guestItems.forEach(gItem => {
                        const existingIdx = userItems.findIndex(u =>
                            String(u.id) === String(gItem.id) &&
                            String(u.size || 'M').toUpperCase() === String(gItem.size || 'M').toUpperCase() &&
                            String(u.color || '').toLowerCase() === String(gItem.color || '').toLowerCase()
                        );
                        if (existingIdx >= 0) {
                            userItems[existingIdx].quantity = (parseInt(userItems[existingIdx].quantity) || 1) + (parseInt(gItem.quantity) || 1);
                        } else {
                            userItems.push(gItem);
                        }
                    });

                    localStorage.setItem(userKey, JSON.stringify(userItems));
                    localStorage.removeItem(guestKey);
                }
                localStorage.setItem('tt_active_cart_user', normalizedEmail);
            } catch (e) {
                console.warn('Cart migration error:', e);
            }
            this.updateBadges();
        },
        clear: function() {
            try {
                localStorage.removeItem(this.getStorageKey());
                localStorage.removeItem(this.BASE_STORAGE_KEY);
                localStorage.removeItem('tt_cart_checkout_data');
            } catch (e) {}
            this.updateBadges();
        },
        getCount: function() {
            return this.getItems().reduce((sum, i) => sum + (parseInt(i.quantity) || 1), 0);
        },
        updateBadges: function() {
            const count = this.getCount();
            const hb = document.getElementById('headerCartCount');
            const bb = document.getElementById('bottomCartCount');
            [hb, bb].forEach(b => {
                if (!b) return;
                b.innerText = count;
                b.style.display = count > 0 ? 'inline-flex' : 'none';
            });
        }
    };
}
document.addEventListener('DOMContentLoaded', function() {
    if (window.CartStore) window.CartStore.updateBadges();
});
</script>

<!-- ==============================================================================
     PREMIUM LUXURY LEFT SIDEBAR DRAWER (REPLACING OLD BOTTOM NAV)
     ============================================================================== -->
<div id="leftSidebarBackdrop" onclick="closeLeftSidebarMenu()" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.7); backdrop-filter: blur(8px); z-index: 99998; opacity: 0; transition: opacity 0.3s ease;"></div>

<aside id="leftSidebarMenu" style="position: fixed; top: 0; left: -320px; width: 300px; height: 100vh; background: #140E0A; border-right: 1.5px solid rgba(212, 175, 55, 0.4); box-shadow: 10px 0 40px rgba(0,0,0,0.8); z-index: 99999; display: flex; flex-direction: column; justify-content: space-between; padding: 24px; transition: left 0.35s cubic-bezier(0.16, 1, 0.3, 1);">
    <div>
        <!-- Sidebar Header with Brand & Prominent Close Button -->
        <div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid rgba(212,175,55,0.25); padding-bottom: 16px; margin-bottom: 24px;">
            <div style="display: flex; align-items: center; gap: 10px;">
                <img src="<?= asset('assets/images/logo.jpg') ?>" alt="Logo" style="width: 36px; height: 36px; border-radius: 50%; border: 1.5px solid #C5A059; object-fit: cover;">
                <div>
                    <div style="font-family: var(--tt-font-heading); font-size: 1.15rem; font-weight: 700; color: #FAF5EE;">Thread &amp; Tale</div>
                    <div style="font-size: 0.62rem; color: #C5A059; letter-spacing: 0.15em; text-transform: uppercase;">Haute Couture</div>
                </div>
            </div>
            <button type="button" onclick="closeLeftSidebarMenu()" class="sidebar-close-btn" style="width: 40px; height: 40px; border-radius: 50%; background: rgba(212,175,55,0.18); border: 1.5px solid #ECC880; color: #ECC880; font-size: 1.15rem; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.25s ease;" title="Close Menu" aria-label="Close Left Navigation Menu">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- Navigation Links -->
        <ul style="list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 8px;">
            <li>
                <a href="<?= base_url('client/index.php') ?>" style="display: flex; align-items: center; gap: 12px; padding: 10px 16px; border-radius: 12px; background: rgba(212,175,55,0.12); color: #ECC880; font-weight: 600; text-decoration: none;">
                    <i class="fas fa-home" style="width: 18px;"></i> Home
                </a>
            </li>
            <li>
                <a href="<?= base_url('client/about.php') ?>" style="display: flex; align-items: center; gap: 12px; padding: 10px 16px; border-radius: 12px; color: #D4C7B8; font-weight: 500; text-decoration: none;">
                    <i class="fas fa-info-circle" style="width: 18px;"></i> About Us
                </a>
            </li>
            <li style="border-top: 1px solid rgba(212,175,55,0.15); margin-top: 8px; padding-top: 8px;">
                <div style="font-size: 0.72rem; letter-spacing: 0.15em; color: #ECC880; text-transform: uppercase; font-weight: 700; padding: 4px 16px 8px;">COLLECTIONS</div>
            </li>
            <li>
                <a href="<?= base_url('client/category.php?slug=men') ?>" style="display: flex; align-items: center; gap: 12px; padding: 10px 16px; border-radius: 12px; color: #D4C7B8; font-weight: 500; text-decoration: none;">
                    <i class="fas fa-male" style="width: 18px; color: #ECC880;"></i> Men (Formal Suits)
                </a>
            </li>
            <li>
                <a href="<?= base_url('client/category.php?slug=women') ?>" style="display: flex; align-items: center; gap: 12px; padding: 10px 16px; border-radius: 12px; color: #D4C7B8; font-weight: 500; text-decoration: none;">
                    <i class="fas fa-female" style="width: 18px; color: #ECC880;"></i> Women (Traditional)
                </a>
            </li>
            <li>
                <a href="<?= base_url('client/category.php?slug=child') ?>" style="display: flex; align-items: center; gap: 12px; padding: 10px 16px; border-radius: 12px; color: #D4C7B8; font-weight: 500; text-decoration: none;">
                    <i class="fas fa-child" style="width: 18px; color: #ECC880;"></i> Child (Kids Clothes)
                </a>
            </li>
            <li>
                <a href="<?= base_url('client/products.php') ?>" style="display: flex; align-items: center; gap: 12px; padding: 10px 16px; border-radius: 12px; color: #D4C7B8; font-weight: 500; text-decoration: none;">
                    <i class="fas fa-th-large" style="width: 18px; color: #ECC880;"></i> All Collections
                </a>
            </li>
            <li style="border-top: 1px solid rgba(212,175,55,0.15); margin-top: 8px; padding-top: 8px;"></li>
            <li>
                <a href="<?= base_url('client/cart.php') ?>" style="display: flex; align-items: center; gap: 12px; padding: 10px 16px; border-radius: 12px; color: #D4C7B8; font-weight: 500; text-decoration: none;">
                    <i class="fas fa-shopping-bag" style="width: 18px;"></i> Shopping Cart
                </a>
            </li>
            <li>
                <a href="<?= base_url('client/profile.php#wishlist') ?>" style="display: flex; align-items: center; gap: 12px; padding: 10px 16px; border-radius: 12px; color: #D4C7B8; font-weight: 500; text-decoration: none;">
                    <i class="fas fa-heart" style="width: 18px; color: #E11D48;"></i> My Wishlist
                </a>
            </li>
            <li>
                <a href="<?= base_url('client/profile.php') ?>" style="display: flex; align-items: center; gap: 12px; padding: 10px 16px; border-radius: 12px; color: #D4C7B8; font-weight: 500; text-decoration: none;">
                    <i class="fas fa-user" style="width: 18px;"></i> My Profile
                </a>
            </li>
            <li>
                <a href="<?= base_url('client/track-order.php') ?>" style="display: flex; align-items: center; gap: 12px; padding: 10px 16px; border-radius: 12px; color: #D4C7B8; font-weight: 500; text-decoration: none;">
                    <i class="fas fa-truck" style="width: 18px; color: #ECC880;"></i> Track Order
                </a>
            </li>
            <li>
                <a href="<?= base_url('client/contact.php') ?>" style="display: flex; align-items: center; gap: 12px; padding: 10px 16px; border-radius: 12px; color: #D4C7B8; font-weight: 500; text-decoration: none;">
                    <i class="fas fa-envelope" style="width: 18px; color: #ECC880;"></i> Contact Concierge
                </a>
            </li>
        </ul>
    </div>

    <!-- Sidebar Bottom Footer CTA -->
    <div>
        <a href="<?= base_url('client/checkout.php') ?>" style="display: flex; align-items: center; justify-content: center; gap: 8px; padding: 12px; border-radius: 50px; background: #E5B869; color: #120A05; font-weight: 700; text-decoration: none; width: 100%; box-shadow: 0 6px 20px rgba(229,184,105,0.35);">
            <i class="fas fa-credit-card"></i> Proceed to Checkout
        </a>
    </div>
</aside>

<script>
function openLeftSidebarMenu() {
    var sidebar = document.getElementById('leftSidebarMenu');
    var backdrop = document.getElementById('leftSidebarBackdrop');
    if (sidebar && backdrop) {
        backdrop.style.display = 'block';
        setTimeout(function() {
            backdrop.style.opacity = '1';
            sidebar.style.left = '0';
        }, 10);
    }
}
function closeLeftSidebarMenu() {
    var sidebar = document.getElementById('leftSidebarMenu');
    var backdrop = document.getElementById('leftSidebarBackdrop');
    if (sidebar && backdrop) {
        backdrop.style.opacity = '0';
        sidebar.style.left = '-320px';
        setTimeout(function() { backdrop.style.display = 'none'; }, 350);
    }
}
document.addEventListener('keydown', function(e) {
    if (e.key === 'Escape') {
        closeLeftSidebarMenu();
    }
});

// Global Luxury Client Dark / Light Mode Switcher with Smooth Animation
function toggleClientTheme() {
    var btn = document.getElementById('clientThemeToggleBtn');
    if (btn) {
        btn.classList.add('theme-btn-rotating');
        setTimeout(function() {
            btn.classList.remove('theme-btn-rotating');
        }, 600);
    }

    var currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
    var newTheme = currentTheme === 'dark' ? 'light' : 'dark';
    document.documentElement.setAttribute('data-theme', newTheme);
    try {
        localStorage.setItem('tt_theme', newTheme);
    } catch(e) {}
    updateThemeToggleIcons(newTheme);
}

function updateThemeToggleIcons(theme) {
    var btn = document.getElementById('clientThemeToggleBtn');
    if (btn) {
        if (theme === 'light') {
            btn.classList.add('is-light');
            btn.classList.remove('is-dark');
        } else {
            btn.classList.add('is-dark');
            btn.classList.remove('is-light');
        }
    }
}

// Sync icons on page load
document.addEventListener('DOMContentLoaded', function() {
    var currentTheme = document.documentElement.getAttribute('data-theme') || localStorage.getItem('tt_theme') || 'light';
    updateThemeToggleIcons(currentTheme);
});

</script>

<main id="main-content">
