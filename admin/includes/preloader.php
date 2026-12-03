<!-- ==============================================================================
     Thread & Tale - Admin Atelier Luxury Preloader & Cold-Start Guard
     ============================================================================== -->
<div id="ttAdminPreloader" class="tt-admin-preloader" aria-hidden="true">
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
            <div class="tt-brand-sub">ATELIER EXECUTIVE &bull; ADMIN DASHBOARD</div>
        </div>

        <!-- Shimmering Gold Progress Meter & Status -->
        <div class="tt-preloader-meter">
            <div class="tt-meter-track">
                <div class="tt-meter-bar"></div>
            </div>
            <div class="tt-preloader-status" id="ttAdminPreloaderStatus">Loading Atelier Workspace...</div>
        </div>
    </div>
</div>

<style>
.tt-admin-preloader {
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
    transition: opacity 0.45s cubic-bezier(0.4, 0, 0.2, 1), visibility 0.45s;
    user-select: none;
    -webkit-user-select: none;
}
.tt-admin-preloader.fade-out {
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
    width: 105px;
    height: 105px;
    display: flex;
    align-items: center;
    justify-content: center;
    margin-bottom: 22px;
}
.tt-preloader-logo {
    width: 78px;
    height: 78px;
    border-radius: 50%;
    object-fit: cover;
    box-shadow: 0 0 35px rgba(212, 175, 55, 0.45);
    border: 2px solid #D4AF37;
    z-index: 2;
    animation: ttAdminLogoPulse 3s ease-in-out infinite;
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
    animation: ttAdminSpinClockwise 1.6s linear infinite;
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
    animation: ttAdminSpinCounter 3.2s linear infinite;
}
.tt-ring-pulse {
    position: absolute;
    width: 100%;
    height: 100%;
    border-radius: 50%;
    background: radial-gradient(circle, rgba(212, 175, 55, 0.25) 0%, transparent 70%);
    animation: ttAdminAuraGlow 2s ease-in-out infinite;
}
.tt-brand-title {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 25px;
    font-weight: 700;
    letter-spacing: 5px;
    color: #F8F4E8;
    margin: 0 0 6px 0;
    text-shadow: 0 2px 10px rgba(0,0,0,0.6), 0 0 20px rgba(212,175,55,0.3);
}
.tt-brand-sub {
    font-family: 'Montserrat', sans-serif;
    font-size: 10px;
    font-weight: 600;
    letter-spacing: 3px;
    color: #D4AF37;
    margin-bottom: 24px;
    text-transform: uppercase;
}
.tt-preloader-meter {
    width: 210px;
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
    animation: ttAdminMeterShimmer 1.5s cubic-bezier(0.4, 0, 0.2, 1) infinite;
}
.tt-preloader-status {
    font-family: 'Montserrat', sans-serif;
    font-size: 11px;
    color: rgba(248, 244, 232, 0.65);
    letter-spacing: 1px;
    animation: ttAdminStatusFade 2s ease-in-out infinite alternate;
}

@keyframes ttAdminSpinClockwise {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(360deg); }
}
@keyframes ttAdminSpinCounter {
    0% { transform: rotate(0deg); }
    100% { transform: rotate(-360deg); }
}
@keyframes ttAdminLogoPulse {
    0%, 100% { transform: scale(1); }
    50% { transform: scale(1.04); }
}
@keyframes ttAdminAuraGlow {
    0%, 100% { opacity: 0.4; transform: scale(0.95); }
    50% { opacity: 0.9; transform: scale(1.15); }
}
@keyframes ttAdminMeterShimmer {
    0% { left: -45%; }
    50% { left: 40%; width: 60%; }
    100% { left: 100%; width: 30%; }
}
@keyframes ttAdminStatusFade {
    0% { opacity: 0.5; }
    100% { opacity: 0.95; }
}
</style>

<script>
(function() {
    var dismissed = false;
    function dismissAdminPreloader() {
        if (dismissed) return;
        dismissed = true;
        var preloader = document.getElementById('ttAdminPreloader');
        if (!preloader) return;
        preloader.style.pointerEvents = 'none';
        preloader.classList.add('fade-out');
        setTimeout(function() {
            if (preloader.parentNode) preloader.parentNode.removeChild(preloader);
        }, 420);
    }

    if (document.readyState !== 'loading') {
        setTimeout(dismissAdminPreloader, 120);
    } else {
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(dismissAdminPreloader, 120);
        });
        window.addEventListener('load', dismissAdminPreloader);
    }
    // Hard fail-safe so dashboard is never blocked by slow external CDN resources
    setTimeout(dismissAdminPreloader, 550);
})();
</script>

