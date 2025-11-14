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
    }
}

$clientStmt = $pdo->prepare('SELECT * FROM oauth_clients WHERE provider = :prov LIMIT 1');
$clientStmt->execute([':prov' => 'google']);
$clientRow = $clientStmt->fetch(PDO::FETCH_ASSOC);

$sendersStmt = $pdo->query('SELECT * FROM oauth_senders ORDER BY id DESC');
$senders = $sendersStmt->fetchAll(PDO::FETCH_ASSOC);

$current = $senders[0] ?? null;

$page_title = 'Gmail Sender Setup';
require_once __DIR__ . '/includes/admin-header.php';
?>
<main class="main-content">
    <h1>Gmail Sender Setup</h1>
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


