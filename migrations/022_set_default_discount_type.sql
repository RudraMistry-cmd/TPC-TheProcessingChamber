-- Migration: set default discount_type to 'percentage' where discount_value exists but discount_type is NULL
-- Backup DB before running.

UPDATE `offers` SET `discount_type` = 'percentage' WHERE `discount_value` IS NOT NULL AND (`discount_type` IS NULL OR `discount_type` = '');

-- After running, review offers to ensure this mapping is correct for your data.


