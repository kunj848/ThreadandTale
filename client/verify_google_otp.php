<?php
// ==============================================================================
// Google OTP Verification Page
// ==============================================================================

require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/services/UserAuthService.php';

$email = trim($_GET['email'] ?? ($_SESSION['google_auth_email'] ?? ''));
$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $otp = trim($_POST['otp'] ?? '');

    if (empty($email) || empty($otp)) {
        $error = 'Please enter your 6-digit verification code.';
    } else {
        $result = UserAuthService::verifyGoogleOtp($email, $otp);
        if ($result['success']) {
            unset($_SESSION['google_auth_email']);
            header('Location: ' . base_url('client/index.php'));
            exit;
        } else {
            $error = $result['message'] ?? 'Invalid or expired passcode.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Google Passcode — Thread &amp; Tale</title>
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Plus+Jakarta+Sans:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body {
            font-family: 'Plus Jakarta Sans', sans-serif;
            background: radial-gradient(circle at 10% 20%, #FFFDF9 0%, #FBF8F3 40%, #F4EFE6 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem;
            color: #1A120B;
        }
        .otp-card {
            background: #FFFFFF;
            border: 1px solid #E8DFD1;
            border-radius: 24px;
            box-shadow: 0 15px 45px rgba(45, 30, 18, 0.08);
            max-width: 440px;
            width: 100%;
            padding: 2.5rem 2rem;
            text-align: center;
        }
        .otp-icon {
            width: 60px;
            height: 60px;
            border-radius: 18px;
            background: #FBF4E4;
            border: 1.5px solid #DFC79E;
            color: #8C6A29;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 1.6rem;
            margin-bottom: 1.25rem;
        }
        .otp-title {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 1.65rem;
            font-weight: 700;
            color: #1A120B;
            margin-bottom: 6px;
        }
        .otp-sub {
            font-size: 0.88rem;
            color: #796856;
            margin-bottom: 1.75rem;
            line-height: 1.5;
        }
        .otp-input {
            width: 100%;
            height: 52px;
            letter-spacing: 0.4em;
            text-align: center;
            font-size: 1.5rem;
            font-weight: 800;
            border-radius: 12px;
            border: 1.5px solid #E8DFD1;
            outline: none;
            margin-bottom: 1.25rem;
        }
        .otp-input:focus { border-color: #B68620; }
        .btn-verify {
            width: 100%;
            height: 50px;
            background: linear-gradient(135deg, #1A120B 0%, #2D1E12 100%);
            color: #DFC79E;
            border: 1px solid #DFC79E;
            border-radius: 14px;
            font-size: 0.95rem;
            font-weight: 700;
            cursor: pointer;
        }
        .alert-box {
            background: #FEF2F2;
            color: #991B1B;
            border: 1px solid #FECACA;
            border-radius: 10px;
            padding: 10px;
            font-size: 0.85rem;
            margin-bottom: 1.25rem;
        }
    </style>
</head>
<body>
    <div class="otp-card">
        <div class="otp-icon"><i class="fas fa-shield-alt"></i></div>
        <h1 class="otp-title">Enter Verification Code</h1>
        <p class="otp-sub">A 6-digit code has been dispatched to <strong><?= htmlspecialchars($email) ?></strong></p>

        <?php if (!empty($error)): ?>
            <div class="alert-box"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <input type="hidden" name="email" value="<?= htmlspecialchars($email) ?>">
            <input type="text" name="otp" maxlength="6" class="otp-input" required placeholder="000000" autofocus autocomplete="one-time-code">
            <button type="submit" class="btn-verify">Confirm &amp; Proceed</button>
        </form>
    </div>
</body>
</html>

