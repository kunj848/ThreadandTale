<?php
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/services/ProductService.php';

// Sanitize inputs to prevent injection and malformed query attacks
$slug = isset($_GET['slug']) ? preg_replace('/[^a-zA-Z0-9_-]/', '', trim($_GET['slug'])) : '';
$id = isset($_GET['id']) ? preg_replace('/[^a-zA-Z0-9_-]/', '', trim($_GET['id'])) : '';

$product = null;
if (!empty($slug)) {
    $product = ProductService::getProductBySlug($slug);
}
if (!$product && !empty($id)) {
    $product = ProductService::getProductById($id);
}

// Fallback to first available active product
if (!$product) {
    $all = ProductService::getProducts(['status' => 'active'], 1, 1);
    $product = $all['products'][0] ?? null;
}

if (!$product) {
    redirect(base_url('client/products.php'));
}

$pageTitle = ($product['name'] ?? 'Haute Couture Masterpiece') . " — Thread & Tale";
$activeNav = 'collections';
require_once __DIR__ . '/includes/header.php';

$pName = ucwords(trim($product['name'] ?? 'The Sovereign Haute Couture Creation'));
$basePrice = (float)($product['price'] ?? 0);
$mrp = !empty($product['sale_price']) && (float)$product['sale_price'] > $basePrice ? (float)$product['sale_price'] : ($basePrice > 0 ? round($basePrice * 1.35) : 1450);
$imgMain = !empty($product['image_url']) ? asset($product['image_url']) : asset('assets/images/kurti.jpg');

// Dynamic gallery images strictly from database or fallback to variations
$gallery = [];
if (!empty($product['gallery_images'])) {
    $parsedGallery = is_string($product['gallery_images']) ? json_decode($product['gallery_images'], true) : $product['gallery_images'];
    if (is_array($parsedGallery)) {
        foreach ($parsedGallery as $g) {
            $gPath = is_array($g) ? ($g['secure_url'] ?? ($g['url'] ?? ($g['image'] ?? ''))) : (is_string($g) ? $g : '');
            if (!empty($gPath)) {
                $gallery[] = asset($gPath);
            }
        }
    }
}
if (empty($gallery)) {
    $gallery = [$imgMain];
}

// ==============================================================================
// 1. DYNAMIC PRODUCT VARIANTS FROM MONGODB ATLAS (Strict Image-First Architecture)
// STRICT REQUIREMENT: NO STATIC COLORS, NO STATIC IMAGES, NO HARDCODED VARIANTS.
// ==============================================================================
$variants = [];
$rawVariantsData = !empty($product['colors']) ? $product['colors'] : (!empty($product['color_variants']) ? $product['color_variants'] : []);
if (!empty($rawVariantsData)) {
    $parsedVariants = is_string($rawVariantsData) ? json_decode($rawVariantsData, true) : $rawVariantsData;
    if (is_array($parsedVariants)) {
        foreach ($parsedVariants as $vItem) {
            $vItem = (array)$vItem;
            $vName = trim($vItem['name'] ?? '');
            $vHex = trim($vItem['hex'] ?? ($vItem['color'] ?? ''));
            $vRawImg = trim($vItem['image'] ?? ($vItem['image_url'] ?? ''));
            $vImg = !empty($vRawImg) ? asset($vRawImg) : '';

            $vGallery = [];
            if (!empty($vItem['gallery'])) {
                $rawGal = is_array($vItem['gallery']) ? $vItem['gallery'] : json_decode($vItem['gallery'], true);
                if (is_array($rawGal)) {
                    foreach ($rawGal as $gItem) {
                        $gPath = is_array($gItem) ? ($gItem['secure_url'] ?? ($gItem['url'] ?? ($gItem['image'] ?? ''))) : (is_string($gItem) ? $gItem : '');
                        if (!empty($gPath)) {
                            $vGallery[] = asset($gPath);
                        }
                    }
                }
            }
            if (empty($vGallery) && !empty($vImg)) {
                $vGallery = [$vImg];
            }

            $vSizes = !empty($vItem['sizes']) ? (is_array($vItem['sizes']) ? $vItem['sizes'] : json_decode($vItem['sizes'], true)) : null;

            // EXACT PRIORITY LOGIC:
            // IF variant.image EXISTS AND IS VALID:
            //     CASE A / CASE C: DISPLAY ACTUAL UPLOADED IMAGE, HIDE COLOR CIRCLE
            // ELSE IF variant.color EXISTS AND IS VALID:
            //     CASE B: DISPLAY ACTUAL DATABASE COLOR SWATCH
            // ELSE:
            //     CASE D: DO NOT DISPLAY A FAKE SELECTOR
            if (!empty($vImg)) {
                $variants[] = [
                    'type'    => 'image',
                    'name'    => $vName ?: 'Edition ' . (count($variants) + 1),
                    'hex'     => $vHex, // preserved as metadata
                    'image'   => $vImg,
                    'gallery' => $vGallery,
                    'sizes'   => $vSizes
                ];
            } elseif (!empty($vHex) && preg_match('/^#([A-Fa-f0-9]{6}|[A-Fa-f0-9]{3})$/', $vHex)) {
                $variants[] = [
                    'type'    => 'color',
                    'name'    => $vName ?: $vHex,
                    'hex'     => $vHex,
                    'image'   => '',
                    'gallery' => $vGallery,
                    'sizes'   => $vSizes
                ];
            }
        }
    }
}
// Legacy alias for any internal reference
$colors = $variants;

// Parse Product Highlights from database ($product['highlights'])
$highlights = [];
if (!empty($product['highlights'])) {
    $parsedHighlights = is_string($product['highlights']) ? json_decode($product['highlights'], true) : $product['highlights'];
    if (is_array($parsedHighlights)) {
        $highlights = array_filter(array_map('trim', $parsedHighlights));
    }
}

// Parse Dynamic Variants List and Sizes from database
$variantsList = [];
if (!empty($product['variants'])) {
    $variantsList = is_string($product['variants']) ? json_decode($product['variants'], true) : $product['variants'];
}

$sizes = [];
if (!empty($product['sizes'])) {
    $parsedSizes = is_string($product['sizes']) ? json_decode($product['sizes'], true) : $product['sizes'];
    if (is_array($parsedSizes)) {
        $sizes = $parsedSizes;
    }
}
if (empty($sizes) && !empty($variantsList) && is_array($variantsList)) {
    foreach ($variantsList as $v) {
        if (!empty($v['size']) && !in_array($v['size'], $sizes)) {
            $sizes[] = $v['size'];
        }
    }
}
// Graceful standard sizes fallback for luxury apparel if no explicit sizes defined
if (empty($sizes)) {
    $sizes = ['S', 'M', 'L', 'XL'];
}

// Compute dynamic stock per size
$sizeStockMap = [];
if (is_array($variantsList)) {
    foreach ($variantsList as $v) {
        $szKey = strtoupper(trim($v['size'] ?? ''));
        if ($szKey !== '') {
            $sizeStockMap[$szKey] = (int)($v['stock'] ?? ($v['stock_quantity'] ?? 15));
        }
    }
}
$globalProductStock = (int)($product['stock_quantity'] ?? 25);
if ($globalProductStock <= 0) $globalProductStock = 15;

foreach ($sizes as $s) {
    $sUpper = strtoupper(trim($s));
    if (!isset($sizeStockMap[$sUpper])) {
        $sizeStockMap[$sUpper] = $globalProductStock;
    }
}

// Compute dynamic price per size (reflecting custom size prices or standard increments)
$sizePriceMap = [];
$dbSizePrices = [];
if (!empty($product['size_prices'])) {
    $dbSizePrices = is_string($product['size_prices']) ? json_decode($product['size_prices'], true) : (array)$product['size_prices'];
}

$standardIncrements = [
    'S' => 0.0,
    'M' => 0.0,
    'L' => 0.0,
    'XL' => 0.0,
    'XXL' => 0.0,
    'XS' => 0.0,
    '3XL' => 0.0
];

foreach ($sizes as $idx => $s) {
    $sUpper = strtoupper(trim($s));
    
    // 1. Direct custom size price from MongoDB size_prices map
    if (!empty($dbSizePrices[$sUpper]) && (float)$dbSizePrices[$sUpper] > 0) {
        $sizePriceMap[$s] = round((float)$dbSizePrices[$sUpper], 2);
        continue;
    }

    // 2. Direct custom price from variants array
    $foundPrice = null;
    if (is_array($variantsList)) {
        foreach ($variantsList as $v) {
            if (isset($v['size']) && strtoupper(trim($v['size'])) === $sUpper) {
                if (isset($v['price']) && (float)$v['price'] > 0) {
                    $foundPrice = round((float)$v['price'], 2);
                    break;
                } elseif (isset($v['price_delta'])) {
                    $foundPrice = round($basePrice + (float)$v['price_delta'], 2);
                    break;
                }
            }
        }
    }
    if ($foundPrice !== null) {
        $sizePriceMap[$s] = $foundPrice;
        continue;
    }

    // 3. Base price
    $sizePriceMap[$s] = (float)$basePrice;
}

// Initial active size defaults to 'S' if present, otherwise first available size
$initialSelectedSize = !empty($sizes) ? (in_array('S', $sizes) ? 'S' : $sizes[0]) : 'S';
$activePrice = (!empty($initialSelectedSize) && isset($sizePriceMap[$initialSelectedSize])) ? $sizePriceMap[$initialSelectedSize] : $basePrice;

// Initial active variant defaults
$initialVariant = !empty($variants) ? $variants[0] : null;
$initialVariantName = $initialVariant ? $initialVariant['name'] : 'Standard Edition';
$initialVariantImage = ($initialVariant && !empty($initialVariant['image'])) ? $initialVariant['image'] : $imgMain;

// Related / Complete The Golden Look Creations
$relatedCatalog = ProductService::getProducts(['status' => 'active'], 1, 6);
$relatedPieces = [];
if (!empty($relatedCatalog['products'])) {
    foreach ($relatedCatalog['products'] as $rp) {
        if (($rp['id'] ?? '') != ($product['id'] ?? '')) {
            $relatedPieces[] = $rp;
        }
    }
}
$relatedPieces = array_slice($relatedPieces, 0, 3);
?>

<!-- Clean URL Script: Cleans up any messy query params from browser URL bar seamlessly (Zero SQL Injection exposure) -->
<script>
if (window.history && window.history.replaceState) {
    const cleanUrl = window.location.pathname + (window.location.search ? '?slug=<?= urlencode($slug ?: ($product["slug"] ?? "")) ?>' : '');
    window.history.replaceState({}, document.title, cleanUrl);
}
</script>

<style>
/* ==============================================================================
   AURA D'OR & THREAD & TALE HAUTE COUTURE PRODUCT DETAILS LUXURY SYSTEM
   ============================================================================== */
:root {
    --detail-bg: #171513;
    --detail-card-bg: #221B17;
    --detail-card-inner: #30251F;
    --detail-gold: #D6B77A;
    --detail-gold-light: #F0DEC0;
    --detail-border: rgba(214, 183, 122, 0.28);
    --detail-border-subtle: rgba(214, 183, 122, 0.14);
    --detail-text-main: #F8F5EF;
    --detail-text-gold: #D6B77A;
    --detail-text-muted: #B6A899;
    --detail-stage-bg: #1E1815;
    --detail-shadow: 0 24px 60px rgba(0, 0, 0, 0.5);
    --detail-btn-pill-bg: #171513;
}

/* FULL LIGHT MODE OVERRIDES */
[data-theme="light"] {
    --detail-bg: #F8F5EF;
    --detail-card-bg: #FFFFFF;
    --detail-card-inner: #F4EFE6;
    --detail-gold: #D6B77A;
    --detail-gold-light: #E9DFD0;
    --detail-border: rgba(214, 183, 122, 0.35);
    --detail-border-subtle: rgba(48, 37, 31, 0.08);
    --detail-text-main: #30251F;
    --detail-text-gold: #9A7738;
    --detail-text-muted: #77716B;
    --detail-stage-bg: #E9DFD0;
    --detail-shadow: 0 20px 50px rgba(48, 37, 31, 0.09);
    --detail-btn-pill-bg: #F8F5EF;
}

body {
    background-color: var(--detail-bg) !important;
    color: var(--detail-text-main) !important;
    font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
    transition: background-color 0.3s ease, color 0.3s ease;
}

.product-detail-shell {
    background: var(--detail-bg) !important;
    min-height: 100vh;
    padding: 1.5rem 0 5rem;
    transition: background 0.3s ease;
}

/* Breadcrumb Bar */
.detail-breadcrumb-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    font-size: 0.76rem;
    text-transform: uppercase;
    letter-spacing: 0.12em;
    color: var(--detail-text-muted);
    margin-bottom: 2rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid rgba(197, 160, 89, 0.15);
}
.detail-breadcrumb-links a {
    color: var(--detail-text-muted);
    text-decoration: none;
    transition: color 0.2s;
}
.detail-breadcrumb-links a:hover {
    color: var(--detail-text-gold);
}
.detail-breadcrumb-links span {
    color: var(--detail-gold);
    margin: 0 0.5rem;
}
.detail-edition-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: rgba(197, 160, 89, 0.1);
    border: 1px solid rgba(197, 160, 89, 0.35);
    padding: 4px 12px;
    border-radius: 50px;
    font-size: 0.72rem;
    color: var(--detail-text-gold);
}

/* Main Two-Column Layout - Perfectly Balanced Ratio */
.product-hero-grid {
    display: grid;
    grid-template-columns: 460px 1fr;
    gap: 3.5rem;
    align-items: start;
    margin-bottom: 5rem;
    max-width: 1200px;
    margin-left: auto;
    margin-right: auto;
}

/* Left: Multi-angle Thumbnails & Main Showcase */
.showcase-left-wrap {
    display: flex;
    gap: 1rem;
    position: sticky;
    top: 90px;
    align-items: flex-start;
}
.thumbnail-strip {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    width: 68px;
    flex-shrink: 0;
}
.thumb-btn {
    width: 68px;
    height: 88px;
    border-radius: 12px;
    overflow: hidden;
    border: 1.5px solid rgba(197, 160, 89, 0.25);
    background: #140E0A;
    padding: 0;
    cursor: pointer;
    transition: all 0.25s ease;
    opacity: 0.65;
}
.thumb-btn.active, .thumb-btn:hover {
    opacity: 1;
    border-color: var(--detail-gold-light);
    box-shadow: 0 0 16px rgba(197, 160, 89, 0.35);
    transform: scale(1.03);
}
.thumb-btn img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.main-stage-container {
    width: 380px;
    max-width: 100%;
    position: relative;
    border-radius: 24px;
    overflow: hidden;
    background: radial-gradient(circle at 50% 30%, #1F150D 0%, #0E0906 100%);
    border: 1.5px solid var(--detail-border);
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.6);
    aspect-ratio: 4/5;
}
.main-stage-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.4s ease, opacity 0.25s ease;
}
.main-stage-container:hover .main-stage-img {
    transform: scale(1.03);
}
.stage-floating-badge {
    position: absolute;
    top: 14px;
    left: 14px;
    background: rgba(14, 9, 6, 0.85);
    backdrop-filter: blur(10px);
    border: 1px solid var(--detail-gold);
    color: var(--detail-text-gold);
    font-size: 0.65rem;
    font-weight: 700;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    padding: 4px 12px;
    border-radius: 50px;
    z-index: 2;
}
.stage-floating-actions {
    position: absolute;
    bottom: 14px;
    right: 14px;
    display: flex;
    gap: 8px;
    z-index: 2;
}
.stage-action-btn {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: rgba(14, 9, 6, 0.8);
    backdrop-filter: blur(10px);
    border: 1px solid var(--detail-border);
    color: #FAF5EE;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s;
}
.stage-action-btn:hover {
    border-color: var(--detail-gold);
    color: var(--detail-text-gold);
    transform: translateY(-2px);
}

/* Right: Luxury Atelier Dossier */
.atelier-dossier-card {
    background: var(--detail-card-bg) !important;
    border: 1.5px solid var(--detail-border) !important;
    border-radius: 24px;
    padding: 2.25rem;
    box-shadow: var(--detail-shadow) !important;
    transition: background 0.3s ease, border-color 0.3s ease, box-shadow 0.3s ease;
}
.atelier-badge-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 0.75rem;
}
.atelier-status-tag {
    font-size: 0.72rem;
    font-weight: 800;
    letter-spacing: 0.15em;
    text-transform: uppercase;
    color: var(--detail-text-gold);
    display: flex;
    align-items: center;
    gap: 6px;
}
.atelier-status-tag::before {
    content: '';
    width: 6px;
    height: 6px;
    border-radius: 50%;
    background: #10B981;
    display: inline-block;
}
.atelier-vault-id {
    font-size: 0.74rem;
    color: var(--detail-text-muted);
    font-family: monospace;
}

.atelier-product-title {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 2.35rem;
    line-height: 1.2;
    color: var(--detail-text-main) !important;
    margin: 0 0 0.85rem;
    font-weight: 600;
}
.atelier-stars-row {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.82rem;
    color: var(--detail-text-gold);
    margin-bottom: 1.5rem;
    padding-bottom: 1.25rem;
    border-bottom: 1px solid rgba(197, 160, 89, 0.15);
}
.atelier-stars-row .verified-patrons {
    color: var(--detail-text-muted);
    font-size: 0.78rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
    margin-left: 8px;
}

/* Price Display */
.atelier-price-box {
    margin-bottom: 1.75rem;
}
.price-main-val {
    font-size: 2.25rem;
    font-weight: 800;
    color: var(--detail-text-gold);
    font-family: 'Playfair Display', Georgia, serif;
    transition: all 0.2s ease;
}
.price-mrp-val {
    font-size: 1.15rem;
    color: var(--detail-text-muted);
    text-decoration: line-through;
    margin-left: 10px;
}
.atelier-klarna-sub {
    font-size: 0.78rem;
    color: var(--detail-text-muted);
    margin-top: 4px;
}
.atelier-klarna-sub strong {
    color: var(--detail-text-main) !important;
}

/* Department Silhouette Tabs */
.atelier-tabs-section {
    margin-bottom: 1.75rem;
}
.section-mini-heading {
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.12em;
    color: var(--detail-text-muted);
    margin-bottom: 0.65rem;
    display: flex;
    justify-content: space-between;
}
.silhouette-pills-wrap {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}
.sil-pill-btn {
    background: #0E0906;
    border: 1px solid var(--detail-border);
    color: var(--detail-text-muted);
    font-size: 0.76rem;
    font-weight: 700;
    padding: 7px 16px;
    border-radius: 50px;
    cursor: pointer;
    transition: all 0.2s;
}
.sil-pill-btn.active, .sil-pill-btn:hover {
    background: var(--detail-gold);
    color: #140E0A;
    border-color: var(--detail-gold);
}

/* Dynamic Image-Based Variant Selectors & Color Swatches */
.atelier-swatches-section, .atelier-variants-section {
    margin-bottom: 1.75rem;
}
.swatches-flex, .variants-selector-flex {
    display: flex;
    gap: 12px;
    align-items: center;
    flex-wrap: wrap;
}
.atelier-variant-thumb {
    width: 62px;
    height: 76px;
    border-radius: 12px;
    overflow: hidden;
    position: relative;
    border: 1.5px solid var(--detail-border);
    background: var(--detail-card-inner);
    cursor: pointer;
    padding: 0;
    margin: 0;
    transition: all 0.25s cubic-bezier(0.2, 0.8, 0.2, 1);
    opacity: 0.82;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
}
.atelier-variant-thumb:hover {
    opacity: 1;
    border-color: var(--detail-gold);
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(0, 0, 0, 0.35);
}
.atelier-variant-thumb.active {
    opacity: 1;
    border: 2px solid var(--detail-gold-light);
    box-shadow: 0 0 16px rgba(197, 160, 89, 0.45);
    transform: translateY(-2px) scale(1.02);
}
.variant-thumb-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}
.variant-thumb-name-tooltip {
    display: none;
    position: absolute;
    bottom: calc(100% + 6px);
    left: 50%;
    transform: translateX(-50%);
    background: rgba(14, 9, 6, 0.95);
    color: var(--detail-text-gold);
    font-size: 0.7rem;
    font-weight: 600;
    white-space: nowrap;
    padding: 4px 8px;
    border-radius: 6px;
    border: 1px solid var(--detail-border);
    pointer-events: none;
    z-index: 10;
    box-shadow: 0 4px 12px rgba(0,0,0,0.4);
}
.atelier-variant-thumb:hover .variant-thumb-name-tooltip {
    display: block;
}
.atelier-color-dot {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    cursor: pointer;
    border: 2.5px solid #0E0906;
    outline: 1.5px solid rgba(197, 160, 89, 0.35);
    transition: all 0.25s ease;
    position: relative;
    padding: 0;
    margin: 0;
}
.atelier-color-dot.active, .atelier-color-dot:hover {
    outline-color: var(--detail-gold-light);
    transform: scale(1.15);
    box-shadow: 0 0 14px rgba(197, 160, 89, 0.5);
}

/* Sizes Grid */
.atelier-sizes-section {
    margin-bottom: 2rem;
}
.sizes-grid-options {
    display: flex;
    gap: 8px;
    flex-wrap: wrap;
}
.atelier-size-pill {
    min-width: 68px;
    height: 42px;
    border-radius: 12px;
    background: var(--detail-btn-pill-bg) !important;
    border: 1px solid var(--detail-border);
    color: var(--detail-text-main) !important;
    font-size: 0.82rem;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.25s ease;
    padding: 0 12px;
}

.atelier-size-pill.disabled-low-stock {
    opacity: 0.45 !important;
    cursor: not-allowed !important;
    border-color: rgba(239, 68, 68, 0.4) !important;
    background: rgba(239, 68, 68, 0.06) !important;
    text-decoration: line-through;
}

.atelier-size-pill.active, .atelier-size-pill:hover {
    background: rgba(197, 160, 89, 0.2);
    border-color: var(--detail-gold);
    color: var(--detail-text-gold);
    box-shadow: 0 0 12px rgba(197, 160, 89, 0.3);
}

/* Main Action CTAs */
.cta-buttons-block {
    display: flex;
    flex-direction: column;
    gap: 0.85rem;
    margin-bottom: 2rem;
}
.btn-gold-couture {
    width: 100%;
    height: 54px;
    border-radius: 14px;
    background: linear-gradient(135deg, #ECC880 0%, #C5A059 100%);
    border: none;
    color: #140E0A;
    font-size: 0.95rem;
    font-weight: 800;
    letter-spacing: 0.08em;
    text-transform: uppercase;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    box-shadow: 0 8px 24px rgba(197, 160, 89, 0.3);
    transition: all 0.25s ease;
}
.btn-gold-couture:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 30px rgba(197, 160, 89, 0.45);
    background: linear-gradient(135deg, #F3D99E 0%, #D4AF60 100%);
}
.btn-outline-couture {
    width: 100%;
    height: 50px;
    border-radius: 14px;
    background: transparent;
    border: 1.5px solid var(--detail-border);
    color: #FAF5EE;
    font-size: 0.88rem;
    font-weight: 700;
    letter-spacing: 0.05em;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: all 0.2s;
    text-decoration: none;
}
.btn-outline-couture:hover {
    border-color: var(--detail-gold);
    color: var(--detail-text-gold);
    background: rgba(197, 160, 89, 0.05);
}

/* Trust Pillar Badges */
.atelier-trust-pillars {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 10px;
    border-top: 1px solid rgba(197, 160, 89, 0.15);
    padding-top: 1.5rem;
    text-align: center;
}
.trust-pillar-item i {
    color: var(--detail-text-gold);
    font-size: 1.1rem;
    margin-bottom: 6px;
    display: block;
}
.trust-pillar-item .pillar-title {
    font-size: 0.72rem;
    font-weight: 700;
    text-transform: uppercase;
    color: #FAF5EE;
}
.trust-pillar-item .pillar-sub {
    font-size: 0.68rem;
    color: var(--detail-text-muted);
}

/* ==============================================================================
   SECTION 2: TEXTILE CRAFTSMANSHIP & ACCORDION SPECIFICATIONS
   ============================================================================== */
.textile-specs-section {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 3.5rem;
    margin-bottom: 5.5rem;
    align-items: start;
}
.textile-story-col {
    padding-right: 1.5rem;
}
.gold-section-tag {
    font-size: 0.72rem;
    font-weight: 800;
    letter-spacing: 0.15em;
    text-transform: uppercase;
    color: var(--detail-text-gold);
    margin-bottom: 0.65rem;
}
.story-heading {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 2.2rem;
    line-height: 1.25;
    color: #FAF5EE;
    margin-bottom: 1.25rem;
}
.story-paragraph {
    color: #C5BAAD;
    font-size: 0.95rem;
    line-height: 1.85;
    margin-bottom: 2rem;
}
.atelier-stats-duo {
    display: flex;
    gap: 2.5rem;
}
.stat-duo-item .stat-num {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 2.2rem;
    font-weight: 700;
    color: var(--detail-text-gold);
    line-height: 1;
    margin-bottom: 4px;
}
.stat-duo-item .stat-label {
    font-size: 0.72rem;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    color: var(--detail-text-muted);
}

/* Accordion Component */
.specs-accordion-col {
    display: flex;
    flex-direction: column;
    gap: 1rem;
}
.luxury-accordion-item {
    background: var(--detail-card-bg);
    border: 1px solid var(--detail-border);
    border-radius: 16px;
    overflow: hidden;
    transition: all 0.25s ease;
}
.accordion-header-btn {
    width: 100%;
    padding: 1.25rem 1.5rem;
    background: transparent;
    border: none;
    display: flex;
    align-items: center;
    justify-content: space-between;
    color: #FAF5EE;
    font-size: 0.95rem;
    font-weight: 700;
    cursor: pointer;
    text-align: left;
}
.accordion-header-btn i.header-icon {
    color: var(--detail-text-gold);
    margin-right: 10px;
}
.accordion-content-panel {
    padding: 0 1.5rem 1.25rem;
    font-size: 0.88rem;
    line-height: 1.75;
    color: #C5BAAD;
    border-top: 1px solid rgba(197, 160, 89, 0.1);
    margin-top: 4px;
}

/* ==============================================================================
   SECTION 3: COMPLETE THE GOLDEN LOOK (RELATED PRODUCTS)
   ============================================================================== */
.complete-look-section {
    margin-bottom: 5.5rem;
}
.look-section-top {
    display: flex;
    align-items: flex-end;
    justify-content: space-between;
    margin-bottom: 2rem;
}
.look-title {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 2.1rem;
    color: #FAF5EE;
    margin: 0;
}
.look-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1.75rem;
}
.look-card {
    background: var(--detail-card-bg);
    border: 1.5px solid var(--detail-border);
    border-radius: 20px;
    overflow: hidden;
    text-decoration: none;
    color: inherit;
    display: flex;
    flex-direction: column;
    transition: all 0.3s ease;
}
.look-card:hover {
    transform: translateY(-6px);
    border-color: var(--detail-gold);
    box-shadow: 0 16px 40px rgba(197, 160, 89, 0.2);
}
.look-card-img-wrap {
    height: 340px;
    overflow: hidden;
    background: #0E0906;
}
.look-card-img-wrap img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s ease;
}
.look-card:hover .look-card-img-wrap img {
    transform: scale(1.05);
}
.look-card-body {
    padding: 1.25rem;
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.look-card-dept {
    font-size: 0.68rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.1em;
    color: var(--detail-text-gold);
}
.look-card-title {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 1.15rem;
    color: #FAF5EE;
    margin: 0;
}
.look-card-price {
    font-weight: 800;
    color: var(--detail-text-gold);
    font-size: 1.05rem;
    margin-top: 4px;
}

/* ==============================================================================
   SECTION 4: DISCERNING TESTIMONIALS
   ============================================================================== */
.testimonials-section {
    margin-bottom: 5.5rem;
}
.testimonials-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 2rem;
}
.testimonials-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1.5rem;
}
.testimonial-card {
    background: var(--detail-card-bg);
    border: 1px solid var(--detail-border);
    border-radius: 20px;
    padding: 1.75rem;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}
.test-stars {
    color: var(--detail-text-gold);
    font-size: 0.85rem;
    margin-bottom: 1rem;
}
.test-quote {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 1.1rem;
    color: #FAF5EE;
    line-height: 1.4;
    margin-bottom: 0.75rem;
    font-weight: 600;
}
.test-body {
    font-size: 0.85rem;
    line-height: 1.7;
    color: #A39281;
    margin-bottom: 1.5rem;
}
.test-author-box {
    display: flex;
    align-items: center;
    gap: 10px;
    border-top: 1px solid rgba(197, 160, 89, 0.15);
    padding-top: 1rem;
}
.test-author-initial {
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: rgba(197, 160, 89, 0.15);
    border: 1px solid var(--detail-gold);
    color: var(--detail-text-gold);
    display: flex;
    align-items: center;
    justify-content: center;
    font-weight: 800;
    font-size: 0.82rem;
}
.test-author-name {
    font-size: 0.82rem;
    font-weight: 700;
    color: #FAF5EE;
}
.test-author-loc {
    font-size: 0.72rem;
    color: var(--detail-text-muted);
}

/* VIP Newsletter Bar */
.salon-gazette-bar {
    background: radial-gradient(circle at 50% 50%, #1A120B 0%, #100B07 100%);
    border: 1.5px solid var(--detail-border);
    border-radius: 24px;
    padding: 3rem 2rem;
    text-align: center;
    margin-bottom: 3rem;
}
.gazette-title {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 1.85rem;
    color: #FAF5EE;
    margin-bottom: 0.5rem;
}
.gazette-desc {
    color: #A39281;
    font-size: 0.88rem;
    max-width: 480px;
    margin: 0 auto 1.5rem;
}
.gazette-form {
    display: flex;
    max-width: 480px;
    margin: 0 auto;
    gap: 8px;
}
.gazette-input {
    flex: 1;
    height: 48px;
    background: #0E0906;
    border: 1.5px solid var(--detail-border);
    border-radius: 12px;
    padding: 0 16px;
    color: #FAF5EE;
    font-size: 0.88rem;
    outline: none;
}
.gazette-input:focus {
    border-color: var(--detail-gold);
}
.gazette-submit-btn {
    height: 48px;
    padding: 0 24px;
    background: linear-gradient(135deg, #ECC880, #C5A059);
    border: none;
    border-radius: 12px;
    color: #140E0A;
    font-weight: 800;
    font-size: 0.82rem;
    letter-spacing: 0.08em;
    cursor: pointer;
    text-transform: uppercase;
}

/* Responsive Media Queries */
@media (max-width: 1024px) {
    .product-hero-grid,
    .textile-specs-section {
        grid-template-columns: 1fr;
        gap: 2.5rem;
    }
    .showcase-left-wrap {
        position: static;
        justify-content: center;
    }
    .main-stage-container {
        width: 100%;
        max-width: 420px;
    }
    .look-grid,
    .testimonials-grid {
        grid-template-columns: 1fr 1fr;
    }
}
@media (max-width: 768px) {
    .showcase-left-wrap {
        flex-direction: column-reverse;
        align-items: center;
    }
    .thumbnail-strip {
        flex-direction: row;
        width: 100%;
        overflow-x: auto;
        justify-content: center;
    }
    .thumb-btn {
        width: 60px;
        height: 78px;
        flex-shrink: 0;
    }
    .main-stage-container {
        width: 100%;
        max-width: 340px;
    }
    .look-grid,
    .testimonials-grid {
        grid-template-columns: 1fr;
    }
    .gazette-form {
        flex-direction: column;
    }
}

/* Product Highlights Clean Grid */
.product-highlights-chips-grid {
    display: flex;
    flex-direction: column;
    gap: 8px;
    margin-top: 6px;
}
.highlight-chip-pill {
    display: flex;
    align-items: center;
    gap: 10px;
    background: var(--detail-card-inner);
    border: 1px solid var(--detail-border-subtle);
    padding: 9px 14px;
    border-radius: 12px;
    font-size: 0.82rem;
    font-weight: 500;
    color: var(--detail-text-main);
    transition: all 0.2s ease;
}
.highlight-chip-pill:hover {
    border-color: var(--detail-gold);
    transform: translateX(3px);
}
.highlight-chip-pill .hl-icon {
    color: var(--detail-text-gold);
    font-size: 13px;
    width: 16px;
    text-align: center;
    flex-shrink: 0;
}

/* Light Theme overrides for trust pillars and testimonial cards */
[data-theme="light"] .trust-pillar-item {
    background: #FAF7F2 !important;
    border-color: rgba(182, 134, 32, 0.2) !important;
}
[data-theme="light"] .trust-pillar-item .pillar-title {
    color: #1F1914 !important;
}
[data-theme="light"] .trust-pillar-item .pillar-sub {
    color: #6B5D52 !important;
}
[data-theme="light"] .testimonial-card {
    background: #FFFFFF !important;
    border-color: rgba(182, 134, 32, 0.2) !important;
    box-shadow: 0 10px 30px rgba(74, 59, 44, 0.06) !important;
}
[data-theme="light"] .test-quote {
    color: #1F1914 !important;
}
[data-theme="light"] .test-body {
    color: #55483D !important;
}
[data-theme="light"] .test-author-name {
    color: #1F1914 !important;
}
[data-theme="light"] .look-card {
    background: #FFFFFF !important;
    border-color: rgba(182, 134, 32, 0.2) !important;
    box-shadow: 0 8px 24px rgba(74, 59, 44, 0.05) !important;
}
[data-theme="light"] .look-card-title {
    color: #1F1914 !important;
}
[data-theme="light"] .stage-action-btn {
    background: rgba(255, 255, 255, 0.9) !important;
    color: #1F1914 !important;
    border-color: rgba(182, 134, 32, 0.3) !important;
}
[data-theme="light"] .thumb-btn {
    background: #FFFFFF !important;
    border-color: rgba(182, 134, 32, 0.2) !important;
}

/* ==========================================================================
   MASTER PROMPT: Size-wise Independent Quantity Management & Calculation Card
   ========================================================================== */
.atelier-sizes-qty-section {
    margin-bottom: 1.75rem;
    background: var(--detail-card-inner);
    border: 1px solid var(--detail-border);
    border-radius: 16px;
    padding: 1.25rem;
    box-shadow: 0 4px 20px rgba(0, 0, 0, 0.04);
}
.sizes-qty-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    padding-bottom: 0.75rem;
    border-bottom: 1px solid var(--detail-border-subtle);
}
.sizes-qty-title {
    font-size: 0.92rem;
    font-weight: 700;
    color: var(--detail-text-main);
    display: flex;
    align-items: center;
    gap: 8px;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}
.sizes-qty-title i {
    color: var(--detail-gold);
}
.bespoke-guide-link {
    font-size: 0.8rem;
    color: var(--detail-text-gold);
    text-decoration: none;
    font-weight: 600;
    display: inline-flex;
    align-items: center;
    gap: 5px;
    transition: color 0.2s;
}
.bespoke-guide-link:hover {
    color: #ECC880;
    text-decoration: underline;
}
.sizes-qty-list {
    display: flex;
    flex-direction: column;
    gap: 10px;
}
.size-qty-item-card {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding: 10px 14px;
    background: rgba(255, 255, 255, 0.03);
    border: 1.5px solid var(--detail-border-subtle);
    border-radius: 12px;
    transition: all 0.2s ease;
}
[data-theme="light"] .size-qty-item-card {
    background: #FFFFFF;
    border-color: rgba(230, 218, 202, 0.8);
}
.size-qty-item-card:hover {
    border-color: var(--detail-gold);
    box-shadow: 0 4px 14px rgba(182, 134, 32, 0.08);
}
.size-qty-item-card.is-active-qty {
    border-color: var(--detail-gold);
    background: rgba(182, 134, 32, 0.05);
}
.size-qty-item-card.is-out-of-stock {
    opacity: 0.55;
    pointer-events: none;
    filter: grayscale(80%);
}
.size-badge-pill {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: linear-gradient(135deg, #1A120B 0%, #2A1D13 100%);
    color: #ECC880;
    font-weight: 800;
    font-size: 0.95rem;
    display: flex;
    align-items: center;
    justify-content: center;
    border: 1px solid rgba(197, 160, 89, 0.4);
    box-shadow: 0 2px 6px rgba(0, 0, 0, 0.2);
    flex-shrink: 0;
}
[data-theme="light"] .size-badge-pill {
    background: linear-gradient(135deg, #FBF4E4 0%, #EBD5A7 100%);
    color: #6D4C15;
    border-color: #DFC79E;
}
.size-stock-info {
    flex: 1;
    display: flex;
    flex-direction: column;
    gap: 2px;
    min-width: 0;
}
.size-stock-label {
    font-size: 0.86rem;
    font-weight: 600;
    color: var(--detail-text-main);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}
.stock-tag-pill {
    font-size: 0.72rem;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 4px;
    width: fit-content;
}
.stock-tag-pill.in-stock {
    color: #10B981;
}
.stock-tag-pill.low-stock {
    color: #F59E0B;
}
.stock-tag-pill.out-of-stock {
    color: #EF4444;
}
.size-unit-price {
    font-size: 0.88rem;
    color: var(--detail-text-muted);
    font-weight: 600;
    min-width: 60px;
    text-align: right;
    font-variant-numeric: tabular-nums;
}
.size-stepper-control {
    display: inline-flex;
    align-items: center;
    gap: 0;
    background: var(--detail-card-inner);
    border: 1.5px solid var(--detail-border);
    border-radius: 30px;
    padding: 3px 6px;
    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);
}
[data-theme="light"] .size-stepper-control {
    background: #FAF6F0;
    border-color: #DCCFBF;
}
.stepper-btn {
    width: 28px;
    height: 28px;
    border-radius: 50%;
    border: none;
    background: transparent;
    color: var(--detail-text-main);
    font-size: 0.85rem;
    font-weight: 700;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
}
.stepper-btn:hover:not(:disabled) {
    background: var(--detail-gold);
    color: #1A120B;
}
.stepper-btn:disabled {
    opacity: 0.3;
    cursor: not-allowed;
}
.stepper-value {
    min-width: 26px;
    text-align: center;
    font-size: 0.95rem;
    font-weight: 800;
    color: var(--detail-text-main);
    font-variant-numeric: tabular-nums;
}
.size-subtotal-display {
    font-size: 0.95rem;
    font-weight: 800;
    color: var(--detail-text-gold);
    min-width: 75px;
    text-align: right;
    font-variant-numeric: tabular-nums;
}

/* Dynamic Order Calculation Breakdown Card */
.dynamic-calculation-card {
    margin-top: 1.25rem;
    padding: 1.1rem;
    background: rgba(0, 0, 0, 0.25);
    border: 1px solid var(--detail-border-subtle);
    border-radius: 14px;
}
[data-theme="light"] .dynamic-calculation-card {
    background: #FAF7F2;
    border-color: rgba(182, 134, 32, 0.25);
}
.calc-header-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.85rem;
}
.calc-title {
    font-size: 0.85rem;
    font-weight: 800;
    text-transform: uppercase;
    letter-spacing: 0.08em;
    color: var(--detail-text-main);
    display: flex;
    align-items: center;
    gap: 6px;
}
.calc-units-badge {
    font-size: 0.74rem;
    font-weight: 800;
    background: rgba(182, 134, 32, 0.15);
    color: var(--detail-text-gold);
    padding: 3px 10px;
    border-radius: 50px;
    border: 1px solid rgba(182, 134, 32, 0.35);
}
.calc-breakdown-list {
    min-height: 28px;
    margin-bottom: 0.75rem;
}
.empty-selection-note {
    font-size: 0.82rem;
    color: var(--detail-text-muted);
    font-style: italic;
}
.calc-chips-flex {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
}
.calc-item-chip {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    font-size: 0.78rem;
    background: var(--detail-card-inner);
    border: 1px solid var(--detail-border);
    padding: 4px 10px;
    border-radius: 8px;
    color: var(--detail-text-main);
    box-shadow: 0 1px 4px rgba(0, 0, 0, 0.04);
}
.calc-item-chip strong {
    color: var(--detail-text-gold);
}
.calc-totals-divider {
    height: 1px;
    background: var(--detail-border-subtle);
    margin: 0.75rem 0;
}
.calc-totals-row {
    display: grid;
    grid-template-columns: 1fr 1fr 1.3fr;
    gap: 10px;
    align-items: center;
}
.totals-col {
    display: flex;
    flex-direction: column;
    gap: 2px;
}
.totals-label {
    font-size: 0.72rem;
    text-transform: uppercase;
    color: var(--detail-text-muted);
    letter-spacing: 0.05em;
    font-weight: 600;
}
.totals-val {
    font-size: 0.95rem;
    font-weight: 700;
    color: var(--detail-text-main);
    font-variant-numeric: tabular-nums;
}
.totals-val.shipping-free {
    color: #10B981;
    font-weight: 700;
}
.totals-col.grand-col {
    text-align: right;
}
.totals-val.grand-val {
    font-size: 1.25rem;
    font-weight: 900;
    color: var(--detail-text-gold);
    font-family: 'Playfair Display', Georgia, serif;
}

/* Luxury Specifications Table matching Image 6 */
.atelier-specs-table-card {
    margin-bottom: 1.75rem;
    background: var(--detail-card-inner);
    border: 1px solid var(--detail-border-subtle);
    border-radius: 14px;
    padding: 1rem 1.25rem;
}
.specs-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 12px 20px;
}
.spec-item {
    display: flex;
    flex-direction: column;
    gap: 2px;
}
.spec-label {
    font-size: 0.72rem;
    text-transform: uppercase;
    color: var(--detail-text-muted);
    font-weight: 700;
    letter-spacing: 0.06em;
}
.spec-value {
    font-size: 0.84rem;
    font-weight: 600;
    color: var(--detail-text-main);
}

/* Flying Product Image Arc Animation to Header Basket */
.flying-cart-item {
    position: fixed;
    z-index: 9999999;
    pointer-events: none;
    border-radius: 16px;
    border: 2px solid #C5A059;
    box-shadow: 0 12px 35px rgba(0, 0, 0, 0.4), 0 0 25px rgba(197, 160, 89, 0.4);
    object-fit: cover;
    transition: all 0.85s cubic-bezier(0.2, 0.9, 0.3, 1.2);
}

/* Header Cart Count Bounce */
@keyframes cartBounce {
    0% { transform: scale(1); }
    40% { transform: scale(1.6); }
    70% { transform: scale(0.9); }
    100% { transform: scale(1); }
}
.cart-badge-bounce {
    animation: cartBounce 0.5s ease-out;
}

/* Floating Luxury Toast Confirmation */
.atelier-luxury-cart-toast {
    position: fixed;
    bottom: 30px;
    right: 30px;
    z-index: 9999999;
    background: linear-gradient(135deg, #140E0A 0%, #20160F 100%);
    border: 1.5px solid #C5A059;
    border-radius: 18px;
    padding: 16px 22px;
    color: #FAF5EE;
    box-shadow: 0 16px 45px rgba(0, 0, 0, 0.6), 0 0 20px rgba(197, 160, 89, 0.25);
    display: flex;
    align-items: center;
    gap: 14px;
    animation: slideInToast 0.4s cubic-bezier(0.16, 1, 0.3, 1);
    max-width: 380px;
}
@keyframes slideInToast {
    from { opacity: 0; transform: translateY(20px) scale(0.95); }
    to { opacity: 1; transform: translateY(0) scale(1); }
}
.toast-icon-circle {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: rgba(197, 160, 89, 0.15);
    border: 1px solid #C5A059;
    color: #ECC880;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.3rem;
    flex-shrink: 0;
}
.toast-body-text {
    flex: 1;
}
.toast-title {
    font-weight: 700;
    font-size: 0.92rem;
    color: #FFFFFF;
    margin-bottom: 2px;
}
.toast-sub {
    font-size: 0.78rem;
    color: #A99784;
}
.toast-view-btn {
    background: #C5A059;
    color: #140E0A;
    font-size: 0.76rem;
    font-weight: 800;
    padding: 6px 14px;
    border-radius: 50px;
    text-decoration: none;
    white-space: nowrap;
    transition: background 0.2s;
}
.toast-view-btn:hover {
    background: #E4BE71;
}

@media (max-width: 768px) {
    .calc-totals-row {
        grid-template-columns: 1fr 1fr;
        gap: 12px;
    }
    .totals-col.grand-col {
        grid-column: span 2;
        text-align: left;
        padding-top: 6px;
        border-top: 1px dashed var(--detail-border-subtle);
    }
    .specs-grid {
        grid-template-columns: 1fr;
        gap: 10px;
    }
    .size-qty-item-card {
        flex-wrap: wrap;
    }
    .size-unit-price {
        display: none;
    }
}

</style>

<div class="product-detail-shell">
    <div class="container">
        
        <!-- Breadcrumb & Archive Top Navigation -->
        <div class="detail-breadcrumb-bar">
            <div class="detail-breadcrumb-links">
                <a href="<?= base_url('client/index.php') ?>">Home</a>
                <span>/</span>
                <a href="<?= base_url('client/products.php') ?>">Collections</a>
                <span>/</span>
                <span style="color: var(--detail-text-gold);"><?= e($pName) ?></span>
            </div>
            <div class="detail-edition-pill">
                <i class="fas fa-gem" style="color: #ECC880;"></i>
                <span>Atelier Vault Archive &bull; Heritage 2026</span>
            </div>
        </div>

        <!-- ==========================================================================
             1. PRODUCT HERO STAGE (Showcase & Atelier Dossier)
             ========================================================================== -->
        <div class="product-hero-grid">
            <!-- Left: Multi-view Thumbnails & Main Stage -->
            <div class="showcase-left-wrap">
                <div class="thumbnail-strip">
                    <?php foreach ($gallery as $idx => $gImg): ?>
                        <button type="button" class="thumb-btn <?= $idx === 0 ? 'active' : '' ?>" onclick="switchStageImage('<?= e($gImg) ?>', this)">
                            <img src="<?= e($gImg) ?>" alt="<?= e($pName) ?>">
                        </button>
                    <?php endforeach; ?>
                </div>

                <div class="main-stage-container">
                    <!-- Floating badge removed for cleaner UI -->
                    <img src="<?= e($imgMain) ?>" id="mainStageImg" class="main-stage-img" alt="<?= e($pName) ?>" onerror="if(this.src!=='<?= asset('assets/images/kurti.jpg') ?>'){this.src='<?= asset('assets/images/kurti.jpg') ?>';}">
                    
                    <div class="stage-floating-actions">
                        <button type="button" class="stage-action-btn" onclick="toggleZoom()" title="Inspect Fabric Weave">
                            <i class="fas fa-search-plus"></i>
                        </button>
                        <button type="button" class="stage-action-btn" onclick="toggleWishlist('<?= e($product['id'] ?? '') ?>', this, {name: '<?= e(addslashes($pName)) ?>', price: <?= (float)($product['price'] ?? 0) ?>, image: '<?= e($imgMain) ?>', url: window.location.href})" title="Save to Salon Vault">
                            <i class="far fa-heart"></i>
                        </button>
                    </div>
                </div>
            </div>

            <!-- Right: Luxury Atelier Purchase Dossier -->
            <div class="atelier-dossier-card">
                <div class="atelier-badge-row">
                    <div class="atelier-status-tag">
                        <span class="provenance-chip" style="background: rgba(182, 134, 32, 0.12); border: 1px solid rgba(182, 134, 32, 0.35); padding: 3px 10px; border-radius: 50px; font-weight: 800; font-size: 0.7rem; letter-spacing: 0.1em;">
                            HANDLOOM &bull; <?= strtoupper(e($product['origin'] ?? 'PATAN HERITAGE')) ?>
                        </span>
                    </div>
                    <div class="atelier-vault-id" style="font-size: 0.74rem; color: var(--detail-text-muted); font-family: monospace;">SKU: <?= e($product['sku'] ?? ('TT-' . strtoupper(substr(md5($pName), 0, 7)))) ?></div>
                </div>

                <h1 class="atelier-product-title"><?= e($pName) ?></h1>

                <div class="atelier-stars-row">
                    <span>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                        <i class="fas fa-star"></i>
                    </span>
                    <strong>5.0</strong>
                    <span class="verified-patrons">&bull; Verified Royal Patrons Archive</span>
                </div>

                <!-- Price Box -->
                <div class="atelier-price-box">
                    <div style="display: flex; align-items: baseline; gap: 10px; flex-wrap: wrap;">
                        <span class="price-main-val" id="displayActivePrice">₹<?= number_format($activePrice) ?></span>
                        <span class="price-mrp-val" id="displayActiveMrp">₹<?= number_format(round($activePrice * 1.35)) ?></span>
                        <span style="font-size: 0.75rem; color: #10B981; font-weight: 800; text-transform: uppercase; background: rgba(16, 185, 129, 0.12); padding: 2px 8px; border-radius: 4px;">Inclusive of all taxes</span>
                    </div>
                    <div class="atelier-klarna-sub">
                        Artisanal Value &bull; Or split into 3 interest-free installments of <strong id="displayInstallmentVal">₹<?= number_format(round($activePrice / 3)) ?></strong>
                    </div>
                </div>

                <!-- Artisanal Craft Narrative / Description from Design Reference -->
                <div class="atelier-narrative-box" style="margin-bottom: 1.5rem; padding: 12px 16px; background: var(--detail-card-inner); border-left: 3px solid var(--detail-gold); border-radius: 0 12px 12px 0;">
                    <p class="atelier-artisan-desc" style="font-size: 0.88rem; color: var(--detail-text-muted); line-height: 1.6; margin: 0;">
                        <?= !empty($product['description']) ? nl2br(e($product['description'])) : 'Woven over six weeks by master artisans in Patan using pure heritage silk and antique zari. Features geometric Navratna motifs, royal handloom drape, and bespoke internal tailoring margin.' ?>
                    </p>
                </div>

                <!-- Product Highlights Section -->
                <?php if (!empty($highlights)): ?>
                <div class="atelier-highlights-section" style="margin-bottom: 1.75rem;">
                    <div class="section-mini-heading">
                        <span>Product Highlights &amp; Key Features</span>
                        <span style="color: var(--detail-text-gold);"><i class="fas fa-certificate"></i> Verified Quality</span>
                    </div>
                    <div class="product-highlights-chips-grid">
                        <?php foreach ($highlights as $hlIdx => $hlText): 
                            $hlIcons = ['fas fa-shield-halved', 'fas fa-feather-pointed', 'fas fa-gem', 'fas fa-tshirt', 'fas fa-soap', 'fas fa-seedling'];
                            $hlIcon = $hlIcons[$hlIdx % count($hlIcons)];
                        ?>
                            <div class="highlight-chip-pill">
                                <i class="<?= $hlIcon ?> hl-icon"></i>
                                <span><?= e($hlText) ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Dynamic Image-First Product Variant Selector from MongoDB Atlas -->
                <?php if (!empty($variants)): 
                    $hasImageVariants = false;
                    foreach ($variants as $v) {
                        if ($v['type'] === 'image') {
                            $hasImageVariants = true;
                            break;
                        }
                    }
                ?>
                <div class="atelier-variants-section">
                    <div class="section-mini-heading">
                        <span><?= $hasImageVariants ? 'Select Variant / Edition' : 'Palette &amp; Finishes' ?></span>
                        <span id="selectedVariantLabel" style="color: var(--detail-text-gold); font-weight: 600;"><?= e($initialVariantName) ?></span>
                    </div>
                    <div class="variants-selector-flex">
                        <?php foreach ($variants as $idx => $v): ?>
                            <?php if ($v['type'] === 'image'): ?>
                                <!-- CASE A & CASE C: Actual Uploaded Variant Image Thumbnail -->
                                <button type="button" 
                                        class="atelier-variant-thumb <?= $idx === 0 ? 'active' : '' ?>"
                                        title="<?= e($v['name']) ?>"
                                        data-variant-idx="<?= $idx ?>"
                                        data-variant-name="<?= e($v['name']) ?>"
                                        data-variant-img="<?= e($v['image']) ?>"
                                        data-variant-hex="<?= e($v['hex']) ?>"
                                        data-variant-gallery="<?= htmlspecialchars(json_encode($v['gallery'] ?? []), ENT_QUOTES, 'UTF-8') ?>"
                                        data-variant-sizes="<?= htmlspecialchars(json_encode($v['sizes'] ?? []), ENT_QUOTES, 'UTF-8') ?>"
                                        onclick="selectProductVariant(this)">
                                    <img src="<?= e($v['image']) ?>" alt="<?= e($v['name']) ?>" class="variant-thumb-img" loading="lazy">
                                    <span class="variant-thumb-name-tooltip"><?= e($v['name']) ?></span>
                                </button>
                            <?php elseif ($v['type'] === 'color'): ?>
                                <!-- CASE B: Database Color Swatch -->
                                <button type="button" 
                                        class="atelier-color-dot <?= $idx === 0 ? 'active' : '' ?>" 
                                        style="background: <?= e($v['hex']) ?>;" 
                                        title="<?= e($v['name'] ?: $v['hex']) ?>"
                                        data-variant-idx="<?= $idx ?>"
                                        data-variant-name="<?= e($v['name'] ?: $v['hex']) ?>"
                                        data-variant-img=""
                                        data-variant-hex="<?= e($v['hex']) ?>"
                                        data-variant-gallery="<?= htmlspecialchars(json_encode($v['gallery'] ?? []), ENT_QUOTES, 'UTF-8') ?>"
                                        data-variant-sizes="<?= htmlspecialchars(json_encode($v['sizes'] ?? []), ENT_QUOTES, 'UTF-8') ?>"
                                        onclick="selectProductVariant(this)">
                                </button>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                    <div id="stockLimitBanner" class="lux-stock-alert" role="status" aria-live="polite">
                        <i class="fas fa-exclamation-triangle"></i>
                        <span id="stockLimitMsg">Maximum available stock reached.</span>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Size-wise Independent Quantity Management (Master Prompt Requirement) -->
                <div class="atelier-sizes-qty-section" id="sizeWiseQtySection">
                    <div class="sizes-qty-header">
                        <div class="sizes-qty-title">
                            <i class="fas fa-cut"></i> Tailoring &amp; Size Quantities
                        </div>
                        <a href="javascript:void(0)" onclick="openSizeGuide()" class="bespoke-guide-link">
                            <i class="fas fa-ruler-combined"></i> View Bespoke Guide
                        </a>
                    </div>
                    
                    <div class="sizes-qty-list">
                        <?php foreach ($sizes as $idx => $s): 
                            $sPrice = $sizePriceMap[$s] ?? $basePrice;
                            $sUpper = strtoupper(trim($s));
                            $sStock = isset($sizeStockMap[$sUpper]) ? $sizeStockMap[$sUpper] : $globalProductStock;
                            $isOut = ($sStock <= 0);
                            $isLowStock = ($sStock > 0 && $sStock < 5);
                        ?>
                        <div class="size-qty-item-card <?= $isOut ? 'is-out-of-stock' : '' ?>" id="sizeCard_<?= e($s) ?>" data-size="<?= e($s) ?>" data-price="<?= $sPrice ?>" data-stock="<?= $sStock ?>">
                            <div class="size-badge-pill"><?= e($s) ?></div>
                            <div class="size-stock-info">
                                <span class="size-stock-label">Standard Fit (<?= e($s) ?>)</span>
                                <?php if ($isOut): ?>
                                    <span class="stock-tag-pill out-of-stock"><i class="fas fa-times-circle"></i> Out of Stock</span>
                                <?php elseif ($isLowStock): ?>
                                    <span class="stock-tag-pill low-stock"><i class="fas fa-exclamation-triangle"></i> Low Stock (<?= $sStock ?> in vault)</span>
                                <?php else: ?>
                                    <span class="stock-tag-pill in-stock"><i class="fas fa-check-circle"></i> <?= $sStock ?> in vault</span>
                                <?php endif; ?>
                            </div>
                            <div class="size-unit-price">
                                ₹<?= number_format($sPrice) ?>
                            </div>
                            <div class="size-stepper-control">
                                <button type="button" 
                                        class="stepper-btn btn-minus" 
                                        onclick="adjustSizeQuantity('<?= e(addslashes($s)) ?>', -1)" 
                                        id="btnMinus_<?= e($s) ?>" 
                                        disabled
                                        title="Decrease quantity for size <?= e($s) ?>">
                                    <i class="fas fa-minus"></i>
                                </button>
                                <input type="text"
                                       inputmode="numeric"
                                       class="stepper-value stepper-value-input"
                                       id="qtyVal_<?= e($s) ?>"
                                       value=""
                                       placeholder="Enter quantity"
                                       aria-label="Enter quantity for size <?= e($s) ?>"
                                       oninput="handleSizeQuantityInput('<?= e(addslashes($s)) ?>', this)"
                                       <?= $isOut ? 'disabled' : '' ?>
                                       style="width: 108px; text-align: center; background: transparent; border: none; outline: none; color: inherit; font-weight: 700; font-size: 0.82rem;">
                                <button type="button" 
                                        class="stepper-btn btn-plus" 
                                        onclick="adjustSizeQuantity('<?= e(addslashes($s)) ?>', 1)" 
                                        id="btnPlus_<?= e($s) ?>" 
                                        <?= $isOut ? 'disabled' : '' ?>
                                        title="Increase quantity for size <?= e($s) ?>">
                                    <i class="fas fa-plus"></i>
                                </button>
                            </div>
                            <div class="size-subtotal-display" id="subtotalVal_<?= e($s) ?>">
                                ₹0
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    <div id="stockLimitBanner" class="lux-stock-alert" role="status" aria-live="polite">
                        <i class="fas fa-exclamation-triangle"></i>
                        <span id="stockLimitMsg">Maximum available stock reached.</span>
                    </div>

                    <!-- Live Dynamic Calculation Breakdown Card -->
                    <div class="dynamic-calculation-card" id="dynamicCalcCard">
                        <div class="calc-header-row">
                            <span class="calc-title"><i class="fas fa-calculator" style="color: var(--detail-text-gold);"></i> Order Breakdown</span>
                            <span class="calc-units-badge" id="totalUnitsBadge">0 Pieces Selected</span>
                        </div>
                        <div class="calc-breakdown-list" id="calcBreakdownList">
                            <div class="empty-selection-note">Select quantities above using [+] and [&minus;] to configure your order.</div>
                        </div>
                        <div class="calc-totals-divider"></div>
                        <div class="calc-totals-row">
                            <div class="totals-col">
                                <span class="totals-label">Subtotal</span>
                                <span class="totals-val" id="calcSubtotalVal">₹0</span>
                            </div>
                            <div class="totals-col">
                                <span class="totals-label">Insured Shipping</span>
                                <span class="totals-val shipping-free" id="calcShippingVal">Complimentary</span>
                            </div>
                            <div class="totals-col grand-col">
                                <span class="totals-label">Grand Total</span>
                                <span class="totals-val grand-val" id="calcGrandTotalVal">₹0</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Primary CTA: Express Bespoke Checkout + Wishlist -->
                <div class="cta-buttons-block" style="display: flex; gap: 12px; align-items: stretch; margin-bottom: 1.5rem;">
                    <button type="button" id="expressCheckoutBtn" onclick="expressBespokeCheckout()" class="btn-gold-couture" style="flex: 1; display: flex; align-items: center; justify-content: center; gap: 10px;">
                        <i class="fas fa-bolt"></i> <span id="btnMainCtaText">Express Bespoke Checkout</span> &bull; <span id="btnPriceLabel">₹<?= number_format($activePrice) ?></span>
                    </button>
                    <button type="button" class="stage-action-btn" onclick="toggleWishlist('<?= e($product['id'] ?? '') ?>', this, {name: '<?= e(addslashes($pName)) ?>', price: <?= (float)($product['price'] ?? 0) ?>, image: '<?= e($imgMain) ?>', url: window.location.href})" title="Save to Salon Vault" style="width: 54px; height: auto; border-radius: 999px; border: 1.5px solid var(--detail-border); background: var(--detail-card-inner); color: var(--detail-text-gold); font-size: 1.3rem;">
                        <i class="far fa-heart"></i>
                    </button>
                </div>

                <!-- Luxury Specifications Table matching Image 6 -->
                <div class="atelier-specs-table-card">
                    <div class="specs-grid">
                        <div class="spec-item">
                            <span class="spec-label">Fabric</span>
                            <span class="spec-value"><?= e($product['fabric'] ?? '100% Pure Mulberry Silk / Handloom') ?></span>
                        </div>
                        <div class="spec-item">
                            <span class="spec-label">Craft Technique</span>
                            <span class="spec-value"><?= e($product['craft'] ?? 'Heritage Hand-Woven Antique Zari') ?></span>
                        </div>
                        <div class="spec-item">
                            <span class="spec-label">Delivery</span>
                            <span class="spec-value">5-7 Business Days (Complimentary)</span>
                        </div>
                        <div class="spec-item">
                            <span class="spec-label">Bespoke Fit</span>
                            <span class="spec-value">4cm Internal Salon Seam Margin</span>
                        </div>
                    </div>
                </div>

                <!-- Trust Guarantees -->
                <div class="atelier-trust-pillars">
                    <div class="trust-pillar-item">
                        <i class="fas fa-medal"></i>
                        <div class="pillar-title">Pure Handloom</div>
                        <div class="pillar-sub">Authentic Zari Weave</div>
                    </div>
                    <div class="trust-pillar-item">
                        <i class="fas fa-truck-moving"></i>
                        <div class="pillar-title">Complimentary</div>
                        <div class="pillar-sub">Insured White-Glove Ship</div>
                    </div>
                    <div class="trust-pillar-item">
                        <i class="fas fa-history"></i>
                        <div class="pillar-title">7-Day Exchange</div>
                        <div class="pillar-sub">Bespoke Fitting Guarantee</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- ==========================================================================
             3. COMPLETE THE GOLDEN LOOK
             ========================================================================== -->
        <?php if (!empty($relatedPieces)): ?>
        <div class="complete-look-section">
            <div class="look-section-top">
                <div>
                    <div class="gold-section-tag">Limited Salon Pairings</div>
                    <h2 class="look-title">Complete The Golden Look</h2>
                </div>
            </div>

            <div class="look-grid">
                <?php foreach ($relatedPieces as $rp): 
                    $rpImg = !empty($rp['image_url']) ? asset($rp['image_url']) : asset('assets/images/kurti.jpg');
                    $rpSlug = $rp['slug'] ?? strtolower(str_replace(' ', '-', $rp['name']));
                    $rpUrl = base_url('client/product-details.php?slug=' . urlencode($rpSlug));
                ?>
                    <a href="<?= $rpUrl ?>" class="look-card">
                        <div class="look-card-img-wrap">
                            <img src="<?= e($rpImg) ?>" alt="<?= e($rp['name']) ?>" loading="lazy">
                        </div>
                        <div class="look-card-body">
                            <span class="look-card-dept">Atelier Selection</span>
                            <h3 class="look-card-title"><?= e(ucwords($rp['name'])) ?></h3>
                            <div class="look-card-price">₹<?= number_format((float)($rp['price'] ?? 0)) ?></div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- ==========================================================================
             4. DISCERNING TESTIMONIALS
             ========================================================================== -->
        <div class="testimonials-section">
            <div class="testimonials-header">
                <div>
                    <div class="gold-section-tag">Patron Critiques</div>
                    <h2 class="look-title">Discerning Testimonials</h2>
                </div>
                <div style="font-size: 1.15rem; font-weight: 800; color: var(--detail-text-gold);">
                    4.98 / 5.0 <span style="font-size: 0.75rem; color: var(--detail-text-muted); font-weight: 400; text-transform: uppercase;">Based on 240+ Verified Vault Collections</span>
                </div>
            </div>

            <div class="testimonials-grid">
                <div class="testimonial-card">
                    <div>
                        <div class="test-stars">
                            <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                        </div>
                        <div class="test-quote">"A master work of wearable royal prestige."</div>
                        <div class="test-body">The drape on this handcrafted piece is truly divine. The 24-k gold thread weaves catch the ballroom lighting without being ostentatious.</div>
                    </div>
                    <div class="test-author-box">
                        <div class="test-author-initial">G</div>
                        <div>
                            <div class="test-author-name">Genevieve K.</div>
                            <div class="test-author-loc">Verified Patron &bull; Paris</div>
                        </div>
                    </div>
                </div>

                <div class="testimonial-card">
                    <div>
                        <div class="test-stars">
                            <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                        </div>
                        <div class="test-quote">"Bespoke adjustments in Zurich were effortless."</div>
                        <div class="test-body">Incredible handloom heritage. The internal seam room allowed my master tailor to adjust the silhouette seamlessly. Outstanding service.</div>
                    </div>
                    <div class="test-author-box">
                        <div class="test-author-initial">L</div>
                        <div>
                            <div class="test-author-name">Luc D.</div>
                            <div class="test-author-loc">Verified Patron &bull; Zurich</div>
                        </div>
                    </div>
                </div>

                <div class="testimonial-card">
                    <div>
                        <div class="test-stars">
                            <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                        </div>
                        <div class="test-quote">"Unmatched presence at our gala evening."</div>
                        <div class="test-body">I have acquired garments from Milan and London, but Thread &amp; Tale's craftsmanship holds a regal soul and presence unmatched anywhere.</div>
                    </div>
                    <div class="test-author-box">
                        <div class="test-author-initial">B</div>
                        <div>
                            <div class="test-author-name">Bhavini P.</div>
                            <div class="test-author-loc">Verified Patron &bull; London</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>
</div>

<script>
// Global State for active size, color and price
let currentSelectedPrice = <?= (float)$activePrice ?>;
let currentSelectedSize = '<?= addslashes($initialSelectedSize) ?>';
let currentSelectedColor = '<?= addslashes($initialVariantName) ?>';
let currentMainImgUrl = '<?= e($initialVariantImage) ?>';

// Switch Stage Image when clicking thumbnails
function switchStageImage(src, btn) {
    var main = document.getElementById('mainStageImg');
    if (main) {
        main.style.opacity = '0.5';
        setTimeout(function() {
            main.src = src;
            main.style.opacity = '1';
        }, 150);
    }
    document.querySelectorAll('.thumb-btn').forEach(function(b) { b.classList.remove('active'); });
    if (btn) btn.classList.add('active');
    currentMainImgUrl = src;
}

// Dynamic Image-Based Variant Selection System
function selectProductVariant(elem) {
    // 1. Manage Active Class across all variant buttons
    document.querySelectorAll('.atelier-variant-thumb, .atelier-color-dot').forEach(function(el) {
        el.classList.remove('active');
    });
    elem.classList.add('active');

    // 2. Extract Variant Metadata
    var vName = elem.getAttribute('data-variant-name') || 'Standard Edition';
    var vImg = (elem.getAttribute('data-variant-img') || '').trim();
    var vHex = (elem.getAttribute('data-variant-hex') || '').trim();
    var vGalleryRaw = elem.getAttribute('data-variant-gallery') || '';
    var vSizesRaw = elem.getAttribute('data-variant-sizes') || '';

    currentSelectedColor = vName;
    var label = document.getElementById('selectedVariantLabel') || document.getElementById('selectedColorLabel');
    if (label) label.innerText = vName;

    // 3. Multi-View Gallery update if variant has gallery
    var galImgs = [];
    try {
        if (vGalleryRaw) galImgs = JSON.parse(vGalleryRaw);
    } catch(e) {}

    if (Array.isArray(galImgs) && galImgs.length > 0) {
        var strip = document.querySelector('.thumbnail-strip');
        if (strip) {
            strip.innerHTML = '';
            galImgs.forEach(function(gUrl, gIdx) {
                var btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'thumb-btn' + (gIdx === 0 ? ' active' : '');
                btn.onclick = function() { switchStageImage(gUrl, btn); };
                btn.innerHTML = '<img src="' + gUrl + '" alt="' + vName + ' View ' + (gIdx + 1) + '">';
                strip.appendChild(btn);
            });
        }
    }

    // 4. Update Main Stage Image
    var main = document.getElementById('mainStageImg');
    if (main) {
        main.style.transition = 'opacity 0.2s ease, filter 0.25s ease';
        main.style.opacity = '0.5';

        if (vImg && vImg !== '') {
            // CASE A & CASE C: Actual Uploaded Variant Image
            var testImg = new Image();
            testImg.onload = function() {
                main.style.filter = 'none';
                main.src = vImg;
                main.style.opacity = '1';
                currentMainImgUrl = vImg;
            };
            testImg.onerror = function() {
                main.src = currentMainImgUrl || '<?= e($imgMain) ?>';
                main.style.opacity = '1';
                if (vHex) fallbackCssRecolor(main, vHex);
            };
            testImg.src = vImg;
        } else if (vHex) {
            // CASE B: Dynamic AI Recoloring for saved color swatch
            const pSlug = '<?= e($slug ?? "") ?>';
            const pId = '<?= e($product["id"] ?? "") ?>';
            
            fetch('<?= base_url("api/products/recolor.php") ?>', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({
                    slug: pSlug,
                    product_id: pId,
                    target_hex: vHex,
                    color_name: vName
                })
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data && data.success && data.image_url) {
                    const recoloredUrl = '<?= base_url() ?>/' + data.image_url.replace(/^\.\.\//, '').replace(/^\//, '');
                    var tImg = new Image();
                    tImg.onload = function() {
                        main.style.filter = 'none';
                        main.src = recoloredUrl;
                        main.style.opacity = '1';
                        currentMainImgUrl = recoloredUrl;
                    };
                    tImg.onerror = function() {
                        main.src = currentMainImgUrl || '<?= e($imgMain) ?>';
                        main.style.opacity = '1';
                        fallbackCssRecolor(main, vHex);
                    };
                    tImg.src = recoloredUrl;
                } else {
                    main.src = currentMainImgUrl || '<?= e($imgMain) ?>';
                    main.style.opacity = '1';
                    fallbackCssRecolor(main, vHex);
                }
            })
            .catch(function(err) {
                main.src = currentMainImgUrl || '<?= e($imgMain) ?>';
                main.style.opacity = '1';
                fallbackCssRecolor(main, vHex);
            });
        }
    }

    // 5. Update Variant-Specific Sizes & Stock if defined
    if (vSizesRaw) {
        try {
            var vSizes = JSON.parse(vSizesRaw);
            if (vSizes && typeof vSizes === 'object' && Object.keys(vSizes).length > 0) {
                document.querySelectorAll('.atelier-size-pill').forEach(function(pill) {
                    var sVal = pill.getAttribute('data-size');
                    if (sVal) {
                        var upperS = sVal.toUpperCase();
                        var hasSize = vSizes.hasOwnProperty(upperS) || vSizes.hasOwnProperty(sVal);
                        var stockVal = hasSize ? parseInt(vSizes[upperS] || vSizes[sVal] || 0) : 0;
                        if (!hasSize || stockVal < 5) {
                            pill.classList.add('disabled-low-stock');
                            pill.disabled = true;
                            pill.title = 'Size ' + sVal + ' is out of stock in this variant';
                        } else {
                            pill.classList.remove('disabled-low-stock');
                            pill.disabled = false;
                            pill.removeAttribute('title');
                        }
                    }
                });
            }
        } catch(e) {}
    }
}

// Backward-compatible alias
function selectAtelierColor(dot) {
    selectProductVariant(dot);
}

function fallbackCssRecolor(main, colorHex) {
    if (!main) return;
    const hex = (colorHex || '').toLowerCase().trim();
    if (hex.includes('#b626c9') || hex.includes('purple') || hex.includes('#cf00eb') || hex.includes('#8b5cf6')) {
        main.style.filter = 'hue-rotate(270deg) saturate(1.4)';
    } else if (hex.includes('#1bda64') || hex.includes('green') || hex.includes('#10b981') || hex.includes('#059669')) {
        main.style.filter = 'hue-rotate(130deg) saturate(1.35) contrast(1.05)';
    } else if (hex.includes('#df1f11') || hex.includes('#ef4444') || hex.includes('red')) {
        main.style.filter = 'none';
    } else if (hex.includes('#000000') || hex.includes('black') || hex.includes('#111111') || hex.includes('#1f1914')) {
        main.style.filter = 'grayscale(100%) brightness(0.4) contrast(1.35)';
    } else if (hex.includes('#3b82f6') || hex.includes('blue') || hex.includes('#1d4ed8')) {
        main.style.filter = 'hue-rotate(215deg) saturate(1.4)';
    } else if (hex.includes('#ffffff') || hex.includes('white')) {
        main.style.filter = 'brightness(1.5) grayscale(80%)';
    } else {
        main.style.filter = 'sepia(40%) saturate(1.2)';
    }
    main.style.opacity = '1';
}


    // =========================================================================
    // SIZE-WISE INDEPENDENT QUANTITY STATE & DYNAMIC CALCULATION
    // =========================================================================
    const availableSizes = <?= json_encode($sizes) ?>;
    const sizePrices = <?= json_encode($sizePriceMap) ?>;
    const sizeStocks = <?= json_encode($sizeStockMap) ?>;
    const sizeQuantities = {};

    // Initialize all sizes empty (NO default quantity = 1)
    availableSizes.forEach(function(s) {
        sizeQuantities[s] = 0;
    });

    function showQuantityValidationError(msg) {
        var stockBanner = document.getElementById('stockLimitBanner');
        var stockMsg = document.getElementById('stockLimitMsg');
        if (stockBanner && stockMsg) {
            stockMsg.textContent = msg;
            stockBanner.style.display = 'flex';
            stockBanner.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }

    function hideQuantityValidationError() {
        var stockBanner = document.getElementById('stockLimitBanner');
        if (stockBanner) stockBanner.style.display = 'none';
    }

    function handleSizeQuantityInput(size, inputEl) {
        var sUpper = String(size).toUpperCase().trim();
        var stock = sizeStocks[sUpper] !== undefined ? sizeStocks[sUpper] : <?= (int)$globalProductStock ?>;
        var raw = String(inputEl.value || '').trim();

        if (raw === '') {
            sizeQuantities[size] = 0;
            hideQuantityValidationError();
            updateSizeRowDOM(size, 0);
            recalculateAllTotals();
            return;
        }

        // Reject decimals, negatives, or non-numeric characters
        if (!/^\d+$/.test(raw)) {
            var cleaned = raw.replace(/[^\d]/g, '');
            inputEl.value = cleaned;
            raw = cleaned;
            showQuantityValidationError('Please enter a valid positive whole number for quantity.');
            if (raw === '') {
                sizeQuantities[size] = 0;
                updateSizeRowDOM(size, 0);
                recalculateAllTotals();
                return;
            }
        }

        var parsed = parseInt(raw, 10);
        if (isNaN(parsed) || parsed <= 0) {
            inputEl.value = '';
            sizeQuantities[size] = 0;
            showQuantityValidationError('Quantity must be at least 1. Zero or negative values are not allowed.');
            updateSizeRowDOM(size, 0);
            recalculateAllTotals();
            return;
        }

        if (parsed > stock) {
            parsed = stock;
            inputEl.value = String(stock);
            showQuantityValidationError('Maximum available stock (' + stock + ' units) reached for size ' + size + '.');
        } else {
            hideQuantityValidationError();
        }

        sizeQuantities[size] = parsed;
        updateSizeRowDOM(size, parsed);
        recalculateAllTotals();
    }

    function updateSizeRowDOM(size, newQty) {
        var qtyEl = document.getElementById('qtyVal_' + size);
        var subEl = document.getElementById('subtotalVal_' + size);
        var minusBtn = document.getElementById('btnMinus_' + size);
        var cardEl = document.getElementById('sizeCard_' + size);
        var unitPrice = sizePrices[size] || <?= (float)$basePrice ?>;

        if (qtyEl && document.activeElement !== qtyEl) {
            qtyEl.value = newQty > 0 ? String(newQty) : '';
        }
        if (subEl) subEl.innerText = '₹' + Math.round(newQty * unitPrice).toLocaleString('en-IN');
        if (minusBtn) minusBtn.disabled = (newQty === 0);
        if (cardEl) {
            if (newQty > 0) cardEl.classList.add('is-active-qty');
            else cardEl.classList.remove('is-active-qty');
        }
    }

    // Update single size quantity independently
    function adjustSizeQuantity(size, delta) {
        var sUpper = String(size).toUpperCase().trim();
        var stock = sizeStocks[sUpper] !== undefined ? sizeStocks[sUpper] : <?= (int)$globalProductStock ?>;
        if (stock <= 0) return;

        var curQty = sizeQuantities[size] || 0;
        var newQty = curQty + delta;
        if (newQty < 0) newQty = 0;
        if (newQty > stock) {
            showQuantityValidationError('Maximum available stock (' + stock + ' units) reached for size ' + size + '.');
            newQty = stock;
        } else {
            hideQuantityValidationError();
        }

        sizeQuantities[size] = newQty;
        var qtyEl = document.getElementById('qtyVal_' + size);
        if (qtyEl) qtyEl.value = newQty > 0 ? String(newQty) : '';
        updateSizeRowDOM(size, newQty);
        recalculateAllTotals();
    }

    // Recalculate Live Formulas, Grand Total & CTA Label
    function recalculateAllTotals() {
        var totalUnits = 0;
        var subtotal = 0;
        var breakdownItems = [];

        availableSizes.forEach(function(s) {
            var qty = sizeQuantities[s] || 0;
            if (qty > 0) {
                var price = sizePrices[s] || <?= (float)$basePrice ?>;
                var rowSub = qty * price;
                totalUnits += qty;
                subtotal += rowSub;
                breakdownItems.push({ size: s, qty: qty, price: price, total: rowSub });
            }
        });

        // 1. Update Breakdown Card
        var unitsBadge = document.getElementById('totalUnitsBadge');
        if (unitsBadge) {
            unitsBadge.innerText = totalUnits + (totalUnits === 1 ? ' Piece Selected' : ' Pieces Selected');
        }

        var breakdownListEl = document.getElementById('calcBreakdownList');
        if (breakdownListEl) {
            if (breakdownItems.length === 0) {
                breakdownListEl.innerHTML = '<div class="empty-selection-note">Select quantities above using [+] and [&minus;] to configure your order.</div>';
            } else {
                var chipsHtml = '<div class="calc-chips-flex">';
                breakdownItems.forEach(function(item) {
                    chipsHtml += '<span class="calc-item-chip">' +
                        '<strong>' + item.size + '</strong> &times; ' + item.qty +
                        ' = ₹' + Math.round(item.total).toLocaleString('en-IN') +
                        '</span>';
                });
                chipsHtml += '</div>';
                breakdownListEl.innerHTML = chipsHtml;
            }
        }

        // 2. Subtotal & Grand Total
        var subtotalEl = document.getElementById('calcSubtotalVal');
        var grandTotalEl = document.getElementById('calcGrandTotalVal');
        var activePriceEl = document.getElementById('displayActivePrice');
        var activeMrpEl = document.getElementById('displayActiveMrp');
        var installmentEl = document.getElementById('displayInstallmentVal');

        var displayTotal = subtotal > 0 ? subtotal : <?= (float)$basePrice ?>;
        var displayMrp = Math.round(displayTotal * 1.35);
        var displayInstallment = Math.round(displayTotal / 3);

        if (subtotalEl) subtotalEl.innerText = '₹' + Math.round(subtotal).toLocaleString('en-IN');
        if (grandTotalEl) grandTotalEl.innerText = '₹' + Math.round(subtotal).toLocaleString('en-IN');

        if (activePriceEl) {
            activePriceEl.style.transform = 'scale(1.05)';
            activePriceEl.innerText = '₹' + Math.round(displayTotal).toLocaleString('en-IN');
            setTimeout(function() { activePriceEl.style.transform = 'scale(1)'; }, 150);
        }
        if (activeMrpEl) activeMrpEl.innerText = '₹' + displayMrp.toLocaleString('en-IN');
        if (installmentEl) installmentEl.innerText = '₹' + displayInstallment.toLocaleString('en-IN');

        // 3. Update CTA Button Label
        var btnPriceLabel = document.getElementById('btnPriceLabel');
        var btnMainCtaText = document.getElementById('btnMainCtaText');
        var addToBagBtn = document.getElementById('addToBagBtn');

        if (btnPriceLabel) {
            if (totalUnits > 0) {
                btnPriceLabel.innerText = '₹' + Math.round(subtotal).toLocaleString('en-IN') + ' (' + totalUnits + ' ' + (totalUnits === 1 ? 'Piece' : 'Pieces') + ')';
            } else {
                btnPriceLabel.innerText = '₹' + Math.round(<?= (float)$basePrice ?>).toLocaleString('en-IN');
            }
        }
        if (btnMainCtaText) {
            btnMainCtaText.innerText = 'Express Bespoke Checkout';
        }
    }

    // Initialize UI on load (keep all quantity inputs visually empty)
    document.addEventListener('DOMContentLoaded', function() {
        availableSizes.forEach(function(s) {
            sizeQuantities[s] = 0;
            var qtyEl = document.getElementById('qtyVal_' + s);
            if (qtyEl) qtyEl.value = '';
            updateSizeRowDOM(s, 0);
        });
        recalculateAllTotals();
    });

    // =========================================================================
    // FLYING PRODUCT IMAGE ARC ANIMATION TO HEADER BAG (GPU translate3d)
    // =========================================================================
    function animateImageToCart(sourceImgEl, callback) {
        var targetIcon = document.getElementById('headerCartIconWrap') || document.querySelector('.header-cart-icon');
        if (!sourceImgEl || !targetIcon) {
            if (callback) callback();
            return;
        }

        var sRect = sourceImgEl.getBoundingClientRect();
        var tRect = targetIcon.getBoundingClientRect();

        var flyer = sourceImgEl.cloneNode(true);
        flyer.classList.add('flying-cart-item');
        flyer.style.width = Math.min(sRect.width, 220) + 'px';
        flyer.style.height = Math.min(sRect.height, 260) + 'px';
        flyer.style.top = (sRect.top + (sRect.height - Math.min(sRect.height, 260)) / 2) + 'px';
        flyer.style.left = (sRect.left + (sRect.width - Math.min(sRect.width, 220)) / 2) + 'px';
        flyer.style.opacity = '0.96';
        flyer.style.transform = 'translate3d(0, 0, 0) scale(1) rotate(0deg)';

        document.body.appendChild(flyer);
        void flyer.offsetWidth;

        var startX = sRect.left + sRect.width / 2;
        var startY = sRect.top + sRect.height / 2;
        var endX = tRect.left + tRect.width / 2;
        var endY = tRect.top + tRect.height / 2;
        var dx = endX - startX;
        var dy = endY - startY;

        flyer.style.transform = 'translate3d(' + dx + 'px, ' + dy + 'px, 0) scale(0.16) rotate(14deg)';
        flyer.style.borderRadius = '50%';
        flyer.style.opacity = '0.15';

        setTimeout(function() {
            flyer.remove();
            targetIcon.classList.remove('basket-glow-bounce');
            void targetIcon.offsetWidth;
            targetIcon.classList.add('basket-glow-bounce');

            var badge = document.getElementById('headerCartCount');
            if (badge) {
                badge.classList.remove('cart-badge-bounce');
                void badge.offsetWidth;
                badge.classList.add('cart-badge-bounce');
            }
            if (callback) callback();
        }, 820);
    }

    // =========================================================================
    // ADD TO LUXURY BAG (BATCH ADD EACH SIZE TO CARTSTORE WITH GUARD)
    // =========================================================================
    var __isAddingToBasket = false;
    function addToLuxuryBag() {
        if (__isAddingToBasket) return;
        var selectedSizes = [];
        var totalUnits = 0;
        var subtotal = 0;

        availableSizes.forEach(function(s) {
            var qty = sizeQuantities[s] || 0;
            if (qty > 0) {
                var price = sizePrices[s] || <?= (float)$basePrice ?>;
                selectedSizes.push({
                    size: s,
                    quantity: qty,
                    price: price
                });
                totalUnits += qty;
                subtotal += (qty * price);
            }
        });

        if (totalUnits === 0) {
            showQuantityValidationError('Please enter a valid positive quantity (at least 1) before adding to cart.');
            return;
        }

        __isAddingToBasket = true;
        var addBtn = document.getElementById('addToBagBtn');
        var ctaText = document.getElementById('btnMainCtaText');
        if (addBtn) addBtn.disabled = true;
        if (ctaText) ctaText.innerHTML = '<i class="fas fa-spinner fa-spin"></i> ADDING...';

        var mainImg = document.getElementById('mainStageImg');
        var productId = '<?= e($product['id'] ?? '') ?>';
        var productName = '<?= addslashes($pName) ?>';
        var productSku = '<?= e($product['sku'] ?? '') ?>';
        var imgUrl = currentMainImgUrl || (mainImg ? mainImg.src : '<?= e($imgMain) ?>');
        var activeColor = currentSelectedColor || 'Standard';

        // Add each size independently to CartStore
        selectedSizes.forEach(function(sz) {
            var item = {
                id: productId,
                name: productName + ' (' + sz.size + ')',
                sku: productSku,
                price: sz.price,
                quantity: sz.quantity,
                size: sz.size,
                color: activeColor,
                image: imgUrl,
                is_checked: true
            };

            if (window.CartStore && typeof window.CartStore.addItem === 'function') {
                window.CartStore.addItem(item);
            } else if (window.CartStore && typeof window.CartStore.getItems === 'function') {
                var items = window.CartStore.getItems();
                var existingIdx = items.findIndex(function(i) {
                    return String(i.id) === String(item.id) &&
                           String(i.size || '').toUpperCase() === String(item.size).toUpperCase() &&
                           String(i.color || '').toLowerCase() === String(item.color).toLowerCase();
                });
                if (existingIdx >= 0) {
                    items[existingIdx].quantity = (parseInt(items[existingIdx].quantity) || 0) + item.quantity;
                } else {
                    items.push(item);
                }
                window.CartStore.saveItems(items);
            }
        });

        // Trigger GPU Flying Image Animation, Success State & Toast
        animateImageToCart(mainImg, function() {
            if (ctaText) ctaText.innerHTML = '<i class="fas fa-check"></i> ADDED TO BASKET';
            showLuxuryCartToast(selectedSizes, totalUnits, subtotal);
            setTimeout(function() {
                if (addBtn) addBtn.disabled = false;
                if (ctaText) ctaText.innerText = 'ADD TO BASKET';
                __isAddingToBasket = false;
            }, 900);
        });
    }

    // Show Luxury Toast
    function showLuxuryCartToast(selectedSizes, totalUnits, subtotal) {
        var existing = document.querySelector('.atelier-luxury-cart-toast');
        if (existing) existing.remove();

        var sizeSummary = selectedSizes.map(function(s) { return s.size + ': ' + s.quantity; }).join(', ');

        var toast = document.createElement('div');
        toast.className = 'atelier-luxury-cart-toast';
        toast.innerHTML = 
            '<div class="toast-icon-circle"><i class="fas fa-shopping-bag"></i></div>' +
            '<div class="toast-body-text">' +
                '<div class="toast-title">Added ' + totalUnits + ' ' + (totalUnits === 1 ? 'Piece' : 'Pieces') + ' to Salon Bag &bull; ₹' + Math.round(subtotal).toLocaleString('en-IN') + '</div>' +
                '<div class="toast-sub">' + sizeSummary + ' | ' + (currentSelectedColor || 'Standard') + '</div>' +
            '</div>' +
            '<a href="<?= base_url('client/cart.php') ?>" class="toast-view-btn">View Bag &rarr;</a>';

        document.body.appendChild(toast);
        setTimeout(function() {
            if (toast && toast.parentElement) {
                toast.style.opacity = '0';
                toast.style.transform = 'translateY(15px)';
                toast.style.transition = 'all 0.3s ease';
                setTimeout(function() { toast.remove(); }, 300);
            }
        }, 4000);
    }

    // Express Bespoke Checkout (Saves exact selected sizes/quantities & proceeds to Checkout)
    function expressBespokeCheckout() {
        var expressBtn = document.getElementById('expressCheckoutBtn');
        var ctaText = document.getElementById('btnMainCtaText');
        var selectedSizes = [];
        var totalUnits = 0;

        availableSizes.forEach(function(s) {
            var qty = sizeQuantities[s] || 0;
            if (qty > 0) {
                var price = sizePrices[s] || <?= (float)$basePrice ?>;
                selectedSizes.push({ size: s, quantity: qty, price: price });
                totalUnits += qty;
            }
        });

        if (totalUnits === 0) {
            showQuantityValidationError('Please enter a valid positive quantity (at least 1) before proceeding to checkout.');
            return;
        }

        if (expressBtn) expressBtn.disabled = true;
        if (ctaText) ctaText.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Preparing Checkout...';

        var mainImg = document.getElementById('mainStageImg');
        var productId = '<?= e($product['id'] ?? '') ?>';
        var productName = '<?= addslashes($pName) ?>';
        var productSku = '<?= e($product['sku'] ?? '') ?>';
        var imgUrl = currentMainImgUrl || (mainImg ? mainImg.src : '<?= e($imgMain) ?>');
        var activeColor = currentSelectedColor || 'Standard';

        selectedSizes.forEach(function(sz) {
            var item = {
                id: productId,
                name: productName + ' (' + sz.size + ')',
                sku: productSku,
                price: sz.price,
                quantity: sz.quantity,
                size: sz.size,
                color: activeColor,
                image: imgUrl,
                is_checked: true
            };

            if (window.CartStore && typeof window.CartStore.addItem === 'function') {
                window.CartStore.addItem(item);
            } else if (window.CartStore && typeof window.CartStore.getItems === 'function') {
                var items = window.CartStore.getItems();
                var existingIdx = items.findIndex(function(i) {
                    return String(i.id) === String(item.id) &&
                           String(i.size || '').toUpperCase() === String(item.size).toUpperCase() &&
                           String(i.color || '').toLowerCase() === String(item.color).toLowerCase();
                });
                if (existingIdx >= 0) {
                    items[existingIdx].quantity = (parseInt(items[existingIdx].quantity) || 0) + item.quantity;
                } else {
                    items.push(item);
                }
                window.CartStore.saveItems(items);
            }
        });

        // Check authentication state and navigate to Checkout
        fetch('<?= base_url("client/api/auth.php?action=check_status") ?>')
            .then(function(r) { return r.json(); })
            .then(function(data) {
                var targetCheckoutUrl = '<?= base_url("client/checkout.php") ?>';
                if (!data.is_logged_in && typeof openAtelierAuthModal === 'function') {
                    if (expressBtn) expressBtn.disabled = false;
                    if (ctaText) ctaText.innerText = 'Express Bespoke Checkout';
                    openAtelierAuthModal(targetCheckoutUrl);
                } else {
                    window.location.href = targetCheckoutUrl;
                }
            })
            .catch(function() {
                window.location.href = '<?= base_url("client/checkout.php") ?>';
            });
    }

    function openSizeGuide() {
        alert('✨ Thread & Tale Bespoke Sizing:\n\n• S (38): Chest 38", Length 44"\n• M (40): Chest 40", Length 45"\n• L (42): Chest 42", Length 46"\n• XL (44): Chest 44", Length 47"\n• XXL (46): Chest 46", Length 48"\n\nEach couture piece contains a 4cm internal seam allowance for private salon tailoring.');
    }

    function toggleZoom() {
        var img = document.getElementById('mainStageImg');
        if (!img) return;
        if (img.style.transform === 'scale(1.4)') {
            img.style.transform = 'scale(1)';
            img.style.cursor = 'default';
        } else {
            img.style.transform = 'scale(1.4)';
            img.style.cursor = 'zoom-out';
        }
    }
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
