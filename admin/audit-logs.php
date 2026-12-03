<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/services/SecurityService.php';

// RBAC Check: Only Admin and Manager can view audit logs
SecurityService::requireRole(['admin', 'manager']);
require_once dirname(__DIR__) . '/services/MongoDBService.php';

$mongo = MongoDBService::getInstance();

$logs = [];
try {
    if ($mongo->isConnected()) {
        $logs = $mongo->find('audit_logs', [], ['sort' => ['created_at' => -1], 'limit' => 100]);
    }
} catch (\Throwable $e) {
    error_log("[Audit Logs Fetch Error] " . $e->getMessage());
}

$pageTitle = "Security & Audit Logs — Thread & Tale Luxury Admin";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $pageTitle ?></title>
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
    <style>
        .sec-table-wrap {
            background: #FFFFFF;
            border: 1px solid #E8DFD1;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 4px 20px rgba(0,0,0,0.03);
            margin-top: 1.5rem;
        }
        .sec-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.88rem;
        }
        .sec-table th {
            background: #23180F;
            color: #FFFFFF;
            text-align: left;
            padding: 1rem 1.25rem;
            font-size: 0.8rem;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }
        .sec-table td {
            padding: 1rem 1.25rem;
            border-bottom: 1px solid #F0E6D8;
            color: #382A1E;
        }
        .sec-badge {
            display: inline-block;
            padding: 0.25rem 0.65rem;
            border-radius: 50px;
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
        }
        .sec-badge.info { background: #E0F2FE; color: #0369A1; }
        .sec-badge.alert { background: #FEE2E2; color: #991B1B; }
        .sec-badge.login { background: #DCFCE7; color: #15803D; }
    </style>
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="admin-main">
    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="admin-content" style="padding: 2rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
            <div>
                <h1 style="font-family: 'Playfair Display', serif; font-size: 2.2rem; color: #1C140E; margin: 0;">Security &amp; Audit Logs</h1>
                <p style="color: #796856; margin-top: 4px; font-size: 0.95rem;">Real-time enterprise IP tracking, rate limiting, and administrative activity monitoring</p>
            </div>
            <div>
                <span style="background: #ECFDF5; border: 1px solid #A7F3D0; color: #065F46; padding: 0.5rem 1rem; border-radius: 50px; font-weight: 700; font-size: 0.85rem;">
                    <i class="fas fa-shield-alt"></i> 100% Defense Active
                </span>
            </div>
        </div>

        <div class="sec-table-wrap">
            <table class="sec-table">
                <thead>
                    <tr>
                        <th>Time</th>
                        <th>User</th>
                        <th>Action</th>
                        <th>IP Address</th>
                        <th>Details</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 2.5rem; color: #9E8E81;">
                                <i class="fas fa-clipboard-check" style="font-size: 2rem; color: #C59B27; margin-bottom: 0.5rem; display: block;"></i>
                                All clear. No suspicious activity or security alerts recorded.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                            <?php 
                                $badgeClass = 'info';
                                if (str_contains($log['action'], 'ALERT') || str_contains($log['action'], 'BLOCKED') || str_contains($log['action'], 'EXCEEDED')) {
                                    $badgeClass = 'alert';
                                } elseif (str_contains($log['action'], 'LOGIN') || str_contains($log['action'], 'AUTH')) {
                                    $badgeClass = 'login';
                                }
                            ?>
                            <tr>
                                <td style="font-family: monospace; font-size: 0.82rem; color: #796856;"><?= e($log['created_at']) ?></td>
                                <td><strong><?= e($log['admin_name']) ?></strong><br><span style="font-size: 0.78rem; color: #9E8E81;"><?= e($log['admin_email']) ?></span></td>
                                <td><span class="sec-badge <?= $badgeClass ?>"><?= e($log['action']) ?></span></td>
                                <td style="font-family: monospace; font-weight: 600;"><?= e($log['ip_address']) ?></td>
                                <td><?= e($log['details']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</div>

</body>
</html>

