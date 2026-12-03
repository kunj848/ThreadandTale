<?php
$pageTitle = "Shipping, Delivery & Returns — Thread & Tale";
$activeNav = 'care';
require_once __DIR__ . '/includes/header.php';
?>

<main class="container" style="padding-top: 48px; padding-bottom: 80px; max-width: 900px;">
    <div class="tt-section-head" style="text-align: left; margin-bottom: 32px;">
        <span class="tt-eyebrow">Customer Care</span>
        <h1 class="tt-heading-serif">Shipping &amp; Returns</h1>
        <p class="tt-subheading" style="margin: 0;">Everything you need to know about our concierge packaging, transit times and exchange policy.</p>
    </div>

    <div style="background: var(--tt-bg-card); padding: 36px; border-radius: var(--radius-lg); border: 1px solid var(--tt-border); box-shadow: var(--shadow-subtle);">
        <h3 style="font-family: var(--font-heading); color: var(--tt-espresso); margin-bottom: 12px;">1. Complimentary Express Delivery</h3>
        <p style="color: var(--tt-muted); line-height: 1.8; margin-bottom: 24px;">
            All bespoke orders above ₹999 qualify for complimentary express shipping across all major Indian cities. Orders are processed within 24 to 48 hours from our Surat and Mumbai ateliers. Standard transit times range between 3 to 5 business days with live SMS tracking.
        </p>

        <h3 style="font-family: var(--font-heading); color: var(--tt-espresso); margin-bottom: 12px;">2. Bespoke Packaging</h3>
        <p style="color: var(--tt-muted); line-height: 1.8; margin-bottom: 24px;">
            Every couture garment is steam-pressed and packaged in breathable luxury garment covers, secured inside an embossed signature Thread &amp; Tale keepsake box with certificate of handloom authenticity.
        </p>

        <h3 style="font-family: var(--font-heading); color: var(--tt-espresso); margin-bottom: 12px;">3. 7-Day Hassle-Free Returns &amp; Exchanges</h3>
        <p style="color: var(--tt-muted); line-height: 1.8; margin-bottom: 24px;">
            If the fit or drape does not match your expectations, we offer complimentary reverse doorstep pickup within 7 days of delivery. Items must be unworn with original tags attached. Once inspected, full refunds or size adjustments are dispatched within 48 hours.
        </p>

        <div style="margin-top: 32px; padding-top: 24px; border-top: 1px solid var(--tt-border); display: flex; gap: 16px;">
            <a href="<?= base_url('client/contact.php') ?>" class="tt-btn-gold">Contact Concierge</a>
            <a href="<?= base_url('client/track-order.php') ?>" class="tt-btn-outline">Track Your Order</a>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

