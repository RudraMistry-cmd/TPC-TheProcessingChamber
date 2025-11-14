<?php
require_once __DIR__ . '/includes/admin-header.php';
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';

if (!isAdmin()) redirect('login.php');

/**
 * admin/contact-list.php
 *
 * Admin listing and bulk actions for contact submissions. Supports filtering
 * by status and issue type, and allows bulk operations (mark seen, close, etc.).
 */

// Ensure CSRF token exists for admin actions
if (empty($_SESSION['csrf_token'])) {
    try { $_SESSION['csrf_token'] = bin2hex(random_bytes(32)); } catch (Exception $e) { $_SESSION['csrf_token'] = bin2hex(openssl_random_pseudo_bytes(32)); }
}

// Handle bulk actions
$bulk_msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['bulk_action'])) {
    $posted_csrf = $_POST['csrf_token'] ?? '';
    if (!hash_equals($_SESSION['csrf_token'] ?? '', $posted_csrf)) {
        $bulk_msg = 'Invalid CSRF token.';
    } else {
        $ids = array_map('intval', (array)($_POST['selected_ids'] ?? []));
        if (empty($ids)) {
            $bulk_msg = 'No items selected.';
        } else {
            $placeholders = implode(',', array_fill(0, count($ids), '?'));
            try {
                switch ($_POST['bulk_action']) {
                    case 'mark_seen':
                        $stmt = $pdo->prepare("UPDATE contact_submissions SET is_viewed = 1 WHERE id IN ($placeholders)");
                        $stmt->execute($ids);
                        $bulk_msg = 'Marked seen.';
                        break;
                    case 'mark_unseen':
                        $stmt = $pdo->prepare("UPDATE contact_submissions SET is_viewed = 0 WHERE id IN ($placeholders)");
                        $stmt->execute($ids);
                        $bulk_msg = 'Marked unseen.';
                        break;
                    case 'close':
                        $stmt = $pdo->prepare("UPDATE contact_submissions SET status = 'closed' WHERE id IN ($placeholders)");
                        $stmt->execute($ids);
                        $bulk_msg = 'Closed selected.';
                        break;
                    case 'open':
                        $stmt = $pdo->prepare("UPDATE contact_submissions SET status = 'open' WHERE id IN ($placeholders)");
                        $stmt->execute($ids);
                        $bulk_msg = 'Opened selected.';
                        break;
                }
            } catch (Exception $e) {
                $bulk_msg = 'Bulk action failed.';
            }
        }
    }
}

$page_title = 'Contact Submissions';

// Filters: all, unseen, replied, unreplied, open, closed
$filter = $_GET['filter'] ?? 'all';
$typeFilter = $_GET['type'] ?? '';
$where = '';
switch ($filter) {
    case 'unseen':
        $where = "WHERE (is_viewed = 0 OR is_viewed IS NULL)";
        break;
    case 'replied':
        $where = "WHERE reply_message IS NOT NULL AND reply_message != ''";
        break;
    case 'unreplied':
        $where = "WHERE reply_message IS NULL OR reply_message = ''";
        break;
    case 'open':
        $where = "WHERE status = 'open'";
        break;
    case 'closed':
        $where = "WHERE status = 'closed'";
        break;
    default:
        $where = '';
}

// Build query safely (no external input in column names), limit to 500
// include issue_type in results
$sql = "SELECT id, name, email, subject, issue_type, created_at, reply_message, status, is_viewed FROM contact_submissions " . $where;

// Apply optional type filter
if (!empty($typeFilter)) {
    // whitelist expected types
    $allowedTypes = ['order','delivery','product','billing','general','other'];
    if (in_array($typeFilter, $allowedTypes, true)) {
        $sql .= ($where ? ' AND ' : ' WHERE ') . "issue_type = '" . addslashes($typeFilter) . "'";
    }
}

$sql .= " ORDER BY created_at DESC LIMIT 500";
try {
    $stmt = $pdo->query($sql);
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // If columns missing (older DB), fall back to minimal query
    $stmt = $pdo->query('SELECT id, name, email, subject, created_at FROM contact_submissions ORDER BY created_at DESC LIMIT 500');
    $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<div class="panel">
    <h2>Contact Submissions</h2>

    <!-- Filter and Category selects allow independent filtering of submissions -->
    <div style="margin:10px 0 18px; display:flex; gap:16px; align-items:center; flex-wrap:wrap;">
        <!-- Filter & Type form: both selects in same GET form so both values are preserved -->
        <form method="get" style="display:flex; gap:12px; align-items:center; margin:0;">
            <label for="filter_select" style="margin-right:6px; font-weight:600;">Filter:</label>
            <select id="filter_select" name="filter" onchange="this.form.submit()">
                <option value="all" <?php echo $filter=='all' ? 'selected' : ''; ?>>All</option>
                <option value="unseen" <?php echo $filter=='unseen' ? 'selected' : ''; ?>>Unseen</option>
                <option value="unreplied" <?php echo $filter=='unreplied' ? 'selected' : ''; ?>>Unreplied</option>
                <option value="replied" <?php echo $filter=='replied' ? 'selected' : ''; ?>>Replied</option>
                <option value="open" <?php echo $filter=='open' ? 'selected' : ''; ?>>Open</option>
                <option value="closed" <?php echo $filter=='closed' ? 'selected' : ''; ?>>Closed</option>
            </select>

            <label for="type_filter" style="margin-left:8px; margin-right:6px; font-weight:600;">Category:</label>
            <select id="type_filter" name="type" onchange="this.form.submit()">
                <option value="" <?php echo $typeFilter=='' ? 'selected' : ''; ?>>All types</option>
                <option value="order" <?php echo $typeFilter=='order' ? 'selected' : ''; ?>>Order</option>
                <option value="delivery" <?php echo $typeFilter=='delivery' ? 'selected' : ''; ?>>Delivery</option>
                <option value="product" <?php echo $typeFilter=='product' ? 'selected' : ''; ?>>Product</option>
                <option value="billing" <?php echo $typeFilter=='billing' ? 'selected' : ''; ?>>Billing</option>
                <option value="general" <?php echo $typeFilter=='general' ? 'selected' : ''; ?>>General</option>
            </select>

            <!-- Keep a visible Apply button for accessibility (in case JS blocked) -->
            <button type="submit" class="btn">Apply</button>
        </form>

        <a href="?filter=all&type=" class="btn" style="margin-left:8px;">Reset Filters</a>
    </div>

    <?php if (empty($rows)): ?>
        <p>No submissions match the selected filters.</p>
        <p><a href="?filter=all" class="btn">Reset Filters</a></p>
    <?php else: ?>

    <form method="post">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>">
        <div style="margin-bottom:8px;display:flex;gap:8px;align-items:center;">
            <select name="bulk_action">
                <option value="">Bulk actions</option>
                <option value="mark_seen">Mark seen</option>
                <option value="mark_unseen">Mark unseen</option>
                <option value="close">Close selected</option>
                <option value="open">Open selected</option>
            </select>
            <button type="submit" class="btn">Apply</button>
            <?php if ($bulk_msg): ?><span style="margin-left:12px;color:green;"><?php echo htmlspecialchars($bulk_msg); ?></span><?php endif; ?>
        </div>

        <table class="table">
        <thead>
            <tr><th style="width:40px;"></th><th>ID</th><th>Name</th><th>Email</th><th>Type</th><th>Subject</th><th>When</th><th>Seen</th><th>Replied</th><th>Status</th><th>Actions</th></tr>
        </thead>
        <tbody>
        <?php foreach ($rows as $r): ?>
            <tr>
                <td><input type="checkbox" name="selected_ids[]" value="<?php echo (int)$r['id']; ?>"></td>
                <td><?php echo (int)$r['id']; ?></td>
                <td><?php echo htmlspecialchars($r['name']); ?></td>
                <td><?php echo htmlspecialchars($r['email']); ?></td>
                <td><?php echo htmlspecialchars($r['issue_type'] ?? 'general'); ?></td>
                <td><?php echo htmlspecialchars($r['subject']); ?></td>
                <td><?php echo htmlspecialchars($r['created_at']); ?></td>
                <td><?php echo isset($r['is_viewed']) && $r['is_viewed'] ? '<span class="badge badge-success">Seen</span>' : '<span class="badge">Unseen</span>'; ?></td>
                <td><?php echo !empty($r['reply_message']) ? '<span class="badge badge-success">Replied</span>' : '<span class="badge">No</span>'; ?></td>
                <td><?php echo htmlspecialchars($r['status'] ?? 'open'); ?></td>
                <td><a href="contact-view.php?id=<?php echo (int)$r['id']; ?>" class="btn">View</a></td>
            </tr>
        <?php endforeach; ?>
        </tbody>
    </table>
    </form>

    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>

