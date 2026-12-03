<!-- ==============================================================================
     Thread & Tale - Haute Couture Atelier Preloader & Cold-Start Guard
     Replaces generic host loading screens with branded luxury 3D experience
     ============================================================================== -->
<div id="ttAtelierPreloader" class="tt-atelier-preloader" aria-hidden="true">
    <div class="tt-preloader-content">
        <!-- Dual Glowing Spinning Halo Rings with Brand Emblem -->
        <div class="tt-preloader-emblem-wrap">
            <div class="tt-ring-outer"></div>
            <div class="tt-ring-inner"></div>
            <div class="tt-ring-pulse"></div>
            <img src="<?= asset('assets/images/logo.jpg') ?>" alt="Thread & Tale Luxury Atelier" class="tt-preloader-logo">
        </div>

        <!-- Luxury Brand Typography -->
        <div class="tt-preloader-brand">
            <h1 class="tt-brand-title">THREAD &amp; TALE</h1>
            <div class="tt-brand-sub">ATELIER COUTURE &bull; FASHION REDEFINED</div>
        </div>

        <!-- Shimmering Gold Progress Meter & Status -->
        <div class="tt-preloader-meter">
            <div class="tt-meter-track">
                <div class="tt-meter-bar"></div>
            </div>
            <div class="tt-preloader-status" id="ttPreloaderStatusText">Curating Bespoke Designs...</div>
        </div>
    </div>
</div>

<style>
.tt-atelier-preloader {
    position: fixed;
    top: 0;
    left: 0;
    width: 100vw;
    height: 100vh;
    z-index: 99999999;
    display: flex;
    align-items: center;
    justify-content: center;
    background: radial-gradient(circle at center, #1E1712 0%, #0A0806 100%);
    opacity: 1;
    visibility: visible;
    transition: opacity 0.5s cubic-bezier(0.4, 0, 0.2, 1), visibility 0.5s;
    user-select: none;
    -webkit-user-select: none;
}
.tt-atelier-preloader.fade-out {
    opacity: 0;
    visibility: hidden;
    pointer-events: none;
}
.tt-preloader-content {
    display: flex;
    flex-direction: column;
    align-items: center;
    text-align: center;
    padding: 20px;
    max-width: 440px;
}
.tt-preloader-emblem-wrap {
    position: relative;
    width: 110px;
    height: 110px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 24px;
}
.tt-preloader-logo {
    width: 82px;
    height: 82px;
    border-radius: 50%;
    object-fit: cover;
    box-shadow: 0 0 35px rgba(212, 175, 55, 0.45);
    border: 2px solid #D4AF37;
    z-index: 2;
    animation: ttLogoPulse 3s ease-in-out infinite;
}
.tt-ring-outer {
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    border-radius: 50%;
    border: 2.5px solid transparent;
    border-top-color: #D4AF37;
    border-right-color: #F3E5AB;
    animation: ttSpinClockwise 1.6s linear infinite;
    box-shadow: 0 0 15px rgba(212, 175, 55, 0.3);
}
.tt-ring-inner {
    position: absolute;
    top: 6px;
    left: 6px;
    width: calc(100% - 12px);
    height: calc(100% - 12px);
    border-radius: 50%;
    border: 2px dashed rgba(212, 175, 55, 0.6);
    animation: ttSpinCounter 3.2s linear infinite;
}
.tt-ring-pulse {
    position: absolute;
    width: 100%;
    height: 100%;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(212, 175, 55, 0.25) 0%, transparent 70%);
    animation: ttAuraGlow 2s ease-in-out infinite;
}
.tt-brand-title {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 26px;
    font-weight: 700;
    letter-spacing: 5px;
    color: #F8F4E8;
    margin: 0 0 6px 0;
    text-shadow: 0 2px 10px rgba(0,0,0,0.6), 0 0 20px rgba(212,175,55,0.3);
}
.tt-brand-sub {
    font-family: 'Montserrat', sans-serif;
    font-size: 10.5px;
    font-weight: 600;
    letter-spacing: 3px;
    color: #D4AF37;
    margin-bottom: 26px;
    text-transform: uppercase;
}
.tt-preloader-meter {
    width: 220px;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 10px;
}
.tt-meter-track {
    width: 100%;
    height: 3px;
    background: rgba(255, 255, 255, 0.08);
    border-radius: 3px;
    overflow: hidden;
    position: relative;
    border: 1px solid rgba(212, 175, 55, 0.2);
}
.tt-meter-bar {
    position: absolute;
    top: 0;
    left: 0;
    height: 100%;
    width: 45%;
    background: linear-gradient(90deg, #B68620, #F3E5AB, #D4AF37);
    border-radius: 3px;
    box-shadow: 0 0 10px #D4AF37;
    animation: ttMeterShimmer 1.5s cubic-bezier(0.4, 0, 0.2, 1) infinite;
}
.tt-preloader-status {
    font-family: 'Montserrat', sans-serif;
    font-size: 11px;
    color: rgba(248, 244, 232, 0.65);
    letter-spacing: 1px;
    animation: ttStatusFade 2s ease-in-out infinite alternate;
}

@keyframes ttSpinClockwise {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
@keyframes ttSpinCounter {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(-360deg); }
}
@keyframes ttLogoPulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.04); }
}
@keyframes ttAuraGlow {
    0%, 100% { opacity: 0.4; transform: scale(0.95); }
    50% { opacity: 0.9; transform: scale(1.15); }
}
@keyframes ttMeterShimmer {
    0% { left: -45%; }
    50% { left: 40%; width: 60%; }
    100% { left: 100%; width: 30%; }
}
@keyframes ttStatusFade {
    0% { opacity: 0.5; }
    100% { opacity: 0.95; }
}
</style>

<script>
(function() {
    function dismissPreloader() {
        var preloader = document.getElementById('ttAtelierPreloader');
        if (!preloader) return;
        preloader.classList.add('fade-out');
        setTimeout(function() {
            if (preloader.parentNode) preloader.parentNode.removeChild(preloader);
        }, 180);
    }

    if (document.readyState === 'interactive' || document.readyState === 'complete') {
        dismissPreloader();
    } else {
        document.addEventListener('DOMContentLoaded', dismissPreloader);
        window.addEventListener('load', dismissPreloader);
        setTimeout(dismissPreloader, 350);
    }

    // Keep-Alive Background Heartbeat (every 5 minutes)
    // Ensures Render instance never sleeps while users or admins have pages open
    try {
        setInterval(function() {
            var pingUrl = (window.BASE_URL ? window.BASE_URL.replace(/\/+$/, '') : '') + '/api/v1/keepalive.php';
            fetch(pingUrl, { method: 'GET', cache: 'no-store' }).catch(function(){});
        }, 300000);
    } catch(e) {}
})();
</script>

