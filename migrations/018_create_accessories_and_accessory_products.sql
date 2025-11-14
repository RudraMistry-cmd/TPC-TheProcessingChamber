-- Migration: 018_create_accessories_and_accessory_products.sql
-- Creates `accessories` and `accessory_products` tables.
-- MySQL-compatible; import via phpMyAdmin or run with mysql client.

SET FOREIGN_KEY_CHECKS = 0;

-- Accessories table (similar to categories but simpler)
CREATE TABLE IF NOT EXISTS `accessories` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(191) NOT NULL,
  `slug` VARCHAR(191) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `icon` VARCHAR(100) DEFAULT NULL,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_accessories_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Accessory products table (mirrors products table conventions)
CREATE TABLE IF NOT EXISTS `accessory_products` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(191) NOT NULL,
  `slug` VARCHAR(191) DEFAULT NULL,
  `description` TEXT DEFAULT NULL,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `stock` INT NOT NULL DEFAULT 0,
  `image` VARCHAR(255) DEFAULT NULL,
  `accessory_id` INT UNSIGNED DEFAULT NULL,
  `featured` TINYINT(1) NOT NULL DEFAULT 0,
  `specifications` TEXT DEFAULT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_accessory_products_accessory_id` (`accessory_id`),
  KEY `idx_accessory_products_slug` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Add foreign key constraint (safe: add only if accessories table exists)
ALTER TABLE `accessory_products`
  ADD CONSTRAINT `fk_accessory_products_accessory`
  FOREIGN KEY (`accessory_id`) REFERENCES `accessories`(`id`) ON DELETE SET NULL ON UPDATE CASCADE;

SET FOREIGN_KEY_CHECKS = 1;

-- Optional sample data (comment out if you don't want sample rows)
INSERT INTO `accessories` (`name`, `slug`, `description`, `icon`) VALUES
('Phone Accessories','phone-accessories','Assorted phone related accessories', 'fas fa-mobile-alt')
ON DUPLICATE KEY UPDATE name=VALUES(name);

INSERT INTO `accessory_products` (`name`, `slug`, `description`, `price`, `stock`, `image`, `accessory_id`, `featured`, `specifications`) VALUES
('Silicone Phone Case','silicone-phone-case','Durable silicone case for multiple phone models', 249.00, 50, 'uploads/cases/silicone-case.jpg', (SELECT id FROM accessories WHERE slug='phone-accessories' LIMIT 1), 0, 'Color: Black; Material: Silicone')
ON DUPLICATE KEY UPDATE name=VALUES(name), price=VALUES(price), stock=VALUES(stock);

-- End of migration


