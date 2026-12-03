<?php
/**
 * Thread & Tale - Reusable Product Card Component
 * Parameters passed via $cardProduct (array)
 */

if (empty($cardProduct) || !is_array($cardProduct)) {
    return;
}

$pId = $cardProduct['id'] ?? ($cardProduct['_id']['$oid'] ?? '');
$pName = $cardProduct['name'] ?? 'Artisanal Creation';
$pSlug = $cardProduct['slug'] ?? '';
$pPrice = (float)($cardProduct['price'] ?? 0);
$pSalePrice = !empty($cardProduct['sale_price']) && (float)$cardProduct['sale_price'] > 0 
    ? (float)$cardProduct['sale_price'] 
    : round($pPrice * 1.35); // Estimated MRP if not specified
$pStock = (int)($cardProduct['stock_quantity'] ?? 0);
$pImg = !empty($cardProduct['image_url']) ? asset($cardProduct['image_url']) : asset('assets/images/logo.jpg');
$pIsFeatured = !empty($cardProduct['is_featured']);

// Determine Badges (max 1-2)
$badges = [];
if ($pIsFeatured) {
    $badges[] = ['text' => 'Featured', 'class' => 'tt-badge-trending'];
} elseif ($pSalePrice > $pPrice) {
    $discountPct = round((($pSalePrice - $pPrice) / $pSalePrice) * 100);
    if ($discountPct >= 10) {
        $badges[] = ['text' => $discountPct . '% OFF', 'class' => 'tt-badge-sale'];
    }
}
if (empty($badges) && $pStock > 0 && $pStock <= 15) {
    $badges[] = ['text' => 'Limited', 'class' => 'tt-badge-new'];
}

// Stock Status logic (Clean indicator, zero raw admin text)
$stockClass = 'in-stock';
$stockText = 'In Stock';
if ($pStock <= 0) {
    $stockClass = 'out-of-stock';
    $stockText = 'Out of Stock';
} elseif ($pStock <= 10) {
    $stockClass = 'low-stock';
    $stockText = 'Only ' . $pStock . ' left';
}

$detailUrl = base_url('client/product-details.php?slug=' . urlencode($pSlug));
?>

<div class="tt-product-card" data-product-id="<?= e($pId) ?>" data-name="<?= e($pName) ?>" data-price="<?= $pPrice ?>" data-img="<?= e($pImg) ?>" data-url="<?= e($detailUrl) ?>">
    <!-- Media / Image Viewport (Strict 3:4 Aspect Ratio) -->
    <div class="tt-card-media">
        <a href="<?= $detailUrl ?>" aria-label="<?= e($pName) ?>">
            <img src="<?= e($pImg) ?>" alt="<?= e($pName) ?>" class="tt-card-img" loading="lazy" width="300" height="400">
        </a>

        <!-- Badges -->
        <?php if (!empty($badges)): ?>
            <div class="tt-card-badges">
                <?php foreach ($badges as $b): ?>
                    <span class="tt-badge <?= $b['class'] ?>"><?= e($b['text']) ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <!-- Wishlist Button -->
        <button type="button" class="tt-wishlist-btn" onclick="toggleWishlist('<?= e($pId) ?>', this)" aria-label="Add to wishlist" title="Add to wishlist">
            <i class="far fa-heart"></i>
        </button>

        <!-- Hover Actions -->
        <div class="tt-card-actions">
            <button type="button" class="tt-btn-quickview" onclick="openQuickView('<?= e($pId) ?>')">
                <i class="far fa-eye"></i> <span>Quick View</span>
            </button>
            <?php if ($pStock > 0): ?>
                <button type="button" class="tt-btn-addcart" onclick="quickAddToCart('<?= e($pId) ?>', '<?= e(addslashes($pName)) ?>', <?= $pPrice ?>, '<?= e($pImg) ?>')">
                    <i class="fas fa-shopping-bag"></i> <span>Add</span>
                </button>
            <?php else: ?>
                <button type="button" class="tt-btn-addcart" disabled style="opacity: 0.6; cursor: not-allowed;">
                    <span>Sold Out</span>
                </button>
            <?php endif; ?>
        </div>
    </div>

    <!-- Body Information -->
    <div class="tt-card-body">
        <h3 class="tt-card-title">
            <a href="<?= $detailUrl ?>"><?= e($pName) ?></a>
        </h3>

        <div class="tt-card-price-row">
            <?php if ($pPrice > 0): ?>
                <span class="tt-price-current">₹<?= number_format($pPrice) ?></span>
                <?php if ($pSalePrice > $pPrice): ?>
                    <span class="tt-price-original">₹<?= number_format($pSalePrice) ?></span>
                    <span class="tt-price-discount"><?= round((($pSalePrice - $pPrice) / $pSalePrice) * 100) ?>% OFF</span>
                <?php endif; ?>
            <?php else: ?>
                <span class="tt-price-current">Price on request</span>
            <?php endif; ?>
        </div>

        <div class="tt-stock-indicator">
            <span class="tt-stock-dot <?= $stockClass ?>"></span>
            <span style="color: var(--tt-muted);"><?= e($stockText) ?></span>
        </div>
    </div>
</div>

