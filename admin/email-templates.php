<?php
/**
 * The Processing Chamber
 * Path: admin/email-templates.php
 * Purpose: Admin management for email templates used by the system.
 */
require_once __DIR__ . '/includes/admin-header.php';

$message = '';
// Ensure CSRF exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Handle create/update/delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $posted_csrf = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'], $posted_csrf)) {
        $message = 'Invalid CSRF token.';
    } else {
        $action = $_POST['action'] ?? 'create';
        $template_key = trim($_POST['template_key'] ?? '');
        $subject = trim($_POST['subject'] ?? '');
        $html_body = $_POST['html_body'] ?? '';
        $text_body = $_POST['text_body'] ?? '';

        if ($action === 'create') {
            if ($template_key === '' || $subject === '') {
                $message = 'Template key and subject are required.';
            } else {
                $stmt = $pdo->prepare('INSERT INTO email_templates (template_key, subject, html_body, text_body) VALUES (?, ?, ?, ?)');
                $stmt->execute([$template_key, $subject, $html_body, $text_body]);
                $message = 'Template created.';
            }
        } elseif ($action === 'update') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id <= 0) { $message = 'Invalid id.'; }
            else {
                $stmt = $pdo->prepare('UPDATE email_templates SET template_key = ?, subject = ?, html_body = ?, text_body = ? WHERE id = ?');
                $stmt->execute([$template_key, $subject, $html_body, $text_body, $id]);
                $message = 'Template updated.';
            }
        } elseif ($action === 'delete') {
            $id = (int)($_POST['id'] ?? 0);
            if ($id > 0) {
                $stmt = $pdo->prepare('DELETE FROM email_templates WHERE id = ?');
                $stmt->execute([$id]);
                $message = 'Template deleted.';
            }
        }
    }
}

$stmt = $pdo->query('SELECT * FROM email_templates ORDER BY template_key');
$templates = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>
<div class="panel">
    <h2>Email Templates</h2>
    <?php if ($message): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
    <?php endif; ?>

    <h3>Create new template</h3>
    <form method="post">
        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
        <input type="hidden" name="action" value="create">
        <div class="form-group">
            <label>Template Key</label>
            <input type="text" name="template_key" required>
        </div>
        <div class="form-group">
            <label>Subject</label>
            <input type="text" name="subject" required>
        </div>
        <div class="form-group">
            <label>HTML Body</label>
            <textarea name="html_body" rows="6"></textarea>
        </div>
        <div class="form-group">
            <label>Text Body</label>
            <textarea name="text_body" rows="3"></textarea>
        </div>
        <button class="btn" type="submit">Create</button>
    </form>

    <hr>
    <h3>Existing templates</h3>
    <?php foreach ($templates as $t): ?>
        <div style="border:1px solid var(--border-color); padding:12px; margin-bottom:8px;">
            <strong><?php echo htmlspecialchars($t['template_key']); ?></strong>
            <div><?php echo htmlspecialchars($t['subject']); ?></div>
            <div style="margin-top:8px;">
                <form method="post" style="display:inline-block; margin-right:8px;">
                    <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="id" value="<?php echo $t['id']; ?>">
                    <button class="btn" type="submit" onclick="return confirm('Delete template?')">Delete</button>
                </form>
                <details>
                    <summary>Edit</summary>
                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?php echo $_SESSION['csrf_token']; ?>">
                        <input type="hidden" name="action" value="update">
                        <input type="hidden" name="id" value="<?php echo $t['id']; ?>">
                        <div class="form-group">
                            <label>Template Key</label>
                            <input type="text" name="template_key" value="<?php echo htmlspecialchars($t['template_key']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>Subject</label>
                            <input type="text" name="subject" value="<?php echo htmlspecialchars($t['subject']); ?>" required>
                        </div>
                        <div class="form-group">
                            <label>HTML Body</label>
                            <textarea name="html_body" rows="6"><?php echo htmlspecialchars($t['html_body']); ?></textarea>
                        </div>
                        <div class="form-group">
                            <label>Text Body</label>
                            <textarea name="text_body" rows="3"><?php echo htmlspecialchars($t['text_body']); ?></textarea>
                        </div>
                        <button class="btn" type="submit">Save</button>
                    </form>
                </details>
            </div>
        </div>
    <?php endforeach; ?>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>


