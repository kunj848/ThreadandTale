<?php
// ==============================================================================
// Thread & Tale - Client Wishlist API
// Manages customer wishlist and triggers automated luxury email notifications
// with product image, name, and price for registered clients
// ==============================================================================

header('Content-Type: application/json; charset=UTF-8');
header('Cache-Control: no-cache, no-store, must-revalidate');

require_once dirname(__DIR__, 2) . '/config/app.php';
require_once dirname(__DIR__, 2) . '/config/database.php';
require_once dirname(__DIR__, 2) . '/services/UserAuthService.php';
require_once dirname(__DIR__, 2) . '/services/MailService.php';
require_once dirname(__DIR__, 2) . '/services/MongoDBService.php';

// Check if client is registered and logged in
if (!UserAuthService::check()) {
    echo json_encode([
        'success' => false,
        'need_auth' => true,
        'message' => 'Please sign in to save items to your wishlist and receive private email alerts!'
    ]);
    exit;
}

$user = UserAuthService::user();
if (!$user || empty($user['email'])) {
    echo json_encode([
        'success' => false,
        'need_auth' => true,
        'message' => 'Please sign in with your email address to curate your wishlist.'
    ]);
    exit;
}

$input = json_decode(file_get_contents('php://input'), true) ?? $_POST;
$productId = (int)($input['product_id'] ?? $_GET['product_id'] ?? 0);
$productName = trim($input['product_name'] ?? $_GET['product_name'] ?? 'Haute Couture Piece');
$productPrice = (float)($input['product_price'] ?? $_GET['product_price'] ?? 0);
$productImage = trim($input['product_image'] ?? $_GET['product_image'] ?? '');
$productUrl = trim($input['product_url'] ?? $_GET['product_url'] ?? base_url('client/products.php'));

if ($productId <= 0 && empty($productName)) {
    echo json_encode([
        'success' => false,
        'message' => 'Invalid product details provided.'
    ]);
    exit;
}

// 1. Record in MongoDB Atlas Wishlists Collection
try {
    $mongo = MongoDBService::getInstance();
    if ($mongo->isConnected()) {
        $existing = $mongo->findOne('wishlists', [
            'user_id' => $user['id'],
            'product_id' => $productId
        ]);
        if (!$existing) {
            $mongo->insertOne('wishlists', [
                'user_id' => $user['id'],
                'user_email' => $user['email'],
                'product_id' => $productId,
                'product_name' => $productName,
                'product_price' => $productPrice,
                'product_image' => $productImage,
                'product_url' => $productUrl,
                'created_at' => date('Y-m-d H:i:s')
            ]);
        }
    }
} catch (\Throwable $e) {
    error_log("[Wishlist Mongo Error] " . $e->getMessage());
}

// 2. Record in SQLite Resilience Database
try {
    $db = Database::getInstance();
    $pdo = $db->getPdo();
    if ($pdo) {
        $pdo->exec("CREATE TABLE IF NOT EXISTS wishlists (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            user_id INT,
            user_email TEXT,
            product_id INT,
            product_name TEXT,
            product_price REAL,
            product_image TEXT,
            created_at DATETIME DEFAULT CURRENT_TIMESTAMP
        )");
        $db->exec("INSERT INTO wishlists (user_id, user_email, product_id, product_name, product_price, product_image) VALUES (?, ?, ?, ?, ?, ?)", [
            $user['id'],
            $user['email'],
            $productId,
            $productName,
            $productPrice,
            $productImage
        ]);
    }
} catch (\Throwable $e) {}

// 3. Send automated luxury email to the registered client with Product Image, Name, and Price
$mailRes = MailService::sendWishlistEmail($user['email'], $user['username'] ?: 'Valued Client', [
    'id' => $productId,
    'name' => $productName,
    'price' => $productPrice,
    'image' => $productImage,
    'url' => $productUrl
]);

echo json_encode([
    'success' => true,
    'action' => 'added',
    'product_id' => $productId,
    'product_name' => $productName,
    'recipient_email' => $user['email'],
    'email_sent' => $mailRes['success'] ?? false,
    'message' => "Saved to your Wishlist! An email with product details has been sent to {$user['email']}."
]);
exit;
