/**
 * Thread & Tale - Client Interactive Experience
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Toast Notification Container
    let toastContainer = document.querySelector('.toast-container');
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.className = 'toast-container';
        toastContainer.style.cssText = 'position:fixed;bottom:2rem;right:2rem;z-index:9999;display:flex;flex-direction:column;gap:0.75rem;pointer-events:none;';
        document.body.appendChild(toastContainer);
    }

    function showToast(message, type = 'success') {
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.style.cssText = `
            background: #1C140E;
            color: #FFFFFF;
            padding: 0.85rem 1.5rem;
            border-radius: 50px;
            border: 1px solid #C5A059;
            box-shadow: 0 8px 24px rgba(0,0,0,0.25);
            font-size: 0.875rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.65rem;
            animation: slideUp 0.3s ease;
            pointer-events: auto;
        `;
        toast.innerHTML = `<span style="color:#C5A059;">✦</span> <span>${message}</span>`;
        toastContainer.appendChild(toast);

        setTimeout(() => {
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(10px)';
            toast.style.transition = 'all 0.3s ease';
            setTimeout(() => toast.remove(), 300);
        }, 3200);
    }

    // 2. Add to Bag Interactive Behavior
    const addBagButtons = document.querySelectorAll('.btn-add-bag');
    const cartBadge = document.querySelector('.nav-badge');

    addBagButtons.forEach(btn => {
        btn.addEventListener('click', (e) => {
            e.preventDefault();
            const productCard = btn.closest('.product-card');
            const productName = productCard ? productCard.querySelector('.product-title')?.innerText : 'Item';

            // Increment Cart Badge
            if (cartBadge) {
                let count = parseInt(cartBadge.innerText || '0', 10);
                count += 1;
                cartBadge.innerText = count;
                cartBadge.style.transform = 'scale(1.3)';
                setTimeout(() => cartBadge.style.transform = 'scale(1)', 200);
            }

            btn.innerHTML = '✓ Added to Bag';
            btn.style.background = '#C5A059';
            btn.style.color = '#120C08';

            showToast(`Added "${productName}" to your bag.`);

            setTimeout(() => {
                btn.innerHTML = 'Add to Bag';
                btn.style.background = '';
                btn.style.color = '';
            }, 2000);
        });
    });

    // 3. Wishlist Heart Toggle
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
                showToast('Saved to your wishlist.', 'info');
            } else {
                if (icon) {
                    icon.classList.remove('fas');
                    icon.classList.add('far');
                }
            }
        });
    });

    // 4. Newsletter Form Submit
    const newsletterForm = document.querySelector('.newsletter-form');
    if (newsletterForm) {
        newsletterForm.addEventListener('submit', (e) => {
            e.preventDefault();
            const input = newsletterForm.querySelector('input');
            if (input && input.value) {
                showToast('Thank you for subscribing to our story!');
                input.value = '';
            }
        });
    }
});
