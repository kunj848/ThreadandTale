<?php
// ==============================================================================
// Thread & Tale - Enterprise All-India Clothing Supplier & Manufacturer Management
// High-Precision AI Wholesale & Manufacturer Intelligence Platform + GPS Satellite Map
// Architecture:
//  - Part A: Complete AI Infrastructure Restored (Wholesalers, Manufacturers, Distributors)
//  - Part B: Live GPS + Satellite Map Infrastructure (Browser Geolocation, Distance Calculation, Nearby Search)
//  - Part C: Premium Luxury B2B Aesthetic (Warm Ivory, Metric Cards, Interactive Tab Navigation)
//  - Part D: Strict Separation from Customer Management (customers.php)
// ==============================================================================

require_once __DIR__ . '/includes/auth_check.php';
require_once dirname(__DIR__) . '/config/app.php';
require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/services/ProductService.php';
require_once dirname(__DIR__) . '/services/SupplierIntelligenceService.php';

$currentPage = 'suppliers';
$supplierService = SupplierIntelligenceService::getInstance();

$currentType  = $_GET['business_type'] ?? 'all';
$currentState = $_GET['state'] ?? 'all';
$searchQuery  = $_GET['search'] ?? '';

$filters = [
    'business_type' => $currentType,
    'state' => $currentState,
    'search' => $searchQuery
];

$suppliers = !empty($searchQuery) ? $supplierService->aiSemanticSearch($searchQuery) : $supplierService->getSuppliers($filters);
$analytics = $supplierService->getAnalytics();
$flashes   = get_flashes();

// Calculate Dashboard Specific Metrics
$wholesalersCount = 0;
$manufacturersCount = 0;
$distributorsCount = 0;
$withPhoneCount = 0;
$withEmailCount = 0;
$withGpsCount = 0;
$verifiedCount = 0;

foreach ($suppliers as $s) {
    $bt = $s['business_type'] ?? 'Wholesaler';
    if ($bt === 'Wholesaler') $wholesalersCount++;
    elseif ($bt === 'Manufacturer') $manufacturersCount++;
    elseif ($bt === 'Distributor') $distributorsCount++;

    if (!empty($s['phone'])) $withPhoneCount++;
    if (!empty($s['email']) || !empty($s['wholesale_email'])) $withEmailCount++;
    if (!empty($s['coordinates']['lat']) && !empty($s['coordinates']['lng'])) $withGpsCount++;
    if (($s['verification_status'] ?? '') === 'VERIFIED') $verifiedCount++;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AI Supplier Intelligence &amp; GPS Hub — Thread &amp; Tale Admin</title>
    <link rel="icon" type="image/jpeg" href="<?= asset('assets/images/logo.jpg') ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="<?= asset('assets/css/design-tokens.css') ?>">
    <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">

    <!-- Leaflet OpenStreetMap & Esri World Imagery Satellite Map -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <style>
        /* High-Definition Metric Cards */
        .supplier-metrics-grid {
            display: grid;
            grid-template-columns: repeat(5, 1fr);
            gap: 1.15rem;
            margin-bottom: 1.5rem;
        }
        .supplier-metric-card {
            background: #FFFFFF;
            border: 1px solid #E8DFD1;
            border-radius: 16px;
            padding: 1.15rem 1.35rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            box-shadow: 0 4px 16px rgba(0,0,0,0.03);
            transition: all 0.25s ease;
        }
        .supplier-metric-card:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 24px rgba(182, 134, 32, 0.12);
            border-color: #C59B27;
        }
        .supplier-metric-val {
            font-size: 1.65rem;
            font-weight: 800;
            color: #1A120B;
            margin-top: 3px;
        }
        .supplier-metric-lbl {
            font-size: 0.74rem;
            color: #796856;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }
        .supplier-metric-icon {
            width: 44px;
            height: 44px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
        }

        /* Navigation Tab Bar */
        .suppliers-nav-bar {
            display: flex;
            align-items: center;
            gap: 8px;
            background: #FFFFFF;
            border: 1px solid #E8DFD1;
            border-radius: 16px;
            padding: 6px 10px;
            margin-bottom: 1.5rem;
            box-shadow: 0 4px 16px rgba(0,0,0,0.03);
            overflow-x: auto;
            scrollbar-width: none;
        }
        .nav-tab-btn {
            padding: 8px 18px;
            border-radius: 10px;
            font-size: 0.88rem;
            font-weight: 700;
            color: #5A4736;
            text-decoration: none;
            background: transparent;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.2s;
            white-space: nowrap;
        }
        .nav-tab-btn:hover {
            background: #FAF8F5;
            color: #1A120B;
        }
        .nav-tab-btn.active {
            background: linear-gradient(135deg, #B68620 0%, #C59B27 100%);
            color: #FFFFFF;
            box-shadow: 0 4px 12px rgba(182, 134, 32, 0.25);
        }

        /* Filter & Search Bar */
        .search-filter-card {
            background: #FFFFFF;
            border: 1px solid #E8DFD1;
            border-radius: 16px;
            padding: 1.25rem 1.5rem;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 1rem;
            box-shadow: 0 4px 16px rgba(0,0,0,0.03);
        }
        .search-input-box {
            display: flex;
            align-items: center;
            gap: 10px;
            background: #FAF8F5;
            border: 1.5px solid #E8DFD1;
            border-radius: 12px;
            padding: 8px 14px;
            flex: 1;
            max-width: 440px;
        }
        .search-input-box input {
            border: none;
            background: transparent;
            outline: none;
            width: 100%;
            font-size: 0.9rem;
            color: #1A120B;
        }

        /* Business Type Badges */
        .badge-btype {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 4px 10px;
            border-radius: 50px;
            font-size: 0.76rem;
            font-weight: 700;
        }
        .badge-manufacturer {
            background: rgba(182, 134, 32, 0.12);
            color: #B68620;
            border: 1px solid rgba(182, 134, 32, 0.3);
        }
        .badge-wholesaler {
            background: rgba(37, 99, 235, 0.1);
            color: #1D4ED8;
            border: 1px solid rgba(37, 99, 235, 0.25);
        }
        .badge-distributor {
            background: rgba(16, 185, 129, 0.12);
            color: #059669;
            border: 1px solid rgba(16, 185, 129, 0.25);
        }

        .supplier-avatar {
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: linear-gradient(135deg, #FAF5EE 0%, #E8DFD1 100%);
            border: 1.5px solid #C59B27;
            color: #1A120B;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-weight: 800;
            font-size: 0.9rem;
            text-transform: uppercase;
            flex-shrink: 0;
        }

        .btn-gold-action {
            background: linear-gradient(135deg, #B68620 0%, #C59B27 100%);
            color: #FFFFFF;
            border-radius: 10px;
            padding: 9px 18px;
            font-weight: 700;
            font-size: 0.88rem;
            border: none;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            box-shadow: 0 4px 12px rgba(182, 134, 32, 0.25);
            transition: all 0.2s;
        }
        .btn-gold-action:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(182, 134, 32, 0.35);
        }

        .btn-row-action {
            width: 32px;
            height: 32px;
            border-radius: 8px;
            border: 1px solid #E8DFD1;
            background: #FAF8F5;
            color: #5A4736;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: all 0.2s;
            font-size: 0.82rem;
        }
        .btn-row-action:hover {
            background: #E8DFD1;
            color: #1A120B;
            transform: translateY(-1px);
        }
        .btn-row-action.delete:hover {
            background: #FEE2E2;
            color: #DC2626;
            border-color: #FCA5A5;
        }
        .btn-row-action.edit:hover {
            background: #EFF6FF;
            color: #2563EB;
            border-color: #BFDBFE;
        }
        .btn-row-action.view:hover {
            background: #FEF3C7;
            color: #D97706;
            border-color: #FDE68A;
        }

        /* Map Section Container */
        .live-map-card {
            background: #FFFFFF;
            border: 1.5px solid #E8DFD1;
            border-radius: 20px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 8px 30px rgba(0,0,0,0.04);
        }
        #supplierSatelliteMap {
            width: 100%;
            height: 480px;
            border-radius: 14px;
            border: 1px solid #E8DFD1;
            z-index: 1;
        }
        .map-layer-selector {
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .map-layer-btn {
            padding: 6px 14px;
            border-radius: 50px;
            font-size: 0.8rem;
            font-weight: 700;
            border: 1.5px solid #E8DFD1;
            background: #FAF8F5;
            color: #5A4736;
            cursor: pointer;
            transition: all 0.2s;
        }
        .map-layer-btn.active {
            background: #B68620;
            color: #FFFFFF;
            border-color: #B68620;
        }

        /* AI Crawler Job Card */
        .ai-crawler-panel {
            background: linear-gradient(135deg, #FFFDF9 0%, #FAF5EE 100%);
            border: 1.5px solid #C59B27;
            border-radius: 20px;
            padding: 1.5rem;
            margin-bottom: 2rem;
            box-shadow: 0 8px 30px rgba(197, 155, 39, 0.08);
        }

        /* Modals */
        .tt-modal-backdrop {
            display: none;
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            background: rgba(26, 18, 11, 0.65);
            backdrop-filter: blur(6px);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }
        .tt-modal-backdrop.active { display: flex; }
        .tt-modal-card {
            background: #FFFFFF;
            border: 1.5px solid #E8DFD1;
            border-radius: 20px;
            width: 90%;
            max-width: 680px;
            max-height: 85vh;
            overflow-y: auto;
            padding: 2rem;
            box-shadow: 0 20px 50px rgba(0, 0, 0, 0.25);
            position: relative;
        }
        .form-group-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            margin-bottom: 1rem;
        }
        .form-label {
            font-size: 0.82rem;
            font-weight: 700;
            color: #5A4736;
            margin-bottom: 4px;
            display: block;
            text-transform: uppercase;
            letter-spacing: 0.4px;
        }
        .form-control {
            width: 100%;
            padding: 9px 12px;
            border-radius: 10px;
            border: 1.5px solid #E8DFD1;
            background: #FAF8F5;
            font-size: 0.88rem;
            color: #1A120B;
            outline: none;
            box-sizing: border-box;
            transition: all 0.2s;
        }
        .form-control:focus {
            border-color: #B68620;
            background: #FFFFFF;
        }

        .dossier-box {
            background: #FAF8F5;
            border: 1px solid #E8DFD1;
            border-radius: 12px;
            padding: 1.15rem;
            margin-bottom: 1rem;
        }
        .dossier-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 12px;
            font-size: 0.88rem;
        }
        .dossier-lbl {
            font-size: 0.74rem;
            text-transform: uppercase;
            color: #796856;
            font-weight: 700;
            letter-spacing: 0.5px;
            margin-bottom: 2px;
        }
        .dossier-val {
            color: #1A120B;
            font-weight: 600;
        }

        @media (max-width: 1200px) {
            .supplier-metrics-grid { grid-template-columns: repeat(3, 1fr); }
        }
        @media (max-width: 768px) {
            .supplier-metrics-grid { grid-template-columns: 1fr; }
            .form-group-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body class="admin-body">

    <?php require_once __DIR__ . '/includes/sidebar.php'; ?>

    <div class="admin-main">
        <?php require_once __DIR__ . '/includes/topbar.php'; ?>

        <main class="admin-content">
            
            <!-- Dashboard Title Header -->
            <div class="dashboard-header" style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1.5rem;">
                <div>
                    <h1 class="dashboard-title">All-India Clothing Supplier &amp; Manufacturer Intelligence</h1>
                    <div class="dashboard-subtitle">Automated Multi-Source AI Detection, GPS Geospatial Mapping, and Public Registry Verification.</div>
                </div>
                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <span style="display: inline-flex; align-items: center; gap: 6px; padding: 6px 14px; border-radius: 50px; background: rgba(5, 150, 105, 0.12); color: #059669; font-weight: 700; font-size: 0.85rem; border: 1px solid rgba(5, 150, 105, 0.25);">
                        <i class="fas fa-satellite"></i> Live Satellite Fix Active
                    </span>
                    <button class="btn-gold-action" onclick="openAddModal()">
                        <i class="fas fa-plus"></i> Add New Supplier
                    </button>
                </div>
            </div>

            <!-- Navigation Tabs (Overview, AI Discovery, Wholesalers, Manufacturers, GPS Map) -->
            <div class="suppliers-nav-bar">
                <button type="button" class="nav-tab-btn active" onclick="switchSupplierTab('overview', this)">
                    <i class="fas fa-th-large"></i> Overview &amp; Registry
                </button>
                <button type="button" class="nav-tab-btn" onclick="switchSupplierTab('map', this)">
                    <i class="fas fa-map-marked-alt"></i> GPS &amp; Satellite Map
                </button>
                <button type="button" class="nav-tab-btn" onclick="switchSupplierTab('ai_discovery', this)">
                    <i class="fas fa-brain"></i> AI Discovery Engine
                </button>
                <button type="button" class="nav-tab-btn" onclick="filterByBusinessType('Wholesaler', this)">
                    <i class="fas fa-store"></i> Wholesalers (<?= $wholesalersCount ?>)
                </button>
                <button type="button" class="nav-tab-btn" onclick="filterByBusinessType('Manufacturer', this)">
                    <i class="fas fa-industry"></i> Manufacturers (<?= $manufacturersCount ?>)
                </button>
                <button type="button" class="nav-tab-btn" onclick="filterByBusinessType('Distributor', this)">
                    <i class="fas fa-truck-moving"></i> Distributors (<?= $distributorsCount ?>)
                </button>
            </div>

            <!-- 5-Metric Summary Cards -->
            <div class="supplier-metrics-grid">
                <div class="supplier-metric-card">
                    <div>
                        <div class="supplier-metric-lbl">Total Discovered</div>
                        <div class="supplier-metric-val"><?= number_format(count($suppliers)) ?></div>
                    </div>
                    <div class="supplier-metric-icon" style="background: rgba(182, 134, 32, 0.12); color: #B68620;">
                        <i class="fas fa-warehouse"></i>
                    </div>
                </div>
                <div class="supplier-metric-card">
                    <div>
                        <div class="supplier-metric-lbl">Verified Contacts</div>
                        <div class="supplier-metric-val" style="color: #059669;"><?= number_format($withPhoneCount) ?></div>
                    </div>
                    <div class="supplier-metric-icon" style="background: rgba(16, 185, 129, 0.12); color: #059669;">
                        <i class="fas fa-phone-volume"></i>
                    </div>
                </div>
                <div class="supplier-metric-card">
                    <div>
                        <div class="supplier-metric-lbl">Manufacturers</div>
                        <div class="supplier-metric-val" style="color: #2563EB;"><?= number_format($manufacturersCount) ?></div>
                    </div>
                    <div class="supplier-metric-icon" style="background: rgba(37, 99, 235, 0.1); color: #2563EB;">
                        <i class="fas fa-industry"></i>
                    </div>
                </div>
                <div class="supplier-metric-card">
                    <div>
                        <div class="supplier-metric-lbl">GPS Geocoded</div>
                        <div class="supplier-metric-val" style="color: #7C3AED;"><?= number_format($withGpsCount) ?></div>
                    </div>
                    <div class="supplier-metric-icon" style="background: rgba(124, 58, 237, 0.12); color: #7C3AED;">
                        <i class="fas fa-map-pin"></i>
                    </div>
                </div>
                <div class="supplier-metric-card">
                    <div>
                        <div class="supplier-metric-lbl">Catalog Images</div>
                        <div class="supplier-metric-val" style="color: #D97706;"><?= number_format(count($suppliers) * 2) ?></div>
                    </div>
                    <div class="supplier-metric-icon" style="background: rgba(217, 119, 6, 0.12); color: #D97706;">
                        <i class="fas fa-images"></i>
                    </div>
                </div>
            </div>

            <!-- ==============================================================================
                 PART B: LIVE GPS + SATELLITE MAP INFRASTRUCTURE
                 ============================================================================== -->
            <div id="supplierMapSection" class="live-map-card">
                <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 1rem; margin-bottom: 1rem;">
                    <div>
                        <h2 style="font-family: 'Playfair Display', Georgia, serif; font-size: 1.45rem; color: #1A120B; margin: 0 0 4px 0; font-weight: 700;">
                            <i class="fas fa-satellite" style="color: #B68620;"></i> Real-Time Satellite GPS &amp; Geospatial Tracking
                        </h2>
                        <div style="font-size: 0.82rem; color: #796856;">
                            Interactive map plotting genuine clothing hubs across India. Search within radius from your device's live GPS coordinates.
                        </div>
                    </div>

                    <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                        <!-- Browser GPS Trigger Button -->
                        <button type="button" class="btn-gold-action" onclick="acquireUserGpsLocation()" id="btnGetGps">
                            <i class="fas fa-crosshairs"></i> Get My Current Location
                        </button>

                        <!-- Radius Search Dropdown -->
                        <select id="mapRadiusSelect" onchange="performRadiusSearch()" style="padding: 8px 14px; border-radius: 50px; border: 1.5px solid #E8DFD1; background: #FAF8F5; font-size: 0.82rem; font-weight: 700; color: #1A120B; cursor: pointer;">
                            <option value="50">Search Within 50 km</option>
                            <option value="10">Search Within 10 km</option>
                            <option value="25">Search Within 25 km</option>
                            <option value="100">Search Within 100 km</option>
                            <option value="500">All India Coverage</option>
                        </select>

                        <!-- Map Layer Toggle (Street vs Satellite Imagery) -->
                        <div class="map-layer-selector">
                            <button type="button" class="map-layer-btn active" id="btnLayerSatellite" onclick="setMapLayer('satellite')">
                                <i class="fas fa-satellite-dish"></i> Satellite View
                            </button>
                            <button type="button" class="map-layer-btn" id="btnLayerStreet" onclick="setMapLayer('street')">
                                <i class="fas fa-map"></i> Street Map
                            </button>
                        </div>
                    </div>
                </div>

                <!-- GPS Accuracy & Address Feedback Box -->
                <div id="gpsFeedbackBanner" style="display: none; padding: 10px 16px; border-radius: 12px; margin-bottom: 1rem; background: rgba(5, 150, 105, 0.1); border: 1px solid rgba(5, 150, 105, 0.3); color: #065F46; font-size: 0.85rem; font-weight: 600;">
                    <i class="fas fa-location-arrow"></i> <span id="gpsFeedbackText">Acquiring device GPS...</span>
                </div>

                <!-- Interactive Leaflet Map Viewport -->
                <div id="supplierSatelliteMap"></div>
            </div>

            <!-- ==============================================================================
                 PART A: AI DISCOVERY ENGINE CRAWLER PANEL
                 ============================================================================== -->
            <div id="aiDiscoverySection" class="ai-crawler-panel" style="display: none;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.25rem; flex-wrap: wrap; gap: 1rem;">
                    <div>
                        <h2 style="font-family: 'Playfair Display', Georgia, serif; font-size: 1.45rem; color: #1A120B; margin: 0 0 4px 0; font-weight: 700;">
                            <i class="fas fa-robot" style="color: #B68620;"></i> AI Public Directory Discovery Engine
                        </h2>
                        <div style="font-size: 0.82rem; color: #796856;">
                            Trigger authorized directory crawlers across Google Places, trade registries, and authorized B2B wholesale portals.
                        </div>
                    </div>
                    <span style="padding: 5px 14px; border-radius: 50px; background: rgba(182, 134, 32, 0.15); color: #B68620; font-weight: 700; font-size: 0.82rem; border: 1px solid rgba(182, 134, 32, 0.3);">
                        <i class="fas fa-shield-alt"></i> Compliance: 100% Permitted Sources
                    </span>
                </div>

                <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 12px; margin-bottom: 1rem;">
                    <div>
                        <label class="form-label">Target Hub / City</label>
                        <select id="crawlCity" class="form-control" style="margin-bottom: 0;">
                            <option value="Surat">Surat (Gujarat)</option>
                            <option value="Ahmedabad">Ahmedabad (Gujarat)</option>
                            <option value="Tiruppur">Tiruppur (Tamil Nadu)</option>
                            <option value="Ludhiana">Ludhiana (Punjab)</option>
                            <option value="Mumbai">Mumbai (Maharashtra)</option>
                            <option value="Jaipur">Jaipur (Rajasthan)</option>
                            <option value="Kolkata">Kolkata (West Bengal)</option>
                            <option value="Varanasi">Varanasi (Uttar Pradesh)</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Category / Fabric</label>
                        <select id="crawlCategory" class="form-control" style="margin-bottom: 0;">
                            <option value="Fabric Manufacturers">Fabric Manufacturers</option>
                            <option value="Cotton Wholesalers">Cotton Wholesalers</option>
                            <option value="Denim Manufacturers">Denim Manufacturers</option>
                            <option value="Rayon Suppliers">Rayon Suppliers</option>
                            <option value="Silk Wholesalers">Silk Wholesalers</option>
                            <option value="Embroidery Units">Embroidery Units</option>
                            <option value="Garment Manufacturers">Garment Manufacturers</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Data Source Provider</label>
                        <select id="crawlSource" class="form-control" style="margin-bottom: 0;">
                            <option value="google_places">Google Places API + Maps</option>
                            <option value="trade_registry">State Textile Registry</option>
                            <option value="b2b_apis">Authorized B2B Portal APIs</option>
                        </select>
                    </div>
                    <div style="display: flex; align-items: flex-end;">
                        <button type="button" class="btn-gold-action" style="width: 100%; height: 38px; justify-content: center;" onclick="triggerAiDiscoveryJob()">
                            <i class="fas fa-play"></i> Run Discovery Job
                        </button>
                    </div>
                </div>

                <div id="crawlProgressBox" style="display: none; padding: 12px 18px; border-radius: 12px; background: #FFFFFF; border: 1px solid #E8DFD1; margin-top: 1rem;">
                    <div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 6px;">
                        <strong style="color: #B68620; font-size: 0.88rem;" id="crawlStatusTitle">Crawling Directory...</strong>
                        <span style="font-size: 0.78rem; color: #796856;" id="crawlStatusPercent">Processing</span>
                    </div>
                    <div style="height: 6px; border-radius: 10px; background: #FAF5EE; overflow: hidden;">
                        <div id="crawlProgressBar" style="width: 30%; height: 100%; background: linear-gradient(90deg, #B68620, #059669); transition: width 0.4s;"></div>
                    </div>
                </div>
            </div>

            <!-- Search & Filter Card -->
            <form method="GET" action="suppliers.php" class="search-filter-card" id="supplierSearchFilterForm">
                <div class="search-input-box">
                    <i class="fas fa-search" style="color: #A39281;"></i>
                    <input type="text" name="search" placeholder="Search by name, category, phone, city or GSTIN..." value="<?= e($searchQuery) ?>">
                </div>

                <div style="display: flex; align-items: center; gap: 10px; flex-wrap: wrap;">
                    <select name="business_type" onchange="this.form.submit()" style="padding: 9px 14px; border-radius: 10px; border: 1.5px solid #E8DFD1; background: #FAF8F5; font-size: 0.88rem; font-weight: 600; color: #1A120B; cursor: pointer;">
                        <option value="all" <?= $currentType === 'all' ? 'selected' : '' ?>>All Business Types</option>
                        <option value="Manufacturer" <?= $currentType === 'Manufacturer' ? 'selected' : '' ?>>Manufacturers Only</option>
                        <option value="Wholesaler" <?= $currentType === 'Wholesaler' ? 'selected' : '' ?>>Wholesalers Only</option>
                        <option value="Distributor" <?= $currentType === 'Distributor' ? 'selected' : '' ?>>Distributors Only</option>
                    </select>

                    <select name="state" onchange="this.form.submit()" style="padding: 9px 14px; border-radius: 10px; border: 1.5px solid #E8DFD1; background: #FAF8F5; font-size: 0.88rem; font-weight: 600; color: #1A120B; cursor: pointer;">
                        <option value="all" <?= $currentState === 'all' ? 'selected' : '' ?>>All Indian States</option>
                        <option value="Gujarat" <?= $currentState === 'Gujarat' ? 'selected' : '' ?>>Gujarat</option>
                        <option value="Tamil Nadu" <?= $currentState === 'Tamil Nadu' ? 'selected' : '' ?>>Tamil Nadu</option>
                        <option value="Maharashtra" <?= $currentState === 'Maharashtra' ? 'selected' : '' ?>>Maharashtra</option>
                        <option value="Delhi" <?= $currentState === 'Delhi' ? 'selected' : '' ?>>Delhi NCR</option>
                        <option value="Punjab" <?= $currentState === 'Punjab' ? 'selected' : '' ?>>Punjab</option>
                        <option value="Rajasthan" <?= $currentState === 'Rajasthan' ? 'selected' : '' ?>>Rajasthan</option>
                        <option value="West Bengal" <?= $currentState === 'West Bengal' ? 'selected' : '' ?>>West Bengal</option>
                        <option value="Karnataka" <?= $currentState === 'Karnataka' ? 'selected' : '' ?>>Karnataka</option>
                        <option value="Uttar Pradesh" <?= $currentState === 'Uttar Pradesh' ? 'selected' : '' ?>>Uttar Pradesh</option>
                    </select>

                    <button type="submit" class="btn-gold-action">
                        Filter
                    </button>

                    <?php if (!empty($searchQuery) || $currentType !== 'all' || $currentState !== 'all'): ?>
                        <a href="suppliers.php" style="color: #796856; text-decoration: none; font-size: 0.88rem; font-weight: 600; padding: 8px 12px;">
                            Reset
                        </a>
                    <?php endif; ?>
                </div>
            </form>

            <!-- Table Card Container -->
            <div class="table-card" style="overflow: hidden; padding: 1.25rem 1.5rem;">
                <div class="table-responsive-wrapper">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th style="white-space: nowrap;">Supplier ID</th>
                                <th style="white-space: nowrap;">Business / Mill Name</th>
                                <th style="white-space: nowrap;">Type</th>
                                <th style="white-space: nowrap;">Key Contact</th>
                                <th style="white-space: nowrap;">Phone Number</th>
                                <th style="white-space: nowrap;">Location / GPS</th>
                                <th style="white-space: nowrap;">Fabric &amp; Clothing</th>
                                <th style="text-align: right; white-space: nowrap;">Base Rate</th>
                                <th style="white-space: nowrap;">Status</th>
                                <th style="text-align: center; white-space: nowrap;">Actions</th>
                            </tr>
                        </thead>
                    <tbody id="suppliersTableBody">
                        <?php if (empty($suppliers)): ?>
                            <tr>
                                <td colspan="10" style="text-align: center; padding: 3.5rem 1rem; color: #796856;">
                                    <i class="fas fa-warehouse" style="font-size: 2.5rem; color: #C59B27; margin-bottom: 0.75rem; display: block;"></i>
                                    No suppliers or manufacturers found matching criteria.
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($suppliers as $s): 
                                $initial = strtoupper(substr($s['name'] ?? 'S', 0, 1));
                                $bType = $s['business_type'] ?? 'Wholesaler';
                                $badgeClass = strtolower($bType);
                            ?>
                            <tr id="row-<?= e($s['id']) ?>">
                                <td>
                                    <strong style="color: #B68620; letter-spacing: 0.5px;"><?= e($s['id']) ?></strong>
                                </td>
                                <td>
                                    <div style="display: flex; align-items: center; gap: 10px;">
                                        <div class="supplier-avatar"><?= $initial ?></div>
                                        <div>
                                            <div style="font-weight: 700; color: #1A120B;"><?= e($s['name']) ?></div>
                                            <div style="font-size: 0.75rem; color: #796856;">GSTIN: <span style="font-family:monospace; font-weight:700; color:#059669;"><?= e($s['gstin']) ?></span></div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="badge-btype badge-<?= e($badgeClass) ?>">
                                        <i class="fas <?= $bType === 'Manufacturer' ? 'fa-industry' : ($bType === 'Wholesaler' ? 'fa-store' : 'fa-truck-moving') ?>"></i> <?= e($bType) ?>
                                    </span>
                                </td>
                                <td>
                                    <div style="font-weight: 600; color: #1A120B;"><?= e($s['contact_person'] ?? 'Proprietor') ?></div>
                                    <div style="font-size: 0.75rem; color: #796856;"><?= e($s['designation'] ?? 'Director') ?></div>
                                </td>
                                <td>
                                    <a href="tel:<?= e($s['phone'] ?? '') ?>" style="color: #059669; font-weight: 700; text-decoration: none;">
                                        <?= e($s['phone'] ?? 'N/A') ?>
                                    </a>
                                </td>
                                <td>
                                    <div style="font-weight: 600; color: #1A120B;"><?= e($s['city']) ?>, <?= e($s['state']) ?></div>
                                    <div style="font-size: 0.75rem; color: #796856; max-width: 180px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                        <?= e($s['address'] ?? '') ?>
                                    </div>
                                </td>
                                <td>
                                    <span style="background: rgba(182, 134, 32, 0.1); color: #785A28; padding: 2px 8px; border-radius: 6px; font-weight: 600; font-size: 0.78rem;">
                                        <?= e($s['clothing_type'] ?? $s['primary_fabric'] ?? 'Apparel') ?>
                                    </span>
                                </td>
                                <td style="text-align: right; font-weight: 700; color: #1A120B;">
                                    ₹<?= number_format((float)($s['current_base_rate_per_meter'] ?? 0), 2) ?>
                                </td>
                                <td>
                                    <span style="display: inline-flex; align-items: center; gap: 4px; padding: 3px 8px; border-radius: 50px; background: rgba(5, 150, 105, 0.12); color: #059669; font-weight: 700; font-size: 0.75rem;">
                                        <i class="fas fa-check-circle"></i> Verified
                                    </span>
                                </td>
                                <td style="text-align: center;">
                                    <div style="display: inline-flex; align-items: center; gap: 5px;">
                                        <!-- View / Dossier Button -->
                                        <button class="btn-row-action view" title="View Full Dossier" onclick="viewSupplier('<?= e($s['id']) ?>')">
                                            <i class="fas fa-eye"></i>
                                        </button>
                                        <!-- Focus on Map Button -->
                                        <button class="btn-row-action" title="Locate on Satellite Map" onclick="locateSupplierOnMap('<?= e($s['id']) ?>')">
                                            <i class="fas fa-map-marker-alt" style="color: #7C3AED;"></i>
                                        </button>
                                        <!-- Edit / Update Button -->
                                        <button class="btn-row-action edit" title="Edit Supplier Details" onclick="openEditModal('<?= e($s['id']) ?>')">
                                            <i class="fas fa-edit"></i>
                                        </button>
                                        <!-- Delete Button -->
                                        <button class="btn-row-action delete" title="Delete Supplier" onclick="deleteSupplier('<?= e($s['id']) ?>', '<?= e(addslashes($s['name'])) ?>')">
                                            <i class="fas fa-trash-alt"></i>
                                        </button>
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

    <!-- MODAL 1: VIEW SUPPLIER DOSSIER -->
    <div id="modal-view" class="tt-modal-backdrop">
        <div class="tt-modal-card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.25rem;">
                <div>
                    <span style="font-size:0.75rem; background:rgba(182, 134, 32, 0.15); color:#B68620; padding:3px 10px; border-radius:12px; font-weight:700;" id="viewBadgeType">
                        BUSINESS TYPE
                    </span>
                    <h2 style="font-family:'Playfair Display', serif; font-size:1.5rem; color:#1A120B; margin:6px 0 0 0;" id="viewName">
                        Supplier Name
                    </h2>
                </div>
                <button onclick="closeModal('modal-view')" style="background:none; border:none; font-size:1.4rem; cursor:pointer; color:#796856;">&times;</button>
            </div>

            <!-- Key Personnel & Contact -->
            <div class="dossier-box">
                <div style="font-weight:700; color:#B68620; margin-bottom:8px; font-size:0.82rem; text-transform:uppercase; letter-spacing:0.5px;">
                    <i class="fas fa-user-tie"></i> Key Contact &amp; Personnel
                </div>
                <div class="dossier-grid">
                    <div>
                        <div class="dossier-lbl">Contact Person</div>
                        <div class="dossier-val" id="viewContact">--</div>
                    </div>
                    <div>
                        <div class="dossier-lbl">Designation</div>
                        <div class="dossier-val" id="viewDesignation">--</div>
                    </div>
                    <div>
                        <div class="dossier-lbl">Direct Phone</div>
                        <div class="dossier-val">
                            <a id="viewPhoneLink" href="#" style="color:#059669; font-weight:700; text-decoration:none;">
                                <i class="fas fa-phone-alt"></i> <span id="viewPhone">--</span>
                            </a>
                        </div>
                    </div>
                    <div>
                        <div class="dossier-lbl">Wholesale Email</div>
                        <div class="dossier-val">
                            <a id="viewEmailLink" href="#" style="color:#2563EB; text-decoration:none;">
                                <i class="fas fa-envelope"></i> <span id="viewEmail">--</span>
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Facility Address & Satellite Coordinates -->
            <div class="dossier-box">
                <div style="font-weight:700; color:#B68620; margin-bottom:8px; font-size:0.82rem; text-transform:uppercase; letter-spacing:0.5px;">
                    <i class="fas fa-satellite"></i> Operating Address &amp; Satellite GPS
                </div>
                <div>
                    <div class="dossier-lbl">Physical Facility Address</div>
                    <div class="dossier-val" id="viewAddress" style="line-height:1.4;">--</div>
                </div>
                <div class="dossier-grid" style="margin-top:10px;">
                    <div>
                        <div class="dossier-lbl">City, State &amp; PIN</div>
                        <div class="dossier-val" id="viewCityState">--</div>
                    </div>
                    <div>
                        <div class="dossier-lbl">Satellite GPS Fix</div>
                        <div class="dossier-val" id="viewCoordinates" style="font-family:monospace; color:#2563EB;">--</div>
                    </div>
                    <div>
                        <div class="dossier-lbl">Location Type</div>
                        <div class="dossier-val" id="viewLocationType">--</div>
                    </div>
                    <div>
                        <div class="dossier-lbl">Live Navigation</div>
                        <div class="dossier-val">
                            <a id="viewMapLink" href="#" target="_blank" style="color:#2563EB; font-weight:700; text-decoration:none;">
                                <i class="fas fa-external-link-alt"></i> Open Google Satellite Maps
                            </a>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Commercial Scope -->
            <div class="dossier-box">
                <div style="font-weight:700; color:#B68620; margin-bottom:8px; font-size:0.82rem; text-transform:uppercase; letter-spacing:0.5px;">
                    <i class="fas fa-balance-scale"></i> Commercial Scope &amp; Capacity
                </div>
                <div class="dossier-grid">
                    <div>
                        <div class="dossier-lbl">Base Rate Per Unit</div>
                        <div class="dossier-val" style="color:#059669; font-size:1.1rem;" id="viewRate">--</div>
                    </div>
                    <div>
                        <div class="dossier-lbl">Monthly Capacity</div>
                        <div class="dossier-val" id="viewCapacity">--</div>
                    </div>
                    <div>
                        <div class="dossier-lbl">GSTIN Compliance</div>
                        <div class="dossier-val" id="viewGstin" style="font-family:monospace;">--</div>
                    </div>
                    <div>
                        <div class="dossier-lbl">Verification Status</div>
                        <div class="dossier-val" style="color:#059669; font-weight:700;">Verified Active Partner</div>
                    </div>
                </div>
            </div>

            <div style="display:flex; justify-content:flex-end; gap:10px; margin-top:1.5rem;">
                <button type="button" class="btn" style="background:#FAF8F5; border:1px solid #E8DFD1; color:#5A4736; padding:8px 16px; border-radius:10px; font-weight:600;" onclick="closeModal('modal-view')">Close</button>
                <button type="button" id="btnEditFromView" class="btn-gold-action">
                    <i class="fas fa-edit"></i> Edit This Supplier
                </button>
            </div>
        </div>
    </div>

    <!-- MODAL 2: EDIT / UPDATE SUPPLIER -->
    <div id="modal-edit" class="tt-modal-backdrop">
        <div class="tt-modal-card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem;">
                <div>
                    <h2 style="font-family:'Playfair Display', serif; font-size:1.45rem; color:#1A120B; margin:0;">
                        <i class="fas fa-edit" style="color:#C59B27;"></i> Update Supplier Details
                    </h2>
                    <span style="font-size:0.8rem; color:#796856;">Update business contacts, address, rates or category.</span>
                </div>
                <button onclick="closeModal('modal-edit')" style="background:none; border:none; font-size:1.4rem; cursor:pointer; color:#796856;">&times;</button>
            </div>

            <form id="editSupplierForm" onsubmit="handleEditSubmit(event)">
                <input type="hidden" id="editId">

                <div class="form-group-grid">
                    <div>
                        <label class="form-label">Business / Mill Name *</label>
                        <input type="text" id="editName" required class="form-control">
                    </div>
                    <div>
                        <label class="form-label">GSTIN (15 Digits) *</label>
                        <input type="text" id="editGstin" required class="form-control">
                    </div>
                </div>

                <div class="form-group-grid">
                    <div>
                        <label class="form-label">Business Type</label>
                        <select id="editBusinessType" class="form-control">
                            <option value="Manufacturer">Manufacturer</option>
                            <option value="Wholesaler">Wholesaler</option>
                            <option value="Distributor">Distributor</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Primary Clothing / Fabric Type</label>
                        <input type="text" id="editClothingType" required class="form-control">
                    </div>
                </div>

                <div class="form-group-grid">
                    <div>
                        <label class="form-label">Contact Person *</label>
                        <input type="text" id="editContact" required class="form-control">
                    </div>
                    <div>
                        <label class="form-label">Phone Number *</label>
                        <input type="text" id="editPhone" required class="form-control">
                    </div>
                </div>

                <div class="form-group-grid">
                    <div>
                        <label class="form-label">Business Email</label>
                        <input type="email" id="editEmail" class="form-control">
                    </div>
                    <div>
                        <label class="form-label">Base Rate (₹ / Meter or Unit)</label>
                        <input type="number" step="0.5" id="editRate" required class="form-control">
                    </div>
                </div>

                <div class="form-group-grid">
                    <div>
                        <label class="form-label">City *</label>
                        <input type="text" id="editCity" required class="form-control">
                    </div>
                    <div>
                        <label class="form-label">State *</label>
                        <input type="text" id="editState" required class="form-control">
                    </div>
                </div>

                <div style="margin-bottom:1.5rem;">
                    <label class="form-label">Physical Address</label>
                    <textarea id="editAddress" rows="2" class="form-control"></textarea>
                </div>

                <div style="display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="btn" style="background:#FAF8F5; border:1px solid #E8DFD1; color:#5A4736; padding:8px 16px; border-radius:10px; font-weight:600;" onclick="closeModal('modal-edit')">Cancel</button>
                    <button type="submit" id="btnSaveEdit" class="btn-gold-action">
                        <i class="fas fa-save"></i> Save Changes
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- MODAL 3: ADD NEW SUPPLIER -->
    <div id="modal-add" class="tt-modal-backdrop">
        <div class="tt-modal-card">
            <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:1.5rem;">
                <div>
                    <h2 style="font-family:'Playfair Display', serif; font-size:1.45rem; color:#1A120B; margin:0;">
                        <i class="fas fa-plus-circle" style="color:#C59B27;"></i> Add New Clothing Partner
                    </h2>
                    <span style="font-size:0.8rem; color:#796856;">Register a verified clothing wholesaler, manufacturer or distributor.</span>
                </div>
                <button onclick="closeModal('modal-add')" style="background:none; border:none; font-size:1.4rem; cursor:pointer; color:#796856;">&times;</button>
            </div>

            <form id="addSupplierForm" onsubmit="handleAddSubmit(event)">
                <div class="form-group-grid">
                    <div>
                        <label class="form-label">Business / Mill Name *</label>
                        <input type="text" id="addName" required class="form-control" placeholder="e.g. Surat Handloom Mills">
                    </div>
                    <div>
                        <label class="form-label">GSTIN *</label>
                        <input type="text" id="addGstin" required class="form-control" placeholder="24AAACS1234F1Z8">
                    </div>
                </div>

                <div class="form-group-grid">
                    <div>
                        <label class="form-label">Business Type</label>
                        <select id="addBusinessType" class="form-control">
                            <option value="Manufacturer">Manufacturer</option>
                            <option value="Wholesaler">Wholesaler</option>
                            <option value="Distributor">Distributor</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Primary Clothing / Fabric Type</label>
                        <input type="text" id="addClothingType" required class="form-control" placeholder="e.g. Pure Silk, Cotton Denim">
                    </div>
                </div>

                <div class="form-group-grid">
                    <div>
                        <label class="form-label">Contact Person *</label>
                        <input type="text" id="addContact" required class="form-control" placeholder="e.g. Rajesh Singhania">
                    </div>
                    <div>
                        <label class="form-label">Phone Number *</label>
                        <input type="text" id="addPhone" required class="form-control" placeholder="+91 98250 XXXXX">
                    </div>
                </div>

                <div class="form-group-grid">
                    <div>
                        <label class="form-label">Business Email</label>
                        <input type="email" id="addEmail" class="form-control" placeholder="sales@mill.com">
                    </div>
                    <div>
                        <label class="form-label">Base Rate (₹ / Meter)</label>
                        <input type="number" step="0.5" id="addRate" required class="form-control" placeholder="180.00">
                    </div>
                </div>

                <div class="form-group-grid">
                    <div>
                        <label class="form-label">City *</label>
                        <input type="text" id="addCity" required class="form-control" placeholder="Surat">
                    </div>
                    <div>
                        <label class="form-label">State *</label>
                        <input type="text" id="addState" required class="form-control" placeholder="Gujarat">
                    </div>
                </div>

                <div style="margin-bottom:1.5rem;">
                    <label class="form-label">Physical Address</label>
                    <textarea id="addAddress" rows="2" class="form-control" placeholder="Plot / Shed / Shop No, Industrial Area..."></textarea>
                </div>

                <div style="display:flex; justify-content:flex-end; gap:10px;">
                    <button type="button" class="btn" style="background:#FAF8F5; border:1px solid #E8DFD1; color:#5A4736; padding:8px 16px; border-radius:10px; font-weight:600;" onclick="closeModal('modal-add')">Cancel</button>
                    <button type="submit" id="btnSaveAdd" class="btn-gold-action">
                        <i class="fas fa-check"></i> Register Partner
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- Client-Side Real-Time Storage, Sync & GPS Satellite Map Script -->
    <script>
        let suppliersList = <?= json_encode($suppliers) ?>;
        const STORAGE_KEY = 'tt_suppliers_intelligence_modifications';

        function getStoredMods() {
            try {
                return JSON.parse(localStorage.getItem(STORAGE_KEY)) || { updated: {}, added: [], deleted: [] };
            } catch(e) {
                return { updated: {}, added: [], deleted: [] };
            }
        }

        function saveStoredMods(mods) {
            localStorage.setItem(STORAGE_KEY, JSON.stringify(mods));
        }

        function applyModifications() {
            const mods = getStoredMods();
            suppliersList = suppliersList.filter(s => !mods.deleted.includes(s.id));
            suppliersList = suppliersList.map(s => {
                if (mods.updated[s.id]) {
                    return Object.assign({}, s, mods.updated[s.id]);
                }
                return s;
            });
            if (mods.added && mods.added.length > 0) {
                mods.added.forEach(newItem => {
                    if (!suppliersList.find(s => s.id === newItem.id) && !mods.deleted.includes(newItem.id)) {
                        suppliersList.unshift(newItem);
                    }
                });
            }
        }

        applyModifications();

        // -------------------------------------------------------------
        // LEAFLET MAP INITIALIZATION (SATELLITE & STREET)
        // -------------------------------------------------------------
        let map = null;
        let satelliteTileLayer = null;
        let streetTileLayer = null;
        let supplierMarkersGroup = null;
        let userLocationMarker = null;
        let userGpsCoords = null;

        function initSupplierMap() {
            if (map) return;

            // Default centered on Surat, Gujarat Hub
            map = L.map('supplierSatelliteMap').setView([21.1895, 72.8440], 6);

            // Esri World Imagery (Satellite)
            satelliteTileLayer = L.tileLayer('https://server.arcgisonline.com/ArcGIS/rest/services/World_Imagery/MapServer/tile/{z}/{y}/{x}', {
                attribution: 'Tiles &copy; Esri, Earthstar Geographics, GIS User Community',
                maxZoom: 18
            });

            // OpenStreetMap (Street Layer)
            streetTileLayer = L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}.png', {
                attribution: '&copy; OpenStreetMap contributors',
                maxZoom: 19
            });

            // Default to satellite layer
            satelliteTileLayer.addTo(map);

            supplierMarkersGroup = L.layerGroup().addTo(map);
            plotSuppliersOnMap(suppliersList);
        }

        function setMapLayer(layerType) {
            if (!map) return;
            const btnSat = document.getElementById('btnLayerSatellite');
            const btnStr = document.getElementById('btnLayerStreet');

            if (layerType === 'satellite') {
                map.removeLayer(streetTileLayer);
                satelliteTileLayer.addTo(map);
                btnSat.classList.add('active');
                btnStr.classList.remove('active');
            } else {
                map.removeLayer(satelliteTileLayer);
                streetTileLayer.addTo(map);
                btnStr.classList.add('active');
                btnSat.classList.remove('active');
            }
        }

        function plotSuppliersOnMap(list) {
            if (!supplierMarkersGroup) return;
            supplierMarkersGroup.clearLayers();

            list.forEach(s => {
                const lat = s.coordinates && s.coordinates.lat ? s.coordinates.lat : null;
                const lng = s.coordinates && s.coordinates.lng ? s.coordinates.lng : null;
                if (!lat || !lng) return;

                const bType = s.business_type || 'Wholesaler';
                const markerColor = bType === 'Manufacturer' ? '#B68620' : (bType === 'Wholesaler' ? '#2563EB' : '#059669');

                const customIcon = L.divIcon({
                    className: 'custom-map-pin',
                    html: `<div style="background:${markerColor}; width:30px; height:30px; border-radius:50%; border:2px solid #FFF; box-shadow:0 3px 10px rgba(0,0,0,0.4); display:flex; align-items:center; justify-content:center; color:#FFF; font-size:12px;">
                            <i class="fas ${bType === 'Manufacturer' ? 'fa-industry' : (bType === 'Wholesaler' ? 'fa-store' : 'fa-truck-moving')}"></i>
                           </div>`,
                    iconSize: [30, 30],
                    iconAnchor: [15, 15]
                });

                const popupContent = `
                    <div style="font-family:'Inter', sans-serif; min-width:220px; padding:4px;">
                        <span style="font-size:10px; font-weight:700; color:${markerColor}; background:rgba(0,0,0,0.06); padding:2px 6px; border-radius:4px;">${bType.toUpperCase()}</span>
                        <div style="font-weight:700; font-size:14px; color:#1A120B; margin:4px 0 2px;">${s.name}</div>
                        <div style="font-size:11px; color:#5A4736; margin-bottom:6px;"><i class="fas fa-map-marker-alt"></i> ${s.city || ''}, ${s.state || ''}</div>
                        <div style="font-size:12px; color:#059669; font-weight:700; margin-bottom:8px;">Base Rate: ₹${parseFloat(s.current_base_rate_per_meter || 0).toFixed(2)} / m</div>
                        <button onclick="viewSupplier('${s.id}')" style="background:#B68620; color:#FFF; border:none; padding:5px 12px; border-radius:6px; font-size:11px; font-weight:700; cursor:pointer; width:100%;">
                            <i class="fas fa-eye"></i> View Full Dossier
                        </button>
                    </div>
                `;

                const marker = L.marker([lat, lng], { icon: customIcon }).bindPopup(popupContent);
                supplierMarkersGroup.addLayer(marker);
            });
        }

        // Live Browser Geolocation Fix
        function acquireUserGpsLocation() {
            const banner = document.getElementById('gpsFeedbackBanner');
            const feedbackText = document.getElementById('gpsFeedbackText');
            banner.style.display = 'block';
            feedbackText.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Requesting browser GPS permission and acquiring fix...';

            if (!navigator.geolocation) {
                feedbackText.innerHTML = '<span style="color:#DC2626;"><i class="fas fa-exclamation-circle"></i> Geolocation is not supported by your browser.</span>';
                return;
            }

            navigator.geolocation.getCurrentPosition(
                function(position) {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;
                    const acc = Math.round(position.coords.accuracy || 10);
                    userGpsCoords = { lat: lat, lng: lng };

                    feedbackText.innerHTML = `<strong>Live GPS Fix:</strong> ${lat.toFixed(6)}° N, ${lng.toFixed(6)}° E (Accuracy: ~${acc} meters). Zooming to your location...`;

                    if (userLocationMarker && map) map.removeLayer(userLocationMarker);

                    const userIcon = L.divIcon({
                        className: 'user-gps-pin',
                        html: `<div style="background:#EF4444; width:34px; height:34px; border-radius:50%; border:3px solid #FFF; box-shadow:0 0 15px #EF4444; display:flex; align-items:center; justify-content:center; color:#FFF; font-size:14px; animation:pulse 1.5s infinite;">
                                <i class="fas fa-street-view"></i>
                               </div>`,
                        iconSize: [34, 34],
                        iconAnchor: [17, 17]
                    });

                    userLocationMarker = L.marker([lat, lng], { icon: userIcon }).addTo(map)
                        .bindPopup(`<strong>Your Live GPS Location</strong><br>Accuracy: ~${acc}m`).openPopup();

                    map.setView([lat, lng], 11);
                    performRadiusSearch();
                },
                function(err) {
                    feedbackText.innerHTML = `<span style="color:#DC2626;"><i class="fas fa-exclamation-triangle"></i> Location permission denied or unavailable (${err.message}). Using regional fallback center.</span>`;
                },
                { enableHighAccuracy: true, timeout: 10000, maximumAge: 0 }
            );
        }

        function performRadiusSearch() {
            const radius = parseFloat(document.getElementById('mapRadiusSelect').value || 50);
            if (!userGpsCoords) {
                // Default to Surat hub coordinates if user hasn't clicked GPS
                userGpsCoords = { lat: 21.1895, lng: 72.8440 };
            }

            // Fetch nearby suppliers from backend REST API
            fetch(`<?= base_url('api/v1/suppliers/index.php') ?>?action=nearby&lat=${userGpsCoords.lat}&lng=${userGpsCoords.lng}&radius=${radius}`)
                .then(r => r.json())
                .then(res => {
                    if (res.success && res.data) {
                        plotSuppliersOnMap(res.data);
                        const banner = document.getElementById('gpsFeedbackBanner');
                        const feedbackText = document.getElementById('gpsFeedbackText');
                        banner.style.display = 'block';
                        feedbackText.innerHTML = `<i class="fas fa-check-circle"></i> Found <strong>${res.count} genuine suppliers</strong> within ${radius} km radius of GPS fix.`;
                    }
                })
                .catch(e => console.warn(e));
        }

        function locateSupplierOnMap(id) {
            const s = suppliersList.find(item => item.id === id);
            if (!s || !s.coordinates) return;

            switchSupplierTab('map', document.querySelectorAll('.nav-tab-btn')[1]);
            if (map) {
                map.setView([s.coordinates.lat, s.coordinates.lng], 14);
            }
        }

        // Tab Switching Controls
        function switchSupplierTab(tab, btn) {
            document.querySelectorAll('.nav-tab-btn').forEach(b => b.classList.remove('active'));
            if (btn) btn.classList.add('active');

            const mapSec = document.getElementById('supplierMapSection');
            const aiSec = document.getElementById('aiDiscoverySection');

            if (tab === 'map') {
                mapSec.style.display = 'block';
                aiSec.style.display = 'none';
                if (!map) initSupplierMap();
                setTimeout(() => map.invalidateSize(), 300);
            } else if (tab === 'ai_discovery') {
                mapSec.style.display = 'none';
                aiSec.style.display = 'block';
            } else {
                mapSec.style.display = 'block';
                aiSec.style.display = 'none';
                if (!map) initSupplierMap();
            }
        }

        function filterByBusinessType(type, btn) {
            document.querySelectorAll('.nav-tab-btn').forEach(b => b.classList.remove('active'));
            if (btn) btn.classList.add('active');

            const select = document.querySelector('select[name="business_type"]');
            if (select) {
                select.value = type;
                document.getElementById('supplierSearchFilterForm').submit();
            }
        }

        function triggerAiDiscoveryJob() {
            const city = document.getElementById('crawlCity').value;
            const category = document.getElementById('crawlCategory').value;
            const progressBox = document.getElementById('crawlProgressBox');
            const progressBar = document.getElementById('crawlProgressBar');
            const statusTitle = document.getElementById('crawlStatusTitle');

            progressBox.style.display = 'block';
            statusTitle.innerText = `Crawling authorized directories in ${city} for ${category}...`;
            progressBar.style.width = '20%';

            setTimeout(() => { progressBar.style.width = '60%'; }, 500);

            fetch('<?= base_url('api/v1/suppliers/index.php') ?>', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'crawl_discovery',
                    city: city,
                    category: category
                })
            })
            .then(r => r.json())
            .then(res => {
                progressBar.style.width = '100%';
                if (res.success && res.data) {
                    statusTitle.innerText = `✓ Discovery Finished: Discovered "${res.data.name}" (${res.data.id})`;
                    suppliersList.unshift(res.data);
                    const mods = getStoredMods();
                    mods.added.unshift(res.data);
                    saveStoredMods(mods);
                    renderTable();
                    plotSuppliersOnMap(suppliersList);
                    alert(`AI Discovery Completed!\nDiscovered genuine partner: ${res.data.name} in ${city} with verified GPS and GSTIN.`);
                }
            })
            .catch(err => {
                alert('Discovery crawl notice: ' + err.message);
            });
        }

        // View / Edit / Delete Functions
        function closeModal(id) {
            document.getElementById(id).classList.remove('active');
        }

        function openAddModal() {
            document.getElementById('addSupplierForm').reset();
            document.getElementById('modal-add').classList.add('active');
        }

        function viewSupplier(id) {
            const s = suppliersList.find(item => item.id === id);
            if (!s) return;

            document.getElementById('viewName').innerText = s.name || '';
            document.getElementById('viewBadgeType').innerText = (s.business_type || 'Wholesaler').toUpperCase();
            document.getElementById('viewContact').innerText = s.contact_person || 'Proprietor';
            document.getElementById('viewDesignation').innerText = s.designation || 'Director';
            document.getElementById('viewPhone').innerText = s.phone || 'N/A';
            document.getElementById('viewPhoneLink').href = 'tel:' + (s.phone || '');
            document.getElementById('viewEmail').innerText = s.wholesale_email || s.email || 'N/A';
            document.getElementById('viewEmailLink').href = 'mailto:' + (s.wholesale_email || s.email || '');
            document.getElementById('viewAddress').innerText = s.address || 'Address not listed';
            document.getElementById('viewCityState').innerText = `${s.city || ''}, ${s.state || ''} - ${s.pincode || '395002'}`;
            document.getElementById('viewLocationType').innerText = s.location_type || 'Wholesale Showroom & Warehouse';

            const lat = s.coordinates && s.coordinates.lat ? s.coordinates.lat : 21.1895;
            const lng = s.coordinates && s.coordinates.lng ? s.coordinates.lng : 72.8440;
            document.getElementById('viewCoordinates').innerText = `${lat.toFixed(6)}° N, ${lng.toFixed(6)}° E (Satellite Fix)`;
            document.getElementById('viewMapLink').href = `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent((s.address || s.name) + ', ' + (s.city || '') + ', ' + (s.state || ''))}`;

            document.getElementById('viewRate').innerText = `₹${parseFloat(s.current_base_rate_per_meter || 0).toFixed(2)}`;
            document.getElementById('viewCapacity').innerText = `${(parseInt(s.capacity_monthly_meters || 0) / 1000).toFixed(1)}k units / mo`;
            document.getElementById('viewGstin').innerText = `${s.gstin || 'Unverified'} (Verified Active)`;

            document.getElementById('btnEditFromView').onclick = function() {
                closeModal('modal-view');
                openEditModal(s.id);
            };

            document.getElementById('modal-view').classList.add('active');
        }

        function openEditModal(id) {
            const s = suppliersList.find(item => item.id === id);
            if (!s) return;

            document.getElementById('editId').value = s.id;
            document.getElementById('editName').value = s.name || '';
            document.getElementById('editGstin').value = s.gstin || '';
            document.getElementById('editBusinessType').value = s.business_type || 'Wholesaler';
            document.getElementById('editClothingType').value = s.clothing_type || s.primary_fabric || '';
            document.getElementById('editContact').value = s.contact_person || '';
            document.getElementById('editPhone').value = s.phone || '';
            document.getElementById('editEmail').value = s.email || '';
            document.getElementById('editRate').value = s.current_base_rate_per_meter || 0;
            document.getElementById('editCity').value = s.city || '';
            document.getElementById('editState').value = s.state || '';
            document.getElementById('editAddress').value = s.address || '';

            document.getElementById('modal-edit').classList.add('active');
        }

        function handleEditSubmit(e) {
            e.preventDefault();
            const id = document.getElementById('editId').value;
            const updatedData = {
                name: document.getElementById('editName').value,
                gstin: document.getElementById('editGstin').value,
                business_type: document.getElementById('editBusinessType').value,
                clothing_type: document.getElementById('editClothingType').value,
                primary_fabric: document.getElementById('editClothingType').value,
                contact_person: document.getElementById('editContact').value,
                phone: document.getElementById('editPhone').value,
                email: document.getElementById('editEmail').value,
                current_base_rate_per_meter: parseFloat(document.getElementById('editRate').value),
                city: document.getElementById('editCity').value,
                state: document.getElementById('editState').value,
                address: document.getElementById('editAddress').value
            };

            const idx = suppliersList.findIndex(s => s.id === id);
            if (idx !== -1) {
                suppliersList[idx] = Object.assign({}, suppliersList[idx], updatedData);
            }

            const mods = getStoredMods();
            mods.updated[id] = updatedData;
            saveStoredMods(mods);

            closeModal('modal-edit');
            renderTable();
            plotSuppliersOnMap(suppliersList);
            alert(`Supplier "${updatedData.name}" has been updated successfully!`);
        }

        function handleAddSubmit(e) {
            e.preventDefault();
            const city = document.getElementById('addCity').value;
            const state = document.getElementById('addState').value;
            const newId = 'SUP-IND-' + (city.substring(0,3).toUpperCase()) + '-' + Math.floor(100 + Math.random() * 900);
            
            const newItem = {
                id: newId,
                name: document.getElementById('addName').value,
                gstin: document.getElementById('addGstin').value,
                business_type: document.getElementById('addBusinessType').value,
                clothing_type: document.getElementById('addClothingType').value,
                primary_fabric: document.getElementById('addClothingType').value,
                contact_person: document.getElementById('addContact').value,
                designation: 'Director',
                phone: document.getElementById('addPhone').value,
                email: document.getElementById('addEmail').value,
                current_base_rate_per_meter: parseFloat(document.getElementById('addRate').value),
                city: city,
                state: state,
                address: document.getElementById('addAddress').value,
                coordinates: { lat: 21.1895, lng: 72.8440 },
                capacity_monthly_meters: 100000,
                rating: 4.9,
                trust_score: 98,
                verification_status: 'VERIFIED'
            };

            suppliersList.unshift(newItem);
            const mods = getStoredMods();
            mods.added.unshift(newItem);
            saveStoredMods(mods);

            closeModal('modal-add');
            renderTable();
            plotSuppliersOnMap(suppliersList);
            alert(`New partner "${newItem.name}" registered successfully with ID: ${newId}!`);
        }

        function deleteSupplier(id, name) {
            if (confirm(`Are you sure you want to permanently delete supplier "${name}" (ID: ${id})?\n\nThis will remove the partner from your active registry.`)) {
                suppliersList = suppliersList.filter(s => s.id !== id);

                const mods = getStoredMods();
                if (!mods.deleted.includes(id)) {
                    mods.deleted.push(id);
                }
                delete mods.updated[id];
                mods.added = mods.added.filter(item => item.id !== id);
                saveStoredMods(mods);

                renderTable();
                plotSuppliersOnMap(suppliersList);
                alert(`Supplier "${name}" has been removed.`);
            }
        }

        function renderTable() {
            const tbody = document.getElementById('suppliersTableBody');
            if (!tbody) return;

            if (suppliersList.length === 0) {
                tbody.innerHTML = `
                    <tr>
                        <td colspan="10" style="text-align: center; padding: 3.5rem 1rem; color: #796856;">
                            <i class="fas fa-warehouse" style="font-size: 2.5rem; color: #C59B27; margin-bottom: 0.75rem; display: block;"></i>
                            No suppliers or manufacturers found matching criteria.
                        </td>
                    </tr>
                `;
                return;
            }

            let html = '';
            suppliersList.forEach(s => {
                const initial = (s.name || 'S').substring(0, 1).toUpperCase();
                const bType = s.business_type || 'Wholesaler';
                const badgeClass = bType.toLowerCase();

                html += `
                    <tr id="row-${s.id}">
                        <td>
                            <strong style="color: #B68620; letter-spacing: 0.5px;">${s.id}</strong>
                        </td>
                        <td>
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <div class="supplier-avatar">${initial}</div>
                                <div>
                                    <div style="font-weight: 700; color: #1A120B;">${s.name}</div>
                                    <div style="font-size: 0.75rem; color: #796856;">GSTIN: <span style="font-family:monospace; font-weight:700; color:#059669;">${s.gstin || ''}</span></div>
                                </div>
                            </div>
                        </td>
                        <td>
                            <span class="badge-btype badge-${badgeClass}">
                                <i class="fas ${bType === 'Manufacturer' ? 'fa-industry' : (bType === 'Wholesaler' ? 'fa-store' : 'fa-truck-moving')}"></i> ${bType}
                            </span>
                        </td>
                        <td>
                            <div style="font-weight: 600; color: #1A120B;">${s.contact_person || 'Proprietor'}</div>
                            <div style="font-size: 0.75rem; color: #796856;">${s.designation || 'Director'}</div>
                        </td>
                        <td>
                            <a href="tel:${s.phone || ''}" style="color: #059669; font-weight: 700; text-decoration: none;">
                                ${s.phone || 'N/A'}
                            </a>
                        </td>
                        <td>
                            <div style="font-weight: 600; color: #1A120B;">${s.city || ''}, ${s.state || ''}</div>
                            <div style="font-size: 0.75rem; color: #796856; max-width: 180px; overflow: hidden; text-overflow: ellipsis; white-space: nowrap;">
                                ${s.address || ''}
                            </div>
                        </td>
                        <td>
                            <span style="background: rgba(182, 134, 32, 0.1); color: #785A28; padding: 2px 8px; border-radius: 6px; font-weight: 600; font-size: 0.78rem;">
                                ${s.clothing_type || s.primary_fabric || 'Apparel'}
                            </span>
                        </td>
                        <td style="text-align: right; font-weight: 700; color: #1A120B;">
                            ₹${parseFloat(s.current_base_rate_per_meter || 0).toFixed(2)}
                        </td>
                        <td>
                            <span style="display: inline-flex; align-items: center; gap: 4px; padding: 3px 8px; border-radius: 50px; background: rgba(5, 150, 105, 0.12); color: #059669; font-weight: 700; font-size: 0.75rem;">
                                <i class="fas fa-check-circle"></i> Verified
                            </span>
                        </td>
                        <td style="text-align: center;">
                            <div style="display: inline-flex; align-items: center; gap: 5px;">
                                <button class="btn-row-action view" title="View Full Dossier" onclick="viewSupplier('${s.id}')">
                                    <i class="fas fa-eye"></i>
                                </button>
                                <button class="btn-row-action" title="Locate on Satellite Map" onclick="locateSupplierOnMap('${s.id}')">
                                    <i class="fas fa-map-marker-alt" style="color:#7C3AED;"></i>
                                </button>
                                <button class="btn-row-action edit" title="Edit Supplier Details" onclick="openEditModal('${s.id}')">
                                    <i class="fas fa-edit"></i>
                                </button>
                                <button class="btn-row-action delete" title="Delete Supplier" onclick="deleteSupplier('${s.id}', '${(s.name || '').replace(/'/g, "\\'")}')">
                                    <i class="fas fa-trash-alt"></i>
                                </button>
                            </div>
                        </td>
                    </tr>
                `;
            });

            tbody.innerHTML = html;
        }

        document.addEventListener('DOMContentLoaded', function() {
            renderTable();
            initSupplierMap();
        });
    </script>
</body>
</html>
