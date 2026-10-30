<?php
// ==============================================================================
// Thread & Tale - SKU Generation Service
// Automatic 12-digit numeric SKU: [2-digit category code][10-digit unique ID]
// Category codes are derived from stable DB category IDs (never hardcoded names).
// ==============================================================================

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/services/MongoDBService.php';

class SkuService {
    // Max retries on duplicate-key collision
    private const MAX_RETRIES = 10;

    // -------------------------------------------------------------------------
    // Get or create a stable 2-digit code for a category ID.
    // Code = zero-padded category ID, capped at 99.
    // If category_id > 99, we hash it mod 99 + 1 to fit 2 digits.
    // This is stable because it only depends on the category primary key,
    // which never changes once assigned.
    // -------------------------------------------------------------------------
    public static function getCategoryCode(int $categoryId): string {
        $db = Database::getInstance();
        $cat = $db->fetchOne("SELECT id FROM categories WHERE id = :id", ['id' => $categoryId]);
        if (!$cat) {
            // Also check MongoDB if not in SQLite
            try {
                $mongo = MongoDBService::getInstance();
                if ($mongo->isConnected()) {
                    $catDoc = $mongo->findOne('categories', ['id' => $categoryId]);
                    if (!$catDoc) {
                        throw new InvalidArgumentException("Category ID $categoryId does not exist.");
                    }
                } else {
                    throw new InvalidArgumentException("Category ID $categoryId does not exist.");
                }
            } catch (InvalidArgumentException $e) {
                throw $e;
            } catch (Throwable $e) {
                throw new InvalidArgumentException("Category ID $categoryId does not exist.");
            }
        }
        // Map to 2-digit code
        $code = $categoryId <= 99 ? $categoryId : (($categoryId % 99) + 1);
        return str_pad((string)$code, 2, '0', STR_PAD_LEFT);
    }

    // -------------------------------------------------------------------------
    // Generate a unique 12-digit numeric SKU.
    // Format: CC XXXXXXXXXX  (2-digit category code + 10-digit unique part)
    // The unique part is a cryptographically random 10-digit number.
    // Unique indexes on SQLite & MongoDB Atlas enforce final uniqueness.
    // -------------------------------------------------------------------------
    public static function generateSku(int $categoryId): string {
        $catCode = self::getCategoryCode($categoryId);

        for ($attempt = 0; $attempt < self::MAX_RETRIES; $attempt++) {
            $randomPart = self::randomTenDigits();
            $sku = $catCode . $randomPart;

            // Verify exactly 12 digits
            if (strlen($sku) !== 12 || !ctype_digit($sku)) {
                continue;
            }

            // Check for collision in both SQLite and MongoDB Atlas
            if (!self::skuExists($sku)) {
                return $sku;
            }
            // Collision: retry with new random part
        }

        throw new RuntimeException("Failed to generate a unique SKU after " . self::MAX_RETRIES . " attempts.");
    }

    // -------------------------------------------------------------------------
    // Validate that a given SKU is exactly 12 numeric digits
    // and the first 2 digits match the category code.
    // -------------------------------------------------------------------------
    public static function validateSku(string $sku, int $categoryId): bool {
        if (strlen($sku) !== 12 || !ctype_digit($sku)) {
            return false;
        }
        $catCode = self::getCategoryCode($categoryId);
        return str_starts_with($sku, $catCode);
    }

    // -------------------------------------------------------------------------
    // Check whether an SKU already exists in either SQLite or MongoDB Atlas.
    // -------------------------------------------------------------------------
    public static function skuExists(string $sku, ?int $excludeProductId = null): bool {
        // 1. Check SQLite
        $db = Database::getInstance();
        if ($excludeProductId !== null) {
            $row = $db->fetchOne(
                "SELECT id FROM products WHERE sku = :sku AND id != :id",
                ['sku' => $sku, 'id' => $excludeProductId]
            );
        } else {
            $row = $db->fetchOne("SELECT id FROM products WHERE sku = :sku", ['sku' => $sku]);
        }
        if ($row !== null) {
            return true;
        }

        // 2. Check MongoDB Atlas
        try {
            $mongo = MongoDBService::getInstance();
            if ($mongo->isConnected()) {
                $filter = ['sku' => $sku];
                if ($excludeProductId !== null) {
                    $filter['sqlite_id'] = ['$ne' => $excludeProductId];
                }
                $doc = $mongo->findOne('products', $filter);
                if ($doc !== null) {
                    return true;
                }
            }
        } catch (Throwable $e) {
            error_log("MongoDB skuExists check error: " . $e->getMessage());
        }

        return false;
    }

    // Legacy compatibility alias
    public static function skuExistsInSqlite(string $sku, ?int $excludeProductId = null): bool {
        return self::skuExists($sku, $excludeProductId);
    }

    // -------------------------------------------------------------------------
    // Generate a cryptographically random 10-digit numeric string.
    // -------------------------------------------------------------------------
    private static function randomTenDigits(): string {
        $min = 1000000000;
        $max = 9999999999;
        $n = random_int($min, $max);
        return (string)$n;
    }
}
