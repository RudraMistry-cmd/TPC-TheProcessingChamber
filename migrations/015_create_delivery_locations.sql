-- Migration: create states and delivery_pincodes tables
-- Safe to run multiple times on MySQL 8+ (uses IF NOT EXISTS)

CREATE TABLE IF NOT EXISTS states (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(191) NOT NULL UNIQUE,
  code VARCHAR(50) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS delivery_pincodes (
  id INT AUTO_INCREMENT PRIMARY KEY,
  pincode VARCHAR(32) NOT NULL UNIQUE,
  state_id INT NULL,
  city VARCHAR(191) NULL,
  is_active TINYINT(1) NOT NULL DEFAULT 1,
  cod_available TINYINT(1) NOT NULL DEFAULT 1,
  shipping_cost DECIMAL(10,2) NULL DEFAULT 0.00,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  CONSTRAINT fk_delivery_state FOREIGN KEY (state_id) REFERENCES states(id) ON DELETE SET NULL
);

-- Seed a few common states (optional)
INSERT IGNORE INTO states (name, code) VALUES
('Karnataka','KA'),
('Maharashtra','MH'),
('Delhi','DL');


