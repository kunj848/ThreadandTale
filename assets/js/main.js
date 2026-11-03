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

    // Global Shopping Cart State Management (Synchronized across Header & Bottom Nav)
    window.CartStore = {
        STORAGE_KEY: 'tt_shopping_cart',
        getItems: function() {
            try {
                const data = localStorage.getItem(this.STORAGE_KEY);
                return data ? JSON.parse(data) : [];
            } catch (e) {
                return [];
            }
        },
        saveItems: function(items) {
            try {
                localStorage.setItem(this.STORAGE_KEY, JSON.stringify(items));
            } catch (e) {}
            this.updateBadges();
        },
        getCount: function() {
            const items = this.getItems();
            return items.reduce((sum, item) => sum + (parseInt(item.quantity) || 1), 0);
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
            // Check for duplicate: exact same id, size, and color
            const existingIndex = items.findIndex(i => 
                String(i.id) === String(item.id) && 
                (i.size || '') === (item.size || '') && 
                (i.color || '') === (item.color || '')
            );

            if (existingIndex > -1) {
                // Duplicate found: prevent adding duplicate line item
                return { success: false, duplicate: true, item: items[existingIndex] };
            } else {
                items.push(item);
                this.saveItems(items);
                return { success: true, duplicate: false, item: item };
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
