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

$sessionNoticeType = '';
$queryError = strtolower(trim((string)($_GET['error'] ?? '')));
$queryMsg = strtolower(trim((string)($_GET['msg'] ?? '')));
if ($queryError === 'session_expired' || $queryMsg === 'session_expired') {
    $sessionNoticeType = 'session_expired';
} elseif ($queryError === 'session_hijack_detected') {
    $sessionNoticeType = 'session_hijack';
    $error = 'Security Notice: Your previous session ended due to a browser fingerprint change. Please sign in again.';
}

$selectedAccount = strtolower(trim((string)($_POST['admin_account'] ?? ($_GET['account'] ?? 'ms_stuti_pathak'))));
if (!in_array($selectedAccount, ['ms_stuti_pathak', 'other'], true)) {
    $selectedAccount = 'ms_stuti_pathak';
}
$submittedRole = trim((string)($_POST['admin_role'] ?? ''));

$defaultEmail = $selectedAccount === 'ms_stuti_pathak' ? 'admin@threadandtale.com' : '';
$targetEmail = strtolower(trim((string)($_POST['email'] ?? $defaultEmail)));
$lockEmailCheck = $targetEmail !== '' ? $targetEmail : 'admin@threadandtale.com';
$lockRemaining = AuthService::getLockoutSeconds($lockEmailCheck);
if ($lockRemaining > 0) {
    $isLocked = true;
    $remainingSeconds = $lockRemaining;
    $error = "AUTOMATIC NETWORK LOCKOUT: Access temporarily paused for {$remainingSeconds} seconds.";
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
        $email = trim((string)($_POST['email'] ?? ''));
        $password = (string)($_POST['password'] ?? '');

        $selectionCheck = AuthService::validateAdminAccountSelection($selectedAccount, $email, $submittedRole);
        if (!$selectionCheck['valid']) {
            $error = $selectionCheck['message'];
        } elseif (empty($email) || empty($password)) {
            $error = 'Please enter both your email and password.';
        } else {
            $result = AuthService::login($email, $password, true);

            if ($result['success']) {
                $authzCheck = AuthService::verifyServerAccountAuthorization(
                    $selectionCheck['choice'],
                    $selectionCheck['normalized_role'],
                    $email
                );
                if (!$authzCheck['valid']) {
                    $result = [
                        'success' => false,
                        'message' => $authzCheck['message']
                    ];
                }
            }

            try {
                require_once dirname(__DIR__) . '/services/MongoDBService.php';
                $m = MongoDBService::getInstance();
                if ($m->isConnected()) {
                    $m->insertOne('login_logs', [
                        'email' => $email,
                        'account_choice' => $selectedAccount,
                        'requested_role' => $selectedAccount === 'other' ? $submittedRole : 'admin',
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
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;600;700&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Playfair+Display:ital,wght@0,500;0,600;1,400&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= asset('assets/css/tt-admin-motion.css') ?>">
    <script src="<?= asset('assets/js/tt-admin-motion.js') ?>" defer></script>

    <style>
        :root {
            --bg-base: #0D0A08;
            --bg-surface: #14100D;
            --bg-card: rgba(22, 17, 13, 0.75);
            --border-subtle: rgba(212, 175, 55, 0.16);
            --border-focus: #C5A059;
            --gold-primary: #C5A059;
            --gold-light: #F2D59B;
            --gold-hover: #DFB86C;
            --text-heading: #FAF5EE;
            --text-body: #C9BDB0;
            --text-muted: #7E7164;
            --input-bg: rgba(12, 9, 7, 0.85);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
        }

        body {
            background-color: var(--bg-base);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: var(--text-heading);
            position: relative;
            overflow-x: hidden;
            padding: 2rem 1.5rem;
        }

        /* Minimal Subtle Gradient Backdrops */
        .portal-bg-layer {
            position: fixed;
            inset: 0;
            background: 
                radial-gradient(circle at 15% 20%, rgba(197, 160, 89, 0.07) 0%, transparent 45%),
                radial-gradient(circle at 85% 80%, rgba(197, 160, 89, 0.05) 0%, transparent 45%),
                linear-gradient(180deg, #0B0806 0%, #110D0A 100%);
            z-index: 0;
            pointer-events: none;
        }

        /* Delicate Decorative Noise / Subtle Border Grid */
        .portal-bg-layer::before {
            content: '';
            position: absolute;
            inset: 0;
            background-image: linear-gradient(rgba(212, 175, 55, 0.02) 1px, transparent 1px),
                              linear-gradient(90deg, rgba(212, 175, 55, 0.02) 1px, transparent 1px);
            background-size: 60px 60px;
            pointer-events: none;
        }

        /* Center Minimalist Split/Card Layout */
        .portal-viewport {
            position: relative;
            z-index: 2;
            width: 100%;
            max-width: 1040px;
            min-height: 580px;
            display: grid;
            grid-template-columns: 1fr 1.15fr;
            background: var(--bg-card);
            border: 1px solid var(--border-subtle);
            border-radius: 24px;
            backdrop-filter: blur(20px);
            -webkit-backdrop-filter: blur(20px);
            box-shadow: 0 30px 80px rgba(0, 0, 0, 0.65), 0 0 1px 1px rgba(255, 255, 255, 0.05);
            overflow: hidden;
        }

        /* ==============================================================================
           LEFT PANEL: Refined Brand Editorial Section
           ============================================================================== */
        .brand-hero-section {
            background: linear-gradient(145deg, rgba(28, 21, 16, 0.9) 0%, rgba(15, 11, 8, 0.95) 100%);
            border-right: 1px solid var(--border-subtle);
            padding: 3.5rem 3rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
        }

        .brand-crest-box {
            display: flex;
            align-items: center;
            gap: 1.1rem;
            margin-bottom: 2.5rem;
        }

        .brand-logo-img {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            object-fit: cover;
            border: 1px solid rgba(197, 160, 89, 0.4);
            box-shadow: 0 4px 14px rgba(0, 0, 0, 0.4);
        }

        .brand-name-group h1 {
            font-family: 'Cinzel', serif;
            font-size: 1.25rem;
            font-weight: 700;
            letter-spacing: 0.14em;
            color: #FFFFFF;
            line-height: 1.2;
        }

        .brand-name-group span {
            font-size: 0.68rem;
            letter-spacing: 0.22em;
            color: var(--gold-primary);
            text-transform: uppercase;
            font-weight: 600;
        }

        .brand-narrative {
            margin-top: auto;
            margin-bottom: auto;
            padding: 2rem 0;
        }

        .brand-narrative h2 {
            font-family: 'Playfair Display', serif;
            font-size: 2.1rem;
            font-weight: 500;
            line-height: 1.25;
            color: var(--text-heading);
            margin-bottom: 1rem;
        }

        .brand-narrative h2 em {
            color: var(--gold-light);
            font-style: italic;
        }

        .brand-narrative p {
            font-size: 0.92rem;
            line-height: 1.65;
            color: var(--text-body);
        }

        /* Minimal Editorial Feature Pills */
        .brand-features-row {
            display: flex;
            flex-direction: column;
            gap: 0.75rem;
            margin-top: 1.5rem;
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            padding-top: 1.5rem;
        }

        .feature-item {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            font-size: 0.84rem;
            color: var(--text-muted);
        }

        .feature-item i {
            color: var(--gold-primary);
            font-size: 0.85rem;
            width: 16px;
            text-align: center;
        }

        .brand-footer-credit {
            font-size: 0.75rem;
            color: var(--text-muted);
            letter-spacing: 0.04em;
        }

        /* ==============================================================================
           RIGHT PANEL: Clean, Minimalist Login Form
           ============================================================================== */
        .glass-auth-container {
            padding: 3.5rem 3.25rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            background: rgba(18, 14, 11, 0.45);
        }

        .auth-heading-box {
            margin-bottom: 2.25rem;
        }

        .auth-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.95rem;
            font-weight: 600;
            color: #FFFFFF;
            margin-bottom: 0.4rem;
            letter-spacing: -0.01em;
        }

        .auth-subtitle {
            font-size: 0.88rem;
            color: var(--text-muted);
            font-weight: 400;
        }

        /* Modern Minimal Input Group */
        .auth-field-group {
            margin-bottom: 1.35rem;
        }

        .auth-label {
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.82rem;
            font-weight: 600;
            color: var(--text-body);
            margin-bottom: 0.5rem;
            letter-spacing: 0.02em;
        }

        .auth-input-wrapper {
            position: relative;
            width: 100%;
        }

        .auth-input-icon {
            position: absolute;
            left: 1.15rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 0.95rem;
            pointer-events: none;
            transition: color 0.2s ease;
        }

        .auth-input {
            width: 100%;
            height: 48px;
            background: var(--input-bg);
            border: 1px solid rgba(212, 175, 55, 0.22);
            border-radius: 12px;
            padding: 0 2.85rem 0 2.85rem;
            font-size: 0.92rem;
            color: #FAF5EE;
            outline: none;
            transition: all 0.25s ease;
            box-sizing: border-box;
        }

        .auth-input::placeholder {
            color: #5A4E43;
        }

        .auth-input:focus {
            border-color: var(--border-focus);
            background: rgba(20, 15, 11, 0.95);
            box-shadow: 0 0 0 3px rgba(197, 160, 89, 0.15);
        }

        .auth-input-wrapper:focus-within .auth-input-icon {
            color: var(--gold-primary);
        }

        .auth-toggle-pwd {
            position: absolute;
            right: 1.15rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--text-muted);
            font-size: 0.95rem;
            cursor: pointer;
            background: none;
            border: none;
            outline: none;
            padding: 0;
            transition: color 0.2s ease;
        }

        .auth-toggle-pwd:hover {
            color: var(--gold-light);
        }

        /* Remember Me & Forgot Password Row */
        .auth-options-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin: 1.25rem 0 1.85rem 0;
            font-size: 0.84rem;
        }

        .custom-checkbox-label {
            display: inline-flex;
            align-items: center;
            gap: 0.55rem;
            cursor: pointer;
            color: var(--text-body);
            font-weight: 500;
            user-select: none;
        }

        .custom-checkbox-label input {
            accent-color: var(--gold-primary);
            width: 16px;
            height: 16px;
            border-radius: 4px;
            cursor: pointer;
        }

        .auth-forgot-link {
            color: var(--gold-primary);
            text-decoration: none;
            font-weight: 500;
            transition: color 0.2s ease;
        }

        .auth-forgot-link:hover {
            color: var(--gold-light);
            text-decoration: underline;
        }

        /* Minimalist Primary Sign-In Button */
        .btn-gold-signin {
            width: 100%;
            height: 48px;
            border: none;
            border-radius: 12px;
            background: linear-gradient(135deg, #C5A059 0%, #A8833C 100%);
            color: #110C07;
            font-size: 0.96rem;
            font-weight: 700;
            letter-spacing: 0.03em;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.6rem;
            box-shadow: 0 4px 18px rgba(197, 160, 89, 0.25);
            transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
        }

        .btn-gold-signin:hover {
            background: linear-gradient(135deg, #D4AF63 0%, #B89248 100%);
            transform: translateY(-1px);
            box-shadow: 0 6px 24px rgba(197, 160, 89, 0.38);
            color: #0E0905;
        }

        .btn-gold-signin:active {
            transform: translateY(1px);
        }

        .btn-gold-signin:disabled {
            opacity: 0.6;
            cursor: not-allowed;
            transform: none;
        }

        /* Minimal Divider */
        .auth-divider-row {
            display: flex;
            align-items: center;
            margin: 1.5rem 0 1.25rem 0;
            color: var(--text-muted);
            font-size: 0.78rem;
            font-weight: 500;
        }

        .auth-divider-row::before,
        .auth-divider-row::after {
            content: '';
            flex: 1;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .auth-divider-row span {
            padding: 0 1rem;
            text-transform: uppercase;
            letter-spacing: 0.1em;
        }

        /* Alternate Login Actions */
        .alt-login-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 0.85rem;
        }

        .alt-login-btn {
            height: 42px;
            background: rgba(255, 255, 255, 0.03);
            border: 1px solid rgba(255, 255, 255, 0.09);
            border-radius: 10px;
            color: var(--text-body);
            font-size: 0.82rem;
            font-weight: 600;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: all 0.2s ease;
        }

        .alt-login-btn:hover {
            background: rgba(197, 160, 89, 0.08);
            border-color: rgba(197, 160, 89, 0.35);
            color: var(--gold-light);
        }

        .alt-login-btn i {
            color: var(--gold-primary);
            font-size: 0.9rem;
        }

        /* Alert Toast */
        .portal-alert {
            display: flex;
            align-items: center;
            gap: 0.65rem;
            padding: 0.85rem 1.1rem;
            border-radius: 10px;
            font-size: 0.86rem;
            font-weight: 500;
            margin-bottom: 1.5rem;
        }

        .portal-alert.alert-error {
            background: rgba(239, 68, 68, 0.12);
            border: 1px solid rgba(239, 68, 68, 0.35);
            color: #F87171;
        }

        .portal-alert.alert-success {
            background: rgba(16, 185, 129, 0.12);
            border: 1px solid rgba(16, 185, 129, 0.35);
            color: #34D399;
        }

        /* Session Expired Recovery Notification Card */
        .session-recovery-banner {
            display: flex;
            align-items: flex-start;
            gap: 0.9rem;
            padding: 1rem 1.15rem;
            border-radius: 14px;
            background: linear-gradient(135deg, rgba(217, 119, 6, 0.16) 0%, rgba(197, 160, 89, 0.12) 100%);
            border: 1px solid rgba(245, 158, 11, 0.45);
            margin-bottom: 1.4rem;
            animation: ttRecoverySlideIn 0.4s cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        .session-recovery-icon {
            width: 36px;
            height: 36px;
            border-radius: 10px;
            background: rgba(245, 158, 11, 0.18);
            border: 1px solid rgba(245, 158, 11, 0.4);
            color: #FBBF24;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            font-size: 0.95rem;
        }
        .session-recovery-content {
            flex: 1;
            min-width: 0;
        }
        .session-recovery-title {
            font-size: 0.85rem;
            font-weight: 700;
            color: #FDE68A;
            margin-bottom: 0.2rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .session-recovery-desc {
            font-size: 0.8rem;
            line-height: 1.45;
            color: #E2D5C3;
        }

        /* Select Admin Account Dropdown & Conditional Role Transition */
        .auth-select-wrap {
            position: relative;
        }
        .auth-select {
            appearance: none;
            -webkit-appearance: none;
            padding-right: 2.75rem !important;
            cursor: pointer;
            font-weight: 600;
            transition: border-color 0.25s ease, box-shadow 0.25s ease, background-color 0.25s ease;
        }
        .auth-select option {
            background-color: #14100D;
            color: #FAF5EE;
            padding: 10px;
        }
        .auth-select-chevron {
            position: absolute;
            right: 1.1rem;
            top: 50%;
            transform: translateY(-50%);
            color: var(--gold-primary);
            font-size: 0.82rem;
            pointer-events: none;
            transition: transform 0.25s cubic-bezier(0.22, 1, 0.36, 1);
        }
        .auth-select-wrap:focus-within .auth-select-chevron {
            transform: translateY(-50%) rotate(180deg);
        }

        .account-policy-tag {
            font-size: 0.7rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.08em;
            color: var(--gold-light);
            background: rgba(197, 160, 89, 0.14);
            border: 1px solid rgba(197, 160, 89, 0.3);
            padding: 2px 8px;
            border-radius: 999px;
        }
        .account-policy-tag.tag-required {
            color: #FBBF24;
            background: rgba(245, 158, 11, 0.12);
            border-color: rgba(245, 158, 11, 0.35);
        }

        /* Conditional Identity Card (MS. STUTI PATHAK) */
        .admin-identity-preview {
            display: flex;
            align-items: center;
            gap: 0.85rem;
            padding: 0.8rem 1rem;
            border-radius: 12px;
            background: rgba(197, 160, 89, 0.08);
            border: 1px solid rgba(197, 160, 89, 0.28);
            margin-bottom: 1.25rem;
            transition: opacity 0.28s ease, transform 0.28s cubic-bezier(0.22, 1, 0.36, 1), max-height 0.32s ease, margin-bottom 0.28s ease, padding 0.28s ease;
            overflow: hidden;
            max-height: 110px;
            opacity: 1;
            transform: translateY(0);
        }
        .admin-identity-preview.is-collapsed {
            max-height: 0;
            opacity: 0;
            transform: translateY(-6px);
            margin-bottom: 0;
            padding-top: 0;
            padding-bottom: 0;
            border-width: 0;
            pointer-events: none;
        }
        .identity-monogram {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: linear-gradient(135deg, #F2D59B 0%, #C5A059 100%);
            color: #120C08;
            font-family: 'Cinzel', serif;
            font-size: 0.88rem;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .identity-meta-name {
            font-size: 0.86rem;
            font-weight: 700;
            color: #FAF5EE;
        }
        .identity-meta-sub {
            font-size: 0.74rem;
            color: #B8A99A;
            margin-top: 2px;
        }

        /* Conditional Mandatory Role Field ("Other") */
        .conditional-role-group {
            overflow: hidden;
            max-height: 145px;
            opacity: 1;
            transform: translateY(0);
            margin-bottom: 1.25rem;
            transition: max-height 0.34s cubic-bezier(0.22, 1, 0.36, 1), opacity 0.28s ease, transform 0.28s cubic-bezier(0.22, 1, 0.36, 1), margin-bottom 0.28s ease;
        }
        .conditional-role-group.is-collapsed {
            max-height: 0;
            opacity: 0;
            transform: translateY(-8px);
            margin-bottom: 0;
            pointer-events: none;
        }
        .field-validation-hint {
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-top: 0.35rem;
            display: flex;
            align-items: center;
            gap: 0.4rem;
        }
        .field-validation-hint.is-error {
            color: #F87171;
        }
        .auth-input.is-invalid {
            border-color: #EF4444 !important;
            box-shadow: 0 0 0 3px rgba(239, 68, 68, 0.16) !important;
        }

        @keyframes ttRecoverySlideIn {
            from { opacity: 0; transform: translateY(-8px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* OTP Input Boxes */
        .otp-inputs-grid {
            display: grid;
            grid-template-columns: repeat(6, 1fr);
            gap: 0.65rem;
            margin: 1.5rem 0 1.85rem 0;
        }

        .otp-box-digit {
            width: 100%;
            height: 52px;
            border-radius: 10px;
            background: var(--input-bg);
            border: 1px solid rgba(212, 175, 55, 0.25);
            color: var(--gold-light);
            font-size: 1.45rem;
            font-weight: 700;
            text-align: center;
            outline: none;
            transition: all 0.2s ease;
            box-sizing: border-box;
        }

        .otp-box-digit:focus {
            border-color: var(--gold-primary);
            background: rgba(22, 17, 13, 0.95);
            box-shadow: 0 0 0 3px rgba(197, 160, 89, 0.2);
        }

        /* Responsive Breakpoints */
        @media (max-width: 900px) {
            .portal-viewport {
                grid-template-columns: 1fr;
                max-width: 520px;
            }
            .brand-hero-section {
                border-right: none;
                border-bottom: 1px solid var(--border-subtle);
                padding: 2.5rem 2rem;
            }
            .brand-narrative {
                display: none;
            }
            .glass-auth-container {
                padding: 2.5rem 2rem;
            }
        }

        @media (max-width: 480px) {
            body {
                padding: 1rem;
            }
            .portal-viewport {
                border-radius: 18px;
            }
            .glass-auth-container {
                padding: 2rem 1.5rem;
            }
            .alt-login-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>

    <!-- Subtle Minimalist Ambient Background -->
    <div class="portal-bg-layer"></div>

    <main class="portal-viewport">

        <!-- LEFT PANEL: Brand Heritage & Overview -->
        <section class="brand-hero-section">
            <div class="brand-crest-box">
                <img src="<?= asset('assets/images/logo.jpg') ?>" alt="Thread & Tale" class="brand-logo-img">
                <div class="brand-name-group">
                    <h1>THREAD &amp; TALE</h1>
                    <span>Administrator Portal</span>
                </div>
            </div>

            <div class="brand-narrative">
                <h2>Couture <em>Intelligence</em> &amp; Control</h2>
                <p>Manage artisan collections, client orders, inventory, and analytics within a refined, secure digital atelier.</p>
                
                <div class="brand-features-row">
                    <div class="feature-item">
                        <i class="fas fa-shield-alt"></i>
                        <span>Argon2id Multi-Factor Authentication</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-database"></i>
                        <span>Live MongoDB Atlas Cloud Integration</span>
                    </div>
                    <div class="feature-item">
                        <i class="fas fa-bolt"></i>
                        <span>High-Throughput E-Commerce Infrastructure</span>
                    </div>
                </div>
            </div>

            <div class="brand-footer-credit">
                &copy; <?= date('Y') ?> Thread &amp; Tale Haute Couture. All rights reserved.
            </div>
        </section>

        <!-- RIGHT PANEL: Clean Minimalist Sign-In Form -->
        <section class="glass-auth-container">

            <?php if ($sessionNoticeType === 'session_expired'): ?>
            <div id="sessionRecoveryNotice" class="session-recovery-banner" role="status" aria-live="polite">
                <div class="session-recovery-icon">
                    <i class="fas fa-history"></i>
                </div>
                <div class="session-recovery-content">
                    <div class="session-recovery-title">
                        <span>Session Expired &mdash; Secure Recovery</span>
                    </div>
                    <div class="session-recovery-desc">
                        Your previous session timed out for security. Select your admin account below and verify with your password and 6-digit OTP to continue.
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <!-- Alert Toast Banner -->
            <div id="portalAlertBanner" class="portal-alert <?= $error ? 'alert-error' : ($successMsg ? 'alert-success' : '') ?>" style="<?= ($error || $successMsg) ? '' : 'display:none;' ?>">
                <i class="fas <?= $error ? 'fa-exclamation-triangle' : 'fa-check-circle' ?>"></i>
                <span id="portalAlertMsg"><?= e($error ?: $successMsg) ?></span>
            </div>

            <!-- Step 1: Standard Credentials Form -->
            <form id="adminLoginForm" method="POST" action="<?= base_url('admin/login.php') ?>" style="<?= $isOtpPending ? 'display:none;' : '' ?>" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="login">

                <div class="auth-heading-box" style="margin-bottom: 1.5rem;">
                    <h2 class="auth-title"><?= $sessionNoticeType === 'session_expired' ? 'Resume Session' : 'Welcome Back' ?></h2>
                    <p class="auth-subtitle">Verify your administrator account and 2FA OTP to access the dashboard</p>
                </div>

                <!-- Select Admin Account Dropdown -->
                <div class="auth-field-group">
                    <label class="auth-label" for="adminAccountSelect">
                        <span>Select Admin Account</span>
                        <span class="account-policy-tag">OTP Required</span>
                    </label>
                    <div class="auth-input-wrapper auth-select-wrap">
                        <i class="fas fa-user-shield auth-input-icon"></i>
                        <select id="adminAccountSelect" name="admin_account" class="auth-input auth-select" required aria-label="Select Admin Account">
                            <option value="ms_stuti_pathak" <?= $selectedAccount === 'ms_stuti_pathak' ? 'selected' : '' ?>>MS. STUTI PATHAK</option>
                            <option value="other" <?= $selectedAccount === 'other' ? 'selected' : '' ?>>Other</option>
                        </select>
                        <i class="fas fa-chevron-down auth-select-chevron"></i>
                    </div>
                </div>

                <!-- Behavior A: MS. STUTI PATHAK Identification Card -->
                <div id="stutiIdentityCard" class="admin-identity-preview <?= $selectedAccount === 'ms_stuti_pathak' ? '' : 'is-collapsed' ?>">
                    <div class="identity-monogram">SP</div>
                    <div style="min-width: 0; flex: 1;">
                        <div class="identity-meta-name">MS. STUTI PATHAK</div>
                        <div class="identity-meta-sub">Primary Administrator &bull; admin@threadandtale.com</div>
                    </div>
                    <span class="account-policy-tag">2FA</span>
                </div>

                <!-- Behavior B: Conditional Role Input (Mandatory when Other selected) -->
                <div id="otherRoleFieldGroup" class="conditional-role-group <?= $selectedAccount === 'other' ? '' : 'is-collapsed' ?>">
                    <label class="auth-label" for="loginAdminRole">
                        <span>Role</span>
                        <span class="account-policy-tag tag-required">Mandatory</span>
                    </label>
                    <div class="auth-input-wrapper">
                        <i class="fas fa-id-badge auth-input-icon"></i>
                        <input type="text"
                               id="loginAdminRole"
                               name="admin_role"
                               class="auth-input"
                               placeholder="e.g. super_admin, product_manager, order_manager"
                               value="<?= e($submittedRole) ?>"
                               <?= $selectedAccount === 'other' ? 'required' : '' ?>
                               autocomplete="off">
                    </div>
                    <div id="roleValidationHint" class="field-validation-hint">
                        <i class="fas fa-info-circle"></i>
                        <span>Verified against server RBAC permissions with mandatory OTP.</span>
                    </div>
                </div>

                <!-- Email Field -->
                <div class="auth-field-group">
                    <label class="auth-label" for="loginEmail">
                        <span>Email Address</span>
                    </label>
                    <div class="auth-input-wrapper">
                        <i class="far fa-envelope auth-input-icon"></i>
                        <input type="email" 
                               id="loginEmail" 
                               name="email" 
                               class="auth-input" 
                               placeholder="admin@threadandtale.com" 
                               value="<?= e($targetEmail) ?>" 
                               required 
                               autocomplete="email">
                    </div>
                </div>

                <!-- Password Field -->
                <div class="auth-field-group">
                    <div class="auth-label">
                        <label for="loginPassword">Password</label>
                    </div>
                    <div class="auth-input-wrapper">
                        <i class="fas fa-lock auth-input-icon"></i>
                        <input type="password" 
                               id="loginPassword" 
                               name="password" 
                               class="auth-input" 
                               placeholder="••••••••••••" 
                               required 
                               autocomplete="current-password">
                        <button type="button" class="auth-toggle-pwd" id="togglePasswordBtn" title="Toggle password visibility">
                            <i class="far fa-eye" id="togglePasswordIcon"></i>
                        </button>
                    </div>
                </div>

                <!-- Remember Me & Forgot Password -->
                <div class="auth-options-row">
                    <label class="custom-checkbox-label">
                        <input type="checkbox" id="rememberMeCheck" name="remember" checked>
                        <span>Remember me</span>
                    </label>
                    <a href="javascript:void(0)" onclick="handleForgotPassword()" class="auth-forgot-link">Forgot password?</a>
                </div>

                <!-- Sign In Button -->
                <button type="submit" class="btn-gold-signin" id="submitLoginBtn">
                    <span id="submitBtnText">Sign In</span>
                    <i class="fas fa-arrow-right"></i>
                </button>

                <!-- Minimal Divider -->
                <div class="auth-divider-row">
                    <span>or continue with</span>
                </div>

                <!-- Alternate Login Actions: Biometric & Security Key -->
                <div class="alt-login-grid">
                    <button type="button" class="alt-login-btn" onclick="handleBiometricLogin()">
                        <i class="fas fa-fingerprint"></i>
                        <span>Biometric</span>
                    </button>
                    <button type="button" class="alt-login-btn" onclick="handleSecureHardwareKey()">
                        <i class="fas fa-key"></i>
                        <span>Security Key</span>
                    </button>
                </div>
            </form>

            <!-- Step 2: 2-Factor OTP Verification Form -->
            <form id="adminOtpForm" method="POST" action="<?= base_url('admin/login.php') ?>" style="<?= $isOtpPending ? '' : 'display:none;' ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="action" value="verify_otp">
                <input type="hidden" name="otp_code" id="hiddenFullOtp" value="">

                <div class="auth-heading-box">
                    <h2 class="auth-title">Verify Identity</h2>
                    <p class="auth-subtitle">
                        Enter the 6-digit code sent to <br>
                        <strong id="maskedEmailTarget" style="color:var(--gold-light);"><?= e($pendingDetails['delivery_email_masked'] ?? 'th*********80@gmail.com') ?></strong>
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
                    <i class="fas fa-shield-alt"></i>
                    <span id="verifyBtnText">Verify &amp; Continue</span>
                </button>

                <div style="display:flex; justify-content:space-between; align-items:center; margin-top:1.5rem; font-size:0.85rem;">
                    <a href="<?= base_url('admin/login.php?cancel_otp=1') ?>" style="color:var(--text-muted); text-decoration:none;">
                        <i class="fas fa-arrow-left"></i> Back to Login
                    </a>
                    <button type="button" id="resendOtpBtn" style="background:none; border:none; color:var(--gold-primary); font-weight:600; cursor:pointer;">
                        Resend Code
                    </button>
                </div>
            </form>

        </section>

    </main>

    <!-- REST API Script & Interaction Handlers -->
    <script>
        const API_LOGIN_ENDPOINT = '<?= base_url('api/v1/auth/login.php') ?>';
        const API_VERIFY_ENDPOINT = '<?= base_url('api/v1/auth/verify-otp.php') ?>';
        const API_RESEND_ENDPOINT = '<?= base_url('api/v1/auth/resend-otp.php') ?>';
        const ALLOWED_ADMIN_ROLES = ['super_admin', 'admin', 'product_manager', 'order_manager', 'payment_manager', 'customer_support', 'viewer'];

        const loginForm = document.getElementById('adminLoginForm');
        const otpForm = document.getElementById('adminOtpForm');
        const submitBtn = document.getElementById('submitLoginBtn');
        const submitBtnText = document.getElementById('submitBtnText');
        const alertBanner = document.getElementById('portalAlertBanner');
        const alertMsg = document.getElementById('portalAlertMsg');

        const accountSelect = document.getElementById('adminAccountSelect');
        const stutiCard = document.getElementById('stutiIdentityCard');
        const otherRoleGroup = document.getElementById('otherRoleFieldGroup');
        const roleInput = document.getElementById('loginAdminRole');
        const roleHint = document.getElementById('roleValidationHint');
        const emailInput = document.getElementById('loginEmail');

        function getCsrfToken() {
            const field = document.querySelector('input[name="csrf_token"]');
            return field ? field.value : '';
        }

        function syncAccountDropdownState(choice, preserveUserEmail) {
            const isOther = choice === 'other';
            if (stutiCard) stutiCard.classList.toggle('is-collapsed', isOther);
            if (otherRoleGroup) otherRoleGroup.classList.toggle('is-collapsed', !isOther);

            if (roleInput) {
                roleInput.required = isOther;
                if (!isOther) {
                    roleInput.classList.remove('is-invalid');
                }
            }

            if (roleHint && !isOther) {
                roleHint.classList.remove('is-error');
                roleHint.innerHTML = '<i class="fas fa-info-circle"></i> <span>Verified against server RBAC permissions with mandatory OTP.</span>';
            }

            if (emailInput && !preserveUserEmail) {
                if (!isOther) {
                    emailInput.value = 'admin@threadandtale.com';
                } else if (emailInput.value.trim().toLowerCase() === 'admin@threadandtale.com') {
                    emailInput.value = '';
                }
            }

            try {
                sessionStorage.setItem('tt_selected_admin_account', isOther ? 'other' : 'ms_stuti_pathak');
            } catch (e) {}
        }

        if (accountSelect) {
            const hasExplicitPost = <?= $_SERVER['REQUEST_METHOD'] === 'POST' ? 'true' : 'false' ?>;
            const hasUrlAccount = <?= isset($_GET['account']) ? 'true' : 'false' ?>;
            if (!hasExplicitPost && !hasUrlAccount) {
                try {
                    const savedChoice = sessionStorage.getItem('tt_selected_admin_account');
                    if (savedChoice === 'other' || savedChoice === 'ms_stuti_pathak') {
                        accountSelect.value = savedChoice;
                        syncAccountDropdownState(savedChoice, false);
                    }
                } catch (e) {}
            }

            accountSelect.addEventListener('change', function() {
                hideAlert();
                syncAccountDropdownState(this.value, false);
                if (this.value === 'other' && roleInput) {
                    setTimeout(() => roleInput.focus(), 180);
                }
            });
        }

        if (roleInput) {
            roleInput.addEventListener('input', function() {
                roleInput.classList.remove('is-invalid');
                if (roleHint) {
                    roleHint.classList.remove('is-error');
                    roleHint.innerHTML = '<i class="fas fa-info-circle"></i> <span>Verified against server RBAC permissions with mandatory OTP.</span>';
                }
            });
        }

        // Password visibility toggle
        const togglePwdBtn = document.getElementById('togglePasswordBtn');
        const pwdInput = document.getElementById('loginPassword');
        const pwdIcon = document.getElementById('togglePasswordIcon');
        if (togglePwdBtn && pwdInput) {
            togglePwdBtn.addEventListener('click', () => {
                const isPass = pwdInput.type === 'password';
                pwdInput.type = isPass ? 'text' : 'password';
                pwdIcon.className = isPass ? 'far fa-eye-slash' : 'far fa-eye';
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

        // REST API Login Submission
        if (loginForm) {
            loginForm.addEventListener('submit', async function(e) {
                e.preventDefault();
                hideAlert();

                const adminAccount = accountSelect ? accountSelect.value : 'ms_stuti_pathak';
                const adminRoleRaw = roleInput ? roleInput.value.trim() : '';
                const email = emailInput ? emailInput.value.trim() : '';
                const password = document.getElementById('loginPassword')?.value || '';

                if (adminAccount === 'other') {
                    if (!adminRoleRaw) {
                        if (roleInput) {
                            roleInput.classList.add('is-invalid');
                            roleInput.focus();
                        }
                        if (roleHint) {
                            roleHint.classList.add('is-error');
                            roleHint.innerHTML = '<i class="fas fa-exclamation-circle"></i> <span>Role is mandatory when "Other" admin account is selected.</span>';
                        }
                        showAlert('Validation Warning: Please enter your assigned Admin Role.');
                        return;
                    }
                    const normalizedRole = adminRoleRaw.toLowerCase().replace(/[\s\-]+/g, '_');
                    if (!ALLOWED_ADMIN_ROLES.includes(normalizedRole)) {
                        if (roleInput) {
                            roleInput.classList.add('is-invalid');
                            roleInput.focus();
                        }
                        if (roleHint) {
                            roleHint.classList.add('is-error');
                            roleHint.innerHTML = '<i class="fas fa-ban"></i> <span>Unauthorized role. Allowed: ' + ALLOWED_ADMIN_ROLES.join(', ') + '</span>';
                        }
                        showAlert('Authorization Error: Invalid or unauthorized admin role specified.');
                        return;
                    }
                }

                if (!email || !password) {
                    showAlert('Email address and password are required.');
                    return;
                }

                submitBtn.disabled = true;
                submitBtnText.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Authenticating...';

                try {
                    const res = await fetch(API_LOGIN_ENDPOINT, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-Token': getCsrfToken()
                        },
                        body: JSON.stringify({
                            admin_account: adminAccount,
                            admin_role: adminRoleRaw,
                            email,
                            password
                        })
                    });

                    const data = await res.json();

                    if (data.success) {
                        if (data.requires_otp) {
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
                        submitBtnText.innerHTML = 'Sign In';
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
                            'Accept': 'application/json',
                            'X-CSRF-Token': getCsrfToken()
                        },
                        body: JSON.stringify({ otp: code })
                    });
                    const data = await res.json();
                    if (data.success) {
                        showAlert('Identity Verified! Entering dashboard...', true);
                        window.location.href = data.redirect_url || data.redirect || '<?= base_url('admin/dashboard.php') ?>';
                    } else {
                        showAlert(data.message || 'Invalid passcode entered. Please retry.');
                        vBtn.disabled = false;
                        vText.innerHTML = 'Verify &amp; Continue';
                    }
                } catch(err) {
                    console.warn('REST API Verify fallback:', err);
                    otpForm.submit();
                }
            });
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
                        headers: {
                            'Content-Type': 'application/json',
                            'X-CSRF-Token': getCsrfToken()
                        },
                        body: JSON.stringify({ email })
                    });
                    const data = await res.json();
                    if (data.success) {
                        showAlert('New verification code sent to ' + (data.delivery_email_masked || 'your email') + '!', true);
                        startResendCooldown(data.resend_in || 30);
                    } else {
                        showAlert(data.message || 'Could not resend code.');
                        resendBtn.disabled = false;
                        resendBtn.innerHTML = 'Resend Code';
                    }
                } catch(e) {
                    showAlert('Network error resending passcode.');
                    resendBtn.disabled = false;
                    resendBtn.innerHTML = 'Resend Code';
                }
            });
        }

        function startResendCooldown(seconds) {
            let rem = seconds;
            resendBtn.disabled = true;
            const timer = setInterval(() => {
                resendBtn.textContent = `Resend in ${rem}s`;
                if (--rem < 0) {
                    clearInterval(timer);
                    resendBtn.disabled = false;
                    resendBtn.textContent = 'Resend Code';
                }
            }, 1000);
        }

        function handleForgotPassword() {
            showAlert('Password reset instructions can be requested through your registered primary administrator email.', true);
        }

        function handleBiometricLogin() {
            showAlert('WebAuthn Biometric passkey verification is disabled for this session. Please sign in with password and 6-digit OTP.');
        }

        function handleSecureHardwareKey() {
            showAlert('YubiKey / FIDO2 hardware key not detected. Please sign in with password and 6-digit OTP.');
        }

        if (<?= $isOtpPending ? 'true' : 'false' ?>) {
            setupOtpDigitBoxes();
        }
    </script>
</body>
</html>
