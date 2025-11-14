-- Migration: add item_type and item_id to offer_combo_items so combos can reference products or accessories
-- Run in MySQL (phpMyAdmin or CLI)

ALTER TABLE `offer_combo_items`
  ADD COLUMN `item_type` VARCHAR(16) DEFAULT 'product' AFTER `product_id`,
  ADD COLUMN `item_id` INT DEFAULT NULL AFTER `item_type`;

-- Populate item_id from legacy product_id and mark as product
UPDATE `offer_combo_items` SET `item_id` = `product_id`, `item_type` = 'product' WHERE `product_id` IS NOT NULL;

-- Make product_id nullable (deprecated)
ALTER TABLE `offer_combo_items` MODIFY `product_id` INT NULL;

CREATE INDEX `idx_offer_combo_item` ON `offer_combo_items` (`item_type`, `item_id`);


