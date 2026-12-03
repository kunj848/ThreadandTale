<?php
$pageTitle = "Account Access & Registration — Thread & Tale Haute Couture";
$activeNav = 'profile';
require_once __DIR__ . '/includes/header.php';
require_once dirname(__DIR__) . '/services/UserAuthService.php';

$isLoggedIn = UserAuthService::check();
$currentUser = $isLoggedIn ? UserAuthService::user() : null;
?>

<main class="container" style="padding-top: 3.5rem; padding-bottom: 6rem; max-width: 1080px; margin: 0 auto;">
    <?php if ($isLoggedIn): ?>
        <!-- Already Logged In Card -->
        <div class="lux-glass-card lux-3d-tilt" style="max-width: 620px; margin: 0 auto; padding: 3rem 2.5rem; text-align: center;">
            <div style="width: 80px; height: 80px; border-radius: 50%; background: var(--tt-gold-grad); color: #171513; display: inline-flex; align-items: center; justify-content: center; font-size: 2rem; margin-bottom: 1.5rem; font-weight: bold;">
                <?= strtoupper(substr($currentUser['username'] ?? 'U', 0, 1)) ?>
            </div>
            <h2 class="font-heading" style="font-size: 2.2rem; margin-bottom: 0.5rem; color: var(--lux-text);">
                Welcome, <?= e($currentUser['username']) ?>!
            </h2>
            <p style="color: var(--lux-text-soft); margin-bottom: 2rem;">
                <?= e($currentUser['email']) ?> &bull; <span style="color: #10B981; font-weight: 600;"><i class="fas fa-shield-alt"></i> Verified Client</span>
            </p>
            <div style="display: flex; gap: 1rem; justify-content: center; flex-wrap: wrap;">
                <a href="<?= base_url('client/cart.php') ?>" class="lux-btn-gold">
                    <i class="fas fa-shopping-bag"></i> View Shopping Bag
                </a>
                <button type="button" onclick="logoutClientUser()" class="lux-btn-outline">
                    <i class="fas fa-sign-out-alt"></i> Sign Out
                </button>
            </div>
        </div>
    <?php else: ?>
        <!-- Luxury Split-Screen 3D Editorial Auth Container -->
        <div class="lux-auth-split-shell lux-glass-card" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(320px, 1fr)); overflow: hidden; padding: 0;">
            <!-- STATIC UI CONTENT: Design-only editorial split-screen fashion panel. -->
            <!-- Left Editorial Fashion Panel -->
            <div style="position: relative; min-height: 460px; background: url('<?= asset('assets/images/couture_hero_hd_banner.jpg') ?>') center/cover no-repeat; display: flex; flex-direction: column; justify-content: flex-end; padding: 2.75rem;">
                <div style="position: absolute; inset: 0; background: linear-gradient(180deg, rgba(23,21,19,0.35) 0%, rgba(48,37,31,0.88) 70%, rgba(23,21,19,0.97) 100%);"></div>
                <div style="position: relative; z-index: 2;">
                    <div class="lux-eyebrow" style="margin-bottom: 0.6rem;">PRIVATE ATELIER ACCESS</div>
                    <h2 style="font-family: 'Playfair Display', serif; font-size: 2.15rem; color: #F8F5EF; line-height: 1.2; margin: 0 0 0.75rem;">
                        Crafted for the <em>Discerning Patron</em>
                    </h2>
                    <p style="color: #E9DFD0; font-size: 0.9rem; line-height: 1.65; margin: 0 0 1.5rem;">
                        Access your saved couture pieces, bespoke sizing profile, and insured order tracking.
                    </p>
                    <div style="display: flex; gap: 1.25rem; flex-wrap: wrap; font-size: 0.78rem; color: #D6B77A; font-weight: 600;">
                        <span><i class="far fa-gem"></i> Pure Handloom</span>
                        <span><i class="fas fa-cut"></i> 4cm Seam Margin</span>
                        <span><i class="fas fa-shield-alt"></i> Insured Dispatch</span>
                    </div>
                </div>
            </div>

            <!-- Right Auth Form Panel -->
            <div style="padding: 3rem 2.5rem;">
            <!-- Brand Atelier Header -->
            <div style="text-align: center; margin-bottom: 2.25rem;">
                <img src="<?= asset('assets/images/logo.jpg') ?>" alt="Thread & Tale" style="width: 58px; height: 58px; border-radius: 50%; object-fit: cover; border: 2px solid var(--champagne-gold); margin-bottom: 0.75rem;">
                <h1 class="font-heading" style="font-size: 2.2rem; margin-bottom: 0.35rem; color: var(--text-primary);">
                    Thread &amp; Tale Atelier
                </h1>
                <p style="color: var(--text-secondary); font-size: 0.95rem;">
                    Sign in or register to preserve your bespoke shopping bag &amp; couture orders.
                </p>
            </div>

            <!-- Tab Switcher -->
            <div style="display: flex; background: var(--bg-surface); padding: 0.35rem; border-radius: 16px; border: 1.5px solid var(--card-border); margin-bottom: 2rem;">
                <button type="button" id="tabLoginBtn" onclick="switchAuthTab('login')" style="flex: 1; padding: 0.85rem; border-radius: 12px; border: none; font-weight: 700; cursor: pointer; background: var(--champagne-gold); color: #120C08; transition: all 0.25s;">
                    Sign In
                </button>
                <button type="button" id="tabRegisterBtn" onclick="switchAuthTab('register')" style="flex: 1; padding: 0.85rem; border-radius: 12px; border: none; font-weight: 700; cursor: pointer; background: transparent; color: var(--text-secondary); transition: all 0.25s;">
                    Create Account
                </button>
            </div>

            <!-- Alert Notification Banner -->
            <div id="authAlertBox" style="display: none; padding: 1rem 1.25rem; border-radius: 12px; font-size: 0.92rem; margin-bottom: 1.5rem;"></div>

            <!-- 1. SIGN IN FORM -->
            <form id="clientLoginForm" onsubmit="handleClientLogin(event)">
                <div style="margin-bottom: 1.25rem;">
                    <label style="display: block; font-size: 0.88rem; font-weight: 600; margin-bottom: 0.5rem; color: var(--text-primary);">
                        Email or Username
                    </label>
                    <div style="position: relative;">
                        <i class="fas fa-envelope" style="position: absolute; left: 1.1rem; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                        <input type="text" id="loginEmail" required placeholder="name@example.com" style="width: 100%; padding: 0.9rem 1rem 0.9rem 2.85rem; border-radius: 14px; border: 1.5px solid var(--card-border); background: var(--bg-surface); color: var(--text-primary); font-size: 0.95rem; outline: none;">
                    </div>
                </div>

                <div style="margin-bottom: 1.5rem;">
                    <label style="display: block; font-size: 0.88rem; font-weight: 600; margin-bottom: 0.5rem; color: var(--text-primary);">
                        Password
                    </label>
                    <div style="position: relative;">
                        <i class="fas fa-lock" style="position: absolute; left: 1.1rem; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                        <input type="password" id="loginPassword" required placeholder="Enter your password" style="width: 100%; padding: 0.9rem 2.85rem 0.9rem 2.85rem; border-radius: 14px; border: 1.5px solid var(--card-border); background: var(--bg-surface); color: var(--text-primary); font-size: 0.95rem; outline: none;">
                        <button type="button" onclick="togglePasswordVisibility('loginPassword', this)" style="position: absolute; right: 1.1rem; top: 50%; transform: translateY(-50%); background: none; border: none; color: var(--text-muted); cursor: pointer;">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>
                </div>

                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.75rem; font-size: 0.88rem;">
                    <label style="display: flex; align-items: center; gap: 0.5rem; cursor: pointer; color: var(--text-secondary);">
                        <input type="checkbox" id="loginRemember" style="accent-color: var(--champagne-gold);"> Remember me
                    </label>
                    <a href="javascript:void(0)" onclick="alert('Password reset link will be sent to your registered email.')" style="color: var(--champagne-gold); text-decoration: none; font-weight: 600;">
                        Forgot Password?
                    </a>
                </div>

                <button type="submit" id="loginSubmitBtn" class="btn btn-gold" style="width: 100%; padding: 1.05rem; border-radius: 14px; font-weight: 700; font-size: 1.05rem; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 0.5rem;">
                    Sign In to Atelier <i class="fas fa-arrow-right"></i>
                </button>
            </form>

            <!-- 2. REGISTRATION FORM WITH OTP VERIFICATION -->
            <form id="clientRegisterForm" style="display: none;" onsubmit="handleClientRegister(event)">
                <div style="margin-bottom: 1.25rem;">
                    <label style="display: block; font-size: 0.88rem; font-weight: 600; margin-bottom: 0.5rem; color: var(--text-primary);">
                        Full Name / Username
                    </label>
                    <div style="position: relative;">
                        <i class="fas fa-user" style="position: absolute; left: 1.1rem; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                        <input type="text" id="regUsername" required placeholder="Choose a username" style="width: 100%; padding: 0.9rem 1rem 0.9rem 2.85rem; border-radius: 14px; border: 1.5px solid var(--card-border); background: var(--bg-surface); color: var(--text-primary); font-size: 0.95rem; outline: none;">
                    </div>
                </div>

                <div style="margin-bottom: 1.25rem;">
                    <label style="display: block; font-size: 0.88rem; font-weight: 600; margin-bottom: 0.5rem; color: var(--text-primary);">
                        Email Address
                    </label>
                    <div style="position: relative;">
                        <i class="fas fa-envelope" style="position: absolute; left: 1.1rem; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                        <input type="email" id="regEmail" required placeholder="your.email@domain.com" style="width: 100%; padding: 0.9rem 1rem 0.9rem 2.85rem; border-radius: 14px; border: 1.5px solid var(--card-border); background: var(--bg-surface); color: var(--text-primary); font-size: 0.95rem; outline: none;">
                    </div>
                </div>

                <div style="margin-bottom: 1.5rem;">
                    <label style="display: block; font-size: 0.88rem; font-weight: 600; margin-bottom: 0.5rem; color: var(--text-primary);">
                        Password (Argon2id Encrypted)
                    </label>
                    <div style="position: relative;">
                        <i class="fas fa-lock" style="position: absolute; left: 1.1rem; top: 50%; transform: translateY(-50%); color: var(--text-muted);"></i>
                        <input type="password" id="regPassword" required oninput="evaluatePasswordStrength(this.value)" placeholder="Min. 8 chars (Uppercase, Lowercase, Number)" style="width: 100%; padding: 0.9rem 2.85rem 0.9rem 2.85rem; border-radius: 14px; border: 1.5px solid var(--card-border); background: var(--bg-surface); color: var(--text-primary); font-size: 0.95rem; outline: none;">
                        <button type="button" onclick="togglePasswordVisibility('regPassword', this)" style="position: absolute; right: 1.1rem; top: 50%; transform: translateY(-50%); background: none; border: none; color: var(--text-muted); cursor: pointer;">
                            <i class="fas fa-eye"></i>
                        </button>
                    </div>

                    <!-- Password Strength Meter -->
                    <div style="margin-top: 0.65rem;">
                        <div style="height: 6px; width: 100%; background: var(--card-border); border-radius: 4px; overflow: hidden;">
                            <div id="pwdStrengthBar" style="height: 100%; width: 0%; transition: all 0.3s ease; background: #EF4444;"></div>
                        </div>
                        <div style="display: flex; justify-content: space-between; font-size: 0.75rem; color: var(--text-muted); margin-top: 0.35rem;">
                            <span>Strength: <strong id="pwdStrengthLabel">Too Weak</strong></span>
                            <span>Min 8 characters</span>
                        </div>
                    </div>
                </div>

                <button type="submit" id="regSubmitBtn" class="btn btn-gold" style="width: 100%; padding: 1.05rem; border-radius: 14px; font-weight: 700; font-size: 1.05rem; border: none; cursor: pointer; display: flex; align-items: center; justify-content: center; gap: 0.5rem;">
                    Continue with Email OTP <i class="fas fa-shield-alt"></i>
                </button>
            </form>

            <!-- 3. OTP VERIFICATION FORM -->
            <form id="clientOtpForm" style="display: none;" onsubmit="handleClientOtpVerify(event)">
                <div style="text-align: center; margin-bottom: 2rem;">
                    <div style="width: 60px; height: 60px; border-radius: 50%; background: rgba(182, 134, 32, 0.15); color: var(--champagne-gold); display: inline-flex; align-items: center; justify-content: center; font-size: 1.75rem; margin-bottom: 1rem;">
                        <i class="fas fa-key"></i>
                    </div>
                    <h3 class="font-heading" style="font-size: 1.6rem; margin-bottom: 0.4rem;">Verify Passcode</h3>
                    <p style="color: var(--text-secondary); font-size: 0.92rem;">
                        A 6-digit verification code has been dispatched to: <br>
                        <strong id="otpTargetEmail" style="color: var(--text-primary);"></strong>
                    </p>
                </div>

                <div style="margin-bottom: 2rem; text-align: center;">
                    <input type="text" id="otpInput" maxlength="6" pattern="[0-9]{6}" required placeholder="------" style="width: 200px; text-align: center; font-size: 2rem; font-weight: bold; letter-spacing: 8px; padding: 0.75rem; border-radius: 14px; border: 2px solid var(--champagne-gold); background: var(--bg-surface); color: var(--text-primary); outline: none;">
                </div>

                <button type="submit" id="otpSubmitBtn" class="btn btn-gold" style="width: 100%; padding: 1.05rem; border-radius: 14px; font-weight: 700; font-size: 1.05rem; border: none; cursor: pointer; margin-bottom: 1.25rem;">
                    Confirm &amp; Proceed to Bag
                </button>

                <div style="text-align: center;">
                    <button type="button" onclick="handleResendOtp()" style="background: none; border: none; color: var(--champagne-gold); font-size: 0.9rem; font-weight: 600; cursor: pointer;">
                        <i class="fas fa-redo"></i> Resend Verification Code
                    </button>
                </div>
            </form>

            <!-- Enterprise Security Footer Badges -->
            <div style="margin-top: 2.5rem; padding-top: 1.5rem; border-top: 1px solid var(--card-border); display: flex; justify-content: space-around; font-size: 0.75rem; color: var(--text-muted); text-align: center;">
                <span><i class="fas fa-lock" style="color:var(--champagne-gold);"></i> Argon2id Encryption</span>
                <span><i class="fas fa-shield-virus" style="color:var(--champagne-gold);"></i> Brute-Force Shield</span>
                <span><i class="fas fa-envelope-open-text" style="color:var(--champagne-gold);"></i> Email OTP Guard</span>
            </div>
            </div>
        </div>
    <?php endif; ?>
</main>

<script>
let currentAuthEmail = '';

function switchAuthTab(tab) {
    const loginBtn = document.getElementById('tabLoginBtn');
    const regBtn = document.getElementById('tabRegisterBtn');
    const loginForm = document.getElementById('clientLoginForm');
    const regForm = document.getElementById('clientRegisterForm');
    const otpForm = document.getElementById('clientOtpForm');
    hideAlert();

    if (tab === 'login') {
        loginBtn.style.background = 'var(--champagne-gold)';
        loginBtn.style.color = '#120C08';
        regBtn.style.background = 'transparent';
        regBtn.style.color = 'var(--text-secondary)';
        loginForm.style.display = 'block';
        regForm.style.display = 'none';
        otpForm.style.display = 'none';
    } else {
        regBtn.style.background = 'var(--champagne-gold)';
        regBtn.style.color = '#120C08';
        loginBtn.style.background = 'transparent';
        loginBtn.style.color = 'var(--text-secondary)';
        regForm.style.display = 'block';
        loginForm.style.display = 'none';
        otpForm.style.display = 'none';
    }
}

function showAlert(message, type = 'error') {
    const box = document.getElementById('authAlertBox');
    if (!box) return;
    box.style.display = 'block';
    if (type === 'error') {
        box.style.background = 'rgba(239, 68, 68, 0.15)';
        box.style.border = '1px solid rgba(239, 68, 68, 0.3)';
        box.style.color = '#EF4444';
    } else {
        box.style.background = 'rgba(16, 185, 129, 0.15)';
        box.style.border = '1px solid rgba(16, 185, 129, 0.3)';
        box.style.color = '#10B981';
    }
    box.innerHTML = message;
}

function hideAlert() {
    const box = document.getElementById('authAlertBox');
    if (box) box.style.display = 'none';
}

function togglePasswordVisibility(fieldId, btn) {
    const field = document.getElementById(fieldId);
    if (!field) return;
    if (field.type === 'password') {
        field.type = 'text';
        btn.innerHTML = '<i class="fas fa-eye-slash"></i>';
    } else {
        field.type = 'password';
        btn.innerHTML = '<i class="fas fa-eye"></i>';
    }
}

function evaluatePasswordStrength(val) {
    const bar = document.getElementById('pwdStrengthBar');
    const label = document.getElementById('pwdStrengthLabel');
    if (!bar || !label) return;

    let score = 0;
    if (val.length >= 8) score++;
    if (/[A-Z]/.test(val)) score++;
    if (/[a-z]/.test(val)) score++;
    if (/[0-9]/.test(val)) score++;
    if (/[^A-Za-z0-9]/.test(val)) score++;

    if (score <= 2) {
        bar.style.width = '25%';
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
        label.innerText = 'Strong (Argon2id Ready)';
        label.style.color = '#10B981';
    }
}

async function handleClientLogin(e) {
    e.preventDefault();
    hideAlert();
    const email = document.getElementById('loginEmail').value.trim();
    const password = document.getElementById('loginPassword').value;
    const remember = document.getElementById('loginRemember').checked;
    const btn = document.getElementById('loginSubmitBtn');

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Authenticating...';

    try {
        const res = await fetch(window.BASE_URL + '/client/api/auth.php?action=login', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email, password, remember })
        });
        const data = await res.json();

        if (data.success) {
            showAlert('Authentication successful! Redirecting...', 'success');
            // If redirect param exists
            const urlParams = new URLSearchParams(window.location.search);
            const redirectUrl = urlParams.get('redirect') || (window.BASE_URL + '/client/cart.php');
            setTimeout(() => {
                window.location.href = redirectUrl;
            }, 800);
        } else {
            showAlert(data.message || 'Login failed.');
        }
    } catch (err) {
        showAlert('Network or server error during login.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = 'Sign In to Atelier <i class="fas fa-arrow-right"></i>';
    }
}

async function handleClientRegister(e) {
    e.preventDefault();
    hideAlert();
    const username = document.getElementById('regUsername').value.trim();
    const email = document.getElementById('regEmail').value.trim();
    const password = document.getElementById('regPassword').value;
    const btn = document.getElementById('regSubmitBtn');

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Registering &amp; Generating OTP...';

    try {
        const res = await fetch(window.BASE_URL + '/client/api/auth.php?action=register', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ username, email, password })
        });
        const data = await res.json();

        if (data.success) {
            currentAuthEmail = email;
            document.getElementById('clientRegisterForm').style.display = 'none';
            document.getElementById('clientOtpForm').style.display = 'block';
            document.getElementById('otpTargetEmail').innerText = email;
            showAlert('Account created! Enter the 6-digit verification passcode sent to your email.' + (data.otp_demo ? ` (Demo Code: ${data.otp_demo})` : ''), 'success');
        } else {
            showAlert(data.message || 'Registration failed.');
        }
    } catch (err) {
        showAlert('Network or server error during registration.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = 'Continue with Email OTP <i class="fas fa-shield-alt"></i>';
    }
}

async function handleClientOtpVerify(e) {
    e.preventDefault();
    hideAlert();
    const otp = document.getElementById('otpInput').value.trim();
    const btn = document.getElementById('otpSubmitBtn');

    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verifying...';

    try {
        const res = await fetch(window.BASE_URL + '/client/api/auth.php?action=verify_otp', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email: currentAuthEmail, otp })
        });
        const data = await res.json();

        if (data.success) {
            showAlert('Passcode verified! Redirecting to your bag...', 'success');
            const urlParams = new URLSearchParams(window.location.search);
            const redirectUrl = urlParams.get('redirect') || (window.BASE_URL + '/client/cart.php');
            setTimeout(() => {
                window.location.href = redirectUrl;
            }, 900);
        } else {
            showAlert(data.message || 'Verification failed.');
        }
    } catch (err) {
        showAlert('Network or server error during OTP verification.');
    } finally {
        btn.disabled = false;
        btn.innerHTML = 'Confirm &amp; Proceed to Bag';
    }
}

async function handleResendOtp() {
    hideAlert();
    try {
        const res = await fetch(window.BASE_URL + '/client/api/auth.php?action=resend_otp', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ email: currentAuthEmail })
        });
        const data = await res.json();
        if (data.success) {
            showAlert('A fresh passcode has been sent to your email.' + (data.otp_demo ? ` (Demo Code: ${data.otp_demo})` : ''), 'success');
        } else {
            showAlert(data.message || 'Could not resend OTP.');
        }
    } catch (e) {
        showAlert('Network error while resending OTP.');
    }
}

async function logoutClientUser() {
    try {
        await fetch(window.BASE_URL + '/client/api/auth.php?action=logout', { method: 'POST' });
        window.location.reload();
    } catch (e) {
        window.location.reload();
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

