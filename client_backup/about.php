<?php
$pageTitle = "About Our Story — Thread & Tale";
$activeNav = 'about';
require_once __DIR__ . '/includes/header.php';
?>

<main class="container" style="padding-top: 3rem; padding-bottom: 5rem;">
    <!-- Story Hero -->
    <div style="text-align: center; max-width: 800px; margin: 0 auto 4rem;">
        <div style="font-size: 0.8rem; letter-spacing: 0.2em; color: var(--gold-dark); text-transform: uppercase; margin-bottom: 0.75rem;">
            Our Heritage & Philosophy
        </div>
        <h1 class="font-heading" style="font-size: 3rem; line-height: 1.2; margin-bottom: 1.5rem;">
            Every Thread Has A Story.<br>Every Tale Belongs To You.
        </h1>
        <p style="font-size: 1.1rem; color: #5C5248; line-height: 1.8;">
            Founded with a passion for heirloom textiles and modern sartorial craftsmanship, Thread & Tale connects master Indian artisans with contemporary design lovers worldwide.
        </p>
    </div>

    <!-- Story Visual & Values Grid -->
    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 4rem; align-items: center; margin-bottom: 5rem;">
        <div style="border-radius: 20px; overflow: hidden; border: 1px solid var(--cream-border); box-shadow: var(--shadow-soft);">
            <img src="<?= asset('assets/images/hero_banner.jpg') ?>" alt="Artisan Craftsmanship" style="width: 100%; height: 480px; object-fit: cover;">
        </div>

        <div>
            <h2 class="font-heading" style="font-size: 2rem; margin-bottom: 1.25rem;">Crafted Without Compromise</h2>
            <p style="color: #5C5248; line-height: 1.8; margin-bottom: 1.5rem;">
                From the bustling looms of Chanderi and Varanasi to bespoke tailoring ateliers, every piece in our collection is handpicked and inspected by seasoned master tailors.
            </p>
            <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                <div style="display: flex; gap: 1rem; align-items: flex-start;">
                    <div style="width: 36px; height: 36px; border-radius: 50%; background: #FAF0DF; color: var(--gold-dark); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <i class="fas fa-feather-alt"></i>
                    </div>
                    <div>
                        <h4 style="font-size: 1.05rem; margin-bottom: 0.2rem;">Authentic Handloom & Silks</h4>
                        <p style="font-size: 0.875rem; color: #786C60;">Natural silk, Egyptian cotton, and pure georgette fabrics woven by generational artisan families.</p>
                    </div>
                </div>

                <div style="display: flex; gap: 1rem; align-items: flex-start;">
                    <div style="width: 36px; height: 36px; border-radius: 50%; background: #FAF0DF; color: var(--gold-dark); display: flex; align-items: center; justify-content: center; flex-shrink: 0;">
                        <i class="fas fa-gem"></i>
                    </div>
                    <div>
                        <h4 style="font-size: 1.05rem; margin-bottom: 0.2rem;">Zari & Zardozi Embroidery</h4>
                        <p style="font-size: 0.875rem; color: #786C60;">Intricate gold and antique bronze needlework that captures the grandeur of royal Indian dynasties.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
