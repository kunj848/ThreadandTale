/**
 * Thread & Tale - Luxury Client Interactive & Three.js Architecture
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Theme Management (Light & Dark Mode)
    const themeToggleBtn = document.getElementById('themeToggleBtn');
    const mobileThemeToggle = document.getElementById('mobileThemeToggle');
    const themeToggleIcon = document.getElementById('themeToggleIcon');

    function updateThemeIcon(theme) {
        if (!themeToggleIcon) return;
        if (theme === 'dark') {
            themeToggleIcon.classList.remove('fa-moon');
            themeToggleIcon.classList.add('fa-sun');
            themeToggleIcon.style.color = '#F0DAA5';
        } else {
            themeToggleIcon.classList.remove('fa-sun');
            themeToggleIcon.classList.add('fa-moon');
            themeToggleIcon.style.color = '';
        }
    }

    function toggleTheme() {
        const currentTheme = document.documentElement.getAttribute('data-theme') || 'light';
        const newTheme = currentTheme === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', newTheme);
        localStorage.setItem('tt_theme', newTheme);
        updateThemeIcon(newTheme);
    }

    if (themeToggleBtn) {
        themeToggleBtn.addEventListener('click', toggleTheme);
    }
    if (mobileThemeToggle) {
        mobileThemeToggle.addEventListener('click', toggleTheme);
    }

    // Set initial icon based on applied theme
    const activeTheme = document.documentElement.getAttribute('data-theme') || 'light';
    updateThemeIcon(activeTheme);

    // 2. Mobile Drawer Navigation
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const closeDrawerBtn = document.getElementById('closeDrawerBtn');
    const mobileDrawer = document.getElementById('mobileDrawer');
    const drawerOverlay = document.getElementById('drawerOverlay');

    function openDrawer() {
        if (mobileDrawer) mobileDrawer.classList.add('active');
        if (drawerOverlay) drawerOverlay.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeDrawer() {
        if (mobileDrawer) mobileDrawer.classList.remove('active');
        if (drawerOverlay) drawerOverlay.classList.remove('active');
        document.body.style.overflow = '';
    }

    if (mobileMenuBtn) mobileMenuBtn.addEventListener('click', openDrawer);
    if (closeDrawerBtn) closeDrawerBtn.addEventListener('click', closeDrawer);
    if (drawerOverlay) drawerOverlay.addEventListener('click', closeDrawer);

    // 3. Navbar Sticky Glass Scroll Transformation
    const siteHeader = document.getElementById('siteHeader');
    window.addEventListener('scroll', () => {
        if (!siteHeader) return;
        if (window.scrollY > 40) {
            siteHeader.classList.add('scrolled');
        } else {
            siteHeader.classList.remove('scrolled');
        }
    }, { passive: true });

    // 4. Toast Notification Manager
    let toastContainer = document.querySelector('.toast-container');
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.className = 'toast-container';
        toastContainer.style.cssText = 'position:fixed;bottom:2rem;right:2rem;z-index:9999;display:flex;flex-direction:column;gap:0.75rem;pointer-events:none;';
        document.body.appendChild(toastContainer);
    }

    window.showToast = function(message, type = 'success') {
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.style.cssText = `
            background: #100E0C;
            color: #F8F3EA;
            padding: 0.95rem 1.65rem;
            border-radius: 50px;
            border: 1px solid #C9A45C;
            box-shadow: 0 16px 36px rgba(0,0,0,0.35);
            font-size: 0.885rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            transform: translateY(20px);
            opacity: 0;
            transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1);
            pointer-events: auto;
        `;
        toast.innerHTML = `<span style="color:#C9A45C;font-size:1.1rem;">✦</span> <span>${message}</span>`;
        toastContainer.appendChild(toast);

        requestAnimationFrame(() => {
            toast.style.opacity = '1';
            toast.style.transform = 'translateY(0)';
        });

        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(15px)';
            setTimeout(() => toast.remove(), 350);
        }, 3200);
    };

    // Global Shopping Cart State Management (Synchronized across Header & Bottom Nav & Isolated Per User)
    window.CartStore = {
        BASE_STORAGE_KEY: 'tt_shopping_cart',
        getStorageKey: function() {
            try {
                const activeUser = localStorage.getItem('tt_active_cart_user');
                return activeUser ? `tt_shopping_cart_${activeUser}` : this.BASE_STORAGE_KEY;
            } catch (e) {
                return this.BASE_STORAGE_KEY;
            }
        },
        getItems: function() {
            try {
                const data = localStorage.getItem(this.getStorageKey());
                return data ? JSON.parse(data) : [];
            } catch (e) {
                return [];
            }
        },
        saveItems: function(items) {
            try {
                localStorage.setItem(this.getStorageKey(), JSON.stringify(items));
            } catch (e) {}
            this.updateBadges();
        },
        migrateGuestCart: function(userEmail) {
            if (!userEmail) return;
            const normalizedEmail = String(userEmail).toLowerCase().trim();
            const guestKey = this.BASE_STORAGE_KEY;
            const userKey = `tt_shopping_cart_${normalizedEmail}`;

            try {
                const guestRaw = localStorage.getItem(guestKey);
                let guestItems = guestRaw ? JSON.parse(guestRaw) : [];
                if (!Array.isArray(guestItems)) guestItems = [];

                if (guestItems.length > 0) {
                    const userRaw = localStorage.getItem(userKey);
                    let userItems = userRaw ? JSON.parse(userRaw) : [];
                    if (!Array.isArray(userItems)) userItems = [];

                    guestItems.forEach(gItem => {
                        const existingIdx = userItems.findIndex(u =>
                            String(u.id) === String(gItem.id) &&
                            String(u.size || 'M').toUpperCase() === String(gItem.size || 'M').toUpperCase() &&
                            String(u.color || '').toLowerCase() === String(gItem.color || '').toLowerCase()
                        );
                        if (existingIdx >= 0) {
                            userItems[existingIdx].quantity = (parseInt(userItems[existingIdx].quantity) || 1) + (parseInt(gItem.quantity) || 1);
                        } else {
                            userItems.push(gItem);
                        }
                    });

                    localStorage.setItem(userKey, JSON.stringify(userItems));
                    localStorage.removeItem(guestKey);
                }
                localStorage.setItem('tt_active_cart_user', normalizedEmail);
            } catch (e) {
                console.warn('Cart migration error:', e);
            }
            this.updateBadges();
        },
        clear: function() {
            try {
                localStorage.removeItem(this.getStorageKey());
                localStorage.removeItem(this.BASE_STORAGE_KEY);
                localStorage.removeItem('tt_cart_checkout_data');
            } catch (e) {}
            this.updateBadges();
        },
        getCount: function() {
            const items = this.getItems();
            return items.reduce((sum, i) => sum + (parseInt(i.quantity) || 1), 0);
        },
        updateBadges: function() {
            const count = this.getCount();
            const headerBadge = document.getElementById('headerCartCount');
            const bottomBadge = document.getElementById('bottomCartCount');
            const navCartBadge = document.getElementById('navCartBadge');

            [headerBadge, bottomBadge, navCartBadge].forEach(badge => {
                if (!badge) return;
                badge.innerText = count;
                if (count > 0) {
                    badge.style.display = 'inline-flex';
                    badge.style.transform = 'scale(1.25)';
                    setTimeout(() => badge.style.transform = 'scale(1)', 200);
                } else {
                    badge.style.display = 'none';
                }
            });
        },
        addItem: function(item) {
            let items = this.getItems();
            const addQty = parseInt(item.quantity) || 1;
            const targetSize = String(item.size || 'M').trim().toUpperCase();
            const targetColor = String(item.color || 'Standard').trim().toLowerCase();

            // Distinct variant check: product ID, size, and color
            const existingIndex = items.findIndex(i => 
                String(i.id) === String(item.id) &&
                String(i.size || 'M').trim().toUpperCase() === targetSize &&
                String(i.color || 'Standard').trim().toLowerCase() === targetColor
            );

            if (existingIndex > -1) {
                // If same variant exists, increment its quantity
                items[existingIndex].quantity = (parseInt(items[existingIndex].quantity) || 1) + addQty;
                this.saveItems(items);
                return { success: true, duplicate: false, updated: true, item: items[existingIndex] };
            } else {
                // Different size or color adds a new separate line item
                item.quantity = addQty;
                item.size = targetSize;
                items.push(item);
                this.saveItems(items);
                return { success: true, duplicate: false, updated: false, item: item };
            }
        }
    };

    // Initialize Cart Badges on Page Load
    window.CartStore.updateBadges();

    // 5. Add to Bag Interactive Handlers
    const addBagButtons = document.querySelectorAll('.btn-add-bag');

    addBagButtons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            
            // Collect Product Information
            const productId = btn.getAttribute('data-id') || '1';
            const productCard = btn.closest('.product-card') || btn.closest('.pdetail-info-col');
            const productName = productCard ? (productCard.querySelector('.product-title, .pdetail-title')?.innerText || 'Product').trim() : 'Product';
            
            // Check active size and color if on details page
            const activeSizeBtn = document.querySelector('#detailSizePills .pdetail-size-btn.active');
            const chosenSize = activeSizeBtn ? activeSizeBtn.getAttribute('data-size') : 'M';

            const activeColorBtn = document.querySelector('#detailColorSwatches .pdetail-color-swatch-btn.active');
            const chosenColor = activeColorBtn ? activeColorBtn.getAttribute('data-name') : 'Standard';

            const qtyInput = document.getElementById('productQuantityInput');
            const quantity = qtyInput ? (parseInt(qtyInput.value) || 1) : 1;

            const priceEl = productCard ? productCard.querySelector('.pdetail-current-price, .product-price') : null;
            const priceText = priceEl ? priceEl.innerText.replace(/[^0-9.]/g, '') : '0';
            const price = parseFloat(priceText) || 0;

            const imgEl = document.getElementById('mainProductImage') || (productCard ? productCard.querySelector('img') : null);
            const imageUrl = imgEl ? imgEl.getAttribute('src') : '';

            const result = window.CartStore.addItem({
                id: productId,
                name: productName,
                size: chosenSize,
                color: chosenColor,
                quantity: quantity,
                price: price,
                image: imageUrl
            });

            if (result.duplicate) {
                showToast(`"${productName}" (${chosenSize}) is already in your cart!`, 'info');
            } else {
                const originalHtml = btn.innerHTML;
                btn.innerHTML = '<i class="fas fa-check"></i> Added to Bag';
                btn.style.background = 'var(--gold-gradient)';
                btn.style.color = '#120C08';

                showToast(`Added to cart successfully`);

                setTimeout(() => {
                    btn.innerHTML = originalHtml;
                    btn.style.background = '';
                    btn.style.color = '';
                }, 2000);
            }
        });
    });

    // 6. Wishlist Interactive Toggle
    const wishlistButtons = document.querySelectorAll('.wishlist-btn');
    wishlistButtons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            btn.classList.toggle('active');
            const icon = btn.querySelector('i');
            if (btn.classList.contains('active')) {
                if (icon) {
                    icon.classList.remove('far');
                    icon.classList.add('fas');
                }
                showToast('Saved to your private atelier wishlist.', 'info');
            } else {
                if (icon) {
                    icon.classList.remove('fas');
                    icon.classList.add('far');
                }
            }
        });
    });

    // 7. Interactive 3D Decorative Three.js Ambient Visual
    const heroCanvasContainer = document.getElementById('heroThreeCanvas');
    if (heroCanvasContainer && typeof THREE !== 'undefined') {
        initHeroThree(heroCanvasContainer);
    }

    function initHeroThree(container) {
        try {
            const width = container.clientWidth || 180;
            const height = container.clientHeight || 180;

            const scene = new THREE.Scene();
            const camera = new THREE.PerspectiveCamera(45, width / height, 0.1, 1000);
            camera.position.z = 4.2;

            const renderer = new THREE.WebGLRenderer({ alpha: true, antialias: true, powerPreference: 'low-power' });
            renderer.setSize(width, height);
            renderer.setPixelRatio(Math.min(window.devicePixelRatio, 2));
            container.appendChild(renderer.domElement);

            // Luxury Champagne Gold Torus Knot (Abstract Haute Couture Silk Twist)
            const geometry = new THREE.TorusKnotGeometry(1.0, 0.32, 100, 16);
            const material = new THREE.MeshStandardMaterial({
                color: 0xC9A45C,
                metalness: 0.85,
                roughness: 0.22,
                wireframe: false
            });
            const knot = new THREE.Mesh(geometry, material);
            scene.add(knot);

            // Lighting setup
            const ambientLight = new THREE.AmbientLight(0xffffff, 0.9);
            scene.add(ambientLight);

            const pointLight = new THREE.PointLight(0xF0DAA5, 2.5);
            pointLight.position.set(5, 5, 5);
            scene.add(pointLight);

            const backLight = new THREE.PointLight(0xC9A45C, 1.2);
            backLight.position.set(-5, -5, -3);
            scene.add(backLight);

            let mouseX = 0;
            let mouseY = 0;

            container.addEventListener('mousemove', (e) => {
                const rect = container.getBoundingClientRect();
                mouseX = ((e.clientX - rect.left) / width) * 2 - 1;
                mouseY = -(((e.clientY - rect.top) / height) * 2 - 1);
            });

            function animate() {
                requestAnimationFrame(animate);
                knot.rotation.x += 0.007;
                knot.rotation.y += 0.01;
                knot.rotation.z += 0.005;

                knot.rotation.x += mouseY * 0.02;
                knot.rotation.y += mouseX * 0.02;

                renderer.render(scene, camera);
            }
            animate();
        } catch (err) {
            console.warn('Three.js hero ambient visual disabled:', err);
        }
    }

    // 8. GSAP Scroll Entrance Animations
    if (typeof gsap !== 'undefined' && typeof ScrollTrigger !== 'undefined') {
        gsap.registerPlugin(ScrollTrigger);

        gsap.from('.hero-badge, .hero-title, .hero-subtitle, .hero-content .btn', {
            opacity: 0,
            y: 35,
            stagger: 0.15,
            duration: 1,
            ease: 'power3.out'
        });

        gsap.from('.hero-image-wrap', {
            opacity: 0,
            scale: 0.95,
            duration: 1.2,
            ease: 'power3.out',
            delay: 0.2
        });

        gsap.utils.toArray('.collection-card').forEach((card, i) => {
            gsap.from(card, {
                scrollTrigger: {
                    trigger: card,
                    start: 'top 85%'
                },
                opacity: 0,
                y: 40,
                duration: 0.9,
                delay: i * 0.15,
                ease: 'power2.out'
            });
        });

        gsap.utils.toArray('.product-card').forEach((card, i) => {
            gsap.from(card, {
                scrollTrigger: {
                    trigger: card,
                    start: 'top 88%'
                },
                opacity: 0,
                y: 35,
                duration: 0.8,
                delay: (i % 4) * 0.1,
                ease: 'power2.out'
            });
        });
    }

    // 9. Swiper Initializer for Testimonials & Lookbooks
    if (typeof Swiper !== 'undefined') {
        new Swiper('.testimonials-slider', {
            slidesPerView: 1,
            spaceBetween: 30,
            loop: true,
            autoplay: {
                delay: 4500,
                disableOnInteraction: false
            },
            pagination: {
                el: '.swiper-pagination',
                clickable: true
            },
            breakpoints: {
                768: {
                    slidesPerView: 2,
                    spaceBetween: 30
                },
                1024: {
                    slidesPerView: 3,
                    spaceBetween: 30
                }
            }
        });
    }
});


    // -------------------------------------------------------------
    // Real-Time Out-of-Stock Card Removal Trigger via WebSocket
    // -------------------------------------------------------------
    (function initClientStockSync() {
        if (window.__clientStockSyncInitialized) return;
        window.__clientStockSyncInitialized = true;

        var clientWs = null;
        var retryTimer = null;

        function connectWs() {
            try {
                var wsUrl = (location.protocol === 'https:' ? 'wss://' : 'ws://') + location.hostname + ':5000/ws';
                clientWs = new WebSocket(wsUrl);

                clientWs.onopen = function() {
                    // Connected cleanly, clear any pending reconnection timer
                    if (retryTimer) {
                        clearTimeout(retryTimer);
                        retryTimer = null;
                    }
                };

                clientWs.onmessage = function(event) {
                    try {
                        var data = JSON.parse(event.data);
                        if (data.type === 'PRODUCT_OUT_OF_STOCK') {
                            console.log('⚡ [Live Stock Event] Product went out of stock:', data.name, data.sku);
                            removeOutOfStockCardFromUI(data.product_id, data.sku);
                        }
                    } catch(e) {}
                };

                clientWs.onclose = function() {
                    // Don't flood reconnects in a tight loop; back off gracefully
                    if (!retryTimer) {
                        retryTimer = setTimeout(function() {
                            retryTimer = null;
                            connectWs();
                        }, 10000);
                    }
                };

                clientWs.onerror = function() {
                    try { clientWs.close(); } catch(e) {}
                };
            } catch(e) {}
        }

        connectWs();

        function removeOutOfStockCardFromUI(prodId, sku) {
            // Find matching product card in DOM
            var card = document.getElementById('clientProductCard_' + prodId) || 
                       document.querySelector('[data-sku="' + sku + '"]') ||
                       document.querySelector('[data-prodid="' + prodId + '"]');

            if (card) {
                card.style.transition = 'all 0.6s cubic-bezier(0.16, 1, 0.3, 1)';
                card.style.transform = 'scale(0.85)';
                card.style.opacity = '0';
                card.style.pointerEvents = 'none';
                setTimeout(function() {
                    if (card.parentElement) {
                        card.remove();
                    }
                }, 650);
            }
        }
    })();

// Search icon click trigger search
document.addEventListener('DOMContentLoaded', function() {
    const searchIcons = document.querySelectorAll('.main-header .search-wrapper .search-icon');
    searchIcons.forEach(function(icon) {
        icon.addEventListener('click', function() {
            const form = icon.closest('form');
            if (form) form.submit();
        });
    });
});

// Disable direct add to bag on category cards and force view product details
document.addEventListener('DOMContentLoaded', function() {
    const directAddBtns = document.querySelectorAll('.dept-add-bag-btn, .product-card .btn-add-bag');
    directAddBtns.forEach(function(btn) {
        btn.innerHTML = '<i class=" fas fa-eye\></i> View Piece';
 btn.style.pointerEvents = 'auto';
 btn.style.display = 'block';
 btn.classList.remove('btn-add-bag');
 btn.onclick = function(e) {
 e.preventDefault();
 e.stopPropagation();
 const card = btn.closest('.dept-product-card, .product-card');
 const link = card ? card.querySelector('a[href*=\product-details.php\]') : null;
 if (link) {
 window.location.href = link.href;
 } else {
 const slug = btn.getAttribute('data-slug') || '';
 window.location.href = window.BASE_URL + '/client/products.php';
 }
 };
 });
});

// Ensure cards are displayed and fallback hidden
document.addEventListener('DOMContentLoaded', function() {
    const emptyBox = document.querySelector('.dept-empty-box');
    if (emptyBox) emptyBox.style.display = 'none';
    const promo = document.querySelector('.top-promo-bar');
    if (promo) promo.style.display = 'none';
    const grid = document.getElementById('departmentCardsGrid');
    if (grid) grid.style.display = 'grid';
});

// Completely purge newsletter DOM elements
document.addEventListener('DOMContentLoaded', function() {
    const nl = document.querySelector('.newsletter-box');
    if (nl) nl.remove();
});

// Strictly refine Shop by Category to Men, Women, and Child with animation
document.addEventListener('DOMContentLoaded', function() {
    const grid = document.querySelector('.arch-categories-grid');
    if (grid) {
        grid.innerHTML = '<a href="' + window.BASE_URL + '/client/category.php?slug=men" class="arch-cat-card"><div class="arch-cat-img-box"><img src="' + window.BASE_URL + '/assets/images/cat_men.jpg" alt="Men"></div><span class="arch-cat-label">Men</span></a>' +
                         '<a href="' + window.BASE_URL + '/client/category.php?slug=women" class="arch-cat-card"><div class="arch-cat-img-box"><img src="' + window.BASE_URL + '/assets/images/cat_women.jpg" alt="Women"></div><span class="arch-cat-label">Women</span></a>' +
                         '<a href="' + window.BASE_URL + '/client/category.php?slug=child" class="arch-cat-card"><div class="arch-cat-img-box"><img src="' + window.BASE_URL + '/assets/images/cat_footwear.jpg" alt="Child"></div><span class="arch-cat-label">Child</span></a>';
    }
});

// Completely purge Collection dropdown menu from DOM
document.addEventListener('DOMContentLoaded', function() {
    const dropdown = document.querySelector('.nav-dropdown-menu');
    if (dropdown) dropdown.remove();
    const arrow = document.querySelector('.nav-arrow');
    if (arrow) arrow.remove();
    
    // Smooth, instant and robust Theme Toggling
    const toggle = document.getElementById('themeToggleBtn');
    if (toggle) {
        toggle.onclick = function(e) {
            e.preventDefault();
            e.stopPropagation();
            const cur = document.documentElement.getAttribute('data-theme') || 'light';
            const next = (cur === 'dark') ? 'light' : 'dark';
            document.documentElement.setAttribute('data-theme', next);
            localStorage.setItem('tt_theme', next);
            
            const icon = document.getElementById('themeToggleIcon');
            if (icon) {
                if (next === 'dark') {
                    icon.classList.remove('fa-moon');
                    icon.classList.add('fa-sun');
                } else {
                    icon.classList.remove('fa-sun');
                    icon.classList.add('fa-moon');
                }
            }
        };
    }
});

// Handle User Profile Display & Account Dropdown menu
document.addEventListener('DOMContentLoaded', function() {
    fetch(window.BASE_URL + '/client/api/auth.php?action=check_status')
        .then(r => r.json())
        .then(data => {
            if (data.is_logged_in && data.user) {
                const user = data.user;
                const displayName = user.username || user.name || (user.email ? user.email.split('@')[0] : 'Client');
                const email = user.email || '';
                const initial = displayName.charAt(0).toUpperCase();

                // Sync active cart user key and migrate any guest items
                const currentEmail = (user.email || user.username || '').toLowerCase().trim();
                if (window.CartStore && typeof window.CartStore.migrateGuestCart === 'function') {
                    window.CartStore.migrateGuestCart(currentEmail);
                } else {
                    localStorage.setItem('tt_active_cart_user', currentEmail);
                    if (window.CartStore) window.CartStore.updateBadges();
                }

                const profileBtns = document.querySelectorAll('.header-actions .user-profile-circle, .header-actions a[onclick*="openAtelierAuthModal"]');
                profileBtns.forEach(btn => {
                    const parent = btn.parentElement;
                    if (parent && !parent.querySelector('.user-profile-dropdown-wrap')) {
                        const wrap = document.createElement('div');
                        wrap.className = 'user-profile-dropdown-wrap';
                        wrap.style.cssText = 'position: relative; display: inline-block;';
                        
                        wrap.innerHTML = `
                            <button type="button" class="user-profile-circle user-logged-in-pill" style="cursor: pointer;" title="Account: ${displayName}">
                                <span style="width: 28px; height: 28px; border-radius: 50%; background: rgba(255, 255, 255, 0.25); display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: 0.85rem; text-transform: uppercase;">${initial}</span>
                                <span style="font-size: 0.88rem; font-weight: 700; max-width: 95px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">${displayName}</span>
                                <i class="fas fa-chevron-down" style="font-size: 0.72rem; opacity: 0.85;"></i>
                            </button>
                            <div class="user-account-menu" style="display: none;">
                                <div style="padding: 0.5rem 1.25rem 0.75rem; border-bottom: 1px solid rgba(229, 203, 153, 0.4);">
                                    <div style="font-size: 0.72rem; color: #A3907C; text-transform: uppercase; font-weight: 700; letter-spacing: 0.5px;">Atelier Client</div>
                                    <div style="font-size: 0.95rem; font-weight: 800; color: var(--text-primary, #1A120B); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${displayName}</div>
                                    <div style="font-size: 0.78rem; color: var(--text-secondary, #7A6958); white-space: nowrap; overflow: hidden; text-overflow: ellipsis;">${email}</div>
                                </div>
                                <a href="${window.BASE_URL}/client/orders.php" style="display: flex; align-items: center; gap: 0.75rem; padding: 0.65rem 1.25rem; color: var(--text-primary, #1A120B); text-decoration: none; font-size: 0.88rem; font-weight: 600;">
                                    <i class="fas fa-box-open" style="color: #B68620; width: 16px;"></i> My Orders
                                </a>
                                <div style="height: 1px; background: rgba(229, 203, 153, 0.4); margin: 0.35rem 0;"></div>
                                <a href="${window.BASE_URL}/client/logout.php" style="display: flex; align-items: center; gap: 0.75rem; padding: 0.65rem 1.25rem; color: #DC2626; text-decoration: none; font-size: 0.88rem; font-weight: 700;">
                                    <i class="fas fa-sign-out-alt" style="width: 16px;"></i> Sign Out
                                </a>
                            </div>
                        `;

                        const pillBtn = wrap.querySelector('.user-logged-in-pill');
                        const menu = wrap.querySelector('.user-account-menu');
                        pillBtn.onclick = function(e) {
                            e.preventDefault();
                            e.stopPropagation();
                            menu.style.display = menu.style.display === 'none' ? 'block' : 'none';
                        };

                        document.addEventListener('click', function(ev) {
                            if (!wrap.contains(ev.target)) menu.style.display = 'none';
                        });

                        btn.replaceWith(wrap);
                    }
                });

                // Update bottom navigation profile button cleanly without pill overflow
                const bottomProfileLink = document.querySelector('.mobile-bottom-nav a[onclick*="openAtelierAuthModal"]');
                if (bottomProfileLink) {
                    bottomProfileLink.removeAttribute('onclick');
                    bottomProfileLink.href = (window.BASE_URL || '') + '/client/orders.php';
                    const span = bottomProfileLink.querySelector('span');
                    if (span) span.innerText = displayName;
                }
            }
        })
        .catch(() => {});
});

// Open Invoices in a rich professional modal viewer
window.openLuxuryInvoiceViewer = function(pdfUrl) {
    let viewer = document.getElementById('luxuryInvoiceModal');
    if (!viewer) {
        viewer = document.createElement('div');
        viewer.id = 'luxuryInvoiceModal';
        viewer.style.cssText = 'position:fixed;inset:0;background:rgba(18,12,8,0.75);backdrop-filter:blur(8px);z-index:999999;display:flex;align-items:center;justify-content:center;padding:1.5rem;';
        viewer.innerHTML = `
            <div style="background:#FAF8F5;border-radius:24px;border:1.5px solid #E8DFD1;width:100%;max-width:920px;height:90vh;display:flex;flex-direction:column;overflow:hidden;box-shadow:0 25px 60px rgba(0,0,0,0.4);">
                <div style="padding:1rem 1.5rem;background:#1A120B;color:#FFF;display:flex;align-items:center;justify-content:space-between;">
                    <div style="display:flex;align-items:center;gap:0.75rem;">
                        <span style="color:#C59B27;font-size:1.1rem;font-weight:700;">THREAD & TALE</span>
                        <span style="font-size:0.85rem;opacity:0.8;">| Official Atelier Tax Invoice</span>
                    </div>
                    <button type="button" onclick="document.getElementById('luxuryInvoiceModal').style.display='none'" style="background:none;border:none;color:#FFF;font-size:1.4rem;cursor:pointer;">&times;</button>
                </div>
                <iframe id="luxuryInvoiceFrame" src="" style="width:100%;flex:1;border:none;background:#FFF;"></iframe>
            </div>
        `;
        document.body.appendChild(viewer);
    }
    document.getElementById('luxuryInvoiceFrame').src = pdfUrl;
    viewer.style.display = 'flex';
};

