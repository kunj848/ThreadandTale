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

<!-- Backdrop Overlay for Mobile Popups -->
<div class="bottom-nav-backdrop" id="bottomNavBackdrop"></div>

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

        <!-- Luxury Dropup Sheet -->
        <div class="bottom-collection-popover" id="bottomCollectionPopover">
            <div class="popover-header">
                <span>✦ ATELIER COLLECTIONS</span>
                <button type="button" class="popover-close-btn" id="bottomPopoverClose">&times;</button>
            </div>
            <a href="<?= base_url('client/products.php') ?>" class="popover-link highlight">
                <i class="fas fa-sparkles"></i>
                <div class="popover-link-text">
                    <strong>All Collections</strong>
                    <small>Explore Entire Catalog</small>
                </div>
            </a>
            <a href="<?= base_url('client/category.php?slug=women') ?>" class="popover-link">
                <i class="fas fa-female"></i>
                <div class="popover-link-text">
                    <strong>Women's Couture</strong>
                    <small>Sarees, Kurtis &amp; Lehengas</small>
                </div>
            </a>
            <a href="<?= base_url('client/category.php?slug=men') ?>" class="popover-link">
                <i class="fas fa-male"></i>
                <div class="popover-link-text">
                    <strong>Men's Heritage</strong>
                    <small>Kurtas, Sherwanis &amp; Shirts</small>
                </div>
            </a>
            <a href="<?= base_url('client/category.php?slug=child') ?>" class="popover-link">
                <i class="fas fa-child"></i>
                <div class="popover-link-text">
                    <strong>Kids &amp; Festive</strong>
                    <small>Traditional Wear For Kids</small>
                </div>
            </a>
        </div>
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
        padding-bottom: calc(85px + env(safe-area-inset-bottom, 0px)) !important;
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
   LUXURY COLLECTION POPOVER / DROPUP
   ============================================================================== */
.bottom-collection-item {
    position: relative;
}

.bottom-collection-popover {
    position: absolute;
    bottom: calc(100% + 14px);
    left: 50%;
    transform: translateX(-50%) translateY(20px) scale(0.9);
    background: rgba(255, 255, 255, 0.98);
    backdrop-filter: blur(28px) saturate(190%);
    -webkit-backdrop-filter: blur(28px) saturate(190%);
    border: 1px solid rgba(212, 175, 55, 0.35);
    border-radius: 24px;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.22), 0 4px 18px rgba(212, 175, 55, 0.2);
    min-width: 250px;
    padding: 10px 10px 12px;
    z-index: 10005;
    opacity: 0;
    pointer-events: none;
    visibility: hidden;
    transition: opacity 0.3s cubic-bezier(0.16, 1, 0.3, 1), transform 0.35s cubic-bezier(0.34, 1.56, 0.64, 1), visibility 0.3s;
}

[data-theme="dark"] .bottom-collection-popover {
    background: rgba(22, 17, 13, 0.98);
    border-color: rgba(212, 175, 55, 0.32);
    box-shadow: 0 22px 55px rgba(0, 0, 0, 0.7), 0 4px 20px rgba(212, 175, 55, 0.25);
}

.bottom-collection-popover.show {
    opacity: 1;
    pointer-events: auto;
    visibility: visible;
    transform: translateX(-50%) translateY(0) scale(1);
}

.popover-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 4px 10px 8px;
    border-bottom: 1px solid rgba(212, 175, 55, 0.2);
    margin-bottom: 6px;
    font-size: 0.68rem;
    font-weight: 800;
    letter-spacing: 1px;
    color: #B68620;
}

.popover-close-btn {
    background: transparent;
    border: none;
    color: #8C7866;
    font-size: 1.2rem;
    cursor: pointer;
    line-height: 1;
    padding: 0 4px;
    transition: color 0.2s;
}
.popover-close-btn:hover {
    color: #B68620;
}

.popover-link {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 10px 12px;
    margin-bottom: 3px;
    color: #1A120B !important;
    text-decoration: none !important;
    border-radius: 16px;
    transition: all 0.22s cubic-bezier(0.34, 1.56, 0.64, 1);
}

[data-theme="dark"] .popover-link {
    color: #F5EFEB !important;
}

.popover-link i {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    background: rgba(212, 175, 55, 0.12);
    color: #B68620;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.95rem;
    transition: transform 0.22s ease, background 0.22s ease, color 0.22s ease;
}

.popover-link-text {
    display: flex;
    flex-direction: column;
    gap: 1px;
}

.popover-link-text strong {
    font-size: 0.82rem;
    font-weight: 700;
    line-height: 1.2;
}

.popover-link-text small {
    font-size: 0.68rem;
    color: #7A6958;
    line-height: 1.2;
}

[data-theme="dark"] .popover-link-text small {
    color: #A3907C;
}

.popover-link:hover,
.popover-link:active {
    background: rgba(212, 175, 55, 0.15);
    transform: translateX(4px);
}

.popover-link:hover i,
.popover-link:active i {
    background: #B68620;
    color: #FFFFFF;
    transform: scale(1.1);
}

.popover-link.highlight {
    background: rgba(212, 175, 55, 0.08);
    border: 1px dashed rgba(212, 175, 55, 0.35);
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
