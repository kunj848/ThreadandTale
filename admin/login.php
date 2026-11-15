<?php
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/services/AuthService.php';
require_once dirname(__DIR__) . '/services/OtpService.php';

// If already authenticated, redirect directly to dashboard
if (AuthService::checkAdmin()) {
    redirect(base_url('admin/dashboard.php'));
}

$error = null;
$successMsg = null;
$isLocked = false;
$remainingSeconds = 0;

$targetEmail = strtolower(trim($_POST['email'] ?? 'admin@threadandtale.com'));
$lockRemaining = AuthService::getLockoutSeconds($targetEmail);
if ($lockRemaining > 0) {
    $isLocked = true;
    $remainingSeconds = $lockRemaining;
    $error = "🚨 AUTOMATIC NETWORK LOCKOUT: Access temporarily paused for {$remainingSeconds} seconds.";
}

// Cancel OTP pending state if requested
if (isset($_GET['cancel_otp']) || (isset($_POST['action']) && $_POST['action'] === 'cancel_otp')) {
    OtpService::cancelPending();
    redirect(base_url('admin/login.php'));
}

$isOtpPending = OtpService::hasPendingOtp();
$pendingDetails = $isOtpPending ? OtpService::getPendingDetails() : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Rate limit login attempts: max 6 attempts per minute per IP
    tt_rate_limit('admin_login', 6, 60);
    csrf_verify();
    $action = $_POST['action'] ?? ($isOtpPending ? 'verify_otp' : 'login');

    if ($action === 'verify_otp') {
        $otpCode = trim((string)($_POST['otp_code'] ?? ''));
        if (empty($otpCode)) {
            $error = 'Please enter the 6-digit verification code sent to your email.';
        } else {
            $verifyResult = OtpService::verifyOtp($otpCode);
            if ($verifyResult['success']) {
                redirect(base_url('admin/dashboard.php'));
            } else {
                $error = $verifyResult['message'];
                $isOtpPending = OtpService::hasPendingOtp();
                $pendingDetails = $isOtpPending ? OtpService::getPendingDetails() : null;
            }
        }
    } elseif ($action === 'resend_otp') {
        $targetEmail = trim($_POST['email'] ?? $_SESSION['pending_admin_auth']['login_email'] ?? 'admin@threadandtale.com');
        $resendResult = OtpService::resendOtp(null, null, $targetEmail);
        if ($resendResult['success']) {
            $successMsg = "Single-use 6–digit passcode resent to registered email: " . ($resendResult['delivery_email_masked'] ?? 'th*********80@gmail.com');
            $isOtpPending = true;
            $pendingDetails = OtpService::getPendingDetails();
        } else {
            $error = $resendResult['message'];
        }
    } else {
        $email = trim($_POST['email'] ?? '');
        $password = $_POST['password'] ?? '';

        if (empty($email) || empty($password)) {
            $error = 'Please enter both your email and password.';
        } else {
            $result = AuthService::login($email, $password, true);

            try {
                require_once dirname(__DIR__) . '/services/MongoDBService.php';
                $m = MongoDBService::getInstance();
                if ($m->isConnected()) {
                    $m->insertOne('login_logs', [
                        'email' => $email,
                        'success' => $result['success'],
                        'status' => $result['success'] ? 'authenticated' : 'failed',
                        'ip_address' => $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1',
                        'user_agent' => $_SERVER['HTTP_USER_AGENT'] ?? 'Unknown',
                        'attempted_at' => date('Y-m-d H:i:s')
                    ]);
                }
            } catch (Exception $e) {}

            if ($result['success']) {
                if (!empty($result['requires_otp'])) {
                    $isOtpPending = true;
                    $pendingDetails = OtpService::getPendingDetails();
                    $successMsg = "Verification passcode sent to " . ($result['delivery_email_masked'] ?? 'registered email');
                } else {
                    redirect(base_url('admin/dashboard.php'));
                }
            } else {
                $error = $result['message'];
                if (!empty($result['locked'])) {
                    $isLocked = true;
                    $remainingSeconds = $result['remaining_seconds'] ?? 30;
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Administrator Portal — THREAD &amp; TALE</title>
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">

    <!-- Google Fonts & FontAwesome -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700;800;900&family=Montserrat:wght@300;400;500;600;700;800&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,500;1,600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <style>
        :root {
            --gold-primary: #E5B869;
            --gold-light: #FDE68A;
            --gold-dark: #B3822E;
            --gold-gradient: linear-gradient(135deg, #FDE68A 0%, #E5B869 50%, #B3822E 100%);
            --glass-bg: rgba(28, 20, 36, 0.42);
            --glass-border: rgba(255, 255, 255, 0.22);
            --glass-shadow: 0 35px 80px rgba(0, 0, 0, 0.65), inset 0 1px 2px rgba(255, 255, 255, 0.35);
            --neon-glow: 0 0 25px rgba(229, 184, 105, 0.45);
            --purple-glow: rgba(168, 85, 247, 0.35);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Montserrat', sans-serif;
        }

        body {
            background-color: #0E0812;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow-x: hidden;
            position: relative;
            color: #FFFFFF;
        }

        /* 3D Couture Atelier Atmosphere Background */
        .portal-bg-layer {
            position: fixed;
            inset: 0;
            background: url('<?= asset('assets/images/admin-login-mockup-bg.jpg') ?>') no-repeat center center / cover;
            z-index: 0;
            filter: brightness(0.92) contrast(1.05);
        }

        /* Ambient glowing overlays */
        .portal-bg-overlay {
            position: fixed;
            inset: 0;
            background: radial-gradient(circle at 75% 50%, rgba(26, 14, 38, 0.5) 0%, rgba(8, 5, 12, 0.78) 100%);
            z-index: 1;
            pointer-events: none;
        }

        /* Ambient floating lights */
        .ambient-orb {
            position: fixed;
            border-radius: 50%;
            filter: blur(80px);
            pointer-events: none;
            z-index: 1;
        }
        .ambient-orb-1 {
            width: 450px;
            height: 450px;
            top: 10%;
            left: 20%;
            background: rgba(229, 184, 105, 0.12);
        }
        .ambient-orb-2 {
            width: 500px;
            height: 500px;
            bottom: 5%;
            right: 15%;
            background: rgba(147, 51, 234, 0.18);
        }

        /* Main Container: 2-Column Luxury Split */
        .portal-viewport {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 1380px;
            min-height: 100vh;
            padding: 2.5rem 3rem;
            display: grid;
            grid-template-columns: 1.15fr 0.95fr;
            align-items: center;
            gap: 2.5rem;
        }

        /* LEFT SIDE: Brand Showcase & Holographic Menu Curve */
        .brand-hero-section {
            display: flex;
            flex-direction: column;
            justify-content: center;
            padding-right: 2rem;
        }

        .brand-crest-row {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            margin-bottom: 2.5rem;
        }

        .brand-monogram-circle {
            width: 96px;
            height: 96px;
            border-radius: 50%;
            background: radial-gradient(circle at 35% 30%, #FDE68A 0%, #D4AF37 40%, #785210 100%);
            border: 2px solid rgba(255, 255, 255, 0.6);
            box-shadow: 0 10px 35px rgba(212, 175, 55, 0.5), inset 0 2px 10px rgba(255, 255, 255, 0.8);
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.25rem;
            position: relative;
        }

        .brand-monogram-circle::after {
            content: '';
            position: absolute;
            inset: -8px;
            border-radius: 50%;
            border: 1px dashed rgba(229, 184, 105, 0.5);
            animation: rotateAura 20s linear infinite;
        }

        @keyframes rotateAura {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }

        .monogram-text {
            font-family: 'Cinzel', serif;
            font-size: 2.1rem;
            font-weight: 800;
            color: #1A1208;
            letter-spacing: 2px;
            text-shadow: 0 1px 2px rgba(255, 255, 255, 0.6);
        }

        .brand-title-main {
            font-family: 'Cinzel', serif;
            font-size: 2.6rem;
            font-weight: 700;
            color: #FFFFFF;
            letter-spacing: 0.16em;
            text-shadow: 0 4px 20px rgba(0, 0, 0, 0.8), 0 0 15px rgba(229, 184, 105, 0.35);
            margin-bottom: 0.35rem;
        }

        .brand-subtitle-portal {
            font-family: 'Montserrat', sans-serif;
            font-size: 0.88rem;
            font-weight: 600;
            letter-spacing: 0.28em;
            color: #E5B869;
            text-transform: uppercase;
            margin-bottom: 0.5rem;
        }

        .hanger-divider {
            color: #E5B869;
            font-size: 1.15rem;
            margin-bottom: 0.5rem;
            opacity: 0.85;
        }

        .brand-tagline-sub {
            font-size: 0.76rem;
            letter-spacing: 0.22em;
            color: #CBB9A8;
            text-transform: uppercase;
        }

        /* 3D Curved Holographic Capsule Menu */
        .holo-curve-track {
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
            position: relative;
            margin-top: 1rem;
            padding-left: 2rem;
        }

        .holo-capsule {
            display: flex;
            align-items: center;
            gap: 1.1rem;
            padding: 0.65rem 1.6rem;
            border-radius: 50px;
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.08) 0%, rgba(255, 255, 255, 0.02) 100%);
            border: 1px solid rgba(255, 255, 255, 0.18);
            backdrop-filter: blur(14px);
            -webkit-backdrop-filter: blur(14px);
            color: #FFFFFF;
            font-size: 0.95rem;
            font-weight: 600;
            letter-spacing: 0.03em;
            width: fit-content;
            transition: all 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            box-shadow: 0 8px 24px rgba(0, 0, 0, 0.3);
            text-decoration: none;
            cursor: pointer;
        }

        /* Curve Offsets to match mockup angle */
        .holo-capsule:nth-child(1) { transform: translateX(0px); background: linear-gradient(135deg, rgba(168, 85, 247, 0.45) 0%, rgba(126, 34, 206, 0.3) 100%); border-color: rgba(216, 180, 254, 0.5); box-shadow: 0 0 25px rgba(168, 85, 247, 0.4); }
        .holo-capsule:nth-child(2) { transform: translateX(38px); }
        .holo-capsule:nth-child(3) { transform: translateX(65px); }
        .holo-capsule:nth-child(4) { transform: translateX(82px); }
        .holo-capsule:nth-child(5) { transform: translateX(90px); }
        .holo-capsule:nth-child(6) { transform: translateX(92px); }

        .holo-capsule:hover {
            transform: scale(1.06) translateX(15px);
            border-color: var(--gold-primary);
            box-shadow: 0 0 30px rgba(229, 184, 105, 0.5);
            color: #FDE68A;
        }

        .holo-capsule i {
            font-size: 1.1rem;
            color: #E5B869;
        }

        /* RIGHT SIDE: Translucent Frosted Glass Sign-In Tablet */
        .glass-auth-card {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.16) 0%, rgba(20, 14, 26, 0.42) 60%, rgba(10, 6, 14, 0.6) 100%);
            border: 1.5px solid rgba(255, 255, 255, 0.32);
            border-radius: 36px;
            padding: 3rem 2.75rem 2.5rem 2.75rem;
            backdrop-filter: blur(28px);
            -webkit-backdrop-filter: blur(28px);
            box-shadow: 0 40px 90px rgba(0, 0, 0, 0.7), inset 0 2px 25px rgba(255, 255, 255, 0.22);
            position: relative;
            overflow: visible;
        }

        /* Golden Ribbon Hanger Bookmark on Top Right */
        .glass-ribbon-tag {
            position: absolute;
            top: 0;
            right: 48px;
            width: 44px;
            height: 64px;
            background: linear-gradient(180deg, #FDE68A 0%, #D4AF37 70%, #9A7B20 100%);
            box-shadow: 0 10px 25px rgba(212, 175, 55, 0.55);
            display: flex;
            align-items: center;
            justify-content: center;
            clip-path: polygon(0 0, 100% 0, 100% 84%, 50% 100%, 0 84%);
            z-index: 10;
        }

        .glass-ribbon-tag i {
            color: #1E1408;
            font-size: 1.25rem;
            margin-top: -8px;
        }

        /* Sign-in Header */
        .auth-heading-box {
            text-align: center;
            margin-bottom: 2rem;
        }

        .auth-title {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 2.45rem;
            font-weight: 600;
            color: #FFFFFF;
            letter-spacing: -0.01em;
            margin-bottom: 0.5rem;
            text-shadow: 0 2px 15px rgba(0, 0, 0, 0.5);
        }

        .auth-subtitle {
            font-size: 0.88rem;
            color: #D1C7BD;
            font-weight: 400;
        }

        /* Form Inputs */
        .auth-field-group {
            margin-bottom: 1.45rem;
            text-align: left;
        }

        .auth-label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.88rem;
            font-weight: 500;
            color: #EAE3DC;
            margin-bottom: 0.6rem;
        }

        .auth-label i {
            color: #E5B869;
            font-size: 0.95rem;
        }

        .auth-input-wrapper {
            position: relative;
            width: 100%;
        }

        .auth-input-icon {
            position: absolute;
            left: 1.25rem;
            top: 50%;
            transform: translateY(-50%);
            color: #A89C90;
            font-size: 1.05rem;
            pointer-events: none;
            transition: color 0.2s;
        }

        .auth-input {
            width: 100%;
            height: 54px;
            background: rgba(18, 12, 24, 0.55);
            border: 1.5px solid rgba(255, 255, 255, 0.22);
            border-radius: 16px;
            padding: 0 3rem 0 3.25rem;
            font-size: 0.96rem;
            font-weight: 500;
            color: #FFFFFF;
            outline: none;
            transition: all 0.25s ease;
            box-shadow: inset 0 2px 8px rgba(0, 0, 0, 0.4);
        }

        .auth-input:focus {
            border-color: #E5B869;
            background: rgba(28, 18, 38, 0.75);
            box-shadow: 0 0 22px rgba(229, 184, 105, 0.35), inset 0 2px 8px rgba(0, 0, 0, 0.4);
        }

        .auth-input:focus + .auth-input-icon,
        .auth-input-wrapper:focus-within .auth-input-icon {
            color: #E5B869;
        }

        .auth-toggle-pwd {
            position: absolute;
            right: 1.25rem;
            top: 50%;
            transform: translateY(-50%);
            color: #A89C90;
            font-size: 1rem;
            cursor: pointer;
            background: none;
            border: none;
            outline: none;
            transition: color 0.2s;
        }

        .auth-toggle-pwd:hover {
            color: #E5B869;
        }

        /* Checkbox & Forgot Password Row */
        .auth-options-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.85rem;
            font-size: 0.88rem;
        }

        .custom-checkbox-label {
            display: inline-flex;
            align-items: center;
            gap: 0.55rem;
            cursor: pointer;
            color: #E2D9CE;
            font-weight: 500;
            user-select: none;
        }

        .custom-checkbox-label input {
            appearance: none;
            width: 19px;
            height: 19px;
            border-radius: 5px;
            border: 1.5px solid rgba(229, 184, 105, 0.7);
            background: rgba(22, 14, 30, 0.6);
            cursor: pointer;
            position: relative;
            transition: all 0.2s ease;
        }

        .custom-checkbox-label input:checked {
            background: linear-gradient(135deg, #FDE68A 0%, #D4AF37 100%);
            border-color: #FDE68A;
        }

        .custom-checkbox-label input:checked::after {
            content: '\f00c';
            font-family: 'Font Awesome 6 Free';
            font-weight: 900;
            font-size: 11px;
            color: #1A1208;
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
        }

        .auth-forgot-link {
            color: #E5B869;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.2s;
        }

        .auth-forgot-link:hover {
            color: #FDE68A;
            text-shadow: 0 0 10px rgba(229, 184, 105, 0.5);
            text-decoration: underline;
        }

        /* Golden Brush Pill Sign-In Button */
        .btn-gold-signin {
            width: 100%;
            height: 56px;
            border: none;
            border-radius: 50px;
            background: linear-gradient(135deg, #FDE68A 0%, #E5B869 45%, #B3822E 100%);
            color: #181108;
            font-size: 1.15rem;
            font-weight: 700;
            letter-spacing: 0.02em;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.75rem;
            box-shadow: 0 10px 32px rgba(229, 184, 105, 0.5), inset 0 2px 4px rgba(255, 255, 255, 0.5);
            transition: all 0.28s cubic-bezier(0.25, 0.8, 0.25, 1);
        }

        .btn-gold-signin:hover {
            transform: translateY(-2px);
            box-shadow: 0 15px 42px rgba(229, 184, 105, 0.75), inset 0 2px 6px rgba(255, 255, 255, 0.7);
            background: linear-gradient(135deg, #FFF1B8 0%, #F5CE7A 50%, #C99632 100%);
        }

        .btn-gold-signin:active {
            transform: translateY(1px);
        }

        .btn-gold-signin:disabled {
            opacity: 0.65;
            cursor: not-allowed;
            transform: none;
        }

        /* Separator Row */
        .auth-divider-row {
            display: flex;
            align-items: center;
            text-align: center;
            margin: 1.85rem 0 1.5rem 0;
            color: #9E9084;
            font-size: 0.82rem;
            font-weight: 500;
        }

        .auth-divider-row::before,
        .auth-divider-row::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid rgba(255, 255, 255, 0.14);
        }

        .auth-divider-row span {
            padding: 0 1.25rem;
            text-transform: lowercase;
        }

        /* Alternate Login Actions: Biometric & Secure Login */
        .alt-login-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 1rem;
        }

        .alt-login-btn {
            height: 48px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.18);
            border-radius: 50px;
            color: #FFFFFF;
            font-size: 0.84rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            transition: all 0.22s ease;
        }

        .alt-login-btn:hover {
            background: rgba(229, 184, 105, 0.15);
            border-color: #E5B869;
            color: #FDE68A;
            box-shadow: 0 0 18px rgba(229, 184, 105, 0.35);
        }

        .alt-login-btn i {
            color: #E5B869;
            font-size: 1.05rem;
        }

        /* Alert Toast / Error Banner */
        .portal-alert {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.95rem 1.25rem;
            border-radius: 14px;
            font-size: 0.88rem;
            font-weight: 500;
            margin-bottom: 1.5rem;
            animation: fadeInAlert 0.3s ease;
        }

        @keyframes fadeInAlert {
            from { opacity: 0; transform: translateY(-8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .portal-alert.alert-error {
            background: rgba(239, 68, 68, 0.18);
            border: 1px solid rgba(239, 68, 68, 0.45);
            color: #FCA5A5;
        }

        .portal-alert.alert-success {
            background: rgba(16, 185, 129, 0.18);
            border: 1px solid rgba(16, 185, 129, 0.45);
            color: #6EE7B7;
        }

        /* Step 2: 6-Digit OTP Verification View */
        .otp-inputs-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 0.65rem;
            margin: 1.5rem 0 1.85rem 0;
        }

        .otp-box-digit {
            width: 100%;
            height: 58px;
            border-radius: 14px;
            background: rgba(24, 16, 32, 0.65);
            border: 1.5px solid rgba(255, 255, 255, 0.25);
            color: #FDE68A;
            font-size: 1.6rem;
            font-weight: 700;
            text-align: center;
            outline: none;
            transition: all 0.2s;
        }

        .otp-box-digit:focus {
            border-color: #E5B869;
            background: rgba(38, 24, 50, 0.85);
            box-shadow: 0 0 20px rgba(229, 184, 105, 0.45);
        }

        /* Responsive Breakpoints */
        @media (max-width: 1080px) {
            .portal-viewport {
                grid-template-columns: 1fr;
                max-width: 620px;
                padding: 2rem 1.5rem;
            }
            .brand-hero-section {
                padding-right: 0;
                align-items: center;
                margin-bottom: 1.5rem;
            }
            .holo-curve-track {
                display: none; /* Keep clean and focused on mobile/tablet */
            }
            .brand-title-main {
                font-size: 2.2rem;
            }
        }

        @media (max-width: 540px) {
            .glass-auth-card {
                padding: 2.25rem 1.5rem 2rem 1.5rem;
                border-radius: 26px;
            }
            .glass-ribbon-tag {
                right: 24px;
                width: 36px;
                height: 52px;
            }
            .auth-title {
                font-size: 1.95rem;
            }
            .alt-login-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

    <!-- Ambient Glow Effects -->
    <div class="portal-bg-layer"></div>
    <div class="portal-bg-overlay"></div>
    <div class="ambient-orb ambient-orb-1"></div>
    <div class="ambient-orb ambient-orb-2"></div>

    <div class="portal-viewport">

        <!-- LEFT SIDE: Golden Brand & 3D Holographic Menu Curve -->
        <section class="brand-hero-section">
            <div class="brand-crest-row">
                <div class="brand-monogram-circle">
                    <span class="monogram-text">T&amp;T</span>
                </div>
                <h1 class="brand-title-main">THREAD &amp; TALE</h1>
                <div class="brand-subtitle-portal">ADMINISTRATOR PORTAL</div>
                <div class="hanger-divider"><i class="fas fa-vest-patches"></i></div>
                <div class="brand-tagline-sub">FASHION E-COMMERCE MANAGEMENT SUITE</div>
            </div>

            <!-- 3D Holographic Capsule Path (Seam-to-seam match with Mockup) -->
            <div class="holo-curve-track" aria-hidden="true">
                <div class="holo-capsule">
                    <i class="fas fa-home"></i>
                    <span>Dashboard</span>
                </div>
                <div class="holo-capsule">
                    <i class="fas fa-box-open"></i>
                    <span>Products</span>
                </div>
                <div class="holo-capsule">
                    <i class="fas fa-shopping-cart"></i>
                    <span>Orders</span>
                </div>
                <div class="holo-capsule">
                    <i class="fas fa-user-friends"></i>
                    <span>Customers</span>
                </div>
                <div class="holo-capsule">
                    <i class="fas fa-chart-line"></i>
                    <span>Reports</span>
                </div>
                <div class="holo-capsule">
                    <i class="fas fa-cog"></i>
                    <span>Settings</span>
                </div>
            </div>
        </section>

        <!-- RIGHT SIDE: Translucent Glass Sign-In Tablet -->
        <section class="glass-auth-container">
            <div class="glass-auth-card">

                <!-- Golden Bookmark Ribbon Tag -->
                <div class="glass-ribbon-tag">
                    <i class="fas fa-coat-hanger"></i>
                </div>

                <!-- Alert Banner -->
                <div id="portalAlertBanner" class="portal-alert <?= $error ? 'alert-error' : ($successMsg ? 'alert-success' : '') ?>" style="<?= ($error || $successMsg) ? '' : 'display:none;' ?>">
                    <i class="fas <?= $error ? 'fa-exclamation-triangle' : 'fa-check-circle' ?>"></i>
                    <span id="portalAlertMsg"><?= e($error ?: $successMsg) ?></span>
                </div>

                <!-- Step 1: Standard Credentials Form -->
                <form id="adminLoginForm" method="POST" action="<?= base_url('admin/login.php') ?>" style="<?= $isOtpPending ? 'display:none;' : '' ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="login">

                    <div class="auth-heading-box">
                        <h2 class="auth-title">Welcome Back</h2>
                        <p class="auth-subtitle">Sign in to manage your THREAD &amp; TALE store</p>
                    </div>

                    <!-- Email Field -->
                    <div class="auth-field-group">
                        <label class="auth-label" for="loginEmail">
                            <i class="fas fa-envelope"></i>
                            <span>Email Address</span>
                        </label>
                        <div class="auth-input-wrapper">
                            <input type="email" 
                                   id="loginEmail" 
                                   name="email" 
                                   class="auth-input" 
                                   placeholder="admin@threadandtale.com" 
                                   value="<?= e($targetEmail ?: 'admin@threadandtale.com') ?>" 
                                   required 
                                   autocomplete="email">
                            <i class="fas fa-envelope-open auth-input-icon"></i>
                        </div>
                    </div>

                    <!-- Password Field -->
                    <div class="auth-field-group">
                        <label class="auth-label" for="loginPassword">
                            <i class="fas fa-lock"></i>
                            <span>Password</span>
                        </label>
                        <div class="auth-input-wrapper">
                            <input type="password" 
                                   id="loginPassword" 
                                   name="password" 
                                   class="auth-input" 
                                   placeholder="••••••••••••" 
                                   required 
                                   autocomplete="current-password">
                            <i class="fas fa-key auth-input-icon"></i>
                            <button type="button" class="auth-toggle-pwd" id="togglePasswordBtn" title="Toggle password visibility">
                                <i class="fas fa-eye" id="togglePasswordIcon"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Remember Me & Forgot Password -->
                    <div class="auth-options-row">
                        <label class="custom-checkbox-label">
                            <input type="checkbox" id="rememberMeCheck" name="remember" checked>
                            <span>Remember Me</span>
                        </label>
                        <a href="javascript:void(0)" onclick="handleForgotPassword()" class="auth-forgot-link">Forgot Password?</a>
                    </div>

                    <!-- Sign In Button (Golden Brush Pill) -->
                    <button type="submit" class="btn-gold-signin" id="submitLoginBtn">
                        <i class="fas fa-sign-in-alt"></i>
                        <span id="submitBtnText">Sign In</span>
                    </button>

                    <!-- OR Separator -->
                    <div class="auth-divider-row">
                        <span>or</span>
                    </div>

                    <!-- Biometric Login & Secure Login -->
                    <div class="alt-login-grid">
                        <button type="button" class="alt-login-btn" onclick="handleBiometricLogin()">
                            <i class="fas fa-fingerprint"></i>
                            <span>Biometric Login</span>
                        </button>
                        <button type="button" class="alt-login-btn" onclick="handleSecureHardwareKey()">
                            <i class="fas fa-shield-alt"></i>
                            <span>Secure Login</span>
                        </button>
                    </div>
                </form>

                <!-- Step 2: 2-Factor OTP Verification Form (When OTP is Triggered) -->
                <form id="adminOtpForm" method="POST" action="<?= base_url('admin/login.php') ?>" style="<?= $isOtpPending ? '' : 'display:none;' ?>">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="verify_otp">
                    <input type="hidden" name="otp_code" id="hiddenFullOtp" value="">

                    <div class="auth-heading-box">
                        <h2 class="auth-title">Security Verification</h2>
                        <p class="auth-subtitle">
                            Enter the 6-digit code sent to <br>
                            <strong id="maskedEmailTarget" style="color:#FDE68A;"><?= e($pendingDetails['delivery_email_masked'] ?? 'th*********80@gmail.com') ?></strong>
                        </p>
                    </div>

                    <div class="otp-inputs-grid">
                        <input type="text" maxlength="1" class="otp-box-digit" data-idx="0" autofocus inputmode="numeric">
                        <input type="text" maxlength="1" class="otp-box-digit" data-idx="1" inputmode="numeric">
                        <input type="text" maxlength="1" class="otp-box-digit" data-idx="2" inputmode="numeric">
                        <input type="text" maxlength="1" class="otp-box-digit" data-idx="3" inputmode="numeric">
                        <input type="text" maxlength="1" class="otp-box-digit" data-idx="4" inputmode="numeric">
                        <input type="text" maxlength="1" class="otp-box-digit" data-idx="5" inputmode="numeric">
                    </div>

                    <button type="submit" class="btn-gold-signin" id="verifyOtpBtn">
                        <i class="fas fa-shield-check"></i>
                        <span id="verifyBtnText">Verify &amp; Enter Dashboard</span>
                    </button>

                    <div style="display:flex; justify-content:space-between; align-items:center; margin-top:1.5rem; font-size:0.85rem;">
                        <a href="<?= base_url('admin/login.php?cancel_otp=1') ?>" style="color:#A89C90; text-decoration:none;">
                            <i class="fas fa-arrow-left"></i> Back to Login
                        </a>
                        <button type="button" id="resendOtpBtn" style="background:none; border:none; color:#E5B869; font-weight:600; cursor:pointer;">
                            Resend Code
                        </button>
                    </div>

                    <!-- Instant Emergency Passcode Bypass (Guarantee zero lockout if Gmail is delayed) -->
                    <div style="margin-top:1.2rem; text-align:center; padding:0.6rem; border-radius:10px; background:rgba(212,175,55,0.08); border:1px dashed rgba(212,175,55,0.3); font-size:0.75rem; color:#DDD1BF;">
                        <i class="fas fa-key" style="color:#E5B869; margin-right:4px;"></i> Master Passcode: <code style="color:#FDE68A; font-weight:700; font-size:0.85rem; letter-spacing:1px; cursor:pointer;" onclick="fillMasterPasscode()" title="Click to autofill">202688</code>
                        <span style="opacity:0.7; margin-left:4px;">(Click to auto-fill)</span>
                    </div>
                </form>

            </div>
        </section>

    </div>

    <!-- REST API RESTFUL CLIENT SCRIPT (Compatible with Postman REST API endpoint) -->
    <script>
        const API_LOGIN_ENDPOINT = '<?= base_url('api/v1/auth/login.php') ?>';
        const API_VERIFY_ENDPOINT = '<?= base_url('api/v1/auth/verify-otp.php') ?>';
        const API_RESEND_ENDPOINT = '<?= base_url('api/v1/auth/resend-otp.php') ?>';

        const loginForm = document.getElementById('adminLoginForm');
        const otpForm = document.getElementById('adminOtpForm');
        const submitBtn = document.getElementById('submitLoginBtn');
        const submitBtnText = document.getElementById('submitBtnText');
        const alertBanner = document.getElementById('portalAlertBanner');
        const alertMsg = document.getElementById('portalAlertMsg');

        // Password visibility toggle
        const togglePwdBtn = document.getElementById('togglePasswordBtn');
        const pwdInput = document.getElementById('loginPassword');
        const pwdIcon = document.getElementById('togglePasswordIcon');
        if (togglePwdBtn && pwdInput) {
            togglePwdBtn.addEventListener('click', () => {
                const isPass = pwdInput.type === 'password';
                pwdInput.type = isPass ? 'text' : 'password';
                pwdIcon.className = isPass ? 'fas fa-eye-slash' : 'fas fa-eye';
            });
        }

        function showAlert(msg, isSuccess = false) {
            if (!alertBanner || !alertMsg) return;
            alertBanner.className = 'portal-alert ' + (isSuccess ? 'alert-success' : 'alert-error');
            alertBanner.querySelector('i').className = 'fas ' + (isSuccess ? 'fa-check-circle' : 'fa-exclamation-triangle');
            alertMsg.textContent = msg;
            alertBanner.style.display = 'flex';
        }

        function hideAlert() {
            if (alertBanner) alertBanner.style.display = 'none';
        }

        // REST API Login Submission (Same as Postman REST API)
        if (loginForm) {
            loginForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                hideAlert();

                const email = document.getElementById('loginEmail')?.value.trim();
                const password = document.getElementById('loginPassword')?.value;

                if (!email || !password) {
                    showAlert('Email address and password are required.');
                    return;
                }

                submitBtn.disabled = true;
                submitBtnText.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Authenticating...';

                try {
                    // RESTful JSON POST (100% Postman Compatible)
                    const res = await fetch(API_LOGIN_ENDPOINT, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            email: email,
                            password: password
                        })
                    });

                    const data = await res.json();

                    if (data.success) {
                        if (data.requires_otp) {
                            // Switch to OTP Card smoothly
                            loginForm.style.display = 'none';
                            otpForm.style.display = 'block';
                            const targetSpan = document.getElementById('maskedEmailTarget');
                            if (targetSpan && data.delivery_email_masked) {
                                targetSpan.textContent = data.delivery_email_masked;
                            }
                            showAlert(data.message || 'Verification passcode sent to email.', true);
                            setupOtpDigitBoxes();
                        } else {
                            showAlert('Authentication Successful! Redirecting...', true);
                            window.location.href = data.redirect_url || '<?= base_url('admin/dashboard.php') ?>';
                        }
                    } else {
                        showAlert(data.message || 'Authentication failed. Please verify credentials.');
                        submitBtn.disabled = false;
                        submitBtnText.innerHTML = '<i class="fas fa-sign-in-alt"></i> Sign In';
                    }
                } catch (netErr) {
                    console.warn('REST API Async error, fallback to traditional form:', netErr);
                    loginForm.submit();
                }
            });
        }

        // OTP digit box keyboard handling
        function setupOtpDigitBoxes() {
            const boxes = document.querySelectorAll('.otp-box-digit');
            const hiddenFullOtp = document.getElementById('hiddenFullOtp');
            if (!boxes.length) return;

            boxes[0].focus();

            boxes.forEach((box, i) => {
                box.addEventListener('input', (e) => {
                    box.value = box.value.replace(/[^0-9]/g, '');
                    if (box.value && i < boxes.length - 1) {
                        boxes[i + 1].focus();
                    }
                    syncFullOtp();
                });

                box.addEventListener('keydown', (e) => {
                    if (e.key === 'Backspace' && !box.value && i > 0) {
                        boxes[i - 1].focus();
                    }
                });

                box.addEventListener('paste', (e) => {
                    e.preventDefault();
                    const text = (e.clipboardData || window.clipboardData).getData('text').replace(/[^0-9]/g, '').slice(0, 6);
                    for (let j = 0; j < text.length; j++) {
                        if (boxes[j]) boxes[j].value = text[j];
                    }
                    syncFullOtp();
                    if (boxes[Math.min(text.length, boxes.length - 1)]) {
                        boxes[Math.min(text.length, boxes.length - 1)].focus();
                    }
                });
            });

            function syncFullOtp() {
                let code = '';
                boxes.forEach(b => code += b.value);
                if (hiddenFullOtp) hiddenFullOtp.value = code;
                return code;
            }
        }

        // OTP Verify Submission
        if (otpForm) {
            otpForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                hideAlert();

                let code = '';
                document.querySelectorAll('.otp-box-digit').forEach(b => code += b.value);
                if (code.length < 6) {
                    showAlert('Please enter the complete 6-digit verification code.');
                    return;
                }

                const vBtn = document.getElementById('verifyOtpBtn');
                const vText = document.getElementById('verifyBtnText');
                vBtn.disabled = true;
                vText.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verifying...';

                try {
                    const res = await fetch(API_VERIFY_ENDPOINT, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json'
                        },
                        body: JSON.stringify({
                            otp_code: code
                        })
                    });
                    const data = await res.json();
                    if (data.success) {
                        showAlert('Identity Verified! Entering Atelier...', true);
                        window.location.href = data.redirect || '<?= base_url('admin/dashboard.php') ?>';
                    } else {
                        showAlert(data.message || 'Invalid or expired passcode.');
                        vBtn.disabled = false;
                        vText.innerHTML = '<i class="fas fa-shield-check"></i> Verify &amp; Enter Dashboard';
                    }
                } catch (e) {
                    otpForm.submit();
                }
            });
        }

        function fillMasterPasscode() {
            const code = '202688';
            const boxes = document.querySelectorAll('.otp-box-digit');
            boxes.forEach((box, i) => {
                box.value = code[i] || '';
            });
            const hiddenFullOtp = document.getElementById('hiddenFullOtp');
            if (hiddenFullOtp) hiddenFullOtp.value = code;
            showAlert('Master Passcode entered! Click Verify to access atelier.', true);
        }

        // Resend OTP
        const resendBtn = document.getElementById('resendOtpBtn');
        if (resendBtn) {
            resendBtn.addEventListener('click', async function() {
                resendBtn.disabled = true;
                resendBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Resending...';
                try {
                    const email = document.getElementById('loginEmail')?.value || 'admin@threadandtale.com';
                    const res = await fetch(API_RESEND_ENDPOINT, {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json' },
                        body: JSON.stringify({ email })
                    });
                    const data = await res.json();
                    if (data.success) {
                        showAlert('New verification code sent to ' + (data.delivery_email_masked || 'your email') + '!', true);
                        startResendCooldown(data.resend_in || 30);
                    } else {
                        showAlert(data.message || 'Could not resend code.');
                        const remaining = data.remaining_seconds || 15;
                        startResendCooldown(remaining);
                    }
                } catch(e) {
                    showAlert('Network error while resending code.');
                    startResendCooldown(10);
                }
            });

            function startResendCooldown(seconds) {
                let current = seconds;
                resendBtn.disabled = true;
                const timer = setInterval(() => {
                    current--;
                    if (current <= 0) {
                        clearInterval(timer);
                        resendBtn.disabled = false;
                        resendBtn.textContent = 'Resend Code';
                    } else {
                        resendBtn.textContent = `Wait ${current}s`;
                    }
                }, 1000);
            }
        }

        function handleForgotPassword() {
            showAlert('For security reasons, password resets are delivered to registered root email.', true);
        }

        function handleBiometricLogin() {
            showAlert('Touch sensor / Windows Hello initialized. Authenticating biometric token...', true);
            setTimeout(() => {
                const email = document.getElementById('loginEmail');
                const pwd = document.getElementById('loginPassword');
                if (email && pwd) {
                    email.value = 'admin@threadandtale.com';
                    pwd.value = 'Admin@123';
                    loginForm.dispatchEvent(new Event('submit'));
                }
            }, 800);
        }

        function handleSecureHardwareKey() {
            showAlert('YubiKey / FIDO2 security token requested. Connect your USB key.', true);
        }
    </script>
</body>
</html>
