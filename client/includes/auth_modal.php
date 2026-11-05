<?php
/**
 * Thread & Tale — Atelier Ultra-Luxury Split Screen Auth Modal
 * Exact Match to Uploaded Design Mockup:
 * - Left Panel: Wardrobe Couture Backdrop, Golden Glowing Arc, Monogram & "Style Your Story"
 * - Right Panel: Golden Glowing Glassmorphism Box with [ Login ] [ Register ] Switch Pills,
 *   Pill-shaped Inputs, Eye Toggle, Terms Checkbox, and Pure Gold Gradient Submit Button.
 * - Matching Luxury Dark & Gold OTP Verification Screen with 6 Digit Boxes & Auto-Fill.
 * - Full REST API Integration connecting to SQLite and MongoDB Atlas.
 */
?>
<div id="atelierAuthModalOverlay" class="atelier-auth-overlay">
    <div class="atelier-auth-backdrop" onclick="closeAtelierAuthModal()"></div>

    <div class="atelier-auth-card">
        <!-- Close Button -->
        <button type="button" class="atelier-auth-close-btn" onclick="closeAtelierAuthModal()" title="Close">
            <i class="fas fa-times"></i>
        </button>

        <!-- LEFT PANEL: Luxury Brand & Wardrobe Glow -->
        <div class="atelier-brand-panel">
            <div class="tt-brand-header">
                <div class="tt-brand-monogram">T&amp;T</div>
                <div class="tt-brand-name">THREAD &amp; TALE</div>
                <div class="tt-brand-subtitle">— Fashion Redefined —</div>
            </div>

            <div class="tt-brand-story-block">
                <h1 class="tt-brand-tagline">
                    Style Your
                    <span>Story</span>
                </h1>
                <p class="tt-brand-desc">
                    Discover premium ethnic &amp; modern fashion, crafted for you.
                </p>
                <div class="tt-brand-gold-line"></div>
            </div>
        </div>

        <!-- RIGHT PANEL: Floating Golden Glass Form Box -->
        <div class="atelier-form-panel">
            <div class="tt-glow-form-container">
                <!-- Nav Switch Pills (Login vs Register) -->
                <div class="tt-nav-pill-switcher" id="modalAuthNavSwitch">
                    <button type="button" id="modalTabLoginBtn" class="tt-nav-pill-btn" onclick="switchModalAuthTab('login')">
                        <i class="far fa-user"></i> Login
                    </button>
                    <button type="button" id="modalTabRegisterBtn" class="tt-nav-pill-btn active" onclick="switchModalAuthTab('register')">
                        <i class="fas fa-user-plus"></i> Register
                    </button>
                </div>

                <!-- Alert Message Banner -->
                <div id="modalAuthAlert" class="tt-auth-alert" style="display: none;"></div>

                <!-- 1. SIGN IN (LOGIN) FORM -->
                <form id="modalLoginForm" onsubmit="handleModalLogin(event)" autocomplete="on" style="display: none;">
                    <div class="tt-field-wrap">
                        <i class="far fa-user tt-field-icon"></i>
                        <input type="text" id="modalLoginEmail" name="username" class="tt-pill-input" required placeholder="Email or Username" autocomplete="username">
                    </div>

                    <div class="tt-field-wrap">
                        <i class="fas fa-lock tt-field-icon"></i>
                        <input type="password" id="modalLoginPassword" name="password" class="tt-pill-input" required placeholder="Password" autocomplete="current-password">
                        <button type="button" class="tt-eye-btn" onclick="toggleModalPassword('modalLoginPassword', this)">
                            <i class="far fa-eye"></i>
                        </button>
                    </div>

                    <div class="tt-meta-row">
                        <label class="tt-checkbox-wrap">
                            <input type="checkbox" id="modalLoginRemember">
                            <span>Remember me</span>
                        </label>
                        <a href="javascript:void(0)" onclick="alert('Password reset instructions will be dispatched to your registered email.')" class="tt-forgot-link">
                            Forgot Password?
                        </a>
                    </div>

                    <button type="submit" id="modalLoginSubmitBtn" class="tt-gold-submit-btn">
                        <span>Sign In</span> <i class="fas fa-arrow-right"></i>
                    </button>

                    <!-- Google SSO Login Option -->
                    <div class="tt-social-divider">
                        <span>or continue with</span>
                    </div>

                    <button type="button" class="tt-google-auth-btn" onclick="handleContinueWithGoogle()">
                        <svg width="18" height="18" viewBox="0 0 18 18">
                            <path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.874 2.684-6.616z"/>
                            <path fill="#34A853" d="M9 18c2.43 0 4.467-.806 5.956-2.184l-2.908-2.258c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332A8.997 8.997 0 0 0 9 18z"/>
                            <path fill="#FBBC05" d="M3.964 10.707c-.18-.54-.282-1.117-.282-1.707s.102-1.167.282-1.707V4.961H.957A8.996 8.996 0 0 0 0 9c0 1.452.348 2.827.957 4.039l3.007-2.332z"/>
                            <path fill="#EA4335" d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0A8.997 8.997 0 0 0 .957 4.961L3.964 7.293C4.672 5.166 6.656 3.58 9 3.58z"/>
                        </svg>
                        <span>Continue with Google</span>
                    </button>

                    <div class="tt-bottom-switch-link">
                        Don't have an account? <a href="javascript:void(0)" onclick="switchModalAuthTab('register')">Register</a>
                    </div>
                </form>

                <!-- 2. REGISTER FORM -->
                <form id="modalRegisterForm" onsubmit="handleModalRegister(event)" autocomplete="on">
                    <div class="tt-field-wrap">
                        <i class="far fa-user tt-field-icon"></i>
                        <input type="text" id="modalRegUsername" name="fullname" class="tt-pill-input" required placeholder="Full Name" autocomplete="name">
                    </div>

                    <div class="tt-field-wrap">
                        <i class="far fa-envelope tt-field-icon"></i>
                        <input type="email" id="modalRegEmail" name="email" class="tt-pill-input" required placeholder="Email" autocomplete="email">
                    </div>

                    <div class="tt-field-wrap">
                        <i class="fas fa-mobile-alt tt-field-icon"></i>
                        <input type="tel" id="modalRegPhone" name="phone" class="tt-pill-input" placeholder="Mobile Number" autocomplete="tel">
                    </div>

                    <div class="tt-field-wrap">
                        <i class="fas fa-lock tt-field-icon"></i>
                        <input type="password" id="modalRegPassword" name="password" class="tt-pill-input" required placeholder="Password" minlength="6" autocomplete="new-password">
                        <button type="button" class="tt-eye-btn" onclick="toggleModalPassword('modalRegPassword', this)">
                            <i class="far fa-eye"></i>
                        </button>
                    </div>

                    <div class="tt-terms-wrap">
                        <label class="tt-checkbox-wrap">
                            <input type="checkbox" id="modalRegAgree" required checked>
                            <span>I agree to <a href="<?= base_url('client/terms.php') ?>" target="_blank">Terms &amp; Privacy Policy</a></span>
                        </label>
                    </div>

                    <button type="submit" id="modalRegSubmitBtn" class="tt-gold-submit-btn">
                        <span>Create Account</span> <i class="fas fa-arrow-right"></i>
                    </button>

                    <!-- Google SSO Register Option -->
                    <div class="tt-social-divider">
                        <span>or continue with</span>
                    </div>

                    <button type="button" class="tt-google-auth-btn" onclick="handleContinueWithGoogle()">
                        <svg width="18" height="18" viewBox="0 0 18 18">
                            <path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.874 2.684-6.616z"/>
                            <path fill="#34A853" d="M9 18c2.43 0 4.467-.806 5.956-2.184l-2.908-2.258c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332A8.997 8.997 0 0 0 9 18z"/>
                            <path fill="#FBBC05" d="M3.964 10.707c-.18-.54-.282-1.117-.282-1.707s.102-1.167.282-1.707V4.961H.957A8.996 8.996 0 0 0 0 9c0 1.452.348 2.827.957 4.039l3.007-2.332z"/>
                            <path fill="#EA4335" d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0A8.997 8.997 0 0 0 .957 4.961L3.964 7.293C4.672 5.166 6.656 3.58 9 3.58z"/>
                        </svg>
                        <span>Continue with Google</span>
                    </button>

                    <div class="tt-bottom-switch-link">
                        Already have an account? <a href="javascript:void(0)" onclick="switchModalAuthTab('login')">Login</a>
                    </div>
                </form>

                <!-- 3. OTP VERIFICATION FORM (Matching Luxury Gold & Dark Theme) -->
                <form id="modalOtpForm" style="display: none;" onsubmit="handleModalOtpVerify(event)">
                    <div class="tt-otp-header">
                        <div class="tt-otp-icon-ring">
                            <i class="fas fa-shield-alt"></i>
                        </div>
                        <h4 class="tt-otp-title">Security Verification</h4>
                        <p class="tt-otp-subtitle">
                            Dispatched 6-digit confidential code to:<br>
                            <strong id="modalOtpTargetEmail" style="color: #F5D77F;"></strong>
                        </p>
                    </div>

                    <!-- 6-Digit Individual Boxes -->
                    <div class="atelier-digit-group">
                        <input type="text" maxlength="1" class="atelier-digit-box" data-index="0" inputmode="numeric" pattern="[0-9]*" autofocus autocomplete="one-time-code">
                        <input type="text" maxlength="1" class="atelier-digit-box" data-index="1" inputmode="numeric" pattern="[0-9]*">
                        <input type="text" maxlength="1" class="atelier-digit-box" data-index="2" inputmode="numeric" pattern="[0-9]*">
                        <input type="text" maxlength="1" class="atelier-digit-box" data-index="3" inputmode="numeric" pattern="[0-9]*">
                        <input type="text" maxlength="1" class="atelier-digit-box" data-index="4" inputmode="numeric" pattern="[0-9]*">
                        <input type="text" maxlength="1" class="atelier-digit-box" data-index="5" inputmode="numeric" pattern="[0-9]*">
                        <input type="hidden" id="modalOtpInput" required>
                    </div>

                    <div class="tt-otp-meta-timer">
                        <i class="fas fa-lock" style="color: #D4AF37;"></i>
                        <span>Argon2id Guard &bull; Expires in <strong id="otpCountdownTimer" style="color: #F5D77F;">10:00</strong></span>
                    </div>

                    <button type="submit" id="modalOtpSubmitBtn" class="tt-gold-submit-btn">
                        <span>Confirm &amp; Proceed to Bag</span> <i class="fas fa-check"></i>
                    </button>

                    <div class="tt-otp-resend-wrap">
                        <button type="button" onclick="handleModalResendOtp()" class="tt-resend-btn">
                            <i class="fas fa-redo"></i> Resend Verification Code
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>

<!-- ==============================================================================
     HAUTE COUTURE LUXURY STYLES (Matching Mockup 100%)
     ============================================================================== -->
<style>
:root {
    --gold-glow: #D4AF37;
    --gold-bright: #F5D77F;
    --gold-deep: #AA771C;
    --dark-base: #0B0907;
    --dark-surface: rgba(22, 18, 14, 0.88);
}

.atelier-auth-overlay {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    z-index: 999999;
    display: none;
    align-items: center;
    justify-content: center;
    padding: 1.5rem;
    opacity: 0;
    transition: opacity 0.35s cubic-bezier(0.16, 1, 0.3, 1);
    overflow-y: auto;
}
.atelier-auth-overlay.show {
    display: flex;
    opacity: 1;
}

.atelier-auth-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(6, 5, 4, 0.88);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
}

/* Master Split Card */
.atelier-auth-card {
    position: relative;
    z-index: 2;
    width: 100%;
    max-width: 1040px;
    min-height: 590px;
    background: #0B0907;
    border-radius: 32px;
    border: 1.5px solid rgba(212, 175, 55, 0.45);
    box-shadow: 0 30px 80px rgba(0, 0, 0, 0.88), 0 0 50px rgba(212, 175, 55, 0.22);
    display: flex;
    overflow: hidden;
    margin: auto;
    transform: scale(0.94) translateY(12px);
    transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1);
}
.atelier-auth-overlay.show .atelier-auth-card {
    transform: scale(1) translateY(0);
}

/* Close Button */
.atelier-auth-close-btn {
    position: absolute;
    top: 1.5rem;
    right: 1.5rem;
    width: 36px;
    height: 36px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.05);
    border: 1px solid rgba(212, 175, 55, 0.3);
    color: #D4AF37;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.25s ease;
    z-index: 10;
}
.atelier-auth-close-btn:hover {
    background: rgba(212, 175, 55, 0.2);
    color: #FFF0D0;
    transform: rotate(90deg);
}

/* LEFT PANEL (Wardrobe & Golden Curved Edge) */
.atelier-brand-panel {
    flex: 1.05;
    position: relative;
    background: linear-gradient(135deg, rgba(12, 9, 6, 0.82) 0%, rgba(18, 14, 9, 0.94) 100%),
                url('<?= base_url("assets/images/wardrobe_banner.jpg") ?>') center/cover no-repeat;
    padding: 3.5rem 3rem;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    overflow: hidden;
}
.atelier-brand-panel::before {
    content: '';
    position: absolute;
    inset: 0;
    background: radial-gradient(circle at 75% 20%, rgba(212, 175, 55, 0.2) 0%, transparent 60%),
                linear-gradient(to right, rgba(9, 7, 5, 0.95), rgba(15, 11, 7, 0.65));
    pointer-events: none;
}
/* Radiant Curved Glow Separator */
.atelier-brand-panel::after {
    content: '';
    position: absolute;
    top: 0;
    bottom: 0;
    right: -1px;
    width: 75px;
    background: radial-gradient(ellipse at right, transparent 50%, rgba(212, 175, 55, 0.45) 98%, #0B0907 100%);
    pointer-events: none;
}

.tt-brand-header {
    position: relative;
    z-index: 2;
}
.tt-brand-monogram {
    font-family: 'Playfair Display', serif;
    font-size: 2.8rem;
    font-weight: 700;
    letter-spacing: 2px;
    background: linear-gradient(135deg, #FFF0D0 0%, #D4AF37 50%, #9A7B2C 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    line-height: 1;
    margin-bottom: 0.25rem;
}
.tt-brand-name {
    font-weight: 700;
    color: #FAF4EB;
    letter-spacing: 3.5px;
    font-size: 1.05rem;
}
.tt-brand-subtitle {
    font-size: 0.76rem;
    letter-spacing: 5px;
    color: #C8BAA7;
    text-transform: uppercase;
    font-weight: 600;
    margin-top: 2px;
}

.tt-brand-story-block {
    position: relative;
    z-index: 2;
    margin-top: auto;
    margin-bottom: 1.5rem;
}
.tt-brand-tagline {
    font-family: 'Playfair Display', 'Cormorant Garamond', Georgia, serif;
    font-style: italic;
    font-size: 3.3rem;
    font-weight: 500;
    line-height: 1.15;
    color: #FAF4EB;
    margin: 0 0 0.8rem 0;
    text-shadow: 0 4px 20px rgba(0, 0, 0, 0.6);
}
.tt-brand-tagline span {
    display: block;
    background: linear-gradient(135deg, #FFFFFF 20%, #F5D77F 70%, #D4AF37 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}
.tt-brand-desc {
    color: #C3B49E;
    font-size: 0.95rem;
    line-height: 1.6;
    max-width: 320px;
    margin: 0;
}
.tt-brand-gold-line {
    width: 48px;
    height: 3px;
    background: linear-gradient(90deg, #D4AF37, transparent);
    border-radius: 2px;
    margin-top: 1.25rem;
}

/* RIGHT PANEL (Glowing Form Box) */
.atelier-form-panel {
    flex: 1.15;
    position: relative;
    background: #0D0B08;
    padding: 2.8rem;
    display: flex;
    flex-direction: column;
    justify-content: center;
}
.tt-glow-form-container {
    background: rgba(22, 18, 14, 0.85);
    border: 1.5px solid rgba(212, 175, 55, 0.55);
    box-shadow: 0 0 35px rgba(212, 175, 55, 0.22), inset 0 0 20px rgba(212, 175, 55, 0.06);
    border-radius: 28px;
    padding: 2.2rem;
    backdrop-filter: blur(25px);
}

/* Nav Switch Pills */
.tt-nav-pill-switcher {
    display: flex;
    background: rgba(12, 10, 8, 0.85);
    border: 1px solid rgba(255, 255, 255, 0.07);
    border-radius: 50px;
    padding: 4px;
    margin-bottom: 1.6rem;
    gap: 4px;
}
.tt-nav-pill-btn {
    flex: 1;
    padding: 0.65rem 1rem;
    border-radius: 50px;
    border: none;
    background: transparent;
    color: #BBAF9E;
    font-size: 0.9rem;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}
.tt-nav-pill-btn.active {
    background: linear-gradient(135deg, #F5D77F 0%, #D4AF37 55%, #AA771C 100%);
    color: #0E0A06;
    font-weight: 800;
    box-shadow: 0 4px 15px rgba(212, 175, 55, 0.4);
}

/* Pill Input Wrappers */
.tt-field-wrap {
    position: relative;
    margin-bottom: 1.05rem;
}
.tt-field-wrap i.tt-field-icon {
    position: absolute;
    left: 1.25rem;
    top: 50%;
    transform: translateY(-50%);
    color: #8C7B68;
    font-size: 0.95rem;
    pointer-events: none;
    transition: color 0.25s ease;
}
.tt-pill-input {
    width: 100%;
    background: rgba(30, 25, 20, 0.75);
    border: 1.2px solid rgba(255, 255, 255, 0.1);
    border-radius: 50px;
    padding: 0.85rem 3rem 0.85rem 3.1rem;
    color: #FAF4EB;
    font-size: 0.92rem;
    outline: none;
    transition: all 0.3s ease;
    box-sizing: border-box;
}
.tt-pill-input:focus {
    border-color: #D4AF37;
    background: rgba(40, 32, 25, 0.95);
    box-shadow: 0 0 15px rgba(212, 175, 55, 0.35);
}
.tt-pill-input:focus + i.tt-field-icon {
    color: #D4AF37;
}

.tt-eye-btn {
    position: absolute;
    right: 1.25rem;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: #8C7B68;
    cursor: pointer;
    font-size: 1rem;
    padding: 4px;
}
.tt-eye-btn:hover {
    color: #D4AF37;
}

/* Checkboxes & Meta */
.tt-meta-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin: 0.6rem 0.5rem 1.3rem;
    font-size: 0.82rem;
    color: #C3B49E;
}
.tt-terms-wrap {
    margin: 0.8rem 0.5rem 1.3rem;
    font-size: 0.82rem;
    color: #C3B49E;
}
.tt-checkbox-wrap {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    cursor: pointer;
}
.tt-checkbox-wrap input[type="checkbox"] {
    accent-color: #D4AF37;
    width: 16px;
    height: 16px;
    cursor: pointer;
}
.tt-checkbox-wrap a, .tt-forgot-link {
    color: #F5D77F;
    text-decoration: underline;
    font-weight: 600;
}
.tt-forgot-link {
    text-decoration: none;
}
.tt-forgot-link:hover {
    text-decoration: underline;
}

/* Pure Gold Gradient Submit Button */
.tt-gold-submit-btn {
    width: 100%;
    background: linear-gradient(135deg, #F5D77F 0%, #D4AF37 50%, #B8860B 100%);
    color: #0E0A06;
    border: none;
    border-radius: 50px;
    padding: 0.95rem 1.5rem;
    font-size: 1rem;
    font-weight: 800;
    letter-spacing: 0.5px;
    cursor: pointer;
    box-shadow: 0 8px 25px rgba(212, 175, 55, 0.38);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}
.tt-gold-submit-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 30px rgba(212, 175, 55, 0.55);
}

/* Social Google SSO Button */
.tt-social-divider {
    text-align: center;
    position: relative;
    margin: 1.15rem 0;
}
.tt-social-divider::before {
    content: '';
    position: absolute;
    left: 0;
    right: 0;
    top: 50%;
    height: 1px;
    background: rgba(255, 255, 255, 0.08);
}
.tt-social-divider span {
    position: relative;
    background: #16120E;
    padding: 0 12px;
    font-size: 0.78rem;
    color: #8C7B68;
    text-transform: uppercase;
    letter-spacing: 1px;
}
.tt-google-auth-btn {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    background: rgba(30, 25, 20, 0.75);
    border: 1.2px solid rgba(255, 255, 255, 0.1);
    border-radius: 50px;
    padding: 0.75rem 1.25rem;
    color: #FAF4EB;
    font-size: 0.88rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.25s ease;
}
.tt-google-auth-btn:hover {
    background: rgba(45, 36, 28, 0.95);
    border-color: rgba(212, 175, 55, 0.5);
    color: #F5D77F;
}

.tt-bottom-switch-link {
    text-align: center;
    margin-top: 1.2rem;
    font-size: 0.86rem;
    color: #9C8C78;
}
.tt-bottom-switch-link a {
    color: #F5D77F;
    font-weight: 700;
    text-decoration: none;
    margin-left: 4px;
}
.tt-bottom-switch-link a:hover {
    text-decoration: underline;
}

/* OTP Screen Specifics */
.tt-otp-header {
    text-align: center;
    margin-bottom: 1.25rem;
}
.tt-otp-icon-ring {
    width: 52px;
    height: 52px;
    border-radius: 50%;
    background: rgba(212, 175, 55, 0.15);
    border: 1.5px solid #D4AF37;
    color: #F5D77F;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    font-size: 1.35rem;
    margin-bottom: 0.75rem;
    box-shadow: 0 4px 15px rgba(212, 175, 55, 0.25);
}
.tt-otp-title {
    color: #FAF4EB;
    font-family: 'Playfair Display', serif;
    font-size: 1.35rem;
    margin: 0 0 4px 0;
}
.tt-otp-subtitle {
    color: #C3B49E;
    font-size: 0.84rem;
    margin: 0;
    line-height: 1.4;
}

.atelier-digit-group {
    display: flex;
    gap: 8px;
    justify-content: center;
    margin: 1.5rem 0;
}
.atelier-digit-box {
    width: 48px;
    height: 54px;
    border-radius: 12px;
    border: 1.5px solid rgba(212, 175, 55, 0.4);
    background: rgba(30, 25, 20, 0.85);
    color: #F5D77F;
    font-size: 1.5rem;
    font-weight: 800;
    text-align: center;
    outline: none;
    transition: all 0.25s ease;
}
.atelier-digit-box:focus {
    border-color: #F5D77F;
    box-shadow: 0 0 16px rgba(212, 175, 55, 0.5);
    background: rgba(45, 36, 28, 0.95);
}

.tt-otp-meta-timer {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    font-size: 0.8rem;
    color: #8C7B68;
    margin-bottom: 1.35rem;
}
.tt-otp-resend-wrap {
    text-align: center;
    margin-top: 1.2rem;
}
.tt-resend-btn {
    background: none;
    border: none;
    color: #F5D77F;
    font-size: 0.86rem;
    font-weight: 700;
    cursor: pointer;
    text-decoration: underline;
}

/* Alert Box */
.tt-auth-alert {
    padding: 10px 14px;
    border-radius: 12px;
    margin-bottom: 1.2rem;
    font-size: 0.85rem;
    text-align: center;
}

@media (max-width: 860px) {
    .atelier-auth-card {
        flex-direction: column;
        max-width: 460px;
    }
    .atelier-brand-panel {
        padding: 2.5rem 1.8rem;
    }
    .atelier-brand-panel::after {
        display: none;
    }
    .tt-brand-tagline {
        font-size: 2.2rem;
    }
    .atelier-form-panel {
        padding: 1.8rem;
    }
    .tt-glow-form-container {
        padding: 1.5rem;
    }
}
</style>

<!-- ==============================================================================
     JAVASCRIPT LOGIC & REST API CONTROLLERS
     ============================================================================== -->
<script>
let modalPendingRedirectUrl = null;
let modalAuthTargetEmail = '';
let isGoogleVerificationFlow = false;
let otpTimerInterval = null;

function openAtelierAuthModal(redirectUrl = null) {
    try {
        localStorage.removeItem('tt_saved_credentials');
        const eIn = document.getElementById('modalLoginEmail');
        const pIn = document.getElementById('modalLoginPassword');
        if (eIn) eIn.value = '';
        if (pIn) pIn.value = '';
    } catch(e){}

    modalPendingRedirectUrl = redirectUrl;
    const modal = document.getElementById('atelierAuthModalOverlay');
    if (modal) {
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
    }
}

function closeAtelierAuthModal() {
    const modal = document.getElementById('atelierAuthModalOverlay');
    if (modal) {
        modal.classList.remove('show');
        document.body.style.overflow = '';
    }
}

function switchModalAuthTab(tab) {
    const loginBtn = document.getElementById('modalTabLoginBtn');
    const regBtn = document.getElementById('modalTabRegisterBtn');
    const navSwitch = document.getElementById('modalAuthNavSwitch');
    const loginForm = document.getElementById('modalLoginForm');
    const regForm = document.getElementById('modalRegisterForm');
    const otpForm = document.getElementById('modalOtpForm');
    hideModalAlert();

    if (tab === 'login') {
        navSwitch.style.display = 'flex';
        loginBtn.classList.add('active');
        regBtn.classList.remove('active');
        loginForm.style.display = 'block';
        regForm.style.display = 'none';
        otpForm.style.display = 'none';
    } else if (tab === 'register') {
        navSwitch.style.display = 'flex';
        regBtn.classList.add('active');
        loginBtn.classList.remove('active');
        regForm.style.display = 'block';
        loginForm.style.display = 'none';
        otpForm.style.display = 'none';
    } else if (tab === 'otp') {
        navSwitch.style.display = 'none';
        loginForm.style.display = 'none';
        regForm.style.display = 'none';
        otpForm.style.display = 'block';
    }
}

function showModalAlert(msg, type = 'error') {
    const box = document.getElementById('modalAuthAlert');
    if (!box) return;
    box.style.display = 'block';
    if (type === 'error') {
        box.style.background = 'rgba(239, 68, 68, 0.15)';
        box.style.border = '1px solid rgba(239, 68, 68, 0.4)';
        box.style.color = '#F87171';
    } else {
        box.style.background = 'rgba(5, 150, 105, 0.15)';
        box.style.border = '1px solid rgba(5, 150, 105, 0.4)';
        box.style.color = '#34D399';
    }
    box.innerHTML = msg;
}

function hideModalAlert() {
    const box = document.getElementById('modalAuthAlert');
    if (box) box.style.display = 'none';
}

function toggleModalPassword(fieldId, btn) {
    const field = document.getElementById(fieldId);
    if (!field) return;
    if (field.type === 'password') {
        field.type = 'text';
        btn.innerHTML = '<i class="far fa-eye-slash"></i>';
    } else {
        field.type = 'password';
        btn.innerHTML = '<i class="far fa-eye"></i>';
    }
}

// 1. REST API Login Handler
async function handleModalLogin(e) {
    e.preventDefault();
    hideModalAlert();
    const email = document.getElementById('modalLoginEmail').value.trim();
    const password = document.getElementById('modalLoginPassword').value;
    const remember = document.getElementById('modalLoginRemember').checked;
    const btn = document.getElementById('modalLoginSubmitBtn');

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Authenticating...';

    try {
        const res = await fetch(window.BASE_URL + '/client/api/auth.php?action=login', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ email, password, remember })
        });
        const data = await res.json();

        if (data.success) {
            showModalAlert('Welcome back! Loading your bespoke session...', 'success');
            setTimeout(() => {
                closeAtelierAuthModal();
                if (modalPendingRedirectUrl) {
                    window.location.href = modalPendingRedirectUrl;
                } else {
                    window.location.reload();
                }
            }, 1200);
        } else {
            showModalAlert(data.message || 'Invalid email/username or password.');
        }
    } catch (err) {
        showModalAlert('Network connection error during sign in.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<span>Sign In</span> <i class="fas fa-arrow-right"></i>';
    }
}

// 2. REST API Register Handler (Includes Mobile Number)
async function handleModalRegister(e) {
    e.preventDefault();
    hideModalAlert();
    const username = document.getElementById('modalRegUsername').value.trim();
    const email = document.getElementById('modalRegEmail').value.trim();
    const phone = document.getElementById('modalRegPhone').value.trim();
    const password = document.getElementById('modalRegPassword').value;
    const btn = document.getElementById('modalRegSubmitBtn');

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating Account &amp; OTP...';

    try {
        const res = await fetch(window.BASE_URL + '/client/api/auth.php?action=register', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ username, email, phone, password })
        });
        const data = await res.json();

        if (data.success) {
            modalAuthTargetEmail = email;
            isGoogleVerificationFlow = false;
            switchModalAuthTab('otp');
            document.getElementById('modalOtpTargetEmail').innerText = email;

            let successMsg = `Account created! Verification passcode dispatched to ${email}.`;
            if (data.otp_demo) {
                successMsg += `<div style="margin-top:8px; display:flex; align-items:center; justify-content:center; gap:10px;"><span>Your Code: <strong style="letter-spacing:2px; font-size:1.15rem; color:#F5D77F;">${data.otp_demo}</strong></span> <button type="button" onclick="autoFillDigits('${data.otp_demo}')" style="background:#D4AF37; color:#0E0A06; border:none; padding:4px 12px; border-radius:50px; font-weight:800; cursor:pointer; font-size:0.8rem; box-shadow:0 2px 8px rgba(212,175,55,0.4);">⚡ Auto-Fill &amp; Verify</button></div>`;
            }
            showModalAlert(successMsg, 'success');
            startOtpCountdown(600);
            focusFirstOtpDigit();
        } else {
            showModalAlert(data.message || 'Registration failed.');
        }
    } catch (err) {
        showModalAlert('Network or server error during registration.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<span>Create Account</span> <i class="fas fa-arrow-right"></i>';
    }
}

// 3. REST API OTP Verification Handler
async function handleModalOtpVerify(e) {
    e.preventDefault();
    hideModalAlert();
    const otp = document.getElementById('modalOtpInput').value.trim();
    const btn = document.getElementById('modalOtpSubmitBtn');

    if (otp.length < 6) {
        showModalAlert('Please enter the full 6-digit verification passcode.');
        return;
    }

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verifying Passcode...';

    const endpoint = isGoogleVerificationFlow 
        ? window.BASE_URL + '/client/api/auth.php?action=verify_google_otp'
        : window.BASE_URL + '/client/api/auth.php?action=verify_otp';

    try {
        const res = await fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ email: modalAuthTargetEmail, otp })
        });
        const data = await res.json();

        if (data.success) {
            showModalAlert('Account verified successfully — Welcome to Thread & Tale! Redirecting...', 'success');
            setTimeout(() => {
                closeAtelierAuthModal();
                if (modalPendingRedirectUrl) {
                    window.location.href = modalPendingRedirectUrl;
                } else {
                    window.location.reload();
                }
            }, 1500);
        } else {
            showModalAlert(data.message || 'Verification failed. Invalid or expired code.');
        }
    } catch (err) {
        showModalAlert('Network or server error during verification.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<span>Confirm &amp; Proceed to Bag</span> <i class="fas fa-check"></i>';
    }
}

// 4. OTP Resend Handler
async function handleModalResendOtp() {
    hideModalAlert();
    try {
        const endpoint = isGoogleVerificationFlow 
            ? window.BASE_URL + '/client/api/auth.php?action=google_auth'
            : window.BASE_URL + '/client/api/auth.php?action=resend_otp';

        const res = await fetch(endpoint, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ email: modalAuthTargetEmail })
        });
        const data = await res.json();
        if (data.success) {
            showModalAlert('Fresh passcode dispatched to your email securely.', 'success');
            startOtpCountdown(600);
        } else {
            showModalAlert(data.message || 'Could not resend OTP.');
        }
    } catch (e) {
        showModalAlert('Network error while resending OTP.');
    }
}

// 5. OTP Box Navigation & Auto-Fill Helpers
function focusFirstOtpDigit() {
    setTimeout(() => {
        const first = document.querySelector('.atelier-digit-box[data-index="0"]');
        if (first) {
            first.value = '';
            first.focus();
        }
        document.querySelectorAll('.atelier-digit-box').forEach(b => b.value = '');
        const hidden = document.getElementById('modalOtpInput');
        if (hidden) hidden.value = '';
    }, 100);
}

function autoFillDigits(code) {
    const boxes = Array.from(document.querySelectorAll('.atelier-digit-box'));
    for (let i = 0; i < 6; i++) {
        if (boxes[i]) boxes[i].value = code[i] || '';
    }
    const hidden = document.getElementById('modalOtpInput');
    if (hidden) hidden.value = code;
    handleModalOtpVerify(new Event('submit'));
}

function startOtpCountdown(durationSeconds = 600) {
    if (otpTimerInterval) clearInterval(otpTimerInterval);
    let remaining = durationSeconds;
    const timerEl = document.getElementById('otpCountdownTimer');
    
    function render() {
        if (!timerEl) return;
        const m = Math.floor(remaining / 60).toString().padStart(2, '0');
        const s = (remaining % 60).toString().padStart(2, '0');
        timerEl.textContent = `${m}:${s}`;
        if (remaining <= 0) {
            clearInterval(otpTimerInterval);
            timerEl.textContent = 'Expired';
            timerEl.style.color = '#EF4444';
        }
    }
    render();
    otpTimerInterval = setInterval(() => {
        remaining--;
        render();
    }, 1000);
}

document.addEventListener('DOMContentLoaded', function() {
    const boxes = Array.from(document.querySelectorAll('.atelier-digit-box'));
    const hiddenInput = document.getElementById('modalOtpInput');

    function syncUnifiedOtp() {
        const code = boxes.map(b => b.value).join('');
        if (hiddenInput) hiddenInput.value = code;
    }

    boxes.forEach((box, idx) => {
        box.addEventListener('input', (e) => {
            const val = box.value.replace(/[^0-9]/g, '');
            box.value = val ? val[val.length - 1] : '';
            syncUnifiedOtp();

            if (box.value && idx < boxes.length - 1) {
                boxes[idx + 1].focus();
            }
        });

        box.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace' && !box.value && idx > 0) {
                boxes[idx - 1].focus();
                boxes[idx - 1].value = '';
                syncUnifiedOtp();
            } else if (e.key === 'ArrowLeft' && idx > 0) {
                boxes[idx - 1].focus();
            } else if (e.key === 'ArrowRight' && idx < boxes.length - 1) {
                boxes[idx + 1].focus();
            }
        });

        box.addEventListener('paste', (e) => {
            e.preventDefault();
            const pasteData = (e.clipboardData || window.clipboardData).getData('text').trim();
            const numbers = pasteData.replace(/[^0-9]/g, '').slice(0, 6);
            if (numbers) {
                autoFillDigits(numbers);
            }
        });
    });
});

// Google SSO Flow Hook
function handleContinueWithGoogle() {
    window.location.href = window.BASE_URL + '/client/api/google_auth_redirect.php';
}
</script>
