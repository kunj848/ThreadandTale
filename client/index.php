<?php
$pageTitle = "Thread & Tale — Wear Your Story | Handcrafted Luxury Ethnic Fashion";
$activeNav = 'home';
require_once __DIR__ . '/includes/header.php';

// Fetch Live Products from MongoDB Atlas
$featuredData = ProductService::getProducts(['status' => 'active'], 1, 12);
$dbProducts = $featuredData['products'] ?? [];
?>

<main class="container">
    <!-- =======================================================================
         1. EDITORIAL HERO SECTION ("WEAR YOUR STORY" - EXACT REFERENCE DESIGN)
         ======================================================================= -->
    <section class="hero-wrapper">
        <div class="hero-box editorial-hero-box">
            <!-- Left Column: Wear Your Story Typography & CTAs -->
            <div class="hero-left-col">
                <div class="hero-tagline">NEW COLLECTION</div>
                <h1 class="hero-main-title editorial-title">
                    Wear Your<br><span>Story</span>
                </h1>
                <p class="hero-desc">
                    Timeless Indian fashion for every mood, occasion and you.
                </p>

                <div class="hero-cta-group">
                    <a href="<?= base_url('client/products.php') ?>" class="btn-primary-gold">
                        Shop Now <i class="fas fa-arrow-right"></i>
                    </a>
                    <a href="<?= base_url('client/category.php?slug=women') ?>" class="btn-secondary-white">
                        Explore Collection
                    </a>
                </div>

                <!-- 10K+ Happy Customers Social Proof -->
                <div class="hero-social-proof">
                    <div class="avatar-stack">
                        <img src="<?= asset('assets/images/kurti.jpg') ?>" alt="Customer 1">
                        <img src="<?= asset('assets/images/men_col.jpg') ?>" alt="Customer 2">
                        <img src="<?= asset('assets/images/women_col.jpg') ?>" alt="Customer 3">
                        <img src="<?= asset('assets/images/shirt.jpg') ?>" alt="Customer 4">
                    </div>
                    <div>
                        <div class="social-proof-text">10K+ Happy Customers</div>
                        <div class="stars-row">
                            <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Editorial Indian Fashion Model with Floating Festive Pill -->
            <div class="hero-editorial-media-col">
                <div class="editorial-image-frame">
                    <img src="<?= asset('assets/images/threadtale_hero_editorial.jpg') ?>" alt="Indian Festive Couture Model" class="editorial-model-img">
                    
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
         PURE ZARI INFINITE SCROLLING TICKER (Matching Reference Video)
         ======================================================================= -->
    <div class="noolam-ticker-strip">
        <div class="noolam-ticker-track">
            <div class="noolam-ticker-item">
                <span>TRY THE LOOK</span><span class="gold-dot">✦</span>
                <span>PURE ZARI HANDLOOM</span><span class="gold-dot">✦</span>
                <span>THE RACK COLLECTION</span><span class="gold-dot">✦</span>
                <span>BRIDAL HEIRLOOMS</span><span class="gold-dot">✦</span>
                <span>SILK IN MOTION</span><span class="gold-dot">✦</span>
                <span>HAUTE COUTURE ATELIER</span><span class="gold-dot">✦</span>
            </div>
            <div class="noolam-ticker-item">
                <span>TRY THE LOOK</span><span class="gold-dot">✦</span>
                <span>PURE ZARI HANDLOOM</span><span class="gold-dot">✦</span>
                <span>THE RACK COLLECTION</span><span class="gold-dot">✦</span>
                <span>BRIDAL HEIRLOOMS</span><span class="gold-dot">✦</span>
                <span>SILK IN MOTION</span><span class="gold-dot">✦</span>
                <span>HAUTE COUTURE ATELIER</span><span class="gold-dot">✦</span>
            </div>
        </div>
    </div>

    <!-- =======================================================================
         SECTION 1: "TRY THE LOOK" INTERACTIVE STAGE & IN THIS LOOK BUNDLE PANEL
         Directly connected to MongoDB Atlas live catalog
         ======================================================================= -->
    <section class="section-container">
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
                        ?>
                            <div class="look-model-card" data-index="<?= $idx ?>" data-name="<?= e($name) ?>" data-price="₹<?= number_format((float)($prod['price'] ?? 0)) ?>" data-img="<?= $img ?>" data-slug="<?= e($slug) ?>" onclick="selectLookModel(<?= $idx ?>)">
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

                <!-- Right: "In This Look" Panel with Live MongoDB Data -->
                <div class="in-this-look-panel">
                    <div class="in-this-look-head">In this look</div>
                    <div class="in-this-look-sub">Complete ensemble tailored from certified heritage materials.</div>

                    <div class="look-items-list" id="inThisLookItemsList">
                        <!-- Dynamically populated from active model -->
                    </div>

                    <div class="look-bundle-box">
                        <div>
                            <div style="font-size:0.75rem; text-transform:uppercase; letter-spacing:0.08em; opacity:0.8;">Bundle Special (10% Off)</div>
                            <div style="font-size:1.35rem; font-weight:800; color:#ECC880; font-family:'Playfair Display', serif;" id="bundlePriceText">₹0</div>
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
         SECTION 2: "PICK A SILK" 3D CURVED FANNED ARC WITH TILT INTERACTIONS
         Directly connected to MongoDB Atlas live catalog
         ======================================================================= -->
    <section class="section-container noolam-silk-wrap">
        <div class="noolam-sec-head">
            <span class="noolam-sec-eyebrow">Interactive Palette</span>
            <h2 class="noolam-sec-title">Pick a <span class="grad-accent">Silk</span></h2>
            <p class="noolam-sec-desc">Tilt a card, press it, feel the drape. Hit <i class="fas fa-plus-circle" style="color:#C5A059;"></i> to drop a saree directly into your bag.</p>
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
                $name = $prod['name'] ?? 'Silk Edition';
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
                            <div class="silk-card-price">₹<?= number_format($price) ?></div>
                        </div>
                        <button type="button" class="silk-card-add-drop" title="Add to bag" onclick="event.stopPropagation(); dropToBag('<?= e($prod['id'] ?? '') ?>', '<?= e($name) ?>', <?= $price ?>)">
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- =======================================================================
         SECTION 3: "EVERY SILK ON THE RAIL" (Real Store Clothes Rail & Lifting Hanger)
         Directly connected to MongoDB Atlas live catalog
         ======================================================================= -->
    <section class="section-container noolam-rack-wrap">
        <div class="noolam-sec-head">
            <span class="noolam-sec-eyebrow">The Atelier Collection</span>
            <h2 class="noolam-sec-title">Every silk, <span class="grad-accent">on the rail.</span></h2>
            <p class="noolam-sec-desc">Simulated boutique hanger rail. Hover over a garment to lift it or click to inspect 360&deg; atelier details.</p>
        </div>

        <!-- Filter Chips with MongoDB Live Counts -->
        <div class="rack-filter-chips">
            <button type="button" class="rack-chip active" onclick="filterRack('all', this)">All Pieces <i><?= count($dbProducts) ?></i></button>
            <button type="button" class="rack-chip" onclick="filterRack('blazer', this)">Luxury Suits &amp; Blazers <i>2</i></button>
            <button type="button" class="rack-chip" onclick="filterRack('kurti', this)">Artisanal Kurtis <i>1</i></button>
            <button type="button" class="rack-chip" onclick="filterRack('silk', this)">Pure Zari Silks <i><?= count($dbProducts) ?></i></button>
        </div>

        <div class="rack-rail-container">
            <div class="rack-chrome-rod"></div>
            <div class="rack-items-row" id="rackItemsRow">
                <?php foreach ($dbProducts as $idx => $prod): 
                    $img = asset($prod['image_url'] ?? 'assets/images/logo.jpg');
                    $name = $prod['name'] ?? 'Product';
                    $price = (float)($prod['price'] ?? 0);
                    $stock = (int)($prod['stock_quantity'] ?? 0);
                    $slug = $prod['slug'] ?? '';
                ?>
                    <div class="rack-hanger-card" onclick="openRackDetail(<?= htmlspecialchars(json_encode([
                        'id' => $prod['id'] ?? '',
                        'name' => $name,
                        'price' => $price,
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
                            <div class="hanger-price">₹<?= number_format($price) ?></div>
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
            <div style="font-size:0.75rem; text-transform:uppercase; letter-spacing:0.15em; color:#C5A059; font-weight:800; margin-bottom:0.5rem;">Atelier Rail Inspect</div>
            <h3 id="modalGarmentTitle" style="font-family:'Playfair Display', serif; font-size:1.6rem; color:#2D1E12; margin-bottom:0.35rem;">Style</h3>
            <div id="modalGarmentPrice" style="font-size:1.3rem; font-weight:800; color:#C5A059; margin-bottom:1.25rem;">₹0</div>

            <div style="width:220px; height:280px; margin:0 auto 1.5rem; border-radius:18px; overflow:hidden; border:2px solid #C5A059; box-shadow:0 15px 35px rgba(0,0,0,0.15);">
                <img id="modalGarmentImg" src="" alt="Garment" style="width:100%; height:100%; object-fit:cover;">
            </div>

            <div style="display:flex; justify-content:center; gap:0.5rem; margin-bottom:1.5rem;" id="modalSizeChips">
                <span style="border:1px solid #C5A059; padding:4px 12px; border-radius:20px; font-weight:700; font-size:0.8rem; background:#2D1E12; color:#D4AF37;">S</span>
                <span style="border:1px solid rgba(197,160,89,0.3); padding:4px 12px; border-radius:20px; font-weight:700; font-size:0.8rem; color:#2D1E12;">M</span>
                <span style="border:1px solid rgba(197,160,89,0.3); padding:4px 12px; border-radius:20px; font-weight:700; font-size:0.8rem; color:#2D1E12;">L</span>
                <span style="border:1px solid rgba(197,160,89,0.3); padding:4px 12px; border-radius:20px; font-weight:700; font-size:0.8rem; color:#2D1E12;">XL</span>
            </div>

            <div style="display:flex; gap:1rem; justify-content:center;">
                <a id="modalDetailLink" href="#" class="btn-primary-gold" style="padding:0.75rem 1.75rem; border-radius:30px; font-size:0.88rem;">
                    View Product Details <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>

    <!-- =======================================================================
         SECTION 4: "SILK, IN MOTION" 3D CURVED VIDEO REELS ARC
         ======================================================================= -->
    <section class="section-container noolam-reels-wrap">
        <div class="noolam-sec-head">
            <span class="noolam-sec-eyebrow">The Muse Reels</span>
            <h2 class="noolam-sec-title">Silk, <span class="grad-accent">in motion.</span></h2>
            <p class="noolam-sec-desc">Experience royal couture captured in fluid grace across architectural sanctuaries.</p>
        </div>

        <div class="reels-arc-stage">
            <!-- Reel 1 -->
            <div class="reel-arc-card" onclick="playReel(this)">
                <img src="<?= asset('assets/images/kurti.jpg') ?>" alt="Reel 1">
                <div class="reel-play-btn"><i class="fas fa-play"></i></div>
                <div class="reel-overlay-info">
                    <div class="reel-progress-gold"><div class="reel-progress-fill"></div></div>
                    <div class="reel-sub">Pure Zari · 0:15</div>
                    <div class="reel-title">Galli Sindoor</div>
                </div>
            </div>

            <!-- Reel 2: Center Highlighted Reel -->
            <div class="reel-arc-card active-center" onclick="playReel(this)">
                <img src="<?= asset('assets/images/threadtale_hero_editorial.jpg') ?>" alt="Center Reel">
                <div class="reel-play-btn"><i class="fas fa-play"></i></div>
                <div class="reel-overlay-info">
                    <div class="reel-progress-gold"><div class="reel-progress-fill"></div></div>
                    <div class="reel-sub">Royal Velvet · 0:28</div>
                    <div class="reel-title">Marina Morning Royale</div>
                </div>
            </div>

            <!-- Reel 3 -->
            <div class="reel-arc-card" onclick="playReel(this)">
                <img src="<?= asset('assets/images/women_col.jpg') ?>" alt="Reel 3">
                <div class="reel-play-btn"><i class="fas fa-play"></i></div>
                <div class="reel-overlay-info">
                    <div class="reel-progress-gold"><div class="reel-progress-fill"></div></div>
                    <div class="reel-sub">Artisanal Georgette · 0:22</div>
                    <div class="reel-title">Kanchi Swarna Weave</div>
                </div>
            </div>
        </div>
    </section>

    <!-- =======================================================================
         NEW ARRIVALS (Exact Luxury Reference Mockup UI & Liquid Wave Cards)
         ======================================================================= -->
    <section class="section-container arrivals-editorial-section">
        <!-- Golden Silk Wave Background Banner Graphic -->
        <div class="arrivals-ribbon-bg" aria-hidden="true">
            <svg viewBox="0 0 1200 120" preserveAspectRatio="none" class="silk-ribbon-svg">
                <path d="M0,75 C250,110 450,20 700,65 C950,105 1080,30 1200,45" fill="none" stroke="url(#silkGoldGrad)" stroke-width="2.5" opacity="0.85"></path>
                <path d="M0,85 C260,120 460,30 710,75 C960,115 1090,40 1200,55" fill="none" stroke="url(#silkGoldShimmer)" stroke-width="1.2" opacity="0.6"></path>
                <defs>
                    <linearGradient id="silkGoldGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                        <stop offset="0%" stop-color="#F5E6CA" stop-opacity="0.1"/>
                        <stop offset="35%" stop-color="#D5B16A" stop-opacity="0.9"/>
                        <stop offset="70%" stop-color="#F59E0B" stop-opacity="0.85"/>
                        <stop offset="100%" stop-color="#C59B27" stop-opacity="0.3"/>
                    </linearGradient>
                    <linearGradient id="silkGoldShimmer" x1="0%" y1="0%" x2="100%" y2="0%">
                        <stop offset="0%" stop-color="#FFFFFF" stop-opacity="0"/>
                        <stop offset="50%" stop-color="#FDF6E2" stop-opacity="0.8"/>
                        <stop offset="100%" stop-color="#B68620" stop-opacity="0.2"/>
                    </linearGradient>
                </defs>
            </svg>
        </div>

        <!-- Section Header Matching Reference Mockup -->
        <div class="arrivals-header-wrap">
            <div class="arrivals-title-col">
                <span class="arrivals-kicker">EXPLORE THE LATEST</span>
                <h2 class="arrivals-main-heading">
                    New Arrivals <span class="gold-sparkle-star">✦</span>
                </h2>
                <span class="arrivals-sub-caption">Fresh Styles, Just For You</span>
            </div>
            <div>
                <a href="<?= base_url('client/products.php?sort=newest') ?>" class="view-all-pill-btn">
                    View All <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>

        <!-- Luxury Editorial Cards Grid Matching Reference Mockup -->
        <div class="luxury-cards-showcase-grid">
            <?php 
            $badgePresets = [
                ['icon' => 'fa-star', 'text' => 'New Arrival', 'class' => 'badge-new-arrival'],
                ['icon' => 'fa-fire', 'text' => 'Trending', 'class' => 'badge-trending'],
                ['icon' => 'fa-bolt', 'text' => 'Hot Deal', 'class' => 'badge-hot-deal'],
                ['icon' => 'fa-crown', 'text' => 'Bestseller', 'class' => 'badge-bestseller'],
            ];

            $swatchPresets = [
                [['#EAB308', 'Mustard Gold'], ['#881337', 'Maroon'], ['#1E1B4B', 'Deep Navy']],
                [['#1A120B', 'Midnight Black'], ['#FFFFFF', 'Pearl White'], ['#E5E7EB', 'Ice Gray']],
                [['#1A120B', 'Royal Black'], ['#FFFFFF', 'Ivory'], ['#9CA3AF', 'Slate']],
                [['#FFFFFF', 'Chalk White'], ['#1E3A8A', 'Navy Blue'], ['#D1D5DB', 'Silver']],
            ];

            // Use first 4 products to match exact 4-card layout of mockup
            $displayProducts = array_slice($dbProducts, 0, 4);
            foreach ($displayProducts as $idx => $prod): 
                $title = $prod['name'];
                $price = (float)$prod['price'];
                $mrp   = !empty($prod['sale_price']) && $prod['sale_price'] > $price 
                         ? (float)$prod['sale_price'] 
                         : round($price * 1.5);
                $discPercent = round((($mrp - $price) / $mrp) * 100);
                if ($discPercent <= 0) $discPercent = 33;

                $imgUrl = asset($prod['image_url']);
                $badge = $badgePresets[$idx % count($badgePresets)];
                $swatches = $swatchPresets[$idx % count($swatchPresets)];
                $slug = $prod['slug'];
            ?>
                <div class="luxury-mockup-card" onclick="if(!event.target.closest('button')) { window.location.href='<?= base_url('client/product-details.php?slug=' . urlencode($slug)) ?>'; }">
                    
                    <!-- 1. Upper Image Viewport -->
                    <div class="mockup-card-media">
                        <!-- Top Left Floating Badge -->
                        <div class="mockup-card-badge <?= $badge['class'] ?>">
                            <i class="fas <?= $badge['icon'] ?>"></i> <?= $badge['text'] ?>
                        </div>

                        <!-- Top Right Wishlist Heart -->
                        <button type="button" class="mockup-wishlist-btn" title="Add to Wishlist" onclick="event.stopPropagation(); this.classList.toggle('active');">
                            <i class="far fa-heart"></i>
                        </button>

                        <!-- Product Photo -->
                        <img src="<?= $imgUrl ?>" alt="<?= e($title) ?>" loading="lazy" class="mockup-product-img">
                    </div>

                    <!-- 2. Golden Frosted Wave Divider -->
                    <div class="mockup-card-wave">
                        <svg viewBox="0 0 400 48" preserveAspectRatio="none" class="wave-divider-svg">
                            <path d="M0,22 C110,4 200,42 300,16 C350,4 380,18 400,22 L400,48 L0,48 Z" class="wave-bg-fill"></path>
                            <path d="M0,22 C110,4 200,42 300,16 C350,4 380,18 400,22" fill="none" stroke="url(#cardWaveGold_<?= $idx ?>)" stroke-width="2.5"></path>
                            <defs>
                                <linearGradient id="cardWaveGold_<?= $idx ?>" x1="0%" y1="0%" x2="100%" y2="0%">
                                    <stop offset="0%" stop-color="#D5B16A"/>
                                    <stop offset="50%" stop-color="#F59E0B"/>
                                    <stop offset="100%" stop-color="#E5C88A"/>
                                </linearGradient>
                            </defs>
                        </svg>
                    </div>

                    <!-- 3. Bottom Card Body Content -->
                    <div class="mockup-card-body">
                        <!-- Product Title -->
                        <h3 class="mockup-card-title" title="<?= e($title) ?>">
                            <a href="<?= base_url('client/product-details.php?slug=' . urlencode($slug)) ?>"><?= e($title) ?></a>
                        </h3>

                        <!-- In Stock / Active Pills & Color Swatches -->
                        <div class="mockup-meta-row">
                            <div class="mockup-status-group">
                                <span class="mockup-status-pill pill-instock">
                                    <span class="status-indicator-dot dot-green"></span> In Stock
                                </span>
                                <span class="mockup-status-pill pill-active">
                                    <span class="status-indicator-dot dot-purple"></span> Active
                                </span>
                            </div>

                            <div class="mockup-swatches-group">
                                <?php foreach ($swatches as $sw): ?>
                                    <span class="swatch-item" style="background-color: <?= $sw[0] ?>;" title="<?= e($sw[1]) ?>"></span>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Price Row: Current Price, MRP, Discount Pill -->
                        <div class="mockup-price-row">
                            <div class="mockup-prices-box">
                                <span class="mockup-price-val">₹<?= number_format($price) ?></span>
                                <span class="mockup-mrp-val">₹<?= number_format($mrp) ?></span>
                            </div>

                            <span class="mockup-discount-pill">
                                <?= $discPercent ?>% OFF
                            </span>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- =======================================================================
         4. THE FESTIVE COLLECTION HERO BANNER (Direct Reference Architecture)
         ======================================================================= -->
    <section class="section-container">
        <div class="festive-wide-banner">
            <img src="<?= asset('assets/images/threadtale_festive_banner.jpg') ?>" alt="The Festive Collection" class="festive-banner-bg-img">
            <div class="festive-banner-overlay-content">
                <div class="festive-serif-subtitle">The</div>
                <h2 class="festive-serif-title">Festive<br>Collection</h2>
                <p class="festive-banner-tagline">
                    Celebrate traditions with our most loved ethnic edits.
                </p>
                <a href="<?= base_url('client/category.php?slug=women') ?>" class="festive-banner-cta">
                    Explore Now <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        </div>
    </section>

    <!-- =======================================================================
         5. SHOPPING BENEFITS (Free Shipping, Secure, Easy Returns, 24/7)
         ======================================================================= -->
    <section class="trust-strip">
        <div class="trust-box">
            <div class="trust-icon-wrap"><i class="fas fa-truck"></i></div>
            <div>
                <div class="trust-title">Free Shipping</div>
                <div class="trust-desc">On orders above ₹999</div>
            </div>
        </div>
        <div class="trust-box">
            <div class="trust-icon-wrap"><i class="fas fa-shield-alt"></i></div>
            <div>
                <div class="trust-title">Secure Payment</div>
                <div class="trust-desc">100% safe &amp; secure</div>
            </div>
        </div>
        <div class="trust-box">
            <div class="trust-icon-wrap"><i class="fas fa-sync-alt"></i></div>
            <div>
                <div class="trust-title">Easy Returns</div>
                <div class="trust-desc">Within 7 days</div>
            </div>
        </div>
        <div class="trust-box">
            <div class="trust-icon-wrap"><i class="fas fa-headset"></i></div>
            <div>
                <div class="trust-title">24/7 Support</div>
                <div class="trust-desc">Always here to help</div>
            </div>
        </div>
    </section>

    <!-- =======================================================================
         6. WHAT OUR CUSTOMERS SAY (Testimonials Carousel)
         ======================================================================= -->
    <section class="section-container testimonial-section">
        <div class="testimonial-header">
            <div class="testimonial-title-col">
                <span class="testimonial-cross">✦</span>
                <h2 class="testimonial-title">What Our<br><span>Customers</span> Say</h2>
            </div>

            <div class="testimonial-quote-box">
                <img src="<?= asset('assets/images/testimonial_riya.jpg') ?>" alt="Riya Sharma" class="testimonial-avatar">
                <div>
                    <p class="testimonial-quote-text">
                        “Beautiful collection and amazing quality! The fit, fabric and detailing are just perfect. Thread &amp; Tale truly delivers elegance.”
                    </p>
                    <div class="testimonial-author-row">
                        <span class="testimonial-author-name">— Riya Sharma</span>
                        <div class="testimonial-stars">
                            <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                        </div>
                    </div>
                </div>
            </div>

            <div class="testimonial-nav-arrows">
                <button type="button" class="testimonial-arrow-btn" aria-label="Previous Testimonial"><i class="fas fa-chevron-left"></i></button>
                <button type="button" class="testimonial-arrow-btn active" aria-label="Next Testimonial"><i class="fas fa-chevron-right"></i></button>
            </div>
        </div>
    </section>

    <!-- =======================================================================
         7. JOIN OUR FASHION CIRCLE (Newsletter Subscription)
         ======================================================================= -->
    <section class="section-container newsletter-box">
        <div class="newsletter-inner">
            <div class="newsletter-headline">
                Join Our <span>Fashion Circle</span>
            </div>
            <p class="newsletter-sub">
                Get exclusive updates, new arrivals and festive offers directly in your inbox.
            </p>
            <form action="#" method="POST" class="newsletter-form" onsubmit="event.preventDefault(); alert('Thank you for subscribing to Thread & Tale Fashion Circle!');">
                <div class="newsletter-input-group">
                    <i class="far fa-envelope newsletter-mail-icon"></i>
                    <input type="email" placeholder="Enter your email" required class="newsletter-input">
                </div>
                <button type="submit" class="newsletter-submit-btn">
                    Subscribe <i class="fas fa-arrow-right"></i>
                </button>
            </form>
        </div>
    </section>
</main>

<!-- Interactive Scripting for Video Reference Animations (Try The Look, Pick A Silk, Clothes Rail) -->
<script>
    const LIVE_CATALOG = <?= json_encode($dbProducts, JSON_UNESCAPED_UNICODE) ?>;
    let currentLookIndex = 0;

    function updateLookStage() {
        const cards = document.querySelectorAll('.look-model-card');
        const total = cards.length;
        if (total === 0) return;

        cards.forEach((card, i) => {
            const diff = (i - currentLookIndex + total) % total;
            const offset = diff > total / 2 ? diff - total : diff;
            const absOffset = Math.abs(offset);

            const scale = 1 - Math.min(absOffset, 2) * 0.12;
            const blur = absOffset > 0 ? (absOffset * 3) : 0;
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

        // Update "In This Look" Items
        renderInThisLook(activeProd);
    }

    function renderInThisLook(prod) {
        const list = document.getElementById('inThisLookItemsList');
        const bundleText = document.getElementById('bundlePriceText');
        if (!list) return;

        const basePrice = parseFloat(prod.price || 0);
        const items = [
            { title: prod.name || 'Artisanal Ensemble', price: basePrice, img: window.BASE_URL + '/' + (prod.image_url || 'assets/images/logo.jpg') },
            { title: 'Handwoven Zari Blouse Piece', price: Math.round(basePrice * 0.35), img: window.BASE_URL + '/assets/images/kurti.jpg' },
            { title: 'Antique Temple Choker Accents', price: Math.round(basePrice * 0.25), img: window.BASE_URL + '/assets/images/women_col.jpg' }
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
                    <button type="button" class="look-item-add-btn" title="Add piece" onclick="dropToBag('${prod.id || ''}', '${it.title.replace(/'/g, "\\'")}', ${it.price})">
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
        document.getElementById('modalGarmentPrice').textContent = `₹${parseFloat(prod.price).toLocaleString()}`;
        document.getElementById('modalGarmentImg').src = prod.img;
        document.getElementById('modalDetailLink').href = window.BASE_URL + '/client/product-details.php?slug=' + encodeURIComponent(prod.slug);
        modal.classList.add('open');
    }

    function closeRackDetail() {
        document.getElementById('rackDetailModal').classList.remove('open');
    }

    function playReel(card) {
        document.querySelectorAll('.reel-arc-card').forEach(c => c.classList.remove('active-center'));
        card.classList.add('active-center');
    }

    function dropToBag(id, name, price) {
        alert(`✨ Added to Bag: ${name} (₹${price.toLocaleString()})`);
    }

    function addBundleToBag() {
        const active = LIVE_CATALOG[currentLookIndex] || {};
        alert(`✨ Added Full Haute Couture Look to Bag with 10% Discount: ${active.name || 'Look'}`);
    }

    document.addEventListener('DOMContentLoaded', () => {
        updateLookStage();
    });
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
