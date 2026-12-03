/**
 * Thread & Tale — Client Motion & Sticky Scroll Controller
 * Strictly additive: passive scroll tracking, IntersectionObserver reveals,
 * and cart/wishlist micro-interaction triggers without altering business logic.
 */
(function () {
    'use strict';

    if (window.__ttClientMotionInitialized) return;
    window.__ttClientMotionInitialized = true;

    const prefersReducedMotion = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

    function initStickyHeaderAndProgress() {
        const header = document.getElementById('mainHeaderElement');
        if (!header && prefersReducedMotion) return;

        let progressBar = null;
        if (!prefersReducedMotion) {
            progressBar = document.createElement('div');
            progressBar.className = 'tt-scroll-progress-bar';
            progressBar.setAttribute('aria-hidden', 'true');
            document.body.appendChild(progressBar);
        }

        let ticking = false;
        const updateOnFrame = () => {
            ticking = false;
            const y = window.scrollY || window.pageYOffset || 0;

            if (header) {
                const scrolled = y > 24;
                header.classList.toggle('tt-header-scrolled', scrolled);
                header.classList.toggle('is-scrolled', scrolled);
            }

            if (progressBar) {
                const docHeight = Math.max(1, document.documentElement.scrollHeight - window.innerHeight);
                const ratio = Math.min(1, Math.max(0, y / docHeight));
                progressBar.style.transform = 'scaleX(' + ratio.toFixed(4) + ')';
            }
        };

        const onScroll = () => {
            if (!ticking) {
                ticking = true;
                window.requestAnimationFrame(updateOnFrame);
            }
        };

        window.addEventListener('scroll', onScroll, { passive: true });
        updateOnFrame();
    }

    function initScrollReveals() {
        const targets = document.querySelectorAll(
            '.tt-product-card, .category-card-item, .trust-card, .lux-glass-card, .order-card, .track-card'
        );
        if (!targets.length) return;

        if (prefersReducedMotion || !('IntersectionObserver' in window)) {
            targets.forEach((el) => {
                el.classList.add('tt-in-view');
            });
            return;
        }

        const observer = new IntersectionObserver((entries, obs) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('tt-in-view');
                    obs.unobserve(entry.target);
                }
            });
        }, { threshold: 0.06, rootMargin: '0px 0px -24px 0px' });

        targets.forEach((el, idx) => {
            const rect = el.getBoundingClientRect();
            if (rect.top < window.innerHeight * 0.92) {
                el.classList.add('tt-in-view');
                return;
            }
            el.style.setProperty('--tt-delay', ((idx % 4) * 55) + 'ms');
            el.classList.add('tt-motion-reveal');
            observer.observe(el);
        });
    }

    function watchBadgePop(badgeId, iconWrapperId, bounceClass) {
        if (prefersReducedMotion || !('MutationObserver' in window)) return;
        const badge = document.getElementById(badgeId);
        if (!badge) return;
        const iconWrap = iconWrapperId ? document.getElementById(iconWrapperId) : null;

        let lastText = badge.textContent;
        const obs = new MutationObserver(() => {
            if (badge.textContent !== lastText) {
                lastText = badge.textContent;
                badge.classList.remove('tt-badge-pop');
                void badge.offsetWidth;
                badge.classList.add('tt-badge-pop');

                if (iconWrap && bounceClass) {
                    iconWrap.classList.remove(bounceClass);
                    void iconWrap.offsetWidth;
                    iconWrap.classList.add(bounceClass);
                }
            }
        });

        obs.observe(badge, { childList: true, characterData: true, subtree: true });
    }

    function initMicroInteractions() {
        if (prefersReducedMotion) return;

        document.addEventListener('click', (e) => {
            const wlBtn = e.target.closest('.tt-wishlist-btn');
            if (wlBtn) {
                wlBtn.classList.remove('tt-heart-burst');
                void wlBtn.offsetWidth;
                wlBtn.classList.add('tt-heart-burst');
            }
        }, { passive: true });

        watchBadgePop('headerCartCount', 'headerCartIconWrap', 'tt-basket-bounce');
        watchBadgePop('headerWishlistCount', 'headerWishlistIconWrap', 'tt-basket-bounce');
    }

    function boot() {
        initStickyHeaderAndProgress();
        initScrollReveals();
        initMicroInteractions();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot, { once: true });
    } else {
        boot();
    }
})();
