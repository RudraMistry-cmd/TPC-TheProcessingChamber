<?php
/**
 * The Processing Chamber
 * Path: pages/special-offers.php
 * Purpose: Public listing page for active special offers.
 */
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/functions.php';

$page_title = 'Special Offers';

// Fetch active offers
try {
    $stmt = $pdo->prepare("SELECT * FROM offers WHERE is_active = 1 AND (start_at IS NULL OR start_at <= NOW()) AND (end_at IS NULL OR end_at >= NOW()) ORDER BY priority DESC, created_at DESC");
    $offers = $stmt->execute() ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];
} catch (Exception $e) {
    $offers = [];
}

?>
<div class="breadcrumb"><nav aria-label="Breadcrumb"><ol class="breadcrumb-list"><li><a href="<?php echo SITE_URL; ?>/index.php">Home</a></li><li><span class="sep">›</span></li><li class="current">Special Offers</li></ol></nav></div>

<h2 class="section-title">Special Offers</h2>
<div class="offers-grid" style="display:grid; grid-template-columns: repeat(auto-fit,minmax(220px,1fr)); gap:16px;">
    <?php if (!empty($offers)): ?>
        <?php foreach ($offers as $o): ?>
            <div class="offer-card" style="background:var(--card-bg); padding:12px; border-radius:8px;">
                <h3><?php echo htmlspecialchars($o['name']); ?></h3>
                <?php if (!empty($o['image'])): ?><img src="<?php echo SITE_URL; ?>/assets/images/products/<?php echo htmlspecialchars($o['image']); ?>" alt="<?php echo htmlspecialchars($o['name']); ?>" style="width:100%; height:140px; object-fit:cover; border-radius:6px; margin-bottom:8px;"><?php endif; ?>
                <p><?php echo htmlspecialchars(substr($o['description'] ?? '', 0, 180)); ?></p>
                <div style="margin-top:8px;"><a href="<?php echo SITE_URL; ?>/pages/offer.php?id=<?php echo (int)$o['id']; ?>" class="btn">View Offer</a></div>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p>No active offers at this time.</p>
    <?php endif; ?>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>


