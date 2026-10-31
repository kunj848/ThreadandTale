<?php
$pageTitle = "Thread & Tale — Haute Couture & Luxury Fashion Stories";
$activeNav = 'home';
require_once __DIR__ . '/includes/header.php';

// Fetch Live Products from MongoDB Atlas
$featuredData = ProductService::getProducts(['status' => 'active'], 1, 8);
$featuredProducts = $featuredData['products'];
?>

<main>
    <!-- 1. Hero Section with Luxury Editorial Presence -->
    <section class="hero-section">
        <div class="container">
            <div class="hero-card">
                <div class="hero-content">
                    <div class="hero-badge">
                        <i class="fas fa-sparkles"></i> New Autumn / Festive Couture
                    </div>
                    <h1 class="hero-title">Find Your Signature Style</h1>
                    <p class="hero-subtitle">
                        Trendy. Timeless. Uniquely You. Explore bespoke handcrafted collections crafted for life’s most celebrated occasions.
                    </p>
                    <div style="display:flex; gap:1.25rem; flex-wrap:wrap;">
                        <a href="<?= base_url('client/products.php') ?>" class="btn btn-gold">
                            Explore Collections <i class="fas fa-arrow-right"></i>
                        </a>
                        <a href="<?= base_url('client/about.php') ?>" class="btn btn-outline">
                            Our Craftsmanship
                        </a>
                    </div>
                </div>

                <div class="hero-image-wrap hero-3d-wrap">
                    <!-- High-Fidelity 3D Interactive Traditional Indian Dress Canvas -->
                    <canvas id="heroDressCanvas" style="width:100%; height:520px; display:block; cursor:grab;"></canvas>
                    
                    <div class="hero-3d-pill">
                        <i class="fas fa-cube" style="color:var(--champagne-gold);"></i> 360° Interactive Couture Dress
                    </div>

                    <div class="hero-overlay-tag">
                        FASHION STORIES FOR EVERY YOU
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. The Collections Section (Women, Men, Accessories) -->
    <section class="collections-section">
        <div class="container">
            <div class="section-top-bar">
                <div>
                    <span class="story-badge">Curated Departments</span>
                    <h2 class="font-heading" style="font-size: 2.2rem;">The Master Collections</h2>
                    <div class="section-flourish"><span>✦</span><span style="height:1px;width:50px;background:var(--champagne-gold);"></span></div>
                </div>
            </div>

            <div class="collections-grid">
                <!-- Women Collection -->
                <a href="<?= base_url('client/category.php?slug=women') ?>" class="collection-card">
                    <img src="<?= asset('assets/images/women_col.jpg') ?>" alt="Women Haute Couture" class="collection-img" loading="lazy">
                    <div class="collection-overlay">
                        <h3 class="collection-title">Women Couture</h3>
                        <span class="collection-link">Discover Atelier <i class="fas fa-arrow-right"></i></span>
                    </div>
                </a>

                <!-- Men Collection -->
                <a href="<?= base_url('client/category.php?slug=men') ?>" class="collection-card">
                    <img src="<?= asset('assets/images/men_col.jpg') ?>" alt="Men Bespoke Tailoring" class="collection-img" loading="lazy">
                    <div class="collection-overlay">
                        <h3 class="collection-title">Men Bespoke</h3>
                        <span class="collection-link">Discover Atelier <i class="fas fa-arrow-right"></i></span>
                    </div>
                </a>

                <!-- Accessories Collection -->
                <a href="<?= base_url('client/category.php?slug=accessories') ?>" class="collection-card">
                    <img src="<?= asset('assets/images/accessories_col.jpg') ?>" alt="Artisan Accessories" class="collection-img" loading="lazy">
                    <div class="collection-overlay">
                        <h3 class="collection-title">Artisan Accessories</h3>
                        <span class="collection-link">Discover Atelier <i class="fas fa-arrow-right"></i></span>
                    </div>
                </a>
            </div>
        </div>
    </section>

    <!-- 4. Live Featured Products Section (Connected to MongoDB Database) -->
    <section class="products-section">
        <div class="container">
            <div class="section-top-bar">
                <div>
                    <span class="story-badge">Exclusive Releases</span>
                    <h2 class="font-heading" style="font-size: 2.2rem;">Signature Pieces</h2>
                    <div class="section-flourish"><span>✦</span><span style="height:1px;width:50px;background:var(--champagne-gold);"></span></div>
                </div>
                <div>
                    <a href="<?= base_url('client/products.php') ?>" class="btn btn-outline" style="font-size:0.85rem; padding: 0.55rem 1.4rem;">
                        View Complete Catalog <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>

            <div class="products-grid">
                <?php foreach ($featuredProducts as $product): ?>
                    <div class="product-card">
                        <div class="product-thumb-wrap">
                            <?php if (!empty($product['sale_price']) && $product['sale_price'] < $product['price']): ?>
                                <span class="product-tag">Curated</span>
                            <?php endif; ?>
                            <button class="wishlist-btn" title="Add to Wishlist" aria-label="Save piece">
                                <i class="far fa-heart"></i>
                            </button>
                            <a href="<?= base_url('client/product-details.php?slug=' . urlencode($product['slug'])) ?>">
                                <img src="<?= asset($product['image_url']) ?>" alt="<?= e($product['name']) ?>" class="product-thumb" loading="lazy">
                            </a>
                        </div>
                        <div class="product-info">
                            <a href="<?= base_url('client/product-details.php?slug=' . urlencode($product['slug'])) ?>">
                                <h3 class="product-title"><?= e($product['name']) ?></h3>
                            </a>
                            <div class="product-rating">
                                <div style="color:var(--champagne-gold);">
                                    <?php for($i = 0; $i < 5; $i++): ?>
                                        <i class="fas fa-star" style="font-size:0.75rem;"></i>
                                    <?php endfor; ?>
                                </div>
                                <span class="count">(<?= (int)$product['review_count'] ?>)</span>
                            </div>
                            <div class="product-price-row">
                                <span class="product-price"><?= format_price($product['price']) ?></span>
                                <?php if (!empty($product['sale_price']) && $product['sale_price'] > $product['price']): ?>
                                    <span class="product-original-price"><?= format_price($product['sale_price']) ?></span>
                                <?php endif; ?>
                            </div>
                            <button class="btn-add-bag" data-id="<?= $product['id'] ?? $product['id_str'] ?? 1 ?>">
                                <i class="fas fa-shopping-bag"></i> Add to Bag
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- 5. Editorial Heritage & Brand Story -->
    <section class="story-section">
        <div class="container">
            <div class="story-grid">
                <div class="story-img-wrap">
                    <img src="<?= asset('assets/images/kurti.jpg') ?>" alt="Artisan Craftsmanship" class="story-img" loading="lazy">
                </div>
                <div>
                    <span class="story-badge">Heritage & Craft</span>
                    <h2 class="font-heading" style="font-size:2.8rem; margin-bottom:1.5rem; line-height:1.2;">
                        The Philosophy of Timeless Couture
                    </h2>
                    <blockquote class="story-quote">
                        "Every stitch tells an enduring story of tradition, elegance, and unapologetic self-expression."
                    </blockquote>
                    <p style="color:var(--text-secondary); margin-bottom:2rem; line-height:1.8;">
                        At <strong>Thread & Tale</strong>, our ateliers collaborate directly with generational weavers across India. Using heirloom techniques, unadulterated pure silk yarns, and sculpted contemporary tailoring, we create timeless garments designed to outlast fast-fashion cycles.
                    </p>
                    <a href="<?= base_url('client/about.php') ?>" class="btn btn-dark">
                        Read Atelier Chronicle <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- 6. Customer Testimonials (Editorial Swiper Carousel) -->
    <section class="products-section" style="background:var(--bg-main);">
        <div class="container">
            <div class="section-top-bar" style="text-align:center; display:block; margin-bottom:3.5rem;">
                <span class="story-badge">Client Words</span>
                <h2 class="font-heading" style="font-size: 2.4rem;">Voices of Our Patrons</h2>
                <div class="section-flourish" style="justify-content:center;"><span>✦</span></div>
            </div>

            <div class="swiper testimonials-slider">
                <div class="swiper-wrapper">
                    <!-- Slide 1 -->
                    <div class="swiper-slide">
                        <div style="background:var(--bg-surface); padding:2.5rem; border-radius:20px; border:1px solid var(--card-border); box-shadow:var(--card-shadow); height:100%;">
                            <div style="color:var(--champagne-gold); margin-bottom:1rem; font-size:0.9rem;">
                                <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                            </div>
                            <p style="font-style:italic; color:var(--text-secondary); margin-bottom:1.5rem; line-height:1.7;">
                                "The embroidered Anarkali was nothing short of perfection for my sister's sangeet. The hand embroidery catches the light with subtle, royal opulence."
                            </p>
                            <h4 style="font-size:1rem; font-weight:700;">Ananya Singhania</h4>
                            <span style="font-size:0.8rem; color:var(--text-muted);">Mumbai, India</span>
                        </div>
                    </div>
                    <!-- Slide 2 -->
                    <div class="swiper-slide">
                        <div style="background:var(--bg-surface); padding:2.5rem; border-radius:20px; border:1px solid var(--card-border); box-shadow:var(--card-shadow); height:100%;">
                            <div style="color:var(--champagne-gold); margin-bottom:1rem; font-size:0.9rem;">
                                <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                            </div>
                            <p style="font-style:italic; color:var(--text-secondary); margin-bottom:1.5rem; line-height:1.7;">
                                "Finding bespoke men's silhouettes that balance traditional comfort and sharp modern luxury is rare. Thread & Tale delivers world-class tailored shirts."
                            </p>
                            <h4 style="font-size:1rem; font-weight:700;">Devrath Mehta</h4>
                            <span style="font-size:0.8rem; color:var(--text-muted);">Ahmedabad, India</span>
                        </div>
                    </div>
                    <!-- Slide 3 -->
                    <div class="swiper-slide">
                        <div style="background:var(--bg-surface); padding:2.5rem; border-radius:20px; border:1px solid var(--card-border); box-shadow:var(--card-shadow); height:100%;">
                            <div style="color:var(--champagne-gold); margin-bottom:1rem; font-size:0.9rem;">
                                <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                            </div>
                            <p style="font-style:italic; color:var(--text-secondary); margin-bottom:1.5rem; line-height:1.7;">
                                "From packaging to the fabric weight, everything screams uncompromising luxury. The delivery was fast and the customer concierge service is extraordinary."
                            </p>
                            <h4 style="font-size:1rem; font-weight:700;">Radhika Kothari</h4>
                            <span style="font-size:0.8rem; color:var(--text-muted);">Bengaluru, India</span>
                        </div>
                    </div>
                </div>
                <div class="swiper-pagination" style="margin-top:2rem; position:relative;"></div>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
