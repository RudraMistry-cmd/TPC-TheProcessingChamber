<?php
/**
 * admin/categories.php
 * Clean, single-include admin page for managing categories.
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAdmin()) redirect('../index.php');

$page_title = 'Manage Categories';
require_once __DIR__ . '/includes/admin-header.php';

// POST-Redirect-GET flow for add/update actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_category'])) {
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $parent_id = !empty($_POST['parent_id']) ? intval($_POST['parent_id']) : null;
        $icon = trim($_POST['icon'] ?? '');

        if (empty($name)) {
            $_SESSION['flash_error'] = 'Category name is required.';
        } else {
            $stmt = $pdo->prepare('INSERT INTO categories (name, description, parent_id, icon) VALUES (?, ?, ?, ?)');
            $stmt->execute([$name, $description, $parent_id, $icon]);
            $_SESSION['flash_success'] = 'Category added successfully!';
        }
        header('Location: categories.php');
        exit;
    }

    if (isset($_POST['update_category'])) {
        $id = intval($_POST['id'] ?? 0);
        $name = trim($_POST['name'] ?? '');
        $description = trim($_POST['description'] ?? '');
        $parent_id = !empty($_POST['parent_id']) ? intval($_POST['parent_id']) : null;
        $icon = trim($_POST['icon'] ?? '');

        if (empty($name)) {
            $_SESSION['flash_error'] = 'Category name is required.';
        } else {
            $stmt = $pdo->prepare('UPDATE categories SET name = ?, description = ?, parent_id = ?, icon = ? WHERE id = ?');
            $stmt->execute([$name, $description, $parent_id, $icon, $id]);
            $_SESSION['flash_success'] = 'Category updated successfully!';
        }
        header('Location: categories.php');
        exit;
    }
}

// Delete action via GET (keeps existing behavior but adds flash)
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);
    // check for products/subcategories
    $stmt = $pdo->prepare('SELECT COUNT(*) as product_count FROM products WHERE category_id = ?');
    $stmt->execute([$id]);
    $res = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($res && $res['product_count'] > 0) {
        $_SESSION['flash_error'] = 'Cannot delete category with products.';
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) as sub_count FROM categories WHERE parent_id = ?');
        $stmt->execute([$id]);
        $r2 = $stmt->fetch(PDO::FETCH_ASSOC);
        if ($r2 && $r2['sub_count'] > 0) {
            $_SESSION['flash_error'] = 'Cannot delete category with subcategories.';
        } else {
            $stmt = $pdo->prepare('DELETE FROM categories WHERE id = ?');
            $stmt->execute([$id]);
            $_SESSION['flash_success'] = 'Category deleted.';
        }
    }
    header('Location: categories.php');
    exit;
}

// Fetch categories and parent categories
$stmt = $pdo->query('SELECT c1.*, c2.name as parent_name FROM categories c1 LEFT JOIN categories c2 ON c1.parent_id = c2.id ORDER BY c1.name');
$categories = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

$stmt = $pdo->query('SELECT * FROM categories WHERE parent_id IS NULL ORDER BY name');
$parent_categories = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

// Edit mode
$edit_mode = false; $edit_category = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $eid = intval($_GET['id']);
    $s = $pdo->prepare('SELECT * FROM categories WHERE id = ? LIMIT 1');
    $s->execute([$eid]);
    $edit_category = $s->fetch(PDO::FETCH_ASSOC) ?: null;
    if ($edit_category) $edit_mode = true;
}
?>

<!-- Breadcrumb -->
<div class="breadcrumb">
    <nav aria-label="Breadcrumb">
        <ol class="breadcrumb-list">
            <li><a href="<?php echo SITE_URL; ?>/admin/index.php">Admin</a></li>
            <li><span class="sep">›</span></li>
            <li class="current" aria-current="page">Categories</li>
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

<!-- Add/Edit Form -->
<div class="form-container" style="margin-bottom: 30px;">
    <h2><?php echo $edit_mode ? 'Edit Category' : 'Add New Category'; ?></h2>
    <form method="POST" action="categories.php">
        <?php if ($edit_mode): ?><input type="hidden" name="id" value="<?php echo (int)($edit_category['id'] ?? 0); ?>"><?php endif; ?>
        <div class="form-group">
            <label for="name">Category Name</label>
            <input type="text" id="name" name="name" required value="<?php echo $edit_mode ? htmlspecialchars($edit_category['name'] ?? '') : ''; ?>">
        </div>
        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="3"><?php echo $edit_mode ? htmlspecialchars($edit_category['description'] ?? '') : ''; ?></textarea>
        </div>
        <div class="form-group">
            <label for="parent_id">Parent Category</label>
            <select id="parent_id" name="parent_id">
                <option value="">None</option>
                <?php foreach ($parent_categories as $pc): ?>
                    <option value="<?php echo (int)$pc['id']; ?>" <?php echo ($edit_mode && (($edit_category['parent_id'] ?? null) == $pc['id'])) ? 'selected' : ''; ?>><?php echo htmlspecialchars($pc['name'] ?? ''); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="form-group">
            <label for="icon">Icon (optional)</label>
            <input type="text" id="icon" name="icon" value="<?php echo $edit_mode ? htmlspecialchars($edit_category['icon'] ?? '') : ''; ?>">
        </div>
        <div style="display:flex; gap:8px;">
            <?php if ($edit_mode): ?>
                <button type="submit" name="update_category" class="btn">Update Category</button>
                <a href="categories.php" class="btn" style="margin-left:8px;">Cancel</a>
            <?php else: ?>
                <button type="submit" name="add_category" class="btn">Add Category</button>
            <?php endif; ?>
        </div>
    </form>
</div>

<!-- Categories List -->
<h2 class="section-title">All Categories</h2>
<table style="width:100%; border-collapse:collapse; background-color:var(--card-bg); border-radius:8px; overflow:hidden;">
    <thead>
        <tr style="background-color:var(--primary); color:white;">
            <th style="padding:12px; text-align:left;">Name</th>
            <th style="padding:12px; text-align:left;">Parent</th>
            <th style="padding:12px; text-align:left;">Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if (!empty($categories) && count($categories) > 0): ?>
            <?php foreach ($categories as $cat): ?>
                <tr style="border-bottom:1px solid var(--border-color);">
                    <td style="padding:12px;"><?php echo htmlspecialchars($cat['name'] ?? ''); ?></td>
                    <td style="padding:12px;"><?php echo htmlspecialchars($cat['parent_name'] ?? ''); ?></td>
                    <td style="padding:12px;">
                        <a href="categories.php?action=edit&id=<?php echo (int)$cat['id']; ?>" style="margin-right:8px;"><i class="fas fa-edit"></i></a>
                        <a href="categories.php?action=delete&id=<?php echo (int)$cat['id']; ?>" onclick="return confirm('Delete this category?');" style="color:var(--danger);"><i class="fas fa-trash"></i></a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="3" style="padding:12px; text-align:center;">No categories found</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>


