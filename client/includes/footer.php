<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
?>
<!-- Trust Badges Bar matching reference mockup -->
<section class="trust-bar">
    <div class="container">
        <div class="trust-grid">
            <div class="trust-item">
                <div class="trust-icon">
                    <i class="fas fa-shipping-fast"></i>
                </div>
                <div class="trust-text">
                    <h4>Free Express Delivery</h4>
                    <p>Complimentary on orders above ₹999</p>
                </div>
            </div>
            <div class="trust-item">
                <div class="trust-icon">
                    <i class="fas fa-undo-alt"></i>
                </div>
                <div class="trust-text">
                    <h4>Artisanal Guarantee</h4>
                    <p>7 days bespoke hassle-free returns</p>
                </div>
            </div>
            <div class="trust-item">
                <div class="trust-icon">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <div class="trust-text">
                    <h4>Secure Checkout</h4>
                    <p>100% encrypted luxury transactions</p>
                </div>
            </div>
            <div class="trust-item">
                <div class="trust-icon">
                    <i class="fas fa-gem"></i>
                </div>
                <div class="trust-text">
                    <h4>Haute Craftsmanship</h4>
                    <p>Direct from master Indian weavers</p>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Luxury Dark Footer matching reference mockup -->
<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <!-- Brand Column -->
            <div class="footer-brand">
                <div style="display:flex;align-items:center;gap:0.85rem;margin-bottom:1rem;">
                    <img src="<?= asset('assets/images/logo.jpg') ?>" alt="Thread & Tale" style="width:48px;height:48px;border-radius:50%;border:1.5px solid var(--champagne-gold);">
                    <h3 style="margin:0;font-size:1.45rem;">Thread & Tale</h3>
                </div>
                <p>We weave emotion into every fabric. Luxury ethnic couture, tailored contemporary menswear, and handcrafted artisan accessories designed for your unique story.</p>
                <div style="display:flex;gap:1.15rem;color:var(--champagne-gold);font-size:1.15rem;">
                    <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
                    <a href="#" aria-label="Pinterest"><i class="fab fa-pinterest-p"></i></a>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="footer-col">
                <h4>Collections</h4>
                <ul class="footer-links">
                    <li><a href="<?= base_url('client/index.php') ?>">Home Signature</a></li>
                    <li><a href="<?= base_url('client/products.php') ?>">Shop All Collections</a></li>
                    <li><a href="<?= base_url('client/category.php?slug=women') ?>">Women Couture</a></li>
                    <li><a href="<?= base_url('client/category.php?slug=men') ?>">Men Bespoke</a></li>
                    <li><a href="<?= base_url('client/category.php?slug=accessories') ?>">Artisan Accessories</a></li>
                </ul>
            </div>

            <!-- Customer Care -->
            <div class="footer-col">
                <h4>Customer Concierge</h4>
                <ul class="footer-links">
                    <li><a href="<?= base_url('client/about.php') ?>">Craftsmanship & Heritage</a></li>
                    <li><a href="#">Track Luxury Order</a></li>
                    <li><a href="#">Returns & Exchanges</a></li>
                    <li><a href="#">Bespoke Size Guide</a></li>
                    <li><a href="#">Client Support</a></li>
                </ul>
            </div>

            <!-- Newsletter -->
            <div class="footer-col">
                <h4>Join The Atelier</h4>
                <p style="font-size:0.875rem;color:#B6A998;margin-bottom:1.25rem;">Receive private invitations to seasonal previews, lookbooks, and private collector drops.</p>
                <form class="newsletter-form" id="newsletterForm">
                    <input type="email" placeholder="Enter your email address" required aria-label="Email address for newsletter">
                    <button type="submit" aria-label="Subscribe to newsletter"><i class="fas fa-arrow-right"></i></button>
                </form>
                <div style="font-size:0.75rem;color:#7D7264;">We respect your privacy. Unsubscribe anytime.</div>
            </div>
        </div>

        <div class="footer-bottom">
            <div>&copy; <?= date('Y') ?> Thread & Tale Haute Couture. All rights reserved. Powered by MongoDB Atlas.</div>
            <div style="display:flex;gap:1.5rem;align-items:center;">
                <a href="<?= base_url('admin/login.php') ?>" style="color:var(--champagne-gold);font-weight:600;display:inline-flex;align-items:center;gap:0.4rem;">
                    <i class="fas fa-lock"></i> Suite Administrator Portal
                </a>
            </div>
        </div>
    </div>
</footer>

<!-- GSAP + Three.js + Swiper Scripts -->
<script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/gsap.min.js"></script>
<script src="https://cdnjs.cloudflare.com/ajax/libs/gsap/3.12.5/ScrollTrigger.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>

<!-- Interactive Luxury Client Script -->
<script src="<?= asset('assets/js/main.js') ?>"></script>

<!-- 3D Realistic Royal Indian Dress Script -->
<script src="<?= asset('assets/js/hero-dress-3d.js') ?>"></script>
</body>
</html>
