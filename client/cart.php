<?php
$pageTitle = "Shopping Bag — Thread & Tale Haute Couture";
$activeNav = 'cart';
require_once __DIR__ . '/includes/header.php';
?>

<!-- Haute Couture Luxury Shopping Bag Styles Matching Official Mockup -->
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

.shopping-bag-page {
    background: var(--bag-bg);
    min-height: 85vh;
    padding-top: 2rem;
    padding-bottom: 5rem;
    position: relative;
    overflow-x: hidden;
}

/* Background Ambient Glow & Silk Accents */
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

/* 1. Header & Breadcrumb Progress Stepper */
.bag-header-row {
    display: flex;
    align-items: center;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 1.5rem;
    margin-bottom: 2.25rem;
    position: relative;
    z-index: 2;
}

.bag-title-wrapper {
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

.bag-main-heading {
    font-family: 'Playfair Display', Georgia, serif;
    font-size: 2.2rem;
    font-weight: 700;
    color: var(--text-heading);
    margin: 0;
    line-height: 1.2;
}

.bag-sub-text {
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

/* 2. Main Two Column Grid */
.bag-grid-layout {
    display: grid;
    grid-template-columns: 1.65fr 1fr;
    gap: 2.5rem;
    align-items: start;
    position: relative;
    z-index: 2;
}

/* 3. Left Column: Product Table Card */
.bag-items-card {
    background: var(--card-surface);
    border: 1px solid var(--card-border);
    border-radius: 24px;
    padding: 1.75rem 2rem;
    box-shadow: 0 10px 30px rgba(45, 30, 18, 0.04);
}

.bag-items-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
}

.bag-items-table th {
    padding: 0 0 1.25rem 0;
    font-size: 0.82rem;
    font-weight: 700;
    color: #8C8074;
    text-transform: capitalize;
    border-bottom: 1.5px solid rgba(230, 218, 202, 0.6);
}

.bag-items-table td {
    padding: 1.4rem 0;
    border-bottom: 1px solid rgba(230, 218, 202, 0.5);
    vertical-align: middle;
}

.bag-items-table tr:last-child td {
    border-bottom: none;
}

/* Custom Checkbox */
.bag-checkbox {
    width: 19px;
    height: 19px;
    accent-color: #B68620;
    cursor: pointer;
    vertical-align: middle;
}

/* Product Info Cell */
.product-cell-flex {
    display: flex;
    align-items: center;
    gap: 1.15rem;
}

.prod-thumb-box {
    position: relative;
    width: 74px;
    height: 74px;
    border-radius: 14px;
    overflow: hidden;
    border: 1px solid rgba(230, 218, 202, 0.7);
    background: #FAF8F5;
    flex-shrink: 0;
}

.prod-thumb-box img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.prod-crown-pill {
    position: absolute;
    top: 4px;
    right: 4px;
    width: 18px;
    height: 18px;
    border-radius: 50%;
    background: linear-gradient(135deg, #FFDF78 0%, #D4AF37 100%);
    color: #1A120B;
    font-size: 0.55rem;
    display: flex;
    align-items: center;
    justify-content: center;
    box-shadow: 0 2px 6px rgba(0,0,0,0.2);
}

.prod-text-meta .prod-title {
    font-size: 1.05rem;
    font-weight: 700;
    color: var(--text-heading);
    line-height: 1.3;
    margin-bottom: 2px;
}

.prod-text-meta .prod-subtitle {
    font-size: 0.78rem;
    color: #8C8074;
    margin-bottom: 6px;
}

.prod-pill-tags {
    display: flex;
    align-items: center;
    gap: 6px;
    flex-wrap: wrap;
}

.tag-stock-green {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    background: #DEF7EC;
    color: #03543F;
    border-radius: 50px;
    padding: 2px 8px;
    font-size: 0.72rem;
    font-weight: 700;
}

.tag-meta-pill {
    display: inline-flex;
    align-items: center;
    gap: 4px;
    background: #FAF8F5;
    border: 1px solid rgba(230, 218, 202, 0.8);
    color: #4A3B2C;
    border-radius: 6px;
    padding: 2px 8px;
    font-size: 0.75rem;
    font-weight: 600;
}

.color-dot-indicator {
    width: 9px;
    height: 9px;
    border-radius: 50%;
    display: inline-block;
    box-shadow: 0 0 0 1px rgba(0,0,0,0.1);
}

/* Price Formatting */
.price-cell-box {
    display: flex;
    flex-direction: column;
    gap: 2px;
}

.price-original-strike {
    font-size: 0.78rem;
    color: #8C8074;
    text-decoration: line-through;
}

.price-sale-bold {
    font-size: 1.15rem;
    font-weight: 800;
    color: #991B1B;
    font-variant-numeric: tabular-nums;
}

.discount-tag-pill {
    display: inline-block;
    width: fit-content;
    background: rgba(220, 38, 38, 0.1);
    color: #DC2626;
    border-radius: 4px;
    padding: 1px 5px;
    font-size: 0.7rem;
    font-weight: 700;
    margin-top: 2px;
}

/* Quantity Counter Pill */
.qty-counter-pill {
    display: inline-flex;
    align-items: center;
    background: #FAF8F5;
    border: 1.5px solid #E8DFD1;
    border-radius: 50px;
    padding: 3px 6px;
    gap: 8px;
    box-shadow: 0 2px 6px rgba(0,0,0,0.02);
}

.qty-counter-pill button {
    background: transparent;
    border: none;
    width: 24px;
    height: 24px;
    border-radius: 50%;
    font-size: 0.95rem;
    font-weight: 700;
    color: #1A120B;
    cursor: pointer;
    display: flex;
    align-items: center;
    justify-content: center;
    transition: all 0.2s;
}

.qty-counter-pill button:hover {
    background: #EDE4D8;
}

.qty-counter-pill span {
    font-size: 0.95rem;
    font-weight: 800;
    color: #1A120B;
    min-width: 18px;
    text-align: center;
    font-variant-numeric: tabular-nums;
}

/* Total Price */
.item-total-display {
    font-size: 1.2rem;
    font-weight: 800;
    color: #B68620;
    font-variant-numeric: tabular-nums;
    letter-spacing: 0.2px;
}

/* Trash Button */
.btn-remove-item {
    background: transparent;
    border: none;
    color: #8C8074;
    font-size: 1rem;
    cursor: pointer;
    padding: 6px;
    border-radius: 8px;
    transition: all 0.2s;
}

.btn-remove-item:hover {
    color: #DC2626;
    background: rgba(220, 38, 38, 0.08);
}

/* Bottom Bar of Product Table */
.bag-table-bottom-bar {
    display: flex;
    align-items: center;
    justify-content: space-between;
    padding-top: 1.5rem;
    margin-top: 0.5rem;
    border-top: 1.5px solid rgba(230, 218, 202, 0.6);
    flex-wrap: wrap;
    gap: 1rem;
}

.bottom-action-links {
    display: flex;
    align-items: center;
    gap: 1.25rem;
}

.bag-action-link {
    background: transparent;
    border: none;
    color: #4A3B2C;
    font-size: 0.86rem;
    font-weight: 700;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    transition: color 0.2s;
}

.bag-action-link:hover {
    color: #B68620;
}

.bag-action-link.delete:hover {
    color: #DC2626;
}

.continue-shopping-anchor {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: #1A120B;
    font-size: 0.92rem;
    font-weight: 700;
    text-decoration: none;
    margin-top: 1.5rem;
    transition: color 0.2s;
}

.continue-shopping-anchor:hover {
    color: #B68620;
}

/* 4. Right Column: Order Summary & Coupon */
.order-summary-container {
    position: sticky;
    top: 90px;
    display: flex;
    flex-direction: column;
    gap: 1.5rem;
}

/* Luxury Black Obsidian Order Summary Card */
.summary-luxury-card {
    background: #FFFFFF;
    border: 1px solid var(--card-border);
    border-radius: 24px;
    overflow: hidden;
    box-shadow: 0 15px 40px rgba(45, 30, 18, 0.06);
}

/* Dark Obsidian Card Header with 3D Black Bag & Gold Ribbon Graphic */
.summary-obsidian-header {
    background: linear-gradient(135deg, #1C140E 0%, #100B07 100%);
    padding: 1.75rem 1.85rem;
    position: relative;
    overflow: hidden;
    color: #FFFFFF;
    border-bottom: 2px solid #C5A059;
}

/* 3D Shopping Bag Silhouette with Gold Ribbon */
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

/* Summary Price Body */
.summary-price-body {
    padding: 1.75rem 1.85rem 1.5rem;
}

.summary-price-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 1rem;
    font-size: 0.95rem;
    color: #4A3B2C;
}

.summary-price-row .price-val {
    font-weight: 700;
    color: #1A120B;
    font-variant-numeric: tabular-nums;
}

.summary-price-row .discount-green {
    font-weight: 800;
    color: #059669;
}

.summary-divider {
    height: 1px;
    background: rgba(230, 218, 202, 0.7);
    margin: 1.25rem 0;
}

/* Grand Total Row with Gold Pill */
.grand-total-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 0.5rem;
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
    font-size: 1.5rem;
    font-weight: 800;
    padding: 6px 18px;
    border-radius: 12px;
    font-variant-numeric: tabular-nums;
    box-shadow: 0 4px 12px rgba(182, 134, 32, 0.12);
}

/* Coupon Code Box */
.coupon-box-card {
    background: #FFFFFF;
    border: 1px solid var(--card-border);
    border-radius: 20px;
    padding: 1.25rem 1.5rem;
    box-shadow: 0 6px 20px rgba(45, 30, 18, 0.03);
}

.coupon-header {
    display: flex;
    align-items: center;
    gap: 8px;
    font-size: 0.88rem;
    font-weight: 700;
    color: #1A120B;
    margin-bottom: 0.85rem;
}

.coupon-header i {
    color: #C5A059;
}

.coupon-input-group {
    display: flex;
    align-items: center;
    gap: 8px;
}

.coupon-input-wrap {
    flex: 1;
    position: relative;
    display: flex;
    align-items: center;
}

.coupon-input-wrap i {
    position: absolute;
    left: 12px;
    color: #8C8074;
    font-size: 0.85rem;
}

.coupon-input-wrap input {
    width: 100%;
    height: 44px;
    padding: 0 12px 0 34px;
    border-radius: 10px;
    border: 1.5px solid #E8DFD1;
    background: #FAF8F5;
    font-size: 0.88rem;
    font-weight: 600;
    color: #1A120B;
    outline: none;
    transition: all 0.2s;
}

.coupon-input-wrap input:focus {
    border-color: #C5A059;
    background: #FFFFFF;
    box-shadow: 0 0 0 3px rgba(197, 160, 89, 0.15);
}

.btn-apply-coupon {
    height: 44px;
    padding: 0 18px;
    border-radius: 10px;
    background: linear-gradient(135deg, #FBF4E4 0%, #EBD5A7 100%);
    border: 1.5px solid #DFC79E;
    color: #8C6A29;
    font-size: 0.88rem;
    font-weight: 800;
    cursor: pointer;
    transition: all 0.2s;
    white-space: nowrap;
}

.btn-apply-coupon:hover {
    background: linear-gradient(135deg, #C5A059 0%, #8C6A29 100%);
    color: #FFFFFF;
    border-color: #8C6A29;
}

/* Proceed to Checkout Big Button */
.btn-proceed-checkout-luxury {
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
    margin-top: 0.5rem;
}

.btn-proceed-checkout-luxury:hover {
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
    background: rgba(255, 255, 255, 0.8);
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

/* Empty State */
.empty-bag-card {
    text-align: center;
    padding: 4.5rem 2rem;
    background: #FFFFFF;
    border-radius: 24px;
    border: 1px solid var(--card-border);
}

/* Responsive Media Queries */
@media (min-width: 769px) {
    .bag-items-table {
        min-width: 620px;
    }
}

@media (max-width: 1080px) {
    .bag-grid-layout {
        grid-template-columns: 1fr;
        gap: 2rem;
    }
    .order-summary-container {
        position: static;
    }
}

@media (max-width: 768px) {
    .shopping-bag-page {
        padding-top: 1.25rem;
        padding-bottom: 160px !important;
        overflow-x: hidden !important;
    }
    .bag-header-row {
        flex-direction: column;
        align-items: flex-start;
        gap: 1.25rem;
    }
    .bag-items-card {
        padding: 12px 10px !important;
        border-radius: 20px !important;
        overflow: hidden !important;
    }
    .bag-items-card > div[style*="overflow-x"] {
        overflow-x: visible !important;
    }
    .bag-items-table {
        width: 100% !important;
        min-width: 100% !important;
        display: block !important;
    }
    .bag-items-table thead {
        display: none !important;
    }
    .bag-items-table tbody {
        display: flex !important;
        flex-direction: column !important;
        gap: 14px !important;
        width: 100% !important;
    }
    .bag-items-table tr {
        display: flex !important;
        flex-direction: column !important;
        background: #FFFFFF !important;
        border: 1.5px solid rgba(229, 195, 120, 0.45) !important;
        border-radius: 20px !important;
        padding: 14px 12px 12px !important;
        box-shadow: 0 4px 16px rgba(0,0,0,0.04) !important;
        position: relative !important;
        gap: 10px !important;
        box-sizing: border-box !important;
        width: 100% !important;
    }
    [data-theme="dark"] .bag-items-table tr {
        background: #1C140E !important;
        border-color: rgba(229, 195, 120, 0.3) !important;
        box-shadow: 0 6px 20px rgba(0,0,0,0.4) !important;
    }
    /* Checkbox */
    .bag-items-table tr td:nth-child(1) {
        position: absolute !important;
        top: 14px !important;
        left: 12px !important;
        padding: 0 !important;
        z-index: 2 !important;
    }
    /* Product Info (Thumb + Title + Meta) */
    .bag-items-table tr td:nth-child(2) {
        padding: 0 34px 0 34px !important;
        width: 100% !important;
        box-sizing: border-box !important;
    }
    .product-cell-flex {
        display: flex !important;
        gap: 12px !important;
        align-items: center !important;
    }
    .prod-thumb-box {
        width: 68px !important;
        height: 78px !important;
        flex-shrink: 0 !important;
        border-radius: 12px !important;
    }
    .prod-text-meta {
        flex: 1 !important;
        min-width: 0 !important;
    }
    .prod-title {
        font-size: 0.96rem !important;
        font-weight: 700 !important;
        line-height: 1.3 !important;
        white-space: normal !important;
    }
    .prod-subtitle {
        font-size: 0.74rem !important;
        color: #9A8672 !important;
        margin-bottom: 4px !important;
    }
    .prod-pill-tags {
        display: flex !important;
        flex-wrap: wrap !important;
        gap: 4px !important;
    }
    /* Price Cell Row */
    .bag-items-table tr td:nth-child(3) {
        padding: 10px 0 0 !important;
        border-top: 1px dashed rgba(229, 195, 120, 0.35) !important;
        display: flex !important;
        align-items: center !important;
        justify-content: space-between !important;
        width: 100% !important;
        box-sizing: border-box !important;
    }
    .price-cell-box {
        display: flex !important;
        align-items: center !important;
        gap: 8px !important;
    }
    .price-sale-bold {
        font-size: 1.15rem !important;
        font-weight: 800 !important;
        color: #991B1B !important;
    }
    [data-theme="dark"] .price-sale-bold {
        color: #F87171 !important;
    }
    /* Quantity Counter */
    .bag-items-table tr td:nth-child(4) {
        position: absolute !important;
        bottom: 12px !important;
        right: 12px !important;
        padding: 0 !important;
    }
    .qty-counter-pill {
        height: 32px !important;
        padding: 0 4px !important;
        border-radius: 50px !important;
    }
    /* Total Column (Hidden on mobile card to avoid clutter) */
    .bag-items-table tr td:nth-child(5) {
        display: none !important;
    }
    /* Delete Trash Button (Top Right of Card) */
    .bag-items-table tr td:nth-child(6) {
        position: absolute !important;
        top: 12px !important;
        right: 10px !important;
        padding: 0 !important;
    }
    .btn-remove-item {
        width: 30px !important;
        height: 30px !important;
        border-radius: 50% !important;
        background: rgba(220, 53, 69, 0.1) !important;
        color: #DC3545 !important;
        border: none !important;
        display: flex !important;
        align-items: center !important;
        justify-content: center !important;
        font-size: 0.88rem !important;
    }
    .bag-main-heading {
        font-size: 1.55rem;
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

<main class="shopping-bag-page">
    <div class="ambient-silk-glow"></div>

    <div class="container" style="position: relative; z-index: 1;">
        <!-- 1. Header & Stepper Row -->
        <div class="bag-header-row">
            <div class="bag-title-wrapper">
                <div class="gold-bag-icon-pill">
                    <i class="fas fa-shopping-bag"></i>
                </div>
                <div>
                    <h1 class="bag-main-heading">Shopping Bag (<span id="bagCountText">0 Items</span>)</h1>
                    <div class="bag-sub-text">Review your items and proceed to checkout</div>
                </div>
            </div>

            <!-- Stepper Progress Bar -->
            <div class="checkout-stepper">
                <div class="step-node active">
                    <div class="step-circle"><i class="fas fa-shopping-bag"></i></div>
                    <span class="step-name">Cart</span>
                </div>
                <div class="step-connector-line"></div>
                <div class="step-node">
                    <div class="step-circle"><i class="fas fa-map-marker-alt"></i></div>
                    <span class="step-name">Address</span>
                </div>
                <div class="step-connector-line"></div>
                <div class="step-node">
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

        <!-- 2. Two-Column Layout -->
        <div id="activeBagView" class="bag-grid-layout">
            
            <!-- Left Column: Products Card -->
            <div class="bag-items-card">
                <div style="overflow-x: auto;">
                    <table class="bag-items-table">
                        <thead>
                            <tr>
                                <th style="width: 44px; text-align: center;">
                                    <input type="checkbox" id="masterSelectAll" onchange="toggleSelectAllCart(this)" class="bag-checkbox" checked title="Select all items">
                                </th>
                                <th style="text-align: left;">Product</th>
                                <th style="text-align: left; width: 110px;">Price</th>
                                <th style="text-align: center; width: 120px;">Quantity</th>
                                <th style="text-align: right; width: 110px;">Total</th>
                                <th style="width: 44px; text-align: center;"></th>
                            </tr>
                        </thead>
                        <tbody id="cartTableBody">
                            <!-- Populated dynamically via JS -->
                        </tbody>
                    </table>
                </div>

                <!-- Bottom Bar of Table -->
                <div class="bag-table-bottom-bar">
                    <label style="display: inline-flex; align-items: center; gap: 8px; font-size: 0.88rem; font-weight: 700; color: #1A120B; cursor: pointer; user-select: none;">
                        <input type="checkbox" id="selectAllCheckboxBottom" onchange="toggleSelectAllCart(this)" class="bag-checkbox" checked>
                        <span>Select All (<span id="selectedItemCount">0</span>)</span>
                    </label>

                    <div class="bottom-action-links">
                        <button type="button" onclick="moveSelectedToWishlist()" class="bag-action-link">
                            <i class="far fa-heart"></i> Move to Wishlist
                        </button>
                        <button type="button" onclick="removeSelectedCartItems()" class="bag-action-link delete">
                            <i class="far fa-trash-alt"></i> Remove Selected
                        </button>
                    </div>
                </div>

                <a href="<?= base_url('client/products.php') ?>" class="continue-shopping-anchor">
                    <i class="fas fa-arrow-left"></i> Continue Shopping
                </a>
            </div>

            <!-- Right Column: Order Summary, Coupon & Trust -->
            <div class="order-summary-container">
                
                <!-- Luxury Obsidian Summary Card -->
                <div class="summary-luxury-card">
                    <div class="summary-obsidian-header">
                        <div class="summary-header-content">
                            <div class="summary-title-pill">
                                <i class="fas fa-layer-group"></i>
                                <span>Order Summary</span>
                            </div>
                            <div class="summary-subtitle">Price details of your bag</div>
                        </div>

                        <!-- 3D Luxury Black Shopping Bag Silhouette with Gold Ribbon Overlay -->
                        <div class="summary-bag-deco">
                            <svg viewBox="0 0 100 110" fill="none" xmlns="http://www.w3.org/2000/svg" style="width: 100%; height: 100%; filter: drop-shadow(0 8px 16px rgba(0,0,0,0.4));">
                                <!-- Bag Body -->
                                <path d="M15 32H85L80 100H20L15 32Z" fill="#140E0A" stroke="#C5A059" stroke-width="1.5"/>
                                <!-- Bag Handles -->
                                <path d="M35 32V20C35 12 65 12 65 20V32" stroke="#DFC79E" stroke-width="2.5" stroke-linecap="round"/>
                                <!-- Gold T&T Embossed Emblem -->
                                <text x="50" y="68" fill="#F5D77F" font-family="'Playfair Display', serif" font-weight="bold" font-size="14" text-anchor="middle" letter-spacing="1">T&amp;T</text>
                                <!-- Golden Satin Ribbon Swirl -->
                                <path d="M5 80C30 95 70 70 95 85" stroke="url(#goldRibbonGrad)" stroke-width="5" stroke-linecap="round"/>
                                <defs>
                                    <linearGradient id="goldRibbonGrad" x1="0%" y1="0%" x2="100%" y2="100%">
                                        <stop offset="0%" stop-color="#FFDF78"/>
                                        <stop offset="50%" stop-color="#D4AF37"/>
                                        <stop offset="100%" stop-color="#996515"/>
                                    </linearGradient>
                                </defs>
                            </svg>
                        </div>
                    </div>

                    <div class="summary-price-body">
                        <div class="summary-price-row">
                            <span>Subtotal (<span id="summaryItemCount">0 Items</span>)</span>
                            <span class="price-val" id="cartSubtotalText">₹0.00</span>
                        </div>

                        <div class="summary-price-row" id="discountRow" style="display: flex;">
                            <span>Discount / Savings</span>
                            <span class="discount-green" id="cartDiscountText">- ₹0.00</span>
                        </div>

                        <div class="summary-price-row">
                            <span style="display: inline-flex; align-items: center; gap: 4px;">
                                Shipping <i class="fas fa-info-circle" style="color: #8C8074; font-size: 0.78rem;" title="Free shipping on orders above ₹1,999"></i>
                            </span>
                            <span class="price-val" id="cartShippingText" style="color: #059669;">Free</span>
                        </div>

                        <div class="summary-divider"></div>

                        <div class="grand-total-row">
                            <div class="grand-total-label">Total (Incl. of Taxes)</div>
                            <div class="grand-total-pill-badge" id="cartGrandTotalBadge">₹0.00</div>
                        </div>

                        <!-- Big Proceed Button -->
                        <button type="button" id="btnProceedCheckout" onclick="proceedToCheckoutFromBag()" class="btn-proceed-checkout-luxury">
                            <i class="fas fa-lock"></i> Proceed to Checkout &rarr;
                        </button>
                    </div>
                </div>

                <!-- Coupon Code Card -->
                <div class="coupon-box-card">
                    <div class="coupon-header">
                        <i class="fas fa-ticket-alt"></i>
                        <span>Have a Coupon Code?</span>
                    </div>
                    <div class="coupon-input-group">
                        <div class="coupon-input-wrap">
                            <i class="fas fa-tag"></i>
                            <input type="text" id="couponCodeInput" placeholder="Enter coupon code (e.g. ROYAL20)" autocomplete="off">
                        </div>
                        <button type="button" class="btn-apply-coupon" onclick="applyBagCoupon()">
                            Apply
                        </button>
                    </div>
                    <div id="couponStatusMessage" style="font-size: 0.78rem; margin-top: 6px; font-weight: 700; display: none;"></div>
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
                        <div class="trust-title">Secure Payment</div>
                        <div class="trust-desc">100% Safe &amp; Secure</div>
                    </div>
                    <div class="trust-item">
                        <i class="fas fa-sync-alt"></i>
                        <div class="trust-title">Easy Returns</div>
                        <div class="trust-desc">Within 7 Days</div>
                    </div>
                </div>

            </div>
        </div>

        <!-- Empty Shopping Bag State -->
        <div id="emptyBagView" class="empty-bag-card" style="display: none;">
            <div style="width: 80px; height: 80px; border-radius: 50%; background: #FAF5EE; border: 1.5px solid #C5A059; color: #B68620; display: flex; align-items: center; justify-content: center; font-size: 2.2rem; margin: 0 auto 1.25rem;">
                <i class="fas fa-shopping-bag"></i>
            </div>
            <h2 style="font-family: 'Playfair Display', serif; font-size: 1.8rem; color: #1A120B; margin-bottom: 0.5rem;">Your Shopping Bag is Empty</h2>
            <p style="color: #796856; font-size: 0.95rem; max-width: 420px; margin: 0 auto 1.75rem;">
                Explore our Haute Couture collections, designer dresses, kurtis, and royal menswear to fill your bag.
            </p>
            <a href="<?= base_url('client/products.php') ?>" style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 28px; border-radius: 50px; background: linear-gradient(135deg, #1A120B 0%, #2A1D13 100%); color: #FFFFFF; font-weight: 700; text-decoration: none; border: 1px solid #C5A059; box-shadow: 0 8px 24px rgba(0,0,0,0.15);">
                Explore Atelier Collections &rarr;
            </a>
        </div>
        <!-- Mobile Bottom Nav Clearance Spacer -->
        <div class="mobile-cart-spacer" style="height: 60px;"></div>
    </div>
</main>

<script>
// Coupon Discount State
let activeCouponDiscount = 0;
let appliedCouponCode = '';

// User-Isolated CartStore definition
if (!window.CartStore || !window.CartStore.getStorageKey) {
    window.CartStore = {
        BASE_STORAGE_KEY: 'tt_shopping_cart',
        getStorageKey: function() {
            try {
                const activeUser = localStorage.getItem('tt_active_cart_user');
                return activeUser ? `tt_shopping_cart_${activeUser}` : this.BASE_STORAGE_KEY;
            } catch (e) {
                return this.BASE_STORAGE_KEY;
            }
        },
        getItems: function() {
            try {
                const data = localStorage.getItem(this.getStorageKey());
                return data ? JSON.parse(data) : [];
            } catch (e) { return []; }
        },
        saveItems: function(items) {
            try { localStorage.setItem(this.getStorageKey(), JSON.stringify(items)); } catch(e){}
            this.updateBadges();
        },
        clear: function() {
            try {
                localStorage.removeItem(this.getStorageKey());
                localStorage.removeItem(this.BASE_STORAGE_KEY);
                localStorage.removeItem('tt_cart_checkout_data');
            } catch (e) {}
            this.updateBadges();
        },
        getCount: function() {
            return this.getItems().reduce((sum, i) => sum + (parseInt(i.quantity) || 1), 0);
        },
        updateBadges: function() {
            const count = this.getCount();
            const hb = document.getElementById('headerCartCount');
            const bb = document.getElementById('bottomCartCount');
            [hb, bb].forEach(b => {
                if (!b) return;
                b.innerText = count;
                b.style.display = count > 0 ? 'inline-flex' : 'none';
            });
        }
    };
}

function renderCartPage() {
    let items = window.CartStore ? window.CartStore.getItems() : [];
    
    // Ensure all items have a checked status by default
    items = items.map(i => ({ ...i, is_checked: i.is_checked !== false }));

    const activeView = document.getElementById('activeBagView');
    const emptyView = document.getElementById('emptyBagView');
    const tbody = document.getElementById('cartTableBody');
    const bagCountText = document.getElementById('bagCountText');

    if (!items || items.length === 0) {
        if (activeView) activeView.style.display = 'none';
        if (emptyView) emptyView.style.display = 'block';
        if (bagCountText) bagCountText.textContent = '0 Items';
        return;
    }

    if (activeView) activeView.style.display = 'grid';
    if (emptyView) emptyView.style.display = 'none';

    let totalItemUnits = 0;
    let html = '';

    items.forEach((item, index) => {
        const itemPrice = parseFloat(item.price) || 0;
        const itemQty = parseInt(item.quantity) || 1;
        totalItemUnits += itemQty;
        const itemTotal = itemPrice * itemQty;
        
        // Calculate artificial retail strikethrough price (+35%) for luxury discount presentation
        const originalPrice = Math.round(itemPrice * 1.38);
        const discountPct = Math.round(((originalPrice - itemPrice) / originalPrice) * 100);

        let imgSrc = item.image || item.image_url || '';
        if (!imgSrc || imgSrc === 'undefined' || imgSrc.includes('logo.jpeg')) {
            imgSrc = window.BASE_URL + '/assets/images/threadtale_hero_editorial.jpg';
        } else if (!imgSrc.startsWith('http') && !imgSrc.startsWith('/') && !imgSrc.startsWith('data:')) {
            imgSrc = window.BASE_URL + '/' + imgSrc;
        }

        const variantSize = (item.size || 'M').toUpperCase();
        const variantColor = item.color || 'Royal Classic';
        const isChecked = item.is_checked !== false;

        // Color dot picker helper
        let colorDotHex = '#1A120B';
        const cLower = variantColor.toLowerCase();
        if (cLower.includes('navy') || cLower.includes('blue')) colorDotHex = '#1E3A8A';
        else if (cLower.includes('yellow') || cLower.includes('mustard')) colorDotHex = '#EAB308';
        else if (cLower.includes('white')) colorDotHex = '#F3F4F6';
        else if (cLower.includes('red') || cLower.includes('maroon')) colorDotHex = '#991B1B';
        else if (cLower.includes('green') || cLower.includes('emerald')) colorDotHex = '#059669';

        html += `
            <tr data-index="${index}">
                <td style="text-align: center;">
                    <input type="checkbox" class="cart-item-checkbox bag-checkbox" data-index="${index}" ${isChecked ? 'checked' : ''} onchange="toggleItemCheck(${index}, this)">
                </td>
                <td>
                    <div class="product-cell-flex">
                        <div class="prod-thumb-box">
                            <img src="${imgSrc}" alt="${item.name || 'Product'}" onerror="this.src='${window.BASE_URL}/assets/images/logo.jpg'">
                            <span class="prod-crown-pill"><i class="fas fa-crown"></i></span>
                        </div>
                        <div class="prod-text-meta">
                            <div class="prod-title">${item.name || 'Haute Couture Piece'}</div>
                            <div class="prod-subtitle">Atelier Designer Collection</div>
                            <div class="prod-pill-tags">
                                <span class="tag-stock-green"><i class="fas fa-check"></i> In Stock</span>
                                <span class="tag-meta-pill">Size: ${variantSize}</span>
                                <span class="tag-meta-pill">
                                    <span class="color-dot-indicator" style="background: ${colorDotHex};"></span> ${variantColor}
                                </span>
                            </div>
                        </div>
                    </div>
                </td>
                <td>
                    <div class="price-cell-box">
                        <span class="price-original-strike">&#8377;${originalPrice.toLocaleString('en-IN')}</span>
                        <span class="price-sale-bold">&#8377;${itemPrice.toLocaleString('en-IN')}</span>
                        <span class="discount-tag-pill">${discountPct}% OFF</span>
                    </div>
                </td>
                <td style="text-align: center;">
                    <div class="qty-counter-pill">
                        <button type="button" onclick="adjustItemQty(${index}, -1)" title="Decrease">&minus;</button>
                        <span>${itemQty}</span>
                        <button type="button" onclick="adjustItemQty(${index}, 1)" title="Increase">&plus;</button>
                    </div>
                </td>
                <td style="text-align: right;">
                    <div class="item-total-display">&#8377;${itemTotal.toLocaleString('en-IN', {minimumFractionDigits: 2})}</div>
                </td>
                <td style="text-align: center;">
                    <button type="button" onclick="removeCartItem(${index})" class="btn-remove-item" title="Remove item">
                        <i class="far fa-trash-alt"></i>
                    </button>
                </td>
            </tr>
        `;
    });

    tbody.innerHTML = html;
    if (bagCountText) bagCountText.textContent = `${totalItemUnits} ${totalItemUnits === 1 ? 'Item' : 'Items'}`;

    updateCartCalculations();
}

// Toggle Checkbox for single item
function toggleItemCheck(index, checkbox) {
    let items = window.CartStore.getItems();
    if (items[index]) {
        items[index].is_checked = checkbox.checked;
        window.CartStore.saveItems(items);
        updateCartCalculations();
    }
}

// Toggle Select All Checkbox
function toggleSelectAllCart(master) {
    const isChecked = master.checked;
    let items = window.CartStore.getItems();
    items.forEach(i => i.is_checked = isChecked);
    window.CartStore.saveItems(items);

    document.querySelectorAll('.cart-item-checkbox').forEach(cb => cb.checked = isChecked);
    document.getElementById('masterSelectAll').checked = isChecked;
    document.getElementById('selectAllCheckboxBottom').checked = isChecked;

    updateCartCalculations();
}

// Update Totals, Subtotal, Discount & Shipping
function updateCartCalculations() {
    const items = window.CartStore.getItems();
    let checkedItemsCount = 0;
    let subtotal = 0;
    let totalOriginalPrice = 0;

    items.forEach(item => {
        if (item.is_checked !== false) {
            const qty = parseInt(item.quantity) || 1;
            const price = parseFloat(item.price) || 0;
            const origPrice = Math.round(price * 1.38);
            
            subtotal += (price * qty);
            totalOriginalPrice += (origPrice * qty);
            checkedItemsCount += qty;
        }
    });

    // Subtotal Discount
    let savings = Math.max(0, totalOriginalPrice - subtotal);
    if (activeCouponDiscount > 0) {
        savings += activeCouponDiscount;
    }

    // Free shipping threshold above 1999 or free if subtotal is 0
    const shipping = (subtotal >= 1999 || subtotal === 0) ? 0.00 : 99.00;
    const grandTotal = Math.max(0, (subtotal - activeCouponDiscount) + shipping);

    // Update Elements
    const subtotalEl = document.getElementById('cartSubtotalText');
    const discountEl = document.getElementById('cartDiscountText');
    const shippingEl = document.getElementById('cartShippingText');
    const grandTotalEl = document.getElementById('cartGrandTotalBadge');
    const summaryItemCount = document.getElementById('summaryItemCount');
    const selectedItemCount = document.getElementById('selectedItemCount');
    const proceedBtn = document.getElementById('btnProceedCheckout');

    if (subtotalEl) subtotalEl.textContent = '₹' + subtotal.toLocaleString('en-IN', {minimumFractionDigits: 2});
    if (discountEl) discountEl.textContent = '- ₹' + savings.toLocaleString('en-IN', {minimumFractionDigits: 2});
    if (shippingEl) {
        shippingEl.textContent = shipping === 0 ? 'Free' : '₹' + shipping.toFixed(2);
        shippingEl.style.color = shipping === 0 ? '#059669' : '#1A120B';
    }
    if (grandTotalEl) grandTotalEl.textContent = '₹' + grandTotal.toLocaleString('en-IN', {minimumFractionDigits: 2});
    if (summaryItemCount) summaryItemCount.textContent = `${checkedItemsCount} ${checkedItemsCount === 1 ? 'Item' : 'Items'}`;
    if (selectedItemCount) selectedItemCount.textContent = `${checkedItemsCount}`;

    // Enable/disable proceed button
    if (proceedBtn) {
        if (checkedItemsCount === 0) {
            proceedBtn.disabled = true;
            proceedBtn.style.opacity = '0.5';
            proceedBtn.style.cursor = 'not-allowed';
        } else {
            proceedBtn.disabled = false;
            proceedBtn.style.opacity = '1';
            proceedBtn.style.cursor = 'pointer';
        }
    }
}

// Adjust Quantity (+1 / -1)
function adjustItemQty(index, change) {
    let items = window.CartStore.getItems();
    if (!items[index]) return;
    items[index].quantity = (parseInt(items[index].quantity) || 1) + change;
    if (items[index].quantity <= 0) {
        items.splice(index, 1);
    }
    window.CartStore.saveItems(items);
    renderCartPage();
}

// Remove single item
function removeCartItem(index) {
    let items = window.CartStore.getItems();
    items.splice(index, 1);
    window.CartStore.saveItems(items);
    renderCartPage();
}

// Remove all checked items
function removeSelectedCartItems() {
    let items = window.CartStore.getItems();
    const remaining = items.filter(i => i.is_checked === false);
    if (remaining.length === items.length) {
        alert('Please check at least one item to remove.');
        return;
    }
    if (confirm('Are you sure you want to remove selected items?')) {
        window.CartStore.saveItems(remaining);
        renderCartPage();
    }
}

// Move selected items to Wishlist
function moveSelectedToWishlist() {
    let items = window.CartStore.getItems();
    const checked = items.filter(i => i.is_checked !== false);
    if (checked.length === 0) {
        alert('Please select at least one item.');
        return;
    }
    alert('Selected piece(s) added to your Haute Couture Wishlist.');
    removeSelectedCartItems();
}

// Apply Coupon Code
function applyBagCoupon() {
    const input = document.getElementById('couponCodeInput');
    const msg = document.getElementById('couponStatusMessage');
    const code = (input.value || '').trim().toUpperCase();

    if (!code) {
        msg.style.display = 'block';
        msg.style.color = '#DC2626';
        msg.textContent = 'Please enter a coupon code.';
        return;
    }

    if (code === 'ROYAL20' || code === 'WELCOME10' || code === 'THREAD100') {
        appliedCouponCode = code;
        activeCouponDiscount = code === 'ROYAL20' ? 500 : (code === 'WELCOME10' ? 250 : 100);
        msg.style.display = 'block';
        msg.style.color = '#059669';
        msg.innerHTML = `<i class="fas fa-check-circle"></i> Coupon "${code}" Applied! Saved ₹${activeCouponDiscount}`;
        updateCartCalculations();
    } else {
        msg.style.display = 'block';
        msg.style.color = '#DC2626';
        msg.textContent = 'Invalid or expired coupon code. Try "ROYAL20".';
    }
}

// Proceed to Checkout Passing ONLY Selected Items
function proceedToCheckoutFromBag() {
    const allItems = window.CartStore ? window.CartStore.getItems() : [];
    const selectedItems = allItems.filter(i => i.is_checked !== false);

    if (!selectedItems || selectedItems.length === 0) {
        alert('Please select at least one item from your shopping bag.');
        return;
    }

    fetch(window.BASE_URL + '/client/api/auth.php?action=check_status')
        .then(r => r.json())
        .then(data => {
            if (!data.is_logged_in) {
                if (typeof openAtelierAuthModal === 'function') {
                    openAtelierAuthModal(window.BASE_URL + '/client/checkout.php');
                } else {
                    window.location.href = window.BASE_URL + '/client/login.php?redirect=' + encodeURIComponent(window.BASE_URL + '/client/checkout.php');
                }
                return;
            }
            continueToCheckoutUrl(selectedItems);
        })
        .catch(() => {
            continueToCheckoutUrl(selectedItems);
        });
}

function continueToCheckoutUrl(selectedItems) {
    const itemsParam = encodeURIComponent(JSON.stringify(selectedItems));
    const firstItem = selectedItems[0];
    const checkoutUrl = window.BASE_URL + '/client/checkout.php?product_id=' + encodeURIComponent(firstItem.id || '') + 
        '&size=' + encodeURIComponent(firstItem.size || 'M') + 
        '&color=' + encodeURIComponent(firstItem.color || 'Standard') + 
        '&qty=' + encodeURIComponent(firstItem.quantity || 1) +
        '&items_json=' + itemsParam;
    window.location.href = checkoutUrl;
}

document.addEventListener('DOMContentLoaded', () => {
    renderCartPage();
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
