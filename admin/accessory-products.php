<?php
/**
 * admin/accessory-products.php
 *
 * CRUD for accessory_products table. Mirrors admin/products.php behavior but
 * operates on accessory_products and associates with accessories instead of categories.
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAdmin()) {
    redirect('../index.php');
}

// Set page title and include admin header
$page_title = 'Accessory Products';
require_once __DIR__ . '/includes/admin-header.php';

// Helper: get accessories for select
$accessories = [];
try {
    $s = $pdo->query('SELECT id, name FROM accessories ORDER BY name');
    $accessories = $s->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {
    // accessories table may not exist; leave empty
    $accessories = [];
}

// Handle POST actions (add/update)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_product'])) {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $price = floatval($_POST['price']);
        $stock = intval($_POST['stock']);
        $accessory_id = !empty($_POST['accessory_id']) ? intval($_POST['accessory_id']) : null;
        $featured = isset($_POST['featured']) ? 1 : 0;
        $specifications = isset($_POST['specifications']) ? trim($_POST['specifications']) : '';

        // Handle image upload
        $image = 'default.jpg';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../assets/images/products/';
            $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $image = uniqid() . '.' . $file_extension;
            move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image);
        }

        $stmt = $pdo->prepare("INSERT INTO accessory_products (name, description, price, stock, image, accessory_id, featured, specifications) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
        $stmt->execute([$name, $description, $price, $stock, $image, $accessory_id, $featured, $specifications]);

        $success = "Accessory product added successfully!";
    } elseif (isset($_POST['update_product'])) {
        $id = intval($_POST['id']);
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $price = floatval($_POST['price']);
        $stock = intval($_POST['stock']);
        $accessory_id = !empty($_POST['accessory_id']) ? intval($_POST['accessory_id']) : null;
        $featured = isset($_POST['featured']) ? 1 : 0;
        $specifications = isset($_POST['specifications']) ? trim($_POST['specifications']) : '';

        // Handle image upload if provided
        if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
            $upload_dir = '../assets/images/products/';
            $file_extension = pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION);
            $image = uniqid() . '.' . $file_extension;
            move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image);

            $stmt = $pdo->prepare("UPDATE accessory_products SET name = ?, description = ?, price = ?, stock = ?, image = ?, accessory_id = ?, featured = ?, specifications = ? WHERE id = ?");
            $stmt->execute([$name, $description, $price, $stock, $image, $accessory_id, $featured, $specifications, $id]);
        } else {
            $stmt = $pdo->prepare("UPDATE accessory_products SET name = ?, description = ?, price = ?, stock = ?, accessory_id = ?, featured = ?, specifications = ? WHERE id = ?");
            $stmt->execute([$name, $description, $price, $stock, $accessory_id, $featured, $specifications, $id]);
        }

        $success = "Accessory product updated successfully!";
    }
}

// Delete action (GET) — prevent deletion if referenced in order_items (if table exists)
if (isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])) {
    $id = intval($_GET['id']);

    // Check order_items table for references (product_id may reference products only; this app likely doesn't reference accessory_products,
    // but include safety checks in case customizations exist)
    $referenced = false;
    try {
        $chk = $pdo->prepare("SELECT COUNT(*) as cnt FROM order_items WHERE item_type = 'accessory' AND item_id = ?");
        $chk->execute([$id]);
        $cnt = (int)($chk->fetch(PDO::FETCH_ASSOC)['cnt'] ?? 0);
        if ($cnt > 0) $referenced = true;
    } catch (Exception $e) {
        // ignore — likely no references
        $referenced = false;
    }

    if ($referenced) {
        $error = 'Cannot delete accessory product because it is referenced in orders.';
    } else {
        // delete image file if exists
        $imgStmt = $pdo->prepare('SELECT image FROM accessory_products WHERE id = ?');
        $imgStmt->execute([$id]);
        $p = $imgStmt->fetch(PDO::FETCH_ASSOC);
        if ($p && !empty($p['image']) && $p['image'] !== 'default.jpg') {
            $imgPath = __DIR__ . '/../assets/images/products/' . $p['image'];
            if (file_exists($imgPath)) @unlink($imgPath);
        }

        $del = $pdo->prepare('DELETE FROM accessory_products WHERE id = ?');
        $del->execute([$id]);

        $success = 'Accessory product deleted.';
    }
}

// Handle force-delete via POST if desired (keeps parity with products page)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['force_delete_confirm']) && isset($_POST['force_delete_id'])) {
    $fid = intval($_POST['force_delete_id']);
    // double check references
    $referenced = false;
    try {
        $chk = $pdo->prepare("SELECT COUNT(*) as cnt FROM order_items WHERE item_type = 'accessory' AND item_id = ?");
        $chk->execute([$fid]);
        $cnt = (int)($chk->fetch(PDO::FETCH_ASSOC)['cnt'] ?? 0);
        if ($cnt > 0) $referenced = true;
    } catch (Exception $e) {
        $referenced = false;
    }

    if ($referenced) {
        $error = "Cannot force-delete: product still referenced by existing orders (count={$cnt}).";
    } else {
        $imgStmt = $pdo->prepare('SELECT image FROM accessory_products WHERE id = ?');
        $imgStmt->execute([$fid]);
        $p = $imgStmt->fetch(PDO::FETCH_ASSOC);
        if ($p && !empty($p['image']) && $p['image'] !== 'default.jpg') {
            $imgPath = __DIR__ . '/../assets/images/products/' . $p['image'];
            if (file_exists($imgPath)) @unlink($imgPath);
        }
        $del = $pdo->prepare('DELETE FROM accessory_products WHERE id = ?');
        $del->execute([$fid]);
        $success = 'Accessory product force-deleted successfully.';
    }
}

// Edit action: load product for editing
$editProduct = null;
if (isset($_GET['action']) && $_GET['action'] === 'edit' && isset($_GET['id'])) {
    $eid = intval($_GET['id']);
    $stmt = $pdo->prepare('SELECT * FROM accessory_products WHERE id = ?');
    $stmt->execute([$eid]);
    $editProduct = $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    if (!$editProduct) {
        $error = 'Accessory product not found for editing.';
    }
}

// List all accessory products
$stmt = $pdo->query('SELECT ap.*, a.name as accessory_name FROM accessory_products ap LEFT JOIN accessories a ON ap.accessory_id = a.id ORDER BY ap.created_at DESC');
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

?>

<!-- Breadcrumb -->
<div class="breadcrumb">
    <nav aria-label="Breadcrumb">
        <ol class="breadcrumb-list">
            <li><a href="<?php echo SITE_URL; ?>/admin/index.php">Admin</a></li>
            <li><span class="sep">›</span></li>
            <li class="current" aria-current="page">Accessory Products</li>
        </ol>
    </nav>
</div>

<?php if (isset($success)): ?>
    <div class="alert alert-success"><?php echo $success; ?></div>
<?php endif; ?>
<?php if (isset($error)): ?>
    <div class="alert alert-error"><?php echo $error; ?></div>
<?php endif; ?>

<?php if (isset($error) && isset($_GET['action']) && $_GET['action'] === 'delete' && isset($_GET['id'])): ?>
    <div style="background: #fff6f6; border: 1px solid #ffd6d6; padding: 12px; margin-bottom:12px; border-radius:6px;">
        <strong>Delete blocked.</strong>
        <p>The accessory product is referenced by existing orders. If you still want to remove the product record (not recommended), you may attempt a force-delete but it will only succeed if there are no remaining references.</p>
        <form method="POST" action="">
            <input type="hidden" name="force_delete_id" value="<?php echo intval($_GET['id']); ?>">
            <button type="submit" name="force_delete_confirm" onclick="return confirm('Force-delete the product only if you are sure it is not used in orders. This is irreversible. Continue?')" class="btn" style="background: var(--danger);">Force Delete (Unsafe)</button>
            <a href="accessory-products.php" class="btn" style="margin-left:8px;">Cancel</a>
        </form>
    </div>
<?php endif; ?>

<!-- Add / Edit Product Form -->
<div class="form-container" style="margin-bottom: 30px;">
    <h2><?php echo $editProduct ? 'Edit Accessory Product' : 'Add New Accessory Product'; ?></h2>
    <form method="POST" action="" enctype="multipart/form-data">
        <?php if ($editProduct): ?>
            <input type="hidden" name="id" value="<?php echo $editProduct['id']; ?>">
        <?php endif; ?>

        <div class="form-group">
            <label for="name">Product Name</label>
            <input type="text" id="name" name="name" required value="<?php echo $editProduct ? htmlspecialchars($editProduct['name']) : ''; ?>">
        </div>

        <div class="form-group">
            <label for="description">Description</label>
            <textarea id="description" name="description" rows="3"><?php echo $editProduct ? htmlspecialchars($editProduct['description']) : ''; ?></textarea>
        </div>

        <div class="form-group">
            <label for="specifications">Specifications</label>
            <textarea id="specifications" name="specifications" rows="3"><?php echo $editProduct ? htmlspecialchars($editProduct['specifications']) : ''; ?></textarea>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
            <div class="form-group">
                <label for="price">Price (₹)</label>
                <input type="number" id="price" name="price" step="0.01" min="0" required value="<?php echo $editProduct ? htmlspecialchars($editProduct['price']) : ''; ?>">
            </div>

            <div class="form-group">
                <label for="stock">Stock</label>
                <input type="number" id="stock" name="stock" min="0" required value="<?php echo $editProduct ? htmlspecialchars($editProduct['stock']) : ''; ?>">
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
            <div class="form-group">
                <label for="accessory_id">Accessory</label>
                <select id="accessory_id" name="accessory_id">
                    <option value="">Select Accessory</option>
                    <?php foreach ($accessories as $acc): ?>
                        <option value="<?php echo $acc['id']; ?>" <?php echo ($editProduct && $editProduct['accessory_id'] == $acc['id']) ? 'selected' : ''; ?>><?php echo htmlspecialchars($acc['name']); ?></option>
                    <?php endforeach; ?>
                </select>
            </div>

            <div class="form-group">
                <label for="image">Product Image</label>
                <input type="file" id="image" name="image" accept="image/*">
                <?php if ($editProduct && !empty($editProduct['image'])): ?>
                    <div style="margin-top:8px;"><small>Current: <?php echo htmlspecialchars($editProduct['image']); ?></small></div>
                <?php endif; ?>
            </div>
        </div>

        <div class="form-group">
            <label>
                <input type="checkbox" name="featured" <?php echo ($editProduct && $editProduct['featured']) ? 'checked' : ''; ?>> Featured Product
            </label>
        </div>

        <?php if ($editProduct): ?>
            <button type="submit" name="update_product" class="btn">Update Product</button>
            <a href="accessory-products.php" class="btn" style="margin-left:8px;">Cancel</a>
        <?php else: ?>
            <button type="submit" name="add_product" class="btn">Add Product</button>
        <?php endif; ?>
    </form>
</div>

<!-- Products List -->
<h2 class="section-title">All Accessory Products</h2>
<table style="width:100%; border-collapse:collapse; background-color:var(--card-bg); border-radius:8px; overflow:hidden;">
    <thead>
        <tr style="background-color:var(--primary); color:white;">
            <th style="padding:12px; text-align:left;">Name</th>
            <th style="padding:12px; text-align:left;">Accessory</th>
            <th style="padding:12px; text-align:left;">Price</th>
            <th style="padding:12px; text-align:left;">Stock</th>
            <th style="padding:12px; text-align:left;">Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if (!empty($products) && count($products) > 0): ?>
            <?php foreach ($products as $prod): ?>
                <tr style="border-bottom:1px solid var(--border-color);">
                    <td style="padding:12px;"><?php echo htmlspecialchars($prod['name']); ?></td>
                    <td style="padding:12px;"><?php echo htmlspecialchars($prod['accessory_name'] ?? ''); ?></td>
                    <td style="padding:12px;"><?php echo htmlspecialchars($prod['price']); ?></td>
                    <td style="padding:12px;"><?php echo htmlspecialchars($prod['stock']); ?></td>
                    <td style="padding:12px;">
                        <a href="accessory-products.php?action=edit&id=<?php echo (int)$prod['id']; ?>" style="margin-right:8px;"><i class="fas fa-edit"></i></a>
                        <a href="accessory-products.php?action=delete&id=<?php echo (int)$prod['id']; ?>" onclick="return confirm('Delete this accessory product?');" style="color:var(--danger);"><i class="fas fa-trash"></i></a>
                    </td>
                </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="5" style="padding:12px; text-align:center;">No accessory products found</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>


