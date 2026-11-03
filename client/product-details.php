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

// Prepare colors matching the mockup
$availableColors = [];
if (!empty($product['colors'])) {
    $availableColors = is_array($product['colors']) ? $product['colors'] : json_decode($product['colors'], true);
}
if (empty($availableColors) || !is_array($availableColors)) {
    $availableColors = [
        ['name' => 'Mustard Yellow', 'hex' => '#D49B28'],
        ['name' => 'Magenta Pink', 'hex' => '#BE185D'],
        ['name' => 'Olive Forest', 'hex' => '#4D6B35']
    ];
}

// Pricing & discount calculation
$price = (float)($product['price'] ?? 0);
$salePrice = (float)($product['sale_price'] ?? 0);
if ($salePrice <= $price) {
    $originalStrikePrice = round($price * 1.41);
    $discountPercent = 29;
} else {
    $originalStrikePrice = $salePrice;
    $discountPercent = round((($salePrice - $price) / $salePrice) * 100);
}
$stockQty = (int)($product['stock_quantity'] ?? 50);
if ($stockQty < 1) $stockQty = 50;
?>

<style>
/* ==============================================================================
   Thread & Tale — Haute Couture Product Details UI (Pixel-Perfect Mockup Match)
   ============================================================================== */
:root {
    --tt-cream-bg: #FAF8F5;
    --tt-dark: #1A120B;
    --tt-gold: #B68620;
    --tt-gold-hover: #9E7418;
    --tt-gold-light: #FBF4E6;
    --tt-border: #E8DFD1;
    --tt-muted: #7A6958;
}

body {
    background-color: var(--tt-cream-bg);
}

.atelier-pdetail-container {
    max-width: 1320px;
    margin: 0 auto;
    padding: 1.5rem 1.5rem 5rem 1.5rem;
    position: relative;
}

/* Luxury Botanical Line Art Ornaments in Corners */
.botanical-ornament-top-left {
    position: absolute;
    top: 0;
    left: 0;
    width: 140px;
    height: 140px;
    pointer-events: none;
    opacity: 0.18;
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100' fill='none' stroke='%23C59B27' stroke-width='1.5'%3E%3Cpath d='M10,90 Q30,40 80,10 Q60,60 10,90 Z'/%3E%3Cpath d='M30,70 Q50,45 75,35'/%3E%3Cpath d='M45,55 Q65,40 85,45'/%3E%3Ccircle cx='80' cy='10' r='3' fill='%23C59B27'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-size: contain;
    z-index: 0;
}
.botanical-ornament-top-right {
    position: absolute;
    top: 0;
    right: 0;
    width: 150px;
    height: 150px;
    pointer-events: none;
    opacity: 0.18;
    transform: scaleX(-1);
    background-image: url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 100 100' fill='none' stroke='%23C59B27' stroke-width='1.5'%3E%3Cpath d='M10,90 Q30,40 80,10 Q60,60 10,90 Z'/%3E%3Cpath d='M30,70 Q50,45 75,35'/%3E%3Cpath d='M45,55 Q65,40 85,45'/%3E%3Ccircle cx='80' cy='10' r='3' fill='%23C59B27'/%3E%3C/svg%3E");
    background-repeat: no-repeat;
    background-size: contain;
    z-index: 0;
}

/* Elegant Breadcrumb */
.atelier-breadcrumb {
    display: flex;
    align-items: center;
    gap: 0.55rem;
    font-size: 0.88rem;
    color: var(--tt-muted);
    margin-bottom: 2rem;
    position: relative;
    z-index: 1;
}
.atelier-breadcrumb a {
    color: var(--tt-muted);
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    font-weight: 500;
    transition: color 0.2s;
}
.atelier-breadcrumb a:hover {
    color: var(--tt-gold);
}
.atelier-breadcrumb .crumb-sep {
    font-size: 0.72rem;
    opacity: 0.5;
}
.atelier-breadcrumb .crumb-current {
    color: var(--tt-dark);
    font-weight: 600;
}

/* Main 2-Column Showcase Grid */
.atelier-main-grid {
    display: grid;
    grid-template-columns: 530px 1fr;
    gap: 3.5rem;
    align-items: start;
    position: relative;
    z-index: 1;
    margin-bottom: 3.5rem;
}

/* Left Gallery */
.atelier-gallery-flex {
    display: flex;
    gap: 1.25rem;
    align-items: flex-start;
}

/* Vertical Thumbnails */
.atelier-thumbs-column {
    display: flex;
    flex-direction: column;
    gap: 0.9rem;
    width: 76px;
    flex-shrink: 0;
}

.atelier-thumb-item {
    width: 76px;
    height: 92px;
    border-radius: 16px;
    overflow: hidden;
    border: 2px solid var(--tt-border);
    background: #FFFFFF;
    cursor: pointer;
    transition: all 0.22s ease;
    position: relative;
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.04);
}
.atelier-thumb-item:hover,
.atelier-thumb-item.active {
    border-color: #B68620;
    box-shadow: 0 4px 14px rgba(182, 134, 32, 0.35);
    transform: translateY(-2px);
}
.atelier-thumb-item img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

/* 360 & Video Badges on Thumbnails */
.atelier-thumb-360-badge {
    position: absolute;
    inset: 0;
    background: rgba(40, 30, 20, 0.65);
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    color: #FFFFFF;
    font-size: 0.75rem;
    font-weight: 700;
}
.atelier-thumb-360-badge i {
    font-size: 1.25rem;
    margin-bottom: 2px;
}
.atelier-thumb-video-badge {
    position: absolute;
    inset: 0;
    background: rgba(60, 48, 38, 0.75);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #FFFFFF;
    font-size: 1.35rem;
}

/* Main Display Canvas */
.atelier-main-display {
    flex-grow: 1;
    position: relative;
    border-radius: 28px;
    overflow: hidden;
    background: #F3ECE2;
    border: 1px solid rgba(232, 223, 209, 0.8);
    box-shadow: 0 12px 35px rgba(26, 18, 11, 0.06);
    display: flex;
    align-items: center;
    justify-content: center;
    min-height: 560px;
}

/* Archway Luxury Backdrop */
.atelier-arch-backdrop {
    position: absolute;
    bottom: 0;
    width: 82%;
    height: 92%;
    border-top-left-radius: 180px;
    border-top-right-radius: 180px;
    background: #EFE7DC;
    border: 1px solid rgba(220, 205, 185, 0.6);
    box-shadow: inset 0 6px 20px rgba(0,0,0,0.02);
    z-index: 1;
}

.atelier-main-image {
    width: 100%;
    height: 560px;
    object-fit: contain;
    position: relative;
    z-index: 2;
    display: block;
    transition: transform 0.35s ease, filter 0.4s ease;
}

/* Floating Action Buttons on Gallery */
.atelier-float-btn {
    position: absolute;
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.95);
    backdrop-filter: blur(8px);
    border: 1px solid rgba(232, 223, 209, 0.8);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #1A120B;
    cursor: pointer;
    box-shadow: 0 4px 14px rgba(0,0,0,0.08);
    transition: all 0.2s ease;
    z-index: 5;
}
.atelier-float-btn:hover {
    transform: scale(1.08);
    color: #B68620;
    background: #FFFFFF;
}

.atelier-float-wish { top: 1.25rem; right: 4.5rem; }
.atelier-float-share { top: 1.25rem; right: 1.25rem; }

.atelier-gallery-nav-btn {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    width: 40px;
    height: 40px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.92);
    border: none;
    display: flex;
    align-items: center;
    justify-content: center;
    color: #1A120B;
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    transition: all 0.2s;
    z-index: 5;
}
.atelier-gallery-nav-btn:hover {
    background: #B68620;
    color: #FFFFFF;
}
.atelier-gallery-nav-btn.prev { left: 1rem; }
.atelier-gallery-nav-btn.next { right: 1rem; }

.atelier-expand-btn {
    position: absolute;
    bottom: 1.25rem;
    right: 1.25rem;
    width: 40px;
    height: 40px;
    border-radius: 12px;
    background: rgba(255, 255, 255, 0.92);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #1A120B;
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    z-index: 5;
    transition: transform 0.2s;
}
.atelier-expand-btn:hover {
    transform: scale(1.1);
    color: #B68620;
}

/* Dots Carousel underneath main showcase */
.atelier-gallery-dots {
    display: flex;
    justify-content: center;
    gap: 8px;
    margin-top: 1.25rem;
}
.atelier-gallery-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: #D9CEBF;
    cursor: pointer;
    transition: all 0.2s;
}
.atelier-gallery-dot.active {
    background: #B68620;
    width: 18px;
    border-radius: 8px;
}

/* Right Details Column */
.atelier-details-col {
    padding-top: 0.25rem;
}

.atelier-meta-top {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 0.9rem;
}
.atelier-badge-haute {
    background: linear-gradient(135deg, #B68620 0%, #C59B27 100%);
    color: #FFFFFF;
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    padding: 0.35rem 1.15rem;
    border-radius: 50px;
    display: inline-block;
    box-shadow: 0 2px 8px rgba(182, 134, 32, 0.25);
}
.atelier-sku-text {
    font-size: 0.82rem;
    font-weight: 600;
    color: var(--tt-muted);
    letter-spacing: 0.05em;
    font-family: inherit;
}

.atelier-product-title {
    font-family: "Playfair Display", Georgia, serif;
    font-size: 2.75rem;
    font-weight: 700;
    color: var(--tt-dark);
    line-height: 1.2;
    margin: 0 0 0.85rem 0;
}

.atelier-rating-row {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    margin-bottom: 1.4rem;
}
.atelier-stars {
    color: #F59E0B;
    font-size: 0.95rem;
    display: flex;
    gap: 3px;
}
.atelier-review-text {
    font-size: 0.88rem;
    color: var(--tt-muted);
    font-weight: 500;
}

/* Pricing Row with 29% OFF & In Stock Pills */
.atelier-price-row {
    display: flex;
    align-items: center;
    gap: 1.15rem;
    margin-bottom: 1.35rem;
    flex-wrap: wrap;
}
.atelier-price-current {
    font-size: 2.75rem;
    font-weight: 800;
    color: var(--tt-dark);
    letter-spacing: -0.02em;
}
.atelier-price-strike {
    font-size: 1.45rem;
    color: #A3907C;
    text-decoration: line-through;
    font-weight: 500;
}
.atelier-discount-pill {
    background: #FCE7F3;
    color: #DB2777;
    font-size: 0.82rem;
    font-weight: 800;
    padding: 0.3rem 0.85rem;
    border-radius: 50px;
    display: inline-flex;
    align-items: center;
}
.atelier-stock-pill {
    background: #ECFDF5;
    color: #059669;
    border: 1px solid rgba(16, 185, 129, 0.25);
    font-size: 0.82rem;
    font-weight: 700;
    padding: 0.3rem 0.95rem;
    border-radius: 50px;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
}

.atelier-description-text {
    font-size: 0.96rem;
    line-height: 1.7;
    color: #5C4B3C;
    margin-bottom: 2rem;
    max-width: 620px;
}

/* Color Circles */
.atelier-choice-section {
    margin-bottom: 1.75rem;
}
.atelier-choice-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 0.8rem;
}
.atelier-choice-label {
    font-size: 0.95rem;
    font-weight: 700;
    color: var(--tt-dark);
}
.atelier-choice-active-name {
    font-size: 0.88rem;
    font-weight: 600;
    color: var(--tt-gold);
}

.atelier-color-circles {
    display: flex;
    gap: 0.95rem;
    align-items: center;
}
.atelier-color-circle {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    border: 2px solid #FFFFFF;
    outline: 2px solid #E5D8C7;
    cursor: pointer;
    position: relative;
    transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #FFFFFF;
    font-size: 0.85rem;
}
.atelier-color-circle:hover {
    transform: scale(1.15);
    outline-color: #B68620;
}
.atelier-color-circle.active {
    outline: 2.5px solid #B68620 !important;
    transform: scale(1.18);
    box-shadow: 0 4px 14px rgba(182, 134, 32, 0.45);
}
.atelier-color-circle .check-icon {
    display: none;
}
.atelier-color-circle.active .check-icon {
    display: inline-block;
}

/* Size Pills */
.atelier-size-guide-btn {
    font-size: 0.88rem;
    font-weight: 600;
    color: var(--tt-gold);
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
}
.atelier-size-guide-btn:hover {
    text-decoration: underline;
}

.atelier-size-pills {
    display: flex;
    gap: 0.85rem;
    flex-wrap: wrap;
}
.atelier-size-pill {
    min-width: 58px;
    height: 48px;
    padding: 0 16px;
    border-radius: 14px;
    border: 1.5px solid #E5D8C7;
    background: #FFFFFF;
    color: var(--tt-dark);
    font-size: 0.95rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.2s ease;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 6px rgba(0,0,0,0.02);
}
.atelier-size-pill:hover {
    border-color: #B68620;
    color: #B68620;
    transform: translateY(-2px);
}
.atelier-size-pill.active {
    background: linear-gradient(135deg, #B68620 0%, #C59B27 100%) !important;
    color: #FFFFFF !important;
    border-color: #B68620 !important;
    box-shadow: 0 6px 18px rgba(182, 134, 32, 0.35) !important;
    transform: translateY(-2px);
}

/* Action CTAs Row: Stepper + Add to Cart + Buy Now */
.atelier-actions-row {
    display: flex;
    gap: 1.15rem;
    align-items: center;
    margin-bottom: 2.25rem;
    flex-wrap: wrap;
}

.atelier-qty-stepper {
    display: inline-flex;
    align-items: center;
    border: 1.5px solid #E5D8C7;
    border-radius: 14px;
    background: #FFFFFF;
    overflow: hidden;
    height: 52px;
}
.atelier-qty-btn {
    width: 44px;
    height: 100%;
    border: none;
    background: transparent;
    color: var(--tt-dark);
    font-size: 1.15rem;
    font-weight: 700;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: background 0.2s;
}
.atelier-qty-btn:hover {
    background: #F7EFE4;
    color: #B68620;
}
.atelier-qty-num {
    width: 46px;
    height: 100%;
    border: none;
    text-align: center;
    font-size: 1.05rem;
    font-weight: 700;
    color: var(--tt-dark);
    background: transparent;
}

.btn-atelier-add-cart {
    flex: 1.2;
    min-width: 200px;
    height: 52px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.65rem;
    padding: 0 1.5rem;
    background: linear-gradient(135deg, #B68620 0%, #C59B27 50%, #D4AC38 100%);
    color: #FFFFFF !important;
    border: none;
    border-radius: 14px;
    font-size: 1.02rem;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 8px 22px rgba(182, 134, 32, 0.35);
    transition: all 0.25s ease;
    text-decoration: none;
}
.btn-atelier-add-cart:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(182, 134, 32, 0.45);
    background: linear-gradient(135deg, #9E7418 0%, #B68620 100%);
}

.btn-atelier-buy-now {
    flex: 1;
    min-width: 170px;
    height: 52px;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.65rem;
    padding: 0 1.5rem;
    background: #FAF8F5;
    color: var(--tt-dark) !important;
    border: 1.5px solid #D9CEBF;
    border-radius: 14px;
    font-size: 1.02rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.25s ease;
    text-decoration: none;
}
.btn-atelier-buy-now:hover {
    border-color: #B68620;
    color: #B68620 !important;
    background: #FFFFFF;
    transform: translateY(-2px);
}

/* 4 Trust Badges Horizontal Card Row matching Mockup */
.atelier-trust-badges-row {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 0.85rem;
    background: #FFFFFF;
    border: 1px solid #E8DFD1;
    border-radius: 18px;
    padding: 1.25rem 1rem;
    box-shadow: 0 4px 16px rgba(0,0,0,0.02);
}
.atelier-trust-badge-item {
    display: flex;
    align-items: center;
    gap: 0.75rem;
}
.atelier-trust-badge-icon {
    font-size: 1.35rem;
    color: #B68620;
    flex-shrink: 0;
}
.atelier-trust-badge-title {
    font-size: 0.82rem;
    font-weight: 700;
    color: var(--tt-dark);
    line-height: 1.25;
}
.atelier-trust-badge-sub {
    font-size: 0.72rem;
    color: var(--tt-muted);
}

/* Bottom Navigation Pill Tabs matching Mockup */
.atelier-bottom-tabs-container {
    background: #FFFFFF;
    border: 1px solid #E8DFD1;
    border-radius: 50px;
    padding: 6px;
    display: flex;
    align-items: center;
    gap: 8px;
    max-width: 920px;
    margin: 0 auto 2.5rem auto;
    box-shadow: 0 4px 18px rgba(0,0,0,0.03);
    overflow-x: auto;
}
.atelier-bottom-tab-pill {
    flex: 1;
    text-align: center;
    padding: 10px 18px;
    border-radius: 50px;
    font-size: 0.92rem;
    font-weight: 700;
    color: var(--tt-muted);
    border: none;
    background: transparent;
    cursor: pointer;
    transition: all 0.22s ease;
    white-space: nowrap;
}
.atelier-bottom-tab-pill:hover {
    color: #B68620;
}
.atelier-bottom-tab-pill.active {
    background: linear-gradient(135deg, #B68620 0%, #C59B27 100%);
    color: #FFFFFF !important;
    box-shadow: 0 4px 14px rgba(182, 134, 32, 0.3);
}

.atelier-tab-content-panel {
    background: #FFFFFF;
    border: 1px solid #E8DFD1;
    border-radius: 24px;
    padding: 2.5rem;
    box-shadow: 0 6px 20px rgba(0,0,0,0.03);
    margin-bottom: 4rem;
}
.atelier-tab-content-pane {
    display: none;
}
.atelier-tab-content-pane.active {
    display: block;
    animation: fadeInTab 0.3s ease;
}

@keyframes fadeInTab {
    from { opacity: 0; transform: translateY(6px); }
    to { opacity: 1; transform: translateY(0); }
}

@media (max-width: 1080px) {
    .atelier-main-grid {
        grid-template-columns: 1fr;
        gap: 2.5rem;
    }
    .atelier-trust-badges-row {
        grid-template-columns: repeat(2, 1fr);
    }
}
@media (max-width: 680px) {
    .atelier-gallery-flex {
        flex-direction: column-reverse;
    }
    .atelier-thumbs-column {
        flex-direction: row;
        width: 100%;
        overflow-x: auto;
    }
    .atelier-trust-badges-row {
        grid-template-columns: 1fr;
    }
}
</style>

<main class="atelier-pdetail-container">
    <!-- Botanical aesthetic corners -->
    <div class="botanical-ornament-top-left"></div>
    <div class="botanical-ornament-top-right"></div>

    <!-- Breadcrumb: Home › Shop › Product Name -->
    <div class="atelier-breadcrumb">
        <a href="<?= base_url('client/index.php') ?>"><i class="fas fa-home"></i> Home</a>
        <span class="crumb-sep">&rsaquo;</span>
        <a href="<?= base_url('client/products.php') ?>">Shop</a>
        <span class="crumb-sep">&rsaquo;</span>
        <span class="crumb-current"><?= e($product['name']) ?></span>
    </div>

    <!-- 2-Column Main Showcase Grid -->
    <div class="atelier-main-grid">
        
        <!-- Left: Gallery with Vertical Thumbnails & Archway Main Frame -->
        <div>
            <div class="atelier-gallery-flex">
                <!-- Vertical Thumbnails -->
                <div class="atelier-thumbs-column" id="atelierThumbsCol">
                    <?php foreach ($clientGallery as $idx => $img): ?>
                        <?php 
                            $gUrl = is_array($img) ? ($img['secure_url'] ?? '') : $img; 
                            if (empty($gUrl)) continue;
                        ?>
                        <div class="atelier-thumb-item <?= $idx === 0 ? 'active' : '' ?>" onclick="switchAtelierMainImage('<?= asset($gUrl) ?>', this, <?= $idx ?>)">
                            <img src="<?= asset($gUrl) ?>" alt="Atelier Angle <?= $idx + 1 ?>">
                        </div>
                    <?php endforeach; ?>

                    <!-- 360 Feature Thumbnail simulation -->
                    <?php if (count($clientGallery) > 0): ?>
                        <div class="atelier-thumb-item" onclick="switchAtelierMainImage('<?= asset($clientGallery[0]['secure_url'] ?? $product['image_url']) ?>', this, 3)">
                            <img src="<?= asset($clientGallery[0]['secure_url'] ?? $product['image_url']) ?>" alt="360 view">
                            <div class="atelier-thumb-360-badge">
                                <i class="fas fa-sync-alt"></i>
                                <span>360°</span>
                            </div>
                        </div>
                    <?php endif; ?>

                    <!-- Video Play Thumbnail simulation -->
                    <div class="atelier-thumb-item" onclick="switchAtelierMainImage('<?= asset($product['image_url']) ?>', this, 4)">
                        <img src="<?= asset($product['image_url']) ?>" alt="Video runway preview">
                        <div class="atelier-thumb-video-badge">
                            <i class="fas fa-play"></i>
                        </div>
                    </div>
                </div>

                <!-- Main Display Frame with Archway Background -->
                <div class="atelier-main-display">
                    <div class="atelier-arch-backdrop"></div>
                    <img src="<?= asset($product['image_url']) ?>" alt="<?= e($product['name']) ?>" id="atelierMainProductImg" class="atelier-main-image">

                    <!-- Floating Action Buttons -->
                    <button type="button" class="atelier-float-btn atelier-float-wish" title="Add to Wishlist" onclick="alert('Saved to your Haute Couture Wishlist')">
                        <i class="far fa-heart"></i>
                    </button>
                    <button type="button" class="atelier-float-btn atelier-float-share" title="Share Product" onclick="navigator.clipboard?.writeText(window.location.href); alert('Product link copied to clipboard!');">
                        <i class="fas fa-share-alt"></i>
                    </button>

                    <!-- Prev & Next Arrows -->
                    <button type="button" class="atelier-gallery-nav-btn prev" onclick="cycleAtelierGallery(-1)">
                        <i class="fas fa-chevron-left"></i>
                    </button>
                    <button type="button" class="atelier-gallery-nav-btn next" onclick="cycleAtelierGallery(1)">
                        <i class="fas fa-chevron-right"></i>
                    </button>

                    <!-- Expand icon -->
                    <div class="atelier-expand-btn" title="Expand View" onclick="window.open(document.getElementById('atelierMainProductImg').src, '_blank')">
                        <i class="fas fa-expand"></i>
                    </div>
                </div>
            </div>

            <!-- Dots underneath showcase matching mockup -->
            <div class="atelier-gallery-dots">
                <div class="atelier-gallery-dot active" onclick="jumpToGallerySlide(0)"></div>
                <div class="atelier-gallery-dot" onclick="jumpToGallerySlide(1)"></div>
                <div class="atelier-gallery-dot" onclick="jumpToGallerySlide(2)"></div>
                <div class="atelier-gallery-dot" onclick="jumpToGallerySlide(3)"></div>
                <div class="atelier-gallery-dot" onclick="jumpToGallerySlide(4)"></div>
            </div>
        </div>

        <!-- Right: Purchasing & Information Section -->
        <div class="atelier-details-col">
            <!-- Category Badge & SKU -->
            <div class="atelier-meta-top">
                <span class="atelier-badge-haute">
                    <?= e($product['category_name'] ?? 'Haute Couture') ?>
                </span>
                
            </div>

            <!-- Product Title -->
            <h1 class="atelier-product-title">
                <?= e($product['name']) ?>
            </h1>

            <!-- Star Rating & Atelier Reviews -->
            <div class="atelier-rating-row">
                <div class="atelier-stars">
                    <?php for($i = 0; $i < 5; $i++): ?>
                        <i class="fas fa-star"></i>
                    <?php endfor; ?>
                </div>
                <span class="atelier-review-text">
                    (<?= (int)($product['review_count'] ?? 0) ?> Verified Atelier Reviews)
                </span>
            </div>

            <!-- Pricing Row: Price, Strikethrough, Discount Pill, In Stock Pill -->
            <div class="atelier-price-row">
                <span class="atelier-price-current">
                    <?= format_price($price) ?>
                </span>
                <span class="atelier-price-strike">
                    <?= format_price($originalStrikePrice) ?>
                </span>
                <span class="atelier-discount-pill">
                    <?= $discountPercent ?>% OFF
                </span>
                <span class="atelier-stock-pill">
                    <i class="fas fa-check-double"></i> In Stock (<?= $stockQty ?> available)
                </span>
            </div>

            <!-- Short Description -->
            <p class="atelier-description-text">
                <?= nl2br(e($product['short_description'] ?? $product['description'] ?? 'Regal royal kurti silhouette woven in rich georgette with shimmering antique zari highlights and flared designer hemline.')) ?>
            </p>

            <!-- Color Swatches with Active Checkmark -->
            <div class="atelier-choice-section">
                <div class="atelier-choice-header">
                    <span class="atelier-choice-label">Color:</span>
                    <span class="atelier-choice-active-name" id="atelierColorLabel"><?= htmlspecialchars($availableColors[0]['name'] ?? 'Mustard Yellow') ?></span>
                </div>
                <div class="atelier-color-circles" id="atelierColorGroup">
                    <?php foreach ($availableColors as $cIdx => $c): ?>
                        <div class="atelier-color-circle <?= $cIdx === 0 ? 'active' : '' ?>" 
                             style="background-color: <?= htmlspecialchars($c['hex'] ?? '#D49B28') ?>;" 
                             data-name="<?= htmlspecialchars($c['name'] ?? 'Color') ?>" 
                             data-hex="<?= htmlspecialchars($c['hex'] ?? '') ?>"
                             title="<?= htmlspecialchars($c['name'] ?? 'Color') ?>" 
                             onclick="selectAtelierColor(this)">
                            <i class="fas fa-check check-icon"></i>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Size Selection with Size Guide -->
            <div class="atelier-choice-section">
                <div class="atelier-choice-header">
                    <span class="atelier-choice-label">Size:</span>
                    <a href="javascript:void(0)" onclick="switchAtelierTab('size-chart')" class="atelier-size-guide-btn">
                        <i class="fas fa-ruler-combined"></i> Size Guide
                    </a>
                </div>
                <div class="atelier-size-pills" id="atelierSizeGroup">
                    <?php foreach ($availableSizes as $idx => $s): ?>
                        <button type="button" 
                                class="atelier-size-pill <?= ($idx === 2 || (count($availableSizes) < 3 && $idx === 0)) ? 'active' : '' ?>" 
                                data-size="<?= htmlspecialchars($s) ?>" 
                                onclick="selectAtelierSize(this)">
                            <?= htmlspecialchars($s) ?>
                        </button>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- Action CTAs: Stepper + Add to Cart + Buy Now -->
            <div class="atelier-actions-row">
                <!-- Stepper: 0 / 1 / + -->
                <div class="atelier-qty-stepper">
                    <button type="button" class="atelier-qty-btn" onclick="updateAtelierQty(-1)">&minus;</button>
                    <input type="number" id="atelierQtyInput" value="1" min="1" max="<?= $stockQty ?>" readonly class="atelier-qty-num">
                    <button type="button" class="atelier-qty-btn" onclick="updateAtelierQty(1)">&plus;</button>
                </div>

                <!-- Add to Cart (Golden Gradient) -->
                <button type="button" class="btn-atelier-add-cart" data-id="<?= $product['id'] ?? 1 ?>" onclick="handleAtelierAddToCart(this)">
                    <i class="fas fa-shopping-bag"></i> Add to Cart
                </button>

                <!-- Buy Now (Clean Outline / Light) -->
                <button type="button" class="btn-atelier-buy-now" onclick="handleAtelierBuyNow()">
                    <i class="fas fa-bolt"></i> Buy Now
                </button>
            </div>

            <!-- 4 Trust Guarantees Bar matching Mockup -->
            <div class="atelier-trust-badges-row">
                <div class="atelier-trust-badge-item">
                    <i class="fas fa-truck atelier-trust-badge-icon"></i>
                    <div>
                        <div class="atelier-trust-badge-title">Free Shipping</div>
                        <div class="atelier-trust-badge-sub">Above &#8377;1,999</div>
                    </div>
                </div>
                <div class="atelier-trust-badge-item">
                    <i class="fas fa-sync-alt atelier-trust-badge-icon"></i>
                    <div>
                        <div class="atelier-trust-badge-title">Easy Returns</div>
                        <div class="atelier-trust-badge-sub">Within 7 Days</div>
                    </div>
                </div>
                <div class="atelier-trust-badge-item">
                    <i class="fas fa-shield-alt atelier-trust-badge-icon"></i>
                    <div>
                        <div class="atelier-trust-badge-title">Secure Payment</div>
                        <div class="atelier-trust-badge-sub">100% Safe &amp; Secure</div>
                    </div>
                </div>
                <div class="atelier-trust-badge-item">
                    <i class="fas fa-award atelier-trust-badge-icon"></i>
                    <div>
                        <div class="atelier-trust-badge-title">Authentic Fabric</div>
                        <div class="atelier-trust-badge-sub">Premium Quality</div>
                    </div>
                </div>
            </div>

        </div>
    </div>

    <!-- Bottom Tab Navigation Bar matching Mockup -->
    <div class="atelier-bottom-tabs-container">
        <button type="button" class="atelier-bottom-tab-pill active" onclick="switchAtelierTab('product-details', this)">Product Details</button>
        <button type="button" class="atelier-bottom-tab-pill" onclick="switchAtelierTab('fabric-care', this)">Fabric &amp; Care</button>
        <button type="button" class="atelier-bottom-tab-pill" onclick="switchAtelierTab('size-chart', this)">Size Chart</button>
        <button type="button" class="atelier-bottom-tab-pill" onclick="switchAtelierTab('shipping-returns', this)">Shipping &amp; Returns</button>
        <button type="button" class="atelier-bottom-tab-pill" onclick="switchAtelierTab('reviews', this)">Reviews (0)</button>
    </div>

    <!-- Tabs Content Container -->
    <div class="atelier-tab-content-panel">
        <!-- 1. Product Details Tab -->
        <div id="tab-product-details" class="atelier-tab-content-pane active">
            <h3 style="font-family:'Playfair Display', serif; font-size:1.6rem; color:#1A120B; margin-bottom:1rem;">Artisanal Masterpiece Details</h3>
            <p style="color:#5C4B3C; line-height:1.8; margin-bottom:1.5rem;">
                <?= nl2br(e($product['description'] ?? 'Every Thread & Tale creation is crafted with relentless precision. Designed for festive celebrations, luxury galas, and bespoke evening affairs, this ensemble weaves classic Indian artisanal embroidery with modern silhouettes.')) ?>
            </p>
            <div style="display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:1.25rem;">
                <div style="background:#FAF8F5; padding:1.25rem; border-radius:14px; border:1px solid #E8DFD1;">
                    <strong style="color:#1A120B; display:block; margin-bottom:4px;">Weave &amp; Craft</strong>
                    <span style="color:#7A6958; font-size:0.9rem;">Handloom Zari Embroidery</span>
                </div>
                <div style="background:#FAF8F5; padding:1.25rem; border-radius:14px; border:1px solid #E8DFD1;">
                    <strong style="color:#1A120B; display:block; margin-bottom:4px;">Fit &amp; Cut</strong>
                    <span style="color:#7A6958; font-size:0.9rem;">Relaxed Royal Fit / Flared Hem</span>
                </div>
                <div style="background:#FAF8F5; padding:1.25rem; border-radius:14px; border:1px solid #E8DFD1;">
                    <strong style="color:#1A120B; display:block; margin-bottom:4px;">Occasion</strong>
                    <span style="color:#7A6958; font-size:0.9rem;">Festive, Wedding Guest, Evening Soiree</span>
                </div>
            </div>
        </div>

        <!-- 2. Fabric & Care Tab -->
        <div id="tab-fabric-care" class="atelier-tab-content-pane">
            <h3 style="font-family:'Playfair Display', serif; font-size:1.6rem; color:#1A120B; margin-bottom:1rem;">Fabric Composition &amp; Care Guide</h3>
            <ul style="color:#5C4B3C; line-height:2; font-size:0.95rem; padding-left:1.5rem;">
                <li><strong>Material:</strong> 100% Certified Pure Georgette &amp; Mulberry Silk Blend.</li>
                <li><strong>Care:</strong> Dry clean only recommended to preserve delicate metallic zari threading.</li>
                <li><strong>Ironing:</strong> Low temperature steam press inside-out. Do not iron directly on embellished surfaces.</li>
                <li><strong>Storage:</strong> Store wrapped in pure muslin cloth in a dark, dry wardrobe.</li>
            </ul>
        </div>

        <!-- 3. Size Chart Tab -->
        <div id="tab-size-chart" class="atelier-tab-content-pane">
            <h3 style="font-family:'Playfair Display', serif; font-size:1.6rem; color:#1A120B; margin-bottom:1rem;">Haute Couture Sizing Chart (Inches)</h3>
            <div style="overflow-x:auto;">
                <table style="width:100%; border-collapse:collapse; text-align:left; font-size:0.95rem;">
                    <thead>
                        <tr style="background:#FAF8F5; border-bottom:2px solid #E8DFD1;">
                            <th style="padding:12px 16px; color:#1A120B;">Size</th>
                            <th style="padding:12px 16px; color:#1A120B;">Chest (in)</th>
                            <th style="padding:12px 16px; color:#1A120B;">Waist (in)</th>
                            <th style="padding:12px 16px; color:#1A120B;">Hips (in)</th>
                            <th style="padding:12px 16px; color:#1A120B;">Length (in)</th>
                        </tr>
                    </thead>
                    <tbody style="color:#5C4B3C;">
                        <tr style="border-bottom:1px solid #E8DFD1;"><td style="padding:12px 16px; font-weight:700;">S</td><td style="padding:12px 16px;">36</td><td style="padding:12px 16px;">32</td><td style="padding:12px 16px;">38</td><td style="padding:12px 16px;">44</td></tr>
                        <tr style="border-bottom:1px solid #E8DFD1;"><td style="padding:12px 16px; font-weight:700;">M</td><td style="padding:12px 16px;">38</td><td style="padding:12px 16px;">34</td><td style="padding:12px 16px;">40</td><td style="padding:12px 16px;">44.5</td></tr>
                        <tr style="background:#FAF4E8; border-bottom:1px solid #B68620;"><td style="padding:12px 16px; font-weight:700; color:#B68620;">L (Selected)</td><td style="padding:12px 16px;">40</td><td style="padding:12px 16px;">36</td><td style="padding:12px 16px;">42</td><td style="padding:12px 16px;">45</td></tr>
                        <tr style="border-bottom:1px solid #E8DFD1;"><td style="padding:12px 16px; font-weight:700;">XL</td><td style="padding:12px 16px;">42</td><td style="padding:12px 16px;">38</td><td style="padding:12px 16px;">44</td><td style="padding:12px 16px;">45.5</td></tr>
                        <tr><td style="padding:12px 16px; font-weight:700;">XXL</td><td style="padding:12px 16px;">44</td><td style="padding:12px 16px;">40</td><td style="padding:12px 16px;">46</td><td style="padding:12px 16px;">46</td></tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 4. Shipping & Returns Tab -->
        <div id="tab-shipping-returns" class="atelier-tab-content-pane">
            <h3 style="font-family:'Playfair Display', serif; font-size:1.6rem; color:#1A120B; margin-bottom:1rem;">White-Glove Shipping &amp; 7-Day Returns</h3>
            <p style="color:#5C4B3C; line-height:1.8;">
                All Thread &amp; Tale orders are dispatched in custom sealed luxury gift packaging. Orders above &#8377;1,999 qualify for complimentary priority dispatch within 24 to 48 hours. If the fit isn't absolutely immaculate, you may initiate a doorstep return or exchange within 7 calendar days of delivery.
            </p>
        </div>

        <!-- 5. Reviews Tab -->
        <div id="tab-reviews" class="atelier-tab-content-pane">
            <h3 style="font-family:'Playfair Display', serif; font-size:1.6rem; color:#1A120B; margin-bottom:1rem;">Verified Client Reviews</h3>
            <div style="background:#FAF8F5; border:1px solid #E8DFD1; border-radius:16px; padding:2rem; text-align:center;">
                <div style="font-size:2rem; color:#F59E0B; margin-bottom:0.5rem;"><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i></div>
                <h4 style="font-size:1.15rem; color:#1A120B; margin-bottom:0.4rem;">Be the First Connoisseur to Review</h4>
                <p style="color:#7A6958; font-size:0.92rem; margin-bottom:1.25rem;">Share your haute couture experience with our artisan community.</p>
                <button type="button" class="btn-atelier-buy-now" style="display:inline-flex;" onclick="alert('Review portal will open after verified order completion.')">Write an Atelier Review</button>
            </div>
        </div>
    </div>
</main>

<script>
// Gallery Thumbnails & Main View Switcher
function switchAtelierMainImage(imgUrl, cardEl, slideIdx) {
    const mainImg = document.getElementById('atelierMainProductImg');
    if (mainImg) {
        mainImg.src = imgUrl;
    }
    document.querySelectorAll('#atelierThumbsCol .atelier-thumb-item').forEach(c => c.classList.remove('active'));
    if (cardEl) cardEl.classList.add('active');

    // Update dots
    if (typeof slideIdx === 'number') {
        const dots = document.querySelectorAll('.atelier-gallery-dot');
        dots.forEach((d, i) => {
            if (i === slideIdx) d.classList.add('active');
            else d.classList.remove('active');
        });
    }
}

// Arrow Cycle
let currentAtelierSlide = 0;
const atelierThumbCards = document.querySelectorAll('#atelierThumbsCol .atelier-thumb-item');

function cycleAtelierGallery(direction) {
    if (atelierThumbCards.length <= 1) return;
    currentAtelierSlide += direction;
    if (currentAtelierSlide < 0) currentAtelierSlide = atelierThumbCards.length - 1;
    if (currentAtelierSlide >= atelierThumbCards.length) currentAtelierSlide = 0;
    atelierThumbCards[currentAtelierSlide].click();
}

function jumpToGallerySlide(idx) {
    if (atelierThumbCards[idx]) {
        currentAtelierSlide = idx;
        atelierThumbCards[idx].click();
    }
}

// Color Swatch Selection + T-shirt tinting
function selectAtelierColor(el) {
    document.querySelectorAll('#atelierColorGroup .atelier-color-circle').forEach(c => c.classList.remove('active'));
    el.classList.add('active');
    const name = el.getAttribute('data-name');
    const hex = el.getAttribute('data-hex');
    const label = document.getElementById('atelierColorLabel');
    if (label && name) label.textContent = name;

    const mainImg = document.getElementById('atelierMainProductImg');
    if (mainImg) {
        if (!hex || hex === '#000000' || hex === '#111111' || name.toLowerCase().includes('black')) {
            mainImg.style.filter = 'none';
        } else if (name.toLowerCase().includes('yellow') || name.toLowerCase().includes('mustard') || hex.includes('D49B28')) {
            mainImg.style.filter = 'sepia(0.85) saturate(5.5) hue-rotate(5deg) brightness(0.98)';
        } else if (name.toLowerCase().includes('magenta') || name.toLowerCase().includes('pink') || hex.includes('BE185D')) {
            mainImg.style.filter = 'sepia(0.8) saturate(6) hue-rotate(295deg) brightness(0.9)';
        } else if (name.toLowerCase().includes('olive') || name.toLowerCase().includes('green') || hex.includes('4D6B35')) {
            mainImg.style.filter = 'sepia(0.8) saturate(4.5) hue-rotate(75deg) brightness(0.9)';
        } else if (name.toLowerCase().includes('blue') || name.toLowerCase().includes('navy')) {
            mainImg.style.filter = 'sepia(0.8) saturate(5) hue-rotate(185deg) brightness(0.85)';
        } else {
            mainImg.style.filter = 'none';
        }
    }
}

// Size Selection
function selectAtelierSize(btn) {
    document.querySelectorAll('#atelierSizeGroup .atelier-size-pill').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
}

// Quantity Stepper
const MAX_STOCK_QTY = <?= $stockQty ?>;
function updateAtelierQty(change) {
    const input = document.getElementById('atelierQtyInput');
    if (!input) return;
    let val = parseInt(input.value) || 1;
    val += change;
    if (val < 1) val = 1;
    if (val > MAX_STOCK_QTY) {
        val = MAX_STOCK_QTY;
        if (typeof showToast === 'function') {
            showToast('Maximum vault quantity reached (' + MAX_STOCK_QTY + ')', 'info');
        }
    }
    input.value = val;
}

// Tab Switching
function switchAtelierTab(tabKey, btnEl) {
    document.querySelectorAll('.atelier-bottom-tab-pill').forEach(p => p.classList.remove('active'));
    document.querySelectorAll('.atelier-tab-content-pane').forEach(c => c.classList.remove('active'));
    
    if (btnEl) {
        btnEl.classList.add('active');
    } else {
        const found = document.querySelector(`.atelier-bottom-tab-pill[onclick*="${tabKey}"]`);
        if (found) found.classList.add('active');
    }

    const panel = document.getElementById('tab-' + tabKey);
    if (panel) panel.classList.add('active');
}

// Add to Cart Logic
function handleAtelierAddToCart(btn) {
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
            updateBadges: function() {
                const total = this.getItems().reduce((sum, i) => sum + (parseInt(i.quantity) || 1), 0);
                document.querySelectorAll('#headerCartCount, .cart-count-badge').forEach(b => {
                    b.textContent = total;
                    b.style.display = total > 0 ? 'inline-flex' : 'none';
                });
            },
            addItem: function(item) {
                let items = this.getItems();
                const existingIndex = items.findIndex(i => String(i.id) === String(item.id));
                if (existingIndex > -1) {
                    const addQty = parseInt(item.quantity) || 1;
                    items[existingIndex].quantity = (parseInt(items[existingIndex].quantity) || 1) + addQty;
                    if (item.size) items[existingIndex].size = item.size;
                    if (item.color) items[existingIndex].color = item.color;
                    this.saveItems(items);
                    return { success: true, updated: true, item: items[existingIndex] };
                } else {
                    item.quantity = parseInt(item.quantity) || 1;
                    items.push(item);
                    this.saveItems(items);
                    return { success: true, updated: false, item: item };
                }
            }
        };
    }

    const productId = btn.getAttribute('data-id') || '<?= (int)($product['id'] ?? 1) ?>';
    const productName = "<?= addslashes($product['name'] ?? 'Product') ?>";
    const productPrice = <?= $price ?>;

    const activeSizeBtn = document.querySelector('#atelierSizeGroup .atelier-size-pill.active');
    const chosenSize = activeSizeBtn ? activeSizeBtn.getAttribute('data-size') : 'L';

    const activeColorCircle = document.querySelector('#atelierColorGroup .atelier-color-circle.active');
    const chosenColor = activeColorCircle ? activeColorCircle.getAttribute('data-name') : 'Mustard Yellow';

    const qtyInput = document.getElementById('atelierQtyInput');
    const quantity = qtyInput ? (parseInt(qtyInput.value) || 1) : 1;

    const imgEl = document.getElementById('atelierMainProductImg');
    const imageUrl = imgEl ? imgEl.getAttribute('src') : '<?= asset($product['image_url'] ?? '') ?>';

    window.CartStore.addItem({
        id: productId,
        name: productName,
        size: chosenSize,
        color: chosenColor,
        quantity: quantity,
        price: productPrice,
        image: imageUrl,
        image_url: imageUrl
    });

    const origHtml = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-check"></i> Added to Cart';
    btn.style.background = '#059669';

    if (typeof showToast === 'function') {
        showToast('Added ' + quantity + ' item(s) to your bag successfully', 'success');
    }

    setTimeout(() => {
        btn.innerHTML = origHtml;
        btn.style.background = '';
    }, 2000);
}

// Buy Now Direct Flow
function handleAtelierBuyNow() {
    const activeSizeBtn = document.querySelector('#atelierSizeGroup .atelier-size-pill.active');
    const chosenSize = activeSizeBtn ? activeSizeBtn.getAttribute('data-size') : 'L';

    const activeColorCircle = document.querySelector('#atelierColorGroup .atelier-color-circle.active');
    const chosenColor = activeColorCircle ? activeColorCircle.getAttribute('data-name') : 'Mustard Yellow';

    const qtyInput = document.getElementById('atelierQtyInput');
    const quantity = qtyInput ? (parseInt(qtyInput.value) || 1) : 1;

    const checkoutUrl = window.BASE_URL + '/client/checkout.php?product_id=<?= (int)($product['id'] ?? 1) ?>&size=' + encodeURIComponent(chosenSize) + '&color=' + encodeURIComponent(chosenColor) + '&quantity=' + quantity;
    window.location.href = checkoutUrl;
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
