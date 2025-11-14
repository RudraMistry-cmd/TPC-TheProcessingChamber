-- Migration: add item_type and item_id to order_items so it can reference multiple item sources
-- Run this in your MySQL environment (phpMyAdmin or CLI) to update the schema.

ALTER TABLE `order_items`
  ADD COLUMN `item_type` VARCHAR(16) NOT NULL DEFAULT 'product' AFTER `product_id`,
  ADD COLUMN `item_id` INT DEFAULT NULL AFTER `item_type`;

-- Allow product_id to be nullable for accessory rows
ALTER TABLE `order_items` MODIFY `product_id` INT NULL;

-- Populate item_id for existing rows (legacy product rows)
UPDATE `order_items` SET `item_id` = `product_id` WHERE `product_id` IS NOT NULL;

-- Add a composite index for fast lookups by type+id
CREATE INDEX `idx_order_items_item` ON `order_items` (`item_type`, `item_id`);

-- NOTE: The existing foreign key constraint on product_id remains; accessory rows
-- will keep product_id = NULL which does not violate the FK. Consider adding
-- additional constraints for accessory items in a follow-up if desired.


