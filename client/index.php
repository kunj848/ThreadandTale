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

<?php require_once __DIR__ . '/includes/footer.php'; ?>
