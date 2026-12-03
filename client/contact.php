<?php
$pageTitle = "Atelier Concierge & Inquiries — Thread & Tale Haute Couture";
$activeNav = 'contact';
require_once __DIR__ . '/includes/header.php';
?>

<!-- ==============================================================================
     THREAD & TALE — LUXURY GLASSMORPHISM CONTACT ATELIER PAGE
     ============================================================================== -->
<style>
:root {
    --contact-glass-bg: rgba(20, 14, 10, 0.65);
    --contact-glass-border: rgba(197, 160, 89, 0.3);
    --contact-card-surface: rgba(255, 255, 255, 0.03);
    --contact-text-gold: #ECC880;
}
[data-theme="light"] {
    --contact-glass-bg: rgba(255, 255, 255, 0.75);
    --contact-glass-border: rgba(197, 160, 89, 0.35);
    --contact-card-surface: #FFFFFF;
    --contact-text-gold: #966C1E;
}

.contact-page-shell {
    min-height: 85vh;
    padding: 3.5rem 1.5rem 6rem;
    position: relative;
    overflow-x: hidden;
    background: radial-gradient(circle at 85% 15%, rgba(197, 160, 89, 0.07) 0%, transparent 60%),
                radial-gradient(circle at 15% 85%, rgba(182, 134, 32, 0.05) 0%, transparent 50%);
}

.contact-breadcrumb-bar {
    max-width: 1200px;
    margin: 0 auto 2.5rem;
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.84rem;
    color: var(--tt-text-muted);
}
.contact-breadcrumb-bar a {
    color: var(--tt-text-primary);
    text-decoration: none;
    transition: color 0.2s;
}
.contact-breadcrumb-bar a:hover {
    color: var(--contact-text-gold);
}

.contact-header-block {
    max-width: 720px;
    margin: 0 auto 3.5rem;
    text-align: center;
}
.contact-tag-pill {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    padding: 5px 16px;
    border-radius: 50px;
    background: rgba(197, 160, 89, 0.12);
    border: 1px solid rgba(197, 160, 89, 0.35);
    font-size: 0.76rem;
    font-weight: 700;
    color: var(--contact-text-gold);
    letter-spacing: 0.15em;
    text-transform: uppercase;
    margin-bottom: 1.15rem;
}
.contact-main-heading {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: clamp(2.2rem, 5vw, 3.2rem);
    color: var(--tt-text-primary);
    margin: 0 0 1rem;
    font-weight: 600;
    line-height: 1.15;
}
.contact-main-heading em {
    font-style: italic;
    color: var(--contact-text-gold);
}
.contact-sub-desc {
    color: var(--tt-text-secondary);
    font-size: 0.96rem;
    line-height: 1.7;
    margin: 0;
}

/* Glassmorphism Main Grid Layout */
.contact-grid-container {
    max-width: 1200px;
    margin: 0 auto;
    display: grid;
    grid-template-columns: 1.1fr 1.4fr;
    gap: 2.5rem;
    align-items: start;
}

/* 1. Left Contact Information Card */
.contact-info-glass-card {
    background: var(--contact-glass-bg);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border: 1.5px solid var(--contact-glass-border);
    border-radius: 24px;
    padding: 2.5rem 2rem;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
    position: relative;
    overflow: hidden;
}
.contact-info-glass-card::before {
    content: '';
    position: absolute;
    top: 0;
    right: 0;
    width: 200px;
    height: 200px;
    background: radial-gradient(circle, rgba(197, 160, 89, 0.12) 0%, transparent 70%);
    pointer-events: none;
}
.info-card-title {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 1.5rem;
    font-weight: 600;
    color: var(--tt-text-primary);
    margin: 0 0 0.5rem;
}
.info-card-sub {
    font-size: 0.85rem;
    color: var(--tt-text-muted);
    margin-bottom: 2rem;
}

.contact-channels-list {
    display: flex;
    flex-direction: column;
    gap: 1.6rem;
}
.contact-channel-item {
    display: flex;
    align-items: flex-start;
    gap: 14px;
}
.channel-icon-circle {
    width: 44px;
    height: 44px;
    border-radius: 50%;
    background: rgba(197, 160, 89, 0.14);
    border: 1px solid rgba(197, 160, 89, 0.4);
    color: var(--contact-text-gold);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.1rem;
    flex-shrink: 0;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.15);
}
.channel-text-wrap {
    flex: 1;
}
.channel-label {
    font-size: 0.72rem;
    text-transform: uppercase;
    letter-spacing: 0.12em;
    color: var(--contact-text-gold);
    font-weight: 700;
    margin-bottom: 3px;
}
.channel-value {
    font-size: 0.92rem;
    color: var(--tt-text-primary);
    font-weight: 500;
    line-height: 1.5;
}
.channel-value a {
    color: var(--tt-text-primary);
    text-decoration: none;
    transition: color 0.2s;
}
.channel-value a:hover {
    color: var(--contact-text-gold);
    text-decoration: underline;
}

/* WhatsApp Stylist Action Box */
.stylist-action-box {
    margin-top: 2.25rem;
    padding-top: 2rem;
    border-top: 1px solid rgba(197, 160, 89, 0.2);
}
.whatsapp-stylist-btn {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 12px 24px;
    border-radius: 50px;
    background: linear-gradient(135deg, #10B981 0%, #059669 100%);
    color: #FFFFFF;
    font-weight: 700;
    font-size: 0.88rem;
    text-decoration: none;
    box-shadow: 0 6px 20px rgba(16, 185, 129, 0.3);
    transition: transform 0.2s, box-shadow 0.2s;
}
.whatsapp-stylist-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 25px rgba(16, 185, 129, 0.45);
}

/* 2. Right Contact Us Glassmorphism Form Card */
.contact-form-glass-card {
    background: var(--contact-glass-bg);
    backdrop-filter: blur(20px);
    -webkit-backdrop-filter: blur(20px);
    border: 1.5px solid var(--contact-glass-border);
    border-radius: 24px;
    padding: 2.75rem 2.5rem;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
    position: relative;
}
.form-card-header {
    margin-bottom: 2rem;
}
.form-card-title {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 1.7rem;
    font-weight: 600;
    color: var(--tt-text-primary);
    margin: 0 0 0.4rem;
}
.form-card-desc {
    font-size: 0.88rem;
    color: var(--tt-text-muted);
    margin: 0;
}

.luxury-contact-form {
    display: flex;
    flex-direction: column;
    gap: 1.35rem;
}
.form-group-wrap {
    display: flex;
    flex-direction: column;
    gap: 6px;
}
.form-grid-2cols {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.25rem;
}
.luxury-label {
    font-size: 0.8rem;
    font-weight: 600;
    color: var(--tt-text-primary);
    display: flex;
    align-items: center;
    gap: 6px;
    letter-spacing: 0.02em;
}
.luxury-label .required-star {
    color: #EF4444;
}

.luxury-input-field,
.luxury-select-field,
.luxury-textarea-field {
    width: 100%;
    padding: 12px 16px;
    border-radius: 12px;
    background: var(--contact-card-surface);
    border: 1.5px solid var(--contact-glass-border);
    color: var(--tt-text-primary);
    font-family: inherit;
    font-size: 0.92rem;
    outline: none;
    transition: all 0.25s ease;
    box-sizing: border-box;
}
.luxury-input-field:focus,
.luxury-select-field:focus,
.luxury-textarea-field:focus {
    border-color: #ECC880;
    box-shadow: 0 0 0 3px rgba(197, 160, 89, 0.2);
    background: rgba(255, 255, 255, 0.06);
}
[data-theme="light"] .luxury-input-field,
[data-theme="light"] .luxury-select-field,
[data-theme="light"] .luxury-textarea-field {
    background: #FAF8F5;
}
.luxury-select-field option {
    background: #140E0A;
    color: #FAF5EE;
}
[data-theme="light"] .luxury-select-field option {
    background: #FFFFFF;
    color: #1A120B;
}

/* Submit Button */
.btn-submit-contact {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    padding: 14px 28px;
    border-radius: 50px;
    background: linear-gradient(135deg, #1A120B 0%, #2A1D13 100%);
    color: #ECC880;
    border: 1.5px solid #C5A059;
    font-family: inherit;
    font-size: 0.95rem;
    font-weight: 700;
    cursor: pointer;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.35);
    transition: all 0.25s ease;
    margin-top: 0.5rem;
}
[data-theme="light"] .btn-submit-contact {
    background: linear-gradient(135deg, #1A120B 0%, #2A1D13 100%);
    color: #ECC880;
}
.btn-submit-contact:hover:not(:disabled) {
    background: linear-gradient(135deg, #C5A059 0%, #B68620 100%);
    color: #140E0A;
    box-shadow: 0 10px 30px rgba(197, 160, 89, 0.4);
    transform: translateY(-2px);
}
.btn-submit-contact:disabled {
    opacity: 0.65;
    cursor: not-allowed;
}

/* Notification Banners */
.contact-status-alert {
    display: none;
    padding: 14px 18px;
    border-radius: 14px;
    font-size: 0.88rem;
    line-height: 1.5;
    margin-bottom: 1.25rem;
    animation: fadeInStatus 0.3s ease;
}
@keyframes fadeInStatus {
    from { opacity: 0; transform: translateY(-8px); }
    to { opacity: 1; transform: translateY(0); }
}
.contact-status-alert.success {
    background: rgba(16, 185, 129, 0.12);
    border: 1.5px solid #10B981;
    color: #10B981;
}
.contact-status-alert.error {
    background: rgba(239, 68, 68, 0.12);
    border: 1.5px solid #EF4444;
    color: #EF4444;
}

@media (max-width: 900px) {
    .contact-grid-container {
        grid-template-columns: 1fr;
    }
    .form-grid-2cols {
        grid-template-columns: 1fr;
    }
    .contact-form-glass-card {
        padding: 2rem 1.5rem;
    }
    .contact-info-glass-card {
        padding: 2rem 1.5rem;
    }
}
</style>

<div class="contact-page-shell">
    <div class="container">

        <!-- Breadcrumb Navigation -->
        <nav class="contact-breadcrumb-bar" aria-label="Breadcrumb">
            <a href="<?= base_url('client/index.php') ?>">Home</a>
            <span>/</span>
            <span style="color: var(--contact-text-gold); font-weight: 600;">Contact Concierge</span>
        </nav>

        <!-- Header Block -->
        <header class="contact-header-block">
            <div class="contact-tag-pill">
                <i class="fas fa-crown"></i> Client Concierge &bull; Private Atelier
            </div>
            <h1 class="contact-main-heading">
                Connect With Our <em>Atelier</em>
            </h1>
            <p class="contact-sub-desc">
                Have questions regarding your order status, bespoke bridal measurements, styling consultation, or custom craftsmanship? Our private advisors in Patan and Ahmedabad are at your service.
            </p>
        </header>

        <!-- Main Glassmorphism Grid Layout -->
        <div class="contact-grid-container">

            <!-- 1. Left Contact Information Card -->
            <div class="contact-info-glass-card">
                <h2 class="info-card-title">Atelier Headquarters</h2>
                <div class="info-card-sub">Flagship Salon &bull; Royal Heritage Weaves</div>

                <div class="contact-channels-list">
                    <!-- Location -->
                    <div class="contact-channel-item">
                        <div class="channel-icon-circle">
                            <i class="fas fa-map-marker-alt"></i>
                        </div>
                        <div class="channel-text-wrap">
                            <div class="channel-label">Bespoke Flagship Atelier</div>
                            <div class="channel-value">
                                Thread &amp; Tale Luxury Atelier, Sihor, Bhavnagar, Gujarat 364240, India
                            </div>
                        </div>
                    </div>

                    <!-- Email -->
                    <div class="contact-channel-item">
                        <div class="channel-icon-circle">
                            <i class="fas fa-envelope"></i>
                        </div>
                        <div class="channel-text-wrap">
                            <div class="channel-label">Direct Concierge Email</div>
                            <div class="channel-value">
                                <a href="mailto:threadtale280@gmail.com">threadtale280@gmail.com</a>
                                <div style="font-size: 0.8rem; color: var(--tt-text-muted); margin-top: 2px;">care@threadandtale.com</div>
                            </div>
                        </div>
                    </div>

                    <!-- Phone -->
                    <div class="contact-channel-item">
                        <div class="channel-icon-circle">
                            <i class="fas fa-phone-alt"></i>
                        </div>
                        <div class="channel-text-wrap">
                            <div class="channel-label">Direct Atelier Telephone</div>
                            <div class="channel-value">
                                <a href="tel:+919876543210">+91 (02846) 222-000</a>
                            </div>
                        </div>
                    </div>

                    <!-- Hours -->
                    <div class="contact-channel-item">
                        <div class="channel-icon-circle">
                            <i class="fas fa-clock"></i>
                        </div>
                        <div class="channel-text-wrap">
                            <div class="channel-label">Salon Working Hours</div>
                            <div class="channel-value">
                                <div>Mon &ndash; Sat: 10:00 AM &ndash; 8:00 PM IST</div>
                                <div style="color: var(--tt-text-muted); font-size: 0.82rem;">Sunday: 11:00 AM &ndash; 5:00 PM IST</div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Instant WhatsApp Stylist Chat -->
                <div class="stylist-action-box">
                    <div style="font-weight: 700; color: var(--tt-text-primary); font-size: 0.94rem; margin-bottom: 0.4rem;">
                        Instant Master Stylist Consultation
                    </div>
                    <p style="color: var(--tt-text-muted); font-size: 0.84rem; line-height: 1.5; margin: 0 0 1rem;">
                        Connect directly with our master draper for sizing guidance, blouse customization, or bespoke bridal inquiries.
                    </p>
                    <a href="https://wa.me/919876543210?text=Hello%20Thread%20%26%20Tale%20Atelier,%20I%20would%20like%20to%20inquire%20about%20your%20couture%20collection." target="_blank" rel="noopener" class="whatsapp-stylist-btn">
                        <i class="fab fa-whatsapp" style="font-size: 1.2rem;"></i> Chat on WhatsApp
                    </a>
                </div>
            </div>

            <!-- 2. Right Contact Us Glassmorphism Form Card -->
            <div class="contact-form-glass-card">
                <div class="form-card-header">
                    <h2 class="form-card-title">Send a Bespoke Inquiry</h2>
                    <p class="form-card-desc">Fill out your details below and our client advisory desk will respond within 4 business hours.</p>
                </div>

                <!-- Status Alert Box (AJAX Notifications) -->
                <div id="contactStatusAlert" class="contact-status-alert"></div>

                <form id="atelierContactForm" class="luxury-contact-form" onsubmit="handleContactSubmit(event)">
                    <!-- Anti-spam honeypot (hidden from real users) -->
                    <div style="display: none;">
                        <input type="text" name="website" tabindex="-1" autocomplete="off">
                    </div>

                    <!-- Full Name -->
                    <div class="form-group-wrap">
                        <label for="contactFullName" class="luxury-label">
                            Full Name <span class="required-star">*</span>
                        </label>
                        <input type="text" id="contactFullName" name="name" required placeholder="e.g. Radhika Sharma" class="luxury-input-field">
                    </div>

                    <!-- Email Address -->
                    <div class="form-group-wrap">
                        <label for="contactEmail" class="luxury-label">
                            Email Address <span class="required-star">*</span>
                        </label>
                        <input type="email" id="contactEmail" name="email" required placeholder="radhika@example.com" class="luxury-input-field">
                    </div>

                    <!-- Subject / Inquiry Reason -->
                    <div class="form-group-wrap">
                        <label for="contactSubject" class="luxury-label">
                            Subject / Inquiry Nature <span class="required-star">*</span>
                        </label>
                        <select id="contactSubject" name="subject" required class="luxury-select-field">
                            <option value="Bespoke Sizing & Customization">Bespoke Sizing &amp; Customization</option>
                            <option value="Order Status & Dispatch">Order Status &amp; Dispatch</option>
                            <option value="Bridal & Festive Consultation">Bridal &amp; Festive Consultation</option>
                            <option value="Return or Exchange Request">Return or Exchange Request</option>
                            <option value="Product Authenticity & Provenance">Product Authenticity &amp; Provenance</option>
                            <option value="General Inquiry">General Atelier Inquiry</option>
                        </select>
                    </div>

                    <!-- Message Body -->
                    <div class="form-group-wrap">
                        <label for="contactMessage" class="luxury-label">
                            Your Message / Details <span class="required-star">*</span>
                        </label>
                        <textarea id="contactMessage" name="message" rows="5" required placeholder="Describe your inquiry or order details in full so our client advisor can assist you seamlessly..." class="luxury-textarea-field"></textarea>
                    </div>

                    <!-- Submit Button -->
                    <button type="submit" id="contactSubmitBtn" class="btn-submit-contact">
                        <span id="btnSubmitText"><i class="fas fa-paper-plane" style="margin-right: 6px;"></i> Send Inquiry to Concierge</span>
                    </button>
                </form>
            </div>

        </div>
    </div>
</div>

<script>
async function handleContactSubmit(e) {
    e.preventDefault();
    const form = document.getElementById('atelierContactForm');
    const alertBox = document.getElementById('contactStatusAlert');
    const submitBtn = document.getElementById('contactSubmitBtn');
    const btnText = document.getElementById('btnSubmitText');

    alertBox.style.display = 'none';
    alertBox.className = 'contact-status-alert';

    const formData = new FormData(form);
    const payload = {
        name: formData.get('name') ? formData.get('name').trim() : '',
        email: formData.get('email') ? formData.get('email').trim() : '',
        phone: formData.get('phone') ? formData.get('phone').trim() : '',
        subject: formData.get('subject') ? formData.get('subject').trim() : '',
        message: formData.get('message') ? formData.get('message').trim() : '',
        website: formData.get('website') ? formData.get('website').trim() : ''
    };

    if (payload.name.length < 2) {
        showStatusAlert('Please enter your full name.', 'error');
        return;
    }
    if (!payload.email.includes('@') || !payload.email.includes('.')) {
        showStatusAlert('Please enter a valid email address.', 'error');
        return;
    }
    if (payload.message.length < 5) {
        showStatusAlert('Please enter your message (at least 5 characters).', 'error');
        return;
    }

    submitBtn.disabled = true;
    btnText.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Dispatching Inquiry via Secure SMTP...';

    try {
        const apiUrl = '<?= base_url("api/contact.php") ?>';
        const res = await fetch(apiUrl, {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        });

        const data = await res.json();
        if (res.ok && data.success) {
            showStatusAlert('<i class="fas fa-check-circle" style="margin-right: 8px;"></i>' + data.message, 'success');
            form.reset();
        } else {
            showStatusAlert('<i class="fas fa-exclamation-circle" style="margin-right: 8px;"></i>' + (data.message || 'Failed to dispatch inquiry.'), 'error');
        }
    } catch (err) {
        showStatusAlert('<i class="fas fa-exclamation-triangle" style="margin-right: 8px;"></i> An unexpected network error occurred. Please ensure your connection is active and try again.', 'error');
    } finally {
        submitBtn.disabled = false;
        btnText.innerHTML = '<i class="fas fa-paper-plane" style="margin-right: 6px;"></i> Send Inquiry to Concierge';
    }
}

function showStatusAlert(msg, type) {
    const alertBox = document.getElementById('contactStatusAlert');
    alertBox.innerHTML = msg;
    alertBox.className = 'contact-status-alert ' + type;
    alertBox.style.display = 'block';
    alertBox.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
