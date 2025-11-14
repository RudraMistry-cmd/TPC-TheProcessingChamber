<?php
/**
 * admin/accessories.php
 *
 * CRUD for accessories table. Mirrors admin/categories.php behaviour but
 * checks accessory_products when attempting deletes.
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAdmin()) redirect('../index.php');

$page_title = 'Manage Accessories';
require_once __DIR__ . '/includes/admin-header.php';

// Handle POST actions (add/update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_accessory'])) {
        $name = trim($_POST['name'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $icon = trim($_POST['icon'] ?? '');

        if (empty($name)) {
            $_SESSION['flash_error'] = 'Accessory name is required.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO accessories (name, slug, description, icon) VALUES (?, ?, ?, ?)');
            $stmt->execute([$name, $slug ?: null, $description, $icon]);
            $_SESSION['flash_success'] = 'Accessory added successfully!';
        }
        header('Location: accessories.php');
        exit;
    }

    if (isset($_POST['update_accessory'])) {
        $id = intval($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $slug = trim($_POST['slug'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $icon = trim($_POST['icon'] ?? '');

        if (empty($name) || $id <= 0) {
            $_SESSION['flash_error'] = 'Accessory name is required.';
        } else {
            $stmt = $pdo->prepare('UPDATE accessories SET name = ?, slug = ?, description = ?, icon = ? WHERE id = ?');
            $stmt->execute([$name, $slug ?: null, $description, $icon, $id]);
            $_SESSION['flash_success'] = 'Accessory updated successfully!';
        }
        header('Location: accessories.php');
        exit;
    }
}

// Delete via GET (keeps behavior similar to categories)
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // Check for accessory_products referencing this accessory (if table exists)
    try {
        $stmt = $pdo->prepare('SELECT COUNT(*) as cnt FROM accessory_products WHERE accessory_id = ?');
        $stmt->execute([$id]);
        $res = $stmt->fetch(PDO::FETCH_ASSOC);
        $count = (int)($res['cnt'] ?? 0);
    } catch (Exception $e) {
        // Table may not exist yet; treat as zero references
        $count = 0;
    }

    if ($count > 0) {
        $_SESSION['flash_error'] = 'Cannot delete accessory while products reference it.';
    } else {
        $stmt = $pdo->prepare('DELETE FROM accessories WHERE id = ?');
        $stmt->execute([$id]);
        $_SESSION['flash_success'] = 'Accessory deleted.';
    }
    header('Location: accessories.php');
    exit;
}

// Fetch accessories list
$stmt = $pdo->query('SELECT * FROM accessories ORDER BY name');
$accessories = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

// Edit mode
$edit_mode = false; $edit_accessory = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $eid = intval($_GET['id']);
    $s = $pdo->prepare('SELECT * FROM accessories WHERE id = ? LIMIT 1');
    $s->execute([$eid]);
    $edit_accessory = $s->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($edit_accessory) $edit_mode = true;
}
?>

<!-- Breadcrumb -->
<div class="breadcrumb">
    <nav aria-label="Breadcrumb">
        <ol class="breadcrumb-list">
            <li><a href="<?php echo SITE_URL; ?>/admin/index.php">Admin</a></li>
            <li><span class="sep">›</span></li>
            <li class="current" aria-current="page">Accessories</li>
        </ol>
    </nav>
</div>

<?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['flash_success']); ?></div>
    <?php unset($_SESSION['flash_success']); ?>
<?php endif; ?>
<?php if (!empty($_SESSION['flash_error'])): ?>
    <div class="alert alert-danger"><?php echo htmlspecialchars($_SESSION['flash_error']); ?></div>
    <?php unset($_SESSION['flash_error']); ?>
<?php endif; ?>

<!-- Add / Edit Form -->
<div class="form-container" style="margin-bottom: 30px;">
    <h2><?php echo $edit_mode ? 'Edit Accessory' : 'Add New Accessory'; ?></h2>
    <form method="POST" action="accessories.php">
        <?php if ($edit_mode): ?><input type="hidden" name="id" value="<?php echo (int)($edit_accessory['id'] ?? 0); ?>"><?php endif; ?>
        <div class="form-group">
            <label for="name">Accessory Name</label>
            <input type="text" id="name" name="name" required value="<?php echo $edit_mode ? htmlspecialchars($edit_accessory['name'] ?? '') : ''; ?>">
        </div>
        <div class="form-group">
            <label for="slug">Slug (optional)</label>
            <input type="text" id="slug" name="slug" value="<?php echo $edit_mode ? htmlspecialchars($edit_accessory['slug'] ?? '') : ''; ?>">
        </div>
        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="3"><?php echo $edit_mode ? htmlspecialchars($edit_accessory['description'] ?? '') : ''; ?></textarea>
        </div>
        <div class="form-group">
            <label for="icon">Icon (optional)</label>
            <input type="text" id="icon" name="icon" value="<?php echo $edit_mode ? htmlspecialchars($edit_accessory['icon'] ?? '') : ''; ?>">
        </div>
        <div style="display:flex; gap:8px;">
            <?php if ($edit_mode): ?>
                <button type="submit" name="update_accessory" class="btn">Update Accessory</button>
                <a href="accessories.php" class="btn" style="margin-left:8px;">Cancel</a>
            <?php else: ?>
                <button type="submit" name="add_accessory" class="btn">Add Accessory</button>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Accessories List -->
<h2 class="section-title">All Accessories</h2>
<table style="width:100%; border-collapse:collapse; background-color:var(--card-bg); border-radius:8px; overflow:hidden;">
    <thead>
        <tr style="background-color:var(--primary); color:white;">
            <th style="padding:12px; text-align:left;">Name</th>
            <th style="padding:12px; text-align:left;">Slug</th>
            <th style="padding:12px; text-align:left;">Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if (!empty($accessories) && count($accessories) > 0): ?>
            <?php foreach ($accessories as $acc): ?>
                <tr style="border-bottom:1px solid var(--border-color);">
                    <td style="padding:12px;"><?php echo htmlspecialchars($acc['name'] ?? ''); ?></td>
                    <td style="padding:12px;"><?php echo htmlspecialchars($acc['slug'] ?? ''); ?></td>
                    <td style="padding:12px;">
                        <a href="accessories.php?action=edit&id=<?php echo (int)$acc['id']; ?>" style="margin-right:8px;"><i class="fas fa-edit"></i></a>
                        <a href="accessories.php?action=delete&id=<?php echo (int)$acc['id']; ?>" onclick="return confirm('Delete this accessory?');" style="color:var(--danger);"><i class="fas fa-trash"></i></a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="3" style="padding:12px; text-align:center;">No accessories found</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>


