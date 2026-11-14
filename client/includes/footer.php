<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
$clientConfig = file_exists(dirname(__DIR__, 2) . '/config/client.php') 
    ? require dirname(__DIR__, 2) . '/config/client.php' 
    : [];

$social = $clientConfig['social'] ?? [];
$contact = $clientConfig['contact'] ?? [];
?>

<!-- ==============================================================================
     PREMIUM EDITORIAL ESPRESSO & CHAMPAGNE GOLD FOOTER
     ============================================================================== -->
<footer class="tt-footer">
    <div class="container">
        <div class="tt-footer-grid">
            <!-- Brand Column -->
            <div class="tt-footer-col">
                <div class="tt-footer-brand-title">Thread &amp; Tale</div>
                <p class="tt-footer-desc">
                    Artisanal heritage Indian luxury fashion. Handcrafted contemporary blazers, regal festive kurtis, pure zari weaves and bespoke menswear.
                </p>
                <div class="tt-footer-socials">
                    <?php if (!empty($social['instagram'])): ?>
                        <a href="<?= e($social['instagram']) ?>" target="_blank" rel="noopener" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                    <?php endif; ?>
                    <?php if (!empty($social['facebook'])): ?>
                        <a href="<?= e($social['facebook']) ?>" target="_blank" rel="noopener" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <?php endif; ?>
                    <?php if (!empty($social['twitter'])): ?>
                        <a href="<?= e($social['twitter']) ?>" target="_blank" rel="noopener" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                    <?php endif; ?>
                    <?php if (!empty($social['pinterest'])): ?>
                        <a href="<?= e($social['pinterest']) ?>" target="_blank" rel="noopener" aria-label="Pinterest"><i class="fab fa-pinterest-p"></i></a>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Collections -->
            <div class="tt-footer-col">
                <h4 class="tt-footer-col-title">Collections</h4>
                <ul class="tt-footer-links">
                    <li><a href="<?= base_url('client/category.php?slug=women') ?>">Women Ethnic Wear</a></li>
                    <li><a href="<?= base_url('client/category.php?slug=men') ?>">Men's Royal Fashion</a></li>
                    <li><a href="<?= base_url('client/category.php?slug=child') ?>">Kids Couture</a></li>
                    <li><a href="<?= base_url('client/products.php?sort=newest') ?>">New Arrivals</a></li>
                    <li><a href="<?= base_url('client/products.php') ?>">All Creations</a></li>
                </ul>
            </div>

            <!-- Customer Care -->
            <div class="tt-footer-col">
                <h4 class="tt-footer-col-title">Customer Care</h4>
                <ul class="tt-footer-links">
                    <li><a href="<?= base_url('client/track-order.php') ?>">Track Order</a></li>
                    <li><a href="<?= base_url('client/shipping-returns.php') ?>">Shipping &amp; Returns</a></li>
                    <li><a href="<?= base_url('client/size-guide.php') ?>">Size Guide</a></li>
                    <li><a href="<?= base_url('client/faq.php') ?>">Frequently Asked Questions</a></li>
                    <li><a href="<?= base_url('client/contact.php') ?>">Concierge &amp; Contact</a></li>
                </ul>
            </div>

            <!-- Atelier Info & Legal -->
            <div class="tt-footer-col">
                <h4 class="tt-footer-col-title">The Atelier</h4>
                <p style="font-size: var(--text-xs); color: var(--tt-muted-light); line-height: 1.8; margin-bottom: 12px;">
                    <i class="fas fa-map-marker-alt" style="color: var(--tt-gold); margin-right: 6px;"></i> <?= e($contact['address'] ?? 'The Royal Atelier, Surat') ?><br>
                    <i class="fas fa-envelope" style="color: var(--tt-gold); margin-right: 6px;"></i> <?= e($contact['email'] ?? 'concierge@threadandtale.com') ?><br>
                    <i class="fas fa-phone" style="color: var(--tt-gold); margin-right: 6px;"></i> <?= e($contact['phone'] ?? '+91 77780 59396') ?>
                </p>
                <div style="display: flex; gap: 8px; font-size: 11px;">
                    <a href="<?= base_url('client/privacy.php') ?>" style="color: var(--tt-muted-light);">Privacy Policy</a>
                    <span style="color: var(--tt-muted-light);">·</span>
                    <a href="<?= base_url('client/terms.php') ?>" style="color: var(--tt-muted-light);">Terms of Service</a>
                </div>
            </div>
        </div>

        <!-- Footer Bottom Bar -->
        <div class="tt-footer-bottom">
            <div>
                &copy; <?= date('Y') ?> Thread &amp; Tale Haute Couture. All rights reserved.
            </div>
            <div style="display: flex; gap: 16px; font-size: 18px; color: var(--tt-gold-light);">
                <i class="fab fa-cc-visa" title="Visa"></i>
                <i class="fab fa-cc-mastercard" title="Mastercard"></i>
                <i class="fas fa-university" title="NetBanking"></i>
                <i class="fas fa-shield-alt" title="100% Secure Checkout"></i>
            </div>
        </div>
    </div>
</footer>

<?php
// Include Authentication Modals (Preserving existing Login, Register, OTP endpoints)
require_once __DIR__ . '/auth_modal.php';
?>

<!-- Central Luxury Theme Interactive Script -->
<script src="<?= asset('assets/js/theme-luxury.js') ?>"></script>
</body>
</html>
