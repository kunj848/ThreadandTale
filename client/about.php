<?php
$pageTitle = "Artisan Story & Heritage — Thread & Tale";
$activeNav = 'about';
require_once __DIR__ . '/includes/header.php';
?>

<main class="container" style="padding-top: 3.5rem; padding-bottom: 6rem;">
    <!-- Editorial Brand Banner -->
    <div style="text-align: center; max-width: 800px; margin: 0 auto 4.5rem;">
        <span class="story-badge">Heritage & Atelier</span>
        <h1 class="font-heading" style="font-size: clamp(2.5rem, 5vw, 4rem); line-height: 1.15; margin-bottom: 1.25rem;">
            Fashion Stories For Every You
        </h1>
        <p style="font-size: 1.15rem; color: var(--text-secondary); line-height: 1.8;">
            Thread & Tale was founded on a singular conviction: luxury is not mere ornamentation—it is the living dialogue between heritage craft and contemporary elegance.
        </p>
    </div>

    <!-- Editorial Story Showcase -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 4.5rem; align-items: center; margin-bottom: 6rem;">
        <div style="position: relative; border-radius: 28px; overflow: hidden; border: 1px solid var(--card-border); box-shadow: var(--card-shadow-hover);">
            <img src="<?= asset('assets/images/wardrobe_banner.jpg') ?>" alt="Artisanal Handloom Loom" style="width: 100%; height: 500px; object-fit: cover;">
        </div>

        <div>
            <span class="story-badge">Generational Weaving</span>
            <h2 class="font-heading" style="font-size: 2.2rem; margin-bottom: 1.25rem;">
                Crafted by Generational Artisans
            </h2>
            <p style="color: var(--text-secondary); line-height: 1.8; margin-bottom: 1.5rem;">
                Across royal craft corridors in Varanasi, Jaipur, and Bengal, master artisans spend weeks spinning pure zari and mulberry silk into fabrics that flow like liquid poetry. 
            </p>
            <p style="color: var(--text-secondary); line-height: 1.8; margin-bottom: 2rem;">
                We reject mass production. Each Thread & Tale garment is limited, traceable, and hand-finished with meticulous perfection.
            </p>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; border-top: 1px solid var(--card-border); padding-top: 1.5rem;">
                <div>
                    <h3 style="font-size: 2rem; color: var(--champagne-gold); font-family: var(--font-heading); margin-bottom: 0.25rem;">100%</h3>
                    <p style="font-size: 0.85rem; color: var(--text-secondary);">Pure Natural Organic Silk & Handloom Yarns</p>
                </div>
                <div>
                    <h3 style="font-size: 2rem; color: var(--champagne-gold); font-family: var(--font-heading); margin-bottom: 0.25rem;">500+</h3>
                    <p style="font-size: 0.85rem; color: var(--text-secondary);">Generational Weaver Families Empowered</p>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
