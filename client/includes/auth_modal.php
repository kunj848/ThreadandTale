<?php
/**
 * Thread & Tale — Atelier Ultra-Luxury Split Screen Auth Modal
 * Exact Match to Uploaded Design Mockups:
 * - Fluid Responsive Split-Screen Layout (Fits Any Screen Without Any Cutoff)
 * - Left Panel: Warm Boutique Wardrobe Scene, Monogram & "Style Your Story" with Floating Amber Sparks
 * - Organic S-Curve Glowing Gold Ribbon Divider
 * - Right Panel: Golden Glowing Glassmorphism Card with Breathing Border Glow Animation
 * - Smooth Sliding Form Translation Animations (Login <-> Register <-> OTP)
 * - Bulletproof Inline SVGs for All Field Icons (No missing icons)
 * - Light-Sweep Shimmer Hover Effects on Gold Action Buttons
 * - Matching Luxury 6-Digit OTP Verification Screen with 1-Click Auto-Fill & Countdown
 * - Full REST API Integration connecting to SQLite and MongoDB Atlas
 */
?>
<div id="atelierAuthModalOverlay" class="atelier-auth-overlay">
    <div class="atelier-auth-backdrop" onclick="closeAtelierAuthModal()"></div>

    <div class="atelier-auth-card">
        <!-- Close Button with Golden Hover Rotation -->
        <button type="button" class="atelier-auth-close-btn" onclick="closeAtelierAuthModal()" title="Close">
            <svg width="14" height="14" viewBox="0 0 14 14" fill="none">
                <path d="M1 1L13 13M1 13L13 1" stroke="currentColor" stroke-width="2" stroke-linecap="round"/>
            </svg>
        </button>

        <!-- ==============================================================================
             LEFT PANEL: Luxury Brand Monogram, Wardrobe Atmosphere & "Style Your Story"
             ============================================================================== -->
        <div class="atelier-brand-panel">
            <!-- Warm Ambient Light Particles -->
            <div class="tt-ambient-spark spark-1"></div>
            <div class="tt-ambient-spark spark-2"></div>
            <div class="tt-ambient-spark spark-3"></div>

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

        <!-- Smooth Glowing Golden S-Curve Ribbon Divider -->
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
             RIGHT PANEL: Floating Golden Glass Form Container (Scrollable & Zero Cutoff)
             ============================================================================== -->
        <div class="atelier-form-panel">
            <div class="tt-glow-form-container">
                <!-- Login vs Register Tab Switcher -->
                <div class="tt-nav-pill-switcher" id="modalAuthNavSwitch">
                    <button type="button" id="modalTabLoginBtn" class="tt-nav-pill-btn" onclick="switchModalAuthTab('login')">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                            <circle cx="12" cy="7" r="4"></circle>
                        </svg>
                        <span>Login</span>
                    </button>
                    <button type="button" id="modalTabRegisterBtn" class="tt-nav-pill-btn active" onclick="switchModalAuthTab('register')">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="8.5" cy="7" r="4"></circle>
                            <line x1="20" y1="8" x2="20" y2="14"></line>
                            <line x1="23" y1="11" x2="17" y2="11"></line>
                        </svg>
                        <span>Register</span>
                    </button>
                </div>

                <!-- Alert Message Box -->
                <div id="modalAuthAlert" class="tt-auth-alert" style="display: none;"></div>

                <!-- 1. SIGN IN (LOGIN) FORM -->
                <form id="modalLoginForm" onsubmit="handleModalLogin(event)" autocomplete="on" style="display: none;" class="tt-animated-form">
                    <div class="tt-field-wrap">
                        <span class="tt-field-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                        </span>
                        <input type="text" id="modalLoginEmail" name="username" class="tt-pill-input" required placeholder="Email or Username" autocomplete="username">
                    </div>

                    <div class="tt-field-wrap">
                        <span class="tt-field-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                        </span>
                        <input type="password" id="modalLoginPassword" name="password" class="tt-pill-input" required placeholder="Password" autocomplete="current-password">
                        <button type="button" class="tt-eye-btn" onclick="toggleModalPassword('modalLoginPassword', this)" title="Show/Hide Password">
                            <svg class="eye-open" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>

                    <div class="tt-meta-row">
                        <label class="tt-checkbox-wrap">
                            <input type="checkbox" id="modalLoginRemember">
                            <span>Remember me</span>
                        </label>
                        <a href="javascript:void(0)" onclick="alert('Password reset instructions will be sent to your email.')" class="tt-forgot-link">
                            Forgot Password?
                        </a>
                    </div>

                    <button type="submit" id="modalLoginSubmitBtn" class="tt-gold-submit-btn">
                        <span>Sign In</span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                            <polyline points="12 5 19 12 12 19"></polyline>
                        </svg>
                    </button>

                    <div class="tt-social-divider">
                        <span>or continue with</span>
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
                <form id="modalRegisterForm" onsubmit="handleModalRegister(event)" autocomplete="on" class="tt-animated-form">
                    <div class="tt-field-wrap">
                        <span class="tt-field-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"></path>
                                <circle cx="12" cy="7" r="4"></circle>
                            </svg>
                        </span>
                        <input type="text" id="modalRegUsername" name="fullname" class="tt-pill-input" required placeholder="Full Name" autocomplete="name">
                    </div>

                    <div class="tt-field-wrap">
                        <span class="tt-field-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"></path>
                                <polyline points="22,6 12,13 2,6"></polyline>
                            </svg>
                        </span>
                        <input type="email" id="modalRegEmail" name="email" class="tt-pill-input" required placeholder="Email" autocomplete="email">
                    </div>

                    <div class="tt-field-wrap">
                        <span class="tt-field-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="5" y="2" width="14" height="20" rx="2" ry="2"></rect>
                                <line x1="12" y1="18" x2="12.01" y2="18"></line>
                            </svg>
                        </span>
                        <input type="tel" id="modalRegPhone" name="phone" class="tt-pill-input" placeholder="Mobile Number" autocomplete="tel">
                    </div>

                    <div class="tt-field-wrap">
                        <span class="tt-field-icon">
                            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                                <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                            </svg>
                        </span>
                        <input type="password" id="modalRegPassword" name="password" class="tt-pill-input" required placeholder="Password" minlength="6" autocomplete="new-password">
                        <button type="button" class="tt-eye-btn" onclick="toggleModalPassword('modalRegPassword', this)" title="Show/Hide Password">
                            <svg class="eye-open" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                        </button>
                    </div>

                    <div class="tt-terms-wrap">
                        <label class="tt-checkbox-wrap">
                            <input type="checkbox" id="modalRegAgree" required checked>
                            <span>I agree to <a href="<?= base_url('client/terms.php') ?>" target="_blank">Terms &amp; Privacy Policy</a></span>
                        </label>
                    </div>

                    <button type="submit" id="modalRegSubmitBtn" class="tt-gold-submit-btn">
                        <span>Create Account</span>
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round">
                            <line x1="5" y1="12" x2="19" y2="12"></line>
                            <polyline points="12 5 19 12 12 19"></polyline>
                        </svg>
                    </button>

                    <div class="tt-social-divider">
                        <span>or continue with</span>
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

                <!-- 3. OTP VERIFICATION FORM (Matching Image 1 Exact Design) -->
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

                    <!-- Single 6-Digit OTP Box Matching Image 1 -->
                    <div style="margin-bottom: 1.25rem; text-align: center;">
                        <input type="text" id="modalOtpInput" maxlength="6" pattern="[0-9]{6}" required placeholder="------" class="atelier-otp-input" inputmode="numeric" autocomplete="one-time-code" style="width: 100%; max-width: 270px; height: 52px; text-align: center; font-size: 1.85rem; letter-spacing: 12px; font-weight: 700; border: 1.5px solid #D4AF37; border-radius: 14px; background: #FFFFFF; color: #1A120B; outline: none; margin: 0 auto; display: block; box-shadow: 0 6px 20px rgba(0, 0, 0, 0.25);">
                    </div>

                    <div class="tt-otp-meta-timer" style="margin-bottom: 1.25rem; display: flex; align-items: center; justify-content: center; gap: 6px; font-size: 0.82rem; color: #A3907C;">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="#D4AF37" stroke-width="2">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"></rect>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"></path>
                        </svg>
                        <span>Security Guard &bull; Expires in <strong id="otpCountdownTimer" style="color: #F5D77F;">10:00</strong></span>
                    </div>

                    <button type="submit" id="modalOtpSubmitBtn" class="tt-gold-submit-btn" style="width: 100%; height: 48px; border-radius: 50px; background: linear-gradient(135deg, #C59B27 0%, #D4AF37 100%); color: #FFFFFF; font-weight: 700; font-size: 0.95rem; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 8px; box-shadow: 0 6px 18px rgba(197, 155, 39, 0.35);">
                        <span>Confirm &amp; Proceed to Bag</span>
                        <i class="fas fa-check"></i>
                    </button>

                    <div class="tt-otp-resend-wrap" style="text-align: center; margin-top: 1rem;">
                        <button type="button" onclick="handleModalResendOtp()" class="tt-resend-btn" style="background: none; border: none; color: #D4AF37; font-size: 0.88rem; font-weight: 600; cursor: pointer;">
                            <i class="fas fa-redo"></i> Resend Verification Code
                        </button>
                    </div>
                </form>

            </div>
        </div>
    </div>
</div>

<!-- ==============================================================================
     HAUTE COUTURE LUXURY STYLES (No Cutoff, Fluid Responsive & Dynamic Glow)
     ============================================================================== -->
<style>
:root {
    --gold-glow: #D4AF37;
    --gold-bright: #F5D77F;
    --gold-deep: #AA771C;
    --dark-base: #0B0907;
    --dark-surface: rgba(20, 16, 12, 0.92);
}

/* Master Overlay */
.atelier-auth-overlay {
    position: fixed;
    inset: 0;
    z-index: 999999;
    display: none;
    padding: 1.25rem;
    opacity: 0;
    transition: opacity 0.35s cubic-bezier(0.16, 1, 0.3, 1);
    overflow-y: auto;
    -webkit-overflow-scrolling: touch;
    touch-action: pan-y;
    overscroll-behavior-y: contain;
    box-sizing: border-box;
}
.atelier-auth-overlay.show {
    display: flex;
    flex-direction: column;
    align-items: center;
    opacity: 1;
}

.atelier-auth-backdrop {
    position: fixed;
    inset: 0;
    background: rgba(5, 4, 3, 0.88);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
}

/* Split Card (Fully Responsive & Clamped to Avoid Any Cutoff) */
.atelier-auth-card {
    position: relative;
    z-index: 2;
    width: 100%;
    max-width: 980px;
    max-height: calc(100vh - 2.5rem);
    background: #0B0907;
    border-radius: 30px;
    border: 1.5px solid rgba(212, 175, 55, 0.45);
    box-shadow: 0 25px 70px rgba(0, 0, 0, 0.9), 0 0 55px rgba(212, 175, 55, 0.22);
    display: flex;
    overflow: hidden;
    margin: auto;
    transform: scale(0.94) translateY(12px);
    transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1);
    touch-action: pan-y;
}
.atelier-auth-overlay.show .atelier-auth-card {
    transform: scale(1) translateY(0);
}

/* Close Button */
.atelier-auth-close-btn {
    position: absolute;
    top: 1.2rem;
    right: 1.2rem;
    width: 34px;
    height: 34px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.06);
    border: 1px solid rgba(212, 175, 55, 0.3);
    color: #D4AF37;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.25s ease;
    z-index: 15;
}
.atelier-auth-close-btn:hover {
    background: rgba(212, 175, 55, 0.25);
    color: #FFF0D0;
    transform: rotate(90deg) scale(1.05);
}

/* LEFT PANEL (Wardrobe Atmosphere & Story) */
.atelier-brand-panel {
    flex: 1.05;
    position: relative;
    background: linear-gradient(135deg, rgba(10, 8, 5, 0.82) 0%, rgba(16, 12, 8, 0.92) 100%),
                url('<?= base_url("assets/images/wardrobe_banner.jpg") ?>') center/cover no-repeat;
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
    background: radial-gradient(circle at 70% 25%, rgba(212, 175, 55, 0.22) 0%, transparent 60%),
                linear-gradient(to right, rgba(8, 6, 4, 0.95), rgba(14, 10, 6, 0.65));
    pointer-events: none;
}

/* Ambient Floating Particles */
.tt-ambient-spark {
    position: absolute;
    border-radius: 50%;
    background: radial-gradient(circle, #F5D77F 0%, rgba(212, 175, 55, 0.3) 60%, transparent 100%);
    pointer-events: none;
    filter: blur(1px);
}
.spark-1 {
    width: 140px; height: 140px;
    top: 15%; right: 10%;
    animation: ttSparkFloat 6s ease-in-out infinite alternate;
}
.spark-2 {
    width: 90px; height: 90px;
    bottom: 25%; left: 15%;
    animation: ttSparkFloat 8s ease-in-out infinite alternate-reverse;
}
.spark-3 {
    width: 180px; height: 180px;
    bottom: -5%; right: -5%;
    animation: ttSparkFloat 10s ease-in-out infinite alternate;
}
@keyframes ttSparkFloat {
    0% { transform: translateY(0) scale(1); opacity: 0.35; }
    50% { transform: translateY(-16px) scale(1.15); opacity: 0.7; }
    100% { transform: translateY(8px) scale(0.95); opacity: 0.4; }
}

.tt-brand-header {
    position: relative;
    z-index: 2;
}
.tt-brand-monogram {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 2.6rem;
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
    font-size: 1rem;
}
.tt-brand-subtitle {
    font-size: 0.72rem;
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
}
.tt-brand-tagline {
    font-family: 'Playfair Display', 'Cormorant Garamond', Georgia, serif;
    font-style: italic;
    font-size: 3rem;
    font-weight: 500;
    line-height: 1.15;
    color: #FAF4EB;
    margin: 0 0 0.75rem 0;
    text-shadow: 0 4px 20px rgba(0, 0, 0, 0.7);
}
.tt-brand-tagline span {
    display: block;
    background: linear-gradient(135deg, #FFFFFF 15%, #F5D77F 70%, #D4AF37 100%);
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
}
.tt-brand-desc {
    color: #C3B49E;
    font-size: 0.92rem;
    line-height: 1.6;
    max-width: 310px;
    margin: 0;
}
.tt-brand-gold-line {
    width: 44px;
    height: 3px;
    background: linear-gradient(90deg, #D4AF37, transparent);
    border-radius: 2px;
    margin-top: 1.15rem;
}

/* S-Curve Glowing Divider Line */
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

/* RIGHT PANEL (Scrollable Form Container, Never Cuts Off) */
.atelier-form-panel {
    flex: 1.15;
    position: relative;
    background: #0D0B08;
    padding: 1.75rem 2.2rem;
    display: flex;
    flex-direction: column;
    justify-content: center;
    overflow-y: auto;
    max-height: calc(100vh - 2.5rem);
    scrollbar-width: thin;
    scrollbar-color: rgba(212, 175, 55, 0.3) transparent;
}
.atelier-form-panel::-webkit-scrollbar {
    width: 5px;
}
.atelier-form-panel::-webkit-scrollbar-thumb {
    background: rgba(212, 175, 55, 0.35);
    border-radius: 10px;
}

/* Glowing Inner Card Box */
.tt-glow-form-container {
    background: rgba(20, 16, 12, 0.88);
    border: 1.5px solid rgba(212, 175, 55, 0.55);
    box-shadow: 0 0 35px rgba(212, 175, 55, 0.2), inset 0 0 20px rgba(212, 175, 55, 0.05);
    border-radius: 26px;
    padding: 1.65rem 1.85rem;
    backdrop-filter: blur(25px);
    animation: ttGlowBreathing 5s ease-in-out infinite alternate;
}
@keyframes ttGlowBreathing {
    0%, 100% {
        border-color: rgba(212, 175, 55, 0.55);
        box-shadow: 0 0 32px rgba(212, 175, 55, 0.18), inset 0 0 16px rgba(212, 175, 55, 0.04);
    }
    50% {
        border-color: rgba(245, 215, 127, 0.75);
        box-shadow: 0 0 42px rgba(212, 175, 55, 0.32), inset 0 0 22px rgba(212, 175, 55, 0.08);
    }
}

/* Nav Switch Pills */
.tt-nav-pill-switcher {
    display: flex;
    background: rgba(12, 10, 8, 0.9);
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 50px;
    padding: 3.5px;
    margin-bottom: 1.15rem;
    gap: 4px;
}
.tt-nav-pill-btn {
    flex: 1;
    padding: 0.55rem 0.9rem;
    border-radius: 50px;
    border: none;
    background: transparent;
    color: #BBAF9E;
    font-size: 0.88rem;
    font-weight: 600;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    transition: all 0.28s cubic-bezier(0.16, 1, 0.3, 1);
}
.tt-nav-pill-btn.active {
    background: linear-gradient(135deg, #F5D77F 0%, #D4AF37 55%, #AA771C 100%);
    color: #0E0A06;
    font-weight: 800;
    box-shadow: 0 4px 15px rgba(212, 175, 55, 0.4);
}

/* Sliding Translation for Forms */
.tt-animated-form {
    animation: ttFormSlideIn 0.32s cubic-bezier(0.16, 1, 0.3, 1) forwards;
}
@keyframes ttFormSlideIn {
    from {
        opacity: 0;
        transform: translateY(10px) scale(0.98);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

/* Pill Input Wrappers */
.tt-field-wrap {
    position: relative;
    margin-bottom: 0.75rem;
}
.tt-field-icon {
    position: absolute;
    left: 1.15rem;
    top: 50%;
    transform: translateY(-50%);
    color: #8C7B68;
    display: flex;
    align-items: center;
    justify-content: center;
    pointer-events: none;
    transition: all 0.25s ease;
}
.tt-pill-input {
    width: 100%;
    background: rgba(28, 23, 18, 0.8);
    border: 1.2px solid rgba(255, 255, 255, 0.1);
    border-radius: 50px;
    padding: 0.72rem 2.8rem 0.72rem 2.85rem;
    color: #FAF4EB;
    font-size: 0.9rem;
    outline: none;
    transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
    box-sizing: border-box;
}
.tt-pill-input:focus {
    border-color: #D4AF37;
    background: rgba(36, 29, 22, 0.95);
    box-shadow: 0 0 16px rgba(212, 175, 55, 0.35);
    transform: translateY(-1px);
}
.tt-pill-input:focus ~ .tt-field-icon {
    color: #F5D77F;
    filter: drop-shadow(0 0 4px rgba(245, 215, 127, 0.5));
}

.tt-eye-btn {
    position: absolute;
    right: 1.15rem;
    top: 50%;
    transform: translateY(-50%);
    background: none;
    border: none;
    color: #8C7B68;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 4px;
    transition: color 0.2s ease;
}
.tt-eye-btn:hover {
    color: #F5D77F;
}

/* Checkboxes & Meta Rows */
.tt-meta-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin: 0.4rem 0.4rem 1rem;
    font-size: 0.8rem;
    color: #C3B49E;
}
.tt-terms-wrap {
    margin: 0.5rem 0.4rem 1rem;
    font-size: 0.8rem;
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
    width: 15px;
    height: 15px;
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

/* Pure Gold Gradient Submit Button with Light-Sheen Sweep */
.tt-gold-submit-btn {
    position: relative;
    overflow: hidden;
    width: 100%;
    background: linear-gradient(135deg, #F5D77F 0%, #D4AF37 50%, #B8860B 100%);
    color: #0E0A06;
    border: none;
    border-radius: 50px;
    padding: 0.82rem 1.4rem;
    font-size: 0.95rem;
    font-weight: 800;
    letter-spacing: 0.5px;
    cursor: pointer;
    box-shadow: 0 8px 24px rgba(212, 175, 55, 0.38);
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: all 0.3s cubic-bezier(0.16, 1, 0.3, 1);
}
.tt-gold-submit-btn::before {
    content: '';
    position: absolute;
    top: 0;
    left: -120%;
    width: 50%;
    height: 100%;
    background: linear-gradient(90deg, transparent, rgba(255, 255, 255, 0.45), transparent);
    transform: skewX(-25deg);
    transition: left 0.65s ease;
}
.tt-gold-submit-btn:hover::before {
    left: 140%;
}
.tt-gold-submit-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(212, 175, 55, 0.52);
}
.tt-gold-submit-btn:active {
    transform: translateY(0);
}

/* Social Divider */
.tt-social-divider {
    text-align: center;
    position: relative;
    margin: 0.75rem 0;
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
    background: #14100C;
    padding: 0 10px;
    font-size: 0.74rem;
    color: #8C7B68;
    text-transform: uppercase;
    letter-spacing: 1px;
}

/* Google Button */
.tt-google-auth-btn {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 9px;
    background: rgba(28, 23, 18, 0.8);
    border: 1.2px solid rgba(255, 255, 255, 0.1);
    border-radius: 50px;
    padding: 0.68rem 1.2rem;
    color: #FAF4EB;
    font-size: 0.85rem;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.25s ease;
}
.tt-google-auth-btn:hover {
    background: rgba(40, 32, 24, 0.95);
    border-color: rgba(212, 175, 55, 0.45);
    color: #F5D77F;
    transform: translateY(-1px);
}

.tt-bottom-switch-link {
    text-align: center;
    margin-top: 0.85rem;
    font-size: 0.82rem;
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

/* OTP Specific Styling */
.tt-otp-header {
    text-align: center;
    margin-bottom: 1rem;
}
.tt-otp-icon-ring {
    width: 48px;
    height: 48px;
    border-radius: 50%;
    background: rgba(212, 175, 55, 0.15);
    border: 1.5px solid #D4AF37;
    color: #F5D77F;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 0.55rem;
    box-shadow: 0 4px 15px rgba(212, 175, 55, 0.25);
}
.tt-otp-title {
    color: #FAF4EB;
    font-family: 'Playfair Display', serif;
    font-size: 1.3rem;
    margin: 0 0 3px 0;
}
.tt-otp-subtitle {
    color: #C3B49E;
    font-size: 0.82rem;
    margin: 0;
    line-height: 1.4;
}

.atelier-digit-group {
    display: flex;
    gap: 8px;
    justify-content: center;
    margin: 1.25rem 0;
}
.atelier-digit-box {
    width: 44px;
    height: 50px;
    border-radius: 12px;
    border: 1.5px solid rgba(212, 175, 55, 0.4);
    background: rgba(28, 23, 18, 0.85);
    color: #F5D77F;
    font-size: 1.45rem;
    font-weight: 800;
    text-align: center;
    outline: none;
    transition: all 0.25s ease;
}
.atelier-digit-box:focus {
    border-color: #F5D77F;
    box-shadow: 0 0 16px rgba(212, 175, 55, 0.5);
    background: rgba(42, 34, 26, 0.95);
    transform: scale(1.05);
}

.tt-otp-meta-timer {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 6px;
    font-size: 0.78rem;
    color: #8C7B68;
    margin-bottom: 1.15rem;
}
.tt-otp-resend-wrap {
    text-align: center;
    margin-top: 1rem;
}
.tt-resend-btn {
    background: none;
    border: none;
    color: #F5D77F;
    font-size: 0.82rem;
    font-weight: 700;
    cursor: pointer;
    text-decoration: underline;
}

/* Alert Banner */
.tt-auth-alert {
    padding: 8px 12px;
    border-radius: 10px;
    margin-bottom: 0.9rem;
    font-size: 0.82rem;
    text-align: center;
    animation: ttFormSlideIn 0.25s ease;
}

/* Mobile & Small Screen Responsiveness - Smooth Native Touch Scrolling */
@media (max-width: 860px) {
    .atelier-auth-overlay {
        padding: 1.25rem 0.65rem 3rem !important;
        justify-content: flex-start !important;
        align-items: center !important;
        overflow-y: auto !important;
        -webkit-overflow-scrolling: touch !important;
        touch-action: pan-y !important;
    }
    .atelier-auth-card {
        flex-direction: column !important;
        max-width: 440px !important;
        max-height: none !important;
        min-height: auto !important;
        overflow: visible !important;
        margin: 0 auto !important;
        touch-action: pan-y !important;
        border-radius: 24px !important;
    }
    .tt-gold-wave-curve {
        display: none !important;
    }
    .atelier-brand-panel {
        padding: 1.35rem 1.35rem 0.85rem !important;
        min-height: auto !important;
        border-bottom: 1px solid rgba(212, 175, 55, 0.2) !important;
        overflow: visible !important;
    }
    .tt-brand-monogram {
        font-size: 1.7rem !important;
    }
    .tt-brand-name {
        font-size: 0.88rem !important;
        letter-spacing: 2.5px !important;
    }
    .tt-brand-subtitle {
        display: none !important;
    }
    .tt-brand-story-block {
        margin-top: 0.35rem !important;
    }
    .tt-brand-tagline {
        font-size: 1.55rem !important;
        margin: 0 0 0.2rem 0 !important;
        display: flex !important;
        align-items: center !important;
        gap: 6px !important;
    }
    .tt-brand-tagline span {
        display: inline-block !important;
    }
    .tt-brand-desc {
        font-size: 0.78rem !important;
        line-height: 1.35 !important;
        max-width: 100% !important;
    }
    .tt-brand-gold-line {
        display: none !important;
    }
    .tt-ambient-spark {
        display: none !important;
    }
    .atelier-form-panel {
        padding: 1rem 0.85rem 1.5rem !important;
        max-height: none !important;
        overflow: visible !important;
        touch-action: pan-y !important;
    }
    .tt-glow-form-container {
        padding: 1.25rem 1.05rem !important;
        border-radius: 20px !important;
        box-shadow: 0 0 25px rgba(212, 175, 55, 0.15) !important;
    }
}
</style>

<!-- ==============================================================================
     JAVASCRIPT CONTROLLERS (REST APIs & Smooth Transitions)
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
        btn.innerHTML = `
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"></path>
                <line x1="1" y1="1" x2="23" y2="23"></line>
            </svg>
        `;
    } else {
        field.type = 'password';
        btn.innerHTML = `
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                <circle cx="12" cy="12" r="3"></circle>
            </svg>
        `;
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
            }, 1200);
        } else {
            showModalAlert(data.message || 'Invalid email/username or password.');
        }
    } catch (err) {
        showModalAlert('Network connection error during sign in.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = `<span>Sign In</span> <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>`;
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
            
            // New user registration — migrate any guest items into new user account so checkout retains bag items
            const newEmailKey = email.toLowerCase().trim();
            if (window.CartStore && typeof window.CartStore.migrateGuestCart === 'function') {
                window.CartStore.migrateGuestCart(newEmailKey);
            } else {
                localStorage.setItem('tt_active_cart_user', newEmailKey);
                if (window.CartStore) window.CartStore.updateBadges();
            }

            switchModalAuthTab('otp');
            document.getElementById('modalOtpTargetEmail').innerText = email;

            let successMsg = `Account created! Passcode dispatched to ${email}.`;
            if (data.otp_demo) {
                successMsg += `<div style="margin-top:6px; display:flex; align-items:center; justify-content:center; gap:8px;"><span>Your Code: <strong style="letter-spacing:2px; font-size:1.1rem; color:#F5D77F;">${data.otp_demo}</strong></span> <button type="button" onclick="autoFillDigits('${data.otp_demo}')" style="background:#D4AF37; color:#0E0A06; border:none; padding:3px 10px; border-radius:50px; font-weight:800; cursor:pointer; font-size:0.75rem; box-shadow:0 2px 8px rgba(212,175,55,0.4);">⚡ Auto-Fill</button></div>`;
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
        btn.innerHTML = `<span>Create Account</span> <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><line x1="5" y1="12" x2="19" y2="12"></line><polyline points="12 5 19 12 12 19"></polyline></svg>`;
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
                if (window.CartStore && typeof window.CartStore.migrateGuestCart === 'function') {
                    window.CartStore.migrateGuestCart(verifiedEmail);
                } else {
                    localStorage.setItem('tt_active_cart_user', verifiedEmail);
                    if (window.CartStore) window.CartStore.updateBadges();
                }
            }

            showModalAlert('Account verified successfully — Welcome to Thread & Tale! Redirecting...', 'success');
            setTimeout(() => {
                closeAtelierAuthModal();
                if (modalPendingRedirectUrl) {
                    window.location.href = modalPendingRedirectUrl;
                } else {
                    window.location.reload();
                }
            }, 1400);
        } else {
            showModalAlert(data.message || 'Verification failed. Invalid or expired code.');
        }
    } catch (err) {
        showModalAlert('Network or server error during verification.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = `<span>Confirm &amp; Proceed to Bag</span> <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"><polyline points="20 6 9 17 4 12"></polyline></svg>`;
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

// 5. OTP Digit Helpers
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

// ==============================================================================
// Google SSO Flow Hook — Official Google Identity Services SDK Integration
// Opens Native Google Account Chooser ("Choose an account to continue to Thread & Tale Atelier")
// ==============================================================================
const GOOGLE_CLIENT_ID = "230437955135-usep0jbgcvakbsdkjr5tp8q4v963a97s.apps.googleusercontent.com";

// Initialize Google One-Tap & Token Client
window.addEventListener('load', function() {
    if (window.google && google.accounts && google.accounts.id) {
        try {
            google.accounts.id.initialize({
                client_id: GOOGLE_CLIENT_ID,
                callback: onGoogleCredentialResponse,
                auto_select: false,
                cancel_on_tap_outside: true
            });
        } catch(e) {
            console.warn('GIS ID init warning:', e);
        }
    }
});

function onGoogleCredentialResponse(response) {
    if (!response || !response.credential) return;
    try {
        const base64Url = response.credential.split('.')[1];
        const base64 = base64Url.replace(/-/g, '+').replace(/_/g, '/');
        const jsonPayload = decodeURIComponent(atob(base64).split('').map(function(c) {
            return '%' + ('00' + c.charCodeAt(0).toString(16)).slice(-2);
        }).join(''));
        const profile = JSON.parse(jsonPayload);
        if (profile && profile.email) {
            processGoogleAccountVerification(profile.email, profile.name || profile.email.split('@')[0]);
        }
    } catch(e) {
        showModalAlert('Could not parse Google credentials.');
    }
}

// Trigger Google OAuth Native Account Chooser (Image 2: accounts.google.com/v3/signin/accountchooser)
function handleContinueWithGoogle() {
    hideModalAlert();
    if (window.google && google.accounts && google.accounts.oauth2) {
        try {
            const client = google.accounts.oauth2.initTokenClient({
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
            client.requestAccessToken({ prompt: 'select_account' });
            return;
        } catch (err) {
            console.warn('GIS TokenClient error:', err);
        }
    }
    
    if (window.google && google.accounts && google.accounts.id) {
        google.accounts.id.prompt();
    } else {
        showModalAlert('Google authentication services are loading. Please try again in a moment.');
    }
}

async function processGoogleAccountVerification(email, name) {
    modalAuthTargetEmail = email;
    isGoogleVerificationFlow = true;

    // Migrate guest cart items for this Google user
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
            
            let alertHtml = `Google OTP verification code sent to ${email}!`;
            if (data.otp_demo) {
                alertHtml += ` (Demo Code: ${data.otp_demo})`;
                const otpInput = document.getElementById('modalOtpInput');
                if (otpInput) {
                    otpInput.value = data.otp_demo;
                }
            }
            showModalAlert(alertHtml, 'success');
            startOtpCountdown(600);
            setTimeout(() => {
                const otpInput = document.getElementById('modalOtpInput');
                if (otpInput) otpInput.focus();
            }, 100);
        } else {
            showModalAlert(data.message || 'Google verification initiation failed.');
        }
    } catch(err) {
        showModalAlert('Network error during Google sign in.');
    }
}
</script>
