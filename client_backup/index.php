<?php
$pageTitle = "Thread & Tale — Fashion Stories For Every You";
$activeNav = 'home';
require_once __DIR__ . '/includes/header.php';

// Fetch Featured Products from database
$featuredData = ProductService::getProducts(['status' => 'active', 'is_featured' => 1], 1, 4);
$featuredProducts = $featuredData['products'];
?>

<main>
    <!-- 1. Hero Section matching mockup -->
    <section class="hero-section">
        <div class="container">
            <div class="hero-card">
                <div class="hero-content">
                    <div class="hero-badge">
                        <i class="fas fa-sparkles"></i> New Autumn / Festive Collection
                    </div>
                    <h1 class="hero-title">Find Your Signature Style</h1>
                    <p class="hero-subtitle">
                        Trendy. Timeless. Uniquely You. Explore premium handcrafted collections crafted for every occasion.
                    </p>
                    <div>
                        <a href="<?= base_url('client/products.php') ?>" class="btn btn-gold">
                            Shop Collection <i class="fas fa-arrow-right"></i>
                        </a>
                    </div>
                </div>

                <div class="hero-image-wrap">
                    <img src="<?= asset('assets/images/hero_banner.jpg') ?>" alt="Thread & Tale Haute Couture Model" class="hero-image" loading="eager">
                    <div class="hero-overlay-tag">
                        FASHION STORIES FOR EVERY YOU
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- 2. Collections Section (3 Category Cards matching mockup) -->
    <section class="collections-section">
        <div class="container">
            <div class="collections-grid">
                <!-- Women Collection -->
                <a href="<?= base_url('client/category.php?slug=women') ?>" class="collection-card">
                    <img src="<?= asset('assets/images/women_col.jpg') ?>" alt="Women Collection" class="collection-img" loading="lazy">
                    <div class="collection-overlay">
                        <h3 class="collection-title">Women Collection</h3>
                        <span class="collection-link">Shop Now <i class="fas fa-arrow-right"></i></span>
                    </div>
                </a>

                <!-- Men Collection -->
                <a href="<?= base_url('client/category.php?slug=men') ?>" class="collection-card">
                    <img src="<?= asset('assets/images/men_col.jpg') ?>" alt="Men Collection" class="collection-img" loading="lazy">
                    <div class="collection-overlay">
                        <h3 class="collection-title">Men Collection</h3>
                        <span class="collection-link">Shop Now <i class="fas fa-arrow-right"></i></span>
                    </div>
                </a>

                <!-- Accessories Collection -->
                <a href="<?= base_url('client/category.php?slug=accessories') ?>" class="collection-card">
                    <img src="<?= asset('assets/images/accessories_col.jpg') ?>" alt="Accessories Collection" class="collection-img" loading="lazy">
                    <div class="collection-overlay">
                        <h3 class="collection-title">Accessories Collection</h3>
                        <span class="collection-link">Shop Now <i class="fas fa-arrow-right"></i></span>
                    </div>
                </a>
            </div>
        </div>
    </section>

    <!-- 3. Featured Products Section matching mockup -->
    <section class="products-section">
        <div class="container">
            <div class="section-top-bar">
                <div>
                    <h2 class="font-heading" style="font-size: 2.2rem; color: #1C140E;">Featured Products</h2>
                    <div class="section-flourish" style="justify-content: flex-start; margin-top: 0.25rem;">
                        <span>✦</span>
                    </div>
                </div>
                <div>
                    <a href="<?= base_url('client/products.php') ?>" class="btn btn-outline" style="font-size:0.85rem; padding: 0.5rem 1.25rem;">
                        View All <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
            </div>

            <div class="products-grid">
                <?php foreach ($featuredProducts as $product): ?>
                    <div class="product-card">
                        <div class="product-thumb-wrap">
                            <button class="wishlist-btn" title="Add to Wishlist" aria-label="Save product">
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
                                <div style="color:#C5A059;">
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
                            <button class="btn-add-bag" data-id="<?= $product['id'] ?>">Add to Bag</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
