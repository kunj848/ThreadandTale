<?php
// ==============================================================================
// Google SSO Authentication Gateway & Redirect Handler
// ==============================================================================

require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/services/UserAuthService.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $name = trim($_POST['name'] ?? '');
    
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Please enter a valid Google Account email address.';
    } else {
        $result = UserAuthService::initiateGoogleAuth($email, $name ?: explode('@', $email)[0], 'goog_' . time());
        if ($result['success']) {
            $_SESSION['google_auth_email'] = $email;
            header('Location: ' . base_url('client/verify_google_otp.php?email=' . urlencode($email)));
            exit;
        } else {
            $error = $result['message'] ?? 'Unable to connect with Google authentication service.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Google Single Sign-On — Thread &amp; Tale Haute Couture</title>
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&display=swap" rel="stylesheet">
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
        .google-auth-box {
            background: #FFFFFF;
            border: 1px solid #E8DFD1;
            border-radius: 24px;
            box-shadow: 0 15px 45px rgba(45, 30, 18, 0.08);
            max-width: 440px;
            width: 100%;
            padding: 2.5rem 2rem;
            text-align: center;
            position: relative;
        }
        .google-logo-pill {
            width: 64px;
            height: 64px;
            border-radius: 20px;
            background: #FFFFFF;
            border: 1.5px solid #E8DFD1;
            box-shadow: 0 6px 18px rgba(0,0,0,0.06);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.25rem;
        }
        .google-auth-title {
            font-family: 'Playfair Display', Georgia, serif;
            font-size: 1.7rem;
            font-weight: 700;
            color: #1A120B;
            margin-bottom: 6px;
        }
        .google-auth-desc {
            font-size: 0.88rem;
            color: #796856;
            margin-bottom: 1.75rem;
            line-height: 1.5;
        }
        .form-group {
            text-align: left;
            margin-bottom: 1.25rem;
        }
        .form-label {
            display: block;
            font-size: 0.82rem;
            font-weight: 700;
            color: #1A120B;
            margin-bottom: 6px;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }
        .form-input {
            width: 100%;
            height: 48px;
            padding: 0 16px;
            border-radius: 12px;
            border: 1.5px solid #E8DFD1;
            font-size: 0.95rem;
            color: #1A120B;
            outline: none;
            transition: all 0.25s;
        }
        .form-input:focus {
            border-color: #B68620;
            box-shadow: 0 0 0 4px rgba(182, 134, 32, 0.12);
        }
        .btn-submit-google {
            width: 100%;
            height: 50px;
            background: linear-gradient(135deg, #1A120B 0%, #2D1E12 100%);
            color: #DFC79E;
            border: 1px solid #DFC79E;
            border-radius: 14px;
            font-size: 0.95rem;
            font-weight: 700;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            transition: all 0.25s;
            box-shadow: 0 6px 20px rgba(0,0,0,0.15);
        }
        .btn-submit-google:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.22);
        }
        .auth-alert-err {
            background: #FEF2F2;
            color: #991B1B;
            border: 1px solid #FECACA;
            border-radius: 10px;
            padding: 10px 14px;
            font-size: 0.85rem;
            margin-bottom: 1.25rem;
            text-align: left;
        }
        .back-link {
            display: inline-block;
            margin-top: 1.5rem;
            font-size: 0.85rem;
            color: #B68620;
            text-decoration: none;
            font-weight: 600;
        }
        .back-link:hover { text-decoration: underline; }
    </style>
</head>
<body>
    <div class="google-auth-box">
        <div class="google-logo-pill">
            <svg width="32" height="32" viewBox="0 0 24 24">
                <path fill="#4285F4" d="M22.56 12.25c0-.78-.07-1.53-.2-2.25H12v4.26h5.92c-.26 1.37-1.04 2.53-2.21 3.31v2.77h3.57c2.08-1.92 3.28-4.74 3.28-8.09z"/>
                <path fill="#34A853" d="M12 23c2.97 0 5.46-.98 7.28-2.66l-3.57-2.77c-.98.66-2.23 1.06-3.71 1.06-2.86 0-5.29-1.93-6.16-4.53H2.18v2.84C3.99 20.53 7.7 23 12 23z"/>
                <path fill="#FBBC05" d="M5.84 14.09c-.22-.66-.35-1.36-.35-2.09s.13-1.43.35-2.09V7.06H2.18C1.43 8.55 1 10.22 1 12s.43 3.45 1.18 4.94l2.85-2.22.81-.63z"/>
                <path fill="#EA4335" d="M12 5.38c1.62 0 3.06.56 4.21 1.64l3.15-3.15C17.45 2.09 14.97 1 12 1 7.7 1 3.99 3.47 2.18 7.06l3.66 2.84c.87-2.6 3.3-4.52 6.16-4.52z"/>
            </svg>
        </div>

        <h1 class="google-auth-title">Google Authentication</h1>
        <p class="google-auth-desc">Connect with your Google Account to receive a secure instant verification passcode.</p>

        <?php if (!empty($error)): ?>
            <div class="auth-alert-err">
                <i class="fas fa-exclamation-circle" style="margin-right: 6px;"></i>
                <?= htmlspecialchars($error) ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="">
            <div class="form-group">
                <label class="form-label">Google Account Email</label>
                <input type="email" name="email" class="form-input" required placeholder="name@gmail.com" autofocus value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
            </div>

            <div class="form-group">
                <label class="form-label">Your Full Name (Optional)</label>
                <input type="text" name="name" class="form-input" placeholder="e.g. Kunj Bosamiya" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>">
            </div>

            <button type="submit" class="btn-submit-google">
                <span>Continue &amp; Send Passcode</span>
                <i class="fas fa-arrow-right"></i>
            </button>
        </form>

        <a href="<?= base_url('client/index.php') ?>" class="back-link">&larr; Return to Thread &amp; Tale Atelier</a>
    </div>
</body>
</html>

