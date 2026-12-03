<?php
require_once dirname(__DIR__, 2) . '/config/app.php';
$clientConfig = file_exists(dirname(__DIR__, 2) . '/config/client.php') 
    ? require dirname(__DIR__, 2) . '/config/client.php' 
    : [];

$social = $clientConfig['social'] ?? [];
?>

<!-- ==============================================================================
     PREMIUM LUXURY FOOTER (THREAD & TALE)
     ============================================================================== -->
<link rel="stylesheet" href="<?= asset('assets/css/dark-mode-repair.css') ?>">
<footer class="tt-master-footer">
    <div class="tt-footer-wrap">
        <div class="tt-footer-main-grid">
            
            <!-- Column 1: Brand Identity & Social Channels -->
            <div class="tt-fcol tt-fcol-brand">
                <div class="tt-fbrand-header">
                    <img src="<?= asset('assets/images/logo.jpg') ?>" alt="Thread &amp; Tale" class="tt-fbrand-logo">
                    <div>
                        <div class="tt-fbrand-name">Thread &amp; Tale</div>
                        <div class="tt-fbrand-sub">Haute Couture &bull; Heritage 2026</div>
                    </div>
                </div>
                <p class="tt-fbrand-desc">
                    Artisanal Indian luxury fashion, royal Patola silk weaves, bespoke blazers, and festive couture. Preserving centuries of handloom heritage for the discerning patron.
                </p>
                <div class="tt-fsocial-row">
                    <a href="https://instagram.com" target="_blank" rel="noopener" aria-label="Instagram"><i class="fab fa-instagram"></i></a>
                    <a href="https://facebook.com" target="_blank" rel="noopener" aria-label="Facebook"><i class="fab fa-facebook-f"></i></a>
                    <a href="https://twitter.com" target="_blank" rel="noopener" aria-label="Twitter"><i class="fab fa-twitter"></i></a>
                    <a href="https://pinterest.com" target="_blank" rel="noopener" aria-label="Pinterest"><i class="fab fa-pinterest-p"></i></a>
                    <a href="https://wa.me/919876543210" target="_blank" rel="noopener" aria-label="WhatsApp Concierge"><i class="fab fa-whatsapp"></i></a>
                </div>
            </div>

            <!-- Column 2: Quick Links & Heritage Navigation -->
            <div class="tt-fcol tt-fcol-links">
                <h4 class="tt-fcol-heading">Atelier Curation</h4>
                <ul class="tt-flinks-list">
                    <li><a href="<?= base_url('client/index.php') ?>"><i class="fas fa-chevron-right"></i> Home Atelier</a></li>
                    <li><a href="<?= base_url('client/about.php') ?>"><i class="fas fa-chevron-right"></i> Our Brand Story</a></li>
                    <li><a href="<?= base_url('client/products.php') ?>"><i class="fas fa-chevron-right"></i> All Collections</a></li>
                    <li><a href="<?= base_url('client/contact.php') ?>" class="tt-highlight-link"><i class="fas fa-envelope-open-text"></i> Contact Us (Concierge)</a></li>
                    <li><a href="<?= base_url('client/cart.php') ?>"><i class="fas fa-chevron-right"></i> Shopping Bag</a></li>
                    <li><a href="<?= base_url('client/profile.php') ?>"><i class="fas fa-chevron-right"></i> Patron Account</a></li>
                </ul>
            </div>

            <!-- Column 3: Haute Categories -->
            <div class="tt-fcol tt-fcol-categories">
                <h4 class="tt-fcol-heading">Haute Departments</h4>
                <ul class="tt-flinks-list">
                    <li><a href="<?= base_url('client/category.php?slug=men') ?>"><i class="fas fa-chevron-right"></i> Men's Formal Suits</a></li>
                    <li><a href="<?= base_url('client/category.php?slug=women') ?>"><i class="fas fa-chevron-right"></i> Women's Traditional Wear</a></li>
                    <li><a href="<?= base_url('client/category.php?slug=child') ?>"><i class="fas fa-chevron-right"></i> Child &amp; Kids Festive Wear</a></li>
                    <li><a href="<?= base_url('client/products.php?filter=trending') ?>"><i class="fas fa-chevron-right"></i> Trending Masterpieces</a></li>
                    <li><a href="<?= base_url('client/products.php?filter=new') ?>"><i class="fas fa-chevron-right"></i> Autumn / Winter 2026</a></li>
                </ul>
            </div>

            <!-- Column 4: Client Services & Legal -->
            <div class="tt-fcol tt-fcol-support">
                <h4 class="tt-fcol-heading">Client Services</h4>
                <ul class="tt-flinks-list">
                    <li><a href="<?= base_url('client/contact.php') ?>"><i class="fas fa-concierge-bell"></i> Bespoke Consultation</a></li>
                    <li><a href="<?= base_url('client/size-guide.php') ?>"><i class="fas fa-chevron-right"></i> Bespoke Size Guide</a></li>
                    <li><a href="<?= base_url('client/shipping-returns.php') ?>"><i class="fas fa-chevron-right"></i> Insured Delivery &amp; Returns</a></li>
                    <li><a href="<?= base_url('client/track-order.php') ?>"><i class="fas fa-chevron-right"></i> Track Your Order</a></li>
                    <li><a href="<?= base_url('client/privacy.php') ?>"><i class="fas fa-chevron-right"></i> Privacy Policy</a></li>
                    <li><a href="<?= base_url('client/terms.php') ?>"><i class="fas fa-chevron-right"></i> Terms &amp; Conditions</a></li>
                </ul>
            </div>

            <!-- Column 5: Direct Contact & Newsletter Subscription -->
            <div class="tt-fcol tt-fcol-contact">
                <h4 class="tt-fcol-heading">Contact Concierge</h4>
                <div class="tt-contact-entries">
                    <div class="tt-contact-line">
                        <i class="fas fa-envelope"></i>
                        <a href="mailto:threadtale280@gmail.com">threadtale280@gmail.com</a>
                    </div>
                    <div class="tt-contact-line">
                        <i class="fas fa-phone-alt"></i>
                        <a href="tel:+919876543210">+91 (02846) 222-000</a>
                    </div>
                    <div class="tt-contact-line">
                        <i class="fas fa-map-marker-alt"></i>
                        <span>Heritage Atelier &bull; Sihor, Bhavnagar, Gujarat</span>
                    </div>
                </div>

                <div class="tt-fnewsletter-box">
                    <div class="tt-newsletter-desc">Subscribe to receive private salon invitations and runway previews.</div>
                    <form class="tt-newsletter-form" onsubmit="event.preventDefault(); alert('✨ Welcome to the Thread & Tale Royal Circle! Your private salon invitation will arrive shortly.'); this.reset();">
                        <input type="email" placeholder="Enter patron email address..." required aria-label="Patron email">
                        <button type="submit" aria-label="Join Royal Circle"><i class="fas fa-arrow-right"></i></button>
                    </form>
                </div>
            </div>

        </div>

        <!-- Footer Bottom Bar -->
        <div class="tt-footer-bottom-row">
            <div class="tt-copyright-text">
                &copy; <?= date('Y') ?> Thread &amp; Tale Haute Couture. All rights reserved. &bull; Authentic Heritage Textiles
            </div>
            <div class="tt-payment-badges">
                <i class="fab fa-cc-visa" title="Visa"></i>
                <i class="fab fa-cc-mastercard" title="Mastercard"></i>
                <i class="fab fa-cc-amex" title="American Express"></i>
                <i class="fas fa-shield-alt" style="font-size: 1.1rem; color: #ECC880;" title="256-Bit SSL Insured"></i>
            </div>
            <div class="tt-powered-by">
                Powered by &mdash; <strong class="tt-kunj-credit">kunjKhatri</strong>
            </div>
        </div>
    </div>
</footer>

<style>
/* ==============================================================================
   MASTER LUXURY FOOTER CSS (LIGHT & DARK THEME COMPLIANT)
   ============================================================================== */
.tt-master-footer {
    background: linear-gradient(180deg, #171513 0%, #241C17 100%) !important;
    border-top: 1px solid rgba(214, 183, 122, 0.3) !important;
    color: #E9DFD0 !important;
    padding: 4rem 0 2.25rem !important;
    margin-top: 4.5rem !important;
    font-family: 'Inter', sans-serif !important;
    position: relative;
}

[data-theme="light"] .tt-master-footer {
    background: linear-gradient(180deg, #30251F 0%, #171513 100%) !important;
    color: #F8F5EF !important;
}

.tt-footer-wrap {
    max-width: 1440px;
    margin: 0 auto;
    padding: 0 2rem;
}

.tt-footer-main-grid {
    display: grid;
    grid-template-columns: 1.4fr 1fr 1.1fr 1.1fr 1.4fr;
    gap: 2.5rem;
    margin-bottom: 3rem;
    align-items: start;
}

/* Links Lists */
.tt-flinks-list {
    list-style: none;
    margin: 0;
    padding: 0;
    display: flex;
    flex-direction: column;
    gap: 0.75rem;
}
.tt-flinks-list li a {
    color: #B5A595;
    text-decoration: none;
    font-size: 0.85rem;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all 0.2s ease;
}
.tt-flinks-list li a i {
    font-size: 0.65rem;
    color: #C5A059;
    transition: transform 0.2s;
}
.tt-flinks-list li a:hover {
    color: #ECC880;
    transform: translateX(3px);
}
.tt-flinks-list li a:hover i {
    transform: translateX(2px);
}
.tt-flinks-list li a.tt-highlight-link {
    color: #ECC880;
    font-weight: 700;
}
.tt-flinks-list li a.tt-highlight-link i {
    font-size: 0.85rem;
}

/* Brand */
.tt-fbrand-header {
    display: flex;
    align-items: center;
    gap: 12px;
    margin-bottom: 1.15rem;
}
.tt-fbrand-logo {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    border: 1.5px solid #D6AC63;
    object-fit: cover;
}
.tt-fbrand-name {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 1.45rem;
    font-weight: 600;
    color: #FAF5EE;
    letter-spacing: 0.04em;
    line-height: 1.1;
}
.tt-fbrand-sub {
    font-size: 0.68rem;
    color: #D6AC63;
    letter-spacing: 0.16em;
    text-transform: uppercase;
    font-weight: 600;
}
.tt-fbrand-desc {
    font-size: 0.85rem;
    line-height: 1.75;
    color: #B5A595;
    margin-bottom: 1.5rem;
    max-width: 420px;
}
.tt-fsocial-row {
    display: flex;
    align-items: center;
    gap: 12px;
}
.tt-fsocial-row a {
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(214, 172, 99, 0.25);
    color: #E2D9CF;
    display: flex;
    align-items: center;
    justify-content: center;
    text-decoration: none;
    font-size: 0.85rem;
    transition: all 0.25s;
}
.tt-fsocial-row a:hover {
    background: #D6AC63;
    color: #140E0A;
    border-color: #D6AC63;
    transform: translateY(-2px);
}

/* Contact / Atelier Column */
.tt-fcol-heading {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 1.15rem;
    font-weight: 600;
    color: #FAF5EE;
    letter-spacing: 0.05em;
    margin: 0 0 1.25rem;
}
.tt-contact-entries {
    display: flex;
    flex-direction: column;
    gap: 0.85rem;
    margin-bottom: 1.5rem;
}
.tt-contact-line {
    display: flex;
    align-items: center;
    gap: 10px;
    font-size: 0.85rem;
    color: #CFC3B5;
}
.tt-contact-line i {
    color: #D6AC63;
    width: 18px;
    font-size: 0.95rem;
    flex-shrink: 0;
}
.tt-contact-line a {
    color: #CFC3B5;
    text-decoration: none;
    transition: color 0.2s;
}
.tt-contact-line a:hover {
    color: #ECC880;
    text-decoration: underline;
}
.tt-flegal-links {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.76rem;
    color: #8B7968;
}
.tt-flegal-links a {
    color: #8B7968;
    text-decoration: none;
    transition: color 0.2s;
}
.tt-flegal-links a:hover {
    color: #D6AC63;
}
.tt-fdot {
    color: rgba(214, 172, 99, 0.4);
}

/* Newsletter Column */
.tt-newsletter-desc {
    font-size: 0.85rem;
    line-height: 1.7;
    color: #B5A595;
    margin-bottom: 1.25rem;
}
.tt-newsletter-form {
    display: flex;
    align-items: center;
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(214, 172, 99, 0.35);
    border-radius: 50px;
    padding: 4px 6px 4px 18px;
    transition: all 0.25s;
}
.tt-newsletter-form:focus-within {
    border-color: #D6AC63;
    box-shadow: 0 0 0 3px rgba(214, 172, 99, 0.2);
}
.tt-newsletter-form input {
    flex: 1;
    background: transparent;
    border: none;
    color: #FAF5EE;
    font-size: 0.82rem;
    outline: none;
}
.tt-newsletter-form input::placeholder {
    color: #8B7968;
}
.tt-newsletter-form button {
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: #D6AC63;
    border: none;
    color: #140E0A;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    font-size: 0.85rem;
    transition: all 0.2s;
}
.tt-newsletter-form button:hover {
    background: #ECC880;
    transform: scale(1.05);
}

/* Footer Bottom Bar */
.tt-footer-bottom-row {
    border-top: 1px solid rgba(214, 172, 99, 0.2);
    padding-top: 1.85rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 1.25rem;
    font-size: 0.8rem;
    color: #9C8C7D;
}
.tt-copyright-text {
    color: #B5A595;
}
.tt-powered-by {
    color: #CFC3B5;
    font-size: 0.82rem;
    letter-spacing: 0.03em;
}
.tt-kunj-credit {
    color: #ECC880;
    font-weight: 700;
    text-shadow: 0 0 10px rgba(236, 200, 128, 0.3);
}
.tt-payment-badges {
    display: flex;
    align-items: center;
    gap: 14px;
    font-size: 1.35rem;
    color: #D6AC63;
}

/* Footer Media Queries */
@media (max-width: 1200px) {
    .tt-footer-main-grid {
        grid-template-columns: 1.4fr 1fr 1fr 1.2fr;
        gap: 2rem;
    }
    .tt-fcol-categories {
        display: none;
    }
}
@media (max-width: 900px) {
    .tt-footer-main-grid {
        grid-template-columns: 1fr 1fr;
        gap: 2rem;
    }
    .tt-fcol-brand, .tt-fcol-contact {
        grid-column: span 2;
    }
}
@media (max-width: 576px) {
    .tt-footer-main-grid {
        grid-template-columns: 1fr;
        gap: 2rem;
    }
    .tt-fcol-brand, .tt-fcol-contact {
        grid-column: span 1;
    }
    .tt-footer-bottom-row {
        flex-direction: column;
        align-items: center;
        text-align: center;
        gap: 1rem;
    }
}
</style>

<?php
// Include Authentication Modals (Preserving existing Login, Register, OTP endpoints)
require_once __DIR__ . '/auth_modal.php';
?>

<!-- Central Luxury Theme Interactive Script -->
<script src="<?= asset('assets/js/theme-luxury.js') ?>"></script>
<script src="<?= asset('assets/js/luxury-3d.js') ?>"></script>
<script src="<?= asset('assets/js/tt-motion.js') ?>" defer></script>
<script src="<?= asset('assets/js/tt-search.js') ?>" defer></script>

<!-- ==============================================================================
     INTERACTIVE LOGOUT CONFIRMATION MODAL & REAL-TIME WEBSOCKET AUTO-REFRESH
     ============================================================================== -->
<div id="ttLogoutConfirmModal" style="display: none; position: fixed; inset: 0; background: rgba(18, 12, 8, 0.82); backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px); z-index: 999999; align-items: center; justify-content: center; padding: 20px;">
    <div style="background: #FFFFFF; border: 2px solid #C5A059; border-radius: 28px; padding: 2.75rem 2.25rem; max-width: 480px; width: 100%; text-align: center; box-shadow: 0 30px 80px rgba(0,0,0,0.5); animation: scaleUpLogout 0.35s cubic-bezier(0.16, 1, 0.3, 1); color: #1A120B;">
        <div style="width: 72px; height: 72px; border-radius: 50%; background: rgba(239, 68, 68, 0.12); border: 2px solid #EF4444; color: #EF4444; display: flex; align-items: center; justify-content: center; font-size: 2rem; margin: 0 auto 1.25rem;">
            <i class="fas fa-sign-out-alt"></i>
        </div>
        <h3 style="font-family: 'Playfair Display', Georgia, serif; font-size: 1.75rem; color: #1A120B; margin: 0 0 0.5rem 0; font-weight: 700;">Are you sure you want to log out?</h3>
        <p style="color: #6B5B4E; font-size: 0.95rem; line-height: 1.6; margin: 0 0 2rem 0;">
            Signing out will securely close your active session. A confirmation email will be dispatched to your registered email address.
        </p>
        <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
            <button type="button" onclick="executeAtelierLogout()" style="padding: 12px 26px; border-radius: 50px; background: linear-gradient(135deg, #EF4444 0%, #DC2626 100%); color: #FFFFFF; border: none; font-weight: 700; font-size: 0.92rem; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 15px rgba(239, 68, 68, 0.35);">
                <i class="fas fa-check"></i> Yes, Log Out
            </button>
            <button type="button" onclick="cancelAtelierLogout()" style="padding: 12px 26px; border-radius: 50px; background: #FAF5EE; color: #1A120B; border: 1.5px solid #C5A059; font-weight: 700; font-size: 0.92rem; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                <i class="fas fa-times"></i> No, Return to Store
            </button>
        </div>
    </div>
</div>

<style>
@keyframes scaleUpLogout {
    from { opacity: 0; transform: scale(0.92) translateY(15px); }
    to { opacity: 1; transform: scale(1) translateY(0); }
}
[data-theme="dark"] #ttLogoutConfirmModal > div {
    background: #1A120B !important;
    color: #FAF5EE !important;
    border-color: #D4AF37 !important;
}
[data-theme="dark"] #ttLogoutConfirmModal h3 {
    color: #FAF5EE !important;
}
[data-theme="dark"] #ttLogoutConfirmModal p {
    color: #D4C7B8 !important;
}
[data-theme="dark"] #ttLogoutConfirmModal button:last-child {
    background: #251B12 !important;
    color: #FAF5EE !important;
    border-color: #D4AF37 !important;
}
</style>

<script>
// Interactive Logout Confirmation Modal Control
function confirmAtelierLogout() {
    var modal = document.getElementById('ttLogoutConfirmModal');
    if (modal) modal.style.display = 'flex';
}

function cancelAtelierLogout() {
    var modal = document.getElementById('ttLogoutConfirmModal');
    if (modal) modal.style.display = 'none';
    if (!window.location.pathname.endsWith('index.php') && !window.location.pathname.endsWith('/')) {
        window.location.href = "<?= base_url('client/index.php') ?>";
    }
}

function executeAtelierLogout() {
    window.__isExplicitLogout = true;
    try {
        localStorage.removeItem('tt_user_email');
        localStorage.removeItem('tt_user_uid');
        localStorage.removeItem('tt_active_cart_user');
        localStorage.removeItem('tt_saved_credentials');
        localStorage.removeItem('tt_shopping_cart');
        localStorage.removeItem('tt_cart_checkout_data');
        sessionStorage.clear();
        document.cookie = "tt_user_rm=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
        document.cookie = "tt_user_active_email=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
    } catch(e) {}
    window.location.href = "<?= base_url('client/logout.php') ?>";
}

// Global Auto-Logout on Explicit Confirmation Only
// (Normal page reloads or tab navigation will NOT log out the user)

// Unified Native WebSocket Client with Lifecycle States & Exponential Backoff
(function initGlobalAutoRefreshWebSocket() {
    if (window.TTWebSocket) return;

    var ws = null;
    var state = 'DISCONNECTED';
    var retryCount = 0;
    var maxRetries = 3;
    var reconnectTimer = null;
    var isClosingExplicitly = false;
    var listeners = [];

    function getWsUrl() {
        var host = window.location.hostname || 'localhost';
        var port = (window.location.port === '8080' || window.location.port === '80' || !window.location.port) ? '5000' : window.location.port;
        var wsProtocol = window.location.protocol === 'https:' ? 'wss://' : 'ws://';
        return wsProtocol + host + ':' + port + '/ws';
    }

    function setState(nextState) {
        state = nextState;
    }

    function connect() {
        if (ws && (ws.readyState === WebSocket.OPEN || ws.readyState === WebSocket.CONNECTING)) {
            return;
        }
        isClosingExplicitly = false;
        setState(retryCount > 0 ? 'RECONNECTING' : 'CONNECTING');

        try {
            ws = new WebSocket(getWsUrl());

            ws.onopen = function() {
                retryCount = 0;
                setState('CONNECTED');
                if (reconnectTimer) {
                    clearTimeout(reconnectTimer);
                    reconnectTimer = null;
                }
            };

            ws.onmessage = function(event) {
                try {
                    var data = JSON.parse(event.data);
                    listeners.forEach(function(fn) {
                        try { fn(data); } catch(err) {}
                    });
                    if (data && (data.type === 'PRODUCT_UPDATE' || data.type === 'CATEGORY_UPDATED')) {
                        if (window.location.pathname.indexOf('checkout.php') === -1) {
                            console.log('[WebSocket Update]', data.type);
                        }
                    }
                } catch(e) {}
            };

            ws.onerror = function() {
                setState('ERROR');
            };

            ws.onclose = function() {
                ws = null;
                if (isClosingExplicitly) {
                    setState('DISCONNECTED');
                    return;
                }
                if (retryCount < maxRetries) {
                    var delay = Math.min(30000, 2000 * Math.pow(2, retryCount));
                    retryCount++;
                    setState('RECONNECTING');
                    if (!reconnectTimer) {
                        reconnectTimer = setTimeout(function() {
                            reconnectTimer = null;
                            connect();
                        }, delay);
                    }
                } else {
                    setState('DISCONNECTED');
                }
            };
        } catch(e) {
            setState('ERROR');
        }
    }

    window.TTWebSocket = {
        getState: function() { return state; },
        subscribe: function(fn) {
            if (typeof fn === 'function' && listeners.indexOf(fn) === -1) {
                listeners.push(fn);
            }
        },
        close: function() {
            isClosingExplicitly = true;
            if (reconnectTimer) {
                clearTimeout(reconnectTimer);
                reconnectTimer = null;
            }
            if (ws) {
                try { ws.close(); } catch(e) {}
                ws = null;
            }
            setState('DISCONNECTED');
        }
    };

    window.addEventListener('pagehide', function() {
        if (window.TTWebSocket) window.TTWebSocket.close();
    });

    // Defer socket handshake slightly so critical HTML/CSS/images render first
    if (document.readyState === 'complete') {
        setTimeout(connect, 150);
    } else {
        window.addEventListener('load', function() { setTimeout(connect, 150); }, { once: true });
    }
})();
</script>
