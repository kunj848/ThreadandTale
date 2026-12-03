/**
 * Thread & Tale - Central Client Suite Script
 * Handles Cart Drawer, Quick View, Live Search, Announcement Rotation, Wishlist
 */

(function() {
    'use strict';

    // 1. ANNOUNCEMENT BAR ROTATION & DISMISS
    const announcementBar = document.getElementById('ttAnnouncementBar');
    const items = document.querySelectorAll('.tt-announcement-item');
    let currentIdx = 0;

    if (items.length > 1) {
        setInterval(() => {
            items[currentIdx].classList.remove('active');
            currentIdx = (currentIdx + 1) % items.length;
            items[currentIdx].classList.add('active');
        }, 5000);
    }

    window.dismissAnnouncement = function() {
        if (announcementBar) {
            announcementBar.classList.add('is-hidden');
            localStorage.setItem('tt_announcement_dismissed', 'true');
        }
    };
    if (localStorage.getItem('tt_announcement_dismissed') === 'true' && announcementBar) {
        announcementBar.classList.add('is-hidden');
    }

    // 2. HEADER SHRINK-ON-SCROLL
    const header = document.querySelector('.tt-header');
    if (header) {
        window.addEventListener('scroll', () => {
            if (window.scrollY > 40) {
                header.classList.add('scrolled');
            } else {
                header.classList.remove('scrolled');
            }
        }, { passive: true });
    }

    // 3. SEARCH OVERLAY & DEBOUNCED LIVE SEARCH
    const searchOverlay = document.getElementById('ttSearchOverlay');
    const searchInput = document.getElementById('ttLiveSearchInput');
    const searchResults = document.getElementById('ttSearchResults');
    let searchTimer = null;

    window.openSearchOverlay = function() {
        if (searchOverlay) {
            searchOverlay.classList.add('is-open');
            setTimeout(() => searchInput && searchInput.focus(), 100);
            document.body.style.overflow = 'hidden';
        }
    };

    window.closeSearchOverlay = function() {
        if (searchOverlay) {
            searchOverlay.classList.remove('is-open');
            document.body.style.overflow = '';
        }
    };

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            clearTimeout(searchTimer);
            const q = this.value.trim();
            if (q.length < 2) {
                searchResults.innerHTML = '<div style="padding: 24px; text-align: center; color: var(--tt-muted); font-size: 13px;">Type at least 2 characters to search...</div>';
                return;
            }

            searchResults.innerHTML = '<div style="padding: 24px; text-align: center; color: var(--tt-gold); font-size: 13px;"><i class="fas fa-spinner fa-spin"></i> Searching Atelier Catalog...</div>';

            searchTimer = setTimeout(async () => {
                try {
                    const res = await fetch((window.BASE_URL || '') + '/client/api/search_suggestions.php?q=' + encodeURIComponent(q));
                    const data = await res.json();
                    if (data.success && data.results && data.results.length > 0) {
                        var escHtml = function(val) {
                            return String(val || '').replace(/[&<>"']/g, function(ch) {
                                return ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' })[ch];
                            });
                        };
                        var safeLink = function(u) {
                            var s = String(u || '').trim();
                            return (/^(https?:\/\/|\/)/i.test(s) && !/^\/\//.test(s)) ? escHtml(s) : '#';
                        };
                        let html = '';
                        data.results.forEach(item => {
                            html += `
                                <a href="${safeLink(item.url)}" class="tt-search-item">
                                    <img src="${safeLink(item.image)}" alt="${escHtml(item.name)}" class="tt-search-thumb">
                                    <div class="tt-search-meta">
                                        <div class="tt-search-title">${escHtml(item.name)}</div>
                                        <div class="tt-search-price">${escHtml(item.formatted_price)}</div>
                                    </div>
                                    <i class="fas fa-arrow-right" style="color: var(--tt-muted); font-size: 12px;"></i>
                                </a>
                            `;
                        });
                        searchResults.innerHTML = html;
                    } else {
                        searchResults.innerHTML = '<div style="padding: 24px; text-align: center; color: var(--tt-muted); font-size: 13px;">No matching creations found.</div>';
                    }
                } catch (e) {
                    searchResults.innerHTML = '<div style="padding: 24px; text-align: center; color: var(--tt-muted); font-size: 13px;">Unable to fetch results.</div>';
                }
            }, 300);
        });
    }

    // 4. CART DRAWER & LOCAL STORAGE SYNC
    const cartDrawer = document.getElementById('ttCartDrawer');
    const drawerBackdrop = document.getElementById('ttCartDrawerBackdrop');

    function getLocalCart() {
        try {
            return JSON.parse(localStorage.getItem('tt_bag_cart') || '[]');
        } catch(e) {
            return [];
        }
    }

    function saveLocalCart(cart) {
        localStorage.setItem('tt_bag_cart', JSON.stringify(cart));
        updateCartUI();
    }

    window.openCartDrawer = function() {
        updateCartUI();
        if (cartDrawer && drawerBackdrop) {
            cartDrawer.classList.add('is-open');
            drawerBackdrop.classList.add('is-open');
            document.body.style.overflow = 'hidden';
        }
    };

    window.closeCartDrawer = function() {
        if (cartDrawer && drawerBackdrop) {
            cartDrawer.classList.remove('is-open');
            drawerBackdrop.classList.remove('is-open');
            document.body.style.overflow = '';
        }
    };

    window.quickAddToCart = function(id, name, price, img, size = 'M') {
        const cart = getLocalCart();
        const existing = cart.find(item => item.id == id && item.size == size);
        if (existing) {
            existing.qty += 1;
        } else {
            cart.push({ id, name, price: parseFloat(price), img, size, qty: 1 });
        }
        saveLocalCart(cart);
        openCartDrawer();
    };

    window.updateDrawerQty = function(id, size, delta) {
        let cart = getLocalCart();
        const item = cart.find(i => i.id == id && i.size == size);
        if (item) {
            item.qty += delta;
            if (item.qty <= 0) {
                cart = cart.filter(i => !(i.id == id && i.size == size));
            }
        }
        saveLocalCart(cart);
    };

    window.removeDrawerItem = function(id, size) {
        let cart = getLocalCart();
        cart = cart.filter(i => !(i.id == id && i.size == size));
        saveLocalCart(cart);
    };

    function updateCartUI() {
        const cart = getLocalCart();
        const totalCount = cart.reduce((sum, item) => sum + item.qty, 0);
        const subtotal = cart.reduce((sum, item) => sum + (item.price * item.qty), 0);

        // Update Header and Drawer Badges
        const badges = document.querySelectorAll('.tt-cart-badge, #headerCartCount, #mobileCartCount');
        badges.forEach(b => {
            b.textContent = totalCount;
            b.style.display = totalCount > 0 ? 'inline-flex' : 'none';
        });

        const countPill = document.getElementById('drawerItemCountPill');
        if (countPill) countPill.textContent = `(${totalCount} items)`;

        const subtotalEl = document.getElementById('drawerSubtotalAmount');
        if (subtotalEl) subtotalEl.textContent = '₹' + subtotal.toLocaleString('en-IN');

        // Free Shipping Progress (Threshold: ₹999)
        const progressFill = document.getElementById('shippingProgressFill');
        const progressText = document.getElementById('shippingProgressText');
        const threshold = 999;
        if (progressFill && progressText) {
            const pct = Math.min(100, Math.round((subtotal / threshold) * 100));
            progressFill.style.width = pct + '%';
            if (subtotal >= threshold) {
                progressText.innerHTML = '<span style="color: var(--tt-success);"><i class="fas fa-check-circle"></i> Congratulations! Free Express Shipping unlocked!</span>';
            } else {
                const diff = threshold - subtotal;
                progressText.textContent = `Add ₹${diff.toLocaleString('en-IN')} more for Free Express Shipping`;
            }
        }

        // Render Items in Drawer
        const itemsContainer = document.getElementById('drawerCartItems');
        if (!itemsContainer) return;

        if (cart.length === 0) {
            itemsContainer.innerHTML = `
                <div style="padding: 60px 20px; text-align: center; color: var(--tt-muted);">
                    <i class="fas fa-shopping-bag" style="font-size: 38px; color: var(--tt-border); margin-bottom: 12px;"></i>
                    <p>Your shopping bag is currently empty.</p>
                    <a href="${(window.BASE_URL || '')}/client/products.php" class="tt-btn-outline" style="margin-top: 16px; padding: 8px 20px; font-size: 13px;">
                        Explore Collection
                    </a>
                </div>
            `;
            return;
        }

        let html = '';
        cart.forEach(item => {
            html += `
                <div class="tt-drawer-item">
                    <img src="${item.img}" alt="${item.name}" class="tt-drawer-item-img">
                    <div class="tt-drawer-item-info">
                        <div>
                            <div class="tt-drawer-item-title">${item.name}</div>
                            <div style="font-size: 11px; color: var(--tt-muted); margin-top: 2px;">Size: <strong>${item.size}</strong></div>
                            <div class="tt-drawer-item-price">₹${item.price.toLocaleString('en-IN')}</div>
                        </div>
                        <div class="tt-drawer-qty-row">
                            <div class="tt-qty-stepper">
                                <button type="button" class="tt-qty-btn" onclick="updateDrawerQty('${item.id}', '${item.size}', -1)">-</button>
                                <span class="tt-qty-val">${item.qty}</span>
                                <button type="button" class="tt-qty-btn" onclick="updateDrawerQty('${item.id}', '${item.size}', 1)">+</button>
                            </div>
                            <button type="button" class="tt-drawer-item-remove" onclick="removeDrawerItem('${item.id}', '${item.size}')" title="Remove item">
                                <i class="far fa-trash-alt"></i>
                            </button>
                        </div>
                    </div>
                </div>
            `;
        });
        itemsContainer.innerHTML = html;
    }

    // 5. QUICK VIEW MODAL LOGIC
    window.openQuickView = function(productId) {
        const card = document.querySelector(`.tt-product-card[data-product-id="${productId}"]`);
        if (!card) return;

        const name = card.dataset.name;
        const price = parseFloat(card.dataset.price || 0);
        const img = card.dataset.img;
        const url = card.dataset.url;

        document.getElementById('qvModalTitle').textContent = name;
        document.getElementById('qvModalPrice').textContent = '₹' + price.toLocaleString('en-IN');
        document.getElementById('qvModalImg').src = img;
        document.getElementById('qvViewDetailsLink').href = url;

        const addBtn = document.getElementById('qvAddToCartBtn');
        addBtn.onclick = function() {
            quickAddToCart(productId, name, price, img, 'M');
            closeQuickView();
        };

        const modal = document.getElementById('ttQuickViewModal');
        if (modal) {
            modal.style.display = 'flex';
            document.body.style.overflow = 'hidden';
        }
    };

    window.closeQuickView = function() {
        const modal = document.getElementById('ttQuickViewModal');
        if (modal) {
            modal.style.display = 'none';
            document.body.style.overflow = '';
        }
    };

    // 6. GLOBAL WISHLIST TOGGLE + MONGODB ATLAS SYNC + TOAST NOTIFICATIONS
    if (typeof window.showToast !== 'function') {
        window.showToast = function(msg, type) {
            var existing = document.getElementById('ttGlobalLuxuryToast');
            if (existing) existing.remove();
            var toast = document.createElement('div');
            toast.id = 'ttGlobalLuxuryToast';
            toast.style.cssText = 'position:fixed;bottom:24px;right:24px;z-index:999999;display:flex;align-items:center;gap:12px;padding:14px 20px;border-radius:16px;background:linear-gradient(135deg,#171513 0%,#30251F 100%);color:#F8F5EF;border:1.5px solid #D6B77A;box-shadow:0 18px 45px rgba(0,0,0,0.45);font-size:0.9rem;font-weight:600;max-width:360px;animation:luxToastIn 0.3s cubic-bezier(0.22,1,0.36,1);';
            var iconHtml = type === 'error'
                ? '<i class="fas fa-exclamation-circle" style="color:#F87171;font-size:1.1rem;"></i>'
                : (type === 'info'
                    ? '<i class="fas fa-lock" style="color:#D6B77A;font-size:1.1rem;"></i>'
                    : '<i class="fas fa-heart" style="color:#E11D48;font-size:1.1rem;"></i>');
            toast.innerHTML = iconHtml;
            var msgSpan = document.createElement('span');
            msgSpan.textContent = String(msg || '');
            toast.appendChild(msgSpan);
            document.body.appendChild(toast);
            setTimeout(function() {
                if (toast && toast.parentElement) {
                    toast.style.opacity = '0';
                    toast.style.transform = 'translateY(10px)';
                    toast.style.transition = 'all 0.25s ease';
                    setTimeout(function() { toast.remove(); }, 260);
                }
            }, 3800);
        };
    }

    function applyWishlistStateToPage(wishlistIds) {
        var idSet = new Set((wishlistIds || []).map(function(id) { return String(id); }));
        document.querySelectorAll('[onclick*="toggleWishlist("]').forEach(function(btn) {
            var oc = btn.getAttribute('onclick') || '';
            var m = oc.match(/toggleWishlist\(\s*['"]([^'"]+)['"]/);
            if (!m) return;
            var pid = String(m[1]);
            var icon = btn.querySelector('i');
            if (idSet.has(pid)) {
                btn.classList.add('active', 'is-active');
                btn.setAttribute('title', 'Remove from Wishlist');
                if (icon) {
                    icon.className = 'fas fa-heart';
                    icon.style.color = '#E11D48';
                }
            } else {
                btn.classList.remove('active', 'is-active');
                btn.setAttribute('title', 'Add to Wishlist');
                if (icon) {
                    icon.className = 'far fa-heart';
                    icon.style.color = '';
                }
            }
        });
        updateWishlistCount(idSet.size);
    }

    window.syncServerWishlist = async function() {
        var apiUrl = (window.BASE_URL ? window.BASE_URL.replace(/\/+$/, '') : '') + '/client/api/wishlist.php';
        try {
            var pendingRaw = null;
            try { pendingRaw = sessionStorage.getItem('tt_pending_wishlist'); } catch(e) {}
            if (!window.IS_USER_LOGGED_IN && !pendingRaw) {
                updateWishlistCount(0);
                return;
            }
            if (pendingRaw && window.IS_USER_LOGGED_IN) {
                try {
                    var pendingItem = JSON.parse(pendingRaw);
                    sessionStorage.removeItem('tt_pending_wishlist');
                    await fetch(apiUrl, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        credentials: 'same-origin',
                        body: JSON.stringify(Object.assign({ action: 'add' }, pendingItem))
                    });
                } catch(e) {}
            }
            var res = await fetch(apiUrl + '?action=count', { credentials: 'same-origin' });
            var data = await res.json();
            if (data && data.success && Array.isArray(data.wishlist_ids)) {
                try { localStorage.setItem('tt_wishlist', JSON.stringify(data.wishlist_ids)); } catch(e) {}
                applyWishlistStateToPage(data.wishlist_ids);
            } else if (data && data.need_auth) {
                updateWishlistCount(0);
            }
        } catch(e) {}
    };

    window.toggleWishlist = function(productId, btn, customDetails) {
        if (!btn) return;
        if (btn.dataset.wlBusy === '1') return;
        var icon = btn.querySelector('i');
        var prevIconClass = icon ? icon.className : '';
        var card = btn.closest('.tt-product-card, .luxury-product-card, .salon-product-card, .dept-luxury-card, .product-card');

        var name = (customDetails && customDetails.name) ||
                   (card ? (card.getAttribute('data-name') || (card.querySelector('.tt-card-title, .card-product-title, .salon-card-title, h3') ? card.querySelector('.tt-card-title, .card-product-title, .salon-card-title, h3').innerText.trim() : '')) : 'Haute Couture Piece');

        var price = (customDetails && customDetails.price) ||
                    (card ? parseFloat(card.getAttribute('data-price') || card.getAttribute('data-current-price') || (card.querySelector('.tt-price-current, .card-selling-price, .price-val') ? card.querySelector('.tt-price-current, .card-selling-price, .price-val').innerText.replace(/[^\d.]/g, '') : 0)) : 0);

        var image = (customDetails && customDetails.image) ||
                    (card ? (card.getAttribute('data-img') || (card.querySelector('img') ? card.querySelector('img').src : '')) : '');

        var url = (customDetails && customDetails.url) ||
                  (card ? (card.getAttribute('data-url') || (card.querySelector('a') ? card.querySelector('a').href : window.location.href)) : window.location.href);

        var isAdding = !btn.classList.contains('active');
        btn.dataset.wlBusy = '1';
        btn.disabled = true;
        if (icon) icon.className = 'fas fa-spinner fa-spin';

        var apiUrl = (window.BASE_URL ? window.BASE_URL.replace(/\/+$/, '') : '') + '/client/api/wishlist.php';
        fetch(apiUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({
                action: isAdding ? 'add' : 'remove',
                product_id: String(productId),
                product_name: name,
                product_price: price,
                product_image: image,
                product_url: url
            })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            btn.dataset.wlBusy = '0';
            btn.disabled = false;
            if (icon && prevIconClass) icon.className = prevIconClass;
            if (data && data.need_auth) {
                try {
                    sessionStorage.setItem('tt_pending_wishlist', JSON.stringify({
                        product_id: String(productId),
                        product_name: name,
                        product_price: price,
                        product_image: image,
                        product_url: url
                    }));
                } catch(e) {}
                window.showToast('Please login to save products to your Wishlist.', 'info');
                if (typeof openAtelierAuthModal === 'function') {
                    openAtelierAuthModal();
                } else {
                    window.location.href = (window.BASE_URL ? window.BASE_URL.replace(/\/+$/, '') : '') + '/client/login.php';
                }
                return;
            }
            if (data && data.success) {
                var ids = Array.isArray(data.wishlist_ids) ? data.wishlist_ids : [];
                try { localStorage.setItem('tt_wishlist', JSON.stringify(ids)); } catch(e) {}
                applyWishlistStateToPage(ids);

                var msg = data.action === 'removed'
                    ? 'Removed from your Wishlist'
                    : (data.email_sent ? 'Added to your Wishlist ❤️ Confirmation email sent!' : 'Added to your Wishlist ❤️');
                window.showToast(msg, 'success');
            } else {
                window.showToast((data && data.message) || 'Could not update wishlist.', 'error');
            }
        })
        .catch(function(err) {
            btn.dataset.wlBusy = '0';
            btn.disabled = false;
            if (icon && prevIconClass) icon.className = prevIconClass;
            console.error('Wishlist error:', err);
            window.showToast('Network error updating wishlist.', 'error');
        });
    };

    function updateWishlistCount(explicitCount) {
        try {
            var count = typeof explicitCount === 'number'
                ? explicitCount
                : (JSON.parse(localStorage.getItem('tt_wishlist') || '[]')).length;
            var badges = document.querySelectorAll('#headerWishlistCount');
            badges.forEach(function(b) {
                b.textContent = count;
                b.style.display = count > 0 ? 'inline-flex' : 'none';
            });
            var headerHeart = document.querySelector('#headerWishlistIconWrap i');
            if (headerHeart) {
                headerHeart.className = count > 0 ? 'fas fa-heart' : 'far fa-heart';
                headerHeart.style.color = count > 0 ? '#E11D48' : '';
            }
        } catch(e) {}
    }

    // 7. KEYBOARD ESCAPE LISTENER
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') {
            closeQuickView();
            closeCartDrawer();
            closeSearchOverlay();
            if (typeof toggleMobileDrawer === 'function') toggleMobileDrawer(false);
        }
    });

    // 8. MOBILE HAMBURGER DRAWER
    window.toggleMobileDrawer = function(open) {
        const drawer = document.getElementById('ttMobileNavDrawer');
        const backdrop = document.getElementById('ttMobileNavBackdrop');
        if (drawer && backdrop) {
            if (open) {
                drawer.classList.add('is-open');
                backdrop.classList.add('is-open');
                document.body.style.overflow = 'hidden';
            } else {
                drawer.classList.remove('is-open');
                backdrop.classList.remove('is-open');
                document.body.style.overflow = '';
            }
        }
    };

    // Initialize on load
    document.addEventListener('DOMContentLoaded', () => {
        updateCartUI();
        updateWishlistCount();
        window.syncServerWishlist();
    });

})();

