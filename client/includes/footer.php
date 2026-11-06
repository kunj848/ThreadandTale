<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
?>
<!-- Luxury Deep Espresso Footer (Exact Reference Mockup Architecture) -->
<footer class="luxury-footer">
    <div class="container">
        <div class="footer-grid">
            <!-- Brand Column -->
            <div class="footer-col-brand">
                <div class="footer-brand-header">
                    <img src="<?= asset('assets/images/logo.jpg') ?>" alt="Thread & Tale" class="footer-logo-img">
                    <div>
                        <div class="footer-brand-title">Thread &amp; Tale</div>
                        <div class="footer-brand-tagline">Fashion Stories For Every You</div>
                    </div>
                </div>
                <p class="footer-brand-desc">
                    Discover handcrafted ethnic fashion, contemporary luxury menswear, footwear and curated lifestyle accessories.
                </p>
                <div class="footer-social-links">
                    <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                    <a href="#" aria-label="Pinterest"><i class="fab fa-pinterest-p"></i></a>
                </div>
            </div>

            <!-- Quick Links -->
            <div>
                <h4 class="footer-col-heading">Quick Links</h4>
                <ul class="footer-links-list">
                    <li><a href="<?= base_url('client/index.php') ?>">Home</a></li>
                    <li><a href="<?= base_url('client/products.php') ?>">Shop Collections</a></li>
                    <li><a href="<?= base_url('client/products.php?sort=newest') ?>">New Arrivals</a></li>
                    <li><a href="<?= base_url('client/products.php') ?>">Offers</a></li>
                    <li><a href="<?= base_url('client/about.php') ?>">About Us</a></li>
                </ul>
            </div>

            <!-- Customer Care -->
            <div>
                <h4 class="footer-col-heading">Customer Care</h4>
                <ul class="footer-links-list">
                    <li><a href="#">Track Order</a></li>
                    <li><a href="#">Returns &amp; Refunds</a></li>
                    <li><a href="#">Size Guide</a></li>
                    <li><a href="#">FAQs</a></li>
                    <li><a href="<?= base_url('client/about.php') ?>">Contact Us</a></li>
                </ul>
            </div>

            <!-- Collections -->
            <div>
                <h4 class="footer-col-heading">Collections</h4>
                <ul class="footer-links-list">
                    <li><a href="<?= base_url('client/category.php?slug=women') ?>">Women Ethnic Wear</a></li>
                    <li><a href="<?= base_url('client/category.php?slug=men') ?>">Men's Fashion</a></li>
                    <li><a href="<?= base_url('client/products.php') ?>">Accessories</a></li>
                    <li><a href="<?= base_url('client/products.php') ?>">Footwear</a></li>
                    <li><a href="<?= base_url('client/products.php') ?>">Bags</a></li>
                </ul>
            </div>
        </div>

        <!-- Footer Bottom Bar with Copyright & Payment Badges -->
        <div class="footer-bottom-bar">
            <div style=text-align: center; width: 100%; font-size: 0.88rem; color: #A3907C; padding: 1.25rem 0; letter-spacing: 0.3px;>&copy; 2026 Thread &amp; Tale. All rights reserved.</div>
            </div>
        </div>
    </div>
</footer>

<?php
// Retrieve active products for collection drawer
$drawerProducts = [];
try {
    if (class_exists('ProductService')) {
        $pData = ProductService::getProducts(['status' => 'active', 'in_stock_only' => true], 1, 6);
        $drawerProducts = $pData['products'] ?? [];
    }
} catch (\Throwable $e) {}
?>

<!-- Backdrop Overlay for Mobile Popups -->
<div class="bottom-nav-backdrop" id="bottomNavBackdrop"></div>

<!-- Luxury Atelier Collection Drawer (with Rich Product Cards UI) -->
<div class="bottom-collection-popover" id="bottomCollectionPopover" role="dialog" aria-modal="true" aria-label="Atelier Collections">
    <div class="popover-header">
        <div class="popover-title-wrap">
            <span class="popover-title">✦ ATELIER COLLECTIONS</span>
            <span class="popover-subtitle">Haute Couture &amp; Trending Designer Wear</span>
        </div>
        <button type="button" class="popover-close-btn" id="bottomPopoverClose" aria-label="Close">&times;</button>
    </div>

    <!-- Category Filter Chips -->
    <div class="popover-category-chips">
        <a href="<?= base_url('client/products.php') ?>" class="chip-item active">
            <i class="fas fa-sparkles"></i> All Collections
        </a>
        <a href="<?= base_url('client/category.php?slug=women') ?>" class="chip-item">
            <i class="fas fa-female"></i> Women
        </a>
        <a href="<?= base_url('client/category.php?slug=men') ?>" class="chip-item">
            <i class="fas fa-male"></i> Men
        </a>
        <a href="<?= base_url('client/category.php?slug=child') ?>" class="chip-item">
            <i class="fas fa-child"></i> Kids
        </a>
    </div>

    <!-- Product Cards Grid Showcase -->
    <div class="popover-products-grid">
        <?php foreach ($drawerProducts as $dp): 
            $dpImg = !empty($dp['image_url']) ? asset($dp['image_url']) : asset('assets/images/logo.jpg');
            $dpSlug = !empty($dp['slug']) ? $dp['slug'] : ($dp['id'] ?? '');
            $dpPrice = isset($dp['price']) ? (float)$dp['price'] : 0;
            $dpCategory = !empty($dp['category']) ? ucfirst($dp['category']) : 'Couture';
        ?>
        <div class="drawer-product-card" onclick="window.location.href='<?= base_url('client/product-details.php?slug=' . urlencode((string)$dpSlug)) ?>'">
            <div class="drawer-card-img-wrap">
                <img src="<?= $dpImg ?>" alt="<?= e($dp['name']) ?>" loading="lazy" class="drawer-card-img">
                <span class="drawer-card-badge"><?= e($dpCategory) ?></span>
            </div>
            <div class="drawer-card-body">
                <div class="drawer-card-title"><?= e($dp['name']) ?></div>
                <div class="drawer-card-bottom">
                    <span class="drawer-card-price"><?= format_price($dpPrice) ?></span>
                    <span class="drawer-card-action" title="View Couture">
                        <i class="fas fa-arrow-right"></i>
                    </span>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Explore Full Collection Footer Button -->
    <div class="popover-footer-action">
        <a href="<?= base_url('client/products.php') ?>" class="drawer-explore-all-btn">
            <span>Explore Entire Collection (<?= count($drawerProducts) ?>+ Designs)</span>
            <i class="fas fa-arrow-right"></i>
        </a>
    </div>
</div>

<!-- Premium Luxury Mobile Bottom Navigation Bar (Matching Exact Attached Reference) -->
<nav class="mobile-bottom-nav" aria-label="Mobile Navigation">
    <!-- Top Glowing Golden Wave Arch SVG -->
    <svg class="dock-crest-svg" viewBox="0 0 400 36" preserveAspectRatio="none" aria-hidden="true">
        <defs>
            <linearGradient id="crestGoldGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                <stop offset="0%" stop-color="#C59B27" stop-opacity="0.25" />
                <stop offset="25%" stop-color="#E5C378" stop-opacity="0.85" />
                <stop offset="50%" stop-color="#FFF8D6" stop-opacity="1" />
                <stop offset="75%" stop-color="#E5C378" stop-opacity="0.85" />
                <stop offset="100%" stop-color="#C59B27" stop-opacity="0.25" />
            </linearGradient>
            <filter id="crestGlow" x="-20%" y="-50%" width="140%" height="200%">
                <feGaussianBlur stdDeviation="3.5" result="blur" />
                <feMerge>
                    <feMergeNode in="blur" />
                    <feMergeNode in="SourceGraphic" />
                </feMerge>
            </filter>
        </defs>
        <path d="M 0,24 Q 90,24 135,19 C 165,15 175,2 200,2 C 225,2 235,15 265,19 Q 310,24 400,24" 
              fill="none" 
              stroke="url(#crestGoldGrad)" 
              stroke-width="2.6" 
              filter="url(#crestGlow)" />
    </svg>

    <!-- 1. Home (Active Golden Capsule Pill with Dash Indicator) -->
    <a href="<?= base_url('client/index.php') ?>" class="bottom-nav-item bottom-nav-home <?= ($activeNav ?? '') === 'home' ? 'active' : '' ?>">
        <div class="bottom-icon-wrap">
            <i class="fas fa-home"></i>
        </div>
        <span>Home</span>
    </a>

    <!-- 2. About -->
    <a href="<?= base_url('client/about.php') ?>" class="bottom-nav-item bottom-nav-about <?= ($activeNav ?? '') === 'about' ? 'active' : '' ?>">
        <div class="bottom-icon-wrap">
            <i class="fas fa-info-circle"></i>
        </div>
        <span>About</span>
    </a>
    
    <!-- 3. Collection (Central Elevated Circular Hero with Dual Halo & Coat Hanger Icon) -->
    <div class="bottom-nav-item bottom-collection-item <?= ($activeNav ?? '') === 'collections' ? 'active' : '' ?>" id="bottomCollectionToggle" role="button" aria-haspopup="true" aria-expanded="false">
        <div class="bottom-collection-hero">
            <div class="collection-ring-outer">
                <div class="collection-ring-inner">
                    <!-- Coat Hanger Icon Matching Reference Image -->
                    <svg class="hanger-icon" viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="#1A120B" stroke-width="2.3" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 2a2.3 2.3 0 0 1 2.3 2.3c0 1.1-.9 2.1-2.3 2.3v2.2l8 6.4a1.5 1.5 0 0 1-.9 2.5H4.9a1.5 1.5 0 0 1-.9-2.5L12 8.8V6.6"></path>
                        <circle cx="12" cy="14" r="1.1" fill="#1A120B"></circle>
                    </svg>
                </div>
            </div>
        </div>
        <span class="collection-label">Collection</span>
    </div>

    <!-- 4. Cart (with Red Notification Badge) -->
    <a href="<?= base_url('client/cart.php') ?>" class="bottom-nav-item bottom-nav-cart <?= ($activeNav ?? '') === 'cart' ? 'active' : '' ?>">
        <div class="bottom-icon-wrap bottom-nav-cart-wrap">
            <i class="fas fa-shopping-cart"></i>
            <span class="bottom-cart-badge" id="bottomCartCount">3</span>
        </div>
        <span>Cart</span>
    </a>

    <!-- 5. Profile -->
    <a href="javascript:void(0)" onclick="handleBottomProfileClick()" class="bottom-nav-item bottom-nav-profile <?= ($activeNav ?? '') === 'profile' ? 'active' : '' ?>" id="bottomProfileBtn">
        <div class="bottom-icon-wrap">
            <i class="fas fa-user"></i>
        </div>
        <span id="bottomProfileLabel"><?= !empty($currentUser) ? e(substr($currentUser['username'] ?? 'Profile', 0, 8)) : 'Profile' ?></span>
    </a>
</nav>

<style>
/* ==============================================================================
   PREMIUM MOBILE FLOATING DOCK BOTTOM NAVIGATION (EXACT SCREENSHOT MATCH)
   ============================================================================== */
.bottom-nav-backdrop {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(14, 10, 6, 0.55);
    backdrop-filter: blur(6px);
    -webkit-backdrop-filter: blur(6px);
    z-index: 9998;
    opacity: 0;
    pointer-events: none;
    visibility: hidden;
    transition: opacity 0.3s cubic-bezier(0.16, 1, 0.3, 1), visibility 0.3s;
}
.bottom-nav-backdrop.show {
    opacity: 1;
    pointer-events: auto;
    visibility: visible;
}

@media (max-width: 991px) {
    .mobile-bottom-nav {
        display: flex !important;
        position: fixed;
        bottom: 12px;
        left: 12px;
        right: 12px;
        width: calc(100% - 24px);
        max-width: 440px;
        margin: 0 auto;
        /* Rich Obsidian Bronze Glass Background Matching Screenshot */
        background: radial-gradient(circle at 50% 0%, #302015 0%, #1A110B 55%, #100B07 100%) !important;
        backdrop-filter: blur(24px) saturate(200%) !important;
        -webkit-backdrop-filter: blur(24px) saturate(200%) !important;
        border: 1px solid rgba(229, 195, 120, 0.32) !important;
        border-radius: 40px 40px 32px 32px !important;
        box-shadow: 0 16px 45px rgba(0, 0, 0, 0.8), 0 0 30px rgba(212, 175, 55, 0.28) !important;
        z-index: 10000;
        padding: 8px 12px calc(8px + env(safe-area-inset-bottom, 0px)) !important;
        align-items: center;
        justify-content: space-around;
        transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        overflow: visible !important;
    }

    [data-theme="dark"] .mobile-bottom-nav {
        background: radial-gradient(circle at 50% 0%, #281B11 0%, #150E09 55%, #0B0805 100%) !important;
        border-color: rgba(229, 195, 120, 0.35) !important;
        box-shadow: 0 18px 50px rgba(0, 0, 0, 0.9), 0 0 32px rgba(212, 175, 55, 0.3) !important;
    }

    body {
        padding-bottom: calc(150px + env(safe-area-inset-bottom, 0px)) !important;
    }
}

/* Glowing Golden Wave Crest Arch on Top of Dock */
.dock-crest-svg {
    position: absolute;
    top: -9px;
    left: 0;
    width: 100%;
    height: 32px;
    pointer-events: none;
    z-index: 1;
    overflow: visible;
}

.bottom-nav-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 3px;
    color: #D8CEC2;
    font-size: 0.68rem;
    font-weight: 600;
    letter-spacing: 0.2px;
    text-decoration: none;
    position: relative;
    padding: 6px 10px;
    border-radius: 20px;
    transition: all 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
    user-select: none;
    -webkit-tap-highlight-color: transparent;
    cursor: pointer;
    z-index: 2;
}

[data-theme="dark"] .bottom-nav-item {
    color: #D8CEC2;
}

.bottom-icon-wrap {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 28px;
    height: 24px;
    transition: transform 0.25s ease;
}

.bottom-nav-item i {
    font-size: 1.22rem;
    color: #EFE8DE;
    transition: transform 0.25s ease, color 0.2s ease;
}

.bottom-nav-item:active {
    transform: scale(0.9);
}

.bottom-nav-item:hover {
    color: #FFF8EE;
}

/* Active State: Glowing Golden Capsule Pill (as seen on Home) */
.bottom-nav-item.active {
    background: rgba(229, 195, 120, 0.16) !important;
    border: 1.5px solid #E5C378 !important;
    box-shadow: 0 0 16px rgba(229, 195, 120, 0.45), inset 0 0 10px rgba(229, 195, 120, 0.18) !important;
    border-radius: 26px !important;
    padding: 6px 16px !important;
    color: #FFF8EE !important;
}

.bottom-nav-item.active i {
    color: #FFF8EE !important;
    filter: drop-shadow(0 2px 6px rgba(229, 195, 120, 0.6));
}

.bottom-nav-item.active span {
    color: #FFF8EE !important;
    font-weight: 700;
}

/* Golden Light Dash Indicator under Active Item */
.bottom-nav-item.active::after {
    content: '';
    position: absolute;
    bottom: -6px;
    left: 50%;
    transform: translateX(-50%);
    width: 24px;
    height: 3px;
    background: #FFD25A;
    border-radius: 3px;
    box-shadow: 0 0 8px #FFD25A, 0 0 16px rgba(255, 210, 90, 0.7);
}

/* ==============================================================================
   CENTRAL HERO: ELEVATED CIRCULAR COLLECTION BUTTON
   ============================================================================== */
.bottom-collection-item {
    position: relative;
    padding: 0 8px 4px !important;
}

.bottom-collection-hero {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-top: -24px;
    margin-bottom: 2px;
}

.collection-ring-outer {
    position: relative;
    width: 60px;
    height: 60px;
    border-radius: 50%;
    border: 1.6px solid rgba(245, 220, 140, 0.65);
    box-shadow: 0 0 18px rgba(212, 175, 55, 0.45), 0 8px 24px rgba(0, 0, 0, 0.6);
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(26, 18, 11, 0.6);
    backdrop-filter: blur(8px);
    transition: transform 0.28s cubic-bezier(0.34, 1.56, 0.64, 1), box-shadow 0.28s ease;
}

.collection-ring-inner {
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: linear-gradient(135deg, #F8E6BD 0%, #D8AF4E 50%, #9E7412 100%);
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.5), inset 0 1.5px 2px rgba(255, 255, 255, 0.75);
    display: flex;
    align-items: center;
    justify-content: center;
}

.hanger-icon {
    display: block;
    filter: drop-shadow(0 1px 2px rgba(0, 0, 0, 0.2));
    transition: transform 0.25s ease;
}

.bottom-collection-item:active .collection-ring-outer {
    transform: scale(0.92);
}

.bottom-collection-item:hover .hanger-icon {
    transform: rotate(-6deg) scale(1.08);
}

.collection-label {
    font-size: 0.68rem;
    font-weight: 700;
    color: #E5C378 !important;
    letter-spacing: 0.2px;
}

/* ==============================================================================
   CART BADGE (RED CIRCULAR WITH WHITE COUNT)
   ============================================================================== */
.bottom-nav-cart-wrap {
    position: relative;
}

.bottom-cart-badge {
    position: absolute;
    top: -6px;
    right: -9px;
    background: #E53935;
    color: #FFFFFF;
    font-size: 0.62rem;
    font-weight: 800;
    width: 17px;
    height: 17px;
    line-height: 17px;
    border-radius: 50%;
    text-align: center;
    border: 1.5px solid #1E1712;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.45);
    animation: cartBadgePop 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
}

@keyframes cartBadgePop {
    0% { transform: scale(0); }
    80% { transform: scale(1.2); }
    100% { transform: scale(1); }
}

/* ==============================================================================
   LUXURY COLLECTION DRAWER WITH REAL PRODUCT CARDS UI (RESPONSIVE VIEW)
   ============================================================================== */
.bottom-collection-popover {
    display: none;
    position: fixed;
    bottom: 84px;
    left: 12px;
    right: 12px;
    width: calc(100% - 24px);
    max-width: 440px;
    margin: 0 auto;
    background: radial-gradient(circle at 50% 0%, #2E1E13 0%, #18110B 60%, #0E0906 100%) !important;
    backdrop-filter: blur(28px) saturate(200%) !important;
    -webkit-backdrop-filter: blur(28px) saturate(200%) !important;
    border: 1.5px solid rgba(229, 195, 120, 0.45) !important;
    border-radius: 28px !important;
    box-shadow: 0 25px 60px rgba(0, 0, 0, 0.9), 0 0 35px rgba(212, 175, 55, 0.3) !important;
    padding: 14px 14px 12px;
    z-index: 10005 !important;
    opacity: 0;
    pointer-events: none;
    visibility: hidden;
    transform: translateY(25px) scale(0.97);
    transition: opacity 0.3s cubic-bezier(0.16, 1, 0.3, 1), transform 0.35s cubic-bezier(0.34, 1.56, 0.64, 1), visibility 0.3s;
    max-height: calc(82vh - 90px);
    overflow-y: auto;
    overscroll-behavior: contain;
}

@media (max-width: 991px) {
    .bottom-collection-popover {
        display: block !important;
    }
}

.bottom-collection-popover.show {
    opacity: 1 !important;
    pointer-events: auto !important;
    visibility: visible !important;
    transform: translateY(0) scale(1) !important;
}

.popover-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0 4px 10px;
    border-bottom: 1px solid rgba(229, 195, 120, 0.22);
    margin-bottom: 10px;
}

.popover-title-wrap {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.popover-title {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 0.95rem;
    font-weight: 700;
    letter-spacing: 1.5px;
    color: #F8F4E8;
    text-shadow: 0 0 10px rgba(212, 175, 55, 0.35);
}

.popover-subtitle {
    font-size: 0.68rem;
    color: #C5A265;
    letter-spacing: 0.3px;
}

.popover-close-btn {
    background: rgba(229, 195, 120, 0.12);
    border: 1px solid rgba(229, 195, 120, 0.3);
    color: #E5C378;
    width: 30px;
    height: 30px;
    border-radius: 50%;
    font-size: 1.25rem;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    line-height: 1;
    transition: all 0.2s ease;
}

.popover-close-btn:hover {
    background: #D4AF37;
    color: #1A120B;
    transform: rotate(90deg);
}

/* Category Filter Chips */
.popover-category-chips {
    display: flex;
    gap: 6px;
    overflow-x: auto;
    padding-bottom: 10px;
    margin-bottom: 8px;
    scrollbar-width: none;
}
.popover-category-chips::-webkit-scrollbar {
    display: none;
}

.chip-item {
    display: inline-flex;
    align-items: center;
    gap: 5px;
    padding: 5px 12px;
    border-radius: 50px;
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(229, 195, 120, 0.25);
    color: #E6DDD3 !important;
    text-decoration: none !important;
    font-size: 0.7rem;
    font-weight: 600;
    white-space: nowrap;
    transition: all 0.22s ease;
}

.chip-item.active,
.chip-item:hover {
    background: linear-gradient(135deg, rgba(229, 195, 120, 0.25) 0%, rgba(182, 134, 32, 0.3) 100%);
    border-color: #E5C378;
    color: #FFF !important;
    box-shadow: 0 0 10px rgba(229, 195, 120, 0.25);
}

/* Product Cards Grid Showcase */
.popover-products-grid {
    display: grid;
    grid-template-columns: repeat(2, 1fr);
    gap: 10px;
    max-height: 290px;
    overflow-y: auto;
    padding: 2px 2px 8px;
    scrollbar-width: thin;
    scrollbar-color: #C59B27 transparent;
}

.drawer-product-card {
    background: rgba(26, 18, 12, 0.9);
    border: 1px solid rgba(229, 195, 120, 0.22);
    border-radius: 18px;
    overflow: hidden;
    cursor: pointer;
    transition: transform 0.25s cubic-bezier(0.34, 1.56, 0.64, 1), border-color 0.25s ease, box-shadow 0.25s ease;
    display: flex;
    flex-direction: column;
}

.drawer-product-card:hover,
.drawer-product-card:active {
    transform: translateY(-3px);
    border-color: #D4AF37;
    box-shadow: 0 8px 20px rgba(0, 0, 0, 0.6), 0 0 14px rgba(212, 175, 55, 0.3);
}

.drawer-card-img-wrap {
    position: relative;
    width: 100%;
    padding-top: 105%;
    background: #110B07;
    overflow: hidden;
}

.drawer-card-img {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.35s ease;
}

.drawer-product-card:hover .drawer-card-img {
    transform: scale(1.08);
}

.drawer-card-badge {
    position: absolute;
    top: 6px;
    left: 6px;
    background: rgba(14, 10, 6, 0.85);
    border: 1px solid rgba(229, 195, 120, 0.6);
    color: #F5E5C0;
    font-size: 0.58rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    padding: 2px 7px;
    border-radius: 50px;
    backdrop-filter: blur(4px);
}

.drawer-card-body {
    padding: 8px 9px 10px;
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.drawer-card-title {
    font-size: 0.74rem;
    font-weight: 700;
    color: #F8F4E8;
    line-height: 1.25;
    display: -webkit-box;
    -webkit-line-clamp: 1;
    -webkit-box-orient: vertical;
    overflow: hidden;
    text-overflow: ellipsis;
}

.drawer-card-bottom {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-top: 2px;
}

.drawer-card-price {
    font-size: 0.84rem;
    font-weight: 800;
    color: #E5C378;
    letter-spacing: 0.2px;
}

.drawer-card-action {
    width: 22px;
    height: 22px;
    border-radius: 50%;
    background: rgba(229, 195, 120, 0.15);
    border: 1px solid rgba(229, 195, 120, 0.35);
    color: #E5C378;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.65rem;
    transition: all 0.2s ease;
}

.drawer-product-card:hover .drawer-card-action {
    background: #D4AF37;
    color: #1A120B;
}

/* Explore Full Collection CTA */
.popover-footer-action {
    margin-top: 10px;
    padding-top: 8px;
    border-top: 1px solid rgba(229, 195, 120, 0.2);
}

.drawer-explore-all-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    width: 100%;
    padding: 9px 14px;
    background: linear-gradient(135deg, #B68620 0%, #D4AF37 50%, #9E7412 100%);
    color: #0E0A06 !important;
    text-decoration: none !important;
    font-size: 0.74rem;
    font-weight: 800;
    letter-spacing: 0.5px;
    border-radius: 50px;
    box-shadow: 0 4px 15px rgba(212, 175, 55, 0.4);
    transition: all 0.25s ease;
}

.drawer-explore-all-btn:hover,
.drawer-explore-all-btn:active {
    transform: translateY(-1px);
    box-shadow: 0 6px 20px rgba(212, 175, 55, 0.6);
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var colToggle = document.getElementById('bottomCollectionToggle');
    var colPopover = document.getElementById('bottomCollectionPopover');
    var backdrop = document.getElementById('bottomNavBackdrop');
    var closeBtn = document.getElementById('bottomPopoverClose');

    function openPopover() {
        if (!colPopover) return;
        colPopover.classList.add('show');
        if (backdrop) backdrop.classList.add('show');
        if (colToggle) colToggle.setAttribute('aria-expanded', 'true');
    }

    function closePopover() {
        if (!colPopover) return;
        colPopover.classList.remove('show');
        if (backdrop) backdrop.classList.remove('show');
        if (colToggle) colToggle.setAttribute('aria-expanded', 'false');
    }

    if (colToggle && colPopover) {
        colToggle.addEventListener('click', function(e) {
            if (e.target.closest('a')) {
                // Link clicked inside popover - allow normal navigation
                closePopover();
                return;
            }
            e.preventDefault();
            e.stopPropagation();
            if (colPopover.classList.contains('show')) {
                closePopover();
            } else {
                openPopover();
            }
        });

        if (backdrop) {
            backdrop.addEventListener('click', function(e) {
                e.preventDefault();
                closePopover();
            });
        }

        if (closeBtn) {
            closeBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                closePopover();
            });
        }

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape') closePopover();
        });
    }
});

function handleBottomProfileClick() {
    var baseUrl = window.BASE_URL ? window.BASE_URL.replace(/\/+$/, '') : '';
    fetch(baseUrl + '/client/api/auth.php?action=check_status', { credentials: 'same-origin' })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data && data.logged_in) {
                window.location.href = baseUrl + '/client/orders.php';
            } else {
                openAtelierAuthModal();
            }
        })
        .catch(function() {
            openAtelierAuthModal();
        });
}
</script>

<?php require_once __DIR__ . '/auth_modal.php'; ?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js" defer></script>
<!-- Lenis Smooth Scroll Engine (Official Lenis.dev bundle) -->
<script src="https://unpkg.com/lenis@1.1.20/dist/lenis.min.js" defer></script>
<script src="<?= asset('assets/js/main.js') ?>" defer></script>
<script src="<?= asset('assets/js/stylekart-3d.js') ?>" defer></script>
<!-- Premium Animation Enhancement Suite (Zero UI Regression) -->
<script src="<?= asset('assets/js/particles.js') ?>" defer></script>
<script src="<?= asset('assets/js/animations.js') ?>" defer></script>
</body>
</html>
