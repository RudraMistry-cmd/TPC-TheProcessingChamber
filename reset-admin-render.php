<?php
/**
 * reset-admin-render.php
 * FORCE reset admin credentials on Render
 * Access: https://tpc-theprocessingchamber.onrender.com/reset-admin-render.php?token=RESET_TOKEN&action=reset
 */

$token = $_GET['token'] ?? '';
$action = $_GET['action'] ?? '';

if ($token !== md5('RESET_ADMIN_RENDER_NOW') || $action !== 'reset') {
    http_response_code(403);
    die('Unauthorized');
}

require_once 'includes/config.php';

try {
    $adminEmail = 'admin@processingchamber.com';
    $adminPassword = 'Admin@123';
    $adminHash = password_hash($adminPassword, PASSWORD_DEFAULT);
    
    // Delete all admin users
    $pdo->exec("DELETE FROM users WHERE role = 'admin'");
    echo "✓ Deleted old admin users\n";
    
    // Insert new admin
    $stmt = $pdo->prepare("
        INSERT INTO users (name, email, password, role, created_at) 
        VALUES (?, ?, ?, ?, NOW())
    ");
    $stmt->execute(['Administrator', $adminEmail, $adminHash, 'admin']);
    echo "✓ Created new admin user\n\n";
    
    // Verify
    $verify = $pdo->prepare("SELECT id, email, password FROM users WHERE role = 'admin'");
    $verify->execute();
    $admin = $verify->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        $testPass = password_verify($adminPassword, $admin['password']);
        echo "📋 Admin Credentials Set:\n";
        echo "   Email: " . $admin['email'] . "\n";
        echo "   Password: " . $adminPassword . "\n";
        echo "   Password Valid: " . ($testPass ? '✓ YES' : '✗ NO') . "\n";
    }
    
} catch (Exception $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
