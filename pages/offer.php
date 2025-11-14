<?php
/**
 * The Processing Chamber
 * Path: pages/offer.php
 * Purpose: Public offer detail page and add-to-cart handler for offers/combos.
 */
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/functions.php';

$offer_id = isset($_GET['id']) ? intval($_GET['id']) : 0;
if ($offer_id <= 0) { echo '<h2>Offer not found</h2>'; require_once __DIR__.'/../includes/footer.php'; exit; }

// fetch offer
$stmt = $pdo->prepare("SELECT * FROM offers WHERE id = ? LIMIT 1");
$stmt->execute([$offer_id]);
$offer = $stmt->fetch(PDO::FETCH_ASSOC);
if (!$offer) { echo '<h2>Offer not found</h2>'; require_once __DIR__.'/../includes/footer.php'; exit; }

// Handle add-to-cart POST
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_offer_to_cart'])) {
    // validate offer active + time window
    if (!$offer['is_active'] || (!empty($offer['start_at']) && $offer['start_at'] > date('Y-m-d H:i:s')) || (!empty($offer['end_at']) && $offer['end_at'] < date('Y-m-d H:i:s'))) {
        $error = 'This offer is not currently active.';
    } else {
        $qty = max(1, intval($_POST['quantity'] ?? 1));
        if ($offer['type'] === 'combo') {
            // add combo to cart as key c:{offer_id}
            addToCart('c:'.$offer['id'], $qty, 'combo');
            redirect('pages/cart.php');
        } else {
            // discount: admin may have selected products or accessories; frontend posts an item_key like 'p:ID' or 'a:ID'
            $itemKey = trim($_POST['item_key'] ?? '');
            if ($itemKey === '') { $error = 'Invalid item selected.'; }
            else {
                // addToCart accepts composite key strings directly
                addToCart($itemKey, $qty);
                redirect('pages/cart.php');
            }
        }
    }
}

?>
<div class="breadcrumb"><nav aria-label="Breadcrumb"><ol class="breadcrumb-list"><li><a href="<?php echo SITE_URL; ?>/index.php">Home</a></li><li><span class="sep">›</span></li><li class="current"><?php echo htmlspecialchars($offer['name']); ?></li></ol></nav></div>

<div style="display:grid; grid-template-columns:1fr 320px; gap:24px;">
    <div style="background:var(--card-bg); padding:16px; border-radius:8px;">
        <h1><?php echo htmlspecialchars($offer['name']); ?></h1>
        <p><?php echo nl2br(htmlspecialchars($offer['description'])); ?></p>

        <?php if ($offer['type'] === 'combo'): ?>
            <h3>Combo Price: <?php echo formatPrice($offer['combo_price']); ?></h3>
            <p>Includes:</p>
            <ul>
            <?php
            // Support both legacy schema (product_id) and newer schema (item_type, item_id)
            $hasItemType = false;
            try {
                $colChk = $pdo->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = ? AND table_name = 'offer_combo_items' AND column_name = 'item_type'");
                $colChk->execute([DB_NAME]);
                $hasItemType = intval($colChk->fetchColumn() ?? 0) > 0;
            } catch (Exception $e) { $hasItemType = false; }

            if ($hasItemType) {
                $ci = $pdo->prepare('SELECT item_type, item_id, quantity FROM offer_combo_items WHERE offer_id = ?');
                $ci->execute([$offer['id']]);
                $comps = $ci->fetchAll(PDO::FETCH_ASSOC);
                foreach ($comps as $comp) {
                    $itype = $comp['item_type'];
                    $iid = intval($comp['item_id']);
                    $name = null;
                    if ($itype === 'accessory') {
                        try {
                            $s = $pdo->prepare('SELECT name FROM accessory_products WHERE id = ?'); $s->execute([$iid]); $r = $s->fetch(PDO::FETCH_ASSOC);
                            $name = $r['name'] ?? null;
                        } catch (Exception $e) { $name = null; }
                    } else {
                        $s = $pdo->prepare('SELECT name FROM products WHERE id = ?'); $s->execute([$iid]); $r = $s->fetch(PDO::FETCH_ASSOC);
                        $name = $r['name'] ?? null;
                    }
                    if (!$name) continue;
                    echo '<li>'.htmlspecialchars($name).' x '.intval($comp['quantity']).'</li>';
                }
            } else {
                // legacy schema: product_id column present
                $ci = $pdo->prepare('SELECT oc.quantity, p.name FROM offer_combo_items oc JOIN products p ON oc.product_id = p.id WHERE oc.offer_id = ?');
                $ci->execute([$offer['id']]);
                foreach ($ci->fetchAll(PDO::FETCH_ASSOC) as $comp) {
                    echo '<li>'.htmlspecialchars($comp['name']).' x '.intval($comp['quantity']).'</li>';
                }
            }
            ?>
            </ul>
            <form method="POST" action="">
                <label>Quantity: <input type="number" name="quantity" value="1" min="1"></label>
                <button type="submit" name="add_offer_to_cart" class="btn">Add Combo to Cart</button>
            </form>
        <?php else: ?>
            <h3>Discount Offer</h3>
            <p>Products under this offer:</p>
            <ul>
            <?php
            // We need to list both products and accessories that are referenced in offer_products.
            // Prefer explicit item_type if the schema supports it; fall back to legacy numeric product_id.
            $hasOfferItemType = false;
            try {
                $colChk = $pdo->prepare("SELECT COUNT(*) FROM information_schema.columns WHERE table_schema = ? AND table_name = 'offer_products' AND column_name = 'item_type'");
                $colChk->execute([DB_NAME]);
                $hasOfferItemType = intval($colChk->fetchColumn() ?? 0) > 0;
            } catch (Exception $e) { $hasOfferItemType = false; }

            if ($hasOfferItemType) {
                $op = $pdo->prepare('SELECT item_type, item_id FROM offer_products WHERE offer_id = ?');
                $op->execute([$offer['id']]);
                $rows = $op->fetchAll(PDO::FETCH_ASSOC);
            } else {
                $op = $pdo->prepare('SELECT product_id FROM offer_products WHERE offer_id = ?');
                $op->execute([$offer['id']]);
                $rows = $op->fetchAll(PDO::FETCH_ASSOC);
            }

            foreach ($rows as $row) {
                if ($hasOfferItemType) {
                    $itype = $row['item_type'];
                    $iid = intval($row['item_id']);
                } else {
                    $itype = 'product';
                    $iid = intval($row['product_id']);
                }
                // fetch from correct table using the explicit type
                if ($itype === 'accessory') {
                    try {
                        $s = $pdo->prepare('SELECT id, name, price FROM accessory_products WHERE id = ?');
                        $s->execute([$iid]);
                        $item = $s->fetch(PDO::FETCH_ASSOC);
                        $typePrefix = 'a';
                    } catch (Exception $e) { $item = false; }
                } else {
                    $s = $pdo->prepare('SELECT id, name, price FROM products WHERE id = ?');
                    $s->execute([$iid]);
                    $item = $s->fetch(PDO::FETCH_ASSOC);
                    $typePrefix = 'p';
                }
                if (!$item) continue;
                if (!$item) continue;
                $dprice = $item['price'];
                if ($offer['discount_type'] === 'percentage' && $offer['discount_value']) {
                    $dprice = $item['price'] * (1 - floatval($offer['discount_value'])/100);
                } elseif ($offer['discount_type'] === 'fixed' && $offer['discount_value']) {
                    $dprice = max(0, $item['price'] - floatval($offer['discount_value']));
                }
                $label = htmlspecialchars($item['name']);
                echo '<li>'.$label.' — <del>'.formatPrice($item['price']).'</del> <strong>'.formatPrice($dprice).'</strong>';
                echo '<form method="POST" style="display:inline-block;margin-left:8px;">'
                    .'<input type="hidden" name="item_key" value="'.htmlspecialchars($typePrefix.':'.intval($item['id'])).'">'
                    .'<input type="number" name="quantity" value="1" min="1" style="width:70px;margin-left:6px;">'
                    .'<button type="submit" name="add_offer_to_cart" class="btn" style="margin-left:6px;">Add</button>'
                    .'</form>';
                echo '</li>';
            }
            ?>
            </ul>
        <?php endif; ?>
    </div>

    <aside style="background:var(--card-bg); padding:16px; border-radius:8px;">
        <h3>Offer Details</h3>
        <p>Type: <?php echo htmlspecialchars($offer['type']); ?></p>
        <p>Active: <?php echo $offer['is_active']? 'Yes':'No'; ?></p>
        <?php if (!empty($offer['start_at']) || !empty($offer['end_at'])): ?>
            <p>Valid: <?php echo htmlspecialchars($offer['start_at'] ?? 'Any'); ?> — <?php echo htmlspecialchars($offer['end_at'] ?? 'Any'); ?></p>
        <?php endif; ?>
    </aside>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>


