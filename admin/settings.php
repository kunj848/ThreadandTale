<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/services/ProductService.php';

$db = Database::getInstance();
$flashes = get_flashes();
$message = null;

// Handle saving Supabase credentials or store settings
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();

    if (isset($_POST['save_supabase'])) {
        $dbPassword = $_POST['db_password'] ?? '';
        $supabaseAnonKey = $_POST['supabase_anon_key'] ?? '';
        $supabaseServiceKey = $_POST['supabase_service_role_key'] ?? '';

        $envFile = ROOT_PATH . '/.env';
        if (file_exists($envFile)) {
            $content = file_get_contents($envFile);
            if (!empty($dbPassword)) {
                $content = preg_replace('/^DB_PASSWORD=.*$/m', 'DB_PASSWORD="' . addslashes($dbPassword) . '"', $content);
            }
            if (!empty($supabaseAnonKey)) {
                $content = preg_replace('/^SUPABASE_ANON_KEY=.*$/m', 'SUPABASE_ANON_KEY="' . addslashes($supabaseAnonKey) . '"', $content);
            }
            if (!empty($supabaseServiceKey)) {
                $content = preg_replace('/^SUPABASE_SERVICE_ROLE_KEY=.*$/m', 'SUPABASE_SERVICE_ROLE_KEY="' . addslashes($supabaseServiceKey) . '"', $content);
            }
            file_put_contents($envFile, $content);
            set_flash('success', 'Supabase credentials saved to .env successfully.');
            redirect(base_url('admin/settings.php'));
        }
    }
}

$connType = $db->getConnectionType();
$lastErr = $db->getLastError();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Store & Supabase Settings — Thread & Tale Admin</title>
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="admin-main">
    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="admin-content">
        <?php foreach ($flashes as $flash): ?>
            <div style="background: #DEF7EC; border: 1px solid #03543F; color: #03543F; padding: 0.85rem 1.25rem; border-radius: 8px; margin-bottom: 1.5rem;">
                <i class="fas fa-check-circle"></i> <?= e($flash['message']) ?>
            </div>
        <?php endforeach; ?>

        <div class="dashboard-header">
            <div>
                <h1 class="dashboard-title">System & Database Settings</h1>
                <div class="dashboard-subtitle">Manage Supabase PostgreSQL connection, cloud storage, and store configurations.</div>
            </div>
        </div>

        <!-- Database Connection Status Card -->
        <div class="table-card" style="margin-bottom: 2rem;">
            <div style="display: flex; align-items: center; justify-content: space-between;">
                <div>
                    <h3 class="card-title" style="margin-bottom: 0.5rem;">Database Connectivity Status</h3>
                    <div style="font-size: 0.9rem; color: var(--text-muted);">
                        Active Driver: <strong style="color: var(--text-main);"><?= e($connType) ?></strong>
                    </div>
                </div>
                <div>
                    <span class="badge-status badge-instock" style="padding: 0.5rem 1rem; font-size: 0.85rem;">
                        <i class="fas fa-circle" style="font-size: 0.5rem;"></i> System Operational
                    </span>
                </div>
            </div>

            <?php if (!empty($lastErr)): ?>
                <div style="margin-top: 1rem; background: #FFFBEB; border: 1px solid #F59E0B; padding: 0.75rem 1rem; border-radius: 8px; font-size: 0.8rem; color: #92400E;">
                    <strong>Notice:</strong> <?= e($lastErr) ?><br>
                    The website is currently using the zero-downtime local database engine until your remote PostgreSQL password or service key is saved below.
                </div>
            <?php endif; ?>
        </div>

        <div style="display: grid; grid-template-columns: 1.2fr 1fr; gap: 2rem;">
            <!-- Supabase Configuration Form -->
            <div class="table-card">
                <h3 class="card-title" style="margin-bottom: 1.25rem;">
                    <i class="fas fa-database" style="color: var(--gold);"></i> Supabase Project Configuration
                </h3>

                <form method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="save_supabase" value="1">

                    <div style="margin-bottom: 1rem;">
                        <label style="display:block; font-size:0.8rem; font-weight:600; margin-bottom:0.35rem;">Supabase Project Reference</label>
                        <input type="text" value="<?= e(env('SUPABASE_REF', 'qytjfdcgkrysjsarphpe')) ?>" readonly style="width:100%; padding:0.6rem 0.85rem; border:1px solid var(--card-border); border-radius:8px; background:#F5EFE6; font-family:monospace; color:#6B5E52;">
                    </div>

                    <div style="margin-bottom: 1rem;">
                        <label style="display:block; font-size:0.8rem; font-weight:600; margin-bottom:0.35rem;">Supabase Project URL</label>
                        <input type="text" value="<?= e(env('SUPABASE_URL', 'https://qytjfdcgkrysjsarphpe.supabase.co')) ?>" readonly style="width:100%; padding:0.6rem 0.85rem; border:1px solid var(--card-border); border-radius:8px; background:#F5EFE6; font-family:monospace; color:#6B5E52;">
                    </div>

                    <div style="margin-bottom: 1rem;">
                        <label style="display:block; font-size:0.8rem; font-weight:600; margin-bottom:0.35rem;">PostgreSQL Database Password</label>
                        <input type="password" name="db_password" placeholder="Enter your Supabase DB password" value="<?= e(env('DB_PASSWORD', '')) ?>" style="width:100%; padding:0.6rem 0.85rem; border:1px solid var(--card-border); border-radius:8px; outline:none;">
                        <small style="color:var(--text-muted); font-size:0.75rem;">From Project Settings &rarr; Database.</small>
                    </div>

                    <div style="margin-bottom: 1rem;">
                        <label style="display:block; font-size:0.8rem; font-weight:600; margin-bottom:0.35rem;">Supabase Anon / Public Key</label>
                        <input type="text" name="supabase_anon_key" placeholder="eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9..." value="<?= e(env('SUPABASE_ANON_KEY', '')) ?>" style="width:100%; padding:0.6rem 0.85rem; border:1px solid var(--card-border); border-radius:8px; outline:none; font-family:monospace; font-size:0.8rem;">
                    </div>

                    <div style="margin-bottom: 1.5rem;">
                        <label style="display:block; font-size:0.8rem; font-weight:600; margin-bottom:0.35rem;">Supabase Service Role Key (For Storage Uploads)</label>
                        <input type="password" name="supabase_service_role_key" placeholder="eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9..." value="<?= e(env('SUPABASE_SERVICE_ROLE_KEY', '')) ?>" style="width:100%; padding:0.6rem 0.85rem; border:1px solid var(--card-border); border-radius:8px; outline:none; font-family:monospace; font-size:0.8rem;">
                        <small style="color:var(--text-muted); font-size:0.75rem;">Keep secret. Enables server-side Supabase Cloud Storage uploads.</small>
                    </div>

                    <button type="submit" class="btn-add-product" style="width: 100%; justify-content: center;">
                        <i class="fas fa-save"></i> Save Credentials to .env
                    </button>
                </form>
            </div>

            <!-- Migration & SQL Instructions -->
            <div class="table-card">
                <h3 class="card-title" style="margin-bottom: 1.25rem;">
                    <i class="fas fa-code-branch" style="color: var(--gold);"></i> Supabase SQL Schema
                </h3>

                <p style="font-size: 0.85rem; color: var(--text-muted); line-height: 1.6; margin-bottom: 1.25rem;">
                    Your database schema and seed migrations are ready in <code>database/schema.sql</code> and <code>database/seed.sql</code>.
                </p>

                <div style="background: #1C140E; color: #E5DAC8; padding: 1.25rem; border-radius: 10px; font-size: 0.8rem; line-height: 1.6; margin-bottom: 1.5rem;">
                    <strong style="color: var(--gold);">Setup in 2 Simple Steps:</strong><br>
                    1. Open your Supabase SQL Editor:<br>
                    <a href="https://supabase.com/dashboard/project/qytjfdcgkrysjsarphpe/sql/new" target="_blank" style="color: var(--gold); text-decoration: underline;">
                        https://supabase.com/dashboard/project/qytjfdcgkrysjsarphpe/sql/new
                    </a><br><br>
                    2. Copy & paste the contents of <code>database/schema.sql</code> and click <strong>Run</strong>.
                </div>

                <div style="font-size: 0.85rem; color: var(--text-muted);">
                    <strong>Cloud Image Storage:</strong><br>
                    Supabase Storage bucket <code>products</code> is configured with public read access. When your service key is saved, images automatically upload to your Supabase Cloud Bucket!
                </div>
            </div>
        </div>
    </main>
</div>

</body>
</html>
