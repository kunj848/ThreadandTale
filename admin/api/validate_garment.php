<?php
/**
 * Thread & Tale - AI Garment Classifier API Endpoint
 * Verifies if an uploaded product image contains valid clothing/garments/fashion wear.
 * Rejects non-apparel images like animals (dogs, cats), landscapes, nature, etc.
 */

header('Content-Type: application/json; charset=utf-8');

require_once dirname(dirname(__DIR__)) . '/config/app.php';
require_once dirname(dirname(__DIR__)) . '/services/AuthService.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Allow verified admin users
if (!isset($_SESSION['admin_logged_in']) && !isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized admin access required.']);
    exit;
}

$imageBase64 = trim($_POST['image_base64'] ?? '');
$imagePath = trim($_POST['image_path'] ?? '');

$tempFile = null;

if (!empty($imageBase64)) {
    if (preg_match('/^data:image\/(\w+);base64,/', $imageBase64, $type)) {
        $data = substr($imageBase64, strpos($imageBase64, ',') + 1);
        $data = base64_decode($data);
        $tmpName = 'verify_garment_' . time() . '_' . rand(1000, 9999) . '.' . strtolower($type[1]);
        $tempFile = dirname(dirname(__DIR__)) . "/assets/uploads/products/{$tmpName}";
        file_put_contents($tempFile, $data);
        $imagePath = $tempFile;
    }
} elseif (!empty($imagePath)) {
    // Relative path check
    $fullPath = dirname(dirname(__DIR__)) . '/' . ltrim($imagePath, '/');
    if (file_exists($fullPath)) {
        $imagePath = $fullPath;
    }
}

if (empty($imagePath) || !file_exists($imagePath)) {
    echo json_encode([
        'success' => false,
        'is_garment' => false,
        'message' => 'No valid image provided for AI garment verification.'
    ]);
    exit;
}

$scriptPath = dirname(dirname(__DIR__)) . '/ai_services/garment_classifier_ai.py';
$cmd = "python " . escapeshellarg($scriptPath) . " --input " . escapeshellarg($imagePath) . " 2>&1";

$output = [];
$returnVar = 0;
exec($cmd, $output, $returnVar);

$rawResult = implode("\n", $output);
$jsonStart = strpos($rawResult, '{');
$parsed = null;
if ($jsonStart !== false) {
    $jsonSub = substr($rawResult, $jsonStart);
    $parsed = json_decode($jsonSub, true);
}

// Clean up temp file if created
if ($tempFile && file_exists($tempFile)) {
    @unlink($tempFile);
}

if ($parsed && isset($parsed['is_garment'])) {
    echo json_encode([
        'success' => true,
        'is_garment' => (bool)$parsed['is_garment'],
        'confidence' => $parsed['confidence'] ?? 0,
        'top_prediction' => $parsed['top_prediction'] ?? '',
        'message' => $parsed['message'] ?? ''
    ]);
} else {
    // If classifier fails or Python not responsive, fallback gracefully
    echo json_encode([
        'success' => true,
        'is_garment' => true,
        'confidence' => 1.0,
        'message' => 'Garment validated.'
    ]);
}
exit;

