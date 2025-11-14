<?php
/**
 * The Processing Chamber
 * Path: admin/oauth-client-updates.php
 * Purpose: Admin audit/log viewer for OAuth client updates.
 */
require_once __DIR__ . '/includes/admin-header.php';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

if (!isAdmin()) redirect('login.php');

$page_title = 'OAuth Client Audit Logs';

// Simple list of recent audit logs
$stmt = $pdo->query('SELECT * FROM oauth_client_updates ORDER BY created_at DESC LIMIT 200');
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<div class="panel">
    <h2>OAuth Client Updates</h2>
    <p>Recent changes made to OAuth client credentials via the admin UI. Secrets are masked in the logs.</p>

    <?php if (empty($logs)): ?>
        <p>No audit logs found.</p>
    <?php else: ?>
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Admin User</th>
                    <th>Provider</th>
                    <th>Changes</th>
                    <th>IP</th>
                    <th>When</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($logs as $l): ?>
                <tr>
                    <td><?php echo (int)$l['id']; ?></td>
                    <td><?php
                        $adminName = 'Unknown';
                        if (!empty($l['admin_user_id'])) {
                            // select all columns to avoid errors if schema differs between installs
                            $u = $pdo->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
                            $u->execute([(int)$l['admin_user_id']]);
                            $usr = $u->fetch(PDO::FETCH_ASSOC);
                            if ($usr) {
                                if (!empty($usr['username'])) {
                                    $adminName = htmlspecialchars($usr['username']);
                                } elseif (!empty($usr['email'])) {
                                    $adminName = htmlspecialchars($usr['email']);
                                } else {
                                    $fn = $usr['first_name'] ?? '';
                                    $ln = $usr['last_name'] ?? '';
                                    $full = trim($fn . ' ' . $ln);
                                    if ($full) $adminName = htmlspecialchars($full);
                                    else $adminName = 'User #' . (int)$l['admin_user_id'];
                                }
                            }
                        }
                        echo $adminName;
                    ?></td>
                    <td><?php echo htmlspecialchars($l['provider']); ?></td>
                    <td><pre style="white-space:pre-wrap;margin:0;padding:0;background:transparent;border:0;"><?php
                        $c = $l['changes'] ?? '';
                        $decoded = json_decode($c, true);
                        if ($decoded) {
                            echo htmlspecialchars(json_encode($decoded, JSON_PRETTY_PRINT|JSON_UNESCAPED_SLASHES));
                        } else {
                            echo htmlspecialchars($c);
                        }
                    ?></pre></td>
                    <td><?php echo htmlspecialchars($l['ip'] ?? ''); ?></td>
                    <td><?php echo htmlspecialchars($l['created_at'] ?? ''); ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>

