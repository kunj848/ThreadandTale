/**
 * Thread & Tale — Admin Motion & Sticky Topbar Controller
 * Strictly additive: zero modifications to admin business logic or routes.
 */
(function () {
    'use strict';

    if (window.__ttAdminMotionInitialized) return;
    window.__ttAdminMotionInitialized = true;

    const prefersReducedMotion = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);

    function initStickyTopbarScrollState() {
        const topbar = document.querySelector('.admin-topbar');
        if (!topbar) return;

        let ticking = false;
        const update = () => {
            ticking = false;
            topbar.classList.toggle('tt-topbar-scrolled', (window.scrollY || window.pageYOffset || 0) > 12);
        };

        window.addEventListener('scroll', () => {
            if (!ticking) {
                ticking = true;
                window.requestAnimationFrame(update);
            }
        }, { passive: true });
        update();
    }

    function initAdminCardReveals() {
        const cards = document.querySelectorAll('.stat-glass-card, .dbm-card, .glass-panel, .metric-card');
        if (!cards.length) return;

        if (prefersReducedMotion || !('IntersectionObserver' in window)) {
            cards.forEach((c) => c.classList.add('tt-admin-visible'));
            return;
        }

        const obs = new IntersectionObserver((entries, observer) => {
            entries.forEach((entry) => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('tt-admin-visible');
                    observer.unobserve(entry.target);
                }
            });
        }, { threshold: 0.08 });

        cards.forEach((c, idx) => {
            const rect = c.getBoundingClientRect();
            if (rect.top < window.innerHeight * 0.92) {
                c.style.setProperty('--tt-admin-delay', ((idx % 5) * 45) + 'ms');
                c.classList.add('tt-admin-reveal');
                window.requestAnimationFrame(() => c.classList.add('tt-admin-visible'));
                return;
            }
            c.style.setProperty('--tt-admin-delay', ((idx % 5) * 45) + 'ms');
            c.classList.add('tt-admin-reveal');
            obs.observe(c);
        });
    }

    function initKpiCountUp() {
        if (prefersReducedMotion) return;
        const kpis = document.querySelectorAll('.stat-card-value, .dbm-card-value');
        if (!kpis.length) return;

        kpis.forEach((el) => {
            const rawText = (el.textContent || '').trim();
            const match = rawText.match(/^([^0-9\-]*)([\d,]+(?:\.\d+)?)(.*)$/);
            if (!match) return;

            const prefix = match[1] || '';
            const numStr = match[2];
            const suffix = match[3] || '';
            const target = parseFloat(numStr.replace(/,/g, ''));
            if (!isFinite(target) || target <= 0) return;

            const hasDecimals = numStr.includes('.');
            const decimalPlaces = hasDecimals ? (numStr.split('.')[1] || '').length : 0;
            const duration = 520;
            const start = performance.now();

            const tick = (now) => {
                const elapsed = now - start;
                const progress = Math.min(1, elapsed / duration);
                const eased = 1 - Math.pow(1 - progress, 3);
                const val = target * eased;

                if (progress < 1) {
                    const formatted = hasDecimals
                        ? val.toLocaleString(undefined, { minimumFractionDigits: decimalPlaces, maximumFractionDigits: decimalPlaces })
                        : Math.round(val).toLocaleString();
                    el.textContent = prefix + formatted + suffix;
                    window.requestAnimationFrame(tick);
                } else {
                    el.textContent = rawText;
                }
            };

            window.requestAnimationFrame(tick);
        });
    }

    function boot() {
        initStickyTopbarScrollState();
        initAdminCardReveals();
        initKpiCountUp();
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', boot, { once: true });
    } else {
        boot();
    }
})();
