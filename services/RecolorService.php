<?php
namespace Services;

require_once __DIR__ . '/ImageStorageService.php';
require_once __DIR__ . '/MongoDBService.php';

class RecolorService {

    /**
     * Generate an AI recolored image preview from an input product image and a target HEX color.
     */
    public static function generateRecolorPreview(string $inputImagePath, string $targetHex, string $colorName = ''): array {
        $root = dirname(__DIR__);
        $resolvedInput = self::resolveAbsolutePath($inputImagePath);
        
        if (!file_exists($resolvedInput)) {
            return [
                'success' => false,
                'message' => "Input image not found: " . basename($inputImagePath)
            ];
        }

        // Validate HEX
        $cleanHex = trim($targetHex);
        if (!preg_match('/^#[a-f0-9]{6}$/i', $cleanHex) && !preg_match('/^#[a-f0-9]{3}$/i', $cleanHex)) {
            return [
                'success' => false,
                'message' => "Invalid HEX color format: {$targetHex}"
            ];
        }

        // Prepare preview destination
        $safeHex = str_replace('#', '', strtolower($cleanHex));
        $uniqueId = substr(md5(uniqid(mt_rand(), true)), 0, 8);
        $previewRelPath = "assets/uploads/products/recolor_preview_{$safeHex}_{$uniqueId}.webp";
        $previewAbsPath = $root . '/' . $previewRelPath;

        $pythonBin = 'C:\\Users\\Kunj_Khatri\\AppData\\Local\\Programs\\Python\\Python314\\python.exe';
        if (!file_exists($pythonBin)) {
            $pythonBin = 'python';
        }
        $scriptPath = escapeshellarg($root . '/ai_services/costume_recolor_ai.py');
        $inArg = escapeshellarg($resolvedInput);
        $outArg = escapeshellarg($previewAbsPath);
        $hexArg = escapeshellarg($cleanHex);

        $cmd = "{$pythonBin} {$scriptPath} --input {$inArg} --output {$outArg} --hex {$hexArg} 2>&1";
        $output = shell_exec($cmd);

        if (!file_exists($previewAbsPath) || filesize($previewAbsPath) < 1000) {
            return [
                'success' => false,
                'message' => 'AI Recolor engine could not complete segmentation.',
                'debug' => $output
            ];
        }

        return [
            'success' => true,
            'message' => 'AI recolor generated successfully.',
            'preview_url' => $previewRelPath,
            'target_hex' => $cleanHex,
            'color_name' => $colorName,
            'original_url' => $inputImagePath
        ];
    }

    /**
     * Approve AI-generated recolor image and promote it to permanent product variant.
     */
    public static function approveRecolor(string $previewPath, string $targetHex, string $colorName = ''): array {
        $root = dirname(__DIR__);
        $resolvedPreview = self::resolveAbsolutePath($previewPath);

        if (!file_exists($resolvedPreview)) {
            return [
                'success' => false,
                'message' => 'Preview image file does not exist or expired.'
            ];
        }

        $safeHex = str_replace('#', '', strtolower($targetHex));
        $permFileName = 'prod_recolor_' . $safeHex . '_' . time() . '.webp';
        $permRelPath = "assets/uploads/products/{$permFileName}";
        $permAbsPath = $root . '/' . $permRelPath;

        // Save local copy
        @copy($resolvedPreview, $permAbsPath);

        // Upload directly to ImageKit.io REST API
        $finalImageUrl = $permRelPath;
        try {
            if (class_exists('\\ImageKitService') || file_exists(__DIR__ . '/ImageKitService.php')) {
                require_once __DIR__ . '/ImageKitService.php';
                $ikFile = [
                    'name' => $permFileName,
                    'type' => 'image/webp',
                    'tmp_name' => $resolvedPreview,
                    'error' => UPLOAD_ERR_OK,
                    'size' => filesize($resolvedPreview)
                ];
                $ikRes = \ImageKitService::uploadProductImage($ikFile, $permFileName);
                if (!empty($ikRes['success']) && !empty($ikRes['image_url'])) {
                    $finalImageUrl = $ikRes['image_url'];
                }
            }
        } catch (\Throwable $e) {
            error_log("Recolor ImageKit upload error: " . $e->getMessage());
        }

        return [
            'success' => true,
            'image_url' => $finalImageUrl,
            'local_path' => $permRelPath,
            'color_name' => $colorName ?: 'Custom ' . strtoupper($targetHex),
            'hex' => $targetHex
        ];
    }

    private static function resolveAbsolutePath(string $path): string {
        $root = dirname(__DIR__);
        $path = str_replace(['\\', '/'], DIRECTORY_SEPARATOR, $path);
        if (file_exists($path)) {
            return realpath($path);
        }
        $appended = $root . DIRECTORY_SEPARATOR . ltrim($path, DIRECTORY_SEPARATOR);
        if (file_exists($appended)) {
            return realpath($appended);
        }
        return $appended;
    }
}
