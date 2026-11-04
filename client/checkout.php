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
$shipping = ($subtotal >= 999 || $subtotal === 0.0) ? 0.00 : 99.00;
$total = $subtotal + $shipping;
?>

<style>
.checkout-wrapper { padding-top: 2.5rem; padding-bottom: 6rem; }
.checkout-grid { display: grid; grid-template-columns: 1.55fr 1fr; gap: 3.5rem; align-items: start; }
.checkout-card { background: #FFFFFF; background: var(--bg-card, #FFFFFF); border: 1px solid var(--border-color, #E8DFD1); border-radius: 24px; padding: 2.5rem; box-shadow: 0 10px 30px rgba(0, 0, 0, 0.04); }
.checkout-section-title { font-family: var(--font-serif, "Playfair Display", serif); font-size: 1.6rem; font-weight: 700; color: var(--text-primary, #1A120B); margin: 0 0 1.5rem 0; padding-bottom: 0.85rem; border-bottom: 1px solid var(--border-color, #E8DFD1); display: flex; align-items: center; gap: 0.75rem; }
.checkout-form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.25rem; margin-bottom: 1.25rem; }
.checkout-form-full { margin-bottom: 1.25rem; }
.checkout-label { display: block; font-size: 0.85rem; font-weight: 700; color: #4A3B2C; margin-bottom: 0.45rem; letter-spacing: 0.02em; }
.checkout-input { width: 100%; height: 48px; padding: 0 1rem; border-radius: 12px; border: 1.5px solid #E8DFD1; background: #FFFFFF; color: #1A120B; font-size: 0.95rem; transition: all 0.25s ease; box-sizing: border-box; }
.checkout-input:focus { outline: none; border-color: #B68620; box-shadow: 0 0 0 4px rgba(182, 134, 32, 0.12); }
.checkout-item-row { display: flex; align-items: center; gap: 1.25rem; padding: 1rem 0; border-bottom: 1px dashed #E8DFD1; }
.checkout-item-img { width: 64px; height: 64px; border-radius: 12px; object-fit: cover; border: 1px solid #E8DFD1; background: #FAF5EE; }
.checkout-item-name { font-weight: 700; font-size: 0.95rem; color: #1A120B; margin-bottom: 0.25rem; }
.checkout-item-meta { font-size: 0.8rem; color: #796856; display: flex; gap: 0.75rem; }
.checkout-item-price { font-weight: 700; font-size: 1.05rem; color: #1A120B; white-space: nowrap; }
.btn-place-order { width: 100%; height: 54px; border-radius: 14px; background: linear-gradient(135deg, #B68620 0%, #C59B27 100%); color: #FFFFFF; font-size: 1.05rem; font-weight: 700; border: none; cursor: pointer; box-shadow: 0 8px 24px rgba(182, 134, 32, 0.3); transition: all 0.25s ease; display: flex; align-items: center; justify-content: center; gap: 0.65rem; }
.btn-place-order:hover { transform: translateY(-2px); box-shadow: 0 12px 28px rgba(182, 134, 32, 0.4); }
@media (max-width: 992px) {
    .checkout-wrapper { padding-top: 1.5rem; padding-bottom: 5rem; }
    .checkout-grid {
        display: flex !important;
        flex-direction: column !important;
        gap: 1.5rem !important;
    }
    .checkout-summary-col {
        order: -1 !important; /* Puts Selected Product Preview on TOP on mobile so buyer sees their items immediately */
        width: 100% !important;
    }
    .checkout-summary-col .checkout-card {
        position: static !important;
        padding: 1.5rem !important;
    }
    .checkout-forms-col {
        width: 100% !important;
    }
    .checkout-card {
        padding: 1.5rem !important;
        border-radius: 18px !important;
    }
    .checkout-form-grid {
        grid-template-columns: 1fr !important;
        gap: 1rem !important;
    }
}

@media (max-width: 480px) {
    .checkout-wrapper { padding-top: 1rem; padding-left: 0.65rem; padding-right: 0.65rem; }
    .checkout-card { padding: 1.15rem 0.95rem !important; border-radius: 16px !important; }
    .checkout-section-title { font-size: 1.25rem !important; margin-bottom: 1rem !important; }
    .checkout-item-row { gap: 0.75rem !important; }
    .checkout-item-img { width: 52px !important; height: 52px !important; border-radius: 10px !important; }
    .checkout-item-name { font-size: 0.88rem !important; }
    .checkout-item-price { font-size: 0.95rem !important; }
    .btn-place-order { height: 48px !important; font-size: 0.95rem !important; }
}
[data-theme="dark"] .checkout-wrapper h1,
[data-theme="dark"] .checkout-wrapper h2,
[data-theme="dark"] .checkout-wrapper h3,
[data-theme="dark"] .checkout-section-title,
[data-theme="dark"] .checkout-item-name { color: #FBF8F3 !important; }
[data-theme="dark"] .checkout-card { background: #18110B !important; border-color: rgba(197, 155, 39, 0.28) !important; }
[data-theme="dark"] .checkout-label { color: #FBF8F3 !important; }
[data-theme="dark"] .checkout-input { background: #201710 !important; color: #FBF8F3 !important; border-color: rgba(197, 155, 39, 0.35) !important; }
[data-theme="dark"] .checkout-item-price { color: #F59E0B !important; }
[data-theme="dark"] .checkout-item-meta { color: #A39281 !important; }
[data-theme="dark"] .checkout-item-row { border-bottom-color: rgba(197, 155, 39, 0.2) !important; }
[data-theme="dark"] .checkout-item-img { background: #251B12 !important; border-color: rgba(197, 155, 39, 0.25) !important; }
</style>

<main class="container checkout-wrapper">
    <div style="margin-bottom: 2rem;">
        <div style="font-size: 0.85rem; color: #8C7866; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 0.35rem;">
            Home &rsaquo; Shop &rsaquo; Checkout
        </div>
        <h1 class="font-heading" style="font-size: 2.2rem; color: var(--text-primary, #1A120B); margin: 0;">
            Haute Couture Order Checkout
        </h1>
    </div>

    <!-- Checkout Form -->
    <form id="bespokeCheckoutForm">
        <?= csrf_field() ?>
        <div class="checkout-grid">
            
            <!-- Left: Full Buyer Details, Addresses, Cascading Selectors & Payment -->
            <div class="checkout-forms-col">
                <!-- 1. Buyer Contact Details -->
                <div class="checkout-card" style="margin-bottom: 2rem;">
                    <h2 class="checkout-section-title">
                        <i class="fas fa-user-circle" style="color: #B68620;"></i>
                        Buyer Identification &amp; Contact
                    </h2>

                    <div class="checkout-form-grid">
                        <div>
                            <label class="checkout-label">Buyer Full Name *</label>
                            <input type="text" id="buyerFullName" name="customer_name" required placeholder="Enter buyer full name" value="<?= e($currentUser['username'] ?? '') ?>" class="checkout-input">
                        </div>
                        <div>
                            <label class="checkout-label">Email Address *</label>
                            <input type="email" id="buyerEmail" name="customer_email" required placeholder="name@domain.com" value="<?= e($currentUser['email'] ?? '') ?>" class="checkout-input">
                        </div>
                    </div>

                    <div class="checkout-form-grid" style="margin-bottom: 0;">
                        <div>
                            <label class="checkout-label">Contact Phone Number *</label>
                            <input type="tel" id="buyerPhone" name="customer_phone" required placeholder="e.g. +91 98765 43210" value="<?= e($currentUser['phone'] ?? '') ?>" class="checkout-input">
                        </div>
                        <div>
                            <label class="checkout-label">Alternative / WhatsApp Number</label>
                            <input type="tel" id="buyerAltPhone" name="alt_phone" placeholder="e.g. +91 98220 11223" class="checkout-input">
                        </div>
                    </div>
                </div>

                <!-- 2. Delivery & Permanent Address Card -->
                <div class="checkout-card" style="margin-bottom: 2rem;">
                    <h2 class="checkout-section-title">
                        <i class="fas fa-shipping-fast" style="color: #B68620;"></i>
                        Delivery &amp; Permanent Address
                    </h2>

                    <div class="checkout-form-full">
                        <label class="checkout-label">Current Shipping Address (House / Flat / Street / Landmark) *</label>
                        <input type="text" id="shippingAddressInput" name="shipping_address" required placeholder="Enter complete delivery street address with landmark" class="checkout-input">
                    </div>

                    <div style="margin-bottom: 1.25rem; display: flex; align-items: center; gap: 10px;">
                        <input type="checkbox" id="sameAsShippingCheckbox" style="width: 18px; height: 18px; accent-color: #B68620; cursor: pointer;">
                        <label for="sameAsShippingCheckbox" style="font-size: 0.92rem; font-weight: 600; color: #4A3B2C; cursor: pointer; user-select: none;">
                            Permanent address is same as current shipping address
                        </label>
                    </div>

                    <div class="checkout-form-full">
                        <label class="checkout-label">Permanent Address (For Tax Invoicing &amp; White-Glove Record) *</label>
                        <input type="text" id="permanentAddressInput" name="permanent_address" required placeholder="Enter permanent address" class="checkout-input">
                    </div>

                    <!-- Hierarchical State, District, Taluka & PIN Code Selector (NO DEFAULT SELECTION) -->
                    <div class="checkout-form-grid" style="margin-bottom: 1.25rem;">
                        <div>
                            <label class="checkout-label" for="checkoutStateSelect">State / Province *</label>
                            <select name="state" id="checkoutStateSelect" required class="checkout-input" style="cursor: pointer; background: #FFFFFF;">
                                <option value="" selected disabled>-- Select State --</option>
                            </select>
                        </div>
                        <div>
                            <label class="checkout-label" for="checkoutDistrictSelect">District / City *</label>
                            <select name="city" id="checkoutDistrictSelect" required class="checkout-input" style="cursor: pointer; background: #FFFFFF;" disabled>
                                <option value="" selected disabled>-- Select District --</option>
                            </select>
                        </div>
                    </div>

                    <div class="checkout-form-grid" style="margin-bottom: 1.25rem;">
                        <div>
                            <label class="checkout-label" for="checkoutTalukaSelect">Taluka / Sub-District *</label>
                            <select name="taluka" id="checkoutTalukaSelect" required class="checkout-input" style="cursor: pointer; background: #FFFFFF;" disabled>
                                <option value="" selected disabled>-- Select Taluka --</option>
                            </select>
                        </div>
                        <div>
                            <label class="checkout-label" for="checkoutPincodeInput">Postal / PIN Code *</label>
                            <div style="position: relative;">
                                <input type="text" name="zip" id="checkoutPincodeInput" required value="" maxlength="6" class="checkout-input" placeholder="e.g. 380001" style="font-weight: 700; letter-spacing: 1px; color: #1A120B;">
                                <span id="pincodeAutoFillBadge" style="position: absolute; right: 12px; top: 50%; transform: translateY(-50%); font-size: 0.75rem; background: rgba(5, 150, 105, 0.1); color: #059669; padding: 3px 8px; border-radius: 6px; font-weight: 700; display: none; align-items: center; gap: 4px;">
                                    <i class="fas fa-check-circle"></i> AUTO
                                </span>
                            </div>
                        </div>
                    </div>

                    <div class="checkout-form-grid" style="margin-bottom: 0;">
                        <div>
                            <label class="checkout-label">Country</label>
                            <input type="text" name="country" readonly value="India" class="checkout-input" style="background: #F4EFE6; cursor: not-allowed; color: #796856;">
                        </div>
                        <div style="display: flex; flex-direction: column; justify-content: flex-end;">
                            <div id="pincodeStatusBadge" style="padding: 10px 14px; border-radius: 12px; font-size: 0.82rem; font-weight: 600; display: flex; align-items: center; gap: 8px; background: rgba(182, 134, 32, 0.08); color: #B68620; border: 1px solid rgba(182, 134, 32, 0.2);">
                                <i class="fas fa-truck-fast"></i>
                                <span id="pincodeStatusText">Select State, District &amp; Taluka for Express Delivery</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 3. Payment Option: ONLY CASH ON DELIVERY (Pre-selected) -->
                <div class="checkout-card">
                    <h2 class="checkout-section-title">
                        <i class="fas fa-shield-alt" style="color: #B68620;"></i>
                        Payment Option
                    </h2>
                    <div>
                        <label style="display: flex; align-items: center; gap: 14px; padding: 1.25rem; border: 2px solid #C59B27; border-radius: 14px; background: #FFFDF9; cursor: default;">
                            <input type="radio" name="payment_method" value="cod" checked style="accent-color: #B68620; width: 20px; height: 20px;">
                            <div style="flex: 1;">
                                <div style="font-weight: 800; font-size: 1.05rem; color: #1A120B;">Cash On Delivery (White-Glove Handover)</div>
                                <div style="font-size: 0.82rem; color: #796856; margin-top: 3px;">
                                    Inspect luxury embroidery &amp; try bespoke fit before payment. Delivered within 1 to 2 business days.
                                </div>
                            </div>
                            <i class="fas fa-hand-holding-usd" style="font-size: 1.8rem; color: #B68620;"></i>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Right: Order Summary (Strictly Selected Items Only) -->
            <div class="checkout-summary-col">
                <div class="checkout-card" style="position: sticky; top: 100px;">
                    <h2 class="checkout-section-title">
                        <i class="fas fa-shopping-bag" style="color: #B68620;"></i>
                        Selected Items (<span id="checkoutItemCount"><?= count($checkoutItems) ?></span>)
                    </h2>

                    <div id="checkoutItemsList" style="margin-bottom: 1.5rem; max-height: 380px; overflow-y: auto;">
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
                            <div class="checkout-item-row">
                                <img src="<?= asset($imgSrc) ?>" alt="<?= e($item['name']) ?>" class="checkout-item-img">
                                <div style="flex: 1;">
                                    <div class="checkout-item-name"><?= e($item['name']) ?></div>
                                    <div class="checkout-item-meta" style="margin-top: 4px; display: flex; align-items: center; gap: 8px;">
                                        <span style="display: inline-flex; align-items: center; gap: 4px; background: rgba(182, 134, 32, 0.12); color: #B68620; padding: 2px 8px; border-radius: 6px; font-weight: 800; font-size: 0.85rem; letter-spacing: 0.5px;">
                                            <?= $itemSize ?> &times; <?= $itemQty ?>
                                        </span>
                                        <span style="color: #8C7866; font-size: 0.8rem;">&#8377;<?= number_format($itemPrice, 2) ?> each</span>
                                    </div>
                                </div>
                                <div class="checkout-item-price">
                                    <?= format_price($itemTotal) ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Price Breakdown -->
                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.75rem; color: #6B5B4E; font-size: 0.95rem;">
                        <span>Bag Subtotal</span>
                        <span id="checkoutSubtotalText" style="font-weight: 700; color: #1A120B;"><?= format_price($subtotal) ?></span>
                    </div>

                    <div style="display: flex; justify-content: space-between; margin-bottom: 0.75rem; color: #6B5B4E; font-size: 0.95rem;">
                        <span>White-Glove Shipping</span>
                        <span id="checkoutShippingText" style="font-weight: 700; color: #059669;">
                            <?= $shipping === 0.00 ? 'FREE (Special Offer)' : format_price($shipping) ?>
                        </span>
                    </div>

                    <div style="display: flex; justify-content: space-between; padding-top: 1.25rem; border-top: 1.5px solid #E8DFD1; margin-top: 1rem; margin-bottom: 1.5rem;">
                        <span style="font-size: 1.2rem; font-weight: 700; color: #1A120B;">Grand Total</span>
                        <span id="checkoutGrandTotalText" style="font-size: 1.6rem; font-weight: 800; color: #B68620;"><?= format_price($total) ?></span>
                    </div>

                    <button type="submit" id="btnSubmitOrder" class="btn-place-order">
                        <i class="fas fa-lock"></i> Complete Cash On Delivery Order
                    </button>

                    <div style="text-align: center; margin-top: 1.25rem; font-size: 0.8rem; color: #8C7866;">
                        <i class="fas fa-truck" style="color: #B68620;"></i> Guaranteed Delivery Within 7 Days
                    </div>
                </div>
            </div>
        </div>
    </form>

    <!-- Celebration Modal -->
    <div id="orderSuccessCelebrationModal" style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.7); backdrop-filter: blur(10px); z-index: 100000; align-items: center; justify-content: center; padding: 20px;">
        <div style="background: #FFFDF9; border: 2px solid #C59B27; border-radius: 24px; padding: 3rem 2.5rem; max-width: 540px; width: 100%; text-align: center; box-shadow: 0 25px 60px rgba(0,0,0,0.3); animation: scaleUp 0.35s ease;">
            <div style="width: 80px; height: 80px; border-radius: 50%; background: rgba(16, 185, 129, 0.15); color: #10B981; display: flex; align-items: center; justify-content: center; font-size: 2.5rem; margin: 0 auto 1.5rem;">
                <i class="fas fa-check-circle"></i>
            </div>
            <h2 style="font-family: 'Playfair Display', serif; font-size: 1.9rem; color: #1A120B; margin-bottom: 0.5rem;">Order Successfully Placed!</h2>
            <div style="font-size: 1.15rem; font-weight: 800; color: #B68620; margin-bottom: 1.25rem;" id="successOrderNum">ORD-20261103</div>
            
            <p style="color: #4A3B2C; font-size: 1rem; line-height: 1.6; margin-bottom: 1.5rem;">
                <strong>Your order will be delivered within 1 or 2 days arrival!</strong><br>
                Official Tax Invoice has been generated and dispatched to your email and admin panel.
            </p>

            <div style="display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;">
                <a id="successInvoiceLink" href="#" target="_blank" style="padding: 12px 24px; border-radius: 12px; background: #1A120B; color: #FFFFFF; text-decoration: none; font-weight: 700; display: inline-flex; align-items: center; gap: 8px;">
                    <i class="fas fa-file-pdf" style="color: #C59B27;"></i> Download Invoice PDF
                </a>
                <a href="<?= base_url('client/orders.php') ?>" style="padding: 12px 24px; border-radius: 12px; background: #FAF5EE; color: #1A120B; border: 1.5px solid #C59B27; text-decoration: none; font-weight: 700; display: inline-flex; align-items: center; gap: 8px;">
                    <i class="fas fa-box-open" style="color: #B68620;"></i> View My Orders
                </a>
                <a href="<?= base_url('client/index.php') ?>" style="padding: 12px 24px; border-radius: 12px; background: linear-gradient(135deg, #B68620, #C59B27); color: #FFFFFF; text-decoration: none; font-weight: 700;">
                    Continue Shopping
                </a>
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
    // If not passed via PHP, pull directly from localStorage
    if ((!ACTIVE_CHECKOUT_ITEMS || ACTIVE_CHECKOUT_ITEMS.length === 0) && window.CartStore) {
        ACTIVE_CHECKOUT_ITEMS = window.CartStore.getItems();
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
                permanentInput.style.backgroundColor = '#FFFFFF';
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

    ACTIVE_CHECKOUT_ITEMS.forEach(item => {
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
        row.className = 'checkout-item-row';
        row.innerHTML = `
            <img src="${itemImg}" alt="${item.name}" class="checkout-item-img">
            <div style="flex: 1;">
                <div class="checkout-item-name">${item.name}</div>
                <div class="checkout-item-meta" style="margin-top: 4px; display: flex; align-items: center; gap: 8px;">
                    <span style="display: inline-flex; align-items: center; gap: 4px; background: rgba(182, 134, 32, 0.12); color: #B68620; padding: 2px 8px; border-radius: 6px; font-weight: 800; font-size: 0.85rem; letter-spacing: 0.5px;">
                        ${itemSize} &times; ${qty}
                    </span>
                    <span style="color: #8C7866; font-size: 0.8rem;">&#8377;${price.toLocaleString('en-IN', {minimumFractionDigits: 2})} each</span>
                </div>
            </div>
            <div class="checkout-item-price">&#8377;${rowTotal.toLocaleString('en-IN', {minimumFractionDigits: 2})}</div>
        `;
        listEl.appendChild(row);
    });

    const shipping = subtotal >= 999 ? 0 : 99;
    const grandTotal = subtotal + shipping;

    const countEl = document.getElementById('checkoutItemCount');
    if (countEl) countEl.textContent = ACTIVE_CHECKOUT_ITEMS.length;

    const subEl = document.getElementById('checkoutSubtotalText');
    if (subEl) subEl.innerHTML = '&#8377;' + subtotal.toLocaleString('en-IN', {minimumFractionDigits: 2});

    const totalEl = document.getElementById('checkoutGrandTotalText');
    if (totalEl) totalEl.innerHTML = '&#8377;' + grandTotal.toLocaleString('en-IN', {minimumFractionDigits: 2});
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

        const payload = {
            user_id: <?= (int)($currentUser['id'] ?? 0) ?>,
            customer_name: document.getElementById('buyerFullName').value.trim(),
            customer_email: document.getElementById('buyerEmail').value.trim(),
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
            let apiUrl = (window.BASE_URL ? window.BASE_URL.replace(/\/+$/, '') : window.location.origin) + '/api/v1/orders/checkout.php';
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
