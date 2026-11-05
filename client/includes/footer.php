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

<!-- Premium Luxury Mobile Bottom Navigation Bar (Responsive View) -->
<nav class="mobile-bottom-nav" aria-label="Mobile Navigation">
    <a href="<?= base_url('client/index.php') ?>" class="bottom-nav-item <?= ($activeNav ?? '') === 'home' ? 'active' : '' ?>">
        <div class="bottom-icon-wrap">
            <i class="fas fa-home"></i>
        </div>
        <span>Home</span>
    </a>
    <a href="<?= base_url('client/about.php') ?>" class="bottom-nav-item <?= ($activeNav ?? '') === 'about' ? 'active' : '' ?>">
        <div class="bottom-icon-wrap">
            <i class="fas fa-info-circle"></i>
        </div>
        <span>About</span>
    </a>
    
    <!-- Collection with All, Men, Women, Child Luxury Dropup -->
    <div class="bottom-nav-item bottom-collection-item <?= ($activeNav ?? '') === 'collections' ? 'active' : '' ?>" id="bottomCollectionToggle" role="button" aria-haspopup="true" aria-expanded="false">
        <div class="bottom-icon-wrap">
            <i class="fas fa-layer-group"></i>
        </div>
        <span>Collection</span>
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

    <a href="<?= base_url('client/cart.php') ?>" class="bottom-nav-item <?= ($activeNav ?? '') === 'cart' ? 'active' : '' ?>">
        <div class="bottom-icon-wrap bottom-nav-cart-wrap">
            <i class="fas fa-shopping-bag"></i>
            <span class="bottom-cart-badge" id="bottomCartCount" style="display: none;">0</span>
        </div>
        <span>Cart</span>
    </a>
    <a href="javascript:void(0)" onclick="handleBottomProfileClick()" class="bottom-nav-item <?= ($activeNav ?? '') === 'profile' ? 'active' : '' ?>" id="bottomProfileBtn">
        <div class="bottom-icon-wrap">
            <i class="fas fa-user"></i>
        </div>
        <span id="bottomProfileLabel"><?= !empty($currentUser) ? e(substr($currentUser['username'] ?? 'Profile', 0, 8)) : 'Profile' ?></span>
    </a>
</nav>

<style>
/* ==============================================================================
   PREMIUM MOBILE FLOATING DOCK BOTTOM NAVIGATION
   ============================================================================== */
.bottom-nav-backdrop {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: rgba(14, 10, 6, 0.45);
    backdrop-filter: blur(4px);
    -webkit-backdrop-filter: blur(4px);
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
        max-width: 460px;
        margin: 0 auto;
        background: rgba(255, 255, 255, 0.90) !important;
        backdrop-filter: blur(28px) saturate(190%) !important;
        -webkit-backdrop-filter: blur(28px) saturate(190%) !important;
        border: 1px solid rgba(212, 175, 55, 0.35) !important;
        border-radius: 28px !important;
        box-shadow: 0 14px 40px rgba(26, 18, 11, 0.16), 0 2px 10px rgba(212, 175, 55, 0.15) !important;
        z-index: 10000;
        padding: 6px 8px calc(6px + env(safe-area-inset-bottom, 0px)) !important;
        align-items: center;
        justify-content: space-around;
        transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
    }

    [data-theme="dark"] .mobile-bottom-nav {
        background: rgba(20, 16, 13, 0.93) !important;
        border-color: rgba(212, 175, 55, 0.3) !important;
        box-shadow: 0 16px 45px rgba(0, 0, 0, 0.65), 0 2px 14px rgba(212, 175, 55, 0.2) !important;
    }

    body {
        padding-bottom: calc(75px + env(safe-area-inset-bottom, 0px)) !important;
    }
}

.bottom-nav-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    gap: 2px;
    color: #7A6958;
    font-size: 0.67rem;
    font-weight: 700;
    letter-spacing: 0.2px;
    text-decoration: none;
    position: relative;
    padding: 6px 12px;
    border-radius: 20px;
    transition: all 0.28s cubic-bezier(0.34, 1.56, 0.64, 1);
    user-select: none;
    -webkit-tap-highlight-color: transparent;
    cursor: pointer;
}

[data-theme="dark"] .bottom-nav-item {
    color: #A3907C;
}

.bottom-icon-wrap {
    position: relative;
    display: flex;
    align-items: center;
    justify-content: center;
    width: 28px;
    height: 24px;
    transition: transform 0.28s cubic-bezier(0.34, 1.56, 0.64, 1);
}

.bottom-nav-item i {
    font-size: 1.15rem;
    transition: transform 0.28s cubic-bezier(0.34, 1.56, 0.64, 1), color 0.2s ease;
}

.bottom-nav-item:active {
    transform: scale(0.88);
}

.bottom-nav-item:hover,
.bottom-nav-item.active {
    color: #B68620 !important;
}

.bottom-nav-item.active {
    background: rgba(212, 175, 55, 0.12);
}

.bottom-nav-item.active .bottom-icon-wrap {
    transform: translateY(-2px);
}

.bottom-nav-item.active i {
    color: #B68620 !important;
    filter: drop-shadow(0 2px 6px rgba(212, 175, 55, 0.45));
}

.bottom-nav-item.active::after {
    content: '';
    position: absolute;
    bottom: 2px;
    width: 4px;
    height: 4px;
    background: #B68620;
    border-radius: 50%;
    box-shadow: 0 0 6px #B68620;
}

/* Cart Badge */
.bottom-nav-cart-wrap {
    position: relative;
}
.bottom-cart-badge {
    position: absolute;
    top: -5px;
    right: -8px;
    background: linear-gradient(135deg, #D4AF37 0%, #B68620 100%);
    color: #0E0A06;
    font-size: 0.62rem;
    font-weight: 800;
    min-width: 17px;
    height: 17px;
    line-height: 17px;
    padding: 0 4px;
    border-radius: 50px;
    text-align: center;
    border: 1.5px solid #FFFFFF;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.25);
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
