<?php
/**
 * The Processing Chamber
 * Path: admin/contact-view.php
 * Purpose: Admin single-view for contact submissions and reply actions.
 */
require_once __DIR__ . '/includes/admin-header.php';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/email.php';

if (!isAdmin()) redirect('login.php');

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) redirect('contact-list.php');

// Ensure CSRF token exists for admin actions
if (empty($_SESSION['csrf_token'])) {
    try { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); } catch (Exception $e) { $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(32)); }
}

// Handle status change (close/reopen)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['set_status'])) {
    $posted_csrf = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $posted_csrf)) {
        $msg = 'Invalid CSRF token.';
    } else {
        $new = ($_POST['set_status'] === 'closed') ? 'closed' : 'open';
        try {
            $u = $pdo->prepare('UPDATE contact_submissions SET status = ? WHERE id = ?');
            $u->execute([$new, $id]);
            $msg = 'Status updated.';
        } catch (Exception $e) {
            $msg = 'Failed to update status.';
        }
    }
}

// Allow admin to change issue_type/category for a contact submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['set_issue_type'])) {
    $posted_csrf = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $posted_csrf)) {
        $msg = 'Invalid CSRF token.';
    } else {
        $newType = trim($_POST['issue_type'] ?? 'general');
        $allowed = ['order','delivery','product','billing','general','other'];
        if (!in_array($newType, $allowed, true)) $newType = 'general';
        try {
            $u = $pdo->prepare('UPDATE contact_submissions SET issue_type = ? WHERE id = ?');
            $u->execute([$newType, $id]);
            $msg = 'Category updated.';
        } catch (Exception $e) {
            $msg = 'Failed to update category.';
        }
    }
}

// Handle reply POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply_message'])) {
    $reply = trim($_POST['reply_message']);
    if ($reply !== '') {
        // send email to user using send_email helper if available, else use PHP mail
        $stmt = $pdo->prepare('SELECT name, email, subject, message FROM contact_submissions WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($row) {
            $to = $row['email'];
            $subject = 'Re: ' . ($row['subject'] ?? 'Contact Response');
            $bodyHtml = "<p>Hello " . htmlspecialchars($row['name']) . ",</p><p>" . nl2br(htmlspecialchars($reply)) . "</p><p>Regards,<br>Support Team</p>";
            $bodyText = "Hello " . htmlspecialchars($row['name']) . "\n\n" . $reply . "\n\nRegards,\nSupport Team";

            // Try to use send_email template if available
            $sent = false;
            if (function_exists('send_email')) {
                // Use contact_reply template if present; pass context for placeholders
                $templateKey = 'contact_reply';
                $context = ['name' => $row['name'], 'body' => $reply];
                $resp = send_email($to, $subject, $bodyHtml, $bodyText, $templateKey, $context);
                $sent = !empty($resp['success']);
            }

            if (!$sent) {
                // fallback to simple mail
                @mail($to, $subject, $bodyText);
            }

            // Save reply text in DB and mark replied_by if available
            $replier = $_SESSION['user_id'] ?? null;

            // helper: check if a column exists
            $colExists = function($col) use ($pdo) {
                $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = :db AND TABLE_NAME = :table AND COLUMN_NAME = :col');
                $stmt->execute([':db' => DB_NAME, ':table' => 'contact_submissions', ':col' => $col]);
                return (bool)$stmt->fetchColumn();
            };

            // If reply columns don't exist, attempt to add them (best-effort)
            if (!$colExists('reply_message') || !$colExists('replied_by') || !$colExists('replied_at') || !$colExists('status')) {
                try {
                    $pdo->exec("ALTER TABLE `contact_submissions`
                        ADD COLUMN IF NOT EXISTS `reply_message` TEXT NULL,
                        ADD COLUMN IF NOT EXISTS `replied_by` INT NULL,
                        ADD COLUMN IF NOT EXISTS `replied_at` DATETIME NULL,
                        ADD COLUMN IF NOT EXISTS `status` ENUM('open','closed') NOT NULL DEFAULT 'open'");
                } catch (Exception $e) {
                    // ignore; we'll try a best-effort update below
                }
            }

            // Attempt to update with all fields; if columns still missing, catch and fallback
            try {
                $u = $pdo->prepare('UPDATE contact_submissions SET reply_message = ?, replied_at = NOW(), replied_by = ? WHERE id = ?');
                $u->execute([$reply, $replier, $id]);
            } catch (Exception $e) {
                try {
                    // Fallback: update only reply_message if that's present
                    if ($colExists('reply_message')) {
                        $u2 = $pdo->prepare('UPDATE contact_submissions SET reply_message = ? WHERE id = ?');
                        $u2->execute([$reply, $id]);
                    }
                } catch (Exception $e2) {
                    // give up on DB update; don't block email sending
                }
            }
            $msg = 'Reply sent.';
        }
    }
}

$stmt = $pdo->prepare('SELECT * FROM contact_submissions WHERE id = ? LIMIT 1');
$stmt->execute([$id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$row) redirect('contact-list.php');

$page_title = 'Contact #' . $id;

// Mark as viewed (best-effort). If column exists, set is_viewed = 1
try {
    $hasIsViewed = (bool)$pdo->prepare('SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = :db AND TABLE_NAME = :table AND COLUMN_NAME = :col')
        ->execute([':db' => DB_NAME, ':table' => 'contact_submissions', ':col' => 'is_viewed']);
    // The above execute returns boolean; fetch via query instead for portability
} catch (Exception $e) {
    // fallback: attempt an update and ignore failures
    $hasIsViewed = false;
}
// Simpler: try to update is_viewed, ignore errors
try {
    $u = $pdo->prepare('UPDATE contact_submissions SET is_viewed = 1 WHERE id = ?');
    $u->execute([$id]);
} catch (Exception $e) {
    // ignore if column missing
}
?>
<div class="panel">
    <h2>Contact Submission</h2>
    <?php if (!empty($msg)): ?><div class="alert alert-success"><?php echo htmlspecialchars($msg); ?></div><?php endif; ?>
    <p><strong>Name:</strong> <?php echo htmlspecialchars($row['name']); ?></p>
    <p><strong>Email:</strong> <?php echo htmlspecialchars($row['email']); ?></p>
    <p><strong>Category:</strong> <?php echo htmlspecialchars($row['issue_type'] ?? 'general'); ?></p>
    <p><strong>Subject:</strong> <?php echo htmlspecialchars($row['subject']); ?></p>
    <p><strong>Message:</strong><br><?php echo nl2br(htmlspecialchars($row['message'])); ?></p>
    <hr>
    <h3>Change Category</h3>
    <form method="post" style="margin-bottom:12px;">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <select name="issue_type">
            <option value="general" <?php echo ($row['issue_type'] ?? 'general')==='general' ? 'selected' : ''; ?>>General / Other</option>
            <option value="order" <?php echo ($row['issue_type'] ?? '')==='order' ? 'selected' : ''; ?>>Order</option>
            <option value="delivery" <?php echo ($row['issue_type'] ?? '')==='delivery' ? 'selected' : ''; ?>>Delivery</option>
            <option value="product" <?php echo ($row['issue_type'] ?? '')==='product' ? 'selected' : ''; ?>>Product</option>
            <option value="billing" <?php echo ($row['issue_type'] ?? '')==='billing' ? 'selected' : ''; ?>>Billing</option>
        </select>
        <button type="submit" name="set_issue_type" class="btn">Update Category</button>
    </form>
    <hr>
    <h3>Reply</h3>
    <form method="post">
        <div>
            <textarea name="reply_message" rows="6" style="width:100%"><?php echo htmlspecialchars($row['reply_message'] ?? ''); ?></textarea>
        </div>
        <div style="margin-top:8px;">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <button class="btn" type="submit">Send Reply</button>
            <a class="btn" href="contact-list.php">Back</a>
        </div>
    </form>
        <div style="margin-top:12px;">
            <form method="post" style="display:inline">
                <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
                <?php if (($row['status'] ?? 'open') === 'open'): ?>
                    <button type="submit" name="set_status" value="closed" class="btn btn-danger">Close</button>
                <?php else: ?>
                    <button type="submit" name="set_status" value="open" class="btn">Reopen</button>
                <?php endif; ?>
            </form>
        </div>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>

