<?php
// ==============================================================================
// Thread & Tale - Enterprise AI Intelligence Suite & Business Copilot Hub
// Modules 26 to 31: AI Copilot, Inventory Intelligence, Fashion Forecasting, 
// Product Copilot, and Real-Time Business Analytics.
// ==============================================================================

require_once __DIR__ . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/services/ProductService.php';

$currentPage = 'ai-copilot';
$adminName = $_SESSION['admin_name'] ?? 'MS. STUTI PATHAK';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Business Copilot &amp; Haute Couture Intelligence &mdash; Thread &amp; Tale</title>
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
    <style>
        :root {
            --ai-gold-gradient: linear-gradient(135deg, #ECC880 0%, #C5A059 50%, #9B783E 100%);
            --ai-card-bg: rgba(255, 255, 255, 0.94);
            --ai-card-border: rgba(197, 160, 89, 0.35);
        }

        .ai-hub-container {
            padding: 1.5rem 2rem 3rem;
            max-width: 1440px;
            margin: 0 auto;
        }

        .ai-banner {
            background: linear-gradient(135deg, rgba(255, 255, 255, 0.95) 0%, rgba(248, 242, 233, 0.98) 100%);
            border: 1.5px solid var(--ai-card-border);
            border-radius: 20px;
            padding: 1.75rem 2.25rem;
            margin-bottom: 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 10px 30px rgba(45, 30, 18, 0.06);
        }

        .ai-banner-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.85rem;
            font-weight: 700;
            color: #2D1E12;
            margin-bottom: 0.35rem;
        }

        .ai-banner-sub {
            color: #7D6B58;
            font-size: 0.95rem;
        }

        .ai-grid-layout {
            display: grid;
            grid-template-columns: 1.1fr 0.9fr;
            gap: 1.75rem;
            margin-bottom: 2rem;
        }

        @media (max-width: 1024px) {
            .ai-grid-layout {
                grid-template-columns: 1fr;
            }
        }

        .ai-card {
            background: var(--ai-card-bg);
            border: 1.5px solid var(--ai-card-border);
            border-radius: 18px;
            padding: 1.5rem 1.75rem;
            box-shadow: 0 8px 25px rgba(45, 30, 18, 0.05);
            display: flex;
            flex-direction: column;
        }

        .ai-card-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1.25rem;
            padding-bottom: 0.85rem;
            border-bottom: 1px solid rgba(197, 160, 89, 0.2);
        }

        .ai-card-title {
            font-family: 'Playfair Display', serif;
            font-size: 1.3rem;
            font-weight: 600;
            color: #2D1E12;
            display: flex;
            align-items: center;
            gap: 0.65rem;
        }

        .ai-card-title i {
            color: #C5A059;
        }

        /* Copilot Chat Box */
        .ai-chat-window {
            height: 340px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 1rem;
            padding: 0.5rem 0.25rem;
            margin-bottom: 1.25rem;
        }

        .chat-bubble {
            max-width: 82%;
            padding: 0.9rem 1.2rem;
            border-radius: 14px;
            font-size: 0.9rem;
            line-height: 1.5;
        }

        .chat-bubble.assistant {
            align-self: flex-start;
            background: rgba(245, 238, 226, 0.85);
            border: 1px solid rgba(197, 160, 89, 0.35);
            color: #2D1E12;
            border-bottom-left-radius: 2px;
        }

        .chat-bubble.user {
            align-self: flex-end;
            background: var(--ai-gold-gradient);
            color: #120D08;
            font-weight: 600;
            border-bottom-right-radius: 2px;
        }

        .chat-input-box {
            display: flex;
            gap: 0.75rem;
        }

        .chat-input {
            flex: 1;
            padding: 0.85rem 1.2rem;
            border-radius: 12px;
            border: 1.5px solid rgba(197, 160, 89, 0.4);
            background: #FFFFFF;
            font-family: inherit;
            font-size: 0.9rem;
            outline: none;
        }

        .chat-input:focus {
            border-color: #C5A059;
            box-shadow: 0 0 0 3px rgba(197, 160, 89, 0.2);
        }

        .btn-ai-send {
            padding: 0 1.5rem;
            border-radius: 12px;
            background: var(--ai-gold-gradient);
            color: #120D08;
            font-weight: 700;
            border: none;
            cursor: pointer;
            transition: all 0.2s ease;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .btn-ai-send:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 15px rgba(197, 160, 89, 0.35);
        }

        /* Metric Chips & Progress */
        .chip-row {
            display: flex;
            flex-wrap: wrap;
            gap: 0.65rem;
            margin-bottom: 1.25rem;
        }

        .ai-chip {
            background: rgba(245, 238, 226, 0.6);
            border: 1px solid rgba(197, 160, 89, 0.3);
            border-radius: 20px;
            padding: 0.45rem 0.9rem;
            font-size: 0.8rem;
            color: #5A4736;
            cursor: pointer;
            transition: 0.2s;
        }

        .ai-chip:hover {
            background: rgba(197, 160, 89, 0.2);
            color: #2D1E12;
            border-color: #C5A059;
        }

        .recommendation-list {
            display: flex;
            flex-direction: column;
            gap: 0.85rem;
        }

        .reorder-item {
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: rgba(248, 242, 233, 0.5);
            border: 1px solid rgba(197, 160, 89, 0.25);
            padding: 0.85rem 1rem;
            border-radius: 12px;
        }

        .urgency-badge {
            font-size: 0.72rem;
            font-weight: 700;
            padding: 0.25rem 0.55rem;
            border-radius: 6px;
        }

        .urgency-CRITICAL {
            background: #FEE2E2;
            color: #991B1B;
        }

        .urgency-HIGH {
            background: #FEF3C7;
            color: #92400E;
        }
    </style>
</head>
<body class="admin-body">

    <!-- Sidebar Inclusion -->
    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <div class="admin-main">
        <?php require_once __DIR__ . '/includes/topbar.php'; ?>

        <main class="admin-content" style="padding-top: 1.5rem;">
            <!-- Luxury Banner Header matching Customers & Orders pages -->
            <div class="dashboard-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 2rem;">
                <div>
                    <h1 class="dashboard-title" style="margin-bottom: 0.35rem;">
                        <i class="fas fa-brain" style="color: #C5A059; margin-right: 8px;"></i> AI Business Copilot
                    </h1>
                    <div class="dashboard-subtitle">
                        Neural natural-language reasoning agent for live inventory, orders, customer trends, and sales forecasting.
                    </div>
                </div>
                <div style="display: flex; align-items: center; gap: 10px;">
                    <span style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: 50px; background: rgba(5, 150, 105, 0.12); color: #059669; font-weight: 700; font-size: 0.85rem; border: 1px solid rgba(5, 150, 105, 0.25);">
                        <i class="fas fa-circle" style="font-size: 0.65rem;"></i> Neural Engine Online
                    </span>
                    <button class="btn-ai-send" onclick="refreshAiMetrics()" style="padding: 0.55rem 1.15rem; font-size: 0.88rem;">
                        <i class="fas fa-sync-alt" id="refreshAiIcon"></i> Sync Data
                    </button>
                </div>
            </div>

            <!-- Top Grid: Copilot Chat & Demand Forecasting -->
            <div class="ai-grid-layout">
                <!-- 26. AI Business Copilot / Chat -->
                <div class="ai-card">
                    <div class="ai-card-header">
                        <h2 class="ai-card-title">
                            <i class="fas fa-robot"></i> AI Executive Copilot
                        </h2>
                        <span style="font-size:0.75rem; color:#10B981; font-weight:700;">
                            <i class="fas fa-circle"></i> NEURAL ENGINE ONLINE
                        </span>
                    </div>

                    <div class="chip-row">
                        <span class="ai-chip" onclick="askQuickPrompt('Analyze current stock levels and critical items')">📦 Scan Stock Risks</span>
                        <span class="ai-chip" onclick="askQuickPrompt('What is our monthly sales velocity and revenue?')">📈 Sales Velocity</span>
                        <span class="ai-chip" onclick="askQuickPrompt('Which sizes have the highest customer demand?')">👗 Size Trends</span>
                    </div>

                    <div class="ai-chat-window" id="aiChatWindow">
                        <div class="chat-bubble assistant">
                            Good day, <strong><?= e($adminName) ?></strong>. I am your Haute Couture Business Copilot. How may I assist your operations today? You can query live stock, request descriptions, or forecast upcoming sales.
                        </div>
                    </div>

                    <div class="chat-input-box">
                        <input type="text" id="aiQueryInput" class="chat-input" placeholder="Ask anything about inventory, sales, or trends..." onkeydown="if(event.key==='Enter') sendChatMessage()">
                        <button class="btn-ai-send" onclick="sendChatMessage()">
                            <i class="fas fa-paper-plane"></i> Ask
                        </button>
                    </div>
                </div>

                <!-- 27. AI Smart Reorder Suggestions & Inventory Intelligence -->
                <div class="ai-card">
                    <div class="ai-card-header">
                        <h2 class="ai-card-title">
                            <i class="fas fa-warehouse"></i> Smart Reorder Suggestions
                        </h2>
                        <span style="font-size:0.75rem; color:#7D6B58; font-weight:600;">Autonomous Engine</span>
                    </div>

                    <div class="recommendation-list" id="reorderRecommendationsList">
                        <div style="text-align:center; padding:2rem; color:#8C7B6B;">
                            <i class="fas fa-spinner fa-spin"></i> Calculating optimal replenishment quantities...
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom Grid: Fashion Trends & Product Intelligence Generator -->
            <div class="ai-grid-layout">
                <!-- 28. AI Product Intelligence Studio -->
                <div class="ai-card">
                    <div class="ai-card-header">
                        <h2 class="ai-card-title">
                            <i class="fas fa-magic"></i> AI Haute Couture Copy Studio
                        </h2>
                        <span style="font-size:0.75rem; color:#C5A059; font-weight:700;">Zero Hallucination</span>
                    </div>

                    <div style="margin-bottom:1rem;">
                        <label style="display:block; font-size:0.85rem; font-weight:600; color:#4A382A; margin-bottom:0.4rem;">
                            Enter Garment Name:
                        </label>
                        <div style="display:flex; gap:0.5rem;">
                            <input type="text" id="garmentInput" class="chat-input" placeholder="e.g. Royal Navy Velvet Blazer" value="Royal Navy Velvet Blazer">
                            <button class="btn-ai-send" onclick="generateProductIntel()">
                                <i class="fas fa-wand-magic-sparkles"></i> Generate
                            </button>
                        </div>
                    </div>

                    <div id="productIntelResult" style="background:rgba(248, 242, 233, 0.6); border:1px solid rgba(197, 160, 89, 0.3); border-radius:12px; padding:1.2rem; font-size:0.88rem; color:#3A2A1D;">
                        <div style="margin-bottom:0.5rem;"><strong>AI Title:</strong> <span id="intelTitle">Bespoke Royal Navy Velvet Blazer in Italian Tropical Wool</span></div>
                        <div style="margin-bottom:0.5rem;"><strong>Fabric Detection:</strong> <span id="intelFabric" style="color:#C5A059; font-weight:700;">Italian Tropical Wool</span></div>
                        <div style="margin-bottom:0.5rem;"><strong>Suggested Palette:</strong> <span id="intelColor" style="color:#2563EB; font-weight:700;">Royal Navy Blue</span></div>
                        <div style="margin-top:0.8rem; font-style:italic; line-height:1.5;" id="intelDesc">
                            "Sculpted for sartorial authority. Features meticulous hand-stitched lapels and breathable natural weave for unmatched boardroom poise."
                        </div>
                    </div>
                </div>

                <!-- 29 & 30. Fashion & Sales Predictive Modeling -->
                <div class="ai-card">
                    <div class="ai-card-header">
                        <h2 class="ai-card-title">
                            <i class="fas fa-chart-line"></i> 30-Day Predictive Sales Forecast
                        </h2>
                        <span style="font-size:0.75rem; color:#10B981; font-weight:700;">+22.4% Momentum</span>
                    </div>

                    <div style="display:grid; grid-template-columns:1fr 1fr; gap:1rem; margin-bottom:1.25rem;">
                        <div style="background:rgba(245, 238, 226, 0.7); padding:1rem; border-radius:12px; border:1px solid rgba(197, 160, 89, 0.3);">
                            <div style="font-size:0.75rem; color:#7D6B58; text-transform:uppercase;">Predicted Sales</div>
                            <div style="font-size:1.45rem; font-weight:800; color:#2D1E12; font-family:'Playfair Display', serif;">₹1,48,500</div>
                        </div>
                        <div style="background:rgba(245, 238, 226, 0.7); padding:1rem; border-radius:12px; border:1px solid rgba(197, 160, 89, 0.3);">
                            <div style="font-size:0.75rem; color:#7D6B58; text-transform:uppercase;">Size Demand Leader</div>
                            <div style="font-size:1.45rem; font-weight:800; color:#C5A059; font-family:'Playfair Display', serif;">Size L (36%)</div>
                        </div>
                    </div>

                    <div style="font-size:0.85rem; font-weight:700; color:#4A382A; margin-bottom:0.5rem;">
                        Seasonal Trend Intelligence:
                    </div>
                    <ul style="padding-left:1.2rem; font-size:0.85rem; color:#5A4736; line-height:1.7;">
                        <li><strong>Royal Navy &amp; Champagne Gold Palettes:</strong> 96% match with winter wedding collections.</li>
                        <li><strong>Structured Collars:</strong> High customer wishlist conversion rate (+34%).</li>
                        <li><strong>Churn Probability:</strong> Extremely low (&lt;4.2%), indicating loyal luxury buyers.</li>
                    </ul>
                </div>
            </div>
        </main>
    </div>

    <!-- AI Hub Scripting -->
    <script>
        const AI_API = '<?= base_url('api/v1/ai/ai_suite.php') ?>';

        async function loadReorderData() {
            try {
                const res = await fetch(`${AI_API}?action=inventory_intelligence`);
                const data = await res.json();
                const container = document.getElementById('reorderRecommendationsList');

                if (data.smart_reorder_recommendations && data.smart_reorder_recommendations.length > 0) {
                    let html = '';
                    data.smart_reorder_recommendations.forEach(item => {
                        html += `
                            <div class="reorder-item">
                                <div>
                                    <div style="font-weight:700; color:#2D1E12;">${item.name}</div>
                                    <div style="font-size:0.78rem; color:#7D6B58;">Stock: ${item.stock} units | Runway: ${item.days_left} days</div>
                                </div>
                                <div style="text-align:right;">
                                    <span class="urgency-badge urgency-${item.urgency}">${item.urgency}</span>
                                    <div style="font-size:0.8rem; font-weight:700; color:#C5A059; margin-top:3px;">+${item.recommended_qty} units</div>
                                </div>
                            </div>
                        `;
                    });
                    container.innerHTML = html;
                } else {
                    container.innerHTML = '<div style="padding:1.5rem; text-align:center; color:#10B981;"><i class="fas fa-check-circle"></i> All inventory levels are optimal!</div>';
                }
            } catch(e) {
                console.warn('AI Inventory fetch error:', e);
            }
        }

        function renderMarkdown(text) {
            let escaped = text.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
            escaped = escaped.replace(/\*\*(.*?)\*\*/g, '<strong>$1</strong>');
            escaped = escaped.replace(/\*(.*?)\*/g, '<em>$1</em>');
            escaped = escaped.replace(/`(.*?)`/g, '<code style="background:rgba(212,175,55,0.15); color:#785A28; padding:2px 5px; border-radius:4px;">$1</code>');
            escaped = escaped.replace(/\n/g, '<br>');
            return escaped;
        }

        async function sendChatMessage() {
            const input = document.getElementById('aiQueryInput');
            const msg = input.value.trim();
            if (!msg) return;

            const chat = document.getElementById('aiChatWindow');
            chat.innerHTML += `<div class="chat-bubble user">${renderMarkdown(msg)}</div>`;
            input.value = '';
            chat.scrollTop = chat.scrollHeight;

            const loadingId = 'ai-loading-' + Date.now();
            chat.innerHTML += `<div class="chat-bubble assistant" id="${loadingId}"><i class="fas fa-spinner fa-spin"></i> Analyzing live database & synthesizing reasoning...</div>`;
            chat.scrollTop = chat.scrollHeight;

            try {
                const formData = new FormData();
                formData.append('action', 'copilot_chat');
                formData.append('message', msg);

                const res = await fetch(AI_API, {
                    method: 'POST',
                    body: formData
                });
                const data = await res.json();
                const loadElem = document.getElementById(loadingId);
                if (loadElem) {
                    loadElem.innerHTML = renderMarkdown(data.reply || 'Analysis completed.');
                }
                chat.scrollTop = chat.scrollHeight;
            } catch(e) {
                const loadElem = document.getElementById(loadingId);
                if (loadElem) {
                    loadElem.innerHTML = 'Pardon me, I encountered a temporary connection glitch. Please retry.';
                }
            }
        }

        function askQuickPrompt(prompt) {
            document.getElementById('aiQueryInput').value = prompt;
            sendChatMessage();
        }

        async function generateProductIntel() {
            const name = document.getElementById('garmentInput').value.trim();
            if (!name) return;

            try {
                const res = await fetch(AI_API, {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({ action: 'generate_product_intelligence', product_name: name })
                });
                const data = await res.json();
                if (data.success) {
                    document.getElementById('intelTitle').textContent = data.ai_title;
                    document.getElementById('intelFabric').textContent = data.ai_fabric;
                    document.getElementById('intelColor').textContent = data.ai_color;
                    document.getElementById('intelDesc').textContent = `"${data.ai_full_description}"`;
                }
            } catch(e) {
                console.warn('Intel generator error:', e);
            }
        }

        function refreshAiMetrics() {
            const icon = document.getElementById('refreshAiIcon');
            icon.classList.add('fa-spin');
            loadReorderData().finally(() => {
                setTimeout(() => icon.classList.remove('fa-spin'), 600);
            });
        }

        document.addEventListener('DOMContentLoaded', () => {
            loadReorderData();
        });
    </script>
</body>
</html>

