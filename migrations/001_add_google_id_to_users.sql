-- Migration: add google_id to users
ALTER TABLE users
ADD COLUMN google_id VARCHAR(255) NULL AFTER password;


