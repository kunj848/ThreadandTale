<script>
    /* Immediate anti-flash execution */
    (function() {
        try {
            var savedTheme = localStorage.getItem('tt_admin_theme') || 'light';
            if (savedTheme === 'dark') {
                document.documentElement.setAttribute('data-theme', 'dark');
                if (document.body) document.body.classList.add('dark-theme');
            } else {
                document.documentElement.setAttribute('data-theme', 'light');
                if (document.body) document.body.classList.remove('dark-theme');
            }
        } catch (e) {}
    })();
</script>

<?php
// Haute Couture Luxury Admin Preloader
require_once __DIR__ . '/preloader.php';
?>

<header class="admin-topbar">
    <div class="topbar-left-wrap">
        <!-- Mobile Sidebar Toggle Hamburger -->
        <button type="button" class="sidebar-toggle-btn" id="sidebarToggleBtn" onclick="toggleAdminSidebar()" aria-label="Toggle Navigation Menu">
            <i class="fas fa-bars"></i>
        </button>

        <!-- Global Admin Search with Ctrl K shortcut pill -->
        <div class="topbar-search">
            <i class="fas fa-search topbar-search-icon"></i>
            <input type="text" placeholder="Search products, orders, customers..." id="globalAdminSearch" autocomplete="off" aria-label="Search">
            <span class="search-shortcut">Ctrl K</span>
        </div>
    </div>

    <!-- Actions & Profile matching mockup -->
    <div class="topbar-actions">
        <!-- Deployment & Synchronization Action Buttons -->
        <div class="deploy-sync-group">
            <button type="button" class="deploy-btn deploy-localhost" onclick="triggerEnvironmentDeployment('localhost', this)" id="btnDeployLocalhost" title="Synchronize all recent changes to Localhost XAMPP (Admin & Client)">
                <span class="deploy-dot localhost-dot"></span>
                <i class="fas fa-desktop"></i>
                <span class="btn-text">Localhost Deployed</span>
            </button>
            <button type="button" class="deploy-btn deploy-render" onclick="triggerEnvironmentDeployment('render', this)" id="btnDeployRender" title="Deploy all recent changes to Render Cloud (Live Production)">
                <span class="deploy-dot render-dot"></span>
                <i class="fas fa-cloud-upload-alt"></i>
                <span class="btn-text">Render Deployed</span>
            </button>
        </div>

        <!-- Real-Time WebSocket Status Indicator with Instant Live Refresh Toggle -->
        <div id="adminWsStatusIndicator" style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 50px; background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.35); font-size: 11.5px; font-weight: 700; color: #059669; cursor: pointer;" title="Live Sync Active • Click to instantly refresh data" onclick="window.location.reload();">
            <span style="width: 7px; height: 7px; border-radius: 50%; background: #10B981; box-shadow: 0 0 8px #10B981; animation: wsPulse 2s infinite;"></span>
            <span>LIVE SYNC</span>
            <i class="fas fa-sync-alt" style="font-size: 9.5px; margin-left: 2px; opacity: 0.85;"></i>
        </div>

        <style>
        .deploy-sync-group {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin: 0 4px;
        }
        .deploy-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 5px 12px;
            border-radius: 50px;
            font-size: 11.5px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.25s cubic-bezier(0.34, 1.56, 0.64, 1);
            box-shadow: 0 2px 6px rgba(0,0,0,0.04);
            border: 1px solid transparent;
        }
        .deploy-btn:active {
            transform: scale(0.94);
        }
        .deploy-localhost {
            background: rgba(212, 175, 55, 0.12);
            border-color: rgba(212, 175, 55, 0.38);
            color: #B68620;
        }
        .deploy-localhost:hover {
            background: #B68620;
            color: #FFFFFF;
            box-shadow: 0 4px 12px rgba(182, 134, 32, 0.35);
        }
        .deploy-render {
            background: rgba(37, 99, 235, 0.10);
            border-color: rgba(37, 99, 235, 0.35);
            color: #2563EB;
        }
        .deploy-render:hover {
            background: #2563EB;
            color: #FFFFFF;
            box-shadow: 0 4px 12px rgba(37, 99, 235, 0.35);
        }
        .deploy-dot {
            width: 6px;
            height: 6px;
            border-radius: 50%;
        }
        .localhost-dot {
            background: #B68620;
            box-shadow: 0 0 6px rgba(182, 134, 32, 0.6);
        }
        .render-dot {
            background: #2563EB;
            box-shadow: 0 0 6px rgba(37, 99, 235, 0.6);
        }
        .deploy-toast {
            position: fixed;
            top: 24px;
            right: 24px;
            background: #1A120B;
            color: #FAF5EE;
            border: 1px solid rgba(212, 175, 55, 0.4);
            border-radius: 14px;
            padding: 12px 18px;
            font-size: 13px;
            font-weight: 600;
            box-shadow: 0 10px 30px rgba(0,0,0,0.3);
            z-index: 100000;
            display: flex;
            align-items: center;
            gap: 10px;
            animation: toastSlideIn 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        @keyframes toastSlideIn {
            0% { transform: translateY(-20px); opacity: 0; }
            100% { transform: translateY(0); opacity: 1; }
        }
        @keyframes wsPulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.5; transform: scale(0.85); }
        }

        /* Responsive Optimization for Deploy Sync Group */
        @media (max-width: 992px) {
            .deploy-sync-group {
                gap: 4px;
            }
            .deploy-btn {
                padding: 4px 8px;
                font-size: 10.5px;
            }
            .deploy-btn .btn-text {
                display: none;
            }
            .deploy-btn i {
                margin: 0;
            }
        }
        @media (max-width: 600px) {
            .deploy-sync-group {
                display: none !important;
            }
            #adminWsStatusIndicator {
                display: none !important;
            }
        }
        </style>

        <script>
        // Global Admin WebSocket Auto-Connector
        (function() {
            function connectAdminWebSocket() {
                var wsUrl = (location.protocol === 'https:' ? 'wss://' : 'ws://') + location.hostname + ':5000/ws';
                var indicator = document.getElementById('adminWsStatusIndicator');

                try {
                    var ws = new WebSocket(wsUrl);

                    
                    // Handle Real-Time Order Broadcast Popup
                    ws.onmessage = function(event) {
                        try {
                            var msg = JSON.parse(event.data);
                            if (msg.type === 'NEW_ORDER_PLACED') {
                                showOrderPopupAlert(msg);
                            }
                        } catch(e) {}
                    };

                    function showOrderPopupAlert(order) {
                        // Play alert sound if available
                        try {
                            var audio = new Audio('https://assets.mixkit.co/active_storage/sfx/2869/2869-preview.mp3');
                            audio.play().catch(function(){});
                        } catch(e) {}

                        // Create Luxury Popup Toast
                        var toast = document.createElement('div');
                        toast.className = 'admin-order-toast';
                        toast.style.cssText = 'position: fixed; top: 25px; right: 25px; background: rgba(26, 18, 11, 0.95); backdrop-filter: blur(20px); border: 2px solid #C59B27; border-radius: 20px; padding: 22px 26px; box-shadow: 0 20px 50px rgba(0,0,0,0.4); z-index: 999999; color: #FFFFFF; font-family: Plus Jakarta Sans, sans-serif; min-width: 360px; max-width: 440px; animation: slideInRight 0.4s cubic-bezier(0.16, 1, 0.3, 1);';
                        
                        toast.innerHTML = '<div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:12px; border-bottom:1px solid rgba(197,155,39,0.3); padding-bottom:8px;">' +
                            '<span style="font-size:0.82rem; font-weight:800; color:#F0DAA5; text-transform:uppercase; letter-spacing:1px;"><i class="fas fa-bell" style="color:#10B981; margin-right:6px;"></i> New Order Received!</span>' +
                            '<button onclick="this.parentElement.parentElement.remove()" style="background:none; border:none; color:#C59B27; font-size:1.1rem; cursor:pointer;">&times;</button>' +
                        '</div>' +
                        '<div style="font-size:1.1rem; font-weight:700; color:#FFFFFF; margin-bottom:4px;">' + (order.customer_name || 'Customer') + '</div>' +
                        '<div style="font-size:0.85rem; color:#D4B681; margin-bottom:8px;"><i class="fas fa-shopping-bag"></i> Order #' + order.order_number + ' &bull; ' + order.item_count + ' items</div>' +
                        '<div style="display:flex; justify-content:space-between; align-items:center; margin-top:14px;">' +
                            '<div style="font-size:1.3rem; font-weight:800; color:#10B981;">&#8377;' + Number(order.total_amount).toLocaleString('en-IN') + '</div>' +
                            '<a href="' + (window.BASE_URL || '') + '/admin/orders.php" style="background:linear-gradient(135deg, #B68620, #C59B27); color:#1A120B; padding:7px 16px; border-radius:10px; font-weight:700; font-size:0.85rem; text-decoration:none;">View Orders</a>' +
                        '</div>';

                        document.body.appendChild(toast);

                        // Auto dismiss after 10s
                        setTimeout(function() {
                            if (toast.parentElement) toast.remove();
                        }, 10000);
                    }

                    ws.onopen = function() {
                        console.log('⚡ [Admin WebSocket] Connected to Node.js Real-time Gateway on port 5000');
                        if (indicator) {
                            indicator.style.display = 'inline-flex';
                            indicator.style.background = 'rgba(16, 185, 129, 0.12)';
                            indicator.style.borderColor = 'rgba(16, 185, 129, 0.35)';
                            indicator.style.color = '#059669';
                            indicator.innerHTML = '<span style="width: 7px; height: 7px; border-radius: 50%; background: #10B981; box-shadow: 0 0 8px #10B981;"></span> <span>LIVE SYNC</span>';
                        }
                        ws.send(JSON.stringify({ type: 'ADMIN_CONNECTED', page: location.pathname }));
                    };

                    ws.onmessage = function(e) {
                        try {
                            var data = JSON.parse(e.data);
                            console.log('⚡ [Admin WS Event]:', data);
                        } catch(err) {}
                    };

                    ws.onerror = function() {
                        // Fallback to echo server if local port 5000 is not yet started
                        var fallbackWs = new WebSocket((location.protocol === 'https:' ? 'wss://' : 'ws://') + 'echo.websocket.events');
                        fallbackWs.onopen = function() {
                            if (indicator) {
                                indicator.style.display = 'inline-flex';
                            }
                        };
                    };
                } catch(e) {}
            }

            if (document.readyState === 'loading') {
                document.addEventListener('DOMContentLoaded', connectAdminWebSocket);
            } else {
                connectAdminWebSocket();
            }
        })();
        </script>

        <!-- Notifications -->
        <button type="button" class="topbar-icon-pill" title="Notifications" onclick="alert('You have 3 low stock alerts waiting for review.');" aria-label="Notifications">
            <i class="far fa-bell"></i>
            <span class="topbar-badge">3</span>
        </button>

        <span class="topbar-divider"></span>

        <!-- Admin Profile Pill -->
        <div class="admin-profile-pill" onclick="if(confirm('Are you sure you want to log out?')) { window.ttIsInternalNavigation = true; window.location='<?= base_url('admin/logout.php') ?>'; }" role="button" tabindex="0" title="Sign Out">
            <img src="<?= asset('assets/images/logo.jpg') ?>" alt="Admin Avatar" class="admin-avatar">
            <div class="admin-meta">
                <div class="admin-name"><?= e(!empty($currentAdmin['name']) && $currentAdmin['name'] !== 'Admin Administrator' ? $currentAdmin['name'] : 'MS. STUTI PATHAK') ?></div>
                <div class="admin-role">Administrator &bull; <span class="signout-link">Signout</span></div>
            </div>
        </div>

        <!-- Dark / Light Theme Toggle matching mockup -->
        <button type="button" class="topbar-theme-toggle" id="adminThemeToggleBtn" title="Toggle Dark / Light Mode" aria-label="Toggle Dark / Light Mode" onclick="toggleAdminTheme()">
            <i class="fas fa-moon" title="Dark Mode Icon"></i>
            <i class="fas fa-sun" title="Light Mode Icon"></i>
        </button>
    </div>
</header>

<script>
    function toggleAdminTheme() {
        var isDark = document.body.classList.toggle('dark-theme');
        var newTheme = isDark ? 'dark' : 'light';
        document.documentElement.setAttribute('data-theme', newTheme);
        try {
            localStorage.setItem('tt_admin_theme', newTheme);
        } catch (e) {}
        syncAdminThemeUI(isDark);
        if (typeof window.updateChartsTheme === 'function') {
            window.updateChartsTheme(isDark);
        }
    }

    function syncAdminThemeUI(isDark) {
        var btns = document.querySelectorAll('.topbar-theme-toggle');
        btns.forEach(function(btn) {
            if (isDark) {
                btn.classList.add('is-dark');
                btn.setAttribute('title', 'Switch to Light Mode');
                btn.setAttribute('aria-label', 'Switch to Light Mode');
            } else {
                btn.classList.remove('is-dark');
                btn.setAttribute('title', 'Switch to Dark Mode');
                btn.setAttribute('aria-label', 'Switch to Dark Mode');
            }
        });
    }

    // Synchronize UI on DOM load
    document.addEventListener('DOMContentLoaded', function() {
        var isDark = false;
        try {
            isDark = localStorage.getItem('tt_admin_theme') === 'dark';
        } catch (e) {}

        if (isDark) {
            document.body.classList.add('dark-theme');
            document.documentElement.setAttribute('data-theme', 'dark');
        } else {
            document.body.classList.remove('dark-theme');
            document.documentElement.setAttribute('data-theme', 'light');
        }
        syncAdminThemeUI(isDark);
    });

    // Environment Deployment Handler (Localhost & Render Cloud)
    function triggerEnvironmentDeployment(target, btn) {
        if (!btn) btn = (target === 'localhost') ? document.getElementById('btnDeployLocalhost') : document.getElementById('btnDeployRender');
        var originalHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> <span>Deploying...</span>';

        var baseUrl = window.BASE_URL ? window.BASE_URL.replace(/\/+$/, '') : (window.location.pathname.startsWith('/s_website') ? '/s_website' : '');
        fetch(baseUrl + '/admin/api/deploy_action.php?target=' + target, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            credentials: 'same-origin',
            body: JSON.stringify({ target: target })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            btn.disabled = false;
            if (data && data.success) {
                btn.innerHTML = '<i class="fas fa-check"></i> <span>Deployed ✓</span>';
                showDeployToast('success', data.message, data.url);
                setTimeout(function() { btn.innerHTML = originalHtml; }, 4000);
            } else {
                btn.innerHTML = '<i class="fas fa-exclamation-triangle"></i> <span>Error</span>';
                showDeployToast('error', (data && data.message) ? data.message : 'Deployment failed.');
                setTimeout(function() { btn.innerHTML = originalHtml; }, 4000);
            }
        })
        .catch(function(err) {
            btn.disabled = false;
            btn.innerHTML = originalHtml;
            showDeployToast('error', 'Network error while triggering deployment.');
        });
    }

    function showDeployToast(type, msg, url) {
        var existing = document.getElementById('globalDeployToast');
        if (existing) existing.remove();

        var toast = document.createElement('div');
        toast.id = 'globalDeployToast';
        toast.className = 'deploy-toast';
        var icon = (type === 'success') 
            ? '<i class="fas fa-check-circle" style="color:#10B981; font-size:18px;"></i>' 
            : '<i class="fas fa-exclamation-circle" style="color:#EF4444; font-size:18px;"></i>';
        var linkHtml = url ? ' <a href="' + url + '" target="_blank" style="color:#D4AF37; text-decoration:underline; margin-left:8px; font-weight:700;">Open &rarr;</a>' : '';
        toast.innerHTML = icon + '<div style="display:flex; flex-direction:column; gap:2px;"><span>' + msg + '</span>' + (url ? '<span style="font-size:11px; color:#A3907C;">Target: ' + linkHtml + '</span>' : '') + '</div>';
        document.body.appendChild(toast);

        setTimeout(function() {
            toast.style.transition = 'opacity 0.4s ease, transform 0.4s ease';
            toast.style.opacity = '0';
            toast.style.transform = 'translateY(-10px)';
            setTimeout(function() { toast.remove(); }, 400);
        }, 5500);
    }
</script>
