<?php
/**
 * Thread & Tale — Atelier Ultra-Luxury Split Screen Auth Modal
 * Exact Pixel-Close Replication of the Reference Image (Login & Register Screens)
 */
?>
<div id="atelierAuthModalOverlay" class="atelier-auth-overlay">
    <div class="atelier-auth-backdrop" onclick="closeAtelierAuthModal()"></div>

    <div class="atelier-auth-card">
        <!-- Close Button (Top-Right Circle with ×) -->
        <button type="button" class="atelier-auth-close-btn" onclick="closeAtelierAuthModal()" title="Close" aria-label="Close">
            <i class="fas fa-times"></i>
        </button>

        <!-- ==============================================================================
             LEFT PANEL: Luxury Golden Crown, T&T Monogram, Mannequin & Feature Badges
             ============================================================================== -->
        <div class="atelier-brand-panel">
            <div class="tt-brand-header">
                <div class="tt-brand-crown">
                    <i class="fas fa-crown"></i>
                </div>
                <div class="tt-brand-monogram">T&amp;T</div>
                <div class="tt-brand-name">THREAD &amp; TALE</div>
                <div class="tt-brand-subtitle">&mdash; FASHION REDEFINED &mdash;</div>
            </div>

            <!-- Story Title & Tagline -->
            <div class="tt-brand-story-block">
                <h1 class="tt-brand-tagline">
                    Style Your<br>
                    <span>Story</span>
                </h1>
                <p class="tt-brand-desc">
                    Discover premium ethnic &amp; modern fashion, crafted for you.
                </p>

                <!-- 3 Feature Badges: Premium Fabric, Bespoke Tailoring, Timeless Designs -->
                <div class="tt-features-trio-row">
                    <div class="tt-feat-item">
                        <i class="far fa-gem"></i>
                        <span>Premium<br>Fabric</span>
                    </div>
                    <div class="tt-feat-sep"></div>
                    <div class="tt-feat-item">
                        <i class="fas fa-cut"></i>
                        <span>Bespoke<br>Tailoring</span>
                    </div>
                    <div class="tt-feat-sep"></div>
                    <div class="tt-feat-item">
                        <i class="fas fa-spa"></i>
                        <span>Timeless<br>Designs</span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Glowing Golden S-Curve Wave Divider -->
        <svg class="tt-gold-wave-curve" viewBox="0 0 70 600" preserveAspectRatio="none" aria-hidden="true">
            <defs>
                <linearGradient id="goldWaveGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                    <stop offset="0%" stop-color="#D4AF37" stop-opacity="0.3" />
                    <stop offset="30%" stop-color="#F5D77F" stop-opacity="0.95" />
                    <stop offset="65%" stop-color="#D4AF37" stop-opacity="1" />
                    <stop offset="100%" stop-color="#F5D77F" stop-opacity="0.4" />
                </linearGradient>
                <filter id="goldWaveGlow" x="-30%" y="-30%" width="160%" height="160%">
                    <feGaussianBlur stdDeviation="3.5" result="blur" />
                    <feMerge>
                        <feMergeNode in="blur" />
                        <feMergeNode in="SourceGraphic" />
                    </feMerge>
                </filter>
            </defs>
            <path d="M 15,600 Q 55,420 30,260 T 45,0" fill="none" stroke="url(#goldWaveGrad)" stroke-width="2.5" filter="url(#goldWaveGlow)" />
        </svg>

        <!-- ==============================================================================
             RIGHT PANEL: Luxury Glowing Form Container
             ============================================================================== -->
        <div class="atelier-form-panel">
            <div class="tt-glow-form-container">
                <!-- Login vs Register Pill Switcher -->
                <div class="tt-nav-pill-switcher" id="modalAuthNavSwitch">
                    <button type="button" id="modalTabLoginBtn" class="tt-nav-pill-btn active" onclick="switchModalAuthTab('login')">
                        <i class="far fa-user"></i>
                        <span>Login</span>
                    </button>
                    <button type="button" id="modalTabRegisterBtn" class="tt-nav-pill-btn" onclick="switchModalAuthTab('register')">
                        <i class="fas fa-user-plus"></i>
                        <span>Register</span>
                    </button>
                </div>

                <!-- Alert Message Box -->
                <div id="modalAuthAlert" class="tt-auth-alert" style="display: none;"></div>

                <!-- 1. SIGN IN (LOGIN) FORM -->
                <form id="modalLoginForm" onsubmit="handleModalLogin(event)" autocomplete="on" class="tt-animated-form">
                    <div class="tt-field-wrap">
                        <span class="tt-field-icon"><i class="far fa-envelope"></i></span>
                        <input type="text" id="modalLoginEmail" name="username" class="tt-pill-input" required placeholder="Email or Username" autocomplete="username">
                    </div>

                    <div class="tt-field-wrap">
                        <span class="tt-field-icon"><i class="fas fa-lock"></i></span>
                        <input type="password" id="modalLoginPassword" name="password" class="tt-pill-input" required placeholder="Password" autocomplete="current-password" oninput="validateAuthPassword('modalLoginPassword', 'loginPassRequirements')">
                        <button type="button" class="tt-eye-btn" onclick="toggleModalPassword('modalLoginPassword', this)" title="Show/Hide Password">
                            <i class="far fa-eye"></i>
                        </button>
                    </div>

                    <!-- Password Validation Hint Box (Login) -->
                    <div id="loginPassRequirements" class="tt-pass-req-box" style="display: none;">
                        <div class="tt-req-item" id="loginReqLen"><i class="far fa-circle"></i> 8+ characters</div>
                        <div class="tt-req-item" id="loginReqCase"><i class="far fa-circle"></i> Uppercase &amp; lowercase</div>
                        <div class="tt-req-item" id="loginReqNum"><i class="far fa-circle"></i> At least 1 number</div>
                    </div>

                    <div class="tt-meta-row">
                        <label class="tt-checkbox-wrap">
                            <input type="checkbox" id="modalLoginRemember" checked>
                            <span class="tt-checkmark-box"></span>
                            <span>Remember me</span>
                        </label>
                        <a href="javascript:void(0)" onclick="alert('Password reset instructions will be sent to your email.')" class="tt-forgot-link">
                            Forgot Password?
                        </a>
                    </div>

                    <button type="submit" id="modalLoginSubmitBtn" class="tt-gold-submit-btn">
                        <span>Sign In</span>
                        <i class="fas fa-arrow-right"></i>
                    </button>

                    <div class="tt-social-divider">
                        <span>OR CONTINUE WITH</span>
                    </div>

                    <button type="button" class="tt-google-auth-btn" onclick="handleContinueWithGoogle()">
                        <svg width="17" height="17" viewBox="0 0 18 18">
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
                <form id="modalRegisterForm" onsubmit="handleModalRegister(event)" autocomplete="on" style="display: none;" class="tt-animated-form">
                    <div class="tt-field-wrap">
                        <span class="tt-field-icon"><i class="far fa-user"></i></span>
                        <input type="text" id="modalRegUsername" name="fullname" class="tt-pill-input" required placeholder="Full Name" autocomplete="name">
                    </div>

                    <div class="tt-field-wrap">
                        <span class="tt-field-icon"><i class="far fa-envelope"></i></span>
                        <input type="email" id="modalRegEmail" name="email" class="tt-pill-input" required placeholder="Email" autocomplete="email">
                    </div>

                    <div class="tt-field-wrap">
                        <span class="tt-field-icon"><i class="fas fa-mobile-alt"></i></span>
                        <input type="tel" id="modalRegPhone" name="phone" class="tt-pill-input" placeholder="Mobile Number" autocomplete="tel">
                    </div>

                    <div class="tt-field-wrap">
                        <span class="tt-field-icon"><i class="fas fa-lock"></i></span>
                        <input type="password" id="modalRegPassword" name="password" class="tt-pill-input" required placeholder="Password" minlength="8" autocomplete="new-password" oninput="validateAuthPassword('modalRegPassword', 'regPassRequirements')">
                        <button type="button" class="tt-eye-btn" onclick="toggleModalPassword('modalRegPassword', this)" title="Show/Hide Password">
                            <i class="far fa-eye"></i>
                        </button>
                    </div>

                    <!-- Password Validation Hint Box (Register) -->
                    <div id="regPassRequirements" class="tt-pass-req-box" style="display: none;">
                        <div class="tt-req-item" id="regReqLen"><i class="far fa-circle"></i> Minimum 8 characters</div>
                        <div class="tt-req-item" id="regReqCase"><i class="far fa-circle"></i> Uppercase &amp; lowercase letters</div>
                        <div class="tt-req-item" id="regReqNum"><i class="far fa-circle"></i> At least 1 number (0-9)</div>
                    </div>

                    <div class="tt-meta-row" style="margin-bottom: 0.85rem;">
                        <label class="tt-checkbox-wrap">
                            <input type="checkbox" id="modalRegAgree" required checked>
                            <span class="tt-checkmark-box"></span>
                            <span>I agree to <a href="<?= base_url('client/terms.php') ?>" target="_blank" style="color: #ECC880; text-decoration: underline;">Terms &amp; Privacy Policy</a></span>
                        </label>
                    </div>

                    <button type="submit" id="modalRegSubmitBtn" class="tt-gold-submit-btn">
                        <span>Create Account</span>
                        <i class="fas fa-arrow-right"></i>
                    </button>

                    <div class="tt-social-divider">
                        <span>OR CONTINUE WITH</span>
                    </div>

                    <button type="button" class="tt-google-auth-btn" onclick="handleContinueWithGoogle()">
                        <svg width="17" height="17" viewBox="0 0 18 18">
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

                <!-- 3. OTP VERIFICATION FORM -->
                <form id="modalOtpForm" style="display: none;" onsubmit="handleModalOtpVerify(event)" class="tt-animated-form">
                    <div style="text-align: center; margin-bottom: 1.25rem;">
                        <div style="width: 52px; height: 52px; border-radius: 50%; background: rgba(197, 155, 39, 0.18); color: #F5D77F; display: inline-flex; align-items: center; justify-content: center; font-size: 1.4rem; margin-bottom: 0.75rem; border: 1.5px solid rgba(212, 175, 55, 0.4); box-shadow: 0 4px 14px rgba(212, 175, 55, 0.2);">
                            <i class="fas fa-key"></i>
                        </div>
                        <h4 style="font-size: 1.3rem; font-weight: 700; color: #FFFFFF; margin-bottom: 0.35rem; font-family: 'Playfair Display', Georgia, serif;">Verify Passcode</h4>
                        <p style="color: #D6C7B2; font-size: 0.88rem; line-height: 1.4;">
                            Enter the 6-digit code sent to:<br>
                            <strong id="modalOtpTargetEmail" style="color: #F5D77F; font-size: 0.95rem;"></strong>
                        </p>
                    </div>

                    <div style="margin-bottom: 1.25rem; text-align: center;">
                        <input type="text" id="modalOtpInput" maxlength="6" pattern="[0-9]{6}" required placeholder="------" class="atelier-otp-input" inputmode="numeric" autocomplete="one-time-code" style="width: 100%; max-width: 270px; height: 52px; text-align: center; font-size: 1.85rem; letter-spacing: 12px; font-weight: 700; border: 1.5px solid #D4AF37; border-radius: 14px; background: rgba(26, 19, 13, 0.95); color: #F5D77F; outline: none; margin: 0 auto; display: block; box-shadow: 0 6px 20px rgba(0, 0, 0, 0.45);">
                    </div>

                    <div class="tt-otp-meta-timer" style="margin-bottom: 1.25rem; display: flex; align-items: center; justify-content: center; gap: 6px; font-size: 0.82rem; color: #A3907C;">
                        <i class="fas fa-shield-alt" style="color: #D4AF37;"></i>
                        <span>Security Guard &bull; Expires in <strong id="otpCountdownTimer" style="color: #F5D77F;">00:30</strong></span>
                    </div>

                    <button type="submit" id="modalOtpSubmitBtn" class="tt-gold-submit-btn">
                        <span>Confirm &amp; Proceed to Checkout</span>
                        <i class="fas fa-check"></i>
                    </button>

                    <div class="tt-otp-resend-wrap" style="text-align: center; margin-top: 1rem;">
                        <button type="button" onclick="handleModalResendOtp()" class="tt-resend-btn" style="background: none; border: none; color: #D4AF37; font-size: 0.88rem; font-weight: 600; cursor: pointer;">
                            <i class="fas fa-redo"></i> Resend Verification Code
                        </button>
                    </div>

                    <div style="text-align: center; margin-top: 0.85rem;">
                        <a href="javascript:void(0)" onclick="switchModalAuthTab('login')" style="color: #A3907C; font-size: 0.8rem; text-decoration: none;">
                            <i class="fas fa-arrow-left"></i> Back to Sign In
                        </a>
                    </div>
                </form>

                <!-- 4. GOOGLE MODAL DIRECT INPUT (Clean Atelier Fallback) -->
                <form id="modalGoogleEmailForm" style="display: none;" onsubmit="handleModalGoogleManualSubmit(event)" class="tt-animated-form">
                    <div style="text-align: center; margin-bottom: 1.25rem;">
                        <div style="width: 52px; height: 52px; border-radius: 50%; background: rgba(66, 133, 244, 0.15); color: #4285F4; display: inline-flex; align-items: center; justify-content: center; font-size: 1.5rem; margin-bottom: 0.75rem; border: 1.5px solid rgba(66, 133, 244, 0.4); box-shadow: 0 4px 14px rgba(66, 133, 244, 0.2);">
                            <i class="fab fa-google"></i>
                        </div>
                        <h4 style="font-size: 1.3rem; font-weight: 700; color: #FFFFFF; margin-bottom: 0.35rem; font-family: 'Playfair Display', Georgia, serif;">Sign in with Google</h4>
                        <p style="color: #D6C7B2; font-size: 0.88rem; line-height: 1.4;">
                            Enter your Google Account email address to continue seamlessly:
                        </p>
                    </div>

                    <div class="tt-field-wrap">
                        <span class="tt-field-icon"><i class="fab fa-google" style="color: #4285F4;"></i></span>
                        <input type="email" id="modalGoogleEmailInput" class="tt-pill-input" required placeholder="yourname@gmail.com" autocomplete="email">
                    </div>

                    <button type="submit" id="modalGoogleSubmitBtn" class="tt-gold-submit-btn" style="margin-top: 0.5rem;">
                        <span>Continue &amp; Send Code</span>
                        <i class="fas fa-arrow-right"></i>
                    </button>

                    <div style="text-align: center; margin-top: 1rem;">
                        <a href="javascript:void(0)" onclick="switchModalAuthTab('login')" style="color: #A3907C; font-size: 0.82rem; text-decoration: none;">
                            <i class="fas fa-arrow-left"></i> Back to Standard Sign In
                        </a>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>

<style>
/* ==============================================================================
   EXACT SCREENSHOT LUXURY THEME FOR LOGIN & REGISTER MODAL
   ============================================================================== */
.atelier-auth-overlay {
    position: fixed;
    inset: 0;
    z-index: 999999;
    display: none;
    padding: 1.25rem;
    opacity: 0;
    transition: opacity 0.35s cubic-bezier(0.16, 1, 0.3, 1);
    overflow-y: auto;
    box-sizing: border-box;
}
.atelier-auth-overlay.show {
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    opacity: 1;
}

.atelier-auth-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(8, 5, 3, 0.88);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
}

.atelier-auth-card {
    position: relative;
    z-index: 2;
    width: 100%;
    max-width: 960px;
    background: #0D0906;
    border-radius: 28px;
    border: 1.5px solid rgba(212, 175, 55, 0.5);
    box-shadow: 0 25px 70px rgba(0, 0, 0, 0.9), 0 0 50px rgba(212, 175, 55, 0.25);
    display: flex;
    overflow: hidden;
    margin: auto;
    transform: scale(0.95);
    transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1);
}
.atelier-auth-overlay.show .atelier-auth-card {
    transform: scale(1);
}

/* Close Button (Circle with X) */
.atelier-auth-close-btn {
    position: absolute;
    top: 1.25rem;
    right: 1.25rem;
    width: 32px;
    height: 32px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.08);
    border: 1px solid rgba(212, 175, 55, 0.4);
    color: #D4AF37;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.25s ease;
    z-index: 20;
    font-size: 0.85rem;
}
.atelier-auth-close-btn:hover {
    background: #D4AF37;
    color: #0E0A06;
    transform: rotate(90deg);
}

/* LEFT BRAND PANEL */
.atelier-brand-panel {
    flex: 1.05;
    position: relative;
    background: linear-gradient(135deg, rgba(14, 10, 6, 0.85) 0%, rgba(20, 15, 10, 0.95) 100%),
                url('<?= base_url("assets/images/kurti.jpg") ?>') center right/cover no-repeat;
    padding: 3rem 2.5rem;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    overflow: hidden;
}
.atelier-brand-panel::before {
    content: '';
    position: absolute;
    inset: 0;
    background: radial-gradient(circle at 75% 35%, rgba(212, 175, 55, 0.2) 0%, transparent 60%),
                linear-gradient(to right, rgba(10, 7, 4, 0.96) 20%, rgba(14, 10, 6, 0.65) 100%);
    pointer-events: none;
}

.tt-brand-header {
    position: relative;
    z-index: 2;
    text-align: left;
}
.tt-brand-crown {
    color: #ECC880;
    font-size: 1.4rem;
    margin-bottom: 0.35rem;
}
.tt-brand-monogram {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 2.35rem;
    font-weight: 700;
    letter-spacing: 2px;
    background: linear-gradient(135deg, #FFF0D0 0%, #D4AF37 60%, #AA771C 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    line-height: 1.1;
}
.tt-brand-name {
    font-weight: 700;
    color: #FAF4EB;
    letter-spacing: 3.5px;
    font-size: 0.95rem;
    margin-top: 2px;
}
.tt-brand-subtitle {
    font-size: 0.68rem;
    letter-spacing: 4px;
    color: #B5A595;
    text-transform: uppercase;
    font-weight: 600;
    margin-top: 2px;
}

.tt-brand-story-block {
    position: relative;
    z-index: 2;
    margin-top: auto;
}
.tt-brand-tagline {
    font-family: 'Playfair Display', Georgia, serif;
    font-style: italic;
    font-size: 2.85rem;
    font-weight: 500;
    line-height: 1.15;
    color: #FAF4EB;
    margin: 0 0 0.65rem 0;
}
.tt-brand-tagline span {
    font-style: italic;
    background: linear-gradient(135deg, #FFFFFF 20%, #F5D77F 70%, #D4AF37 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}
.tt-brand-desc {
    color: #C3B49E;
    font-size: 0.88rem;
    line-height: 1.55;
    max-width: 320px;
    margin: 0 0 1.75rem 0;
}

/* 3 Feature Trio Items */
.tt-features-trio-row {
    display: flex;
    align-items: center;
    gap: 1.15rem;
    padding-top: 1.25rem;
    border-top: 1px solid rgba(212, 175, 55, 0.25);
}
.tt-feat-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    gap: 4px;
}
.tt-feat-item i {
    color: #ECC880;
    font-size: 1.1rem;
    margin-bottom: 2px;
}
.tt-feat-item span {
    font-size: 0.65rem;
    color: #E2D9CF;
    line-height: 1.25;
    font-weight: 500;
}
.tt-feat-sep {
    width: 1px;
    height: 30px;
    background: rgba(212, 175, 55, 0.3);
}

/* S-Curve Glowing Divider */
.tt-gold-wave-curve {
    position: absolute;
    top: 0;
    bottom: 0;
    left: 48%;
    width: 60px;
    height: 100%;
    pointer-events: none;
    z-index: 3;
}

/* RIGHT FORM PANEL */
.atelier-form-panel {
    flex: 1.15;
    position: relative;
    background: #0E0A07;
    padding: 2.25rem 2.5rem;
    display: flex;
    flex-direction: column;
    justify-content: center;
}
.tt-glow-form-container {
    background: transparent;
}

/* Password Requirement Validation Box */
.tt-pass-req-box {
    background: rgba(22, 16, 11, 0.92);
    border: 1px solid rgba(212, 175, 55, 0.25);
    border-radius: 12px;
    padding: 0.65rem 0.95rem;
    margin-top: -0.35rem;
    margin-bottom: 0.75rem;
    font-size: 0.76rem;
    color: #A3907C;
}
.tt-pass-req-box .tt-req-item {
    display: flex;
    align-items: center;
    gap: 6px;
    margin-bottom: 3px;
    transition: color 0.2s ease;
}
.tt-pass-req-box .tt-req-item:last-child {
    margin-bottom: 0;
}
.tt-pass-req-box .tt-req-item.valid {
    color: #34D399;
}
.tt-pass-req-box .tt-req-item.invalid {
    color: #F87171;
}

/* Nav Switch Pills */
.tt-nav-pill-switcher {
    display: flex;
    background: rgba(25, 18, 12, 0.9);
    border: 1px solid rgba(212, 175, 55, 0.25);
    border-radius: 50px;
    padding: 4px;
    margin-bottom: 1.5rem;
    gap: 4px;
}
.tt-nav-pill-btn {
    flex: 1;
    padding: 0.6rem 1rem;
    border-radius: 50px;
    border: none;
    background: transparent;
    color: #CFC3B5;
    font-size: 0.88rem;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: all 0.25s ease;
}
.tt-nav-pill-btn.active {
    background: linear-gradient(135deg, #ECC880 0%, #D4AF37 60%, #B8860B 100%);
    color: #140E0A;
    font-weight: 700;
    box-shadow: 0 4px 14px rgba(212, 175, 55, 0.4);
}

/* Input Fields */
.tt-field-wrap {
    position: relative;
    margin-bottom: 0.85rem;
}
.tt-field-icon {
    position: absolute;
    left: 1.25rem;
    top: 50%;
    transform: translateY(-50%);
    color: #8C7B68;
    font-size: 0.95rem;
    pointer-events: none;
    transition: color 0.2s;
}
.atelier-auth-card .tt-pill-input,
.atelier-auth-card input.tt-pill-input,
.atelier-auth-card input[type="text"].tt-pill-input,
.atelier-auth-card input[type="email"].tt-pill-input,
.atelier-auth-card input[type="tel"].tt-pill-input,
.atelier-auth-card input[type="password"].tt-pill-input,
.atelier-auth-card .atelier-otp-input,
.atelier-auth-card input#modalOtpInput {
    width: 100% !important;
    background-color: rgba(26, 19, 13, 0.88) !important;
    background: rgba(26, 19, 13, 0.88) !important;
    border: 1.5px solid rgba(212, 175, 55, 0.38) !important;
    border-radius: 50px !important;
    padding: 0.75rem 2.85rem 0.75rem 2.85rem !important;
    color: #FAF4EB !important;
    font-size: 0.88rem !important;
    outline: none !important;
    transition: all 0.25s ease !important;
    box-sizing: border-box !important;
    box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.4) !important;
}

.atelier-auth-card .tt-pill-input::placeholder,
.atelier-auth-card input.tt-pill-input::placeholder {
    color: #8C7B68 !important;
    opacity: 1 !important;
}

.atelier-auth-card .tt-pill-input:focus,
.atelier-auth-card input.tt-pill-input:focus,
.atelier-auth-card input#modalOtpInput:focus {
    border-color: #ECC880 !important;
    background-color: rgba(36, 26, 18, 0.95) !important;
    background: rgba(36, 26, 18, 0.95) !important;
    box-shadow: 0 0 16px rgba(212, 175, 55, 0.35), inset 0 2px 4px rgba(0, 0, 0, 0.3) !important;
    color: #FFFFFF !important;
}

.atelier-auth-card input#modalOtpInput {
    background-color: rgba(26, 19, 13, 0.92) !important;
    background: rgba(26, 19, 13, 0.92) !important;
    color: #F5D77F !important;
    border: 1.5px solid #D4AF37 !important;
    border-radius: 14px !important;
    box-shadow: 0 6px 20px rgba(0, 0, 0, 0.45), inset 0 2px 4px rgba(0, 0, 0, 0.5) !important;
}
.tt-pill-input:focus ~ .tt-field-icon {
    color: #ECC880;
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
    font-size: 0.95rem;
}
.tt-eye-btn:hover {
    color: #ECC880;
}

/* Meta Row (Remember & Forgot) */
.tt-meta-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    margin-bottom: 1.25rem;
    font-size: 0.82rem;
}
.tt-checkbox-wrap {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: #CFC3B5;
    cursor: pointer;
    user-select: none;
}
.tt-checkbox-wrap input {
    accent-color: #D4AF37;
    width: 15px;
    height: 15px;
    cursor: pointer;
}
.tt-forgot-link {
    color: #ECC880;
    text-decoration: none;
    font-weight: 600;
}
.tt-forgot-link:hover {
    text-decoration: underline;
}

/* Submit Action Button */
.tt-gold-submit-btn {
    width: 100%;
    height: 48px;
    border-radius: 50px;
    background: linear-gradient(135deg, #ECC880 0%, #D4AF37 55%, #B8860B 100%);
    border: none;
    color: #140E0A;
    font-size: 0.95rem;
    font-weight: 700;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    box-shadow: 0 6px 20px rgba(212, 175, 55, 0.35);
    transition: all 0.25s;
    margin-bottom: 1.25rem;
}
.tt-gold-submit-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 8px 24px rgba(212, 175, 55, 0.5);
    background: linear-gradient(135deg, #F5D77F 0%, #ECC880 60%, #C59B27 100%);
}

/* Social Divider */
.tt-social-divider {
    text-align: center;
    position: relative;
    margin-bottom: 1.15rem;
}
.tt-social-divider::before {
    content: '';
    position: absolute;
    top: 50%;
    left: 0;
    right: 0;
    height: 1px;
    background: rgba(212, 175, 55, 0.25);
}
.tt-social-divider span {
    position: relative;
    background: #0E0A07;
    padding: 0 12px;
    font-size: 0.68rem;
    font-weight: 700;
    letter-spacing: 0.12em;
    color: #8C7B68;
    text-transform: uppercase;
}

/* Google Auth Button */
.tt-google-auth-btn {
    width: 100%;
    height: 46px;
    border-radius: 50px;
    background: rgba(255, 255, 255, 0.04);
    border: 1px solid rgba(212, 175, 55, 0.35);
    color: #FAF4EB;
    font-size: 0.88rem;
    font-weight: 600;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    cursor: pointer;
    transition: all 0.25s;
    margin-bottom: 1.25rem;
}
.tt-google-auth-btn:hover {
    background: rgba(255, 255, 255, 0.08);
    border-color: #ECC880;
    transform: translateY(-1px);
}

/* Bottom Switch Link */
.tt-bottom-switch-link {
    text-align: center;
    font-size: 0.82rem;
    color: #9C8C7D;
}
.tt-bottom-switch-link a {
    color: #ECC880;
    font-weight: 700;
    text-decoration: none;
    margin-left: 4px;
}
.tt-bottom-switch-link a:hover {
    text-decoration: underline;
}

/* Alert Box */
.tt-auth-alert {
    padding: 10px 14px;
    border-radius: 12px;
    font-size: 0.82rem;
    margin-bottom: 1rem;
    text-align: center;
}

/* OTP Success Verification Overlay Animation */
.tt-verified-success-overlay {
    position: absolute;
    inset: 0;
    background: rgba(14, 10, 6, 0.94);
    backdrop-filter: blur(12px);
    -webkit-backdrop-filter: blur(12px);
    border-radius: 26px;
    z-index: 50;
    display: flex;
    flex-direction: column;
    align-items: center;
    justify-content: center;
    padding: 2rem;
    text-align: center;
    animation: ttFadeIn 0.35s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}

@keyframes ttFadeIn {
    from { opacity: 0; transform: scale(0.95); }
    to { opacity: 1; transform: scale(1); }
}

.tt-success-checkmark-circle {
    width: 82px;
    height: 82px;
    border-radius: 50%;
    background: linear-gradient(135deg, rgba(16, 185, 129, 0.2) 0%, rgba(5, 150, 105, 0.35) 100%);
    border: 2px solid #10B981;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 1.25rem;
    box-shadow: 0 0 35px rgba(16, 185, 129, 0.45);
    animation: ttPulseSuccess 1.5s infinite alternate;
}

@keyframes ttPulseSuccess {
    from { transform: scale(1); box-shadow: 0 0 25px rgba(16, 185, 129, 0.35); }
    to { transform: scale(1.08); box-shadow: 0 0 45px rgba(16, 185, 129, 0.65); }
}

.tt-success-checkmark-circle i {
    font-size: 2.6rem;
    color: #10B981;
    animation: ttCheckBounce 0.5s ease-out;
}

@keyframes ttCheckBounce {
    0% { transform: scale(0) rotate(-45deg); opacity: 0; }
    70% { transform: scale(1.2) rotate(5deg); }
    100% { transform: scale(1) rotate(0deg); opacity: 1; }
}

/* Responsive Modal — Mobile & Tablet Perfection */
@media (max-width: 860px) {
    .atelier-auth-overlay {
        padding: 0.75rem !important;
        align-items: center;
        justify-content: flex-start;
    }
    .atelier-auth-card {
        flex-direction: column;
        max-width: 440px;
        width: 100%;
        margin: auto;
        border-radius: 22px;
        box-shadow: 0 15px 45px rgba(0, 0, 0, 0.95), 0 0 30px rgba(212, 175, 55, 0.25);
    }
    .tt-gold-wave-curve {
        display: none;
    }
    .atelier-brand-panel {
        display: none !important;
    }
    .atelier-form-panel {
        padding: 2.25rem 1.35rem 1.75rem 1.35rem;
    }
    .tt-nav-pill-switcher {
        margin-bottom: 1.25rem;
    }
    .tt-nav-pill-btn {
        padding: 0.55rem 0.85rem;
        font-size: 0.84rem;
    }
    .atelier-auth-card .tt-pill-input,
    .atelier-auth-card input.tt-pill-input,
    .atelier-auth-card input[type="text"].tt-pill-input,
    .atelier-auth-card input[type="email"].tt-pill-input,
    .atelier-auth-card input[type="tel"].tt-pill-input,
    .atelier-auth-card input[type="password"].tt-pill-input {
        height: 46px !important;
        font-size: 0.86rem !important;
        padding-left: 2.75rem !important;
    }
    .tt-gold-submit-btn {
        height: 46px;
        font-size: 0.9rem;
    }
    .tt-google-auth-btn {
        height: 44px;
        font-size: 0.84rem;
    }
    .atelier-auth-close-btn {
        top: 0.85rem;
        right: 0.85rem;
        width: 30px;
        height: 30px;
        background: rgba(255, 255, 255, 0.12);
    }
}

@media (max-width: 480px) {
    .atelier-auth-overlay {
        padding: 0.5rem !important;
    }
    .atelier-auth-card {
        max-width: 100%;
        border-radius: 18px;
    }
    .atelier-form-panel {
        padding: 2rem 1.15rem 1.5rem 1.15rem;
    }
    .tt-checkbox-wrap span, .tt-forgot-link {
        font-size: 0.76rem;
    }
}
</style>

<script src="https://accounts.google.com/gsi/client" async defer></script>
<script>
let modalPendingRedirectUrl = null;
let modalAuthTargetEmail = '';
let isGoogleVerificationFlow = false;
let otpCountdownTimerInterval = null;

function openAtelierAuthModal(redirectUrl = null) {
    try {
        localStorage.removeItem('tt_saved_credentials');
        const eIn = document.getElementById('modalLoginEmail');
        const pIn = document.getElementById('modalLoginPassword');
        if (eIn) eIn.value = '';
        if (pIn) pIn.value = '';
    } catch(e){}

    hideModalAlert();
    const lReq = document.getElementById('loginPassRequirements');
    if (lReq) lReq.style.display = 'none';
    const rReq = document.getElementById('regPassRequirements');
    if (rReq) rReq.style.display = 'none';

    const overlay = document.getElementById('modalOtpVerifiedOverlay');
    if (overlay) overlay.style.display = 'none';

    modalPendingRedirectUrl = redirectUrl;
    const modal = document.getElementById('atelierAuthModalOverlay');
    if (modal) {
        modal.scrollTop = 0;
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
    const googleForm = document.getElementById('modalGoogleEmailForm');
    hideModalAlert();

    if (tab === 'login') {
        if (navSwitch) navSwitch.style.display = 'flex';
        if (loginBtn) loginBtn.classList.add('active');
        if (regBtn) regBtn.classList.remove('active');
        if (loginForm) loginForm.style.display = 'block';
        if (regForm) regForm.style.display = 'none';
        if (otpForm) otpForm.style.display = 'none';
        if (googleForm) googleForm.style.display = 'none';
    } else if (tab === 'register') {
        if (navSwitch) navSwitch.style.display = 'flex';
        if (regBtn) regBtn.classList.add('active');
        if (loginBtn) loginBtn.classList.remove('active');
        if (regForm) regForm.style.display = 'block';
        if (loginForm) loginForm.style.display = 'none';
        if (otpForm) otpForm.style.display = 'none';
        if (googleForm) googleForm.style.display = 'none';
    } else if (tab === 'otp') {
        if (navSwitch) navSwitch.style.display = 'none';
        if (loginForm) loginForm.style.display = 'none';
        if (regForm) regForm.style.display = 'none';
        if (otpForm) otpForm.style.display = 'block';
        if (googleForm) googleForm.style.display = 'none';
    } else if (tab === 'google_input') {
        if (navSwitch) navSwitch.style.display = 'none';
        if (loginForm) loginForm.style.display = 'none';
        if (regForm) regForm.style.display = 'none';
        if (otpForm) otpForm.style.display = 'none';
        if (googleForm) googleForm.style.display = 'block';
        setTimeout(() => {
            const gIn = document.getElementById('modalGoogleEmailInput');
            if (gIn) gIn.focus();
        }, 100);
    }
}

function validateAuthPassword(inputId, containerId) {
    const input = document.getElementById(inputId);
    const box = document.getElementById(containerId);
    if (!input || !box) return;

    const val = input.value;
    if (!val) {
        box.style.display = 'none';
        return;
    }
    box.style.display = 'block';

    const hasLen = val.length >= 8;
    const hasCase = /[A-Z]/.test(val) && /[a-z]/.test(val);
    const hasNum = /[0-9]/.test(val);

    const prefix = containerId === 'loginPassRequirements' ? 'login' : 'reg';
    const elLen = document.getElementById(prefix + 'ReqLen');
    const elCase = document.getElementById(prefix + 'ReqCase');
    const elNum = document.getElementById(prefix + 'ReqNum');

    if (elLen) {
        elLen.className = 'tt-req-item ' + (hasLen ? 'valid' : 'invalid');
        elLen.querySelector('i').className = hasLen ? 'fas fa-check-circle' : 'far fa-circle';
    }
    if (elCase) {
        elCase.className = 'tt-req-item ' + (hasCase ? 'valid' : 'invalid');
        elCase.querySelector('i').className = hasCase ? 'fas fa-check-circle' : 'far fa-circle';
    }
    if (elNum) {
        elNum.className = 'tt-req-item ' + (hasNum ? 'valid' : 'invalid');
        elNum.querySelector('i').className = hasNum ? 'fas fa-check-circle' : 'far fa-circle';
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
    const icon = btn.querySelector('i');
    if (field.type === 'password') {
        field.type = 'text';
        if (icon) {
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        }
    } else {
        field.type = 'password';
        if (icon) {
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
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

    if (!password || password.length < 6) {
        showModalAlert('Please enter your account password (at least 6 characters).');
        return;
    }

    btn.disabled = true;
    btn.innerHTML = '<span>Authenticating...</span>';

    try {
        const res = await fetch(window.BASE_URL + '/client/api/auth.php?action=login', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ email, password, remember })
        });
        const data = await res.json();

        if (data.success) {
            const userKey = (data.user && data.user.email ? data.user.email : email).toLowerCase().trim();
            try {
                localStorage.setItem('tt_user_email', userKey);
                if (data.user && data.user.customer_uid) {
                    localStorage.setItem('tt_user_uid', data.user.customer_uid);
                }
            } catch(e){}
            if (window.CartStore && typeof window.CartStore.migrateGuestCart === 'function') {
                window.CartStore.migrateGuestCart(userKey);
            } else {
                localStorage.setItem('tt_active_cart_user', userKey);
                if (window.CartStore) window.CartStore.updateBadges();
            }

            showModalAlert('Welcome back! Loading your bespoke session...', 'success');
            setTimeout(() => {
                closeAtelierAuthModal();
                if (modalPendingRedirectUrl) {
                    window.location.href = modalPendingRedirectUrl;
                } else {
                    window.location.reload();
                }
            }, 1000);
        } else {
            showModalAlert(data.message || 'Invalid email/username or password.');
        }
    } catch (err) {
        showModalAlert('Network connection error during sign in.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = `<span>Sign In</span> <i class="fas fa-arrow-right"></i>`;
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

    // Frontend Password Validation Check
    if (password.length < 8 || !/[A-Z]/.test(password) || !/[a-z]/.test(password) || !/[0-9]/.test(password)) {
        showModalAlert('Password must be at least 8 characters long and contain uppercase, lowercase, and numeric characters.');
        const reqBox = document.getElementById('regPassRequirements');
        if (reqBox) reqBox.style.display = 'block';
        return;
    }

    btn.disabled = true;
    btn.innerHTML = '<span>Creating Account...</span>';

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
            
            const newEmailKey = email.toLowerCase().trim();
            if (window.CartStore && typeof window.CartStore.migrateGuestCart === 'function') {
                window.CartStore.migrateGuestCart(newEmailKey);
            } else {
                localStorage.setItem('tt_active_cart_user', newEmailKey);
                if (window.CartStore) window.CartStore.updateBadges();
            }

            switchModalAuthTab('otp');
            document.getElementById('modalOtpTargetEmail').innerText = email;

            let successMsg = `Account created! Verification passcode has been sent to your registered email (${email}).`;
            showModalAlert(successMsg, 'success');
            startOtpCountdown(30);
            setTimeout(() => {
                const otpIn = document.getElementById('modalOtpInput');
                if (otpIn) {
                    otpIn.value = '';
                    otpIn.focus();
                }
            }, 100);
        } else {
            showModalAlert(data.message || 'Registration failed.');
        }
    } catch (err) {
        showModalAlert('Network or server error during registration.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = `<span>Create Account</span> <i class="fas fa-arrow-right"></i>`;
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
    btn.innerHTML = '<span>Verifying Passcode...</span>';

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
            const verifiedEmail = (modalAuthTargetEmail || '').toLowerCase().trim();
            if (verifiedEmail) {
                try {
                    localStorage.setItem('tt_user_email', verifiedEmail);
                    if (data.customer_uid) {
                        localStorage.setItem('tt_user_uid', data.customer_uid);
                    }
                } catch(e){}
                if (window.CartStore && typeof window.CartStore.migrateGuestCart === 'function') {
                    window.CartStore.migrateGuestCart(verifiedEmail);
                } else {
                    localStorage.setItem('tt_active_cart_user', verifiedEmail);
                    if (window.CartStore) window.CartStore.updateBadges();
                }
            }

            const isReturning = data.is_existing_user || (data.message && data.message.toLowerCase().includes('welcome back'));
            const successMsg = isReturning 
                ? (data.message || 'Welcome Back! You have successfully signed in.') 
                : (data.message || 'OTP Verified! Registration Successful — Welcome to Thread & Tale!');
            showModalAlert(successMsg, 'success');

            // Trigger Luxurious "OTP Verified!" Animated Modal Overlay
            showOtpVerifiedAnimation(data);

            setTimeout(() => {
                closeAtelierAuthModal();
                if (modalPendingRedirectUrl) {
                    window.location.href = modalPendingRedirectUrl;
                } else {
                    window.location.reload();
                }
            }, 1800);
        } else {
            showModalAlert(data.message || 'Invalid or expired OTP code.');
        }
    } catch(err) {
        showModalAlert('Server error during OTP verification.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = `<span>Confirm &amp; Proceed to Checkout</span> <i class="fas fa-check"></i>`;
    }
}

function showOtpVerifiedAnimation(data) {
    const card = document.querySelector('.atelier-auth-card');
    if (!card) return;

    let overlay = document.getElementById('modalOtpVerifiedOverlay');
    if (!overlay) {
        overlay = document.createElement('div');
        overlay.id = 'modalOtpVerifiedOverlay';
        overlay.className = 'tt-verified-success-overlay';
        card.appendChild(overlay);
    }

    const uid = data.customer_uid ? `<div style="font-size:0.85rem; color:#ECC880; margin-top:8px; font-family:monospace; letter-spacing:1px;">Client ID: <strong>${data.customer_uid}</strong></div>` : '';

    overlay.innerHTML = `
        <div class="tt-success-checkmark-circle">
            <i class="fas fa-check"></i>
        </div>
        <h3 style="font-family:'Playfair Display',Georgia,serif; font-size:1.6rem; color:#FAF4EB; margin:0 0 6px 0; font-weight:700;">
            OTP Verified!
        </h3>
        <p style="color:#34D399; font-size:0.95rem; font-weight:600; margin:0 0 8px 0;">
            Registration Successful
        </p>
        <p style="color:#C3B49E; font-size:0.82rem; margin:0; max-width:280px; line-height:1.4;">
            Your credentials have been dispatched to your email address. Loading your bespoke session...
        </p>
        ${uid}
    `;
    overlay.style.display = 'flex';
}

function startOtpCountdown(durationSeconds) {
    clearInterval(otpCountdownTimerInterval);
    let rem = durationSeconds;
    const display = document.getElementById('otpCountdownTimer');

    otpCountdownTimerInterval = setInterval(() => {
        const m = Math.floor(rem / 60);
        const s = rem % 60;
        if (display) {
            display.textContent = `${m.toString().padStart(2, '0')}:${s.toString().padStart(2, '0')}`;
        }
        if (--rem < 0) {
            clearInterval(otpCountdownTimerInterval);
            if (display) display.textContent = 'EXPIRED';
        }
    }, 1000);
}

async function handleModalResendOtp() {
    hideModalAlert();
    try {
        const res = await fetch(window.BASE_URL + '/client/api/auth.php?action=resend_otp', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email: modalAuthTargetEmail })
        });
        const data = await res.json();
        if (data.success) {
            showModalAlert('New verification passcode dispatched to your email!', 'success');
            startOtpCountdown(600);
        } else {
            showModalAlert(data.message || 'Could not resend passcode.');
        }
    } catch(e) {
        showModalAlert('Network error resending passcode.');
    }
}

const GOOGLE_CLIENT_ID = "230437955135-usep0jbgcvakbsdkjr5tp8q4v963a97s.apps.googleusercontent.com";

function loadGoogleGsiScript(callback) {
    if (window.google && google.accounts && google.accounts.oauth2) {
        if (callback) callback();
        return;
    }
    const existing = document.getElementById('google-gsi-client-script');
    if (!existing) {
        const script = document.createElement('script');
        script.id = 'google-gsi-client-script';
        script.src = 'https://accounts.google.com/gsi/client';
        script.async = true;
        script.defer = true;
        script.onload = () => { if (callback) callback(); };
        script.onerror = () => {
            promptManualGoogleEmail();
        };
        document.head.appendChild(script);
    } else {
        existing.addEventListener('load', () => { if (callback) callback(); });
    }
}

function handleContinueWithGoogle() {
    hideModalAlert();

    // 1. If Google Identity Services (GIS) library is loaded, launch native popup account chooser!
    // This immediately pops up Google's account selection popup without full page redirect_uri mismatch
    if (window.google && google.accounts && google.accounts.oauth2) {
        try {
            const tokenClient = google.accounts.oauth2.initTokenClient({
                client_id: GOOGLE_CLIENT_ID,
                scope: 'email profile openid',
                prompt: 'select_account',
                callback: (tokenResponse) => {
                    if (tokenResponse && tokenResponse.access_token) {
                        showModalAlert('<i class="fas fa-spinner fa-spin"></i> Retrieving Google account profile...', 'success');
                        fetch('https://www.googleapis.com/oauth2/v3/userinfo', {
                            headers: { 'Authorization': `Bearer ${tokenResponse.access_token}` }
                        })
                        .then(r => r.json())
                        .then(profile => {
                            if (profile && profile.email) {
                                processGoogleAccountVerification(profile.email, profile.name || 'Atelier Client');
                            } else {
                                showModalAlert('Could not retrieve email from selected Google account.');
                            }
                        })
                        .catch(() => {
                            showModalAlert('Network error while verifying Google account.');
                        });
                    }
                }
            });
            tokenClient.requestAccessToken({ prompt: 'select_account' });
            return;
        } catch (err) {
            console.warn('GIS TokenClient fallback to redirect:', err);
        }
    }

    // 2. Standard OAuth 2.0 Authorization Code Flow
    const redirectAuthUrl = window.BASE_URL + '/client/api/google_auth_redirect.php';
    window.location.href = redirectAuthUrl;
}

function promptManualGoogleEmail() {
    hideModalAlert();
    switchModalAuthTab('google_input');
}

async function handleModalGoogleManualSubmit(e) {
    e.preventDefault();
    hideModalAlert();
    const gInput = document.getElementById('modalGoogleEmailInput');
    const btn = document.getElementById('modalGoogleSubmitBtn');
    if (!gInput) return;

    const email = gInput.value.trim().toLowerCase();
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
        showModalAlert('Please enter a valid Google email address.');
        return;
    }

    if (btn) {
        btn.disabled = true;
        btn.innerHTML = '<span>Verifying &amp; Sending Code...</span>';
    }

    try {
        await processGoogleAccountVerification(email, email.split('@')[0]);
    } finally {
        if (btn) {
            btn.disabled = false;
            btn.innerHTML = `<span>Continue &amp; Send Code</span> <i class="fas fa-arrow-right"></i>`;
        }
    }
}

async function processGoogleAccountVerification(email, name) {
    modalAuthTargetEmail = email;
    isGoogleVerificationFlow = true;

    const googleEmailKey = (email || '').toLowerCase().trim();
    if (googleEmailKey) {
        if (window.CartStore && typeof window.CartStore.migrateGuestCart === 'function') {
            window.CartStore.migrateGuestCart(googleEmailKey);
        } else {
            localStorage.setItem('tt_active_cart_user', googleEmailKey);
            if (window.CartStore) window.CartStore.updateBadges();
        }
    }

    showModalAlert('<i class="fas fa-spinner fa-spin"></i> Connecting to Google &amp; preparing OTP...', 'success');

    try {
        const res = await fetch(window.BASE_URL + '/client/api/auth.php?action=google_auth', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email, name })
        });
        const data = await res.json();

        if (data.success) {
            switchModalAuthTab('otp');
            const targetEl = document.getElementById('modalOtpTargetEmail');
            if (targetEl) targetEl.innerText = email;
            
            let alertHtml = `Google OTP verification code sent to your registered email (${email})!`;
            const otpInput = document.getElementById('modalOtpInput');
            if (otpInput) otpInput.value = '';
            showModalAlert(alertHtml, 'success');
            startOtpCountdown(30);
        } else {
            showModalAlert(data.message || 'Google verification initiation failed.');
        }
    } catch(err) {
        showModalAlert('Network error during Google sign in.');
    }
}
</script>
