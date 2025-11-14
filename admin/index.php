<?php
/**
 * admin/index.php
 *
 * Admin dashboard. Prepares lightweight statistics and recent items for the
 * admin UI. Heavy data processing and reports should live in
 * `admin/includes/admin-functions.php`.
 */

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/auth.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/includes/admin-functions.php';

// Redirect if not admin
if (!isAdmin()) {
    redirect('admin/login.php');
}

// Get basic dashboard data using helpers when possible
$today_orders = $pdo->query("SELECT COUNT(*) as total FROM orders WHERE DATE(created_at) = CURDATE()")->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
$today_revenue = $pdo->query("SELECT SUM(total) as total FROM orders WHERE DATE(created_at) = CURDATE()")->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
$low_stock = $pdo->query("SELECT COUNT(*) as total FROM products WHERE stock < 5")->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;
$total_users = $pdo->query("SELECT COUNT(*) as total FROM users")->fetch(PDO::FETCH_ASSOC)['total'] ?? 0;

// Get recent orders and low stock products using admin helpers
$recent_orders = getRecentOrders(5);
$low_stock_products = getLowStockProducts(5);

// Total revenue (completed payments)
$total_revenue = $pdo->query("SELECT SUM(total) as total_revenue FROM orders WHERE payment_status = 'completed'")->fetch(PDO::FETCH_ASSOC)['total_revenue'] ?? 0;

// Sales data for last 30 days (uses admin helper)
$sales_data = getSalesData(30);

// Render the admin view using the existing admin header/footer templates
require_once __DIR__ . '/includes/admin-header.php';

?>

    <!-- Breadcrumb -->
    <div class="breadcrumb">
        <nav aria-label="Breadcrumb">
            <ol class="breadcrumb-list">
                <li><a href="<?php echo SITE_URL; ?>/index.php">Home</a></li>
                <li><span class="sep">›</span></li>
                <li class="current" aria-current="page">Admin Dashboard</li>
            </ol>
        </nav>
    </div>

        <!-- Stats Cards -->
        <div class="stats-grid" style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px;">
            <div class="stat-card" style="background: linear-gradient(135deg, var(--primary), var(--secondary)); color: white; padding: 20px; border-radius: 8px;">
                <h3>Today's Orders</h3>
                <p style="font-size: 2rem; font-weight: bold;"><?php echo $today_orders; ?></p>
            </div>

            <div class="stat-card" style="background: linear-gradient(135deg, var(--success), var(--info)); color: white; padding: 20px; border-radius: 8px;">
                <h3>Today's Revenue</h3>
                <p style="font-size: 2rem; font-weight: bold;">₹<?php echo number_format($today_revenue, 2); ?></p>
            </div>

            <div class="stat-card" style="background: linear-gradient(135deg, var(--warning), var(--accent)); color: white; padding: 20px; border-radius: 8px;">
                <h3>Low Stock Items</h3>
                <p style="font-size: 2rem; font-weight: bold;"><?php echo $low_stock; ?></p>
            </div>

            <div class="stat-card" style="background: linear-gradient(135deg, var(--info), var(--primary)); color: white; padding: 20px; border-radius: 8px;">
                <h3>Total Users</h3>
                <p style="font-size: 2rem; font-weight: bold;"><?php echo $total_users; ?></p>
            </div>
        </div>

        <!-- Revenue Summary -->
        <div style="display:flex; gap:20px; align-items:center; margin-bottom: 30px;">
            <div style="flex:1; background: linear-gradient(135deg, #0f172a, #0b1220); color: white; padding: 18px; border-radius:8px;">
                <h3>Total Revenue (completed)</h3>
                <p style="font-size:2rem; font-weight:bold;">₹<?php echo number_format($total_revenue,2); ?></p>
            </div>

            <div style="flex:2; background: var(--card-bg); padding: 12px; border-radius:8px;">
                <h3>Sales (last 30 days)</h3>
                <?php
                // Simple inline sparkline using SVG
                $values = array_values($sales_data);
                $max = max($values) ?: 1;
                $w = 600; $h = 120; $pts = [];
                foreach ($values as $i => $v) {
                    $x = ($i / max(1, count($values)-1)) * $w;
                    $y = $h - ($v / $max) * $h;
                    $pts[] = "$x,$y";
                }
                ?>
                <svg width="100%" viewBox="0 0 <?php echo $w; ?> <?php echo $h; ?>" preserveAspectRatio="none" style="height:120px;">
                    <polyline points="<?php echo implode(' ', $pts); ?>" fill="none" stroke="var(--primary)" stroke-width="2" />
                </svg>
            </div>
        </div>

        <!-- Low Stock Alert -->
        <?php if (count($low_stock_products) > 0): ?>
        <div class="section" style="margin-bottom: 30px;">
            <h2 class="section-title">Low Stock Alert</h2>
            <div class="products-grid">
                <?php foreach ($low_stock_products as $product): ?>
                <div class="product-card">
                    <div class="product-img">
                        <img src="../assets/images/products/<?php echo htmlspecialchars($product['image']); ?>" alt="<?php echo htmlspecialchars($product['name']); ?>">
                    </div>
                    <div class="product-info">
                        <h3 class="product-title"><?php echo htmlspecialchars($product['name']); ?></h3>
                        <div class="product-price" style="color: var(--danger);">Stock: <?php echo $product['stock']; ?></div>
                        <div class="product-actions">
                            <a href="inventory.php?action=edit&id=<?php echo $product['id']; ?>" class="btn">Restock</a>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Recent Orders -->
        <div class="section">
            <h2 class="section-title">Recent Orders</h2>
            <table style="width: 100%; border-collapse: collapse; background-color: var(--card-bg); border-radius: 8px; overflow: hidden;">
                <thead>
                    <tr style="background-color: var(--primary); color: white;">
                        <th style="padding: 12px; text-align: left;">Order ID</th>
                        <th style="padding: 12px; text-align: left;">Customer</th>
                        <th style="padding: 12px; text-align: left;">Amount</th>
                        <th style="padding: 12px; text-align: left;">Status</th>
                        <th style="padding: 12px; text-align: left;">Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($recent_orders) > 0): ?>
                        <?php foreach ($recent_orders as $order): ?>
                        <tr style="border-bottom: 1px solid var(--border-color);">
                            <td style="padding: 12px;">#<?php echo $order['id']; ?></td>
                            <td style="padding: 12px;"><?php echo htmlspecialchars($order['customer_name']); ?></td>
                            <td style="padding: 12px;">₹<?php echo number_format($order['total'], 2); ?></td>
                            <td style="padding: 12px;">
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
                            </td>
                            <td style="padding: 12px;"><?php echo date('M j, Y', strtotime($order['created_at'])); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" style="padding: 20px; text-align: center;">No recent orders</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </main>

    <script src="../assets/js/script.js"></script>
<?php require_once __DIR__ . '/includes/admin-footer.php'; ?>

</body>
</html>

