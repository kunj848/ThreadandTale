<?php
$currentPage = 'database_monitoring';
require_once __DIR__ . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/services/DatabaseSyncService.php';

// Strictly read-only monitoring view for authorized administrators
$snapshot = DatabaseSyncService::getInstance()->getMonitoringSnapshot();
$health = $snapshot['overall_health'] ?? 'offline';
$mongo = $snapshot['mongodb'] ?? [];
$mysql = $snapshot['mysql'] ?? [];
$sync = $snapshot['sync'] ?? [];
$collections = $snapshot['collections'] ?? [];

$healthConfig = [
    'healthy'  => ['label' => 'All Systems Synchronized', 'bg' => 'rgba(16, 185, 129, 0.14)', 'color' => '#059669', 'border' => 'rgba(16, 185, 129, 0.35)', 'icon' => 'fa-check-circle'],
    'degraded' => ['label' => 'Degraded / Partial Sync',   'bg' => 'rgba(245, 158, 11, 0.14)', 'color' => '#D97706', 'border' => 'rgba(245, 158, 11, 0.35)', 'icon' => 'fa-exclamation-triangle'],
    'offline'  => ['label' => 'Connections Offline',       'bg' => 'rgba(239, 68, 68, 0.14)',  'color' => '#DC2626', 'border' => 'rgba(239, 68, 68, 0.35)',  'icon' => 'fa-times-circle'],
];
$hc = $healthConfig[$health] ?? $healthConfig['offline'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Database Monitoring — Thread &amp; Tale Admin</title>
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= asset('assets/css/design-tokens.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
    <style>
        .dbm-grid {
            display: grid;
            grid-template-columns: repeat(4, minmax(0, 1fr));
            gap: 1.25rem;
            margin-bottom: 1.5rem;
        }
        .dbm-card {
            background: var(--bg-surface, #FFFFFF);
            border: 1px solid var(--border-subtle, #E8DFD1);
            border-radius: 16px;
            padding: 1.25rem 1.35rem;
            box-shadow: 0 4px 16px rgba(26, 18, 11, 0.04);
        }
        [data-theme="dark"] .dbm-card,
        body.dark-theme .dbm-card {
            background: #1B1815;
            border-color: rgba(212, 175, 55, 0.22);
        }
        .dbm-card-label {
            font-size: 0.78rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.6px;
            color: var(--text-muted, #6B5E52);
            margin-bottom: 0.45rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
        }
        .dbm-card-value {
            font-size: 1.5rem;
            font-weight: 800;
            color: var(--text-primary, #1A120B);
            line-height: 1.2;
        }
        [data-theme="dark"] .dbm-card-value,
        body.dark-theme .dbm-card-value {
            color: #F7F1E8;
        }
        .dbm-card-sub {
            margin-top: 0.45rem;
            font-size: 0.82rem;
            color: var(--text-muted, #6B5E52);
        }
        .dbm-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            padding: 4px 11px;
            border-radius: 999px;
            font-size: 0.76rem;
            font-weight: 700;
        }
        .dbm-pill-ok { background: rgba(16, 185, 129, 0.14); color: #059669; }
        .dbm-pill-warn { background: rgba(245, 158, 11, 0.15); color: #D97706; }
        .dbm-pill-err { background: rgba(239, 68, 68, 0.14); color: #DC2626; }
        .dbm-pill-muted { background: rgba(107, 114, 128, 0.14); color: #6B7280; }
        .dbm-panels {
            display: grid;
            grid-template-columns: 1.2fr 1fr;
            gap: 1.25rem;
        }
        .dbm-table-wrap {
            overflow-x: auto;
        }
        .dbm-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.88rem;
        }
        .dbm-table th {
            text-align: left;
            padding: 10px 12px;
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--text-muted, #6B5E52);
            border-bottom: 1px solid var(--border-subtle, #E8DFD1);
        }
        .dbm-table td {
            padding: 10px 12px;
            border-bottom: 1px solid rgba(197, 155, 39, 0.12);
            color: var(--text-primary, #1A120B);
        }
        [data-theme="dark"] .dbm-table td,
        body.dark-theme .dbm-table td {
            color: #EAE2D6;
        }
        .dbm-refresh-btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 8px 16px;
            border-radius: 10px;
            background: linear-gradient(135deg, #B68620 0%, #C59B27 100%);
            color: #FFFFFF;
            font-weight: 700;
            font-size: 0.85rem;
            text-decoration: none;
            box-shadow: 0 4px 12px rgba(182, 134, 32, 0.25);
        }
        .dbm-error-box {
            margin-bottom: 1.5rem;
            padding: 14px 18px;
            border-radius: 12px;
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.35);
            color: #B91C1C;
            font-size: 0.88rem;
        }
        [data-theme="dark"] .dbm-error-box,
        body.dark-theme .dbm-error-box {
            color: #FCA5A5;
        }
        @media (max-width: 1100px) {
            .dbm-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
            .dbm-panels { grid-template-columns: 1fr; }
        }
        @media (max-width: 600px) {
            .dbm-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body class="admin-body">

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="admin-main">
    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="admin-content">
        <div class="dashboard-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;margin-bottom:1.5rem;">
            <div>
                <h1 class="dashboard-title">Database Synchronization Monitoring</h1>
                <div class="dashboard-subtitle">
                    Read-only health view for Primary MongoDB Atlas and Secondary MySQL (<code><?= e($mysql['database'] ?? 'threadtale') ?></code>).
                </div>
            </div>
            <div style="display:flex;align-items:center;gap:10px;flex-wrap:wrap;">
                <span class="dbm-pill" style="background:<?= e($hc['bg']) ?>;color:<?= e($hc['color']) ?>;border:1px solid <?= e($hc['border']) ?>;padding:7px 14px;font-size:0.84rem;">
                    <i class="fas <?= e($hc['icon']) ?>"></i>
                    <?= e($hc['label']) ?>
                </span>
                <a href="<?= base_url('admin/database-monitoring.php?refresh=1') ?>" class="dbm-refresh-btn">
                    <i class="fas fa-sync-alt"></i> Refresh Status
                </a>
            </div>
        </div>

        <?php if (!empty($sync['last_error']['message'])): ?>
            <div class="dbm-error-box">
                <strong><i class="fas fa-exclamation-circle"></i> Last Synchronization Error:</strong>
                [<?= e($sync['last_error']['collection'] ?? 'system') ?> / <?= e($sync['last_error']['operation'] ?? 'sync') ?>]
                <?= e($sync['last_error']['message']) ?>
                <span style="opacity:0.8;margin-left:8px;">(<?= e($sync['last_error']['synced_at'] ?? '') ?>)</span>
            </div>
        <?php endif; ?>

        <section class="dbm-grid">
            <div class="dbm-card">
                <div class="dbm-card-label">
                    <span>MongoDB Atlas (Primary)</span>
                    <span class="dbm-pill <?= !empty($mongo['connected']) ? 'dbm-pill-ok' : 'dbm-pill-err' ?>">
                        <?= !empty($mongo['connected']) ? 'Connected' : 'Offline' ?>
                    </span>
                </div>
                <div class="dbm-card-value">
                    <?= $mongo['total_records'] !== null ? number_format((int)$mongo['total_records']) : '—' ?>
                </div>
                <div class="dbm-card-sub">
                    DB: <code><?= e($mongo['database'] ?? 'threadandteals') ?></code>
                    <?php if (!empty($mongo['error'])): ?>
                        <div style="color:#DC2626;margin-top:4px;"><?= e($mongo['error']) ?></div>
                    <?php endif; ?>
                </div>
            </div>

            <div class="dbm-card">
                <div class="dbm-card-label">
                    <span>MySQL (Secondary)</span>
                    <span class="dbm-pill <?= !empty($mysql['connected']) ? 'dbm-pill-ok' : 'dbm-pill-err' ?>">
                        <?= !empty($mysql['connected']) ? 'Connected' : 'Offline' ?>
                    </span>
                </div>
                <div class="dbm-card-value">
                    <?= $mysql['total_records'] !== null ? number_format((int)$mysql['total_records']) : '—' ?>
                </div>
                <div class="dbm-card-sub">
                    DB: <code><?= e($mysql['database'] ?? 'threadtale') ?></code>
                    <?php if (!empty($mysql['latency_ms'])): ?>
                        &middot; <?= e((string)$mysql['latency_ms']) ?> ms
                    <?php endif; ?>
                    <?php if ($mysql['order_items_count'] !== null): ?>
                        &middot; +<?= (int)$mysql['order_items_count'] ?> order items
                    <?php endif; ?>
                </div>
            </div>

            <div class="dbm-card">
                <div class="dbm-card-label">
                    <span>Synced / Failed Events</span>
                    <span class="dbm-pill <?= ((int)($sync['failed_events'] ?? 0) === 0) ? 'dbm-pill-ok' : 'dbm-pill-warn' ?>">
                        <?= (int)($sync['failed_events'] ?? 0) ?> Failed
                    </span>
                </div>
                <div class="dbm-card-value">
                    <?= number_format((int)($sync['total_synced_events'] ?? 0)) ?>
                </div>
                <div class="dbm-card-sub">
                    Pending / Backfill: <strong><?= number_format((int)($sync['pending_events'] ?? 0)) ?></strong>
                </div>
            </div>

            <div class="dbm-card">
                <div class="dbm-card-label">
                    <span>Last Sync Timestamp</span>
                    <span class="dbm-pill dbm-pill-muted">Read-Only</span>
                </div>
                <div class="dbm-card-value" style="font-size:1.08rem;padding-top:4px;">
                    <?= !empty($sync['last_sync_at']) ? e($sync['last_sync_at']) : 'No sync events yet' ?>
                </div>
                <div class="dbm-card-sub">
                    Checked: <?= e($snapshot['checked_at'] ?? date('Y-m-d H:i:s')) ?>
                </div>
            </div>
        </section>

        <section class="dbm-panels">
            <div class="dbm-card">
                <div class="dbm-card-label" style="margin-bottom:0.85rem;">
                    <span>Collection-to-Table Sync Parity (Client &amp; Admin)</span>
                    <span>16 Collections</span>
                </div>
                <div class="dbm-table-wrap">
                    <table class="dbm-table">
                        <thead>
                            <tr>
                                <th>Collection / Table</th>
                                <th>MongoDB</th>
                                <th>MySQL</th>
                                <th>Delta</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($collections as $row): ?>
                                <?php
                                    $state = $row['sync_state'] ?? 'unknown';
                                    $pillClass = 'dbm-pill-muted';
                                    $stateLabel = 'Unknown';
                                    if ($state === 'in_sync') { $pillClass = 'dbm-pill-ok'; $stateLabel = 'In Sync'; }
                                    elseif ($state === 'pending_backfill') { $pillClass = 'dbm-pill-warn'; $stateLabel = 'Needs Backfill'; }
                                    elseif ($state === 'ahead_or_archived') { $pillClass = 'dbm-pill-muted'; $stateLabel = 'MySQL Ahead'; }
                                    elseif ($state === 'mongo_offline') { $pillClass = 'dbm-pill-err'; $stateLabel = 'Mongo Offline'; }
                                    elseif ($state === 'mysql_offline') { $pillClass = 'dbm-pill-err'; $stateLabel = 'MySQL Offline'; }
                                ?>
                                <tr>
                                    <td><code><?= e($row['collection']) ?></code></td>
                                    <td><?= $row['mongo_count'] !== null ? number_format((int)$row['mongo_count']) : '—' ?></td>
                                    <td><?= $row['mysql_count'] !== null ? number_format((int)$row['mysql_count']) : '—' ?></td>
                                    <td><?= $row['delta'] !== null ? (($row['delta'] > 0 ? '+' : '') . (int)$row['delta']) : '—' ?></td>
                                    <td><span class="dbm-pill <?= $pillClass ?>"><?= e($stateLabel) ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="dbm-card">
                <div class="dbm-card-label" style="margin-bottom:0.85rem;">
                    <span>Recent Synchronization Audit Log</span>
                    <span>Latest 20</span>
                </div>
                <div class="dbm-table-wrap">
                    <table class="dbm-table">
                        <thead>
                            <tr>
                                <th>Time</th>
                                <th>Collection</th>
                                <th>Op</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($sync['recent_logs'])): ?>
                                <tr>
                                    <td colspan="4" style="text-align:center;opacity:0.7;padding:1.5rem;">
                                        No synchronization log entries recorded yet.
                                    </td>
                                </tr>
                            <?php else: ?>
                                <?php foreach ($sync['recent_logs'] as $log): ?>
                                    <tr>
                                        <td style="white-space:nowrap;font-size:0.8rem;"><?= e($log['synced_at'] ?? '') ?></td>
                                        <td>
                                            <code><?= e($log['collection_name'] ?? '') ?></code>
                                            <?php if (!empty($log['record_key'])): ?>
                                                <div style="font-size:0.75rem;opacity:0.72;"><?= e($log['record_key']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                        <td><?= e($log['operation'] ?? '') ?></td>
                                        <td>
                                            <?php $ok = ($log['status'] ?? '') === 'success'; ?>
                                            <span class="dbm-pill <?= $ok ? 'dbm-pill-ok' : 'dbm-pill-err' ?>">
                                                <?= e($log['status'] ?? 'unknown') ?>
                                            </span>
                                            <?php if (!empty($log['error_message'])): ?>
                                                <div style="font-size:0.74rem;color:#DC2626;margin-top:3px;"><?= e($log['error_message']) ?></div>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </section>
    </main>
</div>

</body>
</html>
