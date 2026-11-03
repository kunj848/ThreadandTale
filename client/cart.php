<?php
$pageTitle = "Shopping Bag — Thread & Tale Haute Couture";
$activeNav = 'cart';
require_once __DIR__ . '/includes/header.php';
?>

<main class="container" style="padding-top: 3.5rem; padding-bottom: 6rem;">
    <h1 class="font-heading" style="font-size: clamp(2.2rem, 4vw, 3.2rem); margin-bottom: 0.5rem;">Your Shopping Bag</h1>
    <p style="color: var(--text-secondary); margin-bottom: 3rem;">Review your selected couture pieces before placing your bespoke order.</p>

    <!-- Empty Bag View (Default when 0 items) -->
    <div id="cartEmptyView" style="display: none; text-align: center; padding: 5rem 2rem; background: var(--glass-bg); backdrop-filter: var(--glass-blur); border-radius: 24px; border: 1px solid var(--glass-border); box-shadow: var(--glass-shadow);">
        <div style="font-size: 4rem; color: var(--champagne-gold); margin-bottom: 1.5rem; opacity: 0.85;">
            <i class="fas fa-shopping-bag"></i>
        </div>
        <h2 class="font-heading" style="font-size: 2rem; margin-bottom: 0.8rem;">Your Shopping Bag is Empty</h2>
        <p style="color: var(--text-secondary); max-width: 480px; margin: 0 auto 2.5rem; font-size: 1rem; line-height: 1.6;">
            Explore our artisanal handcrafted attire, timeless ensembles, and bespoke couture to begin your shopping experience.
        </p>
        <a href="<?= base_url('client/products.php') ?>" class="btn btn-gold" style="padding: 1rem 2.5rem; font-size: 1rem; text-decoration: none; display: inline-flex; align-items: center; gap: 0.6rem; border-radius: 50px;">
            <i class="fas fa-compass"></i> Discover Collections
        </a>
    </div>

    <!-- Active Cart View (Rendered dynamically from localStorage) -->
    <div id="cartContentView" style="display: grid; grid-template-columns: 1.8fr 1fr; gap: 3.5rem; align-items: start;">
        <!-- Left: Bag Items (Liquid Glass Panel) -->
        <div style="background: var(--glass-bg); backdrop-filter: var(--glass-blur); border-radius: 24px; border: 1px solid var(--glass-border); padding: 2rem; box-shadow: var(--glass-shadow);">
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; min-width: 520px;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--card-border); text-align: left; color: var(--text-muted); font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.05em;">
                            <th style="padding-bottom: 1.25rem;">Atelier Piece</th>
                            <th style="padding-bottom: 1.25rem;">Price</th>
                            <th style="padding-bottom: 1.25rem;">Quantity</th>
                            <th style="padding-bottom: 1.25rem; text-align: right;">Total</th>
                            <th style="padding-bottom: 1.25rem; text-align: center; width: 50px;"></th>
                        </tr>
                    </thead>
                    <tbody id="cartTableBody">
                        <!-- Populated by JavaScript -->
                    </tbody>
                </table>
            </div>

            <div style="margin-top: 2rem; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem;">
                <a href="<?= base_url('client/products.php') ?>" style="color: var(--champagne-gold); font-weight: 600; font-size: 0.925rem; display: inline-flex; align-items: center; gap: 0.5rem; text-decoration: none;">
                    &larr; Continue Exploring Collections
                </a>
                <button type="button" onclick="clearFullCart()" style="background: transparent; border: none; color: var(--text-muted); font-size: 0.85rem; cursor: pointer; text-decoration: underline;">
                    Clear Shopping Bag
                </button>
            </div>
        </div>

        <!-- Right: Order Summary (Glass Card) -->
        <div style="background: var(--glass-bg); backdrop-filter: var(--glass-blur); border-radius: 24px; border: 1px solid var(--glass-border); padding: 2.5rem; box-shadow: var(--glass-shadow);">
            <h3 class="font-heading" style="font-size: 1.5rem; margin-bottom: 1.75rem; padding-bottom: 1rem; border-bottom: 1px solid var(--card-border);">
                Order Summary
            </h3>

            <div style="display: flex; justify-content: space-between; margin-bottom: 1rem; color: var(--text-secondary); font-size: 0.95rem;">
                <span>Subtotal</span>
                <span id="cartSubtotal" style="font-weight: 600; color: var(--text-primary);">&#8377;0.00</span>
            </div>

            <div style="display: flex; justify-content: space-between; margin-bottom: 1.5rem; color: var(--text-secondary); font-size: 0.95rem;">
                <span>White-Glove Shipping</span>
                <span id="cartShipping" style="font-weight: 600; color: #10B981;">
                    Complimentary
                </span>
            </div>

            <div style="display: flex; justify-content: space-between; padding-top: 1.5rem; border-top: 1px solid var(--card-border); margin-bottom: 2rem;">
                <span style="font-size: 1.2rem; font-weight: 700;">Total</span>
                <span id="cartTotal" style="font-size: 1.45rem; font-weight: 700; color: var(--champagne-gold);">&#8377;0.00</span>
            </div>

            <button type="button" onclick="proceedToCheckoutFromBag()" class="btn btn-gold" style="width: 100%; padding: 1rem; font-size: 1rem; margin-bottom: 1rem; display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; border-radius: 12px; cursor: pointer; border: none;">
                Proceed to Checkout <i class="fas fa-lock"></i>
            </button>

            <div style="text-align: center; font-size: 0.78rem; color: var(--text-muted);">
                <i class="fas fa-shield-alt" style="color:var(--champagne-gold);"></i> 256-Bit SSL Encrypted &amp; Guaranteed Authenticity
            </div>
        </div>
    </div>
</main>

<script>
function renderCartPage() {
    const items = window.CartStore ? window.CartStore.getItems() : [];
    const emptyView = document.getElementById('cartEmptyView');
    const contentView = document.getElementById('cartContentView');
    const tbody = document.getElementById('cartTableBody');

    if (!items || items.length === 0) {
        if (emptyView) emptyView.style.display = 'block';
        if (contentView) contentView.style.display = 'none';
        return;
    }

    if (emptyView) emptyView.style.display = 'none';
    if (contentView) contentView.style.display = 'grid';

    let subtotal = 0;
    let html = '';

    items.forEach((item, index) => {
        const itemPrice = parseFloat(item.price) || 0;
        const itemQty = parseInt(item.quantity) || 1;
        const itemTotal = itemPrice * itemQty;
        subtotal += itemTotal;

        const imgSrc = item.image ? item.image : (window.BASE_URL + '/assets/images/logo.jpeg');
        const variantText = [];
        if (item.size) variantText.push('Size: ' + item.size);
        if (item.color) variantText.push('Color: ' + item.color);

        html += `
            <tr style="border-bottom: 1px solid var(--card-border);">
                <td style="padding: 1.5rem 0; display: flex; align-items: center; gap: 1.25rem;">
                    <img src="${imgSrc}" alt="${item.name || 'Product'}" style="width: 72px; height: 72px; border-radius: 12px; object-fit: cover; border: 1px solid var(--card-border);">
                    <div>
                        <div style="font-weight: 600; color: var(--text-primary); font-size: 1.05rem;">${item.name || 'Piece'}</div>
                        <div style="font-size: 0.8rem; color: var(--champagne-gold); margin-top: 0.2rem; font-weight: 500;">
                            ${variantText.join(' &bull; ')}
                        </div>
                    </div>
                </td>
                <td style="padding: 1.5rem 0; font-weight: 600; color: var(--text-primary);">&#8377;${itemPrice.toLocaleString('en-IN', {minimumFractionDigits: 2})}</td>
                <td style="padding: 1.5rem 0;">
                    <div style="display: inline-flex; align-items: center; border: 1.5px solid var(--card-border); border-radius: 50px; background: var(--bg-surface); padding: 0.2rem 0.5rem; gap: 0.5rem;">
                        <button type="button" onclick="adjustItemQty(${index}, -1)" style="background: none; border: none; font-size: 1rem; cursor: pointer; color: var(--text-primary); width: 20px; font-weight: bold;">&minus;</button>
                        <span style="font-weight: 700; min-width: 20px; text-align: center; color: var(--text-primary); font-size: 0.95rem;">${itemQty}</span>
                        <button type="button" onclick="adjustItemQty(${index}, 1)" style="background: none; border: none; font-size: 1rem; cursor: pointer; color: var(--text-primary); width: 20px; font-weight: bold;">&plus;</button>
                    </div>
                </td>
                <td style="padding: 1.5rem 0; text-align: right; font-weight: 700; color: var(--text-primary); font-size: 1.1rem;">
                    &#8377;${itemTotal.toLocaleString('en-IN', {minimumFractionDigits: 2})}
                </td>
                <td style="padding: 1.5rem 0; text-align: center;">
                    <button type="button" onclick="removeCartItem(${index})" style="background: none; border: none; color: var(--text-muted); cursor: pointer; font-size: 1rem;" title="Remove Item">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </td>
            </tr>
        `;
    });

    tbody.innerHTML = html;

    const shipping = (subtotal >= 999 || subtotal === 0) ? 0.00 : 99.00;
    const total = subtotal + shipping;

    document.getElementById('cartSubtotal').innerHTML = '&#8377;' + subtotal.toLocaleString('en-IN', {minimumFractionDigits: 2});
    document.getElementById('cartShipping').innerHTML = shipping === 0 ? 'Complimentary' : '&#8377;' + shipping.toFixed(2);
    document.getElementById('cartShipping').style.color = shipping === 0 ? '#10B981' : 'var(--text-primary)';
    document.getElementById('cartTotal').innerHTML = '&#8377;' + total.toLocaleString('en-IN', {minimumFractionDigits: 2});
}

function adjustItemQty(index, change) {
    let items = window.CartStore.getItems();
    if (!items[index]) return;
    items[index].quantity = (parseInt(items[index].quantity) || 1) + change;
    if (items[index].quantity <= 0) {
        items.splice(index, 1);
    }
    window.CartStore.saveItems(items);
    renderCartPage();
}

function removeCartItem(index) {
    let items = window.CartStore.getItems();
    items.splice(index, 1);
    window.CartStore.saveItems(items);
    renderCartPage();
}

function clearFullCart() {
    if (confirm('Are you sure you want to clear your shopping bag?')) {
        window.CartStore.saveItems([]);
        renderCartPage();
    }
}

function proceedToCheckoutFromBag() {
    const items = window.CartStore.getItems();
    if (!items || items.length === 0) return;
    const firstItem = items[0];
    const checkoutUrl = window.BASE_URL + '/client/checkout.php?product_id=' + encodeURIComponent(firstItem.id) + 
        '&size=' + encodeURIComponent(firstItem.size || 'M') + 
        '&color=' + encodeURIComponent(firstItem.color || 'Standard') + 
        '&qty=' + encodeURIComponent(firstItem.quantity || 1);
    window.location.href = checkoutUrl;
}

document.addEventListener('DOMContentLoaded', () => {
    renderCartPage();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
