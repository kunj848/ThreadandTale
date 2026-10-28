<?php
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/services/AuthService.php';

// If already authenticated, redirect directly to dashboard
if (AuthService::checkAdmin()) {
    redirect(base_url('admin/dashboard.php'));
}

$error = null;
$isLocked = false;
$remainingSeconds = 0;

$targetEmail = strtolower(trim($_POST['email'] ?? 'admin@threadandtale.com'));
$lockRemaining = AuthService::getLockoutSeconds($targetEmail);
if ($lockRemaining > 0) {
    $isLocked = true;
    $remainingSeconds = $lockRemaining;
    $error = "Sorry !!! 🚨 AUTOMATIC NETWORK JAMMER ENGAGED: Wi-Fi & LAN Network Cable disconnected & network is jammed for {$remainingSeconds} seconds.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Please enter both your email and password.';
    } else {
        $result = AuthService::login($email, $password);
        if ($result['success']) {
            redirect(base_url('admin/dashboard.php'));
        } else {
            $error = $result['message'];
            if (!empty($result['locked'])) {
                $isLocked = true;
                $remainingSeconds = (int)($result['remaining_seconds'] ?? 30);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Administrator Portal — Thread & Tale</title>
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">
    <!-- Google Fonts & Font Awesome Icons -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
            -webkit-tap-highlight-color: transparent;
        }

        html {
            -webkit-text-size-adjust: 100%;
            text-size-adjust: 100%;
        }

        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background: 
                radial-gradient(circle at 50% 18%, rgba(212, 175, 55, 0.16) 0%, transparent 45%),
                radial-gradient(circle at 85% 75%, rgba(55, 110, 190, 0.14) 0%, transparent 45%),
                radial-gradient(circle at 15% 65%, rgba(197, 160, 89, 0.1) 0%, transparent 40%),
                linear-gradient(160deg, #0C1322 0%, #070B14 50%, #03060A 100%);
            min-height: 100vh;
            min-height: 100dvh;
            display: grid;
            place-items: center;
            padding: clamp(1rem, 3.5vw, 2.5rem) clamp(0.75rem, 3vw, 1.5rem);
            position: relative;
            overflow-x: hidden;
            width: 100%;
        }

        /* Ambient golden star particles */
        body::before {
            content: '';
            position: fixed;
            inset: 0;
            background-image: 
                radial-gradient(1.5px 1.5px at 25px 35px, #D4AF37, rgba(0,0,0,0)),
                radial-gradient(1px 1px at 50px 80px, #FFFFFF, rgba(0,0,0,0)),
                radial-gradient(2px 2px at 110px 45px, #E4C88A, rgba(0,0,0,0)),
                radial-gradient(1.5px 1.5px at 170px 140px, #D4AF37, rgba(0,0,0,0));
            background-repeat: repeat;
            background-size: 220px 220px;
            opacity: 0.25;
            z-index: 1;
            pointer-events: none;
        }

        /* Glassmorphic Portal Card matching reference image */
        .login-card {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 440px;
            margin: auto;
            background: rgba(10, 20, 36, 0.76);
            backdrop-filter: blur(28px);
            -webkit-backdrop-filter: blur(28px);
            border-radius: clamp(20px, 4vw, 28px);
            border: 1px solid rgba(212, 175, 55, 0.45);
            box-shadow: 
                0 25px 65px rgba(0, 0, 0, 0.75),
                inset 0 0 30px rgba(212, 175, 55, 0.08),
                0 0 20px rgba(65, 140, 230, 0.2);
            padding: clamp(1.8rem, 5vw, 3rem) clamp(1.2rem, 5vw, 2.4rem);
            color: #FFFFFF;
            overflow: hidden;
            animation: fadeInCard 0.6s cubic-bezier(0.16, 1, 0.3, 1);
        }

        @keyframes fadeInCard {
            from {
                opacity: 0;
                transform: translateY(18px) scale(0.985);
            }
            to {
                opacity: 1;
                transform: translateY(0) scale(1);
            }
        }

        /* Bottom right etched gold floral line art */
        .floral-accent {
            position: absolute;
            bottom: -15px;
            right: -15px;
            width: clamp(110px, 24vw, 170px);
            height: clamp(110px, 24vw, 170px);
            opacity: 0.18;
            pointer-events: none;
            color: #D4AF37;
        }

        /* Center Logo with Golden Glow */
        .logo-wrap {
            position: relative;
            width: clamp(68px, 16vw, 84px);
            height: clamp(68px, 16vw, 84px);
            margin: 0 auto clamp(0.9rem, 2.5vw, 1.5rem);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .logo-img {
            width: clamp(62px, 15vw, 78px);
            height: clamp(62px, 15vw, 78px);
            border-radius: 50%;
            border: 2px solid #D4AF37;
            object-fit: cover;
            box-shadow: 0 0 28px rgba(212, 175, 55, 0.55);
            display: block;
        }

        /* Typography & Header */
        .portal-title {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: clamp(1.5rem, 5.2vw, 2.15rem);
            font-weight: 600;
            color: #F8EED8;
            text-align: center;
            letter-spacing: -0.01em;
            margin-bottom: 0.35rem;
            text-shadow: 0 2px 10px rgba(0, 0, 0, 0.5);
            line-height: 1.2;
        }

        .portal-ornament {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            margin-bottom: 0.5rem;
        }

        .ornament-line {
            width: clamp(24px, 6vw, 36px);
            height: 1px;
            background: linear-gradient(90deg, transparent, #CFA559, transparent);
        }

        .ornament-icon {
            color: #D4AF37;
            font-size: 0.75rem;
        }

        .portal-subtitle {
            font-size: clamp(0.58rem, 1.8vw, 0.68rem);
            letter-spacing: clamp(0.12em, 0.4vw, 0.22em);
            color: #B8C7D8;
            text-transform: uppercase;
            text-align: center;
            margin-bottom: clamp(1.2rem, 3.5vw, 2rem);
            font-weight: 500;
        }

        /* Alert Notification */
        .alert-error {
            background: rgba(220, 38, 38, 0.2);
            border: 1px solid rgba(239, 68, 68, 0.6);
            color: #FCA5A5;
            padding: 0.75rem 1rem;
            border-radius: 12px;
            font-size: clamp(0.8rem, 2.2vw, 0.85rem);
            margin-bottom: 1.35rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            backdrop-filter: blur(8px);
            word-break: break-word;
        }

        /* Automatic Network Jammer Styling */
        .jammer-active-card {
            border-color: rgba(239, 68, 68, 0.75) !important;
            box-shadow: 
                0 25px 65px rgba(0, 0, 0, 0.85),
                0 0 35px rgba(239, 68, 68, 0.4),
                inset 0 0 25px rgba(239, 68, 68, 0.15) !important;
            animation: jammerPulse 2s infinite ease-in-out;
        }

        @keyframes jammerPulse {
            0%, 100% { border-color: rgba(239, 68, 68, 0.75); box-shadow: 0 0 30px rgba(239, 68, 68, 0.35); }
            50% { border-color: rgba(245, 158, 11, 0.85); box-shadow: 0 0 45px rgba(245, 158, 11, 0.45); }
        }

        .alert-jammer {
            background: rgba(185, 28, 28, 0.35) !important;
            border: 1px solid #EF4444 !important;
            color: #FECACA !important;
            display: flex;
            flex-direction: column;
            gap: 0.45rem;
            padding: clamp(0.75rem, 2.5vw, 0.95rem) clamp(0.85rem, 3vw, 1.15rem);
            border-radius: 14px;
            font-size: clamp(0.78rem, 2.2vw, 0.85rem);
            text-align: left;
            box-shadow: 0 0 20px rgba(239, 68, 68, 0.25);
            word-break: break-word;
        }

        .jammer-title-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-weight: 700;
            color: #FFFFFF;
            letter-spacing: 0.04em;
            flex-wrap: wrap;
            gap: 0.35rem;
        }

        .jammer-signal-bar {
            display: flex;
            align-items: center;
            gap: 3px;
            height: 12px;
        }

        .signal-wave {
            width: 4px;
            height: 100%;
            background: #EF4444;
            border-radius: 2px;
            animation: signalJam 0.7s infinite ease-in-out alternate;
        }

        .signal-wave:nth-child(2) { animation-delay: 0.14s; }
        .signal-wave:nth-child(3) { animation-delay: 0.28s; }
        .signal-wave:nth-child(4) { animation-delay: 0.42s; }
        .signal-wave:nth-child(5) { animation-delay: 0.56s; }

        @keyframes signalJam {
            0% { height: 25%; background: #EF4444; }
            100% { height: 100%; background: #F59E0B; }
        }

        .btn-jammer-jammed {
            background: linear-gradient(135deg, #DC2626 0%, #991B1B 100%) !important;
            color: #FFFFFF !important;
            box-shadow: 0 0 25px rgba(220, 38, 38, 0.55) !important;
            cursor: not-allowed !important;
            opacity: 0.85 !important;
        }

        /* Form Inputs */
        .form-group {
            margin-bottom: clamp(1rem, 2.8vw, 1.35rem);
            text-align: left;
        }

        .input-label {
            display: flex;
            align-items: center;
            gap: 0.45rem;
            font-size: clamp(0.78rem, 2.2vw, 0.825rem);
            color: #CBD7E5;
            margin-bottom: 0.45rem;
            font-weight: 500;
        }

        .input-wrap {
            position: relative;
            display: flex;
            align-items: center;
            width: 100%;
        }

        .input-icon-left {
            position: absolute;
            left: 1rem;
            color: #9AB0C7;
            font-size: 0.95rem;
            pointer-events: none;
            transition: color 0.2s ease;
        }

        .input-icon-right {
            position: absolute;
            right: 0.4rem;
            width: 44px;
            height: 44px;
            background: none;
            border: none;
            color: #9AB0C7;
            cursor: pointer;
            font-size: 0.95rem;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0;
            transition: color 0.2s ease;
            touch-action: manipulation;
        }

        .input-icon-right:hover {
            color: #D4AF37;
        }

        .custom-input {
            width: 100%;
            min-height: 48px;
            background: rgba(10, 20, 36, 0.65);
            border: 1px solid rgba(212, 175, 55, 0.35);
            border-radius: 12px;
            padding: 0.8rem 2.85rem 0.8rem 2.75rem;
            color: #FFFFFF;
            /* 16px prevents iOS Safari & Chrome Mobile from auto-zooming and distorting page */
            font-size: 16px;
            outline: none;
            transition: all 0.25s ease;
            font-family: inherit;
            -webkit-appearance: none;
            appearance: none;
        }

        .custom-input:focus {
            border-color: #E2C278;
            background: rgba(12, 24, 44, 0.85);
            box-shadow: 0 0 16px rgba(212, 175, 55, 0.35);
        }

        .custom-input:focus + .input-icon-left {
            color: #D4AF37;
        }

        .custom-input::placeholder {
            color: rgba(154, 176, 199, 0.55);
        }

        /* Gold Gradient Button matching mockup */
        .btn-secure-signin {
            width: 100%;
            min-height: 50px;
            margin-top: 0.85rem;
            background: linear-gradient(180deg, #EED79D 0%, #D4AF37 50%, #B88939 100%);
            color: #171109;
            font-weight: 700;
            font-size: clamp(0.95rem, 2.5vw, 1.05rem);
            padding: 0.9rem 1.4rem;
            border: none;
            border-radius: 14px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            box-shadow: 0 4px 25px rgba(212, 175, 55, 0.45);
            transition: all 0.25s ease;
            font-family: inherit;
            touch-action: manipulation;
        }

        .btn-secure-signin:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 32px rgba(212, 175, 55, 0.65);
            background: linear-gradient(180deg, #F5E2B2 0%, #DEBE50 50%, #C49542 100%);
        }

        .btn-secure-signin:active {
            transform: translateY(0);
        }

        /* Mobile Adjustments (under 480px) */
        @media (max-width: 480px) {
            body {
                padding: 1rem 0.65rem;
            }
            .login-card {
                padding: 2rem 1.35rem 1.75rem;
                border-radius: 20px;
            }
            .floral-accent {
                width: 120px;
                height: 120px;
                bottom: -10px;
                right: -10px;
            }
            .custom-input {
                padding-left: 2.6rem;
                padding-right: 2.6rem;
            }
            .input-icon-left {
                left: 0.85rem;
            }
            .input-icon-right {
                right: 0.25rem;
            }
        }

        /* Small screens / Fold phones (under 360px) */
        @media (max-width: 360px) {
            body {
                padding: 0.75rem 0.5rem;
            }
            .login-card {
                padding: 1.6rem 1rem 1.4rem;
                border-radius: 16px;
            }
            .portal-subtitle {
                letter-spacing: 0.1em;
            }
            .custom-input {
                padding-left: 2.45rem;
                padding-right: 2.45rem;
            }
            .input-icon-left {
                left: 0.75rem;
            }
        }

        /* Landscape orientation / short height viewports */
        @media (max-height: 720px) {
            body {
                padding-top: 1.25rem;
                padding-bottom: 1.25rem;
            }
            .login-card {
                padding: 1.6rem 1.6rem 1.35rem;
            }
            .logo-wrap {
                margin-bottom: 0.65rem;
                width: 62px;
                height: 62px;
            }
            .logo-img {
                width: 58px;
                height: 58px;
            }
            .portal-subtitle {
                margin-bottom: 1rem;
            }
            .form-group {
                margin-bottom: 0.85rem;
            }
            .btn-secure-signin {
                min-height: 46px;
                margin-top: 0.6rem;
            }
        }

        /* Extra short landscape viewports (e.g. mobile rotated landscape) */
        @media (max-height: 520px) {
            body {
                padding: 0.75rem;
            }
            .login-card {
                padding: 1.2rem 1.35rem 1.1rem;
            }
            .logo-wrap {
                display: none; /* Hide top logo in ultra-short landscape to avoid vertical scroll */
            }
            .portal-title {
                font-size: 1.4rem;
                margin-bottom: 0.15rem;
            }
            .portal-subtitle {
                margin-bottom: 0.75rem;
            }
            .form-group {
                margin-bottom: 0.7rem;
            }
            .custom-input {
                min-height: 42px;
                padding-top: 0.55rem;
                padding-bottom: 0.55rem;
            }
            .btn-secure-signin {
                min-height: 44px;
                margin-top: 0.5rem;
                padding: 0.65rem 1rem;
            }
        }
    </style>
</head>
<body>

<div class="login-card">
    <!-- Subtle Golden Botanical Floral Line Art in bottom right corner -->
    <svg class="floral-accent" viewBox="0 0 100 100" fill="none" stroke="currentColor" stroke-width="0.8">
        <path d="M10,90 Q40,70 85,20" />
        <path d="M40,70 Q55,50 45,35 Q35,50 40,70" />
        <path d="M55,57 Q70,42 63,28 Q50,40 55,57" />
        <path d="M70,42 Q85,30 82,15 Q68,25 70,42" />
        <path d="M25,80 Q35,68 28,58 Q20,70 25,80" />
        <circle cx="85" cy="20" r="2" fill="currentColor" opacity="0.6"/>
        <circle cx="63" cy="28" r="1.5" fill="currentColor" opacity="0.6"/>
        <circle cx="45" cy="35" r="1.5" fill="currentColor" opacity="0.6"/>
    </svg>

    <!-- Circular Gold Emblem Logo with Halo -->
    <div class="logo-wrap">
        <img src="<?= asset('assets/images/logo.jpg') ?>" alt="Thread & Tale" class="logo-img">
    </div>

    <!-- Title & Ornament matching reference image -->
    <h1 class="portal-title">Administrator Portal</h1>
    <div class="portal-ornament">
        <span class="ornament-line"></span>
        <span class="ornament-icon">❖</span>
        <span class="ornament-line"></span>
    </div>
    <div class="portal-subtitle">THREAD & TALE MANAGEMENT SUITE</div>

    <?php if (!empty($error)): ?>
        <div class="alert-error" id="lockoutBanner" style="<?= $isLocked ? 'background:rgba(220,38,38,0.25); border-color:#EF4444;' : '' ?>">
            <i class="fas <?= $isLocked ? 'fa-lock' : 'fa-exclamation-triangle' ?>"></i>
            <span id="lockoutMessage"><?= e($error) ?></span>
        </div>
    <?php else: ?>
        <div class="alert-error" id="lockoutBanner" style="display:none;">
            <i class="fas fa-lock"></i>
            <span id="lockoutMessage"></span>
        </div>
    <?php endif; ?>

    <!-- Secure Sign In Form -->
    <form method="POST" action="" id="loginForm">
        <?= csrf_field() ?>

        <!-- Email Field -->
        <div class="form-group">
            <label class="input-label">
                <i class="far fa-envelope"></i> Email Address
            </label>
            <div class="input-wrap">
                <i class="far fa-envelope input-icon-left"></i>
                <input 
                    type="email" 
                    name="email" 
                    id="adminEmail"
                    class="custom-input" 
                    placeholder="admin@threadandtale.com" 
                    value="<?= e($_POST['email'] ?? 'admin@threadandtale.com') ?>" 
                    required 
                    autocomplete="email"
                    <?= $isLocked ? 'readonly' : '' ?>
                >
            </div>
        </div>

        <!-- Password Field -->
        <div class="form-group">
            <label class="input-label">
                <i class="fas fa-lock"></i> Password
            </label>
            <div class="input-wrap">
                <i class="fas fa-lock input-icon-left"></i>
                <input 
                    type="password" 
                    name="password" 
                    id="adminPassword" 
                    class="custom-input" 
                    placeholder="Admin@123456" 
                    value="Admin@123456"
                    required 
                    autocomplete="current-password"
                    <?= $isLocked ? 'readonly' : '' ?>
                >
                <button type="button" class="input-icon-right" id="togglePasswordBtn" title="Toggle password visibility" aria-label="Toggle password visibility">
                    <i class="far fa-eye-slash" id="toggleIcon"></i>
                </button>
            </div>
        </div>

        <!-- Golden Satin Button matching reference -->
        <button type="submit" class="btn-secure-signin" id="submitBtn" <?= $isLocked ? 'disabled style="opacity:0.55; cursor:not-allowed; filter:grayscale(0.4);"' : '' ?>>
            <span id="btnText"><?= $isLocked ? 'Locked (' . $remainingSeconds . 's remaining)' : 'Secure Sign In &rarr;' ?></span>
        </button>
    </form>
</div>

<script>
    // 1. Password Visibility Toggle
    const toggleBtn = document.getElementById('togglePasswordBtn');
    const passInput = document.getElementById('adminPassword');
    const toggleIcon = document.getElementById('toggleIcon');
    if (toggleBtn && passInput) {
        toggleBtn.addEventListener('click', () => {
            const isPassword = passInput.type === 'password';
            passInput.type = isPassword ? 'text' : 'password';
            toggleIcon.className = isPassword ? 'far fa-eye' : 'far fa-eye-slash';
        });
    }

    // 2. Automatic 30-Second Network Jammer Defense System
    let remainingSeconds = <?= (int)$remainingSeconds ?>;
    let countdownInterval = null;
    window.isNetworkJammed = remainingSeconds > 0;

    // Active Network Jammer Interceptor: Blocks all outgoing network requests during jammer duration
    const originalFetch = window.fetch;
    window.fetch = function(...args) {
        if (window.isNetworkJammed) {
            console.warn(`[NETWORK JAMMER ACTIVE] 🚨 Outgoing HTTP request dropped! Network traffic jammed for ${remainingSeconds}s.`);
            return Promise.reject(new Error(`NETWORK JAMMED: All website network traffic is automatically jammed for ${remainingSeconds}s.`));
        }
        return originalFetch.apply(this, args);
    };

    function startCooldown(seconds) {
        remainingSeconds = seconds;
        window.isNetworkJammed = true;

        const loginCard = document.querySelector('.login-card');
        const submitBtn = document.getElementById('submitBtn');
        const btnText = document.getElementById('btnText');
        const banner = document.getElementById('lockoutBanner');
        const emailInput = document.getElementById('adminEmail');
        const passInput = document.getElementById('adminPassword');

        if (loginCard) loginCard.classList.add('jammer-active-card');

        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.classList.add('btn-jammer-jammed');
            if (btnText) {
                btnText.innerHTML = `<i class="fas fa-radiation"></i> NETWORK JAMMED (${remainingSeconds}s)`;
            }
        }
        if (emailInput) emailInput.readOnly = true;
        if (passInput) passInput.readOnly = true;

        if (banner) {
            banner.style.display = 'flex';
            banner.className = 'alert-jammer';
            banner.innerHTML = `
                <div class="jammer-title-row">
                    <span><i class="fas fa-broadcast-tower" style="color:#EF4444; margin-right:6px;"></i> Sorry !!! PHYSICAL NETWORK JAMMER ACTIVE</span>
                    <div class="jammer-signal-bar">
                        <span class="signal-wave"></span><span class="signal-wave"></span><span class="signal-wave"></span><span class="signal-wave"></span><span class="signal-wave"></span>
                    </div>
                </div>
                <div id="lockoutMessage">Sorry !!! 🚨 Wi-Fi & LAN Network Cable disconnected by Jammer! Network jammed for <strong>${remainingSeconds} seconds</strong>. Auto-reconnecting after cooldown...</div>
            `;
        }

        console.warn(`[NETWORK JAMMER ENGAGED] 🚨 Automatic 30-second Wi-Fi & LAN Ethernet Cable jammer active. Disconnected.`);

        if (countdownInterval) clearInterval(countdownInterval);

        countdownInterval = setInterval(() => {
            remainingSeconds--;
            if (btnText) {
                btnText.innerHTML = `<i class="fas fa-radiation"></i> WI-FI & LAN JAMMED (${remainingSeconds}s)`;
            }
            const msgEl = document.getElementById('lockoutMessage');
            if (msgEl) {
                msgEl.innerHTML = `Sorry !!! 🚨 Wi-Fi & LAN Network Cable disconnected by Jammer! Network jammed for <strong>${remainingSeconds} seconds</strong>. Auto-reconnecting after cooldown...`;
            }

            if (remainingSeconds <= 0) {
                clearInterval(countdownInterval);
                window.isNetworkJammed = false;

                if (loginCard) loginCard.classList.remove('jammer-active-card');

                if (submitBtn) {
                    submitBtn.disabled = false;
                    submitBtn.classList.remove('btn-jammer-jammed');
                    submitBtn.style.opacity = '1';
                    submitBtn.style.cursor = 'pointer';
                    submitBtn.style.background = '';
                    if (btnText) {
                        btnText.innerHTML = 'Secure Sign In &rarr;';
                    }
                }
                if (emailInput) emailInput.readOnly = false;
                if (passInput) passInput.readOnly = false;

                if (banner) {
                    banner.className = 'alert-error';
                    banner.style.background = 'rgba(16, 185, 129, 0.2)';
                    banner.style.borderColor = 'rgba(16, 185, 129, 0.6)';
                    banner.style.color = '#6EE7B7';
                    banner.innerHTML = '<i class="fas fa-network-wired" style="color:#10B981;"></i> <span>NETWORK RESTORED: Wi-Fi & LAN Ethernet Cable auto-reconnected successfully! You may now sign in.</span>';
                }

                console.log(`[NETWORK JAMMER DISENGAGED] ✅ Wi-Fi & LAN Ethernet Cable auto-reconnected. Website network restored.`);
            }
        }, 1000);
    }

    if (remainingSeconds > 0) {
        startCooldown(remainingSeconds);
    }

    // 3. Asynchronous Enterprise REST API Submission (Direct fetch -> MongoDB Atlas)
    const loginForm = document.getElementById('loginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', async function(e) {
            e.preventDefault();

            const banner = document.getElementById('lockoutBanner');
            const message = document.getElementById('lockoutMessage');

            if (window.isNetworkJammed) {
                console.warn(`[NETWORK JAMMER ACTIVE] Blocked submission attempt. Network jammed for ${remainingSeconds}s.`);
                if (banner) {
                    banner.style.display = 'flex';
                    banner.className = 'alert-jammer';
                    banner.innerHTML = `
                        <div class="jammer-title-row">
                            <span><i class="fas fa-ban" style="color:#EF4444; margin-right:6px;"></i> Sorry !!! NETWORK JAMMED</span>
                        </div>
                        <div>Sorry !!! 🚨 Website network is completely jammed for <strong>${remainingSeconds} seconds</strong>. Wi-Fi & LAN Network Cable are disconnected. Please wait for auto-reconnect.</div>
                    `;
                }
                return;
            }

            const submitBtn = document.getElementById('submitBtn');
            const btnText = document.getElementById('btnText');
            const emailInput = document.getElementById('adminEmail');
            const passwordInput = document.getElementById('adminPassword');
            const csrfInput = loginForm.querySelector('input[name="csrf_token"]');

            const email = emailInput ? emailInput.value.trim() : '';
            const password = passwordInput ? passwordInput.value : '';
            const csrfToken = csrfInput ? csrfInput.value : '';

            if (!email || !password) {
                if (banner && message) {
                    banner.style.display = 'flex';
                    message.innerText = 'Sorry !!! Please enter both your email and password.';
                }
                return;
            }

            // Visual Loading State
            submitBtn.disabled = true;
            submitBtn.style.opacity = '0.75';
            submitBtn.style.cursor = 'wait';
            btnText.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Authenticating via REST API...';

            try {
                // Enterprise REST API Endpoint (guaranteed same-origin)
                const apiUrl = '<?= base_url("api/v1/auth/login.php") ?>';
                
                const res = await fetch(apiUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        email: email,
                        password: password,
                        csrf_token: csrfToken
                    })
                });

                const data = await res.json();

                if (res.status === 200 && data.success) {
                    btnText.innerHTML = '<i class="fas fa-check-circle"></i> Authenticated!';
                    submitBtn.style.background = 'linear-gradient(135deg, #10B981 0%, #059669 100%)';

                    if (banner) {
                        banner.style.display = 'flex';
                        banner.style.background = 'rgba(16, 185, 129, 0.25)';
                        banner.style.borderColor = '#10B981';
                        banner.style.color = '#A7F3D0';
                        banner.innerHTML = '<i class="fas fa-check-circle" style="color:#10B981;"></i> <span>Authenticated via MongoDB Atlas! Redirecting...</span>';
                    }

                    console.log('[REST API NETWORK SUCCESS 200 OK]:', data);
                    setTimeout(() => {
                        window.location.href = data.redirect || 'dashboard.php';
                    }, 500);

                } else {
                    if (data.locked) {
                        startCooldown(data.remaining_seconds || 30);
                    } else {
                        submitBtn.disabled = false;
                        submitBtn.style.opacity = '1';
                        submitBtn.style.cursor = 'pointer';
                        btnText.innerHTML = 'Secure Sign In &rarr;';

                        if (banner && message) {
                            banner.style.display = 'flex';
                            banner.style.background = 'rgba(220,38,38,0.25)';
                            banner.style.borderColor = '#EF4444';
                            banner.style.color = '#FCA5A5';
                            message.innerText = data.message || 'Sorry !!! Authentication failed. Please verify credentials.';
                        }
                    }
                }
            } catch (netErr) {
                console.error('REST API Network Error:', netErr);
                submitBtn.disabled = false;
                submitBtn.style.opacity = '1';
                submitBtn.style.cursor = 'pointer';
                btnText.innerHTML = 'Secure Sign In &rarr;';

                if (banner && message) {
                    banner.style.display = 'flex';
                    banner.style.background = 'rgba(220,38,38,0.25)';
                    banner.style.borderColor = '#EF4444';
                    banner.style.color = '#FCA5A5';
                    message.innerText = 'Sorry !!! Network connection to REST API failed. Please try again.';
                }
            }
        });
    }
</script>

</body>
</html>
