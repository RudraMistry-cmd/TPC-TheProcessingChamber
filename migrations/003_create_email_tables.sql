-- Migration: create email_settings, email_templates, email_logs
CREATE TABLE IF NOT EXISTS email_settings (
  id INT AUTO_INCREMENT PRIMARY KEY,
  `key` VARCHAR(191) NOT NULL UNIQUE,
  `value` TEXT NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  updated_at TIMESTAMP NULL ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS email_templates (
  id INT AUTO_INCREMENT PRIMARY KEY,
  template_key VARCHAR(100) NOT NULL UNIQUE,
  subject VARCHAR(255) NOT NULL,
  html_body TEXT NOT NULL,
  text_body TEXT NULL,
  updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE IF NOT EXISTS email_logs (
  id BIGINT AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  to_email VARCHAR(255) NOT NULL,
  subject VARCHAR(255) NULL,
  provider VARCHAR(50) NULL,
  status_code INT NULL,
  response TEXT NULL,
  context VARCHAR(255) NULL,
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- seed basic templates if not present (safe to run multiple times)
INSERT IGNORE INTO email_templates (template_key, subject, html_body, text_body)
VALUES
('otp', 'Your verification code for %s', '<p>Your verification code is <strong>{{otp}}</strong>. It expires in 5 minutes.</p>', 'Your verification code is {{otp}}'),
('reset_password', 'Reset your %s password', '<p>Click the link to reset your password: <a href="{{reset_link}}">Reset password</a></p>', 'Reset your password: {{reset_link}}');


