<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/services/ProductService.php';

$slug = $_GET['slug'] ?? '';
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$product = null;
if (!empty($slug)) {
    $product = ProductService::getProductBySlug($slug);
} elseif ($id > 0) {
    $product = ProductService::getProductById($id);
}

if (!$product) {
    http_response_code(404);
    $pageTitle = "Product Not Found — Thread & Tale";
    require_once __DIR__ . '/includes/header.php';
    echo '<main class="container" style="text-align:center; padding: 6rem 1rem;">
            <h1 class="font-heading" style="font-size:3rem; margin-bottom:1rem;">Product Not Found</h1>
            <p style="color:#6B5E52; margin-bottom:2rem;">The luxury piece you are looking for is no longer available or the URL is incorrect.</p>
            <a href="' . base_url('client/products.php') . '" class="btn btn-gold">Explore Collections</a>
          </main>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = e($product['name']) . " — Thread & Tale";
$activeNav = 'shop';
require_once __DIR__ . '/includes/header.php';

// Related Products
$relatedData = ProductService::getProducts(['category_id' => $product['category_id'], 'status' => 'active'], 1, 4);
$relatedProducts = array_filter($relatedData['products'], fn($p) => $p['id'] !== $product['id']);
?>

<main class="container" style="padding-top: 2rem; padding-bottom: 5rem;">
    <!-- Breadcrumb -->
    <div style="font-size: 0.85rem; color: #8C8074; margin-bottom: 2rem;">
        <a href="<?= base_url('client/index.php') ?>">Home</a> / 
        <a href="<?= base_url('client/products.php') ?>">Shop</a> / 
        <?php if (!empty($product['category_name'])): ?>
            <a href="<?= base_url('client/category.php?slug=' . urlencode($product['category_slug'])) ?>"><?= e($product['category_name']) ?></a> / 
        <?php endif; ?>
        <span style="color: #1C140E; font-weight: 500;"><?= e($product['name']) ?></span>
    </div>

    <!-- Product Detail Layout -->
    <div style="display: grid; grid-template-columns: 1.1fr 1fr; gap: 4rem; margin-bottom: 5rem;">
        <!-- Left: Image Gallery Showcase -->
        <div>
            <div style="position: relative; border-radius: 20px; overflow: hidden; background: #F4EFE6; border: 1px solid var(--cream-border); box-shadow: var(--shadow-soft);">
                <img src="<?= asset($product['image_url']) ?>" alt="<?= e($product['name']) ?>" id="mainProductImage" style="width: 100%; max-height: 600px; object-fit: cover;">
                <?php if ($product['stock_quantity'] <= $product['low_stock_threshold'] && $product['stock_quantity'] > 0): ?>
                    <span style="position: absolute; top: 1.5rem; left: 1.5rem; background: #FEF3C7; color: #92400E; font-weight: 700; font-size: 0.75rem; padding: 0.35rem 0.85rem; border-radius: 50px; border: 1px solid #FCD34D;">
                        Only <?= (int)$product['stock_quantity'] ?> left in stock
                    </span>
                <?php endif; ?>
            </div>
        </div>

        <!-- Right: Information & Purchasing -->
        <div style="display: flex; flex-direction: column; justify-content: center;">
            <div style="font-size: 0.8rem; font-weight: 700; letter-spacing: 0.15em; color: var(--gold-dark); text-transform: uppercase; margin-bottom: 0.5rem;">
                <?= e($product['category_name'] ?? 'Haute Couture') ?> &bull; SKU: <?= e($product['sku']) ?>
            </div>

            <h1 class="font-heading" style="font-size: 2.5rem; line-height: 1.2; margin-bottom: 0.75rem;">
                <?= e($product['name']) ?>
            </h1>

            <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 1.5rem;">
                <div style="color: #C5A059; font-size: 0.9rem;">
                    <?php for($i = 0; $i < 5; $i++): ?>
                        <i class="fas fa-star"></i>
                    <?php endfor; ?>
                </div>
                <span style="font-size: 0.875rem; color: #8C8074;">(<?= (int)$product['review_count'] ?> Verified Customer Reviews)</span>
            </div>

            <!-- Price -->
            <div style="display: flex; align-items: baseline; gap: 1rem; margin-bottom: 1.5rem;">
                <span style="font-size: 2rem; font-weight: 700; color: #1C140E;"><?= format_price($product['price']) ?></span>
                <?php if (!empty($product['sale_price']) && $product['sale_price'] > $product['price']): ?>
                    <span style="font-size: 1.25rem; color: #A89B8F; text-decoration: line-through;"><?= format_price($product['sale_price']) ?></span>
                    <span style="background: #DEF7EC; color: #03543F; font-size: 0.8rem; font-weight: 700; padding: 0.2rem 0.6rem; border-radius: 50px;">
                        Save <?= round((($product['sale_price'] - $product['price']) / $product['sale_price']) * 100) ?>%
                    </span>
                <?php endif; ?>
            </div>

            <p style="font-size: 1rem; color: #5C5248; line-height: 1.7; margin-bottom: 2rem;">
                <?= nl2br(e($product['short_description'] ?: $product['description'])) ?>
            </p>

            <!-- Quantity & CTA Buttons -->
            <div style="display: flex; gap: 1rem; align-items: center; margin-bottom: 2rem;">
                <div style="display: flex; align-items: center; border: 1px solid var(--cream-border); border-radius: 50px; background: #FFFFFF; padding: 0.35rem 0.75rem;">
                    <button type="button" onclick="let q=document.getElementById('pQty'); if(q.value>1) q.value--;" style="background:none; border:none; padding:0.4rem 0.6rem; cursor:pointer; font-size:1.1rem; color:#6B5E52;">-</button>
                    <input type="number" id="pQty" value="1" min="1" max="<?= max(1, (int)$product['stock_quantity']) ?>" style="width: 40px; text-align: center; border: none; font-weight: 700; outline: none; background: transparent;">
                    <button type="button" onclick="let q=document.getElementById('pQty'); q.value++;" style="background:none; border:none; padding:0.4rem 0.6rem; cursor:pointer; font-size:1.1rem; color:#6B5E52;">+</button>
                </div>

                <button class="btn btn-gold btn-add-bag" style="flex-grow: 1; padding: 0.85rem 2rem;" data-id="<?= $product['id'] ?>">
                    <i class="fas fa-shopping-bag"></i> Add to Bag
                </button>

                <button class="wishlist-btn" style="position:static; width:48px; height:48px; border:1px solid var(--cream-border);" title="Save to Wishlist">
                    <i class="far fa-heart" style="font-size:1.2rem;"></i>
                </button>
            </div>

            <!-- Value Highlights -->
            <div style="background: #FFFFFF; border: 1px solid var(--cream-border); border-radius: 14px; padding: 1.25rem; display: flex; flex-direction: column; gap: 0.75rem; font-size: 0.85rem; color: #5C5248;">
                <div style="display: flex; align-items: center; gap: 0.65rem;">
                    <i class="fas fa-truck" style="color: var(--gold-primary);"></i>
                    <span>Free express shipping across India on orders above ₹999</span>
                </div>
                <div style="display: flex; align-items: center; gap: 0.65rem;">
                    <i class="fas fa-shield-alt" style="color: var(--gold-primary);"></i>
                    <span>Authenticity Guaranteed — 100% genuine artisan craftsmanship</span>
                </div>
                <div style="display: flex; align-items: center; gap: 0.65rem;">
                    <i class="fas fa-exchange-alt" style="color: var(--gold-primary);"></i>
                    <span>Hassle-free 7-day complimentary return & exchange window</span>
                </div>
            </div>
        </div>
    </div>

    <!-- Details & Specifications Section -->
    <div style="background: #FFFFFF; border-radius: 20px; border: 1px solid var(--cream-border); padding: 3rem; margin-bottom: 5rem;">
        <h3 class="font-heading" style="font-size: 1.75rem; margin-bottom: 1.5rem;">Couture Craftsmanship & Details</h3>
        <div style="font-size: 0.95rem; color: #5C5248; line-height: 1.8;">
            <?= nl2br(e($product['description'])) ?>
        </div>
    </div>

    <!-- Related Products -->
    <?php if (!empty($relatedProducts)): ?>
        <div>
            <div class="section-header" style="text-align: left; margin-bottom: 2rem;">
                <h2 style="font-size: 1.85rem;">You May Also Admire</h2>
                <div class="section-flourish" style="justify-content: flex-start;"><span>✦</span></div>
            </div>

            <div class="products-grid">
                <?php foreach ($relatedProducts as $rel): ?>
                    <div class="product-card">
                        <div class="product-thumb-wrap">
                            <button class="wishlist-btn" title="Add to Wishlist"><i class="far fa-heart"></i></button>
                            <a href="<?= base_url('client/product-details.php?slug=' . urlencode($rel['slug'])) ?>">
                                <img src="<?= asset($rel['image_url']) ?>" alt="<?= e($rel['name']) ?>" class="product-thumb" loading="lazy">
                            </a>
                        </div>
                        <div class="product-info">
                            <a href="<?= base_url('client/product-details.php?slug=' . urlencode($rel['slug'])) ?>">
                                <h3 class="product-title"><?= e($rel['name']) ?></h3>
                            </a>
                            <div class="product-price-row">
                                <span class="product-price"><?= format_price($rel['price']) ?></span>
                            </div>
                            <button class="btn-add-bag" data-id="<?= $rel['id'] ?>">Add to Bag</button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
