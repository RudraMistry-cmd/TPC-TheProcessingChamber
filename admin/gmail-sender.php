<?php
/**
 * The Processing Chamber
 * Path: admin/gmail-sender.php
 * Purpose: Admin helper for configuring Gmail OAuth client and sending test messages.
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAdmin()) redirect('login.php');

// Ensure a CSRF token exists for admin actions
if (empty($_SESSION['csrf_token'])) {
    try { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); } catch (Exception $e) { $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(32)); }
}

// Save client_id and secret locally (temporary storage) and then admin will click connect
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted_csrf = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $posted_csrf)) {
        $msg = 'Invalid CSRF token.';
    } else {
        // Save/update client credentials
        if (isset($_POST['save_client'])) {
            $client_id = trim($_POST['client_id'] ?? '');
            $client_secret = trim($_POST['client_secret'] ?? '');
            if ($client_id !== '' && $client_secret !== '') {
                // Insert/update into `oauth_clients` as the canonical place for client credentials.
                try {
                    $stmt = $pdo->prepare('SELECT id FROM oauth_clients WHERE provider = :prov LIMIT 1');
                    $stmt->execute([':prov' => 'google']);
                    $row = $stmt->fetch(PDO::FETCH_ASSOC);
                    if ($row) {
                        $u = $pdo->prepare('UPDATE oauth_clients SET client_id = :cid, client_secret = :csec, updated_at = NOW() WHERE provider = :prov');
                        $u->execute([':cid' => $client_id, ':csec' => $client_secret, ':prov' => 'google']);
                    } else {
                        $i = $pdo->prepare('INSERT INTO oauth_clients (provider, client_id, client_secret) VALUES (:prov, :cid, :csec)');
                        $i->execute([':prov' => 'google', ':cid' => $client_id, ':csec' => $client_secret]);
                    }
                    $msg = 'Client saved to oauth_clients. Click Connect to grant Gmail permission.';
                } catch (Exception $e) {
                    // Fallback to legacy table if oauth_clients table missing
                    try {
                        $ins = $pdo->prepare('INSERT INTO oauth_senders (name, client_id, client_secret) VALUES (?, ?, ?)');
                        $ins->execute(['Manual Sender', $client_id, $client_secret]);
                        $msg = 'Client saved to oauth_senders. Click Connect to grant Gmail permission.';
                    } catch (Exception $inner) {
                        $msg = 'Failed to save client: ' . $inner->getMessage();
                    }
                }
            } else {
                $msg = 'Client ID and Client Secret are required.';
            }
        }

        // Disconnect action for a sender
        if (isset($_POST['disconnect']) && !empty($_POST['sender_id'])) {
            $sid = (int)$_POST['sender_id'];
            try {
                $d = $pdo->prepare('UPDATE oauth_senders SET refresh_token = NULL, email = NULL, name = NULL, updated_at = NOW() WHERE id = :id');
                $d->execute([':id' => $sid]);
                $msg = 'Sender disconnected.';
            } catch (Exception $e) {
                $msg = 'Failed to disconnect sender: ' . $e->getMessage();
            }
        }

        // Send a test email from the admin UI (supports simple test or template sends)
        if (isset($_POST['send_test'])) {
            $test_email = trim($_POST['test_email'] ?? '');
            $template_key = trim($_POST['template_key'] ?? '');
            $context_json = trim($_POST['context_json'] ?? '');
            if (!filter_var($test_email, FILTER_VALIDATE_EMAIL)) {
                $msg = 'Invalid test email address.';
            } else {
                require_once __DIR__ . '/../includes/email.php';
                $context = [];
                if ($context_json) {
                    $decoded = json_decode($context_json, true);
                    if (is_array($decoded)) $context = $decoded;
                }
                if ($template_key !== '') {
                    $res = send_email($test_email, '', '', '', $template_key, $context);
                } else {
                    $res = send_email($test_email, 'Test email from The Processing Chamber', '<p>This is a test message sent from the admin panel.</p>');
                }
                if (!empty($res['success'])) {
                    $msg = 'Test email sent successfully via ' . ($res['provider'] ?? 'provider') . ' (code ' . ($res['code'] ?? 'n/a') . ')';
                } else {
                    $msg = 'Test send failed: ' . json_encode($res['response']);
                }
            }
        }
    }
}

$clientStmt = $pdo->prepare('SELECT * FROM oauth_clients WHERE provider = :prov LIMIT 1');
$clientStmt->execute([':prov' => 'google']);
$clientRow = $clientStmt->fetch(PDO::FETCH_ASSOC);

$sendersStmt = $pdo->query('SELECT * FROM oauth_senders ORDER BY id DESC');
$senders = $sendersStmt->fetchAll(PDO::FETCH_ASSOC);

$current = $senders[0] ?? null;

// Load last email log entry for diagnostics
try {
    $lastStmt = $pdo->query('SELECT * FROM email_logs ORDER BY created_at DESC LIMIT 1');
    $lastLog = $lastStmt->fetch(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $lastLog = null;
}
// Check for required email templates
$requiredTemplates = ['otp', 'welcome', 'reset_password', 'order_status', 'payment', 'delivery', 'login'];
$missingTemplates = [];
try {
    $placeholders = implode(',', array_fill(0, count($requiredTemplates), '?'));
    $ts = $pdo->prepare('SELECT template_key FROM email_templates WHERE template_key IN (' . $placeholders . ')');
    $ts->execute($requiredTemplates);
    $found = $ts->fetchAll(PDO::FETCH_COLUMN, 0);
    foreach ($requiredTemplates as $k) if (!in_array($k, $found)) $missingTemplates[] = $k;
} catch (Exception $e) {
    // If table doesn't exist or query fails, mark all as missing
    $missingTemplates = $requiredTemplates;
}

$page_title = 'Gmail Sender Setup';
require_once __DIR__ . '/includes/admin-header.php';
?>
<main class="main-content">
    <h1>Gmail Sender Setup</h1>
    <div style="border:1px solid var(--border-color);padding:10px;margin-bottom:12px;background:var(--panel-bg);">
        <strong>Diagnostics</strong>
        <div style="margin-top:8px;font-size:0.95em;">
            <div><strong>Resolved Client ID:</strong> <?php echo htmlspecialchars($clientRow['client_id'] ?? $current['client_id'] ?? GOOGLE_CLIENT_ID ?? 'N/A'); ?></div>
            <div><strong>Connected Sender:</strong> <?php echo htmlspecialchars($current['email'] ?? 'No sender connected'); ?></div>
            <div><strong>Last send:</strong> <?php echo $lastLog ? (htmlspecialchars($lastLog['created_at']) . ' — ' . htmlspecialchars($lastLog['to_email']) . ' (' . htmlspecialchars($lastLog['provider']) . ' / ' . htmlspecialchars($lastLog['status_code']) . ')') : 'No recent sends logged'; ?></div>
            <?php if (!empty($missingTemplates)): ?>
                <div style="margin-top:8px;color:var(--muted-color)"><strong>Missing templates:</strong> <?php echo htmlspecialchars(implode(', ', $missingTemplates)); ?></div>
            <?php else: ?>
                <div style="margin-top:8px;color:var(--muted-color)"><strong>Templates:</strong> All required templates present.</div>
            <?php endif; ?>
        </div>
    </div>
    <?php if (!empty($msg)) echo '<div class="alert alert-success">'.htmlspecialchars($msg).'</div>'; ?>
    <p>To send emails through Gmail, create OAuth credentials in Google Cloud Console and paste them below. Then click Connect to grant the app permission to send as the selected account.</p>
    <form method="POST">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <div>
            <label>Client ID</label>
            <input type="text" name="client_id" value="<?php echo htmlspecialchars($clientRow['client_id'] ?? $current['client_id'] ?? ''); ?>" style="width:100%">
        </div>
        <div style="margin-top:8px;">
            <label>Client Secret</label>
            <input type="text" name="client_secret" value="<?php echo htmlspecialchars($clientRow['client_secret'] ?? $current['client_secret'] ?? ''); ?>" style="width:100%">
        </div>
        <div style="margin-top:10px;">
            <button type="submit" name="save_client" class="btn">Save</button>
            <div style="display:inline-block;margin-left:8px;">
                <input type="email" name="test_email" placeholder="test@example.com" style="padding:6px;" />
                <button type="submit" name="send_test" class="btn" style="margin-left:6px;">Send Test</button>
            </div>
            <div style="margin-top:8px;">
                <label style="display:block;margin-top:8px;font-size:0.95em;">Optional: send template</label>
                <input type="text" name="template_key" placeholder="template key (e.g. otp)" style="padding:6px;width:220px;" />
                <input type="text" name="context_json" placeholder='context JSON (e.g. {"otp":123456})' style="padding:6px;width:380px;margin-left:8px;" />
            </div>
            <?php
            $useClientId = $clientRow['client_id'] ?? $current['client_id'] ?? '';
            $useClientSecret = $clientRow['client_secret'] ?? $current['client_secret'] ?? '';
            if (!empty($useClientId) && !empty($useClientSecret)):
                // Generate an OAuth state token and store it in session to validate callback
                try { $_SESSION['gmail_oauth_state'] = bin2hex(random_bytes(16)); } catch (Exception $e) { $_SESSION['gmail_oauth_state'] = bin2hex(openssl_random_pseudo_bytes(16)); }
                // Build two redirect URI candidates:
                // 1) The canonical SITE_URL-based redirect (recommended)
                $siteRedirect = rtrim(SITE_URL, '/') . '/auth/gmail-callback.php';
                // 2) A runtime computed redirect using the current request host (useful if you access via 127.0.0.1 or a different port)
                $proto = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
                $sitePath = parse_url(SITE_URL, PHP_URL_PATH) ?: '';
                $hostRedirect = $proto . '://' . $_SERVER['HTTP_HOST'] . rtrim($sitePath, '/') . '/auth/gmail-callback.php';
                $scope = 'https://www.googleapis.com/auth/gmail.send https://www.googleapis.com/auth/userinfo.email https://www.googleapis.com/auth/userinfo.profile';
                $authUrlSite = 'https://accounts.google.com/o/oauth2/v2/auth?response_type=code&access_type=offline&prompt=consent&client_id=' . urlencode($useClientId) . '&redirect_uri=' . urlencode($siteRedirect) . '&scope=' . urlencode($scope) . '&state=' . urlencode($_SESSION['gmail_oauth_state']);
                $authUrlHost = 'https://accounts.google.com/o/oauth2/v2/auth?response_type=code&access_type=offline&prompt=consent&client_id=' . urlencode($useClientId) . '&redirect_uri=' . urlencode($hostRedirect) . '&scope=' . urlencode($scope) . '&state=' . urlencode($_SESSION['gmail_oauth_state']);
            ?>
                    <div style="margin-top:8px;">
                        <p style="font-size:0.95em;margin:6px 0;">Redirect URI candidates (add the matching value to your Google Cloud Console under Authorized redirect URIs):</p>
                        <pre style="background:#111;color:#bdbdbd;padding:8px;border-radius:4px;">SITE_URL: <?php echo htmlspecialchars($siteRedirect); ?></pre>
                        <pre style="background:#111;color:#bdbdbd;padding:8px;border-radius:4px;">This host: <?php echo htmlspecialchars($hostRedirect); ?></pre>
                        <p style="margin:6px 0;font-size:0.95em;">Use the link that matches the redirect URI registered in Google Cloud:</p>
                        <a class="btn" href="<?php echo $authUrlSite; ?>">Connect (SITE_URL)</a>
                        <a class="btn" href="<?php echo $authUrlHost; ?>" style="margin-left:8px;">Connect (This host)</a>
                    </div>
            <?php endif; ?>
        </div>
    </form>

    <?php if (!empty($senders)): ?>
        <h3 style="margin-top:20px;">Connected Senders</h3>
        <?php foreach ($senders as $s): ?>
            <div style="border:1px solid #2b2b2b;padding:8px;margin-bottom:8px;">
                <p><strong>Email:</strong> <?php echo htmlspecialchars($s['email'] ?? 'N/A'); ?></p>
                <p><strong>Name:</strong> <?php echo htmlspecialchars($s['name'] ?? 'N/A'); ?></p>
                <form method="POST" style="display:inline">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                    <input type="hidden" name="sender_id" value="<?php echo (int)$s['id']; ?>">
                    <button type="submit" name="disconnect" class="btn btn-danger">Disconnect</button>
                </form>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p>No connected senders yet.</p>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>


