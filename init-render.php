<?php
/**
 * Render-specific initialization script
 * This runs seeding on Render automatically
 * Call once with: https://your-render-domain.onrender.com/init-render.php?token=ADMIN@123
 */

// Simple security: require token parameter
$expectedToken = md5('ADMIN@123_rendering_authorization');
$providedToken = $_GET['token'] ?? '';

if ($providedToken !== $expectedToken) {
    http_response_code(403);
    die('Unauthorized. Provide valid token: ?token=' . urlencode($expectedToken));
}

// Load database config
require_once 'includes/config.php';

// Check if already seeded (look for known products)
try {
    $check = $pdo->query('SELECT COUNT(*) as count FROM products WHERE name LIKE "%Intel%"');
    $result = $check->fetch();
    if ($result['count'] > 0) {
        die("✅ Database already seeded with " . $result['count'] . " products. No action needed.\n");
    }
} catch (Throwable $e) {
    // Tables may not exist yet, proceed with seeding
}

// Include and run seeding
ob_start();
include 'seed-database.php';
$output = ob_get_clean();

header('Content-Type: text/plain; charset=utf-8');
echo $output;
echo "\n\n✅ Initialization complete! You can now:\n";
echo "   1. Visit: https://tpc-theprocessingchamber.onrender.com/\n";
echo "   2. Login to admin: https://tpc-theprocessingchamber.onrender.com/admin/login.php\n";
echo "   3. Credentials: admin@processingchamber.com / Admin@123\n";
?>
