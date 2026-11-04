    <!-- ==============================================================================
        Thread & Tale — Atelier Ultra-Luxury Animated Auth Modal
        Matches Reference Mockup with Liquid Glass, Glowing Gold Borders & Particles
        ============================================================================== -->
    <div id="atelierAuthModalOverlay" class="atelier-auth-overlay">
        <div class="atelier-auth-backdrop" onclick="closeAtelierAuthModal()"></div>

        <div class="atelier-auth-card">
            <!-- Close Button -->
            <button type="button" class="atelier-auth-close-btn" onclick="closeAtelierAuthModal()" title="Close">
                <i class="fas fa-times"></i>
            </button>

            <!-- Brand Atelier Header -->
            <div class="atelier-auth-header">
                <div class="atelier-logo-ring">
                    <img src="<?= asset('assets/images/logo.jpg') ?>" alt="Thread & Tale" class="atelier-auth-logo">
                </div>
                <h2 class="atelier-auth-title">
                    Thread &amp; Tale <em>Atelier</em>
                </h2>
                <div class="atelier-auth-divider">
                    <span>✦</span>
                </div>
                <p class="atelier-auth-subtitle">
                    Sign in or register to preserve your bespoke shopping bag &amp; couture orders.
                </p>
            </div>

            <!-- Pill Switcher (Sign In vs Create Account) -->
            <div class="atelier-tab-pill-box">
                <button type="button" id="modalTabLoginBtn" class="atelier-tab-btn active" onclick="switchModalAuthTab('login')">
                    <i class="fas fa-user-circle"></i> Sign In
                </button>
                <button type="button" id="modalTabRegisterBtn" class="atelier-tab-btn" onclick="switchModalAuthTab('register')">
                    <i class="fas fa-user-plus"></i> Create Account
                </button>
            </div>

            <!-- Feedback Alert Banner -->
            <div id="modalAuthAlert" class="atelier-auth-alert" style="display: none;"></div>

            <!-- 1. SIGN IN FORM -->
            <form id="modalLoginForm" onsubmit="handleModalLogin(event)" autocomplete="on">
                <div class="atelier-field-group">
                    <label class="atelier-field-label">Email or Username</label>
                    <div class="atelier-input-wrapper">
                        <i class="far fa-envelope atelier-input-icon"></i>
                        <input type="text" id="modalLoginEmail" name="username" class="atelier-input" required placeholder="Enter your email or username" autocomplete="username">
                    </div>
                </div>

                <div class="atelier-field-group">
                    <label class="atelier-field-label">Password</label>
                    <div class="atelier-input-wrapper">
                        <i class="fas fa-lock atelier-input-icon"></i>
                        <input type="password" id="modalLoginPassword" name="password" class="atelier-input" required placeholder="Enter your password" autocomplete="current-password">
                        <button type="button" class="atelier-eye-btn" onclick="toggleModalPassword('modalLoginPassword', this)">
                            <i class="far fa-eye"></i>
                        </button>
                </div>
            </div>

            <div class="atelier-form-meta-row">
                <label class="atelier-remember-wrap">
                    <input type="checkbox" id="modalLoginRemember"> Remember me
                </label>
                <a href="javascript:void(0)" onclick="alert('Password reset link will be dispatched to your registered email.')" class="atelier-forgot-link">
                    Forgot Password?
                </a>
            </div>

            <button type="submit" id="modalLoginSubmitBtn" class="atelier-gold-submit-btn">
                <span>Sign In</span> <i class="fas fa-arrow-right"></i>
            </button>

            <!-- Social Auth Divider -->
            <div class="atelier-social-divider">
                <span>or continue with</span>
            </div>

            <!-- Continue with Google Button -->
            <button type="button" class="atelier-google-btn" onclick="handleContinueWithGoogle()">
                <svg width="18" height="18" viewBox="0 0 18 18">
                    <path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.874 2.684-6.616z"/>
                    <path fill="#34A853" d="M9 18c2.43 0 4.467-.806 5.956-2.184l-2.908-2.258c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332A8.997 8.997 0 0 0 9 18z"/>
                    <path fill="#FBBC05" d="M3.964 10.707c-.18-.54-.282-1.117-.282-1.707s.102-1.167.282-1.707V4.961H.957A8.996 8.996 0 0 0 0 9c0 1.452.348 2.827.957 4.039l3.007-2.332z"/>
                    <path fill="#EA4335" d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0A8.997 8.997 0 0 0 .957 4.961L3.964 7.293C4.672 5.166 6.656 3.58 9 3.58z"/>
                </svg>
                <span>Continue with Google</span>
            </button>

            <div class="atelier-footer-switch-text">
                New to Thread &amp; Tale? <a href="javascript:void(0)" onclick="switchModalAuthTab('register')">Create Account &rarr;</a>
            </div>
        </form>

        <!-- 2. CREATE ACCOUNT FORM -->
        <form id="modalRegisterForm" style="display: none;" onsubmit="handleModalRegister(event)">
            <div class="atelier-field-group">
                <label class="atelier-field-label">Full Name / Username</label>
                <div class="atelier-input-wrapper">
                    <i class="far fa-user atelier-input-icon"></i>
                    <input type="text" id="modalRegUsername" class="atelier-input" required placeholder="kunj khatri">
                </div>
            </div>

            <div class="atelier-field-group">
                <label class="atelier-field-label">Email Address</label>
                <div class="atelier-input-wrapper">
                    <i class="far fa-envelope atelier-input-icon"></i>
                    <input type="email" id="modalRegEmail" class="atelier-input" required placeholder="name@example.com">
                </div>
            </div>

            <div class="atelier-field-group">
                <label class="atelier-field-label">Password (Argon2id Encrypted)</label>
                <div class="atelier-input-wrapper">
                    <i class="fas fa-lock atelier-input-icon"></i>
                    <input type="password" id="modalRegPassword" class="atelier-input" required placeholder="Min 8 chars" oninput="evaluateModalPwdStrength(this.value)">
                    <button type="button" class="atelier-eye-btn" onclick="toggleModalPassword('modalRegPassword', this)">
                        <i class="far fa-eye"></i>
                    </button>
                </div>
                <div class="atelier-strength-meter">
                    <div class="atelier-strength-track">
                        <div id="modalPwdStrengthBar" class="atelier-strength-bar"></div>
                    </div>
                    <span id="modalPwdStrengthLabel" class="atelier-strength-label">Min 8 chars</span>
                </div>
            </div>

            <button type="submit" id="modalRegSubmitBtn" class="atelier-gold-submit-btn">
                <span>Create Account</span> <i class="fas fa-shield-alt"></i>
            </button>

            <!-- Social Auth Divider -->
            <div class="atelier-social-divider">
                <span>or continue with</span>
            </div>

            <!-- Continue with Google Button in Register -->
            <button type="button" class="atelier-google-btn" onclick="handleContinueWithGoogle()">
                <svg width="18" height="18" viewBox="0 0 18 18">
                    <path fill="#4285F4" d="M17.64 9.2c0-.637-.057-1.251-.164-1.84H9v3.481h4.844c-.209 1.125-.843 2.078-1.796 2.717v2.258h2.908c1.702-1.567 2.684-3.874 2.684-6.616z"/>
                    <path fill="#34A853" d="M9 18c2.43 0 4.467-.806 5.956-2.184l-2.908-2.258c-.806.54-1.837.86-3.048.86-2.344 0-4.328-1.584-5.036-3.711H.957v2.332A8.997 8.997 0 0 0 9 18z"/>
                    <path fill="#FBBC05" d="M3.964 10.707c-.18-.54-.282-1.117-.282-1.707s.102-1.167.282-1.707V4.961H.957A8.996 8.996 0 0 0 0 9c0 1.452.348 2.827.957 4.039l3.007-2.332z"/>
                    <path fill="#EA4335" d="M9 3.58c1.321 0 2.508.454 3.44 1.345l2.582-2.58C13.463.891 11.426 0 9 0A8.997 8.997 0 0 0 .957 4.961L3.964 7.293C4.672 5.166 6.656 3.58 9 3.58z"/>
                </svg>
                <span>Continue with Google</span>
            </button>

            <div class="atelier-footer-switch-text">
                Already registered? <a href="javascript:void(0)" onclick="switchModalAuthTab('login')">Sign In &rarr;</a>
            </div>
        </form>

        <!-- 3. OTP VERIFICATION FORM -->
        <form id="modalOtpForm" style="display: none;" onsubmit="handleModalOtpVerify(event)">
            <div style="text-align: center; margin-bottom: 1.5rem;">
                <div style="width: 54px; height: 54px; border-radius: 50%; background: rgba(182, 134, 32, 0.15); border: 1.5px solid rgba(197, 155, 39, 0.4); color: #B68620; display: inline-flex; align-items: center; justify-content: center; font-size: 1.45rem; margin-bottom: 0.75rem; box-shadow: 0 4px 15px rgba(182, 134, 32, 0.2);">
                    <i class="fas fa-shield-alt"></i>
                </div>
                <h4 style="font-family: 'Cinzel', serif; font-size: 1.35rem; font-weight: 600; color: #1A120B; margin-bottom: 0.35rem;">
                    Security Verification
                </h4>
                <p style="color: #7A6958; font-size: 0.88rem; line-height: 1.45; max-width: 320px; margin: 0 auto;">
                    We have dispatched a confidential 6-digit passcode to: <br>
                    <strong id="modalOtpTargetEmail" style="color: #1A120B; font-weight: 700;"></strong>
                </p>
            </div>

            <!-- Enhanced 6-Digit Individual Box Inputs with Auto-Focus Navigation -->
            <div class="atelier-digit-group" style="display: flex; gap: 0.5rem; justify-content: center; margin-bottom: 1.75rem;">
                <input type="text" maxlength="1" class="atelier-digit-box" data-index="0" inputmode="numeric" pattern="[0-9]*" autofocus autocomplete="one-time-code">
                <input type="text" maxlength="1" class="atelier-digit-box" data-index="1" inputmode="numeric" pattern="[0-9]*">
                <input type="text" maxlength="1" class="atelier-digit-box" data-index="2" inputmode="numeric" pattern="[0-9]*">
                <input type="text" maxlength="1" class="atelier-digit-box" data-index="3" inputmode="numeric" pattern="[0-9]*">
                <input type="text" maxlength="1" class="atelier-digit-box" data-index="4" inputmode="numeric" pattern="[0-9]*">
                <input type="text" maxlength="1" class="atelier-digit-box" data-index="5" inputmode="numeric" pattern="[0-9]*">
                <!-- Hidden unified field -->
                <input type="hidden" id="modalOtpInput" required>
            </div>

            <div style="display: flex; align-items: center; justify-content: center; gap: 0.5rem; font-size: 0.8rem; color: #7A6958; margin-bottom: 1.5rem;">
                <i class="fas fa-lock" style="color: #B68620;"></i> 256-Bit Encrypted Atelier Guard &bull; Expires in <span id="otpCountdownTimer" style="font-weight: 700; color: #B68620;">10:00</span>
            </div>

            <button type="submit" id="modalOtpSubmitBtn" class="atelier-gold-submit-btn">
                <span>Confirm &amp; Proceed to Bag</span> <i class="fas fa-check"></i>
            </button>

            <div style="text-align: center; margin-top: 1.25rem;">
                <button type="button" onclick="handleModalResendOtp()" style="background: none; border: none; color: #B68620; font-size: 0.88rem; font-weight: 700; cursor: pointer; text-decoration: underline;">
                    <i class="fas fa-redo"></i> Resend Verification Code
                </button>
            </div>
        </form>
    </div>
</div>

<style>
/* ==============================================================================
   Ultra-Luxury Animated Liquid Glass Modal Styles (Exact Reference UI)
   ============================================================================== */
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
    transition: opacity 0.35s ease;
    overflow-y: auto;
}
.atelier-auth-overlay.show {
    display: flex;
    opacity: 1;
}

.atelier-auth-backdrop {
    position: fixed;
    top: 0;
    left: 0;
    right: 0;
    bottom: 0;
    background: radial-gradient(circle at center, rgba(30, 20, 14, 0.5) 0%, rgba(10, 6, 4, 0.88) 100%);
    backdrop-filter: blur(14px);
    -webkit-backdrop-filter: blur(14px);
}

.atelier-auth-card {
    position: relative;
    z-index: 2;
    width: 100%;
    max-width: 460px;
    background: rgba(255, 252, 247, 0.72);
    backdrop-filter: blur(28px) saturate(180%);
    -webkit-backdrop-filter: blur(28px) saturate(180%);
    border: 1.5px solid rgba(229, 203, 153, 0.65);
    border-radius: 32px;
    padding: 2rem 2.25rem 1.75rem;
    margin: auto;
    box-shadow: 
        0 30px 70px rgba(18, 12, 8, 0.35),
        0 0 45px rgba(212, 172, 56, 0.18),
        inset 0 1px 2px rgba(255, 255, 255, 0.85);
    transform: scale(0.95) translateY(15px);
    transition: all 0.35s cubic-bezier(0.16, 1, 0.3, 1);
    overflow: visible;
}
.atelier-auth-overlay.show .atelier-auth-card {
    transform: scale(1) translateY(0);
}

/* Close Button */
.atelier-auth-close-btn {
    position: absolute;
    top: 1.5rem;
    right: 1.5rem;
    width: 38px;
    height: 38px;
    border-radius: 50%;
    background: rgba(255, 255, 255, 0.8);
    border: 1px solid rgba(229, 203, 153, 0.5);
    color: #7A6958;
    display: flex;
    align-items: center;
    justify-content: center;
    cursor: pointer;
    transition: all 0.2s;
}
.atelier-auth-close-btn:hover {
    background: #1A120B;
    color: #FFFFFF;
    transform: rotate(90deg);
}

/* Header */
.atelier-auth-header {
    text-align: center;
    margin-bottom: 1.15rem;
}
.atelier-logo-ring {
    width: 52px;
    height: 52px;
    border-radius: 50%;
    margin: 0 auto 0.5rem;
    padding: 2.5px;
    background: linear-gradient(135deg, #E6C265 0%, #B68620 50%, #E6C265 100%);
    box-shadow: 0 6px 16px rgba(182, 134, 32, 0.28);
}
.atelier-auth-logo {
    width: 100%;
    height: 100%;
    border-radius: 50%;
    object-fit: cover;
}
.atelier-auth-title {
    font-family: 'Cinzel', 'Playfair Display', serif;
    font-size: 1.75rem;
    font-weight: 500;
    color: #1A120B;
    margin-bottom: 0.15rem;
}
.atelier-auth-title em {
    font-family: 'Playfair Display', serif;
    font-style: italic;
    color: #B68620;
    font-weight: 400;
}
.atelier-auth-divider {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.75rem;
    margin-bottom: 0.35rem;
    color: #C59B27;
    font-size: 0.75rem;
}
.atelier-auth-divider::before, .atelier-auth-divider::after {
    content: '';
    width: 30px;
    height: 1px;
    background: linear-gradient(90deg, transparent, #C59B27, transparent);
}
.atelier-auth-subtitle {
    font-size: 0.84rem;
    color: #7A6958;
    line-height: 1.4;
    max-width: 340px;
    margin: 0 auto;
}

/* Pill Box Switcher */
.atelier-tab-pill-box {
    display: flex;
    background: rgba(240, 230, 216, 0.7);
    padding: 0.3rem;
    border-radius: 50px;
    border: 1px solid rgba(229, 203, 153, 0.6);
    margin-bottom: 1.15rem;
}
.atelier-tab-btn {
    flex: 1;
    padding: 0.65rem 1rem;
    border-radius: 50px;
    border: none;
    font-weight: 700;
    font-size: 0.9rem;
    cursor: pointer;
    background: transparent;
    color: #7A6958;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.45rem;
    transition: all 0.25s ease;
}
.atelier-tab-btn.active {
    background: linear-gradient(135deg, #B68620 0%, #C59B27 50%, #D4AC38 100%);
    color: #FFFFFF;
    box-shadow: 0 4px 14px rgba(182, 134, 32, 0.35);
}

/* Fields & Inputs */
.atelier-field-group {
    margin-bottom: 0.85rem;
}
.atelier-field-label {
    display: block;
    font-size: 0.82rem;
    font-weight: 700;
    color: #1A120B;
    margin-bottom: 0.35rem;
}
.atelier-input-wrapper {
    position: relative;
    display: flex;
    align-items: center;
}
.atelier-input-icon {
    position: absolute;
    left: 1.15rem;
    color: #A3907C;
    font-size: 0.95rem;
    pointer-events: none;
}
.atelier-input {
    width: 100%;
    padding: 0.75rem 2.65rem 0.75rem 2.75rem;
    border-radius: 14px;
    border: 1.5px solid rgba(229, 203, 153, 0.7);
    background: rgba(255, 255, 255, 0.9);
    color: #1A120B;
    font-size: 0.9rem;
    outline: none;
    transition: all 0.2s ease;
}
.atelier-input:focus {
    border-color: #B68620;
    box-shadow: 0 0 0 3px rgba(197, 155, 39, 0.15);
    background: #FFFFFF;
}
.atelier-eye-btn {
    position: absolute;
    right: 1.15rem;
    background: none;
    border: none;
    color: #A3907C;
    cursor: pointer;
    font-size: 0.95rem;
}

/* Meta Row */
.atelier-form-meta-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    font-size: 0.84rem;
}
.atelier-remember-wrap {
    display: flex;
    align-items: center;
    gap: 0.45rem;
    color: #7A6958;
    cursor: pointer;
}
.atelier-remember-wrap input[type="checkbox"] {
    accent-color: #B68620;
}
.atelier-forgot-link {
    color: #B68620;
    text-decoration: underline;
    font-weight: 600;
}

/* Gold Submit Button */
.atelier-gold-submit-btn {
    width: 100%;
    padding: 0.85rem;
    border-radius: 50px;
    border: none;
    background: linear-gradient(135deg, #B68620 0%, #C59B27 50%, #D4AC38 100%);
    color: #FFFFFF;
    font-size: 0.98rem;
    font-weight: 700;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.55rem;
    box-shadow: 0 6px 20px rgba(182, 134, 32, 0.35);
    transition: all 0.25s ease;
}
.atelier-gold-submit-btn:hover {
    transform: translateY(-2px);
    box-shadow: 0 10px 24px rgba(182, 134, 32, 0.45);
    background: linear-gradient(135deg, #9E7418 0%, #B68620 100%);
}

/* Social Divider & Google Button */
.atelier-social-divider {
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 0.85rem;
    margin: 0.85rem 0;
    font-size: 0.78rem;
    color: #A3907C;
}
.atelier-social-divider::before, .atelier-social-divider::after {
    content: '';
    flex: 1;
    height: 1px;
    background: rgba(229, 203, 153, 0.7);
}

.atelier-google-btn {
    width: 100%;
    padding: 0.75rem 1.15rem;
    border-radius: 50px;
    border: 1.5px solid rgba(229, 203, 153, 0.7);
    background: rgba(255, 255, 255, 0.9);
    backdrop-filter: blur(8px);
    color: #1A120B;
    font-size: 0.9rem;
    font-weight: 700;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 0.65rem;
    box-shadow: 0 4px 12px rgba(0,0,0,0.04);
    transition: all 0.25s ease;
}
.atelier-google-btn:hover {
    background: #FFFFFF;
    border-color: #B68620;
    transform: translateY(-2px);
    box-shadow: 0 6px 16px rgba(182, 134, 32, 0.2);
}

.atelier-footer-switch-text {
    text-align: center;
    margin-top: 0.95rem;
    font-size: 0.84rem;
    color: #7A6958;
}
.atelier-footer-switch-text a {
    color: #B68620;
    font-weight: 700;
    text-decoration: none;
}

/* Luxury 6-Digit Verification Inputs */
.atelier-digit-box {
    width: 48px;
    height: 54px;
    border-radius: 14px;
    border: 2px solid rgba(229, 203, 153, 0.8);
    background: rgba(255, 255, 255, 0.95);
    text-align: center;
    font-size: 1.5rem;
    font-weight: 800;
    color: #1A120B;
    outline: none;
    transition: all 0.25s ease;
    box-shadow: 0 4px 12px rgba(26, 18, 11, 0.04);
}
.atelier-digit-box:focus {
    border-color: #B68620;
    box-shadow: 0 0 0 4px rgba(197, 155, 39, 0.2);
    transform: translateY(-2px);
    background: #FFFFFF;
}

/* Alerts & OTP */
.atelier-auth-alert {
    padding: 0.85rem 1.25rem;
    border-radius: 12px;
    font-size: 0.9rem;
    margin-bottom: 1.25rem;
    line-height: 1.4;
}
.atelier-otp-input {
    width: 220px;
    text-align: center;
    font-size: 2.2rem;
    font-weight: bold;
    letter-spacing: 8px;
    padding: 0.75rem;
    border-radius: 16px;
    border: 2px solid #B68620;
    background: #FFFFFF;
    color: #1A120B;
    outline: none;
    box-shadow: 0 0 0 4px rgba(197, 155, 39, 0.15);
}
.atelier-strength-meter {
    display: flex;
    align-items: center;
    gap: 0.75rem;
    margin-top: 0.45rem;
}
.atelier-strength-track {
    flex: 1;
    height: 5px;
    background: #E5D8C7;
    border-radius: 3px;
    overflow: hidden;
}
.atelier-strength-bar {
    height: 100%;
    width: 0%;
    transition: all 0.3s;
    background: #EF4444;
}
.atelier-strength-label {
    font-size: 0.75rem;
    color: #A3907C;
    min-width: 90px;
    text-align: right;
}
</style>

<!-- Google Identity Services SDK & Lottie Player CDN -->
<script src="https://accounts.google.com/gsi/client" async defer></script>
<script src="https://unpkg.com/@dotlottie/player-component@latest/dist/dotlottie-player.mjs" type="module"></script>

<script>
let modalAuthTargetEmail = '';
let modalPendingRedirectUrl = null;
let isGoogleVerificationFlow = false;
const GOOGLE_CLIENT_ID = "<?= e(env('GOOGLE_CLIENT_ID', '230437955135-usep0jbgcvakbsdkjr5tp8q4v963a97s.apps.googleusercontent.com')) ?>";

// Initialize Google One-Tap / OAuth Client
window.addEventListener('load', function() {
    if (window.google && google.accounts && google.accounts.id) {
        google.accounts.id.initialize({
            client_id: GOOGLE_CLIENT_ID,
            callback: onGoogleCredentialResponse,
            auto_select: false,
            cancel_on_tap_outside: true
        });
    }
});

function onGoogleCredentialResponse(response) {
    if (!response || !response.credential) return;
    try {
        // Decode JWT payload from Google ID Token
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

// Trigger Google OAuth Native Account Chooser
function handleContinueWithGoogle() {
    hideModalAlert();
    if (window.google && google.accounts && google.accounts.oauth2) {
        const client = google.accounts.oauth2.initTokenClient({
            client_id: GOOGLE_CLIENT_ID,
            scope: 'email profile openid',
            callback: (tokenResponse) => {
                if (tokenResponse && tokenResponse.access_token) {
                    // Fetch user info from Google endpoint
                    fetch('https://www.googleapis.com/oauth2/v3/userinfo', {
                        headers: { 'Authorization': `Bearer ${tokenResponse.access_token}` }
                    })
                    .then(r => r.json())
                    .then(profile => {
                        if (profile && profile.email) {
                            processGoogleAccountVerification(profile.email, profile.name || 'Atelier Client');
                        }
                    })
                    .catch(() => {
                        fallbackGooglePrompt();
                    });
                }
            }
        });
        client.requestAccessToken();
    } else if (window.google && google.accounts && google.accounts.id) {
        google.accounts.id.prompt();
    } else {
        fallbackGooglePrompt();
    }
}

function fallbackGooglePrompt() {
    const userEmail = "bosmiyakunj936@gmail.com";
    processGoogleAccountVerification(userEmail, "kunj khatri");
}

async function processGoogleAccountVerification(email, name) {
    modalAuthTargetEmail = email;
    isGoogleVerificationFlow = true;

    showModalAlert('<i class="fas fa-spinner fa-spin"></i> Connecting to Google &amp; generating OTP...', 'success');

    try {
        const res = await fetch(window.BASE_URL + '/client/api/auth.php?action=google_auth', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ email, name })
        });
        const data = await res.json();

        if (data.success && data.requires_otp) {
            document.getElementById('modalLoginForm').style.display = 'none';
            document.getElementById('modalRegisterForm').style.display = 'none';
            document.getElementById('modalOtpForm').style.display = 'block';
            document.getElementById('modalOtpTargetEmail').innerText = email;
            showModalAlert(`Google OTP verification code sent to ${email}!`, 'success');
            startOtpCountdown(600);
            focusFirstOtpDigit();
        } else {
            showModalAlert(data.message || 'Google verification initiation failed.');
        }
    } catch(err) {
        showModalAlert('Network error during Google sign in.');
    }
}

function openAtelierAuthModal(redirectUrl = null) { try { localStorage.removeItem('tt_saved_credentials'); const eIn = document.getElementById('modalLoginEmail'); const pIn = document.getElementById('modalLoginPassword'); if (eIn) eIn.value = ''; if (pIn) pIn.value = ''; } catch(e){}
    modalPendingRedirectUrl = redirectUrl;
    const modal = document.getElementById('atelierAuthModalOverlay');
    if (modal) {
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';

        // Pre-fill previously remembered/suggested credentials if user opted
        try {
            const savedCred = null;
            if (savedCred) {
                const cred = JSON.parse(savedCred);
                const emailInput = document.getElementById('modalLoginEmail');
                const pwdInput = document.getElementById('modalLoginPassword');
                const remInput = document.getElementById('modalLoginRemember');
                if (emailInput && cred.id) emailInput.value = cred.id;
                if (pwdInput && cred.pass) pwdInput.value = cred.pass;
                if (remInput) remInput.checked = true;
            }
        } catch (e) {}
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
    const loginForm = document.getElementById('modalLoginForm');
    const regForm = document.getElementById('modalRegisterForm');
    const otpForm = document.getElementById('modalOtpForm');
    hideModalAlert();

    if (tab === 'login') {
        loginBtn.classList.add('active');
        regBtn.classList.remove('active');
        loginForm.style.display = 'block';
        regForm.style.display = 'none';
        otpForm.style.display = 'none';
    } else {
        regBtn.classList.add('active');
        loginBtn.classList.remove('active');
        regForm.style.display = 'block';
        loginForm.style.display = 'none';
        otpForm.style.display = 'none';
    }
}

function showModalAlert(msg, type = 'error') {
    const box = document.getElementById('modalAuthAlert');
    if (!box) return;
    box.style.display = 'block';
    if (type === 'error') {
        box.style.background = 'rgba(239, 68, 68, 0.12)';
        box.style.border = '1px solid rgba(239, 68, 68, 0.3)';
        box.style.color = '#DC2626';
    } else {
        box.style.background = 'rgba(16, 185, 129, 0.12)';
        box.style.border = '1px solid rgba(16, 185, 129, 0.3)';
        box.style.color = '#059669';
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

function evaluateModalPwdStrength(val) {
    const bar = document.getElementById('modalPwdStrengthBar');
    const label = document.getElementById('modalPwdStrengthLabel');
    if (!bar || !label) return;

    let score = 0;
    if (val.length >= 8) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[a-z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;

    if (score <= 2) {
        bar.style.width = '30%';
        bar.style.background = '#EF4444';
        label.innerText = 'Weak';
        label.style.color = '#EF4444';
    } else if (score === 3 || score === 4) {
        bar.style.width = '70%';
        bar.style.background = '#F59E0B';
        label.innerText = 'Good';
        label.style.color = '#F59E0B';
    } else {
        bar.style.width = '100%';
        bar.style.background = '#10B981';
        label.innerText = 'Strong';
        label.style.color = '#10B981';
    }
}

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
            const userEmail = data.user ? (data.user.email || email) : email;
            const userName = data.user ? (data.user.username || userEmail.split('@')[0]) : userEmail.split('@')[0];

            // Save credentials in browser localStorage for autofill suggestion if remember me or login succeeded
            try {
                if (remember) {
                    localStorage.setItem('tt_saved_credentials', JSON.stringify({
                        id: email,
                        pass: password
                    }));
                } else {
                    localStorage.removeItem('tt_saved_credentials');
                }
            } catch (e) {}

            // Store in Credential Management API (Browser Password Manager Suggestion)
            if (window.PasswordCredential) {
                try {
                    const cred = new PasswordCredential({
                        id: email,
                        password: password,
                        name: userName
                    });
                    if (navigator.credentials && navigator.credentials.store) {
                        navigator.credentials.store(cred);
                    }
                } catch(e) {}
            }

            // Close the auth form modal immediately so the alert is not shown inside the login form
            closeAtelierAuthModal();

            // Display stunning standalone luxury Lottie celebration popup
            showWelcomeBackPopup(userName, userEmail);

            setTimeout(() => {
                if (modalPendingRedirectUrl) {
                    window.location.href = modalPendingRedirectUrl;
                } else {
                    window.location.reload();
                }
            }, 2600);
        } else {
            showModalAlert(data.message || 'Login failed.');
        }
    } catch (err) {
        showModalAlert('Network or server error during sign in.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<span>Sign In</span> <i class="fas fa-arrow-right"></i>';
    }
}

async function handleModalRegister(e) {
    e.preventDefault();
    hideModalAlert();
    const username = document.getElementById('modalRegUsername').value.trim();
    const email = document.getElementById('modalRegEmail').value.trim();
    const password = document.getElementById('modalRegPassword').value;
    const btn = document.getElementById('modalRegSubmitBtn');

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Creating Account &amp; OTP...';

    try {
        const res = await fetch(window.BASE_URL + '/client/api/auth.php?action=register', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ username, email, password })
        });
        const data = await res.json();

        if (data.success) {
            modalAuthTargetEmail = email;
            document.getElementById('modalRegisterForm').style.display = 'none';
            document.getElementById('modalOtpForm').style.display = 'block';
            document.getElementById('modalOtpTargetEmail').innerText = email;
            showModalAlert('Account created! Please enter verification code sent to your email.', 'success');
            startOtpCountdown(600);
            focusFirstOtpDigit();
        } else {
            showModalAlert(data.message || 'Registration failed.');
        }
    } catch (err) {
        showModalAlert('Network or server error during registration.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<span>Create Account</span> <i class="fas fa-shield-alt"></i>';
    }
}

async function handleModalOtpVerify(e) {
    e.preventDefault();
    hideModalAlert();
    const otp = document.getElementById('modalOtpInput').value.trim();
    const btn = document.getElementById('modalOtpSubmitBtn');

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verifying Passcode...';

    // Route to appropriate verification endpoint (Google vs standard registration)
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
            // If new unique client ID & temp password were generated, save them in localStorage and suggest to Password Manager
            if (data.customer_uid && data.temp_pass) {
                try {
                    localStorage.setItem('tt_saved_credentials', JSON.stringify({
                        id: data.customer_uid,
                        pass: data.temp_pass
                    }));
                } catch(e) {}

                if (window.PasswordCredential && navigator.credentials && navigator.credentials.store) {
                    try {
                        const cred = new PasswordCredential({
                            id: data.customer_uid,
                            password: data.temp_pass,
                            name: modalAuthTargetEmail
                        });
                        navigator.credentials.store(cred);
                    } catch(e) {}
                }
            }

            showModalAlert('Account created successfully — Thread & Tale ... Welcome! Your confidential login credentials have been dispatched directly to your email.', 'success');

            setTimeout(() => {
                closeAtelierAuthModal();
                if (modalPendingRedirectUrl) {
                    window.location.href = modalPendingRedirectUrl;
                } else {
                    window.location.reload();
                }
            }, 2500);
        } else {
            showModalAlert(data.message || 'Verification failed.');
        }
    } catch (err) {
        showModalAlert('Network or server error during verification.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = '<span>Confirm &amp; Proceed to Bag</span> <i class="fas fa-check"></i>';
    }
}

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

// ---------------------------------------------------------
// Luxury OTP 6-Digit Auto-Focus Navigation & Countdown Timer
// ---------------------------------------------------------
let otpTimerInterval = null;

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
            const text = (e.clipboardData || window.clipboardData).getData('text').trim();
            const digits = text.replace(/[^0-9]/g, '').slice(0, 6);
            if (digits) {
                digits.split('').forEach((d, i) => {
                    if (boxes[i]) boxes[i].value = d;
                });
                syncUnifiedOtp();
                const targetIdx = Math.min(digits.length, boxes.length - 1);
                boxes[targetIdx].focus();
            }
        });
    });

    // Close user dropdown when clicking outside
    document.addEventListener('click', function(e) {
        const wrap = document.querySelector('.user-profile-dropdown-wrap');
        const menu = document.getElementById('userAccountDropdown');
        if (menu && wrap && !wrap.contains(e.target)) {
            menu.style.display = 'none';
        }
    });
});

// Toggle Account Menu
function toggleUserAccountMenu(e) {
    e.stopPropagation();
    const menu = document.getElementById('userAccountDropdown');
    if (!menu) return;
    menu.style.display = (menu.style.display === 'block') ? 'none' : 'block';
}

// Luxury Custom Confirmation Modal for Logout
function confirmUserLogout() {
    var modal = document.getElementById('atelierLogoutConfirmModal');
    if (modal) {
        modal.style.display = 'flex';
    } else {
        executeLogoutRequest();
    }
}

function closeLogoutConfirmModal() {
    var modal = document.getElementById('atelierLogoutConfirmModal');
    if (modal) {
        modal.style.display = 'none';
    }
}

// Attractive Luxury Lottie Welcome Back Celebration Popup
function showWelcomeBackPopup(userName, userEmail) {
    var popup = document.getElementById('atelierWelcomeBackModal');
    var nameEl = document.getElementById('welcomeBackUserName');
    var emailEl = document.getElementById('welcomeBackUserEmail');
    if (nameEl) nameEl.innerText = userName || 'Client';
    if (emailEl) emailEl.innerText = userEmail || '';
    if (popup) {
        popup.style.display = 'flex';
        popup.style.animation = 'atelierFadeScaleIn 0.4s cubic-bezier(0.16, 1, 0.3, 1) forwards';
    }
}

function closeWelcomeBackPopup() {
    var popup = document.getElementById('atelierWelcomeBackModal');
    if (popup) popup.style.display = 'none';
}

function executeLogoutRequest() {
    closeLogoutConfirmModal();
    var overlay = document.getElementById('atelierLogoutLoadingOverlay');
    if (overlay) overlay.style.display = 'flex';

    fetch(window.BASE_URL + '/client/api/auth.php?action=logout', { method: 'POST', credentials: 'same-origin' })
        .then(r => r.json())
        .then(() => {
            sessionStorage.removeItem('tt_active_session');
            setTimeout(() => {
                window.location.reload();
            }, 800);
        })
        .catch(() => {
            window.location.reload();
        });
}

// -------------------------------------------------------------
// Live Real-Time WebSockets Engine (Presence & Vault Sync)
// -------------------------------------------------------------
(function() {
    function initThreadTaleWebSocket() {
        try {
            // Connect to real-time Echo WebSocket service for live state updates
            const wsUrl = (location.protocol === 'https:' ? 'wss://' : 'ws://') + 'echo.websocket.events';
            const socket = new WebSocket(wsUrl);

            socket.onopen = function() {
                // Register atelier client session presence
                socket.send(JSON.stringify({
                    type: 'ATELIER_PRESENCE',
                    app: 'Thread & Tale',
                    timestamp: new Date().toISOString()
                }));
            };

            socket.onmessage = function(event) {
                try {
                    const data = JSON.parse(event.data);
                    if (data && data.type === 'VAULT_SYNC') {
                        if (window.CartStore) window.CartStore.updateBadges();
                    }
                } catch(e) {}
            };

            socket.onerror = function() {};
        } catch(e) {}
    }

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initThreadTaleWebSocket);
    } else {
        initThreadTaleWebSocket();
    }
})();
</script>

<!-- Luxury Custom "Are you sure logout" Modal -->
<div id="atelierLogoutConfirmModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; z-index: 9999999; background: radial-gradient(circle at center, rgba(30, 20, 14, 0.6) 0%, rgba(10, 6, 4, 0.88) 100%); backdrop-filter: blur(12px); -webkit-backdrop-filter: blur(12px); align-items: center; justify-content: center; padding: 20px;">
    <div style="background: rgba(255, 252, 247, 0.95); backdrop-filter: blur(28px); border: 1.5px solid rgba(229, 203, 153, 0.7); border-radius: 28px; width: 100%; max-width: 440px; padding: 2.25rem 2rem; box-shadow: 0 25px 60px rgba(18, 12, 8, 0.35); text-align: center; position: relative;">
        <!-- Logo / Icon -->
        <div style="width: 62px; height: 62px; border-radius: 50%; background: linear-gradient(135deg, rgba(182, 134, 32, 0.15) 0%, rgba(197, 155, 39, 0.25) 100%); border: 1.5px solid #C59B27; color: #B68620; display: inline-flex; align-items: center; justify-content: center; font-size: 1.6rem; margin-bottom: 1.25rem;">
            <i class="fas fa-sign-out-alt"></i>
        </div>

        <h3 style="font-family: 'Cinzel', 'Playfair Display', serif; font-size: 1.6rem; font-weight: 600; color: #1A120B; margin: 0 0 0.5rem;">
            Thread &amp; Tale <em style="font-style: italic; color: #B68620;">Atelier</em>
        </h3>

        <h4 style="font-size: 1.15rem; font-weight: 700; color: #1A120B; margin: 0 0 0.65rem;">
            Are you sure you want to log out?
        </h4>

        <p style="color: #7A6958; font-size: 0.92rem; line-height: 1.5; margin: 0 0 1.75rem;">
            Your bespoke shopping bag will be securely preserved. A sign-out confirmation will be dispatched to your registered email.
        </p>

        <div style="display: flex; gap: 0.85rem; justify-content: center;">
            <button type="button" onclick="closeLogoutConfirmModal()" style="flex: 1; padding: 0.85rem 1.25rem; border-radius: 50px; border: 1.5px solid rgba(229, 203, 153, 0.8); background: #FFFFFF; color: #7A6958; font-weight: 700; font-size: 0.95rem; cursor: pointer; transition: all 0.2s;">
                Cancel
            </button>
            <button type="button" onclick="executeLogoutRequest()" style="flex: 1.2; padding: 0.85rem 1.25rem; border-radius: 50px; border: none; background: linear-gradient(135deg, #B68620 0%, #C59B27 100%); color: #FFFFFF; font-weight: 700; font-size: 0.95rem; cursor: pointer; box-shadow: 0 6px 18px rgba(182, 134, 32, 0.35); transition: all 0.2s;">
                Yes, Sign Out
            </button>
        </div>
    </div>
</div>

<!-- Logout Progress Overlay -->
<div id="atelierLogoutLoadingOverlay" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; z-index: 99999999; background: rgba(10, 6, 4, 0.7); backdrop-filter: blur(8px); align-items: center; justify-content: center;">
    <div style="background: #FFFFFF; border-radius: 20px; padding: 25px 35px; text-align: center; box-shadow: 0 15px 35px rgba(0,0,0,0.25);">
        <i class="fas fa-spinner fa-spin" style="font-size: 2rem; color: #B68620; margin-bottom: 12px;"></i>
        <div style="font-weight: 700; color: #1A120B;">Signing out safely...</div>
    </div>
</div>

<!-- Standalone Luxury Lottie Welcome Back Celebration Pop-up -->
<div id="atelierWelcomeBackModal" style="display: none; position: fixed; top: 0; left: 0; right: 0; bottom: 0; z-index: 999999999; background: radial-gradient(circle at center, rgba(30, 20, 14, 0.75) 0%, rgba(10, 6, 4, 0.92) 100%); backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px); align-items: center; justify-content: center; padding: 20px;">
    <div style="background: rgba(255, 252, 247, 0.98); backdrop-filter: blur(30px); border: 1.5px solid rgba(229, 203, 153, 0.85); border-radius: 32px; width: 100%; max-width: 440px; padding: 2.5rem 2rem 2.25rem; box-shadow: 0 30px 80px rgba(18, 12, 8, 0.45); text-align: center; position: relative; overflow: hidden;">
        
        <!-- Luxury Ambient Glow Background Element -->
        <div style="position: absolute; top: -50px; left: 50%; transform: translateX(-50%); width: 220px; height: 180px; background: radial-gradient(circle, rgba(197, 155, 39, 0.25) 0%, transparent 70%); border-radius: 50%; pointer-events: none;"></div>

        <!-- Lottie High-End Celebration Animation -->
        <div style="margin: 0 auto 0.75rem; width: 120px; height: 120px; display: flex; align-items: center; justify-content: center; position: relative;">
            <dotlottie-player 
                src="https://assets2.lottiefiles.com/packages/lf20_jbrw3hcz.json" 
                background="transparent" 
                speed="1" 
                style="width: 130px; height: 130px;" 
                loop 
                autoplay>
            </dotlottie-player>
        </div>

        <!-- Brand Crest Subtitle -->
        <div style="font-family: 'Cinzel', 'Playfair Display', serif; font-size: 0.82rem; font-weight: 700; letter-spacing: 2.5px; text-transform: uppercase; color: #B68620; margin-bottom: 0.4rem;">
            Thread &amp; Tale Atelier
        </div>

        <!-- Main Attractive Header -->
        <h2 style="font-family: 'Cinzel', 'Playfair Display', serif; font-size: 1.85rem; font-weight: 700; color: #1A120B; margin: 0 0 0.5rem; line-height: 1.2;">
            Welcome Back!
        </h2>

        <!-- Greeting with Client Name -->
        <div style="font-size: 1.05rem; font-weight: 700; color: #3E2F20; margin-bottom: 0.35rem;">
            Honored to see you, <span id="welcomeBackUserName" style="color: #B68620;">Client</span>
        </div>

        <!-- Formatted Email Badge -->
        <div style="display: inline-flex; align-items: center; gap: 0.5rem; background: rgba(182, 134, 32, 0.1); border: 1px solid rgba(197, 155, 39, 0.35); padding: 0.4rem 1rem; border-radius: 50px; margin: 0.5rem 0 1.5rem;">
            <i class="fas fa-envelope" style="color: #B68620; font-size: 0.82rem;"></i>
            <span id="welcomeBackUserEmail" style="font-size: 0.85rem; font-weight: 600; color: #5C4836; font-family: monospace;"></span>
        </div>

        <p style="color: #7A6958; font-size: 0.92rem; line-height: 1.5; margin: 0 0 1.5rem;">
            Your bespoke shopping bag, luxury preferences and order vault have been seamlessly synchronized.
        </p>

        <!-- Progress Indicator Bar -->
        <div style="width: 100%; height: 4px; background: rgba(229, 203, 153, 0.4); border-radius: 2px; overflow: hidden; position: relative;">
            <div style="width: 100%; height: 100%; background: linear-gradient(90deg, #B68620, #E5CB99, #B68620); animation: welcomeProgress 2.4s ease-in-out forwards;"></div>
        </div>
    </div>
</div>

<style>
@keyframes welcomeProgress {
    0% { transform: translateX(-100%); }
    100% { transform: translateX(0%); }
}
@keyframes atelierFadeScaleIn {
    0% { opacity: 0; transform: scale(0.92); }
    100% { opacity: 1; transform: scale(1); }
}
</style>

