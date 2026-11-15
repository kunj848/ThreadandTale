<?php
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/services/ProductService.php';

$slug = trim($_GET['slug'] ?? '');
$id = trim($_GET['id'] ?? '');

$product = null;
if (!empty($slug)) {
    $product = ProductService::getProductBySlug($slug);
}
if (!$product && !empty($id)) {
    $product = ProductService::getProductById($id);
}

// Fallback to first product if slug not found
if (!$product) {
    $all = ProductService::getProducts(['status' => 'active'], 1, 1);
    $product = $all['products'][0] ?? null;
}

if (!$product) {
    redirect(base_url('client/products.php'));
}

$pageTitle = ($product['name'] ?? 'Haute Couture') . " — Thread & Tale";
$activeNav = 'collections';
require_once __DIR__ . '/includes/header.php';

$price = (float)($product['price'] ?? 0);
$mrp = (float)($product['sale_price'] ?? ($price * 1.4));
if ($mrp <= $price) $mrp = $price * 1.4;
$img = !empty($product['image_url']) ? asset($product['image_url']) : asset('assets/images/logo.jpg');
?>

<div style="background: radial-gradient(circle at 50% 10%, #240E3E 0%, #160729 60%, #0F041D 100%); min-height: 85vh; padding: 3rem 0 6rem;">
    <div class="container">
        <!-- Breadcrumb -->
        <nav style="font-size: 0.85rem; color: #9E8C7A; margin-bottom: 2rem;">
            <a href="<?= base_url('client/index.php') ?>" style="color: #D4C7B8; text-decoration: none;">Home</a> / 
            <a href="<?= base_url('client/products.php') ?>" style="color: #D4C7B8; text-decoration: none;">Collections</a> / 
            <span style="color: #ECC880;"><?= e($product['name']) ?></span>
        </nav>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 3.5rem; align-items: start;">
            <!-- Left: Gallery Media -->
            <div style="background: var(--tt-bg-glass-card); border: 1px solid var(--tt-border); border-radius: 24px; padding: 1.5rem; backdrop-filter: blur(16px); box-shadow: var(--tt-shadow-card);">
                <div style="aspect-ratio: 3/4; border-radius: 18px; overflow: hidden; position: relative;">
                    <img src="<?= $img ?>" alt="<?= e($product['name']) ?>" style="width: 100%; height: 100%; object-fit: cover;">
                </div>
            </div>

            <!-- Right: Product Information & Purchase Panel -->
            <div style="display: flex; flex-direction: column; gap: 1.5rem;">
                <div>
                    <span style="font-size: 0.75rem; letter-spacing: 0.15em; text-transform: uppercase; color: #ECC880; font-weight: 700;">Haute Couture Edition</span>
                    <h1 style="font-family: var(--tt-font-heading); font-size: clamp(2rem, 3.5vw, 2.75rem); color: #FAF5EE; margin: 0.35rem 0 0.75rem; font-weight: 500;">
                        <?= e($product['name']) ?>
                    </h1>
                    <div style="display: flex; align-items: baseline; gap: 1rem; margin-bottom: 1rem;">
                        <span style="font-size: 1.85rem; font-weight: 700; color: #ECC880;">₹<?= number_format($price > 0 ? $price : 950) ?></span>
                        <span style="font-size: 1.15rem; color: #9E8C7A; text-decoration: line-through;">₹<?= number_format($mrp) ?></span>
                        <span style="background: rgba(229, 184, 105, 0.2); color: #ECC880; padding: 2px 10px; border-radius: 20px; font-size: 0.8rem; font-weight: 700;">30% OFF</span>
                    </div>
                </div>

                <!-- Description -->
                <div style="color: #D4C7B8; font-size: 0.95rem; line-height: 1.8; border-top: 1px solid rgba(229, 184, 105, 0.15); border-bottom: 1px solid rgba(229, 184, 105, 0.15); padding: 1.25rem 0;">
                    <?= !empty($product['description']) ? $product['description'] : 'Handcrafted by generational artisans with heritage handloom fabrics and delicate royal embellishments.' ?>
                </div>

                <!-- Size Selector -->
                <div>
                    <div style="font-size: 0.88rem; font-weight: 600; color: #FAF5EE; margin-bottom: 0.75rem;">Select Size:</div>
                    <div style="display: flex; gap: 0.75rem;">
                        <button type="button" style="padding: 0.5rem 1.25rem; border-radius: var(--tt-radius-full); border: 1.5px solid #C5A059; background: #C5A059; color: #140727; font-weight: 700; cursor: pointer;">S</button>
                        <button type="button" style="padding: 0.5rem 1.25rem; border-radius: var(--tt-radius-full); border: 1.5px solid rgba(229, 184, 105, 0.3); background: transparent; color: #FAF5EE; font-weight: 600; cursor: pointer;">M</button>
                        <button type="button" style="padding: 0.5rem 1.25rem; border-radius: var(--tt-radius-full); border: 1.5px solid rgba(229, 184, 105, 0.3); background: transparent; color: #FAF5EE; font-weight: 600; cursor: pointer;">L</button>
                        <button type="button" style="padding: 0.5rem 1.25rem; border-radius: var(--tt-radius-full); border: 1.5px solid rgba(229, 184, 105, 0.3); background: transparent; color: #FAF5EE; font-weight: 600; cursor: pointer;">XL</button>
                    </div>
                </div>

                <!-- CTA Buttons -->
                <div style="display: flex; gap: 1rem; margin-top: 1rem;">
                    <button type="button" class="tt-btn tt-btn-gold" style="flex: 1; padding: 0.95rem;" onclick="window.TT_CART ? window.TT_CART.addItem({id:'<?= $product['id'] ?? '' ?>', name:'<?= addslashes($product['name']) ?>', price:<?= $price ?>, image:'<?= $img ?>'}) : alert('✨ Added to Bag: <?= addslashes($product['name']) ?>')">
                        <i class="fas fa-shopping-bag"></i> Add to Bag
                    </button>
                    <a href="<?= base_url('client/checkout.php') ?>" class="tt-btn tt-btn-outline-gold" style="padding: 0.95rem 1.75rem;">
                        Express Checkout
                    </a>
                </div>

                <!-- Trust Guarantees -->
                <div style="margin-top: 1.5rem; display: flex; flex-direction: column; gap: 0.6rem; font-size: 0.85rem; color: #9E8C7A;">
                    <div><i class="fas fa-check-circle" style="color: #ECC880; margin-right: 6px;"></i> Certified Authentic Handloom &amp; Zari Weaves</div>
                    <div><i class="fas fa-truck" style="color: #ECC880; margin-right: 6px;"></i> Complimentary express doorstep delivery across India</div>
                    <div><i class="fas fa-shield-alt" style="color: #ECC880; margin-right: 6px;"></i> 7-Day luxury exchange &amp; return guarantee</div>
                </div>
            </div>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
