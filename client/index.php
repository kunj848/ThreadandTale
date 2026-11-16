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

        <!-- Dynamic Product Track or Animated Maintenance Mode -->
        <?php if (!empty($dbProducts)): ?>
            <!-- Horizontal Swiper Product Track (100% Dynamic Database Products) -->
            <div id="repertoireSwiperTrack" class="couture-swiper-track" style="display: flex; gap: 1.5rem; overflow-x: auto; scroll-behavior: smooth; padding-bottom: 1.5rem; scrollbar-width: none; -ms-overflow-style: none; cursor: grab;">
                <?php foreach (array_slice($dbProducts, 0, 16) as $p): 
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
                                <img src="<?= $img ?>" alt="<?= e($name) ?>" class="tt-prod-img" loading="lazy" onerror="this.src='<?= asset('assets/images/logo.jpg') ?>'">
                            </a>
                        </div>
                        <div class="tt-prod-body">
                            <div>
                                <h3 class="tt-prod-title">
                                    <a href="<?= base_url('client/product-details.php?slug=' . urlencode($slug)) ?>"><?= e($name) ?></a>
                                </h3>
                                <div class="tt-prod-price-row">
                                    <span class="tt-prod-price" style="color: #ECC880;">&#8377;<?= number_format($price > 0 ? $price : 0) ?></span>
                                    <?php if ($mrp > $price): ?>
                                        <span class="tt-prod-mrp">&#8377;<?= number_format($mrp) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <button type="button" class="tt-prod-add-btn" style="background: rgba(212,175,55,0.15); border-color: #ECC880; color: #ECC880;" onclick="window.TT_CART ? window.TT_CART.addItem({id:'<?= $p['id'] ?? '' ?>', name:'<?= addslashes($name) ?>', price:<?= $price ?>, image:'<?= $img ?>'}) : alert('✨ Added to Bag: <?= addslashes($name) ?>')">
                                <i class="fas fa-shopping-bag"></i> Acquire Creation
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <!-- Luxury Animated Maintenance Mode Card (Displayed When No Dynamic Products in DB) -->
            <div class="couture-maintenance-banner" style="position: relative; overflow: hidden; background: linear-gradient(135deg, rgba(26, 17, 12, 0.95) 0%, rgba(14, 10, 8, 0.98) 100%); border: 1.5px solid rgba(229, 184, 105, 0.45); border-radius: 26px; padding: 4rem 2rem; text-align: center; box-shadow: 0 25px 60px rgba(0, 0, 0, 0.6), 0 0 40px rgba(212, 175, 55, 0.15);">
                <!-- Animated Pulsing Halo Background -->
                <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 320px; height: 320px; background: radial-gradient(circle, rgba(212, 175, 55, 0.22) 0%, transparent 70%); border-radius: 50%; filter: blur(35px); pointer-events: none; animation: ttPulseGlow 3s ease-in-out infinite alternate;"></div>

                <div style="position: relative; z-index: 2; max-width: 640px; margin: 0 auto;">
                    <!-- Animated Spinning Golden Gear & Alert Icon -->
                    <div style="margin-bottom: 1.5rem; display: inline-flex; position: relative;">
                        <div style="width: 82px; height: 82px; border-radius: 50%; background: radial-gradient(circle, #2D1E12 0%, #150E09 100%); border: 2px solid #E5B869; display: flex; align-items: center; justify-content: center; box-shadow: 0 0 30px rgba(229, 184, 105, 0.4); animation: ttIconBounce 2.5s ease-in-out infinite alternate;">
                            <i class="fas fa-tools" style="font-size: 2rem; color: #FDE68A; animation: ttWrenchRotate 4s linear infinite;"></i>
                        </div>
                        <span style="position: absolute; bottom: 0; right: 0; width: 26px; height: 26px; border-radius: 50%; background: #EF4444; border: 2px solid #140E0A; display: flex; align-items: center; justify-content: center; font-size: 0.75rem; color: #FFF; animation: pulse 1.5s infinite;">
                            <i class="fas fa-exclamation"></i>
                        </span>
                    </div>

                    <div style="display: inline-block; padding: 5px 18px; border-radius: 50px; background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.4); color: #FCA5A5; font-size: 0.8rem; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; margin-bottom: 1rem;">
                        <i class="fas fa-hard-hat" style="margin-right: 6px;"></i> Atelier Notice
                    </div>

                    <h3 style="font-family: 'Playfair Display', Georgia, serif; font-size: clamp(1.8rem, 3.5vw, 2.5rem); color: #FFFDF9; margin-bottom: 0.8rem; font-weight: 700; letter-spacing: 0.5px;">
                        website under maintainences mode Sorry!!!!!
                    </h3>

                    <p style="color: #D6C7B2; font-size: 1.05rem; line-height: 1.7; margin-bottom: 1.8rem; font-weight: 400;">
                        Our digital haute couture atelier is currently in maintenance mode with zero active catalog items published. As soon as products are added to the database via Admin Portal, creations will instantly appear here automatically!
                    </p>

                    <div style="display: flex; justify-content: center; align-items: center; gap: 14px; flex-wrap: wrap;">
                        <a href="<?= base_url('admin/login.php') ?>" style="display: inline-flex; align-items: center; gap: 8px; background: linear-gradient(135deg, #FDE68A 0%, #E5B869 55%, #C59A45 100%); color: #120A05; padding: 12px 28px; border-radius: 50px; font-weight: 800; font-size: 0.92rem; text-decoration: none; box-shadow: 0 8px 25px rgba(229, 184, 105, 0.4); transition: transform 0.2s ease;">
                            <i class="fas fa-plus-circle"></i> Add Products in Admin Portal
                        </a>
                        <button type="button" onclick="location.reload()" style="display: inline-flex; align-items: center; gap: 8px; background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(229, 184, 105, 0.35); color: #FDE68A; padding: 12px 24px; border-radius: 50px; font-weight: 700; font-size: 0.92rem; cursor: pointer; transition: background 0.2s ease;">
                            <i class="fas fa-sync-alt"></i> Refresh Catalog
                        </button>
                    </div>
                </div>
            </div>

            <style>
            @keyframes ttPulseGlow {
                0% { transform: translate(-50%, -50%) scale(0.85); opacity: 0.4; }
                100% { transform: translate(-50%, -50%) scale(1.15); opacity: 0.85; }
            }
            @keyframes ttIconBounce {
                0% { transform: translateY(0); }
                100% { transform: translateY(-6px); }
            }
            @keyframes ttWrenchRotate {
                0% { transform: rotate(0deg); }
                25% { transform: rotate(15deg); }
                50% { transform: rotate(0deg); }
                75% { transform: rotate(-15deg); }
                100% { transform: rotate(0deg); }
            }
            </style>
        <?php endif; ?>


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
