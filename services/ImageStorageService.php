    <?php
// ==============================================================================
// Thread & Tale - Cloud & Optimized Image Storage Service
// Supports Cloudinary & Local Fallback with GD WebP optimization
// ==============================================================================

require_once dirname(__DIR__) . '/config/app.php';
require_once __DIR__ . '/ImageKitService.php';
require_once __DIR__ . '/CloudinaryService.php';

class ImageStorageService {
    private const MAX_FILE_SIZE = 10485760; // 10 MB
    private const ALLOWED_MIME_TYPES = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp',
        'image/gif'  => 'gif'
    ];
    private const MAX_WIDTH = 1200;
    private const WEBP_QUALITY = 82;

    /**
     * Upload Category Image (ImageKit Priority with Cloudinary / Local Fallback)
     */
    public static function uploadCategoryImage(array $file): array {
        // Validate structure, size, finfo MIME, and real raster image dimensions BEFORE uploading anywhere
        if (!isset($file['error']) || is_array($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => self::getUploadErrorMessage($file['error'] ?? UPLOAD_ERR_NO_FILE)];
        }
        if ((int)$file['size'] <= 0 || (int)$file['size'] > self::MAX_FILE_SIZE) {
            return ['success' => false, 'message' => 'Image size exceeds maximum limit of 10 MB.'];
        }
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);
        if (!array_key_exists($mime, self::ALLOWED_MIME_TYPES)) {
            return ['success' => false, 'message' => 'Invalid image format. Allowed: JPEG, PNG, WebP, GIF.'];
        }
        $imgInfo = @getimagesize($file['tmp_name']);
        if ($imgInfo === false || ($imgInfo[0] ?? 0) < 1 || ($imgInfo[1] ?? 0) < 1 || ($imgInfo[0] ?? 0) > 8000 || ($imgInfo[1] ?? 0) > 8000) {
            return ['success' => false, 'message' => 'Invalid or oversized image dimensions.'];
        }

        // 1. Try ImageKit.io API First (Primary)
        try {
            $ikRes = ImageKitService::uploadCategoryImage($file);
            if (!empty($ikRes['success']) && !empty($ikRes['image_url'])) {
                return $ikRes;
            }
        } catch (\Throwable $e) {
            error_log("ImageKit category upload attempt error: " . $e->getMessage());
        }

        // 2. Try Cloudinary fallback
        try {
            $cloudRes = CloudinaryService::uploadCategoryImage($file);
            if (!empty($cloudRes['success']) && !empty($cloudRes['secure_url'])) {
                return [
                    'success' => true,
                    'image_url' => $cloudRes['secure_url'],
                    'storage_provider' => 'Cloudinary',
                    'cloudinary' => $cloudRes
                ];
            }
        } catch (\Throwable $e) {
            error_log("Cloudinary category upload attempt: " . $e->getMessage());
        }

        $destDir = ROOT_PATH . '/assets/images/categories';
        if (!is_dir($destDir)) {
            mkdir($destDir, 0755, true);
        }

        $ext = self::ALLOWED_MIME_TYPES[$mime] ?? 'jpg';
        $filename = 'cat_' . bin2hex(random_bytes(8)) . '_' . time() . '.' . $ext;
        $destPath = $destDir . '/' . $filename;

        if (move_uploaded_file($file['tmp_name'], $destPath) || copy($file['tmp_name'], $destPath)) {
            return [
                'success' => true,
                'image_url' => 'assets/images/categories/' . $filename,
                'storage_provider' => 'Local Resilient Storage',
                'filename' => $filename
            ];
        }

        return ['success' => false, 'message' => 'Could not save category image to storage.'];
    }

    public static function uploadProductImage(array $file): array {
        // 1. Check basic PHP upload error
        if (!isset($file['error']) || is_array($file['error'])) {
            return ['success' => false, 'message' => 'Invalid file upload parameter.'];
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => self::getUploadErrorMessage($file['error'])];
        }

        // 2. Validate File Size
        if ($file['size'] > self::MAX_FILE_SIZE) {
            return ['success' => false, 'message' => 'Image size exceeds the maximum limit of 5 MB.'];
        }

        // 3. Validate MIME Type and Content
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime = $finfo->file($file['tmp_name']);

        if (!array_key_exists($mime, self::ALLOWED_MIME_TYPES)) {
            return ['success' => false, 'message' => 'Invalid image format. Allowed formats: JPEG, PNG, and WebP.'];
        }

        // Reject SVG or executable formats
        if (str_contains($mime, 'svg') || str_contains($mime, 'xml') || str_contains($mime, 'html')) {
            return ['success' => false, 'message' => 'SVG and non-raster image formats are not permitted for security reasons.'];
        }

        // 4. Verify Image Content with GD
        $imgInfo = @getimagesize($file['tmp_name']);
        if ($imgInfo === false) {
            return ['success' => false, 'message' => 'File is corrupted or not a valid image.'];
        }

        // 1. Try ImageKit.io API First (Primary User Requirement)
        try {
            $ikRes = ImageKitService::uploadProductImage($file);
            if (!empty($ikRes['success']) && !empty($ikRes['image_url'])) {
                return $ikRes;
            }
        } catch (\Throwable $e) {
            error_log("ImageKit upload exception: " . $e->getMessage());
        }

        // 2. Try Cloudinary fallback
        try {
            $cloudRes = CloudinaryService::uploadProductImage($file);
            if (!empty($cloudRes['success']) && !empty($cloudRes['secure_url'])) {
                return [
                    'success' => true,
                    'image_url' => $cloudRes['secure_url'],
                    'storage_provider' => 'Cloudinary',
                    'cloudinary' => $cloudRes
                ];
            }
        } catch (\Throwable $e) {}

        // 5. Optimize & Convert to WebP using GD
        $optimizedPath = self::optimizeAndConvertToWebP($file['tmp_name'], $mime, $imgInfo[0], $imgInfo[1]);
        if (!$optimizedPath || !file_exists($optimizedPath)) {
            return ['success' => false, 'message' => 'Failed to process and optimize image.'];
        }

        $uniqueFilename = 'prod_' . bin2hex(random_bytes(8)) . '_' . time() . '.webp';

        // 6. Check if Supabase Storage is configured
        $supabaseUrl = env('SUPABASE_URL', '');
        $supabaseKey = env('SUPABASE_SERVICE_ROLE_KEY', env('SUPABASE_ANON_KEY', ''));
        $bucket = env('SUPABASE_STORAGE_BUCKET', 'products');

        if (!empty($supabaseUrl) && !empty($supabaseKey)) {
            $cloudResult = self::uploadToSupabaseStorage($optimizedPath, $uniqueFilename, $supabaseUrl, $supabaseKey, $bucket);
            @unlink($optimizedPath); // Clean up temp file
            if ($cloudResult['success']) {
                return [
                    'success' => true,
                    'image_url' => $cloudResult['public_url'],
                    'storage_provider' => 'Supabase Cloud Storage',
                    'filename' => $uniqueFilename
                ];
            }
            error_log("Supabase Storage upload error: " . $cloudResult['message']);
        }

        // 7. Local Storage Destination
        $destinationDir = ROOT_PATH . '/assets/uploads/products';
        if (!is_dir($destinationDir)) {
            mkdir($destinationDir, 0755, true);
        }

        $destinationPath = $destinationDir . '/' . $uniqueFilename;
        if (!copy($optimizedPath, $destinationPath)) {
            @unlink($optimizedPath);
            return ['success' => false, 'message' => 'Could not save optimized image to storage.'];
        }

        @unlink($optimizedPath);
        $publicUrl = 'assets/uploads/products/' . $uniqueFilename;

        // 8. Auto-Sync Image to MongoDB Atlas Cloud Storage for Universal Multi-Server Access (Render & Local)
        try {
            require_once __DIR__ . '/MongoDBService.php';
            $mongo = MongoDBService::getInstance();
            if ($mongo->isConnected() && file_exists($destinationPath)) {
                $imgData = base64_encode(file_get_contents($destinationPath));
                $mongo->delete('product_images', ['filename' => $uniqueFilename]);
                $mongo->insertOne('product_images', [
                    '_id' => $uniqueFilename,
                    'filename' => $uniqueFilename,
                    'mime' => 'image/webp',
                    'data' => $imgData,
                    'size' => filesize($destinationPath),
                    'created_at' => date('Y-m-d H:i:s')
                ]);
            }
        } catch (\Throwable $mongoImgEx) {
            error_log("[ImageStorageService Atlas Sync] " . $mongoImgEx->getMessage());
        }

        return [
            'success' => true,
            'image_url' => $publicUrl,
            'storage_provider' => 'Atlas Cloud Synchronized WebP Storage',
            'filename' => $uniqueFilename
        ];
    }

    private static function optimizeAndConvertToWebP(string $sourcePath, string $mime, int $origWidth, int $origHeight): ?string {
        $srcImage = match($mime) {
            'image/jpeg' => @imagecreatefromjpeg($sourcePath),
            'image/png'  => @imagecreatefrompng($sourcePath),
            'image/webp' => @imagecreatefromwebp($sourcePath),
            default      => null
        };

        if (!$srcImage) return null;

        $newWidth = $origWidth;
        $newHeight = $origHeight;
        if ($origWidth > self::MAX_WIDTH) {
            $newWidth = self::MAX_WIDTH;
            $newHeight = (int)floor($origHeight * (self::MAX_WIDTH / $origWidth));
        }

        $destImage = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($destImage, false);
        imagesavealpha($destImage, true);
        $transparent = imagecolorallocatealpha($destImage, 255, 255, 255, 127);
        imagefilledrectangle($destImage, 0, 0, $newWidth, $newHeight, $transparent);

        imagecopyresampled($destImage, $srcImage, 0, 0, 0, 0, $newWidth, $newHeight, $origWidth, $origHeight);

        $tmpWebp = sys_get_temp_dir() . '/' . uniqid('opt_', true) . '.webp';
        imagewebp($destImage, $tmpWebp, self::WEBP_QUALITY);

        imagedestroy($srcImage);
        imagedestroy($destImage);

        return $tmpWebp;
    }

    private static function uploadToSupabaseStorage(string $filePath, string $filename, string $url, string $key, string $bucket): array {
        $endpoint = rtrim($url, '/') . "/storage/v1/object/{$bucket}/{$filename}";
        $fileData = file_get_contents($filePath);

        $ch = curl_init($endpoint);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $fileData);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "apikey: {$key}",
            "Authorization: Bearer {$key}",
            "Content-Type: image/webp"
        ]);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);

        if ($httpCode >= 200 && $httpCode < 300) {
            $publicUrl = rtrim($url, '/') . "/storage/v1/object/public/{$bucket}/{$filename}";
            return ['success' => true, 'public_url' => $publicUrl];
        }

        return ['success' => false, 'message' => "HTTP {$httpCode}: " . ($response ?: $err)];
    }

    public static function deleteImage(?string $imageUrl): bool {
        if (empty($imageUrl)) return true;

        $normalized = str_replace('\\', '/', $imageUrl);
        if (str_starts_with($normalized, 'assets/uploads/products/')) {
            $filename = basename($normalized);
            if (preg_match('/^[a-zA-Z0-9_\-\.]+$/', $filename)) {
                $targetFile = ROOT_PATH . '/assets/uploads/products/' . $filename;
                if (file_exists($targetFile) && is_file($targetFile)) {
                    return @unlink($targetFile);
                }
            }
        }
        return true;
    }

    private static function getUploadErrorMessage(int $code): string {
        return match ($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File exceeds maximum upload size.',
            UPLOAD_ERR_PARTIAL => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
            UPLOAD_ERR_EXTENSION => 'File upload stopped by PHP extension.',
            default => 'Unknown upload error.'
        };
    }
}
