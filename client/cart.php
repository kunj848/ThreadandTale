<?php
$pageTitle = "Shopping Bag — Thread & Tale Haute Couture";
$activeNav = 'cart';
require_once __DIR__ . '/includes/header.php';
?>

<main class="container" style="padding-top: 3.5rem; padding-bottom: 6rem;">
    <!-- Active Cart View (Rendered dynamically from localStorage) -->
    <div id="cartContentView" style="display: grid; grid-template-columns: 1.8fr 1fr; gap: 3.5rem; align-items: start;">
        <!-- Left: Bag Items (Liquid Glass Panel) -->
        <div style="background: var(--glass-bg, #FFFFFF); backdrop-filter: var(--glass-blur, none); border-radius: 24px; border: 1px solid var(--glass-border, #E8DFD1); padding: 2rem; box-shadow: var(--glass-shadow, 0 10px 30px rgba(0,0,0,0.04));">
            <div style="overflow-x: auto;">
                <table style="width: 100%; border-collapse: collapse; min-width: 520px;">
                    <thead>
                        <tr style="border-bottom: 1px solid var(--card-border, #ECE4D8); text-align: left; color: var(--text-muted, #8C7866); font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.05em;">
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
                <a href="<?= base_url('client/products.php') ?>" style="color: var(--champagne-gold, #B68620); font-weight: 600; font-size: 0.925rem; display: inline-flex; align-items: center; gap: 0.5rem; text-decoration: none;">
                    &larr; Continue Exploring Collections
                </a>
                <button type="button" onclick="clearFullCart()" style="background: transparent; border: none; color: var(--text-muted, #8C7866); font-size: 0.85rem; cursor: pointer; text-decoration: underline;">
                    Clear Shopping Bag
                </button>
            </div>
        </div>

        <!-- Right: Order Summary (Glass Card) -->
        <div style="background: var(--glass-bg, #FFFFFF); backdrop-filter: var(--glass-blur, none); border-radius: 24px; border: 1px solid var(--glass-border, #E8DFD1); padding: 2.5rem; box-shadow: var(--glass-shadow, 0 10px 30px rgba(0,0,0,0.04));">
            <h3 class="font-heading" style="font-size: 1.5rem; margin-bottom: 1.75rem; padding-bottom: 1rem; border-bottom: 1px solid var(--card-border, #ECE4D8);">
                Order Summary
            </h3>

            <div style="display: flex; justify-content: space-between; margin-bottom: 1rem; color: var(--text-secondary, #5C4B3C); font-size: 0.95rem;">
                <span>Subtotal</span>
                <span id="cartSubtotal" style="font-weight: 600; color: var(--text-primary, #1A120B);">&#8377;0.00</span>
            </div>

            <div style="display: flex; justify-content: space-between; margin-bottom: 1.5rem; color: var(--text-secondary, #5C4B3C); font-size: 0.95rem;">
                <span>White-Glove Shipping</span>
                <span id="cartShipping" style="font-weight: 600; color: #10B981;">
                    Complimentary
                </span>
            </div>

            <div style="display: flex; justify-content: space-between; padding-top: 1.5rem; border-top: 1px solid var(--card-border, #ECE4D8); margin-bottom: 2rem;">
                <span style="font-size: 1.2rem; font-weight: 700;">Total</span>
                <span id="cartTotal" style="font-size: 1.45rem; font-weight: 700; color: var(--champagne-gold, #B68620);">&#8377;0.00</span>
            </div>

            <button type="button" id="btnProceedCheckout" onclick="proceedToCheckoutFromBag()" class="btn btn-gold" style="width: 100%; padding: 1rem; font-size: 1rem; margin-bottom: 1rem; display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; border-radius: 50px; cursor: pointer; border: none; background: linear-gradient(135deg, #B68620 0%, #C59B27 100%); color: #fff; font-weight: 700;">
                Proceed to Checkout <i class="fas fa-lock"></i>
            </button>

            <div style="text-align: center; font-size: 0.78rem; color: var(--text-muted, #8C7866);">
                <i class="fas fa-shield-alt" style="color:var(--champagne-gold, #B68620);"></i> 256-Bit SSL Encrypted &amp; Guaranteed Authenticity
            </div>
        </div>
    </div>
</main>

<script>
// Fallback CartStore definition if main.js hasn't loaded it yet
if (!window.CartStore) {
    window.CartStore = {
        STORAGE_KEY: 'tt_shopping_cart',
        getItems: function() {
            try {
                const data = localStorage.getItem(this.STORAGE_KEY);
                return data ? JSON.parse(data) : [];
            } catch (e) { return []; }
        },
        saveItems: function(items) {
            try { localStorage.setItem(this.STORAGE_KEY, JSON.stringify(items)); } catch(e){}
            this.updateBadges();
        },
        getCount: function() {
            return this.getItems().reduce((sum, i) => sum + (parseInt(i.quantity) || 1), 0);
        },
        updateBadges: function() {
            const count = this.getCount();
            const hb = document.getElementById('headerCartCount');
            const bb = document.getElementById('bottomCartCount');
            [hb, bb].forEach(b => {
                if (!b) return;
                b.innerText = count;
                b.style.display = count > 0 ? 'inline-flex' : 'none';
            });
        },
        addItem: function(item) {
            let items = this.getItems();
            const addQty = parseInt(item.quantity) || 1;
            const targetSize = String(item.size || 'M').trim().toUpperCase();
            const targetColor = String(item.color || 'Standard').trim().toLowerCase();

            // Match by Product ID, Size and Color
            const existingIndex = items.findIndex(i => 
                String(i.id) === String(item.id) &&
                String(i.size || 'M').trim().toUpperCase() === targetSize &&
                String(i.color || 'Standard').trim().toLowerCase() === targetColor
            );

            if (existingIndex > -1) {
                items[existingIndex].quantity = (parseInt(items[existingIndex].quantity) || 1) + addQty;
                this.saveItems(items);
                return { success: true, updated: true, item: items[existingIndex] };
            } else {
                item.quantity = addQty;
                item.size = targetSize;
                items.push(item);
                this.saveItems(items);
                return { success: true, updated: false, item: item };
            }
        }
    };
}

function deduplicateCartItems(items) {
    if (!Array.isArray(items)) return [];
    const map = new Map();
    items.forEach(item => {
        const sizeKey = String(item.size || 'M').trim().toUpperCase();
        const colorKey = String(item.color || 'Standard').trim().toLowerCase();
        const key = String(item.id || item.name) + '_' + sizeKey + '_' + colorKey;
        const qty = parseInt(item.quantity) || 1;
        if (map.has(key)) {
            const existing = map.get(key);
            existing.quantity = (parseInt(existing.quantity) || 1) + qty;
        } else {
            map.set(key, { ...item, size: sizeKey, quantity: qty });
        }
    });
    return Array.from(map.values());
}

function renderCartPage() {
    let rawItems = window.CartStore ? window.CartStore.getItems() : [];
    let items = deduplicateCartItems(rawItems);
    if (items.length !== rawItems.length) {
        window.CartStore.saveItems(items);
    }
    
    // Synchronize count badges
    if (window.CartStore && typeof window.CartStore.updateBadges === 'function') {
        window.CartStore.updateBadges();
    }

    const contentView = document.getElementById('cartContentView');
    const tbody = document.getElementById('cartTableBody');

    // Always keep cartContentView visible!
    if (contentView) {
        contentView.style.display = 'grid';
    }

    if (!items || items.length === 0) {
        if (tbody) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="5" style="text-align: center; padding: 4rem 1rem; color: var(--text-muted, #8C7866);">
                        <div style="font-size: 1.15rem; font-weight: 600; margin-bottom: 0.5rem; color: var(--text-primary, #1A120B);">Your shopping bag has no items yet.</div>
                        <p style="margin-bottom: 1.5rem; font-size: 0.95rem;">Select bespoke garments from our collections to proceed with your order.</p>
                        <a href="${window.BASE_URL}/client/products.php" class="btn btn-gold" style="display: inline-flex; align-items: center; gap: 0.5rem; padding: 0.75rem 1.75rem; border-radius: 50px; text-decoration: none; background: linear-gradient(135deg, #B68620, #C59B27); color: #fff; font-weight: 700;">
                            Explore Collections &rarr;
                        </a>
                    </td>
                </tr>
            `;
        }
        document.getElementById('cartSubtotal').innerHTML = '&#8377;0.00';
        document.getElementById('cartShipping').innerHTML = 'Complimentary';
        document.getElementById('cartTotal').innerHTML = '&#8377;0.00';
        const proceedBtn = document.getElementById('btnProceedCheckout');
        if (proceedBtn) {
            proceedBtn.disabled = true;
            proceedBtn.style.opacity = '0.6';
            proceedBtn.style.cursor = 'not-allowed';
        }
        return;
    }

    const proceedBtn = document.getElementById('btnProceedCheckout');
    if (proceedBtn) {
        proceedBtn.disabled = false;
        proceedBtn.style.opacity = '1';
        proceedBtn.style.cursor = 'pointer';
    }

    let subtotal = 0;
    let html = '';

    items.forEach((item, index) => {
        const itemPrice = parseFloat(item.price) || 0;
        const itemQty = parseInt(item.quantity) || 1;
        const itemTotal = itemPrice * itemQty;
        subtotal += itemTotal;

        let imgSrc = item.image || item.image_url || '';
        if (!imgSrc || imgSrc === 'undefined' || imgSrc.includes('logo.jpeg')) {
            imgSrc = window.BASE_URL + '/assets/images/threadtale_hero_editorial.jpg';
        } else if (!imgSrc.startsWith('http') && !imgSrc.startsWith('/') && !imgSrc.startsWith('data:')) {
            imgSrc = window.BASE_URL + '/' + imgSrc;
        }

        const variantSize = (item.size || 'M').toUpperCase();
        const variantColor = item.color || '';

        html += `
            <tr style="border-bottom: 1px solid var(--card-border, #ECE4D8);">
                <td style="padding: 1.5rem 0; display: flex; align-items: center; gap: 1.25rem;">
                    <img src="${imgSrc}" alt="${item.name || 'Product'}" style="width: 72px; height: 72px; border-radius: 12px; object-fit: cover; border: 1px solid var(--card-border, #ECE4D8);">
                    <div>
                        <div style="font-weight: 700; color: var(--text-primary, #1A120B); font-size: 1.05rem;">${item.name || 'Piece'}</div>
                        <div style="margin-top: 0.35rem; display: flex; align-items: center; gap: 6px; flex-wrap: wrap;">
                            <span style="display: inline-flex; align-items: center; gap: 4px; background: rgba(182, 134, 32, 0.12); color: #B68620; padding: 2px 8px; border-radius: 6px; font-weight: 800; font-size: 0.85rem; letter-spacing: 0.5px;">
                                ${variantSize} &times; ${itemQty}
                            </span>
                            ${variantColor ? `<span style="font-size: 0.8rem; color: var(--text-muted, #8C7866);">&bull; ${variantColor}</span>` : ''}
                        </div>
                    </div>
                </td>
                <td style="padding: 1.5rem 0; font-weight: 600; color: var(--text-primary, #1A120B);">&#8377;${itemPrice.toLocaleString('en-IN', {minimumFractionDigits: 2})}</td>
                <td style="padding: 1.5rem 0;">
                    <div style="display: inline-flex; align-items: center; border: 1.5px solid var(--card-border, #ECE4D8); border-radius: 50px; background: var(--bg-surface, #FAF8F5); padding: 0.2rem 0.5rem; gap: 0.5rem;">
                        <button type="button" onclick="adjustItemQty(${index}, -1)" style="background: none; border: none; font-size: 1rem; cursor: pointer; color: var(--text-primary, #1A120B); width: 20px; font-weight: bold;">&minus;</button>
                        <span style="font-weight: 700; min-width: 20px; text-align: center; color: var(--text-primary, #1A120B); font-size: 0.95rem;">${itemQty}</span>
                        <button type="button" onclick="adjustItemQty(${index}, 1)" style="background: none; border: none; font-size: 1rem; cursor: pointer; color: var(--text-primary, #1A120B); width: 20px; font-weight: bold;">&plus;</button>
                    </div>
                </td>
                <td style="padding: 1.5rem 0; text-align: right; font-weight: 700; color: var(--text-primary, #1A120B); font-size: 1.1rem;">
                    &#8377;${itemTotal.toLocaleString('en-IN', {minimumFractionDigits: 2})}
                </td>
                <td style="padding: 1.5rem 0; text-align: center;">
                    <button type="button" onclick="removeCartItem(${index})" style="background: none; border: none; color: var(--text-muted, #8C7866); cursor: pointer; font-size: 1rem;" title="Remove Item">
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
    document.getElementById('cartShipping').style.color = shipping === 0 ? '#10B981' : 'var(--text-primary, #1A120B)';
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
    const items = window.CartStore ? window.CartStore.getItems() : [];
    if (!items || items.length === 0) {
        alert('Your shopping bag is empty.');
        return;
    }

    fetch(window.BASE_URL + '/client/api/auth.php?action=check_status')
        .then(r => r.json())
        .then(data => {
            if (!data.is_logged_in) {
                if (typeof openAtelierAuthModal === 'function') {
                    openAtelierAuthModal(window.BASE_URL + '/client/checkout.php');
                } else {
                    window.location.href = window.BASE_URL + '/client/login.php?redirect=' + encodeURIComponent(window.BASE_URL + '/client/checkout.php');
                }
                return;
            }
            continueToCheckoutUrl();
        })
        .catch(() => {
            continueToCheckoutUrl();
        });
}

function continueToCheckoutUrl() {
    const items = window.CartStore ? window.CartStore.getItems() : [];
    if (!items || items.length === 0) {
        alert('Your shopping bag is empty.');
        return;
    }
    const itemsParam = encodeURIComponent(JSON.stringify(items));
    const firstItem = items[0];
    const checkoutUrl = window.BASE_URL + '/client/checkout.php?product_id=' + encodeURIComponent(firstItem.id || '') + 
        '&size=' + encodeURIComponent(firstItem.size || 'M') + 
        '&color=' + encodeURIComponent(firstItem.color || 'Standard') + 
        '&qty=' + encodeURIComponent(firstItem.quantity || 1) +
        '&items_json=' + itemsParam;
    window.location.href = checkoutUrl;
}

document.addEventListener('DOMContentLoaded', () => {
    renderCartPage();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
