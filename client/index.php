<?php
$pageTitle = "The Golden Era of Couture — Thread & Tale Haute Couture";
$activeNav = 'home';
require_once __DIR__ . '/includes/header.php';

// Fetch Live Products dynamically from MongoDB Atlas
$featuredData = ProductService::getProducts(['status' => 'active'], 1, 24);
$dbProducts = $featuredData['products'] ?? [];

// Dynamic slices for distinct sections
$newArrivals = !empty($dbProducts) ? array_slice($dbProducts, 0, 8) : [];
$trendingProducts = !empty($dbProducts) ? array_slice($dbProducts, 4, 8) : [];

// Authentic Promotional Banners from existing project assets
$heroBanners = [
    [
        'image' => asset('assets/images/couture_hero_hd_banner.jpg'),
        'tag' => 'AUTUMN / WINTER • HAUTE COUTURE 2026',
        'title' => 'The Golden Era of <em>Couture</em>',
        'desc' => 'Handcrafted heritage weaves, sculpted silhouettes, and bespoke Indian craftsmanship. Preserving centuries of royal textile art for the contemporary connoisseur.',
        'btn1_text' => 'Shop Collections',
        'btn1_url' => base_url('client/products.php'),
        'btn2_text' => 'Explore Atelier',
        'btn2_url' => base_url('client/category.php?slug=women')
    ],
    [
        'image' => asset('assets/images/thread_tale_silk_banner.jpg'),
        'tag' => 'PATAN HERITAGE • PURE MULBERRY SILK',
        'title' => 'Authentic Patola &amp; <em>Zari Weaves</em>',
        'desc' => 'Intricate geometric Navratna motifs created over weeks by master handloom artisans with authentic antique gold zari threads.',
        'btn1_text' => 'Traditional Weaves',
        'btn1_url' => base_url('client/category.php?slug=women'),
        'btn2_text' => 'Bespoke Consultation',
        'btn2_url' => base_url('client/contact.php')
    ],
    [
        'image' => asset('assets/images/hero_full_banner.jpg'),
        'tag' => 'EXECUTIVE MENSWEAR • BESPOKE TAILORING',
        'title' => 'Sculpted Silhouettes &amp; <em>Formal Suits</em>',
        'desc' => 'Precision-crafted blazers and executive tuxedos tailored with 4cm internal seam allowance for private salon fitting.',
        'btn1_text' => 'Discover Men\'s Formal',
        'btn1_url' => base_url('client/category.php?slug=men'),
        'btn2_text' => 'View Lookbook',
        'btn2_url' => base_url('client/products.php')
    ],
    [
        'image' => asset('assets/images/triad_child_festive.jpg'),
        'tag' => 'PETITE COUTURE • CELEBRATION READY',
        'title' => 'Festive Elegance for <em>Little Royals</em>',
        'desc' => 'Lightweight silk chaniya cholis and embroidered bandhgalas crafted with hypoallergenic natural linings for joyous family celebrations.',
        'btn1_text' => 'Shop Kids Couture',
        'btn1_url' => base_url('client/category.php?slug=child'),
        'btn2_text' => 'All Collections',
        'btn2_url' => base_url('client/products.php')
    ]
];
?>

<!-- ==============================================================================
     THREAD & TALE — LUXURY GLASSMORPHISM HOMEPAGE STYLES
     ============================================================================== -->
<style>
/* Hero Banner Carousel Styles */
.hero-slider-section {
    position: relative;
    width: 100%;
    min-height: 84vh;
    overflow: hidden;
    background: #171513;
}
.hero-slider-track {
    position: relative;
    width: 100%;
    height: 84vh;
    min-height: 600px;
}
.hero-slide-item {
    position: absolute;
    inset: 0;
    opacity: 0;
    visibility: hidden;
    transition: opacity 1s cubic-bezier(0.22, 1, 0.36, 1), visibility 1s, transform 1.2s ease;
    background-size: cover;
    background-position: center;
    background-repeat: no-repeat;
    display: flex;
    align-items: center;
}
.hero-slide-item.active {
    opacity: 1;
    visibility: visible;
    z-index: 2;
}
.hero-slide-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(95deg, rgba(23, 21, 19, 0.94) 0%, rgba(48, 37, 31, 0.74) 48%, rgba(23, 21, 19, 0.36) 100%);
    z-index: 1;
}
[data-theme="light"] .hero-slide-overlay {
    background: linear-gradient(95deg, rgba(248, 245, 239, 0.96) 0%, rgba(233, 223, 208, 0.78) 50%, rgba(248, 245, 239, 0.35) 100%);
}
.hero-content-box {
    position: relative;
    z-index: 3;
    max-width: 680px;
    padding: 2rem 0;
    animation: heroContentFadeIn 0.8s ease-out;
}
@keyframes heroContentFadeIn {
    from { opacity: 0; transform: translateY(20px); }
    to { opacity: 1; transform: translateY(0); }
}

.hero-edition-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 18px;
    border-radius: 50px;
    background: rgba(197, 160, 89, 0.15);
    border: 1px solid rgba(197, 160, 89, 0.4);
    font-size: 0.74rem;
    font-weight: 800;
    letter-spacing: 0.18em;
    color: #ECC880;
    text-transform: uppercase;
    margin-bottom: 1.25rem;
    backdrop-filter: blur(8px);
}
[data-theme="light"] .hero-edition-pill {
    background: rgba(197, 160, 89, 0.2);
    color: #8C6A29;
}
.hero-main-title {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: clamp(2.5rem, 5.5vw, 4.2rem);
    color: #FAF5EE;
    line-height: 1.1;
    margin: 0 0 1.25rem;
    font-weight: 600;
    letter-spacing: -0.01em;
}
[data-theme="light"] .hero-main-title {
    color: #1A120B;
}
.hero-main-title em {
    font-style: italic;
    color: #ECC880;
}
[data-theme="light"] .hero-main-title em {
    color: #B68620;
}
.hero-sub-text {
    font-size: clamp(0.95rem, 1.8vw, 1.1rem);
    line-height: 1.7;
    color: #D4C7B8;
    margin: 0 0 2rem;
    font-weight: 400;
}
[data-theme="light"] .hero-sub-text {
    color: #55483D;
}
.hero-cta-group {
    display: flex;
    align-items: center;
    gap: 1.15rem;
    flex-wrap: wrap;
}
.btn-hero-primary {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 14px 32px;
    border-radius: 50px;
    background: linear-gradient(135deg, #ECC880 0%, #C5A059 100%);
    color: #140E0A;
    font-weight: 800;
    font-size: 0.94rem;
    text-decoration: none;
    box-shadow: 0 8px 25px rgba(197, 160, 89, 0.35);
    transition: all 0.25s ease;
    border: none;
}
.btn-hero-primary:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 30px rgba(197, 160, 89, 0.5);
    color: #140E0A;
}
.btn-hero-glass {
    display: inline-flex;
    align-items: center;
    gap: 10px;
    padding: 13px 28px;
    border-radius: 50px;
    background: rgba(255, 255, 255, 0.08);
    border: 1.5px solid rgba(229, 184, 105, 0.4);
    color: #FAF5EE;
    font-weight: 700;
    font-size: 0.94rem;
    text-decoration: none;
    backdrop-filter: blur(10px);
    transition: all 0.25s ease;
}
[data-theme="light"] .btn-hero-glass {
    background: rgba(255, 255, 255, 0.8);
    color: #1A120B;
}
.btn-hero-glass:hover {
    background: rgba(197, 160, 89, 0.2);
    border-color: #ECC880;
    color: #ECC880;
}

/* Slider Controls (Chevrons & Dots) */
.hero-arrow-btn {
    position: absolute;
    top: 50%;
    transform: translateY(-50%);
    z-index: 10;
    width: 50px;
    height: 50px;
    border-radius: 50%;
    background: rgba(20, 14, 10, 0.6);
    border: 1.5px solid rgba(197, 160, 89, 0.4);
    color: #ECC880;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    backdrop-filter: blur(8px);
    font-size: 1.1rem;
    transition: all 0.25s ease;
}
.hero-arrow-btn:hover {
    background: #ECC880;
    color: #140E0A;
    box-shadow: 0 0 20px rgba(197, 160, 89, 0.5);
}
.hero-arrow-prev { left: 24px; }
.hero-arrow-next { right: 24px; }

.hero-dots-container {
    position: absolute;
    bottom: 24px;
    left: 50%;
    transform: translateX(-50%);
    z-index: 10;
    display: flex;
    gap: 10px;
    align-items: center;
}
.hero-dot-pill {
    width: 10px;
    height: 10px;
    border-radius: 50px;
    background: rgba(255, 255, 255, 0.3);
    border: 1px solid rgba(197, 160, 89, 0.3);
    cursor: pointer;
    transition: all 0.3s ease;
}
.hero-dot-pill.active {
    width: 32px;
    background: #ECC880;
    box-shadow: 0 0 12px rgba(236, 200, 128, 0.6);
}

/* Section Header Styles */
.luxury-sec-heading-row {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    margin-bottom: 2.25rem;
    flex-wrap: wrap;
    gap: 1rem;
}
.luxury-sec-sub {
    font-size: 0.74rem;
    letter-spacing: 0.25em;
    color: #ECC880;
    font-weight: 700;
    text-transform: uppercase;
    margin-bottom: 0.4rem;
}
[data-theme="light"] .luxury-sec-sub {
    color: #8C6A29;
}
.luxury-sec-title {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: clamp(2rem, 4vw, 2.8rem);
    color: var(--tt-text-primary);
    margin: 0;
    line-height: 1.15;
}

/* Live Dynamic Product Cards */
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
    background: var(--lux-card-bg);
    backdrop-filter: blur(18px);
    -webkit-backdrop-filter: blur(18px);
    border: 1px solid var(--lux-gold-border);
    border-radius: 22px;
    overflow: hidden;
    display: flex;
    flex-direction: column;
    transform-style: preserve-3d;
    box-shadow: var(--lux-shadow-3d);
    transition: transform 0.45s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.45s ease, border-color 0.3s ease;
    position: relative;
}
.luxury-product-card:hover {
    transform: translateY(-8px) scale(1.015);
    border-color: #D6B77A;
    box-shadow: var(--lux-shadow-3d-hover);
}
.card-media-wrap {
    position: relative;
    width: 100%;
    aspect-ratio: 3 / 4;
    overflow: hidden;
    background: #000;
}
.card-img-element {
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.6s cubic-bezier(0.16, 1, 0.3, 1);
}
.luxury-product-card:hover .card-img-element {
    transform: scale(1.08);
}
.card-floating-badge {
    position: absolute;
    top: 12px;
    left: 12px;
    padding: 4px 10px;
    border-radius: 50px;
    background: rgba(14, 8, 5, 0.85);
    border: 1px solid rgba(197, 160, 89, 0.5);
    color: #ECC880;
    font-size: 0.7rem;
    font-weight: 700;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    backdrop-filter: blur(6px);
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
    transition: all 0.2s;
    backdrop-filter: blur(6px);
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
    font-size: 0.95rem;
    font-weight: 600;
    color: var(--tt-text-primary);
    margin: 0 0 6px;
    line-height: 1.35;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
}
.card-product-title a {
    color: inherit;
    text-decoration: none;
    transition: color 0.2s;
}
.card-product-title a:hover {
    color: #ECC880;
}
.card-pricing-row {
    display: flex;
    align-items: baseline;
    gap: 8px;
    margin-bottom: 12px;
    flex-wrap: wrap;
}
.card-selling-price {
    font-size: 1.15rem;
    font-weight: 800;
    color: var(--contact-text-gold, #ECC880);
    font-variant-numeric: tabular-nums;
}
.card-original-mrp {
    font-size: 0.85rem;
    color: var(--tt-text-muted);
    text-decoration: line-through;
}
.card-discount-pill {
    font-size: 0.68rem;
    font-weight: 800;
    color: #10B981;
    background: rgba(16, 185, 129, 0.12);
    padding: 2px 6px;
    border-radius: 4px;
}
.btn-card-add-bag {
    width: 100%;
    padding: 10px;
    border-radius: 10px;
    background: rgba(197, 160, 89, 0.15);
    border: 1px solid rgba(197, 160, 89, 0.4);
    color: var(--tt-text-primary);
    font-size: 0.82rem;
    font-weight: 700;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    transition: all 0.2s;
}
.btn-card-add-bag:hover {
    background: #ECC880;
    color: #140E0A;
    border-color: #ECC880;
}

/* Brand Heritage Story Glass Card */
.heritage-story-glass-card {
    background: linear-gradient(135deg, rgba(20, 14, 10, 0.9) 0%, rgba(32, 22, 15, 0.92) 100%);
    border: 1.5px solid rgba(197, 160, 89, 0.35);
    border-radius: 24px;
    padding: 3.5rem 3rem;
    display: grid;
    grid-template-columns: 1.2fr 1fr;
    gap: 3rem;
    align-items: center;
    box-shadow: 0 25px 60px rgba(0, 0, 0, 0.4);
    position: relative;
    overflow: hidden;
}
[data-theme="light"] .heritage-story-glass-card {
    background: linear-gradient(135deg, #FAF7F2 0%, #FFFFFF 100%);
    border-color: rgba(197, 160, 89, 0.4);
}
@media (max-width: 900px) {
    .heritage-story-glass-card {
        grid-template-columns: 1fr;
        padding: 2rem 1.5rem;
    }
}

/* Trust Guarantee Pillars */
.trust-pillars-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1.5rem;
    margin-top: 4rem;
}
@media (max-width: 991px) {
    .trust-pillars-grid { grid-template-columns: repeat(2, 1fr); }
}
@media (max-width: 576px) {
    .trust-pillars-grid { grid-template-columns: 1fr; }
}
.trust-pillar-card {
    padding: 1.5rem;
    background: var(--tt-bg-glass);
    backdrop-filter: blur(10px);
    border: 1px solid var(--tt-border);
    border-radius: 16px;
    display: flex;
    align-items: center;
    gap: 16px;
    transition: transform 0.2s ease;
}
.trust-pillar-card:hover {
    transform: translateY(-3px);
    border-color: #ECC880;
}
.pillar-icon-box {
    width: 48px;
    height: 48px;
    border-radius: 12px;
    background: rgba(197, 160, 89, 0.15);
    border: 1px solid rgba(197, 160, 89, 0.4);
    color: #ECC880;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.25rem;
    flex-shrink: 0;
}
.pillar-title {
    font-size: 0.92rem;
    font-weight: 700;
    color: var(--tt-text-primary);
    margin-bottom: 2px;
}
.pillar-sub {
    font-size: 0.78rem;
    color: var(--tt-text-muted);
}

/* 3D Occasion, Lookbook & Testimonial Sections */
.lux-occasion-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 1.5rem;
    perspective: 1200px;
}
.lux-occasion-card {
    position: relative;
    border-radius: 22px;
    overflow: hidden;
    aspect-ratio: 3 / 4;
    border: 1px solid var(--lux-gold-border);
    box-shadow: var(--lux-shadow-3d);
    text-decoration: none;
    display: flex;
    align-items: flex-end;
    transform-style: preserve-3d;
    transition: transform 0.45s cubic-bezier(0.22, 1, 0.36, 1), box-shadow 0.45s ease;
}
.lux-occasion-card img {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
    object-fit: cover;
    transition: transform 0.7s cubic-bezier(0.22, 1, 0.36, 1);
}
.lux-occasion-card:hover img {
    transform: scale(1.08);
}
.lux-occasion-overlay {
    position: relative;
    z-index: 2;
    width: 100%;
    padding: 2rem 1.35rem 1.4rem;
    background: linear-gradient(180deg, transparent 0%, rgba(23, 21, 19, 0.88) 65%, rgba(23, 21, 19, 0.98) 100%);
}
.lux-testimonial-grid {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 1.75rem;
}
.lux-testimonial-card {
    padding: 2rem;
    border-radius: 22px;
    background: var(--lux-card-bg);
    border: 1px solid var(--lux-gold-border);
    box-shadow: var(--lux-shadow-3d);
}
.lux-newsletter-banner {
    background: linear-gradient(135deg, #30251F 0%, #171513 100%);
    border: 1px solid rgba(214, 183, 122, 0.4);
    border-radius: 28px;
    padding: 3.5rem 2.5rem;
    text-align: center;
    box-shadow: var(--lux-shadow-3d);
}
@media (max-width: 1024px) {
    .lux-occasion-grid { grid-template-columns: repeat(2, 1fr); }
    .lux-testimonial-grid { grid-template-columns: 1fr; }
}
@media (max-width: 576px) {
    .lux-occasion-grid { grid-template-columns: 1fr; }
}
</style>

<div class="couture-page-shell" style="min-height: 100vh; overflow-x: hidden;">

    <!-- =======================================================================
         1. HERO SECTION & AUTOMATIC ROTATING HERO BANNER GALLERY
         ======================================================================= -->
    <section class="hero-slider-section" id="heroSliderSection" aria-label="Hero Carousel">
        <div class="hero-slider-track">
            <?php foreach ($heroBanners as $idx => $banner): ?>
                <div class="hero-slide-item <?= $idx === 0 ? 'active' : '' ?>" style="background-image: url('<?= $banner['image'] ?>');" data-index="<?= $idx ?>">
                    <div class="hero-slide-overlay"></div>
                    <div class="container" style="position: relative; z-index: 3;">
                        <div class="hero-content-box">
                            <div class="hero-edition-pill">
                                <span>✦</span> <?= $banner['tag'] ?> <span>✦</span>
                            </div>
                            <h1 class="hero-main-title">
                                <?= $banner['title'] ?>
                            </h1>
                            <p class="hero-sub-text">
                                <?= e($banner['desc']) ?>
                            </p>
                            <div class="hero-cta-group">
                                <a href="<?= $banner['btn1_url'] ?>" class="btn-hero-primary">
                                    <?= e($banner['btn1_text']) ?> &rarr;
                                </a>
                                <a href="<?= $banner['btn2_url'] ?>" class="btn-hero-glass">
                                    <?= e($banner['btn2_text']) ?>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <!-- Slider Controls: Previous & Next Buttons -->
        <button type="button" class="hero-arrow-btn hero-arrow-prev" onclick="manualHeroSlide(-1)" aria-label="Previous Slide">
            <i class="fas fa-chevron-left"></i>
        </button>
        <button type="button" class="hero-arrow-btn hero-arrow-next" onclick="manualHeroSlide(1)" aria-label="Next Slide">
            <i class="fas fa-chevron-right"></i>
        </button>

        <!-- Pagination Indicators (Dots / Pills) -->
        <div class="hero-dots-container" id="heroDotsWrap">
            <?php foreach ($heroBanners as $idx => $b): ?>
                <button type="button" class="hero-dot-pill <?= $idx === 0 ? 'active' : '' ?>" onclick="goToHeroSlide(<?= $idx ?>)" aria-label="Slide <?= $idx + 1 ?>"></button>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- =======================================================================
         2. CURATED DEPARTMENT TRIAD (WOMEN, MEN, CHILD)
         ======================================================================= -->
    <section class="container" style="padding: 5rem 0 4.5rem;">
        <div class="luxury-sec-heading-row">
            <div>
                <div class="luxury-sec-sub">HAUTE DEPARTMENTS</div>
                <h2 class="luxury-sec-title">Curated Department Triad</h2>
            </div>
            <p style="color: var(--tt-text-muted); max-width: 440px; margin: 0; font-size: 0.9rem; line-height: 1.6;">
                Tailored collections curated across three regal tiers. Crafted with exquisite natural fibers and heritage handlooms.
            </p>
        </div>

        <div class="couture-triad-grid">
            <!-- Triad 1: Women's Traditional -->
            <a href="<?= base_url('client/category.php?slug=women') ?>" class="couture-triad-card">
                <div class="couture-triad-media">
                    <img src="<?= asset('assets/images/triad_women_traditional.jpg') ?>" alt="Women's Traditional Indian Wear">
                </div>
                <div class="couture-triad-body">
                    <div>
                        <div class="couture-triad-tag">DEPARTMENT 01 &bull; TRADITIONAL</div>
                        <h3 class="couture-triad-title">Women's Traditional</h3>
                        <p class="couture-triad-desc">
                            Authentic Punjabi suits, royal Patola silk sarees, heritage embroidered dupattas, and festive bridal couture.
                        </p>
                    </div>
                    <div class="couture-triad-link">
                        Explore Women's Traditional <i class="fas fa-arrow-right"></i>
                    </div>
                </div>
            </a>

            <!-- Triad 2: Men's Formal -->
            <a href="<?= base_url('client/category.php?slug=men') ?>" class="couture-triad-card">
                <div class="couture-triad-media">
                    <img src="<?= asset('assets/images/triad_men_formal.jpg') ?>" alt="Men's Formal Suits & Tailoring">
                </div>
                <div class="couture-triad-body">
                    <div>
                        <div class="couture-triad-tag">DEPARTMENT 02 &bull; FORMAL</div>
                        <h3 class="couture-triad-title">Men's Formal Suits</h3>
                        <p class="couture-triad-desc">
                            Luxury tailored 2-piece and 3-piece formal blazers, executive tuxedo suits, and structured evening suits.
                        </p>
                    </div>
                    <div class="couture-triad-link">
                        Explore Men's Formal <i class="fas fa-arrow-right"></i>
                    </div>
                </div>
            </a>

            <!-- Triad 3: Child's Festive Wear -->
            <a href="<?= base_url('client/category.php?slug=child') ?>" class="couture-triad-card">
                <div class="couture-triad-media">
                    <img src="<?= asset('assets/images/triad_child_festive.jpg') ?>" alt="Child & Kids Clothes">
                </div>
                <div class="couture-triad-body">
                    <div>
                        <div class="couture-triad-tag">DEPARTMENT 03 &bull; KIDS</div>
                        <h3 class="couture-triad-title">Child &amp; Kids Clothes</h3>
                        <p class="couture-triad-desc">
                            Delightful festive kurtas, lightweight chaniya cholis, sherwani jackets, and comfortable party wear for boys &amp; girls.
                        </p>
                    </div>
                    <div class="couture-triad-link">
                        Explore Kids Clothes <i class="fas fa-arrow-right"></i>
                    </div>
                </div>
            </a>
        </div>
    </section>

    <!-- =======================================================================
         3. DYNAMIC COUTURE COLLECTION GRID (MONGODB ATLAS)
         ======================================================================= -->
    <?php if (!empty($newArrivals)): ?>
    <section class="container tt-animate-in" style="padding-bottom: 5rem;">
        <div style="display: flex; justify-content: flex-end; margin-bottom: 1.5rem;">
            <a href="<?= base_url('client/products.php') ?>" class="btn-secondary">
                View All Catalog <i class="fas fa-arrow-right"></i>
            </a>
        </div>

        <div class="products-dynamic-grid">
            <?php foreach ($newArrivals as $p): 
                $price = (float)($p['price'] ?? 0);
                $mrp = (float)($p['sale_price'] ?? ($price * 1.35));
                if ($mrp <= $price) $mrp = $price * 1.35;
                $img = !empty($p['image_url']) ? asset($p['image_url']) : asset('assets/images/logo.jpg');
                $slug = $p['slug'] ?? '';
                $name = $p['name'] ?? 'Couture Piece';
            ?>
                <div class="luxury-product-card">
                    <div class="card-media-wrap">
                        <span class="card-floating-badge" style="background: rgba(182, 134, 32, 0.9); color: #140E0A; font-weight: 800;">NEW ARRIVAL</span>
                        <button type="button" class="card-floating-wishlist" onclick="toggleWishlist('<?= e($p['id'] ?? '') ?>', this, {name:'<?= addslashes(e($name)) ?>', price:<?= $price ?>, image:'<?= e($img) ?>'})" aria-label="Save to Wishlist">
                            <i class="far fa-heart"></i>
                        </button>
                        <a href="<?= base_url('client/product-details.php?slug=' . urlencode($slug)) ?>">
                            <img src="<?= $img ?>" alt="<?= e($name) ?>" class="card-img-element" loading="lazy" onerror="this.src='<?= asset('assets/images/logo.jpg') ?>'">
                        </a>
                    </div>
                    <div class="card-content-body">
                        <div>
                            <h3 class="card-product-title">
                                <a href="<?= base_url('client/product-details.php?slug=' . urlencode($slug)) ?>"><?= e($name) ?></a>
                            </h3>
                            <div class="card-pricing-row">
                                <span class="card-selling-price">&#8377;<?= number_format($price > 0 ? $price : 0) ?></span>
                                <?php if ($mrp > $price): ?>
                                    <span class="card-original-mrp">&#8377;<?= number_format($mrp) ?></span>
                                    <span class="card-discount-pill"><?= round((($mrp - $price) / $mrp) * 100) ?>% OFF</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <button type="button" class="btn-card-add-bag" onclick="window.CartStore ? window.CartStore.addItem({id:'<?= e($p['id'] ?? '') ?>', name:'<?= addslashes(e($name)) ?>', price:<?= $price ?>, quantity:1, size:'M', color:'Standard', image:'<?= e($img) ?>'}) : alert('✨ Added to Bag: <?= addslashes(e($name)) ?>')">
                            <i class="fas fa-shopping-bag"></i> Acquire Piece
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- =======================================================================
         5. HERITAGE BRAND STORY & ARTISANAL SAVOIR-FAIRE
         ======================================================================= -->
    <section class="container" style="padding-bottom: 5.5rem;">
        <div class="heritage-story-glass-card">
            <div>
                <div class="luxury-sec-sub">THE ESSENCE OF THREAD &amp; TALE</div>
                <h2 class="luxury-sec-title" style="margin-bottom: 1.25rem;">Centuries of Royal Weaving Reimagined</h2>
                <p style="color: var(--tt-text-secondary); line-height: 1.8; font-size: 0.95rem; margin-bottom: 1.5rem;">
                    Every Thread &amp; Tale creation represents weeks of deliberate craftsmanship. From the ancient double-ikat Patola looms of Patan to the sharp geometric cuts of executive tuxedos, our atelier merges timeless heritage textile art with contemporary silhouettes.
                </p>
                <div style="display: flex; gap: 2rem; margin-bottom: 2rem; flex-wrap: wrap;">
                    <div>
                        <div style="font-size: 1.8rem; font-weight: 800; color: #ECC880; font-family: 'Playfair Display', serif;">100%</div>
                        <div style="font-size: 0.78rem; text-transform: uppercase; color: var(--tt-text-muted); font-weight: 600;">Pure Natural Fibers</div>
                    </div>
                    <div>
                        <div style="font-size: 1.8rem; font-weight: 800; color: #ECC880; font-family: 'Playfair Display', serif;">4 cm</div>
                        <div style="font-size: 0.78rem; text-transform: uppercase; color: var(--tt-text-muted); font-weight: 600;">Internal Seam Margin</div>
                    </div>
                    <div>
                        <div style="font-size: 1.8rem; font-weight: 800; color: #ECC880; font-family: 'Playfair Display', serif;">24 Karat</div>
                        <div style="font-size: 0.78rem; text-transform: uppercase; color: var(--tt-text-muted); font-weight: 600;">Certified Antique Zari</div>
                    </div>
                </div>
                <a href="<?= base_url('client/about.php') ?>" class="btn-hero-primary" style="display: inline-flex;">
                    Read Our Complete Story &rarr;
                </a>
            </div>
            <div style="text-align: center;">
                <img src="<?= asset('assets/images/couture_craft_hd.jpg') ?>" alt="Artisanal Handloom Craftsmanship" style="width: 100%; border-radius: 18px; border: 1.5px solid rgba(197, 160, 89, 0.35); box-shadow: 0 15px 40px rgba(0,0,0,0.4); object-fit: cover; max-height: 420px;" onerror="this.src='<?= asset('assets/images/kurti.jpg') ?>'">
            </div>
        </div>

        <div class="trust-pillars-grid tt-reveal-3d">
            <div class="trust-pillar-card lux-3d-tilt">
                <div class="pillar-icon-box"><i class="fas fa-certificate"></i></div>
                <div>
                    <div class="pillar-title">100% Certified Authentic</div>
                    <div class="pillar-sub">Direct master weaver provenance</div>
                </div>
            </div>
            <div class="trust-pillar-card lux-3d-tilt">
                <div class="pillar-icon-box"><i class="fas fa-cut"></i></div>
                <div>
                    <div class="pillar-title">Bespoke Fit Allowance</div>
                    <div class="pillar-sub">4cm internal salon tailoring margin</div>
                </div>
            </div>
            <div class="trust-pillar-card lux-3d-tilt">
                <div class="pillar-icon-box"><i class="fas fa-truck-fast"></i></div>
                <div>
                    <div class="pillar-title">Complimentary Delivery</div>
                    <div class="pillar-sub">100% insured courier dispatch</div>
                </div>
            </div>
            <div class="trust-pillar-card lux-3d-tilt">
                <div class="pillar-icon-box"><i class="fas fa-shield-halved"></i></div>
                <div>
                    <div class="pillar-title">Private Concierge Support</div>
                    <div class="pillar-sub">Styling assistance via WhatsApp &amp; Email</div>
                </div>
            </div>
        </div>
    </section>

    <?php if (!empty($trendingProducts)): ?>
    <!-- =======================================================================
         7. TRENDING THIS WEEK & BEST SELLERS (LIVE MONGODB GRID)
         ======================================================================= -->
    <section class="container tt-reveal-3d" style="padding-bottom: 5.5rem;">
        <div class="luxury-sec-heading-row">
            <div>
                <div class="luxury-sec-sub">MOST COVETED</div>
                <h2 class="luxury-sec-title">Trending This Week &amp; Best Sellers</h2>
            </div>
            <a href="<?= base_url('client/products.php') ?>" class="lux-btn-outline" style="font-size: 0.85rem; padding: 10px 22px;">
                Shop All Best Sellers &rarr;
            </a>
        </div>

        <div class="products-dynamic-grid">
            <?php foreach (array_slice($trendingProducts, 0, 4) as $p):
                $price = (float)($p['price'] ?? 0);
                $mrp = (float)($p['sale_price'] ?? ($price * 1.35));
                if ($mrp <= $price) $mrp = $price * 1.35;
                $img = !empty($p['image_url']) ? asset($p['image_url']) : asset('assets/images/logo.jpg');
                $slug = $p['slug'] ?? '';
                $name = $p['name'] ?? 'Couture Piece';
            ?>
                <div class="luxury-product-card lux-3d-tilt">
                    <div class="card-media-wrap">
                        <span class="card-floating-badge">TRENDING</span>
                        <button type="button" class="card-floating-wishlist" onclick="toggleWishlist('<?= e($p['id'] ?? '') ?>', this, {name:'<?= addslashes(e($name)) ?>', price:<?= $price ?>, image:'<?= e($img) ?>'})" aria-label="Save to Wishlist">
                            <i class="far fa-heart"></i>
                        </button>
                        <a href="<?= base_url('client/product-details.php?slug=' . urlencode($slug)) ?>">
                            <img src="<?= $img ?>" alt="<?= e($name) ?>" class="card-img-element" loading="lazy" onerror="this.src='<?= asset('assets/images/logo.jpg') ?>'">
                        </a>
                    </div>
                    <div class="card-content-body">
                        <div>
                            <h3 class="card-product-title">
                                <a href="<?= base_url('client/product-details.php?slug=' . urlencode($slug)) ?>"><?= e($name) ?></a>
                            </h3>
                            <div class="card-pricing-row">
                                <span class="card-selling-price">&#8377;<?= number_format($price > 0 ? $price : 0) ?></span>
                                <?php if ($mrp > $price): ?>
                                    <span class="card-original-mrp">&#8377;<?= number_format($mrp) ?></span>
                                    <span class="card-discount-pill"><?= round((($mrp - $price) / $mrp) * 100) ?>% OFF</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <button type="button" class="btn-card-add-bag" onclick="window.CartStore ? window.CartStore.addItem({id:'<?= e($p['id'] ?? '') ?>', name:'<?= addslashes(e($name)) ?>', price:<?= $price ?>, quantity:1, size:'M', color:'Standard', image:'<?= e($img) ?>'}) : alert('✨ Added to Bag: <?= addslashes(e($name)) ?>')">
                            <i class="fas fa-shopping-bag"></i> Acquire Piece
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>

    <!-- =======================================================================
         8. PATRON TESTIMONIALS & PRIVATE SALON INVITATION
         ======================================================================= -->
    <!-- STATIC UI CONTENT: Temporary visual testimonials and salon newsletter banner. Replace with real customer reviews when available. -->
    <section class="container tt-reveal-3d" style="padding-bottom: 5.5rem;">
        <div class="luxury-sec-heading-row">
            <div>
                <div class="luxury-sec-sub">PATRON ACCLAIM</div>
                <h2 class="luxury-sec-title">Words from Our Connoisseurs</h2>
            </div>
        </div>
        <div class="lux-testimonial-grid" style="margin-bottom: 4.5rem;">
            <div class="lux-testimonial-card lux-3d-tilt">
                <div style="color: #D6B77A; margin-bottom: 0.85rem; font-size: 0.9rem;">
                    <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                </div>
                <p style="color: var(--lux-text-soft); font-size: 0.94rem; line-height: 1.75; margin-bottom: 1.25rem; font-style: italic;">
                    &ldquo;The Patola silk weave and antique zari detailing arrived in museum-grade packaging. Truly the finest Indian couture experience online.&rdquo;
                </p>
                <div style="font-weight: 700; color: var(--lux-text); font-size: 0.9rem;">Ananya Deshmukh</div>
                <div style="font-size: 0.76rem; color: #D6B77A;">Mumbai &bull; Bridal Atelier Patron</div>
            </div>
            <div class="lux-testimonial-card lux-3d-tilt">
                <div style="color: #D6B77A; margin-bottom: 0.85rem; font-size: 0.9rem;">
                    <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                </div>
                <p style="color: var(--lux-text-soft); font-size: 0.94rem; line-height: 1.75; margin-bottom: 1.25rem; font-style: italic;">
                    &ldquo;Ordered a bespoke 3-piece executive suit. The drape, 4cm internal seam allowance, and concierge sizing guidance were effortless.&rdquo;
                </p>
                <div style="font-weight: 700; color: var(--lux-text); font-size: 0.9rem;">Rohan Malhotra</div>
                <div style="font-size: 0.76rem; color: #D6B77A;">New Delhi &bull; Men's Formal Client</div>
            </div>
            <div class="lux-testimonial-card lux-3d-tilt">
                <div style="color: #D6B77A; margin-bottom: 0.85rem; font-size: 0.9rem;">
                    <i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i><i class="fas fa-star"></i>
                </div>
                <p style="color: var(--lux-text-soft); font-size: 0.94rem; line-height: 1.75; margin-bottom: 1.25rem; font-style: italic;">
                    &ldquo;The Junior Royale festive collection is unmatched—breathable natural silk linings kept our kids comfortable all evening.&rdquo;
                </p>
                <div style="font-weight: 700; color: var(--lux-text); font-size: 0.9rem;">Meera Patel</div>
                <div style="font-size: 0.76rem; color: #D6B77A;">Ahmedabad &bull; Heritage Circle Member</div>
            </div>
        </div>
    </section>

</div>

<!-- ==============================================================================
     HERO BANNER CAROUSEL & REPERTOIRE SWIPER JAVASCRIPT
     ============================================================================== -->
<script>
let currentHeroIdx = 0;
const heroSlides = document.querySelectorAll('.hero-slide-item');
const heroDots = document.querySelectorAll('.hero-dot-pill');
const totalHeroSlides = heroSlides.length;
let heroAutoTimer = null;
let heroIsPaused = false;

function showHeroSlide(index) {
    if (totalHeroSlides === 0) return;
    currentHeroIdx = (index + totalHeroSlides) % totalHeroSlides;

    heroSlides.forEach((slide, idx) => {
        if (idx === currentHeroIdx) {
            slide.classList.add('active');
        } else {
            slide.classList.remove('active');
        }
    });

    heroDots.forEach((dot, idx) => {
        if (idx === currentHeroIdx) {
            dot.classList.add('active');
        } else {
            dot.classList.remove('active');
        }
    });
}

function manualHeroSlide(delta) {
    showHeroSlide(currentHeroIdx + delta);
    restartHeroTimer();
}

function goToHeroSlide(idx) {
    showHeroSlide(idx);
    restartHeroTimer();
}

function startHeroTimer() {
    if (heroAutoTimer) clearInterval(heroAutoTimer);
    heroAutoTimer = setInterval(() => {
        if (!heroIsPaused) {
            showHeroSlide(currentHeroIdx + 1);
        }
    }, 5500); // 5.5s comfortable luxury rotation
}

function restartHeroTimer() {
    startHeroTimer();
}

// Pause on hover
const sliderEl = document.getElementById('heroSliderSection');
if (sliderEl) {
    sliderEl.addEventListener('mouseenter', () => { heroIsPaused = true; });
    sliderEl.addEventListener('mouseleave', () => { heroIsPaused = false; });

    // Touch Swipe support for mobile
    let touchStartX = 0;
    let touchEndX = 0;

    sliderEl.addEventListener('touchstart', (e) => {
        touchStartX = e.changedTouches[0].screenX;
    }, { passive: true });

    sliderEl.addEventListener('touchend', (e) => {
        touchEndX = e.changedTouches[0].screenX;
        handleHeroSwipe();
    }, { passive: true });

    function handleHeroSwipe() {
        const threshold = 40;
        if (touchEndX < touchStartX - threshold) {
            manualHeroSlide(1); // Swipe left -> next
        } else if (touchEndX > touchStartX + threshold) {
            manualHeroSlide(-1); // Swipe right -> prev
        }
    }
}

// Start auto rotation
startHeroTimer();

// Repertoire Track Controls
function slideRepertoire(direction) {
    var track = document.getElementById('repertoireSwiperTrack');
    if (!track) return;
    var step = 310;
    var maxScroll = track.scrollWidth - track.clientWidth;
    if (direction > 0 && track.scrollLeft >= maxScroll - 10) {
        track.scrollTo({ left: 0, behavior: 'smooth' });
    } else if (direction < 0 && track.scrollLeft <= 10) {
        track.scrollTo({ left: maxScroll, behavior: 'smooth' });
    } else {
        track.scrollBy({ left: direction * step, behavior: 'smooth' });
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
