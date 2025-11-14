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
            if ($tpl) {
                // Simple placeholder replacement using {{key}} style
                $replacements = [];
                foreach ($context as $k => $v) $replacements['{{'.$k.'}}'] = $v;
                // Make site name available to templates as {{site}}
                $replacements['{{site}}'] = SITE_NAME;
                $htmlBody = strtr($tpl['html_body'], $replacements);
                $textBody = $tpl['text_body'] ? strtr($tpl['text_body'], $replacements) : strip_tags($htmlBody);
                // Subject handling: allow templates to include {{subject}} or {{site}} or legacy %s
                $tplSubject = $tpl['subject'] ?? '';
                if (strpos($tplSubject, '{{subject}}') !== false) {
                    // replace placeholder with provided subject
                    $subject = str_replace('{{subject}}', $subject, $tplSubject);
                } elseif (strpos($tplSubject, '{{site}}') !== false) {
                    $subject = str_replace('{{site}}', SITE_NAME, $tplSubject);
                } elseif (strpos($tplSubject, '%s') !== false) {
                    // legacy: allow sprintf with SITE_NAME
                    $subject = sprintf($tplSubject, SITE_NAME);
                } elseif (trim($tplSubject) !== '') {
                    // use template subject as-is
                    $subject = $tplSubject;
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
        $ok = send_mail_via_gmail($to, $subject, $htmlBody, $textBody);
        // send_mail_via_gmail returns boolean currently; logs are available in logs/gmail_debug.log
        $log['code'] = $ok ? 200 : 403;
        $log['response'] = $ok ? 'OK' : 'Gmail send failed (see logs/gmail_debug.log)';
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

?>


