<?php
$pageTitle = "Track Your Order — Thread & Tale";
$activeNav = 'care';
require_once __DIR__ . '/includes/header.php';
?>

<main class="container" style="padding-top: 48px; padding-bottom: 80px; max-width: 800px;">
    <div class="tt-section-head" style="text-align: center; margin-bottom: 36px;">
        <span class="tt-eyebrow">Real-Time Transit</span>
        <h1 class="tt-heading-serif">Track Your Order</h1>
        <p class="tt-subheading">Enter your Order ID or registered mobile number to see live fulfillment updates.</p>
    </div>

    <div style="background: var(--tt-bg-card); padding: 40px; border-radius: var(--radius-lg); border: 1px solid var(--tt-border); box-shadow: var(--shadow-subtle);">
        <form onsubmit="event.preventDefault(); document.getElementById('trackingResult').style.display = 'block';" style="display: flex; flex-direction: column; gap: 20px;">
            <div>
                <label style="display: block; font-size: var(--text-xs); font-weight: 600; text-transform: uppercase; color: var(--tt-espresso); margin-bottom: 8px;">Order Number (e.g. #TT-2026-001)</label>
                <input type="text" required placeholder="Enter Order Number" style="width: 100%; padding: 14px 18px; border: 1.5px solid var(--tt-border); border-radius: var(--radius-md); outline: none;">
            </div>

            <div>
                <label style="display: block; font-size: var(--text-xs); font-weight: 600; text-transform: uppercase; color: var(--tt-espresso); margin-bottom: 8px;">Registered Email or Phone</label>
                <input type="text" required placeholder="Enter email address or mobile" style="width: 100%; padding: 14px 18px; border: 1.5px solid var(--tt-border); border-radius: var(--radius-md); outline: none;">
            </div>

            <button type="submit" class="tt-btn-gold" style="width: 100%; justify-content: center; padding: 16px; margin-top: 8px;">
                <i class="fas fa-search"></i> Check Live Tracking
            </button>
        </form>

        <div id="trackingResult" style="display: none; margin-top: 32px; padding: 24px; border-radius: var(--radius-md); background: var(--tt-bg-secondary); border: 1px solid var(--tt-border);">
            <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 16px;">
                <div>
                    <div style="font-weight: 700; color: var(--tt-espresso);">Order Status: Handcrafted &amp; Dispatched</div>
                    <div style="font-size: var(--text-xs); color: var(--tt-muted);">Courier: BlueDart Luxury Express (AWB: #BD8892189)</div>
                </div>
                <span class="tt-badge tt-badge-trending" style="padding: 6px 12px;">In Transit</span>
            </div>
            <p style="font-size: var(--text-sm); color: var(--tt-espresso); line-height: 1.6;">
                Your garment has been inspected at the Surat Atelier, steam-packaged and handed over to our premium courier partner. Expected delivery in 48 hours.
            </p>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

