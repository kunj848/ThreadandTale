<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/services/ProductService.php';

$slug = $_GET['slug'] ?? 'women';
$db = Database::getInstance();
$category = $db->fetchOne("SELECT * FROM categories WHERE slug = :slug", ['slug' => $slug]);

if (!$category) {
    redirect(base_url('client/products.php'));
}

$pageTitle = e($category['name']) . " — Thread & Tale";
$activeNav = 'collections';
require_once __DIR__ . '/includes/header.php';

$productsData = ProductService::getProducts(['category_id' => $category['id'], 'status' => 'active'], 1, 12);
$products = $productsData['products'];
?>

<main class="container" style="padding-top: 2.5rem; padding-bottom: 4rem;">
    <!-- Category Hero Banner -->
    <div style="background: linear-gradient(135deg, #1C140E 0%, #2D1F16 100%); border-radius: 20px; padding: 4rem 3rem; color: #FFFFFF; margin-bottom: 3rem; position: relative; overflow: hidden; border: 1px solid #3A2B20;">
        <div style="max-width: 600px; position: relative; z-index: 2;">
            <div style="font-size: 0.8rem; letter-spacing: 0.2em; color: var(--gold-light); text-transform: uppercase; margin-bottom: 0.75rem;">
                Curated Collection
            </div>
            <h1 class="font-heading" style="font-size: 3rem; margin-bottom: 1rem; color: #FFFFFF;"><?= e($category['name']) ?></h1>
            <p style="font-size: 1.05rem; color: #C0B5A8; line-height: 1.6;">
                <?= e($category['description']) ?>
            </p>
        </div>
    </div>

    <!-- Products in this category -->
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
                        <?php if (!empty($product['sale_price'])): ?>
                            <span class="product-original-price"><?= format_price($product['sale_price']) ?></span>
                        <?php endif; ?>
                    </div>
                    <button class="btn-add-bag" data-id="<?= $product['id'] ?>">Add to Bag</button>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
