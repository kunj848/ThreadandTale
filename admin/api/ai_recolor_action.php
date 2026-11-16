<?php
/**
 * Thread & Tale - Admin Recolor AJAX API Endpoint
 * Handles:
 * 1. action=preview (Generates side-by-side AI recolor preview for admin approval)
 * 2. action=approve (Saves approved AI image as a verified variant)
 */

header('Content-Type: application/json; charset=utf-8');

require_once dirname(dirname(__DIR__)) . '/config/app.php';
require_once dirname(dirname(__DIR__)) . '/services/AuthService.php';
require_once dirname(dirname(__DIR__)) . '/services/ProductService.php';
require_once dirname(dirname(__DIR__)) . '/services/RecolorService.php';

// Ensure admin session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['admin_logged_in']) && !isset($_SESSION['user_id'])) {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized admin access required.']);
    exit;
}

$action = trim($_POST['action'] ?? $_GET['action'] ?? 'preview');

if ($action === 'preview') {
    $inputImage = trim($_POST['input_image'] ?? '');
    $targetHex = trim($_POST['target_hex'] ?? '');
    $colorName = trim($_POST['color_name'] ?? '');

    // Support direct base64 image data from browser file upload in product-add.php
    $imageBase64 = trim($_POST['image_base64'] ?? '');
    if (!empty($imageBase64)) {
        if (preg_match('/^data:image\/(\w+);base64,/', $imageBase64, $type)) {
            $data = substr($imageBase64, strpos($imageBase64, ',') + 1);
            $data = base64_decode($data);
            $tmpName = 'temp_recolor_in_' . time() . '_' . rand(1000, 9999) . '.' . strtolower($type[1]);
            $tmpRelPath = "assets/uploads/products/{$tmpName}";
            $tmpAbsPath = dirname(dirname(__DIR__)) . '/' . $tmpRelPath;
            file_put_contents($tmpAbsPath, $data);
            $inputImage = $tmpRelPath;
        }
    }

    if (empty($inputImage) || empty($targetHex)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'input_image and target_hex are required.']);
        exit;
    }

    $res = \Services\RecolorService::generateRecolorPreview($inputImage, $targetHex, $colorName);
    echo json_encode($res);
    exit;
}

if ($action === 'approve') {
    $previewUrl = trim($_POST['preview_url'] ?? '');
    $targetHex = trim($_POST['target_hex'] ?? '');
    $colorName = trim($_POST['color_name'] ?? '');
    $productId = trim($_POST['product_id'] ?? '');

    if (empty($previewUrl) || empty($targetHex)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'preview_url and target_hex are required.']);
        exit;
    }

    $approved = \Services\RecolorService::approveRecolor($previewUrl, $targetHex, $colorName);
    echo json_encode($approved);
    exit;
}

if ($action === 'batch_preview') {
    // Generate multiple color variants at once from one master image
    $variantsJson = $_POST['variants'] ?? '[]';
    $variants = is_array($variantsJson) ? $variantsJson : json_decode($variantsJson, true);
    if (!is_array($variants) || empty($variants)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Valid variants array is required.']);
        exit;
    }

    $inputImage = trim($_POST['input_image'] ?? '');
    $imageBase64 = trim($_POST['image_base64'] ?? '');
    if (!empty($imageBase64)) {
        if (preg_match('/^data:image\/(\w+);base64,/', $imageBase64, $type)) {
            $data = substr($imageBase64, strpos($imageBase64, ',') + 1);
            $data = base64_decode($data);
            $tmpName = 'temp_recolor_in_' . time() . '_' . rand(1000, 9999) . '.' . strtolower($type[1]);
            $tmpRelPath = "assets/uploads/products/{$tmpName}";
            $tmpAbsPath = dirname(dirname(__DIR__)) . '/' . $tmpRelPath;
            file_put_contents($tmpAbsPath, $data);
            $inputImage = $tmpRelPath;
        }
    }

    if (empty($inputImage)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Input image is required.']);
        exit;
    }

    $results = [];
    foreach ($variants as $v) {
        $vHex = trim($v['hex'] ?? '');
        $vName = trim($v['name'] ?? '');
        if (!empty($vHex)) {
            $res = \Services\RecolorService::generateRecolorPreview($inputImage, $vHex, $vName);
            if (!empty($res['success'])) {
                // Auto approve to save directly into permanent product variant assets
                $approved = \Services\RecolorService::approveRecolor($res['preview_url'], $vHex, $vName);
                if (!empty($approved['success'])) {
                    $results[] = [
                        'color_name' => $approved['color_name'],
                        'hex' => $approved['hex'],
                        'image_url' => $approved['image_url'],
                        'preview_url' => $res['preview_url']
                    ];
                } else {
                    $results[] = [
                        'color_name' => $vName,
                        'hex' => $vHex,
                        'image_url' => $res['preview_url'],
                        'preview_url' => $res['preview_url']
                    ];
                }
            }
        }
    }

    echo json_encode(['success' => true, 'variants' => $results]);
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'message' => "Unknown action: {$action}"]);
exit;

