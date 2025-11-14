-- Migration: add reply fields to contact_submissions table
ALTER TABLE `contact_submissions`
  ADD COLUMN IF NOT EXISTS `reply_message` TEXT NULL,
  ADD COLUMN IF NOT EXISTS `replied_by` INT NULL,
  ADD COLUMN IF NOT EXISTS `replied_at` DATETIME NULL,
  ADD COLUMN IF NOT EXISTS `status` ENUM('open','closed') NOT NULL DEFAULT 'open',
  ADD COLUMN IF NOT EXISTS `is_viewed` TINYINT(1) NOT NULL DEFAULT 0;

