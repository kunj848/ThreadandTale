<?php
$pageTitle = "The Golden Era of Couture — Thread & Tale";
$activeNav = 'home';
require_once __DIR__ . '/includes/header.php';

// Fetch Live Products from MongoDB Atlas (with graceful fallback)
$featuredData = ProductService::getProducts(['status' => 'active'], 1, 16);
$dbProducts = $featuredData['products'] ?? [];
?>

<div class="couture-page-shell" style="min-height: 100vh; overflow-x: hidden;">

    <!-- =======================================================================
         1. HERO SECTION — "THE GOLDEN ERA OF COUTURE"
         ======================================================================= -->
    <section class="couture-hero-wrapper">
        <div class="container">
            <!-- Central Headline & Editorial Tabs -->
            <div class="couture-hero-center-header">
                <div class="couture-edition-pill">
                    <span>✦</span> AUTUMN / WINTER &bull; HAUTE COUTURE <span>✦</span>
                </div>
                <h1 class="couture-hero-title">
                    The Golden Era of <em>Couture</em>
                </h1>
                <p class="couture-hero-sub">
                    Handcrafted heritage weaves, sculpted silhouettes, and bespoke Indian craftsmanship. Preserving centuries of royal textile art for the contemporary connoisseur.
                </p>
            </div>

            <!-- Spotlight Showcase Card (Couple Couture Masterpiece) -->
            <div class="couture-spotlight-card">
                <div class="couture-spotlight-img-wrap">
                    <img src="<?= asset('assets/images/couture_hero_hd_banner.jpg') ?>" alt="Royal Golden Indian Couture" class="couture-spotlight-img">
                </div>
                <div class="couture-spotlight-content">
                    <div class="couture-spotlight-badge">
                        <i class="fas fa-crown" style="margin-right: 6px;"></i> Imperial Masterpiece
                    </div>
                    <h2 class="couture-spotlight-title">
                        Sovereign Zardozi Cape &amp; Obsidian Suit
                    </h2>
                    <p class="couture-spotlight-desc">
                        A tribute to eternal Indian royal splendor. Featuring micro-wire gold zardozi bullion needlework across pure mulberry tissue silk, accompanied by an obsidian cashmere ceremonial bandhgala.
                    </p>

                    <!-- Technical Specs Grid -->
                    <div class="couture-specs-grid">
                        <div class="couture-spec-item">
                            <div class="spec-label">Artisanal Hours</div>
                            <div class="spec-val">740+ Hours</div>
                        </div>
                        <div class="couture-spec-item">
                            <div class="spec-label">Zari Purity</div>
                            <div class="spec-val">24k Bullion Thread</div>
                        </div>
                        <div class="couture-spec-item">
                            <div class="spec-label">Origin</div>
                            <div class="spec-val">Surat &amp; Varanasi</div>
                        </div>
                        <div class="couture-spec-item">
                            <div class="spec-label">Edition</div>
                            <div class="spec-val">1 of 12 Worldwide</div>
                        </div>
                    </div>

                    <div style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
                        <a href="<?= base_url('client/products.php') ?>" class="tt-btn tt-btn-gold" style="padding: 12px 28px; font-weight: 700; border-radius: 50px;">
                            <i class="fas fa-gem"></i> Acquire Creation &bull; &#8377;2,85,000
                        </a>
                        <a href="<?= base_url('client/contact.php') ?>" class="tt-btn tt-btn-outline-gold" style="padding: 12px 24px; border-radius: 50px;">
                            <i class="fas fa-calendar-alt"></i> Request Private Fitting
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- =======================================================================
         2. CURATED DEPARTMENT TRIAD (WOMEN, MEN, CHILD)
         ======================================================================= -->
    <section class="container" style="padding-bottom: 5.5rem;">
        <div class="tt-sec-header" style="text-align: left; margin-bottom: 1rem;">
            <div style="font-size: 0.75rem; letter-spacing: 0.25em; color: #ECC880; font-weight: 700; text-transform: uppercase; margin-bottom: 0.5rem;">
                HAUTE DEPARTMENTS
            </div>
            <div style="display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <h2 class="couture-hero-title" style="font-size: clamp(2rem, 4vw, 3rem); margin: 0;">
                        Curated Department Triad
                    </h2>
                </div>
                <p style="color: #A99B88; max-width: 420px; margin: 0; font-size: 0.9rem; line-height: 1.6;">
                    Tailored collections curated across three regal tiers. Crafted with exquisite natural fibers and heritage handlooms.
                </p>
            </div>
        </div>

        <div class="couture-triad-grid">
            <!-- Triad 1: Women's Atelier (Traditional Indian Wear) -->
            <a href="<?= base_url('client/category.php?slug=women') ?>" class="couture-triad-card">
                <div class="couture-triad-media">
                    <img src="<?= asset('assets/images/triad_women_traditional.jpg') ?>" alt="Women's Traditional Indian Wear">
                </div>
                <div class="couture-triad-body">
                    <div>
                        <div class="couture-triad-tag">DEPARTMENT 01 &bull; TRADITIONAL</div>
                        <h3 class="couture-triad-title">Women's Traditional</h3>
                        <p class="couture-triad-desc">
                            Authentic Punjabi suits, royal Patola silk sarees, heritage embroidered dupattas, and festive bridal couture.
                        </p>
                    </div>
                    <div class="couture-triad-link">
                        Explore Women's Traditional <i class="fas fa-arrow-right"></i>
                    </div>
                </div>
            </a>

            <!-- Triad 2: Men's Tailoring (Formal Suits) -->
            <a href="<?= base_url('client/category.php?slug=men') ?>" class="couture-triad-card">
                <div class="couture-triad-media">
                    <img src="<?= asset('assets/images/triad_men_formal.jpg') ?>" alt="Men's Formal Suits & Tailoring">
                </div>
                <div class="couture-triad-body">
                    <div>
                        <div class="couture-triad-tag">DEPARTMENT 02 &bull; FORMAL</div>
                        <h3 class="couture-triad-title">Men's Formal Suits</h3>
                        <p class="couture-triad-desc">
                            Luxury tailored 2-piece and 3-piece formal blazers, executive tuxedo suits, and structured evening suits.
                        </p>
                    </div>
                    <div class="couture-triad-link">
                        Explore Men's Formal <i class="fas fa-arrow-right"></i>
                    </div>
                </div>
            </a>

            <!-- Triad 3: Petite Couture (Child Clothes) -->
            <a href="<?= base_url('client/category.php?slug=child') ?>" class="couture-triad-card">
                <div class="couture-triad-media">
                    <img src="<?= asset('assets/images/triad_child_festive.jpg') ?>" alt="Child & Kids Clothes">
                </div>
                <div class="couture-triad-body">
                    <div>
                        <div class="couture-triad-tag">DEPARTMENT 03 &bull; KIDS</div>
                        <h3 class="couture-triad-title">Child &amp; Kids Clothes</h3>
                        <p class="couture-triad-desc">
                            Delightful festive kurtas, lightweight chaniya cholis, sherwani jackets, and comfortable party wear for boys &amp; girls.
                        </p>
                    </div>
                    <div class="couture-triad-link">
                        Explore Kids Clothes <i class="fas fa-arrow-right"></i>
                    </div>
                </div>
            </a>
        </div>
    </section>

    <!-- =======================================================================
         3. THE PERMANENT REPERTOIRE (LIVE PRODUCT SWIPER SLIDER)
         ======================================================================= -->
    <section class="container" style="padding-bottom: 5.5rem;">
        <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 2rem; flex-wrap: wrap; gap: 1rem;">
            <div>
                <div style="font-size: 0.75rem; letter-spacing: 0.25em; color: #ECC880; font-weight: 700; text-transform: uppercase; margin-bottom: 0.4rem;">
                    SIGNATURE CURATION
                </div>
                <h2 class="couture-hero-title" style="font-size: clamp(2rem, 4vw, 2.8rem); margin: 0;">
                    The Permanent Repertoire
                </h2>
            </div>
            
            <!-- Swiper Slider Navigation Arrows -->
            <div style="display: flex; gap: 12px; align-items: center;">
                <button type="button" id="repertoirePrevBtn" onclick="slideRepertoire(-1)" class="couture-slider-btn" aria-label="Previous Slide">
                    <i class="fas fa-arrow-left"></i>
                </button>
                <button type="button" id="repertoireNextBtn" onclick="slideRepertoire(1)" class="couture-slider-btn" aria-label="Next Slide">
                    <i class="fas fa-arrow-right"></i>
                </button>
            </div>
        </div>

        <!-- Horizontal Swiper Product Track -->
        <div id="repertoireSwiperTrack" class="couture-swiper-track" style="display: flex; gap: 1.5rem; overflow-x: auto; scroll-behavior: smooth; padding-bottom: 1.5rem; scrollbar-width: none; -ms-overflow-style: none; cursor: grab;">
            <?php 
            $catalogDisplay = !empty($dbProducts) ? array_slice($dbProducts, 0, 16) : [
                ['name' => 'Imperial Velvet Cape', 'price' => 12500, 'sale_price' => 16500, 'image_url' => 'assets/images/kurti.jpg', 'slug' => 'imperial-velvet-cape'],
                ['name' => 'Obsidian Silk Sherwani', 'price' => 18900, 'sale_price' => 24000, 'image_url' => 'assets/images/men_col.jpg', 'slug' => 'obsidian-silk-sherwani'],
                ['name' => 'Sapphire Zari Kurta', 'price' => 8500, 'sale_price' => 11000, 'image_url' => 'assets/images/shirt.jpg', 'slug' => 'sapphire-zari-kurta'],
                ['name' => 'Gilded Brocade Clutch', 'price' => 4200, 'sale_price' => 6000, 'image_url' => 'assets/images/accessories_col.jpg', 'slug' => 'gilded-brocade-clutch']
            ];
            foreach ($catalogDisplay as $p): 
                $price = (float)($p['price'] ?? 0);
                $mrp = (float)($p['sale_price'] ?? ($price * 1.35));
                if ($mrp <= $price) $mrp = $price * 1.35;
                $img = !empty($p['image_url']) ? asset($p['image_url']) : asset('assets/images/logo.jpg');
                $slug = $p['slug'] ?? '';
                $name = $p['name'] ?? 'Couture Masterpiece';
            ?>
                <div class="tt-prod-card" style="background: #140E0A; border-color: rgba(212,175,55,0.25); min-width: 280px; max-width: 300px; flex-shrink: 0;">
                    <div class="tt-prod-media">
                        <span class="tt-prod-badge" style="background: #E5B869; color: #120A05;">Atelier</span>
                        <button type="button" class="tt-prod-wishlist-btn" onclick="this.classList.toggle('active')" aria-label="Add to Wishlist">
                            <i class="far fa-heart"></i>
                        </button>
                        <a href="<?= base_url('client/product-details.php?slug=' . urlencode($slug)) ?>">
                            <img src="<?= $img ?>" alt="<?= e($name) ?>" class="tt-prod-img" loading="lazy">
                        </a>
                    </div>
                    <div class="tt-prod-body">
                        <div>
                            <h3 class="tt-prod-title">
                                <a href="<?= base_url('client/product-details.php?slug=' . urlencode($slug)) ?>"><?= e($name) ?></a>
                            </h3>
                            <div class="tt-prod-price-row">
                                <span class="tt-prod-price" style="color: #ECC880;">&#8377;<?= number_format($price > 0 ? $price : 8500) ?></span>
                                <span class="tt-prod-mrp">&#8377;<?= number_format($mrp) ?></span>
                            </div>
                        </div>
                        <button type="button" class="tt-prod-add-btn" style="background: rgba(212,175,55,0.15); border-color: #ECC880; color: #ECC880;" onclick="window.TT_CART ? window.TT_CART.addItem({id:'<?= $p['id'] ?? '' ?>', name:'<?= addslashes($name) ?>', price:<?= $price ?>, image:'<?= $img ?>'}) : alert('✨ Added to Bag: <?= addslashes($name) ?>')">
                            <i class="fas fa-shopping-bag"></i> Acquire Creation
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <script>
        function slideRepertoire(direction) {
            var track = document.getElementById('repertoireSwiperTrack');
            if (!track) return;
            // Scroll distance: calculate single card width + gap or standard ~320px
            var card = track.querySelector('.tt-prod-card');
            var step = card ? (card.offsetWidth + 24) : 320;
            
            // Loop around if at edge
            var maxScroll = track.scrollWidth - track.clientWidth;
            if (direction > 0 && track.scrollLeft >= maxScroll - 10) {
                track.scrollTo({ left: 0, behavior: 'smooth' });
            } else if (direction < 0 && track.scrollLeft <= 10) {
                track.scrollTo({ left: maxScroll, behavior: 'smooth' });
            } else {
                track.scrollBy({ left: direction * step, behavior: 'smooth' });
            }
        }

        document.addEventListener('DOMContentLoaded', function() {
            var track = document.getElementById('repertoireSwiperTrack');
            if (!track) return;

            // Touch & Mouse Drag to scroll implementation
            var isDown = false;
            var startX, scrollLeft;

            track.addEventListener('mousedown', function(e) {
                isDown = true;
                track.style.cursor = 'grabbing';
                startX = e.pageX - track.offsetLeft;
                scrollLeft = track.scrollLeft;
            });
            track.addEventListener('mouseleave', function() {
                isDown = false;
                track.style.cursor = 'grab';
            });
            track.addEventListener('mouseup', function() {
                isDown = false;
                track.style.cursor = 'grab';
            });
            track.addEventListener('mousemove', function(e) {
                if (!isDown) return;
                e.preventDefault();
                var x = e.pageX - track.offsetLeft;
                var walk = (x - startX) * 1.5;
                track.scrollLeft = scrollLeft - walk;
            });
        });
        </script>
    </section>

</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
