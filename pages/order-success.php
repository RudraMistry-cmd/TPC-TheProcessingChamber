<?php
/**
 * Order success page
 *
 * Displays a confirmation message and order summary after a successful
 * checkout. Expects a GET parameter `id` with the order id. This file loads
 * the order and its items, verifies ownership (unless admin) and renders a
 * friendly confirmation screen.
 */
require_once __DIR__ . '/../includes/header.php';

$page_title = "Order Success";
?>

<div class="breadcrumb" style="margin-bottom: 20px;">
    <nav aria-label="Breadcrumb">
        <ol class="breadcrumb-list">
            <li><a href="<?php echo SITE_URL; ?>/index.php">Home</a></li>
            <li><span class="sep">›</span></li>
            <li class="current" aria-current="page">Order Success</li>
        </ol>
    </nav>
</div>
<?php

// Check if order ID is provided
if (!isset($_GET['id'])) {
    redirect('index.php');
}

$order_id = intval($_GET['id']);

// Get order details
// Load order (joins user for display)
$stmt = $pdo->prepare("SELECT o.*, u.name as customer_name FROM orders o JOIN users u ON o.user_id = u.id WHERE o.id = ?");
$stmt->execute([$order_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

// Verify that the order belongs to the current user (if not admin)
if (!isAdmin() && $order['user_id'] != $_SESSION['user_id']) {
    redirect('index.php');
}

// Build order items: prefer orders.items snapshot, otherwise fall back to order_items with support for accessory items
$order_items = [];
$raw = $order['items'] ?? '';
if (is_string($raw) && $raw !== '') {
    $decoded = json_decode($raw, true);
    if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
        // normalize snapshot shape to the view's expected shape
        foreach ($decoded as $d) {
            $entry = [
                'product_name' => $d['name'] ?? ('Item #' . ($d['id'] ?? '')),
                'product_image' => $d['image'] ?? '',
                'price' => $d['price'] ?? 0,
                'quantity' => $d['quantity'] ?? ($d['qty'] ?? 0)
            ];
            if (isset($d['original_price'])) $entry['original_price'] = $d['original_price'];
            if (isset($d['savings'])) $entry['savings'] = $d['savings'];
            if (!empty($d['components'])) $entry['components'] = $d['components'];
            $order_items[] = $entry;
        }
    }
}

if (empty($order_items)) {
    // fallback: query order_items and fetch names/images from products or accessory_products
    $stmtItems = $pdo->prepare("SELECT oi.quantity AS quantity, oi.price AS price, oi.item_type AS item_type, oi.item_id AS item_id FROM order_items oi WHERE oi.order_id = ?");
    $stmtItems->execute([$order_id]);
    $rows = $stmtItems->fetchAll(PDO::FETCH_ASSOC);
    $productIds = [];
    $accessoryIds = [];
    foreach ($rows as $r) {
        if (($r['item_type'] ?? 'product') === 'accessory') $accessoryIds[] = (int)$r['item_id']; else $productIds[] = (int)$r['item_id'];
    }
    $productMap = [];
    $accessoryMap = [];
    if (!empty($productIds)) {
        $ph = implode(',', array_fill(0, count($productIds), '?'));
        $s = $pdo->prepare("SELECT id, name, image FROM products WHERE id IN ($ph)");
        $s->execute($productIds);
        foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $pr) $productMap[(int)$pr['id']] = $pr;
    }
    if (!empty($accessoryIds)) {
        $ph = implode(',', array_fill(0, count($accessoryIds), '?'));
        $s = $pdo->prepare("SELECT id, name, image FROM accessory_products WHERE id IN ($ph)");
        $s->execute($accessoryIds);
        foreach ($s->fetchAll(PDO::FETCH_ASSOC) as $pr) $accessoryMap[(int)$pr['id']] = $pr;
    }
    foreach ($rows as $r) {
        if (($r['item_type'] ?? 'product') === 'accessory') {
            $name = $accessoryMap[(int)$r['item_id']]['name'] ?? ('Accessory #' . $r['item_id']);
            $img = $accessoryMap[(int)$r['item_id']]['image'] ?? '';
        } else {
            $name = $productMap[(int)$r['item_id']]['name'] ?? ('Product #' . $r['item_id']);
            $img = $productMap[(int)$r['item_id']]['image'] ?? '';
        }
        $order_items[] = [
            'product_name' => $name,
            'product_image' => $img,
            'price' => (float)($r['price'] ?? 0),
            'quantity' => (int)($r['quantity'] ?? 0)
        ];
    }
}
?>

<div class="order-success-container">
    <div style="text-align: center; padding: 40px 20px; background-color: var(--card-bg); border-radius: 8px; margin-bottom: 30px;">
        <div style="font-size: 4rem; color: var(--success); margin-bottom: 20px;">
            <i class="fas fa-check-circle"></i>
        </div>
        <h1>Order Placed Successfully!</h1>
        <p>Thank you for your order. Your order details are shown below.</p>
        <p>Order ID: <strong>#<?php echo $order_id; ?></strong></p>

        <div style="margin-top: 30px;">
            <a href="products.php" class="btn" style="margin-right: 10px;">Continue Shopping</a>
            <a href="profile.php" class="btn">View Order History</a>
        </div>
    </div>

    <!-- Order Details -->
    <div class="order-details">
        <h2 class="section-title">Order Details</h2>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 30px; margin-bottom: 30px;">
            <!-- Order Summary -->
            <div style="background-color: var(--card-bg); padding: 20px; border-radius: 8px;">
                <h3>Order Information</h3>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-top: 15px;">
                    <div><strong>Order ID:</strong></div>
                    <div>#<?php echo $order_id; ?></div>

                    <div><strong>Order Date:</strong></div>
                    <div><?php echo date('F j, Y, g:i a', strtotime($order['created_at'])); ?></div>

                    <div><strong>Order Status:</strong></div>
                    <div>
                        <span style="padding: 4px 8px; border-radius: 4px; background-color:
                            <?php
                            switch($order['status']) {
                                case 'pending': echo 'var(--warning);'; break;
                                case 'processing': echo 'var(--info);'; break;
                                case 'shipped': echo 'var(--primary);'; break;
                                case 'delivered': echo 'var(--success);'; break;
                                case 'cancelled': echo 'var(--danger);'; break;
                                default: echo 'var(--gray);';
                            }
                            ?>
                        "><?php echo ucfirst($order['status']); ?></span>
                    </div>

                    <div><strong>Payment Method:</strong></div>
                    <div><?php echo strtoupper($order['payment_method']); ?></div>

                    <div><strong>Payment Status:</strong></div>
                    <div>
                        <span style="padding: 4px 8px; border-radius: 4px; background-color:
                            <?php
                            switch($order['payment_status']) {
                                case 'pending': echo 'var(--warning);'; break;
                                case 'completed': echo 'var(--success);'; break;
                                case 'failed': echo 'var(--danger);'; break;
                                default: echo 'var(--gray);';
                            }
                            ?>
                        "><?php echo ucfirst($order['payment_status']); ?></span>
                    </div>
                </div>
            </div>

            <!-- Shipping Address -->
            <div style="background-color: var(--card-bg); padding: 20px; border-radius: 8px;">
                <h3>Shipping Address</h3>
                <p style="margin-top: 15px; white-space: pre-wrap;"><?php echo htmlspecialchars($order['shipping_address']); ?></p>
            </div>
        </div>

        <!-- Order Items -->
        <h3>Order Items</h3>
        <table style="width: 100%; border-collapse: collapse; background-color: var(--card-bg); border-radius: 8px; overflow: hidden; margin-bottom: 30px;">
            <thead>
                <tr style="background-color: var(--primary); color: white;">
                    <th style="padding: 12px; text-align: left;">Product</th>
                    <th style="padding: 12px; text-align: center;">Price</th>
                    <th style="padding: 12px; text-align: center;">Quantity</th>
                    <th style="padding: 12px; text-align: right;">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($order_items as $item): ?>
                <tr style="border-bottom: 1px solid var(--border-color);">
                    <td style="padding: 12px;">
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <img src="<?php echo SITE_URL; ?>/assets/images/products/<?php echo htmlspecialchars($item['product_image']); ?>" alt="<?php echo htmlspecialchars($item['product_name']); ?>" style="width: 60px; height: 60px; object-fit: cover; border-radius: 4px;">
                            <div>
                                <h4><?php echo htmlspecialchars($item['product_name']); ?></h4>
                            </div>
                        </div>
                    </td>
                    <td style="padding: 12px; text-align: center;">
                        <?php if (isset($item['original_price']) && floatval($item['original_price']) > floatval($item['price'])): ?>
                            <div style="font-size:0.9rem; color:var(--muted); text-decoration:line-through;"><?php echo formatPrice($item['original_price']); ?></div>
                            <div style="font-weight:bold; margin-top:4px;"><?php echo formatPrice($item['price']); ?></div>
                        <?php else: ?>
                            <?php echo formatPrice($item['price']); ?>
                        <?php endif; ?>
                        <?php if (!empty($item['savings']) && $item['savings'] > 0): ?>
                            <div style="color:var(--success); font-size:0.9rem; margin-top:6px;">You saved <?php echo formatPrice($item['savings']); ?></div>
                        <?php endif; ?>
                    </td>
                    <td style="padding: 12px; text-align: center;"><?php echo $item['quantity']; ?></td>
                    <td style="padding: 12px; text-align: right;"><?php echo formatPrice($item['price'] * $item['quantity']); ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <td colspan="3" style="padding: 12px; text-align: right; font-weight: bold;">Total:</td>
                    <td style="padding: 12px; text-align: right; font-weight: bold;"><?php echo formatPrice($order['total']); ?></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>

