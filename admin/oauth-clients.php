<?php
/**
 * The Processing Chamber
 * Path: admin/oauth-clients.php
 * Purpose: Admin UI to view and update OAuth client credentials.
 */
require_once __DIR__ . '/includes/admin-header.php';
require_once __DIR__ . '/../includes/oauth.php';

$provider = 'google';
$message = '';

// Create a CSRF token for the admin form
if (empty($_SESSION['csrf_token'])) {
    try {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    } catch (Exception $e) {
        $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(32));
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Validate CSRF token
    $posted_csrf = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $posted_csrf)) {
        $message = 'Invalid CSRF token. Please reload the page and try again.';
    } else {
        // Sanitize and validate inputs
        $client_id = trim((string)($_POST['client_id'] ?? ''));
        $client_secret = trim((string)($_POST['client_secret'] ?? ''));

        // Very small validation: client_id must not be empty (you may relax this if needed)
        if ($client_id === '') {
            $message = 'Client ID cannot be empty.';
        } else {
            try {
                // Read existing row to compute changes for audit log
                $stmt = $pdo->prepare("SELECT client_id, client_secret FROM oauth_clients WHERE provider = :prov LIMIT 1");
                $stmt->execute([':prov' => $provider]);
                $old = $stmt->fetch(PDO::FETCH_ASSOC);

                if ($old) {
                    $u = $pdo->prepare("UPDATE oauth_clients SET client_id = :cid, client_secret = :csec, updated_at = NOW() WHERE provider = :prov");
                    $u->execute([':cid' => $client_id, ':csec' => $client_secret, ':prov' => $provider]);
                    $message = 'Updated successfully.';
                } else {
                    $i = $pdo->prepare("INSERT INTO oauth_clients (provider, client_id, client_secret) VALUES (:prov, :cid, :csec)");
                    $i->execute([':prov' => $provider, ':cid' => $client_id, ':csec' => $client_secret]);
                    $message = 'Inserted successfully.';
                }

                // Audit log: store what changed (don't store full secret in plain text change log)
                $changes = [];
                if ($old) {
                    if (($old['client_id'] ?? '') !== $client_id) {
                        $changes['client_id'] = ['old' => $old['client_id'] ?? '', 'new' => $client_id];
                    }
                    if (($old['client_secret'] ?? '') !== $client_secret) {
                        // Avoid storing full secret in changes; only note that it changed
                        $changes['client_secret'] = ['old' => ($old['client_secret'] ? '***' : ''), 'new' => ($client_secret ? '***' : '')];
                    }
                } else {
                    $changes['created'] = ['client_id' => $client_id, 'client_secret' => ($client_secret ? '***' : '')];
                }

                // Insert audit record
                $logStmt = $pdo->prepare("INSERT INTO oauth_client_updates (admin_user_id, provider, changes, ip) VALUES (:admin, :prov, :changes, :ip)");
                $adminId = $_SESSION['user_id'] ?? null;
                $ip = $_SERVER['REMOTE_ADDR'] ?? null;
                $logStmt->execute([':admin' => $adminId, ':prov' => $provider, ':changes' => json_encode($changes), ':ip' => $ip]);

                // Refresh in-memory resolved values for the duration of this request
                $oauth = get_oauth_client($provider);
                if (!defined('GOOGLE_CLIENT_ID')) {
                    define('GOOGLE_CLIENT_ID', $oauth['client_id'] ?? '');
                }
                if (!defined('GOOGLE_CLIENT_SECRET')) {
                    define('GOOGLE_CLIENT_SECRET', $oauth['client_secret'] ?? '');
                }

            } catch (Exception $e) {
                $message = 'Error saving credentials: ' . $e->getMessage();
            }
        }
    }
}

$current = get_oauth_client($provider);

?>

<div class="panel">
    <h2>OAuth Clients</h2>
    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <form method="post">
        <!-- Include CSRF token so the server can validate the request -->
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token'] ?? ''); ?>">
        <div class="form-group">
            <label for="client_id">Client ID</label>
            <input type="text" id="client_id" name="client_id" value="<?php echo htmlspecialchars($current['client_id'] ?? ''); ?>" style="width:100%">
        </div>
        <div class="form-group">
            <label for="client_secret">Client Secret</label>
            <input type="text" id="client_secret" name="client_secret" value="<?php echo htmlspecialchars($current['client_secret'] ?? ''); ?>" style="width:100%">
            <small>Secrets are stored in the database. Ensure this admin panel is only accessible to trusted admins.</small>
        </div>
        <button class="btn" type="submit">Save</button>
    </form>

    <hr>
    <p>Tip: you can also set <code>GOOGLE_CLIENT_ID</code> and <code>GOOGLE_CLIENT_SECRET</code> as environment variables. DB values take precedence.</p>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>


