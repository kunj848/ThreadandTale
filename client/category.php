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
    $departmentTitle = "Men's Balesar & Couture";
    $departmentSubtitle = "Handcrafted with generational needlework, bespoke tailoring, and pure woven luxury fabrics.";
}

$pageTitle = e($departmentTitle) . " — Thread & Tale";
$activeNav = 'collections';
require_once __DIR__ . '/includes/header.php';

// Strict SQL Query: Only fetch products belonging strictly to the selected filter!
if ($activeDepartment === 'men') {
    // Only Men's pieces (Balesars, Suits, Shirts, T-Shirts)
    $products = $db->fetchAll("SELECT * FROM products WHERE (name LIKE '%balesar%' OR name LIKE '%suit%' OR name LIKE '%blazer%' OR name LIKE '%shirt%' OR name LIKE '%tishrt%') AND (name NOT LIKE '%kurti%' AND name NOT LIKE '%lehenga%' AND name NOT LIKE '%sharara%') ORDER BY id DESC");
} elseif ($activeDepartment === 'women') {
    // Only Women's pieces (Kurtis, Lehengas, Shararas)
    $products = $db->fetchAll("SELECT * FROM products WHERE (name LIKE '%kurti%' OR name LIKE '%lehenga%' OR name LIKE '%sharara%' OR name LIKE '%chikankari%' OR category_id = 8) ORDER BY id DESC");
} else {
    // Child / Festive
    $products = $db->fetchAll("SELECT * FROM products WHERE (name LIKE '%child%' OR name LIKE '%kid%' OR name LIKE '%junior%') ORDER BY id DESC");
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
.dept-hero-title {
    font-family: 'Cinzel', 'Playfair Display', serif;
    font-size: clamp(2.3rem, 4.2vw, 3.6rem);
    font-weight: 500;
    line-height: 1.15;
    margin-bottom: 0.85rem;
    color: #FFFFFF;
}
.dept-hero-title em {
    font-family: 'Playfair Display', serif;
    font-style: italic;
    color: #E6C265;
    font-weight: 400;
}
.dept-hero-desc {
    font-size: 0.96rem;
    line-height: 1.6;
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
    color: #B68620;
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
    border-color: #B68620;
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
.dept-badge-overlay.gold { color: #B68620; }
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
    color: #B68620;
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
    margin-bottom: 1.25rem;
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

/* 3D Gold Add to Bag Action Button */
.dept-add-bag-btn {
    width: 100%;
    padding: 0.95rem;
    background: #1A120B;
    color: #FFFFFF !important;
    border: none;
    border-radius: 14px;
    font-weight: 700;
    font-size: 0.95rem;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.55rem;
    cursor: pointer;
    box-shadow: 0 6px 18px rgba(26, 18, 11, 0.2);
    transition: all 0.3s cubic-bezier(0.165, 0.84, 0.44, 1);
    text-decoration: none;
    margin-top: auto;
}
.dept-add-bag-btn:hover {
    background: linear-gradient(135deg, #B68620 0%, #C59B27 100%);
    color: #120C08 !important;
    transform: translateY(-3px);
    box-shadow: 0 10px 24px rgba(182, 134, 32, 0.45);
}

/* Empty Collection Fallback */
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
            <h1 class="dept-hero-title">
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
    <?php if (empty($products)): ?>
        <div class="dept-empty-box">
            <div style="font-size: 3.5rem; color: #B68620; margin-bottom: 1.25rem;">
                <i class="fas fa-gem"></i>
            </div>
            <h3 style="font-size: 1.8rem; margin-bottom: 0.5rem; color: var(--text-primary);">
                Bespoke <?= ucfirst($activeDepartment) ?> Pieces In Tailoring
            </h3>
            <p style="color: var(--text-secondary); max-width: 500px; margin: 0 auto 2rem; line-height: 1.6;">
                Our master artisans are currently handcrafting exclusive new seasonal drops for this atelier collection.
            </p>
            <a href="<?= base_url('client/products.php') ?>" class="btn btn-gold" style="padding: 0.9rem 2.25rem; border-radius: 50px; text-decoration: none;">
                Explore Signature Vault
            </a>
        </div>
    <?php else: ?>
        <div class="dept-cards-grid" id="departmentCardsGrid">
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

                        <!-- Direct Interactive Add to Bag with Auth Popup Integration -->
                        <button type="button" class="dept-add-bag-btn btn-add-bag" data-id="<?= $p['id'] ?>" onclick="handleDeptQuickAdd(<?= $p['id'] ?>, '<?= addslashes($p['name']) ?>', <?= (float)$p['price'] ?>, '<?= asset($p['image_url']) ?>')">
                            <i class="fas fa-shopping-bag"></i> Add to Bag
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>

<script>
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
