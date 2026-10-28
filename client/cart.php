<?php
$pageTitle = "Shopping Bag — Thread & Tale";
$activeNav = '';
require_once __DIR__ . '/includes/header.php';

// Sample cart items matching mockup for demonstration
$cartItems = [
    [
        'id' => 1,
        'name' => 'Embroidered Anarkali Kurti',
        'sku' => 'WK-001',
        'price' => 1499.00,
        'quantity' => 1,
        'image_url' => 'assets/images/kurti.jpg'
    ],
    [
        'id' => 2,
        'name' => 'Men\'s Casual Shirt',
        'sku' => 'MS-014',
        'price' => 1299.00,
        'quantity' => 1,
        'image_url' => 'assets/images/shirt.jpg'
    ]
];

$subtotal = array_sum(array_map(fn($item) => $item['price'] * $item['quantity'], $cartItems));
$shipping = $subtotal >= 999 ? 0.00 : 99.00;
$total = $subtotal + $shipping;
?>

<main class="container" style="padding-top: 2.5rem; padding-bottom: 5rem;">
    <h1 class="font-heading" style="font-size: 2.5rem; margin-bottom: 0.5rem;">Your Shopping Bag</h1>
    <p style="color: #6B5E52; margin-bottom: 2.5rem;">Review your selected couture pieces before placing your bespoke order.</p>

    <div style="display: grid; grid-template-columns: 1.8fr 1fr; gap: 3rem; align-items: start;">
        <!-- Left: Bag Items -->
        <div style="background: #FFFFFF; border-radius: 16px; border: 1px solid var(--cream-border); padding: 1.5rem; box-shadow: var(--shadow-soft);">
            <table style="width: 100%; border-collapse: collapse;">
                <thead>
                    <tr style="border-bottom: 1px solid var(--cream-border); text-align: left; color: #8C8074; font-size: 0.85rem;">
                        <th style="padding-bottom: 1rem;">Product</th>
                        <th style="padding-bottom: 1rem;">Price</th>
                        <th style="padding-bottom: 1rem;">Quantity</th>
                        <th style="padding-bottom: 1rem; text-align: right;">Total</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cartItems as $item): ?>
                        <tr style="border-bottom: 1px solid var(--cream-border);">
                            <td style="padding: 1.25rem 0; display: flex; align-items: center; gap: 1rem;">
                                <img src="<?= asset($item['image_url']) ?>" alt="<?= e($item['name']) ?>" style="width: 64px; height: 64px; border-radius: 8px; object-fit: cover;">
                                <div>
                                    <div style="font-weight: 600; color: #1C140E;"><?= e($item['name']) ?></div>
                                    <div style="font-size: 0.75rem; color: #8C8074;">SKU: <?= e($item['sku']) ?></div>
                                </div>
                            </td>
                            <td style="padding: 1.25rem 0; font-weight: 600;"><?= format_price($item['price']) ?></td>
                            <td style="padding: 1.25rem 0;">
                                <span style="display: inline-block; padding: 0.25rem 0.75rem; border: 1px solid var(--cream-border); border-radius: 50px; font-weight: 600;">
                                    <?= $item['quantity'] ?>
                                </span>
                            </td>
                            <td style="padding: 1.25rem 0; text-align: right; font-weight: 700; color: #1C140E;">
                                <?= format_price($item['price'] * $item['quantity']) ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <div style="margin-top: 1.5rem; display: flex; justify-content: space-between; align-items: center;">
                <a href="<?= base_url('client/products.php') ?>" style="color: var(--gold-dark); font-weight: 600; font-size: 0.9rem;">
                    &larr; Continue Exploring Collections
                </a>
            </div>
        </div>

        <!-- Right: Order Summary -->
        <div style="background: #FFFFFF; border-radius: 16px; border: 1px solid var(--cream-border); padding: 2rem; box-shadow: var(--shadow-soft);">
            <h3 class="font-heading" style="font-size: 1.35rem; margin-bottom: 1.5rem; padding-bottom: 1rem; border-bottom: 1px solid var(--cream-border);">
                Order Summary
            </h3>

            <div style="display: flex; justify-content: space-between; margin-bottom: 0.85rem; font-size: 0.925rem; color: #6B5E52;">
                <span>Subtotal</span>
                <span style="font-weight: 600; color: #1C140E;"><?= format_price($subtotal) ?></span>
            </div>

            <div style="display: flex; justify-content: space-between; margin-bottom: 1.5rem; font-size: 0.925rem; color: #6B5E52;">
                <span>Express Shipping</span>
                <span style="color: #10B981; font-weight: 600;"><?= $shipping === 0.00 ? 'FREE' : format_price($shipping) ?></span>
            </div>

            <div style="display: flex; justify-content: space-between; padding-top: 1rem; border-top: 1px solid var(--cream-border); margin-bottom: 2rem;">
                <span style="font-size: 1.15rem; font-weight: 700; color: #1C140E;">Estimated Total</span>
                <span style="font-size: 1.35rem; font-weight: 800; color: #1C140E;"><?= format_price($total) ?></span>
            </div>

            <button type="button" onclick="alert('Order placed successfully! In production, this completes via your Supabase Orders table.');" class="btn btn-gold" style="width: 100%; padding: 0.85rem; font-size: 1rem;">
                Proceed to Secure Checkout <i class="fas fa-arrow-right"></i>
            </button>

            <div style="margin-top: 1.25rem; text-align: center; font-size: 0.775rem; color: #8C8074;">
                <i class="fas fa-lock" style="color: var(--gold-primary);"></i> Encrypted 256-bit SSL Checkout
            </div>
        </div>
    </div>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
