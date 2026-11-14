<?php
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/services/ProductService.php';

$slug = strtolower(trim($_GET['slug'] ?? 'men', '/'));
$departmentTitle = "Men's Haute Couture";
$departmentTag = "Heritage Suits & Royal Blazers";
$activeDepartment = 'men';

if (strpos($slug, 'women') !== false) {
    $activeDepartment = 'women';
    $departmentTitle = "Women's Royal Atelier";
    $departmentTag = "Chikankari Kurtis, Anarkalis & Lehengas";
} elseif (strpos($slug, 'child') !== false || strpos($slug, 'kid') !== false) {
    $activeDepartment = 'child';
    $departmentTitle = "Junior Royale Collection";
    $departmentTag = "Celebratory Wear for Kids";
}

$pageTitle = $departmentTitle . " — Thread & Tale";
$activeNav = $activeDepartment;
require_once __DIR__ . '/includes/header.php';

// Fetch products
$allProductsData = ProductService::getProducts(['status' => 'active'], 1, 50);
$products = $allProductsData['products'] ?? [];
?>

<div style="background: radial-gradient(circle at 50% 10%, #240E3E 0%, #160729 60%, #0F041D 100%); min-height: 85vh; padding: 3rem 0 6rem;">
    <div class="container">
        <!-- Breadcrumb -->
        <nav style="font-size: 0.85rem; color: #9E8C7A; margin-bottom: 1.5rem;">
            <a href="<?= base_url('client/index.php') ?>" style="color: #D4C7B8; text-decoration: none;">Home</a> / 
            <a href="<?= base_url('client/products.php') ?>" style="color: #D4C7B8; text-decoration: none;">Collections</a> / 
            <span style="color: #ECC880;"><?= e($departmentTitle) ?></span>
        </nav>

        <header style="margin-bottom: 3rem;">
            <span style="font-size: 0.75rem; letter-spacing: 0.2em; text-transform: uppercase; color: #ECC880; font-weight: 600;"><?= e($departmentTag) ?></span>
            <h1 style="font-family: var(--tt-font-heading); font-size: clamp(2rem, 4vw, 3rem); color: #FAF5EE; margin: 0.35rem 0 0.5rem; font-weight: 500;">
                <?= e($departmentTitle) ?>
            </h1>
            <p style="color: #9E8C7A; font-size: 0.95rem;">
                Explore handwoven pieces meticulously crafted with generational needlework.
            </p>
        </header>

        <!-- Department Products Grid -->
        <div class="tt-products-grid">
            <?php foreach ($products as $p): 
                $price = (float)($p['price'] ?? 0);
                $mrp = (float)($p['sale_price'] ?? ($price * 1.4));
                if ($mrp <= $price) $mrp = $price * 1.4;
                $img = !empty($p['image_url']) ? asset($p['image_url']) : asset('assets/images/logo.jpg');
                $slug = $p['slug'] ?? '';
                $name = $p['name'] ?? 'Bespoke Garment';
            ?>
                <div class="tt-prod-card">
                    <div class="tt-prod-media">
                        <span class="tt-prod-badge"><?= ucfirst($activeDepartment) ?></span>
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
