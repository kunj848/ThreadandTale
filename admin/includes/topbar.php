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
