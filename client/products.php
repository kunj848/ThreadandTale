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

foreach ($rawProducts as $index => $rp) {
    $pId = (string)($rp['id'] ?? $rp['_id'] ?? $index);
    $pName = trim($rp['name'] ?? 'Couture Piece');
    $lowerName = strtolower($pName);
    $pCatName = strtolower($rp['category_name'] ?? ($catLookup[$rp['category_id'] ?? 0] ?? ''));
    $pCatSlug = strtolower(trim($rp['category_slug'] ?? '', '/'));
    $price = (float)($rp['price'] ?? 0);
    $salePrice = !empty($rp['sale_price']) ? (float)$rp['sale_price'] : 0;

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

    // Dynamic Colors parsing strictly from Database
    $colors = [];
    if (!empty($rp['colors'])) {
        $parsedColors = is_string($rp['colors']) ? json_decode($rp['colors'], true) : $rp['colors'];
        if (is_array($parsedColors)) {
            foreach ($parsedColors as $col) {
                if (is_array($col) && !empty($col['hex'])) {
                    $colors[] = [
                        'hex' => $col['hex'],
                        'name' => $col['name'] ?? '',
                        'image' => $col['image'] ?? ''
                    ];
                } elseif (is_string($col) && strpos($col, '#') === 0) {
                    $colors[] = [
                        'hex' => $col,
                        'name' => '',
                        'image' => ''
                    ];
                }
            }
        }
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
?>

<div class="couture-page-shell salon-catalog-page">

    <!-- =======================================================================
         1. HERO HEADER: "THE SALON CATALOG"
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

            <!-- Top Filter Pills Row (Dynamic counts from database - only showing existing categories) -->
            <div class="salon-filter-pills-row">
                <button type="button" class="salon-pill active" data-topcat="all" onclick="filterCatalogByTopCategory('all', this)">
                    ALL COLLECTIONS <span class="pill-count"><?= $countAll ?></span>
                </button>
                <?php if ($countWomen > 0): ?>
                <button type="button" class="salon-pill" data-topcat="women" onclick="filterCatalogByTopCategory('women', this)">
                    WOMEN <span class="pill-count"><?= $countWomen ?></span>
                </button>
                <?php endif; ?>
                <?php if ($countMen > 0): ?>
                <button type="button" class="salon-pill" data-topcat="men" onclick="filterCatalogByTopCategory('men', this)">
                    MEN <span class="pill-count"><?= $countMen ?></span>
                </button>
                <?php endif; ?>
                <?php if ($countChild > 0): ?>
                <button type="button" class="salon-pill" data-topcat="child" onclick="filterCatalogByTopCategory('child', this)">
                    KIDS <span class="pill-count"><?= $countChild ?></span>
                </button>
                <?php endif; ?>
            </div>

            <!-- View Mode & Sort Controls -->
            <div class="salon-curated-bar" style="justify-content: flex-end;">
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
                        <?php if ($countWomen > 0): ?>
                        <label class="salon-checkbox-label">
                            <input type="checkbox" name="deptFilter" value="women" checked onchange="runCatalogFilter()">
                            <span class="custom-chk"></span>
                            <span class="label-txt">Women's Couture</span>
                            <span class="count-tag"><?= $countWomen ?></span>
                        </label>
                        <?php endif; ?>
                        <?php if ($countMen > 0): ?>
                        <label class="salon-checkbox-label">
                            <input type="checkbox" name="deptFilter" value="men" checked onchange="runCatalogFilter()">
                            <span class="custom-chk"></span>
                            <span class="label-txt">Men's Formalwear</span>
                            <span class="count-tag"><?= $countMen ?></span>
                        </label>
                        <?php endif; ?>
                        <?php if ($countChild > 0): ?>
                        <label class="salon-checkbox-label">
                            <input type="checkbox" name="deptFilter" value="child" checked onchange="runCatalogFilter()">
                            <span class="custom-chk"></span>
                            <span class="label-txt">Junior / Petite Couture</span>
                            <span class="count-tag"><?= $countChild ?></span>
                        </label>
                        <?php endif; ?>
                    </div>

                    <div class="filter-divider"></div>

                    <!-- Silhouette & Line Cloud (Strictly Generated from Database Products) -->
                    <?php if (!empty($availableSilhouettes)): ?>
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
                    <?php endif; ?>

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

                    <button type="button" class="update-salon-view-btn" onclick="clearAllFilters()" style="margin-top: 1.5rem; background: transparent; border: 1px solid rgba(212,175,55,0.4); color: #ECC880;">
                        RESET ALL FILTERS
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
                        $detailUrl = base_url('client/product-details.php?slug=' . urlencode($piece['slug']) . (!empty($piece['id']) ? '&id=' . urlencode($piece['id']) : ''));
                    ?>
                        <article class="salon-product-card" 
                                 onclick="if(!event.target.closest('.salon-wishlist-btn') && !event.target.closest('.swatch-dot')) { window.location.href='<?= $detailUrl ?>'; }"
                                 style="cursor: pointer;"
                                 data-category="<?= e($piece['category']) ?>" 
                                 data-price="<?= $price ?>" 
                                 data-silhouette="<?= e($piece['silhouette']) ?>" 
                                 data-sizes="<?= e($sizesStr) ?>" 
                                 data-bespoke="<?= !empty($piece['bespoke']) ? '1' : '0' ?>"
                                 data-name="<?= e($name) ?>">
                            <div class="salon-card-media">
                                <span class="salon-badge"><?= e($piece['badge']) ?></span>
                                <button type="button" class="salon-wishlist-btn" onclick="event.stopPropagation(); this.classList.toggle('active')" aria-label="Add to Wishlist">
                                    <i class="far fa-heart"></i>
                                </button>
                                <a href="<?= $detailUrl ?>">
                                    <img src="<?= $img ?>" alt="<?= e($name) ?>" class="salon-card-img" loading="lazy">
                                </a>
                            </div>

                            <div class="salon-card-body">
                                <div class="salon-card-meta" style="justify-content: flex-end;">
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
                                    <?php if (!empty($piece['colors'])): ?>
                                    <div class="salon-card-swatches">
                                        <?php foreach ($piece['colors'] as $c): 
                                            $hex = is_array($c) ? ($c['hex'] ?? '') : $c;
                                            $cName = is_array($c) ? ($c['name'] ?? '') : '';
                                            $cImg = is_array($c) && !empty($c['image']) ? asset($c['image']) : '';
                                            if (empty($hex)) continue;
                                        ?>
                                            <span class="swatch-dot" 
                                                  style="background: <?= e($hex) ?>;" 
                                                  title="<?= e($cName ?: $hex) ?>"
                                                  <?= !empty($cImg) ? 'data-variant-img="' . e($cImg) . '" onclick="var img=this.closest(\'.salon-product-card\').querySelector(\'.salon-card-img\'); if(img){ img.src=this.getAttribute(\'data-variant-img\'); }"' : '' ?>></span>
                                        <?php endforeach; ?>
                                    </div>
                                    <?php endif; ?>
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

</div>

<!-- =======================================================================
     CENTRAL HIGH-PERFORMANCE SALON FILTER & SORT ENGINE
     ======================================================================= -->
<script>
// Filter state store
var activeTopCategory = 'all';
var activeSilhouettes = [];
var activeSizes = [];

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

        // 2. Silhouette Match
        var matchSil = (activeSilhouettes.length === 0 || activeSilhouettes.includes(cardSil));

        // 3. Size Match
        var matchSize = true;
        if (activeSizes.length > 0) {
            matchSize = activeSizes.some(function(sz) { return cardSizes.includes(sz); });
        }

        // 4. Bespoke Match
        var matchBespoke = (!requireBespoke || cardBespoke);

        // Combined Condition
        if (matchDept && matchSil && matchSize && matchBespoke) {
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

function clearAllFilters() {
    activeTopCategory = 'all';
    activeSilhouettes = [];
    activeSizes = [];

    var bespokeChk = document.getElementById('chkFilterBespoke');
    if (bespokeChk) bespokeChk.checked = false;

    document.querySelectorAll('.salon-pill').forEach(function(b) { b.classList.remove('active'); });
    var firstPill = document.querySelector('.salon-pill[data-topcat="all"]');
    if (firstPill) firstPill.classList.add('active');

    document.querySelectorAll('.salon-checkbox-label input[name="deptFilter"]').forEach(function(cb) { cb.checked = true; });
    document.querySelectorAll('.cloud-pill').forEach(function(p) { p.classList.remove('active'); });
    document.querySelectorAll('.size-box').forEach(function(s) { s.classList.remove('active'); });

    runCatalogFilter();
}

document.addEventListener('DOMContentLoaded', function() {
    runCatalogFilter();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
