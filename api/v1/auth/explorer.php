<?php
// ==============================================================================
// Thread & Tale - Enterprise REST API Interactive Explorer & Network Inspector
// File: /api/v1/auth/explorer.php
// Dedicated Standalone REST API Testing & Verification Console
// ==============================================================================

require_once dirname(__DIR__, 3) . '/config/app.php';
require_once dirname(__DIR__, 3) . '/services/AuthService.php';
require_once dirname(__DIR__, 3) . '/services/MongoDBService.php';

AuthService::requireAdmin();

$mongo = MongoDBService::getInstance();
$mongoConnected = $mongo->isConnected();

// Fetch latest 5 API login logs from MongoDB Atlas if available
$recentLogs = [];
if ($mongoConnected) {
    try {
        $recentLogs = $mongo->find('login_logs', [], [
            'sort' => ['created_at' => -1],
            'limit' => 5
        ]);
    } catch (\Throwable $e) {
        $recentLogs = [];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>REST API Explorer & Network Inspector — Thread & Tale</title>
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@300;400;500;600;700&family=Fira+Code:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        :root {
            --bg-primary: #070B14;
            --bg-card: rgba(12, 22, 38, 0.75);
            --gold: #D4AF37;
            --gold-light: #F3E5AB;
            --gold-dark: #AA8220;
            --border-gold: rgba(212, 175, 55, 0.35);
            --text-main: #E2E8F0;
            --text-muted: #94A3B8;
            --success: #10B981;
            --error: #EF4444;
            --warning: #F59E0B;
        }

        * {
            box-sizing: border-box;
            margin: 0;
            padding: 0;
        }

        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background: 
                radial-gradient(circle at 50% 10%, rgba(212, 175, 55, 0.12) 0%, transparent 40%),
                radial-gradient(circle at 90% 80%, rgba(37, 99, 235, 0.1) 0%, transparent 45%),
                linear-gradient(160deg, #090E1A 0%, #05080F 100%);
            color: var(--text-main);
            min-height: 100vh;
            padding: 2rem 1.5rem;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        /* Top Header */
        .header-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1.5rem;
            padding-bottom: 2rem;
            border-bottom: 1px solid var(--border-gold);
            margin-bottom: 2rem;
        }

        .brand-wrap {
            display: flex;
            align-items: center;
            gap: 1.25rem;
        }

        .brand-logo {
            width: 58px;
            height: 58px;
            border-radius: 50%;
            border: 2px solid var(--gold);
            box-shadow: 0 0 20px rgba(212, 175, 55, 0.4);
        }

        .brand-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.75rem;
            color: var(--gold-light);
            font-weight: 700;
        }

        .brand-subtitle {
            font-size: 0.8rem;
            letter-spacing: 0.15em;
            color: var(--text-muted);
            text-transform: uppercase;
        }

        .header-actions {
            display: flex;
            gap: 0.75rem;
            flex-wrap: wrap;
        }

        .btn-header {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.65rem 1.2rem;
            border-radius: 10px;
            font-size: 0.85rem;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.2s ease;
        }

        .btn-portal {
            background: linear-gradient(180deg, #EED79D 0%, #D4AF37 100%);
            color: #0A0F1D;
            border: none;
        }

        .btn-portal:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(212, 175, 55, 0.4);
        }

        .btn-ghost {
            background: rgba(255, 255, 255, 0.05);
            color: var(--text-main);
            border: 1px solid rgba(255, 255, 255, 0.15);
        }

        .btn-ghost:hover {
            background: rgba(255, 255, 255, 0.1);
            border-color: var(--gold);
            color: var(--gold-light);
        }

        /* Status Banner */
        .status-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }

        .status-card {
            background: var(--bg-card);
            border: 1px solid var(--border-gold);
            backdrop-filter: blur(16px);
            border-radius: 14px;
            padding: 1.2rem;
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .status-icon {
            width: 44px;
            height: 44px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
        }

        .icon-atlas {
            background: rgba(16, 185, 129, 0.15);
            color: var(--success);
            border: 1px solid rgba(16, 185, 129, 0.3);
        }

        .icon-endpoint {
            background: rgba(212, 175, 55, 0.15);
            color: var(--gold);
            border: 1px solid rgba(212, 175, 55, 0.3);
        }

        .icon-network {
            background: rgba(59, 130, 246, 0.15);
            color: #60A5FA;
            border: 1px solid rgba(59, 130, 246, 0.3);
        }

        .status-meta h4 {
            font-size: 0.75rem;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 0.1em;
            margin-bottom: 0.25rem;
        }

        .status-meta p {
            font-size: 0.95rem;
            font-weight: 600;
            color: #FFFFFF;
        }

        /* Two Column Main Explorer Grid */
        .explorer-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
        }

        @media (max-width: 900px) {
            .explorer-grid {
                grid-template-columns: 1fr;
            }
        }

        .panel {
            background: var(--bg-card);
            border: 1px solid var(--border-gold);
            backdrop-filter: blur(20px);
            border-radius: 18px;
            padding: 1.75rem;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.5);
        }

        .panel-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.5rem;
            padding-bottom: 0.75rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.08);
        }

        .panel-title {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--gold-light);
            display: flex;
            align-items: center;
            gap: 0.6rem;
        }

        /* Endpoint URL Bar */
        .endpoint-bar {
            display: flex;
            align-items: center;
            background: rgba(5, 10, 20, 0.8);
            border: 1px solid var(--border-gold);
            border-radius: 12px;
            overflow: hidden;
            margin-bottom: 1.5rem;
        }

        .method-tag {
            background: #10B981;
            color: #042F2E;
            font-weight: 800;
            font-size: 0.85rem;
            padding: 0.85rem 1.25rem;
            letter-spacing: 0.05em;
        }

        .endpoint-url {
            padding: 0.85rem 1rem;
            font-family: 'Fira Code', monospace;
            font-size: 0.88rem;
            color: #F8FAFC;
            flex: 1;
            overflow-x: auto;
            white-space: nowrap;
        }

        /* Preset buttons */
        .presets-row {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1.5rem;
            flex-wrap: wrap;
        }

        .preset-btn {
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            color: var(--text-main);
            padding: 0.45rem 0.85rem;
            border-radius: 8px;
            font-size: 0.78rem;
            cursor: pointer;
            transition: all 0.2s;
            font-family: inherit;
        }

        .preset-btn:hover {
            border-color: var(--gold);
            color: var(--gold-light);
            background: rgba(212, 175, 55, 0.1);
        }

        /* Form Inputs */
        .form-group {
            margin-bottom: 1.25rem;
        }

        .label {
            display: block;
            font-size: 0.8rem;
            font-weight: 600;
            color: var(--text-muted);
            margin-bottom: 0.4rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .input-text, .input-textarea {
            width: 100%;
            background: rgba(6, 12, 24, 0.85);
            border: 1px solid rgba(212, 175, 55, 0.3);
            border-radius: 10px;
            padding: 0.8rem 1rem;
            color: #FFFFFF;
            font-family: 'Fira Code', monospace;
            font-size: 0.9rem;
            outline: none;
            transition: all 0.25s;
        }

        .input-text:focus, .input-textarea:focus {
            border-color: var(--gold);
            box-shadow: 0 0 14px rgba(212, 175, 55, 0.3);
        }

        .btn-send {
            width: 100%;
            background: linear-gradient(180deg, #EED79D 0%, #D4AF37 50%, #B88939 100%);
            color: #0A0F1D;
            font-weight: 700;
            font-size: 1rem;
            padding: 0.95rem;
            border: none;
            border-radius: 12px;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            box-shadow: 0 4px 20px rgba(212, 175, 55, 0.4);
            transition: all 0.25s;
        }

        .btn-send:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 28px rgba(212, 175, 55, 0.6);
        }

        /* Response Panel */
        .response-meta-bar {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0.65rem 1rem;
            background: rgba(5, 10, 20, 0.6);
            border-radius: 10px;
            margin-bottom: 1rem;
            font-size: 0.82rem;
            border: 1px solid rgba(255, 255, 255, 0.08);
        }

        .status-badge {
            font-weight: 700;
            padding: 0.2rem 0.6rem;
            border-radius: 6px;
            font-size: 0.78rem;
        }

        .badge-200 { background: rgba(16, 185, 129, 0.2); color: #34D399; border: 1px solid #10B981; }
        .badge-401 { background: rgba(239, 68, 68, 0.2); color: #F87171; border: 1px solid #EF4444; }
        .badge-423 { background: rgba(245, 158, 11, 0.2); color: #FBBF24; border: 1px solid #F59E0B; }
        .badge-idle { background: rgba(148, 163, 184, 0.2); color: #94A3B8; }

        .json-viewer {
            background: #040812;
            border: 1px solid rgba(212, 175, 55, 0.25);
            border-radius: 12px;
            padding: 1.25rem;
            font-family: 'Fira Code', monospace;
            font-size: 0.85rem;
            color: #A7F3D0;
            min-height: 280px;
            max-height: 480px;
            overflow-y: auto;
            white-space: pre-wrap;
            word-break: break-all;
        }

        /* Bottom Atlas Audit Table */
        .audit-section {
            margin-top: 2.5rem;
            background: var(--bg-card);
            border: 1px solid var(--border-gold);
            border-radius: 18px;
            padding: 1.75rem;
            box-shadow: 0 15px 40px rgba(0, 0, 0, 0.5);
        }

        .audit-table {
            width: 100%;
            border-collapse: collapse;
            font-size: 0.88rem;
            margin-top: 1rem;
        }

        .audit-table th {
            text-align: left;
            padding: 0.75rem 1rem;
            color: var(--gold-light);
            font-weight: 600;
            border-bottom: 1px solid rgba(212, 175, 55, 0.25);
            font-size: 0.8rem;
            text-transform: uppercase;
            letter-spacing: 0.08em;
        }

        .audit-table td {
            padding: 0.85rem 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.05);
            color: #CBD5E1;
        }

        .audit-table tr:hover td {
            background: rgba(212, 175, 55, 0.05);
        }
    </style>
</head>
<body>

<div class="container">
    <!-- Header Bar -->
    <header class="header-bar">
        <div class="brand-wrap">
            <img src="<?= asset('assets/images/logo.jpg') ?>" alt="Thread & Tale Logo" class="brand-logo">
            <div>
                <h1 class="brand-title">REST API Explorer & Network Inspector</h1>
                <div class="brand-subtitle">THREAD & TALE &bull; MONGODB ATLAS LIVE GATEWAY</div>
            </div>
        </div>
        <div class="header-actions">
            <a href="<?= base_url('admin/login.php') ?>" class="btn-header btn-portal">
                <i class="fas fa-shield-alt"></i> Back to Admin Login
            </a>
            <a href="<?= base_url('admin/dashboard.php') ?>" class="btn-header btn-ghost">
                <i class="fas fa-chart-line"></i> Dashboard
            </a>
        </div>
    </header>

    <!-- Status Overview -->
    <div class="status-grid">
        <div class="status-card">
            <div class="status-icon icon-atlas">
                <i class="fas fa-database"></i>
            </div>
            <div class="status-meta">
                <h4>Primary Database</h4>
                <p><?= $mongoConnected ? 'MongoDB Atlas (Online)' : 'MongoDB Atlas (Connecting...)' ?></p>
            </div>
        </div>
        <div class="status-card">
            <div class="status-icon icon-endpoint">
                <i class="fas fa-code-branch"></i>
            </div>
            <div class="status-meta">
                <h4>Active Endpoint</h4>
                <p>POST /api/v1/auth/login.php</p>
            </div>
        </div>
        <div class="status-card">
            <div class="status-icon icon-network">
                <i class="fas fa-network-wired"></i>
            </div>
            <div class="status-meta">
                <h4>Network Type</h4>
                <p>Fetch / XHR (JSON)</p>
            </div>
        <div class="status-card">
            <div class="status-icon" style="background:rgba(212,175,55,0.15); color:var(--gold);">
                <i class="fas fa-shield-alt"></i>
            </div>
            <div class="status-meta">
                <h4>Gmail SMTP 2FA</h4>
                <p>threadtale280@gmail.com</p>
            </div>
        </div>
    </div>

    <!-- Explorer Grid -->
    <div class="explorer-grid">
        <!-- Request Panel -->
        <div class="panel">
            <div class="panel-header">
                <h2 class="panel-title"><i class="fas fa-paper-plane"></i> HTTP Request Builder</h2>
                <span style="font-size:0.75rem; color:var(--text-muted);">Enterprise 2FA & Auth Suite</span>
            </div>

            <!-- Endpoint Selector Tabs -->
            <div style="display:flex; gap:0.5rem; margin-bottom:1rem; flex-wrap:wrap;">
                <button type="button" class="preset-btn" id="tabLogin" onclick="switchEndpoint('login')" style="border-color:var(--gold); color:var(--gold-light);">
                    <i class="fas fa-sign-in-alt"></i> 1. Login (Request OTP)
                </button>
                <button type="button" class="preset-btn" id="tabVerify" onclick="switchEndpoint('verify')">
                    <i class="fas fa-key"></i> 2. Verify OTP
                </button>
                <button type="button" class="preset-btn" id="tabResend" onclick="switchEndpoint('resend')">
                    <i class="fas fa-redo"></i> 3. Resend OTP
                </button>
            </div>

            <div class="endpoint-bar">
                <span class="method-tag">POST</span>
                <span class="endpoint-url" id="endpointUrlText"><?= base_url('api/v1/auth/login.php') ?></span>
            </div>

            <!-- Presets -->
            <div class="presets-row" id="presetsRow">
                <span style="font-size:0.75rem; color:var(--text-muted); margin-right:0.25rem;">Quick Presets:</span>
                <button type="button" class="preset-btn" onclick="applyPreset('valid')">
                    <i class="fas fa-check" style="color:var(--success);"></i> Valid Admin
                </button>
                <button type="button" class="preset-btn" onclick="applyPreset('invalid')">
                    <i class="fas fa-times" style="color:var(--error);"></i> Wrong Password
                </button>
                <button type="button" class="preset-btn" onclick="applyPreset('empty')">
                    <i class="fas fa-minus" style="color:var(--warning);"></i> Empty Payload
                </button>
            </div>

            <form id="apiTestForm">
                <div class="form-group" id="groupEmail">
                    <label class="label">Email Address (JSON "email")</label>
                    <input type="email" id="reqEmail" class="input-text" value="admin@threadandtale.com" required>
                </div>

                <div class="form-group" id="groupPassword">
                    <label class="label">Password (JSON "password")</label>
                    <input type="text" id="reqPassword" class="input-text" value="Admin@123456" required>
                </div>

                <div class="form-group" id="groupOtp" style="display:none;">
                    <label class="label">6-Digit OTP Code (JSON "otp")</label>
                    <input type="text" id="reqOtp" class="input-text" placeholder="123456" maxlength="6">
                </div>

                <div class="form-group">
                    <label class="label">Generated JSON Payload (sent in Body)</label>
                    <textarea id="payloadPreview" class="input-textarea" rows="4" readonly></textarea>
                </div>

                <button type="submit" class="btn-send" id="btnSend">
                    <i class="fas fa-bolt"></i> Send REST API Request (fetch)
                </button>
            </form>
        </div>

        <!-- Response Panel -->
        <div class="panel">
            <div class="panel-header">
                <h2 class="panel-title"><i class="fas fa-terminal"></i> HTTP Response & Network Inspector</h2>
                <button type="button" class="preset-btn" onclick="copyResponse()">
                    <i class="far fa-copy"></i> Copy JSON
                </button>
            </div>

            <div class="response-meta-bar">
                <div>
                    Status: <span id="resStatusBadge" class="status-badge badge-idle">Ready to Send</span>
                </div>
                <div id="resLatency">Latency: -- ms</div>
                <div id="resSize">Size: -- bytes</div>
            </div>

            <pre class="json-viewer" id="jsonOutput">// Click "Send REST API Request" to see the live JSON response returned by MongoDB Atlas...</pre>

            <div style="margin-top: 1rem; font-size: 0.8rem; color: var(--text-muted); display:flex; align-items:center; gap:0.5rem;">
                <i class="fas fa-info-circle" style="color:var(--gold);"></i>
                <span>Open your browser <strong>Developer Tools (F12) &rarr; Network Tab &rarr; Fetch/XHR</strong> to inspect this exact HTTP request live!</span>
            </div>
        </div>
    </div>

    <!-- MongoDB Atlas Live Audit Records -->
    <div class="audit-section">
        <div class="panel-header">
            <h2 class="panel-title"><i class="fas fa-database" style="color:var(--success);"></i> Live MongoDB Atlas Storage Audit (Collection: login_logs)</h2>
            <button type="button" class="preset-btn" onclick="location.reload()">
                <i class="fas fa-sync-alt"></i> Refresh Records
            </button>
        </div>

        <table class="audit-table">
            <thead>
                <tr>
                    <th>Timestamp</th>
                    <th>Email</th>
                    <th>Status</th>
                    <th>Message</th>
                    <th>IP Address</th>
                    <th>Storage Engine</th>
                </tr>
            </thead>
            <tbody id="auditTableBody">
                <?php if (empty($recentLogs)): ?>
                    <tr>
                        <td colspan="6" style="text-align:center; padding: 2rem; color:var(--text-muted);">
                            No recent login log records found in MongoDB Atlas. Send a request above to log one!
                        </td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($recentLogs as $log): ?>
                        <tr>
                            <td><?= e($log['created_at'] ?? 'N/A') ?></td>
                            <td><strong><?= e($log['email'] ?? 'N/A') ?></strong></td>
                            <td>
                                <span style="font-weight:700; color: <?= ($log['status'] ?? '') === 'SUCCESS' ? '#34D399' : '#F87171' ?>">
                                    <?= e($log['status'] ?? 'N/A') ?>
                                </span>
                            </td>
                            <td><?= e($log['message'] ?? 'N/A') ?></td>
                            <td><code><?= e($log['ip_address'] ?? '127.0.0.1') ?></code></td>
                            <td><span style="color:var(--gold); font-size:0.8rem;">MongoDB Atlas</span></td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<script>
    let currentEndpoint = 'login';
    const emailInput = document.getElementById('reqEmail');
    const passInput = document.getElementById('reqPassword');
    const otpInput = document.getElementById('reqOtp');
    const preview = document.getElementById('payloadPreview');
    const form = document.getElementById('apiTestForm');
    const jsonOutput = document.getElementById('jsonOutput');
    const statusBadge = document.getElementById('resStatusBadge');
    const latencyEl = document.getElementById('resLatency');
    const sizeEl = document.getElementById('resSize');
    const btnSend = document.getElementById('btnSend');
    const endpointUrlText = document.getElementById('endpointUrlText');
    const groupPassword = document.getElementById('groupPassword');
    const groupOtp = document.getElementById('groupOtp');
    const groupEmail = document.getElementById('groupEmail');
    const presetsRow = document.getElementById('presetsRow');

    const urls = {
        login: '<?= base_url("api/v1/auth/login.php") ?>',
        verify: '<?= base_url("api/v1/auth/verify-otp.php") ?>',
        resend: '<?= base_url("api/v1/auth/resend-otp.php") ?>'
    };

    function switchEndpoint(type) {
        currentEndpoint = type;
        endpointUrlText.textContent = urls[type];

        document.getElementById('tabLogin').style.borderColor = (type === 'login') ? 'var(--gold)' : '';
        document.getElementById('tabLogin').style.color = (type === 'login') ? 'var(--gold-light)' : '';
        document.getElementById('tabVerify').style.borderColor = (type === 'verify') ? 'var(--gold)' : '';
        document.getElementById('tabVerify').style.color = (type === 'verify') ? 'var(--gold-light)' : '';
        document.getElementById('tabResend').style.borderColor = (type === 'resend') ? 'var(--gold)' : '';
        document.getElementById('tabResend').style.color = (type === 'resend') ? 'var(--gold-light)' : '';

        if (type === 'login') {
            groupEmail.style.display = 'block';
            groupPassword.style.display = 'block';
            groupOtp.style.display = 'none';
            presetsRow.style.display = 'flex';
            emailInput.value = 'admin@threadandtale.com';
            passInput.value = 'Admin@123456';
        } else if (type === 'verify') {
            groupEmail.style.display = 'block';
            groupPassword.style.display = 'none';
            groupOtp.style.display = 'block';
            presetsRow.style.display = 'none';
            emailInput.value = 'admin@threadandtale.com';
            otpInput.value = '';
            otpInput.placeholder = 'Enter 6-digit OTP from Gmail';
        } else if (type === 'resend') {
            groupEmail.style.display = 'none';
            groupPassword.style.display = 'none';
            groupOtp.style.display = 'none';
            presetsRow.style.display = 'none';
        }
        updatePreview();
    }

    function updatePreview() {
        let payload = {};
        if (currentEndpoint === 'login') {
            payload = {
                email: emailInput.value.trim(),
                password: passInput.value
            };
        } else if (currentEndpoint === 'verify') {
            payload = {
                email: emailInput.value.trim(),
                otp: otpInput.value.trim()
            };
        } else if (currentEndpoint === 'resend') {
            payload = {};
        }
        preview.value = JSON.stringify(payload, null, 2);
    }

    emailInput.addEventListener('input', updatePreview);
    passInput.addEventListener('input', updatePreview);
    if (otpInput) otpInput.addEventListener('input', updatePreview);
    updatePreview();

    function applyPreset(type) {
        if (type === 'valid') {
            emailInput.value = 'admin@threadandtale.com';
            passInput.value = 'Admin@123456';
        } else if (type === 'invalid') {
            emailInput.value = 'admin@threadandtale.com';
            passInput.value = 'WrongPassword999';
        } else if (type === 'empty') {
            emailInput.value = '';
            passInput.value = '';
        }
        updatePreview();
    }

    form.addEventListener('submit', async function(e) {
        e.preventDefault();

        btnSend.disabled = true;
        btnSend.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Dispatching via Network Fetch...';
        statusBadge.className = 'status-badge badge-idle';
        statusBadge.innerText = 'Pending...';
        jsonOutput.innerText = '// Sending HTTP POST to ' + urls[currentEndpoint] + '...';

        const startTime = performance.now();
        let payload = {};
        if (currentEndpoint === 'login') {
            payload = {
                email: emailInput.value.trim(),
                password: passInput.value
            };
        } else if (currentEndpoint === 'verify') {
            payload = {
                email: emailInput.value.trim(),
                otp: otpInput.value.trim()
            };
        }

        try {
            const res = await fetch(urls[currentEndpoint], {
                method: 'POST',
                credentials: 'same-origin',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(payload)
            });

            const duration = Math.round(performance.now() - startTime);
            latencyEl.innerText = `Latency: ${duration} ms`;

            const rawText = await res.text();
            sizeEl.innerText = `Size: ${rawText.length} bytes`;

            let data;
            try {
                data = JSON.parse(rawText);
            } catch (err) {
                data = rawText;
            }

            statusBadge.innerText = `${res.status} ${res.statusText || (res.status === 200 ? 'OK' : 'Error')}`;
            if (res.status === 200) {
                statusBadge.className = 'status-badge badge-200';
            } else if (res.status === 401) {
                statusBadge.className = 'status-badge badge-401';
            } else if (res.status === 429) {
                statusBadge.className = 'status-badge badge-423';
            } else {
                statusBadge.className = 'status-badge badge-401';
            }

            jsonOutput.innerText = typeof data === 'object' ? JSON.stringify(data, null, 2) : data;

            // Auto-switch to verify tab if login returned requires_otp
            if (currentEndpoint === 'login' && data.requires_otp) {
                setTimeout(() => {
                    if (confirm('OTP verification code has been dispatched to ' + data.delivery_email_masked + '! Switch to Step 2 (Verify OTP) tab now?')) {
                        switchEndpoint('verify');
                    }
                }, 400);
            }
        } catch (err) {
            statusBadge.innerText = 'Network Error';
            statusBadge.className = 'status-badge badge-401';
            jsonOutput.innerText = '// Fetch Network Error:\n' + err.toString();
        } finally {
            btnSend.disabled = false;
            btnSend.innerHTML = '<i class="fas fa-bolt"></i> Send REST API Request (fetch)';
        }
    });

    function copyResponse() {
        navigator.clipboard.writeText(jsonOutput.innerText).then(() => {
            alert('JSON response copied to clipboard!');
        });
    }
</script>

</body>
</html>
