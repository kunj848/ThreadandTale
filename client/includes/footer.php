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
            <div>&copy; <?= date('Y') ?> Thread &amp; Tale. All rights reserved. Powered by MongoDB Atlas.</div>
            <div class="footer-payment-badges">
                <span class="pay-badge pay-visa">VISA</span>
                <span class="pay-badge pay-mc"><i class="fab fa-cc-mastercard"></i></span>
                <span class="pay-badge pay-upi">UPI</span>
                <span class="pay-badge pay-paytm">Paytm</span>
                <a href="<?= base_url('admin/login.php') ?>" class="footer-admin-link"><i class="fas fa-lock"></i> Admin Portal</a>
            </div>
        </div>
    </div>
</footer>

<!-- Premium Mobile Bottom Navigation Bar (Responsive View Only) -->
<nav class="mobile-bottom-nav" aria-label="Mobile Navigation">
    <a href="<?= base_url('client/index.php') ?>" class="bottom-nav-item <?= ($activeNav ?? '') === 'home' ? 'active' : '' ?>">
        <i class="fas fa-home"></i>
        <span>Home</span>
    </a>
    <a href="<?= base_url('client/about.php') ?>" class="bottom-nav-item <?= ($activeNav ?? '') === 'about' ? 'active' : '' ?>">
        <i class="fas fa-info-circle"></i>
        <span>About</span>
    </a>
    
    <!-- Collection with Men, Women, Child Dropup -->
    <div class="bottom-nav-item bottom-collection-item <?= ($activeNav ?? '') === 'collections' ? 'active' : '' ?>" id="bottomCollectionToggle">
        <i class="fas fa-layer-group"></i>
        <span>Collection</span>
        <div class="bottom-collection-popover" id="bottomCollectionPopover">
            <a href="<?= base_url('client/category.php?slug=men') ?>"><i class="fas fa-male"></i> Men</a>
            <a href="<?= base_url('client/category.php?slug=women') ?>"><i class="fas fa-female"></i> Women</a>
            <a href="<?= base_url('client/category.php?slug=child') ?>"><i class="fas fa-child"></i> Child</a>
        </div>
    </div>

    <a href="<?= base_url('client/cart.php') ?>" class="bottom-nav-item <?= ($activeNav ?? '') === 'cart' ? 'active' : '' ?>">
        <div class="bottom-nav-cart-wrap">
            <i class="fas fa-shopping-bag"></i>
            <span class="bottom-cart-badge" id="bottomCartCount" style="display: none;">0</span>
        </div>
        <span>Cart</span>
    </a>
    <a href="javascript:void(0)" onclick="openAtelierAuthModal()" class="bottom-nav-item <?= ($activeNav ?? '') === 'profile' ? 'active' : '' ?>">
        <i class="fas fa-user"></i>
        <span>Profile</span>
    </a>
</nav>

<style>
.bottom-collection-item {
    position: relative;
    cursor: pointer;
}
.bottom-collection-popover {
    display: none;
    position: absolute;
    bottom: 120%;
    left: 50%;
    transform: translateX(-50%);
    background: #FFFFFF;
    background: var(--bg-card, #FFFFFF);
    border: 1px solid var(--border-color, #E8DFD1);
    border-radius: 14px;
    box-shadow: 0 10px 25px rgba(0,0,0,0.2);
    min-width: 130px;
    padding: 6px 0;
    z-index: 10005;
}
.bottom-collection-popover a {
    display: flex;
    align-items: center;
    gap: 8px;
    padding: 8px 14px;
    color: var(--text-primary);
    text-decoration: none;
    font-size: 0.8rem;
    font-weight: 600;
}
.bottom-collection-popover a:hover {
    background: var(--bg-soft);
    color: var(--gold-primary);
}
.bottom-collection-popover.show {
    display: block;
}
</style>

<script>
document.addEventListener('DOMContentLoaded', function() {
    var colToggle = document.getElementById('bottomCollectionToggle');
    var colPopover = document.getElementById('bottomCollectionPopover');
    if (colToggle && colPopover) {
        colToggle.addEventListener('click', function(e) {
            if (e.target.closest('a')) return;
            e.stopPropagation();
            colPopover.classList.toggle('show');
        });
        document.addEventListener('click', function(e) {
            if (!colToggle.contains(e.target)) {
                colPopover.classList.remove('show');
            }
        });
    }
});
</script>

<?php require_once __DIR__ . '/auth_modal.php'; ?>

<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
<!-- Lenis Smooth Scroll Engine (Official Lenis.dev bundle) -->
<script src="https://unpkg.com/lenis@1.1.20/dist/lenis.min.js"></script>
<script src="<?= asset('assets/js/main.js') ?>"></script>
<script src="<?= asset('assets/js/stylekart-3d.js') ?>"></script>
<!-- Premium Animation Enhancement Suite (Zero UI Regression) -->
<script src="<?= asset('assets/js/particles.js') ?>" defer></script>
<script src="<?= asset('assets/js/animations.js') ?>" defer></script>
</body>
</html>
