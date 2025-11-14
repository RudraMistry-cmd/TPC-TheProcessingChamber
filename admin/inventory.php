<?php
/**
 * admin/inventory.php
 * Inventory management page. Clean single-include version with PRG + flash.
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAdmin()) redirect('../index.php');

$page_title = 'Manage Inventory';
require_once __DIR__ . '/includes/admin-header.php';

// Handle inventory update (POST-Redirect-GET)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_inventory'])) {
    $product_id = intval($_POST['product_id'] ?? 0);
    $stock = intval($_POST['stock'] ?? 0);
    $stmt = $pdo->prepare('UPDATE products SET stock = ? WHERE id = ?');
    $stmt->execute([$stock, $product_id]);
    $_SESSION['flash_success'] = 'Inventory updated successfully!';
    header('Location: inventory.php');
    exit;
}

// Low stock
$stmt = $pdo->query('SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id WHERE p.stock < 5 ORDER BY p.stock ASC');
$low_stock_products = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];

// All products
$stmt = $pdo->query('SELECT p.*, c.name as category_name FROM products p LEFT JOIN categories c ON p.category_id = c.id ORDER BY p.stock ASC');
$products = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
?>

<!-- Breadcrumb -->
<div class="breadcrumb">
    <nav aria-label="Breadcrumb">
        <ol class="breadcrumb-list">
            <li><a href="<?php echo SITE_URL; ?>/admin/index.php">Admin</a></li>
            <li><span class="sep">›</span></li>
            <li class="current" aria-current="page">Inventory</li>
        </ol>
    </nav>
</div>

<?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['flash_success']); ?></div>
    <?php unset($_SESSION['flash_success']); ?>
<?php endif; ?>

<!-- Low Stock Alert -->
<?php if (count($low_stock_products) > 0): ?>
<div class="section" style="margin-bottom: 30px;">
    <h2 class="section-title" style="color: var(--danger);">
        <i class="fas fa-exclamation-triangle"></i> Low Stock Alert
    </h2>
    <div class="products-grid">
        <?php foreach ($low_stock_products as $product): ?>
        <div class="product-card">
            <div class="product-img">
                <img src="../assets/images/products/<?php echo htmlspecialchars($product['image'] ?? ''); ?>" alt="<?php echo htmlspecialchars($product['name'] ?? ''); ?>">
            </div>
            <div class="product-info">
                <h3 class="product-title"><?php echo htmlspecialchars($product['name'] ?? ''); ?></h3>
                <div class="product-price" style="color: var(--danger);">Stock: <?php echo (int)($product['stock'] ?? 0); ?></div>
                <div class="product-actions">
                    <form method="POST" action="inventory.php" style="display:flex; gap:10px;">
                        <input type="hidden" name="product_id" value="<?php echo (int)($product['id'] ?? 0); ?>">
                        <input type="number" name="stock" value="<?php echo (int)($product['stock'] ?? 0); ?>" min="0" style="width:80px; padding:5px;">
                        <button type="submit" name="update_inventory" class="btn" style="padding:5px 10px;">Update</button>
                    </form>
                </div>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endif; ?>

<!-- All Products Inventory -->
<h2 class="section-title">All Products Inventory</h2>
<table style="width: 100%; border-collapse: collapse; background-color: var(--card-bg); border-radius: 8px; overflow: hidden; margin-bottom: 30px;">
    <thead>
        <tr style="background-color: var(--primary); color: white;">
            <th style="padding: 12px; text-align: left;">ID</th>
            <th style="padding: 12px; text-align: left;">Product Name</th>
            <th style="padding: 12px; text-align: left;">Category</th>
            <th style="padding: 12px; text-align: right;">Price</th>
            <th style="padding: 12px; text-align: center;">Current Stock</th>
            <th style="padding: 12px; text-align: center;">Update Stock</th>
        </tr>
    </thead>
    <tbody>
        <?php if (count($products) > 0): ?>
            <?php foreach ($products as $product): ?>
            <tr style="border-bottom: 1px solid var(--border-color);">
                <td style="padding: 12px;">#<?php echo (int)($product['id'] ?? 0); ?></td>
                <td style="padding: 12px;"><?php echo htmlspecialchars($product['name'] ?? ''); ?></td>
                <td style="padding: 12px;"><?php echo htmlspecialchars($product['category_name'] ?? ''); ?></td>
                <td style="padding: 12px; text-align: right;">₹<?php echo number_format((float)($product['price'] ?? 0), 2); ?></td>
                <td style="padding: 12px; text-align: center; color: <?php echo ((int)($product['stock'] ?? 0) > 5) ? 'var(--success)' : 'var(--danger)'; ?>;">
                    <?php echo (int)($product['stock'] ?? 0); ?>
                </td>
                <td style="padding: 12px; text-align: center;">
                    <form method="POST" action="inventory.php" style="display:flex; gap:10px; justify-content:center;">
                        <input type="hidden" name="product_id" value="<?php echo (int)($product['id'] ?? 0); ?>">
                        <input type="number" name="stock" value="<?php echo (int)($product['stock'] ?? 0); ?>" min="0" style="width:80px; padding:5px;">
                        <button type="submit" name="update_inventory" class="btn" style="padding:5px 10px;">Update</button>
                    </form>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr>
                <td colspan="6" style="padding: 20px; text-align: center;">No products found</td>
            </tr>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>

