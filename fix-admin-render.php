<?php
/**
 * fix-admin-render.php
 * Run this on Render to fix admin credentials
 * Access: https://tpc-theprocessingchamber.onrender.com/fix-admin-render.php?token=ADMIN_FIX_TOKEN
 */

$token = $_GET['token'] ?? '';
if ($token !== md5('ADMIN_FIX_RENDER_12345')) {
    http_response_code(403);
    die('Unauthorized');
}

require_once 'includes/config.php';

try {
    // Find admin user by role
    $stmt = $pdo->query('SELECT id, email FROM users WHERE role = \'admin\' ORDER BY id LIMIT 1');
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$admin) {
        die("No admin user found");
    }
    
    $adminPassword = 'Admin@123';
    $adminHash = password_hash($adminPassword, PASSWORD_DEFAULT);
    $adminEmail = 'admin@processingchamber.com';
    
    // Update the admin user
    $updateStmt = $pdo->prepare("
        UPDATE users 
        SET email = ?, password = ?, name = ? 
        WHERE id = ?
    ");
    $updateStmt->execute([$adminEmail, $adminHash, 'Administrator', $admin['id']]);
    
    echo "✅ Admin credentials updated on Render!\n\n";
    echo "📋 Login Credentials:\n";
    echo "   Email: " . $adminEmail . "\n";
    echo "   Password: " . $adminPassword . "\n";
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
