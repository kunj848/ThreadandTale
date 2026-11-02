<?php
$pageTitle = "StyleKart — Upgrade Your Style with Trending Fashion";
$activeNav = 'home';
require_once __DIR__ . '/includes/header.php';

// Fetch Live Products from MongoDB Atlas
$featuredData = ProductService::getProducts(['status' => 'active'], 1, 12);
$dbProducts = $featuredData['products'];
?>

<main class="container">
    <!-- =======================================================================
         1. GRAND GOLD GLOW HERO BANNER (Matches Exact Mockup)
         ======================================================================= -->
    <section class="hero-wrapper">
        <div class="hero-box">
            <!-- Left Column: Upgrade Your Style Typography -->
            <div class="hero-left-col">
                <div class="hero-tagline">NEW COLLECTION</div>
                <h1 class="hero-main-title">
                    Upgrade Your<br><span>Style</span>
                </h1>
                <p class="hero-desc">
                    Discover the latest trends in fashion, footwear and accessories at unbeatable prices.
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

            <!-- Center Column: Model with Gold Arch Glow & Floating Ethnic Wear Pill -->
            <div class="hero-center-col">
                <div class="gold-arch-ring"></div>
                <img src="<?= asset('assets/images/stylekart_center_model.jpg') ?>" alt="Ethnic Wear Model" class="hero-model-img">
                
                <div class="hero-offer-floating-pill">
                    <i class="fas fa-shopping-bag pill-icon"></i>
                    <div>
                        <div class="pill-title">Ethnic Wear</div>
                        <div class="pill-subtitle">Up to 50% OFF</div>
                    </div>
                </div>
            </div>

            <!-- Right Column: Men's & Women's Collection Cards -->
            <div class="hero-right-cards">
                <!-- Men's Collection -->
                <a href="<?= base_url('client/category.php?slug=men') ?>" class="hero-subcard">
                    <div class="subcard-content">
                        <h3>Men's Collection</h3>
                        <p>Trendy Styles for Men</p>
                    </div>
                    <div class="subcard-img-wrap">
                        <img src="<?= asset('assets/images/stylekart_men_card.jpg') ?>" alt="Men Collection" class="subcard-img">
                        <div class="subcard-arrow-btn">
                            <i class="fas fa-arrow-right"></i>
                        </div>
                    </div>
                </a>

                <!-- Women's Collection -->
                <a href="<?= base_url('client/category.php?slug=women') ?>" class="hero-subcard">
                    <div class="subcard-content">
                        <h3>Women's Collection</h3>
                        <p>Elegant & Modern Wear</p>
                    </div>
                    <div class="subcard-img-wrap">
                        <img src="<?= asset('assets/images/stylekart_women_card.jpg') ?>" alt="Women Collection" class="subcard-img">
                        <div class="subcard-arrow-btn">
                            <i class="fas fa-arrow-right"></i>
                        </div>
                    </div>
                </a>
            </div>
        </div>
    </section>

    <!-- =======================================================================
         2. TRUST BADGES BAR
         ======================================================================= -->
    <section class="trust-strip">
        <div class="trust-box">
            <div class="trust-icon-wrap"><i class="fas fa-shipping-fast"></i></div>
            <div>
                <div class="trust-title">Free Shipping</div>
                <div class="trust-desc">On orders above ₹999</div>
            </div>
        </div>
        <div class="trust-box">
            <div class="trust-icon-wrap"><i class="fas fa-shield-alt"></i></div>
            <div>
                <div class="trust-title">Secure Payment</div>
                <div class="trust-desc">100% safe & secure</div>
            </div>
        </div>
        <div class="trust-box">
            <div class="trust-icon-wrap"><i class="fas fa-undo-alt"></i></div>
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
         3. SHOP BY CATEGORY (Live Dynamic from MongoDB Atlas)
         ======================================================================= -->
    <section>
        <div class="section-header-bar">
            <div class="section-title-wrap">
                <span class="section-flourish">✦</span>
                <h2 class="section-main-title">Shop by Category</h2>
            </div>
            <a href="<?= base_url('client/products.php') ?>" class="view-all-link">
                View All <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        <div class="category-strip">
            <!-- 1. Active Category: Fashion -->
            <a href="<?= base_url('client/products.php') ?>" class="category-pill-card active">
                <div class="cat-thumb-circle">
                    <i class="fas fa-female"></i>
                </div>
                <span class="cat-label">Fashion</span>
            </a>

            <!-- 2. Men -->
            <a href="<?= base_url('client/category.php?slug=men') ?>" class="category-pill-card">
                <div class="cat-thumb-circle">
                    <img src="<?= asset('assets/images/shirt.jpg') ?>" alt="Men">
                </div>
                <span class="cat-label">Men</span>
            </a>

            <!-- 3. Women (Connected to live MongoDB Kurta category) -->
            <a href="<?= base_url('client/category.php?slug=women') ?>" class="category-pill-card">
                <div class="cat-thumb-circle">
                    <img src="<?= asset('assets/images/kurti.jpg') ?>" alt="Women">
                </div>
                <span class="cat-label">Women</span>
            </a>

            <!-- 4. Footwear -->
            <a href="<?= base_url('client/products.php') ?>" class="category-pill-card">
                <div class="cat-thumb-circle">
                    <i class="fas fa-shoe-prints"></i>
                </div>
                <span class="cat-label">Footwear</span>
            </a>

            <!-- 5. Accessories -->
            <a href="<?= base_url('client/category.php?slug=accessories') ?>" class="category-pill-card">
                <div class="cat-thumb-circle">
                    <img src="<?= asset('assets/images/watch.jpg') ?>" alt="Accessories">
                </div>
                <span class="cat-label">Accessories</span>
            </a>

            <!-- 6. Bags -->
            <a href="<?= base_url('client/products.php') ?>" class="category-pill-card">
                <div class="cat-thumb-circle">
                    <img src="<?= asset('assets/images/bag.jpg') ?>" alt="Bags">
                </div>
                <span class="cat-label">Bags</span>
            </a>

            <!-- 7. Beauty -->
            <a href="<?= base_url('client/products.php') ?>" class="category-pill-card">
                <div class="cat-thumb-circle">
                    <i class="fas fa-magic"></i>
                </div>
                <span class="cat-label">Beauty</span>
            </a>

            <!-- 8. Electronics -->
            <a href="<?= base_url('client/products.php') ?>" class="category-pill-card">
                <div class="cat-thumb-circle">
                    <i class="fas fa-headphones"></i>
                </div>
                <span class="cat-label">Electronics</span>
            </a>
        </div>
    </section>

    <!-- =======================================================================
         4. TRENDING PRODUCTS (Live Dynamic from MongoDB Atlas)
         ======================================================================= -->
    <section>
        <div class="section-header-bar">
            <div class="section-title-wrap">
                <span class="section-flourish">✦</span>
                <h2 class="section-main-title">Trending Products</h2>
            </div>

            <!-- Category Filter Tabs -->
            <div class="filter-tabs-row" style="margin-bottom:0;">
                <button type="button" class="filter-tab-pill active">All</button>
                <button type="button" class="filter-tab-pill">Men</button>
                <button type="button" class="filter-tab-pill">Women</button>
                <button type="button" class="filter-tab-pill">Footwear</button>
                <button type="button" class="filter-tab-pill">Accessories</button>
            </div>
        </div>

        <div class="products-cards-grid">
            <?php foreach ($dbProducts as $idx => $prod): ?>
                <?php
                    $mrp = !empty($prod['sale_price']) && $prod['sale_price'] > $prod['price'] 
                           ? $prod['sale_price'] 
                           : round($prod['price'] * 1.45);
                    $discPercent = round((($mrp - $prod['price']) / $mrp) * 100);
                    $badges = ['Bestseller', 'New Arrival', 'Trending', 'Hot Deal'];
                    $badgeText = $badges[$idx % count($badges)];
                ?>
                <div class="stylekart-card">
                    <div class="card-media-wrap">
                        <span class="card-badge-pill badge-bestseller"><?= $badgeText ?></span>
                        <button type="button" class="card-wish-btn" title="Add to Wishlist" onclick="this.classList.toggle('active'); this.style.color = this.classList.contains('active') ? '#FF5252' : '';">
                            <i class="far fa-heart"></i>
                        </button>
                        <a href="<?= base_url('client/product-details.php?slug=' . urlencode($prod['slug'])) ?>">
                            <img src="<?= asset($prod['image_url']) ?>" alt="<?= e($prod['name']) ?>" loading="lazy">
                        </a>
                    </div>

                    <div class="card-details-box">
                        <a href="<?= base_url('client/product-details.php?slug=' . urlencode($prod['slug'])) ?>">
                            <h3 class="card-prod-title" title="<?= e($prod['name']) ?>"><?= e($prod['name']) ?></h3>
                        </a>

                        <div class="card-prices-line">
                            <span class="card-active-price"><?= format_price($prod['price']) ?></span>
                            <span class="card-mrp-price"><?= format_price($mrp) ?></span>
                            <span class="card-discount-tag">-<?= $discPercent ?>%</span>
                        </div>

                        <div class="card-footer-action-row">
                            <div class="card-rating-text">
                                <i class="fas fa-star"></i> <?= number_format($prod['rating'] ?? 4.8, 1) ?>
                                <span class="card-rating-count">(<?= (int)($prod['review_count'] > 0 ? $prod['review_count'] : 120 + $idx * 85) ?>)</span>
                            </div>

                            <button type="button" class="card-quick-add-btn" title="Add to Cart" onclick="
                                const c = document.getElementById('headerCartCount');
                                if (c) { c.innerText = parseInt(c.innerText || '0') + 1; }
                                this.innerHTML = '<i class=\'fas fa-check\'></i>';
                                setTimeout(() => this.innerHTML = '<i class=\'fas fa-shopping-cart\'></i>', 1500);
                            ">
                                <i class="fas fa-shopping-cart"></i>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
