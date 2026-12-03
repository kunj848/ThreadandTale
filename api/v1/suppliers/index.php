<?php
// ==============================================================================
// Thread & Tale - Multi-Source Gujarat Textile Supplier API
// Handles:
//  1. GET    - Fetch suppliers with filter (engine, city, status, AI search query)
//  2. POST   - Action: 'crawl_discovery' (Engine 1)
//  3. POST   - Action: 'direct_register' (Engine 2)
//  4. POST   - Action: 'ai_search' / 'ai_forecast' (Engine 3)
// ==============================================================================

header('Content-Type: application/json; charset=utf-8');

require_once dirname(__DIR__, 3) . '/config/app.php';
require_once dirname(__DIR__, 3) . '/config/rbac.php';
require_once dirname(__DIR__, 3) . '/services/AuthService.php';
require_once dirname(__DIR__, 3) . '/services/SupplierIntelligenceService.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$parsedBody = ($method === 'POST') ? tt_read_json_body(1048576) : [];
tt_require_admin_or_api_key($method === 'POST' ? 'suppliers.edit' : 'suppliers.view', true, $parsedBody);

try {
    $service = SupplierIntelligenceService::getInstance();
    $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

    if ($method === 'GET') {
        $action = $_GET['action'] ?? 'list';

        if ($action === 'analytics') {
            echo json_encode([
                'success' => true,
                'data' => $service->getAnalytics()
            ]);
            exit;
        }

        if ($action === 'forecast') {
            echo json_encode([
                'success' => true,
                'data' => $service->getFabricPricePredictions()
            ]);
            exit;
        }

        if ($action === 'nearby') {
            $lat = (float)($_GET['lat'] ?? 21.1895);
            $lng = (float)($_GET['lng'] ?? 72.8440);
            $radius = (float)($_GET['radius'] ?? 50.0);
            $nearby = $service->getSuppliersNearby($lat, $lng, $radius);

            echo json_encode([
                'success' => true,
                'user_location' => ['lat' => $lat, 'lng' => $lng],
                'radius_km' => $radius,
                'count' => count($nearby),
                'data' => $nearby
            ]);
            exit;
        }

        $filters = [
            'source_engine' => $_GET['engine'] ?? 'all',
            'city' => $_GET['city'] ?? 'all',
            'status' => $_GET['status'] ?? 'all',
            'search' => $_GET['search'] ?? ''
        ];

        if (!empty($filters['search'])) {
            $suppliers = $service->aiSemanticSearch($filters['search']);
        } else {
            $suppliers = $service->getSuppliers($filters);
        }

        echo json_encode([
            'success' => true,
            'count' => count($suppliers),
            'data' => $suppliers
        ]);
        exit;
    }

    if ($method === 'POST') {
        $input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
        $action = $input['action'] ?? 'crawl_discovery';

        // ENGINE 1: Trigger Public Directory Discovery
        if ($action === 'crawl_discovery') {
            $city = $input['city'] ?? 'Surat';
            $category = $input['category'] ?? 'Fabric Manufacturers';
            $discovered = $service->runPublicDiscovery($city, $category);

            echo json_encode([
                'success' => true,
                'message' => "Successfully crawled public directory in {$city} for {$category}",
                'data' => $discovered
            ]);
            exit;
        }

        // ENGINE 2: Direct Supplier Onboarding
        if ($action === 'direct_register') {
            $registered = $service->registerSupplier($input);
            echo json_encode([
                'success' => true,
                'message' => "Supplier '{$registered['name']}' registered successfully",
                'data' => $registered
            ]);
            exit;
        }

        // ENGINE 3: AI Natural Language Query
        if ($action === 'ai_search') {
            $query = $input['query'] ?? '';
            $results = $service->aiSemanticSearch($query);
            echo json_encode([
                'success' => true,
                'query' => $query,
                'count' => count($results),
                'data' => $results
            ]);
            exit;
        }

        echo json_encode(['success' => false, 'error' => 'Unknown POST action']);
        exit;
    }

    echo json_encode(['success' => false, 'error' => 'Method not allowed']);
} catch (\Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error' => $e->getMessage()
    ]);
}

