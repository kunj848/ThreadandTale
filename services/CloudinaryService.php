<?php
// ==============================================================================
// Thread & Tale - Cloudinary Image Upload Service
// Secure backend Cloudinary integration with signed & unsigned fallback
// ==============================================================================

require_once dirname(__DIR__) . '/config/app.php';

class CloudinaryService {
    private const ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    private const MAX_FILE_SIZE      = 10485760; // 10 MB
    public const FOLDER_PRODUCTS     = 'thread_and_tale/products';
    public const FOLDER_CATEGORIES   = 'thread_and_tale/categories';

    /**
     * Upload a product image to Cloudinary
     */
    public static function uploadProductImage(array $file, string $altText = ''): array {
        return self::uploadFile($file, self::FOLDER_PRODUCTS, 'prod_', $altText);
    }

    /**
     * Upload a category image to Cloudinary
     */
    public static function uploadCategoryImage(array $file, string $altText = ''): array {
        return self::uploadFile($file, self::FOLDER_CATEGORIES, 'cat_', $altText);
    }

    /**
     * Generic robust Cloudinary upload
     */
    private static function uploadFile(array $file, string $folder, string $prefix, string $altText = ''): array {
        $cloudName  = env('CLOUDINARY_CLOUD_NAME', 'dcltmwvfl');
        $apiKey     = env('CLOUDINARY_API_KEY', '174926328378937');
        $apiSecret  = env('CLOUDINARY_API_SECRET', '');

        if (empty($cloudName)) {
            return ['success' => false, 'message' => 'Cloudinary Cloud Name is not configured in .env'];
        }

        // --- Basic PHP upload error check ---
        if (!isset($file['error']) || is_array($file['error'])) {
            return ['success' => false, 'message' => 'Invalid file upload parameter.'];
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => self::phpUploadError($file['error'])];
        }

        // --- File size ---
        if ($file['size'] > self::MAX_FILE_SIZE) {
            return ['success' => false, 'message' => 'Image exceeds maximum size of 10 MB.'];
        }

        // --- MIME type validation ---
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($file['tmp_name']);
        if (!in_array($mime, self::ALLOWED_MIME_TYPES, true)) {
            return ['success' => false, 'message' => 'Invalid image type. Allowed: JPEG, PNG, WebP, GIF.'];
        }

        // --- Verify image integrity ---
        $imgInfo = @getimagesize($file['tmp_name']);
        if ($imgInfo === false) {
            return ['success' => false, 'message' => 'File is not a valid image.'];
        }

        $timestamp = time();
        $publicId  = $folder . '/' . $prefix . bin2hex(random_bytes(8)) . '_' . $timestamp;
        $uploadUrl = "https://api.cloudinary.com/v1_1/{$cloudName}/image/upload";

        $postFields = [
            'file'      => new CURLFile($file['tmp_name'], $mime, basename($file['name'])),
            'folder'    => $folder,
        ];

        // Signed upload if API secret is provided and valid
        $hasValidSecret = !empty($apiSecret) && $apiSecret !== 'YOUR_ROTATED_API_SECRET';

        if ($hasValidSecret && !empty($apiKey)) {
            $paramsToSign = [
                'folder'    => $folder,
                'public_id' => $publicId,
                'timestamp' => $timestamp,
            ];
            ksort($paramsToSign);

            $sigString = '';
            foreach ($paramsToSign as $k => $v) {
                $sigString .= "{$k}={$v}&";
            }
            $sigString .= $apiSecret;
            $signature  = sha1($sigString);

            $postFields['api_key']   = $apiKey;
            $postFields['timestamp'] = $timestamp;
            $postFields['signature'] = $signature;
            $postFields['public_id'] = $publicId;
        } else {
            // Unsigned preset fallback
            $postFields['upload_preset'] = env('CLOUDINARY_UPLOAD_PRESET', 'ml_default');
        }

        $ch = curl_init($uploadUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
        curl_setopt($ch, CURLOPT_TIMEOUT, 30);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

        $response  = curl_exec($ch);
        $httpCode  = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            error_log("Cloudinary cURL error: $curlError");
            return ['success' => false, 'message' => 'Network error during Cloudinary upload: ' . $curlError];
        }

        $result = json_decode($response, true);

        if ($httpCode !== 200 || empty($result['secure_url'])) {
            $errMsg = $result['error']['message'] ?? "HTTP $httpCode upload failed";
            error_log("Cloudinary upload error: $errMsg | Response: $response");
            return ['success' => false, 'message' => 'Cloudinary upload failed: ' . $errMsg];
        }

        return [
            'success'    => true,
            'secure_url' => $result['secure_url'],
            'public_id'  => $result['public_id']  ?? $publicId,
            'width'      => $result['width']      ?? null,
            'height'     => $result['height']     ?? null,
            'format'     => $result['format']     ?? null,
            'bytes'      => $result['bytes']      ?? null,
            'alt_text'   => $altText,
        ];
    }

    /**
     * Delete an image from Cloudinary by public_id
     */
    public static function deleteByPublicId(string $publicId): bool {
        $cloudName = env('CLOUDINARY_CLOUD_NAME', 'dcltmwvfl');
        $apiKey    = env('CLOUDINARY_API_KEY', '174926328378937');
        $apiSecret = env('CLOUDINARY_API_SECRET', '');

        if (empty($cloudName) || empty($apiKey) || empty($apiSecret) || empty($publicId)) {
            return false;
        }

        $timestamp  = time();
        $sigString  = "public_id={$publicId}&timestamp={$timestamp}" . $apiSecret;
        $signature  = sha1($sigString);
        $destroyUrl = "https://api.cloudinary.com/v1_1/{$cloudName}/image/destroy";

        $ch = curl_init($destroyUrl);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query([
            'public_id' => $publicId,
            'api_key'   => $apiKey,
            'timestamp' => $timestamp,
            'signature' => $signature,
        ]));
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $result = json_decode($response, true);
        return ($result['result'] ?? '') === 'ok';
    }

    private static function phpUploadError(int $code): string {
        return match($code) {
            UPLOAD_ERR_INI_SIZE, UPLOAD_ERR_FORM_SIZE => 'File exceeds upload size limit.',
            UPLOAD_ERR_PARTIAL    => 'File was only partially uploaded.',
            UPLOAD_ERR_NO_FILE    => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing temporary folder.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
            default               => 'Upload error (code ' . $code . ').',
        };
    }
}
