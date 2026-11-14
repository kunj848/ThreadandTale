<?php
$pageTitle = "Thread & Tale — Wear Your Story | Handcrafted Luxury Ethnic Fashion";
$activeNav = 'home';
require_once __DIR__ . '/includes/header.php';

// Fetch Live Products from MongoDB Atlas
$featuredData = ProductService::getProducts(['status' => 'active'], 1, 12);
$dbProducts = $featuredData['products'] ?? [];

// Category wise slices
$newArrivals = array_slice($dbProducts, 0, 4);
$trendingProducts = count($dbProducts) > 4 ? array_slice($dbProducts, 4, 4) : $dbProducts;
?>

<main class="container">
    <!-- =======================================================================
         1. EDITORIAL HERO SECTION ("WEAR YOUR STORY")
         ======================================================================= -->
    <section class="hero-wrapper">
        <div class="hero-box editorial-hero-box">
            <!-- Left Column: Wear Your Story Typography & CTAs -->
            <div class="hero-left-col">
                <div class="hero-tagline">AUTUMN / WINTER 2026</div>
                <h1 class="hero-main-title editorial-title">
                    Wear Your<br><span>Story</span>
                </h1>
                <p class="hero-desc">
                    Timeless Indian luxury couture crafted with heritage handloom weaves, pure zari detailing, and contemporary silhouettes.
                </p>

                <div class="hero-cta-group">
                    <a href="<?= base_url('client/products.php') ?>" class="tt-btn tt-btn-primary">
                        Shop Now <i class="fas fa-arrow-right" style="margin-left: 0.5rem;"></i>
                    </a>
                    <a href="<?= base_url('client/category.php?slug=women') ?>" class="tt-btn tt-btn-outline">
                        Explore Collection
                    </a>
                </div>

                <!-- Verified Ratings & Social Proof -->
                <div class="hero-social-proof" style="display: flex; align-items: center; gap: 1rem; margin-top: 2rem;">
                    <div style="background: var(--tt-secondary); border: 1px solid var(--tt-border); padding: 0.5rem 1rem; border-radius: var(--tt-radius-full); display: flex; align-items: center; gap: 0.5rem;">
                        <span style="font-weight: 700; color: var(--tt-gold-dark); font-size: 0.95rem;">★ 4.9 / 5.0</span>
                        <span style="color: var(--tt-border); font-size: 0.8rem;">|</span>
                        <span style="font-size: 0.82rem; color: var(--tt-espresso); font-weight: 500;">Over 10,000+ Bespoke Patrons</span>
                    </div>
                </div>
            </div>

            <!-- Right Column: Editorial Indian Fashion Model with Floating Festive Pill -->
            <div class="hero-editorial-media-col">
                <div class="editorial-image-frame" style="position: relative; border-radius: var(--tt-radius-md); overflow: hidden; box-shadow: var(--tt-shadow-card);">
                    <img src="<?= asset('assets/images/threadtale_hero_editorial.jpg') ?>" alt="Indian Festive Couture Model" class="editorial-model-img" style="width: 100%; height: 100%; object-fit: cover;">
                    
                    <!-- Floating Festive Edit Pill -->
                    <div class="floating-festive-pill">
                        <div>
                            <div class="festive-pill-title">Festive Edit</div>
                            <div class="festive-pill-sub">Elegance for Every Celebration</div>
                        </div>
                        <a href="<?= base_url('client/category.php?slug=women') ?>" class="festive-pill-btn" aria-label="Explore Festive Edit">
                            <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- =======================================================================
         PURE ZARI INFINITE SCROLLING TICKER
         ======================================================================= -->
    <div class="noolam-ticker-strip">
        <div class="noolam-ticker-track">
            <div class="noolam-ticker-item">
                <span>TRY THE LOOK</span><span class="gold-dot">✦</span>
                <span>PURE ZARI HANDLOOM</span><span class="gold-dot">✦</span>
                <span>THE ATELIER RAIL</span><span class="gold-dot">✦</span>
                <span>BRIDAL HEIRLOOMS</span><span class="gold-dot">✦</span>
                <span>SILK IN MOTION</span><span class="gold-dot">✦</span>
                <span>HAUTE COUTURE ATELIER</span><span class="gold-dot">✦</span>
            </div>
            <div class="noolam-ticker-item">
                <span>TRY THE LOOK</span><span class="gold-dot">✦</span>
                <span>PURE ZARI HANDLOOM</span><span class="gold-dot">✦</span>
                <span>THE ATELIER RAIL</span><span class="gold-dot">✦</span>
                <span>BRIDAL HEIRLOOMS</span><span class="gold-dot">✦</span>
                <span>SILK IN MOTION</span><span class="gold-dot">✦</span>
                <span>HAUTE COUTURE ATELIER</span><span class="gold-dot">✦</span>
            </div>
        </div>
    </div>

    <!-- =======================================================================
         SECTION 1: "TRY THE LOOK" INTERACTIVE STAGE & IN THIS LOOK BUNDLE PANEL
         ======================================================================= -->
    <section class="section-container" style="padding: 4rem 0;">
        <div class="noolam-sec-head">
            <span class="noolam-sec-eyebrow">Styled Head to Toe</span>
            <h2 class="noolam-sec-title">Try the <span class="grad-accent">Look.</span></h2>
            <p class="noolam-sec-desc">Explore luxury looks styled head to toe. Drag or tap any ensemble to inspect individual pieces.</p>
        </div>

        <div class="noolam-look-wrap">
            <div class="noolam-look-grid">
                <!-- Left: 3D Stage Carousel with Depth, Blur & Scaling -->
                <div>
                    <div class="look-stage-viewport" id="lookStageViewport">
                        <?php foreach ($dbProducts as $idx => $prod): 
                            $slug = $prod['slug'] ?? '';
                            $img = asset($prod['image_url'] ?? 'assets/images/logo.jpg');
                            $name = $prod['name'] ?? 'Couture Style';
                            $priceVal = (float)($prod['price'] ?? 0);
                        ?>
                            <div class="look-model-card" data-index="<?= $idx ?>" data-name="<?= e($name) ?>" data-price="₹<?= number_format($priceVal) ?>" data-img="<?= $img ?>" data-slug="<?= e($slug) ?>" onclick="selectLookModel(<?= $idx ?>)">
                                <img src="<?= $img ?>" alt="<?= e($name) ?>" loading="lazy">
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <div class="look-controls-row">
                        <button type="button" class="look-nav-btn" onclick="stepLook(-1)" aria-label="Previous Look">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <span class="look-counter-pill" id="lookCounterPill">
                            1 of <?= count($dbProducts) ?> · <?= e($dbProducts[0]['name'] ?? 'Royal Style') ?>
                        </span>
                        <button type="button" class="look-nav-btn" onclick="stepLook(1)" aria-label="Next Look">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                </div>

                <!-- Right: "In This Look" Panel with Live Dynamic Calculations -->
                <div class="in-this-look-panel">
                    <div class="in-this-look-head">In this look</div>
                    <div class="in-this-look-sub">Complete ensemble tailored from certified heritage materials.</div>

                    <div class="look-items-list" id="inThisLookItemsList">
                        <!-- Dynamically populated from active model -->
                    </div>

                    <div class="look-bundle-box">
                        <div>
                            <div style="font-size:0.75rem; text-transform:uppercase; letter-spacing:0.08em; opacity:0.8;">Bundle Special (10% Off)</div>
                            <div style="font-size:1.35rem; font-weight:800; color:#ECC880; font-family:var(--tt-font-heading);" id="bundlePriceText">
                                ₹<?= !empty($dbProducts[0]['price']) ? number_format(round(((float)$dbProducts[0]['price'] * 1.6) * 0.9)) : '1,450' ?>
                            </div>
                        </div>
                        <button type="button" class="look-bundle-btn" onclick="addBundleToBag()">
                            Add Look to Bag <i class="fas fa-shopping-bag"></i>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- =======================================================================
         SECTION 2: "PICK A SILK" INTERACTIVE PALETTE
         ======================================================================= -->
    <section class="section-container noolam-silk-wrap" style="padding: 4rem 0;">
        <div class="noolam-sec-head">
            <span class="noolam-sec-eyebrow">Interactive Palette</span>
            <h2 class="noolam-sec-title">Pick a <span class="grad-accent">Palette</span></h2>
            <p class="noolam-sec-desc">Tilt a card, feel the drape, or click to inspect handwoven couture textures.</p>
        </div>

        <div class="noolam-silk-track" id="silkTrack">
            <?php 
            $paletteBgs = [
                ['bg' => 'linear-gradient(145deg, #162d88 0%, #0d1a4d 100%)', 'title' => 'ROYAL NAVY', 'ink' => '#FFFFFF'],
                ['bg' => 'linear-gradient(145deg, #a88226 0%, #684f13 100%)', 'title' => 'ANTIQUE GOLD', 'ink' => '#FFFFFF'],
                ['bg' => 'linear-gradient(145deg, #781729 0%, #460d17 100%)', 'title' => 'CRIMSON SILK', 'ink' => '#FFFFFF'],
                ['bg' => 'linear-gradient(145deg, #135d54 0%, #082925 100%)', 'title' => 'EMERALD ZARI', 'ink' => '#FFFFFF']
            ];

            foreach ($dbProducts as $idx => $prod): 
                $pal = $paletteBgs[$idx % count($paletteBgs)];
                $img = asset($prod['image_url'] ?? 'assets/images/logo.jpg');
                $price = (float)($prod['price'] ?? 0);
                $name = $prod['name'] ?? 'Artisanal Edition';
                $slug = $prod['slug'] ?? '';
            ?>
                <div class="noolam-silk-card" style="background: <?= $pal['bg'] ?>;" onmousemove="tiltSilkCard(event, this)" onmouseleave="resetSilkCard(this)" onclick="window.location.href='<?= base_url('client/product-details.php?slug=' . urlencode($slug)) ?>'">
                    <div class="silk-card-bg-title"><?= e($pal['title']) ?></div>
                    <div class="silk-card-meta-top">
                        <span style="font-size:0.75rem; font-weight:800; letter-spacing:0.1em; color:<?= $pal['ink'] ?>;">EDITION 0<?= $idx + 1 ?></span>
                        <button type="button" class="silk-card-heart-btn" onclick="event.stopPropagation(); this.classList.toggle('active');">
                            <i class="far fa-heart"></i>
                        </button>
                    </div>

                    <div class="silk-card-img-wrap">
                        <img src="<?= $img ?>" alt="<?= e($name) ?>" loading="lazy">
                    </div>

                    <div class="silk-card-meta-bottom">
                        <div>
                            <div class="silk-card-name"><?= e($name) ?></div>
                            <div class="silk-card-price">₹<?= number_format($price > 0 ? $price : 950) ?></div>
                        </div>
                        <button type="button" class="silk-card-add-drop" title="Quick View" onclick="event.stopPropagation(); openQuickView({id: '<?= e($prod['id'] ?? '') ?>', name: '<?= e($name) ?>', price: '₹<?= number_format($price) ?>', original_price: '₹<?= number_format($price * 1.4) ?>', image: '<?= $img ?>', slug: '<?= e($slug) ?>'})">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- =======================================================================
         SECTION 3: "EVERY SILK ON THE RAIL" (The Atelier Collection)
         ======================================================================= -->
    <section class="section-container noolam-rack-wrap" style="padding: 4rem 0;">
        <div class="noolam-sec-head">
            <span class="noolam-sec-eyebrow">The Atelier Collection</span>
            <h2 class="noolam-sec-title">Every piece, <span class="grad-accent">on the rail.</span></h2>
            <p class="noolam-sec-desc">Simulated boutique hanger rail. Hover over a garment to lift it or click to inspect atelier details.</p>
        </div>

        <!-- Filter Chips -->
        <div class="rack-filter-chips">
            <button type="button" class="rack-chip active" onclick="filterRack('all', this)">All Pieces <i><?= count($dbProducts) ?></i></button>
            <button type="button" class="rack-chip" onclick="filterRack('blazer', this)">Suits &amp; Blazers</button>
            <button type="button" class="rack-chip" onclick="filterRack('kurti', this)">Kurtis &amp; Tunics</button>
        </div>

        <div class="rack-rail-container">
            <div class="rack-chrome-rod"></div>
            <div class="rack-items-row" id="rackItemsRow">
                <?php foreach ($dbProducts as $idx => $prod): 
                    $img = asset($prod['image_url'] ?? 'assets/images/logo.jpg');
                    $name = $prod['name'] ?? 'Bespoke Garment';
                    $price = (float)($prod['price'] ?? 0);
                    $stock = (int)($prod['stock_quantity'] ?? 10);
                    $slug = $prod['slug'] ?? '';
                    $realPrice = $price > 0 ? $price : 950;
                ?>
                    <div class="rack-hanger-card" onclick="openRackDetail(<?= htmlspecialchars(json_encode([
                        'id' => $prod['id'] ?? '',
                        'name' => $name,
                        'price' => $realPrice,
                        'stock' => $stock,
                        'img' => $img,
                        'slug' => $slug
                    ]), ENT_QUOTES, 'UTF-8') ?>)">
                        <!-- Wooden Hanger & Hook SVG -->
                        <svg class="hanger-hook-graphic" viewBox="0 0 50 45" fill="none">
                            <path d="M25,2 C21,2 18,5 18,9 C18,13 22,15 25,18 L25,24" stroke="#9CA3AF" stroke-width="2.5" stroke-linecap="round"/>
                            <path d="M5,38 L25,24 L45,38 Z" fill="#8B5A2B" stroke="#683F16" stroke-width="1.5"/>
                            <line x1="5" y1="38" x2="45" y2="38" stroke="#5C3612" stroke-width="2.5"/>
                        </svg>

                        <div class="hanger-garment-frame">
                            <img src="<?= $img ?>" alt="<?= e($name) ?>" loading="lazy">
                        </div>

                        <div class="hanger-caption">
                            <div class="hanger-title"><?= e($name) ?></div>
                            <div class="hanger-price">₹<?= number_format($realPrice) ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Hanger Detail Lightbox Modal -->
    <div class="rack-detail-modal-overlay" id="rackDetailModal" onclick="if(event.target === this) closeRackDetail();">
        <div class="rack-detail-box">
            <button type="button" class="rack-close-btn" onclick="closeRackDetail()">&times;</button>
            <div style="font-size:0.75rem; text-transform:uppercase; letter-spacing:0.15em; color:var(--tt-gold-dark); font-weight:800; margin-bottom:0.5rem;">Atelier Rail Inspect</div>
            <h3 id="modalGarmentTitle" style="font-family:var(--tt-font-heading); font-size:1.6rem; color:var(--tt-espresso); margin-bottom:0.35rem;">Style</h3>
            <div id="modalGarmentPrice" style="font-size:1.3rem; font-weight:700; color:var(--tt-gold-dark); margin-bottom:1.25rem;">₹950</div>

            <div style="width:220px; height:280px; margin:0 auto 1.5rem; border-radius:var(--tt-radius-md); overflow:hidden; border:2px solid var(--tt-gold-light); box-shadow:var(--tt-shadow-card);">
                <img id="modalGarmentImg" src="" alt="Garment" style="width:100%; height:100%; object-fit:cover;">
            </div>

            <div style="display:flex; justify-content:center; gap:0.5rem; margin-bottom:1.5rem;" id="modalSizeChips">
                <span style="border:1px solid var(--tt-gold); padding:4px 12px; border-radius:20px; font-weight:600; font-size:0.8rem; background:var(--tt-espresso); color:var(--tt-gold-light);">S</span>
                <span style="border:1px solid var(--tt-border); padding:4px 12px; border-radius:20px; font-weight:600; font-size:0.8rem; color:var(--tt-espresso);">M</span>
                <span style="border:1px solid var(--tt-border); padding:4px 12px; border-radius:20px; font-weight:600; font-size:0.8rem; color:var(--tt-espresso);">L</span>
                <span style="border:1px solid var(--tt-border); padding:4px 12px; border-radius:20px; font-weight:600; font-size:0.8rem; color:var(--tt-espresso);">XL</span>
            </div>

            <div style="display:flex; gap:1rem; justify-content:center;">
                <a id="modalDetailLink" href="products.php" class="tt-btn tt-btn-primary" style="padding:0.75rem 1.75rem; border-radius:30px; font-size:0.88rem;">
                    View Product Details <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>

    <!-- =======================================================================
         SECTION 4: "THE MUSE LOOKBOOK"
         ======================================================================= -->
    <section class="section-container noolam-reels-wrap" style="padding: 4rem 0;">
        <div class="noolam-sec-head">
            <span class="noolam-sec-eyebrow">Editorial Lookbook</span>
            <h2 class="noolam-sec-title">Couture, <span class="grad-accent">in silhouette.</span></h2>
            <p class="noolam-sec-desc">Experience royal couture captured in architectural sanctuaries across India.</p>
        </div>

        <div class="reels-arc-stage">
            <!-- Look 1 -->
            <div class="reel-arc-card" onclick="window.location.href='category.php?slug=women'">
                <img src="<?= asset('assets/images/kurti.jpg') ?>" alt="Artisanal Handloom">
                <div class="reel-overlay-info">
                    <div class="reel-sub">Pure Zari Handloom</div>
                    <div class="reel-title">Galli Sindoor</div>
                </div>
            </div>

            <!-- Look 2: Center Highlight -->
            <div class="reel-arc-card active-center" onclick="window.location.href='products.php'">
                <img src="<?= asset('assets/images/threadtale_hero_editorial.jpg') ?>" alt="Heritage Velvet Collection">
                <div class="reel-overlay-info">
                    <div class="reel-sub">Heritage Velvet &amp; Brocade</div>
                    <div class="reel-title">Marina Morning Royale</div>
                </div>
            </div>

            <!-- Look 3 -->
            <div class="reel-arc-card" onclick="window.location.href='category.php?slug=women'">
                <img src="<?= asset('assets/images/women_col.jpg') ?>" alt="Artisanal Georgette">
                <div class="reel-overlay-info">
                    <div class="reel-sub">Artisanal Georgette</div>
                    <div class="reel-title">Kanchi Swarna Weave</div>
                </div>
            </div>
        </div>
    </section>

    <!-- =======================================================================
         SECTION 5: NEW ARRIVALS (Using Central Component & 3:4 Luxury Layout)
         ======================================================================= -->
    <section class="section-container" style="padding: 4rem 0;">
        <div class="arrivals-header-wrap" style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 2.5rem;">
            <div class="arrivals-title-col">
                <span class="arrivals-kicker" style="font-size: 0.75rem; letter-spacing: 0.25em; text-transform: uppercase; color: var(--tt-gold-dark); font-weight: 600;">EXPLORE THE LATEST</span>
                <h2 class="arrivals-main-heading" style="font-family: var(--tt-font-heading); font-size: clamp(1.8rem, 3.5vw, 2.4rem); color: var(--tt-espresso); margin: 0.35rem 0;">
                    New Arrivals <span class="gold-sparkle-star" style="color: var(--tt-gold);">✦</span>
                </h2>
                <span class="arrivals-sub-caption" style="color: var(--tt-muted); font-size: 0.95rem;">Fresh Handcrafted Styles Curated for You</span>
            </div>
            <div>
                <a href="<?= base_url('client/products.php?sort=newest') ?>" class="tt-btn tt-btn-outline">
                    View All <i class="fas fa-arrow-right" style="margin-left: 0.5rem;"></i>
                </a>
            </div>
        </div>

        <div class="tt-product-grid">
            <?php 
            foreach ($newArrivals as $idx => $prod) {
                renderProductCard($prod, ['badge_label' => 'New Arrival', 'badge_type' => 'new']);
            }
            ?>
        </div>
    </section>

    <!-- =======================================================================
         SECTION 6: THE FESTIVE COLLECTION HERO BANNER
         ======================================================================= -->
    <section class="section-container" style="padding: 2rem 0;">
        <div class="festive-wide-banner">
            <img src="<?= asset('assets/images/threadtale_festive_banner.jpg') ?>" alt="The Festive Collection" class="festive-banner-bg-img">
            <div class="festive-banner-overlay-content">
                <div class="festive-serif-subtitle">The</div>
                <h2 class="festive-serif-title">Festive<br>Collection</h2>
                <p class="festive-banner-tagline">
                    Celebrate traditions with our most loved bespoke ethnic edits.
                </p>
                <a href="<?= base_url('client/category.php?slug=women') ?>" class="festive-banner-cta">
                    Explore Now <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- =======================================================================
         SECTION 7: SHOPPING BENEFITS & CLIENT SERVICES
         ======================================================================= -->
    <section class="trust-strip">
        <div class="trust-box">
            <div class="trust-icon-wrap"><i class="fas fa-truck"></i></div>
            <div>
                <div class="trust-title">Complimentary Shipping</div>
                <div class="trust-desc">On orders above ₹999 across India</div>
            </div>
        </div>
        <div class="trust-box">
            <div class="trust-icon-wrap"><i class="fas fa-shield-alt"></i></div>
            <div>
                <div class="trust-title">Secure Checkout</div>
                <div class="trust-desc">256-bit encrypted bank &amp; UPI gateway</div>
            </div>
        </div>
        <div class="trust-box">
            <div class="trust-icon-wrap"><i class="fas fa-sync-alt"></i></div>
            <div>
                <div class="trust-title">7-Day Doorstep Returns</div>
                <div class="trust-desc">Hassle-free luxury exchange guarantee</div>
            </div>
        </div>
        <div class="trust-box">
            <div class="trust-icon-wrap"><i class="fas fa-headset"></i></div>
            <div>
                <div class="trust-title">Atelier Concierge</div>
                <div class="trust-desc">7 days a week dedicated assistance</div>
            </div>
        </div>
    </section>

    <!-- =======================================================================
         SECTION 8: WHAT OUR PATRONS SAY (Testimonial Slider from Config)
         ======================================================================= -->
    <?php
    $testimonials = [
        [
            'quote' => 'Beautiful collection and breathtaking quality! The fit, handloom fabric, and delicate zari detailing are just perfect. Thread & Tale delivers pure royal elegance.',
            'author' => 'Riya Sharma',
            'location' => 'New Delhi',
            'stars' => 5
        ],
        [
            'quote' => 'The bespoke tailoring on my Bandhgala blazer was impeccable. Customer concierge was exceptionally helpful with custom sleeve length.',
            'author' => 'Vikramaditya Rathore',
            'location' => 'Jaipur',
            'stars' => 5
        ],
        [
            'quote' => 'Ordered pure handloom silk for a family wedding. Delivered within 3 days in exquisite bespoke gift packaging. Truly an international luxury standard.',
            'author' => 'Ananya Sen',
            'location' => 'Bengaluru',
            'stars' => 5
        ]
    ];
    ?>
    <section class="section-container testimonial-section" style="padding: 4rem 0;">
        <div class="testimonial-header">
            <div class="testimonial-title-col">
                <span class="testimonial-cross">✦</span>
                <h2 class="testimonial-title">What Our<br><span>Patrons</span> Say</h2>
            </div>

            <div class="testimonial-quote-box" id="testimonialActiveBox">
                <div>
                    <p class="testimonial-quote-text" id="testQuoteText">
                        “<?= e($testimonials[0]['quote']) ?>”
                    </p>
                    <div class="testimonial-author-row">
                        <span class="testimonial-author-name" id="testAuthorText">— <?= e($testimonials[0]['author']) ?> (<?= e($testimonials[0]['location']) ?>)</span>
                        <div class="testimonial-stars">
                            <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="testimonial-nav-arrows">
                <button type="button" class="testimonial-arrow-btn" onclick="prevTestimonial()" aria-label="Previous Testimonial"><i class="fas fa-chevron-left"></i></button>
                <button type="button" class="testimonial-arrow-btn active" onclick="nextTestimonial()" aria-label="Next Testimonial"><i class="fas fa-chevron-right"></i></button>
            </div>
        </div>
    </section>

    <!-- =======================================================================
         SECTION 9: JOIN OUR BESPOKE CIRCLE (Newsletter)
         ======================================================================= -->
    <section class="section-container" style="padding: 2rem 0 5rem;">
        <div class="newsletter-wrap" style="background: var(--tt-espresso); color: #fff; padding: 4rem 2rem; border-radius: var(--tt-radius-md); text-align: center;">
            <span style="font-size: 0.75rem; letter-spacing: 0.25em; text-transform: uppercase; color: var(--tt-gold-light); font-weight: 600;">Privileged Access</span>
            <h2 style="font-family: var(--tt-font-heading); font-size: clamp(2rem, 3.5vw, 2.5rem); margin: 0.5rem 0 1rem; color: #fff;">Join the Thread &amp; Tale Circle</h2>
            <p style="color: rgba(255,255,255,0.7); max-width: 500px; margin: 0 auto 2rem; font-size: 0.95rem;">
                Receive private previews of limited edition handloom drops, bespoke trunk shows, and artisanal stories.
            </p>
            <form onsubmit="event.preventDefault(); alert('✨ Welcome to the Thread & Tale Circle. You will receive private previews.'); this.reset();" style="display: flex; gap: 0.75rem; max-width: 460px; margin: 0 auto; justify-content: center; flex-wrap: wrap;">
                <input type="email" required placeholder="Enter your email address" style="flex: 1; min-width: 260px; padding: 0.9rem 1.25rem; border-radius: var(--tt-radius-full); border: 1px solid rgba(255,255,255,0.2); background: rgba(255,255,255,0.08); color: #fff; font-family: var(--tt-font-body); outline: none;">
                <button type="submit" class="tt-btn tt-btn-primary" style="padding: 0.9rem 1.75rem; border-radius: var(--tt-radius-full);">Subscribe</button>
            </form>
        </div>
    </section>
</main>

<script>
    // Live catalog exported from PHP
    const LIVE_CATALOG = <?= json_encode(array_values($dbProducts), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    let currentLookIndex = 0;

    // Testimonials
    const TESTIMONIALS = <?= json_encode($testimonials) ?>;
    let currentTestIdx = 0;

    function renderTestimonial(idx) {
        const item = TESTIMONIALS[idx];
        if (!item) return;
        const q = document.getElementById('testQuoteText');
        const a = document.getElementById('testAuthorText');
        if (q) q.textContent = `“${item.quote}”`;
        if (a) a.textContent = `— ${item.author} (${item.location})`;
    }

    function nextTestimonial() {
        currentTestIdx = (currentTestIdx + 1) % TESTIMONIALS.length;
        renderTestimonial(currentTestIdx);
    }

    function prevTestimonial() {
        currentTestIdx = (currentTestIdx - 1 + TESTIMONIALS.length) % TESTIMONIALS.length;
        renderTestimonial(currentTestIdx);
    }

    function updateLookStage() {
        const cards = document.querySelectorAll('.look-model-card');
        const total = cards.length;
        if (total === 0) return;

        cards.forEach((card, idx) => {
            let offset = idx - currentLookIndex;
            if (offset > total / 2) offset -= total;
            if (offset < -total / 2) offset += total;

            const absOffset = Math.abs(offset);
            const scale = absOffset === 0 ? 1 : Math.max(0.68, 1 - absOffset * 0.16);
            const blur = absOffset === 0 ? 0 : Math.min(absOffset * 2.5, 6);
            const opacity = absOffset > 2 ? 0 : (1 - absOffset * 0.35);
            const xPos = offset * 210;
            const zIndex = 20 - absOffset * 4;

            card.style.transform = `translateX(calc(-50% + ${xPos}px)) scale(${scale})`;
            card.style.filter = blur > 0 ? `blur(${blur}px)` : 'none';
            card.style.opacity = opacity;
            card.style.zIndex = zIndex;
        });

        // Update Counter Pill
        const activeProd = LIVE_CATALOG[currentLookIndex] || {};
        const pill = document.getElementById('lookCounterPill');
        if (pill) {
            pill.textContent = `${currentLookIndex + 1} of ${total} · ${activeProd.name || 'Royal Style'}`;
        }

        renderInThisLook(activeProd);
    }

    function renderInThisLook(prod) {
        const list = document.getElementById('inThisLookItemsList');
        const bundleText = document.getElementById('bundlePriceText');
        if (!list) return;

        const basePrice = Math.max(parseFloat(prod.price || 0), 950);
        const blousePrice = Math.round(basePrice * 0.35);
        const accessoryPrice = Math.round(basePrice * 0.25);

        const items = [
            { title: prod.name || 'Artisanal Ensemble', price: basePrice, img: window.BASE_URL + '/' + (prod.image_url || 'assets/images/logo.jpg') },
            { title: 'Handwoven Zari Blouse Piece', price: blousePrice, img: window.BASE_URL + '/assets/images/kurti.jpg' },
            { title: 'Antique Temple Choker Accents', price: accessoryPrice, img: window.BASE_URL + '/assets/images/women_col.jpg' }
        ];

        let html = '';
        let sum = 0;
        items.forEach(it => {
            sum += it.price;
            html += `
                <div class="look-item-row">
                    <div class="look-item-meta">
                        <img src="${it.img}" alt="${it.title}" class="look-item-thumb">
                        <div>
                            <div class="look-item-title">${it.title}</div>
                            <div class="look-item-price">₹${it.price.toLocaleString()}</div>
                        </div>
                    </div>
                    <button type="button" class="look-item-add-btn" title="Add piece" onclick="window.TT_CART ? window.TT_CART.addItem({id:'${prod.id || 'look_piece'}', name:'${it.title.replace(/'/g, "\\'")}', price:${it.price}, image:'${it.img}'}) : alert('Added to bag!')">
                        <i class="fas fa-plus"></i>
                    </button>
                </div>
            `;
        });
        list.innerHTML = html;

        const discounted = Math.round(sum * 0.9);
        if (bundleText) {
            bundleText.textContent = `₹${discounted.toLocaleString()}`;
        }
    }

    function stepLook(dir) {
        const total = LIVE_CATALOG.length;
        if (total === 0) return;
        currentLookIndex = (currentLookIndex + dir + total) % total;
        updateLookStage();
    }

    function selectLookModel(idx) {
        currentLookIndex = idx;
        updateLookStage();
    }

    function tiltSilkCard(e, card) {
        const rect = card.getBoundingClientRect();
        const x = (e.clientX - rect.left) / rect.width - 0.5;
        const y = (e.clientY - rect.top) / rect.height - 0.5;
        card.style.transform = `perspective(1000px) rotateX(${-y * 18}deg) rotateY(${x * 20}deg) scale3d(1.04, 1.04, 1.04)`;
    }

    function resetSilkCard(card) {
        card.style.transform = `perspective(1000px) rotateX(0deg) rotateY(0deg) scale3d(1, 1, 1)`;
    }

    function filterRack(cat, btn) {
        document.querySelectorAll('.rack-chip').forEach(b => b.classList.remove('active'));
        btn.classList.add('active');
        const items = document.querySelectorAll('.rack-hanger-card');
        items.forEach((item, i) => {
            item.style.transition = 'all 0.35s ease';
            if (cat === 'all') {
                item.style.display = 'flex';
                item.style.opacity = '1';
            } else if (cat === 'blazer' && i !== 1) {
                item.style.display = 'flex';
                item.style.opacity = '1';
            } else if (cat === 'kurti' && i === 1) {
                item.style.display = 'flex';
                item.style.opacity = '1';
            } else {
                item.style.display = 'none';
            }
        });
    }

    function openRackDetail(prod) {
        const modal = document.getElementById('rackDetailModal');
        document.getElementById('modalGarmentTitle').textContent = prod.name;
        document.getElementById('modalGarmentPrice').textContent = `₹${parseFloat(prod.price || 950).toLocaleString()}`;
        document.getElementById('modalGarmentImg').src = prod.img;
        document.getElementById('modalDetailLink').href = window.BASE_URL + '/client/product-details.php?slug=' + encodeURIComponent(prod.slug);
        modal.classList.add('open');
    }

    function closeRackDetail() {
        document.getElementById('rackDetailModal').classList.remove('open');
    }

    function addBundleToBag() {
        const active = LIVE_CATALOG[currentLookIndex] || {};
        const basePrice = Math.max(parseFloat(active.price || 0), 950);
        const bundlePrice = Math.round((basePrice * 1.6) * 0.9);
        if (window.TT_CART) {
            window.TT_CART.addItem({
                id: active.id || 'bundle_look',
                name: (active.name || 'Haute Couture') + ' (Complete Look Bundle)',
                price: bundlePrice,
                image: window.BASE_URL + '/' + (active.image_url || 'assets/images/logo.jpg')
            });
        } else {
            alert(`✨ Added Complete Look Bundle to Bag: ₹${bundlePrice.toLocaleString()}`);
        }
    }

    document.addEventListener('DOMContentLoaded', () => {
        updateLookStage();
    });
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
