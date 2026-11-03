<?php
$pageTitle = "Shop All Collections — Thread & Tale";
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

<main class="container" style="padding-top: 2.5rem; padding-bottom: 4rem;">
    <!-- Breadcrumb & Header -->
    <div style="margin-bottom: 2rem;">
        <div style="font-size:0.85rem; color: #8C8074; margin-bottom: 0.5rem;">
            <a href="<?= base_url('client/index.php') ?>">Home</a> / <span>Shop</span>
        </div>
        <h1 class="font-heading" style="font-size: 2.5rem;">The Signature Collection</h1>
        <p style="color: #6B5E52;">Explore our complete catalog of luxury couture, tailored menswear, and handcrafted accessories.</p>
    </div>

    <!-- Filter & Sort Bar -->
    <div style="display:flex; justify-content:space-between; align-items:center; background:#FFFFFF; padding: 1rem 1.5rem; border-radius: 12px; border: 1px solid var(--cream-border); margin-bottom: 2rem; flex-wrap:wrap; gap: 1rem;">
        <div style="display:flex; gap:0.5rem; flex-wrap:wrap;">
            <a href="<?= base_url('client/products.php') ?>" class="btn <?= empty($categoryId) ? 'btn-dark' : 'btn-outline' ?>" style="padding: 0.45rem 1.25rem; font-size: 0.85rem;">All Products</a>
            <?php foreach ($categories as $cat): ?>
                <a href="<?= base_url('client/products.php?category=' . $cat['id']) ?>" class="btn <?= $categoryId === (int)$cat['id'] ? 'btn-dark' : 'btn-outline' ?>" style="padding: 0.45rem 1.25rem; font-size: 0.85rem;">
                    <?= e($cat['name']) ?>
                </a>
            <?php endforeach; ?>
        </div>

        <form method="GET" style="display:flex; align-items:center; gap:0.5rem;">
            <?php if ($categoryId): ?>
                <input type="hidden" name="category" value="<?= $categoryId ?>">
            <?php endif; ?>
            <label for="sort" style="font-size:0.85rem; color:#6B5E52;">Sort by:</label>
            <select name="sort" id="sort" onchange="this.form.submit()" style="padding:0.45rem 0.85rem; border-radius:8px; border:1px solid var(--cream-border); font-size:0.85rem; outline:none; background:#FFFFFF;">
                <option value="newest" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest Arrivals</option>
                <option value="price_low" <?= $sort === 'price_low' ? 'selected' : '' ?>>Price: Low to High</option>
                <option value="price_high" <?= $sort === 'price_high' ? 'selected' : '' ?>>Price: High to Low</option>
                <option value="popular" <?= $sort === 'popular' ? 'selected' : '' ?>>Popularity</option>
            </select>
        </form>
    </div>

    <!-- Products Grid -->
    <?php if (empty($products)): ?>
        <div style="text-align:center; padding: 5rem 1rem; background:#FFFFFF; border-radius: 16px; border: 1px solid var(--cream-border);">
            <i class="fas fa-search" style="font-size: 3rem; color: var(--gold-primary); margin-bottom: 1rem;"></i>
            <h3>No products found</h3>
            <p style="color: #6B5E52; margin-bottom: 1.5rem;">No items matched your selected filter.</p>
            <a href="<?= base_url('client/products.php') ?>" class="btn btn-gold">View All Products</a>
        </div>
    <?php else: ?>
        <div class="products-grid">
            <?php foreach ($products as $product): ?>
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

        <!-- Pagination -->
        <?php if ($totalPages > 1): ?>
            <div style="display:flex; justify-content:center; gap:0.5rem; margin-top: 3rem;">
                <?php for ($p = 1; $p <= $totalPages; $p++): ?>
                    <a href="?page=<?= $p ?>&category=<?= $categoryId ?>&sort=<?= $sort ?>" class="page-pill <?= $page === $p ? 'active' : '' ?>" style="display:flex; align-items:center; justify-content:center; width:38px; height:38px; border-radius:8px; border:1px solid var(--cream-border); font-weight:600; font-size:0.9rem; <?= $page === $p ? 'background:#1C140E; color:#FFF;' : 'background:#FFF; color:#1C140E;' ?>">
                        <?= $p ?>
                    </a>
                <?php endfor; ?>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
