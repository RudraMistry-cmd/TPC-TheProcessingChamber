<?php
/**
 * includes/email.php
 *
 * Centralized email sending helper. Reads templates from `email_templates` and
 * settings from `email_settings`. Currently supports Gmail API (uses
 * oauth_senders table if a refresh token is present) and a PHP mail() fallback.
 * It logs attempts to `email_logs` table and to logs/email.log.
 */

require_once __DIR__ . '/gmail.php';

/**
 * Send email using configured provider preference.
 *
 * This function will attempt to use a configured Gmail sender (Gmail API)
 * when available, falling back to structured failure (and logging) otherwise.
 * It may also use templates stored in `email_templates` when `$templateKey` is provided.
 *
 * @param string $to Recipient email address.
 * @param string $subject Email subject.
 * @param string $htmlBody HTML message body.
 * @param string $textBody Optional plain-text body.
 * @param string|null $templateKey Optional template key to load content from the DB.
 * @param array $context Replacements for template placeholders (associative).
 * @return array ['success' => bool, 'provider' => string, 'code' => int|null, 'response' => mixed]
 */
function send_email($to, $subject, $htmlBody, $textBody = '', $templateKey = null, $context = []) {
    global $pdo;

    // If a template key is provided, try to load template and replace placeholders
    if ($templateKey) {
        try {
            $stmt = $pdo->prepare('SELECT * FROM email_templates WHERE template_key = ? LIMIT 1');
            $stmt->execute([$templateKey]);
            $tpl = $stmt->fetch(PDO::FETCH_ASSOC);
            // If template is missing, attempt to create a sensible default to avoid silent failures
            if (!$tpl) {
                $defaults = [
                    'otp' => [
                        'subject' => 'Your verification code for {{site_name}}',
                        'html_body' => '<p>Your verification code is <strong>{{otp}}</strong>. It expires in 10 minutes.</p>',
                        'text_body' => 'Your verification code is {{otp}}. It expires in 10 minutes.'
                    ],
                    'welcome' => [
                        'subject' => 'Welcome to {{site_name}}',
                        'html_body' => '<p>Hi {{name}},</p><p>Welcome to {{site_name}} — we\'re glad to have you.</p>',
                        'text_body' => 'Welcome to {{site_name}}, {{name}}!'
                    ],
                    'reset_password' => [
                        'subject' => 'Reset your {{site_name}} password',
                        'html_body' => '<p>Hi {{name}},</p><p>Click to reset your password: <a href="{{reset_link}}">Reset password</a></p>',
                        'text_body' => 'Reset your password: {{reset_link}}'
                    ],
                    'order_status' => [
                        'subject' => 'Order {{order_id}} status update — {{site_name}}',
                        'html_body' => '<p>Your order <strong>{{order_id}}</strong> status has changed to <strong>{{status}}</strong>.</p>',
                        'text_body' => 'Order {{order_id}} status: {{status}}'
                    ],
                    'payment' => [
                        'subject' => 'Payment received for order {{order_id}} — {{site_name}}',
                        'html_body' => '<p>We received payment of {{amount}} for order <strong>{{order_id}}</strong>.</p>',
                        'text_body' => 'Payment received: {{amount}} for order {{order_id}}'
                    ],
                    'delivery' => [
                        'subject' => 'Delivery update for order {{order_id}} — {{site_name}}',
                        'html_body' => '<p>Your order <strong>{{order_id}}</strong> is out for delivery. Tracking: {{tracking}}</p>',
                        'text_body' => 'Delivery update for {{order_id}}: tracking {{tracking}}'
                    ],
                    'login' => [
                        'subject' => 'New sign-in to {{site_name}}',
                        'html_body' => '<p>Hi {{name}},</p><p>Your account was signed in from a new device or session.</p>',
                        'text_body' => 'New sign-in to {{site_name}}'
                    ]
                ];
                if (isset($defaults[$templateKey])) {
                    try {
                        $d = $defaults[$templateKey];
                        $ins = $pdo->prepare('INSERT INTO email_templates (template_key, subject, html_body, text_body, created_at) VALUES (?, ?, ?, ?, NOW())');
                        $ins->execute([$templateKey, $d['subject'], $d['html_body'], $d['text_body']]);
                        // fetch the inserted template
                        $stmt->execute([$templateKey]);
                        $tpl = $stmt->fetch(PDO::FETCH_ASSOC);
                    } catch (Exception $e) {
                        // ignore insertion errors and continue without template
                        $tpl = null;
                    }
                }
            }
            if ($tpl) {
                // Simple placeholder replacement using {{key}} style
                $replacements = [];
                foreach ($context as $k => $v) $replacements['{{'.$k.'}}'] = $v;
                // Provide common site placeholders to templates (support multiple variants)
                $replacements['{{site}}'] = SITE_NAME;
                $replacements['{{site_name}}'] = SITE_NAME;
                $replacements['{{site-name}}'] = SITE_NAME;
                $replacements['{{siteUrl}}'] = SITE_URL;
                $replacements['{{site_url}}'] = SITE_URL;
                $replacements['{{site-url}}'] = SITE_URL;
                // Also support legacy {{site}} mapping already present
                $htmlBody = strtr($tpl['html_body'], $replacements);
                $textBody = $tpl['text_body'] ? strtr($tpl['text_body'], $replacements) : strip_tags($htmlBody);
                // Subject handling: allow templates to include {{subject}} or {{site}} or legacy %s
                $tplSubject = $tpl['subject'] ?? '';
                // Replace known placeholders in subject as well
                if ($tplSubject !== '') {
                    $subjectReplacements = $replacements;
                    // allow {{subject}} to be substituted with provided subject
                    $subjectReplacements['{{subject}}'] = $subject;
                    // perform replacements
                    $subject = strtr($tplSubject, $subjectReplacements);
                    // legacy support for sprintf-style placeholder
                    if (strpos($subject, '%s') !== false) {
                        $subject = sprintf($subject, SITE_NAME);
                    }
                }
            }
        } catch (Exception $e) {
            // ignore template errors and fall back to provided body
        }
    }

    // Prefer Gmail API when there is a connected sender. Try oauth_clients then oauth_senders.
    // Prefer Gmail API when there is a connected sender. Try new oauth_clients for credentials
    // and then legacy oauth_senders for a refresh_token.
    try {
        $sender = null;
        // Check oauth_clients for configured client credentials
        $s1 = $pdo->prepare('SELECT client_id, client_secret FROM oauth_clients WHERE provider = ? LIMIT 1');
        $s1->execute(['google']);
        $c = $s1->fetch(PDO::FETCH_ASSOC);
        // Then check oauth_senders for a connected sender (refresh token)
        $s2 = $pdo->prepare('SELECT * FROM oauth_senders WHERE refresh_token IS NOT NULL ORDER BY id DESC LIMIT 1');
        $s2->execute();
        $sender = $s2->fetch(PDO::FETCH_ASSOC);
        // If sender is missing but oauth_clients exist, we still have client creds but no refresh token
    } catch (Exception $e) {
        $sender = null;
    }

    $log = ['provider' => null, 'code' => null, 'response' => null];

    if ($sender) {
        // Try Gmail API
        $log['provider'] = 'gmail_api';
        $sendResult = send_mail_via_gmail($to, $subject, $htmlBody, $textBody);
        // send_mail_via_gmail now returns a structured array: ['success'=>bool,'code'=>int,'response'=>mixed,'provider'=>'gmail_api']
        if (is_array($sendResult)) {
            $ok = !empty($sendResult['success']);
            $log['code'] = $sendResult['code'] ?? ($ok ? 200 : 500);
            // store response as JSON when possible
            $log['response'] = is_scalar($sendResult['response']) ? $sendResult['response'] : json_encode($sendResult['response']);
        } else {
            // backward compatibility: boolean
            $ok = (bool)$sendResult;
            $log['code'] = $ok ? 200 : 403;
            $log['response'] = $ok ? 'OK' : 'Gmail send failed (see logs/gmail_debug.log)';
        }

        // If Gmail send failed, try PHP mail as a last-resort fallback (helpful for development)
        if (!$ok) {
            try {
                $phpOk = send_mail_via_php($to, $subject, $htmlBody, $textBody);
                if ($phpOk) {
                    $ok = true;
                    $log['provider'] = 'php_mail_fallback';
                    $log['code'] = 250;
                    $log['response'] = 'Sent via PHP mail fallback';
                } else {
                    // leave previous log entries intact
                }
            } catch (Exception $e) {
                // ignore
            }
        }
        // persist log
        try {
            $ins = $pdo->prepare('INSERT INTO email_logs (user_id, to_email, subject, provider, status_code, response) VALUES (?, ?, ?, ?, ?, ?)');
            $ins->execute([null, $to, $subject, $log['provider'], $log['code'], $log['response']]);
        } catch (Exception $e) {
            // ignore logging errors
        }
        // append file log
        if (!file_exists(__DIR__ . '/../logs')) { @mkdir(__DIR__ . '/../logs', 0755, true); }
        @file_put_contents(__DIR__ . '/../logs/email.log', "[".date('c')."] provider={$log['provider']} to={$to} code={$log['code']} resp=".json_encode($log['response'])."\n", FILE_APPEND);

        return ['success' => $ok, 'provider' => $log['provider'], 'code' => $log['code'], 'response' => $log['response']];
    }

    // No Gmail sender configured — return structured failure (no fallback)
    $log['provider'] = 'none';
    $log['code'] = 503;
    $log['response'] = 'No email provider configured. Configure a Gmail sender in admin.';
    try {
        $ins = $pdo->prepare('INSERT INTO email_logs (user_id, to_email, subject, provider, status_code, response) VALUES (?, ?, ?, ?, ?, ?)');
        $ins->execute([null, $to, $subject, $log['provider'], $log['code'], $log['response']]);
    } catch (Exception $e) {
        // ignore
    }
    if (!file_exists(__DIR__ . '/../logs')) { @mkdir(__DIR__ . '/../logs', 0755, true); }
    @file_put_contents(__DIR__ . '/../logs/email.log', "[".date('c')."] provider={$log['provider']} to={$to} code={$log['code']} resp=".json_encode($log['response'])."\n", FILE_APPEND);

    return ['success' => false, 'provider' => $log['provider'], 'code' => $log['code'], 'response' => $log['response']];
}



