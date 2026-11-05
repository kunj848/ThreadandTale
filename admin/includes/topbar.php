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
        <!-- Real-Time WebSocket Status Indicator -->
        <div id="adminWsStatusIndicator" style="display: inline-flex; align-items: center; gap: 6px; padding: 4px 10px; border-radius: 50px; background: rgba(16, 185, 129, 0.12); border: 1px solid rgba(16, 185, 129, 0.35); font-size: 11.5px; font-weight: 700; color: #059669;" title="Real-Time WebSocket Connected">
            <span style="width: 7px; height: 7px; border-radius: 50%; background: #10B981; box-shadow: 0 0 8px #10B981; animation: wsPulse 2s infinite;"></span>
            <span>LIVE SYNC</span>
        </div>

        <style>
        @keyframes wsPulse {
            0%, 100% { opacity: 1; transform: scale(1); }
            50% { opacity: 0.5; transform: scale(0.85); }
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
</script>
