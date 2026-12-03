<?php
// ==============================================================================
// Thread & Tale - Client Wishlist API (MongoDB Atlas + SQLite Resilience + Email)
// Supports:
// - GET  ?action=list   (returns authenticated user's wishlist items & count)
// - POST action=add     (saves product if not already wishlisted, sends email once)
// - POST action=remove  (removes product for authenticated user only)
// - POST action=toggle  (adds if missing, removes if present)
// ==============================================================================

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/services/UserAuthService.php';
require_once dirname(__DIR__, 2) . '/services/ProductService.php';
require_once dirname(__DIR__, 2) . '/services/MailService.php';
require_once dirname(__DIR__, 2) . '/services/MongoDBService.php';

if (session_status() === PHP_SESSION_NONE) {
    @session_start();
}

// 1. Server-side Authentication Check (Never trust browser-supplied user_id)
if (!UserAuthService::check()) {
    echo json_encode([
        'success' => false,
        'need_auth' => true,
        'wishlist_count' => 0,
        'wishlist_ids' => [],
        'message' => 'Please login to save products to your Wishlist.'
    ]);
    exit;
}

$user = UserAuthService::user();
if (!$user || empty($user['email'])) {
    echo json_encode([
        'success' => false,
        'need_auth' => true,
        'wishlist_count' => 0,
        'wishlist_ids' => [],
        'message' => 'Please login to save products to your Wishlist.'
    ]);
    exit;
}

$userId = (string)($user['id'] ?? '');
$userEmail = strtolower(trim((string)$user['email']));
$userName = trim((string)($user['username'] ?? 'Valued Patron'));

$rawInput = file_get_contents('php://input', false, null, 0, 1048576);
$decoded = !empty($rawInput) ? json_decode($rawInput, true) : null;
$input = is_array($decoded) ? $decoded : $_POST;
$input = tt_sanitize_input($input);

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
tt_rate_limit('wishlist_api', 40, 60);
if ($method === 'POST') {
    tt_verify_csrf($input);
}
$action = strtolower(trim((string)($input['action'] ?? $_GET['action'] ?? ($method === 'GET' ? 'list' : 'add'))));

$mongo = MongoDBService::getInstance();

/**
 * Fast helper: Fetch ONLY wishlist product IDs without N+1 ProductService catalog lookups
 */
function tt_fetch_wishlist_ids(MongoDBService $mongo, string $userId, string $userEmail): array {
    $ids = [];
    if ($mongo->isConnected()) {
        try {
            $docs = $mongo->find('wishlists', [
                '$or' => [
                    ['user_email' => $userEmail],
                    ['user_id' => $userId]
                ]
            ], [
                'projection' => ['product_id' => 1],
                'sort' => ['created_at' => -1]
            ]);
            if (is_array($docs)) {
                foreach ($docs as $d) {
                    $pid = trim((string)($d['product_id'] ?? ''));
                    if ($pid !== '' && !in_array($pid, $ids, true)) {
                        $ids[] = $pid;
                    }
                }
                return $ids;
            }
        } catch (\Throwable $e) {}
    }

    try {
        $db = Database::getInstance();
        $pdo = $db->getPdo();
        if ($pdo) {
            $stmt = $pdo->prepare("SELECT product_id FROM wishlists WHERE LOWER(user_email) = ? OR user_id = ? ORDER BY created_at DESC");
            $stmt->execute([$userEmail, $userId]);
            while ($row = $stmt->fetch(\PDO::FETCH_ASSOC)) {
                $pid = trim((string)($row['product_id'] ?? ''));
                if ($pid !== '' && !in_array($pid, $ids, true)) {
                    $ids[] = $pid;
                }
            }
        }
    } catch (\Throwable $e) {}

    return $ids;
}

/**
 * Helper: Fetch authenticated user's wishlist items enriched with live ProductService data
 */
function tt_fetch_user_wishlist(MongoDBService $mongo, string $userId, string $userEmail): array {
    $records = [];
    if ($mongo->isConnected()) {
        try {
            $docs = $mongo->find('wishlists', [
                '$or' => [
                    ['user_email' => $userEmail],
                    ['user_id' => $userId]
                ]
            ], ['sort' => ['created_at' => -1]]);
            if (is_array($docs)) {
                $records = $docs;
            }
        } catch (\Throwable $e) {
            error_log('[Wishlist Fetch Mongo Error] ' . $e->getMessage());
        }
    }

    if (empty($records)) {
        try {
            $db = Database::getInstance();
            $pdo = $db->getPdo();
            if ($pdo) {
                $stmt = $pdo->prepare("SELECT * FROM wishlists WHERE LOWER(user_email) = ? OR user_id = ? ORDER BY created_at DESC");
                $stmt->execute([$userEmail, $userId]);
                $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC);
                if (is_array($rows)) {
                    $records = $rows;
                }
            }
        } catch (\Throwable $e) {}
    }

    $seen = [];
    $items = [];
    foreach ($records as $rec) {
        $pid = trim((string)($rec['product_id'] ?? ''));
        if ($pid === '' || isset($seen[$pid])) {
            continue;
        }
        $seen[$pid] = true;

        $liveProd = ProductService::getProductById($pid);
        if (!$liveProd && !empty($rec['product_slug'])) {
            $liveProd = ProductService::getProductBySlug((string)$rec['product_slug']);
        }

        $name = $liveProd['name'] ?? ($rec['product_name'] ?? 'Haute Couture Piece');
        $slug = $liveProd['slug'] ?? ($rec['product_slug'] ?? '');
        $price = isset($liveProd['price']) ? (float)$liveProd['price'] : (float)($rec['product_price'] ?? 0);
        $salePrice = isset($liveProd['sale_price']) && (float)$liveProd['sale_price'] > 0 ? (float)$liveProd['sale_price'] : (float)($rec['original_price'] ?? 0);
        $imgRaw = $liveProd['image_url'] ?? ($rec['product_image'] ?? 'assets/images/logo.jpg');
        $imgUrl = (str_starts_with($imgRaw, 'http') || str_starts_with($imgRaw, '/')) ? $imgRaw : asset($imgRaw);
        $stock = isset($liveProd['stock_quantity']) ? (int)$liveProd['stock_quantity'] : 10;
        $category = $liveProd['category_name'] ?? ($rec['product_category'] ?? 'Haute Couture');
        $url = !empty($slug) ? base_url('client/product-details.php?slug=' . urlencode($slug)) : ($rec['product_url'] ?? base_url('client/products.php'));

        $items[] = [
            'product_id' => $pid,
            'product_slug' => $slug,
            'name' => $name,
            'price' => $price,
            'original_price' => $salePrice,
            'image' => $imgUrl,
            'category' => $category,
            'stock_quantity' => $stock,
            'in_stock' => $stock > 0,
            'url' => $url,
            'created_at' => (string)($rec['created_at'] ?? date('Y-m-d H:i:s'))
        ];
    }

    return $items;
}

// 2. GET: List authenticated user's wishlist
if ($action === 'count') {
    $ids = tt_fetch_wishlist_ids($mongo, $userId, $userEmail);
    echo json_encode([
        'success' => true,
        'wishlist_count' => count($ids),
        'wishlist_ids' => $ids,
        'items' => []
    ]);
    exit;
}

if ($action === 'list') {
    $items = tt_fetch_user_wishlist($mongo, $userId, $userEmail);
    $ids = array_values(array_map(fn($i) => $i['product_id'], $items));
    echo json_encode([
        'success' => true,
        'wishlist_count' => count($items),
        'wishlist_ids' => $ids,
        'items' => $items
    ]);
    exit;
}

// 3. Enforce POST for mutations
if ($method !== 'POST') {
    http_response_code(405);
    echo json_encode([
        'success' => false,
        'message' => 'Method not allowed. Use POST to modify wishlist.'
    ]);
    exit;
}

$rawPid = $input['product_id'] ?? '';
$productId = trim((string)$rawPid);
$productSlug = trim((string)($input['product_slug'] ?? ''));

if ($productId === '' || $productId === '0') {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid product identifier.'
    ]);
    exit;
}

// Resolve authoritative product data from MongoDB/ProductService
$liveProduct = ProductService::getProductById($productId);
if (!$liveProduct && $productSlug !== '') {
    $liveProduct = ProductService::getProductBySlug($productSlug);
}

$productName = trim((string)($liveProduct['name'] ?? ($input['product_name'] ?? 'Haute Couture Piece')));
$productSlug = trim((string)($liveProduct['slug'] ?? $productSlug));
$productPrice = isset($liveProduct['price']) ? (float)$liveProduct['price'] : (float)($input['product_price'] ?? 0);
$originalPrice = isset($liveProduct['sale_price']) && (float)$liveProduct['sale_price'] > 0 ? (float)$liveProduct['sale_price'] : 0;
$productCategory = trim((string)($liveProduct['category_name'] ?? ($input['product_category'] ?? 'Haute Couture')));
$productSku = trim((string)($liveProduct['sku'] ?? $productId));
$productVariant = trim((string)($input['product_variant'] ?? ''));
$rawImg = (string)($liveProduct['image_url'] ?? ($input['product_image'] ?? 'assets/images/logo.jpg'));
$productImage = (str_starts_with($rawImg, 'http') || str_starts_with($rawImg, '/')) ? $rawImg : asset($rawImg);
$productUrl = !empty($productSlug)
    ? base_url('client/product-details.php?slug=' . urlencode($productSlug))
    : trim((string)($input['product_url'] ?? base_url('client/products.php')));

// Check if already wishlisted for this user
$existingDoc = null;
if ($mongo->isConnected()) {
    try {
        $existingDoc = $mongo->findOne('wishlists', [
            '$and' => [
                ['$or' => [['user_email' => $userEmail], ['user_id' => $userId]]],
                ['$or' => [['product_id' => $productId], ['product_id' => is_numeric($productId) ? (int)$productId : $productId]]]
            ]
        ]);
    } catch (\Throwable $e) {}
}

if ($action === 'toggle') {
    $action = $existingDoc ? 'remove' : 'add';
}

// 4. REMOVE from Wishlist
if ($action === 'remove') {
    if ($mongo->isConnected()) {
        try {
            $mongo->delete('wishlists', [
                '$and' => [
                    ['$or' => [['user_email' => $userEmail], ['user_id' => $userId], ['user_id' => is_numeric($userId) ? (int)$userId : $userId]]],
                    ['$or' => [['product_id' => $productId], ['product_id' => is_numeric($productId) ? (int)$productId : $productId]]]
                ]
            ]);
        } catch (\Throwable $e) {
            error_log('[Wishlist Delete Mongo Error] ' . $e->getMessage());
        }
    }

    try {
        $db = Database::getInstance();
        $db->exec("DELETE FROM wishlists WHERE (LOWER(user_email) = ? OR user_id = ?) AND product_id = ?", [$userEmail, $userId, $productId]);
    } catch (\Throwable $e) {}

    $ids = tt_fetch_wishlist_ids($mongo, $userId, $userEmail);
    echo json_encode([
        'success' => true,
        'action' => 'removed',
        'product_id' => $productId,
        'wishlist_count' => count($ids),
        'wishlist_ids' => $ids,
        'message' => 'Removed from your Wishlist'
    ]);
    exit;
}

// 5. ADD to Wishlist (Prevent duplicates & send email ONLY when newly added)
if (!$liveProduct && empty($input['product_name'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Product could not be found.'
    ]);
    exit;
}

$isNewlyAdded = false;
$now = date('Y-m-d H:i:s');

if ($mongo->isConnected()) {
    try {
        if (!$existingDoc) {
            $mongo->insertOne('wishlists', [
                'user_id' => $userId,
                'user_email' => $userEmail,
                'user_name' => $userName,
                'product_id' => $productId,
                'product_slug' => $productSlug,
                'product_name' => $productName,
                'product_price' => $productPrice,
                'original_price' => $originalPrice,
                'product_category' => $productCategory,
                'product_image' => $productImage,
                'product_url' => $productUrl,
                'created_at' => $now
            ]);
            $isNewlyAdded = true;
        }
    } catch (\Throwable $e) {
        error_log('[Wishlist Mongo Insert Error] ' . $e->getMessage());
    }
}

// SQLite fallback resilience (only insert if not already present)
try {
    $db = Database::getInstance();
    $pdo = $db->getPdo();
    if ($pdo) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS wishlists (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id TEXT,
            user_email TEXT,
            product_id TEXT,
            product_slug TEXT,
            product_name TEXT,
            product_price REAL,
            product_image TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        $chk = $pdo->prepare("SELECT id FROM wishlists WHERE (LOWER(user_email) = ? OR user_id = ?) AND product_id = ? LIMIT 1");
        $chk->execute([$userEmail, $userId, $productId]);
        if (!$chk->fetch()) {
            $ins = $pdo->prepare("INSERT INTO wishlists (user_id, user_email, product_id, product_slug, product_name, product_price, product_image, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
            $ins->execute([$userId, $userEmail, $productId, $productSlug, $productName, $productPrice, $productImage, $now]);
            if (!$mongo->isConnected()) {
                $isNewlyAdded = true;
            }
        }
    }
} catch (\Throwable $e) {
    error_log('[Wishlist SQLite Error] ' . $e->getMessage());
}

// 6. Return fast JSON response first, then dispatch Wishlist Email (Duplicate-Guarded)
$ids = tt_fetch_wishlist_ids($mongo, $userId, $userEmail);
$lockDir = dirname(__DIR__, 2) . '/storage/mail_queue';
$wlLockFile = $lockDir . '/wl_' . md5($userEmail . '_' . $productId) . '.lock';
$shouldSendEmail = $isNewlyAdded && !file_exists($wlLockFile);

$jsonPayload = json_encode([
    'success' => true,
    'action' => 'added',
    'newly_added' => $isNewlyAdded,
    'product_id' => $productId,
    'email_sent' => $shouldSendEmail,
    'wishlist_count' => count($ids),
    'wishlist_ids' => $ids,
    'message' => $shouldSendEmail
        ? 'Added to your Wishlist ❤️ Confirmation email is on its way!'
        : ($isNewlyAdded ? 'Added to your Wishlist ❤️' : 'Already in your Wishlist ❤️')
]);

if (session_status() === PHP_SESSION_ACTIVE) {
    @session_write_close();
}

@ignore_user_abort(true);
while (ob_get_level() > 0) {
    @ob_end_clean();
}
header('Connection: close');
header('Content-Length: ' . strlen($jsonPayload));
echo $jsonPayload;
@flush();
if (function_exists('fastcgi_finish_request')) {
    @fastcgi_finish_request();
}

if ($shouldSendEmail) {
    try {
        if (!is_dir($lockDir)) {
            @mkdir($lockDir, 0777, true);
        }
        @file_put_contents($wlLockFile, date('Y-m-d H:i:s'));
        $mailRes = MailService::sendWishlistEmail($userEmail, $userName ?: 'Valued Patron', [
            'name' => $productName,
            'price' => $productPrice,
            'image' => $productImage
        ]);
        if (empty($mailRes['success'])) {
            @unlink($wlLockFile);
            error_log('[Wishlist Email Warning] User=' . $userEmail . ': ' . ($mailRes['message'] ?? 'SMTP delivery deferred'));
        }
    } catch (\Throwable $e) {
        @unlink($wlLockFile);
        error_log('[Wishlist Email Exception] ' . $e->getMessage());
    }
}
