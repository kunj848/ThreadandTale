<?php
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/services/UserAuthService.php';
require_once dirname(__DIR__) . '/services/SecurityService.php';

$pageTitle = "My Bespoke Orders — Thread & Tale Haute Couture";
$activeNav = 'orders';
require_once __DIR__ . '/includes/header.php';

$currentUser = UserAuthService::user();
if (!$currentUser) {
    echo '<main class="container" style="padding: 6rem 1rem; text-align: center;">
            <div style="font-size: 3.5rem; color: #B68620; margin-bottom: 1.5rem;"><i class="fas fa-lock"></i></div>
            <h1 class="font-heading" style="font-size: 2.2rem; color: #1A120B; margin-bottom: 0.8rem;">Please Sign In to Access Your Orders</h1>
            <p style="color: #796856; margin-bottom: 2rem; max-width: 480px; margin-inline: auto;">Track your couture orders, view delivery status and download official tax invoices.</p>
            <a href="' . base_url('client/login.php?redirect=' . urlencode(base_url('client/orders.php'))) . '" class="btn btn-gold" style="padding: 0.9rem 2.2rem; border-radius: 50px; text-decoration: none; font-weight: 700;">Sign In to Account</a>
          </main>';
    require_once __DIR__ . '/includes/footer.php';
    exit;
}

require_once dirname(__DIR__) . '/services/MongoDBService.php';

$mongo = MongoDBService::getInstance();
$userId = (int)($currentUser['id'] ?? 0);
$userEmail = strtolower(trim($currentUser['email'] ?? ''));

$orders = [];
try {
    if ($mongo->isConnected() && !empty($userEmail)) {
        $filter = [
            '$or' => [
                ['customer_email' => $userEmail],
                ['customer_email' => new MongoDB\BSON\Regex('^' . preg_quote($userEmail, '/') . '$', 'i')]
            ]
        ];
        if (!empty($currentUser['customer_uid'])) {
            $filter['$or'][] = ['customer_uid' => $currentUser['customer_uid']];
        }
        $orders = $mongo->find('orders', $filter, ['sort' => ['created_at' => -1]]);
    }
} catch (\Throwable $e) {
    error_log("[Client Orders Fetch Error] " . $e->getMessage());
    $orders = [];
}
?>

<style>
.orders-wrapper { padding-top: 3rem; padding-bottom: 6rem; min-height: 70vh; }
.order-card {
    background: #FFFFFF;
    border: 1px solid #E8DFD1;
    border-radius: 20px;
    padding: 1.8rem;
    margin-bottom: 1.75rem;
    box-shadow: 0 8px 24px rgba(0, 0, 0, 0.03);
    transition: transform 0.25s ease, box-shadow 0.25s ease;
}
.order-card:hover {
    transform: translateY(-2px);
    box-shadow: 0 12px 32px rgba(182, 134, 32, 0.08);
}
.order-header-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 1rem;
    padding-bottom: 1.25rem;
    border-bottom: 1px dashed #E8DFD1;
    margin-bottom: 1.25rem;
}
.order-badge-pill {
    padding: 5px 14px;
    border-radius: 50px;
    font-size: 0.8rem;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: 0.5px;
    display: inline-flex;
    align-items: center;
    gap: 6px;
}
.badge-confirmed { background: rgba(16, 185, 129, 0.12); color: #059669; }
.order-item-chip {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding: 0.85rem 0;
    border-bottom: 1px solid #FAF5EE;
}
.order-item-chip:last-child { border-bottom: none; }
</style>

<main class="container orders-wrapper">
    <!-- Breadcrumb & Header -->
    <div style="margin-bottom: 2.5rem;">
        <div style="font-size: 0.85rem; color: #8C7866; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.35rem;">
            Home &rsaquo; Account &rsaquo; My Orders
        </div>
        <div style="display: flex; justify-content: space-between; align-items: flex-end; flex-wrap: wrap; gap: 1rem;">
            <div>
                <h1 class="font-heading" style="font-size: clamp(2rem, 3.5vw, 2.8rem); color: #1A120B; margin: 0 0 0.4rem 0;">
                    My Bespoke Orders
                </h1>
                <p style="color: #796856; margin: 0; font-size: 0.95rem;">
                    Track shipping delivery and access official tax invoices for your couture purchases.
                </p>
            </div>
            <a href="<?= base_url('client/products.php') ?>" class="btn" style="background: #1A120B; color: #FFFFFF; border-radius: 50px; padding: 0.75rem 1.6rem; font-size: 0.88rem; font-weight: 700; text-decoration: none;">
                <i class="fas fa-shopping-bag" style="color: #C59B27; margin-right: 6px;"></i> Continue Shopping
            </a>
        </div>
    </div>

    <?php if (empty($orders)): ?>
        <div style="text-align: center; padding: 5rem 1.5rem; background: #FFFFFF; border: 1.5px dashed #E8DFD1; border-radius: 24px;">
            <div style="font-size: 3.5rem; color: #C59B27; margin-bottom: 1rem; opacity: 0.85;">
                <i class="fas fa-box-open"></i>
            </div>
            <h2 class="font-heading" style="font-size: 1.8rem; color: #1A120B; margin-bottom: 0.5rem;">No Orders Placed Yet</h2>
            <p style="color: #796856; max-width: 440px; margin: 0 auto 2rem; font-size: 0.95rem; line-height: 1.6;">
                You haven't placed any orders yet. Discover our artisanal kurtis, sherwanis, and bespoke collections.
            </p>
            <a href="<?= base_url('client/products.php') ?>" class="btn btn-gold" style="padding: 0.9rem 2.2rem; border-radius: 50px; text-decoration: none; font-weight: 700;">
                Discover Collections
            </a>
        </div>
    <?php else: ?>
        <div style="display: grid; gap: 1.5rem;">
            <?php foreach ($orders as $ord): 
                // Orders in MongoDB Atlas embed order items directly inside 'items' array
                $itemsInOrder = $ord['items'] ?? [];
            ?>
                <div class="order-card">
                    <!-- Top Order Info Bar -->
                    <div class="order-header-row">
                        <div style="display: flex; align-items: center; gap: 14px; flex-wrap: wrap;">
                            <span style="font-family: monospace; font-size: 1.15rem; font-weight: 800; color: #1A120B;">
                                #<?= e($ord['order_number']) ?>
                            </span>
                            <span class="order-badge-pill badge-confirmed">
                                <i class="fas fa-check-circle"></i> <?= strtoupper(e($ord['status'] ?? 'CONFIRMED')) ?>
                            </span>
                            <span style="font-size: 0.85rem; color: #796856;">
                                <i class="far fa-calendar-alt"></i> <?= date('M d, Y &bull; h:i A', strtotime($ord['created_at'])) ?>
                            </span>
                        </div>

                        <!-- Right Total & PDF Invoice Button -->
                        <div style="display: flex; align-items: center; gap: 1rem; flex-wrap: wrap;">
                            <div style="text-align: right;">
                                <div style="font-size: 0.75rem; color: #796856; text-transform: uppercase; font-weight: 700;">Grand Total (COD)</div>
                                <div style="font-size: 1.35rem; font-weight: 800; color: #B68620;">
                                    <?= format_price($ord['total_amount']) ?>
                                </div>
                            </div>
                            <?php if (!empty($ord['invoice_pdf'])): ?>
                                <a href="<?= base_url($ord['invoice_pdf']) ?>" target="_blank" class="btn" style="background: #1A120B; color: #FFFFFF; border-radius: 12px; padding: 0.65rem 1.25rem; font-size: 0.82rem; font-weight: 700; text-decoration: none; display: inline-flex; align-items: center; gap: 6px;">
                                    <i class="fas fa-file-pdf" style="color: #C59B27;"></i> Invoice PDF
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>

                    <!-- Delivery Arrival Notice Banner -->
                    <div style="background: #FFFDF9; border: 1px solid #E8DFD1; border-radius: 12px; padding: 12px 16px; margin-bottom: 1.25rem; display: flex; align-items: center; gap: 12px;">
                        <i class="fas fa-shipping-fast" style="font-size: 1.4rem; color: #B68620;"></i>
                        <div>
                            <div style="font-weight: 700; font-size: 0.92rem; color: #1A120B;">
                                Guaranteed Delivery Within 1 or 2 Days Arrival
                            </div>
                            <div style="font-size: 0.82rem; color: #796856; margin-top: 2px;">
                                Destination: <?= e($ord['shipping_address']) ?>, <?= e($ord['taluka'] ?? '') ?>, <?= e($ord['district'] ?? ($ord['city'] ?? '')) ?>, <?= e($ord['state'] ?? '') ?> - <?= e($ord['postal_code']) ?>
                            </div>
                        </div>
                    </div>

                    <!-- Items in Order -->
                    <?php if (!empty($itemsInOrder)): ?>
                        <div style="background: #FAF5EE; border-radius: 12px; padding: 14px 18px;">
                            <div style="font-size: 0.8rem; font-weight: 800; text-transform: uppercase; color: #8C7866; margin-bottom: 8px; letter-spacing: 0.5px;">
                                Ordered Pieces (<?= count($itemsInOrder) ?>)
                            </div>
                            <?php foreach ($itemsInOrder as $item): ?>
                                <div class="order-item-chip">
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <i class="fas fa-tshirt" style="color: #B68620;"></i>
                                        <span style="font-weight: 700; color: #1A120B; font-size: 0.95rem;"><?= e($item['product_name']) ?></span>
                                        <span style="font-size: 0.8rem; color: #796856;">&times; <?= (int)$item['quantity'] ?></span>
                                    </div>
                                    <div style="font-weight: 700; color: #1A120B; font-size: 0.95rem;">
                                        <?= format_price($item['total_price']) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>

