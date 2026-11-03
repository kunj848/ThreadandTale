<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/services/ProductService.php';

$query = trim($_GET['q'] ?? '');
$pageTitle = !empty($query) ? "Search results for \"{$query}\" — Thread & Tale" : "Search — Thread & Tale";
$activeNav = '';
require_once __DIR__ . '/includes/header.php';

$results = !empty($query) ? ProductService::getProducts(['search' => $query, 'status' => 'active'], 1, 24) : ['products' => [], 'total' => 0];
$products = $results['products'];
?>

<main class="container" style="padding-top: 2.5rem; padding-bottom: 5rem;">
    <div style="margin-bottom: 2.5rem;">
        <h1 class="font-heading" style="font-size: 2.25rem; margin-bottom: 0.5rem;">Search Results</h1>
        <p style="color: #6B5E52;">
            <?php if (!empty($query)): ?>
                Showing results for <strong style="color:#1C140E;">"<?= e($query) ?>"</strong> (<?= count($products) ?> items found)
            <?php else: ?>
                Please enter a product name, fabric, or category in the search bar.
            <?php endif; ?>
        </p>
    </div>

    <?php if (empty($products)): ?>
        <div style="text-align: center; padding: 5rem 1rem; background: #FFFFFF; border-radius: 16px; border: 1px solid var(--cream-border);">
            <i class="fas fa-search" style="font-size: 3rem; color: var(--gold-primary); margin-bottom: 1rem;"></i>
            <h3>No matching products found</h3>
            <p style="color: #6B5E52; margin-bottom: 1.5rem;">Try searching with different keywords such as "Kurti", "Shirt", "Handbag", or "Watch".</p>
            <a href="<?= base_url('client/products.php') ?>" class="btn btn-gold">Explore Full Collection</a>
        </div>
    <?php else: ?>
        <div class="products-grid">
            <?php foreach ($products as $product): ?>
                <div class="product-card">
                    <div class="product-thumb-wrap">
                        <button class="wishlist-btn" title="Add to Wishlist"><i class="far fa-heart"></i></button>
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
                        </div>
                        <button class="btn-add-bag" data-id="<?= $product['id'] ?>">Add to Bag</button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
