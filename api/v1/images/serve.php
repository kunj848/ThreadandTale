<?php
// ==============================================================================
// Thread & Tale - Dynamic Cloud Image Resolver & Auto-Cache Fallback
// Resolves missing local uploads directly from MongoDB Atlas Cloud Storage
// ==============================================================================

require_once dirname(__DIR__, 3) . '/config/app.php';
require_once dirname(__DIR__, 3) . '/services/MongoDBService.php';

$filename = basename(trim($_GET['file'] ?? ''));
if (empty($filename) || !preg_match('/^[A-Za-z0-9._\-]{1,180}$/', $filename)) {
    http_response_code(404);
    die('Image not found');
}

$allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
$localPath = ROOT_PATH . '/assets/uploads/products/' . $filename;

// 1. If file exists locally on disk, serve it with strict raster MIME & nosniff
if (file_exists($localPath)) {
    $mime = mime_content_type($localPath) ?: 'image/webp';
    if (!in_array($mime, $allowedMimes, true)) {
        $mime = 'application/octet-stream';
    }
    header("X-Content-Type-Options: nosniff");
    header("Content-Type: {$mime}");
    header("Cache-Control: public, max-age=86400");
    readfile($localPath);
    exit;
}

// 2. Otherwise fetch from MongoDB Atlas product_images collection
try {
    $mongo = MongoDBService::getInstance();
    if ($mongo->isConnected()) {
        $doc = $mongo->findOne('product_images', ['filename' => $filename]);
        if (!$doc) {
            $doc = $mongo->findOne('product_images', ['_id' => $filename]);
        }

        if ($doc && !empty($doc['data'])) {
            $binary = base64_decode($doc['data']);
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $detectedMime = $finfo->buffer($binary) ?: 'image/webp';
            if (!in_array($detectedMime, $allowedMimes, true)) {
                http_response_code(415);
                die('Unsupported media content');
            }

            // Cache it locally so subsequent requests are served instantly by Apache
            $dir = dirname($localPath);
            if (!is_dir($dir)) {
                @mkdir($dir, 0755, true);
            }
            @file_put_contents($localPath, $binary);

            header("X-Content-Type-Options: nosniff");
            header("Content-Type: {$detectedMime}");
            header("Cache-Control: public, max-age=86400");
            echo $binary;
            exit;
        }
    }
} catch (\Throwable $e) {
    error_log("[Image Server Error] " . $e->getMessage());
}

// 3. Fallback placeholder if not found anywhere
$placeholder = ROOT_PATH . '/assets/images/placeholder.jpg';
if (file_exists($placeholder)) {
    header("Content-Type: image/jpeg");
    header("Cache-Control: public, max-age=3600");
    readfile($placeholder);
    exit;
}

http_response_code(404);
die('Image not found');

