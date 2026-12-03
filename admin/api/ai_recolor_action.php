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

function saveInputImageOrDecode(string $imgStr, string $root): string {
    $imgStr = trim($imgStr);
    if (empty($imgStr)) return '';
    if (preg_match('/^data:image\/(\w+);base64,/', $imgStr, $type)) {
        $data = substr($imgStr, strpos($imgStr, ',') + 1);
        $data = base64_decode($data);
        $tmpName = 'temp_recolor_in_' . time() . '_' . rand(1000, 9999) . '.' . strtolower($type[1]);
        $tmpRelPath = "assets/uploads/products/{$tmpName}";
        $tmpAbsPath = $root . '/' . $tmpRelPath;
        file_put_contents($tmpAbsPath, $data);
        return $tmpRelPath;
    }
    $cleaned = preg_replace('/^\.\.\//', '', preg_replace('/^\//', '', $imgStr));
    return $cleaned;
}

if ($action === 'detect_garments') {
    $root = dirname(dirname(__DIR__));
    $inputImage = trim($_POST['input_image'] ?? '');
    $imageBase64 = trim($_POST['image_base64'] ?? '');
    if (!empty($imageBase64)) {
        $inputImage = saveInputImageOrDecode($imageBase64, $root);
    }

    if (empty($inputImage)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Image is required.']);
        exit;
    }

    $res = \Services\RecolorService::detectGarments($inputImage);
    echo json_encode($res);
    exit;
}

if ($action === 'preview') {
    $targetHex = trim($_POST['target_hex'] ?? '');
    $colorName = trim($_POST['color_name'] ?? '');
    $garmentId = trim($_POST['garment_id'] ?? '');

    $root = dirname(dirname(__DIR__));
    $imagesToProcess = [];

    // Support multiple uploaded views (front, back, sides)
    $rawMulti = $_POST['images_base64'] ?? null;
    if (!empty($rawMulti)) {
        $parsed = is_array($rawMulti) ? $rawMulti : json_decode($rawMulti, true);
        if (is_array($parsed)) {
            foreach ($parsed as $item) {
                $saved = saveInputImageOrDecode($item, $root);
                if (!empty($saved)) $imagesToProcess[] = $saved;
            }
        }
    }

    if (empty($imagesToProcess)) {
        $single = trim($_POST['image_base64'] ?? ($_POST['input_image'] ?? ''));
        if (!empty($single)) {
            $saved = saveInputImageOrDecode($single, $root);
            if (!empty($saved)) $imagesToProcess[] = $saved;
        }
    }

    if (empty($imagesToProcess) || empty($targetHex)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Valid input image(s) and target_hex are required.']);
        exit;
    }

    $galleryPreviews = [];
    foreach ($imagesToProcess as $viewIdx => $imgPath) {
        $res = \Services\RecolorService::generateRecolorPreview($imgPath, $targetHex, $colorName, $garmentId ?: null);
        if (!empty($res['success'])) {
            $galleryPreviews[] = [
                'preview_url' => $res['preview_url'],
                'original_url' => $imgPath,
                'view_index' => $viewIdx
            ];
        }
    }

    if (empty($galleryPreviews)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to generate AI recolor preview.']);
        exit;
    }

    $primary = $galleryPreviews[0];
    echo json_encode([
        'success' => true,
        'message' => 'Multi-view AI recoloring generated successfully.',
        'preview_url' => $primary['preview_url'],
        'original_url' => $primary['original_url'],
        'target_hex' => $targetHex,
        'color_name' => $colorName,
        'gallery_previews' => $galleryPreviews,
        'total_views' => count($galleryPreviews)
    ]);
    exit;
}

if ($action === 'approve') {
    $targetHex = trim($_POST['target_hex'] ?? '');
    $colorName = trim($_POST['color_name'] ?? '');

    $previewList = [];
    $rawMulti = $_POST['preview_urls'] ?? null;
    if (!empty($rawMulti)) {
        $parsed = is_array($rawMulti) ? $rawMulti : json_decode($rawMulti, true);
        if (is_array($parsed)) {
            foreach ($parsed as $item) {
                if (is_string($item) && !empty($item)) $previewList[] = trim($item);
                elseif (is_array($item) && !empty($item['preview_url'])) $previewList[] = trim($item['preview_url']);
            }
        }
    }

    if (empty($previewList) && !empty($_POST['preview_url'])) {
        $previewList[] = trim($_POST['preview_url']);
    }

    if (empty($previewList) || empty($targetHex)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'preview_url(s) and target_hex are required.']);
        exit;
    }

    $approvedGallery = [];
    foreach ($previewList as $pUrl) {
        $approved = \Services\RecolorService::approveRecolor($pUrl, $targetHex, $colorName);
        if (!empty($approved['success'])) {
            $approvedGallery[] = $approved['image_url'];
        }
    }

    if (empty($approvedGallery)) {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to approve recolored variant images.']);
        exit;
    }

    echo json_encode([
        'success' => true,
        'image_url' => $approvedGallery[0],
        'gallery' => $approvedGallery,
        'hex' => $targetHex,
        'color_name' => $colorName,
        'total_views' => count($approvedGallery)
    ]);
    exit;
}

if ($action === 'batch_preview') {
    $variantsJson = $_POST['variants'] ?? '[]';
    $variants = is_array($variantsJson) ? $variantsJson : json_decode($variantsJson, true);
    if (!is_array($variants) || empty($variants)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Valid variants array is required.']);
        exit;
    }

    $root = dirname(dirname(__DIR__));
    $imagesToProcess = [];
    $rawMulti = $_POST['images_base64'] ?? null;
    if (!empty($rawMulti)) {
        $parsed = is_array($rawMulti) ? $rawMulti : json_decode($rawMulti, true);
        if (is_array($parsed)) {
            foreach ($parsed as $item) {
                $saved = saveInputImageOrDecode($item, $root);
                if (!empty($saved)) $imagesToProcess[] = $saved;
            }
        }
    }

    if (empty($imagesToProcess)) {
        $single = trim($_POST['image_base64'] ?? ($_POST['input_image'] ?? ''));
        if (!empty($single)) {
            $saved = saveInputImageOrDecode($single, $root);
            if (!empty($saved)) $imagesToProcess[] = $saved;
        }
    }

    if (empty($imagesToProcess)) {
        http_response_code(400);
        echo json_encode(['success' => false, 'message' => 'Input image(s) required.']);
        exit;
    }

    $results = [];
    foreach ($variants as $v) {
        $vHex = trim($v['hex'] ?? '');
        $vName = trim($v['name'] ?? '');
        if (!empty($vHex)) {
            $vGallery = [];
            foreach ($imagesToProcess as $imgPath) {
                $res = \Services\RecolorService::generateRecolorPreview($imgPath, $vHex, $vName);
                if (!empty($res['success'])) {
                    $approved = \Services\RecolorService::approveRecolor($res['preview_url'], $vHex, $vName);
                    if (!empty($approved['success'])) {
                        $vGallery[] = $approved['image_url'];
                    } else {
                        $vGallery[] = $res['preview_url'];
                    }
                }
            }

            if (!empty($vGallery)) {
                $results[] = [
                    'color_name' => $vName,
                    'hex' => $vHex,
                    'image_url' => $vGallery[0],
                    'gallery' => $vGallery
                ];
            }
        }
    }

    echo json_encode(['success' => true, 'variants' => $results]);
    exit;
}

http_response_code(400);
echo json_encode(['success' => false, 'message' => "Unknown action: {$action}"]);
exit;

