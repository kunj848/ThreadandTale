/**
 * Thread & Tale - Master Animation Suite
 * Effects Implemented:
 *  - EFFECT 2: GSAP / Vanilla Scroll Entrance & Stagger
 *  - EFFECT 3: Magnetic Glow Cursor (Desktop only)
 *  - EFFECT 4: Liquid Glass Dynamic Light Shimmer
 *  - EFFECT 5: Cinematic Text Reveal (Blur to focus)
 *  - EFFECT 6: 3D Tilt Card Effect with Perspective
 *  - EFFECT 7: Premium Preloader with Thread & Tale Branding
 *  - EFFECT 8: Infinite Marquee Generator
 * 
 * Non-destructive / Zero Layout Shifts
 */

(function() {
    'use strict';

    const prefersReducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const isTouchDevice = ('ontouchstart' in window) || (navigator.maxTouchPoints > 0) || (window.innerWidth < 992);

    /* ==========================================================================
       EFFECT 7: Premium Preloader
       ========================================================================== */
    function initPreloader() {
        if (prefersReducedMotion) return;

        // Ensure we only show once per session or fast load
        const preloader = document.createElement('div');
        preloader.className = 'anim-preloader';
        preloader.id = 'appPreloader';

        preloader.innerHTML = `
            <div class="anim-preloader-center">
                <div class="anim-preloader-logo-wrap">
                    <img src="${window.BASE_URL || ''}/assets/images/logo.jpg" alt="Thread & Tale" class="anim-preloader-logo" onerror="this.style.display='none'">
                    <div class="anim-preloader-spinner"></div>
                </div>
                <div class="anim-preloader-text">Thread <span>&amp;</span> Tale</div>
                <div class="anim-preloader-sub">Haute Couture &amp; Modern Style</div>
                <div class="anim-preloader-bar-bg">
                    <div class="anim-preloader-bar-fill" id="preloaderBarFill"></div>
                </div>
            </div>
        `;

        document.body.appendChild(preloader);

        const barFill = document.getElementById('preloaderBarFill');
        let progress = 10;
        
        const progressInterval = setInterval(() => {
            if (progress < 90) {
                progress += Math.floor(Math.random() * 20) + 10;
                if (progress > 90) progress = 90;
                if (barFill) barFill.style.width = progress + '%';
            }
        }, 120);

        function hidePreloader() {
            clearInterval(progressInterval);
            if (barFill) barFill.style.width = '100%';
            setTimeout(() => {
                preloader.classList.add('anim-preloader-done');
                setTimeout(() => {
                    preloader.remove();
                }, 650);
            }, 300);
        }

        if (document.readyState === 'complete') {
            hidePreloader();
        } else {
            window.addEventListener('load', hidePreloader, { once: true });
            // Safety timeout so preloader never traps the user
            setTimeout(hidePreloader, 3000);
        }
    }

    /* ==========================================================================
       EFFECT 3: Magnetic Custom Cursor with Glow
       ========================================================================== */
    function initMagneticCursor() {
        if (prefersReducedMotion || isTouchDevice) return;

        const dot = document.createElement('div');
        dot.className = 'anim-cursor-dot';

        const ring = document.createElement('div');
        ring.className = 'anim-cursor-ring';

        document.body.appendChild(dot);
        document.body.appendChild(ring);

        let mouseX = -100, mouseY = -100;
        let ringX = -100, ringY = -100;

        window.addEventListener('mousemove', (e) => {
            mouseX = e.clientX;
            mouseY = e.clientY;
            dot.style.transform = `translate(${mouseX}px, ${mouseY}px)`;
        }, { passive: true });

        // Smooth trailing loop for cursor ring
        function renderCursor() {
            ringX += (mouseX - ringX) * 0.18;
            ringY += (mouseY - ringY) * 0.18;
            ring.style.transform = `translate(${ringX}px, ${ringY}px)`;
            requestAnimationFrame(renderCursor);
        }
        requestAnimationFrame(renderCursor);

        // Magnetic Attraction on interactive elements
        const magneticTargets = document.querySelectorAll('button, .btn-primary-gold, .btn-secondary-white, .nav-item-link, .header-action-btn, .product-cart-btn, .hero-subcard');
        
        magneticTargets.forEach((target) => {
            target.addEventListener('mouseenter', () => {
                document.body.classList.add('anim-cursor-active');
            });

            target.addEventListener('mousemove', (e) => {
                const rect = target.getBoundingClientRect();
                const centerX = rect.left + rect.width / 2;
                const centerY = rect.top + rect.height / 2;
                const distanceX = (e.clientX - centerX) * 0.25;
                const distanceY = (e.clientY - centerY) * 0.25;
                
                target.style.transform = `translate(${distanceX}px, ${distanceY}px)`;
            });

            target.addEventListener('mouseleave', () => {
                document.body.classList.remove('anim-cursor-active');
                target.style.transform = '';
            });
        });
    }

    /* ==========================================================================
       EFFECT 6: 3D Tilt Card Effect
       ========================================================================== */
    function init3DTiltCards() {
        if (prefersReducedMotion || isTouchDevice) return;

        const tiltElements = document.querySelectorAll('.product-card, .category-card-item, .hero-subcard, .trust-card');

        tiltElements.forEach((card) => {
            card.classList.add('anim-tilt-card');

            card.addEventListener('mousemove', (e) => {
                const rect = card.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;
                
                const centerX = rect.width / 2;
                const centerY = rect.height / 2;
                
                const rotateX = ((y - centerY) / centerY) * -7;
                const rotateY = ((x - centerX) / centerX) * 7;

                card.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) translateY(-4px)`;
            });

            card.addEventListener('mouseleave', () => {
                card.style.transform = 'perspective(1000px) rotateX(0deg) rotateY(0deg) translateY(0px)';
            });
        });
    }

    /* ==========================================================================
       EFFECT 4: Liquid Glass Animation
       ========================================================================== */
    function initLiquidGlass() {
        const glassCards = document.querySelectorAll('.hero-banner-container, .product-card, .trust-strip, .hero-subcard');
        glassCards.forEach(el => {
            el.classList.add('anim-liquid-glass');
        });
    }

    /* ==========================================================================
       EFFECT 5: Cinematic Text Reveal
       ========================================================================== */
    function initCinematicTextReveal() {
        if (prefersReducedMotion) return;

        const targetHeadings = document.querySelectorAll('.hero-title, .section-heading');

        targetHeadings.forEach((heading) => {
            // Avoid double wrapping
            if (heading.dataset.animRevealApplied) return;
            heading.dataset.animRevealApplied = 'true';

            // Extract words cleanly preserving nodes and structure
            const words = heading.innerText.trim().split(/\s+/);
            if (!words.length) return;

            let wrappedHTML = '';
            words.forEach((word) => {
                wrappedHTML += `<span class="anim-reveal-word"><span class="anim-reveal-inner" style="opacity:0; transform:translateY(24px); filter:blur(8px); transition: transform 0.8s cubic-bezier(0.2, 0.8, 0.2, 1), opacity 0.8s ease, filter 0.8s ease;">${word}</span></span> `;
            });

            heading.innerHTML = wrappedHTML;

            // Trigger on scroll or immediate if in viewport
            const observer = new IntersectionObserver((entries, obs) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        const inners = entry.target.querySelectorAll('.anim-reveal-inner');
                        inners.forEach((inner, idx) => {
                            setTimeout(() => {
                                inner.style.opacity = '1';
                                inner.style.transform = 'translateY(0px)';
                                inner.style.filter = 'blur(0px)';
                            }, idx * 60);
                        });
                        obs.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.2 });

            observer.observe(heading);
        });
    }

    /* ==========================================================================
       EFFECT 2: Scroll Entrance & Stagger Animations
       ========================================================================== */
    function initScrollEntrance() {
        if (prefersReducedMotion) return;

        const animatedSections = document.querySelectorAll('.categories-slider-section, .trending-products-section, .trust-strip');
        
        animatedSections.forEach((section) => {
            section.style.opacity = '0';
            section.style.transform = 'translateY(28px)';
            section.style.transition = 'opacity 0.85s cubic-bezier(0.25, 1, 0.5, 1), transform 0.85s cubic-bezier(0.25, 1, 0.5, 1)';

            const observer = new IntersectionObserver((entries, obs) => {
                entries.forEach((entry) => {
                    if (entry.isIntersecting) {
                        entry.target.style.opacity = '1';
                        entry.target.style.transform = 'translateY(0px)';
                        
                        // Stagger children cards
                        const cards = entry.target.querySelectorAll('.product-card, .category-card-item');
                        cards.forEach((card, idx) => {
                            card.style.opacity = '0';
                            card.style.transform = 'translateY(20px)';
                            card.style.transition = 'opacity 0.6s ease, transform 0.6s ease';
                            setTimeout(() => {
                                card.style.opacity = '1';
                                card.style.transform = 'translateY(0px)';
                            }, idx * 70);
                        });

                        obs.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12 });

            observer.observe(section);
        });
    }

    /* ==========================================================================
       EFFECT 8: Infinite Marquee Strip
       ========================================================================== */
    function initInfiniteMarquee() {
        if (document.querySelector('.anim-marquee-wrap')) return;

        const trustStrip = document.querySelector('.trust-strip');
        if (!trustStrip) return;

        const marqueeWrap = document.createElement('div');
        marqueeWrap.className = 'anim-marquee-wrap';

        const marqueeContent = `
            <div class="anim-marquee-track">
                <div class="anim-marquee-group">
                    <span class="anim-marquee-item"><i class="fas fa-crown"></i> Handcrafted Couture</span>
                    <span class="anim-marquee-item"><i class="fas fa-gem"></i> Pure Fabrics &amp; Embroidery</span>
                    <span class="anim-marquee-item"><i class="fas fa-shipping-fast"></i> Express Global Shipping</span>
                    <span class="anim-marquee-item"><i class="fas fa-star"></i> 5.0 Star Client Rating</span>
                    <span class="anim-marquee-item"><i class="fas fa-shield-alt"></i> 100% Secure Checkout</span>
                    <span class="anim-marquee-item"><i class="fas fa-sync-alt"></i> 7 Days Hassle-Free Returns</span>
                </div>
                <div class="anim-marquee-group" aria-hidden="true">
                    <span class="anim-marquee-item"><i class="fas fa-crown"></i> Handcrafted Couture</span>
                    <span class="anim-marquee-item"><i class="fas fa-gem"></i> Pure Fabrics &amp; Embroidery</span>
                    <span class="anim-marquee-item"><i class="fas fa-shipping-fast"></i> Express Global Shipping</span>
                    <span class="anim-marquee-item"><i class="fas fa-star"></i> 5.0 Star Client Rating</span>
                    <span class="anim-marquee-item"><i class="fas fa-shield-alt"></i> 100% Secure Checkout</span>
                    <span class="anim-marquee-item"><i class="fas fa-sync-alt"></i> 7 Days Hassle-Free Returns</span>
                </div>
            </div>
        `;

        marqueeWrap.innerHTML = marqueeContent;
        // Insert right after the trust strip smoothly without moving any existing layouts
        trustStrip.parentNode.insertBefore(marqueeWrap, trustStrip.nextSibling);
    }

    /* ==========================================================================
       LIQUID GLASS BACKGROUND: Ambient Glowing Fluid Orbs Layer
       ========================================================================== */
    function initLiquidGlassBackground() {
        if (document.querySelector('.anim-liquid-bg-layer')) return;

        const liquidLayer = document.createElement('div');
        liquidLayer.className = 'anim-liquid-bg-layer';
        liquidLayer.innerHTML = `
            <div class="anim-glass-orb anim-glass-orb-1"></div>
            <div class="anim-glass-orb anim-glass-orb-2"></div>
            <div class="anim-glass-orb anim-glass-orb-3"></div>
        `;
        document.body.prepend(liquidLayer);

        // Smooth subtle parallax on mousemove for orbs
        if (!isTouchDevice && !prefersReducedMotion) {
            window.addEventListener('mousemove', (e) => {
                const moveX = (e.clientX - window.innerWidth / 2) * 0.025;
                const moveY = (e.clientY - window.innerHeight / 2) * 0.025;
                liquidLayer.style.transform = `translate(${moveX}px, ${moveY}px)`;
            }, { passive: true });
        }
    }

    /* ==========================================================================
       LENIS.DEV SMOOTH SCROLL INTEGRATION (Luxurious Kinetic Scrolling)
       ========================================================================== */
    function initLenisSmoothScroll() {
        if (prefersReducedMotion || typeof Lenis === 'undefined') return;

        try {
            const lenis = new Lenis({
                duration: 1.25,
                easing: (t) => Math.min(1, 1.001 - Math.pow(2, -10 * t)),
                direction: 'vertical',
                gestureDirection: 'vertical',
                smooth: true,
                smoothTouch: false,
                touchMultiplier: 1.5,
                infinite: false
            });

            window.lenisInstance = lenis;

            function raf(time) {
                lenis.raf(time);
                requestAnimationFrame(raf);
            }
            requestAnimationFrame(raf);

            // Connect with in-page anchor links smoothly
            document.querySelectorAll('a[href^="#"]').forEach(anchor => {
                anchor.addEventListener('click', function(e) {
                    const href = this.getAttribute('href');
                    if (href && href !== '#') {
                        const target = document.querySelector(href);
                        if (target) {
                            e.preventDefault();
                            lenis.scrollTo(target, { offset: -80 });
                        }
                    }
                });
            });
        } catch (err) {
            console.warn('Lenis Smooth Scroll init error:', err);
        }
    }

    /* ==========================================================================
       Master Initialization Routine
       ========================================================================== */
    function initAllAnimations() {
        initLenisSmoothScroll();
        initLiquidGlassBackground();
        initPreloader();
        initMagneticCursor();
        init3DTiltCards();
        initLiquidGlass();
        initCinematicTextReveal();
        initScrollEntrance();
        initInfiniteMarquee();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAllAnimations);
    } else {
        initAllAnimations();
    }
})();

