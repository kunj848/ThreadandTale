<?php
$pageTitle = "Collections Catalog — Thread & Tale Haute Couture";
$activeNav = 'collections';
require_once __DIR__ . '/includes/header.php';
require_once dirname(__DIR__) . '/services/ProductService.php';

$sort = $_GET['sort'] ?? 'newest';
$allProductsData = ProductService::getProducts(['status' => 'active'], 1, 100);
$allProducts = $allProductsData['products'] ?? [];

// Sorting logic
if ($sort === 'price_low') {
    usort($allProducts, fn($a, $b) => (float)$a['price'] <=> (float)$b['price']);
} elseif ($sort === 'price_high') {
    usort($allProducts, fn($a, $b) => (float)$b['price'] <=> (float)$a['price']);
}
?>

<div style="background: radial-gradient(circle at 50% 10%, #240E3E 0%, #160729 60%, #0F041D 100%); min-height: 85vh; padding: 3rem 0 6rem;">
    <div class="container">
        <!-- Breadcrumb & Header -->
        <nav style="font-size: 0.85rem; color: #9E8C7A; margin-bottom: 1.5rem;">
            <a href="<?= base_url('client/index.php') ?>" style="color: #D4C7B8; text-decoration: none;">Home</a> / 
            <span style="color: #ECC880;">Collections</span>
        </nav>

        <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 2.5rem; flex-wrap: wrap; gap: 1rem;">
            <div>
                <span style="font-size: 0.75rem; letter-spacing: 0.2em; text-transform: uppercase; color: #ECC880; font-weight: 600;">The Complete Vault</span>
                <h1 style="font-family: var(--tt-font-heading); font-size: clamp(2rem, 4vw, 3rem); color: #FAF5EE; margin: 0.35rem 0 0; font-weight: 500;">
                    All Haute Couture Collections
                </h1>
                <p style="color: #9E8C7A; font-size: 0.95rem; margin-top: 0.35rem;">
                    Showing <?= count($allProducts) ?> handcrafted artisanal designs
                </p>
            </div>

            <!-- Sort Controls -->
            <div style="display: flex; align-items: center; gap: 0.75rem;">
                <label for="sortSelect" style="color: #D4C7B8; font-size: 0.9rem;">Sort By:</label>
                <select id="sortSelect" onchange="window.location.href='?sort=' + this.value" style="padding: 0.55rem 1rem; border-radius: var(--tt-radius-full); background: rgba(255, 255, 255, 0.08); border: 1px solid rgba(229, 184, 105, 0.3); color: #FAF5EE; font-family: var(--tt-font-body); outline: none;">
                    <option value="newest" style="background:#17072B;" <?= $sort === 'newest' ? 'selected' : '' ?>>Newest First</option>
                    <option value="price_low" style="background:#17072B;" <?= $sort === 'price_low' ? 'selected' : '' ?>>Price: Low to High</option>
                    <option value="price_high" style="background:#17072B;" <?= $sort === 'price_high' ? 'selected' : '' ?>>Price: High to Low</option>
                </select>
            </div>
        </div>

        <!-- Products Grid -->
        <div class="tt-products-grid">
            <?php foreach ($allProducts as $p): 
                $price = (float)($p['price'] ?? 0);
                $mrp = (float)($p['sale_price'] ?? ($price * 1.4));
                if ($mrp <= $price) $mrp = $price * 1.4;
                $img = !empty($p['image_url']) ? asset($p['image_url']) : asset('assets/images/logo.jpg');
                $slug = $p['slug'] ?? '';
                $name = $p['name'] ?? 'Bespoke Garment';
            ?>
                <div class="tt-prod-card">
                    <div class="tt-prod-media">
                        <span class="tt-prod-badge">Featured</span>
                        <button type="button" class="tt-prod-wishlist-btn" onclick="this.classList.toggle('active')" aria-label="Add to Wishlist">
                            <i class="far fa-heart"></i>
                        </button>
                        <a href="<?= base_url('client/product-details.php?slug=' . urlencode($slug)) ?>">
                            <img src="<?= $img ?>" alt="<?= e($name) ?>" class="tt-prod-img" loading="lazy">
                        </a>
                    </div>
                    <div class="tt-prod-body">
                        <div>
                            <h3 class="tt-prod-title">
                                <a href="<?= base_url('client/product-details.php?slug=' . urlencode($slug)) ?>"><?= e($name) ?></a>
                            </h3>
                            <div class="tt-prod-price-row">
                                <span class="tt-prod-price">₹<?= number_format($price > 0 ? $price : 950) ?></span>
                                <span class="tt-prod-mrp">₹<?= number_format($mrp) ?></span>
                            </div>
                        </div>
                        <button type="button" class="tt-prod-add-btn" onclick="window.TT_CART ? window.TT_CART.addItem({id:'<?= $p['id'] ?? '' ?>', name:'<?= addslashes($name) ?>', price:<?= $price ?>, image:'<?= $img ?>'}) : alert('✨ Added to Bag: <?= addslashes($name) ?>')">
                            <i class="fas fa-shopping-bag"></i> Add to Bag
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
