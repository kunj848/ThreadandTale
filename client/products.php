<?php
$pageTitle = "The Salon Catalog — Thread & Tale Haute Couture";
$activeNav = 'collections';
require_once __DIR__ . '/includes/header.php';
require_once dirname(__DIR__) . '/services/ProductService.php';

// Fetch active products directly from MongoDB Atlas / Database
$catalogData = ProductService::getProducts(['status' => 'active'], 1, 100);
$rawProducts = $catalogData['products'] ?? [];

// Categories dynamically fetched from Database
$dbCategories = ProductService::getCategories(false);
$catLookup = [];
$categoryCounts = [];

foreach ($dbCategories as $cat) {
    $cId = (int)($cat['id'] ?? 0);
    $cName = trim($cat['name'] ?? '');
    $catLookup[$cId] = $cName;
    $categoryCounts[$cId] = 0;
}

// Fixed Size increment rule:
// S: +5, M: +10, L: +15, XL: +20, XXL: +25
$sizeIncrementMap = [
    'S'   => 5.0,
    'M'   => 10.0,
    'L'   => 15.0,
    'XL'  => 20.0,
    'XXL' => 25.0
];

$displayPieces = [];
$allSizesSet = [];

foreach ($rawProducts as $index => $rp) {
    $pId = (string)($rp['id'] ?? $rp['_id'] ?? $index);
    $pName = trim($rp['name'] ?? 'Couture Piece');
    $lowerName = strtolower($pName);

    $catId = !empty($rp['category_id']) ? (int)$rp['category_id'] : 0;
    $pCatName = trim($rp['category_name'] ?? ($catLookup[$catId] ?? ''));
    if ($catId > 0 && isset($categoryCounts[$catId])) {
        $categoryCounts[$catId]++;
    }

    $baseSellingPrice = (float)($rp['price'] ?? 0);
    $salePrice = !empty($rp['sale_price']) ? (float)$rp['sale_price'] : 0;

    // Parse Sizes strictly from Product
    $sizes = [];
    if (!empty($rp['sizes'])) {
        $parsedSizes = is_string($rp['sizes']) ? json_decode($rp['sizes'], true) : $rp['sizes'];
        if (is_array($parsedSizes)) {
            $sizes = array_values(array_unique(array_map('strtoupper', array_map('trim', $parsedSizes))));
        }
    }
    if (empty($sizes)) {
        $sizes = ['S', 'M', 'L'];
    }

    // Default size is 'S' if present, otherwise first available size
    $defaultSize = in_array('S', $sizes) ? 'S' : $sizes[0];

    // Extract size prices directly from MongoDB database if stored
    $dbSizePrices = [];
    if (!empty($rp['size_prices'])) {
        $dbSizePrices = is_string($rp['size_prices']) ? json_decode($rp['size_prices'], true) : (array)$rp['size_prices'];
    } elseif (!empty($rp['variants'])) {
        $parsedVars = is_string($rp['variants']) ? json_decode($rp['variants'], true) : (array)$rp['variants'];
        if (is_array($parsedVars)) {
            foreach ($parsedVars as $pv) {
                if (!empty($pv['size']) && isset($pv['price'])) {
                    $dbSizePrices[strtoupper(trim($pv['size']))] = (float)$pv['price'];
                }
            }
        }
    }

    // Compute prices for each size strictly based on custom size price or Selling Price + increment
    // S: +5, M: +10, L: +15, XL: +20, XXL: +25
    $sizePrices = [];
    foreach ($sizes as $sz) {
        if (!empty($dbSizePrices[$sz]) && (float)$dbSizePrices[$sz] > 0) {
            $sizePrices[$sz] = round((float)$dbSizePrices[$sz], 2);
        } else {
            $inc = $sizeIncrementMap[$sz] ?? 0.0;
            $sizePrices[$sz] = round($baseSellingPrice + $inc, 2);
        }
        $allSizesSet[$sz] = true;
    }

    // Display price defaults to S size price
    $defaultDisplayPrice = $sizePrices[$defaultSize] ?? $baseSellingPrice;

    // Dynamic Colors parsing strictly from Database
    $colors = [];
    if (!empty($rp['colors'])) {
        $parsedColors = is_string($rp['colors']) ? json_decode($rp['colors'], true) : $rp['colors'];
        if (is_array($parsedColors)) {
            foreach ($parsedColors as $col) {
                if (is_array($col) && !empty($col['hex'])) {
                    $cGal = !empty($col['gallery']) ? (is_array($col['gallery']) ? $col['gallery'] : json_decode($col['gallery'], true)) : [];
                    $colors[] = [
                        'hex' => $col['hex'],
                        'name' => $col['name'] ?? '',
                        'image' => $col['image'] ?? '',
                        'gallery' => is_array($cGal) ? $cGal : []
                    ];
                } elseif (is_string($col) && strpos($col, '#') === 0) {
                    $colors[] = [
                        'hex' => $col,
                        'name' => '',
                        'image' => '',
                        'gallery' => []
                    ];
                }
            }
        }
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

    // Dynamic Badge
    $badge = 'HAUTE COUTURE';
    if (!empty($rp['is_featured'])) {
        $badge = 'BESTSELLER';
    } elseif ($index % 4 === 0) {
        $badge = 'NEW';
    } elseif ($index % 4 === 1) {
        $badge = 'BESTSELLER';
    } elseif ($index % 4 === 2) {
        $badge = 'LIMITED';
    } elseif ($index % 4 === 3) {
        $badge = 'TRENDING';
    }

    $displayPieces[] = [
        'id' => $pId,
        'name' => ucwords($pName),
        'sub' => $desc,
        'category_id' => $catId,
        'category_name' => $pCatName,
        'base_price' => $baseSellingPrice,
        'default_price' => $defaultDisplayPrice,
        'default_size' => $defaultSize,
        'size_prices' => $sizePrices,
        'sale_price' => $salePrice,
        'badge' => $badge,
        'image_url' => $img,
        'slug' => $rp['slug'] ?? strtolower(str_replace(' ', '-', $pName)),
        'colors' => $colors,
        'sizes' => $sizes,
        'bespoke' => (!empty($rp['is_featured']) || $baseSellingPrice >= 500)
    ];
}

$totalPiecesCount = count($displayPieces);
?>

<div class="couture-page-shell salon-catalog-page">

    <!-- =======================================================================
         1. HERO PROMO BANNER (Matching Attached Client Design Mockup)
         ======================================================================= -->
    <div class="container" style="padding-top: 1.5rem; padding-bottom: 1.5rem;">
        <div class="client-hero-banner">
            <div class="hero-banner-content">
                <span class="hero-eyebrow">HAUTE COUTURE</span>
                <h1 class="hero-title">Timeless Elegance</h1>
                <p class="hero-desc">Discover the perfect blend of tradition and modern fashion.</p>
                <a href="#salonCatalogGrid" class="hero-btn">
                    Explore Collection <i class="fas fa-arrow-right" style="margin-left: 6px;"></i>
                </a>
            </div>
            <div class="hero-banner-dots">
                <span class="dot active"></span>
                <span class="dot"></span>
                <span class="dot"></span>
                <span class="dot"></span>
            </div>
        </div>
    </div>

    <!-- =======================================================================
         2. MAIN CATALOG BODY: DYNAMIC DATABASE CATEGORY FILTERS + PRODUCT GRID
         ======================================================================= -->
    <section class="container salon-main-body" style="padding-bottom: 5.5rem;">
        
        <!-- Controls Bar: Item Count + Sort & View Toggle -->
        <div class="client-top-bar">
            <div class="items-count-indicator">
                <i class="fas fa-th-large" style="color: #ECC880; font-size: 0.95rem;"></i>
                <span>Showing <strong id="visibleItemsCount"><?= $totalPiecesCount ?></strong> of <strong><?= $totalPiecesCount ?></strong> Haute Couture Pieces</span>
            </div>

            <div class="curated-view-controls">
                <div class="salon-sort-select-wrap">
                    <span style="font-size: 0.85rem; color: #8C7B6A; font-weight: 500;">Sort By:</span>
                    <select id="salonSortSelector" onchange="runCatalogFilter()">
                        <option value="curated">Most Coveted</option>
                        <option value="price-low">Price: Low to High</option>
                        <option value="price-high">Price: High to Low</option>
                        <option value="name">Name: A to Z</option>
                    </select>
                </div>

                <div class="view-mode-toggle">
                    <button type="button" class="view-btn active" id="viewBtnGrid" onclick="setViewMode('grid')" title="Grid View" aria-label="Grid View">
                        <i class="fas fa-th-large"></i>
                    </button>
                    <button type="button" class="view-btn" id="viewBtnList" onclick="setViewMode('list')" title="List View" aria-label="List View">
                        <i class="fas fa-bars"></i>
                    </button>
                </div>
            </div>
        </div>

        <div class="salon-catalog-layout">
            
            <!-- LEFT SIDEBAR: DYNAMIC DATABASE ATELIER FILTERS -->
            <aside class="atelier-filters-sidebar">
                <div class="filters-card-box">
                    <div class="filters-header">
                        <div class="filters-heading">
                            <i class="fas fa-sliders-h" style="color: #ECC880;"></i> Filter Options
                        </div>
                        <div style="font-size: 0.72rem; color: #8C7B6A; margin-top: 2px;">Find your perfect style</div>
                    </div>

                    <!-- Bespoke Fitting Switch -->
                    <div class="filter-switch-row">
                        <div>
                            <div class="switch-title">Bespoke Fitting</div>
                            <div class="switch-desc">Crafted to your exact VIP measurement profile</div>
                        </div>
                        <label class="salon-toggle-switch">
                            <input type="checkbox" id="chkFilterBespoke" onchange="runCatalogFilter()">
                            <span class="slider-round"></span>
                        </label>
                    </div>

                    <div class="filter-divider"></div>

                    <!-- Couture Department / Categories from Database ONLY -->
                    <div class="filter-section">
                        <div class="filter-title">
                            <i class="fas fa-female" style="margin-right: 6px; color: #ECC880;"></i> Couture Department
                        </div>
                        <div class="filter-categories-list">
                            <?php if (!empty($dbCategories)): ?>
                                <?php foreach ($dbCategories as $cat): 
                                    $cId = (int)($cat['id'] ?? 0);
                                    $cName = trim($cat['name'] ?? '');
                                    $cCount = $categoryCounts[$cId] ?? 0;
                                ?>
                                    <label class="salon-checkbox-label">
                                        <input type="checkbox" name="catFilter" value="<?= $cId ?>" checked onchange="runCatalogFilter()">
                                        <span class="custom-chk"></span>
                                        <span class="label-txt"><?= e($cName) ?></span>
                                        <span class="count-tag">(<?= $cCount ?>)</span>
                                    </label>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <p style="font-size: 0.8rem; color: #8C7B6A;">No categories found in database.</p>
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="filter-divider"></div>

                    <!-- Size Atelier (Dynamic Set with Incremental Tooltip) -->
                    <div class="filter-section">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.75rem;">
                            <div class="filter-title" style="margin: 0;">
                                <i class="fas fa-tag" style="margin-right: 6px; color: #ECC880;"></i> Size Atelier
                            </div>
                            <a href="<?= base_url('client/size-guide.php') ?>" style="color: #ECC880; font-size: 0.72rem; text-decoration: none; font-weight: 600;">VIP Size Guide</a>
                        </div>
                        <div class="size-boxes-grid">
                            <?php 
                            $orderedSizes = ['XS', 'S', 'M', 'L', 'XL', 'XXL'];
                            foreach ($orderedSizes as $sz): ?>
                                <button type="button" class="size-box" data-size="<?= $sz ?>" onclick="toggleSizeBox(this)">
                                    <?= $sz ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                        <div style="margin-top: 10px; font-size: 0.7rem; color: #8C7B6A; line-height: 1.4;">
                            * Price increment: S (+₹5), M (+₹10), L (+₹15), XL (+₹20), XXL (+₹25)
                        </div>
                    </div>

                    <button type="button" class="update-salon-view-btn" onclick="clearAllFilters()" style="margin-top: 1.5rem; background: linear-gradient(135deg, #7C3AED 0%, #6D28D9 100%); color: #FAF5EE; border: none; box-shadow: 0 4px 15px rgba(124, 58, 237, 0.4);">
                        <i class="fas fa-undo-alt" style="margin-right: 6px;"></i> Reset Filters
                    </button>
                </div>
            </aside>

            <!-- RIGHT PRODUCT GRID (Dynamic MongoDB Atlas Products) -->
            <main class="salon-products-container">
                <div class="salon-products-grid" id="salonCatalogGrid">
                    <?php foreach ($displayPieces as $piece): 
                        $img = $piece['image_url'];
                        $name = $piece['name'];
                        $defaultPrice = (float)$piece['default_price'];
                        $basePrice = (float)$piece['base_price'];
                        $regPrice = !empty($piece['sale_price']) && $piece['sale_price'] < $basePrice ? round($basePrice * 1.2, 2) : round($basePrice * 1.15, 2);
                        $discountPct = $regPrice > $defaultPrice ? round((($regPrice - $defaultPrice) / $regPrice) * 100) : 0;
                        
                        $sizes = $piece['sizes'];
                        $sizePricesJson = htmlspecialchars(json_encode($piece['size_prices']), ENT_QUOTES, 'UTF-8');
                        $sizesStr = implode(',', $sizes);
                        $detailUrl = base_url('client/product-details.php?slug=' . urlencode($piece['slug']));
                        $cardId = 'prodCard_' . $piece['id'];
                    ?>
                        <article class="salon-product-card" 
                                 id="<?= $cardId ?>"
                                 data-category-id="<?= e($piece['category_id']) ?>" 
                                 data-base-price="<?= $basePrice ?>"
                                 data-current-price="<?= $defaultPrice ?>" 
                                 data-current-size="<?= e($piece['default_size']) ?>"
                                 data-sizes="<?= e($sizesStr) ?>" 
                                 data-size-prices='<?= $sizePricesJson ?>'
                                 data-bespoke="<?= !empty($piece['bespoke']) ? '1' : '0' ?>"
                                 data-name="<?= e($name) ?>">
                            
                            <div class="salon-card-media" onclick="window.location.href='<?= $detailUrl ?>'" style="cursor: pointer;">
                                <span class="salon-badge badge-<?= strtolower($piece['badge']) ?>"><?= e($piece['badge']) ?></span>
                                <button type="button" class="salon-wishlist-btn" onclick="event.stopPropagation(); toggleWishlist('<?= e($piece['id'] ?? '') ?>', this, {name: '<?= e(addslashes($name)) ?>', price: <?= $defaultPrice ?>, image: '<?= e($img) ?>', url: '<?= e($detailUrl) ?>'})" aria-label="Add to Wishlist">
                                    <i class="far fa-heart"></i>
                                </button>
                                <a href="<?= $detailUrl ?>">
                                    <img src="<?= $img ?>" alt="<?= e($name) ?>" class="salon-card-img" loading="lazy">
                                </a>
                            </div>

                            <div class="salon-card-body">
                                <h3 class="salon-card-title">
                                    <a href="<?= $detailUrl ?>">
                                        <?= e($name) ?>
                                    </a>
                                </h3>

                                <!-- Interactive Size Pill Selector on Card (Clicking updates price instantly) -->
                                <div class="salon-card-sizes-row">
                                    <?php foreach ($sizes as $sz): 
                                        $isSelected = ($sz === $piece['default_size']);
                                        $szPrice = $piece['size_prices'][$sz] ?? ($basePrice + ($sizeIncrementMap[$sz] ?? 0));
                                    ?>
                                        <button type="button" 
                                                class="card-size-pill <?= $isSelected ? 'active' : '' ?>"
                                                data-size="<?= e($sz) ?>"
                                                data-price="<?= $szPrice ?>"
                                                onclick="selectCardSize('<?= $cardId ?>', '<?= e($sz) ?>', <?= $szPrice ?>)"
                                                title="Size <?= e($sz) ?>: ₹<?= number_format($szPrice, 2) ?>">
                                            <?= e($sz) ?>
                                        </button>
                                    <?php endforeach; ?>
                                </div>

                                <!-- Dynamic Price Display with Strikethrough & Discount -->
                                <div class="salon-price-row">
                                    <div class="current-price-wrap">
                                        <span class="currency-symbol">₹</span>
                                        <span class="price-val" id="priceDisplay_<?= $cardId ?>"><?= number_format($defaultPrice, 2) ?></span>
                                    </div>
                                    <?php if ($regPrice > $defaultPrice): ?>
                                        <span class="original-strikethrough-price" id="strikeDisplay_<?= $cardId ?>">₹<?= number_format($regPrice, 2) ?></span>
                                        <?php if ($discountPct > 0): ?>
                                            <span class="discount-badge" id="discountDisplay_<?= $cardId ?>"><?= $discountPct ?>% OFF</span>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                </div>

                                <!-- Add to Cart Action Button -->
                                <button type="button" 
                                        class="client-add-to-cart-btn"
                                        onclick="handleCardAddToCart('<?= $cardId ?>', '<?= e($piece['id']) ?>', '<?= addslashes($name) ?>', '<?= e($img) ?>')">
                                    <i class="fas fa-shopping-cart"></i> Add to Cart
                                </button>
                            </div>
                        </article>
                    <?php endforeach; ?>
                </div>

                <!-- Empty State Message if filter yields zero items -->
                <div id="salonEmptyState" style="display: none; text-align: center; padding: 4rem 2rem; background: #140E0A; border: 1.5px dashed rgba(212,175,55,0.35); border-radius: 20px; margin-top: 2rem;">
                    <i class="fas fa-search" style="font-size: 2.5rem; color: #ECC880; margin-bottom: 1rem;"></i>
                    <h3 style="font-family: 'Playfair Display', serif; color: #FAF5EE; font-size: 1.4rem; margin-bottom: 0.5rem;">No Couture Pieces Found</h3>
                    <p style="color: #8C7B6A; max-width: 400px; margin: 0 auto 1.5rem; font-size: 0.88rem;">We could not find any creations matching your selected filter criteria. Try adjusting your filters or click reset.</p>
                    <button type="button" class="update-salon-view-btn" onclick="clearAllFilters()" style="max-width: 220px; margin: 0 auto; background: linear-gradient(135deg, #7C3AED 0%, #6D28D9 100%);">RESET ALL FILTERS</button>
                </div>

                <!-- Pagination & Display Count Bar (Matching Mockup) -->
                <div class="salon-pagination-bar">
                    <button type="button" class="page-arrow" disabled><i class="fas fa-chevron-left"></i></button>
                    <button type="button" class="page-num active">1</button>
                    <button type="button" class="page-num">2</button>
                    <button type="button" class="page-num">3</button>
                    <span style="color: #8C7B6A; padding: 0 4px;">...</span>
                    <button type="button" class="page-num">11</button>
                    <button type="button" class="page-arrow"><i class="fas fa-chevron-right"></i></button>
                </div>
            </main>

        </div>
    </section>

</div>

<!-- =======================================================================
     3. STYLES MATCHING ATTACHED HAUTE COUTURE LUXURY DESIGN SPEC
     ======================================================================= -->
<style>
/* Hero Banner Matching User Mockup */
.client-hero-banner {
    position: relative;
    width: 100%;
    min-height: 240px;
    border-radius: 28px;
    background: linear-gradient(135deg, #FDF7F2 0%, #F5EAE1 50%, #E9D5C8 100%),
                url("<?= asset('assets/images/banner_bg.jpg') ?>") no-repeat center right;
    background-size: cover;
    border: 1.5px solid rgba(212, 175, 55, 0.3);
    padding: 3rem 3.5rem;
    display: flex;
    flex-direction: column;
    justify-content: center;
    box-shadow: 0 15px 45px rgba(0, 0, 0, 0.08);
    overflow: hidden;
}

[data-theme="dark"] .client-hero-banner {
    background: linear-gradient(135deg, rgba(28, 18, 14, 0.95) 0%, rgba(45, 24, 38, 0.92) 50%, rgba(20, 10, 25, 0.98) 100%);
    border-color: rgba(212, 175, 55, 0.3);
}

.hero-banner-content {
    max-width: 480px;
    z-index: 2;
}

.hero-eyebrow {
    font-size: 0.72rem;
    font-weight: 700;
    letter-spacing: 0.2em;
    color: #C5A059;
    text-transform: uppercase;
    display: inline-block;
    margin-bottom: 0.4rem;
}

.hero-title {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 2.5rem;
    font-weight: 600;
    line-height: 1.15;
    color: #2D1826;
    margin-bottom: 0.6rem;
}

[data-theme="dark"] .hero-title {
    color: #FAF5EE;
}

.hero-desc {
    font-size: 0.95rem;
    color: #7A695A;
    line-height: 1.45;
    margin-bottom: 1.4rem;
}

[data-theme="dark"] .hero-desc {
    color: #C4B5A5;
}

.hero-btn {
    display: inline-flex;
    align-items: center;
    background: #2D1826;
    color: #FAF5EE;
    padding: 0.7rem 1.6rem;
    border-radius: 50px;
    font-size: 0.88rem;
    font-weight: 600;
    text-decoration: none;
    transition: all 0.3s ease;
    box-shadow: 0 4px 15px rgba(45, 24, 38, 0.3);
}

.hero-btn:hover {
    background: #7C3AED;
    color: #FFF;
    transform: translateY(-2px);
}

.hero-banner-dots {
    position: absolute;
    bottom: 20px;
    left: 50%;
    transform: translateX(-50%);
    display: flex;
    gap: 8px;
    z-index: 2;
}

.hero-banner-dots .dot {
    width: 7px;
    height: 7px;
    border-radius: 50%;
    background: rgba(124, 58, 237, 0.25);
    cursor: pointer;
}

.hero-banner-dots .dot.active {
    background: #7C3AED;
    width: 22px;
    border-radius: 10px;
}

/* Client Top Bar */
.client-top-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.5rem;
    flex-wrap: wrap;
    gap: 1rem;
}

.items-count-indicator {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 0.92rem;
    color: #FAF5EE;
}

[data-theme="light"] .items-count-indicator {
    color: #2D1826;
}

/* Category Filter Checklist */
.filter-categories-list {
    display: flex;
    flex-direction: column;
    gap: 8px;
    max-height: 280px;
    overflow-y: auto;
    padding-right: 4px;
}

.filter-categories-list::-webkit-scrollbar {
    width: 4px;
}
.filter-categories-list::-webkit-scrollbar-thumb {
    background: rgba(212, 175, 55, 0.3);
    border-radius: 10px;
}

/* Badges for Cards matching Mockup */
.salon-badge.badge-new {
    background: #6366F1 !important;
    color: #FFFFFF !important;
    border: none !important;
}
.salon-badge.badge-bestseller {
    background: #F59E0B !important;
    color: #FFFFFF !important;
    border: none !important;
}
.salon-badge.badge-limited {
    background: #EC4899 !important;
    color: #FFFFFF !important;
    border: none !important;
}
.salon-badge.badge-trending {
    background: #8B5CF6 !important;
    color: #FFFFFF !important;
    border: none !important;
}

/* Size Pills inside Card */
.salon-card-sizes-row {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    margin: 10px 0 12px 0;
}

.card-size-pill {
    background: transparent;
    border: 1px solid rgba(212, 175, 55, 0.35);
    color: #D4C7B8;
    padding: 3px 9px;
    border-radius: 6px;
    font-size: 0.72rem;
    font-weight: 700;
    cursor: pointer;
    transition: all 0.2s ease;
}

[data-theme="light"] .card-size-pill {
    border-color: #E2D9CE;
    color: #554433;
}

.card-size-pill:hover {
    border-color: #8B5CF6;
    color: #8B5CF6;
}

.card-size-pill.active {
    background: #7C3AED !important;
    border-color: #7C3AED !important;
    color: #FFFFFF !important;
    box-shadow: 0 2px 8px rgba(124, 58, 237, 0.4);
}

/* Price Row */
.salon-price-row {
    display: flex;
    align-items: baseline;
    gap: 8px;
    margin-bottom: 14px;
}

.current-price-wrap {
    display: flex;
    align-items: baseline;
    font-weight: 800;
    font-size: 1.25rem;
    color: #FAF5EE;
}

[data-theme="light"] .current-price-wrap {
    color: #1A130E;
}

.current-price-wrap .currency-symbol {
    font-size: 1rem;
    margin-right: 2px;
}

.original-strikethrough-price {
    font-size: 0.88rem;
    color: #8C7B6A;
    text-decoration: line-through;
}

.discount-badge {
    font-size: 0.72rem;
    font-weight: 700;
    color: #D97706;
    background: rgba(245, 158, 11, 0.15);
    padding: 2px 6px;
    border-radius: 4px;
}

/* Add to Cart Button Matching Mockup */
.client-add-to-cart-btn {
    width: 100%;
    background: transparent;
    border: 1.5px solid rgba(212, 175, 55, 0.4);
    color: #FAF5EE;
    border-radius: 50px;
    padding: 9px 16px;
    font-size: 0.84rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    cursor: pointer;
    transition: all 0.3s ease;
    margin-top: auto;
}

[data-theme="light"] .client-add-to-cart-btn {
    border-color: #D4AF37;
    color: #2D1826;
}

.client-add-to-cart-btn:hover {
    background: #7C3AED;
    border-color: #7C3AED;
    color: #FFFFFF;
    box-shadow: 0 4px 15px rgba(124, 58, 237, 0.35);
    transform: translateY(-2px);
}

/* Pagination Bar */
.salon-pagination-bar {
    display: flex;
    justify-content: center;
    align-items: center;
    gap: 8px;
    margin-top: 3rem;
}

.page-num, .page-arrow {
    width: 36px;
    height: 36px;
    border-radius: 8px;
    border: 1px solid rgba(212, 175, 55, 0.3);
    background: transparent;
    color: #FAF5EE;
    font-weight: 600;
    font-size: 0.88rem;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s ease;
}

[data-theme="light"] .page-num, [data-theme="light"] .page-arrow {
    color: #2D1826;
    border-color: #E2D9CE;
}

.page-num.active {
    background: #7C3AED !important;
    border-color: #7C3AED !important;
    color: #FFFFFF !important;
}

.page-num:hover:not(.active), .page-arrow:hover:not(:disabled) {
    border-color: #7C3AED;
    color: #7C3AED;
}
</style>

<!-- =======================================================================
     4. INTERACTIVE CLIENT SIZE CLICKING & CENTRAL FILTERING ENGINE
     ======================================================================= -->
<script>
var activeSilhouettes = [];
var activeSizes = [];

/**
 * Handle card size button click:
 * Updates the card's active size state, displays the exact price with increment,
 * and sets the current size and price attributes for cart operations.
 */
function selectCardSize(cardId, size, price) {
    var card = document.getElementById(cardId);
    if (!card) return;

    // Toggle active state on size pills inside this card
    var sizePills = card.querySelectorAll('.card-size-pill');
    sizePills.forEach(function(pill) {
        if (pill.getAttribute('data-size') === size) {
            pill.classList.add('active');
        } else {
            pill.classList.remove('active');
        }
    });

    // Update displayed price with animation
    var priceDisplay = document.getElementById('priceDisplay_' + cardId);
    if (priceDisplay) {
        priceDisplay.innerText = parseFloat(price).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    // Update strikethrough price proportionately if present
    var strikeDisplay = document.getElementById('strikeDisplay_' + cardId);
    if (strikeDisplay) {
        var basePrice = parseFloat(card.getAttribute('data-base-price')) || price;
        var strikeVal = (parseFloat(price) * 1.15);
        strikeDisplay.innerText = '₹' + strikeVal.toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    // Store selected size and price directly on the card
    card.setAttribute('data-current-price', price);
    card.setAttribute('data-current-size', size);
}

/**
 * Handle Add to Cart from the product card with the currently selected size price
 */
function handleCardAddToCart(cardId, pId, pName, pImg) {
    var card = document.getElementById(cardId);
    var selPrice = card ? parseFloat(card.getAttribute('data-current-price')) : 0;
    var selSize = card ? card.getAttribute('data-current-size') : 'S';

    var item = {
        id: pId,
        name: pName + ' (' + selSize + ')',
        price: selPrice,
        size: selSize,
        image: pImg,
        quantity: 1
    };

    if (window.TT_CART && window.TT_CART.addItem) {
        window.TT_CART.addItem(item);
    } else {
        alert('✨ Added to Cart: ' + pName + ' (Size ' + selSize + ') - ₹' + selPrice.toLocaleString('en-IN', { minimumFractionDigits: 2 }));
    }
}

/**
 * Filter by Category Checkbox, Bespoke toggle, and Size Atelier
 */
function runCatalogFilter() {
    var cards = document.querySelectorAll('.salon-product-card');
    
    // Checked Categories from dynamic DB list
    var checkedCats = [];
    document.querySelectorAll('.filter-categories-list input[name="catFilter"]:checked').forEach(function(cb) {
        checkedCats.push(cb.value);
    });

    var requireBespoke = document.getElementById('chkFilterBespoke') ? document.getElementById('chkFilterBespoke').checked : false;
    var visibleCount = 0;

    cards.forEach(function(card) {
        var cardCatId = card.getAttribute('data-category-id') || '0';
        var cardSizes = (card.getAttribute('data-sizes') || '').split(',');
        var cardBespoke = card.getAttribute('data-bespoke') === '1';

        // 1. Category Match (if categories are checked, card must belong to one)
        var matchCategory = (checkedCats.length === 0 || checkedCats.includes(cardCatId));

        // 2. Size Match
        var matchSize = true;
        if (activeSizes.length > 0) {
            matchSize = activeSizes.some(function(sz) { return cardSizes.includes(sz); });
        }

        // 3. Bespoke Match
        var matchBespoke = (!requireBespoke || cardBespoke);

        // Combined Condition
        if (matchCategory && matchSize && matchBespoke) {
            card.style.display = 'flex';
            visibleCount++;
        } else {
            card.style.display = 'none';
        }
    });

    // Update Empty State and Live Item Count
    var emptyBox = document.getElementById('salonEmptyState');
    if (emptyBox) {
        emptyBox.style.display = visibleCount === 0 ? 'block' : 'none';
    }
    var countLabel = document.getElementById('visibleItemsCount');
    if (countLabel) countLabel.innerText = visibleCount;

    // Apply Sorting
    var sortVal = document.getElementById('salonSortSelector') ? document.getElementById('salonSortSelector').value : 'curated';
    sortVisibleCards(sortVal);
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
        grid.style.gridTemplateColumns = 'repeat(auto-fill, minmax(280px, 1fr))';
        if (btnGrid) btnGrid.classList.add('active');
        if (btnList) btnList.classList.remove('active');
    }
}

function sortVisibleCards(val) {
    var grid = document.getElementById('salonCatalogGrid');
    if (!grid) return;
    var cards = Array.from(grid.querySelectorAll('.salon-product-card'));
    
    if (val === 'price-low') {
        cards.sort(function(a, b) {
            return parseFloat(a.getAttribute('data-current-price')) - parseFloat(b.getAttribute('data-current-price'));
        });
    } else if (val === 'price-high') {
        cards.sort(function(a, b) {
            return parseFloat(b.getAttribute('data-current-price')) - parseFloat(a.getAttribute('data-current-price'));
        });
    } else if (val === 'name') {
        cards.sort(function(a, b) {
            return (a.getAttribute('data-name') || '').localeCompare(b.getAttribute('data-name') || '');
        });
    }
    cards.forEach(function(card) { grid.appendChild(card); });
}

function clearAllFilters() {
    activeSizes = [];
    var bespokeChk = document.getElementById('chkFilterBespoke');
    if (bespokeChk) bespokeChk.checked = false;

    document.querySelectorAll('.filter-categories-list input[name="catFilter"]').forEach(function(cb) { cb.checked = true; });
    document.querySelectorAll('.size-box').forEach(function(s) { s.classList.remove('active'); });

    runCatalogFilter();
}

document.addEventListener('DOMContentLoaded', function() {
    runCatalogFilter();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
