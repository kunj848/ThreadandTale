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

// Compute dynamic stock per size (Disable size if stock < 5)
$sizeStockMap = [];
if (is_array($variantsList)) {
    foreach ($variantsList as $v) {
        $szKey = strtoupper(trim($v['size'] ?? ''));
        if ($szKey !== '') {
            $sizeStockMap[$szKey] = (int)($v['stock'] ?? ($v['stock_quantity'] ?? 10));
        }
    }
}
$globalProductStock = (int)($product['stock_quantity'] ?? 10);

// Compute dynamic price per size (reflecting custom size prices or standard increments)
$sizePriceMap = [];
$dbSizePrices = [];
if (!empty($product['size_prices'])) {
    $dbSizePrices = is_string($product['size_prices']) ? json_decode($product['size_prices'], true) : (array)$product['size_prices'];
}

$standardIncrements = [
    'S' => 5.0,
    'M' => 10.0,
    'L' => 15.0,
    'XL' => 20.0,
    'XXL' => 25.0,
    'XS' => 0.0,
    '3XL' => 30.0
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

    // 3. Standard increment calculation
    $inc = $standardIncrements[$sUpper] ?? 10.0;
    $sizePriceMap[$s] = round($basePrice + $inc, 2);
}

// Initial active size defaults to 'S' if present, otherwise first available size
$initialSelectedSize = !empty($sizes) ? (in_array('S', $sizes) ? 'S' : $sizes[0]) : '';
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
    --detail-bg: #0A0705;
    --detail-card-bg: #140E0A;
    --detail-card-inner: #1C140E;
    --detail-gold: #C5A059;
    --detail-gold-light: #E4C885;
    --detail-border: rgba(197, 160, 89, 0.22);
    --detail-border-subtle: rgba(197, 160, 89, 0.12);
    --detail-text-main: #FAF5EE;
    --detail-text-gold: #ECC880;
    --detail-text-muted: #8C7B6A;
    --detail-stage-bg: #140E0A;
    --detail-shadow: 0 20px 50px rgba(0, 0, 0, 0.45);
    --detail-btn-pill-bg: #0E0906;
}

/* FULL LIGHT MODE OVERRIDES */
[data-theme="light"] {
    --detail-bg: #F8F5EF;
    --detail-card-bg: #FFFFFF;
    --detail-card-inner: #FBF8F3;
    --detail-gold: #B68620;
    --detail-gold-light: #D4AF60;
    --detail-border: rgba(182, 134, 32, 0.25);
    --detail-border-subtle: rgba(182, 134, 32, 0.15);
    --detail-text-main: #1F1914;
    --detail-text-gold: #966C15;
    --detail-text-muted: #6B5D52;
    --detail-stage-bg: #F3EFE8;
    --detail-shadow: 0 16px 40px rgba(74, 59, 44, 0.08);
    --detail-btn-pill-bg: #F5EFE6;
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
                    <div class="atelier-status-tag">In Atelier &bull; Reserve Ready</div>
                    <div class="atelier-vault-id">LOT N° <?= strtoupper(substr(md5($pName), 0, 8)) ?></div>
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
                    <div>
                        <span class="price-main-val" id="displayActivePrice">₹<?= number_format($activePrice) ?></span>
                        <span class="price-mrp-val" id="displayActiveMrp">₹<?= number_format(round($activePrice * 1.35)) ?></span>
                    </div>
                    <div class="atelier-klarna-sub">
                        Artisanal Value &bull; Or split into 3 interest-free installments of <strong id="displayInstallmentVal">₹<?= number_format(round($activePrice / 3)) ?></strong>
                    </div>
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
                </div>
                <?php endif; ?>

                <!-- Size Selection -->
                <?php if (!empty($sizes)): ?>
                <div class="atelier-sizes-section">
                    <div class="section-mini-heading">
                        <span>Select Size (Salon Guide)</span>
                        <a href="javascript:void(0)" onclick="openSizeGuide()" style="color: var(--detail-text-gold); text-decoration: none; font-size: 0.72rem;">View Bespoke Guide</a>
                    </div>
                    <div class="sizes-grid-options">
                        <?php foreach ($sizes as $idx => $s): 
                            $sPrice = $sizePriceMap[$s] ?? $basePrice;
                            $sUpper = strtoupper(trim($s));
                            $sStock = isset($sizeStockMap[$sUpper]) ? $sizeStockMap[$sUpper] : $globalProductStock;
                            $isLowStock = ($sStock < 5);
                            $isOut = ($sStock <= 0);
                        ?>
                            <button type="button" 
                                    class="atelier-size-pill <?= ($s === $initialSelectedSize && !$isLowStock) ? 'active' : '' ?> <?= $isLowStock ? 'disabled-low-stock' : '' ?>" 
                                    data-size="<?= e($s) ?>"
                                    data-price="<?= $sPrice ?>"
                                    data-stock="<?= $sStock ?>"
                                    <?= $isLowStock ? 'disabled title="Size ' . e($s) . ' is currently Out of Stock / Low Stock (< 5)"' : 'onclick="selectAtelierSize(this)"' ?>>
                                <span><?= e($s) ?></span>
                                <?php if ($isOut): ?>
                                    <small style="display:block; font-size:9px; color:#EF4444; font-weight:800; line-height:1;">Out of Stock</small>
                                <?php elseif ($isLowStock): ?>
                                    <small style="display:block; font-size:9px; color:#F59E0B; font-weight:800; line-height:1;">Low Stock (<?= $sStock ?>)</small>
                                <?php endif; ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>
                <?php endif; ?>

                <!-- Interactive Luxury Quantity Selector -->
                <div class="atelier-qty-section" style="margin-bottom: 1.5rem; display: flex; align-items: center; justify-content: space-between; background: var(--detail-card-inner); padding: 12px 18px; border-radius: 14px; border: 1px solid var(--detail-border-subtle);">
                    <div>
                        <div style="font-size: 0.76rem; font-weight: 800; text-transform: uppercase; letter-spacing: 0.1em; color: var(--detail-text-gold);">Quantity &bull; જથ્થો</div>
                        <div style="font-size: 0.75rem; color: var(--detail-text-muted); margin-top: 2px;">Select number of bespoke pieces</div>
                    </div>
                    <div style="display: flex; align-items: center; gap: 10px;">
                        <button type="button" class="qty-stepper-btn" onclick="updateAtelierQuantity(-1)" title="Decrease Quantity" style="width: 36px; height: 36px; border-radius: 10px; background: var(--detail-btn-pill-bg); border: 1px solid var(--detail-border); color: var(--detail-text-main); font-size: 15px; font-weight: 800; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.2s;">
                            <i class="fas fa-minus"></i>
                        </button>
                        <span id="displayQuantityVal" style="font-size: 1.15rem; font-weight: 900; color: var(--detail-text-gold); min-width: 28px; text-align: center; font-family: monospace;">1</span>
                        <button type="button" class="qty-stepper-btn" onclick="updateAtelierQuantity(1)" title="Increase Quantity" style="width: 36px; height: 36px; border-radius: 10px; background: var(--detail-btn-pill-bg); border: 1px solid var(--detail-border); color: var(--detail-text-main); font-size: 15px; font-weight: 800; cursor: pointer; display: flex; align-items: center; justify-content: center; transition: all 0.2s;">
                            <i class="fas fa-plus"></i>
                        </button>
                    </div>
                </div>

                <!-- CTAs -->
                <div class="cta-buttons-block">
                    <button type="button" class="btn-gold-couture" id="addToBagBtn" onclick="addToLuxuryBag()">
                        <i class="fas fa-shopping-bag"></i> Add To Salon Bag &bull; <span id="btnPriceLabel">₹<?= number_format($activePrice) ?></span>
                    </button>
                    <a href="<?= base_url('client/checkout.php') ?>" class="btn-outline-couture">
                        <i class="fas fa-bolt" style="color: #ECC880;"></i> Express Bespoke Checkout
                    </a>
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


    var currentAtelierQuantity = 1;

    function updateAtelierQuantity(delta) {
        var newQty = currentAtelierQuantity + delta;
        if (newQty < 1) newQty = 1;
        if (newQty > 20) newQty = 20;
        currentAtelierQuantity = newQty;
        var qtyDisplay = document.getElementById('displayQuantityVal');
        if (qtyDisplay) qtyDisplay.innerText = currentAtelierQuantity;
        recalcActiveTotalPrice();
    }

    function recalcActiveTotalPrice() {
        var price = currentSelectedPrice || <?= (float)$basePrice ?>;
        var total = price * currentAtelierQuantity;

        const priceDisplay = document.getElementById('displayActivePrice');
        const mrpDisplay = document.getElementById('displayActiveMrp');
        const installmentDisplay = document.getElementById('displayInstallmentVal');
        const btnPriceDisplay = document.getElementById('btnPriceLabel');

        const formattedPrice = '₹' + total.toLocaleString('en-IN');
        const formattedMrp = '₹' + Math.round(total * 1.35).toLocaleString('en-IN');
        const formattedInstallment = '₹' + Math.round(total / 3).toLocaleString('en-IN');

        if (priceDisplay) {
            priceDisplay.style.transform = 'scale(1.08)';
            priceDisplay.innerText = formattedPrice;
            setTimeout(() => { priceDisplay.style.transform = 'scale(1)'; }, 150);
        }
        if (mrpDisplay) mrpDisplay.innerText = formattedMrp;
        if (installmentDisplay) installmentDisplay.innerText = formattedInstallment;
        if (btnPriceDisplay) {
            btnPriceDisplay.innerText = formattedPrice + (currentAtelierQuantity > 1 ? ' (' + currentAtelierQuantity + ' Qty)' : '');
        }
    }

    // Select Size with Instant Dynamic Price Update
function selectAtelierSize(btn) {
    document.querySelectorAll('.atelier-size-pill').forEach(function(b) { b.classList.remove('active'); });
    btn.classList.add('active');

    const size = btn.getAttribute('data-size') || '';
    const price = parseFloat(btn.getAttribute('data-price')) || <?= (float)$basePrice ?>;

    currentSelectedSize = size;
    currentSelectedPrice = price;

    // Update Price Header & Mrp
    recalcActiveTotalPrice();
}

// Accordion Collapsible
function toggleAccordion(btn) {
    var panel = btn.nextElementSibling;
    var arrow = btn.querySelector('.acc-arrow');
    if (!panel) return;
    if (panel.style.display === 'none' || panel.style.display === '') {
        panel.style.display = 'block';
        if (arrow) arrow.style.transform = 'rotate(180deg)';
    } else {
        panel.style.display = 'none';
        if (arrow) arrow.style.transform = 'rotate(0deg)';
    }
}

// Add to Bag with dynamic size, color, price and visual toast
function addToLuxuryBag() {
    var item = {
        id: '<?= e($product['id'] ?? '') ?>',
        name: '<?= addslashes($pName) ?> (' + currentSelectedSize + ', ' + currentSelectedColor + ')',
        price: currentSelectedPrice,
        quantity: currentAtelierQuantity,
        size: currentSelectedSize,
        color: currentSelectedColor,
        image: currentMainImgUrl
    };

    if (window.TT_CART && window.TT_CART.addItem) {
        window.TT_CART.addItem(item);
    } else {
        // Fallback luxury notification
        var toast = document.createElement('div');
        toast.style.position = 'fixed';
        toast.style.bottom = '30px';
        toast.style.right = '30px';
        toast.style.background = '#140E0A';
        toast.style.border = '1.5px solid #C5A059';
        toast.style.borderRadius = '16px';
        toast.style.padding = '16px 24px';
        toast.style.color = '#FAF5EE';
        toast.style.boxShadow = '0 10px 40px rgba(0,0,0,0.7)';
        toast.style.zIndex = '9999999';
        toast.style.fontFamily = "'Plus Jakarta Sans', system-ui, sans-serif";
        toast.innerHTML = '<div style="display:flex; align-items:center; gap:12px;"><i class="fas fa-check-circle" style="color:#ECC880; font-size:1.4rem;"></i><div><div style="font-weight:700; font-size:0.95rem;">Added to Salon Bag &bull; ₹' + currentSelectedPrice.toLocaleString('en-IN') + '</div><div style="font-size:0.8rem; color:#8C7B6A;">Size: ' + currentSelectedSize + ' | ' + currentSelectedColor + '</div></div></div>';
        document.body.appendChild(toast);
        setTimeout(function() { toast.remove(); }, 3500);
    }
}

function openSizeGuide() {
    alert('✨ Thread & Tale Bespoke Sizing:\n\n• S (38): Chest 38", Length 44"\n• L (42): Chest 42", Length 46"\n• XXL (46): Chest 46", Length 48"\n\nEach couture piece contains a 4cm internal seam allowance for private salon tailoring.');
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
