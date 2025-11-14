<?php
/**
 * The Processing Chamber
 * Path: admin/email-settings.php
 * Purpose: Admin UI to view and upsert email-related key/value settings.
 */
require_once __DIR__ . '/includes/admin-header.php';

$message = '';
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted_csrf = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $posted_csrf)) {
        $message = 'Invalid CSRF token.';
    } else {
        $key = trim($_POST['key'] ?? '');
        $value = $_POST['value'] ?? '';
        if ($key === '') { $message = 'Key required.'; }
        else {
            // Upsert
            $stmt = $pdo->prepare('SELECT id FROM email_settings WHERE `key` = ? LIMIT 1');
            $stmt->execute([$key]);
            $r = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($r) {
                $u = $pdo->prepare('UPDATE email_settings SET `value` = ?, updated_at = NOW() WHERE `key` = ?');
                $u->execute([$value, $key]);
                $message = 'Updated.';
            } else {
                $i = $pdo->prepare('INSERT INTO email_settings (`key`, `value`) VALUES (?, ?)');
                $i->execute([$key, $value]);
                $message = 'Inserted.';
            }
        }
    }
}

$stmt = $pdo->query('SELECT * FROM email_settings ORDER BY `key`');
$settings = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<div class="panel">
    <h2>Email Settings</h2>
    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <form method="post" style="margin-bottom:18px;">
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
        <div class="form-group">
            <label>Key</label>
            <input type="text" name="key" placeholder="e.g. default_sender_email" required>
        </div>
        <div class="form-group">
            <label>Value</label>
            <textarea name="value" rows="3"></textarea>
        </div>
        <button class="btn" type="submit">Save</button>
    </form>

    <h3>Existing Settings</h3>
    <?php foreach ($settings as $s): ?>
        <div style="border:1px solid var(--border-color); padding:12px; margin-bottom:8px;">
            <strong><?php echo htmlspecialchars($s['key']); ?></strong>
            <div><?php echo nl2br(htmlspecialchars($s['value'])); ?></div>
        </div>
    <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>


