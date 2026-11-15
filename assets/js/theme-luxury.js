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
                        let html = '';
                        data.results.forEach(item => {
                            html += `
                                <a href="${item.url}" class="tt-search-item">
                                    <img src="${item.image}" alt="${item.name}" class="tt-search-thumb">
                                    <div class="tt-search-meta">
                                        <div class="tt-search-title">${item.name}</div>
                                        <div class="tt-search-price">${item.formatted_price}</div>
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

    // 6. WISHLIST TOGGLE (LocalStorage + Visual Heart animation)
    window.toggleWishlist = function(productId, btn) {
        let wishlist = [];
        try {
            wishlist = JSON.parse(localStorage.getItem('tt_wishlist') || '[]');
        } catch(e) {}

        const idx = wishlist.indexOf(productId);
        if (idx > -1) {
            wishlist.splice(idx, 1);
            btn.classList.remove('active');
            btn.innerHTML = '<i class="far fa-heart"></i>';
        } else {
            wishlist.push(productId);
            btn.classList.add('active');
            btn.innerHTML = '<i class="fas fa-heart" style="color: #DC2626;"></i>';
        }
        localStorage.setItem('tt_wishlist', JSON.stringify(wishlist));
        updateWishlistCount();
    };

    function updateWishlistCount() {
        try {
            const wishlist = JSON.parse(localStorage.getItem('tt_wishlist') || '[]');
            const badges = document.querySelectorAll('#headerWishlistCount');
            badges.forEach(b => {
                b.textContent = wishlist.length;
                b.style.display = wishlist.length > 0 ? 'inline-flex' : 'none';
            });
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
    });

})();

