<?php
require_once __DIR__ . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/services/ProductService.php';

$page = max(1, (int)($_GET['page'] ?? 1));
$perPage = max(5, min(100, (int)($_GET['per_page'] ?? 10)));
$search = trim($_GET['search'] ?? '');
$categoryId = !empty($_GET['category']) ? (int)$_GET['category'] : null;
$status = $_GET['status'] ?? 'all';

$result = ProductService::getProducts([
    'search' => $search,
    'category_id' => $categoryId,
    'status' => $status
], $page, $perPage);

$products = $result['products'];
$total = $result['total'];
$totalPages = $result['total_pages'];
$categories = ProductService::getCategories(false);
$flashes = get_flashes();

// Live dynamic KPI counts from MongoDB Atlas
$stats = ProductService::getDashboardStats();
$kpiTotal = $stats['total_products'];
$kpiInStock = $stats['in_stock'];
$kpiLowStock = $stats['low_stock_products'];
$kpiOutOfStock = $stats['out_of_stock'];
$kpiCategories = $stats['total_categories'];

// Category soft badge styling colors mapping
$catBadgeColors = [
    'dresses' => 'cat-soft-pink',
    'sarees' => 'cat-soft-purple',
    'lehenga' => 'cat-soft-cyan',
    'kurtis' => 'cat-soft-amber',
    'bottom wear' => 'cat-soft-cyan',
    'western' => 'cat-soft-pink'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <title>Product Catalog — Thread & Tale Luxury Admin</title>
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">
    
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Alex+Brush&family=Playfair+Display:ital,wght@0,500;0,600;0,700;1,400;1,600&family=Plus+Jakarta+Sans:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">

    <style>
        /* Animated Welcome Banner matching luxury theme */
        @keyframes slideInGlow {
            0% {
                opacity: 0;
                transform: translateY(-16px) scale(0.98);
                box-shadow: 0 0 0 rgba(212, 163, 115, 0);
            }
            60% {
                transform: translateY(3px) scale(1.005);
            }
            100% {
                opacity: 1;
                transform: translateY(0) scale(1);
                box-shadow: 0 10px 25px rgba(0, 0, 0, 0.06), 0 0 20px rgba(212, 163, 115, 0.2);
            }
        }
        @keyframes pulseDot {
            0%, 100% { transform: scale(1); opacity: 1; }
            50% { transform: scale(1.4); opacity: 0.6; }
        }
        .tt-welcome-banner {
            animation: slideInGlow 0.8s cubic-bezier(0.16, 1, 0.3, 1) forwards;
            background: linear-gradient(135deg, #FFFDF9 0%, #FFFFFF 50%, #FAF3EA 100%);
            border: 1.5px solid #E6CAAB;
            border-radius: 16px;
            padding: 16px 22px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            position: relative;
            overflow: hidden;
            margin-bottom: 6px;
        }
        .tt-welcome-banner::before {
            content: "";
            position: absolute;
            left: 0;
            top: 0;
            bottom: 0;
            width: 6px;
            background: linear-gradient(180deg, #D4A373 0%, #B8860B 100%);
        }
        .welcome-content {
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .welcome-badge {
            background: #EFE3D5;
            color: #8C5828;
            font-size: 11px;
            font-weight: 700;
            letter-spacing: 1px;
            padding: 6px 12px;
            border-radius: 20px;
            display: flex;
            align-items: center;
            gap: 6px;
            text-transform: uppercase;
        }
        .live-dot {
            width: 8px;
            height: 8px;
            background: #10B981;
            border-radius: 50%;
            display: inline-block;
            animation: pulseDot 2s infinite ease-in-out;
        }
        .welcome-text h3 {
            margin: 0;
            font-size: 16.5px;
            font-family: "Playfair Display", serif;
            color: #1F2937;
            font-weight: 700;
        }
        .welcome-text p {
            margin: 3px 0 0 0;
            font-size: 13.5px;
            color: #4B5563;
        }
        .welcome-close-btn {
            background: none;
            border: none;
            font-size: 24px;
            color: #9CA3AF;
            cursor: pointer;
            line-height: 1;
            transition: color 0.2s;
            padding: 4px 8px;
        }
        .welcome-close-btn:hover {
            color: #1F2937;
        }

        .pcatalog-container {
            display: flex;
            flex-direction: column;
            gap: 22px;
        }

        /* 1. Hero Showcase Banner strictly matching mockup 1 */
        .catalog-hero-banner {
            position: relative;
            background: linear-gradient(135deg, #FBF8F3 0%, #F5ECE0 45%, #EEDECB 100%);
            border-radius: 24px;
            padding: 34px 40px;
            border: 1px solid rgba(214, 186, 149, 0.45);
            display: flex;
            align-items: center;
            justify-content: space-between;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(74, 48, 25, 0.05);
            gap: 20px;
        }
        .catalog-hero-bg-accent {
            position: absolute;
            left: 280px;
            right: 260px;
            top: 0;
            bottom: 0;
            background: url('<?= asset('assets/images/women_col.jpg') ?>') center center / cover no-repeat;
            opacity: 0.22;
            mask-image: linear-gradient(to right, transparent, black 25%, black 75%, transparent);
            -webkit-mask-image: linear-gradient(to right, transparent, black 25%, black 75%, transparent);
            pointer-events: none;
        }
        .catalog-hero-left {
            position: relative;
            z-index: 2;
            max-width: 380px;
        }
        .catalog-hero-title {
            font-family: 'Playfair Display', serif;
            font-size: 38px;
            font-weight: 700;
            color: #1a120c;
            margin: 0 0 8px 0;
            letter-spacing: -0.5px;
        }
        .catalog-hero-subtitle {
            font-size: 14px;
            color: #736150;
            margin: 0 0 20px 0;
            font-weight: 400;
        }
        .btn-add-prod-hero {
            background: #23180F;
            color: #ffffff;
            border: none;
            border-radius: 24px;
            padding: 11px 24px;
            font-size: 13.5px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            transition: all 0.25s;
            box-shadow: 0 6px 18px rgba(35, 24, 15, 0.2);
        }
        .btn-add-prod-hero:hover {
            background: #3e2c1c;
            transform: translateY(-2px);
            box-shadow: 0 8px 22px rgba(35, 24, 15, 0.3);
        }

        /* Floating Center Dress Card in Banner */
        .catalog-floating-center-card {
            position: relative;
            z-index: 2;
            background: rgba(35, 24, 15, 0.88);
            backdrop-filter: blur(12px);
            -webkit-backdrop-filter: blur(12px);
            border: 1px solid rgba(214, 186, 149, 0.4);
            border-radius: 18px;
            padding: 12px 18px;
            display: flex;
            align-items: center;
            gap: 14px;
            color: #ffffff;
            box-shadow: 0 10px 25px rgba(0,0,0,0.25);
            max-width: 330px;
        }
        .float-card-icon {
            font-size: 26px;
            color: #E2B773;
        }
        .float-card-cat {
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.8px;
            text-transform: uppercase;
            color: #CCA36D;
        }
        .float-card-name {
            font-family: 'Playfair Display', serif;
            font-size: 13.5px;
            font-weight: 600;
            color: #ffffff;
            margin: 1px 0 2px 0;
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 190px;
        }
        .float-card-price {
            font-size: 13px;
            font-weight: 700;
            color: #f7e6cf;
        }

        /* Floating Right Gold Crown Box in Banner */
        .catalog-floating-right-card {
            position: relative;
            z-index: 2;
            background: rgba(255, 255, 255, 0.92);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(220, 200, 175, 0.6);
            border-radius: 18px;
            padding: 20px 24px;
            text-align: center;
            box-shadow: 0 10px 25px rgba(74, 48, 25, 0.08);
            min-width: 175px;
        }
        .float-right-crown {
            font-size: 22px;
            color: #C59B27;
            margin-bottom: 6px;
        }
        .float-right-title {
            font-family: 'Playfair Display', serif;
            font-size: 14.5px;
            font-weight: 700;
            color: #23180F;
            line-height: 1.25;
            margin-bottom: 8px;
        }
        .float-right-link {
            font-size: 11.5px;
            font-weight: 600;
            color: #8c6820;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 4px;
            transition: gap 0.2s;
        }
        .float-right-link:hover {
            gap: 7px;
            color: #5d4310;
        }

        /* 2. Five KPI Stat Cards strictly matching mockup 1 */
        .catalog-kpi-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 16px;
        }
        .catalog-kpi-card {
            background: #ffffff;
            border-radius: 18px;
            border: 1px solid rgba(228, 218, 205, 0.7);
            padding: 16px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 4px 16px rgba(60, 40, 20, 0.02);
            transition: transform 0.2s;
        }
        .catalog-kpi-card:hover {
            transform: translateY(-2px);
        }
        .kpi-left-box {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .kpi-icon-square {
            width: 38px;
            height: 38px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 15px;
        }
        .kpi-icon-square.total {
            background: #FDF4E7;
            color: #b5832e;
        }
        .kpi-icon-square.instock {
            background: #ECFDF5;
            color: #10b981;
        }
        .kpi-icon-square.lowstock {
            background: #FFFBEB;
            color: #f59e0b;
        }
        .kpi-icon-square.outstock {
            background: #FEF2F2;
            color: #ef4444;
        }
        .kpi-icon-square.categories {
            background: #F5F3FF;
            color: #8b5cf6;
        }

        .kpi-meta-title {
            font-size: 11px;
            font-weight: 500;
            color: #8c7866;
            margin-bottom: 2px;
        }
        .kpi-meta-value {
            font-family: 'Playfair Display', serif;
            font-size: 22px;
            font-weight: 700;
            color: #1a120c;
            display: flex;
            align-items: baseline;
            gap: 6px;
        }
        .kpi-trend-pill {
            font-family: 'Plus Jakarta Sans', sans-serif;
            font-size: 10.5px;
            font-weight: 600;
            padding: 1px 4px;
            border-radius: 4px;
        }
        .kpi-trend-pill.up {
            color: #16a34a;
        }
        .kpi-trend-pill.down {
            color: #dc2626;
        }
        .kpi-trend-pill.neutral {
            color: #8b5cf6;
        }
        .kpi-mini-chart-icon {
            font-size: 22px;
            opacity: 0.35;
        }
        .kpi-mini-chart-icon.total { color: #b5832e; }
        .kpi-mini-chart-icon.instock { color: #10b981; }
        .kpi-mini-chart-icon.lowstock { color: #f59e0b; }
        .kpi-mini-chart-icon.outstock { color: #ef4444; }
        .kpi-mini-chart-icon.categories { color: #8b5cf6; }

        /* 3. Filter & Actions Toolbar strictly matching mockup 1 */
        .catalog-filter-bar {
            background: #ffffff;
            border-radius: 18px;
            border: 1px solid rgba(228, 218, 205, 0.7);
            padding: 12px 18px;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 12px;
            flex-wrap: wrap;
            box-shadow: 0 4px 16px rgba(60, 40, 20, 0.02);
        }
        .filter-left-group {
            display: flex;
            align-items: center;
            gap: 12px;
            flex: 1;
            min-width: 280px;
        }
        .filter-search-pill {
            position: relative;
            flex: 1;
            max-width: 320px;
        }
        .filter-search-pill input {
            width: 100%;
            height: 40px;
            border-radius: 20px;
            background: #FAF8F5;
            border: 1px solid #E5D9CB;
            padding: 0 16px 0 38px;
            font-size: 13px;
            color: #2b1f17;
            outline: none;
            transition: all 0.2s;
        }
        .filter-search-pill input:focus {
            background: #ffffff;
            border-color: #b5832e;
            box-shadow: 0 0 0 3px rgba(181, 131, 46, 0.12);
        }
        .filter-search-pill i {
            position: absolute;
            left: 14px;
            top: 50%;
            transform: translateY(-50%);
            font-size: 13px;
            color: #9e8975;
        }

        .filter-dropdown-pill {
            height: 40px;
            border-radius: 20px;
            background: #FAF8F5;
            border: 1px solid #E5D9CB;
            padding: 0 16px;
            font-size: 13px;
            color: #3e2f20;
            outline: none;
            cursor: pointer;
            transition: all 0.2s;
        }
        .filter-dropdown-pill:focus {
            border-color: #b5832e;
        }

        .btn-filter-funnel {
            height: 40px;
            border-radius: 20px;
            background: #FAF8F5;
            border: 1px solid #E5D9CB;
            padding: 0 18px;
            font-size: 13px;
            font-weight: 600;
            color: #3e2f20;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            transition: all 0.2s;
        }
        .btn-filter-funnel:hover {
            background: #23180F;
            color: #ffffff;
            border-color: #23180F;
        }

        .filter-right-group {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .view-layout-toggle-group {
            display: inline-flex;
            background: #FAF8F5;
            border: 1px solid #E5D9CB;
            border-radius: 12px;
            padding: 3px;
        }
        .btn-view-toggle {
            width: 34px;
            height: 34px;
            border-radius: 9px;
            background: transparent;
            border: none;
            color: #796856;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            font-size: 13px;
            transition: all 0.2s;
        }
        .btn-view-toggle.active, .btn-view-toggle:hover {
            background: #23180F;
            color: #ffffff;
        }

        .btn-catalog-export {
            height: 40px;
            border-radius: 12px;
            background: #B4833E;
            color: #ffffff;
            border: none;
            padding: 0 20px;
            font-size: 13px;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
            transition: all 0.2s;
            box-shadow: 0 4px 12px rgba(180, 131, 62, 0.25);
        }
        .btn-catalog-export:hover {
            background: #9d6f30;
            transform: translateY(-1px);
        }

        /* 4. Catalog Table with Dark Brown Header strictly matching mockup 1 */
        .catalog-table-card {
            background: #ffffff;
            border-radius: 20px;
            border: 1px solid rgba(228, 218, 205, 0.7);
            overflow: hidden;
            box-shadow: 0 6px 24px rgba(60, 40, 20, 0.03);
        }
        .catalog-table {
            width: 100%;
            border-collapse: collapse;
        }
        .catalog-table thead th {
            background: #23180F;
            color: #F7EAD7;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.5px;
            padding: 15px 16px;
            text-align: left;
            border-bottom: 2px solid #362619;
            user-select: none;
        }
        .catalog-table thead th:first-child {
            width: 44px;
            text-align: center;
        }
        .catalog-table thead th.text-center {
            text-align: center;
        }
        .catalog-table thead th.text-right {
            text-align: right;
        }
        .catalog-table tbody td {
            padding: 15px 16px;
            border-bottom: 1px solid #F3ECE1;
            font-size: 13.5px;
            color: #2b1f17;
            vertical-align: middle;
        }
        .catalog-table tbody tr:hover td {
            background: #FAF8F5;
        }
        .catalog-table tbody tr:last-child td {
            border-bottom: none;
        }

        /* Product Column with Multi-Image Stack & Thumbnails */
        .prod-cell-wrap {
            display: flex;
            align-items: center;
            gap: 12px;
        }
        .prod-thumbs-cluster {
            display: flex;
            align-items: center;
            gap: 6px;
            flex-shrink: 0;
        }
        .prod-cell-thumb {
            width: 44px;
            height: 52px;
            border-radius: 8px;
            object-fit: cover;
            border: 1.5px solid #E8DCCF;
            background: #F7F3EC;
            flex-shrink: 0;
            box-shadow: 0 2px 6px rgba(0,0,0,0.06);
            transition: all 0.2s ease;
        }
        .prod-cell-thumb.is-main {
            border-color: #C5A059;
            box-shadow: 0 3px 8px rgba(197, 160, 89, 0.25);
        }
        .prod-sub-thumb {
            width: 34px;
            height: 42px;
            border-radius: 6px;
            object-fit: cover;
            border: 1px solid #E0D3C3;
            background: #F7F3EC;
            flex-shrink: 0;
            opacity: 0.88;
            transition: all 0.2s ease;
        }
        .prod-sub-thumb:hover {
            opacity: 1;
            transform: scale(1.12);
            z-index: 2;
            border-color: #C5A059;
            box-shadow: 0 4px 10px rgba(0,0,0,0.15);
        }
        .prod-more-count-badge {
            width: 28px;
            height: 28px;
            border-radius: 50%;
            background: #FAF3EB;
            border: 1px solid #D8C5B0;
            color: #9C7228;
            font-size: 10px;
            font-weight: 700;
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .prod-cell-name {
            font-family: 'Playfair Display', serif;
            font-size: 14.5px;
            font-weight: 700;
            color: #1a120c;
            margin: 0 0 2px 0;
            line-height: 1.25;
        }
        .prod-cell-sub {
            font-size: 12px;
            color: #8c7866;
            margin: 0;
        }

        /* SKU Masked Pill */
        .sku-disguised-pill {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            background: #F7F2EB;
            border: 1px solid #EADCCB;
            border-radius: 8px;
            padding: 4px 10px;
            font-family: monospace;
            font-size: 12.5px;
            color: #4a3b2c;
            cursor: pointer;
            transition: all 0.2s;
        }
        .sku-disguised-pill:hover {
            border-color: #b5832e;
            color: #b5832e;
        }
        .sku-disguised-pill i {
            font-size: 11px;
            opacity: 0.6;
        }

        /* Soft Pastel Category Pills */
        .cat-soft-pill {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
            text-align: center;
        }
        .cat-soft-pink { background: #FCE7F3; color: #DB2777; }
        .cat-soft-purple { background: #EDE9FE; color: #7C3AED; }
        .cat-soft-cyan { background: #E0F2FE; color: #0284C7; }
        .cat-soft-amber { background: #FEF3C7; color: #D97706; }

        /* Stock Badge */
        .stock-badge-pill {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 8px;
            font-weight: 700;
            font-size: 12.5px;
            text-align: center;
            min-width: 36px;
        }
        .stock-badge-pill.green { background: #ECFDF5; color: #059669; }
        .stock-badge-pill.amber { background: #FFFBEB; color: #D97706; }
        .stock-badge-pill.red { background: #FEF2F2; color: #DC2626; }

        /* Price display */
        .price-primary {
            font-family: 'Playfair Display', serif;
            font-weight: 700;
            font-size: 14.5px;
            color: #1a120c;
        }
        .price-sale-strike {
            font-size: 11.5px;
            color: #9e8975;
            text-decoration: line-through;
            margin-top: 1px;
        }

        /* Status Dot */
        .status-dot-cell {
            display: inline-flex;
            align-items: center;
            gap: 7px;
            font-size: 12.5px;
            font-weight: 600;
        }
        .status-dot-cell.in-stock { color: #059669; }
        .status-dot-cell.in-stock::before {
            content: '';
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #10B981;
        }
        .status-dot-cell.low-stock { color: #D97706; }
        .status-dot-cell.low-stock::before {
            content: '';
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #F59E0B;
        }
        .status-dot-cell.out-of-stock { color: #DC2626; }
        .status-dot-cell.out-of-stock::before {
            content: '';
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #EF4444;
        }

        /* Toggle Slider Switch in Table */
        .switch-toggle-sm {
            position: relative;
            display: inline-block;
            width: 40px;
            height: 22px;
        }
        .switch-toggle-sm input {
            opacity: 0;
            width: 0;
            height: 0;
        }
        .switch-slider-sm {
            position: absolute;
            cursor: pointer;
            top: 0; left: 0; right: 0; bottom: 0;
            background-color: #d8cdbe;
            transition: .3s;
            border-radius: 22px;
        }
        .switch-slider-sm:before {
            position: absolute;
            content: "";
            height: 16px;
            width: 16px;
            left: 3px;
            bottom: 3px;
            background-color: white;
            transition: .3s;
            border-radius: 50%;
            box-shadow: 0 1px 3px rgba(0,0,0,0.15);
        }
        .switch-toggle-sm input:checked + .switch-slider-sm {
            background-color: #C59B27;
        }
        .switch-toggle-sm input:checked + .switch-slider-sm:before {
            transform: translateX(18px);
        }

        /* Action Buttons */
        .catalog-action-group {
            display: flex;
            align-items: center;
            justify-content: flex-end;
            gap: 8px;
        }
        .catalog-action-btn {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            background: #FAF8F5;
            border: 1px solid #E5D9CB;
            color: #6d5b4a;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
            font-size: 12px;
            text-decoration: none;
        }
        .catalog-action-btn:hover {
            background: #23180F;
            color: #ffffff;
            border-color: #23180F;
        }
        .catalog-action-btn.delete:hover {
            background: #DC2626;
            color: #ffffff;
            border-color: #DC2626;
        }

        /* Batch Action Bar */
        .batch-action-bar {
            background: #23180F;
            color: #ffffff;
            border-radius: 14px;
            padding: 10px 20px;
            display: none;
            align-items: center;
            justify-content: space-between;
            margin-top: 12px;
        }
        .btn-batch-delete {
            background: #DC2626;
            color: #ffffff;
            border: none;
            border-radius: 8px;
            padding: 6px 16px;
            font-size: 12.5px;
            font-weight: 600;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: all 0.2s;
        }
        .btn-batch-delete:hover {
            background: #b91c1c;
        }

        @media (max-width: 1200px) {
            .catalog-kpi-grid {
                grid-template-columns: repeat(3, 1fr);
            }
            .catalog-hero-banner {
                flex-direction: column;
                align-items: flex-start;
            }
            .catalog-floating-center-card, .catalog-floating-right-card {
                display: none;
            }
        }
    </style>
</head>
<body>

<?php require_once __DIR__ . '/includes/sidebar.php'; ?>

<div class="admin-main">
    <?php require_once __DIR__ . '/includes/topbar.php'; ?>

    <main class="admin-content" role="main">
        <div class="pcatalog-container">

            <!-- 1. Hero Showcase Banner matching mockup 1 -->
            <section class="catalog-hero-banner" aria-label="Product Catalog Hero">
                <div class="catalog-hero-bg-accent"></div>
                
                <div class="catalog-hero-left">
                    <h1 class="catalog-hero-title">Product Catalog</h1>
                    <p class="catalog-hero-subtitle">Manage, create, and optimize your luxury inventory.</p>
                    <a href="<?= base_url('admin/product-add.php') ?>" class="btn-add-prod-hero">
                        <i class="fas fa-plus"></i> Add New Product
                    </a>
                </div>

                <!-- Floating Center Collection Pill -->
                <div class="catalog-floating-center-card">
                    <i class="fas fa-female float-card-icon"></i>
                    <div>
                        <div class="float-card-cat">Women Collection</div>
                        <div class="float-card-name">Haute Couture Silk Collection</div>
                        <div class="float-card-price">₹4,999</div>
                    </div>
                    <i class="fas fa-chevron-right" style="font-size: 11px; opacity: 0.6; margin-left: 6px;"></i>
                </div>

                <!-- Floating Right Gold Crown Box -->
                <div class="catalog-floating-right-card">
                    <div class="float-right-crown"><i class="fas fa-crown"></i></div>
                    <div class="float-right-title">Premium<br>Fashion Collection</div>
                    <a href="<?= base_url('admin/categories.php') ?>" class="float-right-link">
                        View Collection <i class="fas fa-arrow-right" style="font-size: 10px;"></i>
                    </a>
                </div>
            </section>

            <!-- 2. Five KPI Stat Cards strictly matching mockup 1 -->
            <section class="catalog-kpi-grid" aria-label="Catalog KPIs">
                <!-- Total Products -->
                <div class="catalog-kpi-card">
                    <div class="kpi-left-box">
                        <div class="kpi-icon-square total"><i class="fas fa-box"></i></div>
                        <div>
                            <div class="kpi-meta-title">Total Products</div>
                            <div class="kpi-meta-value"><?= $kpiTotal ?> <span class="kpi-trend-pill up">↑ 12%</span></div>
                        </div>
                    </div>
                    <i class="fas fa-chart-line kpi-mini-chart-icon total"></i>
                </div>

                <!-- In Stock -->
                <div class="catalog-kpi-card">
                    <div class="kpi-left-box">
                        <div class="kpi-icon-square instock"><i class="fas fa-check"></i></div>
                        <div>
                            <div class="kpi-meta-title">In Stock</div>
                            <div class="kpi-meta-value"><?= $kpiInStock ?> <span class="kpi-trend-pill up">↑ 08%</span></div>
                        </div>
                    </div>
                    <i class="fas fa-chart-bar kpi-mini-chart-icon instock"></i>
                </div>

                <!-- Low Stock -->
                <div class="catalog-kpi-card">
                    <div class="kpi-left-box">
                        <div class="kpi-icon-square lowstock"><i class="fas fa-exclamation-triangle"></i></div>
                        <div>
                            <div class="kpi-meta-title">Low Stock</div>
                            <div class="kpi-meta-value"><?= $kpiLowStock ?> <span class="kpi-trend-pill down">↓ 04%</span></div>
                        </div>
                    </div>
                    <i class="fas fa-chart-area kpi-mini-chart-icon lowstock"></i>
                </div>

                <!-- Out of Stock -->
                <div class="catalog-kpi-card">
                    <div class="kpi-left-box">
                        <div class="kpi-icon-square outstock"><i class="fas fa-ban"></i></div>
                        <div>
                            <div class="kpi-meta-title">Out of Stock</div>
                            <div class="kpi-meta-value"><?= $kpiOutOfStock ?> <span class="kpi-trend-pill down">↓ 12%</span></div>
                        </div>
                    </div>
                    <i class="fas fa-chart-line kpi-mini-chart-icon outstock"></i>
                </div>

                <!-- Categories -->
                <div class="catalog-kpi-card">
                    <div class="kpi-left-box">
                        <div class="kpi-icon-square categories"><i class="fas fa-th-large"></i></div>
                        <div>
                            <div class="kpi-meta-title">Categories</div>
                            <div class="kpi-meta-value"><?= $kpiCategories ?> <span class="kpi-trend-pill neutral">+2 New</span></div>
                        </div>
                    </div>
                    <i class="fas fa-chart-bar kpi-mini-chart-icon categories"></i>
                </div>
            </section>

            <!-- Animated Welcome Banner & Status Messages -->
            <div class="tt-welcome-banner">
                <div class="welcome-content">
                    <div class="welcome-badge">
                        <span class="live-dot"></span>
                        AUTHENTICATED
                    </div>
                    <div class="welcome-text">
                        <h3>🎉 Welcome, <strong>MS. STUTI PATHAK</strong></h3>
                        <p>You have successfully signed in to the <strong>Thread & Tale Luxury Management Suite</strong>. Live catalog and analytics are synchronized.</p>
                    </div>
                </div>
                <button type="button" class="welcome-close-btn" onclick="this.closest('.tt-welcome-banner').style.display='none'" aria-label="Dismiss message">&times;</button>
            </div>

            <?php foreach ($flashes as $f): ?>
                <?php if (stripos($f['message'] ?? '', 'Please sign in') === false): ?>
                <div class="alert alert-<?= $f['type'] === 'success' ? 'success' : 'info' ?>" style="background: #def7ec; border: 1px solid #bcf0da; color: #03543f; padding: 12px 18px; border-radius: 12px; font-size: 13.5px; margin-bottom: 12px;">
                    <i class="fas fa-check-circle"></i> <?= e($f['message']) ?>
                </div>
                <?php endif; ?>
            <?php endforeach; ?>

            <!-- 3. Filter & Actions Toolbar strictly matching mockup 1 -->
            <form action="<?= base_url('admin/products.php') ?>" method="GET" class="catalog-filter-bar">
                <div class="filter-left-group">
                    <div class="filter-search-pill">
                        <i class="fas fa-search"></i>
                        <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search by product name, SKU..." autocomplete="off">
                    </div>

                    <select name="category" class="filter-dropdown-pill" onchange="this.form.submit()">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $c): ?>
                            <option value="<?= $c['id'] ?>" <?= $categoryId === (int)$c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>

                    <select name="status" class="filter-dropdown-pill" onchange="this.form.submit()">
                        <option value="all" <?= $status === 'all' ? 'selected' : '' ?>>All Status</option>
                        <option value="active" <?= $status === 'active' ? 'selected' : '' ?>>Active</option>
                        <option value="draft" <?= $status === 'draft' ? 'selected' : '' ?>>Draft</option>
                        <option value="archived" <?= $status === 'archived' ? 'selected' : '' ?>>Archived</option>
                    </select>

                    <button type="submit" class="btn-filter-funnel">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                </div>

                <div class="filter-right-group">
                    <div class="view-layout-toggle-group">
                        <button type="button" class="btn-view-toggle active" title="Table view"><i class="fas fa-table-cells-large"></i></button>
                        <button type="button" class="btn-view-toggle" title="List view"><i class="fas fa-bars"></i></button>
                        <button type="button" class="btn-view-toggle" title="Grid view"><i class="fas fa-grip-vertical"></i></button>
                    </div>

                    <button type="button" class="btn-catalog-export" onclick="exportCatalogCSV()">
                        <i class="fas fa-download"></i> Export
                    </button>
                </div>
            </form>

            <!-- Batch Action Bar -->
            <div class="batch-action-bar" id="batchActionBar">
                <div><span id="selectedCountText">0</span> items selected</div>
                <button type="button" class="btn-batch-delete" onclick="executeBatchDelete()">
                    <i class="fas fa-trash-alt"></i> Delete Selected
                </button>
            </div>

            <!-- 4. Catalog Table strictly matching mockup 1 -->
            <div class="catalog-table-card">
                <table class="catalog-table" id="productCatalogTable">
                    <thead>
                        <tr>
                            <th><input type="checkbox" id="selectAllProducts" onclick="toggleAllProducts(this)"></th>
                            <th onclick="sortTable(1, 'text')" style="cursor: pointer;" title="Sort by Product Name">
                                Product <i class="fas fa-sort" id="sortIcon1" style="font-size: 10px; opacity: 0.6;"></i>
                            </th>
                            <th onclick="sortTable(2, 'text')" style="cursor: pointer;" title="Sort by SKU">
                                SKU <i class="fas fa-sort" id="sortIcon2" style="font-size: 10px; opacity: 0.6;"></i>
                            </th>
                            <th onclick="sortTable(3, 'text')" style="cursor: pointer;" title="Sort by Category">
                                Category <i class="fas fa-sort" id="sortIcon3" style="font-size: 10px; opacity: 0.6;"></i>
                            </th>
                            <th onclick="sortTable(4, 'num')" style="cursor: pointer;" title="Sort by Stock Quantity">
                                Stock <i class="fas fa-sort" id="sortIcon4" style="font-size: 10px; opacity: 0.6;"></i>
                            </th>
                            <th onclick="sortTable(5, 'num')" style="cursor: pointer;" title="Sort by Price">
                                Price <i class="fas fa-sort" id="sortIcon5" style="font-size: 10px; opacity: 0.6;"></i>
                            </th>
                            <th onclick="sortTable(6, 'text')" style="cursor: pointer;" title="Sort by Status">
                                Status <i class="fas fa-sort" id="sortIcon6" style="font-size: 10px; opacity: 0.6;"></i>
                            </th>
                            <th class="text-center" onclick="sortTable(7, 'num')" style="cursor: pointer;" title="Sort by Featured">
                                Featured <i class="fas fa-sort" id="sortIcon7" style="font-size: 10px; opacity: 0.6;"></i>
                            </th>
                            <th class="text-right">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($products)): ?>
                            <tr>
                                <td colspan="9" style="text-align: center; padding: 48px 20px;">
                                    <div style="font-size: 38px; color: #CCA36D; margin-bottom: 12px;"><i class="fas fa-box-open"></i></div>
                                    <div style="font-family: 'Playfair Display', serif; font-size: 20px; font-weight: 700; color: #1a120c;">No products found</div>
                                    <p style="font-size: 13.5px; color: #8c7866; margin: 4px 0 20px 0;">Add your first luxury product to populate your catalog.</p>
                                    <a href="<?= base_url('admin/product-add.php') ?>" class="btn-add-prod-hero" style="font-size: 12.5px; padding: 9px 20px;">
                                        <i class="fas fa-plus"></i> Add Your First Product
                                    </a>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($products as $p): ?>
                                <?php
                                    $catName = strtolower($p['category_name'] ?? 'General');
                                    $colorClass = $catBadgeColors[$catName] ?? 'cat-soft-pink';
                                    
                                    // Stock status
                                    $stk = (int)$p['stock_quantity'];
                                    $lowThresh = (int)($p['low_stock_threshold'] ?? 10);
                                    if ($stk <= 0) {
                                        $stockBadgeClass = 'red';
                                        $statusClass = 'out-of-stock';
                                        $statusLabel = 'Out of Stock';
                                    } elseif ($stk <= $lowThresh) {
                                        $stockBadgeClass = 'amber';
                                        $statusClass = 'low-stock';
                                        $statusLabel = 'Low Stock';
                                    } else {
                                        $stockBadgeClass = 'green';
                                        $statusClass = 'in-stock';
                                        $statusLabel = 'In Stock';
                                    }
                                    
                                    $skuVal = $p['sku'] ?? 'TA-000';
                                    $maskedSku = '••••••••••••';
                                    $pSizes = !empty($p['sizes']) ? (is_array($p['sizes']) ? $p['sizes'] : json_decode($p['sizes'], true)) : ['S', 'M', 'L', 'XL', 'XXL'];
                                    $prodJson = htmlspecialchars(json_encode([
                                        'id' => $p['id'],
                                        'name' => $p['name'],
                                        'sku' => $skuVal,
                                        'category_name' => $p['category_name'] ?? 'General',
                                        'price' => $p['price'],
                                        'sale_price' => $p['sale_price'] ?? null,
                                        'stock_quantity' => $stk,
                                        'stock_status' => $statusLabel,
                                        'description' => $p['description'] ?? $p['short_description'] ?? '',
                                        'image_url' => asset($p['image_url'] ?? 'assets/images/women_col.jpg'),
                                        'is_featured' => !empty($p['is_featured']),
                                        'slug' => $p['slug'] ?? '',
                                        'sizes' => is_array($pSizes) ? array_values($pSizes) : ['S', 'M', 'L', 'XL', 'XXL']
                                    ]), ENT_QUOTES, 'UTF-8');
                                ?>
                                <tr id="row_prod_<?= $p['id'] ?>" 
                                    data-id="<?= $p['id'] ?>"
                                    data-name="<?= htmlspecialchars(strtolower($p['name']), ENT_QUOTES) ?>"
                                    data-sku="<?= htmlspecialchars(strtolower($skuVal), ENT_QUOTES) ?>"
                                    data-category="<?= htmlspecialchars(strtolower($p['category_name'] ?? 'general'), ENT_QUOTES) ?>"
                                    data-stock="<?= $stk ?>"
                                    data-price="<?= (float)$p['price'] ?>"
                                    data-status="<?= htmlspecialchars(strtolower($statusLabel), ENT_QUOTES) ?>"
                                    data-featured="<?= !empty($p['is_featured']) ? 1 : 0 ?>">
                                    <td style="text-align: center;">
                                        <input type="checkbox" class="prod-checkbox" value="<?= $p['id'] ?>" onchange="updateBatchActionBar()">
                                    </td>
                                    <td>
                                        <?php
                                            // Extract all uploaded gallery images for this product
                                            $allImgs = [];
                                            if (!empty($p['image_url'])) {
                                                $allImgs[] = $p['image_url'];
                                            }
                                            if (!empty($p['gallery_images'])) {
                                                $rawG = is_array($p['gallery_images']) ? $p['gallery_images'] : json_decode($p['gallery_images'], true);
                                                if (is_array($rawG)) {
                                                    foreach ($rawG as $gItem) {
                                                        $gUrl = is_array($gItem) ? ($gItem['secure_url'] ?? '') : $gItem;
                                                        if (!empty($gUrl) && !in_array($gUrl, $allImgs)) {
                                                            $allImgs[] = $gUrl;
                                                        }
                                                    }
                                                }
                                            }
                                            $mainImg = !empty($allImgs[0]) ? $allImgs[0] : 'assets/images/women_col.jpg';
                                        ?>
                                        <div class="prod-cell-wrap">
                                            <div class="prod-thumbs-cluster">
                                                <img src="<?= asset($mainImg) ?>" alt="<?= e($p['name']) ?>" class="prod-cell-thumb is-main" onerror="this.src='<?= asset('assets/images/women_col.jpg') ?>'" title="Main Cover Image">
                                                <?php
                                                    $extraImgs = array_slice($allImgs, 1, 3);
                                                    $remainingCount = count($allImgs) - 4;
                                                ?>
                                                <?php foreach ($extraImgs as $subImg): ?>
                                                    <img src="<?= asset($subImg) ?>" alt="Gallery View" class="prod-sub-thumb" onerror="this.src='<?= asset('assets/images/women_col.jpg') ?>'" title="Gallery Image">
                                                <?php endforeach; ?>
                                                <?php if ($remainingCount > 0): ?>
                                                    <span class="prod-more-count-badge" title="<?= $remainingCount ?> more images">+<?= $remainingCount ?></span>
                                                <?php endif; ?>
                                            </div>
                                            <div>
                                                <div class="prod-cell-name"><?= e($p['name']) ?></div>
                                                <div class="prod-cell-sub">
                                                    <?= e($p['short_description'] ?: ($p['category_name'] ?? 'Luxury wear')) ?>
                                                    <?php if (count($allImgs) > 1): ?>
                                                        <span style="font-size: 10.5px; color: #9C7228; font-weight: 600; margin-left: 4px;">&bull; <?= count($allImgs) ?> Photos</span>
                                                    <?php endif; ?>
                                                </div>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="sku-disguised-pill" onclick="toggleSkuReveal(this, '<?= e($skuVal) ?>')" title="Click to reveal unique SKU code">
                                            <span class="sku-text"><?= $maskedSku ?></span>
                                            <i class="far fa-eye"></i>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="cat-soft-pill <?= $colorClass ?>">
                                            <?= e($p['category_name'] ?? 'General') ?>
                                        </span>
                                    </td>
                                    <td>
                                        <span class="stock-badge-pill <?= $stockBadgeClass ?>"><?= $stk ?></span>
                                    </td>
                                    <td>
                                        <div class="price-primary">₹<?= number_format((float)$p['price'], 0) ?></div>
                                        <?php if (!empty($p['sale_price']) && (float)$p['sale_price'] > (float)$p['price']): ?>
                                            <div class="price-sale-strike">₹<?= number_format((float)$p['sale_price'], 0) ?></div>
                                        <?php endif; ?>
                                    </td>
                                    <td>
                                        <span class="status-dot-cell <?= $statusClass ?>"><?= $statusLabel ?></span>
                                    </td>
                                    <td class="text-center">
                                        <label class="switch-toggle-sm">
                                            <input type="checkbox" <?= !empty($p['is_featured']) ? 'checked' : '' ?> onchange="toggleProductFeatured(<?= json_encode($p['id']) ?>, this.checked, this)">
                                            <span class="switch-slider-sm"></span>
                                        </label>
                                    </td>
                                    <td class="text-right">
                                        <div class="catalog-action-group">
                                            <a href="<?= base_url('admin/product-edit.php?id=' . $p['id']) ?>" class="catalog-action-btn" title="Edit Product">
                                                <i class="fas fa-pen"></i>
                                            </a>
                                            <button type="button" onclick="openProductQuickView(<?= $prodJson ?>)" class="catalog-action-btn" title="View Details" style="background: none; border: 1px solid var(--border, #E8DFD8); cursor: pointer;">
                                                <i class="far fa-eye"></i>
                                            </button>
                                            <a href="<?= base_url('admin/product-delete.php?id=' . urlencode((string)(!empty($p['id']) ? $p['id'] : (!empty($p['mongo_id']) ? $p['mongo_id'] : ($p['sku'] ?? '')))) . '&csrf_token=' . urlencode(csrf_token())) ?>" class="catalog-action-btn delete" title="Delete Product" onclick="return confirm('Are you sure you want to delete <?= e(addslashes($p['name'])) ?>?');">
                                                <i class="far fa-trash-alt"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>
    </main>
</div>

<script>
    // Masked SKU click to reveal toggle
    function toggleSkuReveal(el, realSku) {
        var textSpan = el.querySelector('.sku-text');
        var icon = el.querySelector('i');
        if (textSpan.textContent === '••••••••••••') {
            textSpan.textContent = realSku;
            icon.className = 'far fa-eye-slash';
        } else {
            textSpan.textContent = '••••••••••••';
            icon.className = 'far fa-eye';
        }
    }

    // Toggle All Checkboxes
    function toggleAllProducts(master) {
        var boxes = document.querySelectorAll('.prod-checkbox');
        boxes.forEach(function(b) { b.checked = master.checked; });
        updateBatchActionBar();
    }

    // Batch Action Bar Update
    function updateBatchActionBar() {
        var boxes = document.querySelectorAll('.prod-checkbox:checked');
        var bar = document.getElementById('batchActionBar');
        var countText = document.getElementById('selectedCountText');
        if (boxes.length > 0) {
            bar.style.display = 'flex';
            countText.textContent = boxes.length;
        } else {
            bar.style.display = 'none';
        }
    }

    // Execute Batch Delete via POST
    function executeBatchDelete() {
        var checked = document.querySelectorAll('.prod-checkbox:checked');
        if (checked.length === 0) return;

        if (confirm('Are you sure you want to delete ' + checked.length + ' selected product(s)? This action cannot be undone.')) {
            var ids = [];
            checked.forEach(function(c) { ids.push(c.value); });

            fetch('<?= base_url('admin/product-batch-delete.php') ?>', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ ids: ids })
            })
            .then(function(r) { return r.json(); })
            .then(function(data) {
                if (data.success) {
                    window.location.reload();
                } else {
                    alert('Error: ' + (data.message || 'Could not delete products.'));
                }
            })
            .catch(function(err) {
                alert('Batch delete failed: ' + err.message);
            });
        }
    }

    // Toggle Featured Switch with live server sync
    function toggleProductFeatured(id, isFeatured, el) {
        fetch('<?= base_url('admin/product-toggle-featured.php') ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ id: id, is_featured: isFeatured ? 1 : 0 })
        })
        .then(function(r) { return r.json(); })
        .then(function(data) {
            if (data.success) {
                // Update row dataset
                var row = document.getElementById('row_prod_' + id);
                if (row) row.setAttribute('data-featured', isFeatured ? 1 : 0);
            } else {
                alert('Could not update featured status: ' + (data.error || 'Server error'));
                if (el) el.checked = !isFeatured;
            }
        })
        .catch(function(err) {
            alert('Failed to update featured status: ' + err.message);
            if (el) el.checked = !isFeatured;
        });
    }

    // Interactive Sorting for Table Columns
    var currentSortCol = -1;
    var sortDirection = 1; // 1 = asc, -1 = desc

    function sortTable(colIndex, type) {
        var table = document.getElementById('productCatalogTable');
        var tbody = table.querySelector('tbody');
        var rows = Array.from(tbody.querySelectorAll('tr[data-id]'));
        if (rows.length === 0) return;

        if (currentSortCol === colIndex) {
            sortDirection *= -1;
        } else {
            currentSortCol = colIndex;
            sortDirection = 1;
        }

        // Reset sort icons
        for (var i = 1; i <= 7; i++) {
            var icon = document.getElementById('sortIcon' + i);
            if (icon) icon.className = 'fas fa-sort';
        }

        var activeIcon = document.getElementById('sortIcon' + colIndex);
        if (activeIcon) {
            activeIcon.className = sortDirection === 1 ? 'fas fa-sort-up' : 'fas fa-sort-down';
        }

        rows.sort(function(a, b) {
            var valA, valB;
            if (colIndex === 1) { // Product Name
                valA = a.getAttribute('data-name') || '';
                valB = b.getAttribute('data-name') || '';
                return valA.localeCompare(valB) * sortDirection;
            } else if (colIndex === 2) { // SKU
                valA = a.getAttribute('data-sku') || '';
                valB = b.getAttribute('data-sku') || '';
                return valA.localeCompare(valB) * sortDirection;
            } else if (colIndex === 3) { // Category
                valA = a.getAttribute('data-category') || '';
                valB = b.getAttribute('data-category') || '';
                return valA.localeCompare(valB) * sortDirection;
            } else if (colIndex === 4) { // Stock
                valA = parseFloat(a.getAttribute('data-stock')) || 0;
                valB = parseFloat(b.getAttribute('data-stock')) || 0;
                return (valA - valB) * sortDirection;
            } else if (colIndex === 5) { // Price
                valA = parseFloat(a.getAttribute('data-price')) || 0;
                valB = parseFloat(b.getAttribute('data-price')) || 0;
                return (valA - valB) * sortDirection;
            } else if (colIndex === 6) { // Status
                valA = a.getAttribute('data-status') || '';
                valB = b.getAttribute('data-status') || '';
                return valA.localeCompare(valB) * sortDirection;
            } else if (colIndex === 7) { // Featured
                valA = parseInt(a.getAttribute('data-featured')) || 0;
                valB = parseInt(b.getAttribute('data-featured')) || 0;
                return (valA - valB) * sortDirection;
            }
            return 0;
        });

        rows.forEach(function(r) { tbody.appendChild(r); });
    }

    // Haute Couture Product Quick Info Modal
    function openProductQuickView(prod) {
        var modal = document.getElementById('productQuickViewModal');
        if (!modal) {
            modal = document.createElement('div');
            modal.id = 'productQuickViewModal';
            modal.className = 'lux-modal-backdrop';
            modal.innerHTML = `
                <div class="lux-modal-card">
                    <div class="lux-modal-header">
                        <div class="lux-modal-title">
                            <i class="fas fa-gem" style="color:#CCA36D;"></i>
                            <span id="qvProductName">Product Details</span>
                        </div>
                        <button type="button" class="lux-modal-close" onclick="closeProductQuickView()">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                    <div class="lux-modal-body">
                        <div class="lux-modal-thumb-wrap">
                            <img src="" id="qvProductImage" alt="Product Image">
                        </div>
                        <div class="lux-modal-info">
                            <div style="font-size:11px; letter-spacing:0.12em; text-transform:uppercase; color:#CCA36D; font-weight:700;" id="qvProductCategory"></div>
                            <h2 style="font-family:'Playfair Display',serif; font-size:22px; color:#1C140E; margin:0;" id="qvProductNameTitle"></h2>
                            <div style="font-size:12.5px; color:#796856; font-family:monospace; background:#F5EFE6; padding:4px 10px; border-radius:6px; display:inline-block; width:fit-content;" id="qvProductSku"></div>
                            
                            <div style="display:flex; align-items:baseline; gap:10px; margin-top:8px;">
                                <span style="font-size:22px; font-weight:800; color:#1C140E;" id="qvProductPrice"></span>
                                <span style="font-size:14px; text-decoration:line-through; color:#9E8E81;" id="qvProductSalePrice"></span>
                            </div>

                            <div style="display:flex; gap:8px; margin-top:6px;">
                                <span id="qvProductStockBadge" class="stock-badge-pill green" style="padding:4px 12px; font-size:12px;"></span>
                                <span id="qvProductStatusBadge" class="status-dot-cell in-stock" style="font-size:12px;"></span>
                            </div>

                            <!-- Size Variants in Quick View Modal -->
                            <div style="margin-top:12px;">
                                <div style="font-size:11.5px; font-weight:700; color:#8C7662; margin-bottom:6px; letter-spacing:0.04em;">AVAILABLE SIZES:</div>
                                <div id="qvProductSizes" style="display:flex; gap:6px; flex-wrap:wrap;"></div>
                            </div>

                            <p style="font-size:13px; color:#5C4B3C; line-height:1.6; margin-top:10px;" id="qvProductDesc"></p>
                        </div>
                    </div>
                    <div class="lux-modal-actions">
                        <a href="#" id="qvClientLink" target="_blank" class="btn-catalog-export" style="background:#4A3B32; text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
                            <i class="fas fa-external-link-alt"></i> View on Store
                        </a>
                        <a href="#" id="qvEditLink" class="btn-catalog-export" style="text-decoration:none; display:inline-flex; align-items:center; gap:6px;">
                            <i class="fas fa-pen"></i> Edit Product
                        </a>
                    </div>
                </div>
            `;
            document.body.appendChild(modal);
            modal.addEventListener('click', function(e) {
                if (e.target === modal) closeProductQuickView();
            });
        }

        document.getElementById('qvProductName').textContent = prod.name;
        document.getElementById('qvProductNameTitle').textContent = prod.name;
        document.getElementById('qvProductImage').src = prod.image_url;
        document.getElementById('qvProductCategory').textContent = prod.category_name;
        document.getElementById('qvProductSku').textContent = 'SKU: ' + prod.sku;
        document.getElementById('qvProductPrice').textContent = '₹' + Number(prod.price).toLocaleString();
        
        var saleEl = document.getElementById('qvProductSalePrice');
        if (prod.sale_price && Number(prod.sale_price) > Number(prod.price)) {
            saleEl.textContent = '₹' + Number(prod.sale_price).toLocaleString();
            saleEl.style.display = 'inline';
        } else {
            saleEl.style.display = 'none';
        }

        var stockBadge = document.getElementById('qvProductStockBadge');
        stockBadge.textContent = 'Stock: ' + prod.stock_quantity;
        stockBadge.className = 'stock-badge-pill ' + (prod.stock_quantity <= 0 ? 'red' : (prod.stock_quantity <= 10 ? 'amber' : 'green'));

        var statusBadge = document.getElementById('qvProductStatusBadge');
        statusBadge.textContent = prod.stock_status;
        statusBadge.className = 'status-dot-cell ' + (prod.stock_quantity <= 0 ? 'out-of-stock' : (prod.stock_quantity <= 10 ? 'low-stock' : 'in-stock'));

        document.getElementById('qvProductDesc').textContent = prod.description || 'No description provided.';

        // Render Size Pills in Quick View
        var sizeContainer = document.getElementById('qvProductSizes');
        sizeContainer.innerHTML = '';
        var sizesList = prod.sizes || ['S', 'M', 'L', 'XL', 'XXL'];
        if (typeof sizesList === 'string') {
            try { sizesList = JSON.parse(sizesList); } catch(e) { sizesList = ['S', 'M', 'L', 'XL', 'XXL']; }
        }
        if (Array.isArray(sizesList) && sizesList.length > 0) {
            sizesList.forEach(function(sz) {
                var sSpan = document.createElement('span');
                sSpan.textContent = sz;
                sSpan.style.cssText = 'padding: 4px 10px; background: #FAF5EE; border: 1px solid #D8C6AF; color: #2B1E12; font-size: 11.5px; font-weight: 700; border-radius: 6px; box-shadow: 0 1px 3px rgba(0,0,0,0.05);';
                sizeContainer.appendChild(sSpan);
            });
        } else {
            sizeContainer.innerHTML = '<span style="font-size:12px; color:#9E8E81; font-style:italic;">Standard Free Size</span>';
        }

        document.getElementById('qvEditLink').href = '<?= base_url('admin/product-edit.php?id=') ?>' + prod.id;
        document.getElementById('qvClientLink').href = '<?= base_url('client/product-details.php?slug=') ?>' + encodeURIComponent(prod.slug || prod.name);

        modal.style.display = 'flex';
    }

    function closeProductQuickView() {
        var modal = document.getElementById('productQuickViewModal');
        if (modal) modal.style.display = 'none';
    }

    // Export Catalog to CSV
    function exportCatalogCSV() {
        window.location.href = '<?= base_url('api/v1/products/index.php?format=csv') ?>';
    }

    // ── Auto-Refresh & Live Sync System ──
    (function initAutoReload() {
        // Auto refresh every 30 seconds unless modal is open or user is typing in search
        let autoReloadInterval = 30000;
        let isUserActive = false;
        let reloadTimer = null;

        const searchInput = document.querySelector('input[name="search"]');
        if (searchInput) {
            searchInput.addEventListener('focus', () => { isUserActive = true; });
            searchInput.addEventListener('blur', () => { isUserActive = false; });
        }

        function triggerSilentSync() {
            const modal = document.getElementById('productQuickViewModal');
            if (isUserActive || (modal && modal.style.display === 'flex')) {
                return;
            }
            window.location.reload();
        }

        reloadTimer = setInterval(triggerSilentSync, autoReloadInterval);
    })();
</script>

</body>
</html>
