-- Migration: create oauth_clients table
-- This table stores OAuth client credentials for external providers (e.g. Google)
-- Run this SQL in your MySQL database (or via your migration runner).

CREATE TABLE IF NOT EXISTS `oauth_clients` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `provider` VARCHAR(100) NOT NULL,
  `client_id` VARCHAR(255) DEFAULT NULL,
  `client_secret` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_provider` (`provider`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Optional: seed with an example row (commented out).
-- INSERT INTO oauth_clients (provider, client_id, client_secret) VALUES ('google', 'your-client-id.apps.googleusercontent.com', 'your-client-secret');


