<?php
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/services/ProductService.php';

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
    echo '<main class="container" style="text-align:center; padding: 7rem 1rem;">
            <h1 class="font-heading" style="font-size:3rem; margin-bottom:1rem;">Masterpiece Not Found</h1>
            <p style="color:var(--text-secondary); margin-bottom:2.5rem;">The luxury piece you are looking for is no longer available in our vault or the URL is incorrect.</p>
            <a href="' . base_url('client/products.php') . '" class="btn btn-gold">Explore Collections</a>
          </main>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = e($product['name']) . " — Thread & Tale Haute Couture";
$activeNav = 'shop';
require_once __DIR__ . '/includes/header.php';

// Related Products
$relatedData = ProductService::getProducts(['status' => 'active'], 1, 4);
$relatedProducts = array_filter($relatedData['products'], fn($p) => ($p['slug'] ?? '') !== $product['slug']);
?>

<main class="container" style="padding-top: 3rem; padding-bottom: 6rem;">
    <!-- Breadcrumb -->
    <div style="font-size: 0.85rem; color: var(--text-muted); margin-bottom: 2.5rem;">
        <a href="<?= base_url('client/index.php') ?>">Home</a> / 
        <a href="<?= base_url('client/products.php') ?>">Shop</a> / 
        <?php if (!empty($product['category_name'])): ?>
            <a href="<?= base_url('client/category.php?slug=' . urlencode($product['category_slug'] ?? 'women')) ?>"><?= e($product['category_name']) ?></a> / 
        <?php endif; ?>
        <span style="color: var(--text-primary); font-weight: 600;"><?= e($product['name']) ?></span>
    </div>

    <!-- Product Detail Liquid Glass Layout -->
    <div style="display: grid; grid-template-columns: 1.15fr 1fr; gap: 4.5rem; margin-bottom: 6rem; align-items: start;">
        <!-- Left: Image Gallery Showcase -->
        <div>
            <div style="position: relative; border-radius: 24px; overflow: hidden; background: var(--bg-surface); border: 1px solid var(--card-border); box-shadow: var(--card-shadow-hover);">
                <img src="<?= asset($product['image_url']) ?>" alt="<?= e($product['name']) ?>" id="mainProductImage" style="width: 100%; max-height: 650px; object-fit: cover;">
                <?php if ($product['stock_quantity'] <= $product['low_stock_threshold'] && $product['stock_quantity'] > 0): ?>
                    <span style="position: absolute; top: 1.5rem; left: 1.5rem; background: rgba(254, 243, 199, 0.95); backdrop-filter: blur(8px); color: #92400E; font-weight: 700; font-size: 0.75rem; padding: 0.45rem 1rem; border-radius: 50px; border: 1px solid #FCD34D;">
                        Only <?= (int)$product['stock_quantity'] ?> left in vault
                    </span>
                <?php endif; ?>
            </div>

            <!-- Thumbnail Carousel if gallery available -->
            <?php
                $clientGallery = [];
                if (!empty($product['gallery_images'])) {
                    $clientGallery = is_array($product['gallery_images']) ? $product['gallery_images'] : json_decode($product['gallery_images'], true);
                }
                // If main image exists and not in gallery, ensure it's first
                if (empty($clientGallery) && !empty($product['image_url'])) {
                    $clientGallery = [['secure_url' => $product['image_url'], 'is_primary' => true]];
                }
            ?>
            <?php if (!empty($clientGallery) && is_array($clientGallery) && count($clientGallery) > 1): ?>
                <div style="display: flex; gap: 1rem; margin-top: 1.25rem; flex-wrap: wrap;">
                    <?php foreach ($clientGallery as $img): ?>
                        <?php $gUrl = is_array($img) ? ($img['secure_url'] ?? '') : $img; ?>
                        <?php if ($gUrl): ?>
                            <img src="<?= asset($gUrl) ?>" alt="Gallery View" onclick="document.getElementById('mainProductImage').src = this.src" style="width: 80px; height: 80px; border-radius: 12px; object-fit: cover; cursor: pointer; border: 1.5px solid var(--card-border); transition: border-color 0.2s ease;">
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>

        <!-- Right: Information & Purchasing Form -->
        <div style="background: var(--glass-bg); backdrop-filter: var(--glass-blur); border: 1px solid var(--glass-border); padding: 3rem; border-radius: 28px; box-shadow: var(--glass-shadow);">
            <div style="font-size: 0.8rem; font-weight: 700; letter-spacing: 0.15em; color: var(--champagne-gold); text-transform: uppercase; margin-bottom: 0.75rem;">
                <?= e($product['category_name'] ?? 'Haute Couture') ?> &bull; SKU: <?= e($product['sku']) ?>
            </div>

            <h1 class="font-heading" style="font-size: 2.6rem; line-height: 1.15; margin-bottom: 1rem;">
                <?= e($product['name']) ?>
            </h1>

            <div style="display: flex; align-items: center; gap: 0.75rem; margin-bottom: 1.75rem;">
                <div style="color: var(--champagne-gold); font-size: 0.95rem;">
                    <?php for($i = 0; $i < 5; $i++): ?>
                        <i class="fas fa-star"></i>
                    <?php endfor; ?>
                </div>
                <span style="font-size: 0.85rem; color: var(--text-secondary);">(<?= (int)$product['review_count'] ?> Verified Atelier Reviews)</span>
            </div>

            <div style="display: flex; align-items: baseline; gap: 1.25rem; margin-bottom: 2rem;">
                <span class="product-price" style="font-size: 2.2rem; color: var(--text-primary); font-weight: 700;">
                    <?= format_price($product['price']) ?>
                </span>
                <?php if (!empty($product['sale_price']) && $product['sale_price'] > $product['price']): ?>
                    <span class="product-original-price" style="font-size: 1.35rem; color: var(--text-muted); text-decoration: line-through;">
                        <?= format_price($product['sale_price']) ?>
                    </span>
                    <span style="background: rgba(16, 185, 129, 0.15); color: #10B981; font-weight: 700; font-size: 0.8rem; padding: 0.25rem 0.65rem; border-radius: 6px;">
                        Save <?= format_price($product['sale_price'] - $product['price']) ?>
                    </span>
                <?php endif; ?>
            </div>

            <p style="color: var(--text-secondary); line-height: 1.8; margin-bottom: 2.5rem; font-size: 0.95rem;">
                <?= nl2br(e($product['description'] ?? $product['short_description'] ?? 'Artisan handcrafted ensemble with supreme precision.')) ?>
            </p>

            <!-- Size Selection -->
            <?php
                $availableSizes = [];
                if (!empty($product['sizes'])) {
                    $availableSizes = is_array($product['sizes']) ? $product['sizes'] : json_decode($product['sizes'], true);
                }
                if (empty($availableSizes) && !empty($product['variants'])) {
                    $vars = is_array($product['variants']) ? $product['variants'] : json_decode($product['variants'], true);
                    if (is_array($vars)) {
                        foreach ($vars as $v) {
                            if (!empty($v['size'])) $availableSizes[] = $v['size'];
                        }
                    }
                }
            ?>
            <?php if (!empty($availableSizes) && is_array($availableSizes)): ?>
            <div style="margin-bottom: 2rem;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                    <span style="font-weight: 600; font-size: 0.9rem;">Select Size</span>
                    <a href="#" style="font-size: 0.8rem; color: var(--champagne-gold); text-decoration: underline;">Size Guide</a>
                </div>
                <div style="display: flex; gap: 0.75rem; flex-wrap: wrap;" id="sizePillGroup">
                    <?php foreach ($availableSizes as $idx => $size): ?>
                        <button type="button" class="btn-size <?= $idx === 0 ? 'active' : '' ?>" data-size="<?= htmlspecialchars($size) ?>" onclick="selectSize(this)" style="min-width: 44px; height: 44px; padding: 0 12px; border-radius: 12px; border: 1.5px solid <?= $idx === 0 ? 'var(--champagne-gold)' : 'var(--card-border)' ?>; background: <?= $idx === 0 ? 'var(--champagne-gold)' : 'var(--bg-surface)' ?>; color: <?= $idx === 0 ? '#120C08' : 'var(--text-primary)' ?>; font-weight: 700; cursor: pointer; transition: all 0.2s ease;">
                            <?= htmlspecialchars($size) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
            <script>
            function selectSize(btn) {
                document.querySelectorAll('#sizePillGroup .btn-size').forEach(b => {
                    b.classList.remove('active');
                    b.style.borderColor = 'var(--card-border)';
                    b.style.background = 'var(--bg-surface)';
                    b.style.color = 'var(--text-primary)';
                });
                btn.classList.add('active');
                btn.style.borderColor = 'var(--champagne-gold)';
                btn.style.background = 'var(--champagne-gold)';
                btn.style.color = '#120C08';
            }
            </script>
            <?php endif; ?>

            <!-- Action CTAs -->
            <div style="display: flex; gap: 1rem; margin-bottom: 2rem;">
                <button class="btn btn-gold btn-add-bag" data-id="<?= $product['id'] ?? 1 ?>" style="flex-grow: 1; padding: 1rem; font-size: 1rem;">
                    <i class="fas fa-shopping-bag"></i> Add to Bag
                </button>
                <a href="<?= base_url('client/cart.php') ?>" class="btn btn-dark" style="flex-grow: 1; padding: 1rem; font-size: 1rem;">
                    Buy Now
                </a>
            </div>

            <!-- Atelier Guarantees -->
            <div style="border-top: 1px solid var(--card-border); padding-top: 1.5rem; display: flex; flex-direction: column; gap: 0.85rem; font-size: 0.85rem; color: var(--text-secondary);">
                <div><i class="fas fa-check-circle" style="color:var(--champagne-gold); margin-right: 0.5rem;"></i> Complimentary White-Glove Shipping & Luxury Packaging</div>
                <div><i class="fas fa-check-circle" style="color:var(--champagne-gold); margin-right: 0.5rem;"></i> 100% Certified Authentic Fabrics & Generational Weaving</div>
                <div><i class="fas fa-check-circle" style="color:var(--champagne-gold); margin-right: 0.5rem;"></i> 7-Day Bespoke Returns & Size Exchanges</div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
