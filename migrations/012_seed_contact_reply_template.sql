-- Insert only into existing columns (created_at isn't present in email_templates by default)
INSERT INTO email_templates (template_key, subject, html_body, text_body)
SELECT 'contact_reply', '{{subject}}',
       '<p>Hello {{name}},</p><p>{{body}}</p><p>Regards,<br />{{site}} Team</p>',
       'Hello {{name}}\n\n{{body}}\n\nRegards,\n{{site}} Team'
WHERE NOT EXISTS (SELECT 1 FROM email_templates WHERE template_key = 'contact_reply');


