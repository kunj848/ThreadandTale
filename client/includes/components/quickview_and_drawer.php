<?php
/**
 * Thread & Tale - Quick View Modal & Cart Drawer Component
 */
?>

<!-- ==============================================================================
     1. QUICK VIEW MODAL
     ============================================================================== -->
<div class="tt-modal-backdrop" id="ttQuickViewModal" onclick="if(event.target === this) closeQuickView();" role="dialog" aria-modal="true" aria-labelledby="qvModalTitle" style="display: none; position: fixed; inset: 0; background: rgba(45,33,28,0.65); backdrop-filter: blur(8px); z-index: var(--z-modal); align-items: center; justify-content: center; padding: 20px;">
    <div class="tt-modal-box" style="background: var(--tt-white); width: 100%; max-width: 820px; border-radius: var(--radius-lg); overflow: hidden; border: 1px solid var(--tt-border); box-shadow: var(--shadow-dropdown); display: grid; grid-template-columns: 1fr 1fr; position: relative;">
        <button type="button" onclick="closeQuickView()" aria-label="Close modal" style="position: absolute; top: 16px; right: 16px; width: 34px; height: 34px; border-radius: 50%; background: var(--tt-bg); color: var(--tt-espresso); display: flex; align-items: center; justify-content: center; font-size: 16px; z-index: 10;">
            &times;
        </button>

        <div style="aspect-ratio: 3/4; background: var(--tt-bg-secondary); overflow: hidden;">
            <img id="qvModalImg" src="" alt="Product" style="width: 100%; height: 100%; object-fit: cover;">
        </div>

        <div style="padding: 32px 28px; display: flex; flex-direction: column; justify-content: space-between;">
            <div>
                <span class="tt-eyebrow" id="qvModalCategory" style="margin-bottom: 6px;">Atelier Collection</span>
                <h3 id="qvModalTitle" style="font-family: var(--font-heading); font-size: 1.5rem; color: var(--tt-espresso); margin-bottom: 8px; line-height: 1.3;">Product Name</h3>
                <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 16px;">
                    <span id="qvModalPrice" style="font-size: 1.35rem; font-weight: 700; color: var(--tt-espresso);">₹0</span>
                    <span id="qvModalSalePrice" style="font-size: 0.95rem; color: var(--tt-muted); text-decoration: line-through;"></span>
                </div>

                <div style="margin-bottom: 20px;">
                    <div style="font-size: var(--text-xs); font-weight: 600; text-transform: uppercase; color: var(--tt-muted); margin-bottom: 8px;">Select Size:</div>
                    <div style="display: flex; gap: 8px;" id="qvSizeSelectors">
                        <button type="button" class="qv-size-btn active" style="padding: 6px 14px; border: 1.5px solid var(--tt-espresso); border-radius: var(--radius-sm); font-size: 13px; font-weight: 600;">S</button>
                        <button type="button" class="qv-size-btn" style="padding: 6px 14px; border: 1.5px solid var(--tt-border); border-radius: var(--radius-sm); font-size: 13px; font-weight: 600;">M</button>
                        <button type="button" class="qv-size-btn" style="padding: 6px 14px; border: 1.5px solid var(--tt-border); border-radius: var(--radius-sm); font-size: 13px; font-weight: 600;">L</button>
                        <button type="button" class="qv-size-btn" style="padding: 6px 14px; border: 1.5px solid var(--tt-border); border-radius: var(--radius-sm); font-size: 13px; font-weight: 600;">XL</button>
                    </div>
                </div>

                <div style="font-size: var(--text-sm); color: var(--tt-muted); line-height: 1.6; margin-bottom: 20px;" id="qvModalDesc">
                    Masterfully tailored with hand-finished seams, luxurious drape, and certified textile accents.
                </div>
            </div>

            <div style="display: flex; gap: 12px;">
                <button type="button" id="qvAddToCartBtn" class="tt-btn-gold" style="flex: 1; justify-content: center;">
                    <i class="fas fa-shopping-bag"></i> Add to Bag
                </button>
                <a id="qvViewDetailsLink" href="#" class="tt-btn-outline" style="padding: 12px 18px;">
                    Full Details
                </a>
            </div>
        </div>
    </div>
</div>

<!-- ==============================================================================
     2. SLIDE-IN CART DRAWER COMPONENT
     ============================================================================== -->
<div class="tt-drawer-backdrop" id="ttCartDrawerBackdrop" onclick="closeCartDrawer()"></div>
<div class="tt-cart-drawer" id="ttCartDrawer" role="dialog" aria-modal="true" aria-label="Shopping Bag">
    <div class="tt-drawer-header">
        <div class="tt-drawer-title">
            <i class="fas fa-shopping-bag" style="color: var(--tt-gold);"></i>
            <span>Your Shopping Bag</span>
            <span id="drawerItemCountPill" style="font-size: var(--text-xs); color: var(--tt-muted); font-weight: 500;">(0 items)</span>
        </div>
        <button type="button" class="tt-drawer-close" onclick="closeCartDrawer()" aria-label="Close cart">&times;</button>
    </div>

    <!-- Free Shipping Indicator -->
    <div class="tt-free-shipping-bar">
        <div style="display: flex; justify-content: space-between; font-size: var(--text-xs); font-weight: 600;">
            <span id="shippingProgressText">Add ₹999 for Free Express Shipping</span>
            <span style="color: var(--tt-gold-dark);"><i class="fas fa-truck"></i> Free Shipping</span>
        </div>
        <div class="tt-shipping-progress-track">
            <div class="tt-shipping-progress-fill" id="shippingProgressFill" style="width: 0%;"></div>
        </div>
    </div>

    <!-- Drawer Items List -->
    <div class="tt-drawer-body" id="drawerCartItems">
        <!-- Rendered dynamically via JavaScript from localStorage/session -->
        <div style="padding: 60px 20px; text-align: center; color: var(--tt-muted);">
            <i class="fas fa-shopping-bag" style="font-size: 38px; color: var(--tt-border); margin-bottom: 12px;"></i>
            <p>Your shopping bag is currently empty.</p>
            <a href="<?= base_url('client/products.php') ?>" class="tt-btn-outline" style="margin-top: 16px; padding: 8px 20px; font-size: 13px;">
                Explore Collection
            </a>
        </div>
    </div>

    <!-- Drawer Footer -->
    <div class="tt-drawer-footer">
        <div class="tt-drawer-subtotal-row">
            <span>Subtotal</span>
            <span id="drawerSubtotalAmount" style="color: var(--tt-gold-dark);">₹0</span>
        </div>
        <p style="font-size: var(--text-xs); color: var(--tt-muted); margin-bottom: 16px;">Taxes and shipping calculated at checkout.</p>
        <div style="display: flex; flex-direction: column; gap: 8px;">
            <a href="<?= base_url('client/checkout.php') ?>" class="tt-btn-gold" style="width: 100%; justify-content: center; padding: 14px;">
                Proceed to Checkout <i class="fas fa-arrow-right"></i>
            </a>
            <a href="<?= base_url('client/cart.php') ?>" class="tt-btn-outline" style="width: 100%; justify-content: center; padding: 10px; font-size: 12px;">
                View Full Bag
            </a>
        </div>
    </div>
</div>

