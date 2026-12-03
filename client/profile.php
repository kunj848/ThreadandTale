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
require_once dirname(__DIR__) . '/services/ProductService.php';

$mongo = MongoDBService::getInstance();
$userId = (string)($currentUser['id'] ?? '0');
$userEmail = strtolower(trim($currentUser['email'] ?? ''));
$userName = trim($currentUser['username'] ?? 'Royal Client');
$customerUid = trim($currentUser['customer_uid'] ?? ('TT-USER-' . strtoupper(substr(md5($userEmail), 0, 6))));
$authProvider = trim($currentUser['auth_provider'] ?? 'google');
$createdAt = $currentUser['created_at'] ?? date('Y-m-d H:i:s');
$lastLoginAt = $currentUser['last_login_at'] ?? date('Y-m-d H:i:s');

// Fetch user's wishlist from MongoDB Atlas (with SQLite fallback) & enrich from ProductService
$wishlistItems = [];
$wlRecords = [];
try {
    if ($mongo->isConnected() && !empty($userEmail)) {
        $wlDocs = $mongo->find('wishlists', [
            '$or' => [
                ['user_email' => $userEmail],
                ['user_id' => $userId]
            ]
        ], ['sort' => ['created_at' => -1]]);
        if (is_array($wlDocs)) {
            $wlRecords = $wlDocs;
        }
    }
} catch (\Throwable $e) {
    error_log("[Client Profile Wishlist Error] " . $e->getMessage());
}
if (empty($wlRecords)) {
    try {
        $db = Database::getInstance();
        $pdo = $db->getPdo();
        if ($pdo) {
            $stmt = $pdo->prepare("SELECT * FROM wishlists WHERE LOWER(user_email) = ? OR user_id = ? ORDER BY created_at DESC");
            $stmt->execute([$userEmail, $userId]);
            $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
            if (is_array($rows)) $wlRecords = $rows;
        }
    } catch (\Throwable $e) {}
}
$wlSeen = [];
foreach ($wlRecords as $rec) {
    $pid = trim((string)($rec['product_id'] ?? ''));
    if ($pid === '' || isset($wlSeen[$pid])) continue;
    $wlSeen[$pid] = true;

    $liveProd = ProductService::getProductById($pid);
    if (!$liveProd && !empty($rec['product_slug'])) {
        $liveProd = ProductService::getProductBySlug((string)$rec['product_slug']);
    }
    $name = $liveProd['name'] ?? ($rec['product_name'] ?? 'Haute Couture Piece');
    $slug = $liveProd['slug'] ?? ($rec['product_slug'] ?? '');
    $price = isset($liveProd['price']) ? (float)$liveProd['price'] : (float)($rec['product_price'] ?? 0);
    $origPrice = isset($liveProd['sale_price']) && (float)$liveProd['sale_price'] > 0 ? (float)$liveProd['sale_price'] : (float)($rec['original_price'] ?? 0);
    $imgRaw = $liveProd['image_url'] ?? ($rec['product_image'] ?? 'assets/images/logo.jpg');
    $imgUrl = (str_starts_with($imgRaw, 'http') || str_starts_with($imgRaw, '/')) ? $imgRaw : asset($imgRaw);
    $stock = isset($liveProd['stock_quantity']) ? (int)$liveProd['stock_quantity'] : 10;
    $url = !empty($slug) ? base_url('client/product-details.php?slug=' . urlencode($slug)) : ($rec['product_url'] ?? base_url('client/products.php'));

    $wishlistItems[] = [
        'product_id' => $pid,
        'name' => $name,
        'price' => $price,
        'original_price' => $origPrice,
        'image' => $imgUrl,
        'stock_quantity' => $stock,
        'in_stock' => $stock > 0,
        'url' => $url,
        'created_at' => (string)($rec['created_at'] ?? date('Y-m-d H:i:s'))
    ];
}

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

        <a href="#wishlist" class="tt-stat-card" style="text-decoration: none; display: block;">
            <div class="stat-label" style="color: #A89B8C; font-size: 0.84rem; text-transform: uppercase; letter-spacing: 0.08em; font-weight: 600; margin-bottom: 8px;">
                Saved Wishlist
            </div>
            <div id="profileWishlistStatCount" style="font-size: 2.2rem; font-weight: 800; color: #E11D48; line-height: 1;">
                <?= count($wishlistItems) ?>
            </div>
            <div style="font-size: 0.74rem; color: #7A6958; margin-top: 6px;">❤️ Curated Pieces</div>
        </a>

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

    <!-- ======================================================================
         MY WISHLIST SECTION (#wishlist)
         ====================================================================== -->
    <div id="wishlist" class="tt-glass-card" style="padding: 2.2rem 2rem; margin-top: 2.2rem;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.8rem; flex-wrap: wrap; gap: 1rem; border-bottom: 1px solid rgba(212, 175, 55, 0.2); padding-bottom: 1rem;">
            <div>
                <h2 style="font-family: var(--tt-font-heading, 'Playfair Display', serif); font-size: 1.75rem; color: #FAF5EE; margin: 0; display: flex; align-items: center; gap: 10px;">
                    <i class="fas fa-heart" style="color: #E11D48;"></i> My Wishlist
                </h2>
                <p class="sub-text" style="color: #A89B8C; font-size: 0.86rem; margin: 4px 0 0;">
                    Your curated favourites saved in MongoDB Atlas. Move pieces to your shopping bag anytime.
                </p>
            </div>
            <a href="<?= base_url('client/products.php') ?>" style="color: #ECC880; font-weight: 700; text-decoration: none; font-size: 0.9rem; display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; background: rgba(212, 175, 55, 0.1); border-radius: 50px; border: 1px solid rgba(212, 175, 55, 0.3);">
                Discover More <i class="fas fa-arrow-right" style="font-size: 0.75rem;"></i>
            </a>
        </div>

        <div id="profileWishlistEmptyState" style="display: <?= empty($wishlistItems) ? 'block' : 'none' ?>; text-align: center; padding: 4rem 1.5rem; color: #A89B8C;">
            <div style="font-size: 3.5rem; color: #E11D48; margin-bottom: 1.25rem;"><i class="far fa-heart"></i></div>
            <h3 style="font-size: 1.45rem; color: #FAF5EE; margin-bottom: 0.5rem; font-family: var(--tt-font-heading, serif);">Your Wishlist is Waiting</h3>
            <p style="max-width: 480px; margin: 0 auto 1.75rem; font-size: 0.94rem; line-height: 1.6;">Save your favourite styles and find them here whenever you need them.</p>
            <a href="<?= base_url('client/products.php') ?>" class="lux-btn-gold">Shop Now &rarr;</a>
        </div>

        <div id="profileWishlistGrid" class="lux-product-grid" style="<?= empty($wishlistItems) ? 'display:none;' : '' ?>">
            <?php foreach ($wishlistItems as $wl):
                $wlPrice = (float)$wl['price'];
                $wlOrig = (float)$wl['original_price'];
                $wlDiscount = ($wlOrig > $wlPrice && $wlPrice > 0) ? round((($wlOrig - $wlPrice) / $wlOrig) * 100) : 0;
                $wlDate = !empty($wl['created_at']) ? date('M d, Y', strtotime($wl['created_at'])) : date('M d, Y');
            ?>
                <div class="tt-product-card lux-3d-tilt" id="wlCard_<?= e($wl['product_id']) ?>">
                    <div class="tt-card-media">
                        <a href="<?= e($wl['url']) ?>">
                            <img src="<?= e($wl['image']) ?>" alt="<?= e($wl['name']) ?>" class="tt-card-img" loading="lazy">
                        </a>
                        <?php if ($wlDiscount > 0): ?>
                            <div class="tt-card-badges">
                                <span class="tt-badge tt-badge-sale"><?= $wlDiscount ?>% OFF</span>
                            </div>
                        <?php endif; ?>
                        <button type="button" class="tt-wishlist-btn is-active" onclick="removeProfileWishlistItem('<?= e($wl['product_id']) ?>', this)" title="Remove from Wishlist" aria-label="Remove from Wishlist">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </div>
                    <div class="tt-card-body">
                        <h3 class="tt-card-title">
                            <a href="<?= e($wl['url']) ?>"><?= e($wl['name']) ?></a>
                        </h3>
                        <div class="tt-card-price-row">
                            <span class="tt-price-current">&#8377;<?= number_format($wlPrice) ?></span>
                            <?php if ($wlOrig > $wlPrice): ?>
                                <span class="tt-price-original">&#8377;<?= number_format($wlOrig) ?></span>
                            <?php endif; ?>
                        </div>
                        <div class="tt-stock-indicator" style="margin-bottom: 0.75rem;">
                            <span class="tt-stock-dot <?= $wl['in_stock'] ? 'in-stock' : 'out-of-stock' ?>"></span>
                            <span><?= $wl['in_stock'] ? 'In Stock' : 'Out of Stock' ?> &bull; Saved <?= e($wlDate) ?></span>
                        </div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px;">
                            <a href="<?= e($wl['url']) ?>" class="lux-btn-outline" style="padding: 8px 10px; font-size: 0.78rem;">View Product</a>
                            <?php if ($wl['in_stock']): ?>
                                <button type="button" class="lux-btn-gold" style="padding: 8px 10px; font-size: 0.78rem;" onclick="addWishlistItemToCart('<?= e($wl['product_id']) ?>', '<?= e(addslashes($wl['name'])) ?>', <?= $wlPrice ?>, '<?= e($wl['image']) ?>')">Add to Cart</button>
                            <?php else: ?>
                                <button type="button" class="lux-btn-outline" disabled style="padding: 8px 10px; font-size: 0.78rem; opacity: 0.5; cursor: not-allowed;">Sold Out</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</div>

<script>
function removeProfileWishlistItem(productId, btn) {
    if (btn) btn.disabled = true;
    var apiUrl = (window.BASE_URL ? window.BASE_URL.replace(/\/+$/, '') : '') + '/client/api/wishlist.php';
    fetch(apiUrl, {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        credentials: 'same-origin',
        body: JSON.stringify({ action: 'remove', product_id: String(productId) })
    })
    .then(function(r) { return r.json(); })
    .then(function(data) {
        if (data && data.success) {
            var card = (btn && btn.closest('.tt-product-card')) || document.getElementById('wlCard_' + productId);
            if (card) {
                card.style.transition = 'opacity 0.25s ease, transform 0.25s ease';
                card.style.opacity = '0';
                card.style.transform = 'scale(0.94)';
                setTimeout(function() {
                    if (card && card.parentNode) card.parentNode.removeChild(card);
                    var grid = document.getElementById('profileWishlistGrid');
                    var empty = document.getElementById('profileWishlistEmptyState');
                    if (grid && grid.querySelectorAll('.tt-product-card').length === 0) {
                        grid.style.display = 'none';
                        if (empty) empty.style.display = 'block';
                    }
                }, 250);
            }
            var statEl = document.getElementById('profileWishlistStatCount');
            if (statEl) statEl.textContent = data.wishlist_count ?? 0;
            if (typeof window.syncServerWishlist === 'function') window.syncServerWishlist();
            if (typeof window.showToast === 'function') window.showToast('Removed from your Wishlist', 'success');
        } else if (btn) {
            btn.disabled = false;
        }
    })
    .catch(function() {
        if (btn) btn.disabled = false;
    });
}

function addWishlistItemToCart(id, name, price, image) {
    if (window.CartStore && typeof window.CartStore.getItems === 'function') {
        var items = window.CartStore.getItems();
        var idx = items.findIndex(function(i) { return String(i.id) === String(id) && String(i.size || 'M').toUpperCase() === 'M'; });
        if (idx >= 0) {
            items[idx].quantity = (parseInt(items[idx].quantity) || 1) + 1;
        } else {
            items.push({ id: id, name: name, price: parseFloat(price) || 0, quantity: 1, size: 'M', color: 'Standard', image: image, is_checked: true });
        }
        window.CartStore.saveItems(items);
        if (typeof window.showToast === 'function') window.showToast('Added "' + name + '" to your Shopping Bag!', 'success');
    }
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
