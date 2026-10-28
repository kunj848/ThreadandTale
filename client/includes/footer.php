<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
?>
<!-- Trust Badges Bar matching reference mockup -->
<section class="trust-bar">
    <div class="container">
        <div class="trust-grid">
            <div class="trust-item">
                <i class="fas fa-shipping-fast trust-icon"></i>
                <div class="trust-text">
                    <h4>Free Shipping</h4>
                    <p>On orders above ₹999</p>
                </div>
            </div>
            <div class="trust-item">
                <i class="fas fa-undo-alt trust-icon"></i>
                <div class="trust-text">
                    <h4>Easy Returns</h4>
                    <p>7 days hassle free</p>
                </div>
            </div>
            <div class="trust-item">
                <i class="fas fa-shield-alt trust-icon"></i>
                <div class="trust-text">
                    <h4>Secure Payments</h4>
                    <p>100% safe & secure</p>
                </div>
            </div>
            <div class="trust-item">
                <i class="fas fa-gem trust-icon"></i>
                <div class="trust-text">
                    <h4>Premium Quality</h4>
                    <p>Handpicked Collections</p>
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
                <div style="display:flex;align-items:center;gap:0.75rem;margin-bottom:1rem;">
                    <img src="<?= asset('assets/images/logo.jpg') ?>" alt="Thread & Tale" style="width:44px;height:44px;border-radius:50%;border:1px solid #C5A059;">
                    <h3 style="margin:0;">Thread & Tale</h3>
                </div>
                <p>We weave emotion into every fabric. Luxury ethnic couture, tailored contemporary menswear, and handcrafted artisan accessories designed for your unique story.</p>
                <div style="display:flex;gap:1rem;color:#C5A059;font-size:1.1rem;">
                    <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" aria-label="YouTube"><i class="fab fa-youtube"></i></a>
                    <a href="#" aria-label="Pinterest"><i class="fab fa-pinterest-p"></i></a>
                </div>
            </div>

            <!-- Quick Links -->
            <div class="footer-col">
                <h4>Quick Links</h4>
                <ul class="footer-links">
                    <li><a href="<?= base_url('client/index.php') ?>">Home</a></li>
                    <li><a href="<?= base_url('client/products.php') ?>">Shop All</a></li>
                    <li><a href="<?= base_url('client/category.php?slug=women') ?>">Collections</a></li>
                    <li><a href="<?= base_url('client/about.php') ?>">About Us</a></li>
                </ul>
            </div>

            <!-- Customer Care -->
            <div class="footer-col">
                <h4>Customer Care</h4>
                <ul class="footer-links">
                    <li><a href="#">Track Order</a></li>
                    <li><a href="#">Returns & Refunds</a></li>
                    <li><a href="#">Size Guide</a></li>
                    <li><a href="#">Contact Us</a></li>
                </ul>
            </div>

            <!-- Newsletter -->
            <div class="footer-col">
                <h4>Join Our Fashion Story</h4>
                <p style="font-size:0.875rem;color:#A89B8F;margin-bottom:1rem;">Get exclusive preview invitations, seasonal lookbooks & special offers.</p>
                <form class="newsletter-form">
                    <input type="email" placeholder="Enter your email" required>
                    <button type="submit" aria-label="Subscribe"><i class="fas fa-arrow-right"></i></button>
                </form>
                <div style="font-size:0.75rem;color:#8C8074;">We respect your privacy. Unsubscribe anytime.</div>
            </div>
        </div>

        <div class="footer-bottom">
            <div>&copy; <?= date('Y') ?> Thread & Tale. All rights reserved. Powered by Supabase PostgreSQL.</div>
            <div style="display:flex;gap:1.5rem;">
                <a href="<?= base_url('admin/login.php') ?>" style="color:#C5A059;font-weight:600;"><i class="fas fa-lock"></i> Admin Portal</a>
            </div>
        </div>
    </div>
</footer>

<script src="<?= asset('assets/js/main.js') ?>"></script>
</body>
</html>
