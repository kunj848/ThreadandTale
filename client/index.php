<?php
$pageTitle = "Thread & Tale — Wear Your Story | Haute Couture Luxury Fashion";
$activeNav = 'home';
require_once __DIR__ . '/includes/header.php';

// Fetch Live Products from MongoDB Atlas (with SQLite fallback)
$featuredData = ProductService::getProducts(['status' => 'active'], 1, 10);
$dbProducts = $featuredData['products'] ?? [];
?>

<div style="background: radial-gradient(circle at 50% 10%, #2D144E 0%, #17072B 50%, #0F041D 100%); padding-bottom: 5rem;">
    <!-- =======================================================================
         1. HERO SECTION ("WEAR YOUR STORY" — EXACT ARCHITECTURE PRESERVED)
         ======================================================================= -->
    <section class="hero-section" style="padding: 3rem 0 2rem; position: relative;">
        <div class="container">
            <div style="display: grid; grid-template-columns: 1.1fr 1fr; gap: 3rem; align-items: center;">
                <!-- Left: Typography & CTAs -->
                <div>
                    <div style="font-size: 0.75rem; letter-spacing: 0.25em; text-transform: uppercase; color: #ECC880; font-weight: 600; margin-bottom: 1rem;">
                        THREAD &amp; TALE HAUTE COUTURE
                    </div>
                    <h1 style="font-family: var(--tt-font-heading); font-size: clamp(2.8rem, 5.5vw, 4.4rem); color: #FAF5EE; line-height: 1.1; margin: 0 0 1.25rem; font-weight: 600;">
                        Wear Your <span style="font-style: italic; color: #ECC880; font-weight: 400;">Story</span>
                    </h1>
                    <p style="color: #D4C7B8; font-size: 1.05rem; line-height: 1.7; max-width: 480px; margin-bottom: 2rem;">
                        Timeless Indian fashion, handcrafted luxury weaves, and contemporary silhouettes for every occasion.
                    </p>

                    <div style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap;">
                        <a href="<?= base_url('client/products.php') ?>" class="tt-btn tt-btn-gold">
                            <i class="fas fa-shopping-bag"></i> Explore Collection <i class="fas fa-arrow-right" style="margin-left: 4px;"></i>
                        </a>
                        <a href="<?= base_url('client/about.php') ?>" class="tt-btn tt-btn-outline-gold">
                            <i class="far fa-play-circle"></i> Our Story
                        </a>
                    </div>
                </div>

                <!-- Right: Editorial Couture Model -->
                <div style="position: relative; text-align: center;">
                    <div style="position: relative; display: inline-block; border-radius: 28px; overflow: hidden; box-shadow: 0 20px 60px rgba(0,0,0,0.6); border: 1.5px solid rgba(229, 184, 105, 0.35);">
                        <img src="<?= asset('assets/images/threadtale_hero_editorial.jpg') ?>" alt="Thread & Tale Haute Couture Model" style="width: 100%; max-width: 520px; height: 500px; object-fit: cover; display: block;">
                    </div>
                </div>
            </div>

            <!-- Value Propositions Bar -->
            <div style="margin-top: 3.5rem; background: rgba(35, 14, 58, 0.65); backdrop-filter: blur(16px); border: 1px solid rgba(229, 184, 105, 0.2); border-radius: var(--tt-radius-full); padding: 1rem 2rem; display: grid; grid-template-columns: repeat(4, 1fr); gap: 1.5rem; text-align: center;">
                <div style="display: flex; align-items: center; justify-content: center; gap: 0.75rem;">
                    <i class="fas fa-truck" style="font-size: 1.3rem; color: #ECC880;"></i>
                    <div style="text-align: left;">
                        <div style="font-weight: 700; font-size: 0.88rem; color: #FAF5EE;">Free Shipping</div>
                        <div style="font-size: 0.75rem; color: #9E8C7A;">Above ₹999</div>
                    </div>
                </div>
                <div style="display: flex; align-items: center; justify-content: center; gap: 0.75rem;">
                    <i class="fas fa-shield-alt" style="font-size: 1.3rem; color: #ECC880;"></i>
                    <div style="text-align: left;">
                        <div style="font-weight: 700; font-size: 0.88rem; color: #FAF5EE;">Assured Quality</div>
                        <div style="font-size: 0.75rem; color: #9E8C7A;">Premium Fabrics</div>
                    </div>
                </div>
                <div style="display: flex; align-items: center; justify-content: center; gap: 0.75rem;">
                    <i class="fas fa-sync-alt" style="font-size: 1.3rem; color: #ECC880;"></i>
                    <div style="text-align: left;">
                        <div style="font-weight: 700; font-size: 0.88rem; color: #FAF5EE;">Easy Returns</div>
                        <div style="font-size: 0.75rem; color: #9E8C7A;">7 Days Policy</div>
                    </div>
                </div>
                <div style="display: flex; align-items: center; justify-content: center; gap: 0.75rem;">
                    <i class="fas fa-credit-card" style="font-size: 1.3rem; color: #ECC880;"></i>
                    <div style="text-align: left;">
                        <div style="font-weight: 700; font-size: 0.88rem; color: #FAF5EE;">Secure Payments</div>
                        <div style="font-size: 0.75rem; color: #9E8C7A;">100% Safe &amp; Encrypted</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- =======================================================================
         2. SHOP BY COLLECTION (4 PILL CARDS MATCHING REFERENCE MOCKUP)
         ======================================================================= -->
    <section class="container" style="padding-top: 3.5rem;">
        <div class="tt-sec-header">
            <div class="tt-sec-ornament">✦ ✦ ✦</div>
            <h2 class="tt-sec-title">Shop by Collection</h2>
            <p class="tt-sec-subtitle">Artisanal curation tailored for celebrations, weddings, and every day royalty.</p>
        </div>

        <div class="tt-collection-grid">
            <!-- Card 1: Women -->
            <a href="<?= base_url('client/category.php?slug=women') ?>" class="tt-collection-card">
                <img src="<?= asset('assets/images/kurti.jpg') ?>" alt="Women Collection" class="tt-collection-thumb">
                <div class="tt-collection-meta">
                    <i class="fas fa-female tt-collection-icon"></i>
                    <div class="tt-collection-name">Women</div>
                    <div class="tt-collection-tag">Royal Atelier</div>
                </div>
                <div class="tt-collection-arrow"><i class="fas fa-arrow-right"></i></div>
            </a>

            <!-- Card 2: Men -->
            <a href="<?= base_url('client/category.php?slug=men') ?>" class="tt-collection-card">
                <img src="<?= asset('assets/images/men_col.jpg') ?>" alt="Men Collection" class="tt-collection-thumb">
                <div class="tt-collection-meta">
                    <i class="fas fa-male tt-collection-icon"></i>
                    <div class="tt-collection-name">Men</div>
                    <div class="tt-collection-tag">Heritage Suits</div>
                </div>
                <div class="tt-collection-arrow"><i class="fas fa-arrow-right"></i></div>
            </a>

            <!-- Card 3: Child / Kids -->
            <a href="<?= base_url('client/category.php?slug=child') ?>" class="tt-collection-card">
                <img src="<?= asset('assets/images/women_col.jpg') ?>" alt="Kids Collection" class="tt-collection-thumb">
                <div class="tt-collection-meta">
                    <i class="fas fa-child tt-collection-icon"></i>
                    <div class="tt-collection-name">Kids</div>
                    <div class="tt-collection-tag">Junior Royale</div>
                </div>
                <div class="tt-collection-arrow"><i class="fas fa-arrow-right"></i></div>
            </a>

            <!-- Card 4: All Collections -->
            <a href="<?= base_url('client/products.php') ?>" class="tt-collection-card">
                <img src="<?= asset('assets/images/shirt.jpg') ?>" alt="All Collections" class="tt-collection-thumb">
                <div class="tt-collection-meta">
                    <i class="fas fa-th-large tt-collection-icon"></i>
                    <div class="tt-collection-name">Collections</div>
                    <div class="tt-collection-tag">View All (<?= count($dbProducts) ?>)</div>
                </div>
                <div class="tt-collection-arrow"><i class="fas fa-arrow-right"></i></div>
            </a>
        </div>
    </section>

    <!-- =======================================================================
         3. NEW ARRIVALS (LIVE MONGODB ATLAS CATALOG CARDS)
         ======================================================================= -->
    <section class="container" style="padding-top: 1rem;">
        <div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 2rem;">
            <div>
                <div style="display: flex; align-items: center; gap: 0.5rem; color: #ECC880; font-size: 0.85rem; font-weight: 600; text-transform: uppercase; letter-spacing: 0.1em; margin-bottom: 0.35rem;">
                    <i class="fas fa-feather-alt"></i> New Arrivals
                </div>
                <h2 style="font-family: var(--tt-font-heading); font-size: clamp(1.8rem, 3.5vw, 2.4rem); color: #FAF5EE; margin: 0; font-weight: 500;">
                    Fresh styles for your next celebration
                </h2>
            </div>
            <a href="<?= base_url('client/products.php?sort=newest') ?>" class="tt-btn tt-btn-outline-gold" style="padding: 0.5rem 1.25rem; font-size: 0.85rem;">
                View All <i class="fas fa-arrow-right" style="margin-left: 4px;"></i>
            </a>
        </div>

        <div class="tt-products-grid">
            <?php foreach ($dbProducts as $idx => $p): 
                $price = (float)($p['price'] ?? 0);
                $mrp = (float)($p['sale_price'] ?? ($price * 1.4));
                if ($mrp <= $price) $mrp = $price * 1.4;
                $img = !empty($p['image_url']) ? asset($p['image_url']) : asset('assets/images/logo.jpg');
                $slug = $p['slug'] ?? '';
                $name = $p['name'] ?? 'Haute Couture Style';
            ?>
                <div class="tt-prod-card">
                    <div class="tt-prod-media">
                        <span class="tt-prod-badge">New</span>
                        <button type="button" class="tt-prod-wishlist-btn" onclick="this.classList.toggle('active')" aria-label="Add to Wishlist">
                            <i class="far fa-heart"></i>
                        </button>
                        <a href="<?= base_url('client/product-details.php?slug=' . urlencode($slug)) ?>">
                            <img src="<?= $img ?>" alt="<?= e($name) ?>" class="tt-prod-img" loading="lazy">
                        </a>
                    </div>
                    <div class="tt-prod-body">
                        <div>
                            <h3 class="tt-prod-title">
                                <a href="<?= base_url('client/product-details.php?slug=' . urlencode($slug)) ?>"><?= e($name) ?></a>
                            </h3>
                            <div class="tt-prod-price-row">
                                <span class="tt-prod-price">₹<?= number_format($price > 0 ? $price : 950) ?></span>
                                <span class="tt-prod-mrp">₹<?= number_format($mrp) ?></span>
                            </div>
                        </div>
                        <button type="button" class="tt-prod-add-btn" onclick="window.TT_CART ? window.TT_CART.addItem({id:'<?= $p['id'] ?? '' ?>', name:'<?= addslashes($name) ?>', price:<?= $price ?>, image:'<?= $img ?>'}) : alert('✨ Added to Bag: <?= addslashes($name) ?>')">
                            <i class="fas fa-shopping-bag"></i> Add to Bag
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </section>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
