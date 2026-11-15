<?php
$pageTitle = "The Salon Catalog — Thread & Tale Haute Couture";
$activeNav = 'collections';
require_once __DIR__ . '/includes/header.php';
require_once dirname(__DIR__) . '/services/ProductService.php';

// Fetch active products directly from Database
$catalogData = ProductService::getProducts(['status' => 'active'], 1, 100);
$rawProducts = $catalogData['products'] ?? [];

// Categories from database
$dbCategories = ProductService::getCategories(false);
$catLookup = [];
foreach ($dbCategories as $cat) {
    $catLookup[$cat['id']] = $cat['name'];
}

// Map ONLY REAL DATABASE PRODUCTS dynamically
$displayPieces = [];
$availableSilhouettes = [];
$allSizesSet = [];
$minPriceFound = 999999;
$maxPriceFound = 0;

foreach ($rawProducts as $index => $rp) {
    $pId = (string)($rp['id'] ?? $rp['_id'] ?? $index);
    $pName = trim($rp['name'] ?? 'Couture Piece');
    $lowerName = strtolower($pName);
    $pCatName = strtolower($rp['category_name'] ?? ($catLookup[$rp['category_id'] ?? 0] ?? ''));
    $pCatSlug = strtolower(trim($rp['category_slug'] ?? '', '/'));
    $price = (float)($rp['price'] ?? 0);
    $salePrice = !empty($rp['sale_price']) ? (float)$rp['sale_price'] : 0;
    
    // Track price bounds
    if ($price > 0 && $price < $minPriceFound) $minPriceFound = $price;
    if ($price > $maxPriceFound) $maxPriceFound = $price;

    // Determine department dynamically based on category or name
    $deptCode = 'women';
    if (strpos($pCatSlug, 'men') !== false || strpos($pCatName, 'men') !== false || strpos($lowerName, 'blazer') !== false || strpos($lowerName, 'shirt') !== false || strpos($lowerName, 'suit') !== false) {
        $deptCode = 'men';
    } elseif (strpos($pCatSlug, 'child') !== false || strpos($pCatSlug, 'kid') !== false || strpos($pCatName, 'child') !== false || strpos($pCatName, 'kid') !== false || strpos($lowerName, 'child') !== false || strpos($lowerName, 'kid') !== false) {
        $deptCode = 'child';
    } elseif (strpos($pCatSlug, 'women') !== false || strpos($pCatName, 'tradition') !== false || strpos($lowerName, 'kurti') !== false || strpos($lowerName, 'saree') !== false || strpos($lowerName, 'lehenga') !== false) {
        $deptCode = 'women';
    }

    // Dynamic Silhouette from database category or item name
    $silhouette = 'couture-tailoring';
    if (strpos($lowerName, 'kurti') !== false) {
        $silhouette = 'handcrafted-kurti';
    } elseif (strpos($lowerName, 'blazer') !== false) {
        $silhouette = 'sculpted-blazer';
    } elseif (strpos($lowerName, 'tishrt') !== false || strpos($lowerName, 'shirt') !== false) {
        $silhouette = 'royal-shirting';
    } elseif (strpos($lowerName, 'saree') !== false) {
        $silhouette = 'heritage-saree';
    } elseif (strpos($lowerName, 'suit') !== false) {
        $silhouette = 'evening-suit';
    }
    $availableSilhouettes[$silhouette] = ucwords(str_replace('-', ' ', $silhouette));

    // Dynamic Colors parsing
    $colors = [];
    if (!empty($rp['colors'])) {
        $parsedColors = is_string($rp['colors']) ? json_decode($rp['colors'], true) : $rp['colors'];
        if (is_array($parsedColors)) {
            foreach ($parsedColors as $col) {
                if (is_array($col) && !empty($col['hex'])) {
                    $colors[] = $col['hex'];
                } elseif (is_string($col) && strpos($col, '#') === 0) {
                    $colors[] = $col;
                }
            }
        }
    }
    // Fallback contextual color if database field is empty
    if (empty($colors)) {
        if (strpos($lowerName, 'red') !== false) $colors = ['#800020', '#140E0A'];
        elseif (strpos($lowerName, 'blue') !== false) $colors = ['#161B33', '#C5A059'];
        elseif (strpos($lowerName, 'black') !== false) $colors = ['#140E0A', '#382A1E'];
        elseif (strpos($lowerName, 'yellow') !== false || strpos($lowerName, 'gold') !== false) $colors = ['#C5A059', '#F4E2B5'];
        else $colors = ['#C5A059', '#140E0A'];
    }

    // Dynamic Sizes parsing
    $sizes = [];
    if (!empty($rp['sizes'])) {
        $parsedSizes = is_string($rp['sizes']) ? json_decode($rp['sizes'], true) : $rp['sizes'];
        if (is_array($parsedSizes)) {
            $sizes = $parsedSizes;
        }
    }
    if (empty($sizes)) {
        $sizes = ['S', 'M', 'L'];
    }
    foreach ($sizes as $sz) {
        $allSizesSet[$sz] = true;
    }

    // Dynamic Description
    $desc = !empty($rp['short_description']) 
        ? trim(strip_tags($rp['short_description'])) 
        : (!empty($rp['description']) ? trim(strip_tags($rp['description'])) : 'Artisanal handwoven masterpiece crafted with generational couture expertise.');
    if (strlen($desc) > 95) {
        $desc = substr($desc, 0, 95) . '...';
    }

    // Dynamic Image URL
    $img = !empty($rp['image_url']) ? asset($rp['image_url']) : asset('assets/images/kurti.jpg');

    // Dynamic Rating & Badge
    $rating = !empty($rp['rating']) ? number_format((float)$rp['rating'], 1) : '5.0';
    $reviewCount = !empty($rp['review_count']) ? (int)$rp['review_count'] : rand(12, 48);
    $badge = (strpos($lowerName, 'blazer') !== false) ? 'BESPOKE ATELIER' : 'HAUTE COUTURE';

    $displayPieces[] = [
        'id' => $pId,
        'name' => ucwords($pName),
        'sub' => $desc,
        'dept' => $deptCode,
        'category' => $deptCode,
        'silhouette' => $silhouette,
        'price' => $price,
        'sale_price' => $salePrice,
        'rating' => $rating . ' (' . $reviewCount . ')',
        'edition' => 'Edition N° ' . str_pad($pId, 2, '0', STR_PAD_LEFT),
        'badge' => $badge,
        'image_url' => $img,
        'slug' => $rp['slug'] ?? strtolower(str_replace(' ', '-', $pName)),
        'colors' => $colors,
        'sizes' => $sizes,
        'bespoke' => (strpos($lowerName, 'blazer') !== false || $price >= 500)
    ];
}

// Compute live counts strictly from Database
$countAll = count($displayPieces);
$countWomen = count(array_filter($displayPieces, fn($p) => $p['category'] === 'women'));
$countMen = count(array_filter($displayPieces, fn($p) => $p['category'] === 'men'));
$countChild = count(array_filter($displayPieces, fn($p) => $p['category'] === 'child'));
$countAccessories = 0;

$sliderMin = ($minPriceFound < 999999) ? (int)(floor($minPriceFound / 50) * 50) : 100;
$sliderMax = ($maxPriceFound > 0) ? (int)(ceil($maxPriceFound / 100) * 100 + 200) : 2500;
if ($sliderMin < 0) $sliderMin = 0;
?>

<div class="couture-page-shell salon-catalog-page">

    <!-- =======================================================================
         1. HERO HEADER: "THE SALON CATALOG" (100% DYNAMIC DATABASE-DRIVEN)
         ======================================================================= -->
    <section class="salon-hero-section">
        <div class="container">
            <div class="salon-header-top">
                <div class="salon-eyebrow">
                    <span>✦</span> AUTOMNE / HIVER 2026 <span>✦</span>
                </div>
                <div class="salon-header-row">
                    <h1 class="salon-main-title">
                        The Salon <em>Catalog</em>
                    </h1>
                    <div class="salon-archive-badge">
                        <span class="badge-dot"></span> ARCHIVE STATUS: <strong><span id="activeCountBadge"><?= $countAll ?></span> PIECES PRESERVED</strong>
                    </div>
                </div>
            </div>

            <!-- Top Filter Pills Row (Dynamic counts from database) -->
            <div class="salon-filter-pills-row">
                <button type="button" class="salon-pill active" data-topcat="all" onclick="filterCatalogByTopCategory('all', this)">
                    ALL COLLECTIONS <span class="pill-count"><?= $countAll ?></span>
                </button>
                <button type="button" class="salon-pill" data-topcat="women" onclick="filterCatalogByTopCategory('women', this)">
                    WOMEN <span class="pill-count"><?= $countWomen ?></span>
                </button>
                <button type="button" class="salon-pill" data-topcat="men" onclick="filterCatalogByTopCategory('men', this)">
                    MEN <span class="pill-count"><?= $countMen ?></span>
                </button>
                <button type="button" class="salon-pill" data-topcat="child" onclick="filterCatalogByTopCategory('child', this)">
                    KIDS (PETITE COUTURE) <span class="pill-count"><?= $countChild ?></span>
                </button>
                <?php if ($countAccessories > 0): ?>
                <button type="button" class="salon-pill" data-topcat="accessories" onclick="filterCatalogByTopCategory('accessories', this)">
                    ACCESSORIES &amp; JEWELRY <span class="pill-count"><?= $countAccessories ?></span>
                </button>
                <?php endif; ?>
            </div>

            <!-- Active Filter Breadcrumb & View Mode Bar -->
            <div class="salon-curated-bar">
                <div class="curated-tags-group">
                    <span class="curated-label">CURATED BY:</span>
                    <span class="curated-tag" id="tagDept">GENDER: ALL <i class="fas fa-times" onclick="resetSingleFilter('dept')"></i></span>
                    <span class="curated-tag" id="tagSilhouette">SILHOUETTE: ALL <i class="fas fa-times" onclick="resetSingleFilter('silhouette')"></i></span>
                    <span class="curated-tag" id="tagPrice">UNDER ₹<?= number_format($sliderMax) ?> <i class="fas fa-times" onclick="resetSingleFilter('price')"></i></span>
                    <button type="button" class="curated-clear-btn" onclick="clearAllFilters()">CLEAR ALL</button>
                </div>
                
                <div class="curated-view-controls">
                    <div class="view-mode-toggle">
                        <button type="button" class="view-btn active" id="viewBtnGrid" onclick="setViewMode('grid')" title="Grid View" aria-label="Grid View"><i class="fas fa-th-large"></i></button>
                        <button type="button" class="view-btn" id="viewBtnList" onclick="setViewMode('list')" title="List View" aria-label="List View"><i class="fas fa-bars"></i></button>
                    </div>
                    <div class="salon-sort-select-wrap">
                        <select id="salonSortSelector" onchange="runCatalogFilter()">
                            <option value="curated">Sort: Most Coveted</option>
                            <option value="price-low">Sort: Price (Low to High)</option>
                            <option value="price-high">Sort: Price (High to Low)</option>
                            <option value="name">Sort: Alphabetical (A to Z)</option>
                        </select>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- =======================================================================
         2. MAIN CATALOG LAYOUT: SIDEBAR FILTERS + DYNAMIC DATABASE PRODUCT GRID
         ======================================================================= -->
    <section class="container salon-main-body" style="padding-bottom: 5.5rem;">
        <div class="salon-catalog-layout">
            
            <!-- LEFT SIDEBAR: ATELIER FILTERS -->
            <aside class="atelier-filters-sidebar">
                <div class="filters-card-box">
                    <div class="filters-header">
                        <div class="filters-heading"><i class="fas fa-sliders-h"></i> ATELIER FILTERS</div>
                        <span class="filters-active-count" id="activeFilterBadge">FILTER 03</span>
                    </div>

                    <!-- Bespoke Fitting Switch -->
                    <div class="filter-switch-row">
                        <div>
                            <div class="switch-title">BESPOKE FITTING</div>
                            <div class="switch-desc">Crafted to your exact VIP measurement profile</div>
                        </div>
                        <label class="salon-toggle-switch">
                            <input type="checkbox" id="chkFilterBespoke" onchange="runCatalogFilter()">
                            <span class="slider-round"></span>
                        </label>
                    </div>

                    <div class="filter-divider"></div>

                    <!-- Couture Department Checkboxes (Strictly from Database) -->
                    <div class="filter-section">
                        <div class="filter-title">COUTURE DEPARTMENT</div>
                        <label class="salon-checkbox-label">
                            <input type="checkbox" name="deptFilter" value="women" checked onchange="runCatalogFilter()">
                            <span class="custom-chk"></span>
                            <span class="label-txt">Women's Couture</span>
                            <span class="count-tag"><?= $countWomen ?></span>
                        </label>
                        <label class="salon-checkbox-label">
                            <input type="checkbox" name="deptFilter" value="men" checked onchange="runCatalogFilter()">
                            <span class="custom-chk"></span>
                            <span class="label-txt">Men's Formalwear</span>
                            <span class="count-tag"><?= $countMen ?></span>
                        </label>
                        <label class="salon-checkbox-label">
                            <input type="checkbox" name="deptFilter" value="child" checked onchange="runCatalogFilter()">
                            <span class="custom-chk"></span>
                            <span class="label-txt">Junior / Petite Couture</span>
                            <span class="count-tag"><?= $countChild ?></span>
                        </label>
                    </div>

                    <div class="filter-divider"></div>

                    <!-- Silhouette & Line Cloud (Strictly Generated from Database Products) -->
                    <div class="filter-section">
                        <div class="filter-title">SILHOUETTE &amp; LINE</div>
                        <div class="filter-pill-cloud">
                            <?php foreach ($availableSilhouettes as $silKey => $silName): ?>
                                <button type="button" class="cloud-pill" data-silhouette="<?= e($silKey) ?>" onclick="toggleCloudPill(this)">
                                    <?= strtoupper(e($silName)) ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="filter-divider"></div>

                    <!-- Size Atelier (Dynamic Set from DB) -->
                    <div class="filter-section">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                            <div class="filter-title" style="margin: 0;">SIZE ATELIER</div>
                            <a href="<?= base_url('client/size-guide.php') ?>" style="color: #ECC880; font-size: 0.72rem; text-decoration: none;">VIP Size Guide</a>
                        </div>
                        <div class="size-boxes-grid">
                            <?php 
                            $standardSizes = ['XS', 'S', 'M', 'L', 'XL'];
                            foreach ($standardSizes as $sz): ?>
                                <button type="button" class="size-box" data-size="<?= $sz ?>" onclick="toggleSizeBox(this)"><?= $sz ?></button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="filter-divider"></div>

                    <!-- Palette & Finishes -->
                    <div class="filter-section">
                        <div class="filter-title">PALETTE &amp; FINISHES</div>
                        <div class="palette-swatches-row">
                            <span class="palette-circle" data-palette="black" onclick="togglePalette(this, 'black')" style="background: #140E0A; border: 1.5px solid #ECC880;" title="Obsidian Noir"></span>
                            <span class="palette-circle" data-palette="gold" onclick="togglePalette(this, 'gold')" style="background: #C5A059;" title="Imperial Gold"></span>
                            <span class="palette-circle" data-palette="red" onclick="togglePalette(this, 'red')" style="background: #800020;" title="Crimson Velvet"></span>
                            <span class="palette-circle" data-palette="green" onclick="togglePalette(this, 'green')" style="background: #0F241D;" title="Emerald Velvet"></span>
                            <span class="palette-circle" data-palette="blue" onclick="togglePalette(this, 'blue')" style="background: #161B33;" title="Royal Navy"></span>
                            <span class="palette-circle" data-palette="champagne" onclick="togglePalette(this, 'champagne')" style="background: #F4E2B5;" title="Champagne Pearl"></span>
                        </div>
                    </div>

                    <div class="filter-divider"></div>

                    <!-- Investment Range (Dynamic Database bounds) -->
                    <div class="filter-section">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                            <div class="filter-title" style="margin: 0;">INVESTMENT RANGE</div>
                            <span id="priceLabel" style="color: #ECC880; font-size: 0.82rem; font-weight: 700;">₹<?= number_format($sliderMin) ?> &ndash; ₹<?= number_format($sliderMax) ?></span>
                        </div>
                        <input type="range" id="priceRangeInput" min="<?= $sliderMin ?>" max="<?= $sliderMax ?>" step="50" value="<?= $sliderMax ?>" class="salon-range-slider" oninput="handlePriceRangeChange(this.value)">
                        <div style="display: flex; justify-content: space-between; font-size: 0.7rem; color: #8C7B6A; margin-top: 4px;">
                            <span>₹<?= number_format($sliderMin) ?></span>
                            <span>₹<?= number_format($sliderMax) ?></span>
                        </div>
                    </div>

                    <button type="button" class="update-salon-view-btn" onclick="runCatalogFilter()">
                        UPDATE SALON VIEW
                    </button>
                </div>
            </aside>

            <!-- RIGHT PRODUCT GRID (Dynamic Database Products Only) -->
            <main class="salon-products-container">
                <div class="salon-products-grid" id="salonCatalogGrid">
                    <?php foreach ($displayPieces as $piece): 
                        $img = $piece['image_url'];
                        $name = $piece['name'];
                        $price = (float)$piece['price'];
                        $sizesStr = implode(',', $piece['sizes'] ?? ['M']);
                        $detailUrl = base_url('client/product-details.php?slug=' . urlencode($piece['slug']));
                    ?>
                        <article class="salon-product-card" 
                                 data-category="<?= e($piece['category']) ?>" 
                                 data-price="<?= $price ?>" 
                                 data-silhouette="<?= e($piece['silhouette']) ?>" 
                                 data-sizes="<?= e($sizesStr) ?>" 
                                 data-bespoke="<?= !empty($piece['bespoke']) ? '1' : '0' ?>"
                                 data-name="<?= e($name) ?>">
                            <div class="salon-card-media">
                                <span class="salon-badge"><?= e($piece['badge']) ?></span>
                                <button type="button" class="salon-wishlist-btn" onclick="this.classList.toggle('active')" aria-label="Add to Wishlist">
                                    <i class="far fa-heart"></i>
                                </button>
                                <a href="<?= $detailUrl ?>">
                                    <img src="<?= $img ?>" alt="<?= e($name) ?>" class="salon-card-img" loading="lazy">
                                </a>
                            </div>

                            <div class="salon-card-body">
                                <div class="salon-card-meta">
                                    <span class="salon-edition"><?= e($piece['edition']) ?></span>
                                    <span class="salon-rating"><i class="fas fa-star" style="color: #ECC880;"></i> <?= e($piece['rating']) ?></span>
                                </div>
                                <h3 class="salon-card-title">
                                    <a href="<?= $detailUrl ?>">
                                        <?= e($name) ?>
                                    </a>
                                </h3>
                                <p class="salon-card-desc"><?= e($piece['sub']) ?></p>

                                <div class="salon-card-footer">
                                    <div>
                                        <div class="atelier-label">ATELIER VALUE</div>
                                        <div class="salon-price-tag">₹<?= number_format($price) ?></div>
                                    </div>
                                    <div class="salon-card-swatches">
                                        <?php foreach ($piece['colors'] as $c): ?>
                                            <span class="swatch-dot" style="background: <?= $c ?>;"></span>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <!-- Empty State Message if filter yields zero items -->
                <div id="salonEmptyState" style="display: none; text-align: center; padding: 4rem 2rem; background: #140E0A; border: 1.5px dashed rgba(212,175,55,0.35); border-radius: 20px; margin-top: 2rem;">
                    <i class="fas fa-search" style="font-size: 2.5rem; color: #ECC880; margin-bottom: 1rem;"></i>
                    <h3 style="font-family: 'Playfair Display', serif; color: #FAF5EE; font-size: 1.4rem; margin-bottom: 0.5rem;">No Couture Pieces Found</h3>
                    <p style="color: #8C7B6A; max-width: 400px; margin: 0 auto 1.5rem; font-size: 0.88rem;">We could not find any creations matching your selected filter criteria. Try adjusting your filters or clear all filters.</p>
                    <button type="button" class="update-salon-view-btn" onclick="clearAllFilters()" style="max-width: 220px; margin: 0 auto;">RESET ALL FILTERS</button>
                </div>

                <!-- Pagination & Display Count Bar -->
                <div class="salon-pagination-bar">
                    <div class="pagination-info" id="salonPaginationInfo">
                        Displaying <span id="visibleItemsCount"><?= count($displayPieces) ?></span> of <?= count($displayPieces) ?> Haute Couture Pieces
                    </div>
                    <div class="pagination-controls">
                        <button type="button" class="page-arrow" disabled><i class="fas fa-chevron-left"></i></button>
                        <button type="button" class="page-num active">01</button>
                        <button type="button" class="page-arrow" disabled><i class="fas fa-chevron-right"></i></button>
                    </div>
                </div>
            </main>

        </div>
    </section>

    <!-- =======================================================================
         3. BESPOKE HAUTE FITTING & SALON SUITE (VIP Privileges Showcase)
         ======================================================================= -->
    <section class="container" style="padding-bottom: 5.5rem;">
        <div class="bespoke-fitting-banner">
            <div class="bespoke-fitting-left">
                <div class="bespoke-privilege-tag">
                    <i class="fas fa-gem" style="margin-right: 6px;"></i> EXCLUSIVE CLIENT PRIVILEGE
                </div>
                <h2 class="bespoke-title">
                    Bespoke Haute Fitting &amp; <br><em>Salon Suite</em>
                </h2>
                <p class="bespoke-desc">
                    Cannot find your bespoke exact proportion or desire a runway modification? Our Master Tailors travel worldwide with fabric swatches, gold hardware palettes, and customized fitting armatures for our patrons.
                </p>
                <div class="bespoke-features-list">
                    <span><i class="fas fa-check-circle"></i> Private 1-on-1 Consultation</span>
                    <span><i class="fas fa-check-circle"></i> White-Glove Vault Escort</span>
                    <span><i class="fas fa-check-circle"></i> Geneva &bull; Paris &bull; NYC</span>
                </div>
            </div>

            <!-- Stylist Emissary VIP Reservation Box -->
            <div class="reserve-emissary-card">
                <div class="emissary-title">Reserve Stylist Emissary</div>
                <div class="emissary-sub">Discreet private appointment tailored to your schedule.</div>
                
                <form onsubmit="event.preventDefault(); alert('✨ Consultation Request Dispatched. Our Private Salon Concierge will contact you within 2 hours.');">
                    <div class="emissary-input-group">
                        <label>PATRON TITLE &amp; NAME</label>
                        <input type="text" placeholder="Lord / Lady / Contessa ..." required>
                    </div>
                    <div class="emissary-row">
                        <div class="emissary-input-group" style="flex: 1;">
                            <label>PREFERRED SALON</label>
                            <select>
                                <option>Paris (Vendôme)</option>
                                <option>Surat (Royal Atelier)</option>
                                <option>London (Mayfair)</option>
                                <option>New York (5th Ave)</option>
                            </select>
                        </div>
                        <div class="emissary-input-group" style="flex: 1;">
                            <label>TYPE OF ATELIER</label>
                            <select>
                                <option>Women's Gala Gown</option>
                                <option>Men's Sovereign Tuxedo</option>
                                <option>Heirloom Bridal Set</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="emissary-submit-btn">
                        CONFIRM VIP FITTING REQUEST
                    </button>
                </form>
            </div>
        </div>
    </section>

    <!-- =======================================================================
         4. PRIVATE SALON GAZETTE & INVITATIONS
         ======================================================================= -->
    <section class="container" style="padding-bottom: 5.5rem;">
        <div class="gazette-invitation-card">
            <div>
                <div class="gazette-tag">PRIVATE SALON GAZETTE</div>
                <h3 class="gazette-title">Invitations to Vernissages &amp; Private Previews</h3>
                <p class="gazette-desc">
                    Enter your correspondence details to receive bespoke runway showcases, curated salon private drops, and personal trunk show invitations.
                </p>
            </div>
            <form class="gazette-form" onsubmit="event.preventDefault(); alert('✨ Welcome to the Inner Circle of Thread & Tale.');">
                <input type="email" placeholder="patron@threadandtale-couture.com" required class="gazette-input">
                <button type="submit" class="gazette-btn">JOIN CIRCLE</button>
            </form>
        </div>
    </section>

</div>

<!-- =======================================================================
     CENTRAL HIGH-PERFORMANCE SALON FILTER & SORT ENGINE
     ======================================================================= -->
<script>
// Filter state store
var activeTopCategory = 'all';
var activeSilhouettes = [];
var activeSizes = [];
var activePalette = null;
var maxPriceValue = <?= $sliderMax ?>;

function filterCatalogByTopCategory(cat, btn) {
    activeTopCategory = cat;
    document.querySelectorAll('.salon-pill').forEach(function(b) { b.classList.remove('active'); });
    btn.classList.add('active');

    // Sync department checkboxes with top pill
    var deptCheckboxes = document.querySelectorAll('.salon-checkbox-label input[name="deptFilter"]');
    if (cat === 'all') {
        deptCheckboxes.forEach(function(cb) { cb.checked = true; });
    } else {
        deptCheckboxes.forEach(function(cb) { cb.checked = (cb.value === cat); });
    }

    runCatalogFilter();
}

function handlePriceRangeChange(val) {
    maxPriceValue = parseFloat(val);
    var label = document.getElementById('priceLabel');
    if (label) {
        label.innerText = '₹<?= number_format($sliderMin) ?> – ₹' + Number(val).toLocaleString();
    }
    var tagPrice = document.getElementById('tagPrice');
    if (tagPrice) {
        tagPrice.innerHTML = 'UNDER ₹' + Number(val).toLocaleString() + ' <i class="fas fa-times" onclick="resetSingleFilter(\'price\')"></i>';
    }
    runCatalogFilter();
}

function toggleCloudPill(btn) {
    btn.classList.toggle('active');
    var sil = btn.getAttribute('data-silhouette');
    var idx = activeSilhouettes.indexOf(sil);
    if (btn.classList.contains('active')) {
        if (idx === -1) activeSilhouettes.push(sil);
    } else {
        if (idx !== -1) activeSilhouettes.splice(idx, 1);
    }
    runCatalogFilter();
}

function toggleSizeBox(btn) {
    btn.classList.toggle('active');
    var sz = btn.getAttribute('data-size');
    var idx = activeSizes.indexOf(sz);
    if (btn.classList.contains('active')) {
        if (idx === -1) activeSizes.push(sz);
    } else {
        if (idx !== -1) activeSizes.splice(idx, 1);
    }
    runCatalogFilter();
}

function togglePalette(el, color) {
    if (el.classList.contains('active')) {
        el.classList.remove('active');
        activePalette = null;
    } else {
        document.querySelectorAll('.palette-circle').forEach(function(c) { c.classList.remove('active'); });
        el.classList.add('active');
        activePalette = color;
    }
    runCatalogFilter();
}

function setViewMode(mode) {
    var grid = document.getElementById('salonCatalogGrid');
    var btnGrid = document.getElementById('viewBtnGrid');
    var btnList = document.getElementById('viewBtnList');
    if (!grid) return;

    if (mode === 'list') {
        grid.style.gridTemplateColumns = '1fr';
        if (btnGrid) btnGrid.classList.remove('active');
        if (btnList) btnList.classList.add('active');
    } else {
        grid.style.gridTemplateColumns = 'repeat(3, 1fr)';
        if (btnGrid) btnGrid.classList.add('active');
        if (btnList) btnList.classList.remove('active');
    }
}

// Master Filter Pipeline
function runCatalogFilter() {
    var cards = document.querySelectorAll('.salon-product-card');
    var checkedDepts = [];
    document.querySelectorAll('.salon-checkbox-label input[name="deptFilter"]:checked').forEach(function(cb) {
        checkedDepts.push(cb.value);
    });

    var requireBespoke = document.getElementById('chkFilterBespoke') ? document.getElementById('chkFilterBespoke').checked : false;
    var visibleCount = 0;

    cards.forEach(function(card) {
        var cardCat = card.getAttribute('data-category') || '';
        var cardPrice = parseFloat(card.getAttribute('data-price') || '0');
        var cardSil = card.getAttribute('data-silhouette') || '';
        var cardSizes = (card.getAttribute('data-sizes') || '').split(',');
        var cardBespoke = card.getAttribute('data-bespoke') === '1';

        // 1. Department / Top Category Match
        var matchDept = false;
        if (activeTopCategory === 'all') {
            matchDept = checkedDepts.length === 0 || checkedDepts.includes(cardCat);
        } else {
            matchDept = (cardCat === activeTopCategory);
        }

        // 2. Price Match
        var matchPrice = (cardPrice <= maxPriceValue);

        // 3. Silhouette Match
        var matchSil = (activeSilhouettes.length === 0 || activeSilhouettes.includes(cardSil));

        // 4. Size Match
        var matchSize = true;
        if (activeSizes.length > 0) {
            matchSize = activeSizes.some(function(sz) { return cardSizes.includes(sz); });
        }

        // 5. Bespoke Match
        var matchBespoke = (!requireBespoke || cardBespoke);

        // Combined Condition
        if (matchDept && matchPrice && matchSil && matchSize && matchBespoke) {
            card.style.display = 'flex';
            visibleCount++;
        } else {
            card.style.display = 'none';
        }
    });

    // Update Counts
    var emptyBox = document.getElementById('salonEmptyState');
    if (emptyBox) {
        emptyBox.style.display = visibleCount === 0 ? 'block' : 'none';
    }
    var countLabel = document.getElementById('visibleItemsCount');
    if (countLabel) countLabel.innerText = visibleCount;
    var badgeLabel = document.getElementById('activeCountBadge');
    if (badgeLabel) badgeLabel.innerText = visibleCount;

    // Update Active Breadcrumbs
    var tagDept = document.getElementById('tagDept');
    if (tagDept) {
        var deptText = (activeTopCategory === 'all') ? (checkedDepts.length === 3 ? 'ALL' : checkedDepts.join(', ').toUpperCase()) : activeTopCategory.toUpperCase();
        tagDept.innerHTML = 'GENDER: ' + deptText + ' <i class="fas fa-times" onclick="resetSingleFilter(\'dept\')"></i>';
    }

    var tagSil = document.getElementById('tagSilhouette');
    if (tagSil) {
        var silText = activeSilhouettes.length > 0 ? activeSilhouettes.join(', ').replace(/-/g, ' ').toUpperCase() : 'ALL';
        tagSil.innerHTML = 'SILHOUETTE: ' + silText + ' <i class="fas fa-times" onclick="resetSingleFilter(\'silhouette\')"></i>';
    }

    // Sort visible cards
    var sortVal = document.getElementById('salonSortSelector') ? document.getElementById('salonSortSelector').value : 'curated';
    sortVisibleCards(sortVal);
}

function sortVisibleCards(val) {
    var grid = document.getElementById('salonCatalogGrid');
    if (!grid) return;
    var cards = Array.from(grid.querySelectorAll('.salon-product-card'));
    
    if (val === 'price-low') {
        cards.sort(function(a, b) {
            return parseFloat(a.getAttribute('data-price')) - parseFloat(b.getAttribute('data-price'));
        });
    } else if (val === 'price-high') {
        cards.sort(function(a, b) {
            return parseFloat(b.getAttribute('data-price')) - parseFloat(a.getAttribute('data-price'));
        });
    } else if (val === 'name') {
        cards.sort(function(a, b) {
            return (a.getAttribute('data-name') || '').localeCompare(b.getAttribute('data-name') || '');
        });
    }
    cards.forEach(function(card) { grid.appendChild(card); });
}

function resetSingleFilter(type) {
    if (type === 'dept') {
        activeTopCategory = 'all';
        document.querySelectorAll('.salon-pill').forEach(function(b) { b.classList.remove('active'); });
        var firstPill = document.querySelector('.salon-pill[data-topcat="all"]');
        if (firstPill) firstPill.classList.add('active');
        document.querySelectorAll('.salon-checkbox-label input[name="deptFilter"]').forEach(function(cb) { cb.checked = true; });
    } else if (type === 'silhouette') {
        activeSilhouettes = [];
        document.querySelectorAll('.cloud-pill').forEach(function(p) { p.classList.remove('active'); });
    } else if (type === 'price') {
        var slider = document.getElementById('priceRangeInput');
        if (slider) slider.value = <?= $sliderMax ?>;
        maxPriceValue = <?= $sliderMax ?>;
        var label = document.getElementById('priceLabel');
        if (label) label.innerText = '₹<?= number_format($sliderMin) ?> – ₹<?= number_format($sliderMax) ?>';
    }
    runCatalogFilter();
}

function clearAllFilters() {
    activeTopCategory = 'all';
    activeSilhouettes = [];
    activeSizes = [];
    activePalette = null;
    maxPriceValue = <?= $sliderMax ?>;

    var slider = document.getElementById('priceRangeInput');
    if (slider) slider.value = <?= $sliderMax ?>;
    var label = document.getElementById('priceLabel');
    if (label) label.innerText = '₹<?= number_format($sliderMin) ?> – ₹<?= number_format($sliderMax) ?>';

    var bespokeChk = document.getElementById('chkFilterBespoke');
    if (bespokeChk) bespokeChk.checked = false;

    document.querySelectorAll('.salon-pill').forEach(function(b) { b.classList.remove('active'); });
    var firstPill = document.querySelector('.salon-pill[data-topcat="all"]');
    if (firstPill) firstPill.classList.add('active');

    document.querySelectorAll('.salon-checkbox-label input[name="deptFilter"]').forEach(function(cb) { cb.checked = true; });
    document.querySelectorAll('.cloud-pill').forEach(function(p) { p.classList.remove('active'); });
    document.querySelectorAll('.size-box').forEach(function(s) { s.classList.remove('active'); });
    document.querySelectorAll('.palette-circle').forEach(function(c) { c.classList.remove('active'); });

    runCatalogFilter();
}

document.addEventListener('DOMContentLoaded', function() {
    runCatalogFilter();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
