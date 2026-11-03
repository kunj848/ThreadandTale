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
            <h1 class="font-heading" style="font-size:3rem; margin-bottom:1rem; color:var(--text-primary);">Masterpiece Not Found</h1>
            <p style="color:var(--text-secondary); margin-bottom:2.5rem;">The luxury piece you are looking for is no longer available in our vault or the URL is incorrect.</p>
            <a href="' . base_url('client/products.php') . '" class="btn-primary-gold">Explore Collections</a>
          </main>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

$pageTitle = e($product['name']) . " — Thread & Tale Haute Couture";
$activeNav = 'collections';
require_once __DIR__ . '/includes/header.php';

// Prepare gallery
$clientGallery = [];
if (!empty($product['gallery_images'])) {
    $clientGallery = is_array($product['gallery_images']) ? $product['gallery_images'] : json_decode($product['gallery_images'], true);
}
if (empty($clientGallery) && !empty($product['image_url'])) {
    $clientGallery = [['secure_url' => $product['image_url'], 'is_primary' => true]];
}
if (!is_array($clientGallery)) $clientGallery = [];

// Prepare sizes (Default S, M, L, XL, XXL if empty)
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
if (empty($availableSizes) || !is_array($availableSizes)) {
    $availableSizes = ['S', 'M', 'L', 'XL', 'XXL'];
}
?>

<style>
/* ==============================================================================
   Haute Couture Luxury Product Details Page (Matching Reference Architecture)
   ============================================================================== */
.pdetail-wrapper {
    padding-top: 2rem;
    padding-bottom: 5rem;
}

/* Elegant Breadcrumb */
.pdetail-breadcrumb {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    font-size: 0.88rem;
    color: var(--text-secondary);
    margin-bottom: 2rem;
}
.pdetail-breadcrumb a {
    color: var(--text-secondary);
    text-decoration: none;
    transition: color 0.2s;
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
}
.pdetail-breadcrumb a:hover {
    color: var(--gold-primary);
}
.pdetail-breadcrumb .sep {
    font-size: 0.75rem;
    opacity: 0.5;
}
.pdetail-breadcrumb .current {
    color: var(--text-primary);
    font-weight: 600;
}

/* 2-Column Luxury Layout */
.pdetail-grid {
    display: grid;
    grid-template-columns: 1.15fr 1fr;
    gap: 3.5rem;
    align-items: start;
    margin-bottom: 4.5rem;
}

/* Left: Multi-Image Gallery with Vertical Thumbnails */
.pdetail-gallery-row {
    display: flex;
    gap: 1.25rem;
    align-items: flex-start;
}

.pdetail-thumbs-col {
    display: flex;
    flex-direction: column;
    gap: 0.85rem;
    width: 90px;
    flex-shrink: 0;
}

.pdetail-thumb-card {
    width: 85px;
    height: 100px;
    border-radius: 16px;
    overflow: hidden;
    border: 2px solid var(--border-color);
    background: var(--bg-card);
    cursor: pointer;
    transition: all 0.25s ease;
    position: relative;
}
.pdetail-thumb-card:hover,
.pdetail-thumb-card.active {
    border-color: var(--gold-primary);
    box-shadow: 0 4px 14px rgba(197, 155, 39, 0.25);
    transform: translateY(-2px);
}
.pdetail-thumb-card img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

/* 360 / Video Badge Thumbnail simulation */
.pdetail-thumb-badge {
    position: absolute;
    inset: 0;
    background: rgba(0,0,0,0.45);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    font-size: 0.72rem;
    font-weight: 700;
}
.pdetail-thumb-badge i {
    font-size: 1.2rem;
    margin-bottom: 0.2rem;
}

/* Main Display Frame */
.pdetail-main-frame {
    flex-grow: 1;
    position: relative;
    border-radius: 28px;
    overflow: hidden;
    background: var(--bg-card);
    border: 1px solid var(--border-color);
    box-shadow: 0 16px 40px rgba(0, 0, 0, 0.08);
}
.pdetail-main-img {
    width: 100%;
    height: 620px;
    object-fit: cover;
    display: block;
    transition: transform 0.3s ease;
}

/* Floating Overlay Action Pills */
.pdetail-zoom-btn, .pdetail-wish-btn {
    position: absolute;
    top: 1.25rem;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(0,0,0,0.06);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #1a1510;
    cursor: pointer;
    box-shadow: 0 6px 18px rgba(0,0,0,0.1);
    transition: all 0.2s;
    z-index: 5;
}
.pdetail-zoom-btn { right: 1.25rem; }
.pdetail-wish-btn { right: 1.25rem; }
.pdetail-zoom-btn:hover, .pdetail-wish-btn:hover {
    transform: scale(1.08);
    background: #FFFFFF;
    color: var(--gold-primary);
}

.pdetail-nav-arrow {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.85);
    backdrop-filter: blur(6px);
    border: none;
    color: #1a1510;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(0,0,0,0.12);
    transition: all 0.2s;
    z-index: 4;
}
.pdetail-nav-arrow.prev { left: 1rem; }
.pdetail-nav-arrow.next { right: 1rem; }
.pdetail-nav-arrow:hover {
    background: var(--gold-primary);
    color: #FFFFFF;
}

.pdetail-expand-icon {
    position: absolute;
    bottom: 1.25rem;
    right: 1.25rem;
    width: 40px;
    height: 40px;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.85);
    backdrop-filter: blur(6px);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #1a1510;
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(0,0,0,0.12);
    z-index: 4;
    transition: transform 0.2s;
}
.pdetail-expand-icon:hover {
    transform: scale(1.1);
    color: var(--gold-primary);
}

/* Right: Product Purchase Panel */
.pdetail-info-col {
    padding: 0.5rem 0.5rem 0;
}

/* Category & SKU Pill Row */
.pdetail-badge-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 1rem;
}
.pdetail-category-badge {
    background: linear-gradient(135deg, #A47718 0%, #C59B27 100%);
    color: #FFFFFF;
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    padding: 0.4rem 1.1rem;
    border-radius: 50px;
    display: inline-block;
}
.pdetail-sku-text {
    font-size: 0.82rem;
    font-weight: 600;
    color: var(--text-secondary);
    letter-spacing: 0.05em;
}

/* Product Title */
.pdetail-title {
    font-family: var(--font-heading, "Playfair Display", serif);
    font-size: 2.8rem;
    font-weight: 700;
    color: var(--text-primary);
    line-height: 1.15;
    margin-bottom: 0.85rem;
}

/* Rating & Verified Atelier Reviews */
.pdetail-rating-row {
    display: flex;
    align-items: center;
    gap: 0.6rem;
    margin-bottom: 1.5rem;
}
.pdetail-stars {
    color: #F59E0B;
    font-size: 0.95rem;
    display: flex;
    gap: 2px;
}
.pdetail-review-count {
    font-size: 0.85rem;
    color: var(--text-secondary);
    font-weight: 500;
}

/* Price & In Stock Row */
.pdetail-price-row {
    display: flex;
    align-items: center;
    gap: 1.25rem;
    margin-bottom: 1.5rem;
}
.pdetail-price {
    font-size: 2.6rem;
    font-weight: 800;
    color: var(--text-primary);
    letter-spacing: -0.02em;
}
.pdetail-original-price {
    font-size: 1.4rem;
    color: var(--text-secondary);
    text-decoration: line-through;
    opacity: 0.6;
}
.pdetail-instock-pill {
    background: rgba(16, 185, 129, 0.12);
    color: #059669;
    border: 1px solid rgba(16, 185, 129, 0.25);
    font-size: 0.8rem;
    font-weight: 700;
    padding: 0.35rem 0.9rem;
    border-radius: 50px;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
}
.pdetail-instock-pill::before {
    content: '';
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: #059669;
}

/* Description Text */
.pdetail-desc {
    font-size: 0.95rem;
    line-height: 1.7;
    color: var(--text-secondary);
    margin-bottom: 2.25rem;
}

/* Size Selection Box Matching Mockup */
.pdetail-size-section {
    margin-bottom: 2rem;
}
.pdetail-size-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 0.85rem;
}
.pdetail-size-label {
    font-size: 0.95rem;
    font-weight: 700;
    color: var(--text-primary);
}
.pdetail-size-guide-link {
    font-size: 0.85rem;
    font-weight: 600;
    color: var(--gold-primary);
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
}
.pdetail-size-guide-link:hover {
    text-decoration: underline;
}

/* Sizes Pills Grid */
.pdetail-size-pills {
    display: flex;
    gap: 0.75rem;
    flex-wrap: wrap;
}
.pdetail-size-btn {
    min-width: 58px;
    height: 48px;
    padding: 0 14px;
    border-radius: 14px;
    border: 1.5px solid var(--border-color);
    background: var(--bg-card);
    color: var(--text-primary);
    font-size: 0.95rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.2s ease;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 6px rgba(0,0,0,0.03);
}
.pdetail-size-btn:hover {
    border-color: var(--gold-primary);
    color: var(--gold-primary);
    transform: translateY(-2px);
}
/* Selected Golden Pill */
.pdetail-size-btn.active {
    background: linear-gradient(135deg, #B68620 0%, #C59B27 100%) !important;
    color: #FFFFFF !important;
    border-color: #B68620 !important;
    box-shadow: 0 6px 18px rgba(197, 155, 39, 0.4) !important;
    transform: translateY(-2px);
}

/* Quantity Selector Row */
.pdetail-qty-section {
    display: flex;
    align-items: center;
    gap: 1.5rem;
    margin-bottom: 2.25rem;
}
.pdetail-qty-label {
    font-size: 0.95rem;
    font-weight: 700;
    color: var(--text-primary);
    min-width: 65px;
}
.pdetail-qty-picker {
    display: inline-flex;
    align-items: center;
    border: 1.5px solid var(--border-color);
    border-radius: 14px;
    background: var(--bg-card);
    overflow: hidden;
}
.pdetail-qty-btn {
    width: 44px;
    height: 44px;
    border: none;
    background: transparent;
    color: var(--text-primary);
    font-size: 1.1rem;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
}
.pdetail-qty-btn:hover {
    background: var(--bg-soft);
    color: var(--gold-primary);
}
.pdetail-qty-input {
    width: 48px;
    height: 44px;
    border: none;
    text-align: center;
    font-size: 1rem;
    font-weight: 700;
    color: var(--text-primary);
    background: transparent;
}

/* CTAs: Add to Bag (Golden Gradient) & Buy Now (White/Border Luxury) */
.pdetail-cta-row {
    display: flex;
    gap: 1rem;
    margin-bottom: 2.5rem;
}
.btn-gold-add-bag {
    flex: 1.2;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.65rem;
    padding: 1.1rem 1.5rem;
    background: linear-gradient(135deg, #B68620 0%, #C59B27 50%, #D4AC38 100%);
    color: #FFFFFF !important;
    border: none;
    border-radius: 16px;
    font-size: 1.05rem;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 8px 24px rgba(197, 155, 39, 0.35);
    transition: all 0.25s ease;
    text-decoration: none;
}
.btn-gold-add-bag:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(197, 155, 39, 0.5);
    background: linear-gradient(135deg, #9E7418 0%, #B68620 100%);
}

.btn-buy-now-outline {
    flex: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.65rem;
    padding: 1.1rem 1.5rem;
    background: var(--bg-card);
    color: var(--text-primary) !important;
    border: 1.5px solid var(--border-color);
    border-radius: 16px;
    font-size: 1.05rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.25s ease;
    text-decoration: none;
}
.btn-buy-now-outline:hover {
    border-color: var(--gold-primary);
    color: var(--gold-primary) !important;
    background: var(--bg-soft);
    transform: translateY(-2px);
}

/* 3 Atelier Guarantees Horizontal Cards */
.pdetail-guarantees-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1rem;
    margin-top: 1.5rem;
    padding-top: 1.5rem;
    border-top: 1px solid var(--border-color);
}
.pdetail-guarantee-card {
    background: var(--bg-card);
    border: 1px solid var(--border-color);
    border-radius: 16px;
    padding: 1.25rem 0.85rem;
    text-align: center;
    transition: transform 0.2s ease;
}
.pdetail-guarantee-card:hover {
    transform: translateY(-2px);
    border-color: var(--gold-primary);
}
.pdetail-guarantee-card i {
    font-size: 1.35rem;
    color: var(--gold-primary);
    margin-bottom: 0.65rem;
    display: inline-block;
}
.pdetail-guarantee-title {
    font-size: 0.8rem;
    font-weight: 600;
    color: var(--text-secondary);
    line-height: 1.4;
}

@media (max-width: 1024px) {
    .pdetail-grid {
        grid-template-columns: 1fr;
        gap: 2.5rem;
    }
    .pdetail-main-img {
        height: 480px;
    }
}

@media (max-width: 640px) {
    .pdetail-gallery-row {
        flex-direction: column-reverse;
    }
    .pdetail-thumbs-col {
        flex-direction: row;
        width: 100%;
        overflow-x: auto;
    }
    .pdetail-main-img {
        height: 380px;
    }
    .pdetail-cta-row {
        flex-direction: column;
    }
    .pdetail-guarantees-grid {
        grid-template-columns: 1fr;
    }
}
</style>

<main class="container pdetail-wrapper">
    <!-- Breadcrumb Matching Mockup -->
    <div class="pdetail-breadcrumb">
        <a href="<?= base_url('client/index.php') ?>"><i class="fas fa-home"></i> Home</a>
        <span class="sep">&rsaquo;</span>
        <a href="<?= base_url('client/products.php') ?>">Shop</a>
        <span class="sep">&rsaquo;</span>
        <?php if (!empty($product['category_name'])): ?>
            <a href="<?= base_url('client/category.php?slug=' . urlencode($product['category_slug'] ?? 'women')) ?>"><?= e($product['category_name']) ?></a>
            <span class="sep">&rsaquo;</span>
        <?php endif; ?>
        <span class="current"><?= e($product['name']) ?></span>
    </div>

    <!-- 2-Column Haute Couture Layout -->
    <div class="pdetail-grid">
        <!-- Left: Image Gallery Showcase with Thumbnails -->
        <div class="pdetail-gallery-row">
            <!-- Vertical Thumbnails Column -->
            <div class="pdetail-thumbs-col" id="thumbGalleryCol">
                <?php foreach ($clientGallery as $idx => $img): ?>
                    <?php 
                        $gUrl = is_array($img) ? ($img['secure_url'] ?? '') : $img; 
                        if (empty($gUrl)) continue;
                    ?>
                    <div class="pdetail-thumb-card <?= $idx === 0 ? 'active' : '' ?>" onclick="switchProductMainImage('<?= asset($gUrl) ?>', this)">
                        <img src="<?= asset($gUrl) ?>" alt="Product View <?= $idx + 1 ?>">
                    </div>
                <?php endforeach; ?>

                <!-- Video / 360 Feature Thumbnail simulation -->
                <?php if (count($clientGallery) > 0): ?>
                    <div class="pdetail-thumb-card" onclick="switchProductMainImage('<?= asset($clientGallery[0]['secure_url'] ?? $product['image_url']) ?>', this)">
                        <img src="<?= asset($clientGallery[0]['secure_url'] ?? $product['image_url']) ?>" alt="360 view">
                        <div class="pdetail-thumb-badge">
                            <i class="fas fa-play-circle"></i>
                            <span>360°</span>
                        </div>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Main Big Showcase Card with Overlays -->
            <div class="pdetail-main-frame">
                <img src="<?= asset($product['image_url']) ?>" alt="<?= e($product['name']) ?>" id="mainProductImage" class="pdetail-main-img">
                
                <!-- Zoom button -->
                <button type="button" class="pdetail-zoom-btn" title="Zoom In" onclick="openImageLightbox()">
                    <i class="fas fa-search-plus"></i>
                </button>

                <!-- Prev & Next Arrows -->
                <button type="button" class="pdetail-nav-arrow prev" onclick="cycleGallery(-1)">
                    <i class="fas fa-chevron-left"></i>
                </button>
                <button type="button" class="pdetail-nav-arrow next" onclick="cycleGallery(1)">
                    <i class="fas fa-chevron-right"></i>
                </button>

                <!-- Expand icon -->
                <div class="pdetail-expand-icon" title="Full Screen" onclick="openImageLightbox()">
                    <i class="fas fa-expand"></i>
                </div>
            </div>
        </div>

        <!-- Right: Purchasing & Information Section -->
        <div class="pdetail-info-col">
            <!-- Category & SKU Top Row -->
            <div class="pdetail-badge-row">
                <span class="pdetail-category-badge">
                    <?= e($product['category_name'] ?? 'Haute Couture') ?>
                </span>
                <span class="pdetail-sku-text">
                    SKU: <?= e($product['sku']) ?>
                </span>
            </div>

            <!-- Title & Wishlist -->
            <h1 class="pdetail-title">
                <?= e($product['name']) ?>
            </h1>

            <!-- Star Rating & Atelier Reviews -->
            <div class="pdetail-rating-row">
                <div class="pdetail-stars">
                    <?php for($i = 0; $i < 5; $i++): ?>
                        <i class="fas fa-star"></i>
                    <?php endfor; ?>
                </div>
                <span class="pdetail-review-count">
                    (<?= (int)($product['review_count'] ?? 0) ?> Verified Atelier Reviews)
                </span>
            </div>

            <!-- Price & In Stock Pill -->
            <div class="pdetail-price-row">
                <span class="pdetail-price">
                    <?= format_price($product['price']) ?>
                </span>
                <?php if (!empty($product['sale_price']) && $product['sale_price'] > $product['price']): ?>
                    <span class="pdetail-original-price">
                        <?= format_price($product['sale_price']) ?>
                    </span>
                <?php endif; ?>
                <span class="pdetail-instock-pill">
                    <?= $product['stock_quantity'] > 0 ? 'In Stock' : 'Pre-Order' ?>
                </span>
            </div>

            <!-- Short Description -->
            <p class="pdetail-desc">
                <?= nl2br(e($product['short_description'] ?? $product['description'] ?? 'Indulge in effortless sophistication with this bespoke ensemble. Cut from superior hand-picked textiles, this piece balances modern comfort with classical grandeur.')) ?>
            </p>

            <!-- Size Selection Matching Mockup -->
            <div class="pdetail-size-section">
                <div class="pdetail-size-header">
                    <span class="pdetail-size-label">Size</span>
                    <a href="javascript:void(0)" onclick="alert('Thread & Tale Size Guide:\nS: Chest 36-38 in\nM: Chest 38-40 in\nL: Chest 40-42 in\nXL: Chest 42-44 in\nXXL: Chest 44-46 in')" class="pdetail-size-guide-link">
                        <i class="fas fa-ruler-combined"></i> Size Guide
                    </a>
                </div>
                <div class="pdetail-size-pills" id="detailSizePills">
                    <?php foreach ($availableSizes as $idx => $s): ?>
                        <button type="button" class="pdetail-size-btn <?= $idx === 1 ? 'active' : ($idx === 0 && count($availableSizes) === 1 ? 'active' : '') ?>" data-size="<?= htmlspecialchars($s) ?>" onclick="selectProductDetailSize(this)">
                            <?= htmlspecialchars($s) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Quantity Selector -->
            <div class="pdetail-qty-section">
                <span class="pdetail-qty-label">Quantity</span>
                <div class="pdetail-qty-picker">
                    <button type="button" class="pdetail-qty-btn" onclick="updateQty(-1)">&minus;</button>
                    <input type="text" id="productQuantityInput" value="1" readonly class="pdetail-qty-input">
                    <button type="button" class="pdetail-qty-btn" onclick="updateQty(1)">&plus;</button>
                </div>
            </div>

            <!-- Action CTAs: Add to Bag & Buy Now -->
            <div class="pdetail-cta-row">
                <button type="button" class="btn-gold-add-bag btn-add-bag" data-id="<?= $product['id'] ?? 1 ?>">
                    <i class="fas fa-shopping-bag"></i> Add to Bag
                </button>
                <a href="<?= base_url('client/cart.php') ?>" class="btn-buy-now-outline">
                    <i class="fas fa-bolt"></i> Buy Now
                </a>
            </div>

            <!-- 3 Atelier Guarantees Cards matching Mockup -->
            <div class="pdetail-guarantees-grid">
                <div class="pdetail-guarantee-card">
                    <i class="fas fa-truck"></i>
                    <div class="pdetail-guarantee-title">Complimentary<br>White-Glove Shipping</div>
                </div>
                <div class="pdetail-guarantee-card">
                    <i class="fas fa-shield-alt"></i>
                    <div class="pdetail-guarantee-title">100% Certified<br>Authentic Fabrics</div>
                </div>
                <div class="pdetail-guarantee-card">
                    <i class="fas fa-sync-alt"></i>
                    <div class="pdetail-guarantee-title">7-Day Bespoke<br>Returns &amp; Exchanges</div>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
// Thumbnail image switcher
function switchProductMainImage(imgUrl, cardEl) {
    document.getElementById('mainProductImage').src = imgUrl;
    document.querySelectorAll('.pdetail-thumb-card').forEach(c => c.classList.remove('active'));
    if (cardEl) cardEl.classList.add('active');
}

// Size Pill Selector
function selectProductDetailSize(btn) {
    document.querySelectorAll('#detailSizePills .pdetail-size-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
}

// Quantity selector
function updateQty(change) {
    const input = document.getElementById('productQuantityInput');
    let val = parseInt(input.value) || 1;
    val += change;
    if (val < 1) val = 1;
    if (val > 10) val = 10;
    input.value = val;
}

// Gallery Carousel cycle
let currentGalleryIdx = 0;
const galleryCards = document.querySelectorAll('.pdetail-thumb-card');
function cycleGallery(direction) {
    if (galleryCards.length <= 1) return;
    currentGalleryIdx += direction;
    if (currentGalleryIdx < 0) currentGalleryIdx = galleryCards.length - 1;
    if (currentGalleryIdx >= galleryCards.length) currentGalleryIdx = 0;
    galleryCards[currentGalleryIdx].click();
}

function openImageLightbox() {
    const src = document.getElementById('mainProductImage').src;
    window.open(src, '_blank');
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
