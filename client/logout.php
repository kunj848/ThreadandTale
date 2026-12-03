<?php
// ==============================================================================
// Thread & Tale Atelier — Client Sign-Out & Session Clearance
// ==============================================================================
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/services/UserAuthService.php';

// Destroy client user session & clear remember tokens
UserAuthService::logout();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Signed Out — Thread & Tale Atelier</title>
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= asset('assets/css/stylekart.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/animations.css') ?>">
    <style>
        body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            background: radial-gradient(circle at center, #1E140E 0%, #0A0604 100%);
            font-family: 'Montserrat', sans-serif;
            color: #FAF5EE;
        }
        .atelier-logout-card {
            background: rgba(255, 252, 247, 0.96);
            backdrop-filter: blur(24px);
            border: 1.5px solid rgba(229, 203, 153, 0.85);
            border-radius: 32px;
            padding: 3rem 2.5rem;
            max-width: 480px;
            width: 90%;
            text-align: center;
            box-shadow: 0 30px 80px rgba(18, 12, 8, 0.5), 0 0 50px rgba(182, 134, 32, 0.2);
            color: #1A120B;
            animation: fadeInScale 0.45s cubic-bezier(0.16, 1, 0.3, 1);
        }
        @keyframes fadeInScale {
            from { opacity: 0; transform: scale(0.92) translateY(20px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }
        .logout-icon-ring {
            width: 72px;
            height: 72px;
            border-radius: 50%;
            margin: 0 auto 1.5rem;
            background: linear-gradient(135deg, rgba(182, 134, 32, 0.15) 0%, rgba(197, 155, 39, 0.3) 100%);
            border: 2px solid #B68620;
            color: #B68620;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.8rem;
        }
        .logout-title {
            font-family: 'Cinzel', serif;
            font-size: 1.85rem;
            margin-bottom: 0.5rem;
            color: #1A120B;
        }
        .logout-subtitle {
            font-size: 0.92rem;
            color: #7A6958;
            line-height: 1.5;
            margin-bottom: 2rem;
        }
        .btn-gold {
            display: inline-block;
            background: linear-gradient(135deg, #B68620 0%, #C59B27 100%);
            color: #FFFFFF;
            padding: 0.9rem 2rem;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 700;
            font-size: 0.95rem;
            box-shadow: 0 6px 20px rgba(182, 134, 32, 0.35);
            transition: all 0.2s;
        }
        .btn-gold:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 25px rgba(182, 134, 32, 0.45);
        }
        .countdown-text {
            margin-top: 1.5rem;
            font-size: 0.85rem;
            color: #8C7866;
        }
    </style>
</head>
<body>
    <div class="atelier-logout-card">
        <div class="logout-icon-ring">
            <i class="fas fa-check"></i>
        </div>
        <h2 class="logout-title">Signed Out Successfully</h2>
        <p class="logout-subtitle">
            તમારું એકાઉન્ટ સુરક્ષિત રીતે સાઇન આઉટ થઈ ગયું છે. તમારી શોપિંગ બેગ અને પસંદગીઓ સુરક્ષિત રાખવામાં આવી છે.
        </p>
        <div>
            <a href="<?= base_url('client/index.php') ?>" class="btn-gold">
                <i class="fas fa-arrow-left"></i> Return to Storefront
            </a>
        </div>
        <div class="countdown-text">
            Redirecting to home in <span id="cd" style="font-weight:bold; color:#B68620;">3</span> seconds...
        </div>
    </div>

    <script>
        try {
            localStorage.removeItem('tt_user_email');
            localStorage.removeItem('tt_user_uid');
            localStorage.removeItem('tt_active_cart_user');
            localStorage.removeItem('tt_saved_credentials');
            localStorage.removeItem('tt_shopping_cart');
            localStorage.removeItem('tt_cart_checkout_data');
            sessionStorage.clear();
            document.cookie = "tt_user_rm=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
            document.cookie = "tt_user_active_email=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
        } catch(e) {}
        let s = 1;
        const cd = document.getElementById('cd');
        const timer = setInterval(() => {
            s--;
            if (cd) cd.textContent = s;
            if (s <= 0) {
                clearInterval(timer);
                window.location.href = "<?= base_url('client/index.php') ?>";
            }
        }, 1000);
    </script>
</body>
</html>

