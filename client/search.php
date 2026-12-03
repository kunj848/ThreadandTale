<?php
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/services/ProductService.php';

$query = trim($_GET['q'] ?? '');
$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = 16;

$pageTitle = !empty($query) ? "Search: " . e($query) . " — Thread & Tale" : "Search Collections — Thread & Tale";
$activeNav = 'collections';
require_once __DIR__ . '/includes/header.php';

$products = [];
$totalResults = 0;
$totalPages = 1;

if (!empty($query)) {
    $result = ProductService::getProducts([
        'status' => 'active',
        'search' => $query
    ], $page, $perPage);
} else {
    $result = ProductService::getProducts([
        'status' => 'active'
    ], $page, $perPage);
}

$products = $result['products'] ?? [];
$totalResults = (int)($result['total'] ?? count($products));
$totalPages = max(1, (int)($result['total_pages'] ?? 1));

$quickCategories = ProductService::getCategories(false);
?>

<style>
.tt-search-page-wrap {
    padding-top: 2.5rem;
    padding-bottom: 5.5rem;
}
.tt-search-hero-panel {
    background: linear-gradient(135deg, rgba(255,255,255,0.94) 0%, rgba(250,245,238,0.92) 100%);
    border: 1px solid rgba(197, 160, 89, 0.35);
    border-radius: 24px;
    padding: 2rem 2.25rem;
    margin-bottom: 2.5rem;
    box-shadow: 0 12px 35px rgba(20, 14, 10, 0.08);
}
[data-theme="dark"] .tt-search-hero-panel {
    background: linear-gradient(135deg, rgba(26, 18, 12, 0.92) 0%, rgba(36, 24, 16, 0.9) 100%);
    border-color: rgba(212, 175, 55, 0.32);
    box-shadow: 0 18px 45px rgba(0, 0, 0, 0.45);
}
.tt-search-inline-form {
    display: flex;
    gap: 10px;
    align-items: center;
    margin-top: 1.25rem;
    max-width: 640px;
    flex-wrap: wrap;
}
.tt-search-inline-input-wrap {
    position: relative;
    flex: 1;
    min-width: 220px;
}
.tt-search-inline-input-wrap i {
    position: absolute;
    left: 16px;
    top: 50%;
    transform: translateY(-50%);
    color: #C5A059;
    font-size: 0.95rem;
}
.tt-search-inline-input {
    width: 100%;
    padding: 0.85rem 1.15rem 0.85rem 2.75rem;
    border-radius: 50px;
    border: 1.5px solid rgba(197, 160, 89, 0.45);
    background: rgba(255, 255, 255, 0.9);
    color: #1A120B;
    font-size: 0.95rem;
    outline: none;
    transition: border-color 0.22s ease, box-shadow 0.22s ease;
}
[data-theme="dark"] .tt-search-inline-input {
    background: rgba(20, 14, 10, 0.85);
    color: #FAF5EE;
    border-color: rgba(212, 175, 55, 0.38);
}
.tt-search-inline-input:focus {
    border-color: #C5A059;
    box-shadow: 0 0 0 3px rgba(197, 160, 89, 0.2);
}
.tt-search-inline-btn {
    padding: 0.85rem 1.75rem;
    border-radius: 50px;
    border: none;
    background: linear-gradient(135deg, #ECC880 0%, #C5A059 100%);
    color: #140E0A;
    font-weight: 800;
    font-size: 0.9rem;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.tt-search-inline-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(197, 160, 89, 0.38);
}
.tt-search-chips {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 1rem;
    align-items: center;
}
.tt-search-chip {
    display: inline-flex;
    align-items: center;
    padding: 5px 14px;
    border-radius: 50px;
    font-size: 0.8rem;
    font-weight: 600;
    text-decoration: none;
    border: 1px solid rgba(197, 160, 89, 0.38);
    color: var(--tt-text-primary, #1A120B);
    background: rgba(197, 160, 89, 0.08);
    transition: all 0.2s ease;
}
[data-theme="dark"] .tt-search-chip {
    color: #FAF5EE;
}
.tt-search-chip:hover,
.tt-search-chip.active {
    background: linear-gradient(135deg, #ECC880 0%, #C5A059 100%);
    color: #140E0A;
    border-color: transparent;
}
.products-dynamic-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1.75rem;
}
@media (max-width: 1200px) {
    .products-dynamic-grid { grid-template-columns: repeat(3, 1fr); }
}
@media (max-width: 800px) {
    .products-dynamic-grid { grid-template-columns: repeat(2, 1fr); gap: 1rem; }
}
@media (max-width: 480px) {
    .products-dynamic-grid { grid-template-columns: repeat(2, 1fr); gap: 0.75rem; }
}
.luxury-product-card {
    background: var(--lux-card-bg, rgba(255,255,255,0.92));
    backdrop-filter: blur(18px);
    -webkit-backdrop-filter: blur(18px);
    border: 1px solid var(--lux-gold-border, rgba(197, 160, 89, 0.35));
    border-radius: 22px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    box-shadow: 0 10px 30px rgba(20, 14, 10, 0.08);
    transition: transform 0.35s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.35s ease, border-color 0.3s ease;
    position: relative;
}
[data-theme="dark"] .luxury-product-card {
    background: rgba(24, 16, 11, 0.85);
}
.luxury-product-card:hover {
    transform: translateY(-6px);
    border-color: #D6B77A;
    box-shadow: 0 18px 42px rgba(20, 14, 10, 0.16);
}
.card-media-wrap {
    position: relative;
    width: 100%;
    aspect-ratio: 3 / 4;
    overflow: hidden;
    background: #140E0A;
}
.card-img-element {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.55s cubic-bezier(0.16, 1, 0.3, 1);
}
.luxury-product-card:hover .card-img-element {
    transform: scale(1.06);
}
.card-floating-badge {
    position: absolute;
    top: 12px;
    left: 12px;
    padding: 4px 10px;
    border-radius: 50px;
    background: rgba(182, 134, 32, 0.92);
    color: #140E0A;
    font-size: 0.7rem;
    font-weight: 800;
    letter-spacing: 0.04em;
    text-transform: uppercase;
    z-index: 2;
}
.card-floating-wishlist {
    position: absolute;
    top: 12px;
    right: 12px;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: rgba(14, 8, 5, 0.75);
    border: 1px solid rgba(197, 160, 89, 0.35);
    color: #FAF5EE;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    z-index: 2;
    transition: all 0.2s;
}
.card-floating-wishlist:hover {
    background: #DC2626;
    border-color: #DC2626;
    color: #FFFFFF;
}
.card-content-body {
    padding: 1.25rem;
    display: flex;
    flex-direction: column;
    flex: 1;
    justify-content: space-between;
}
.card-product-title {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 1.08rem;
    font-weight: 700;
    margin: 0 0 0.5rem;
    line-height: 1.3;
}
.card-product-title a {
    color: var(--tt-text-primary, #1A120B);
    text-decoration: none;
}
[data-theme="dark"] .card-product-title a {
    color: #FAF5EE;
}
.card-pricing-row {
    display: flex;
    align-items: baseline;
    gap: 8px;
    flex-wrap: wrap;
    margin-bottom: 1rem;
}
.card-selling-price {
    font-size: 1.12rem;
    font-weight: 800;
    color: #B68620;
}
[data-theme="dark"] .card-selling-price {
    color: #ECC880;
}
.card-original-mrp {
    font-size: 0.84rem;
    color: var(--tt-text-muted, #8C7B6A);
    text-decoration: line-through;
}
.card-discount-pill {
    font-size: 0.72rem;
    font-weight: 800;
    color: #16A34A;
}
.btn-card-add-bag {
    width: 100%;
    padding: 0.72rem 1rem;
    border-radius: 50px;
    border: 1px solid rgba(197, 160, 89, 0.5);
    background: linear-gradient(135deg, #ECC880 0%, #C5A059 100%);
    color: #140E0A;
    font-weight: 800;
    font-size: 0.86rem;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
}
.btn-card-add-bag:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(197, 160, 89, 0.35);
}
.tt-search-pagination {
    display: flex;
    justify-content: center;
    gap: 8px;
    margin-top: 2.5rem;
    flex-wrap: wrap;
}
.tt-page-pill {
    padding: 8px 15px;
    border-radius: 50px;
    border: 1px solid rgba(197, 160, 89, 0.4);
    text-decoration: none;
    color: inherit;
    font-weight: 700;
    font-size: 0.88rem;
}
.tt-page-pill.active {
    background: linear-gradient(135deg, #ECC880 0%, #C5A059 100%);
    color: #140E0A;
    border-color: transparent;
}
</style>

<main class="container tt-search-page-wrap">
    <!-- Breadcrumb & Search Header -->
    <div class="tt-search-hero-panel">
        <div style="font-size:0.85rem; color: var(--tt-text-muted, #8C7B6A); margin-bottom: 0.65rem;">
            <a href="<?= base_url('client/index.php') ?>" style="color: inherit; text-decoration: none;">Home</a> /
            <span style="color: var(--tt-text-primary, #1A120B); font-weight:600;">Search Atelier</span>
        </div>
        <h1 class="font-heading" style="font-size: clamp(1.9rem, 4vw, 2.9rem); margin-bottom: 0.4rem;">
            <?= !empty($query) ? 'Results for "' . e($query) . '"' : 'Search Our Collections' ?>
        </h1>
        <p style="color: var(--tt-text-secondary, #6B5B4E); max-width: 650px; margin: 0;">
            <?= $totalResults ?> luxury piece<?= $totalResults === 1 ? '' : 's' ?> found matching your inquiry.
        </p>

        <form action="<?= base_url('client/search.php') ?>" method="GET" class="tt-search-inline-form">
            <div class="tt-search-inline-input-wrap">
                <i class="fas fa-search"></i>
                <input type="text" name="q" value="<?= e($query) ?>" placeholder="Search by product name, category (Blazer, Men, Kids), or SKU..." class="tt-search-inline-input" aria-label="Search Products">
            </div>
            <button type="submit" class="tt-search-inline-btn">
                <i class="fas fa-search"></i> Search
            </button>
            <?php if (!empty($query)): ?>
                <a href="<?= base_url('client/search.php') ?>" class="tt-search-chip">Clear</a>
            <?php endif; ?>
        </form>

        <?php if (!empty($quickCategories)): ?>
            <div class="tt-search-chips">
                <span style="font-size: 0.78rem; color: var(--tt-text-muted, #8C7B6A); font-weight: 600;">Popular:</span>
                <?php foreach (array_slice($quickCategories, 0, 6) as $cat):
                    $catName = trim($cat['name'] ?? '');
                    if ($catName === '') continue;
                    $isCurrent = strcasecmp($query, $catName) === 0;
                ?>
                    <a href="<?= base_url('client/search.php?q=' . urlencode($catName)) ?>" class="tt-search-chip <?= $isCurrent ? 'active' : '' ?>">
                        <?= e($catName) ?>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

    <!-- Products Grid -->
    <?php if (empty($products)): ?>
        <div class="tt-search-hero-panel" style="text-align:center; padding: 4.5rem 1.5rem;">
            <i class="fas fa-search" style="font-size: 3rem; color: #C5A059; margin-bottom: 1.25rem;"></i>
            <h3 style="font-size:1.6rem; margin-bottom:0.5rem;">No Matching Haute Couture Pieces Found</h3>
            <p style="color: var(--tt-text-secondary, #6B5B4E); margin-bottom: 2rem;">
                Try searching by category or broader terms such as "Blazer", "Men", "Shirt", or "Kids".
            </p>
            <a href="<?= base_url('client/products.php') ?>" class="btn-hero-primary" style="display:inline-flex;">Explore All Collections</a>
        </div>
    <?php else: ?>
        <div class="products-dynamic-grid">
            <?php foreach ($products as $p):
                $pId = (string)($p['id'] ?? $p['mongo_id'] ?? '');
                $price = (float)($p['price'] ?? 0);
                $mrp = (float)($p['sale_price'] ?? ($price * 1.35));
                if ($mrp <= $price) {
                    $mrp = $price * 1.35;
                }
                $img = !empty($p['image_url']) ? asset($p['image_url']) : asset('assets/images/logo.jpg');
                $slug = (string)($p['slug'] ?? '');
                $name = (string)($p['name'] ?? 'Couture Piece');
                $catLabel = (string)($p['category_name'] ?? 'Luxury Couture');
                $stockQty = (int)($p['stock_quantity'] ?? 0);
                $detailUrl = base_url('client/product-details.php?slug=' . urlencode($slug));
            ?>
                <div class="luxury-product-card tt-product-card">
                    <div class="card-media-wrap">
                        <span class="card-floating-badge"><?= e($catLabel) ?></span>
                        <button type="button" class="card-floating-wishlist" onclick="if(typeof toggleWishlist==='function'){toggleWishlist('<?= e($pId) ?>', this, {name:<?= htmlspecialchars(json_encode($name), ENT_QUOTES, 'UTF-8') ?>, price:<?= $price ?>, image:<?= htmlspecialchars(json_encode($img), ENT_QUOTES, 'UTF-8') ?>});}" aria-label="Save to Wishlist" title="Add to Wishlist">
                            <i class="far fa-heart"></i>
                        </button>
                        <a href="<?= $detailUrl ?>">
                            <img src="<?= e($img) ?>" alt="<?= e($name) ?>" class="card-img-element" loading="lazy" onerror="this.onerror=null;this.src='<?= asset('assets/images/logo.jpg') ?>';">
                        </a>
                    </div>
                    <div class="card-content-body">
                        <div>
                            <h3 class="card-product-title">
                                <a href="<?= $detailUrl ?>"><?= e($name) ?></a>
                            </h3>
                            <div class="card-pricing-row">
                                <span class="card-selling-price">&#8377;<?= number_format($price > 0 ? $price : 0) ?></span>
                                <?php if ($mrp > $price && $price > 0): ?>
                                    <span class="card-original-mrp">&#8377;<?= number_format($mrp) ?></span>
                                    <span class="card-discount-pill"><?= round((($mrp - $price) / $mrp) * 100) ?>% OFF</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php if ($stockQty > 0): ?>
                            <button type="button" class="btn-card-add-bag" onclick="ttSearchAddToBag(this, <?= htmlspecialchars(json_encode(['id' => $pId, 'name' => $name, 'price' => $price, 'quantity' => 1, 'size' => 'M', 'color' => 'Standard', 'image' => $img]), ENT_QUOTES, 'UTF-8') ?>)">
                                <i class="fas fa-shopping-bag"></i> Add to Bag
                            </button>
                        <?php else: ?>
                            <button type="button" class="btn-card-add-bag" disabled style="opacity:0.6;cursor:not-allowed;">
                                Out of Stock
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if ($totalPages > 1): ?>
            <nav class="tt-search-pagination" aria-label="Search result pages">
                <?php for ($pg = 1; $pg <= $totalPages; $pg++): ?>
                    <a href="<?= base_url('client/search.php?q=' . urlencode($query) . '&page=' . $pg) ?>" class="tt-page-pill <?= $pg === $page ? 'active' : '' ?>"><?= $pg ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    <?php endif; ?>
</main>

<script>
function ttSearchAddToBag(btn, item) {
    if (window.CartStore && typeof window.CartStore.addItem === 'function') {
        window.CartStore.addItem(item);
    }
    var orig = btn.innerHTML;
    btn.innerHTML = '<i class="fas fa-check"></i> Added to Bag';
    setTimeout(function() {
        btn.innerHTML = orig;
    }, 1500);
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
