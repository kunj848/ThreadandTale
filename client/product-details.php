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

// Prepare sizes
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

// Prepare colors
$availableColors = [];
if (!empty($product['colors'])) {
    $availableColors = is_array($product['colors']) ? $product['colors'] : json_decode($product['colors'], true);
}
if (empty($availableColors) || !is_array($availableColors)) {
    $availableColors = [
        ['name' => 'Royal Navy Blue', 'hex' => '#1E3A8A'],
        ['name' => 'Antique Gold', 'hex' => '#B68620'],
        ['name' => 'Crimson Red', 'hex' => '#991B1B']
    ];
}
?>

<style>
/* ==============================================================================
   Thread & Tale — Haute Couture Ultra-Luxury Product Details Page
   ============================================================================== */
.pdetail-wrapper {
    padding-top: 2.25rem;
    padding-bottom: 6rem;
}

/* Elegant Breadcrumb */
.pdetail-breadcrumb {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    font-size: 0.88rem;
    color: var(--text-secondary, #7A6958);
    margin-bottom: 2.25rem;
}
.pdetail-breadcrumb a {
    color: var(--text-secondary, #7A6958);
    text-decoration: none;
    transition: color 0.2s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
}
.pdetail-breadcrumb a:hover {
    color: var(--gold-primary, #C59B27);
}
.pdetail-breadcrumb .sep {
    font-size: 0.75rem;
    opacity: 0.45;
}
.pdetail-breadcrumb .current {
    color: var(--text-primary, #1A120B);
    font-weight: 600;
}

/* 2-Column Luxury Layout */
.pdetail-grid {
    display: grid;
    grid-template-columns: 1.15fr 1fr;
    gap: 4rem;
    align-items: start;
    margin-bottom: 5rem;
}

/* Left: Multi-Image Showcase with Vertical Thumbnails */
.pdetail-gallery-row {
    display: flex;
    gap: 1.25rem;
    align-items: flex-start;
}

.pdetail-thumbs-col {
    display: flex;
    flex-direction: column;
    gap: 0.85rem;
    width: 88px;
    flex-shrink: 0;
}

.pdetail-thumb-card {
    width: 88px;
    height: 104px;
    border-radius: 16px;
    overflow: hidden;
    border: 2px solid var(--border-color, #E8DFD1);
    background: #FFFFFF;
    cursor: pointer;
    transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    position: relative;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.04);
}
.pdetail-thumb-card:hover,
.pdetail-thumb-card.active {
    border-color: #C59B27;
    box-shadow: 0 4px 16px rgba(197, 155, 39, 0.3);
    transform: translateY(-2px);
}
.pdetail-thumb-card img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.pdetail-thumb-badge {
    position: absolute;
    inset: 0;
    background: rgba(18, 12, 8, 0.55);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    font-size: 0.72rem;
    font-weight: 700;
}
.pdetail-thumb-badge i {
    font-size: 1.25rem;
    margin-bottom: 0.2rem;
}

/* Main Display Frame */
.pdetail-main-frame {
    flex-grow: 1;
    position: relative;
    border-radius: 28px;
    overflow: hidden;
    background: #FFFFFF;
    border: 1px solid var(--border-color, #E8DFD1);
    box-shadow: 0 16px 40px rgba(0, 0, 0, 0.06);
}
.pdetail-main-img {
    width: 100%;
    height: 600px;
    object-fit: cover;
    display: block;
    transition: transform 0.35s ease;
}

/* Floating Action Overlays */
.pdetail-zoom-btn, .pdetail-wish-btn {
    position: absolute;
    top: 1.25rem;
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.92);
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
.pdetail-wish-btn { right: 4.5rem; }
.pdetail-zoom-btn:hover, .pdetail-wish-btn:hover {
    transform: scale(1.08);
    background: #FFFFFF;
    color: #C59B27;
}

.pdetail-nav-arrow {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.92);
    backdrop-filter: blur(8px);
    border: none;
    color: #1a1510;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    box-shadow: 0 4px 14px rgba(0,0,0,0.12);
    transition: all 0.2s;
    z-index: 4;
}
.pdetail-nav-arrow.prev { left: 1.15rem; }
.pdetail-nav-arrow.next { right: 1.15rem; }
.pdetail-nav-arrow:hover {
    background: #C59B27;
    color: #FFFFFF;
}

.pdetail-expand-icon {
    position: absolute;
    bottom: 1.25rem;
    right: 1.25rem;
    width: 42px;
    height: 42px;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.92);
    backdrop-filter: blur(8px);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #1a1510;
    cursor: pointer;
    box-shadow: 0 4px 14px rgba(0,0,0,0.12);
    z-index: 4;
    transition: transform 0.2s;
}
.pdetail-expand-icon:hover {
    transform: scale(1.1);
    color: #C59B27;
}

/* Right: Product Purchasing & Info Column */
.pdetail-info-col {
    padding-top: 0.25rem;
}

/* Category Pill & SKU Row */
.pdetail-badge-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 0.85rem;
}
.pdetail-category-badge {
    background: linear-gradient(135deg, #B68620 0%, #C59B27 100%);
    color: #FFFFFF;
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    padding: 0.35rem 1rem;
    border-radius: 50px;
    display: inline-block;
    box-shadow: 0 2px 8px rgba(182, 134, 32, 0.25);
}
.pdetail-sku-text {
    font-size: 0.82rem;
    font-weight: 600;
    color: #8C7866;
    letter-spacing: 0.05em;
    font-family: monospace;
}

/* Product Title */
.pdetail-title {
    font-family: var(--font-serif, "Playfair Display", serif);
    font-size: 2.85rem;
    font-weight: 700;
    color: var(--text-primary, #1A120B);
    line-height: 1.15;
    margin: 0 0 0.85rem 0;
    text-transform: capitalize;
}

/* Rating Row */
.pdetail-rating-row {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    margin-bottom: 1.35rem;
}
.pdetail-stars {
    color: #F59E0B;
    font-size: 0.95rem;
    display: flex;
    gap: 3px;
}
.pdetail-review-count {
    font-size: 0.86rem;
    color: #796856;
    font-weight: 500;
}

/* Price & In Stock Row */
.pdetail-price-row {
    display: flex;
    align-items: baseline;
    gap: 1.25rem;
    margin-bottom: 1.35rem;
}
.pdetail-price {
    font-size: 2.6rem;
    font-weight: 800;
    color: var(--text-primary, #1A120B);
    letter-spacing: -0.02em;
}
.pdetail-original-price {
    font-size: 1.35rem;
    color: #9E8E81;
    text-decoration: line-through;
}
.pdetail-instock-pill {
    background: rgba(16, 185, 129, 0.12);
    color: #059669;
    border: 1px solid rgba(16, 185, 129, 0.28);
    font-size: 0.8rem;
    font-weight: 700;
    padding: 0.3rem 0.85rem;
    border-radius: 50px;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    transform: translateY(-4px);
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
    color: #5C4B3C;
    margin-bottom: 2rem;
}

/* Color Swatches Selection */
.pdetail-color-section {
    margin-bottom: 1.85rem;
}
.pdetail-color-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 0.85rem;
}
.pdetail-color-label {
    font-size: 0.95rem;
    font-weight: 700;
    color: var(--text-primary, #1A120B);
}
.pdetail-color-chosen-name {
    font-size: 0.86rem;
    font-weight: 600;
    color: #B68620;
}
.pdetail-color-swatches {
    display: flex;
    gap: 0.85rem;
    flex-wrap: wrap;
    align-items: center;
}
.pdetail-color-swatch-btn {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    border: 2px solid #FFFFFF;
    outline: 2px solid #E5D8C7;
    cursor: pointer;
    position: relative;
    transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    box-shadow: 0 2px 6px rgba(0,0,0,0.12);
}
.pdetail-color-swatch-btn:hover {
    transform: scale(1.15);
    outline-color: #C59B27;
}
.pdetail-color-swatch-btn.active {
    outline: 2.5px solid #C59B27 !important;
    transform: scale(1.18);
    box-shadow: 0 4px 14px rgba(197, 155, 39, 0.45);
}

/* Size Selection Box */
.pdetail-size-section {
    margin-bottom: 1.85rem;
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
    color: var(--text-primary, #1A120B);
}
.pdetail-size-guide-link {
    font-size: 0.85rem;
    font-weight: 600;
    color: #B68620;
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
    padding: 0 16px;
    border-radius: 14px;
    border: 1.5px solid #E5D8C7;
    background: #FFFFFF;
    color: #1A120B;
    font-size: 0.95rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 6px rgba(0,0,0,0.03);
}
.pdetail-size-btn:hover {
    border-color: #C59B27;
    color: #C59B27;
    transform: translateY(-2px);
}
/* Selected Golden Pill */
.pdetail-size-btn.active {
    background: linear-gradient(135deg, #B68620 0%, #C59B27 100%) !important;
    color: #FFFFFF !important;
    border-color: #B68620 !important;
    box-shadow: 0 6px 18px rgba(182, 134, 32, 0.4) !important;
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
    color: var(--text-primary, #1A120B);
    min-width: 65px;
}
.pdetail-qty-picker {
    display: inline-flex;
    align-items: center;
    border: 1.5px solid #E5D8C7;
    border-radius: 14px;
    background: #FFFFFF;
    overflow: hidden;
}
.pdetail-qty-btn {
    width: 44px;
    height: 44px;
    border: none;
    background: transparent;
    color: #1A120B;
    font-size: 1.1rem;
    font-weight: 700;
    cursor: pointer;
    transition: background 0.2s;
    display: flex;
    align-items: center;
    justify-content: center;
}
.pdetail-qty-btn:hover {
    background: #FAF5EE;
    color: #C59B27;
}
.pdetail-qty-input {
    width: 48px;
    height: 44px;
    border: none;
    text-align: center;
    font-size: 1rem;
    font-weight: 700;
    color: #1A120B;
    background: transparent;
}

/* Action CTAs */
.pdetail-cta-row {
    display: flex;
    gap: 1rem;
    margin-bottom: 2.5rem;
}
.btn-gold-add-bag {
    width: 100%;
    max-width: 480px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.65rem;
    padding: 1.15rem 2rem;
    background: linear-gradient(135deg, #B68620 0%, #C59B27 50%, #D4AC38 100%);
    color: #FFFFFF !important;
    border: none;
    border-radius: 16px;
    font-size: 1.05rem;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 8px 24px rgba(182, 134, 32, 0.35);
    transition: all 0.25s ease;
    text-decoration: none;
}
.btn-gold-add-bag:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(182, 134, 32, 0.5);
    background: linear-gradient(135deg, #9E7418 0%, #B68620 100%);
}

.btn-buy-now-outline {
    flex: 1;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.65rem;
    padding: 1.1rem 1.5rem;
    background: #FFFFFF;
    color: #1A120B !important;
    border: 1.5px solid #E5D8C7;
    border-radius: 16px;
    font-size: 1.05rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.25s ease;
    text-decoration: none;
}
.btn-buy-now-outline:hover {
    border-color: #C59B27;
    color: #C59B27 !important;
    background: #FAF5EE;
    transform: translateY(-2px);
}

/* 3 Atelier Guarantees Horizontal Cards */
.pdetail-guarantees-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1rem;
    margin-top: 1.5rem;
    padding-top: 1.75rem;
    border-top: 1px solid #E8DFD1;
}
.pdetail-guarantee-card {
    background: #FFFFFF;
    border: 1px solid #E8DFD1;
    border-radius: 16px;
    padding: 1.25rem 0.85rem;
    text-align: center;
    transition: transform 0.2s ease, border-color 0.2s ease;
    box-shadow: 0 2px 6px rgba(0,0,0,0.02);
}
.pdetail-guarantee-card:hover {
    transform: translateY(-2px);
    border-color: #C59B27;
}
.pdetail-guarantee-card i {
    font-size: 1.35rem;
    color: #C59B27;
    margin-bottom: 0.65rem;
    display: inline-block;
}
.pdetail-guarantee-title {
    font-size: 0.8rem;
    font-weight: 600;
    color: #6B5B4E;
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
    <!-- Breadcrumb -->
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

                <!-- 360 Feature Thumbnail simulation -->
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
                
                <!-- Wishlist Floating Icon -->
                <button type="button" class="pdetail-wish-btn" title="Add to Wishlist" onclick="alert('Added to your Haute Couture wishlist')">
                    <i class="far fa-heart"></i>
                </button>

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

            <!-- Product Title -->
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
                <span class="pdetail-price pdetail-current-price">
                    <?= format_price($product['price']) ?>
                </span>
                <?php if (!empty($product['sale_price']) && $product['sale_price'] > $product['price']): ?>
                    <span class="pdetail-original-price">
                        <?= format_price($product['sale_price']) ?>
                    </span>
                <?php endif; ?>
                <span class="pdetail-instock-pill">
                    <i class="fas fa-check-circle" style="font-size:0.75rem;"></i> In Stock (<?= (int)($product['stock_quantity'] ?? 0) ?> available)
                </span>
            </div>

            <!-- Short Description -->
            <p class="pdetail-desc">
                <?= nl2br(e($product['short_description'] ?? $product['description'] ?? 'Indulge in effortless sophistication with this bespoke ensemble. Cut from superior hand-picked textiles, this piece balances modern comfort with classical grandeur.')) ?>
            </p>

            <!-- Color Swatches Selection -->
            <?php if (!empty($availableColors) && is_array($availableColors)): ?>
            <div class="pdetail-color-section">
                <div class="pdetail-color-header">
                    <span class="pdetail-color-label">Color</span>
                    <span class="pdetail-color-chosen-name" id="chosenColorLabel"><?= htmlspecialchars($availableColors[0]['name'] ?? 'Selected Shade') ?></span>
                </div>
                <div class="pdetail-color-swatches" id="detailColorSwatches">
                    <?php foreach ($availableColors as $cIdx => $c): ?>
                        <button type="button" 
                                class="pdetail-color-swatch-btn <?= $cIdx === 0 ? 'active' : '' ?>" 
                                style="background-color: <?= htmlspecialchars($c['hex'] ?? '#000000') ?>;" 
                                data-name="<?= htmlspecialchars($c['name'] ?? 'Color') ?>" 
                                title="<?= htmlspecialchars($c['name'] ?? 'Color') ?>" 
                                onclick="selectProductDetailColor(this)">
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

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

            <!-- Quantity Selector with Dynamic Stock Limit -->
            <?php 
                $maxStock = (int)($product['stock_quantity'] ?? 0); 
                if ($maxStock < 1) $maxStock = 1;
            ?>
            <div class="pdetail-qty-section">
                <span class="pdetail-qty-label">Quantity</span>
                <div class="pdetail-qty-picker">
                    <button type="button" class="pdetail-qty-btn" onclick="updateQty(-1)">&minus;</button>
                    <input type="number" id="productQuantityInput" value="1" min="1" max="<?= $maxStock ?>" readonly class="pdetail-qty-input" data-max-stock="<?= $maxStock ?>">
                    <button type="button" class="pdetail-qty-btn" onclick="updateQty(1)">&plus;</button>
                </div>
                <span style="font-size: 0.85rem; color: var(--text-secondary); margin-left: 0.5rem;">
                    Max: <strong style="color: var(--champagne-gold);"><?= $maxStock ?></strong> in stock
                </span>
            </div>

            <!-- Action CTA: Add to Bag -->
            <div class="pdetail-cta-row">
                <button type="button" class="btn-gold-add-bag btn-add-bag" data-id="<?= $product['id'] ?? 1 ?>" onclick="handleAddToBagDetails(this)">
                    <i class="fas fa-shopping-bag"></i> Add to Bag
                </button>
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

// Color Swatch Selector
function selectProductDetailColor(btn) {
    document.querySelectorAll('#detailColorSwatches .pdetail-color-swatch-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    const name = btn.getAttribute('data-name');
    const label = document.getElementById('chosenColorLabel');
    if (label && name) {
        label.textContent = name;
    }
}

// Quantity selector bound to actual database stock
const MAX_PRODUCT_STOCK = <?= (int)($product['stock_quantity'] ?? 0) ?>;

function updateQty(change) {
    const input = document.getElementById('productQuantityInput');
    if (!input) return;
    
    const maxStock = MAX_PRODUCT_STOCK > 0 ? MAX_PRODUCT_STOCK : 1;
    let val = parseInt(input.value) || 1;
    val += change;
    
    if (val < 1) val = 1;
    if (val > maxStock) {
        val = maxStock;
        if (typeof showToast === 'function') {
            showToast(`Maximum available stock in vault is ${maxStock} units.`, 'info');
        }
    }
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

// Dedicated handler for Add to Bag on product-details page
function handleAddToBagDetails(btn) {
    // 1. If CartStore is not yet initialized, initialize directly inline
    if (!window.CartStore) {
        window.CartStore = {
            STORAGE_KEY: 'tt_shopping_cart',
            getItems: function() {
                try {
                    const data = localStorage.getItem(this.STORAGE_KEY);
                    return data ? JSON.parse(data) : [];
                } catch (e) { return []; }
            },
            saveItems: function(items) {
                try { localStorage.setItem(this.STORAGE_KEY, JSON.stringify(items)); } catch(e){}
                this.updateBadges();
            },
            getCount: function() {
                return this.getItems().reduce((sum, item) => sum + (parseInt(item.quantity) || 1), 0);
            },
            updateBadges: function() {
                const count = this.getCount();
                const hb = document.getElementById('headerCartCount');
                const bb = document.getElementById('bottomCartCount');
                [hb, bb].forEach(b => {
                    if (!b) return;
                    b.innerText = count;
                    b.style.display = count > 0 ? 'inline-flex' : 'none';
                });
            },
            addItem: function(item) {
                let items = this.getItems();
                const existingIndex = items.findIndex(i => 
                    String(i.id) === String(item.id) && 
                    (i.size || '') === (item.size || '') && 
                    (i.color || '') === (item.color || '')
                );
                if (existingIndex > -1) {
                    return { success: false, duplicate: true, item: items[existingIndex] };
                } else {
                    items.push(item);
                    this.saveItems(items);
                    return { success: true, duplicate: false, item: item };
                }
            }
        };
    }

    const productId = btn.getAttribute('data-id') || '<?= (int)($product['id'] ?? 1) ?>';
    const productName = "<?= addslashes($product['name'] ?? 'Product') ?>";
    const productPrice = <?= (float)($product['price'] ?? 0) ?>;

    const activeSizeBtn = document.querySelector('#detailSizePills .pdetail-size-btn.active');
    const chosenSize = activeSizeBtn ? activeSizeBtn.getAttribute('data-size') : 'M';

    const activeColorBtn = document.querySelector('#detailColorSwatches .pdetail-color-swatch-btn.active');
    const chosenColor = activeColorBtn ? activeColorBtn.getAttribute('data-name') : 'Standard';

    const qtyInput = document.getElementById('productQuantityInput');
    const quantity = qtyInput ? (parseInt(qtyInput.value) || 1) : 1;

    const imgEl = document.getElementById('mainProductImage');
    const imageUrl = imgEl ? imgEl.getAttribute('src') : '<?= asset($product['image_url'] ?? '') ?>';

    const result = window.CartStore.addItem({
        id: productId,
        name: productName,
        size: chosenSize,
        color: chosenColor,
        quantity: quantity,
        price: productPrice,
        image: imageUrl
    });

    // Check if user is logged in via API; if not, open animated popup modal right on the page!
    fetch(window.BASE_URL + '/client/api/auth.php?action=check_status')
        .then(r => r.json())
        .then(statusData => {
            if (!statusData.is_logged_in) {
                // Open luxurious animated popup modal without reloading or opening a new full page
                if (typeof openAtelierAuthModal === 'function') {
                    openAtelierAuthModal(window.BASE_URL + '/client/cart.php');
                } else {
                    window.location.href = window.BASE_URL + '/client/login.php?redirect=' + encodeURIComponent(window.BASE_URL + '/client/cart.php');
                }
            } else {
                if (result.duplicate) {
                    if (typeof showToast === 'function') {
                        showToast(`"${productName}" (${chosenSize}) is already in your cart!`, 'info');
                    } else {
                        alert(`"${productName}" (${chosenSize}) is already in your cart!`);
                    }
                } else {
                    const originalHtml = btn.innerHTML;
                    btn.innerHTML = '<i class="fas fa-check"></i> Added to Bag';
                    btn.style.background = 'var(--gold-gradient, linear-gradient(135deg, #B68620 0%, #C59B27 100%))';
                    btn.style.color = '#120C08';

                    if (typeof showToast === 'function') {
                        showToast('Added to cart successfully');
                    } else {
                        alert('Added to cart successfully');
                    }

                    setTimeout(() => {
                        btn.innerHTML = originalHtml;
                        btn.style.background = '';
                        btn.style.color = '';
                    }, 2000);
                }
            }
        })
        .catch(() => {
            if (typeof openAtelierAuthModal === 'function') {
                openAtelierAuthModal(window.BASE_URL + '/client/cart.php');
            } else {
                window.location.href = window.BASE_URL + '/client/login.php?redirect=' + encodeURIComponent(window.BASE_URL + '/client/cart.php');
            }
        });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
