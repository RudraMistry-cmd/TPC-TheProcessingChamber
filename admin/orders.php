<?php
/**
 * admin/orders.php
 *
 * Admin page to list and manage orders. Provides filters, status updates and
 * a simple POST handler for updating order status/payment status with a
 * POST-Redirect-GET pattern to surface flash messages.
 */
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';

if (!isAdmin()) redirect('../index.php');

$page_title = 'Manage Orders';
require_once __DIR__ . '/includes/admin-header.php';

// Handle updates (use POST-Redirect-GET with a session flash so user sees a prompt)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $order_id = intval($_POST['order_id'] ?? 0);
    $status = $_POST['status'] ?? '';
    $payment_status = $_POST['payment_status'] ?? '';
    $stmt = $pdo->prepare('UPDATE orders SET status = ?, payment_status = ? WHERE id = ?');
    $stmt->execute([$status, $payment_status, $order_id]);

    // store flash message in session and redirect back to the listing (preserve query string)
    $_SESSION['flash_success'] = 'Order status updated successfully!';
    $redirect = 'orders.php' . (!empty($_SERVER['QUERY_STRING']) ? ('?' . $_SERVER['QUERY_STRING']) : '');
    header('Location: ' . $redirect);
    exit;
}

$status_filter = $_GET['status'] ?? '';
$payment_filter = $_GET['payment_status'] ?? '';

$query = 'SELECT o.*, u.name as customer_name FROM orders o JOIN users u ON o.user_id = u.id WHERE 1=1';
$params = [];
if (!empty($status_filter)) { $query .= ' AND o.status = ?'; $params[] = $status_filter; }
if (!empty($payment_filter)) { $query .= ' AND o.payment_status = ?'; $params[] = $payment_filter; }
$query .= ' ORDER BY o.created_at DESC';

try {
    $stmt = $pdo->prepare($query);
    $stmt->execute($params);
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
} catch (Exception $e) {
    $orders = [];
    $load_error = 'Failed to load orders.';
}
?>

<div class="breadcrumb">
    <nav aria-label="Breadcrumb">
        <ol class="breadcrumb-list">
            <li><a href="<?php echo SITE_URL; ?>/admin/index.php">Admin</a></li>
            <li><span class="sep">›</span></li>
            <li class="current" aria-current="page">Orders</li>
        </ol>
    </nav>
</div>

<?php if (!empty($_SESSION['flash_success'])): ?>
    <div class="alert alert-success"><?php echo htmlspecialchars($_SESSION['flash_success']); ?></div>
    <?php unset($_SESSION['flash_success']); ?>
<?php endif; ?>
<?php if (isset($load_error)): ?><div class="alert alert-danger"><?php echo htmlspecialchars($load_error); ?></div><?php endif; ?>

<div class="filters" style="background-color: var(--card-bg); padding: 20px; border-radius: 8px; margin-bottom: 20px;">
    <h3>Filter Orders</h3>
    <form method="GET" action="">
        <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 15px;">
            <div class="form-group">
                <label for="status">Order Status</label>
                <select id="status" name="status">
                    <option value="">All Statuses</option>
                    <option value="pending" <?php echo $status_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="processing" <?php echo $status_filter === 'processing' ? 'selected' : ''; ?>>Processing</option>
                    <option value="shipped" <?php echo $status_filter === 'shipped' ? 'selected' : ''; ?>>Shipped</option>
                    <option value="delivered" <?php echo $status_filter === 'delivered' ? 'selected' : ''; ?>>Delivered</option>
                    <option value="cancelled" <?php echo $status_filter === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                </select>
            </div>
            <div class="form-group">
                <label for="payment_status">Payment Status</label>
                <select id="payment_status" name="payment_status">
                    <option value="">All Payment Statuses</option>
                    <option value="pending" <?php echo $payment_filter === 'pending' ? 'selected' : ''; ?>>Pending</option>
                    <option value="completed" <?php echo $payment_filter === 'completed' ? 'selected' : ''; ?>>Completed</option>
                    <option value="failed" <?php echo $payment_filter === 'failed' ? 'selected' : ''; ?>>Failed</option>
                </select>
            </div>
            <div class="form-group" style="display: flex; align-items: flex-end;">
                <button type="submit" class="btn" style="margin-right: 10px;">Apply Filters</button>
                <a href="orders.php" class="btn" style="background-color: var(--danger);">Clear Filters</a>
            </div>
        </div>
    </form>
</div>

<h2 class="section-title">All Orders</h2>

<table style="width: 100%; border-collapse: collapse; background-color: var(--card-bg); border-radius: 8px; overflow: hidden; margin-bottom: 30px;">
    <thead>
        <tr style="background-color: var(--primary); color: white;">
            <th style="padding: 12px; text-align: left;">Order ID</th>
            <th style="padding: 12px; text-align: left;">Customer</th>
            <th style="padding: 12px; text-align: right;">Amount</th>
            <th style="padding: 12px; text-align: left;">Payment Method</th>
            <th style="padding: 12px; text-align: left;">Order Status</th>
            <th style="padding: 12px; text-align: left;">Payment Status</th>
            <th style="padding: 12px; text-align: left;">Date</th>
            <th style="padding: 12px; text-align: center;">Actions</th>
        </tr>
    </thead>
    <tbody>
        <?php if (!empty($orders) && count($orders) > 0): ?>
            <?php foreach ($orders as $order): ?>
            <tr style="border-bottom: 1px solid var(--border-color);">
                <td style="padding: 12px;">#<?php echo (int)($order['id'] ?? 0); ?></td>
                <td style="padding: 12px;"><?php echo htmlspecialchars($order['customer_name'] ?? ''); ?></td>
                <td style="padding: 12px; text-align: right;">₹<?php echo number_format((float)($order['total'] ?? 0), 2); ?></td>
                <td style="padding: 12px;"><?php echo htmlspecialchars(strtoupper($order['payment_method'] ?? '')); ?></td>
                <td style="padding: 12px;"><span style="padding:4px 8px; border-radius:4px; background-color:<?php switch(($order['status'] ?? '')){case 'pending': echo 'var(--warning);'; break;case 'processing': echo 'var(--info);'; break;case 'shipped': echo 'var(--primary);'; break;case 'delivered': echo 'var(--success);'; break;case 'cancelled': echo 'var(--danger);'; break;case 'refunded': echo 'var(--secondary);'; break;default: echo 'var(--gray);';}?>"><?php echo ucfirst(htmlspecialchars($order['status'] ?? '')); ?></span></td>
                <td style="padding: 12px;"><span style="padding:4px 8px; border-radius:4px; background-color:<?php switch(($order['payment_status'] ?? '')){case 'pending': echo 'var(--warning);'; break;case 'completed': echo 'var(--success);'; break;case 'failed': echo 'var(--danger);'; break;default: echo 'var(--gray);';}?>"><?php echo ucfirst(htmlspecialchars($order['payment_status'] ?? '')); ?></span></td>
                <td style="padding: 12px;"><?php echo date('M j, Y', strtotime($order['created_at'] ?? 'now')); ?></td>
                <td style="padding: 12px; text-align: center;"><a href="order-details.php?id=<?php echo (int)($order['id'] ?? 0); ?>" style="color: var(--info); margin-right: 10px;"><i class="fas fa-eye"></i></a>
                <form method="POST" style="display:inline-block; vertical-align: middle; margin-left:8px;"><input type="hidden" name="update_status" value="1"><input type="hidden" name="order_id" value="<?php echo (int)($order['id'] ?? 0); ?>"><input type="hidden" name="status" value="<?php echo htmlspecialchars($order['status'] ?? ''); ?>"><select name="payment_status" onchange="this.form.submit()" style="padding:6px 8px; border-radius:6px; border:1px solid var(--border-color);"><option value="pending" <?php echo ($order['payment_status'] ?? '') === 'pending' ? 'selected' : ''; ?>>Pending</option><option value="completed" <?php echo ($order['payment_status'] ?? '') === 'completed' ? 'selected' : ''; ?>>Completed</option><option value="failed" <?php echo ($order['payment_status'] ?? '') === 'failed' ? 'selected' : ''; ?>>Failed</option></select></form></td>
            </tr>
            <?php endforeach; ?>
        <?php else: ?>
            <tr><td colspan="8" style="padding:20px; text-align:center;">No orders found</td></tr>
        <?php endif; ?>
    </tbody>
</table>

<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>

