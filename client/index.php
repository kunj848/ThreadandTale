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
         2. SHOP BY CATEGORY (Arch-Card Architecture Matching Reference Mockup)
         ======================================================================= -->
    <section class="section-container">
        <div class="section-center-title-wrap">
            <span class="gold-divider-line"></span>
            <h2 class="editorial-section-heading">SHOP BY CATEGORY</h2>
            <span class="gold-divider-line"></span>
        </div>

        <div class="arch-categories-grid">
            <!-- 1. Fashion -->
            <a href="<?= base_url('client/products.php') ?>" class="arch-cat-card active">
                <div class="arch-cat-img-box">
                    <img src="<?= asset('assets/images/cat_fashion.jpg') ?>" alt="Fashion">
                </div>
                <span class="arch-cat-label">Fashion</span>
            </a>

            <!-- 2. Men -->
            <a href="<?= base_url('client/category.php?slug=men') ?>" class="arch-cat-card">
                <div class="arch-cat-img-box">
                    <img src="<?= asset('assets/images/cat_men.jpg') ?>" alt="Men">
                </div>
                <span class="arch-cat-label">Men</span>
            </a>

            <!-- 3. Women -->
            <a href="<?= base_url('client/category.php?slug=women') ?>" class="arch-cat-card">
                <div class="arch-cat-img-box">
                    <img src="<?= asset('assets/images/cat_women.jpg') ?>" alt="Women">
                </div>
                <span class="arch-cat-label">Women</span>
            </a>

            <!-- 4. Footwear -->
            <a href="<?= base_url('client/products.php') ?>" class="arch-cat-card">
                <div class="arch-cat-img-box">
                    <img src="<?= asset('assets/images/cat_footwear.jpg') ?>" alt="Footwear">
                </div>
                <span class="arch-cat-label">Footwear</span>
            </a>

            <!-- 5. Accessories -->
            <a href="<?= base_url('client/products.php') ?>" class="arch-cat-card">
                <div class="arch-cat-img-box">
                    <img src="<?= asset('assets/images/cat_accessories.jpg') ?>" alt="Accessories">
                </div>
                <span class="arch-cat-label">Accessories</span>
            </a>

            <!-- 6. Bags -->
            <a href="<?= base_url('client/products.php') ?>" class="arch-cat-card">
                <div class="arch-cat-img-box">
                    <img src="<?= asset('assets/images/cat_bags.jpg') ?>" alt="Bags">
                </div>
                <span class="arch-cat-label">Bags</span>
            </a>

            <!-- 7. Beauty -->
            <a href="<?= base_url('client/products.php') ?>" class="arch-cat-card">
                <div class="arch-cat-img-box">
                    <img src="<?= asset('assets/images/cat_beauty.jpg') ?>" alt="Beauty">
                </div>
                <span class="arch-cat-label">Beauty</span>
            </a>

            <!-- 8. Electronics -->
            <a href="<?= base_url('client/products.php') ?>" class="arch-cat-card">
                <div class="arch-cat-img-box">
                    <img src="<?= asset('assets/images/cat_electronics.jpg') ?>" alt="Electronics">
                </div>
                <span class="arch-cat-label">Electronics</span>
            </a>
        </div>
    </section>

    <!-- =======================================================================
         3. NEW ARRIVALS (Live Dynamic MongoDB Atlas Product Catalog)
         ======================================================================= -->
    <section class="section-container">
        <div class="editorial-section-header">
            <div>
                <h2 class="editorial-title-serif">New Arrivals</h2>
                <span class="editorial-sub-serif">Fresh Styles, Just For You</span>
            </div>
            <a href="<?= base_url('client/products.php?sort=newest') ?>" class="view-all-gold-link">
                View All <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        <div class="products-cards-grid">
            <?php 
                $curatedFallbackImgs = [
                    'assets/images/prod_anarkali.jpg',
                    'assets/images/prod_kurta.jpg',
                    'assets/images/prod_lehenga.jpg',
                    'assets/images/prod_sharara.jpg'
                ];
                $curatedTitles = [
                    'Embroidered Anarkali Suit',
                    'Chikankari Kurta Set',
                    'Designer Lehenga Set',
                    'Festive Sharara Set'
                ];
                $curatedPrices = [2499, 1899, 4999, 2799];
                $curatedMrps   = [3599, 2799, 7299, 3999];

                // If DB has fewer than 4 products, fill gracefully with matching reference catalog
                $displayList = !empty($dbProducts) ? $dbProducts : [];
                $renderCount = max(4, count($displayList));
            ?>

            <?php for ($idx = 0; $idx < 4; $idx++): ?>
                <?php
                    $prod = $displayList[$idx] ?? null;
                    $title = !empty($prod['name']) ? $prod['name'] : $curatedTitles[$idx % 4];
                    $price = !empty($prod['price']) ? $prod['price'] : $curatedPrices[$idx % 4];
                    $mrp   = !empty($prod['sale_price']) && $prod['sale_price'] > $price 
                             ? $prod['sale_price'] 
                             : ($curatedMrps[$idx % 4] ?? round($price * 1.6));
                    $discPercent = round((($mrp - $price) / $mrp) * 100);
                    $savedAmount = $mrp - $price;
                    $stockCount = !empty($prod['stock_quantity']) ? $prod['stock_quantity'] : (8 + ($idx * 4));
                    $sku = !empty($prod['sku']) ? $prod['sku'] : ('KUR-2026-0000' . ($idx + 1));
                    $shortDesc = !empty($prod['short_description']) 
                                 ? substr($prod['short_description'], 0, 75) . '...' 
                                 : 'Celebrate traditional opulence with this bespoke Punjabi ensemble...';
                    $imgUrl = !empty($prod['image_url']) ? asset($prod['image_url']) : asset($curatedFallbackImgs[$idx % 4]);
                    $badges = ['New Arrival', 'Trending', 'Hot Deal', 'Bestseller'];
                    $badgeText = $badges[$idx % 4];
                    $slug = !empty($prod['slug']) ? $prod['slug'] : 'ethnic-wear';
                ?>
                <div class="luxury-product-card anim-tilt-card">
                    <!-- Media Area with Tag & Floating Actions -->
                    <div class="card-media-viewport">
                        <!-- Golden Sparkle Badge -->
                        <span class="card-floating-badge">
                            <i class="fas fa-sparkles"></i> <?= $badgeText ?>
                        </span>

                        <!-- Round White Wishlist Heart -->
                        <button type="button" class="card-floating-heart-btn" title="Add to Wishlist" onclick="this.classList.toggle('active');">
                            <i class="far fa-heart"></i>
                        </button>

                        <!-- Product Main Image -->
                        <a href="<?= base_url('client/product-details.php?slug=' . urlencode($slug)) ?>" class="card-image-anchor">
                            <img src="<?= $imgUrl ?>" alt="<?= e($title) ?>" loading="lazy" class="card-primary-image">
                        </a>

                        <!-- Image Counter Pill -->
                        <span class="card-image-counter">
                            <i class="far fa-image"></i> 1/5
                        </span>
                    </div>

                    <!-- Details Area -->
                    <div class="card-body-content">
                        <!-- Title & In-Stock Status Pill Row -->
                        <div class="card-title-status-row">
                            <a href="<?= base_url('client/product-details.php?slug=' . urlencode($slug)) ?>">
                                <h3 class="card-title-text" title="<?= e($title) ?>"><?= e($title) ?></h3>
                            </a>
                        </div>

                        <!-- SKU & Status Badges Row -->
                        <div class="card-sku-badges-row">
                            <span class="card-sku-text">SKU: <?= e($sku) ?></span>
                            <div class="card-status-badges-group">
                                <span class="card-instock-badge">
                                    <i class="fas fa-cube"></i> In Stock
                                </span>
                                <span class="card-active-pill">
                                    <i class="fas fa-check-circle"></i> Active
                                </span>
                            </div>
                        </div>

                        <!-- Short Description -->
                        <p class="card-description-text">
                            <?= e($shortDesc) ?>
                        </p>

                        <!-- Pricing Line -->
                        <div class="card-price-container">
                            <span class="card-main-price">₹<?= number_format($price) ?></span>
                            <span class="card-cross-mrp">₹<?= number_format($mrp) ?></span>
                            <span class="card-discount-pill"><?= $discPercent ?>% OFF</span>
                        </div>

                        <!-- Stock & Save Highlight Box -->
                        <div class="card-stats-box">
                            <div class="card-stat-item">
                                <i class="fas fa-box-open stat-icon"></i>
                                <div>
                                    <div class="stat-label">Stock:</div>
                                    <div class="stat-value"><?= $stockCount ?> Units</div>
                                </div>
                            </div>
                            <div class="stat-divider"></div>
                            <div class="card-stat-item">
                                <i class="fas fa-hand-holding-usd stat-icon"></i>
                                <div>
                                    <div class="stat-label">Save:</div>
                                    <div class="stat-value-highlight">₹<?= number_format($savedAmount) ?></div>
                                </div>
                            </div>
                        </div>

                        <!-- Dual Action Button Row (Golden Theme) -->
                        <div class="card-action-dual-row">
                            <button type="button" class="btn-golden-cart" title="Add to Cart">
                                <i class="fas fa-shopping-cart"></i> Add to Cart
                            </button>
                            <button type="button" class="btn-outline-wish" title="Save Item" onclick="this.classList.toggle('active');">
                                <i class="far fa-heart"></i>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endfor; ?>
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
