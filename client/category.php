<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/services/ProductService.php';

$slug = $_GET['slug'] ?? 'women';
$categories = ProductService::getCategories(true);

$matchedCat = null;
foreach ($categories as $cat) {
    if (trim($cat['slug'], '/') === trim($slug, '/')) {
        $matchedCat = $cat;
        break;
    }
}

$catName = $matchedCat ? $matchedCat['name'] : ucfirst($slug) . " Couture";
$catId = $matchedCat ? (int)$matchedCat['id'] : null;

$pageTitle = e($catName) . " Collection — Thread & Tale";
$activeNav = 'collections';
require_once __DIR__ . '/includes/header.php';

$result = ProductService::getProducts([
    'status' => 'active',
    'category_id' => $catId
], 1, 12);

$products = $result['products'];
?>

<main class="container" style="padding-top: 3rem; padding-bottom: 6rem;">
    <!-- Breadcrumb & Header -->
    <div style="margin-bottom: 2.5rem;">
        <div style="font-size:0.85rem; color: var(--text-muted); margin-bottom: 0.65rem;">
            <a href="<?= base_url('client/index.php') ?>">Home</a> / 
            <a href="<?= base_url('client/products.php') ?>">Collections</a> / 
            <span style="color:var(--text-primary); font-weight:500;"><?= e($catName) ?></span>
        </div>
        <h1 class="font-heading" style="font-size: clamp(2.2rem, 4vw, 3.2rem); margin-bottom: 0.5rem;"><?= e($catName) ?></h1>
        <p style="color: var(--text-secondary); max-width: 650px;">
            Handcrafted with generational needlework and pure woven luxury fabrics.
        </p>
    </div>

    <!-- Products Grid -->
    <?php if (empty($products)): ?>
        <div style="text-align:center; padding: 6rem 1rem; background:var(--bg-surface); border-radius: 24px; border: 1px solid var(--card-border); box-shadow:var(--card-shadow);">
            <i class="fas fa-gem" style="font-size: 3rem; color: var(--champagne-gold); margin-bottom: 1.25rem;"></i>
            <h3 style="font-size:1.6rem; margin-bottom:0.5rem;">Private Collection Arriving Soon</h3>
            <p style="color: var(--text-secondary); margin-bottom: 2rem;">Our artisans are currently tailoring fresh seasonal drops for this atelier category.</p>
            <a href="<?= base_url('client/products.php') ?>" class="btn btn-gold">Explore All Collections</a>
        </div>
    <?php else: ?>
        <div class="products-grid">
            <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <div class="product-thumb-wrap">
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
                        <div class="product-price-row">
                            <span class="product-price"><?= format_price($product['price']) ?></span>
                            <?php if (!empty($product['sale_price']) && $product['sale_price'] > $product['price']): ?>
                                <span class="product-original-price"><?= format_price($product['sale_price']) ?></span>
                            <?php endif; ?>
                        </div>
                        <button class="btn-add-bag" data-id="<?= $product['id'] ?? 1 ?>">
                            <i class="fas fa-shopping-bag"></i> Add to Bag
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
