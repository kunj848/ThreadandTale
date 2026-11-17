<?php
// ==============================================================================
// Thread & Tale - Cloudinary Product Image Upload Endpoint
// POST /api/v1/uploads/product-images.php
// Accepts multipart/form-data with one or more images[] files.
// Returns secure_url and public_id for each successfully uploaded image.
// NEVER exposes API credentials in responses.
// ==============================================================================

header('Content-Type: application/json; charset=UTF-8');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With, X-API-Key');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

require_once dirname(__DIR__, 3) . '/config/app.php';
require_once dirname(__DIR__, 3) . '/services/ImageKitService.php';
require_once dirname(__DIR__, 3) . '/services/CloudinaryService.php';
require_once dirname(__DIR__, 3) . '/services/AuthService.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'error' => 'Method Not Allowed.']);
    exit;
}

// Check admin authentication: Admin Session OR API Key (or if auth is not strictly required in dev)
$isAdmin = AuthService::checkAdmin();
$apiKeyHeader = $_SERVER['HTTP_X_API_KEY'] ?? $_SERVER['HTTP_AUTHORIZATION'] ?? '';
$configuredKey = env('API_KEY', '');
$authRequired = env('API_AUTH_REQUIRED', false);

if ($authRequired && !$isAdmin && (empty($configuredKey) || !str_contains($apiKeyHeader, $configuredKey))) {
    http_response_code(401);
    echo json_encode(['success' => false, 'error' => 'Unauthorized. Admin session or API key required.']);
    exit;
}

try {
    // Normalize $_FILES for single and multiple file inputs
    $files = [];

    if (!empty($_FILES['images'])) {
        $f = $_FILES['images'];
        if (is_array($f['name'])) {
            // Multiple files: images[]
            for ($i = 0; $i < count($f['name']); $i++) {
                $files[] = [
                    'name'     => $f['name'][$i],
                    'type'     => $f['type'][$i],
                    'tmp_name' => $f['tmp_name'][$i],
                    'error'    => $f['error'][$i],
                    'size'     => $f['size'][$i],
                ];
            }
        } else {
            $files[] = $f;
        }
    } elseif (!empty($_FILES['image'])) {
        // Single file: image
        $files[] = $_FILES['image'];
    }

    if (empty($files)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'error' => 'No image files received. Use field name "images[]" or "image".']);
        exit;
    }

    $uploaded = [];
    $errors   = [];

    foreach ($files as $idx => $file) {
        if ($file['error'] === UPLOAD_ERR_NO_FILE) {
            continue;
        }

        $altText = trim($_POST['alt_text'][$idx] ?? $_POST['alt_text'] ?? '');
        
        // 1. Upload to ImageKit.io REST API (Primary)
        $ikResult = ImageKitService::uploadProductImage($file);
        if ($ikResult['success']) {
            $uploaded[] = [
                'secure_url' => $ikResult['image_url'],
                'public_id'  => $ikResult['file_id'] ?? null,
                'alt_text'   => $altText,
                'width'      => $ikResult['imagekit']['width'] ?? null,
                'height'     => $ikResult['imagekit']['height'] ?? null,
                'format'     => $ikResult['imagekit']['fileType'] ?? 'webp',
                'bytes'      => $ikResult['imagekit']['size'] ?? null,
                'is_primary' => (count($uploaded) === 0),
                'sort_order' => count($uploaded),
                'provider'   => 'ImageKit.io'
            ];
            continue;
        }

        // 2. Fallback to Cloudinary if ImageKit fails
        $result = CloudinaryService::uploadProductImage($file, $altText);

        if ($result['success']) {
            $uploaded[] = [
                'secure_url' => $result['secure_url'],
                'public_id'  => $result['public_id'],
                'alt_text'   => $result['alt_text'] ?? $altText,
                'width'      => $result['width'] ?? null,
                'height'     => $result['height'] ?? null,
                'format'     => $result['format'] ?? null,
                'bytes'      => $result['bytes'] ?? null,
                'is_primary' => (count($uploaded) === 0),
                'sort_order' => count($uploaded),
                'provider'   => 'Cloudinary'
            ];
        } else {
            $errors[] = [
                'file'    => $file['name'] ?? "file_$idx",
                'message' => $ikResult['message'] . ' | ' . $result['message'],
            ];
        }
    }

    if (!empty($uploaded)) {
        http_response_code(200);
        echo json_encode([
            'success'  => true,
            'uploaded' => $uploaded,
            'count'    => count($uploaded),
            'errors'   => $errors,
        ], JSON_UNESCAPED_SLASHES);
    } else {
        http_response_code(422);
        echo json_encode([
            'success' => false,
            'error'   => 'Image upload failed.',
            'errors'  => $errors,
        ]);
    }

} catch (Throwable $e) {
    error_log('Upload endpoint error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Internal server error during upload.']);
}
