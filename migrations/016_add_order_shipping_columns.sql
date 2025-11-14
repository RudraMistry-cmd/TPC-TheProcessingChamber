-- Migration: add shipping_pincode and shipping_state to orders table (if missing)

ALTER TABLE orders
  ADD COLUMN IF NOT EXISTS shipping_pincode VARCHAR(32) NULL AFTER shipping_address,
  ADD COLUMN IF NOT EXISTS shipping_state VARCHAR(191) NULL AFTER shipping_pincode;


