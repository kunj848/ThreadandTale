<?php
// ==============================================================================
// Thread & Tale - Enterprise Desktop Application Download & Installation Portal
// Endpoint: /admin/desktop-app.php
// ==============================================================================

require_once __DIR__ . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/config/app.php';

$currentPage = 'desktop-app';
$installerUrl = base_url('downloads/Thread_and_Tale_Admin_Desktop_Setup.exe');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Download Desktop Software â€” Thread &amp; Tale Haute Couture</title>
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
    <style>
        .download-hero-card {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.95) 0%, rgba(248, 242, 233, 0.98) 100%);
            border: 1.5px solid rgba(197, 160, 89, 0.35);
            border-radius: 24px;
            padding: 3rem 2.5rem;
            text-align: center;
            box-shadow: 0 15px 40px rgba(45, 30, 18, 0.08);
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }

        .download-monogram {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            background: #1C140E;
            border: 2.5px solid #C5A059;
            box-shadow: 0 0 25px rgba(212, 175, 55, 0.4);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.25rem;
        }

        .download-monogram img {
            width: 74px;
            height: 74px;
            border-radius: 50%;
            object-fit: cover;
        }

        .software-title {
            font-family: 'Playfair Display', serif;
            font-size: 2.3rem;
            font-weight: 700;
            color: #2D1E12;
            margin: 0 0 0.5rem;
        }

        .software-sub {
            color: #7D6B58;
            font-size: 1.05rem;
            max-width: 650px;
            margin: 0 auto 2rem;
            line-height: 1.6;
        }

        .btn-download-exe {
            display: inline-flex;
            align-items: center;
            gap: 12px;
            background: linear-gradient(135deg, #ECC880 0%, #C5A059 50%, #9B783E 100%);
            color: #120D08 !important;
            font-weight: 800;
            font-size: 1.15rem;
            padding: 1.1rem 2.75rem;
            border-radius: 50px;
            text-decoration: none;
            box-shadow: 0 10px 30px rgba(197, 160, 89, 0.45);
            transition: all 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            border: none;
            cursor: pointer;
        }

        .btn-download-exe:hover {
            transform: translateY(-3px) scale(1.02);
            box-shadow: 0 15px 45px rgba(197, 160, 89, 0.6);
        }

        .feature-grid-3 {
            display: grid;
            grid-template-columns: repeat(3, 1fr);
            gap: 1.5rem;
            margin-bottom: 2rem;
        }

        @media (max-width: 900px) {
            .feature-grid-3 {
                grid-template-columns: 1fr;
            }
        }

        .feature-box {
            background: #FFFFFF;
            border: 1.5px solid rgba(197, 160, 89, 0.25);
            border-radius: 18px;
            padding: 1.75rem;
            box-shadow: 0 8px 25px rgba(45, 30, 18, 0.05);
            text-align: left;
        }

        .feature-icon-circle {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            background: rgba(212, 175, 55, 0.15);
            color: #B68620;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.35rem;
            margin-bottom: 1rem;
        }

        .feature-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.2rem;
            color: #2D1E12;
            margin-bottom: 0.5rem;
        }

        .feature-desc {
            font-size: 0.88rem;
            color: #7D6B58;
            line-height: 1.5;
            margin: 0;
        }
    </style>
</head>
<body class="admin-body">

    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <div class="admin-main">
        <?php require_once __DIR__ . '/includes/topbar.php'; ?>

        <main class="admin-content" style="padding-top: 1.5rem;">
            <!-- Hero Download Card -->
            <div class="download-hero-card">
                <div class="download-monogram">
                    <img src="<?= asset('assets/images/logo.jpg') ?>" alt="Thread &amp; Tale">
                </div>
                <h1 class="software-title">Thread &amp; Tale Desktop Software</h1>
                <p class="software-sub">
                    The official standalone Windows desktop application for Thread &amp; Tale Haute Couture. Install on any Windows laptop or computer to manage inventory, sales, orders, and AI Copilot without using a web browser.
                </p>

                <div>
                    <a href="<?= $installerUrl ?>" class="btn-download-exe" download>
                        <i class="fas fa-download"></i> Download Windows Software (.exe)
                    </a>
                </div>

                <div style="margin-top: 1.25rem; font-size: 0.85rem; color: #8C7B6B;">
                    <i class="fab fa-windows" style="color: #0078D4;"></i> Version 1.0.0 &bull; Windows 10 &amp; 11 (64-Bit) &bull; Size: ~73.4 MB
                </div>
            </div>

            <!-- Features -->
            <div class="feature-grid-3">
                <div class="feature-box">
                    <div class="feature-icon-circle">
                        <i class="fas fa-desktop"></i>
                    </div>
                    <div class="feature-title">Standalone Desktop Experience</div>
                    <p class="feature-desc">
                        Runs directly on Windows with dedicated window controls, hotkeys, and no browser tabs or search bar distractions.
                    </p>
                </div>

                <div class="feature-box">
                    <div class="feature-icon-circle">
                        <i class="fas fa-network-wired"></i>
                    </div>
                    <div class="feature-title">Dual-Mode Cloud &amp; Local</div>
                    <p class="feature-desc">
                        Connects automatically to your local XAMPP Apache when on your main machine, or switches seamlessly to live Cloud Production on other PCs.
                    </p>
                </div>

                <div class="feature-box">
                    <div class="feature-icon-circle">
                        <i class="fas fa-shield-alt"></i>
                    </div>
                    <div class="feature-title">Enterprise Security Ready</div>
                    <p class="feature-desc">
                        Integrated with 2-Factor OTP verification, real-time MongoDB Atlas synchronization, and offline resilience safeguards.
                    </p>
                </div>
            </div>
        </main>
    </div>
</body>
</html>

