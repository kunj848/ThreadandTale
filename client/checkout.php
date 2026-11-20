<?php
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/services/ProductService.php';
require_once dirname(__DIR__) . '/services/SecurityService.php';
require_once dirname(__DIR__) . '/services/UserAuthService.php';

$pageTitle = "Luxury Checkout — Thread & Tale Haute Couture";
$activeNav = '';
require_once __DIR__ . '/includes/header.php';

$currentUser = UserAuthService::user();

// Check if Direct Buy Now parameters were passed
$productId = isset($_GET['order_id']) ? 0 : (isset($_GET['product_id']) ? (int)$_GET['product_id'] : 0);
$productSlug = trim($_GET['slug'] ?? '');
$selectedSize = trim($_GET['size'] ?? '');
$selectedColor = trim($_GET['color'] ?? '');
$selectedQty = max(1, (int)($_GET['qty'] ?? 1));

// Check if dynamic bag items were passed via GET (Strictly User Selection)
$itemsJson = trim($_GET['items_json'] ?? '');
$checkoutItems = [];

if (!empty($itemsJson)) {
    $decoded = json_decode($itemsJson, true);
    if (is_array($decoded) && !empty($decoded)) {
        foreach ($decoded as $dItem) {
            $img = !empty($dItem['image_url']) ? $dItem['image_url'] : (!empty($dItem['image']) ? $dItem['image'] : '');
            $dItem['image_url'] = $img;
            $dItem['image'] = $img;
            $checkoutItems[] = $dItem;
        }
    }
}

if (empty($checkoutItems) && ($productId > 0 || !empty($productSlug))) {
    $p = !empty($productSlug) ? ProductService::getProductBySlug($productSlug) : ProductService::getProductById($productId);
    if ($p) {
        $checkoutItems[] = [
            'id' => $p['id'],
            'name' => $p['name'],
            'slug' => $p['slug'] ?? '',
            'sku' => $p['sku'],
            'price' => (float)$p['price'],
            'sale_price' => !empty($p['sale_price']) ? (float)$p['sale_price'] : null,
            'quantity' => $selectedQty,
            'size' => !empty($selectedSize) ? $selectedSize : 'M',
            'color' => !empty($selectedColor) ? $selectedColor : 'Standard',
            'image_url' => $p['image_url']
        ];
    }
}

$subtotal = array_sum(array_map(fn($item) => ((float)($item['price'] ?? 0)) * ((int)($item['quantity'] ?? 1)), $checkoutItems));
$shipping = ($subtotal >= 1999 || $subtotal === 0.0) ? 0.00 : 99.00;
$total = $subtotal + $shipping;
?>

<!-- Haute Couture Luxury Checkout Styles Matching Official Mockup -->
<style>
:root {
    --bag-bg: radial-gradient(circle at 10% 20%, #FFFDF9 0%, #FBF8F3 40%, #F4EFE6 100%);
    --card-surface: #FFFFFF;
    --card-border: #E8DFD1;
    --gold-primary: #C5A059;
    --gold-dark: #8C6A29;
    --text-heading: #1A120B;
    --text-muted: #796856;
}

.checkout-page-wrap {
    background: var(--bag-bg);
    min-height: 85vh;
    padding-top: 2rem;
    padding-bottom: 5rem;
    position: relative;
    overflow-x: hidden;
}

/* Ambient Silk Glow */
.ambient-silk-glow {
    position: absolute;
    width: 600px;
    height: 600px;
    background: radial-gradient(circle, rgba(197, 160, 89, 0.08) 0%, rgba(255, 255, 255, 0) 70%);
    top: -100px;
    right: -100px;
    pointer-events: none;
    z-index: 0;
}

/* 1. Header & Stepper Row */
.checkout-header-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 1.5rem;
    margin-bottom: 2.25rem;
    position: relative;
    z-index: 2;
}

.checkout-title-wrapper {
    display: flex;
    align-items: center;
    gap: 1.1rem;
}

.gold-bag-icon-pill {
    width: 58px;
    height: 58px;
    border-radius: 18px;
    background: linear-gradient(135deg, #FBF4E4 0%, #EBD5A7 100%);
    border: 1.5px solid #DFC79E;
    box-shadow: 0 8px 20px rgba(197, 160, 89, 0.25);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.6rem;
    color: #8C6A29;
    flex-shrink: 0;
}

.checkout-main-heading {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 2.2rem;
    font-weight: 700;
    color: var(--text-heading);
    margin: 0;
    line-height: 1.2;
}

.checkout-sub-text {
    font-size: 0.92rem;
    color: var(--text-muted);
    margin-top: 3px;
    font-weight: 500;
}

/* Stepper Progress Bar */
.checkout-stepper {
    display: flex;
    align-items: center;
    gap: 0;
    background: rgba(255, 255, 255, 0.85);
    backdrop-filter: blur(12px);
    border: 1px solid rgba(230, 218, 202, 0.85);
    border-radius: 50px;
    padding: 8px 18px;
    box-shadow: 0 4px 16px rgba(45, 30, 18, 0.03);
}

.step-node {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
    position: relative;
    padding: 0 8px;
}

.step-circle {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.82rem;
    font-weight: 700;
    transition: all 0.3s ease;
    background: #FAF8F5;
    color: #8C8074;
    border: 1.5px solid #E8DFD1;
}

.step-node.active .step-circle {
    background: linear-gradient(135deg, #B68620 0%, #C59B27 100%);
    color: #FFFFFF;
    border-color: #B68620;
    box-shadow: 0 4px 12px rgba(182, 134, 32, 0.35);
}

.step-node.completed .step-circle {
    background: #10B981;
    color: #FFFFFF;
    border-color: #10B981;
}

.step-name {
    font-size: 0.72rem;
    font-weight: 700;
    color: #8C8074;
    text-transform: capitalize;
}

.step-node.active .step-name {
    color: #1A120B;
    font-weight: 800;
}

.step-connector-line {
    width: 38px;
    height: 2px;
    background: #E8DFD1;
    margin: 0 4px 14px 4px;
}

.step-connector-line.active {
    background: #C5A059;
}

/* 2. Main Grid Layout */
.checkout-grid-layout {
    display: grid;
    grid-template-columns: 1.6fr 1fr;
    gap: 2.5rem;
    align-items: start;
    position: relative;
    z-index: 2;
}

/* 3. Form Cards on Left */
.luxury-form-card {
    background: var(--card-surface);
    border: 1px solid var(--card-border);
    border-radius: 24px;
    padding: 2rem 2.25rem;
    box-shadow: 0 10px 30px rgba(45, 30, 18, 0.04);
    margin-bottom: 1.75rem;
}

.card-title-pill {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 1.4rem;
    font-weight: 700;
    color: #1A120B;
    margin: 0 0 1.5rem 0;
    padding-bottom: 0.85rem;
    border-bottom: 1px solid rgba(230, 218, 202, 0.6);
    display: flex;
    align-items: center;
    gap: 10px;
}

.card-title-pill i {
    color: #B68620;
    font-size: 1.25rem;
}

.form-grid-2col {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.25rem;
    margin-bottom: 1.25rem;
}

.form-group-full {
    margin-bottom: 1.25rem;
}

.luxury-input-label {
    display: block;
    font-size: 0.82rem;
    font-weight: 700;
    color: #4A3B2C;
    margin-bottom: 0.45rem;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.luxury-text-input {
    width: 100%;
    height: 48px;
    padding: 0 1.15rem;
    border-radius: 12px;
    border: 1.5px solid #E8DFD1;
    background: #FAF8F5;
    color: #1A120B;
    font-size: 0.92rem;
    font-weight: 600;
    font-family: inherit;
    transition: all 0.25s ease;
    box-sizing: border-box;
}

.luxury-text-input:focus {
    outline: none;
    background: #FFFFFF;
    border-color: #C5A059;
    box-shadow: 0 0 0 4px rgba(197, 160, 89, 0.15);
}

/* Payment Option Card */
.payment-choice-box {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 1.35rem 1.5rem;
    border: 2px solid #C59B27;
    border-radius: 16px;
    background: linear-gradient(135deg, #FFFDF9 0%, #FAF5EE 100%);
    box-shadow: 0 4px 18px rgba(182, 134, 32, 0.1);
    cursor: default;
}

.payment-choice-box input[type="radio"] {
    width: 22px;
    height: 22px;
    accent-color: #B68620;
    cursor: pointer;
}

.payment-choice-meta .pay-title {
    font-weight: 800;
    font-size: 1.05rem;
    color: #1A120B;
}

.payment-choice-meta .pay-desc {
    font-size: 0.82rem;
    color: #796856;
    margin-top: 4px;
    line-height: 1.4;
}

.payment-choice-icon {
    font-size: 2rem;
    color: #B68620;
    flex-shrink: 0;
}

/* 4. Right Column: Order Summary & Coupon */
.checkout-summary-column {
    position: sticky;
    top: 90px;
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

/* Luxury Black Obsidian Card Header */
.summary-luxury-card {
    background: #FFFFFF;
    border: 1px solid var(--card-border);
    border-radius: 24px;
    overflow: hidden;
    box-shadow: 0 15px 40px rgba(45, 30, 18, 0.06);
}

.summary-obsidian-header {
    background: linear-gradient(135deg, #1C140E 0%, #100B07 100%);
    padding: 1.75rem 1.85rem;
    position: relative;
    overflow: hidden;
    color: #FFFFFF;
    border-bottom: 2px solid #C5A059;
}

.summary-bag-deco {
    position: absolute;
    right: 15px;
    top: 8px;
    width: 82px;
    height: 90px;
    pointer-events: none;
    z-index: 1;
}

.summary-header-content {
    position: relative;
    z-index: 2;
    max-width: 70%;
}

.summary-title-pill {
    display: flex;
    align-items: center;
    gap: 8px;
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 1.45rem;
    font-weight: 700;
    color: #FFFDF9;
    letter-spacing: 0.3px;
}

.summary-title-pill i {
    color: #C5A059;
    font-size: 1.15rem;
}

.summary-subtitle {
    font-size: 0.8rem;
    color: #D4B681;
    margin-top: 3px;
    font-weight: 500;
}

/* Items Preview List */
.checkout-items-preview-list {
    max-height: 280px;
    overflow-y: auto;
    padding: 0 1.85rem;
    margin-top: 1rem;
}

.checkout-items-preview-list::-webkit-scrollbar {
    width: 5px;
}
.checkout-items-preview-list::-webkit-scrollbar-thumb {
    background: #C5A059;
    border-radius: 10px;
}

.checkout-preview-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 0.85rem 0;
    border-bottom: 1px dashed rgba(230, 218, 202, 0.7);
}

.preview-thumb {
    width: 54px;
    height: 54px;
    border-radius: 12px;
    object-fit: cover;
    border: 1px solid rgba(230, 218, 202, 0.7);
    background: #FAF5EE;
    flex-shrink: 0;
}

.preview-meta {
    flex: 1;
    min-width: 0;
}

.preview-name {
    font-weight: 700;
    font-size: 0.88rem;
    color: #1A120B;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.preview-sub {
    font-size: 0.75rem;
    color: #796856;
    margin-top: 3px;
    display: flex;
    align-items: center;
    gap: 6px;
}

.preview-price {
    font-weight: 800;
    font-size: 0.95rem;
    color: #1A120B;
    white-space: nowrap;
    font-variant-numeric: tabular-nums;
}

/* Summary Price Body */
.summary-price-body {
    padding: 1.5rem 1.85rem;
}

.summary-price-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.85rem;
    font-size: 0.92rem;
    color: #4A3B2C;
}

.summary-price-row .price-val {
    font-weight: 700;
    color: #1A120B;
    font-variant-numeric: tabular-nums;
}

.summary-divider {
    height: 1px;
    background: rgba(230, 218, 202, 0.7);
    margin: 1.25rem 0;
}

.grand-total-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.25rem;
}

.grand-total-label {
    font-size: 1.05rem;
    font-weight: 800;
    color: #1A120B;
}

.grand-total-pill-badge {
    background: linear-gradient(135deg, #FBF4E4 0%, #F5E5C4 100%);
    border: 1.5px solid #DFC79E;
    color: #1A120B;
    font-size: 1.45rem;
    font-weight: 800;
    padding: 6px 16px;
    border-radius: 12px;
    font-variant-numeric: tabular-nums;
    box-shadow: 0 4px 12px rgba(182, 134, 32, 0.12);
}

.btn-complete-order-luxury {
    width: 100%;
    height: 56px;
    border-radius: 50px;
    background: linear-gradient(135deg, #1A120B 0%, #2A1D13 100%);
    border: 1.5px solid rgba(197, 160, 89, 0.4);
    color: #FFFFFF;
    font-size: 1.05rem;
    font-weight: 700;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    box-shadow: 0 8px 25px rgba(26, 18, 11, 0.35);
    transition: all 0.25s cubic-bezier(0.16, 1, 0.3, 1);
}

.btn-complete-order-luxury:hover {
    transform: translateY(-2px);
    background: linear-gradient(135deg, #261A10 0%, #1A120B 100%);
    border-color: #C5A059;
    box-shadow: 0 12px 30px rgba(197, 160, 89, 0.35);
}

/* Trust Badges Card */
.trust-badges-row {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 8px;
    background: rgba(255, 255, 255, 0.85);
    border: 1px solid var(--card-border);
    border-radius: 16px;
    padding: 12px 8px;
    text-align: center;
}

.trust-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 4px;
    padding: 0 4px;
}

.trust-item:not(:last-child) {
    border-right: 1px solid rgba(230, 218, 202, 0.7);
}

.trust-item i {
    font-size: 1.15rem;
    color: #8C6A29;
}

.trust-title {
    font-size: 0.74rem;
    font-weight: 800;
    color: #1A120B;
}

.trust-desc {
    font-size: 0.68rem;
    color: #8C8074;
}

/* Responsive Media Queries */
@media (max-width: 1080px) {
    .checkout-grid-layout {
        grid-template-columns: 1fr;
        gap: 2rem;
    }
    .checkout-summary-column {
        position: static;
        order: -1;
    }
}

@media (max-width: 768px) {
    .checkout-page-wrap {
        padding-top: 1.25rem;
    }
    .checkout-header-row {
        flex-direction: column;
        align-items: flex-start;
        gap: 1.25rem;
    }
    .luxury-form-card {
        padding: 1.35rem 1.15rem;
        border-radius: 18px;
    }
    .form-grid-2col {
        grid-template-columns: 1fr;
        gap: 1rem;
    }
    .checkout-main-heading {
        font-size: 1.7rem;
    }
    .summary-obsidian-header {
        padding: 1.25rem;
    }
    .summary-bag-deco {
        display: none;
    }
    .summary-header-content {
        max-width: 100%;
    }
    .trust-badges-row {
        grid-template-columns: 1fr;
        gap: 12px;
    }
    .trust-item:not(:last-child) {
        border-right: none;
        border-bottom: 1px solid rgba(230, 218, 202, 0.7);
        padding-bottom: 8px;
    }
}
</style>

<main class="checkout-page-wrap">
    <div class="ambient-silk-glow"></div>

    <div class="container" style="position: relative; z-index: 1;">
        <!-- 1. Header & Stepper Row -->
        <div class="checkout-header-row">
            <div class="checkout-title-wrapper">
                <div class="gold-bag-icon-pill">
                    <i class="fas fa-truck-fast"></i>
                </div>
                <div>
                    <h1 class="checkout-main-heading">Checkout &amp; Delivery</h1>
                    <div class="checkout-sub-text">Enter shipping address and complete your cash on delivery order</div>
                </div>
            </div>

            <!-- Stepper Progress Bar -->
            <div class="checkout-stepper">
                <div class="step-node completed">
                    <div class="step-circle"><i class="fas fa-check"></i></div>
                    <span class="step-name">Cart</span>
                </div>
                <div class="step-connector-line active"></div>
                <div class="step-node active">
                    <div class="step-circle"><i class="fas fa-map-marker-alt"></i></div>
                    <span class="step-name">Address</span>
                </div>
                <div class="step-connector-line active"></div>
                <div class="step-node active">
                    <div class="step-circle"><i class="fas fa-credit-card"></i></div>
                    <span class="step-name">Payment</span>
                </div>
                <div class="step-connector-line"></div>
                <div class="step-node">
                    <div class="step-circle"><i class="fas fa-check"></i></div>
                    <span class="step-name">Complete</span>
                </div>
            </div>
        </div>

        <!-- 2. Main Two Column Grid Form -->
        <form id="bespokeCheckoutForm">
            <?= csrf_field() ?>

            <?php if (!$currentUser): ?>
            <div class="checkout-guest-prompt-banner" style="margin-bottom: 1.5rem; background: linear-gradient(135deg, rgba(182, 134, 32, 0.12) 0%, rgba(20, 14, 10, 0.05) 100%); border: 1.5px solid #C5A059; border-radius: 16px; padding: 14px 20px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px; box-shadow: 0 4px 16px rgba(182, 134, 32, 0.08);">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 40px; height: 40px; border-radius: 50%; background: #140E0A; color: #ECC880; display: flex; align-items: center; justify-content: center; font-size: 1.1rem; flex-shrink: 0; border: 1px solid #C5A059;">
                        <i class="fas fa-crown"></i>
                    </div>
                    <div>
                        <div style="font-weight: 800; font-size: 0.94rem; color: #1A120B;">Already a Royal Patron?</div>
                        <div style="font-size: 0.82rem; color: #796856;">Sign in with OTP or Google to auto-fill saved addresses and bespoke royal privileges.</div>
                    </div>
                </div>
                <button type="button" onclick="if(typeof openAtelierAuthModal==='function'){openAtelierAuthModal(window.location.href);}else{window.location.href='<?= base_url('client/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI'])) ?>';}" style="background: linear-gradient(135deg, #1A120B 0%, #2A1D13 100%); color: #ECC880; border: 1px solid #C5A059; border-radius: 50px; padding: 8px 20px; font-weight: 700; font-size: 0.85rem; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
                    <i class="fas fa-sign-in-alt"></i> Sign In / Register
                </button>
            </div>
            <?php endif; ?>
            <div class="checkout-grid-layout">
                
                <!-- Left: Full Buyer Details, Addresses & Cash on Delivery Option -->
                <div class="checkout-forms-column">
                    
                    <!-- 1. Buyer Contact Details -->
                    <div class="luxury-form-card">
                        <h2 class="card-title-pill">
                            <i class="fas fa-user-circle"></i>
                            <span>Buyer Identification &amp; Contact</span>
                        </h2>

                        <div class="form-grid-2col">
                            <div>
                                <label class="luxury-input-label">Buyer Full Name *</label>
                                <input type="text" id="buyerFullName" name="customer_name" required placeholder="Enter buyer full name" value="<?= e($currentUser['username'] ?? '') ?>" class="luxury-text-input">
                            </div>
                            <div>
                                <label class="luxury-input-label">Email Address *</label>
                                <input type="email" id="buyerEmail" name="customer_email" required placeholder="name@domain.com" value="<?= e($currentUser['email'] ?? '') ?>" class="luxury-text-input">
                            </div>
                        </div>

                        <div class="form-grid-2col" style="margin-bottom: 0;">
                            <div>
                                <label class="luxury-input-label">Contact Phone Number *</label>
                                <input type="tel" id="buyerPhone" name="customer_phone" required placeholder="e.g. +91 98765 43210" value="<?= e($currentUser['phone'] ?? '') ?>" class="luxury-text-input">
                            </div>
                            <div>
                                <label class="luxury-input-label">Alternative / WhatsApp Number</label>
                                <input type="tel" id="buyerAltPhone" name="alt_phone" placeholder="e.g. +91 98220 11223" class="luxury-text-input">
                            </div>
                        </div>
                    </div>

                    <!-- 2. Delivery & Permanent Address Card -->
                    <div class="luxury-form-card">
                        <h2 class="card-title-pill">
                            <i class="fas fa-shipping-fast"></i>
                            <span>Delivery &amp; Permanent Address</span>
                        </h2>

                        <div class="form-group-full">
                            <label class="luxury-input-label">Current Shipping Address (House / Flat / Street / Landmark) *</label>
                            <input type="text" id="shippingAddressInput" name="shipping_address" required placeholder="Enter complete delivery street address with landmark" class="luxury-text-input">
                        </div>

                        <div style="margin-bottom: 1.25rem; display: flex; align-items: center; gap: 10px;">
                            <input type="checkbox" id="sameAsShippingCheckbox" style="width: 18px; height: 18px; accent-color: #B68620; cursor: pointer;">
                            <label for="sameAsShippingCheckbox" style="font-size: 0.9rem; font-weight: 700; color: #4A3B2C; cursor: pointer; user-select: none;">
                                Permanent address is same as current shipping address
                            </label>
                        </div>

                        <div class="form-group-full">
                            <label class="luxury-input-label">Permanent Address (For Tax Invoicing &amp; White-Glove Record) *</label>
                            <input type="text" id="permanentAddressInput" name="permanent_address" required placeholder="Enter permanent address" class="luxury-text-input">
                        </div>

                        <!-- Hierarchical State, District, Taluka & PIN Code Selector (NO DEFAULT SELECTION) -->
                        <div class="form-grid-2col">
                            <div>
                                <label class="luxury-input-label" for="checkoutStateSelect">State / Province *</label>
                                <select name="state" id="checkoutStateSelect" required class="luxury-text-input" style="cursor: pointer;">
                                    <option value="" selected disabled>-- Select State --</option>
                                </select>
                            </div>
                            <div>
                                <label class="luxury-input-label" for="checkoutDistrictSelect">District / City *</label>
                                <select name="city" id="checkoutDistrictSelect" required class="luxury-text-input" style="cursor: pointer;" disabled>
                                    <option value="" selected disabled>-- Select District --</option>
                                </select>
                            </div>
                        </div>

                        <div class="form-grid-2col">
                            <div>
                                <label class="luxury-input-label" for="checkoutTalukaSelect">Taluka / Sub-District *</label>
                                <select name="taluka" id="checkoutTalukaSelect" required class="luxury-text-input" style="cursor: pointer;" disabled>
                                    <option value="" selected disabled>-- Select Taluka --</option>
                                </select>
                            </div>
                            <div>
                                <label class="luxury-input-label" for="checkoutPincodeInput">Postal / PIN Code *</label>
                                <div style="position: relative;">
                                    <input type="text" name="zip" id="checkoutPincodeInput" required value="" maxlength="6" class="luxury-text-input" placeholder="e.g. 380001" style="font-weight: 700; letter-spacing: 1px;">
                                    <span id="pincodeAutoFillBadge" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); font-size: 0.75rem; background: rgba(5, 150, 105, 0.12); color: #059669; padding: 3px 8px; border-radius: 6px; font-weight: 800; display: none; align-items: center; gap: 4px;">
                                        <i class="fas fa-check-circle"></i> AUTO
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="form-grid-2col" style="margin-bottom: 0;">
                            <div>
                                <label class="luxury-input-label">Country</label>
                                <input type="text" name="country" readonly value="India" class="luxury-text-input" style="background: #F4EFE6; cursor: not-allowed; color: #796856;">
                            </div>
                            <div style="display: flex; flex-direction: column; justify-content: flex-end;">
                                <div id="pincodeStatusBadge" style="padding: 10px 14px; border-radius: 12px; font-size: 0.82rem; font-weight: 700; display: flex; align-items: center; gap: 8px; background: rgba(182, 134, 32, 0.1); color: #B68620; border: 1px solid rgba(182, 134, 32, 0.25);">
                                    <i class="fas fa-truck-fast"></i>
                                    <span id="pincodeStatusText">Select State, District &amp; Taluka for Express Delivery</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- 3. Payment Option: ONLY CASH ON DELIVERY (Pre-selected) -->
                    <div class="luxury-form-card">
                        <h2 class="card-title-pill">
                            <i class="fas fa-shield-alt"></i>
                            <span>Payment Option</span>
                        </h2>
                        
                        <div class="payment-choice-box">
                            <input type="radio" name="payment_method" value="cod" checked>
                            <div class="payment-choice-meta" style="flex: 1;">
                                <div class="pay-title">Cash On Delivery (White-Glove Handover)</div>
                                <div class="pay-desc">
                                    Inspect luxury embroidery &amp; try bespoke fit before payment. Delivered within 1 to 2 business days.
                                </div>
                            </div>
                            <i class="fas fa-hand-holding-usd payment-choice-icon"></i>
                        </div>
                    </div>
                </div>

                <!-- Right Column: Order Summary, Items Preview, & Trust -->
                <div class="checkout-summary-column">
                    
                    <!-- Luxury Obsidian Card Header -->
                    <div class="summary-luxury-card">
                        <div class="summary-obsidian-header">
                            <div class="summary-header-content">
                                <div class="summary-title-pill">
                                    <i class="fas fa-layer-group"></i>
                                    <span>Order Summary</span>
                                </div>
                                <div class="summary-subtitle">Price details of your order (<span id="checkoutItemCount"><?= count($checkoutItems) ?></span> Items)</div>
                            </div>

                            <!-- 3D Luxury Black Shopping Bag Silhouette with Gold Ribbon Overlay -->
                            <div class="summary-bag-deco">
                                <svg viewBox="0 0 100 110" fill="none" xmlns="http://www.w3.org/2000/svg" style="width: 100%; height: 100%; filter: drop-shadow(0 8px 16px rgba(0,0,0,0.4));">
                                    <path d="M15 32H85L80 100H20L15 32Z" fill="#140E0A" stroke="#C5A059" stroke-width="1.5"/>
                                    <path d="M35 32V20C35 12 65 12 65 20V32" stroke="#DFC79E" stroke-width="2.5" stroke-linecap="round"/>
                                    <text x="50" y="68" fill="#F5D77F" font-family="'Playfair Display', serif" font-weight="bold" font-size="14" text-anchor="middle" letter-spacing="1">T&amp;T</text>
                                    <path d="M5 80C30 95 70 70 95 85" stroke="url(#goldRibbonGradCheckout)" stroke-width="5" stroke-linecap="round"/>
                                    <defs>
                                        <linearGradient id="goldRibbonGradCheckout" x1="0%" y1="0%" x2="100%" y2="100%">
                                            <stop offset="0%" stop-color="#FFDF78"/>
                                            <stop offset="50%" stop-color="#D4AF37"/>
                                            <stop offset="100%" stop-color="#996515"/>
                                        </linearGradient>
                                    </defs>
                                </svg>
                            </div>
                        </div>

                        <!-- Selected Items Preview List -->
                        <div class="checkout-items-preview-list" id="checkoutItemsList">
                            <?php foreach ($checkoutItems as $item): 
                                $imgSrc = !empty($item['image_url']) ? $item['image_url'] : (!empty($item['image']) ? $item['image'] : '');
                                if (empty($imgSrc) || strpos($imgSrc, 'kurti.jpg') !== false) {
                                    $imgSrc = 'assets/images/threadtale_hero_editorial.jpg';
                                }
                                $itemQty = max(1, (int)($item['quantity'] ?? 1));
                                $itemPrice = (float)($item['price'] ?? 0);
                                $itemTotal = $itemQty * $itemPrice;
                                $itemSize = strtoupper(e($item['size'] ?? 'M'));
                            ?>
                                <div class="checkout-preview-item">
                                    <img src="<?= asset($imgSrc) ?>" alt="<?= e($item['name']) ?>" class="preview-thumb">
                                    <div class="preview-meta">
                                        <div class="preview-name"><?= e($item['name']) ?></div>
                                        <div class="preview-sub">
                                            <span style="background: rgba(182, 134, 32, 0.12); color: #B68620; padding: 1px 6px; border-radius: 4px; font-weight: 800; font-size: 0.75rem;">
                                                <?= $itemSize ?> &times; <?= $itemQty ?>
                                            </span>
                                            <span>&#8377;<?= number_format($itemPrice, 2) ?> each</span>
                                        </div>
                                    </div>
                                    <div class="preview-price">
                                        <?= format_price($itemTotal) ?>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Summary Body -->
                        <div class="summary-price-body">
                            <div class="summary-price-row">
                                <span>Bag Subtotal</span>
                                <span class="price-val" id="checkoutSubtotalText"><?= format_price($subtotal) ?></span>
                            </div>

                            <div class="summary-price-row">
                                <span style="display: inline-flex; align-items: center; gap: 4px;">
                                    White-Glove Shipping <i class="fas fa-info-circle" style="color: #8C8074; font-size: 0.78rem;"></i>
                                </span>
                                <span class="price-val" id="checkoutShippingText" style="color: <?= $shipping === 0.0 ? '#059669' : '#1A120B' ?>;">
                                    <?= $shipping === 0.00 ? 'FREE (Special Offer)' : format_price($shipping) ?>
                                </span>
                            </div>

                            <div class="summary-divider"></div>

                            <div class="grand-total-row">
                                <div class="grand-total-label">Grand Total</div>
                                <div class="grand-total-pill-badge" id="checkoutGrandTotalText"><?= format_price($total) ?></div>
                            </div>

                            <button type="submit" id="btnSubmitOrder" class="btn-complete-order-luxury">
                                <i class="fas fa-lock"></i> Complete Cash On Delivery Order
                            </button>
                        </div>
                    </div>

                    <!-- Trust Badges 3-Column Pill -->
                    <div class="trust-badges-row">
                        <div class="trust-item">
                            <i class="fas fa-truck"></i>
                            <div class="trust-title">Free Shipping</div>
                            <div class="trust-desc">Above ₹1,999</div>
                        </div>
                        <div class="trust-item">
                            <i class="fas fa-shield-alt"></i>
                            <div class="trust-title">Secure Order</div>
                            <div class="trust-desc">100% Safe &amp; Verified</div>
                        </div>
                        <div class="trust-item">
                            <i class="fas fa-sync-alt"></i>
                            <div class="trust-title">Easy Returns</div>
                            <div class="trust-desc">Within 7 Days</div>
                        </div>
                    </div>

                </div>
            </div>
        </form>

        <!-- Celebration Modal with Lottie Animation -->
        <script src="https://unpkg.com/@lottiefiles/lottie-player@latest/dist/lottie-player.js"></script>
        <div id="orderSuccessCelebrationModal" style="display: none; position: fixed; inset: 0; background: rgba(18, 12, 8, 0.78); backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px); z-index: 100000; align-items: center; justify-content: center; padding: 20px;">
            <div style="background: #FFFFFF; border: 2px solid #C5A059; border-radius: 28px; padding: 2.75rem 2.25rem; max-width: 520px; width: 100%; text-align: center; box-shadow: 0 30px 80px rgba(0,0,0,0.45); animation: scaleUp 0.4s cubic-bezier(0.16, 1, 0.3, 1);">
                
                <!-- Pure Lottie Checkmark / Celebration Animation -->
                <div style="width: 140px; height: 140px; margin: 0 auto 0.5rem; display: flex; align-items: center; justify-content: center;">
                    <lottie-player src="https://assets10.lottiefiles.com/packages/lf20_s2lryxtd.json" background="transparent" speed="1" style="width: 140px; height: 140px;" autoplay></lottie-player>
                </div>

                <h2 style="font-family: 'Playfair Display', serif; font-size: 1.85rem; color: #1A120B; margin: 0 0 0.4rem 0;">Order Successfully Placed!</h2>
                <div style="font-size: 1.15rem; font-weight: 800; color: #B68620; margin-bottom: 1rem;" id="successOrderNum">ORD-20261103</div>
                
                <p style="color: #4A3B2C; font-size: 0.95rem; line-height: 1.6; margin-bottom: 1.5rem;">
                    <strong>Your bespoke attire order will arrive within 1 or 2 business days!</strong><br>
                    Official Tax Invoice PDF has been generated and securely attached to your personal profile.
                </p>

                <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
                    <a id="successInvoiceLink" href="#" target="_blank" style="padding: 12px 22px; border-radius: 50px; background: #1A120B; color: #FFFFFF; text-decoration: none; font-weight: 700; font-size: 0.88rem; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 15px rgba(0,0,0,0.2);">
                        <i class="fas fa-file-pdf" style="color: #C5A059;"></i> Download Invoice PDF
                    </a>
                    <a href="<?= base_url('client/profile.php') ?>" style="padding: 12px 22px; border-radius: 50px; background: #FAF5EE; color: #1A120B; border: 1.5px solid #C5A059; text-decoration: none; font-weight: 700; font-size: 0.88rem; display: inline-flex; align-items: center; gap: 8px;">
                        <i class="fas fa-user-circle" style="color: #B68620;"></i> View in Profile
                    </a>
                    <a href="<?= base_url('client/index.php') ?>" style="padding: 12px 22px; border-radius: 50px; background: linear-gradient(135deg, #B68620, #C59B27); color: #FFFFFF; text-decoration: none; font-weight: 700; font-size: 0.88rem;">
                        Continue Shopping
                    </a>
                </div>
            </div>
        </div>
    </div>
</main>

<script>
const LOCATION_DATA = {
    "Gujarat": {
        "Ahmedabad": {
            "Ahmedabad City": "380001",
            "Daskroi": "382445",
            "Sanand": "382110",
            "Dholka": "382225",
            "Bavla": "382220",
            "Viramgam": "382150",
            "Mandal": "382130",
            "Detroj-Rampura": "382120",
            "Dhandhuka": "382460",
            "Dholera": "382455"
        },
        "Amreli": {
            "Amreli": "365601",
            "Babra": "365421",
            "Bagisara": "365440",
            "Dhari": "365640",
            "Jafrabad": "365540",
            "Khambha": "365650",
            "Kunkavav Vadia": "365450",
            "Lathi": "365430",
            "Lilia": "365535",
            "Rajula": "365560",
            "Savarkundla": "365515"
        },
        "Anand": {
            "Anand": "388001",
            "Anklav": "388510",
            "Borsad": "388540",
            "Khambhat": "388620",
            "Petlad": "388450",
            "Sojitra": "387240",
            "Tarapur": "388180",
            "Umreth": "388220"
        },
        "Aravalli": {
            "Modasa": "383315",
            "Bayad": "383325",
            "Bhiloda": "383245",
            "Dhansura": "383310",
            "Malpur": "383345",
            "Meghraj": "383350"
        },
        "Banaskantha (Palanpur)": {
            "Palanpur": "385001",
            "Deesa": "385535",
            "Tharad": "385565",
            "Dhanera": "385310",
            "Vav": "385575",
            "Danta": "385110",
            "Vadgam": "385410",
            "Amirgadh": "385130",
            "Bhabhar": "385320",
            "Deodar": "385330",
            "Kankrej": "385550",
            "Lakhani": "385535",
            "Suigam": "385570"
        },
        "Bharuch": {
            "Bharuch": "392001",
            "Ankleshwar": "393001",
            "Jambusar": "392150",
            "Hansot": "393030",
            "Amod": "392110",
            "Jhagadia": "393110",
            "Netrang": "393130",
            "Vagra": "392140",
            "Valia": "393135"
        },
        "Bhavnagar": {
            "Bhavnagar": "364001",
            "Sihor": "364240",
            "Palitana": "364270",
            "Mahuva": "364290",
            "Talaja": "364140",
            "Gadhada": "364750",
            "Gariadhar": "364505",
            "Ghogha": "364110",
            "Jesar": "364265",
            "Umrala": "364320",
            "Vallabhipur": "364310"
        },
        "Botad": {
            "Botad": "364710",
            "Barwala": "382450",
            "Gadhada": "364750",
            "Ranpur": "382245"
        },
        "Chhota Udaipur": {
            "Chhota Udaipur": "391165",
            "Bodeli": "391135",
            "Jetpur Pavi": "391160",
            "Kavant": "391170",
            "Nasvadi": "391180",
            "Sankheda": "391145"
        },
        "Dahod": {
            "Dahod": "389151",
            "Devgadh Baria": "389380",
            "Dhanpur": "389382",
            "Fatepura": "389172",
            "Garbada": "389155",
            "Limkheda": "389180",
            "Jhalod": "389170",
            "Sanjeli": "389175",
            "Singvad": "389130"
        },
        "Dang (Ahwa)": {
            "Ahwa": "394710",
            "Subir": "394715",
            "Waghai": "394730"
        },
        "Devbhoomi Dwarka": {
            "Khambhalia": "361305",
            "Dwarka": "361335",
            "Kalyanpur": "361320",
            "Bhanvad": "360510"
        },
        "Gandhinagar": {
            "Gandhinagar": "382010",
            "Kalol": "382721",
            "Dehgam": "382305",
            "Mansa": "382845"
        },
        "Gir Somnath": {
            "Veraval": "362265",
            "Talala": "362150",
            "Kodinar": "362720",
            "Una": "362560",
            "Sutrapada": "362275",
            "Gir Gadhada": "362530"
        },
        "Jamnagar": {
            "Jamnagar": "361001",
            "Dhrol": "361210",
            "Jodiya": "361220",
            "Kalavad": "361160",
            "Lalpur": "361170",
            "Jamjodhpur": "360530"
        },
        "Junagadh": {
            "Junagadh City": "362001",
            "Keshod": "362220",
            "Mangrol": "362225",
            "Manavadar": "362630",
            "Bhesan": "362020",
            "Malia": "362245",
            "Mendarda": "362260",
            "Vanthali": "362225",
            "Visavadar": "362130"
        },
        "Kheda (Nadiad)": {
            "Nadiad": "387001",
            "Kheda": "387411",
            "Kapadvanj": "387620",
            "Mahudha": "387335",
            "Matar": "387530",
            "Mehmedabad": "387130",
            "Thasra": "388250",
            "Vaso": "387380",
            "Galteshwar": "388235",
            "Kathlal": "387630"
        },
        "Kutch (Bhuj)": {
            "Bhuj": "370001",
            "Anjar": "370110",
            "Gandhidham": "370201",
            "Mandvi": "370465",
            "Mundra": "370421",
            "Nakhatrana": "370615",
            "Abdasa": "370650",
            "Lakhpat": "370627",
            "Rapar": "370165",
            "Bhachau": "370140"
        },
        "Mahisagar (Lunawada)": {
            "Lunawada": "389230",
            "Balasinor": "388255",
            "Kadana": "389240",
            "Khanpur": "389232",
            "Santrampur": "389260",
            "Virpur": "388260"
        },
        "Mehsana": {
            "Mehsana": "384001",
            "Kadi": "382715",
            "Visnagar": "384315",
            "Unjha": "384170",
            "Vadnagar": "384355",
            "Vijapur": "382870",
            "Becharaji": "384210",
            "Kheralu": "384325",
            "Satlasana": "384330",
            "Jotana": "384421"
        },
        "Morbi": {
            "Morbi": "363641",
            "Wankaner": "363621",
            "Halvad": "363330",
            "Tankara": "363650",
            "Maliya": "363660"
        },
        "Narmada (Rajpipla)": {
            "Rajpipla (Nandod)": "393145",
            "Dediapada": "393040",
            "Garudeshwar": "393151",
            "Sagbara": "393050",
            "Tilakwada": "391120"
        },
        "Navsari": {
            "Navsari": "396445",
            "Gandevi": "396360",
            "Chikhli": "396521",
            "Jalalpore": "396421",
            "Khergam": "396040",
            "Vansda": "396580"
        },
        "Panchmahal (Godhra)": {
            "Godhra": "389001",
            "Halol": "389350",
            "Kalol": "389310",
            "Ghoghamba": "389365",
            "Jambughoda": "389390",
            "Morwa Hadaf": "389115",
            "Shehera": "389210"
        },
        "Patan": {
            "Patan": "384265",
            "Siddhpur": "384151",
            "Chanasma": "384220",
            "Harij": "384240",
            "Radhanpur": "385340",
            "Sami": "384245",
            "Santalpur": "385350",
            "Shankheshwar": "384246",
            "Saraswati": "384265"
        },
        "Porbandar": {
            "Porbandar": "360575",
            "Ranavav": "360550",
            "Kutiyana": "362650"
        },
        "Rajkot": {
            "Rajkot City": "360001",
            "Kotda Sangani": "360030",
            "Lodhika": "360035",
            "Gondal": "360311",
            "Jetpur": "360370",
            "Dhoraji": "360410",
            "Upleta": "360490",
            "Jasdan": "360050",
            "Vinchhiya": "360055",
            "Jamkandorna": "360405",
            "Paddhari": "360110"
        },
        "Sabarkantha (Himmatnagar)": {
            "Himmatnagar": "383001",
            "Idar": "383430",
            "Prantij": "383205",
            "Talod": "383215",
            "Khedbrahma": "383255",
            "Vadali": "383235",
            "Poshina": "383422",
            "Vijaynagar": "383460"
        },
        "Surat": {
            "Surat City": "395003",
            "Chorasi": "394510",
            "Olpad": "394540",
            "Kamrej": "394185",
            "Bardoli": "394601",
            "Mahuva": "394248",
            "Mandvi": "394160",
            "Mangrol": "394410",
            "Umarpada": "394445",
            "Palsana": "394315"
        },
        "Surendranagar": {
            "Wadhwan": "363030",
            "Surendranagar": "363001",
            "Chotila": "363520",
            "Dhrangadhra": "363310",
            "Dasada (Patdi)": "382765",
            "Halvad": "363330",
            "Limbdi": "363421",
            "Muli": "363510",
            "Sayla": "363430",
            "Thangadh": "363530"
        },
        "Tapi (Vyara)": {
            "Vyara": "394650",
            "Songadh": "394670",
            "Valod": "394640",
            "Uchchhal": "394375",
            "Nizar": "394370",
            "Kukarmunda": "394380",
            "Dolvan": "394635"
        },
        "Vadodara": {
            "Vadodara City": "390001",
            "Padra": "391440",
            "Karjan": "391240",
            "Dabhoi": "391110",
            "Vaghodia": "391760",
            "Savli": "391770",
            "Desar": "391775",
            "Sinor": "391115"
        },
        "Valsad": {
            "Valsad": "396001",
            "Vapi": "396191",
            "Pardi": "396125",
            "Dharampur": "396050",
            "Kaprada": "396126",
            "Umbergaon": "396170"
        }
    },
    "Maharashtra": {
        "Mumbai": {
            "Mumbai Central / Colaba": "400001",
            "Andheri": "400053",
            "Bandra": "400050",
            "Borivali": "400092"
        },
        "Pune": {
            "Shivajinagar": "411005",
            "Hinjawadi": "411057",
            "Kothrud": "411038"
        },
        "Nagpur": {
            "Nagpur City": "440001",
            "Sitabuldi": "440012"
        },
        "Thane": {
            "Thane West": "400601",
            "Kalyan": "421301"
        }
    },
    "Rajasthan": {
        "Jaipur": {
            "Jaipur City": "302001",
            "Sanganer": "302029",
            "Amer": "302028"
        },
        "Udaipur": {
            "Udaipur City": "313001",
            "Girwa": "313002"
        },
        "Jodhpur": {
            "Jodhpur City": "342001"
        }
    },
    "Delhi": {
        "Central Delhi": {
            "Connaught Place": "110001",
            "Karol Bagh": "110005"
        },
        "South Delhi": {
            "Hauz Khas": "110016",
            "Saket": "110017"
        },
        "North Delhi": {
            "Civil Lines": "110054"
        }
    }
};

let ACTIVE_CHECKOUT_ITEMS = <?= json_encode($checkoutItems) ?>;

document.addEventListener('DOMContentLoaded', function() {
    // Check if guest cart items need to be migrated or recovered
    const activeUser = localStorage.getItem('tt_active_cart_user');
    if (activeUser && window.CartStore && typeof window.CartStore.migrateGuestCart === 'function') {
        window.CartStore.migrateGuestCart(activeUser);
    }

    // If not passed via PHP, pull directly from localStorage
    if ((!ACTIVE_CHECKOUT_ITEMS || ACTIVE_CHECKOUT_ITEMS.length === 0) && window.CartStore) {
        let bag = window.CartStore.getItems();
        // Fallback: check if guest cart still has items
        if ((!bag || bag.length === 0) && localStorage.getItem('tt_shopping_cart')) {
            try {
                const guestItems = JSON.parse(localStorage.getItem('tt_shopping_cart'));
                if (Array.isArray(guestItems) && guestItems.length > 0) {
                    bag = guestItems;
                    if (activeUser && typeof window.CartStore.migrateGuestCart === 'function') {
                        window.CartStore.migrateGuestCart(activeUser);
                    }
                }
            } catch(e) {}
        }
        const sel = Array.isArray(bag) ? bag.filter(i => i.is_checked !== false) : [];
        ACTIVE_CHECKOUT_ITEMS = sel.length > 0 ? sel : bag;
    }

    renderCheckoutItems();
    initLocationDropdowns();

    // Same as Current Address Checkbox Handler
    const sameCheckbox = document.getElementById('sameAsShippingCheckbox');
    const shippingInput = document.getElementById('shippingAddressInput');
    const permanentInput = document.getElementById('permanentAddressInput');

    if (sameCheckbox && shippingInput && permanentInput) {
        sameCheckbox.addEventListener('change', function() {
            if (this.checked) {
                permanentInput.value = shippingInput.value;
                permanentInput.readOnly = true;
                permanentInput.style.backgroundColor = '#F4EFE6';
                permanentInput.style.cursor = 'not-allowed';
            } else {
                permanentInput.readOnly = false;
                permanentInput.style.backgroundColor = '#FAF8F5';
                permanentInput.style.cursor = 'text';
            }
        });

        shippingInput.addEventListener('input', function() {
            if (sameCheckbox.checked) {
                permanentInput.value = this.value;
            }
        });
    }

    attachFormHandler();
});

function renderCheckoutItems() {
    const listEl = document.getElementById('checkoutItemsList');
    if (!listEl) return;

    if (!ACTIVE_CHECKOUT_ITEMS || ACTIVE_CHECKOUT_ITEMS.length === 0) {
        listEl.innerHTML = '<div style="padding: 2rem 1rem; text-align: center; color: #796856;"><i class="fas fa-shopping-bag" style="font-size: 2rem; color: #C59B27; margin-bottom: 0.5rem;"></i><br>Your shopping bag is empty. Please select a product from our collection.</div>';
        const btn = document.getElementById('btnSubmitOrder');
        if (btn) btn.disabled = true;
        return;
    }

    listEl.innerHTML = '';
    let subtotal = 0;

    ACTIVE_CHECKOUT_ITEMS.forEach((item, index) => {
        const qty = parseInt(item.quantity) || 1;
        const price = parseFloat(item.price) || 0;
        const rowTotal = qty * price;
        subtotal += rowTotal;

        const rawImg = item.image_url || item.image || '';
        let itemImg = rawImg;
        if (!itemImg || itemImg === 'undefined' || itemImg.includes('kurti.jpg')) {
            itemImg = window.BASE_URL + '/assets/images/threadtale_hero_editorial.jpg';
        } else if (!itemImg.startsWith('http') && !itemImg.startsWith('/') && !itemImg.startsWith('data:')) {
            itemImg = window.BASE_URL + '/' + itemImg;
        }

        const itemSize = String(item.size || 'M').toUpperCase();
        const row = document.createElement('div');
        row.className = 'checkout-preview-item';
        row.innerHTML = `
            <img src="${itemImg}" alt="${item.name}" class="preview-thumb">
            <div class="preview-meta">
                <div class="preview-name">${item.name}</div>
                <div class="preview-sub" style="display:flex; align-items:center; gap:8px; margin-top:4px;">
                    <span style="background: rgba(182, 134, 32, 0.12); color: #B68620; padding: 2px 7px; border-radius: 4px; font-weight: 800; font-size: 0.75rem;">
                        ${itemSize}
                    </span>
                    <div style="display:inline-flex; align-items:center; border:1px solid #D6AC63; border-radius:4px; overflow:hidden; background:#FFFDF9;">
                        <button type="button" onclick="updateCheckoutQty(${index}, -1)" style="border:none; background:transparent; padding:0 6px; font-weight:bold; cursor:pointer; color:#8C6A29;">&minus;</button>
                        <span style="padding:0 6px; font-size:0.8rem; font-weight:bold; color:#1A120B;">${qty}</span>
                        <button type="button" onclick="updateCheckoutQty(${index}, 1)" style="border:none; background:transparent; padding:0 6px; font-weight:bold; cursor:pointer; color:#8C6A29;">&#43;</button>
                    </div>
                    <span>&#8377;${price.toLocaleString('en-IN', {minimumFractionDigits: 2})}</span>
                </div>
            </div>
            <div style="text-align:right;">
                <div class="preview-price">&#8377;${rowTotal.toLocaleString('en-IN', {minimumFractionDigits: 2})}</div>
                <button type="button" onclick="removeCheckoutItem(${index})" style="background:none; border:none; color:#DC2626; font-size:0.75rem; cursor:pointer; margin-top:4px; text-decoration:underline;">Remove</button>
            </div>
        `;
        listEl.appendChild(row);
    });

    const shipping = subtotal >= 1999 ? 0 : 99;
    const grandTotal = subtotal + shipping;

    const countEl = document.getElementById('checkoutItemCount');
    if (countEl) countEl.textContent = ACTIVE_CHECKOUT_ITEMS.length;

    const subEl = document.getElementById('checkoutSubtotalText');
    if (subEl) subEl.innerHTML = '&#8377;' + subtotal.toLocaleString('en-IN', {minimumFractionDigits: 2});

    const shipEl = document.getElementById('checkoutShippingText');
    if (shipEl) {
        shipEl.innerHTML = shipping === 0 ? 'FREE (Special Offer)' : '&#8377;' + shipping.toFixed(2);
        shipEl.style.color = shipping === 0 ? '#059669' : '#1A120B';
    }

    const totalEl = document.getElementById('checkoutGrandTotalText');
    if (totalEl) totalEl.innerHTML = '&#8377;' + grandTotal.toLocaleString('en-IN', {minimumFractionDigits: 2});
}

function updateCheckoutQty(index, delta) {
    if (!ACTIVE_CHECKOUT_ITEMS || !ACTIVE_CHECKOUT_ITEMS[index]) return;
    let curr = parseInt(ACTIVE_CHECKOUT_ITEMS[index].quantity) || 1;
    curr += delta;
    if (curr <= 0) {
        removeCheckoutItem(index);
        return;
    }
    ACTIVE_CHECKOUT_ITEMS[index].quantity = curr;
    if (window.CartStore) {
        window.CartStore.saveItems(ACTIVE_CHECKOUT_ITEMS);
    }
    renderCheckoutItems();
}

function removeCheckoutItem(index) {
    if (!ACTIVE_CHECKOUT_ITEMS || !ACTIVE_CHECKOUT_ITEMS[index]) return;
    ACTIVE_CHECKOUT_ITEMS.splice(index, 1);
    if (window.CartStore) {
        window.CartStore.saveItems(ACTIVE_CHECKOUT_ITEMS);
    }
    renderCheckoutItems();
}

function initLocationDropdowns() {
    const stateSelect = document.getElementById('checkoutStateSelect');
    const districtSelect = document.getElementById('checkoutDistrictSelect');
    const talukaSelect = document.getElementById('checkoutTalukaSelect');
    const pincodeInput = document.getElementById('checkoutPincodeInput');
    const autoBadge = document.getElementById('pincodeAutoFillBadge');

    if (!stateSelect) return;

    // Reset dropdowns: NO DEFAULT SELECTION
    stateSelect.innerHTML = '<option value="" selected disabled>-- Select State --</option>';
    districtSelect.innerHTML = '<option value="" selected disabled>-- Select District --</option>';
    talukaSelect.innerHTML = '<option value="" selected disabled>-- Select Taluka --</option>';
    districtSelect.disabled = true;
    talukaSelect.disabled = true;

    Object.keys(LOCATION_DATA).forEach(st => {
        const opt = document.createElement('option');
        opt.value = st;
        opt.textContent = st;
        stateSelect.appendChild(opt);
    });

    stateSelect.addEventListener('change', function() {
        const selState = this.value;
        districtSelect.innerHTML = '<option value="" selected disabled>-- Select District --</option>';
        talukaSelect.innerHTML = '<option value="" selected disabled>-- Select Taluka --</option>';
        talukaSelect.disabled = true;
        pincodeInput.value = '';
        if (autoBadge) autoBadge.style.display = 'none';

        if (selState && LOCATION_DATA[selState]) {
            Object.keys(LOCATION_DATA[selState]).forEach(dist => {
                const opt = document.createElement('option');
                opt.value = dist;
                opt.textContent = dist;
                districtSelect.appendChild(opt);
            });
            districtSelect.disabled = false;
        }
    });

    districtSelect.addEventListener('change', function() {
        const selState = stateSelect.value;
        const selDistrict = this.value;
        talukaSelect.innerHTML = '<option value="" selected disabled>-- Select Taluka --</option>';
        pincodeInput.value = '';
        if (autoBadge) autoBadge.style.display = 'none';

        if (selState && selDistrict && LOCATION_DATA[selState][selDistrict]) {
            Object.keys(LOCATION_DATA[selState][selDistrict]).forEach(taluka => {
                const opt = document.createElement('option');
                opt.value = taluka;
                opt.textContent = taluka;
                talukaSelect.appendChild(opt);
            });
            talukaSelect.disabled = false;
        }
    });

    talukaSelect.addEventListener('change', function() {
        const selState = stateSelect.value;
        const selDistrict = districtSelect.value;
        const selTaluka = this.value;

        if (selState && selDistrict && selTaluka && LOCATION_DATA[selState][selDistrict][selTaluka]) {
            const pin = LOCATION_DATA[selState][selDistrict][selTaluka];
            pincodeInput.value = pin;
            if (autoBadge) autoBadge.style.display = 'inline-flex';
        }
    });
}

function attachFormHandler() {
    const form = document.getElementById('bespokeCheckoutForm');
    if (!form) return;

    form.addEventListener('submit', async function(e) {
        e.preventDefault();

        if (!ACTIVE_CHECKOUT_ITEMS || ACTIVE_CHECKOUT_ITEMS.length === 0) {
            alert('Your shopping bag is empty.');
            return;
        }

        const stateSelect = document.getElementById('checkoutStateSelect');
        const districtSelect = document.getElementById('checkoutDistrictSelect');
        const talukaSelect = document.getElementById('checkoutTalukaSelect');
        const btn = document.getElementById('btnSubmitOrder');

        if (!stateSelect.value) {
            alert('Please select your State / Province.');
            stateSelect.focus();
            return;
        }
        if (!districtSelect.value) {
            alert('Please select your District / City.');
            districtSelect.focus();
            return;
        }
        if (!talukaSelect.value) {
            alert('Please select your Taluka / Sub-District.');
            talukaSelect.focus();
            return;
        }

        let emailVal = document.getElementById('buyerEmail').value.trim();
        if (!emailVal) {
            const activeUser = localStorage.getItem('tt_active_cart_user');
            if (activeUser && activeUser.includes('@')) {
                emailVal = activeUser.trim();
                document.getElementById('buyerEmail').value = emailVal;
            }
        }

        const payload = {
            user_id: <?= (int)($currentUser['id'] ?? 0) ?>,
            customer_name: document.getElementById('buyerFullName').value.trim(),
            customer_email: emailVal,
            customer_phone: document.getElementById('buyerPhone').value.trim(),
            shipping_address: document.getElementById('shippingAddressInput').value.trim(),
            permanent_address: document.getElementById('permanentAddressInput').value.trim(),
            state: stateSelect.value,
            district: districtSelect.value,
            taluka: talukaSelect.value,
            postal_code: document.getElementById('checkoutPincodeInput').value.trim(),
            items: ACTIVE_CHECKOUT_ITEMS
        };

        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing Bespoke Order &amp; Invoice...';

        try {
            let baseUrl = (window.BASE_URL ? window.BASE_URL.replace(/\/+$/, '') : (window.location.pathname.startsWith('/s_website') ? '/s_website' : ''));
            let apiUrl = baseUrl ? (baseUrl + '/api/v1/orders/checkout.php') : '../api/v1/orders/checkout.php';
            let res;
            try {
                res = await fetch(apiUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify(payload)
                });
            } catch (netErr) {
                // Resilient fallback with relative path
                res = await fetch('../api/v1/orders/checkout.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                    body: JSON.stringify(payload)
                });
            }

            let data;
            const textResponse = await res.text();
            try {
                data = JSON.parse(textResponse);
            } catch (jsonParseErr) {
                console.error("Non-JSON Checkout API response:", textResponse);
                throw new Error("Server returned: " + textResponse.substring(0, 150));
            }

            if (data && data.success) {
                if (window.CartStore) {
                    window.CartStore.saveItems([]);
                    window.CartStore.updateBadges();
                }

                document.getElementById('successOrderNum').textContent = '#' + data.order_number;
                document.getElementById('successInvoiceLink').href = data.invoice_url;
                const modal = document.getElementById('orderSuccessCelebrationModal');
                modal.style.display = 'flex';
            } else {
                alert('Order Error: ' + ((data && data.message) || 'Unable to place order.'));
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-lock"></i> Complete Cash On Delivery Order';
            }
        } catch (err) {
            console.error("Checkout Exception:", err);
            alert('Order Error: ' + (err.message || 'Network Error connecting to Checkout REST API.'));
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-lock"></i> Complete Cash On Delivery Order';
        }
    });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
