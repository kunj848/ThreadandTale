/* ==============================================================================
   Thread & Tale - 3D Interactive & Smooth Transitions Engine
   - 3D Tilt Parallax on Hero, Cards & Banners
   - Light & Dark Theme System
   - Smooth entrance reveals
   ============================================================================== */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Theme Management (Light & Dark Mode)
    const themeBtn = document.getElementById('themeToggleBtn');
    const themeIcon = document.getElementById('themeToggleIcon');

    function updateThemeUI(theme) {
        if (!themeIcon) return;
        if (theme === 'dark') {
            themeIcon.className = 'fas fa-sun';
            themeIcon.style.color = '#F5B041';
        } else {
            themeIcon.className = 'fas fa-moon';
            themeIcon.style.color = '';
        }
    }

    function toggleTheme() {
        const cur = document.documentElement.getAttribute('data-theme') || 'light';
        const next = cur === 'dark' ? 'light' : 'dark';
        document.documentElement.setAttribute('data-theme', next);
        localStorage.setItem('tt_theme', next);
        updateThemeUI(next);
    }

    if (themeBtn) {
        themeBtn.addEventListener('click', toggleTheme);
    }

    const savedTheme = localStorage.getItem('tt_theme') || 
        (window.matchMedia && window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
    document.documentElement.setAttribute('data-theme', savedTheme);
    updateThemeUI(savedTheme);

    // 2. 3D Tilt Effect on Product Cards & Hero Elements
    const tiltCards = document.querySelectorAll('.stylekart-card, .hero-subcard, .category-pill-card');

    tiltCards.forEach(card => {
        card.addEventListener('mousemove', (e) => {
            const rect = card.getBoundingClientRect();
            const x = e.clientX - rect.left;
            const y = e.clientY - rect.top;
            const centerX = rect.width / 2;
            const centerY = rect.height / 2;

            const rotateX = ((y - centerY) / centerY) * -8;
            const rotateY = ((x - centerX) / centerX) * 8;

            card.style.transform = `perspective(1000px) rotateX(${rotateX}deg) rotateY(${rotateY}deg) translateY(-6px) scale3d(1.02, 1.02, 1.02)`;
        });

        card.addEventListener('mouseleave', () => {
            card.style.transform = 'perspective(1000px) rotateX(0deg) rotateY(0deg) translateY(0) scale3d(1, 1, 1)';
            card.style.transition = 'transform 0.4s ease';
        });

        card.addEventListener('mouseenter', () => {
            card.style.transition = 'none';
        });
    });

    // 3. 3D Parallax on Hero Center Model
    const heroBox = document.querySelector('.hero-box');
    const heroModel = document.querySelector('.hero-model-img');
    const goldArch = document.querySelector('.gold-arch-ring');
    const floatPill = document.querySelector('.hero-offer-floating-pill');

    if (heroBox && heroModel) {
        heroBox.addEventListener('mousemove', (e) => {
            const rect = heroBox.getBoundingClientRect();
            const x = (e.clientX - rect.left) / rect.width - 0.5;
            const y = (e.clientY - rect.top) / rect.height - 0.5;

            heroModel.style.transform = `translate3d(${x * 24}px, ${y * 18}px, 0) scale(1.03)`;
            if (goldArch) {
                goldArch.style.transform = `translate3d(${x * -16}px, ${y * -12}px, 0)`;
            }
            if (floatPill) {
                floatPill.style.transform = `translate3d(${x * 32}px, ${y * 24}px, 0)`;
            }
        });

        heroBox.addEventListener('mouseleave', () => {
            heroModel.style.transform = 'translate3d(0, 0, 0) scale(1)';
            heroModel.style.transition = 'transform 0.6s ease';
            if (goldArch) {
                goldArch.style.transform = 'translate3d(0, 0, 0)';
                goldArch.style.transition = 'transform 0.6s ease';
            }
            if (floatPill) {
                floatPill.style.transform = 'translate3d(0, 0, 0)';
                floatPill.style.transition = 'transform 0.6s ease';
            }
        });

        heroBox.addEventListener('mouseenter', () => {
            heroModel.style.transition = 'none';
            if (goldArch) goldArch.style.transition = 'none';
            if (floatPill) floatPill.style.transition = 'none';
        });
    }

    // 4. Smooth Add to Cart Counter & Feedback
    const cartBadge = document.getElementById('headerCartCount');
    const addBtns = document.querySelectorAll('.card-quick-add-btn');

    addBtns.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            if (cartBadge) {
                let count = parseInt(cartBadge.innerText || '0', 10);
                count += 1;
                cartBadge.innerText = count;
                cartBadge.style.transform = 'scale(1.4)';
                setTimeout(() => cartBadge.style.transform = 'scale(1)', 250);
            }

            btn.innerHTML = '<i class="fas fa-check"></i>';
            btn.style.background = '#10B981';

            setTimeout(() => {
                btn.innerHTML = '<i class="fas fa-shopping-cart"></i>';
                btn.style.background = '';
            }, 1800);
        });
    });

    // 5. Mobile Search and Drawer Navigation
    const mobileSearchToggle = document.getElementById('mobileSearchToggle');
    const mobileSearchBar = document.getElementById('mobileSearchBar');
    const mobileMenuToggle = document.getElementById('mobileMenuToggle');
    const mobileNavDrawer = document.getElementById('mobileNavDrawer');
    const drawerCloseBtn = document.getElementById('drawerCloseBtn');
    const drawerBackdrop = document.getElementById('drawerBackdrop');

    if (mobileSearchToggle && mobileSearchBar) {
        mobileSearchToggle.addEventListener('click', () => {
            mobileSearchBar.classList.toggle('active');
            if (mobileSearchBar.classList.contains('active')) {
                const inp = mobileSearchBar.querySelector('input');
                if (inp) inp.focus();
            }
        });
    }

    function openDrawer() {
        if (mobileNavDrawer) mobileNavDrawer.classList.add('active');
        if (drawerBackdrop) drawerBackdrop.classList.add('active');
        document.body.style.overflow = 'hidden';
    }

    function closeDrawer() {
        if (mobileNavDrawer) mobileNavDrawer.classList.remove('active');
        if (drawerBackdrop) drawerBackdrop.classList.remove('active');
        document.body.style.overflow = '';
    }

    if (mobileMenuToggle) mobileMenuToggle.addEventListener('click', openDrawer);
    if (drawerCloseBtn) drawerCloseBtn.addEventListener('click', closeDrawer);
    if (drawerBackdrop) drawerBackdrop.addEventListener('click', closeDrawer);
});

