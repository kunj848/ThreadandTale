<?php
/**
 * Thread & Tale - Live Search API (Debounced Suggestions)
 */

header('Content-Type: application/json; charset=UTF-8');
require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/services/ProductService.php';

$query = trim($_GET['q'] ?? '');
if (strlen($query) < 2) {
    echo json_encode(['success' => true, 'results' => []]);
    exit;
}

try {
    $results = ProductService::getProducts(['search' => $query, 'status' => 'active'], 1, 8);
    $items = [];
    foreach ($results['products'] ?? [] as $p) {
        $items[] = [
            'id' => $p['id'] ?? '',
            'name' => $p['name'] ?? '',
            'price' => (float)($p['price'] ?? 0),
            'formatted_price' => '₹' . number_format((float)($p['price'] ?? 0)),
            'image' => !empty($p['image_url']) ? asset($p['image_url']) : asset('assets/images/logo.jpg'),
            'url' => base_url('client/product-details.php?slug=' . urlencode($p['slug'] ?? ''))
        ];
    }
    echo json_encode(['success' => true, 'results' => $items]);
} catch (\Throwable $e) {
    echo json_encode(['success' => false, 'error' => $e->getMessage(), 'results' => []]);
}

