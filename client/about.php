<?php
$pageTitle = "Artisan Story & Heritage — The Royal Atelier Bhavnagar | Thread & Tale";
$activeNav = 'about';
require_once __DIR__ . '/includes/header.php';
?>

<style>
/* ==============================================================================
   ABOUT PAGE LUXURY EDITORIAL SYSTEM — THREAD & TALE ATELIER (BHAVNAGAR)
   ============================================================================== */
.about-hero-section {
    position: relative;
    padding: 5rem 1.5rem 4rem;
    text-align: center;
    background: radial-gradient(circle at 50% 25%, rgba(212, 175, 55, 0.12) 0%, rgba(20, 14, 10, 0.98) 75%);
    border-bottom: 1px solid rgba(212, 175, 55, 0.25);
    overflow: hidden;
}

[data-theme="light"] .about-hero-section {
    background: radial-gradient(circle at 50% 25%, rgba(212, 175, 55, 0.2) 0%, #FAF5EE 80%) !important;
    border-bottom: 1px solid rgba(212, 175, 55, 0.3) !important;
}

.about-hero-halo {
    position: absolute;
    top: 20%;
    left: 50%;
    transform: translate(-50%, -50%);
    width: 650px;
    height: 350px;
    background: radial-gradient(ellipse, rgba(212, 175, 55, 0.18) 0%, transparent 70%);
    filter: blur(60px);
    pointer-events: none;
}

.about-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 6px 20px;
    border-radius: 50px;
    background: rgba(212, 175, 55, 0.14);
    border: 1px solid rgba(212, 175, 55, 0.4);
    color: #ECC880;
    font-size: 0.8rem;
    font-weight: 700;
    letter-spacing: 0.22em;
    text-transform: uppercase;
    margin-bottom: 1.5rem;
}

.about-main-title {
    font-family: var(--tt-font-heading, 'Playfair Display', serif);
    font-size: clamp(2.4rem, 5.2vw, 4.2rem);
    color: #FAF5EE;
    line-height: 1.15;
    margin-bottom: 1.5rem;
    letter-spacing: 0.02em;
}

[data-theme="light"] .about-main-title {
    color: #1A120B !important;
}

.about-main-lead {
    font-size: clamp(1.05rem, 1.8vw, 1.3rem);
    color: #D4C7B8;
    max-width: 820px;
    margin: 0 auto;
    line-height: 1.8;
    font-weight: 400;
}

[data-theme="light"] .about-main-lead {
    color: #5C4A3A !important;
}

/* Glass Feature Card */
.about-glass-card {
    background: rgba(26, 17, 12, 0.75);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border: 1px solid rgba(212, 175, 55, 0.3);
    border-radius: 26px;
    padding: 3rem;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.5), 0 0 30px rgba(212, 175, 55, 0.08);
    transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1);
}

.about-glass-card:hover {
    border-color: rgba(212, 175, 55, 0.55);
    box-shadow: 0 25px 60px rgba(0, 0, 0, 0.65), 0 0 40px rgba(212, 175, 55, 0.15);
}

[data-theme="light"] .about-glass-card {
    background: rgba(255, 252, 247, 0.9) !important;
    border: 1px solid rgba(197, 160, 89, 0.35) !important;
    box-shadow: 0 15px 40px rgba(30, 20, 10, 0.08) !important;
}

[data-theme="light"] .about-glass-card h2,
[data-theme="light"] .about-glass-card h3 {
    color: #1A120B !important;
}

[data-theme="light"] .about-glass-card p {
    color: #5C4A3A !important;
}

/* Location Showcase Card */
.location-showcase-box {
    background: linear-gradient(135deg, rgba(35, 22, 14, 0.9) 0%, rgba(18, 12, 8, 0.95) 100%);
    border: 2px solid #D4AF37;
    border-radius: 28px;
    overflow: hidden;
    box-shadow: 0 25px 70px rgba(0, 0, 0, 0.6), 0 0 45px rgba(212, 175, 55, 0.2);
    position: relative;
}

[data-theme="light"] .location-showcase-box {
    background: #FFFFFF !important;
    border-color: #D4AF37 !important;
    box-shadow: 0 20px 50px rgba(30, 20, 10, 0.1) !important;
}

.bhavnagar-badge {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 7px 18px;
    border-radius: 50px;
    background: linear-gradient(135deg, #F5D77F 0%, #D4AF37 100%);
    color: #120C08;
    font-weight: 800;
    font-size: 0.85rem;
    letter-spacing: 0.05em;
    text-transform: uppercase;
    box-shadow: 0 4px 15px rgba(212, 175, 55, 0.35);
}

/* Value Pillar Metric Box */
.stat-metric-tile {
    text-align: center;
    padding: 2rem 1.5rem;
    border-radius: 20px;
    background: rgba(255, 255, 255, 0.03);
    border: 1px solid rgba(212, 175, 55, 0.22);
    transition: transform 0.3s ease, border-color 0.3s ease;
}

.stat-metric-tile:hover {
    transform: translateY(-5px);
    border-color: rgba(212, 175, 55, 0.5);
    background: rgba(212, 175, 55, 0.06);
}

[data-theme="light"] .stat-metric-tile {
    background: #FAF5EE !important;
    border-color: rgba(197, 160, 89, 0.3) !important;
}

[data-theme="light"] .stat-metric-tile .tile-title {
    color: #1A120B !important;
}

[data-theme="light"] .stat-metric-tile .tile-desc {
    color: #5C4A3A !important;
}

/* Light Theme Location Box Enhancements */
[data-theme="light"] .location-showcase-box {
    background: #FFFFFF !important;
    border: 2px solid #D4AF37 !important;
    box-shadow: 0 20px 50px rgba(30, 20, 10, 0.08) !important;
}

[data-theme="light"] .location-showcase-box h2 {
    color: #1A120B !important;
}

[data-theme="light"] .location-showcase-box p {
    color: #4A3B2C !important;
}

[data-theme="light"] .bhavnagar-address-card {
    background: #FAF6EF !important;
    border-left: 3px solid #B68620 !important;
    border: 1px solid rgba(197, 160, 89, 0.35) !important;
    border-left-width: 4px !important;
}

[data-theme="light"] .bhavnagar-address-heading {
    color: #1A120B !important;
}

[data-theme="light"] .bhavnagar-address-text {
    color: #8C6014 !important;
    font-weight: 700 !important;
}

[data-theme="light"] .bhavnagar-address-sub {
    color: #5C4A3A !important;
}

[data-theme="light"] .bhavnagar-feature-card {
    background: #FAF7F2 !important;
    border: 1.5px solid rgba(197, 160, 89, 0.35) !important;
    box-shadow: 0 4px 15px rgba(35, 24, 15, 0.05) !important;
}

[data-theme="light"] .bhavnagar-feature-icon {
    background: rgba(182, 134, 32, 0.15) !important;
    color: #8C6014 !important;
}

[data-theme="light"] .bhavnagar-feature-title {
    color: #1A120B !important;
    font-weight: 800 !important;
}

[data-theme="light"] .bhavnagar-feature-desc {
    color: #5C4A3A !important;
    font-weight: 500 !important;
}

[data-theme="light"] .bhavnagar-directions-btn {
    background: #FAF5EE !important;
    border-color: #B68620 !important;
    color: #8C6014 !important;
}
</style>

<div class="about-page-shell" style="min-height: 100vh;">

    <!-- 1. EDITORIAL HERO BANNER -->
    <section class="about-hero-section">
        <div class="about-hero-halo"></div>
        <div class="container" style="position: relative; z-index: 2;">
            <div class="about-pill">
                <span>✦</span> HERITAGE &amp; THE ATELIER <span>✦</span>
            </div>
            <h1 class="about-main-title">
                Fashion Stories For Every You
            </h1>
            <p class="about-main-lead">
                Founded upon an uncompromising dedication to artisanal grandeur, <strong>Thread &amp; Tale Haute Couture</strong> unites timeless Indian heritage weaves with bespoke contemporary tailoring—crafted exclusively at our royal sanctum in Bhavnagar.
            </p>
        </div>
    </section>

    <div class="container" style="padding-top: 4.5rem; padding-bottom: 6rem;">
        
        <!-- 2. CRAFT & HERITAGE TWO-COLUMN SECTION -->
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(360px, 1fr)); gap: 4rem; align-items: center; margin-bottom: 6rem;">
            <!-- Left: Grand Imagery -->
            <div style="position: relative; border-radius: 28px; overflow: hidden; border: 1.5px solid rgba(212, 175, 55, 0.35); box-shadow: 0 25px 60px rgba(0, 0, 0, 0.5);">
                <img src="<?= asset('assets/images/couture_salon_hd.jpg') ?>" alt="Thread &amp; Tale Haute Couture Salon" style="width: 100%; height: 520px; object-fit: cover; display: block; transition: transform 0.6s ease;" onmouseover="this.style.transform='scale(1.04)'" onmouseout="this.style.transform='scale(1)'">
                <div style="position: absolute; bottom: 0; inset-inline: 0; background: linear-gradient(to top, rgba(14, 10, 7, 0.95) 0%, transparent 100%); padding: 2rem; color: #FAF5EE;">
                    <div style="font-size: 0.75rem; letter-spacing: 0.18em; color: #ECC880; font-weight: 700; text-transform: uppercase;">Haute Couture Atelier</div>
                    <div style="font-family: var(--tt-font-heading, serif); font-size: 1.35rem; font-weight: 700;">Pure Weaves &bull; Bespoke Tailoring</div>
                </div>
            </div>

            <!-- Right: The Generational Philosophy -->
            <div>
                <span class="about-pill" style="margin-bottom: 1rem;">
                    Generational Weaving
                </span>
                <h2 class="about-main-title" style="font-size: clamp(2rem, 3.5vw, 2.8rem); line-height: 1.25; margin-bottom: 1.25rem;">
                    Crafted by Generational Master Artisans
                </h2>
                <p style="color: var(--tt-text-sub, #A89B8C); font-size: 1.05rem; line-height: 1.85; margin-bottom: 1.5rem;">
                    Across ancestral handloom sanctuaries, our master weavers dedicate hundreds of artisanal hours spinning pure silver and 24k gold zari, mulberry silk, and organic cotton into opulent garments that drape with regal grace.
                </p>
                <p style="color: var(--tt-text-sub, #A89B8C); font-size: 1.05rem; line-height: 1.85; margin-bottom: 2.2rem;">
                    We firmly reject fleeting fast-fashion mass production. Every Thread &amp; Tale creation is an individually cataloged, limited piece of wearable art, hand-finished to microscopic precision.
                </p>

                <!-- Value Metrics Grid -->
                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; border-top: 1px solid rgba(212, 175, 55, 0.25); padding-top: 1.75rem;">
                    <div>
                        <div style="font-family: var(--tt-font-heading, serif); font-size: 2.3rem; font-weight: 800; color: #ECC880; line-height: 1;">100%</div>
                        <p style="font-size: 0.88rem; color: var(--tt-text-sub, #A89B8C); margin-top: 6px; line-height: 1.5;">Authentic Organic Silk, Pure Zari &amp; Handloom Yarns</p>
                    </div>
                    <div>
                        <div style="font-family: var(--tt-font-heading, serif); font-size: 2.3rem; font-weight: 800; color: #10B981; line-height: 1;">500+</div>
                        <p style="font-size: 0.88rem; color: var(--tt-text-sub, #A89B8C); margin-top: 6px; line-height: 1.5;">Generational Weaver Families &amp; Craftsmen Sustained</p>
                    </div>
                </div>
            </div>
        </div>

        <!-- 3. EXCLUSIVE LOCATION SHOWCASE — THE ROYAL ATELIER BHAVNAGAR -->
        <div class="location-showcase-box" style="margin-bottom: 6rem; padding: 3.5rem 3rem;">
            <!-- Background Motif -->
            <div style="position: absolute; right: -40px; top: -40px; font-size: 18rem; color: rgba(212, 175, 55, 0.04); pointer-events: none; font-family: serif;">
                <i class="fas fa-crown"></i>
            </div>

            <div style="position: relative; z-index: 2; display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); gap: 3.5rem; align-items: center;">
                <div>
                    <div class="bhavnagar-badge" style="margin-bottom: 1.25rem;">
                        <i class="fas fa-map-marker-alt"></i> Sovereign Flagship Atelier
                    </div>
                    
                    <h2 style="font-family: var(--tt-font-heading, 'Playfair Display', serif); font-size: clamp(2rem, 3.8vw, 3rem); color: #FAF5EE; line-height: 1.2; margin-bottom: 1.25rem;">
                        The Royal Atelier, Bhavnagar
                    </h2>

                    <p style="color: #D4C7B8; font-size: 1.08rem; line-height: 1.85; margin-bottom: 1.5rem;">
                        Nestled in the historic princely cultural capital of <strong>Bhavnagar, Gujarat</strong>, Thread &amp; Tale operates its premier design salon and tailoring headquarters.
                    </p>

                    <div class="bhavnagar-address-card" style="background: rgba(212, 175, 55, 0.08); border-left: 3px solid #D4AF37; padding: 1.25rem 1.5rem; border-radius: 0 16px 16px 0; margin-bottom: 2rem;">
                        <div class="bhavnagar-address-heading" style="font-weight: 800; color: #FAF5EE; font-size: 1.1rem; margin-bottom: 4px;">
                            Bhavnagar Flagship Address
                        </div>
                        <div class="bhavnagar-address-text" style="color: #ECC880; font-size: 0.95rem; line-height: 1.6;">
                            <i class="fas fa-location-arrow" style="margin-right: 6px;"></i> The Royal Atelier, Bhavnagar, Gujarat, India &ndash; 364001
                        </div>
                        <div class="bhavnagar-address-sub" style="color: #A89B8C; font-size: 0.85rem; margin-top: 6px;">
                            Exclusive Private Couture Consultations &bull; Bespoke Bridal Fitting &bull; Handloom Showroom
                        </div>
                    </div>

                    <div style="display: flex; gap: 14px; flex-wrap: wrap;">
                        <a href="<?= base_url('client/category.php?slug=women') ?>" style="padding: 12px 28px; border-radius: 50px; background: linear-gradient(135deg, #F5D77F 0%, #D4AF37 100%); color: #120C08; font-weight: 800; text-decoration: none; font-size: 0.92rem; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 6px 20px rgba(212, 175, 55, 0.35);">
                            <i class="fas fa-shopping-bag"></i> Explore Creations
                        </a>
                        <a href="https://maps.google.com/?q=Bhavnagar+Gujarat" target="_blank" rel="noopener" class="bhavnagar-directions-btn" style="padding: 11px 24px; border-radius: 50px; background: rgba(255, 255, 255, 0.06); border: 1.5px solid rgba(212, 175, 55, 0.4); color: #ECC880; font-weight: 700; text-decoration: none; font-size: 0.9rem; display: inline-flex; align-items: center; gap: 8px;">
                            <i class="fas fa-directions"></i> Get Directions
                        </a>
                    </div>
                </div>

                <!-- Right Atelier Feature Grid -->
                <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                    <div class="bhavnagar-feature-card" style="background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(212, 175, 55, 0.25); border-radius: 18px; padding: 1.5rem; display: flex; align-items: center; gap: 1.25rem;">
                        <div class="bhavnagar-feature-icon" style="width: 54px; height: 54px; border-radius: 14px; background: rgba(212, 175, 55, 0.15); color: #F5D77F; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; flex-shrink: 0;">
                            <i class="fas fa-gem"></i>
                        </div>
                        <div>
                            <div class="bhavnagar-feature-title" style="font-weight: 800; color: #FAF5EE; font-size: 1.05rem;">Princely Bhavnagar Heritage</div>
                            <div class="bhavnagar-feature-desc" style="color: #A89B8C; font-size: 0.88rem; margin-top: 2px;">Preserving royal Saurashtra embroidery techniques and hand-embroidered silhouettes.</div>
                        </div>
                    </div>

                    <div class="bhavnagar-feature-card" style="background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(212, 175, 55, 0.25); border-radius: 18px; padding: 1.5rem; display: flex; align-items: center; gap: 1.25rem;">
                        <div class="bhavnagar-feature-icon" style="width: 54px; height: 54px; border-radius: 14px; background: rgba(212, 175, 55, 0.15); color: #F5D77F; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; flex-shrink: 0;">
                            <i class="fas fa-cut"></i>
                        </div>
                        <div>
                            <div class="bhavnagar-feature-title" style="font-weight: 800; color: #FAF5EE; font-size: 1.05rem;">Bespoke Pattern Cutters</div>
                            <div class="bhavnagar-feature-desc" style="color: #A89B8C; font-size: 0.88rem; margin-top: 2px;">Master tailors providing millimeter-perfect adjustments for custom wedding and evening ensembles.</div>
                        </div>
                    </div>

                    <div class="bhavnagar-feature-card" style="background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(212, 175, 55, 0.25); border-radius: 18px; padding: 1.5rem; display: flex; align-items: center; gap: 1.25rem;">
                        <div class="bhavnagar-feature-icon" style="width: 54px; height: 54px; border-radius: 14px; background: rgba(212, 175, 55, 0.15); color: #F5D77F; display: flex; align-items: center; justify-content: center; font-size: 1.5rem; flex-shrink: 0;">
                            <i class="fas fa-shipping-fast"></i>
                        </div>
                        <div>
                            <div class="bhavnagar-feature-title" style="font-weight: 800; color: #FAF5EE; font-size: 1.05rem;">Nationwide Dispatch from Bhavnagar</div>
                            <div class="bhavnagar-feature-desc" style="color: #A89B8C; font-size: 0.88rem; margin-top: 2px;">Express insured luxury packaging delivered straight from Bhavnagar across India within 1-2 days.</div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- 4. FOUR PILLARS OF THREAD & TALE EXCELLENCE -->
        <div style="text-align: center; margin-bottom: 3rem;">
            <span class="about-pill">Atelier Standards</span>
            <h2 class="about-main-title" style="font-size: clamp(2rem, 3.5vw, 2.8rem);">
                The Four Pillars of Our Craft
            </h2>
        </div>

        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(260px, 1fr)); gap: 1.5rem; margin-bottom: 5rem;">
            <div class="stat-metric-tile">
                <div style="font-size: 2.2rem; color: #ECC880; margin-bottom: 1rem;"><i class="fas fa-feather-alt"></i></div>
                <h3 class="tile-title" style="font-family: var(--tt-font-heading, serif); font-size: 1.25rem; color: #FAF5EE; margin-bottom: 0.6rem;">Pure Natural Fibers</h3>
                <p class="tile-desc" style="font-size: 0.9rem; color: #A89B8C; line-height: 1.6; margin: 0;">Sourced sustainably from certified ethical sericultures and organic cotton farms.</p>
            </div>

            <div class="stat-metric-tile">
                <div style="font-size: 2.2rem; color: #ECC880; margin-bottom: 1rem;"><i class="fas fa-drafting-compass"></i></div>
                <h3 class="tile-title" style="font-family: var(--tt-font-heading, serif); font-size: 1.25rem; color: #FAF5EE; margin-bottom: 0.6rem;">Sculpted Silhouettes</h3>
                <p class="tile-desc" style="font-size: 0.9rem; color: #A89B8C; line-height: 1.6; margin: 0;">Precision tailoring that celebrates the human form with effortless movement and comfort.</p>
            </div>

            <div class="stat-metric-tile">
                <div style="font-size: 2.2rem; color: #ECC880; margin-bottom: 1rem;"><i class="fas fa-shield-alt"></i></div>
                <h3 class="tile-title" style="font-family: var(--tt-font-heading, serif); font-size: 1.25rem; color: #FAF5EE; margin-bottom: 0.6rem;">Generational Longevity</h3>
                <p class="tile-desc" style="font-size: 0.9rem; color: #A89B8C; line-height: 1.6; margin: 0;">Heirloom-grade textiles meant to be treasured and passed down through generations.</p>
            </div>

            <div class="stat-metric-tile">
                <div style="font-size: 2.2rem; color: #ECC880; margin-bottom: 1rem;"><i class="fas fa-award"></i></div>
                <h3 class="tile-title" style="font-family: var(--tt-font-heading, serif); font-size: 1.25rem; color: #FAF5EE; margin-bottom: 0.6rem;">Bespoke Concierge</h3>
                <p class="tile-desc" style="font-size: 0.9rem; color: #A89B8C; line-height: 1.6; margin: 0;">Personal styling consultations directly available at our Bhavnagar flagship salon.</p>
            </div>
        </div>

    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
