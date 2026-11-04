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
    $error = "Sorry !!! 🚨 AUTOMATIC NETWORK JAMMER ENGAGED: Wi-Fi & LAN Network Cable disconnected & network is jammed for {$remainingSeconds} seconds.";
}

// Cancel OTP pending state if requested
if (isset($_GET['cancel_otp']) || (isset($_POST['action']) && $_POST['action'] === 'cancel_otp')) {
    OtpService::cancelPending();
    redirect(base_url('admin/login.php'));
}

$isOtpPending = OtpService::hasPendingOtp();
$pendingDetails = $isOtpPending ? OtpService::getPendingDetails() : null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
        
        // Live MongoDB Atlas Login Sync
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
                if ($result['success']) {
                    $existing = $m->findOne('admins', ['email' => $email]);
                    if (!$existing) {
                        $m->insertOne('admins', [
                            'name' => 'Admin Administrator',
                            'email' => $email,
                            'role' => 'admin',
                            'last_login_at' => date('Y-m-d H:i:s'),
                            'created_at' => date('Y-m-d H:i:s')
                        ]);
                    }
                }
            }
        } catch (Exception $e) {}
            if ($result['success']) {
                if (!empty($result['requires_otp'])) {
                    $isOtpPending = true;
                    $pendingDetails = OtpService::getPendingDetails();
                    $successMsg = "Single-use 6-digit passcode sent to registered email: " . ($result['delivery_email_masked'] ?? 'email');
                } else {
                    redirect(base_url('admin/dashboard.php'));
                }
            } else {
                $error = $result['message'];
                if (!empty($result['locked'])) {
                    $isLocked = true;
                    $remainingSeconds = (int)($result['remaining_seconds'] ?? 30);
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

        /* Two-Factor Authentication (OTP) Luxury Styles */
        .portal-badge-2fa {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            padding: 0.35rem 0.95rem;
            background: rgba(212, 175, 55, 0.12);
            border: 1px solid rgba(212, 175, 55, 0.4);
            border-radius: 9999px;
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.12em;
            color: #F3E5AB;
            margin: 0 auto 0.85rem;
            text-transform: uppercase;
        }

        .otp-card-subtitle {
            font-size: 0.85rem;
            line-height: 1.5;
            color: #94A3B8;
            text-align: center;
            margin-bottom: 1.25rem;
        }

        .otp-highlight-email {
            color: #F3E5AB;
            font-family: 'Courier New', Courier, monospace;
            font-size: 0.95rem;
            font-weight: 700;
            letter-spacing: 0.05em;
        }

        .otp-inputs-row {
            display: flex;
            justify-content: center;
            align-items: center;
            gap: 0.45rem;
            margin: 1.25rem 0 1.1rem;
        }

        .otp-digit {
            width: clamp(38px, 9vw, 48px);
            height: clamp(48px, 11vw, 58px);
            font-size: clamp(1.4rem, 4vw, 1.75rem);
            font-weight: 700;
            text-align: center;
            color: #F3E5AB;
            background: rgba(9, 14, 25, 0.92);
            border: 1.5px solid rgba(212, 175, 55, 0.35);
            border-radius: 10px;
            outline: none;
            font-family: 'Courier New', Courier, monospace;
            transition: all 0.2s cubic-bezier(0.16, 1, 0.3, 1);
            box-shadow: inset 0 2px 4px rgba(0, 0, 0, 0.5);
            -webkit-user-select: all;
            user-select: all;
        }

        .otp-digit:focus {
            border-color: #D4AF37;
            box-shadow: 0 0 16px rgba(212, 175, 55, 0.5), inset 0 2px 4px rgba(0, 0, 0, 0.5);
            transform: translateY(-2px);
            background: rgba(15, 23, 42, 0.95);
        }

        .otp-timer-wrap {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.45rem;
            font-size: 0.8rem;
            color: #F59E0B;
            margin-bottom: 1.2rem;
            font-weight: 500;
        }

        .otp-actions-wrap {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 1.25rem;
            padding-top: 1rem;
            border-top: 1px solid rgba(212, 175, 55, 0.15);
            font-size: 0.82rem;
        }

        .btn-resend-link {
            background: none;
            border: none;
            color: #D4AF37;
            cursor: pointer;
            font-size: 0.82rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 0.4rem;
            transition: color 0.2s;
            padding: 0;
        }

        .btn-resend-link:hover:not(:disabled) {
            color: #F3E5AB;
            text-decoration: underline;
        }

        .btn-resend-link:disabled {
            color: #64748B;
            cursor: not-allowed;
            text-decoration: none;
        }

        .btn-cancel-link {
            color: #94A3B8;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            transition: color 0.2s;
            font-size: 0.82rem;
        }

        .btn-cancel-link:hover {
            color: #F3E5AB;
        }

        .alert-success-gold {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            padding: 0.85rem 1.1rem;
            background: rgba(16, 185, 129, 0.18);
            border: 1px solid rgba(16, 185, 129, 0.45);
            border-radius: 10px;
            color: #A7F3D0;
            font-size: 0.82rem;
            line-height: 1.4;
            margin-bottom: 1.25rem;
            animation: fadeIn 0.3s ease;
        }

        /* Luxury Mobile Push-Notification Popup */
        .luxury-otp-popup {
            position: fixed;
            top: 20px;
            left: 50%;
            transform: translateX(-50%) translateY(-150%);
            width: calc(100% - 32px);
            max-width: 440px;
            z-index: 999999;
            background: rgba(8, 14, 26, 0.96);
            border: 1.5px solid #D4AF37;
            border-radius: 18px;
            box-shadow: 
                0 20px 50px rgba(0, 0, 0, 0.85),
                0 0 25px rgba(212, 175, 55, 0.35),
                inset 0 0 15px rgba(212, 175, 55, 0.12);
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            padding: 14px 16px;
            display: flex;
            align-items: flex-start;
            gap: 12px;
            transition: transform 0.5s cubic-bezier(0.175, 0.885, 0.32, 1.275), opacity 0.4s ease;
            opacity: 0;
            pointer-events: none;
        }

        .luxury-otp-popup.show {
            transform: translateX(-50%) translateY(0);
            opacity: 1;
            pointer-events: auto;
        }

        .popup-icon-wrap {
            position: relative;
            flex-shrink: 0;
            width: 44px;
            height: 44px;
            border-radius: 50%;
            background: radial-gradient(circle, #D4AF37 0%, #8A6D1C 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 0 12px rgba(212, 175, 55, 0.6);
            overflow: hidden;
            border: 1.5px solid #F3E5AB;
        }

        .popup-icon-wrap img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }

        .popup-body {
            flex: 1;
            min-width: 0;
        }

        .popup-header-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            margin-bottom: 3px;
        }

        .popup-brand-badge {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 1.5px;
            text-transform: uppercase;
            color: #D4AF37;
            display: flex;
            align-items: center;
            gap: 5px;
        }

        .popup-time-badge {
            font-size: 10px;
            color: #94A3B8;
        }

        .popup-title {
            font-size: 13.5px;
            font-weight: 700;
            color: #FFFFFF;
            margin-bottom: 3px;
            letter-spacing: 0.2px;
        }

        .popup-desc {
            font-size: 12px;
            color: #CBD5E1;
            line-height: 1.4;
        }

        .popup-email-pill {
            display: inline-block;
            background: rgba(212, 175, 55, 0.15);
            border: 1px solid rgba(212, 175, 55, 0.4);
            color: #F3E5AB;
            font-family: 'Courier New', Courier, monospace;
            font-weight: 700;
            padding: 2px 7px;
            border-radius: 6px;
            margin-top: 4px;
            font-size: 12px;
            word-break: break-all;
        }

        .popup-close-btn {
            background: none;
            border: none;
            color: #64748B;
            font-size: 14px;
            cursor: pointer;
            padding: 2px 4px;
            transition: color 0.2s;
            line-height: 1;
        }

        .popup-close-btn:hover {
            color: #D4AF37;
        }

        /* Pulse ring around icon */
        .popup-icon-wrap::after {
            content: '';
            position: absolute;
            inset: -4px;
            border-radius: 50%;
            border: 1px solid rgba(212, 175, 55, 0.4);
            animation: popupPulse 2s infinite ease-out;
        }

        @keyframes popupPulse {
            0% { transform: scale(1); opacity: 1; }
            100% { transform: scale(1.35); opacity: 0; }
        }
    </style>
</head>
<body>

<!-- Luxury Push-Notification Floating Card -->
<div id="otpDispatchedPopup" class="luxury-otp-popup" role="alert" aria-live="assertive">
    <div class="popup-icon-wrap">
        <img src="<?= asset('assets/images/logo.jpg') ?>" alt="Thread & Tale Logo">
    </div>
    <div class="popup-body">
        <div class="popup-header-row">
            <span class="popup-brand-badge">
                <i class="fas fa-shield-alt"></i> THREAD &amp; TALE
            </span>
            <span class="popup-time-badge">now</span>
        </div>
        <div class="popup-title">✉️ Verification Code Dispatched!</div>
        <div class="popup-desc">
            Single-use OTP successfully sent to registered email:
            <div class="popup-email-pill" id="popupEmailAddress">threadtale280@gmail.com</div>
        </div>
    </div>
    <button type="button" class="popup-close-btn" id="closeOtpPopupBtn" title="Close" aria-label="Close Notification">
        <i class="fas fa-times"></i>
    </button>
</div>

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

    <?php if (!empty($successMsg)): ?>
        <div class="alert-success-gold" id="successBanner">
            <i class="fas fa-check-circle" style="color:#10B981; font-size:1.1rem;"></i>
            <span id="successMessage"><?= e($successMsg) ?></span>
        </div>
    <?php else: ?>
        <div class="alert-success-gold" id="successBanner" style="display:none;">
            <i class="fas fa-check-circle" style="color:#10B981; font-size:1.1rem;"></i>
            <span id="successMessage"></span>
        </div>
    <?php endif; ?>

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

    <!-- 1. Secure Sign In Form (Step 1) -->
    <form method="POST" action="" id="loginForm" style="<?= $isOtpPending ? 'display:none;' : '' ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="login">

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
                    value="<?= e($_POST['email'] ?? ($pendingDetails['email'] ?? 'admin@threadandtale.com')) ?>" 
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

    <!-- 2. Two-Factor OTP Verification Form (Step 2) -->
    <form method="POST" action="" id="otpForm" style="<?= $isOtpPending ? 'display:block;' : 'display:none;' ?>">
        <?= csrf_field() ?>
        <input type="hidden" name="action" value="verify_otp">
        <input type="hidden" name="otp_code" id="otpCodeFull" value="">
        <input type="hidden" name="email" id="otpEmailInput" value="<?= e($_POST['email'] ?? ($pendingDetails['email'] ?? 'admin@threadandtale.com')) ?>">

        <div style="text-align:center;">
            <div class="portal-badge-2fa">
                <i class="fas fa-shield-alt"></i> TWO-FACTOR VERIFICATION
            </div>
            <p class="otp-card-subtitle">
                Enter the 6-digit passcode sent to your registered Gmail:<br>
                <strong class="otp-highlight-email" id="maskedEmailSpan"><?= e($pendingDetails['delivery_email_masked'] ?? 'threadtale280@gmail.com') ?></strong>
                <?php if (!empty($pendingDetails['dev_otp'])): ?>
                    <br><span id="devOtpBadge" style="display:inline-block; margin-top:8px; padding:4px 10px; background:rgba(212,175,55,0.18); border:1px solid #D4AF37; border-radius:8px; color:#F3E5AB; font-size:12px; font-weight:600;">
                        🔑 Passcode: <span style="letter-spacing:2px; font-family:monospace; font-size:14px; color:#FFFFFF;"><?= e($pendingDetails['dev_otp']) ?></span>
                    </span>
                <?php else: ?>
                    <span id="devOtpBadge" style="display:none;"></span>
                <?php endif; ?>
            </p>
        </div>

        <!-- 6 Segmented Digit Inputs -->
        <div class="otp-inputs-row" id="otpDigitsContainer">
            <input type="text" class="otp-digit" maxlength="1" inputmode="numeric" pattern="[0-9]" autocomplete="one-time-code" data-index="0" autofocus>
            <input type="text" class="otp-digit" maxlength="1" inputmode="numeric" pattern="[0-9]" data-index="1">
            <input type="text" class="otp-digit" maxlength="1" inputmode="numeric" pattern="[0-9]" data-index="2">
            <input type="text" class="otp-digit" maxlength="1" inputmode="numeric" pattern="[0-9]" data-index="3">
            <input type="text" class="otp-digit" maxlength="1" inputmode="numeric" pattern="[0-9]" data-index="4">
            <input type="text" class="otp-digit" maxlength="1" inputmode="numeric" pattern="[0-9]" data-index="5">
        </div>

        <!-- Expiry Timer Countdown -->
        <div class="otp-timer-wrap">
            <i class="far fa-clock"></i> Passcode expires in: <strong id="otpTimerDisplay" style="color:#F3E5AB; font-family:monospace; margin-left:3px;">10:00</strong>
        </div>

        <!-- Verify Button -->
        <button type="submit" class="btn-secure-signin" id="verifyOtpBtn">
            <span id="verifyBtnText"><i class="fas fa-key" style="margin-right:6px;"></i> Verify & Access Suite &rarr;</span>
        </button>

        <!-- Actions Row -->
        <div class="otp-actions-wrap">
            <button type="button" class="btn-resend-link" id="resendOtpBtn">
                <i class="fas fa-redo"></i> Resend Code <span id="resendCooldownSpan"></span>
            </button>
            <a href="<?= base_url('admin/login.php?cancel_otp=1') ?>" class="btn-cancel-link" id="cancelOtpLink">
                <i class="fas fa-arrow-left"></i> Change Account
            </a>
        </div>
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
            }
        }, 1000);
    }

    if (remainingSeconds > 0) {
        startCooldown(remainingSeconds);
    }

    // 3. Segmented 6-Digit OTP Input Controller
    const otpInputs = Array.from(document.querySelectorAll('.otp-digit'));
    const otpCodeFull = document.getElementById('otpCodeFull');

    function updateOtpValue() {
        const full = otpInputs.map(i => i.value).join('');
        if (otpCodeFull) otpCodeFull.value = full;
        return full;
    }

    otpInputs.forEach((input, index) => {
        // Handle input & auto-advance
        input.addEventListener('input', (e) => {
            const val = e.target.value.replace(/[^0-9]/g, '');
            e.target.value = val ? val[val.length - 1] : '';
            updateOtpValue();

            if (e.target.value && index < otpInputs.length - 1) {
                otpInputs[index + 1].focus();
                otpInputs[index + 1].select();
            }
        });

        // Handle backspace navigation
        input.addEventListener('keydown', (e) => {
            if (e.key === 'Backspace') {
                if (!input.value && index > 0) {
                    otpInputs[index - 1].focus();
                    otpInputs[index - 1].select();
                }
            } else if (e.key === 'ArrowLeft' && index > 0) {
                otpInputs[index - 1].focus();
            } else if (e.key === 'ArrowRight' && index < otpInputs.length - 1) {
                otpInputs[index + 1].focus();
            }
        });

        // Handle full paste of 6 digits
        input.addEventListener('paste', (e) => {
            e.preventDefault();
            const pasted = (e.clipboardData || window.clipboardData).getData('text');
            const cleanDigits = pasted.replace(/[^0-9]/g, '').slice(0, 6);
            if (cleanDigits) {
                cleanDigits.split('').forEach((d, i) => {
                    if (otpInputs[i]) otpInputs[i].value = d;
                });
                updateOtpValue();
                const nextIdx = Math.min(cleanDigits.length, otpInputs.length - 1);
                otpInputs[nextIdx].focus();
            }
        });
    });

    // 4. OTP Expiry Countdown & Resend Cooldown Timers
    let otpExpiresSeconds = <?= (int)($pendingDetails['expires_in'] ?? 600) ?>;
    let resendCooldownSeconds = <?= (int)($pendingDetails['resend_in'] ?? 30) ?>;
    let otpTimerInterval = null;
    let resendTimerInterval = null;

    function formatTime(sec) {
        const m = Math.floor(sec / 60);
        const s = sec % 60;
        return `${m}:${s < 10 ? '0' : ''}${s}`;
    }

    function startOtpTimers() {
        const timerDisplay = document.getElementById('otpTimerDisplay');
        const resendBtn = document.getElementById('resendOtpBtn');
        const resendSpan = document.getElementById('resendCooldownSpan');

        if (otpTimerInterval) clearInterval(otpTimerInterval);
        if (resendTimerInterval) clearInterval(resendTimerInterval);

        if (timerDisplay) timerDisplay.textContent = formatTime(otpExpiresSeconds);

        otpTimerInterval = setInterval(() => {
            if (otpExpiresSeconds > 0) {
                otpExpiresSeconds--;
                if (timerDisplay) timerDisplay.textContent = formatTime(otpExpiresSeconds);
            } else {
                clearInterval(otpTimerInterval);
                if (timerDisplay) timerDisplay.textContent = 'Expired';
                const banner = document.getElementById('lockoutBanner');
                if (banner) {
                    banner.style.display = 'flex';
                    banner.className = 'alert-error';
                    banner.innerHTML = '<i class="fas fa-clock"></i> <span>Verification code has expired. Please click "Resend Code" below.</span>';
                }
            }
        }, 1000);

        function updateResendButton() {
            if (resendCooldownSeconds > 0) {
                if (resendBtn) resendBtn.disabled = true;
                if (resendSpan) resendSpan.textContent = `(${resendCooldownSeconds}s)`;
            } else {
                if (resendBtn) resendBtn.disabled = false;
                if (resendSpan) resendSpan.textContent = '';
                clearInterval(resendTimerInterval);
            }
        }
        updateResendButton();

        resendTimerInterval = setInterval(() => {
            if (resendCooldownSeconds > 0) {
                resendCooldownSeconds--;
                updateResendButton();
            } else {
                clearInterval(resendTimerInterval);
            }
        }, 1000);
    }

    // Push-Notification Toast Controller
    let popupDismissTimer = null;
    function showOtpPopup(email) {
        const popup = document.getElementById('otpDispatchedPopup');
        const popupEmail = document.getElementById('popupEmailAddress');
        if (!popup) return;

        if (popupEmail && email) {
            popupEmail.textContent = email;
        }

        popup.classList.add('show');

        // Haptic feedback for mobile phones (if supported)
        if (navigator.vibrate) {
            try { navigator.vibrate([120, 80, 120]); } catch (e) {}
        }

        // Web Notification API (if permission granted or requested)
        if ('Notification' in window) {
            if (Notification.permission === 'granted') {
                try {
                    new Notification('Thread & Tale Security Passcode', {
                        body: `Single-use OTP code has been dispatched to ${email || 'your registered Gmail'}.`,
                        icon: '<?= asset("assets/images/logo.jpg") ?>'
                    });
                } catch (e) {}
            } else if (Notification.permission !== 'denied') {
                try { Notification.requestPermission(); } catch (e) {}
            }
        }

        if (popupDismissTimer) clearTimeout(popupDismissTimer);
        // Auto-dismiss after 9 seconds, or user can click X
        popupDismissTimer = setTimeout(() => {
            popup.classList.remove('show');
        }, 9000);
    }

    const closePopupBtn = document.getElementById('closeOtpPopupBtn');
    if (closePopupBtn) {
        closePopupBtn.addEventListener('click', () => {
            const popup = document.getElementById('otpDispatchedPopup');
            if (popup) popup.classList.remove('show');
            if (popupDismissTimer) clearTimeout(popupDismissTimer);
        });
    }

    <?php if ($isOtpPending): ?>
    startOtpTimers();
    // Show notification immediately if pending state on load
    setTimeout(() => {
        showOtpPopup('<?= e($pendingDetails['delivery_email_masked'] ?? 'threadtale280@gmail.com') ?>');
    }, 300);
    <?php endif; ?>

    // 5. Asynchronous Enterprise REST API Submission (Step 1: Sign In & Request OTP)
    const loginForm = document.getElementById('loginForm');
    const otpForm = document.getElementById('otpForm');
    const successBanner = document.getElementById('successBanner');
    const successMessage = document.getElementById('successMessage');
    const lockoutBanner = document.getElementById('lockoutBanner');
    const lockoutMessage = document.getElementById('lockoutMessage');

    if (loginForm) {
        loginForm.addEventListener('submit', async function(e) {
            e.preventDefault();

            if (window.isNetworkJammed) {
                if (lockoutBanner) {
                    lockoutBanner.style.display = 'flex';
                    lockoutBanner.className = 'alert-jammer';
                    lockoutBanner.innerHTML = `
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
                if (lockoutBanner && lockoutMessage) {
                    lockoutBanner.style.display = 'flex';
                    lockoutMessage.innerText = 'Sorry !!! Please enter both your email and password.';
                }
                return;
            }

            // Visual Loading State
            submitBtn.disabled = true;
            submitBtn.style.opacity = '0.75';
            submitBtn.style.cursor = 'wait';
            btnText.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Authenticating & Dispatching OTP...';

            try {
                const apiUrl = '../api/v1/auth/login.php';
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
                    if (data.requires_otp) {
                        // Smoothly transition to Step 2: OTP Verification Card
                        if (loginForm) loginForm.style.display = 'none';
                        if (otpForm) otpForm.style.display = 'block';

                        const targetEmail = data.delivery_email_masked || 'threadtale280@gmail.com';
                        const maskedSpan = document.getElementById('maskedEmailSpan');
                        if (maskedSpan) {
                            maskedSpan.textContent = targetEmail;
                        }

                        // Trigger Luxury Phone Push Notification Popup
                        showOtpPopup(targetEmail);

                        if (successBanner && successMessage) {
                            successBanner.style.display = 'flex';
                            let devNotice = data.dev_otp ? ` <br><span style="color:#F59E0B;font-weight:bold;font-size:13px;">[Passcode: ${data.dev_otp}]</span>` : '';
                            successMessage.innerHTML = `<i class="fas fa-envelope-open-text" style="margin-right:6px;"></i> Passcode sent to <strong>${targetEmail}</strong>!${devNotice}`;
                        }
                        const devBadge = document.getElementById('devOtpBadge');
                        if (devBadge && data.dev_otp) {
                            devBadge.style.display = 'inline-block';
                            devBadge.style.marginTop = '8px';
                            devBadge.style.padding = '4px 10px';
                            devBadge.style.background = 'rgba(212,175,55,0.18)';
                            devBadge.style.border = '1px solid #D4AF37';
                            devBadge.style.borderRadius = '8px';
                            devBadge.style.color = '#F3E5AB';
                            devBadge.style.fontSize = '12px';
                            devBadge.style.fontWeight = '600';
                            devBadge.innerHTML = `🔑 Passcode: <span style="letter-spacing:2px; font-family:monospace; font-size:14px; color:#FFFFFF;">${data.dev_otp}</span>`;
                        }
                        if (data.dev_otp && otpInputs && otpInputs.length === 6) {
                            String(data.dev_otp).split('').forEach((ch, idx) => {
                                if (otpInputs[idx]) otpInputs[idx].value = ch;
                            });
                            updateOtpValue();
                        }

                        if (lockoutBanner) lockoutBanner.style.display = 'none';

                        otpExpiresSeconds = data.expires_in || 600;
                        resendCooldownSeconds = data.resend_in || 30;
                        startOtpTimers();

                        setTimeout(() => {
                            if (otpInputs[0]) {
                                otpInputs[0].focus();
                                otpInputs[0].select();
                            }
                        }, 100);

                    } else {
                        // Direct dashboard access if no OTP required
                        btnText.innerHTML = '<i class="fas fa-check-circle"></i> Authenticated!';
                        submitBtn.style.background = 'linear-gradient(135deg, #10B981 0%, #059669 100%)';
                        window.location.href = data.redirect || 'dashboard.php';
                    }

                } else {
                    if (data.locked) {
                        startCooldown(data.remaining_seconds || 30);
                    } else {
                        submitBtn.disabled = false;
                        submitBtn.style.opacity = '1';
                        submitBtn.style.cursor = 'pointer';
                        btnText.innerHTML = 'Secure Sign In &rarr;';

                        if (lockoutBanner && lockoutMessage) {
                            lockoutBanner.style.display = 'flex';
                            lockoutBanner.style.background = 'rgba(220,38,38,0.25)';
                            lockoutBanner.style.borderColor = '#EF4444';
                            lockoutBanner.style.color = '#FCA5A5';
                            lockoutMessage.innerText = data.message || 'Sorry !!! Authentication failed. Please verify credentials.';
                        }
                    }
                }
            } catch (netErr) {
                console.warn('REST API failed, falling back to standard secure form submission:', netErr);
                // Graceful fallback: If async REST API fails, submit standard HTTP form directly
                loginForm.submit();
            }
        });
    }

    // 6. Asynchronous Enterprise REST API Submission (Step 2: Verify 6-Digit OTP)
    if (otpForm) {
        otpForm.addEventListener('submit', async function(e) {
            e.preventDefault();

            const fullOtp = updateOtpValue();
            const verifyBtn = document.getElementById('verifyOtpBtn');
            const verifyBtnText = document.getElementById('verifyBtnText');

            if (!fullOtp || fullOtp.length < 6) {
                if (lockoutBanner && lockoutMessage) {
                    lockoutBanner.style.display = 'flex';
                    lockoutBanner.className = 'alert-error';
                    lockoutMessage.innerText = 'Please enter all 6 digits of the verification code.';
                }
                const firstEmpty = otpInputs.find(i => !i.value) || otpInputs[0];
                firstEmpty.focus();
                return;
            }

            verifyBtn.disabled = true;
            verifyBtn.style.opacity = '0.75';
            verifyBtn.style.cursor = 'wait';
            verifyBtnText.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Verifying Passcode...';

            try {
                const verifyUrl = '../api/v1/auth/verify-otp.php';
                const email = document.getElementById('otpEmailInput')?.value || 
                              document.getElementById('adminEmail')?.value || 
                              document.getElementById('loginEmail')?.value || 
                              '<?= e($pendingDetails['email'] ?? 'admin@threadandtale.com') ?>';

                const res = await fetch(verifyUrl, {
                    method: 'POST',
                    credentials: 'include',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({
                        otp: fullOtp,
                        email: email
                    })
                });

                const data = await res.json();

                if (res.status === 200 && data.success) {
                    verifyBtnText.innerHTML = '<i class="fas fa-check-circle"></i> Identity Verified!';
                    verifyBtn.style.background = 'linear-gradient(135deg, #10B981 0%, #059669 100%)';

                    if (successBanner && successMessage) {
                        successBanner.style.display = 'flex';
                        successBanner.innerHTML = '<i class="fas fa-check-circle" style="color:#10B981;"></i> <span>Two-Factor Authentication Verified! Launching Administrator Suite...</span>';
                    }
                    if (lockoutBanner) lockoutBanner.style.display = 'none';

                    setTimeout(() => {
                        window.location.href = data.redirect || 'dashboard.php';
                    }, 500);

                } else {
                    verifyBtn.disabled = false;
                    verifyBtn.style.opacity = '1';
                    verifyBtn.style.cursor = 'pointer';
                    verifyBtnText.innerHTML = '<i class="fas fa-key" style="margin-right:6px;"></i> Verify & Access Suite &rarr;';

                    if (lockoutBanner && lockoutMessage) {
                        lockoutBanner.style.display = 'flex';
                        lockoutBanner.className = 'alert-error';
                        lockoutMessage.innerText = data.message || 'Invalid verification code. Please try again.';
                    }

                    // Highlight and focus
                    otpInputs.forEach(i => {
                        i.style.borderColor = '#EF4444';
                        setTimeout(() => { i.style.borderColor = ''; }, 1800);
                    });
                    if (otpInputs[0]) {
                        otpInputs[0].focus();
                        otpInputs[0].select();
                    }
                }

            } catch (err) {
                console.warn('AJAX verification fallback to form submit:', err);
                // Fallback: Submit standard POST form directly to guarantee login
                const otpCodeFull = document.getElementById('otpCodeFull');
                const otpForm = document.getElementById('otpForm');
                if (otpCodeFull && otpForm) {
                    otpCodeFull.value = fullOtp;
                    otpForm.submit();
                    return;
                }

                verifyBtn.disabled = false;
                verifyBtn.style.opacity = '1';
                verifyBtn.style.cursor = 'pointer';
                verifyBtnText.innerHTML = '<i class="fas fa-key" style="margin-right:6px;"></i> Verify & Access Suite &rarr;';

                if (lockoutBanner && lockoutMessage) {
                    lockoutBanner.style.display = 'flex';
                    lockoutBanner.className = 'alert-error';
                    lockoutMessage.innerText = 'Network error while verifying OTP. Please try again.';
                }
            }
        });
    }

    // 7. Resend OTP Button Handler
    const resendBtn = document.getElementById('resendOtpBtn');
    if (resendBtn) {
        resendBtn.addEventListener('click', async function(e) {
            e.preventDefault();
            if (resendBtn.disabled) return;

            resendBtn.disabled = true;
            resendBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Sending new code...';

            try {
                const resendUrl = '../api/v1/auth/resend-otp.php';
                const currentEmail = document.getElementById('otpEmailInput')?.value || 
                                     document.getElementById('adminEmail')?.value || 
                                     '<?= e($pendingDetails['email'] ?? 'admin@threadandtale.com') ?>';
                const res = await fetch(resendUrl, {
                    method: 'POST',
                    credentials: 'include',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest'
                    },
                    body: JSON.stringify({ email: currentEmail })
                });
                const data = await res.json();

                if (res.status === 200 && data.success) {
                    const maskedEmail = data.delivery_email_masked || 'th*********80@gmail.com';
                    showOtpPopup(maskedEmail);

                    let devNotice = data.dev_otp ? ` <br><span style="color:#F59E0B;font-weight:bold;font-size:13px;">[Passcode: ${data.dev_otp}]</span>` : '';
                    if (successBanner && successMessage) {
                        successBanner.style.display = 'flex';
                        successMessage.innerHTML = '<i class="fas fa-check-circle" style="color:#10B981;"></i> <span>Single-use 6–digit passcode resent to registered email: ' + maskedEmail + '</span>' + devNotice;
                    }
                    const devBadge = document.getElementById('devOtpBadge');
                    if (devBadge && data.dev_otp) {
                        devBadge.style.display = 'inline-block';
                        devBadge.style.marginTop = '8px';
                        devBadge.style.padding = '4px 10px';
                        devBadge.style.background = 'rgba(212,175,55,0.18)';
                        devBadge.style.border = '1px solid #D4AF37';
                        devBadge.style.borderRadius = '8px';
                        devBadge.style.color = '#F3E5AB';
                        devBadge.style.fontSize = '12px';
                        devBadge.style.fontWeight = '600';
                        devBadge.innerHTML = `🔑 Passcode: <span style="letter-spacing:2px; font-family:monospace; font-size:14px; color:#FFFFFF;">${data.dev_otp}</span>`;
                    }
                    if (lockoutBanner) {
                        lockoutBanner.style.display = 'none';
                    }

                    otpExpiresSeconds = data.expires_in || 600;
                    resendCooldownSeconds = data.resend_in || 30;
                    startOtpTimers();

                    // Fill or clear digit inputs
                    if (data.dev_otp && otpInputs && otpInputs.length === 6) {
                        String(data.dev_otp).split('').forEach((ch, idx) => {
                            if (otpInputs[idx]) otpInputs[idx].value = ch;
                        });
                        updateOtpValue();
                        otpInputs[5].focus();
                    } else {
                        otpInputs.forEach(i => i.value = '');
                        updateOtpValue();
                        if (otpInputs[0]) otpInputs[0].focus();
                    }

                } else {
                    resendBtn.disabled = false;
                    resendBtn.innerHTML = '<i class="fas fa-redo"></i> Resend Code';
                    if (lockoutBanner && lockoutMessage) {
                        lockoutBanner.style.display = 'flex';
                        lockoutBanner.className = 'alert-error';
                        lockoutMessage.innerText = data.message || 'Could not resend code. Please try again.';
                    }
                }
            } catch (err) {
                console.error('Resend error:', err);
                resendBtn.disabled = false;
                resendBtn.innerHTML = '<i class="fas fa-redo"></i> Resend Code';
            }
        });
    }
</script>

</body>
</html>
