-- Migration: add welcome email template
-- Adds a default welcome email template to `email_templates` used for new user onboarding
INSERT IGNORE INTO email_templates (template_key, subject, html_body, text_body)
VALUES
('welcome', 'Welcome to %s', '<p>Hi {{name}},</p><p>Welcome to %s! We\'re excited to have you on board. Here are some quick links to get started:</p><ul><li><a href="%s/pages/products.php">Browse products</a></li><li><a href="%s/pages/profile.php">Your profile</a></li></ul><p>If you have any questions, reply to this email or contact our support.</p><p>— The Processing Chamber Team</p>', 'Hi {{name}},\n\nWelcome to %s! We\'re excited to have you on board. Visit: %s/pages/products.php');


