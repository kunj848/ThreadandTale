<?php
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/services/UserAuthService.php';
require_once dirname(__DIR__) . '/services/SecurityService.php';

$pageTitle = "My Royal Profile & Atelier Orders — Thread & Tale";
$activeNav = 'profile';
require_once __DIR__ . '/includes/header.php';

$currentUser = UserAuthService::user();
if (!$currentUser) {
    echo '<main class="container" style="padding: 6rem 1rem; text-align: center;">
            <div style="font-size: 3.5rem; color: #B68620; margin-bottom: 1.5rem;"><i class="fas fa-crown"></i></div>
            <h1 class="font-heading" style="font-size: 2.2rem; color: var(--tt-text-main, #1A120B); margin-bottom: 0.8rem;">Please Sign In to View Profile</h1>
            <p style="color: var(--tt-text-sub, #796856); margin-bottom: 2rem; max-width: 480px; margin-inline: auto;">Access your Thread &amp; Tale Haute Couture profile, personal concierge, saved salon bag and past bespoke creations.</p>
            <a href="javascript:void(0)" onclick="if(typeof openAtelierAuthModal === \'function\'){ openAtelierAuthModal(); } else { window.location.href=\'' . base_url('client/login.php') . '\'; }" class="btn btn-gold" style="padding: 0.9rem 2.2rem; border-radius: 50px; text-decoration: none; font-weight: 700;">Sign In / Register</a>
          </main>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

require_once dirname(__DIR__) . '/services/MongoDBService.php';

$mongo = MongoDBService::getInstance();
$userId = (int)($currentUser['id'] ?? 0);
$userEmail = strtolower(trim($currentUser['email'] ?? ''));
$userName = trim($currentUser['username'] ?? 'Royal Client');
$customerUid = trim($currentUser['customer_uid'] ?? ('TT-USER-' . strtoupper(substr(md5($userEmail), 0, 6))));
$authProvider = trim($currentUser['auth_provider'] ?? 'google');
$createdAt = $currentUser['created_at'] ?? date('Y-m-d H:i:s');
$lastLoginAt = $currentUser['last_login_at'] ?? date('Y-m-d H:i:s');

// Fetch user's orders purely from MongoDB Atlas
$orders = [];
try {
    if ($mongo->isConnected() && !empty($userEmail)) {
        $filter = [
            '$or' => [
                ['customer_email' => $userEmail],
                ['customer_email' => new MongoDB\BSON\Regex('^' . preg_quote($userEmail, '/') . '$', 'i')]
            ]
        ];
        if (!empty($customerUid)) {
            $filter['$or'][] = ['customer_uid' => $customerUid];
        }
        $orders = $mongo->find('orders', $filter, ['sort' => ['created_at' => -1]]);
    }
} catch (\Throwable $e) {
    error_log("[Client Profile Orders Error] " . $e->getMessage());
    $orders = [];
}

$totalSpent = 0.0;
foreach ($orders as $ord) {
    $totalSpent += (float)($ord['total_amount'] ?? 0);
}
?>

<style>
/* Frosted Glass Luxury Styling for Atelier Profile */
.tt-glass-card {
    background: rgba(26, 17, 12, 0.75);
    backdrop-filter: blur(24px);
    -webkit-backdrop-filter: blur(24px);
    border: 1px solid rgba(212, 175, 55, 0.35);
    border-radius: 24px;
    box-shadow: 0 20px 50px rgba(0, 0, 0, 0.6), 0 0 30px rgba(212, 175, 55, 0.08);
    transition: transform 0.3s ease, border-color 0.3s ease, box-shadow 0.3s ease;
}

.tt-glass-card:hover {
    border-color: rgba(212, 175, 55, 0.55);
}

.tt-stat-card {
    background: rgba(255, 255, 255, 0.03);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    border: 1px solid rgba(212, 175, 55, 0.22);
    border-radius: 20px;
    padding: 1.5rem 1.25rem;
    text-align: center;
    position: relative;
    overflow: hidden;
    transition: all 0.3s ease;
}

.tt-stat-card:hover {
    transform: translateY(-4px);
    background: rgba(212, 175, 55, 0.06);
    border-color: rgba(212, 175, 55, 0.45);
    box-shadow: 0 12px 30px rgba(0, 0, 0, 0.4);
}

.tt-order-item-card {
    background: rgba(255, 255, 255, 0.025);
    backdrop-filter: blur(16px);
    -webkit-backdrop-filter: blur(16px);
    border: 1px solid rgba(212, 175, 55, 0.2);
    border-radius: 18px;
    padding: 1.35rem 1.6rem;
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 1.25rem;
    transition: all 0.25s ease;
}

.tt-order-item-card:hover {
    border-color: rgba(212, 175, 55, 0.45);
    background: rgba(255, 255, 255, 0.04);
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.3);
}

/* Light Mode Overrides for Crisp Luxury Look */
[data-theme="light"] .tt-glass-card {
    background: rgba(255, 252, 247, 0.88) !important;
    border: 1px solid rgba(197, 160, 89, 0.4) !important;
    box-shadow: 0 20px 45px rgba(30, 20, 10, 0.08), 0 0 25px rgba(212, 175, 55, 0.1) !important;
}
[data-theme="light"] .tt-glass-card h1,
[data-theme="light"] .tt-glass-card h2,
[data-theme="light"] .tt-glass-card h3 {
    color: #1A120B !important;
}
[data-theme="light"] .tt-glass-card p,
[data-theme="light"] .tt-glass-card .sub-text {
    color: #5C4A3A !important;
}
[data-theme="light"] .tt-stat-card {
    background: rgba(255, 255, 255, 0.7) !important;
    border-color: rgba(197, 160, 89, 0.35) !important;
}
[data-theme="light"] .tt-stat-card .stat-label {
    color: #6E5A47 !important;
}
[data-theme="light"] .tt-order-item-card {
    background: rgba(255, 255, 255, 0.75) !important;
    border-color: rgba(197, 160, 89, 0.3) !important;
}
[data-theme="light"] .tt-order-item-card .order-title {
    color: #B68620 !important;
}
[data-theme="light"] .tt-order-item-card .order-date {
    color: #7A6958 !important;
}
[data-theme="light"] .tt-order-item-card .order-price {
    color: #1A120B !important;
}
</style>

<div class="tt-profile-page-wrapper" style="padding: 2.5rem 1.25rem 6rem; max-width: 1220px; margin: 0 auto;">
    
    <!-- Profile Hero Glass Card -->
    <div class="tt-glass-card" style="padding: 2.5rem 2.2rem; margin-bottom: 2.2rem; position: relative; overflow: hidden;">
        <!-- Watermark Crown -->
        <div style="position: absolute; right: -25px; top: -35px; font-size: 14rem; color: rgba(212, 175, 55, 0.04); pointer-events: none; font-family: serif;">
            <i class="fas fa-crown"></i>
        </div>

        <div style="display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 2rem; position: relative; z-index: 2;">
            <div style="display: flex; align-items: center; gap: 1.6rem; flex-wrap: wrap;">
                <!-- Glowing Monogram Avatar -->
                <div style="position: relative;">
                    <div style="width: 86px; height: 86px; border-radius: 50%; background: linear-gradient(135deg, #F5D77F 0%, #D4AF37 55%, #996515 100%); border: 3px solid #ECC880; color: #120C08; display: flex; align-items: center; justify-content: center; font-size: 2.4rem; font-weight: 800; box-shadow: 0 10px 30px rgba(212, 175, 55, 0.4);">
                        <?= strtoupper(substr($userName, 0, 1)) ?>
                    </div>
                    <span style="position: absolute; bottom: 2px; right: 2px; width: 22px; height: 22px; border-radius: 50%; background: #10B981; border: 2.5px solid #160F0B; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 0.65rem;" title="Account Active">
                        <i class="fas fa-check"></i>
                    </span>
                </div>

                <div>
                    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap; margin-bottom: 6px;">
                        <h1 style="font-family: var(--tt-font-heading, 'Playfair Display', serif); font-size: 2.1rem; color: #FAF5EE; margin: 0; line-height: 1.2;">
                            <?= e($userName) ?>
                        </h1>
                        <span style="display: inline-flex; align-items: center; gap: 5px; padding: 4px 12px; border-radius: 50px; background: rgba(16, 185, 129, 0.18); color: #10B981; font-size: 0.78rem; font-weight: 700; border: 1px solid rgba(16, 185, 129, 0.45);">
                            <i class="fas fa-shield-alt"></i> Verified Patron
                        </span>
                    </div>

                    <div style="color: #ECC880; font-size: 1.05rem; font-weight: 600; display: flex; align-items: center; gap: 8px; margin-bottom: 8px;">
                        <i class="far fa-envelope" style="color: #ECC880;"></i> <?= e($userEmail) ?>
                    </div>

                    <div class="sub-text" style="color: #A89B8C; font-size: 0.86rem; display: flex; flex-wrap: wrap; gap: 14px; align-items: center;">
                        <span>Client ID: <strong style="color: #F5D77F; font-family: monospace; letter-spacing: 0.5px;"><?= e($customerUid) ?></strong></span>
                        <span style="opacity: 0.4;">&bull;</span>
                        <span>Auth: <strong style="color: #FAF5EE; text-transform: capitalize;"><?= e($authProvider) ?></strong></span>
                        <span style="opacity: 0.4;">&bull;</span>
                        <span>Member Since: <?= date('M d, Y', strtotime($createdAt)) ?></span>
                    </div>
                </div>
            </div>

            <!-- Profile Actions -->
            <div style="display: flex; align-items: center; gap: 12px; flex-wrap: wrap;">
                <a href="<?= base_url('client/checkout.php') ?>" style="padding: 11px 22px; border-radius: 50px; background: linear-gradient(135deg, #F5D77F 0%, #D4AF37 60%, #B8860B 100%); color: #0E0A06; font-weight: 800; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; font-size: 0.9rem; box-shadow: 0 6px 20px rgba(212, 175, 55, 0.35); transition: transform 0.2s;" onmouseover="this.style.transform='translateY(-2px)'" onmouseout="this.style.transform='none'">
                    <i class="fas fa-shopping-bag"></i> View Salon Bag
                </a>
                <a href="javascript:void(0)" onclick="confirmAtelierLogout()" style="padding: 10px 20px; border-radius: 50px; background: rgba(239, 68, 68, 0.15); border: 1.5px solid rgba(239, 68, 68, 0.45); color: #FCA5A5; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; font-size: 0.88rem; cursor: pointer; transition: all 0.2s;" onmouseover="this.style.background='rgba(239, 68, 68, 0.25)'" onmouseout="this.style.background='rgba(239, 68, 68, 0.15)'">
                    <i class="fas fa-sign-out-alt"></i> Sign Out
                </a>
            </div>
        </div>
    </div>

    <!-- Stat Metrics Row -->
    <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(230px, 1fr)); gap: 1.25rem; margin-bottom: 2.2rem;">
        <div class="tt-stat-card">
            <div class="stat-label" style="color: #A89B8C; font-size: 0.84rem; text-transform: uppercase; letter-spacing: 0.08em; font-weight: 600; margin-bottom: 8px;">
                Total Bespoke Orders
            </div>
            <div style="font-size: 2.2rem; font-weight: 800; color: #F5D77F; line-height: 1;">
                <?= count($orders) ?>
            </div>
            <div style="font-size: 0.74rem; color: #7A6958; margin-top: 6px;">Confirmed Creations</div>
        </div>

        <div class="tt-stat-card">
            <div class="stat-label" style="color: #A89B8C; font-size: 0.84rem; text-transform: uppercase; letter-spacing: 0.08em; font-weight: 600; margin-bottom: 8px;">
                Couture Investment
            </div>
            <div style="font-size: 2.2rem; font-weight: 800; color: #10B981; line-height: 1;">
                &#8377;<?= number_format($totalSpent, 2) ?>
            </div>
            <div style="font-size: 0.74rem; color: #7A6958; margin-top: 6px;">Total Patron Value</div>
        </div>

        <div class="tt-stat-card">
            <div class="stat-label" style="color: #A89B8C; font-size: 0.84rem; text-transform: uppercase; letter-spacing: 0.08em; font-weight: 600; margin-bottom: 8px;">
                Atelier Tier
            </div>
            <div style="font-size: 1.65rem; font-weight: 800; color: #F5D77F; line-height: 1.2; display: flex; align-items: center; justify-content: center; gap: 8px;">
                <i class="fas fa-crown" style="color: #ECC880; font-size: 1.2rem;"></i> Haute Elite
            </div>
            <div style="font-size: 0.74rem; color: #7A6958; margin-top: 6px;">VIP Priority Processing</div>
        </div>

        <div class="tt-stat-card">
            <div class="stat-label" style="color: #A89B8C; font-size: 0.84rem; text-transform: uppercase; letter-spacing: 0.08em; font-weight: 600; margin-bottom: 8px;">
                Last Active Session
            </div>
            <div style="font-size: 1.2rem; font-weight: 700; color: #FAF5EE; margin-top: 2px;">
                <?= date('M d, Y', strtotime($lastLoginAt)) ?>
            </div>
            <div style="font-size: 0.76rem; color: #ECC880; margin-top: 4px; font-weight: 600;">
                <?= date('h:i A', strtotime($lastLoginAt)) ?>
            </div>
        </div>
    </div>

    <!-- Orders Section (With Smooth Anchor for #orders) -->
    <div id="orders" class="tt-glass-card" style="padding: 2.2rem 2rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.8rem; flex-wrap: wrap; gap: 1rem; border-bottom: 1px solid rgba(212, 175, 55, 0.2); padding-bottom: 1rem;">
            <div>
                <h2 style="font-family: var(--tt-font-heading, 'Playfair Display', serif); font-size: 1.75rem; color: #FAF5EE; margin: 0; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-receipt" style="color: #F5D77F;"></i> My Bespoke Orders
                </h2>
                <p class="sub-text" style="color: #A89B8C; font-size: 0.86rem; margin: 4px 0 0;">
                    Download tax invoices, track delivery stages, and view handcrafted couture reservations.
                </p>
            </div>
            <a href="<?= base_url('client/products.php') ?>" style="color: #ECC880; font-weight: 700; text-decoration: none; font-size: 0.9rem; display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; background: rgba(212, 175, 55, 0.1); border-radius: 50px; border: 1px solid rgba(212, 175, 55, 0.3);">
                Explore Haute Catalog <i class="fas fa-arrow-right" style="font-size: 0.75rem;"></i>
            </a>
        </div>

        <?php if (empty($orders)): ?>
            <div style="text-align: center; padding: 4rem 1.5rem; color: #A89B8C;">
                <div style="font-size: 3.5rem; color: #ECC880; margin-bottom: 1.25rem;"><i class="fas fa-box-open"></i></div>
                <h3 style="font-size: 1.4rem; color: #FAF5EE; margin-bottom: 0.5rem; font-family: var(--tt-font-heading, serif);">No Orders Reserved Yet</h3>
                <p style="max-width: 480px; margin: 0 auto 1.75rem; font-size: 0.94rem; line-height: 1.6;">Your bespoke wardrobe awaits. Browse our opulent handcrafted sarees, bridal lehengas, and royal suits.</p>
                <a href="<?= base_url('client/products.php') ?>" style="padding: 12px 28px; border-radius: 50px; background: linear-gradient(135deg, #F5D77F 0%, #D4AF37 100%); color: #120C08; font-weight: 800; text-decoration: none; display: inline-block; box-shadow: 0 4px 15px rgba(212, 175, 55, 0.3);">Explore Collections</a>
            </div>
        <?php else: ?>
            <div style="display: flex; flex-direction: column; gap: 1.25rem;">
                <?php foreach ($orders as $ord): 
                    $oStatus = strtolower($ord['status'] ?? 'pending');
                    $statusColor = in_array($oStatus, ['completed', 'delivered']) ? '#10B981' : ($oStatus === 'shipped' ? '#3B82F6' : '#F59E0B');
                    $orderNum = $ord['order_number'] ?? ('ORD-' . $ord['id']);
                    $createdTime = !empty($ord['created_at']) ? strtotime($ord['created_at']) : time();
                    $formattedDate = date('M d, Y', $createdTime) . ' &bull; ' . date('h:i A', $createdTime);
                    
                    // Invoice path resolver
                    $invoiceLink = !empty($ord['invoice_pdf']) 
                        ? base_url($ord['invoice_pdf']) 
                        : base_url("assets/uploads/invoices/invoice_{$orderNum}.pdf");
                ?>
                    <div class="tt-order-item-card">
                        <div style="display: flex; align-items: center; gap: 1.25rem; flex-wrap: wrap;">
                            <div style="width: 50px; height: 50px; border-radius: 14px; background: rgba(212, 175, 55, 0.15); border: 1.5px solid rgba(212, 175, 55, 0.35); color: #F5D77F; display: flex; align-items: center; justify-content: center; font-size: 1.35rem;">
                                <i class="fas fa-shopping-bag"></i>
                            </div>
                            <div>
                                <div class="order-title" style="font-weight: 800; color: #F5D77F; font-size: 1.1rem; letter-spacing: 0.5px;">
                                    #<?= e($orderNum) ?>
                                </div>
                                <div class="order-date" style="font-size: 0.8rem; color: #A89B8C; margin-top: 3px;">
                                    Placed on <?= $formattedDate ?>
                                </div>
                            </div>
                        </div>

                        <div>
                            <div style="font-size: 0.76rem; color: #A89B8C; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 2px;">Total Amount</div>
                            <div class="order-price" style="font-size: 1.25rem; font-weight: 800; color: #FAF5EE;">
                                &#8377;<?= number_format((float)($ord['total_amount'] ?? 0), 2) ?>
                            </div>
                        </div>

                        <div>
                            <span style="display: inline-flex; align-items: center; gap: 6px; padding: 5px 14px; border-radius: 50px; background: <?= $statusColor ?>20; color: <?= $statusColor ?>; font-weight: 800; font-size: 0.78rem; border: 1.5px solid <?= $statusColor ?>50; text-transform: uppercase; letter-spacing: 0.06em;">
                                <i class="fas fa-circle" style="font-size: 0.45rem;"></i> <?= ucfirst($oStatus) ?>
                            </span>
                        </div>

                        <div>
                            <a href="<?= e($invoiceLink) ?>" target="_blank" style="padding: 9px 18px; border-radius: 50px; background: rgba(212, 175, 55, 0.14); border: 1.5px solid #C5A059; color: #ECC880; font-size: 0.84rem; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.2); transition: all 0.2s;" onmouseover="this.style.background='#C5A059'; this.style.color='#120C08';" onmouseout="this.style.background='rgba(212, 175, 55, 0.14)'; this.style.color='#ECC880';" title="Download Official Tax Invoice PDF">
                                <i class="fas fa-file-pdf"></i> Download Invoice PDF
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
