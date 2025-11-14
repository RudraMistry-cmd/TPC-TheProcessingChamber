-- Migration: add created_at to email_templates if missing and backfill existing rows

/*
 This migration is safe to run multiple times. It uses
 MySQL 8.0+ 'IF NOT EXISTS' for ADD COLUMN; if your server is
 older and doesn't support it, the ALTER will raise an error —
 in that case run the UPDATE-only portion manually after adding the
 column through phpMyAdmin or a client.
*/

ALTER TABLE email_templates
  ADD COLUMN IF NOT EXISTS created_at TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP AFTER text_body;

-- Backfill existing rows: use updated_at if present else CURRENT_TIMESTAMP
UPDATE email_templates
SET created_at = COALESCE(created_at, updated_at, CURRENT_TIMESTAMP)
WHERE created_at IS NULL;


