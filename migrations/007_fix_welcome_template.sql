-- Migration: fix welcome template placeholders to use {{site_name}} and {{site_url}}
-- Adjusts existing welcome template to use template placeholders for site name and URL
UPDATE email_templates
SET html_body = '<p>Hi {{name}},</p><p>Welcome to {{site_name}}! We\'re excited to have you on board. Here are some quick links to get started:</p><ul><li><a href="{{site_url}}/pages/products.php">Browse products</a></li><li><a href="{{site_url}}/pages/profile.php">Your profile</a></li></ul><p>If you have any questions, reply to this email or contact our support.</p><p>— The Processing Chamber Team</p>',
    text_body = 'Hi {{name}},\n\nWelcome to {{site_name}}! We\'re excited to have you on board. Visit: {{site_url}}/pages/products.php'
WHERE template_key = 'welcome';


