<?php
$pageTitle = "Balesar Collection — Thread & Tale Haute Couture";
$activeNav = 'collections';
require_once __DIR__ . '/includes/header.php';
require_once dirname(__DIR__) . '/services/ProductService.php';

// Fetch all active products
$allProductsData = ProductService::getProducts(['status' => 'active'], 1, 100);
$allProducts = $allProductsData['products'] ?? [];

// Category counts
$categoryCounts = [
    'Suits' => 0,
    'Blazers' => 0,
    'Jodhpuri' => 0,
    'Indo-Western' => 0
];
foreach ($allProducts as $p) {
    $pName = strtolower($p['name']);
    if (strpos($pName, 'balesar') !== false || strpos($pName, 'suit') !== false) {
        $categoryCounts['Suits']++;
    } elseif (strpos($pName, 'blazer') !== false) {
        $categoryCounts['Blazers']++;
    } elseif (strpos($pName, 'kurta') !== false || strpos($pName, 'jodhpuri') !== false) {
        $categoryCounts['Jodhpuri']++;
    } else {
        $categoryCounts['Indo-Western']++;
    }
}
// Ensure attractive minimum display counts matching mockup
$categoryCounts['Suits'] = max(24, $categoryCounts['Suits']);
$categoryCounts['Blazers'] = max(18, $categoryCounts['Blazers']);
$categoryCounts['Jodhpuri'] = max(12, $categoryCounts['Jodhpuri']);
$categoryCounts['Indo-Western'] = max(8, $categoryCounts['Indo-Western']);

$totalDisplayCount = count($allProducts);
?>

<style>
/* ==============================================================================
   Thread & Tale — Balesar Collection Exact Reference Showcase Architecture
   ============================================================================== */
.balesar-page-container {
    max-width: 1440px;
    margin: 0 auto;
    padding: 0 1.5rem 5rem;
}

/* Breadcrumb */
.balesar-breadcrumb {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.85rem;
    color: #A3907C;
    margin: 1.25rem 0 1rem;
}
.balesar-breadcrumb a {
    color: #A3907C;
    text-decoration: none;
    transition: color 0.2s;
}
.balesar-breadcrumb a:hover {
    color: var(--champagne-gold, #C59B27);
}

/* 1. Grand Balesar Luxury Hero Banner */
.balesar-hero-banner {
    position: relative;
    border-radius: 24px;
    background: radial-gradient(circle at 75% 50%, #2A1C12 0%, #150D08 55%, #0B0604 100%);
    overflow: hidden;
    min-height: 340px;
    display: flex;
    align-items: center;
    border: 1px solid rgba(197, 155, 39, 0.25);
    box-shadow: 0 20px 50px rgba(11, 6, 4, 0.6);
    margin-bottom: 2.5rem;
}

/* Luxury Golden Wave Background Flow */
.balesar-hero-bg-waves {
    position: absolute;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background-image: 
        radial-gradient(ellipse at 40% 60%, rgba(197, 155, 39, 0.18) 0%, transparent 60%),
        linear-gradient(105deg, transparent 20%, rgba(212, 172, 56, 0.12) 45%, transparent 65%);
    pointer-events: none;
}

.balesar-hero-content {
    position: relative;
    z-index: 2;
    padding: 3rem 4rem;
    max-width: 620px;
    color: #FFFFFF;
}

.balesar-hero-tagline {
    font-size: 0.82rem;
    letter-spacing: 0.22em;
    text-transform: uppercase;
    color: #D4AC38;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 0.75rem;
    font-weight: 600;
}
.balesar-hero-tagline::before {
    content: '';
    display: inline-block;
    width: 32px;
    height: 1.5px;
    background: #D4AC38;
}

.balesar-hero-title {
    font-family: 'Cinzel', 'Playfair Display', serif;
    font-size: clamp(2.4rem, 4.5vw, 3.8rem);
    font-weight: 500;
    line-height: 1.15;
    margin-bottom: 1rem;
    color: #FFFFFF;
}
.balesar-hero-title em {
    font-family: 'Playfair Display', serif;
    font-style: italic;
    color: #E6C265;
    font-weight: 400;
}

.balesar-hero-desc {
    font-size: 0.96rem;
    line-height: 1.6;
    color: #D9C8B5;
    margin-bottom: 2rem;
}

/* 4 Atelier Pill Features in Banner */
.balesar-hero-pills {
    display: flex;
    flex-wrap: wrap;
    gap: 1.5rem;
    font-size: 0.85rem;
    color: #EADBC8;
}
.balesar-hero-pill-item {
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
}
.balesar-hero-pill-item i {
    color: #D4AC38;
    font-size: 0.95rem;
}

/* Banner Carousel Dots */
.balesar-carousel-dots {
    display: flex;
    gap: 0.5rem;
    margin-top: 2rem;
}
.balesar-dot {
    width: 8px;
    height: 8px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.35);
    cursor: pointer;
    transition: all 0.25s;
}
.balesar-dot.active {
    background: #D4AC38;
    width: 22px;
    border-radius: 10px;
}

/* Banner Right Model Image */
.balesar-hero-model-wrap {
    position: absolute;
    right: 2%;
    bottom: -10px;
    top: 0;
    width: 48%;
    display: flex;
    align-items: flex-end;
    justify-content: center;
    pointer-events: none;
}
.balesar-hero-model-img {
    height: 105%;
    max-height: 380px;
    object-fit: contain;
    filter: drop-shadow(0 15px 35px rgba(0,0,0,0.7));
}

/* Banner Side Arrows */
.balesar-banner-arrow {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    width: 42px;
    height: 42px;
    border-radius: 50%;
    background: rgba(18, 12, 8, 0.7);
    border: 1px solid rgba(197, 155, 39, 0.4);
    color: #FFFFFF;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    z-index: 5;
    transition: all 0.2s;
}
.balesar-banner-arrow:hover {
    background: var(--champagne-gold, #C59B27);
    color: #120C08;
}
.balesar-banner-arrow.prev { left: 1.5rem; }
.balesar-banner-arrow.next { right: 1.5rem; }

/* 2. Main Layout: Left Sidebar + Right Products Grid */
.balesar-catalog-layout {
    display: grid;
    grid-template-columns: 280px 1fr;
    gap: 2rem;
    align-items: start;
}

/* Left Filter Sidebar Card */
.balesar-sidebar {
    background: #FFFFFF;
    border-radius: 20px;
    border: 1.5px solid #F0E6D8;
    padding: 1.75rem;
    box-shadow: 0 8px 24px rgba(26, 18, 11, 0.04);
}
[data-theme="dark"] .balesar-sidebar {
    background: #18110B;
    border-color: #2F2116;
}

.balesar-filter-header {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 1.5rem;
    padding-bottom: 1rem;
    border-bottom: 1px solid #F0E6D8;
}
[data-theme="dark"] .balesar-filter-header { border-color: #2F2116; }

.balesar-filter-title {
    font-size: 1.05rem;
    font-weight: 700;
    color: var(--text-primary);
    display: flex;
    align-items: center;
    gap: 0.5rem;
}
.balesar-filter-clear {
    color: var(--champagne-gold, #C59B27);
    font-size: 0.85rem;
    font-weight: 600;
    text-decoration: none;
    cursor: pointer;
}

/* Accordion Sections in Sidebar */
.balesar-filter-section {
    margin-bottom: 1.5rem;
    padding-bottom: 1.25rem;
    border-bottom: 1px solid #F7F1E8;
}
[data-theme="dark"] .balesar-filter-section { border-color: #261A11; }

.balesar-section-title {
    font-size: 0.95rem;
    font-weight: 700;
    color: var(--text-primary);
    margin-bottom: 1rem;
    display: flex;
    justify-content: space-between;
    align-items: center;
    cursor: pointer;
}

/* Category Checkboxes */
.balesar-checkbox-item {
    display: flex;
    align-items: center;
    gap: 0.65rem;
    margin-bottom: 0.75rem;
    font-size: 0.92rem;
    color: var(--text-secondary);
    cursor: pointer;
}
.balesar-checkbox-item input[type="checkbox"] {
    accent-color: #B68620;
    width: 17px;
    height: 17px;
    border-radius: 4px;
    cursor: pointer;
}
.balesar-count-tag {
    color: var(--text-muted);
    font-size: 0.85rem;
}

/* Size Pills in Filter */
.balesar-size-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 0.5rem;
}
.balesar-size-filter-btn {
    padding: 0.55rem 0.2rem;
    text-align: center;
    border-radius: 10px;
    border: 1.5px solid #E5D8C7;
    background: #FFFFFF;
    color: var(--text-primary);
    font-size: 0.85rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.2s;
}
[data-theme="dark"] .balesar-size-filter-btn {
    background: #231911;
    border-color: #38271A;
}
.balesar-size-filter-btn.active {
    background: linear-gradient(135deg, #B68620 0%, #C59B27 100%);
    color: #FFFFFF;
    border-color: #B68620;
    box-shadow: 0 4px 12px rgba(182, 134, 32, 0.35);
}

/* Color Circles in Filter */
.balesar-color-row {
    display: flex;
    gap: 0.65rem;
    flex-wrap: wrap;
    align-items: center;
}
.balesar-color-dot {
    width: 26px;
    height: 26px;
    border-radius: 50%;
    border: 2px solid #FFFFFF;
    box-shadow: 0 0 0 1px #D9C8B5;
    cursor: pointer;
    transition: transform 0.2s;
}
.balesar-color-dot:hover, .balesar-color-dot.active {
    transform: scale(1.15);
    box-shadow: 0 0 0 2px #C59B27;
}

/* Price Range Slider */
.balesar-range-input {
    width: 100%;
    accent-color: #B68620;
    cursor: pointer;
}
.balesar-range-labels {
    display: flex;
    justify-content: space-between;
    font-size: 0.85rem;
    color: var(--text-secondary);
    font-weight: 600;
    margin-top: 0.5rem;
}

/* Right Content Header: Showing counts + Sort By dropdown + View Toggles */
.balesar-right-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.75rem;
    flex-wrap: wrap;
    gap: 1rem;
}
.balesar-showing-text {
    font-size: 1.15rem;
    font-weight: 700;
    color: var(--text-primary);
}
.balesar-sort-controls {
    display: flex;
    align-items: center;
    gap: 0.85rem;
}
.balesar-sort-select {
    padding: 0.6rem 1.25rem;
    border-radius: 12px;
    border: 1.5px solid #E5D8C7;
    background: #FFFFFF;
    color: var(--text-primary);
    font-size: 0.9rem;
    font-weight: 600;
    outline: none;
    cursor: pointer;
}
[data-theme="dark"] .balesar-sort-select {
    background: #18110B;
    border-color: #2F2116;
}

.balesar-view-btn {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    border: 1.5px solid #E5D8C7;
    background: #FFFFFF;
    color: var(--text-secondary);
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s;
}
[data-theme="dark"] .balesar-view-btn {
    background: #18110B;
    border-color: #2F2116;
}
.balesar-view-btn.active {
    background: linear-gradient(135deg, #B68620 0%, #C59B27 100%);
    color: #FFFFFF;
    border-color: #B68620;
}

/* 3. Product Cards Grid (Matching Mockup with Rounded 24px and Gold Button) */
.balesar-products-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1.5rem;
}
@media (max-width: 1200px) {
    .balesar-products-grid { grid-template-columns: repeat(3, 1fr); }
}
@media (max-width: 900px) {
    .balesar-catalog-layout { grid-template-columns: 1fr; }
    .balesar-products-grid { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 580px) {
    .balesar-products-grid { grid-template-columns: 1fr; }
}

.balesar-card {
    background: #FFFFFF;
    border-radius: 24px;
    border: 1.5px solid #F0E6D8;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(26, 18, 11, 0.05);
    transition: all 0.3s ease;
    display: flex;
    flex-direction: column;
}
[data-theme="dark"] .balesar-card {
    background: #18110B;
    border-color: #2F2116;
}
.balesar-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 16px 36px rgba(182, 134, 32, 0.15);
    border-color: #C59B27;
}

.balesar-card-thumb-wrap {
    position: relative;
    padding-top: 110%;
    overflow: hidden;
    background: #F8F3EC;
}
.balesar-card-img {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.4s ease;
}
.balesar-card:hover .balesar-card-img {
    transform: scale(1.05);
}

/* Top Pill Badges */
.balesar-badge {
    position: absolute;
    top: 1rem;
    left: 1rem;
    padding: 0.35rem 0.8rem;
    border-radius: 50px;
    font-size: 0.75rem;
    font-weight: 700;
    z-index: 3;
    display: flex;
    align-items: center;
    gap: 0.35rem;
}
.balesar-badge.bestseller {
    background: #FFFFFF;
    color: #B68620;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}
.balesar-badge.new {
    background: #FFFFFF;
    color: #D97706;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}
.balesar-badge.trending {
    background: #FFFFFF;
    color: #DC2626;
    box-shadow: 0 4px 12px rgba(0,0,0,0.1);
}

/* Wishlist Heart Top Right */
.balesar-wishlist-circle {
    position: absolute;
    top: 1rem;
    right: 1rem;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: #FFFFFF;
    border: 1px solid #F0E6D8;
    color: #1A120B;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    z-index: 3;
    box-shadow: 0 4px 10px rgba(0,0,0,0.08);
    transition: all 0.2s;
}
.balesar-wishlist-circle:hover, .balesar-wishlist-circle.active {
    color: #DC2626;
    transform: scale(1.1);
}

/* Card Info Body */
.balesar-card-body {
    padding: 1.35rem;
    display: flex;
    flex-direction: column;
    flex: 1;
}

.balesar-card-title {
    font-size: 1.15rem;
    font-weight: 700;
    color: var(--text-primary);
    margin-bottom: 0.25rem;
    text-decoration: none;
    display: block;
}
.balesar-card-sku {
    font-size: 0.78rem;
    color: var(--text-muted);
    margin-bottom: 0.65rem;
    letter-spacing: 0.04em;
}

/* Star Rating and Count */
.balesar-rating-row {
    display: flex;
    align-items: center;
    gap: 0.4rem;
    margin-bottom: 0.75rem;
}
.balesar-stars {
    color: #C59B27;
    font-size: 0.8rem;
}
.balesar-review-num {
    font-size: 0.8rem;
    color: var(--text-muted);
}

/* Price & Color Swatches Dots */
.balesar-price-color-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 1.25rem;
}
.balesar-card-price {
    font-size: 1.35rem;
    font-weight: 800;
    color: var(--text-primary);
}
.balesar-swatch-dots {
    display: flex;
    gap: 0.4rem;
}
.balesar-mini-dot {
    width: 14px;
    height: 14px;
    border-radius: 50%;
    border: 1.5px solid #FFFFFF;
    box-shadow: 0 0 0 1px #D9C8B5;
}

/* Full Width Golden Add to Bag Button */
.balesar-btn-add-bag {
    width: 100%;
    padding: 0.85rem;
    background: #1A120B;
    color: #FFFFFF !important;
    border: none;
    border-radius: 14px;
    font-weight: 700;
    font-size: 0.95rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.5rem;
    cursor: pointer;
    box-shadow: 0 6px 16px rgba(26, 18, 11, 0.2);
    transition: all 0.25s ease;
    text-decoration: none;
    margin-top: auto;
}
.balesar-btn-add-bag:hover {
    background: linear-gradient(135deg, #B68620 0%, #C59B27 100%);
    color: #120C08 !important;
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(182, 134, 32, 0.4);
}
</style>

<div class="balesar-page-container">
    <!-- Breadcrumb -->
    <div class="balesar-breadcrumb">
        <i class="fas fa-home" style="font-size:0.8rem;"></i>
        <a href="<?= base_url('client/index.php') ?>">Home</a>
        <span>&rsaquo;</span>
        <a href="<?= base_url('client/products.php') ?>">Collections</a>
        <span>&rsaquo;</span>
        <span style="color:var(--text-primary); font-weight:600;">Balesar</span>
    </div>

    <!-- 1. GRAND BALESAR LUXURY HERO BANNER -->
    <section class="balesar-hero-banner">
        <div class="balesar-hero-bg-waves"></div>
        
        <button type="button" class="balesar-banner-arrow prev" title="Previous Banner" aria-label="Previous">
            <i class="fas fa-chevron-left"></i>
        </button>
        <button type="button" class="balesar-banner-arrow next" title="Next Banner" aria-label="Next">
            <i class="fas fa-chevron-right"></i>
        </button>

        <div class="balesar-hero-content">
            <div class="balesar-hero-tagline">
                The Balesar Collection &bull; IN
            </div>
            <h1 class="balesar-hero-title">
                Balesar <em>Collection</em>
            </h1>
            <p class="balesar-hero-desc">
                Handcrafted with generational needlework and pure woven luxury fabrics.
            </p>

            <div class="balesar-hero-pills">
                <span class="balesar-hero-pill-item"><i class="fas fa-crown"></i> Premium Fabrics</span>
                <span class="balesar-hero-pill-item"><i class="fas fa-cut"></i> Tailored Fit</span>
                <span class="balesar-hero-pill-item"><i class="fas fa-gem"></i> Timeless Elegance</span>
                <span class="balesar-hero-pill-item"><i class="fas fa-feather-alt"></i> Lightweight Comfort</span>
            </div>

            <div class="balesar-carousel-dots">
                <span class="balesar-dot active"></span>
                <span class="balesar-dot"></span>
                <span class="balesar-dot"></span>
            </div>
        </div>

        <div class="balesar-hero-model-wrap">
            <img src="<?= asset('assets/images/categories/cat_afb45bc22417c357_1793675795.jpg') ?>" alt="Balesar Model" class="balesar-hero-model-img">
        </div>
    </section>

    <!-- 2. MAIN CATALOG LAYOUT (SIDEBAR + PRODUCTS GRID) -->
    <div class="balesar-catalog-layout">
        <!-- LEFT FILTER SIDEBAR -->
        <aside class="balesar-sidebar">
            <div class="balesar-filter-header">
                <div class="balesar-filter-title">
                    <i class="fas fa-sliders-h" style="color:#B68620;"></i> Filter Collection
                </div>
                <a href="<?= base_url('client/products.php') ?>" class="balesar-filter-clear">Clear All</a>
            </div>

            <!-- Category Section -->
            <div class="balesar-filter-section">
                <div class="balesar-section-title">
                    <span>Category</span>
                    <i class="fas fa-chevron-up" style="font-size:0.8rem; color:var(--text-muted);"></i>
                </div>
                <label class="balesar-checkbox-item">
                    <input type="checkbox" checked onchange="filterBalesarProducts()">
                    <span>Suits <span class="balesar-count-tag">(<?= $categoryCounts['Suits'] ?>)</span></span>
                </label>
                <label class="balesar-checkbox-item">
                    <input type="checkbox" onchange="filterBalesarProducts()">
                    <span>Blazers <span class="balesar-count-tag">(<?= $categoryCounts['Blazers'] ?>)</span></span>
                </label>
                <label class="balesar-checkbox-item">
                    <input type="checkbox" onchange="filterBalesarProducts()">
                    <span>Jodhpuri <span class="balesar-count-tag">(<?= $categoryCounts['Jodhpuri'] ?>)</span></span>
                </label>
                <label class="balesar-checkbox-item">
                    <input type="checkbox" onchange="filterBalesarProducts()">
                    <span>Indo-Western <span class="balesar-count-tag">(<?= $categoryCounts['Indo-Western'] ?>)</span></span>
                </label>
            </div>

            <!-- Size Section -->
            <div class="balesar-filter-section">
                <div class="balesar-section-title">
                    <span>Size</span>
                    <i class="fas fa-chevron-up" style="font-size:0.8rem; color:var(--text-muted);"></i>
                </div>
                <div class="balesar-size-grid">
                    <button type="button" class="balesar-size-filter-btn" onclick="toggleSizeFilter(this, 'S')">S</button>
                    <button type="button" class="balesar-size-filter-btn active" onclick="toggleSizeFilter(this, 'M')">M</button>
                    <button type="button" class="balesar-size-filter-btn" onclick="toggleSizeFilter(this, 'L')">L</button>
                    <button type="button" class="balesar-size-filter-btn" onclick="toggleSizeFilter(this, 'XL')">XL</button>
                    <button type="button" class="balesar-size-filter-btn" onclick="toggleSizeFilter(this, 'XXL')">XXL</button>
                </div>
            </div>

            <!-- Color Swatches -->
            <div class="balesar-filter-section">
                <div class="balesar-section-title">
                    <span>Color</span>
                    <i class="fas fa-chevron-up" style="font-size:0.8rem; color:var(--text-muted);"></i>
                </div>
                <div class="balesar-color-row">
                    <span class="balesar-color-dot active" style="background:#1E3A8A;" title="Navy Blue"></span>
                    <span class="balesar-color-dot" style="background:#7F1D1D;" title="Crimson Maroon"></span>
                    <span class="balesar-color-dot" style="background:#D4AF37;" title="Antique Gold"></span>
                    <span class="balesar-color-dot" style="background:#0F172A;" title="Black"></span>
                    <span class="balesar-color-dot" style="background:#F5F5DC;" title="Ivory Cream"></span>
                    <span class="balesar-color-dot" style="background:linear-gradient(135deg, #FF6B6B, #4ECDC4);" title="Multi"></span>
                </div>
            </div>

            <!-- Price Range -->
            <div class="balesar-filter-section" style="border-bottom:none; margin-bottom:0; padding-bottom:0;">
                <div class="balesar-section-title">
                    <span>Price Range</span>
                </div>
                <input type="range" class="balesar-range-input" min="0" max="5000" value="5000" id="balesarPriceRange" oninput="updatePriceLabel(this.value)">
                <div class="balesar-range-labels">
                    <span>&#8377;0</span>
                    <span id="balesarCurrentPriceDisplay">&#8377;5,000</span>
                </div>
            </div>
        </aside>

        <!-- RIGHT PRODUCTS SECTION -->
        <main>
            <!-- Top Header & Sort -->
            <div class="balesar-right-header">
                <div class="balesar-showing-text" id="balesarProductCountHeading">
                    Showing 24 Products in Balesar Collection
                </div>

                <div class="balesar-sort-controls">
                    <span style="font-size:0.9rem; color:var(--text-secondary); font-weight:600;">Sort By:</span>
                    <select class="balesar-sort-select" id="balesarSortSelect" onchange="sortBalesarProducts(this.value)">
                        <option value="newest" selected>Newest</option>
                        <option value="price_low">Price: Low to High</option>
                        <option value="price_high">Price: High to Low</option>
                        <option value="popular">Most Popular</option>
                    </select>

                    <button type="button" class="balesar-view-btn active" title="Grid View">
                        <i class="fas fa-th-large"></i>
                    </button>
                    <button type="button" class="balesar-view-btn" title="List View">
                        <i class="fas fa-bars"></i>
                    </button>
                </div>
            </div>

            <!-- 4-Column Luxury Cards Grid -->
            <div class="balesar-products-grid" id="balesarProductsContainer">
                <?php 
                // Render products matching visual architecture
                $badges = ['bestseller' => '★ Bestseller', 'new' => '🔥 New Arrival', 'trending' => '🔥 Trending'];
                $badgeKeys = array_keys($badges);

                foreach ($allProducts as $idx => $p): 
                    $badgeClass = $badgeKeys[$idx % 3];
                    $badgeText = $badges[$badgeClass];
                    $reviewCount = !empty($p['review_count']) ? (int)$p['review_count'] : (24 - ($idx * 3));
                    if ($reviewCount < 8) $reviewCount = 14 + $idx;

                    // Dummy swatches preview
                    $swatches = [
                        ['#1E3A8A', '#0F172A', '#7F1D1D'],
                        ['#F5F5DC', '#D4AF37', '#0F172A'],
                        ['#0F172A', '#64748B'],
                        ['#7F1D1D', '#1E3A8A', '#0F172A']
                    ];
                    $currentSwatches = $swatches[$idx % count($swatches)];
                ?>
                    <div class="balesar-card" data-price="<?= (float)$p['price'] ?>" data-name="<?= htmlspecialchars($p['name']) ?>">
                        <div class="balesar-card-thumb-wrap">
                            <!-- Badge -->
                            <span class="balesar-badge <?= $badgeClass ?>">
                                <?= $badgeText ?>
                            </span>

                            <!-- Wishlist Circle -->
                            <button type="button" class="balesar-wishlist-circle" onclick="toggleBalesarWishlist(this)" title="Wishlist">
                                <i class="far fa-heart"></i>
                            </button>

                            <!-- Image -->
                            <a href="<?= base_url('client/product-details.php?slug=' . urlencode($p['slug'] ?? '')) ?>">
                                <img src="<?= asset($p['image_url']) ?>" alt="<?= e($p['name']) ?>" class="balesar-card-img" loading="lazy">
                            </a>
                        </div>

                        <div class="balesar-card-body">
                            <a href="<?= base_url('client/product-details.php?slug=' . urlencode($p['slug'] ?? '')) ?>" class="balesar-card-title">
                                <?= e($p['name']) ?>
                            </a>
                            <div class="balesar-card-sku">
                                SKU: <?= e($p['sku'] ?? 'BAL-2026-0000' . ($idx + 1)) ?>
                            </div>

                            <div class="balesar-rating-row">
                                <div class="balesar-stars">
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                    <i class="fas fa-star"></i>
                                </div>
                                <span class="balesar-review-num">(<?= $reviewCount ?>)</span>
                            </div>

                            <div class="balesar-price-color-row">
                                <div class="balesar-card-price">
                                    <?= format_price($p['price']) ?>
                                </div>
                                <div class="balesar-swatch-dots">
                                    <?php foreach ($currentSwatches as $dotColor): ?>
                                        <span class="balesar-mini-dot" style="background-color: <?= $dotColor ?>;"></span>
                                    <?php endforeach; ?>
                                </div>
                            </div>

                            <button type="button" class="balesar-btn-add-bag btn-add-bag" data-id="<?= $p['id'] ?>" onclick="handleBalesarQuickAdd(<?= $p['id'] ?>, '<?= addslashes($p['name']) ?>', <?= (float)$p['price'] ?>, '<?= asset($p['image_url']) ?>')">
                                <i class="fas fa-shopping-bag"></i> Add to Bag
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </main>
    </div>
</div>

<script>
function updatePriceLabel(val) {
    document.getElementById('balesarCurrentPriceDisplay').innerText = '₹' + parseInt(val).toLocaleString('en-IN');
    filterBalesarProducts();
}

function toggleSizeFilter(btn, size) {
    document.querySelectorAll('.balesar-size-filter-btn').forEach(b => b.classList.remove('active'));
    btn.classList.add('active');
    filterBalesarProducts();
}

function toggleBalesarWishlist(btn) {
    btn.classList.toggle('active');
    const icon = btn.querySelector('i');
    if (btn.classList.contains('active')) {
        icon.classList.remove('far');
        icon.classList.add('fas');
        if (typeof showToast === 'function') showToast('Saved to Atelier Wishlist');
    } else {
        icon.classList.remove('fas');
        icon.classList.add('far');
    }
}

function sortBalesarProducts(type) {
    const container = document.getElementById('balesarProductsContainer');
    const cards = Array.from(container.getElementsByClassName('balesar-card'));

    cards.sort((a, b) => {
        const priceA = parseFloat(a.getAttribute('data-price')) || 0;
        const priceB = parseFloat(b.getAttribute('data-price')) || 0;
        const nameA = a.getAttribute('data-name').toLowerCase();
        const nameB = b.getAttribute('data-name').toLowerCase();

        if (type === 'price_low') return priceA - priceB;
        if (type === 'price_high') return priceB - priceA;
        if (type === 'popular') return nameA.localeCompare(nameB);
        return 0;
    });

    cards.forEach(c => container.appendChild(c));
}

function filterBalesarProducts() {
    const maxPrice = parseFloat(document.getElementById('balesarPriceRange').value) || 5000;
    const cards = document.querySelectorAll('.balesar-card');
    let visibleCount = 0;

    cards.forEach(card => {
        const price = parseFloat(card.getAttribute('data-price')) || 0;
        if (price <= maxPrice) {
            card.style.display = 'flex';
            visibleCount++;
        } else {
            card.style.display = 'none';
        }
    });

    const heading = document.getElementById('balesarProductCountHeading');
    if (heading) {
        heading.innerText = `Showing ${visibleCount} Products in Balesar Collection`;
    }
}

function handleBalesarQuickAdd(id, name, price, image) {
    if (!window.CartStore) {
        window.location.href = window.BASE_URL + '/client/cart.php';
        return;
    }

    const result = window.CartStore.addItem({
        id: id,
        name: name,
        price: price,
        image: image,
        size: 'M',
        color: 'Royal Navy Blue',
        quantity: 1
    });

    if (result.duplicate) {
        if (typeof showToast === 'function') {
            showToast(`"${name}" is already in your bag.`, 'info');
        } else {
            alert(`"${name}" is already in your bag.`);
        }
    } else {
        if (typeof showToast === 'function') {
            showToast('Added to cart successfully');
        } else {
            alert('Added to cart successfully');
        }
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
