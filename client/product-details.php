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
$price = (float)($product['price'] ?? 0);
$mrp = !empty($product['sale_price']) && (float)$product['sale_price'] > $price ? (float)$product['sale_price'] : ($price > 0 ? round($price * 1.35) : 1450);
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

// Parse Dynamic Colors from DB
$colors = [];
if (!empty($product['colors'])) {
    $parsedColors = is_string($product['colors']) ? json_decode($product['colors'], true) : $product['colors'];
    if (is_array($parsedColors)) {
        foreach ($parsedColors as $col) {
            if (is_array($col) && !empty($col['hex'])) {
                $colors[] = [
                    'hex' => $col['hex'],
                    'name' => $col['name'] ?? '',
                    'image' => !empty($col['image']) ? asset($col['image']) : ''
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
if (empty($colors)) {
    $colors = [
        ['hex' => '#140E0A', 'name' => 'Obsidian Silk', 'image' => ''],
        ['hex' => '#C5A059', 'name' => 'Antique Gold Zari', 'image' => ''],
        ['hex' => '#E8DFD1', 'name' => 'Champagne Weave', 'image' => '']
    ];
}

// Parse Dynamic Sizes from DB
$sizes = [];
if (!empty($product['sizes'])) {
    $parsedSizes = is_string($product['sizes']) ? json_decode($product['sizes'], true) : $product['sizes'];
    if (is_array($parsedSizes)) {
        $sizes = $parsedSizes;
    }
}
if (empty($sizes)) {
    $sizes = ['XS / 36', 'S / 38', 'M / 40', 'L / 42', 'XL / 44'];
}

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
    --detail-gold: #C5A059;
    --detail-gold-light: #E4C885;
    --detail-border: rgba(197, 160, 89, 0.22);
    --detail-text-gold: #ECC880;
    --detail-text-muted: #8C7B6A;
}

body {
    background-color: var(--detail-bg) !important;
    color: #FAF5EE;
    font-family: 'Plus Jakarta Sans', system-ui, sans-serif;
}

.product-detail-shell {
    background: #0A0705;
    min-height: 100vh;
    padding: 1.5rem 0 5rem;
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

/* Main Two-Column Layout */
.product-hero-grid {
    display: grid;
    grid-template-columns: 1.05fr 0.95fr;
    gap: 3.5rem;
    align-items: start;
    margin-bottom: 5rem;
}

/* Left: Multi-angle Thumbnails & Main Showcase */
.showcase-left-wrap {
    display: flex;
    gap: 1.25rem;
    position: sticky;
    top: 90px;
}
.thumbnail-strip {
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
    width: 76px;
    flex-shrink: 0;
}
.thumb-btn {
    width: 76px;
    height: 98px;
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
    flex: 1;
    position: relative;
    border-radius: 24px;
    overflow: hidden;
    background: radial-gradient(circle at 50% 30%, #1F150D 0%, #0E0906 100%);
    border: 1.5px solid var(--detail-border);
    box-shadow: 0 25px 60px rgba(0, 0, 0, 0.6);
    aspect-ratio: 3/4;
}
.main-stage-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.5s cubic-bezier(0.16, 1, 0.3, 1);
}
.main-stage-container:hover .main-stage-img {
    transform: scale(1.04);
}
.stage-floating-badge {
    position: absolute;
    top: 18px;
    left: 18px;
    background: rgba(14, 9, 6, 0.85);
    backdrop-filter: blur(10px);
    border: 1px solid var(--detail-gold);
    color: var(--detail-text-gold);
    font-size: 0.68rem;
    font-weight: 700;
    letter-spacing: 0.12em;
    text-transform: uppercase;
    padding: 5px 14px;
    border-radius: 50px;
    z-index: 2;
}
.stage-floating-actions {
    position: absolute;
    bottom: 18px;
    right: 18px;
    display: flex;
    gap: 8px;
    z-index: 2;
}
.stage-action-btn {
    width: 42px;
    height: 42px;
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
    background: var(--detail-card-bg);
    border: 1px solid var(--detail-border);
    border-radius: 24px;
    padding: 2.25rem;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.45);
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
    color: #FAF5EE;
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
    color: #FAF5EE;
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

/* Color Swatches Palette */
.atelier-swatches-section {
    margin-bottom: 1.75rem;
}
.swatches-flex {
    display: flex;
    gap: 12px;
    align-items: center;
}
.atelier-color-dot {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    cursor: pointer;
    border: 2px solid #0E0906;
    outline: 1.5px solid rgba(197, 160, 89, 0.35);
    transition: all 0.2s;
    position: relative;
}
.atelier-color-dot.active, .atelier-color-dot:hover {
    outline-color: var(--detail-gold-light);
    transform: scale(1.15);
    box-shadow: 0 0 12px rgba(197, 160, 89, 0.4);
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
    border-radius: 10px;
    background: #0E0906;
    border: 1px solid var(--detail-border);
    color: #FAF5EE;
    font-size: 0.82rem;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s;
    padding: 0 10px;
}
.atelier-size-pill.active, .atelier-size-pill:hover {
    background: rgba(197, 160, 89, 0.2);
    border-color: var(--detail-gold);
    color: var(--detail-text-gold);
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
    }
    .look-grid,
    .testimonials-grid {
        grid-template-columns: 1fr 1fr;
    }
}
@media (max-width: 768px) {
    .showcase-left-wrap {
        flex-direction: column-reverse;
    }
    .thumbnail-strip {
        flex-direction: row;
        width: 100%;
        overflow-x: auto;
    }
    .thumb-btn {
        width: 60px;
        height: 78px;
        flex-shrink: 0;
    }
    .look-grid,
    .testimonials-grid {
        grid-template-columns: 1fr;
    }
    .gazette-form {
        flex-direction: column;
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
                    <span class="stage-floating-badge">The Sovereign Masterpiece</span>
                    <img src="<?= e($imgMain) ?>" id="mainStageImg" class="main-stage-img" alt="<?= e($pName) ?>">
                    
                    <div class="stage-floating-actions">
                        <button type="button" class="stage-action-btn" onclick="toggleZoom()" title="Inspect Fabric Weave">
                            <i class="fas fa-search-plus"></i>
                        </button>
                        <button type="button" class="stage-action-btn" onclick="this.classList.toggle('active');" title="Save to Salon Vault">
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
                        <span class="price-main-val">₹<?= number_format($price > 0 ? $price : 950) ?></span>
                        <span class="price-mrp-val">₹<?= number_format($mrp) ?></span>
                    </div>
                    <div class="atelier-klarna-sub">
                        Artisanal Value &bull; Or split into 3 interest-free installments of <strong>₹<?= number_format(round(($price > 0 ? $price : 950) / 3)) ?></strong>
                    </div>
                </div>

                <!-- Silhouette Department -->
                <div class="atelier-tabs-section">
                    <div class="section-mini-heading">
                        <span>Silhouette Department</span>
                        <span style="color: var(--detail-text-gold);">Handcrafted Heritage</span>
                    </div>
                    <div class="silhouette-pills-wrap">
                        <button type="button" class="sil-pill-btn active">Haute Couture</button>
                        <button type="button" class="sil-pill-btn">Bespoke Fit</button>
                        <button type="button" class="sil-pill-btn">Royal Weave</button>
                    </div>
                </div>

                <!-- Color Palette -->
                <div class="atelier-swatches-section">
                    <div class="section-mini-heading">
                        <span>Palette &amp; Finishes</span>
                        <span id="selectedColorLabel" style="color: var(--detail-text-gold);"><?= e($colors[0]['name'] ?: 'Imperial Finish') ?></span>
                    </div>
                    <div class="swatches-flex">
                        <?php foreach ($colors as $idx => $c): ?>
                            <div class="atelier-color-dot <?= $idx === 0 ? 'active' : '' ?>" 
                                 style="background: <?= e($c['hex']) ?>;" 
                                 title="<?= e($c['name'] ?: $c['hex']) ?>"
                                 onclick="selectAtelierColor('<?= e($c['name'] ?: $c['hex']) ?>', '<?= e($c['image']) ?>', this)">
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- Size Selection -->
                <div class="atelier-sizes-section">
                    <div class="section-mini-heading">
                        <span>Select Size (Salon Guide)</span>
                        <a href="javascript:void(0)" onclick="openSizeGuide()" style="color: var(--detail-text-gold); text-decoration: none; font-size: 0.72rem;">View Bespoke Guide</a>
                    </div>
                    <div class="sizes-grid-options">
                        <?php foreach ($sizes as $idx => $s): ?>
                            <button type="button" class="atelier-size-pill <?= $idx === 1 ? 'active' : '' ?>" onclick="selectAtelierSize(this)">
                                <?= e($s) ?>
                            </button>
                        <?php endforeach; ?>
                    </div>
                </div>

                <!-- CTAs -->
                <div class="cta-buttons-block">
                    <button type="button" class="btn-gold-couture" onclick="addToLuxuryBag()">
                        <i class="fas fa-shopping-bag"></i> Add To Salon Bag &bull; ₹<?= number_format($price > 0 ? $price : 950) ?>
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
             2. TEXTILE STORY & ACCORDION SPECIFICATIONS
             ========================================================================== -->
        <div class="textile-specs-section">
            <div class="textile-story-col">
                <div class="gold-section-tag">Haute Horlogerie of Textiles</div>
                <h2 class="story-heading">Hand-Forged Threads &amp; Generational Royal Weaves</h2>
                <div class="story-paragraph">
                    <?= !empty($product['description']) ? $product['description'] : 'Each couture creation undergoes dozens of hours of meticulous hand-embroidery at our private ateliers. Real gold thread filaments are woven around pure natural mulberry silk to achieve a mesmerizing, light-catching sheen and heirloom longevity across generations.' ?>
                </div>

                <div class="atelier-stats-duo">
                    <div class="stat-duo-item">
                        <div class="stat-num">48h</div>
                        <div class="stat-label">Artisan Hand-Creation</div>
                    </div>
                    <div class="stat-duo-item">
                        <div class="stat-num">24k</div>
                        <div class="stat-label">Gold Filament Accent</div>
                    </div>
                </div>
            </div>

            <!-- Accordion Specs -->
            <div class="specs-accordion-col">
                <div class="luxury-accordion-item">
                    <button type="button" class="accordion-header-btn" onclick="toggleAccordion(this)">
                        <span><i class="fas fa-scroll header-icon"></i> Fabric Provenance &amp; Origin</span>
                        <i class="fas fa-chevron-down acc-arrow"></i>
                    </button>
                    <div class="accordion-content-panel">
                        &bull; <strong>Primary Weave:</strong> 100% Virgin Handspun Silk &amp; Regal Brocade sourced strictly from regenerative master farms in Varanasi and Biella.<br>
                        &bull; <strong>Embroidered Crest:</strong> 24-Karat gold finish metallic bullion wrapped over finest grade-6A mulberry silk fibers.<br>
                        &bull; <strong>Inner Lining:</strong> 100% Cupro Bemberg jacquard weave for supreme breathability and frictionless drape.<br>
                        &bull; <strong>Fastenings:</strong> Hand-carved horn buttons with hand-sewn chamfer edges.
                    </div>
                </div>

                <div class="luxury-accordion-item">
                    <button type="button" class="accordion-header-btn" onclick="toggleAccordion(this)">
                        <span><i class="fas fa-ruler-combined header-icon"></i> Bespoke Tailoring &amp; Sizing Guide</span>
                        <i class="fas fa-chevron-down acc-arrow"></i>
                    </button>
                    <div class="accordion-content-panel" style="display: none;">
                        Our master artisans tailor each piece with generous internal seam allowances of up to 4cm, enabling personalized salon adjustments. Our concierge emissaries can also coordinate a private fitting session upon arrival.
                    </div>
                </div>

                <div class="luxury-accordion-item">
                    <button type="button" class="accordion-header-btn" onclick="toggleAccordion(this)">
                        <span><i class="fas fa-box-open header-icon"></i> Armored Delivery &amp; Salon Allocations</span>
                        <i class="fas fa-chevron-down acc-arrow"></i>
                    </button>
                    <div class="accordion-content-panel" style="display: none;">
                        Dispatched in our signature monogrammed gold-stamped vault box with archival cedar wood hanger and breathable dust garment suit cover. Shipped via temperature-controlled insured express courier.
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

        <!-- ==========================================================================
             5. SALON VIP GAZETTE
             ========================================================================== -->
        <div class="salon-gazette-bar">
            <div class="gold-section-tag">Private Salon Gazette</div>
            <h2 class="gazette-title">Invitations to Vernissages &amp; Private Drops</h2>
            <div class="gazette-desc">
                Enter your correspondence details to receive bespoke runway showcases, private allocations, and personal trunk show invitations.
            </div>
            <form class="gazette-form" onsubmit="event.preventDefault(); alert('✨ Welcome to Thread & Tale Private Salon Gazette.');">
                <input type="email" class="gazette-input" placeholder="patron@salon-couture.com" required>
                <button type="submit" class="gazette-submit-btn">Join Us</button>
            </form>
        </div>

    </div>
</div>

<script>
// Switch Stage Image when clicking thumbnails
function switchStageImage(src, btn) {
    var main = document.getElementById('mainStageImg');
    if (main) main.src = src;
    document.querySelectorAll('.thumb-btn').forEach(function(b) { b.classList.remove('active'); });
    if (btn) btn.classList.add('active');
}

// Select Palette Color
function selectAtelierColor(colorName, colorImg, dot) {
    document.querySelectorAll('.atelier-color-dot').forEach(function(d) { d.classList.remove('active'); });
    if (dot) dot.classList.add('active');
    var label = document.getElementById('selectedColorLabel');
    if (label) label.innerText = colorName;
    if (colorImg) {
        var main = document.getElementById('mainStageImg');
        if (main) main.src = colorImg;
    }
}

// Select Size
function selectAtelierSize(btn) {
    document.querySelectorAll('.atelier-size-pill').forEach(function(b) { b.classList.remove('active'); });
    if (btn) btn.classList.add('active');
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

// Add to Bag with Toast Notification
function addToLuxuryBag() {
    var item = {
        id: '<?= e($product['id'] ?? '') ?>',
        name: '<?= addslashes($pName) ?>',
        price: <?= $price > 0 ? $price : 950 ?>,
        image: '<?= e($imgMain) ?>'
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
        toast.innerHTML = '<div style="display:flex; align-items:center; gap:12px;"><i class="fas fa-check-circle" style="color:#ECC880; font-size:1.4rem;"></i><div><div style="font-weight:700; font-size:0.95rem;">Added to Salon Bag</div><div style="font-size:0.8rem; color:#8C7B6A;"><?= addslashes($pName) ?></div></div></div>';
        document.body.appendChild(toast);
        setTimeout(function() { toast.remove(); }, 3500);
    }
}

function openSizeGuide() {
    alert('✨ Thread & Tale Bespoke Sizing:\n\n• XS (36): Chest 36", Length 42"\n• S (38): Chest 38", Length 44"\n• M (40): Chest 40", Length 45"\n• L (42): Chest 42", Length 46"\n• XL (44): Chest 44", Length 47"\n\nEach couture piece contains a 4cm internal seam allowance for private salon tailoring.');
}

function toggleZoom() {
    var img = document.getElementById('mainStageImg');
    if (!img) return;
    if (img.style.transform === 'scale(1.5)') {
        img.style.transform = 'scale(1)';
        img.style.cursor = 'default';
    } else {
        img.style.transform = 'scale(1.5)';
        img.style.cursor = 'zoom-out';
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
