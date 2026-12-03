CREATE DATABASE IF NOT EXISTS `threadtale`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `threadtale`;

CREATE TABLE IF NOT EXISTS `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `mongo_id` VARCHAR(64) NULL UNIQUE,
  `customer_uid` VARCHAR(64) NULL UNIQUE,
  `username` VARCHAR(120) NOT NULL DEFAULT '',
  `email` VARCHAR(190) NOT NULL UNIQUE,
  `phone` VARCHAR(32) NULL,
  `password_hash` VARCHAR(255) NULL,
  `auth_provider` VARCHAR(40) NOT NULL DEFAULT 'standard',
  `is_verified` TINYINT(1) NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `last_login_at` VARCHAR(32) NULL,
  `last_login_ip` VARCHAR(64) NULL,
  `raw_json` LONGTEXT NULL,
  `created_at` VARCHAR(32) NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admins` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `mongo_id` VARCHAR(64) NULL UNIQUE,
  `username` VARCHAR(120) NULL,
  `name` VARCHAR(150) NULL,
  `email` VARCHAR(190) NOT NULL UNIQUE,
  `role` VARCHAR(50) NOT NULL DEFAULT 'admin',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `raw_json` LONGTEXT NULL,
  `created_at` VARCHAR(32) NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `admin_otps` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `mongo_id` VARCHAR(64) NULL UNIQUE,
  `email` VARCHAR(190) NOT NULL,
  `purpose` VARCHAR(64) NULL,
  `expires_at` VARCHAR(32) NULL,
  `raw_json` LONGTEXT NULL,
  `created_at` VARCHAR(32) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `legacy_id` BIGINT NULL,
  `mongo_id` VARCHAR(64) NULL UNIQUE,
  `name` VARCHAR(150) NOT NULL DEFAULT '',
  `slug` VARCHAR(160) NOT NULL UNIQUE,
  `description` TEXT NULL,
  `image_url` VARCHAR(500) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `raw_json` LONGTEXT NULL,
  `created_at` VARCHAR(32) NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `products` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `legacy_id` BIGINT NULL,
  `mongo_id` VARCHAR(64) NULL UNIQUE,
  `sku` VARCHAR(100) NULL,
  `name` VARCHAR(255) NOT NULL DEFAULT '',
  `slug` VARCHAR(255) NOT NULL UNIQUE,
  `category_name` VARCHAR(120) NULL,
  `price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `sale_price` DECIMAL(12,2) NULL,
  `stock_quantity` INT NOT NULL DEFAULT 0,
  `status` VARCHAR(40) NOT NULL DEFAULT 'active',
  `image_url` VARCHAR(500) NULL,
  `description` LONGTEXT NULL,
  `variants_json` LONGTEXT NULL,
  `raw_json` LONGTEXT NULL,
  `created_at` VARCHAR(32) NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_products_sku` (`sku`),
  INDEX `idx_products_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `product_images` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `mongo_id` VARCHAR(64) NULL UNIQUE,
  `product_id` VARCHAR(64) NULL,
  `file_name` VARCHAR(255) NULL,
  `image_url` VARCHAR(500) NULL,
  `raw_json` LONGTEXT NULL,
  `created_at` VARCHAR(32) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `inventory_logs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `mongo_id` VARCHAR(64) NULL UNIQUE,
  `product_id` VARCHAR(64) NULL,
  `sku` VARCHAR(100) NULL,
  `previous_stock` INT NOT NULL DEFAULT 0,
  `new_stock` INT NOT NULL DEFAULT 0,
  `reason` VARCHAR(255) NULL,
  `actor` VARCHAR(150) NULL,
  `raw_json` LONGTEXT NULL,
  `created_at` VARCHAR(32) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `orders` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `mongo_id` VARCHAR(64) NULL UNIQUE,
  `order_number` VARCHAR(64) NOT NULL UNIQUE,
  `user_id` BIGINT NULL,
  `customer_name` VARCHAR(160) NOT NULL DEFAULT '',
  `customer_email` VARCHAR(190) NOT NULL DEFAULT '',
  `customer_phone` VARCHAR(32) NOT NULL DEFAULT '',
  `shipping_address` TEXT NULL,
  `permanent_address` TEXT NULL,
  `state` VARCHAR(100) NULL,
  `district` VARCHAR(100) NULL,
  `taluka` VARCHAR(100) NULL,
  `postal_code` VARCHAR(20) NULL,
  `total_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `status` VARCHAR(50) NOT NULL DEFAULT 'confirmed',
  `payment_status` VARCHAR(50) NOT NULL DEFAULT 'cod',
  `payment_method` VARCHAR(50) NOT NULL DEFAULT 'COD',
  `invoice_pdf` VARCHAR(500) NULL,
  `raw_json` LONGTEXT NULL,
  `created_at` VARCHAR(32) NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  INDEX `idx_orders_email` (`customer_email`),
  INDEX `idx_orders_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `order_items` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `order_number` VARCHAR(64) NOT NULL,
  `product_id` VARCHAR(64) NULL,
  `product_name` VARCHAR(255) NOT NULL DEFAULT '',
  `sku` VARCHAR(100) NULL,
  `size` VARCHAR(32) NULL,
  `color` VARCHAR(64) NULL,
  `unit_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `quantity` INT NOT NULL DEFAULT 1,
  `total_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `image_url` VARCHAR(500) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_oi_order_num` (`order_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `wishlists` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `mongo_id` VARCHAR(64) NULL UNIQUE,
  `user_id` VARCHAR(64) NULL,
  `user_email` VARCHAR(190) NOT NULL,
  `product_id` VARCHAR(64) NOT NULL,
  `product_slug` VARCHAR(255) NULL,
  `product_name` VARCHAR(255) NULL,
  `product_price` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
  `product_image` VARCHAR(500) NULL,
  `raw_json` LONGTEXT NULL,
  `created_at` VARCHAR(32) NULL,
  UNIQUE KEY `uniq_wishlist_user_prod` (`user_email`, `product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `shipment_tracking` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `mongo_id` VARCHAR(64) NULL UNIQUE,
  `order_number` VARCHAR(64) NOT NULL UNIQUE,
  `tracking_number` VARCHAR(100) NULL,
  `courier_provider` VARCHAR(100) NULL,
  `current_status` VARCHAR(80) NULL,
  `current_location` VARCHAR(190) NULL,
  `estimated_delivery` VARCHAR(64) NULL,
  `raw_json` LONGTEXT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `textile_suppliers` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `mongo_id` VARCHAR(64) NULL UNIQUE,
  `name` VARCHAR(180) NOT NULL DEFAULT '',
  `email` VARCHAR(190) NULL,
  `phone` VARCHAR(40) NULL,
  `city` VARCHAR(120) NULL,
  `raw_json` LONGTEXT NULL,
  `created_at` VARCHAR(32) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `audit_logs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `mongo_id` VARCHAR(64) NULL UNIQUE,
  `action` VARCHAR(120) NULL,
  `actor` VARCHAR(150) NULL,
  `details` TEXT NULL,
  `ip_address` VARCHAR(64) NULL,
  `raw_json` LONGTEXT NULL,
  `created_at` VARCHAR(32) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `login_logs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `mongo_id` VARCHAR(64) NULL UNIQUE,
  `email` VARCHAR(190) NULL,
  `status` VARCHAR(40) NULL,
  `ip_address` VARCHAR(64) NULL,
  `raw_json` LONGTEXT NULL,
  `created_at` VARCHAR(32) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `mail_logs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `mongo_id` VARCHAR(64) NULL UNIQUE,
  `recipient` VARCHAR(190) NULL,
  `subject` VARCHAR(255) NULL,
  `status` VARCHAR(40) NULL,
  `raw_json` LONGTEXT NULL,
  `created_at` VARCHAR(32) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `user_security_logs` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `mongo_id` VARCHAR(64) NULL UNIQUE,
  `user_id` BIGINT NULL,
  `email` VARCHAR(190) NULL,
  `action` VARCHAR(80) NULL,
  `status` VARCHAR(40) NULL,
  `ip_address` VARCHAR(64) NULL,
  `details` TEXT NULL,
  `raw_json` LONGTEXT NULL,
  `created_at` VARCHAR(32) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `app_sync` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `mongo_id` VARCHAR(64) NULL UNIQUE,
  `sync_key` VARCHAR(120) NULL UNIQUE,
  `version` VARCHAR(64) NULL,
  `raw_json` LONGTEXT NULL,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `sync_logs` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `collection_name` VARCHAR(80) NOT NULL,
  `operation` VARCHAR(32) NOT NULL,
  `record_key` VARCHAR(190) NULL,
  `status` VARCHAR(24) NOT NULL DEFAULT 'success',
  `error_message` TEXT NULL,
  `synced_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX `idx_sync_status` (`status`),
  INDEX `idx_sync_coll` (`collection_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
