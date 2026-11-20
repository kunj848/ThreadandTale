<?php
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/services/ProductService.php';

$slug = strtolower(trim($_GET['slug'] ?? 'men', '/'));
$db = Database::getInstance();

// Determine Department Filter strictly based on slug
// Only show products matching the selected department/collection!
$departmentTitle = "Men's Haute Couture";
$departmentSubtitle = "Impeccably tailored suits, royal balesars, designer shirts & festive menswear.";
$activeDepartment = 'men';

if (strpos($slug, 'women') !== false || strpos($slug, 'kurta') !== false || strpos($slug, 'kurti') !== false) {
    $activeDepartment = 'women';
    $departmentTitle = "Women's Royal Atelier";
    $departmentSubtitle = "Handcrafted designer lehengas, royal chikankari, and regal kurtis tailored for celebrations.";
} elseif (strpos($slug, 'child') !== false || strpos($slug, 'kid') !== false) {
    $activeDepartment = 'child';
    $departmentTitle = "Junior Royale Collection";
    $departmentSubtitle = "Luxury ethnic and celebratory wear crafted with softest fabrics for the little royals.";
} else {
    $activeDepartment = 'men';
    $departmentTitle = "Mens Collection";
    $departmentSubtitle = "Handcrafted with generational needlework, bespoke tailoring, and pure woven luxury fabrics.";
}

$pageTitle = e($departmentTitle) . " — Thread & Tale";
$activeNav = 'collections';
require_once __DIR__ . '/includes/header.php';

// 1. Fetch from MongoDB Atlas Primary via Dynamic Category Regex & Criteria
$products = [];
$mongo = MongoDBService::getInstance();

if ($mongo->isConnected()) {
    // Primary match: Query directly by department in MongoDB Atlas
    $mongoFilter = [
        '$or' => [
            ['department' => $activeDepartment],
            ['department' => new MongoDB\BSON\Regex('^' . $activeDepartment, 'i')]
        ]
    ];

    if ($activeDepartment === 'women') {
        $mongoFilter['$or'][] = ['category_id' => 3];
        $mongoFilter['$or'][] = ['name' => new MongoDB\BSON\Regex('kurti|saree|lehenga|dress|traditional|women', 'i')];
    } elseif ($activeDepartment === 'child') {
        $mongoFilter['$or'][] = ['category_id' => 7];
        $mongoFilter['$or'][] = ['name' => new MongoDB\BSON\Regex('child|kid|boy|girl', 'i')];
    } elseif ($activeDepartment === 'men') {
        $mongoFilter['$or'][] = ['category_id' => ['$in' => [1, 2, 6]]];
        $mongoFilter['$or'][] = ['name' => new MongoDB\BSON\Regex('shirt|suit|blazer|mens', 'i')];
    }

    $rawProducts = $mongo->find('products', $mongoFilter, ['sort' => ['created_at' => -1], 'limit' => 60]);
    foreach ($rawProducts as $doc) {
        $pName = $doc['name'] ?? $doc['title'] ?? 'Couture Ensemble';
        $pCat = $doc['category'] ?? ($doc['category_name'] ?? '');
        $pDept = strtolower($doc['department'] ?? '');
        $combined = strtolower($pName . ' ' . $pCat);

        // Department integrity checks
        if ($activeDepartment === 'men' && ($pDept === 'women' || $pDept === 'child')) {
            continue;
        }
        if ($activeDepartment === 'women' && ($pDept === 'men' || $pDept === 'child')) {
            continue;
        }
        if ($activeDepartment === 'child' && ($pDept === 'men' || $pDept === 'women')) {
            continue;
        }

        $idStr = $doc['_id']['$oid'] ?? (string)($doc['sqlite_id'] ?? rand(1000, 9999));
        $img = !empty($doc['image_url']) ? $doc['image_url'] : (!empty($doc['image']) ? $doc['image'] : 'assets/images/kurti.jpg');
        $products[] = [
            'id' => $doc['sqlite_id'] ?? $idStr,
            'name' => $pName,
            'slug' => $doc['slug'] ?? 'product',
            'sku' => $doc['sku'] ?? ('TT-' . substr($idStr, -4)),
            'price' => (float)($doc['price'] ?? 0),
            'sale_price' => !empty($doc['sale_price']) ? (float)$doc['sale_price'] : null,
            'image_url' => $img,
            'description' => $doc['description'] ?? '',
            'stock_quantity' => (int)($doc['stock_quantity'] ?? 10)
        ];
    }
}

// Fallback to ProductService ONLY for the specific department filter (Strictly No Generic All-Products Fallback!)
if (empty($products)) {
    $prodFilter = ['search' => $activeDepartment];
    $prodRes = ProductService::getProducts($prodFilter, 1, 50);
    $candidateProducts = $prodRes['products'] ?? [];
    
    // Strict verification: ensure the product actually belongs to this department
    foreach ($candidateProducts as $cp) {
        $cpName = strtolower($cp['name'] ?? '');
        $cpCat = strtolower($cp['category_name'] ?? '');
        $cpDesc = strtolower($cp['description'] ?? '');
        $combined = $cpName . ' ' . $cpCat . ' ' . $cpDesc;
        
        if ($activeDepartment === 'child') {
            if (preg_match('/child|kid|boy|girl|junior|baby|toddler/i', $combined)) {
                $products[] = $cp;
            }
        } elseif ($activeDepartment === 'men') {
            // Strictly match men and exclude women
            if (preg_match('/\b(men|mens|gent|gents|blazer|suit|shirt|pant|trouser|sherwani)\b/i', $combined) &&
                !preg_match('/\b(women|woman|kurti|saree|lehenga|dress|girl|anarkali|sharara)\b/i', $combined)) {
                $products[] = $cp;
            }
        } elseif ($activeDepartment === 'women') {
            if (preg_match('/women|woman|kurti|saree|lehenga|dress|traditional|anarkali|sharara/i', $combined)) {
                $products[] = $cp;
            }
        }
    }
}

$productCount = count($products);
?>

<style>
/* ==============================================================================
   Thread & Tale — Ultra-Luxury Departmental Collection (Fluid 3D Transforms)
   ============================================================================== */
.dept-page-container {
    max-width: 1440px;
    margin: 0 auto;
    padding: 0 1.5rem 6rem;
}

/* Elegant Breadcrumb */
.dept-breadcrumb {
    display: flex;
    align-items: center;
    gap: 0.5rem;
    font-size: 0.85rem;
    color: #A3907C;
    margin: 1.5rem 0 1.25rem;
}
.dept-breadcrumb a {
    color: #A3907C;
    text-decoration: none;
    transition: color 0.2s;
}
.dept-breadcrumb a:hover {
    color: var(--champagne-gold, #C59B27);
}

/* 1. Grand Hero Showcase Banner */
.dept-hero-banner {
    position: relative;
    border-radius: 28px;
    background: radial-gradient(circle at 75% 50%, #2A1C12 0%, #150D08 55%, #0B0604 100%);
    overflow: hidden;
    min-height: 320px;
    display: flex;
    align-items: center;
    border: 1.5px solid rgba(197, 155, 39, 0.3);
    box-shadow: 0 20px 55px rgba(11, 6, 4, 0.65);
    margin-bottom: 2.75rem;
}
.dept-hero-bg-accent {
    position: absolute;
    inset: 0;
    background: 
        radial-gradient(ellipse at 35% 55%, rgba(197, 155, 39, 0.2) 0%, transparent 60%),
        linear-gradient(110deg, transparent 20%, rgba(212, 172, 56, 0.15) 50%, transparent 70%);
    pointer-events: none;
}
.dept-hero-content {
    position: relative;
    z-index: 2;
    padding: 3rem 4rem;
    max-width: 650px;
    color: #FFFFFF;
}
.dept-hero-tag {
    font-size: 0.82rem;
    letter-spacing: 0.22em;
    text-transform: uppercase;
    color: #D4AC38;
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-bottom: 0.75rem;
    font-weight: 700;
}
.dept-hero-tag::before {
    content: '';
    display: inline-block;
    width: 32px;
    height: 2px;
    background: #D4AC38;
}
.dept-hero-title,
.dept-hero-banner h1.dept-hero-title,
[data-theme="light"] .dept-hero-banner h1.dept-hero-title,
[data-theme="dark"] .dept-hero-banner h1.dept-hero-title {
    font-family: 'Cinzel', 'Playfair Display', serif !important;
    font-size: clamp(2.3rem, 4.2vw, 3.6rem) !important;
    font-weight: 500 !important;
    line-height: 1.15 !important;
    margin-bottom: 0.85rem !important;
    color: #FFFFFF !important;
    text-shadow: 0 4px 18px rgba(0, 0, 0, 0.45) !important;
}
.dept-hero-title em {
    font-family: 'Playfair Display', serif;
    font-style: italic;
    color: #E6C265;
    font-weight: 400;
}
.dept-hero-desc {
    font-size: 0.96rem;
    color: #D9C8B5;
    margin-bottom: 1.5rem;
}

/* Departmental Switcher Tabs */
.dept-switcher-bar {
    display: inline-flex;
    background: rgba(255, 255, 255, 0.08);
    backdrop-filter: blur(10px);
    border: 1px solid rgba(229, 203, 153, 0.3);
    padding: 0.35rem;
    border-radius: 50px;
    gap: 0.4rem;
}
.dept-switcher-btn {
    padding: 0.55rem 1.4rem;
    border-radius: 50px;
    font-size: 0.85rem;
    font-weight: 700;
    text-decoration: none;
    color: #D9C8B5;
    transition: all 0.25s ease;
    display: inline-flex;
    align-items: center;
    gap: 0.45rem;
}
.dept-switcher-btn.active {
    background: linear-gradient(135deg, #B68620 0%, #C59B27 100%);
    color: #120C08 !important;
    box-shadow: 0 4px 15px rgba(182, 134, 32, 0.45);
}

/* 2. Main Grid Layout & Sorting Bar */
.dept-header-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 2rem;
    flex-wrap: wrap;
    gap: 1.25rem;
    padding-bottom: 1.25rem;
    border-bottom: 1px solid #F0E6D8;
}
[data-theme="dark"] .dept-header-row { border-color: #2F2116; }

.dept-count-badge {
    font-size: 1.2rem;
    font-weight: 700;
    color: var(--text-primary);
    display: flex;
    align-items: center;
    gap: 0.65rem;
}
.dept-count-pill {
    font-size: 0.8rem;
    font-weight: 700;
    padding: 0.25rem 0.75rem;
    border-radius: 50px;
    background: rgba(182, 134, 32, 0.15);
}

.dept-filter-controls {
    display: flex;
    align-items: center;
    gap: 1rem;
}
.dept-sort-select {
    padding: 0.65rem 1.25rem;
    border-radius: 14px;
    border: 1.5px solid #E5D8C7;
    background: #FFFFFF;
    color: var(--text-primary);
    font-size: 0.9rem;
    font-weight: 600;
    outline: none;
    cursor: pointer;
    transition: border-color 0.2s;
}
[data-theme="dark"] .dept-sort-select {
    background: #18110B;
    border-color: #2F2116;
}
.dept-sort-select:focus {
}

/* 3. Luxury 3D Cards Grid with Transform & Translation Animations */
.dept-cards-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 2rem;
}
@media (max-width: 1200px) {
    .dept-cards-grid { grid-template-columns: repeat(3, 1fr); }
}
@media (max-width: 860px) {
    .dept-cards-grid { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 540px) {
    .dept-cards-grid { grid-template-columns: 1fr; }
}

/* Individual Card (Advanced 3D Glass & Transform) */
.dept-luxury-card {
    position: relative;
    background: #FFFFFF;
    border-radius: 26px;
    border: 1.5px solid #F0E6D8;
    overflow: hidden;
    box-shadow: 0 10px 30px rgba(26, 18, 11, 0.05);
    transition: transform 0.4s cubic-bezier(0.165, 0.84, 0.44, 1), box-shadow 0.4s cubic-bezier(0.165, 0.84, 0.44, 1), border-color 0.3s ease;
    display: flex;
    flex-direction: column;
    perspective: 1000px;
    will-change: transform;
}
[data-theme="dark"] .dept-luxury-card {
    background: #18110B;
    border-color: #2F2116;
}

/* Smooth Translation & Transform Hover Effect */
.dept-luxury-card:hover {
    transform: translateY(-8px) scale(1.02);
    box-shadow: 0 20px 45px rgba(182, 134, 32, 0.2), 0 0 25px rgba(212, 172, 56, 0.15);
    border-color: #C59B27;
}

/* Image Wrapper with Parallax Zoom */
.dept-card-media-wrap {
    position: relative;
    padding-top: 115%;
    overflow: hidden;
    background: #F8F3EC;
}
.dept-card-img {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.6s cubic-bezier(0.25, 0.46, 0.45, 0.94);
}
.dept-luxury-card:hover .dept-card-img {
    transform: scale(1.08) translateY(-2px);
}

/* Badges & Overlays */
.dept-badge-overlay {
    position: absolute;
    top: 1.1rem;
    left: 1.1rem;
    padding: 0.35rem 0.85rem;
    border-radius: 50px;
    font-size: 0.75rem;
    font-weight: 700;
    z-index: 3;
    background: rgba(255, 255, 255, 0.92);
    backdrop-filter: blur(8px);
    box-shadow: 0 4px 15px rgba(0,0,0,0.12);
    display: flex;
    align-items: center;
    gap: 0.35rem;
}
.dept-badge-overlay.fire { color: #DC2626; }

.dept-wishlist-toggle {
    position: absolute;
    top: 1.1rem;
    right: 1.1rem;
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.92);
    backdrop-filter: blur(8px);
    border: 1px solid #F0E6D8;
    color: #1A120B;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    z-index: 3;
    box-shadow: 0 4px 12px rgba(0,0,0,0.08);
    transition: all 0.25s ease;
}
.dept-wishlist-toggle:hover, .dept-wishlist-toggle.active {
    color: #DC2626;
    transform: scale(1.15) rotate(5deg);
    background: #FFFFFF;
}

/* Card Content Details */
.dept-card-body {
    padding: 1.5rem;
    display: flex;
    flex-direction: column;
    flex: 1;
}

.dept-card-title {
    font-size: 1.15rem;
    font-weight: 700;
    color: var(--text-primary);
    margin-bottom: 0.3rem;
    text-decoration: none;
    display: block;
    line-height: 1.35;
    transition: color 0.2s;
}
.dept-card-title:hover {
}

.dept-card-sku {
    font-size: 0.78rem;
    color: var(--text-muted);
    margin-bottom: 0.75rem;
    letter-spacing: 0.05em;
    font-weight: 500;
}

/* Rating Stars */
.dept-card-rating {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    margin-bottom: 0.85rem;
}
.dept-stars-gold {
    color: #C59B27;
    font-size: 0.82rem;
}
.dept-review-count {
    font-size: 0.8rem;
    color: var(--text-muted);
}

/* Price & Swatches */
.dept-price-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
}
.dept-price-val {
    font-size: 1.4rem;
    font-weight: 800;
    color: var(--text-primary);
}
.dept-mini-swatches {
    display: flex;
    gap: 0.4rem;
}
.dept-color-dot {
    width: 14px;
    height: 14px;
    border-radius: 50%;
    border: 1.5px solid #FFFFFF;
    box-shadow: 0 0 0 1px #D9C8B5;
}

/* Luxury Wishlist Action Button */
.dept-wishlist-btn {
    width: 100%;
    padding: 0.85rem 1rem;
    background: #FAF8F5;
    color: #23180F !important;
    border: 1.5px solid #E5D5C5;
    border-radius: 14px;
    font-weight: 700;
    font-size: 0.92rem;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.55rem;
    cursor: pointer;
    box-shadow: 0 4px 12px rgba(26, 18, 11, 0.04);
    transition: all 0.25s ease;
    text-decoration: none;
    margin-top: auto;
}
.dept-wishlist-btn:hover {
    background: #23180F;
    border-color: #23180F;
    color: #FFFFFF !important;
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(26, 18, 11, 0.2);
}
.dept-wishlist-btn.active {
    background: #FFF1F2 !important;
    border-color: #FDA4AF !important;
    color: #E11D48 !important;
}
.dept-add-bag-btn:hover {
    background: linear-gradient(135deg, #B68620 0%, #C59B27 100%);
    color: #120C08 !important;
    transform: translateY(-3px);
    box-shadow: 0 10px 24px rgba(182, 134, 32, 0.45);
}

.dept-empty-box {
    text-align: center;
    padding: 6rem 2rem;
    background: #FFFFFF;
    border-radius: 28px;
    border: 1.5px solid #F0E6D8;
    box-shadow: 0 12px 35px rgba(26, 18, 11, 0.04);
}
[data-theme="dark"] .dept-empty-box {
    background: #18110B;
    border-color: #2F2116;
}
</style>

<div class="dept-page-container">
    <!-- Breadcrumb -->
    <div class="dept-breadcrumb">
        <i class="fas fa-home" style="font-size:0.8rem;"></i>
        <a href="<?= base_url('client/index.php') ?>">Home</a>
        <span>&rsaquo;</span>
        <a href="<?= base_url('client/products.php') ?>">Collections</a>
        <span>&rsaquo;</span>
        <span style="color:var(--text-primary); font-weight:600;"><?= e(ucfirst($activeDepartment)) ?></span>
    </div>

    <!-- 1. GRAND DEPARTMENTAL HERO SHOWCASE -->
    <section class="dept-hero-banner">
        <div class="dept-hero-bg-accent"></div>

        <div class="dept-hero-content">
            <div class="dept-hero-tag">
                Thread &amp; Tale Atelier &bull; <?= strtoupper($activeDepartment) ?>
            </div>
            <h1 class="dept-hero-title" style="color: #FFFFFF !important; font-family: 'Cinzel', 'Playfair Display', serif !important;">
                <?= e($departmentTitle) ?>
            </h1>
            <p class="dept-hero-desc">
                <?= e($departmentSubtitle) ?>
            </p>

            <!-- Quick Department Filter Switchers -->
            <div class="dept-switcher-bar">
                <a href="<?= base_url('client/category.php?slug=men') ?>" class="dept-switcher-btn <?= $activeDepartment === 'men' ? 'active' : '' ?>">
                    <i class="fas fa-male"></i> Men Couture
                </a>
                <a href="<?= base_url('client/category.php?slug=women') ?>" class="dept-switcher-btn <?= $activeDepartment === 'women' ? 'active' : '' ?>">
                    <i class="fas fa-female"></i> Women Couture
                </a>
                <a href="<?= base_url('client/category.php?slug=child') ?>" class="dept-switcher-btn <?= $activeDepartment === 'child' ? 'active' : '' ?>">
                    <i class="fas fa-child"></i> Junior Royale
                </a>
            </div>
        </div>
    </section>

    <!-- 2. SORTING & COUNT HEADER -->
    <div class="dept-header-row">
        <div class="dept-count-badge">
            <span>Showing strictly <?= ucfirst($activeDepartment) ?>'s pieces</span>
            <span class="dept-count-pill"><?= $productCount ?> Available</span>
        </div>

        <div class="dept-filter-controls">
            <span style="font-size:0.9rem; color:var(--text-secondary); font-weight:600;">Sort By:</span>
            <select class="dept-sort-select" onchange="sortDepartmentCards(this.value)">
                <option value="newest" selected>Newest Arrivals</option>
                <option value="price_low">Price: Low to High</option>
                <option value="price_high">Price: High to Low</option>
                <option value="popular">Most Popular</option>
            </select>
        </div>
    </div>

    <!-- 3. FILTERED PRODUCTS GRID (STRICTLY SELECTED DEPARTMENT) -->
        <div class="dept-cards-grid" id="departmentCardsGrid" style="<?= empty($products) ? 'display: none;' : '' ?>">
            <?php 
            foreach ($products as $idx => $p): 
                $isBest = ($idx % 2 === 0);
                $reviewNum = 18 + ($idx * 4);
                $swatches = [
                    ['#1E3A8A', '#0F172A', '#B68620'],
                    ['#0F172A', '#7F1D1D'],
                    ['#F5F5DC', '#D4AF37', '#0F172A']
                ];
                $curSwatches = $swatches[$idx % count($swatches)];
            ?>
                <div class="dept-luxury-card" data-price="<?= (float)$p['price'] ?>" data-name="<?= htmlspecialchars($p['name']) ?>">
                    <!-- Card Media -->
                    <div class="dept-card-media-wrap">
                        <span class="dept-badge-overlay <?= $isBest ? 'gold' : 'fire' ?>">
                            <?= $isBest ? '★ Atelier Choice' : '🔥 Trending' ?>
                        </span>

                        <button type="button" class="dept-wishlist-toggle" onclick="toggleDeptWishlist(this)" title="Wishlist">
                            <i class="far fa-heart"></i>
                        </button>

                        <a href="<?= base_url('client/product-details.php?slug=' . urlencode($p['slug'] ?? '')) ?>">
                            <img src="<?= asset($p['image_url']) ?>" alt="<?= e($p['name']) ?>" class="dept-card-img" loading="lazy">
                        </a>
                    </div>

                    <!-- Card Body -->
                    <div class="dept-card-body">
                        <a href="<?= base_url('client/product-details.php?slug=' . urlencode($p['slug'] ?? '')) ?>" class="dept-card-title">
                            <?= e($p['name']) ?>
                        </a>
                        <div class="dept-card-sku">
                            SKU: <?= e($p['sku'] ?? 'ATELIER-' . $p['id']) ?>
                        </div>

                        <div class="dept-card-rating">
                            <div class="dept-stars-gold">
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                                <i class="fas fa-star"></i>
                            </div>
                            <span class="dept-review-count">(<?= $reviewNum ?>)</span>
                        </div>

                        <div class="dept-price-row">
                            <div class="dept-price-val">
                                <?= format_price($p['price']) ?>
                            </div>
                            <div class="dept-mini-swatches">
                                <?php foreach ($curSwatches as $dot): ?>
                                    <span class="dept-color-dot" style="background-color: <?= $dot ?>;"></span>
                                <?php endforeach; ?>
                            </div>
                        </div>

                        <!-- Dedicated Luxury Quick Add & Wishlist Action Buttons -->
                        <div style="display: flex; gap: 8px; margin-top: auto;">
                            <a href="<?= base_url('client/product-details.php?slug=' . urlencode($p['slug'] ?? '')) ?>" class="dept-wishlist-btn" style="flex: 1; background: #C5A059; color: #140727 !important; border: 1.5px solid #C5A059; text-decoration: none; text-align: center; justify-content: center; font-weight: 700;">
                                <i class="fas fa-eye"></i> View Piece
                            </a>
                            <button type="button" class="dept-wishlist-btn" style="width: 44px; padding: 0; justify-content: center;" onclick="handleDeptWishlist(this, <?= is_numeric($p['id']) ? (int)$p['id'] : 0 ?>, '<?= addslashes($p['name']) ?>', <?= (float)$p['price'] ?>, '<?= asset($p['image_url']) ?>', '<?= base_url('client/product-details.php?slug=' . urlencode($p['slug'] ?? '')) ?>')" title="Save to Wishlist">
                                <i class="far fa-heart"></i>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

    <?php if (empty($products)): ?>
        <!-- Premium Luxury Animated Maintenance/Sorry Empty State Notice matching Thread & Tale Design -->
        <div class="dept-empty-box" style="margin: 2rem 0; border: 1.5px solid rgba(229, 184, 105, 0.45); background: linear-gradient(135deg, rgba(26, 17, 12, 0.95) 0%, rgba(14, 10, 8, 0.98) 100%); border-radius: 26px; padding: 4.5rem 2rem; text-align: center; box-shadow: 0 25px 60px rgba(0, 0, 0, 0.6), 0 0 40px rgba(212, 175, 55, 0.15); position: relative; overflow: hidden;">
            
            <!-- Animated Glowing Ambient Halo -->
            <div style="position: absolute; top: 50%; left: 50%; transform: translate(-50%, -50%); width: 340px; height: 340px; background: radial-gradient(circle, rgba(212, 175, 55, 0.2) 0%, transparent 70%); border-radius: 50%; filter: blur(40px); pointer-events: none;"></div>

            <div style="position: relative; z-index: 2; max-width: 650px; margin: 0 auto;">
                <!-- Animated Icon Badge -->
                <div style="margin-bottom: 1.5rem; display: inline-flex; position: relative;">
                    <div style="width: 84px; height: 84px; border-radius: 50%; background: radial-gradient(circle, #2D1E12 0%, #150E09 100%); border: 2px solid #E5B869; display: flex; align-items: center; justify-content: center; box-shadow: 0 0 30px rgba(229, 184, 105, 0.45);">
                        <i class="fas fa-box-open" style="font-size: 2.2rem; color: #FDE68A;"></i>
                    </div>
                    <span style="position: absolute; bottom: 0; right: 0; width: 28px; height: 28px; border-radius: 50%; background: #EF4444; border: 2px solid #140E0A; display: flex; align-items: center; justify-content: center; font-size: 0.8rem; color: #FFF;">
                        <i class="fas fa-exclamation"></i>
                    </span>
                </div>

                <div style="display: inline-block; padding: 5px 18px; border-radius: 50px; background: rgba(239, 68, 68, 0.15); border: 1px solid rgba(239, 68, 68, 0.4); color: #FCA5A5; font-size: 0.82rem; font-weight: 700; letter-spacing: 2px; text-transform: uppercase; margin-bottom: 1rem;">
                    <i class="fas fa-database" style="margin-right: 6px;"></i> Atlas Live Catalog
                </div>

                <h2 style="font-family: 'Playfair Display', Georgia, serif; font-size: clamp(1.8rem, 3.5vw, 2.5rem); color: #FFFDF9; margin-bottom: 0.8rem; font-weight: 700; letter-spacing: 0.5px;">
                    Sorry!!!!! No <?= htmlspecialchars(ucfirst($activeDepartment)) ?> Products Available Right Now
                </h2>

                <p style="color: #D6C7B2; font-size: 1.05rem; line-height: 1.7; margin-bottom: 2rem; font-weight: 400;">
                    Currently there are zero <?= htmlspecialchars(ucfirst($activeDepartment)) ?> pieces published in the MongoDB Atlas database. As soon as products are added through the Admin Portal, they will instantly appear here automatically!
                </p>

                <div style="display: flex; gap: 14px; justify-content: center; flex-wrap: wrap;">
                    <a href="<?= base_url('client/category.php?slug=women') ?>" style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 26px; border-radius: 50px; background: rgba(212, 175, 55, 0.15); border: 1.5px solid #C5A059; color: #ECC880; font-weight: 700; text-decoration: none; font-size: 0.9rem; transition: all 0.2s;">
                        <i class="fas fa-female"></i> Explore Women Couture
                    </a>
                    <a href="<?= base_url('client/category.php?slug=men') ?>" style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 26px; border-radius: 50px; background: rgba(212, 175, 55, 0.15); border: 1.5px solid #C5A059; color: #ECC880; font-weight: 700; text-decoration: none; font-size: 0.9rem; transition: all 0.2s;">
                        <i class="fas fa-male"></i> Explore Men Couture
                    </a>
                    <a href="<?= base_url('client/products.php') ?>" style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 28px; border-radius: 50px; background: linear-gradient(135deg, #F5D77F 0%, #D4AF37 100%); color: #120C08; font-weight: 800; text-decoration: none; font-size: 0.92rem; box-shadow: 0 4px 18px rgba(197, 160, 89, 0.4);">
                        <i class="fas fa-th-large"></i> View All Collections
                    </a>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
function handleDeptWishlist(btn, productId, productName, productPrice, productImage, productUrl) {
    var icon = btn.querySelector('i');
    var isAdding = !btn.classList.contains('active');

    btn.classList.toggle('active');
    if (icon) {
        if (isAdding) {
            icon.classList.remove('far');
            icon.classList.add('fas');
            icon.style.color = '#E11D48';
            if (btn.classList.contains('dept-wishlist-btn')) {
                btn.innerHTML = '<i class="fas fa-heart" style="color:#E11D48;"></i> Saved in Wishlist';
            }
        } else {
            icon.classList.remove('fas');
            icon.classList.add('far');
            icon.style.color = '';
            if (btn.classList.contains('dept-wishlist-btn')) {
                btn.innerHTML = '<i class="far fa-heart"></i> Add to Wishlist';
            }
            if (typeof showToast === 'function') showToast('Removed from wishlist', 'info');
            return;
        }
    }

    var apiUrl = (window.BASE_URL ? window.BASE_URL.replace(/\/+$/, '') : '') + '/client/api/wishlist.php';
    fetch(apiUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({
            product_id: productId,
            product_name: productName,
            product_price: productPrice,
            product_image: productImage,
            product_url: productUrl
        })
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data && data.need_auth) {
            btn.classList.remove('active');
            if (icon) {
                icon.classList.remove('fas');
                icon.classList.add('far');
                icon.style.color = '';
            }
            if (btn.classList.contains('dept-wishlist-btn')) {
                btn.innerHTML = '<i class="far fa-heart"></i> Add to Wishlist';
            }
            if (typeof openAtelierAuthModal === 'function') openAtelierAuthModal();
            if (typeof showToast === 'function') {
                showToast(data.message || 'Please sign in to save items to your wishlist!', 'info');
            } else {
                alert(data.message || 'Please sign in to save items to your wishlist!');
            }
        } else if (data && data.success) {
            if (typeof showToast === 'function') {
                showToast(data.message || 'Saved to your Wishlist! Email sent.', 'success');
            } else {
                alert(data.message || 'Saved to your Wishlist! Email sent.');
            }
        }
    })
    .catch(function(e) {
        console.error('Wishlist error:', e);
    });
}
function toggleDeptWishlist(btn) {
    btn.classList.toggle('active');
    const icon = btn.querySelector('i');
    if (btn.classList.contains('active')) {
        icon.classList.remove('far');
        icon.classList.add('fas');
        if (typeof showToast === 'function') showToast('Added to your atelier wishlist');
    } else {
        icon.classList.remove('fas');
        icon.classList.add('far');
    }
}

function sortDepartmentCards(type) {
    const container = document.getElementById('departmentCardsGrid');
    if (!container) return;
    const cards = Array.from(container.getElementsByClassName('dept-luxury-card'));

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

function handleDeptQuickAdd(id, name, price, image) {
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

    // Check user login status: if not logged in, trigger luxury animated modal right here!
    fetch(window.BASE_URL + '/client/api/auth.php?action=check_status')
        .then(r => r.json())
        .then(statusData => {
            if (!statusData.is_logged_in) {
                if (typeof openAtelierAuthModal === 'function') {
                    openAtelierAuthModal(window.BASE_URL + '/client/cart.php');
                }
            } else {
                if (result.duplicate) {
                    if (typeof showToast === 'function') showToast(`"${name}" is already in your bag.`, 'info');
                } else {
                    if (typeof showToast === 'function') showToast('Added to cart successfully');
                }
            }
        })
        .catch(() => {
            if (typeof openAtelierAuthModal === 'function') {
                openAtelierAuthModal(window.BASE_URL + '/client/cart.php');
            }
        });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
