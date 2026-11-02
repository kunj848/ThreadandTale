<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
?>
<!-- Luxury Golden Footer -->
<footer style="background:#1B1713; color:#EFE8DC; padding:4rem 0 2rem; border-top:1px solid #C59B27; margin-top:4rem;">
    <div class="container">
        <div style="display:grid; grid-template-columns: 2fr 1fr 1fr 1.5fr; gap:3rem; margin-bottom:3rem;">
            <!-- Brand -->
            <div>
                <div style="display:flex; align-items:center; gap:0.75rem; margin-bottom:1rem;">
                    <img src="<?= asset('assets/images/logo.jpg') ?>" alt="Thread & Tale" style="width:40px; height:40px; border-radius:50%; object-fit:cover; border:2px solid #C59B27;">
                    <div>
                        <div style="font-size:1.4rem; font-weight:800; color:#FFFFFF; font-family:'Playfair Display', serif;">Thread &amp; Tale</div>
                        <div style="font-size:0.7rem; color:#C59B27; letter-spacing:1px; text-transform:uppercase;">Fashion Stories For Every You</div>
                    </div>
                </div>
                <p style="font-size:0.9rem; color:#A89E90; line-height:1.7; margin-bottom:1.5rem;">
                    Discover handcrafted ethnic fashion, contemporary luxury menswear, footwear and curated lifestyle accessories.
                </p>
                <div style="display:flex; gap:1rem; color:#C59B27; font-size:1.15rem;">
                    <a href="#" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="#" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="#" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                    <a href="#" aria-label="Pinterest"><i class="fab fa-pinterest-p"></i></a>
                </div>
            </div>

            <!-- Quick Links -->
            <div>
                <h4 style="color:#FFFFFF; font-size:1.05rem; font-weight:700; margin-bottom:1.25rem;">Quick Links</h4>
                <ul style="list-style:none; display:flex; flex-direction:column; gap:0.75rem; font-size:0.9rem;">
                    <li><a href="<?= base_url('client/index.php') ?>" style="color:#A89E90;">Home</a></li>
                    <li><a href="<?= base_url('client/products.php') ?>" style="color:#A89E90;">Shop Collections</a></li>
                    <li><a href="<?= base_url('client/category.php?slug=women') ?>" style="color:#A89E90;">Women Ethnic Wear</a></li>
                    <li><a href="<?= base_url('client/category.php?slug=men') ?>" style="color:#A89E90;">Men Trending Fashion</a></li>
                </ul>
            </div>

            <!-- Customer Service -->
            <div>
                <h4 style="color:#FFFFFF; font-size:1.05rem; font-weight:700; margin-bottom:1.25rem;">Customer Care</h4>
                <ul style="list-style:none; display:flex; flex-direction:column; gap:0.75rem; font-size:0.9rem;">
                    <li><a href="#" style="color:#A89E90;">Track Order</a></li>
                    <li><a href="#" style="color:#A89E90;">Returns & Refunds</a></li>
                    <li><a href="#" style="color:#A89E90;">Size Guide</a></li>
                    <li><a href="<?= base_url('client/about.php') ?>" style="color:#A89E90;">About Us</a></li>
                </ul>
            </div>

            <!-- Newsletter -->
            <div>
                <h4 style="color:#FFFFFF; font-size:1.05rem; font-weight:700; margin-bottom:1.25rem;">Newsletter</h4>
                <p style="font-size:0.85rem; color:#A89E90; margin-bottom:1rem;">Subscribe to get private sale invites and festive coupons.</p>
                <div style="display:flex; gap:0.5rem;">
                    <input type="email" placeholder="Enter your email" style="background:rgba(255,255,255,0.08); border:1px solid #3A3228; padding:0.65rem 1rem; border-radius:50px; color:#FFFFFF; outline:none; font-size:0.85rem; width:100%;">
                    <button type="button" style="background:#B68620; border:none; color:#FFFFFF; width:40px; height:40px; border-radius:50%; cursor:pointer; display:flex; align-items:center; justify-content:center;">
                        <i class="fas fa-arrow-right"></i>
                    </button>
                </div>
            </div>
        </div>

        <div style="border-top:1px solid #2B241E; padding-top:1.5rem; display:flex; justify-content:space-between; align-items:center; font-size:0.8rem; color:#7E7569; flex-wrap:wrap; gap:1rem;">
            <div>&copy; <?= date('Y') ?> Thread &amp; Tale. All rights reserved. Powered by MongoDB Atlas.</div>
            <div>
                <a href="<?= base_url('admin/login.php') ?>" style="color:#C59B27; font-weight:600;"><i class="fas fa-lock"></i> Admin Portal</a>
            </div>
        </div>
    </div>
</footer>

<script src="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/js/all.min.js"></script>
<!-- Lenis Smooth Scroll Engine (Official Lenis.dev bundle) -->
<script src="https://unpkg.com/lenis@1.1.20/dist/lenis.min.js"></script>
<script src="<?= asset('assets/js/stylekart-3d.js') ?>"></script>
<!-- Premium Animation Enhancement Suite (Zero UI Regression) -->
<script src="<?= asset('assets/js/particles.js') ?>" defer></script>
<script src="<?= asset('assets/js/animations.js') ?>" defer></script>
</body>
</html>
