<?php
$pageTitle = "Shopping Bag — Thread & Tale Haute Couture";
$activeNav = '';
require_once __DIR__ . '/includes/header.php';

// Fetch Live dynamic product from database to populate luxury bag
$featuredData = ProductService::getProducts(['status' => 'active'], 1, 2);
$dbProducts = $featuredData['products'];

$cartItems = [];
foreach ($dbProducts as $idx => $p) {
    $cartItems[] = [
        'id' => $p['id'] ?? ($idx + 1),
        'name' => $p['name'],
        'sku' => $p['sku'],
        'price' => (float)$p['price'],
        'quantity' => 1,
        'image_url' => $p['image_url']
    ];
}

$subtotal = array_sum(array_map(fn($item) => $item['price'] * $item['quantity'], $cartItems));
$shipping = $subtotal >= 999 ? 0.00 : 99.00;
$total = $subtotal + $shipping;
?>

<main class="container" style="padding-top: 3.5rem; padding-bottom: 6rem;">
    <h1 class="font-heading" style="font-size: clamp(2.2rem, 4vw, 3.2rem); margin-bottom: 0.5rem;">Your Shopping Bag</h1>
    <p style="color: var(--text-secondary); margin-bottom: 3rem;">Review your selected couture pieces before placing your bespoke order.</p>

    <div style="display: grid; grid-template-columns: 1.8fr 1fr; gap: 3.5rem; align-items: start;">
        <!-- Left: Bag Items (Liquid Glass Panel) -->
        <div style="background: var(--glass-bg); backdrop-filter: var(--glass-blur); border-radius: 24px; border: 1px solid var(--glass-border); padding: 2rem; box-shadow: var(--glass-shadow);">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--card-border); text-align: left; color: var(--text-muted); font-size: 0.85rem; text-transform: uppercase; letter-spacing: 0.05em;">
                        <th style="padding-bottom: 1.25rem;">Atelier Piece</th>
                        <th style="padding-bottom: 1.25rem;">Price</th>
                        <th style="padding-bottom: 1.25rem;">Quantity</th>
                        <th style="padding-bottom: 1.25rem; text-align: right;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cartItems as $item): ?>
                        <tr style="border-bottom: 1px solid var(--card-border);">
                            <td style="padding: 1.5rem 0; display: flex; align-items: center; gap: 1.25rem;">
                                <img src="<?= asset($item['image_url']) ?>" alt="<?= e($item['name']) ?>" style="width: 72px; height: 72px; border-radius: 12px; object-fit: cover; border: 1px solid var(--card-border);">
                                <div>
                                    <div style="font-weight: 600; color: var(--text-primary); font-size: 1.05rem;"><?= e($item['name']) ?></div>
                                    <div style="font-size: 0.75rem; color: var(--text-muted); margin-top: 0.2rem;">SKU: <?= e($item['sku']) ?></div>
                                </div>
                            </td>
                            <td style="padding: 1.5rem 0; font-weight: 600; color: var(--text-primary);"><?= format_price($item['price']) ?></td>
                            <td style="padding: 1.5rem 0;">
                                <span style="display: inline-block; padding: 0.35rem 0.95rem; border: 1.5px solid var(--card-border); border-radius: 50px; font-weight: 700; background: var(--bg-surface);">
                                    <?= $item['quantity'] ?>
                                </span>
                            </td>
                            <td style="padding: 1.5rem 0; text-align: right; font-weight: 700; color: var(--text-primary); font-size: 1.1rem;">
                                <?= format_price($item['price'] * $item['quantity']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div style="margin-top: 2rem; display: flex; justify-content: space-between; align-items: center;">
                <a href="<?= base_url('client/products.php') ?>" style="color: var(--champagne-gold); font-weight: 600; font-size: 0.925rem; display: inline-flex; align-items: center; gap: 0.5rem;">
                    &larr; Continue Exploring Collections
                </a>
            </div>
        </div>

        <!-- Right: Order Summary (Glass Card) -->
        <div style="background: var(--glass-bg); backdrop-filter: var(--glass-blur); border-radius: 24px; border: 1px solid var(--glass-border); padding: 2.5rem; box-shadow: var(--glass-shadow);">
            <h3 class="font-heading" style="font-size: 1.5rem; margin-bottom: 1.75rem; padding-bottom: 1rem; border-bottom: 1px solid var(--card-border);">
                Order Summary
            </h3>

            <div style="display: flex; justify-content: space-between; margin-bottom: 1rem; color: var(--text-secondary); font-size: 0.95rem;">
                <span>Subtotal</span>
                <span style="font-weight: 600; color: var(--text-primary);"><?= format_price($subtotal) ?></span>
            </div>

            <div style="display: flex; justify-content: space-between; margin-bottom: 1.5rem; color: var(--text-secondary); font-size: 0.95rem;">
                <span>White-Glove Shipping</span>
                <span style="font-weight: 600; color: #10B981;">
                    <?= $shipping === 0.00 ? 'Complimentary' : format_price($shipping) ?>
                </span>
            </div>

            <div style="display: flex; justify-content: space-between; padding-top: 1.5rem; border-top: 1px solid var(--card-border); margin-bottom: 2rem;">
                <span style="font-size: 1.2rem; font-weight: 700;">Total</span>
                <span style="font-size: 1.45rem; font-weight: 700; color: var(--champagne-gold);"><?= format_price($total) ?></span>
            </div>

            <a href="<?= base_url('client/checkout.php') ?>" class="btn btn-gold" style="width: 100%; padding: 1rem; font-size: 1rem; margin-bottom: 1rem; display: inline-flex; align-items: center; justify-content: center; gap: 0.5rem; text-decoration: none;">
                Proceed to Checkout <i class="fas fa-lock"></i>
            </a>

            <div style="text-align: center; font-size: 0.78rem; color: var(--text-muted);">
                <i class="fas fa-shield-alt" style="color:var(--champagne-gold);"></i> 256-Bit SSL Encrypted & Guaranteed Authenticity
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
