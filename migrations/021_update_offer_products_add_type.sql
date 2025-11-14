-- Migration: add item_type and item_id to offer_products so offers can reference products or accessories
-- Usage: run this SQL in your MySQL / phpMyAdmin for the `processing_chamber` database.

ALTER TABLE `offer_products`
  ADD COLUMN `item_type` VARCHAR(32) DEFAULT 'product',
  ADD COLUMN `item_id` INT NULL,
  ADD COLUMN `created_at` DATETIME DEFAULT CURRENT_TIMESTAMP;

-- Copy legacy values from product_id into item_id and set item_type = 'product'
UPDATE `offer_products` SET `item_id` = `product_id`, `item_type` = 'product' WHERE `product_id` IS NOT NULL AND (`item_id` IS NULL OR `item_id` = 0);

-- Add an index for lookups
CREATE INDEX `idx_offer_product_item` ON `offer_products` (`item_type`, `item_id`);

-- NOTE: This migration is reversible only by dropping the new columns. After you run this, the application
-- will start using `item_type`/`item_id`. If everything looks good you may optionally drop legacy `product_id` column,
-- but keep a DB backup before doing destructive operations.

-- Optional: drop product_id after validation
-- ALTER TABLE `offer_products` DROP COLUMN `product_id`;


