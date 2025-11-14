<?php
/**
 * The Processing Chamber
 * Path: admin/email-logs.php
 * Purpose: Admin viewer for recorded email send attempts and logs.
 */
require_once __DIR__ . '/includes/admin-header.php';

// Allow deletion by POST with CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete') {
    $posted_csrf = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $posted_csrf)) {
        $message = 'Invalid CSRF token.';
    } else {
        $id = (int)($_POST['id'] ?? 0);
        if ($id > 0) {
            $stmt = $pdo->prepare('DELETE FROM email_logs WHERE id = ?');
            $stmt->execute([$id]);
            $message = 'Deleted.';
        }
    }
}

$stmt = $pdo->query('SELECT * FROM email_logs ORDER BY created_at DESC LIMIT 200');
$logs = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<div class="panel">
    <h2>Email Logs</h2>
    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <table style="width:100%; border-collapse:collapse;">
        <thead>
            <tr>
                <th>ID</th>
                <th>To</th>
                <th>Subject</th>
                <th>Provider</th>
                <th>Status</th>
                <th>When</th>
                <th>Actions</th>
            </tr>
        </thead>
        <tbody>
        <?php foreach ($logs as $l): ?>
            <tr style="border-top:1px solid var(--border-color);">
                <td><?php echo $l['id']; ?></td>
                <td><?php echo htmlspecialchars($l['to_email']); ?></td>
                <td><?php echo htmlspecialchars($l['subject']); ?></td>
                <td><?php echo htmlspecialchars($l['provider']); ?></td>
                <td><?php echo htmlspecialchars($l['status_code']); ?></td>
                <td><?php echo $l['created_at']; ?></td>
                <td>
                    <form method="post" style="display:inline-block;">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?php echo $l['id']; ?>">
                        <button class="btn" type="submit" onclick="return confirm('Delete log?')">Delete</button>
                    </form>
                </td>
            </tr>
            <tr>
                <td colspan="7">
                    <details>
                        <summary>Response / Context</summary>
                        <pre style="white-space:pre-wrap;"><?php echo htmlspecialchars($l['response']); ?></pre>
                    </details>
                </td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>


