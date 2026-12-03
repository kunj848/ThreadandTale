<?php
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/services/ProductService.php';
require_once dirname(__DIR__) . '/services/SecurityService.php';
require_once dirname(__DIR__) . '/services/UserAuthService.php';

$pageTitle = "Luxury Checkout — Thread & Tale Haute Couture";
$activeNav = '';
require_once __DIR__ . '/includes/header.php';

$currentUser = UserAuthService::user();
$customerRecord = null;
if ($currentUser && !empty($currentUser['email'])) {
    $customerRecord = UserAuthService::getCustomerById($currentUser['email']);
}

$authEmail = strtolower(trim((string)($currentUser['email'] ?? '')));
$authName = trim((string)($customerRecord['username'] ?? ($currentUser['username'] ?? '')));
$authProvider = strtolower(trim((string)($customerRecord['auth_provider'] ?? ($currentUser['login_type'] ?? 'email'))));
$isEmailVerified = !empty($currentUser) && ((int)($customerRecord['is_verified'] ?? ($currentUser['is_verified'] ?? 0)) === 1);
$registeredPhoneRaw = trim((string)($customerRecord['phone'] ?? ''));

$normalizePhone10 = static function (string $raw): string {
    $cleaned = preg_replace('/[\s\-\(\)]+/', '', trim($raw));
    if ($cleaned === '' || preg_match('/[A-Za-z]/', $cleaned)) {
        return '';
    }
    if (str_starts_with($cleaned, '+91')) {
        $cleaned = substr($cleaned, 3);
    } elseif (strlen($cleaned) === 12 && str_starts_with($cleaned, '91')) {
        $cleaned = substr($cleaned, 2);
    } elseif (strlen($cleaned) === 11 && str_starts_with($cleaned, '0')) {
        $cleaned = substr($cleaned, 1);
    }
    return preg_match('/^[6-9]\d{9}$/', $cleaned) ? $cleaned : '';
};
$normRegisteredPhone = $normalizePhone10($registeredPhoneRaw);
$prefillPhone = $normRegisteredPhone !== '' ? $normRegisteredPhone : '';
$sessionVerifiedEmail = strtolower(trim((string)($_SESSION['checkout_verified_email'] ?? '')));
$sessionVerifiedEmailUid = (string)($_SESSION['checkout_verified_email_uid'] ?? '');
$isCheckoutEmailOtpVerified = !empty($currentUser) && $sessionVerifiedEmail !== '' && $sessionVerifiedEmail === $authEmail && $sessionVerifiedEmailUid === (string)($currentUser['id'] ?? '');
$requireEmailOtp = strtolower(trim((string)env('CHECKOUT_REQUIRE_EMAIL_OTP', 'true'))) === 'true';
$isAadhaarConfigured = trim((string)env('AADHAAR_KYC_PROVIDER', '')) !== '' && trim((string)env('AADHAAR_API_KEY', '')) !== '';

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
$shipping = ($subtotal >= 999 || $subtotal === 0.0) ? 0.00 : 99.00;
$total = $subtotal + $shipping;
?>

<!-- Thread & Tale Luxury Couture Checkout Styles -->
<style>
:root {
    --tt-ivory: var(--bg-primary, #F8F5EF);
    --tt-gold: var(--accent-color, #D6B77A);
    --tt-gold-deep: #B68620;
    --tt-espresso: var(--heading-color, #30251F);
    --tt-beige: var(--border-color, #E9DFD0);
    --tt-white: var(--card-bg, #FFFFFF);
    --tt-ink: var(--text-primary, #25211D);
    --tt-muted: var(--text-secondary, #75685D);
    --tt-green: #10B981;
    --tt-red: #DC2626;
    --tt-amber: #D97706;
}

.checkout-page-wrap {
    background: radial-gradient(circle at 12% 10%, #FFFFFF 0%, var(--tt-ivory) 48%, #EFE8DC 100%);
    min-height: 85vh;
    padding: 2rem 0 5rem;
    position: relative;
    overflow-x: hidden;
    color: var(--tt-ink);
}

.ambient-silk-glow {
    position: absolute;
    width: 560px;
    height: 560px;
    background: radial-gradient(circle, rgba(214, 183, 122, 0.14) 0%, rgba(255, 255, 255, 0) 70%);
    top: -120px;
    right: -120px;
    pointer-events: none;
    z-index: 0;
}

.checkout-header-row {
    display: flex;
    flex-direction: column;
    gap: 1.4rem;
    margin-bottom: 2rem;
    position: relative;
    z-index: 2;
}

.checkout-title-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 1rem;
}

.checkout-title-wrapper {
    display: flex;
    align-items: center;
    gap: 1rem;
}

.gold-bag-icon-pill {
    width: 56px;
    height: 56px;
    border-radius: 16px;
    background: linear-gradient(135deg, #30251F 0%, #4A382E 100%);
    border: 1.5px solid var(--tt-gold);
    box-shadow: 0 8px 22px rgba(48, 37, 31, 0.18);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 1.45rem;
    color: var(--tt-gold);
    flex-shrink: 0;
}

.checkout-main-heading {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 2.1rem;
    font-weight: 700;
    color: var(--tt-espresso);
    margin: 0;
    line-height: 1.18;
}

.checkout-sub-text {
    font-size: 0.92rem;
    color: var(--tt-muted);
    margin-top: 4px;
    font-weight: 500;
}

/* 5-Step Live Progress Stepper */
.checkout-stepper {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 0.65rem;
    background: rgba(255, 255, 255, 0.92);
    backdrop-filter: blur(12px);
    border: 1px solid var(--tt-beige);
    border-radius: 20px;
    padding: 0.85rem 1rem;
    box-shadow: 0 8px 26px rgba(48, 37, 31, 0.05);
}

.step-node {
    display: flex;
    align-items: center;
    gap: 0.7rem;
    padding: 0.6rem 0.75rem;
    border-radius: 14px;
    border: 1.5px solid transparent;
    background: var(--tt-ivory);
    cursor: pointer;
    transition: all 0.25s ease;
    text-align: left;
    width: 100%;
}

.step-node:hover {
    border-color: var(--tt-gold);
    transform: translateY(-1px);
}

.step-circle {
    width: 32px;
    height: 32px;
    border-radius: 50%;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 0.82rem;
    font-weight: 800;
    flex-shrink: 0;
    background: #FFFFFF;
    color: #8C8074;
    border: 1.5px solid var(--tt-beige);
    transition: all 0.25s ease;
}

.step-meta {
    min-width: 0;
    flex: 1;
}

.step-name {
    display: block;
    font-size: 0.78rem;
    font-weight: 700;
    color: var(--tt-espresso);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.step-status-label {
    display: inline-block;
    font-size: 0.64rem;
    font-weight: 800;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    margin-top: 2px;
    color: #8C8074;
}

.step-node.is-active {
    background: #FFFDF8;
    border-color: var(--tt-gold);
    box-shadow: 0 4px 14px rgba(214, 183, 122, 0.22);
}

.step-node.is-active .step-circle {
    background: linear-gradient(135deg, var(--tt-gold) 0%, var(--tt-gold-deep) 100%);
    color: #FFFFFF;
    border-color: var(--tt-gold-deep);
}

.step-node.is-active .step-status-label {
    color: var(--tt-gold-deep);
}

.step-node.is-complete {
    background: rgba(16, 185, 129, 0.07);
    border-color: rgba(16, 185, 129, 0.35);
}

.step-node.is-complete .step-circle {
    background: var(--tt-green);
    color: #FFFFFF;
    border-color: var(--tt-green);
}

.step-node.is-complete .step-status-label {
    color: #059669;
}

.step-node.is-invalid {
    background: rgba(220, 38, 38, 0.06);
    border-color: rgba(220, 38, 38, 0.35);
}

.step-node.is-invalid .step-circle {
    background: var(--tt-red);
    color: #FFFFFF;
    border-color: var(--tt-red);
}

.step-node.is-invalid .step-status-label {
    color: var(--tt-red);
}

.step-node.is-ready {
    background: linear-gradient(135deg, rgba(214, 183, 122, 0.18), rgba(255, 255, 255, 0.95));
    border-color: var(--tt-gold);
}

.step-node.is-ready .step-circle {
    background: var(--tt-espresso);
    color: var(--tt-gold);
    border-color: var(--tt-gold);
}

.step-node.is-ready .step-status-label {
    color: var(--tt-espresso);
}

/* Main Two-Column Grid */
.checkout-grid-layout {
    display: grid;
    grid-template-columns: 1.55fr 1fr;
    gap: 2.25rem;
    align-items: start;
    position: relative;
    z-index: 2;
}

.luxury-form-card {
    background: var(--tt-white);
    border: 1px solid var(--tt-beige);
    border-radius: 22px;
    padding: 1.85rem 2rem;
    box-shadow: 0 10px 30px rgba(48, 37, 31, 0.04);
    margin-bottom: 1.5rem;
    scroll-margin-top: 95px;
    transition: border-color 0.25s ease, box-shadow 0.25s ease;
}

.luxury-form-card.section-focused {
    border-color: var(--tt-gold);
    box-shadow: 0 14px 36px rgba(214, 183, 122, 0.18);
}

.card-title-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 12px;
    padding-bottom: 0.9rem;
    margin-bottom: 1.4rem;
    border-bottom: 1px solid var(--tt-beige);
}

.card-title-pill {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 1.32rem;
    font-weight: 700;
    color: var(--tt-espresso);
    margin: 0;
    display: flex;
    align-items: center;
    gap: 10px;
}

.card-title-pill i {
    color: var(--tt-gold-deep);
    font-size: 1.15rem;
}

.section-status-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 4px 12px;
    border-radius: 999px;
    font-size: 0.7rem;
    font-weight: 800;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    background: var(--tt-ivory);
    color: var(--tt-muted);
    border: 1px solid var(--tt-beige);
    white-space: nowrap;
}

.section-status-badge.status-complete {
    background: rgba(16, 185, 129, 0.12);
    color: #047857;
    border-color: rgba(16, 185, 129, 0.35);
}

.section-status-badge.status-invalid {
    background: rgba(220, 38, 38, 0.1);
    color: #B91C1C;
    border-color: rgba(220, 38, 38, 0.35);
}

.section-status-badge.status-incomplete {
    background: rgba(217, 119, 6, 0.1);
    color: #B45309;
    border-color: rgba(217, 119, 6, 0.3);
}

.form-grid-2col {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1.15rem;
    margin-bottom: 1.15rem;
}

.form-group-full {
    margin-bottom: 1.15rem;
}

.luxury-input-label {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 8px;
    font-size: 0.76rem;
    font-weight: 700;
    color: var(--tt-espresso);
    margin-bottom: 0.42rem;
    text-transform: uppercase;
    letter-spacing: 0.05em;
}

.inline-verify-pill {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    padding: 2px 9px;
    border-radius: 999px;
    font-size: 0.68rem;
    font-weight: 800;
    text-transform: none;
    letter-spacing: 0.02em;
}

.inline-verify-pill.verified {
    background: rgba(16, 185, 129, 0.14);
    color: #047857;
    border: 1px solid rgba(16, 185, 129, 0.35);
}

.inline-verify-pill.google {
    background: rgba(214, 183, 122, 0.2);
    color: var(--tt-espresso);
    border: 1px solid var(--tt-gold);
}

.inline-verify-pill.warn {
    background: rgba(217, 119, 6, 0.12);
    color: #B45309;
    border: 1px solid rgba(217, 119, 6, 0.3);
}

.inline-verify-pill.error {
    background: rgba(220, 38, 38, 0.1);
    color: #B91C1C;
    border: 1px solid rgba(220, 38, 38, 0.3);
}

.luxury-text-input {
    width: 100%;
    height: 46px;
    padding: 0 1rem;
    border-radius: 12px;
    border: 1.5px solid var(--tt-beige);
    background: var(--tt-ivory);
    color: var(--tt-ink);
    font-size: 0.92rem;
    font-weight: 600;
    font-family: inherit;
    transition: all 0.2s ease;
    box-sizing: border-box;
}

.luxury-text-input:focus {
    outline: none;
    background: #FFFFFF;
    border-color: var(--tt-gold);
    box-shadow: 0 0 0 3px rgba(214, 183, 122, 0.22);
}

.luxury-text-input.input-valid {
    border-color: rgba(16, 185, 129, 0.65);
    background: #FFFFFF;
}

.luxury-text-input.input-invalid {
    border-color: var(--tt-red);
    background: #FFF9F9;
}

.luxury-text-input[readonly] {
    background: #F2ECE1;
    color: #5E5247;
    cursor: not-allowed;
}

.field-feedback-msg {
    font-size: 0.77rem;
    font-weight: 600;
    margin-top: 5px;
    min-height: 16px;
    display: flex;
    align-items: center;
    gap: 5px;
    color: var(--tt-muted);
}

.field-feedback-msg.is-error {
    color: var(--tt-red);
}

.field-feedback-msg.is-success {
    color: #047857;
}

.field-feedback-msg.is-warn {
    color: #B45309;
}

/* Delivery & Payment Cards */
.delivery-method-box,
.payment-choice-box {
    display: flex;
    align-items: center;
    gap: 16px;
    padding: 1.2rem 1.35rem;
    border: 1.5px solid var(--tt-gold);
    border-radius: 16px;
    background: linear-gradient(135deg, #FFFDF9 0%, var(--tt-ivory) 100%);
    box-shadow: 0 4px 16px rgba(214, 183, 122, 0.12);
}

.payment-choice-box input[type="radio"] {
    width: 20px;
    height: 20px;
    accent-color: var(--tt-gold-deep);
}

.payment-choice-meta .pay-title {
    font-weight: 800;
    font-size: 1rem;
    color: var(--tt-espresso);
}

.payment-choice-meta .pay-desc {
    font-size: 0.82rem;
    color: var(--tt-muted);
    margin-top: 3px;
    line-height: 1.45;
}

.payment-choice-icon {
    font-size: 1.75rem;
    color: var(--tt-gold-deep);
    flex-shrink: 0;
}

/* Order Review Cards in Left Column */
.review-items-list {
    display: flex;
    flex-direction: column;
    gap: 0.85rem;
}

.review-item-row {
    display: flex;
    align-items: center;
    gap: 14px;
    padding: 0.9rem 1rem;
    border-radius: 14px;
    border: 1px solid var(--tt-beige);
    background: #FFFDF9;
}

.review-item-thumb {
    width: 68px;
    height: 82px;
    border-radius: 10px;
    object-fit: cover;
    background: var(--tt-ivory);
    border: 1px solid var(--tt-beige);
    flex-shrink: 0;
}

.review-item-details {
    flex: 1;
    min-width: 0;
}

.review-item-name {
    font-weight: 700;
    font-size: 0.95rem;
    color: var(--tt-espresso);
    margin-bottom: 4px;
}

.review-item-attrs {
    display: flex;
    flex-wrap: wrap;
    gap: 6px;
    font-size: 0.75rem;
    color: var(--tt-muted);
    margin-bottom: 6px;
}

.review-attr-chip {
    background: var(--tt-ivory);
    border: 1px solid var(--tt-beige);
    padding: 2px 8px;
    border-radius: 999px;
    font-weight: 700;
    color: var(--tt-espresso);
}

/* Sticky Right Order Summary */
.checkout-summary-column {
    position: sticky;
    top: 90px;
    display: flex;
    flex-direction: column;
    gap: 1.25rem;
}

.summary-luxury-card {
    background: var(--tt-white);
    border: 1px solid var(--tt-beige);
    border-radius: 22px;
    overflow: hidden;
    box-shadow: 0 15px 40px rgba(48, 37, 31, 0.08);
}

.summary-obsidian-header {
    background: linear-gradient(135deg, var(--tt-espresso) 0%, #1C1410 100%);
    padding: 1.5rem 1.7rem;
    position: relative;
    overflow: hidden;
    color: #FFFFFF;
    border-bottom: 2px solid var(--tt-gold);
}

.summary-bag-deco {
    position: absolute;
    right: 14px;
    top: 8px;
    width: 74px;
    height: 82px;
    pointer-events: none;
    z-index: 1;
}

.summary-header-content {
    position: relative;
    z-index: 2;
    max-width: 72%;
}

.summary-title-pill {
    display: flex;
    align-items: center;
    gap: 8px;
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 1.38rem;
    font-weight: 700;
    color: var(--tt-ivory);
}

.summary-title-pill i {
    color: var(--tt-gold);
}

.summary-subtitle {
    font-size: 0.8rem;
    color: var(--tt-gold);
    margin-top: 3px;
    font-weight: 500;
}

.checkout-items-preview-list {
    max-height: 240px;
    overflow-y: auto;
    padding: 0 1.6rem;
    margin-top: 0.75rem;
}

.checkout-preview-item {
    display: flex;
    align-items: center;
    gap: 12px;
    padding: 0.75rem 0;
    border-bottom: 1px dashed var(--tt-beige);
}

.preview-thumb {
    width: 50px;
    height: 58px;
    border-radius: 10px;
    object-fit: cover;
    border: 1px solid var(--tt-beige);
    background: var(--tt-ivory);
    flex-shrink: 0;
}

.preview-meta {
    flex: 1;
    min-width: 0;
}

.preview-name {
    font-weight: 700;
    font-size: 0.86rem;
    color: var(--tt-espresso);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.preview-sub {
    font-size: 0.75rem;
    color: var(--tt-muted);
    margin-top: 2px;
}

.preview-price {
    font-weight: 800;
    font-size: 0.92rem;
    color: var(--tt-espresso);
    white-space: nowrap;
}

.summary-price-body {
    padding: 1.4rem 1.7rem 1.7rem;
}

.summary-price-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.75rem;
    font-size: 0.92rem;
    color: #4A3B2C;
}

.summary-price-row .price-val {
    font-weight: 700;
    color: var(--tt-espresso);
    font-variant-numeric: tabular-nums;
}

.summary-divider {
    height: 1px;
    background: var(--tt-beige);
    margin: 1rem 0;
}

.grand-total-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1.15rem;
}

.grand-total-label {
    font-size: 1.05rem;
    font-weight: 800;
    color: var(--tt-espresso);
}

.grand-total-pill-badge {
    background: linear-gradient(135deg, #FBF4E4 0%, #F5E5C4 100%);
    border: 1.5px solid var(--tt-gold);
    color: var(--tt-espresso);
    font-size: 1.38rem;
    font-weight: 800;
    padding: 6px 15px;
    border-radius: 12px;
    font-variant-numeric: tabular-nums;
}

.checkout-api-error {
    display: none;
    background: #FEF2F2;
    border: 1px solid #FCA5A5;
    color: #991B1B;
    border-radius: 12px;
    padding: 0.75rem 1rem;
    font-size: 0.84rem;
    font-weight: 600;
    margin-bottom: 0.9rem;
}

.btn-complete-order-luxury {
    width: 100%;
    height: 54px;
    border-radius: 50px;
    background: linear-gradient(135deg, var(--tt-espresso) 0%, #1C1410 100%);
    border: 1.5px solid var(--tt-gold);
    color: #FFFFFF;
    font-size: 1rem;
    font-weight: 700;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    gap: 10px;
    box-shadow: 0 8px 24px rgba(48, 37, 31, 0.25);
    transition: all 0.25s ease;
}

.btn-complete-order-luxury:hover:not(:disabled) {
    transform: translateY(-2px);
    box-shadow: 0 12px 28px rgba(214, 183, 122, 0.35);
}

.btn-complete-order-luxury:disabled {
    opacity: 0.55;
    cursor: not-allowed;
    transform: none;
    box-shadow: none;
}

.trust-badges-row {
    display: grid;
    grid-template-columns: repeat(3, 1fr);
    gap: 8px;
    background: rgba(255, 255, 255, 0.9);
    border: 1px solid var(--tt-beige);
    border-radius: 16px;
    padding: 0.95rem 0.7rem;
    text-align: center;
}

.trust-item {
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 3px;
}

.trust-item:not(:last-child) {
    border-right: 1px solid var(--tt-beige);
}

.trust-item i {
    font-size: 1.1rem;
    color: var(--tt-gold-deep);
}

.trust-title {
    font-size: 0.74rem;
    font-weight: 800;
    color: var(--tt-espresso);
}

.trust-desc {
    font-size: 0.68rem;
    color: var(--tt-muted);
}

/* Responsive Breakpoints */
@media (max-width: 1080px) {
    .checkout-grid-layout {
        grid-template-columns: 1fr;
    }
    .checkout-summary-column {
        position: static;
    }
    .checkout-stepper {
        grid-template-columns: repeat(2, 1fr);
    }
}

@media (max-width: 640px) {
    .checkout-page-wrap {
        padding: 1.25rem 0 3.5rem;
    }
    .checkout-main-heading {
        font-size: 1.6rem;
    }
    .checkout-stepper {
        grid-template-columns: 1fr;
        gap: 0.45rem;
        padding: 0.7rem;
    }
    .luxury-form-card {
        padding: 1.25rem 1.05rem;
        border-radius: 18px;
    }
    .form-grid-2col {
        grid-template-columns: 1fr;
        gap: 0.95rem;
    }
    .summary-bag-deco {
        display: none;
    }
    .summary-header-content {
        max-width: 100%;
    }
    .trust-badges-row {
        grid-template-columns: 1fr;
        gap: 10px;
    }
    .trust-item:not(:last-child) {
        border-right: none;
        border-bottom: 1px solid var(--tt-beige);
        padding-bottom: 8px;
    }
}
</style>

<main class="checkout-page-wrap" id="main-content">
    <div class="ambient-silk-glow"></div>

    <div class="container" style="position: relative; z-index: 1;">
        <!-- 1. Header & Live 5-Step Progress Stepper -->
        <div class="checkout-header-row">
            <div class="checkout-title-bar">
                <div class="checkout-title-wrapper">
                    <div class="gold-bag-icon-pill">
                        <i class="fas fa-bag-shopping"></i>
                    </div>
                    <div>
                        <h1 class="checkout-main-heading">Bespoke Checkout</h1>
                        <div class="checkout-sub-text">Complete verified contact, delivery details &amp; review your Thread &amp; Tale order</div>
                    </div>
                </div>
            </div>

            <div class="checkout-stepper" id="checkoutStepper" role="navigation" aria-label="Checkout Progress">
                <button type="button" class="step-node is-active" data-step="contact" data-target="sectionContactCard">
                    <div class="step-circle" id="stepIconContact">1</div>
                    <div class="step-meta">
                        <span class="step-name">1. Contact Info</span>
                        <span class="step-status-label" id="stepStatusContact">INCOMPLETE</span>
                    </div>
                </button>
                <button type="button" class="step-node" data-step="address" data-target="sectionAddressCard">
                    <div class="step-circle" id="stepIconAddress">2</div>
                    <div class="step-meta">
                        <span class="step-name">2. Delivery Address</span>
                        <span class="step-status-label" id="stepStatusAddress">INCOMPLETE</span>
                    </div>
                </button>
                <button type="button" class="step-node" data-step="delivery" data-target="sectionDeliveryCard">
                    <div class="step-circle" id="stepIconDelivery">3</div>
                    <div class="step-meta">
                        <span class="step-name">3. Delivery Method</span>
                        <span class="step-status-label" id="stepStatusDelivery">COMPLETE</span>
                    </div>
                </button>
                <button type="button" class="step-node" data-step="review" data-target="sectionReviewCard">
                    <div class="step-circle" id="stepIconReview">4</div>
                    <div class="step-meta">
                        <span class="step-name">4. Order Review</span>
                        <span class="step-status-label" id="stepStatusReview">PENDING</span>
                    </div>
                </button>
                <button type="button" class="step-node" data-step="place" data-target="sectionPaymentCard">
                    <div class="step-circle" id="stepIconPlace">5</div>
                    <div class="step-meta">
                        <span class="step-name">5. Place Order</span>
                        <span class="step-status-label" id="stepStatusPlace">PENDING</span>
                    </div>
                </button>
            </div>
        </div>

        <form id="bespokeCheckoutForm" novalidate>
            <?= csrf_field() ?>

            <?php if (!$currentUser): ?>
            <div style="margin-bottom: 1.5rem; background: linear-gradient(135deg, rgba(214, 183, 122, 0.16) 0%, rgba(255, 255, 255, 0.95) 100%); border: 1.5px solid var(--tt-gold); border-radius: 16px; padding: 14px 20px; display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <div style="width: 40px; height: 40px; border-radius: 50%; background: var(--tt-espresso); color: var(--tt-gold); display: flex; align-items: center; justify-content: center; font-size: 1.05rem; flex-shrink: 0; border: 1px solid var(--tt-gold);">
                        <i class="fas fa-crown"></i>
                    </div>
                    <div>
                        <div style="font-weight: 800; font-size: 0.94rem; color: var(--tt-espresso);">Already a Royal Patron?</div>
                        <div style="font-size: 0.82rem; color: var(--tt-muted);">Sign in with Google or Email OTP to auto-fill your verified email and check your registered mobile number.</div>
                    </div>
                </div>
                <button type="button" onclick="if(typeof openAtelierAuthModal==='function'){openAtelierAuthModal(window.location.href);}else{window.location.href='<?= base_url('client/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI'])) ?>';}" style="background: var(--tt-espresso); color: var(--tt-gold); border: 1px solid var(--tt-gold); border-radius: 50px; padding: 9px 20px; font-weight: 700; font-size: 0.85rem; cursor: pointer; display: inline-flex; align-items: center; gap: 8px;">
                    <i class="fas fa-sign-in-alt"></i> Sign In / Google Login
                </button>
            </div>
            <?php endif; ?>

            <div class="checkout-grid-layout">
                <!-- Left Column: Steps 1 - 4 -->
                <div class="checkout-forms-column">

                    <!-- STEP 1: Contact Information -->
                    <section class="luxury-form-card" id="sectionContactCard">
                        <div class="card-title-row">
                            <h2 class="card-title-pill">
                                <i class="fas fa-user-check"></i>
                                <span>Contact Information</span>
                            </h2>
                            <span class="section-status-badge status-incomplete" id="badgeContactStatus">INCOMPLETE</span>
                        </div>

                        <div class="form-grid-2col">
                            <div>
                                <label class="luxury-input-label" for="buyerFullName">
                                    <span>Full Name *</span>
                                </label>
                                <input type="text" id="buyerFullName" name="customer_name" required minlength="2" placeholder="Enter your full name" value="<?= e($authName) ?>" class="luxury-text-input">
                                <div class="field-feedback-msg" id="feedbackFullName"></div>
                            </div>

                            <div>
                                <label class="luxury-input-label" for="buyerEmail">
                                    <span>Contact Email *</span>
                                    <?php if ($currentUser && $isEmailVerified): ?>
                                        <span class="inline-verify-pill verified"><i class="fas fa-check-circle"></i> Verified &check;</span>
                                    <?php elseif ($currentUser): ?>
                                        <span class="inline-verify-pill warn">Session Account</span>
                                    <?php endif; ?>
                                </label>
                                <input type="email" id="buyerEmail" name="customer_email" required placeholder="name@domain.com" value="<?= e($authEmail) ?>" <?= $currentUser ? 'readonly' : '' ?> class="luxury-text-input">
                                <div class="field-feedback-msg <?= ($currentUser && $isEmailVerified) ? 'is-success' : '' ?>" id="feedbackEmail">
                                    <?php if ($currentUser && $authProvider === 'google'): ?>
                                        <i class="fab fa-google"></i> Detected from your authenticated Google Login session.
                                    <?php elseif ($currentUser): ?>
                                        <i class="fas fa-shield-alt"></i> Locked to your signed-in account.
                                    <?php endif; ?>
                                </div>

                                <?php if ($currentUser && $isEmailVerified): ?>
                                <!-- Google / Registered Email OTP Verification Box -->
                                <div id="emailOtpVerifyBox" style="margin-top:10px; padding:12px 14px; border-radius:12px; border:1px solid var(--tt-beige); background:var(--tt-ivory);">
                                    <div style="font-size:0.7rem; font-weight:800; letter-spacing:0.06em; text-transform:uppercase; color:var(--tt-gold-deep); margin-bottom:2px;">
                                        <?= $authProvider === 'google' ? 'VERIFIED GOOGLE ACCOUNT' : 'VERIFIED REGISTERED ACCOUNT' ?>
                                    </div>
                                    <div style="font-size:0.86rem; font-weight:700; color:var(--tt-espresso); margin-bottom:8px; word-break:break-all;">
                                        <?= e($authEmail) ?>
                                    </div>
                                    <div style="display:flex; align-items:center; gap:8px; flex-wrap:wrap;">
                                        <button type="button" id="btnSendEmailOtp" onclick="sendCheckoutEmailOtp('send')" class="btn-secondary" style="min-height:36px; padding:5px 14px; font-size:0.78rem; <?= $isCheckoutEmailOtpVerified ? 'display:none;' : '' ?>">
                                            <i class="fas fa-envelope"></i> Send Email OTP
                                        </button>
                                        <span id="emailOtpVerifiedPill" style="display:<?= $isCheckoutEmailOtpVerified ? 'inline-flex' : 'none' ?>; align-items:center; gap:5px; background:rgba(16,185,129,0.14); color:#047857; border:1px solid rgba(16,185,129,0.35); padding:5px 12px; border-radius:999px; font-size:0.76rem; font-weight:800;">
                                            <i class="fas fa-check-circle"></i> Email Verified Successfully
                                        </span>
                                    </div>
                                    <div id="emailOtpPanel" style="display:none; margin-top:10px;">
                                        <div style="display:flex; gap:8px; align-items:center; flex-wrap:wrap;">
                                            <input type="tel" id="checkoutEmailOtpInput" inputmode="numeric" maxlength="6" placeholder="Enter 6-digit OTP" class="luxury-text-input" style="width:155px; height:38px; text-align:center; letter-spacing:2px; font-weight:800;">
                                            <button type="button" id="btnVerifyEmailOtp" onclick="verifyCheckoutEmailOtp()" class="btn-primary" style="min-height:38px; padding:5px 14px; font-size:0.78rem;">Verify Email OTP</button>
                                            <button type="button" id="btnResendEmailOtp" onclick="sendCheckoutEmailOtp('resend')" class="btn-secondary" style="min-height:38px; padding:5px 12px; font-size:0.76rem;" disabled>Resend OTP</button>
                                        </div>
                                    </div>
                                    <div class="field-feedback-msg" id="feedbackEmailOtp"></div>
                                </div>
                                <?php elseif (!$currentUser): ?>
                                <div style="margin-top:8px; padding:10px 12px; border-radius:12px; border:1px dashed var(--tt-beige); background:var(--tt-ivory); font-size:0.78rem; color:var(--tt-muted);">
                                    Sign in with Google or your verified account above to receive Email OTP verification directly in Gmail.
                                </div>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="form-grid-2col" style="margin-bottom: 0;">
                            <div>
                                <label class="luxury-input-label" for="buyerPhone">
                                    <span>Contact Mobile Number *</span>
                                    <span style="display:inline-flex; align-items:center; gap:6px;">
                                        <span id="phoneDigitCounter" style="font-size:0.72rem; font-weight:700; color:var(--tt-muted);">0/10</span>
                                        <span id="phoneVerifyBadgeWrap"></span>
                                    </span>
                                </label>
                                <div style="display:flex; align-items:stretch; gap:8px;">
                                    <span style="display:inline-flex; align-items:center; justify-content:center; padding:0 12px; height:46px; border-radius:12px; border:1.5px solid var(--tt-beige); background:var(--tt-ivory); font-weight:800; font-size:0.88rem; color:var(--tt-espresso); flex-shrink:0;">+91</span>
                                    <input type="tel" id="buyerPhone" name="customer_phone" required inputmode="numeric" maxlength="10" minlength="10" autocomplete="tel-national" placeholder="10-digit mobile (6-9XXXXXXXX)" value="<?= e($prefillPhone) ?>" class="luxury-text-input" style="flex:1;">
                                </div>
                                <div class="field-feedback-msg" id="feedbackPhone"></div>

                                <!-- Optional Aadhaar-Linked Mobile Verification (Authorized Provider Only) -->
                                <div id="aadhaarVerifyCard" style="margin-top:12px; padding:11px 13px; border-radius:12px; border:1px dashed var(--tt-beige); background:var(--tt-ivory);">
                                    <div style="font-size:0.78rem; font-weight:800; display:flex; align-items:center; gap:6px; margin-bottom:4px;">
                                        <i class="fas fa-id-card" style="color:var(--tt-gold-deep);"></i>
                                        <span>Optional: Aadhaar-Linked Mobile Verification</span>
                                    </div>
                                    <?php if ($isAadhaarConfigured): ?>
                                        <label style="display:flex; align-items:flex-start; gap:8px; font-size:0.74rem; cursor:pointer; margin-top:4px;">
                                            <input type="checkbox" id="aadhaarConsentCheck" style="margin-top:2px;">
                                            <span>I consent to verify Aadhaar linkage of my mobile number via the authorized UIDAI-compliant provider.</span>
                                        </label>
                                    <?php else: ?>
                                        <div style="font-size:0.76rem; font-weight:600; color:var(--tt-muted);">
                                            Aadhaar-linked mobile verification is currently unavailable.
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div>
                                <label class="luxury-input-label" for="buyerAltPhone">
                                    <span>Alternative / WhatsApp Number</span>
                                </label>
                                <div style="display:flex; align-items:stretch; gap:8px;">
                                    <span style="display:inline-flex; align-items:center; justify-content:center; padding:0 12px; height:46px; border-radius:12px; border:1.5px solid var(--tt-beige); background:var(--tt-ivory); font-weight:800; font-size:0.88rem; color:var(--tt-espresso); flex-shrink:0;">+91</span>
                                    <input type="tel" id="buyerAltPhone" name="alt_phone" inputmode="numeric" maxlength="10" minlength="10" autocomplete="tel-national" placeholder="Optional 10-digit mobile" class="luxury-text-input" style="flex:1;">
                                </div>
                                <div class="field-feedback-msg" id="feedbackAltPhone"></div>
                            </div>
                        </div>
                    </section>

                    <!-- STEP 2: Delivery Address -->
                    <section class="luxury-form-card" id="sectionAddressCard">
                        <div class="card-title-row">
                            <h2 class="card-title-pill">
                                <i class="fas fa-map-location-dot"></i>
                                <span>Delivery &amp; Billing Address</span>
                            </h2>
                            <span class="section-status-badge status-incomplete" id="badgeAddressStatus">INCOMPLETE</span>
                        </div>

                        <div class="form-grid-2col">
                            <div>
                                <label class="luxury-input-label" for="recipientFullName">Recipient Full Name *</label>
                                <input type="text" id="recipientFullName" required minlength="2" placeholder="Recipient full name" value="<?= e($authName) ?>" class="luxury-text-input">
                                <div class="field-feedback-msg" id="feedbackRecipientName"></div>
                            </div>
                            <div>
                                <label class="luxury-input-label" for="deliveryPhoneInput">Delivery Contact Phone *</label>
                                <input type="tel" id="deliveryPhoneInput" required placeholder="10-digit Indian mobile" value="<?= e($prefillPhone) ?>" class="luxury-text-input">
                                <div class="field-feedback-msg" id="feedbackDeliveryPhone"></div>
                            </div>
                        </div>

                        <div class="form-grid-2col">
                            <div>
                                <label class="luxury-input-label" for="addrHouse">House / Flat / Building No. *</label>
                                <input type="text" id="addrHouse" required minlength="2" placeholder="e.g. B-402, Royal Heights" class="luxury-text-input">
                                <div class="field-feedback-msg" id="feedbackAddrHouse"></div>
                            </div>
                            <div>
                                <label class="luxury-input-label" for="addrStreet">Street / Road *</label>
                                <input type="text" id="addrStreet" required minlength="2" placeholder="e.g. C.G. Road" class="luxury-text-input">
                                <div class="field-feedback-msg" id="feedbackAddrStreet"></div>
                            </div>
                        </div>

                        <div class="form-grid-2col">
                            <div>
                                <label class="luxury-input-label" for="addrArea">Area / Locality *</label>
                                <input type="text" id="addrArea" required minlength="2" placeholder="e.g. Navrangpura" class="luxury-text-input">
                                <div class="field-feedback-msg" id="feedbackAddrArea"></div>
                            </div>
                            <div>
                                <label class="luxury-input-label" for="addrLandmark">Landmark (Optional)</label>
                                <input type="text" id="addrLandmark" placeholder="e.g. Near Heritage Plaza" class="luxury-text-input">
                                <div class="field-feedback-msg"></div>
                            </div>
                        </div>

                        <input type="hidden" id="shippingAddressInput" name="shipping_address" value="">

                        <div style="margin-bottom: 1rem; display: flex; align-items: center; gap: 10px;">
                            <input type="checkbox" id="sameAsShippingCheckbox" checked style="width: 18px; height: 18px; accent-color: var(--tt-gold-deep); cursor: pointer;">
                            <label for="sameAsShippingCheckbox" style="font-size: 0.88rem; font-weight: 700; color: var(--tt-espresso); cursor: pointer; user-select: none;">
                                Permanent / Billing address is same as delivery address
                            </label>
                        </div>

                        <div class="form-group-full">
                            <label class="luxury-input-label" for="permanentAddressInput">Permanent / Billing Address (Tax Invoice) *</label>
                            <input type="text" id="permanentAddressInput" name="permanent_address" required readonly placeholder="Auto-synced with delivery address" class="luxury-text-input">
                            <div class="field-feedback-msg" id="feedbackPermanentAddr"></div>
                        </div>

                        <div class="form-grid-2col">
                            <div>
                                <label class="luxury-input-label" for="checkoutStateSelect">State *</label>
                                <select name="state" id="checkoutStateSelect" required class="luxury-text-input" style="cursor: pointer;">
                                    <option value="" selected disabled>-- Select State --</option>
                                </select>
                                <div class="field-feedback-msg" id="feedbackState"></div>
                            </div>
                            <div>
                                <label class="luxury-input-label" for="checkoutDistrictSelect">City / District *</label>
                                <select name="city" id="checkoutDistrictSelect" required class="luxury-text-input" style="cursor: pointer;" disabled>
                                    <option value="" selected disabled>-- Select District --</option>
                                </select>
                                <div class="field-feedback-msg" id="feedbackDistrict"></div>
                            </div>
                        </div>

                        <div class="form-grid-2col">
                            <div>
                                <label class="luxury-input-label" for="checkoutTalukaSelect">Taluka / Sub-District *</label>
                                <select name="taluka" id="checkoutTalukaSelect" required class="luxury-text-input" style="cursor: pointer;" disabled>
                                    <option value="" selected disabled>-- Select Taluka --</option>
                                </select>
                                <div class="field-feedback-msg" id="feedbackTaluka"></div>
                            </div>
                            <div>
                                <label class="luxury-input-label" for="checkoutPincodeInput">PIN Code *</label>
                                <div style="position: relative;">
                                    <input type="text" name="zip" id="checkoutPincodeInput" required value="" maxlength="6" inputmode="numeric" class="luxury-text-input" placeholder="6-digit PIN (e.g. 380001)" style="font-weight: 700; letter-spacing: 1px;">
                                    <span id="pincodeAutoFillBadge" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); font-size: 0.72rem; background: rgba(16, 185, 129, 0.14); color: #047857; padding: 3px 8px; border-radius: 6px; font-weight: 800; display: none; align-items: center; gap: 4px;">
                                        <i class="fas fa-check-circle"></i> AUTO
                                    </span>
                                </div>
                                <div class="field-feedback-msg" id="feedbackPincode"></div>
                            </div>
                        </div>

                        <div class="form-grid-2col" style="margin-bottom: 0;">
                            <div>
                                <label class="luxury-input-label" for="checkoutCountryInput">Country *</label>
                                <input type="text" id="checkoutCountryInput" name="country" readonly value="India" class="luxury-text-input">
                            </div>
                            <div style="display: flex; flex-direction: column; justify-content: flex-end;">
                                <div style="padding: 11px 14px; border-radius: 12px; font-size: 0.8rem; font-weight: 700; display: flex; align-items: center; gap: 8px; background: var(--tt-ivory); color: var(--tt-espresso); border: 1px solid var(--tt-beige);">
                                    <i class="fas fa-truck-fast" style="color: var(--tt-gold-deep);"></i>
                                    <span id="pincodeStatusText">Select location &amp; verify 6-digit Indian PIN code</span>
                                </div>
                            </div>
                        </div>
                    </section>

                    <!-- STEP 3: Delivery Method -->
                    <section class="luxury-form-card" id="sectionDeliveryCard">
                        <div class="card-title-row">
                            <h2 class="card-title-pill">
                                <i class="fas fa-truck"></i>
                                <span>Delivery Method</span>
                            </h2>
                            <span class="section-status-badge status-complete" id="badgeDeliveryStatus">COMPLETE</span>
                        </div>
                        <div class="delivery-method-box">
                            <input type="radio" name="delivery_method" value="white_glove" checked style="width: 20px; height: 20px; accent-color: var(--tt-gold-deep);">
                            <div class="payment-choice-meta" style="flex: 1;">
                                <div class="pay-title">White-Glove Express Delivery (1–2 Business Days)</div>
                                <div class="pay-desc">Complimentary insured shipping on orders ₹999 and above; ₹99 standard shipping below ₹999.</div>
                            </div>
                            <div style="font-weight: 800; color: var(--tt-espresso); font-size: 0.95rem;" id="deliveryMethodPricePill">
                                <?= $shipping === 0.00 ? 'FREE' : format_price($shipping) ?>
                            </div>
                        </div>
                    </section>

                    <!-- STEP 4: Order Review -->
                    <section class="luxury-form-card" id="sectionReviewCard">
                        <div class="card-title-row">
                            <h2 class="card-title-pill">
                                <i class="fas fa-box-open"></i>
                                <span>Order Review</span>
                            </h2>
                            <span class="section-status-badge" id="badgeReviewStatus">PENDING</span>
                        </div>
                        <div class="review-items-list" id="checkoutReviewList"></div>
                    </section>

                    <!-- STEP 5: Payment Option (Cash On Delivery Only — No New Gateway) -->
                    <section class="luxury-form-card" id="sectionPaymentCard">
                        <div class="card-title-row">
                            <h2 class="card-title-pill">
                                <i class="fas fa-shield-alt"></i>
                                <span>Payment &amp; Confirmation</span>
                            </h2>
                            <span class="section-status-badge" id="badgePaymentStatus">PENDING</span>
                        </div>
                        <div class="payment-choice-box">
                            <input type="radio" name="payment_method" value="cod" checked>
                            <div class="payment-choice-meta" style="flex: 1;">
                                <div class="pay-title">Cash On Delivery (White-Glove Handover)</div>
                                <div class="pay-desc">Inspect luxury embroidery &amp; bespoke finish before payment. Official Tax Invoice PDF is emailed automatically upon confirmation.</div>
                            </div>
                            <i class="fas fa-hand-holding-usd payment-choice-icon"></i>
                        </div>
                    </section>

                </div>

                <!-- Right Column: Sticky Order Summary -->
                <div class="checkout-summary-column">
                    <div class="summary-luxury-card">
                        <div class="summary-obsidian-header">
                            <div class="summary-header-content">
                                <div class="summary-title-pill">
                                    <i class="fas fa-layer-group"></i>
                                    <span>Order Summary</span>
                                </div>
                                <div class="summary-subtitle">Bag Summary (<span id="checkoutItemCount"><?= count($checkoutItems) ?></span> Items)</div>
                            </div>
                            <div class="summary-bag-deco">
                                <svg viewBox="0 0 100 110" fill="none" xmlns="http://www.w3.org/2000/svg" style="width: 100%; height: 100%;">
                                    <path d="M15 32H85L80 100H20L15 32Z" fill="#140E0A" stroke="#D6B77A" stroke-width="1.5"/>
                                    <path d="M35 32V20C35 12 65 12 65 20V32" stroke="#E9DFD0" stroke-width="2.5" stroke-linecap="round"/>
                                    <text x="50" y="68" fill="#D6B77A" font-family="'Playfair Display', serif" font-weight="bold" font-size="14" text-anchor="middle">T&amp;T</text>
                                </svg>
                            </div>
                        </div>

                        <div class="checkout-items-preview-list" id="checkoutItemsList"></div>

                        <div class="summary-price-body">
                            <div class="summary-price-row">
                                <span>Product Subtotal</span>
                                <span class="price-val" id="checkoutSubtotalText"><?= format_price($subtotal) ?></span>
                            </div>

                            <div class="summary-price-row">
                                <span>White-Glove Shipping</span>
                                <span class="price-val" id="checkoutShippingText" style="color: <?= $shipping === 0.0 ? '#059669' : '#25211D' ?>;">
                                    <?= $shipping === 0.00 ? 'FREE' : format_price($shipping) ?>
                                </span>
                            </div>

                            <div class="summary-divider"></div>

                            <div class="grand-total-row">
                                <div class="grand-total-label">Final Payable</div>
                                <div class="grand-total-pill-badge" id="checkoutGrandTotalText"><?= format_price($total) ?></div>
                            </div>

                            <div class="checkout-api-error" id="checkoutApiErrorBox" role="alert"></div>

                            <button type="submit" id="btnSubmitOrder" class="btn-complete-order-luxury" disabled>
                                <i class="fas fa-lock"></i> Place Cash On Delivery Order
                            </button>
                            <div style="text-align:center; font-size:0.75rem; color:var(--tt-muted); margin-top:8px;" id="placeOrderHintText">
                                Complete required Contact &amp; Address fields to enable order placement.
                            </div>
                        </div>
                    </div>

                    <div class="trust-badges-row">
                        <div class="trust-item">
                            <i class="fas fa-truck"></i>
                            <div class="trust-title">Free Shipping</div>
                            <div class="trust-desc">Above ₹999</div>
                        </div>
                        <div class="trust-item">
                            <i class="fas fa-shield-alt"></i>
                            <div class="trust-title">Verified Security</div>
                            <div class="trust-desc">CSRF &amp; Session Guard</div>
                        </div>
                        <div class="trust-item">
                            <i class="fas fa-file-pdf"></i>
                            <div class="trust-title">Instant Invoice</div>
                            <div class="trust-desc">PDF Emailed Automatically</div>
                        </div>
                    </div>
                </div>
            </div>
        </form>

        <!-- Celebration Modal with Lottie Animation -->
        <script src="https://unpkg.com/@lottiefiles/lottie-player@latest/dist/lottie-player.js"></script>
        <div id="orderSuccessCelebrationModal" style="display: none; position: fixed; inset: 0; background: rgba(18, 12, 8, 0.78); backdrop-filter: blur(14px); -webkit-backdrop-filter: blur(14px); z-index: 100000; align-items: center; justify-content: center; padding: 20px;">
            <div style="background: #FFFFFF; border: 2px solid #D6B77A; border-radius: 28px; padding: 2.5rem 2rem; max-width: 520px; width: 100%; text-align: center; box-shadow: 0 30px 80px rgba(0,0,0,0.45);">
                <div style="width: 130px; height: 130px; margin: 0 auto 0.5rem; display: flex; align-items: center; justify-content: center;">
                    <lottie-player src="https://assets10.lottiefiles.com/packages/lf20_s2lryxtd.json" background="transparent" speed="1" style="width: 130px; height: 130px;" autoplay></lottie-player>
                </div>
                <h2 style="font-family: 'Playfair Display', serif; font-size: 1.8rem; color: #30251F; margin: 0 0 0.4rem 0;">Order Successfully Placed!</h2>
                <div style="font-size: 1.12rem; font-weight: 800; color: #B68620; margin-bottom: 1rem;" id="successOrderNum">ORD-20261128</div>
                <p style="color: #4A3B2C; font-size: 0.94rem; line-height: 1.6; margin-bottom: 1.5rem;">
                    <strong>Your bespoke attire order will arrive within 1 to 2 business days!</strong><br>
                    Official Tax Invoice PDF has been generated and dispatched to your email.
                </p>
                <div style="display: flex; gap: 10px; justify-content: center; flex-wrap: wrap;">
                    <a id="successInvoiceLink" href="#" target="_blank" style="padding: 12px 22px; border-radius: 50px; background: #30251F; color: #FFFFFF; text-decoration: none; font-weight: 700; font-size: 0.88rem; display: inline-flex; align-items: center; gap: 8px;">
                        <i class="fas fa-file-pdf" style="color: #D6B77A;"></i> Download Invoice PDF
                    </a>
                    <a href="<?= base_url('client/profile.php') ?>" style="padding: 12px 22px; border-radius: 50px; background: #F8F5EF; color: #30251F; border: 1.5px solid #D6B77A; text-decoration: none; font-weight: 700; font-size: 0.88rem; display: inline-flex; align-items: center; gap: 8px;">
                        <i class="fas fa-user-circle" style="color: #B68620;"></i> View in Profile
                    </a>
                    <a href="<?= base_url('client/index.php') ?>" style="padding: 12px 22px; border-radius: 50px; background: linear-gradient(135deg, #B68620, #D6B77A); color: #30251F; text-decoration: none; font-weight: 800; font-size: 0.88rem;">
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
const AUTH_SESSION = {
    isLoggedIn: <?= !empty($currentUser) ? 'true' : 'false' ?>,
    userId: <?= (int)($currentUser['id'] ?? 0) ?>,
    email: <?= json_encode($authEmail) ?>,
    isEmailVerified: <?= $isEmailVerified ? 'true' : 'false' ?>,
    authProvider: <?= json_encode($authProvider) ?>,
    registeredPhone10: <?= json_encode($normRegisteredPhone) ?>,
    isEmailOtpVerified: <?= $isCheckoutEmailOtpVerified ? 'true' : 'false' ?>,
    requireEmailOtp: <?= $requireEmailOtp ? 'true' : 'false' ?>
};

function normalizeIndianPhone10(raw) {
    const s = String(raw || '');
    return /^[6-9][0-9]{9}$/.test(s) ? s : null;
}

let emailOtpCooldownTimer = null;

function startEmailOtpCooldown(seconds) {
    const resendBtn = document.getElementById('btnResendEmailOtp');
    if (!resendBtn) return;
    if (emailOtpCooldownTimer) clearInterval(emailOtpCooldownTimer);
    let left = seconds;
    resendBtn.disabled = true;
    resendBtn.textContent = 'Resend OTP (' + left + 's)';
    emailOtpCooldownTimer = setInterval(() => {
        left--;
        if (left <= 0) {
            clearInterval(emailOtpCooldownTimer);
            emailOtpCooldownTimer = null;
            resendBtn.disabled = false;
            resendBtn.textContent = 'Resend OTP';
        } else {
            resendBtn.textContent = 'Resend OTP (' + left + 's)';
        }
    }, 1000);
}

async function sendCheckoutEmailOtp(actionType) {
    const fbOtp = document.getElementById('feedbackEmailOtp');
    const panel = document.getElementById('emailOtpPanel');
    const sendBtn = document.getElementById('btnSendEmailOtp');
    const csrf = document.querySelector('#bespokeCheckoutForm input[name="csrf_token"]')?.value || '';
    const baseUrl = (window.BASE_URL ? window.BASE_URL.replace(/\/+$/, '') : (window.location.pathname.startsWith('/s_website') ? '/s_website' : ''));
    const otpUrl = (baseUrl || '') + '/api/v1/orders/email-otp.php';

    if (sendBtn) sendBtn.disabled = true;
    if (fbOtp) {
        fbOtp.className = 'field-feedback-msg';
        fbOtp.textContent = 'Sending verification code to ' + (AUTH_SESSION.email || 'your Gmail') + '...';
    }

    try {
        const res = await fetch(otpUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ action: actionType || 'send', csrf_token: csrf })
        });
        const data = await res.json();
        if (sendBtn) sendBtn.disabled = false;
        if (data && data.success) {
            if (panel) panel.style.display = 'block';
            if (fbOtp) {
                fbOtp.className = 'field-feedback-msg is-success';
                fbOtp.textContent = data.message || 'OTP sent successfully.';
            }
            startEmailOtpCooldown(data.cooldown_seconds || 60);
        } else {
            if (fbOtp) {
                fbOtp.className = 'field-feedback-msg is-error';
                fbOtp.textContent = (data && data.message) || 'Unable to send Email OTP.';
            }
            if (data && data.cooldown_remaining) {
                if (panel) panel.style.display = 'block';
                startEmailOtpCooldown(data.cooldown_remaining);
            }
        }
    } catch (err) {
        if (sendBtn) sendBtn.disabled = false;
        if (fbOtp) {
            fbOtp.className = 'field-feedback-msg is-error';
            fbOtp.textContent = 'Network error sending Email OTP.';
        }
    }
}

async function verifyCheckoutEmailOtp() {
    const otp = (document.getElementById('checkoutEmailOtpInput')?.value || '').trim();
    const fbOtp = document.getElementById('feedbackEmailOtp');
    const csrf = document.querySelector('#bespokeCheckoutForm input[name="csrf_token"]')?.value || '';
    const baseUrl = (window.BASE_URL ? window.BASE_URL.replace(/\/+$/, '') : (window.location.pathname.startsWith('/s_website') ? '/s_website' : ''));
    const otpUrl = (baseUrl || '') + '/api/v1/orders/email-otp.php';

    try {
        const res = await fetch(otpUrl, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify({ action: 'verify', otp: otp, csrf_token: csrf })
        });
        const data = await res.json();
        if (data && data.success) {
            AUTH_SESSION.isEmailOtpVerified = true;
            const pill = document.getElementById('emailOtpVerifiedPill');
            const panel = document.getElementById('emailOtpPanel');
            const sendBtn = document.getElementById('btnSendEmailOtp');
            if (pill) pill.style.display = 'inline-flex';
            if (panel) panel.style.display = 'none';
            if (sendBtn) sendBtn.style.display = 'none';
            if (fbOtp) {
                fbOtp.className = 'field-feedback-msg is-success';
                fbOtp.textContent = data.message || 'Email verification successful.';
            }
            evaluateCheckoutStatus(true);
        } else if (fbOtp) {
            fbOtp.className = 'field-feedback-msg is-error';
            fbOtp.textContent = (data && data.message) || 'Invalid OTP.';
        }
    } catch (err) {
        if (fbOtp) {
            fbOtp.className = 'field-feedback-msg is-error';
            fbOtp.textContent = 'Network error verifying Email OTP.';
        }
    }
}

function isValidEmailFormat(val) {
    return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(String(val || '').trim());
}

function setFieldVisual(inputEl, feedbackEl, state, msg) {
    if (!inputEl) return;
    inputEl.classList.remove('input-valid', 'input-invalid');
    if (state === 'valid') inputEl.classList.add('input-valid');
    if (state === 'invalid') inputEl.classList.add('input-invalid');
    if (feedbackEl) {
        feedbackEl.className = 'field-feedback-msg' + (state === 'invalid' ? ' is-error' : (state === 'valid' ? ' is-success' : (state === 'warn' ? ' is-warn' : '')));
        feedbackEl.innerHTML = msg || '';
    }
}

function composeShippingAddress() {
    const house = (document.getElementById('addrHouse')?.value || '').trim();
    const street = (document.getElementById('addrStreet')?.value || '').trim();
    const area = (document.getElementById('addrArea')?.value || '').trim();
    const landmark = (document.getElementById('addrLandmark')?.value || '').trim();
    const parts = [house, street, area].filter(Boolean);
    if (landmark) parts.push('Near ' + landmark);
    const full = parts.join(', ');
    const hiddenShip = document.getElementById('shippingAddressInput');
    if (hiddenShip) hiddenShip.value = full;
    const sameBox = document.getElementById('sameAsShippingCheckbox');
    const permEl = document.getElementById('permanentAddressInput');
    if (sameBox && sameBox.checked && permEl) {
        permEl.value = full;
    }
    return full;
}

function evaluateCheckoutStatus(showTouchedOnly) {
    // 1. Contact Validation
    const nameEl = document.getElementById('buyerFullName');
    const emailEl = document.getElementById('buyerEmail');
    const phoneEl = document.getElementById('buyerPhone');
    const altPhoneEl = document.getElementById('buyerAltPhone');

    const nameVal = (nameEl?.value || '').trim();
    const emailVal = (emailEl?.value || '').trim();
    const phoneVal = (phoneEl?.value || '');
    const altVal = (altPhoneEl?.value || '');

    let contactStatus = 'COMPLETE';

    if (nameVal.length === 0) {
        contactStatus = 'INCOMPLETE';
        if (!showTouchedOnly) setFieldVisual(nameEl, document.getElementById('feedbackFullName'), 'invalid', 'Full name is required.');
    } else if (nameVal.length < 2) {
        contactStatus = 'INVALID';
        setFieldVisual(nameEl, document.getElementById('feedbackFullName'), 'invalid', 'Minimum 2 characters required.');
    } else {
        setFieldVisual(nameEl, document.getElementById('feedbackFullName'), 'valid', '');
    }

    if (emailVal.length === 0) {
        if (contactStatus !== 'INVALID') contactStatus = 'INCOMPLETE';
        if (!showTouchedOnly) setFieldVisual(emailEl, document.getElementById('feedbackEmail'), 'invalid', 'Email address is required.');
    } else if (!isValidEmailFormat(emailVal)) {
        contactStatus = 'INVALID';
        setFieldVisual(emailEl, document.getElementById('feedbackEmail'), 'invalid', 'Please enter a valid email address.');
    } else if (AUTH_SESSION.isLoggedIn && AUTH_SESSION.authProvider === 'google') {
        setFieldVisual(emailEl, document.getElementById('feedbackEmail'), 'valid', '<i class="fab fa-google"></i> Detected from your authenticated Google Login session.');
    } else {
        setFieldVisual(emailEl, document.getElementById('feedbackEmail'), 'valid', AUTH_SESSION.isLoggedIn ? '<i class="fas fa-shield-alt"></i> Locked to your signed-in account.' : '');
    }

    const badgeWrap = document.getElementById('phoneVerifyBadgeWrap');
    const digitCounterEl = document.getElementById('phoneDigitCounter');
    const numericCount = phoneVal.replace(/[^0-9]/g, '').length;
    if (digitCounterEl) {
        digitCounterEl.textContent = Math.min(10, numericCount) + '/10';
    }

    const normPhone = normalizeIndianPhone10(phoneVal);
    if (AUTH_SESSION.requireEmailOtp && AUTH_SESSION.isLoggedIn && !AUTH_SESSION.isEmailOtpVerified) {
        if (contactStatus !== 'INVALID') contactStatus = 'INCOMPLETE';
    }

    if (phoneVal.length === 0) {
        if (contactStatus !== 'INVALID') contactStatus = 'INCOMPLETE';
        if (badgeWrap) badgeWrap.innerHTML = '';
        setFieldVisual(phoneEl, document.getElementById('feedbackPhone'), showTouchedOnly ? '' : 'invalid', showTouchedOnly ? '' : 'Please enter a valid 10-digit Indian mobile number.');
    } else if (/[^0-9]/.test(phoneVal)) {
        contactStatus = 'INVALID';
        if (badgeWrap) badgeWrap.innerHTML = '<span class="inline-verify-pill error">Invalid Characters</span>';
        setFieldVisual(phoneEl, document.getElementById('feedbackPhone'), 'invalid', 'Please enter a valid 10-digit Indian mobile number.');
    } else if (phoneVal.length < 10) {
        contactStatus = 'INVALID';
        if (badgeWrap) badgeWrap.innerHTML = '';
        setFieldVisual(phoneEl, document.getElementById('feedbackPhone'), 'invalid', 'Mobile number must contain exactly 10 digits.');
    } else if (!normPhone) {
        contactStatus = 'INVALID';
        if (badgeWrap) badgeWrap.innerHTML = '<span class="inline-verify-pill error">Invalid Number</span>';
        setFieldVisual(phoneEl, document.getElementById('feedbackPhone'), 'invalid', 'Please enter a valid 10-digit Indian mobile number.');
    } else if (AUTH_SESSION.isLoggedIn && AUTH_SESSION.registeredPhone10) {
        if (normPhone === AUTH_SESSION.registeredPhone10) {
            if (badgeWrap) badgeWrap.innerHTML = '<span class="inline-verify-pill verified"><i class="fas fa-check-circle"></i> REGISTERED NUMBER VERIFIED &check;</span>';
            setFieldVisual(phoneEl, document.getElementById('feedbackPhone'), 'valid', 'Valid mobile number.');
        } else {
            contactStatus = 'INVALID';
            if (badgeWrap) badgeWrap.innerHTML = '<span class="inline-verify-pill error"><i class="fas fa-exclamation-triangle"></i> Account Mismatch</span>';
            setFieldVisual(phoneEl, document.getElementById('feedbackPhone'), 'invalid', 'This phone number does not match your registered account.');
        }
    } else {
        if (badgeWrap) badgeWrap.innerHTML = '';
        setFieldVisual(phoneEl, document.getElementById('feedbackPhone'), 'valid', 'Valid mobile number.');
    }

    if (altVal.length > 0 && !normalizeIndianPhone10(altVal)) {
        contactStatus = 'INVALID';
        setFieldVisual(altPhoneEl, document.getElementById('feedbackAltPhone'), 'invalid', 'Please enter a valid 10-digit Indian mobile number.');
    } else {
        setFieldVisual(altPhoneEl, document.getElementById('feedbackAltPhone'), altVal ? 'valid' : '', '');
    }

    // 2. Address Validation
    composeShippingAddress();
    const recNameEl = document.getElementById('recipientFullName');
    const delPhoneEl = document.getElementById('deliveryPhoneInput');
    const houseEl = document.getElementById('addrHouse');
    const streetEl = document.getElementById('addrStreet');
    const areaEl = document.getElementById('addrArea');
    const permEl = document.getElementById('permanentAddressInput');
    const stateEl = document.getElementById('checkoutStateSelect');
    const distEl = document.getElementById('checkoutDistrictSelect');
    const talukaEl = document.getElementById('checkoutTalukaSelect');
    const pinEl = document.getElementById('checkoutPincodeInput');

    let addressStatus = 'COMPLETE';
    const checkMin = (el, fbId, minLen, label) => {
        const v = (el?.value || '').trim();
        if (!v) {
            if (addressStatus !== 'INVALID') addressStatus = 'INCOMPLETE';
            if (!showTouchedOnly) setFieldVisual(el, document.getElementById(fbId), 'invalid', label + ' is required.');
            else setFieldVisual(el, document.getElementById(fbId), '', '');
            return false;
        }
        if (v.length < minLen) {
            addressStatus = 'INVALID';
            setFieldVisual(el, document.getElementById(fbId), 'invalid', label + ' must be at least ' + minLen + ' characters.');
            return false;
        }
        setFieldVisual(el, document.getElementById(fbId), 'valid', '');
        return true;
    };

    checkMin(recNameEl, 'feedbackRecipientName', 2, 'Recipient name');
    const delPhoneVal = (delPhoneEl?.value || '').trim();
    if (!delPhoneVal) {
        if (addressStatus !== 'INVALID') addressStatus = 'INCOMPLETE';
        if (!showTouchedOnly) setFieldVisual(delPhoneEl, document.getElementById('feedbackDeliveryPhone'), 'invalid', 'Delivery phone is required.');
    } else if (!normalizeIndianPhone10(delPhoneVal)) {
        addressStatus = 'INVALID';
        setFieldVisual(delPhoneEl, document.getElementById('feedbackDeliveryPhone'), 'invalid', 'Invalid Indian mobile number.');
    } else {
        setFieldVisual(delPhoneEl, document.getElementById('feedbackDeliveryPhone'), 'valid', '');
    }

    checkMin(houseEl, 'feedbackAddrHouse', 2, 'House / Flat / Building');
    checkMin(streetEl, 'feedbackAddrStreet', 2, 'Street / Road');
    checkMin(areaEl, 'feedbackAddrArea', 2, 'Area / Locality');
    checkMin(permEl, 'feedbackPermanentAddr', 5, 'Permanent address');

    if (!stateEl?.value) {
        if (addressStatus !== 'INVALID') addressStatus = 'INCOMPLETE';
        if (!showTouchedOnly) setFieldVisual(stateEl, document.getElementById('feedbackState'), 'invalid', 'Select a state.');
    } else {
        setFieldVisual(stateEl, document.getElementById('feedbackState'), 'valid', '');
    }

    if (!distEl?.value) {
        if (addressStatus !== 'INVALID') addressStatus = 'INCOMPLETE';
        if (!showTouchedOnly) setFieldVisual(distEl, document.getElementById('feedbackDistrict'), 'invalid', 'Select a district / city.');
    } else {
        setFieldVisual(distEl, document.getElementById('feedbackDistrict'), 'valid', '');
    }

    if (!talukaEl?.value) {
        if (addressStatus !== 'INVALID') addressStatus = 'INCOMPLETE';
        if (!showTouchedOnly) setFieldVisual(talukaEl, document.getElementById('feedbackTaluka'), 'invalid', 'Select a taluka.');
    } else {
        setFieldVisual(talukaEl, document.getElementById('feedbackTaluka'), 'valid', '');
    }

    const pinVal = (pinEl?.value || '').trim();
    if (!pinVal) {
        if (addressStatus !== 'INVALID') addressStatus = 'INCOMPLETE';
        if (!showTouchedOnly) setFieldVisual(pinEl, document.getElementById('feedbackPincode'), 'invalid', '6-digit PIN code is required.');
    } else if (!/^\d{6}$/.test(pinVal)) {
        addressStatus = 'INVALID';
        setFieldVisual(pinEl, document.getElementById('feedbackPincode'), 'invalid', 'PIN code must be exactly 6 numeric digits.');
    } else {
        setFieldVisual(pinEl, document.getElementById('feedbackPincode'), 'valid', '<i class="fas fa-check-circle"></i> Serviceable PIN verified.');
    }

    // 3. Delivery & 4. Order Review & 5. Place Order
    const deliveryStatus = 'COMPLETE';
    const reviewStatus = (ACTIVE_CHECKOUT_ITEMS && ACTIVE_CHECKOUT_ITEMS.length > 0) ? 'COMPLETE' : 'INVALID';
    const allReady = (contactStatus === 'COMPLETE' && addressStatus === 'COMPLETE' && deliveryStatus === 'COMPLETE' && reviewStatus === 'COMPLETE');
    const placeStatus = allReady ? 'READY' : 'PENDING';

    const applyStepUI = (stepKey, iconId, statusId, badgeId, status, defaultNum) => {
        const node = document.querySelector(`.step-node[data-step="${stepKey}"]`);
        const iconEl = document.getElementById(iconId);
        const stEl = document.getElementById(statusId);
        const bgEl = badgeId ? document.getElementById(badgeId) : null;

        if (node) {
            node.classList.remove('is-complete', 'is-invalid', 'is-active', 'is-ready');
            if (status === 'COMPLETE') node.classList.add('is-complete');
            else if (status === 'INVALID') node.classList.add('is-invalid');
            else if (status === 'READY') node.classList.add('is-ready');
            else if (status === 'INCOMPLETE') node.classList.add('is-active');
        }
        if (iconEl) {
            if (status === 'COMPLETE') iconEl.innerHTML = '<i class="fas fa-check"></i>';
            else if (status === 'INVALID') iconEl.innerHTML = '<i class="fas fa-exclamation"></i>';
            else iconEl.textContent = defaultNum;
        }
        if (stEl) stEl.textContent = status;
        if (bgEl) {
            bgEl.className = 'section-status-badge ' + (status === 'COMPLETE' || status === 'READY' ? 'status-complete' : (status === 'INVALID' ? 'status-invalid' : 'status-incomplete'));
            bgEl.textContent = status;
        }
    };

    applyStepUI('contact', 'stepIconContact', 'stepStatusContact', 'badgeContactStatus', contactStatus, '1');
    applyStepUI('address', 'stepIconAddress', 'stepStatusAddress', 'badgeAddressStatus', addressStatus, '2');
    applyStepUI('delivery', 'stepIconDelivery', 'stepStatusDelivery', 'badgeDeliveryStatus', deliveryStatus, '3');
    applyStepUI('review', 'stepIconReview', 'stepStatusReview', 'badgeReviewStatus', reviewStatus, '4');
    applyStepUI('place', 'stepIconPlace', 'stepStatusPlace', 'badgePaymentStatus', placeStatus, '5');

    const submitBtn = document.getElementById('btnSubmitOrder');
    const hintEl = document.getElementById('placeOrderHintText');
    if (submitBtn) submitBtn.disabled = !allReady;
    if (hintEl) {
        hintEl.textContent = allReady
            ? 'All required sections validated. Ready to place your order.'
            : 'Complete required Contact, Address & Cart items to enable order placement.';
        hintEl.style.color = allReady ? '#047857' : 'var(--tt-muted)';
    }

    return allReady;
}

document.addEventListener('DOMContentLoaded', function() {
    const activeUser = localStorage.getItem('tt_active_cart_user');
    if (activeUser && window.CartStore && typeof window.CartStore.migrateGuestCart === 'function') {
        window.CartStore.migrateGuestCart(activeUser);
    }

    if ((!ACTIVE_CHECKOUT_ITEMS || ACTIVE_CHECKOUT_ITEMS.length === 0) && window.CartStore) {
        let bag = window.CartStore.getItems();
        if ((!bag || bag.length === 0) && localStorage.getItem('tt_shopping_cart')) {
            try {
                const guestItems = JSON.parse(localStorage.getItem('tt_shopping_cart'));
                if (Array.isArray(guestItems) && guestItems.length > 0) {
                    bag = guestItems;
                }
            } catch(e) {}
        }
        const sel = Array.isArray(bag) ? bag.filter(i => i.is_checked !== false) : [];
        ACTIVE_CHECKOUT_ITEMS = sel.length > 0 ? sel : bag;
    }

    renderCheckoutItems();
    initLocationDropdowns();

    // Stepper smooth scroll & focus
    document.querySelectorAll('.step-node[data-target]').forEach(btn => {
        btn.addEventListener('click', () => {
            const target = document.getElementById(btn.getAttribute('data-target'));
            if (target) {
                document.querySelectorAll('.luxury-form-card').forEach(c => c.classList.remove('section-focused'));
                target.classList.add('section-focused');
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            }
        });
    });

    // Same as delivery address checkbox
    const sameCheckbox = document.getElementById('sameAsShippingCheckbox');
    const permanentInput = document.getElementById('permanentAddressInput');
    if (sameCheckbox && permanentInput) {
        sameCheckbox.addEventListener('change', function() {
            if (this.checked) {
                permanentInput.readOnly = true;
                composeShippingAddress();
            } else {
                permanentInput.readOnly = false;
            }
            evaluateCheckoutStatus(true);
        });
    }

    // Sync delivery phone if empty when user types contact phone
    const buyerPhoneEl = document.getElementById('buyerPhone');
    const delPhoneEl = document.getElementById('deliveryPhoneInput');
    if (buyerPhoneEl) {
        buyerPhoneEl.addEventListener('input', () => {
            if (delPhoneEl && !delPhoneEl.dataset.userEdited) {
                delPhoneEl.value = buyerPhoneEl.value;
            }
        });
    }
    if (delPhoneEl) {
        delPhoneEl.addEventListener('input', () => {
            delPhoneEl.dataset.userEdited = '1';
        });
    }

    // Live validation listeners
    const watchedIds = ['buyerFullName', 'buyerEmail', 'buyerPhone', 'buyerAltPhone', 'recipientFullName', 'deliveryPhoneInput', 'addrHouse', 'addrStreet', 'addrArea', 'addrLandmark', 'permanentAddressInput', 'checkoutStateSelect', 'checkoutDistrictSelect', 'checkoutTalukaSelect', 'checkoutPincodeInput'];
    watchedIds.forEach(id => {
        const el = document.getElementById(id);
        if (el) {
            el.addEventListener('input', () => evaluateCheckoutStatus(true));
            el.addEventListener('change', () => evaluateCheckoutStatus(true));
        }
    });

    evaluateCheckoutStatus(true);
    attachFormHandler();
});

function resolveItemImage(item) {
    const rawImg = item.image_url || item.image || '';
    const fallback = (window.BASE_URL || '') + '/assets/images/threadtale_hero_editorial.jpg';
    if (!rawImg || rawImg === 'undefined' || rawImg.includes('kurti.jpg')) {
        return fallback;
    }
    if (rawImg.startsWith('http') || rawImg.startsWith('/') || rawImg.startsWith('data:')) {
        return rawImg;
    }
    return (window.BASE_URL || '') + '/' + rawImg;
}

function renderCheckoutItems() {
    const listEl = document.getElementById('checkoutItemsList');
    const reviewEl = document.getElementById('checkoutReviewList');
    const fallback = (window.BASE_URL || '') + '/assets/images/threadtale_hero_editorial.jpg';

    if (!ACTIVE_CHECKOUT_ITEMS || ACTIVE_CHECKOUT_ITEMS.length === 0) {
        const emptyHtml = '<div style="padding: 1.75rem 1rem; text-align: center; color: var(--tt-muted);"><i class="fas fa-shopping-bag" style="font-size: 1.8rem; color: var(--tt-gold-deep); margin-bottom: 0.5rem;"></i><br>Your shopping bag is empty. Please add items to continue.</div>';
        if (listEl) listEl.innerHTML = emptyHtml;
        if (reviewEl) reviewEl.innerHTML = emptyHtml;
        evaluateCheckoutStatus(true);
        return;
    }

    if (listEl) listEl.innerHTML = '';
    if (reviewEl) reviewEl.innerHTML = '';
    let subtotal = 0;

    ACTIVE_CHECKOUT_ITEMS.forEach((item, index) => {
        const qty = Math.max(1, parseInt(item.quantity, 10) || 1);
        const price = parseFloat(item.price) || 0;
        const rowTotal = qty * price;
        subtotal += rowTotal;
        const itemImg = resolveItemImage(item);
        const itemSize = String(item.size || 'M').toUpperCase();
        const itemColor = item.color ? String(item.color) : 'Standard';
        const itemSku = item.sku ? String(item.sku) : 'TT-COUTURE';

        if (listEl) {
            const row = document.createElement('div');
            row.className = 'checkout-preview-item';
            row.innerHTML = `
                <img src="${itemImg}" alt="${item.name}" class="preview-thumb" onerror="this.onerror=null;this.src='${fallback}';">
                <div class="preview-meta">
                    <div class="preview-name">${item.name}</div>
                    <div class="preview-sub">Size: ${itemSize} &bull; Qty: ${qty}</div>
                </div>
                <div class="preview-price">&#8377;${rowTotal.toLocaleString('en-IN', {minimumFractionDigits: 2})}</div>
            `;
            listEl.appendChild(row);
        }

        if (reviewEl) {
            const rev = document.createElement('div');
            rev.className = 'review-item-row';
            rev.innerHTML = `
                <img src="${itemImg}" alt="${item.name}" class="review-item-thumb" onerror="this.onerror=null;this.src='${fallback}';">
                <div class="review-item-details">
                    <div class="review-item-name">${item.name}</div>
                    <div class="review-item-attrs">
                        <span class="review-attr-chip">SKU: ${itemSku}</span>
                        <span class="review-attr-chip">Size: ${itemSize}</span>
                        <span class="review-attr-chip">Color: ${itemColor}</span>
                    </div>
                    <div style="display:flex; align-items:center; gap:10px; flex-wrap:wrap;">
                        <div class="qty-counter-pill" style="padding:2px 6px !important;">
                            <button type="button" onclick="updateCheckoutQty(${index}, -1)" style="width:24px !important; height:24px !important; font-size:0.8rem;">&minus;</button>
                            <span style="min-width:20px !important; font-size:0.82rem !important;">${qty}</span>
                            <button type="button" onclick="updateCheckoutQty(${index}, 1)" style="width:24px !important; height:24px !important; font-size:0.8rem;">&#43;</button>
                        </div>
                        <span style="font-size:0.78rem; color:var(--tt-muted);">&#8377;${price.toLocaleString('en-IN', {minimumFractionDigits: 2})} each</span>
                        <button type="button" onclick="removeCheckoutItem(${index})" style="background:none; border:none; color:#DC2626; font-size:0.76rem; cursor:pointer; text-decoration:underline; font-weight:700;">Remove</button>
                    </div>
                </div>
                <div style="font-weight:800; font-size:1rem; color:var(--tt-espresso); white-space:nowrap;">
                    &#8377;${rowTotal.toLocaleString('en-IN', {minimumFractionDigits: 2})}
                </div>
            `;
            reviewEl.appendChild(rev);
        }
    });

    const shipping = subtotal >= 999 ? 0 : 99;
    const grandTotal = subtotal + shipping;

    const countEl = document.getElementById('checkoutItemCount');
    if (countEl) countEl.textContent = ACTIVE_CHECKOUT_ITEMS.length;

    const subEl = document.getElementById('checkoutSubtotalText');
    if (subEl) subEl.innerHTML = '&#8377;' + subtotal.toLocaleString('en-IN', {minimumFractionDigits: 2});

    const shipEl = document.getElementById('checkoutShippingText');
    if (shipEl) {
        shipEl.innerHTML = shipping === 0 ? 'FREE' : '&#8377;' + shipping.toFixed(2);
        shipEl.style.color = shipping === 0 ? '#059669' : '#25211D';
    }

    const delPill = document.getElementById('deliveryMethodPricePill');
    if (delPill) delPill.innerHTML = shipping === 0 ? 'FREE' : '&#8377;' + shipping.toFixed(2);

    const totalEl = document.getElementById('checkoutGrandTotalText');
    if (totalEl) totalEl.innerHTML = '&#8377;' + grandTotal.toLocaleString('en-IN', {minimumFractionDigits: 2});

    evaluateCheckoutStatus(true);
}

function updateCheckoutQty(index, delta) {
    if (!ACTIVE_CHECKOUT_ITEMS || !ACTIVE_CHECKOUT_ITEMS[index]) return;
    let curr = parseInt(ACTIVE_CHECKOUT_ITEMS[index].quantity, 10) || 1;
    curr += delta;
    if (curr <= 0) {
        removeCheckoutItem(index);
        return;
    }
    ACTIVE_CHECKOUT_ITEMS[index].quantity = curr;
    if (window.CartStore) window.CartStore.saveItems(ACTIVE_CHECKOUT_ITEMS);
    renderCheckoutItems();
}

function removeCheckoutItem(index) {
    if (!ACTIVE_CHECKOUT_ITEMS || !ACTIVE_CHECKOUT_ITEMS[index]) return;
    ACTIVE_CHECKOUT_ITEMS.splice(index, 1);
    if (window.CartStore) window.CartStore.saveItems(ACTIVE_CHECKOUT_ITEMS);
    renderCheckoutItems();
}

function initLocationDropdowns() {
    const stateSelect = document.getElementById('checkoutStateSelect');
    const districtSelect = document.getElementById('checkoutDistrictSelect');
    const talukaSelect = document.getElementById('checkoutTalukaSelect');
    const pincodeInput = document.getElementById('checkoutPincodeInput');
    const autoBadge = document.getElementById('pincodeAutoFillBadge');

    if (!stateSelect) return;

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
        evaluateCheckoutStatus(true);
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
        evaluateCheckoutStatus(true);
    });

    talukaSelect.addEventListener('change', function() {
        const selState = stateSelect.value;
        const selDistrict = districtSelect.value;
        const selTaluka = this.value;

        if (selState && selDistrict && selTaluka && LOCATION_DATA[selState][selDistrict][selTaluka]) {
            pincodeInput.value = LOCATION_DATA[selState][selDistrict][selTaluka];
            if (autoBadge) autoBadge.style.display = 'inline-flex';
        }
        evaluateCheckoutStatus(true);
    });
}

function attachFormHandler() {
    const form = document.getElementById('bespokeCheckoutForm');
    if (!form) return;
    let isSubmitting = false;

    form.addEventListener('submit', async function(e) {
        e.preventDefault();
        if (isSubmitting) return;

        const errBox = document.getElementById('checkoutApiErrorBox');
        if (errBox) {
            errBox.style.display = 'none';
            errBox.textContent = '';
        }

        if (!evaluateCheckoutStatus(false)) {
            if (errBox) {
                errBox.textContent = 'Please fix the highlighted fields before placing your order.';
                errBox.style.display = 'block';
            }
            return;
        }

        const btn = document.getElementById('btnSubmitOrder');
        const csrfInput = form.querySelector('input[name="csrf_token"]');
        const csrfToken = csrfInput ? csrfInput.value : '';

        const payload = {
            csrf_token: csrfToken,
            user_id: AUTH_SESSION.userId,
            customer_name: document.getElementById('buyerFullName').value.trim(),
            customer_email: document.getElementById('buyerEmail').value.trim(),
            customer_phone: document.getElementById('buyerPhone').value.trim(),
            shipping_address: composeShippingAddress(),
            permanent_address: document.getElementById('permanentAddressInput').value.trim(),
            state: document.getElementById('checkoutStateSelect').value,
            district: document.getElementById('checkoutDistrictSelect').value,
            taluka: document.getElementById('checkoutTalukaSelect').value,
            postal_code: document.getElementById('checkoutPincodeInput').value.trim(),
            items: ACTIVE_CHECKOUT_ITEMS
        };

        isSubmitting = true;
        btn.disabled = true;
        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing Order &amp; Invoice...';

        try {
            let baseUrl = (window.BASE_URL ? window.BASE_URL.replace(/\/+$/, '') : (window.location.pathname.startsWith('/s_website') ? '/s_website' : ''));
            let apiUrl = baseUrl ? (baseUrl + '/api/v1/orders/checkout.php') : '../api/v1/orders/checkout.php';
            const res = await fetch(apiUrl, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': csrfToken
                },
                body: JSON.stringify(payload)
            });

            const textResponse = await res.text();
            let data;
            try {
                data = JSON.parse(textResponse);
            } catch (jsonErr) {
                throw new Error('Unexpected server response: ' + textResponse.substring(0, 140));
            }

            if (data && data.success) {
                if (window.CartStore) {
                    window.CartStore.saveItems([]);
                    window.CartStore.updateBadges();
                }
                const placeStatusEl = document.getElementById('stepStatusPlace');
                if (placeStatusEl) placeStatusEl.textContent = 'ORDER PLACED';
                document.getElementById('successOrderNum').textContent = '#' + data.order_number;
                document.getElementById('successInvoiceLink').href = data.invoice_url;
                document.getElementById('orderSuccessCelebrationModal').style.display = 'flex';
            } else {
                if (errBox) {
                    errBox.textContent = (data && data.message) || 'Unable to place order. Please review your details.';
                    errBox.style.display = 'block';
                }
                isSubmitting = false;
                btn.disabled = false;
                btn.innerHTML = '<i class="fas fa-lock"></i> Place Cash On Delivery Order';
            }
        } catch (err) {
            if (errBox) {
                errBox.textContent = err.message || 'Network error connecting to Checkout API.';
                errBox.style.display = 'block';
            }
            isSubmitting = false;
            btn.disabled = false;
            btn.innerHTML = '<i class="fas fa-lock"></i> Place Cash On Delivery Order';
        }
    });
}
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
