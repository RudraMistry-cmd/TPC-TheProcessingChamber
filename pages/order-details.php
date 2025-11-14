<?php
/**
 * Public order details
 *
 * Renders a user's order summary. The page accepts a GET parameter `id` (order id)
 * and will only display orders belonging to the current logged-in user.
 *
 * Implementation notes:
 * - The page prefers a JSON snapshot stored in `orders.items` for stability.
 * - Falls back to the `order_items` table when snapshot data is absent.
 */
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
// require_login();

$order_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($order_id <= 0) { echo '<h2>Invalid order</h2>'; require_once __DIR__.'/../includes/footer.php'; exit; }

try {
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE id = ? AND user_id = ?");
    $stmt->execute([$order_id, $_SESSION['user_id']]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$order) { echo '<h2>Order not found</h2>'; require_once __DIR__.'/../includes/footer.php'; exit; }

    // Safely parse stored items (avoid passing null to json_decode)
    $items = [];
    $rawItems = $order['items'] ?? '';
    if (is_string($rawItems) && $rawItems !== '') {
        $decoded = json_decode($rawItems, true);
        if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
            $items = $decoded;
        }
    }

    // Fallback: if orders.items is empty, pull items from order_items table
    if (empty($items)) {
        $stmtItems = $pdo->prepare("SELECT oi.quantity AS qty, oi.price AS price, oi.item_type AS item_type, oi.item_id AS item_id FROM order_items oi WHERE oi.order_id = ?");
        $stmtItems->execute([$order_id]);
        $rows = $stmtItems->fetchAll(PDO::FETCH_ASSOC);
        if (!empty($rows)) {
            $productIds = [];
            $accessoryIds = [];
            foreach ($rows as $r) {
                if (($r['item_type'] ?? 'product') === 'accessory') {
                    $accessoryIds[] = (int)$r['item_id'];
                } else {
                    $productIds[] = (int)$r['item_id'];
                }
            }

            $productMap = [];
            $accessoryMap = [];
            if (!empty($productIds)) {
                $ph = implode(',', array_fill(0, count($productIds), '?'));
                $s = $pdo->prepare("SELECT id, name FROM products WHERE id IN ($ph)");
                $s->execute($productIds);
                foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $pr) $productMap[(int)$pr['id']] = $pr['name'];
            }
            if (!empty($accessoryIds)) {
                $ph = implode(',', array_fill(0, count($accessoryIds), '?'));
                $s = $pdo->prepare("SELECT id, name FROM accessory_products WHERE id IN ($ph)");
                $s->execute($accessoryIds);
                foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $pr) $accessoryMap[(int)$pr['id']] = $pr['name'];
            }

            foreach ($rows as $r) {
                $qty = (int)($r['qty'] ?? 0);
                $price = (float)($r['price'] ?? 0);
                $name = '';
                if (($r['item_type'] ?? 'product') === 'accessory') {
                    $name = $accessoryMap[(int)$r['item_id']] ?? ('Accessory #' . $r['item_id']);
                } else {
                    $name = $productMap[(int)$r['item_id']] ?? ('Product #' . $r['item_id']);
                }
                $items[] = [
                    'qty' => $qty,
                    'name' => $name,
                    'price' => $price
                ];
            }
        }
    }

    // Safe output for fields that might be null
    $order_id_html = htmlspecialchars((string)($order['id'] ?? ''));
    $order_date_html = htmlspecialchars((string)($order['order_date'] ?? ''));
    $status_html = htmlspecialchars((string)($order['status'] ?? ''));

    // Breadcrumb: Home > Profile > Orders > Order #ID
    echo '<div class="breadcrumb" style="margin-bottom:20px;">';
    echo '<nav aria-label="Breadcrumb"><ol class="breadcrumb-list">';
    echo '<li><a href="' . SITE_URL . '/index.php">Home</a></li>';
    echo '<li><span class="sep">›</span></li>';
    echo '<li><a href="' . SITE_URL . '/pages/profile.php">Profile</a></li>';
    echo '<li><span class="sep">›</span></li>';
    echo '<li class="current" aria-current="page">Order #' . $order_id_html . '</li>';
    echo '</ol></nav></div>';

    echo '<div class="order-details">';
    echo '<div class="order-card">';
    echo '<h2 class="order-title">Order #'.$order_id_html.'</h2>';
    echo '<div class="order-meta">';
    echo '<p class="muted">Date: '.$order_date_html.' &nbsp;•&nbsp; Status: <strong>'. $status_html .'</strong></p>';
    echo '</div>';

    if ($items) {
        echo "<table class='order-table' cellpadding='6' cellspacing='0'>";
        echo "<thead><tr><th>Qty</th><th>Item</th><th>Price</th><th>Subtotal</th></tr></thead>";
        echo "<tbody>";
        $total = 0;
        foreach ($items as $it) {
            // Support both shapes: {'qty', 'price', 'name'} and {'quantity','price','name','subtotal'}
            $qty = (int)($it['qty'] ?? $it['quantity'] ?? 0);
            $name = htmlspecialchars($it['name'] ?? '');
            $price = (float)($it['price'] ?? 0);
            // If subtotal was stored in the snapshot, prefer it (useful for discounts), otherwise compute
            $sub = isset($it['subtotal']) ? (float)$it['subtotal'] : ($qty * $price);
            $total += $sub;
            // Price column: if original_price exists and is greater than price, show strike-through
            $priceHtml = '';
            if (isset($it['original_price']) && floatval($it['original_price']) > floatval($price)) {
                $priceHtml .= '<div style="text-decoration: line-through; color: var(--muted);">' . htmlspecialchars(formatPrice($it['original_price'])) . '</div>';
                $priceHtml .= '<div style="font-weight:bold;">' . htmlspecialchars(formatPrice($price)) . '</div>';
            } else {
                $priceHtml .= htmlspecialchars(formatPrice($price));
            }
            // savings display
            if (!empty($it['savings']) && floatval($it['savings']) > 0) {
                $priceHtml .= '<div style="color:var(--success); font-size:0.9rem;">You saved ' . htmlspecialchars(formatPrice($it['savings'])) . '</div>';
            }
            echo "<tr><td class='qty-col'>{$qty}</td><td class='item-col'>{$name}</td><td class='price-col'>{$priceHtml}</td><td class='sub-col'>".htmlspecialchars(formatPrice($sub))."</td></tr>";
        }
        echo "</tbody>";
        echo "<tfoot><tr class='order-total-row'><td colspan='3' class='order-total-label'>Total</td><td class='order-total-value'><strong>₹".number_format($total,2)."</strong></td></tr></tfoot>";
        echo "</table>";
    } else {
        echo "<p>No items recorded for this order.</p>";
    }
    echo '</div>'; // .order-card
    echo '</div>'; // .order-details
} catch (Exception $e) {
    echo "<p>Could not load order.</p>";
}
    // If an admin is viewing the public order page, show a small return link to the admin dashboard
    if (function_exists('isAdmin') && isAdmin()) {
        echo '<p><a href="' . SITE_URL . '/admin/index.php" class="btn" style="background:var(--primary); margin-bottom:12px; display:inline-block;">Return to Admin Dashboard</a></p>';
    }

    require_once __DIR__ . '/../includes/footer.php';
?>

