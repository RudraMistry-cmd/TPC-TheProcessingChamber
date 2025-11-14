-- Migration: create oauth_senders for storing Gmail sender OAuth details
CREATE TABLE IF NOT EXISTS oauth_senders (
  id INT AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(191) DEFAULT NULL,
  email VARCHAR(191) DEFAULT NULL,
  client_id VARCHAR(255) NOT NULL,
  client_secret VARCHAR(255) NOT NULL,
  refresh_token TEXT DEFAULT NULL,
  created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;


