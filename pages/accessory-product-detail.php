<?php
/**
 * pages/accessory-product-detail.php
 *
 * Shows details for a single accessory product (from accessory_products table).
 */
require_once __DIR__ . '/../includes/header.php';

if (!isset($_GET['id'])) {
    redirect('accessories.php');
}

$id = intval($_GET['id']);
$stmt = $pdo->prepare('SELECT ap.*, a.name as accessory_name FROM accessory_products ap LEFT JOIN accessories a ON ap.accessory_id = a.id WHERE ap.id = ? LIMIT 1');
$stmt->execute([$id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    echo "<div class='alert alert-danger'>Accessory product not found.</div>";
    require_once __DIR__ . '/../includes/footer.php';
    exit;
}

$page_title = ($product['name'] ?? 'Accessory Product');
?>

<div class="breadcrumb" style="margin-bottom: 20px;">
    <nav aria-label="Breadcrumb">
        <ol class="breadcrumb-list">
            <li><a href="<?php echo SITE_URL; ?>/index.php">Home</a></li>
            <li><span class="sep">›</span></li>
            <li><a href="<?php echo SITE_URL; ?>/pages/accessories.php">Accessories</a></li>
            <?php if (!empty($product['accessory_name'])): ?><li><span class="sep">›</span></li><li><a href="<?php echo SITE_URL; ?>/pages/accessories.php?accessory=<?php echo (int)$product['accessory_id']; ?>"><?php echo htmlspecialchars($product['accessory_name']); ?></a></li><?php endif; ?>
            <li><span class="sep">›</span></li>
            <li class="current" aria-current="page"><?php echo htmlspecialchars($product['name']); ?></li>
        </ol>
    </nav>
</div>

<div class="product-detail-card">
    <div class="product-image card-image">
        <?php
        $imgPath = __DIR__ . '/../assets/images/products/' . ($product['image'] ?? '');
        if (!empty($product['image']) && file_exists($imgPath)) {
            $imgUrl = SITE_URL . '/assets/images/products/' . rawurlencode($product['image']);
        } else {
            $imgUrl = SITE_URL . '/assets/images/products/default.jpg';
        }
        ?>
        <img src="<?php echo $imgUrl; ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
    </div>
    <div class="product-card-body">
        <h1 class="product-card-title"><?php echo htmlspecialchars($product['name']); ?></h1>
        <div class="product-price" style="font-size: 1.4rem; color: var(--accent); font-weight: bold; margin: 12px 0;">
            <?php echo formatPrice($product['price']); ?>
        </div>
        <div class="product-stock" style="margin-bottom: 15px; color: <?php echo $product['stock'] > 0 ? 'var(--success)' : 'var(--danger)'; ?>;">
            <?php echo $product['stock'] > 0 ? 'In Stock (' . $product['stock'] . ' available)' : 'Out of Stock'; ?>
        </div>

        <div class="product-description" style="margin-bottom: 20px;">
            <h3>Description</h3>
            <p><?php echo nl2br(htmlspecialchars($product['description'])); ?></p>
        </div>

        <?php if (!empty($product['specifications'])): ?>
            <div class="product-specifications">
                <h3>Specifications</h3>
                <pre style="white-space:pre-wrap; background:var(--card-bg); padding:12px; border-radius:6px;"><?php echo htmlspecialchars($product['specifications']); ?></pre>
            </div>
        <?php endif; ?>

        <div style="margin-top:18px;">
            <a href="<?php echo SITE_URL; ?>/pages/accessories.php" class="btn">Back to Accessories</a>
            <?php if ($product['stock'] > 0): ?>
                <a href="<?php echo SITE_URL; ?>/pages/cart.php?action=add&id=<?php echo $product['id']; ?>&source=accessory" class="btn">Add to Cart</a>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>


