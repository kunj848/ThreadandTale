<?php
// ==============================================================================
// Thread & Tale - ImageKit.io API Storage Service
// Direct REST API Upload for Products, Color Variants & Categories
// Docs: https://docs.imagekit.io/api-reference/upload-file-api/server-side-file-upload
// ==============================================================================

require_once dirname(__DIR__) . '/config/app.php';

class ImageKitService {
    private const ALLOWED_MIME_TYPES = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
    private const MAX_FILE_SIZE      = 10485760; // 10 MB
    public const FOLDER_PRODUCTS     = '/thread_and_tale/products';
    public const FOLDER_CATEGORIES   = '/thread_and_tale/categories';

    /**
     * Upload a product image to ImageKit.io
     */
    public static function uploadProductImage(array $file, string $customFileName = ''): array {
        return self::uploadFile($file, self::FOLDER_PRODUCTS, 'prod_', $customFileName);
    }

    /**
     * Upload a category image to ImageKit.io
     */
    public static function uploadCategoryImage(array $file, string $customFileName = ''): array {
        return self::uploadFile($file, self::FOLDER_CATEGORIES, 'cat_', $customFileName);
    }

    /**
     * Core Upload File method to ImageKit.io via REST API
     */
    public static function uploadFile(array $file, string $folder, string $prefix = 'img_', string $customFileName = ''): array {
        $publicKey   = env('IMAGEKIT_PUBLIC_KEY', 'public_wqLHZA2eadO+fMVuooKTfKHFgCk=');
        $privateKey  = env('IMAGEKIT_PRIVATE_KEY', 'private_UEEF+svrbGODfwkiSdjnQgqsIGQ=');
        $urlEndpoint = env('IMAGEKIT_URL_ENDPOINT', 'https://ik.imagekit.io/ycwmewe0d/');

        if (empty($privateKey)) {
            return ['success' => false, 'message' => 'ImageKit.io Private Key is not configured in .env'];
        }

        // Validate basic PHP upload structure
        if (!isset($file['error']) || is_array($file['error'])) {
            return ['success' => false, 'message' => 'Invalid file upload parameter.'];
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => self::phpUploadError($file['error'])];
        }

        // Validate size
        if ($file['size'] > self::MAX_FILE_SIZE) {
            return ['success' => false, 'message' => 'Image size exceeds maximum limit of 10 MB.'];
        }

        // Validate MIME type
        $finfo = new finfo(FILEINFO_MIME_TYPE);
        $mime  = $finfo->file($file['tmp_name']);
        if (!in_array($mime, self::ALLOWED_MIME_TYPES, true)) {
            return ['success' => false, 'message' => 'Invalid image format. Allowed: JPG, PNG, WebP, GIF.'];
        }

        $timestamp = time();
        $ext = pathinfo($file['name'] ?? '', PATHINFO_EXTENSION);
        if (empty($ext)) {
            $ext = ($mime === 'image/webp') ? 'webp' : (($mime === 'image/png') ? 'png' : 'jpg');
        }

        $fileName = !empty($customFileName) 
            ? $customFileName 
            : ($prefix . bin2hex(random_bytes(6)) . '_' . $timestamp . '.' . $ext);

        // Upload endpoint
        $uploadUrl = 'https://upload.imagekit.io/api/v1/files/upload';

        // Prepare multipart POST fields
        $cfile = new CURLFile($file['tmp_name'], $mime, $fileName);
        $postFields = [
            'file' => $cfile,
            'fileName' => $fileName,
            'folder' => $folder,
            'useUniqueFileName' => 'true'
        ];

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $uploadUrl,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $postFields,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_USERPWD => $privateKey . ':', // Basic Auth: privateKey as username, password empty
            CURLOPT_TIMEOUT => 30,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_HTTPHEADER => [
                'Accept: application/json',
                'User-Agent: ThreadAndTale-ImageKit/1.0'
            ]
        ]);

        $response = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($curlError) {
            return ['success' => false, 'message' => 'ImageKit Network Error: ' . $curlError];
        }

        $resData = json_decode($response, true);
        if ($httpCode >= 200 && $httpCode < 300 && !empty($resData['url'])) {
            return [
                'success' => true,
                'image_url' => $resData['url'],
                'file_id' => $resData['fileId'] ?? null,
                'file_name' => $resData['name'] ?? $fileName,
                'file_path' => $resData['filePath'] ?? '',
                'thumbnail_url' => $resData['thumbnailUrl'] ?? $resData['url'],
                'storage_provider' => 'ImageKit.io',
                'imagekit' => $resData
            ];
        }

        $errMsg = $resData['message'] ?? ($resData['help'] ?? 'HTTP ' . $httpCode . ' upload failed');
        return ['success' => false, 'message' => 'ImageKit Upload Error: ' . $errMsg, 'response' => $resData];
    }

    private static function phpUploadError(int $code): string {
        return match($code) {
            UPLOAD_ERR_INI_SIZE   => 'The uploaded file exceeds upload_max_filesize directive in php.ini.',
            UPLOAD_ERR_FORM_SIZE  => 'The uploaded file exceeds MAX_FILE_SIZE directive in HTML form.',
            UPLOAD_ERR_PARTIAL    => 'The file was only partially uploaded.',
            UPLOAD_ERR_NO_FILE    => 'No file was uploaded.',
            UPLOAD_ERR_NO_TMP_DIR => 'Missing a temporary folder on the server.',
            UPLOAD_ERR_CANT_WRITE => 'Failed to write file to disk.',
            UPLOAD_ERR_EXTENSION  => 'A PHP extension stopped the file upload.',
            default               => "Unknown upload error code ({$code})."
        };
    }
}

