<?php
$pageTitle = "The Signature Collection — Thread & Tale";
$activeNav = 'shop';
require_once __DIR__ . '/includes/header.php';

$categoryId = isset($_GET['category']) ? (int)$_GET['category'] : null;
$sort = $_GET['sort'] ?? 'newest';
$page = max(1, (int)($_GET['page'] ?? 1));

$result = ProductService::getProducts([
    'status' => 'active',
    'category_id' => $categoryId,
    'sort' => $sort
], $page, 12);

$products = $result['products'];
$totalPages = $result['total_pages'];
?>

<main class="container" style="padding-top: 3rem; padding-bottom: 5rem;">
    <!-- Breadcrumb & Header -->
    <div style="margin-bottom: 2.5rem;">
        <div style="font-size:0.85rem; color: var(--text-muted); margin-bottom: 0.65rem;">
            <a href="<?= base_url('client/index.php') ?>">Home</a> / <span style="color:var(--text-primary); font-weight:500;">Shop All</span>
        </div>
        <h1 class="font-heading" style="font-size: clamp(2.2rem, 4vw, 3.2rem); margin-bottom: 0.5rem;">The Signature Collection</h1>
        <p style="color: var(--text-secondary); max-width: 650px;">
            Explore our curated luxury catalog of artisanal kurtis, bridal lehengas, bespoke tailored shirts, and handcrafted accessories.
        </p>
    </div>

    <!-- Liquid Glass Filter & Sort Bar -->
    <div style="display:flex; justify-content:space-between; align-items:center; background:var(--glass-bg); backdrop-filter:var(--glass-blur); padding: 1.25rem 1.75rem; border-radius: 18px; border: 1px solid var(--glass-border); box-shadow:var(--card-shadow); margin-bottom: 2.5rem; flex-wrap:wrap; gap: 1.25rem;">
        <div style="display:flex; gap:0.65rem; flex-wrap:wrap;">
            <a href="<?= base_url('client/products.php') ?>" class="btn <?= empty($categoryId) ? 'btn-gold' : 'btn-outline' ?>" style="padding: 0.5rem 1.35rem; font-size: 0.85rem;">
                All Collections
            </a>
            <a href="<?= base_url('client/category.php?slug=women') ?>" class="btn btn-outline" style="padding: 0.5rem 1.35rem; font-size: 0.85rem;">
                Women Couture
            </a>
            <a href="<?= base_url('client/category.php?slug=men') ?>" class="btn btn-outline" style="padding: 0.5rem 1.35rem; font-size: 0.85rem;">
                Men Bespoke
            </a>
            <a href="<?= base_url('client/category.php?slug=accessories') ?>" class="btn btn-outline" style="padding: 0.5rem 1.35rem; font-size: 0.85rem;">
                Accessories
            </a>
        </div>

        <form method="GET" style="display:flex; align-items:center; gap:0.75rem;">
            <?php if ($categoryId): ?>
                <input type="hidden" name="category" value="<?= $categoryId ?>">
            <?php endif; ?>
            <label for="sort" style="font-size:0.875rem; color:var(--text-secondary); font-weight:500;">Sort By:</label>
            <select name="sort" id="sort" onchange="this.form.submit()" style="padding:0.55rem 1.15rem; border-radius:12px; border:1px solid var(--card-border); font-size:0.85rem; outline:none; background:var(--bg-surface); color:var(--text-primary); cursor:pointer;">
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest Arrivals</option>
                <option value="price_low" <?= $sort === 'price_low' ? 'selected' : '' ?>>Price: Low to High</option>
                <option value="price_high" <?= $sort === 'price_high' ? 'selected' : '' ?>>Price: High to Low</option>
                <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Most Popular</option>
            </select>
        </form>
    </div>

    <!-- Products Grid -->
    <?php if (empty($products)): ?>
        <div style="text-align:center; padding: 6rem 1rem; background:var(--bg-surface); border-radius: 20px; border: 1px solid var(--card-border); box-shadow:var(--card-shadow);">
            <i class="fas fa-search" style="font-size: 3rem; color: var(--champagne-gold); margin-bottom: 1.25rem;"></i>
            <h3 style="font-size:1.6rem; margin-bottom:0.5rem;">No Pieces Currently Available</h3>
            <p style="color: var(--text-secondary); margin-bottom: 2rem;">No items matched your selected filter in our live vault.</p>
            <a href="<?= base_url('client/products.php') ?>" class="btn btn-gold">Explore All Collections</a>
        </div>
    <?php else: ?>
        <div class="products-grid">
            <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <div class="product-thumb-wrap">
                        <?php if (!empty($product['sale_price']) && $product['sale_price'] < $product['price']): ?>
                            <span class="product-tag">Exclusive</span>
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
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
