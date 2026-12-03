<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/includes/tracking/CourierTrackingService.php';

$pageTitle = "Order Tracking Management — Thread & Tale Admin";
$searchRef = strtoupper(trim((string)($_GET['order_ref'] ?? '')));
$order = $searchRef !== '' ? CourierTrackingService::findOrderByReferenceForAdmin($searchRef) : null;
$tracking = $order ? CourierTrackingService::getTrackingForOrder($order) : null;
$providers = CourierTrackingService::getAvailableProviders();
$admin = AuthService::currentAdmin();
$adminIdentity = (string)($admin['email'] ?? ($admin['id'] ?? 'admin'));

$flashSuccess = null;
$flashError = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $order) {
    csrf_verify();
    $res = CourierTrackingService::updateTrackingByAdmin($order['order_number'], $_POST, $adminIdentity);
    if (!empty($res['success'])) {
        $flashSuccess = $res['message'] . (!empty($res['email_sent']) ? ' Customer notification email sent.' : '');
        $tracking = CourierTrackingService::getTrackingForOrder($order);
    } else {
        $flashError = $res['message'] ?? 'Update failed.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle) ?></title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        body { background: #171513; color: #F8F5EF; font-family: 'Inter', system-ui, sans-serif; margin: 0; padding: 2rem 1.25rem; }
        .adm-wrap { max-width: 1080px; margin: 0 auto; }
        .adm-card { background: #221B17; border: 1px solid rgba(214, 183, 122, 0.3); border-radius: 20px; padding: 1.75rem; margin-bottom: 1.5rem; }
        .adm-input, .adm-select { width: 100%; padding: 0.7rem 0.95rem; border-radius: 10px; border: 1px solid rgba(214, 183, 122, 0.35); background: #171513; color: #F8F5EF; font-size: 0.92rem; box-sizing: border-box; }
        .adm-btn { padding: 0.75rem 1.4rem; border-radius: 999px; border: none; background: linear-gradient(135deg, #F0DEC0 0%, #D6B77A 100%); color: #171513; font-weight: 700; cursor: pointer; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; }
        .adm-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap: 1rem; }
        label { display: block; font-size: 0.75rem; text-transform: uppercase; letter-spacing: 0.08em; color: #D6B77A; margin-bottom: 0.4rem; font-weight: 700; }
    </style>
</head>
<body>
<div class="adm-wrap">
    <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;margin-bottom:1.5rem;">
        <div>
            <h1 style="margin:0;font-family:Georgia,serif;color:#D6B77A;">Order Tracking Management</h1>
            <p style="margin:4px 0 0;color:#B6A899;font-size:0.9rem;">Assign courier provider, AWB number, ETA, and log manual hub/city tracking events.</p>
        </div>
        <div style="display:flex;gap:10px;">
            <a href="<?= base_url('admin/orders.php') ?>" class="adm-btn" style="background:#30251F;color:#F8F5EF;border:1px solid #D6B77A;">&larr; Back to Orders</a>
            <a href="<?= base_url('admin/dashboard.php') ?>" class="adm-btn" style="background:#30251F;color:#F8F5EF;border:1px solid #D6B77A;">Dashboard</a>
        </div>
    </div>

    <?php if ($flashSuccess): ?>
        <div style="padding:1rem;border-radius:12px;background:rgba(16,185,129,0.16);border:1px solid #10B981;color:#6EE7B7;margin-bottom:1rem;"><?= e($flashSuccess) ?></div>
    <?php endif; ?>
    <?php if ($flashError): ?>
        <div style="padding:1rem;border-radius:12px;background:rgba(239,68,68,0.16);border:1px solid #EF4444;color:#FCA5A5;margin-bottom:1rem;"><?= e($flashError) ?></div>
    <?php endif; ?>

    <!-- Search Order -->
    <div class="adm-card">
        <form method="GET" style="display:flex;gap:12px;flex-wrap:wrap;align-items:flex-end;">
            <div style="flex:1;min-width:240px;">
                <label for="order_ref">Search Order Reference Number</label>
                <input type="text" id="order_ref" name="order_ref" class="adm-input" value="<?= e($searchRef) ?>" placeholder="e.g. ORD-20261128-XXXXX" required>
            </div>
            <button type="submit" class="adm-btn"><i class="fas fa-search"></i> Load Order</button>
        </form>
    </div>

    <?php if ($searchRef !== '' && !$order): ?>
        <div class="adm-card" style="color:#FCA5A5;">No order found with reference <strong><?= e($searchRef) ?></strong>.</div>
    <?php elseif ($order && $tracking): ?>
        <div class="adm-card">
            <div style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:1rem;margin-bottom:1.25rem;">
                <div>
                    <h2 style="margin:0;color:#F8F5EF;">Order #<?= e($order['order_number']) ?></h2>
                    <div style="font-size:0.85rem;color:#B6A899;margin-top:4px;">
                        Destination: <?= e(($order['district'] ?? '') . ', ' . ($order['state'] ?? '')) ?> &bull; Status: <strong style="color:#D6B77A;"><?= e(CourierTrackingService::getStatusLabel($tracking['shipment_status'])) ?></strong>
                    </div>
                </div>
                <div style="font-size:0.8rem;color:#B6A899;">
                    Last Synced: <?= e($tracking['last_synced_at'] ?: 'Not synced yet') ?>
                </div>
            </div>

            <form method="POST">
                <?= csrf_field() ?>
                <div class="adm-grid">
                    <div>
                        <label>Courier Provider</label>
                        <select name="courier_provider" class="adm-select">
                            <?php foreach ($providers as $p): ?>
                                <option value="<?= e($p['key']) ?>" <?= ($tracking['courier_provider'] ?? 'manual') === $p['key'] ? 'selected' : '' ?>>
                                    <?= e($p['name']) ?> <?= $p['configured'] ? '' : '(Credentials Required)' ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label>Courier Partner Name</label>
                        <input type="text" name="courier_name" class="adm-input" value="<?= e($tracking['courier_name'] ?? '') ?>" placeholder="e.g. In-House Dispatch / BlueDart">
                    </div>
                    <div>
                        <label>AWB Number</label>
                        <input type="text" name="awb_number" class="adm-input" value="<?= e($tracking['awb_number'] ?? '') ?>" placeholder="AWB / Waybill Number">
                    </div>
                    <div>
                        <label>Tracking URL (Optional)</label>
                        <input type="url" name="tracking_url" class="adm-input" value="<?= e($tracking['tracking_url'] ?? '') ?>" placeholder="https://...">
                    </div>
                    <div>
                        <label>Estimated Delivery Date</label>
                        <input type="text" name="estimated_delivery_date" class="adm-input" value="<?= e($tracking['estimated_delivery_date'] ?? '') ?>" placeholder="e.g. Dec 02, 2026">
                    </div>
                </div>

                <hr style="border:none;border-top:1px solid rgba(214,183,122,0.2);margin:1.5rem 0;">
                <h3 style="margin:0 0 1rem;color:#D6B77A;font-size:1rem;">Add Tracking Event (Manual Mode — Admin Updated)</h3>
                <div class="adm-grid">
                    <div>
                        <label>New Shipment Status</label>
                        <select name="new_status" class="adm-select">
                            <option value="">-- Keep Current Status (Metadata Only) --</option>
                            <?php foreach (CourierTrackingService::STANDARD_STATUSES as $stKey => $stMeta): if ($stKey === 'STATUS_UPDATE') continue; ?>
                                <option value="<?= e($stKey) ?>"><?= e($stMeta['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label>Hub / City Location Name</label>
                        <input type="text" name="location_name" class="adm-input" placeholder="e.g. Surat Textile Hub / Ahmedabad">
                    </div>
                    <div>
                        <label>Latitude (Optional, real coords only)</label>
                        <input type="text" name="latitude" class="adm-input" placeholder="e.g. 21.1702">
                    </div>
                    <div>
                        <label>Longitude (Optional, real coords only)</label>
                        <input type="text" name="longitude" class="adm-input" placeholder="e.g. 72.8311">
                    </div>
                </div>
                <div style="margin-top:1rem;">
                    <label>Event Description</label>
                    <input type="text" name="description" class="adm-input" placeholder="e.g. Dispatched from Surat Atelier Hub">
                </div>

                <div style="margin-top:1.5rem;display:flex;gap:12px;flex-wrap:wrap;">
                    <button type="submit" class="adm-btn"><i class="fas fa-save"></i> Save Tracking &amp; Log Event</button>
                </div>
            </form>
        </div>

        <div class="adm-card">
            <h3 style="margin:0 0 1rem;color:#D6B77A;">Tracking Event History</h3>
            <?php foreach (array_reverse($tracking['tracking_events'] ?? []) as $ev): ?>
                <div style="padding:0.85rem 1rem;border-bottom:1px solid rgba(214,183,122,0.15);">
                    <strong><?= e($ev['label'] ?? $ev['status']) ?></strong>
                    <span style="font-size:0.75rem;color:#D6B77A;margin-left:8px;">[<?= e($ev['source'] ?? 'system') ?>]</span>
                    <div style="font-size:0.86rem;color:#E9DFD0;margin-top:2px;"><?= e($ev['description'] ?? '') ?></div>
                    <div style="font-size:0.78rem;color:#B6A899;margin-top:3px;">
                        <?= !empty($ev['location_name']) ? e($ev['location_name']) . ' • ' : '' ?><?= e($ev['event_timestamp'] ?? '') ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
