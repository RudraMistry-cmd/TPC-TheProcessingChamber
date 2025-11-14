-- Migration: create oauth_client_updates table
-- Stores audit logs for changes to oauth_clients made via admin UI

CREATE TABLE IF NOT EXISTS `oauth_client_updates` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `admin_user_id` INT NULL,
  `provider` VARCHAR(100) NOT NULL,
  `changes` TEXT NULL,
  `ip` VARCHAR(45) NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


