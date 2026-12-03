/**
 * Thread & Tale — Lightweight 3D Luxury Interactions
 * - 3D Card Tilt on desktop pointer hover (respects prefers-reduced-motion)
 * - IntersectionObserver 3D Reveal
 * - Sticky Header scroll state & subtle Hero Parallax
 */
(function () {
    'use strict';

    const prefersReducedMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    const isTouchDevice = window.matchMedia('(pointer: coarse)').matches;

    // 1. Sticky Header Scroll Class
    const header = document.getElementById('mainHeaderElement');
    if (header) {
        const onScroll = () => {
            if (window.scrollY > 24) {
                header.classList.add('is-scrolled');
            } else {
                header.classList.remove('is-scrolled');
            }
        };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    // 2. 3D Scroll Reveal Observer
    const revealEls = document.querySelectorAll('.tt-reveal-3d');
    if (revealEls.length > 0 && 'IntersectionObserver' in window && !prefersReducedMotion) {
        const observer = new IntersectionObserver((entries) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08, rootMargin: '0px 0px -40px 0px' });

        revealEls.forEach((el) => observer.observe(el));
    } else {
        revealEls.forEach((el) => el.classList.add('is-visible'));
    }

    // 3. 3D Perspective Tilt for Product Cards & Luxury 3D Cards
    if (!prefersReducedMotion && !isTouchDevice) {
        const init3DTilt = (selector, maxTilt) => {
            document.querySelectorAll(selector).forEach((card) => {
                if (card.dataset.luxTiltBound) return;
                card.dataset.luxTiltBound = '1';

                card.addEventListener('mousemove', (e) => {
                    const rect = card.getBoundingClientRect();
                    const x = e.clientX - rect.left;
                    const y = e.clientY - rect.top;
                    const centerX = rect.width / 2;
                    const centerY = rect.height / 2;

                    const rotateX = ((y - centerY) / centerY) * -maxTilt;
                    const rotateY = ((x - centerX) / centerX) * maxTilt;

                    card.style.setProperty('--mouse-x', `${x}px`);
                    card.style.setProperty('--mouse-y', `${y}px`);
                    card.style.transform = `perspective(1100px) rotateX(${rotateX.toFixed(2)}deg) rotateY(${rotateY.toFixed(2)}deg) translateY(-8px) scale(1.015)`;
                });

                card.addEventListener('mouseleave', () => {
                    card.style.transform = '';
                });
            });
        };

        init3DTilt('.tt-product-card', 5.5);
        init3DTilt('.salon-product-card', 5.5);
        init3DTilt('.dept-luxury-card', 5.5);
        init3DTilt('.lux-3d-tilt', 6);
    }

    // 4. Subtle Hero Parallax
    if (!prefersReducedMotion && !isTouchDevice) {
        const heroTrack = document.querySelector('.hero-slider-track');
        if (heroTrack) {
            window.addEventListener('scroll', () => {
                const y = window.scrollY;
                if (y < 700) {
                    const activeSlide = heroTrack.querySelector('.hero-slide-item.active');
                    if (activeSlide) {
                        activeSlide.style.backgroundPositionY = `calc(50% + ${Math.round(y * 0.18)}px)`;
                    }
                }
            }, { passive: true });
        }
    }

    // 5. Lazy-Loaded Image Smooth Fade-In (Never blocks already-loaded images)
    document.querySelectorAll('img[loading="lazy"]').forEach((img) => {
        if (img.complete) {
            img.classList.add('lux-img-loaded');
        } else {
            img.classList.add('lux-img-pending');
            img.addEventListener('load', () => {
                img.classList.remove('lux-img-pending');
                img.classList.add('lux-img-loaded');
            }, { once: true });
            img.addEventListener('error', () => {
                img.classList.remove('lux-img-pending');
                img.classList.add('lux-img-loaded');
            }, { once: true });
        }
    });
})();
