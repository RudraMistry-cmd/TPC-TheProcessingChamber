<?php
/**
 * includes/gmail.php
 *
 * Small helper stub to send emails via Gmail API. This requires
 * google/apiclient and a stored refresh token for the sender account.
 * For the college project, it's acceptable to keep this as a stub and
 * fall back to PHP mail() or a simple SMTP library.
 */

/**
 * Send a simple email using PHP's mail() as a fallback.
 *
 * This is intended as a development fallback when SMTP or Gmail API is
 * not available. Headers are set for HTML content and a simple From address.
 *
 * @param string $to Recipient email address.
 * @param string $subject Email subject.
 * @param string $htmlBody HTML body content.
 * @param string $textBody Optional plain-text fallback body (unused here).
 * @return bool True when mail() returns true, false otherwise.
 */
function send_mail_via_php($to, $subject, $htmlBody, $textBody = '') {
    // Simple fallback using PHP mail(); configure sendmail/postfix on your dev machine or XAMPP
    $headers  = "MIME-Version: 1.0" . "\r\n";
    $headers .= "Content-type:text/html;charset=UTF-8" . "\r\n";
    $headers .= "From: The Processing Chamber <no-reply@localhost>" . "\r\n";
    return mail($to, $subject, $htmlBody, $headers);
}

/**
 * Send email via Gmail API using stored oauth_senders record (refresh token).
 * This implementation uses manual token refresh and Gmail REST endpoint so
 * it does not require google/apiclient to be installed.
 * Returns true on success, false on failure.
 */
// Send mail via Gmail API using stored refresh token; falls back to PHP mail
// This helper attempts DB-first discovery of client credentials and a connected sender.
/**
 * Send email via Gmail API using stored refresh token; falls back to PHP mail when unavailable.
 *
 * @param string $to Recipient email address.
 * @param string $subject Email subject.
 * @param string $htmlBody HTML body content.
 * @param string $textBody Optional plain-text fallback body.
 * @return bool True on success, false on failure.
 */
function send_mail_via_gmail($to, $subject, $htmlBody, $textBody = '') {
    global $pdo;
    // Validate recipient
    if (!filter_var($to, FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    // Try to find oauth client credentials in new `oauth_clients` table first (DB-first)
    $sender = null;
    try {
        $stmt = $pdo->prepare("SELECT client_id AS client_id, client_secret AS client_secret, NULL AS refresh_token, '' AS name, '' AS email FROM oauth_clients WHERE provider = :prov LIMIT 1");
        $stmt->execute([':prov' => 'google']);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row && !empty($row['client_id']) && !empty($row['client_secret'])) {
            // oauth_clients stores client credentials but not the user refresh token.
            // We still need a refresh_token to send mail as a user; fallthrough to oauth_senders below.
            $sender = $row; // keep client id/secret available
        }
    } catch (Exception $e) {
        // ignore and fall back
    }

    // If no refresh token available from oauth_clients, try legacy oauth_senders for a connected sender
    try {
        $stmt2 = $pdo->prepare("SELECT * FROM oauth_senders WHERE refresh_token IS NOT NULL ORDER BY id DESC LIMIT 1");
        $stmt2->execute();
        $sender2 = $stmt2->fetch(PDO::FETCH_ASSOC);
        if ($sender2) {
            // Prefer the actual connected sender, but keep client_id/client_secret
            // discovered earlier from oauth_clients. Merge so token exchange has creds.
            $sender = array_merge($sender ?: [], $sender2);
            // Write a short masked debug line (do not log secrets) to help diagnose missing fields
            $haveClient = !empty($sender['client_id']) ? 1 : 0;
            $haveSecret = !empty($sender['client_secret']) ? 1 : 0;
            $haveRefresh = !empty($sender['refresh_token']) ? 1 : 0;
            $clientSuffix = '';
            if (!empty($sender['client_id'])) {
                $clientSuffix = substr($sender['client_id'], -8);
            }
            if (!file_exists(__DIR__ . '/../logs')) { @mkdir(__DIR__ . '/../logs', 0755, true); }
            @file_put_contents(__DIR__ . '/../logs/gmail_debug.log', "[".date('c')."] sender_merged haveClient={$haveClient} haveSecret={$haveSecret} haveRefresh={$haveRefresh} clientIdSuffix={$clientSuffix}\n", FILE_APPEND);
            // Also log the connected sender email (if present) so we can correlate sends to the Gmail account
            $senderEmailLog = isset($sender['email']) && $sender['email'] ? $sender['email'] : '(none)';
            @file_put_contents(__DIR__ . '/../logs/gmail_debug.log', "[".date('c')."] sender_email={$senderEmailLog}\n", FILE_APPEND);
        }
    } catch (Exception $e) {
        // ignore
    }

    // If still no connected sender (refresh token), fallback to PHP mail
    if (!$sender || empty($sender['refresh_token'])) {
        return send_mail_via_php($to, $subject, $htmlBody, $textBody);
    }

    $clientId = $sender['client_id'];
    $clientSecret = $sender['client_secret'];
    $refreshToken = $sender['refresh_token'];

    // Exchange refresh token for access token
    $tokenUrl = 'https://oauth2.googleapis.com/token';
    $post = http_build_query([
        'client_id' => $clientId,
        'client_secret' => $clientSecret,
        'refresh_token' => $refreshToken,
        'grant_type' => 'refresh_token'
    ]);

    $ch = curl_init($tokenUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $post);
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/x-www-form-urlencoded']);
    $resp = curl_exec($ch);
    if ($resp === false) { curl_close($ch); return false; }
    $data = json_decode($resp, true);
    // Debug: log token exchange response
    if (!file_exists(__DIR__ . '/../logs')) { @mkdir(__DIR__ . '/../logs', 0755, true); }
    @file_put_contents(__DIR__ . '/../logs/gmail_debug.log', "[".date('c')."] TokenResponse: " . $resp . "\n", FILE_APPEND);
    curl_close($ch);

    if (empty($data['access_token'])) {
        return ['success' => false, 'code' => null, 'response' => $data, 'provider' => 'gmail_api'];
    }
    $accessToken = $data['access_token'];

    // Build raw RFC822 message
    $from = isset($sender['name']) && $sender['name'] ? ($sender['name'] . ' <' . ($sender['email'] ?? 'no-reply@localhost') . '>') : 'The Processing Chamber <no-reply@localhost>';
    // Log the final From header used (no secrets) to make it clear which address is being sent-as
    @file_put_contents(__DIR__ . '/../logs/gmail_debug.log', "[".date('c')."] send_from_header=" . preg_replace('/\s+/', ' ', $from) . "\n", FILE_APPEND);
    $raw = "From: {$from}\r\n";
    $raw .= "To: {$to}\r\n";
    $raw .= "Subject: {$subject}\r\n";
    $raw .= "MIME-Version: 1.0\r\n";
    $raw .= "Content-Type: text/html; charset=UTF-8\r\n\r\n";
    $raw .= $htmlBody;

    $rawEncoded = rtrim(strtr(base64_encode($raw), '+/', '-_'), '=');

    $sendUrl = 'https://gmail.googleapis.com/gmail/v1/users/me/messages/send';
    $payload = json_encode(['raw' => $rawEncoded]);

    $ch = curl_init($sendUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Content-Type: application/json',
        'Authorization: Bearer ' . $accessToken
    ]);
    $resp2 = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err = curl_error($ch);
    curl_close($ch);

    // Debug: log send response
    @file_put_contents(__DIR__ . '/../logs/gmail_debug.log', "[".date('c')."] SendResponse code={$httpCode} err={$err} resp=" . $resp2 . "\n", FILE_APPEND);

    $success = ($httpCode >= 200 && $httpCode < 300);
    $responseParsed = null;
    $rawResp = $resp2;
    $json = json_decode($resp2, true);
    if (is_array($json)) $responseParsed = $json; else $responseParsed = $resp2;

    return [
        'success' => $success,
        'code' => $httpCode,
        'response' => $responseParsed,
        'provider' => 'gmail_api',
    ];
}

// End of includes/gmail.php


