<?php
require 'includes/config.php';

// Update the admin user to have the correct email and password
$adminPassword = 'Admin@123';
$adminHash = password_hash($adminPassword, PASSWORD_DEFAULT);
$adminEmail = 'admin@processingchamber.com';

try {
    // Get existing admin
    $stmt = $pdo->query('SELECT id FROM users WHERE role = "admin" LIMIT 1');
    $admin = $stmt->fetch();
    
    if ($admin) {
        // Update existing admin
        $updateStmt = $pdo->prepare("
            UPDATE users 
            SET email = ?, password = ?, name = ? 
            WHERE id = ? AND role = 'admin'
        ");
        $updateStmt->execute([$adminEmail, $adminHash, 'Administrator', $admin['id']]);
        echo "✅ Admin credentials updated successfully!\n\n";
    } else {
        // Create new admin if none exists
        $insertStmt = $pdo->prepare("
            INSERT INTO users (name, email, password, role, created_at) 
            VALUES (?, ?, ?, ?, NOW())
        ");
        $insertStmt->execute(['Administrator', $adminEmail, $adminHash, 'admin']);
        echo "✅ Admin user created successfully!\n\n";
    }
    
    // Verify
    $verify = $pdo->prepare("SELECT email, id FROM users WHERE role = 'admin' LIMIT 1");
    $verify->execute();
    $adminUser = $verify->fetch();
    
    echo "📋 Admin Credentials:\n";
    echo "   Email: " . $adminUser['email'] . "\n";
    echo "   Password: Admin@123\n";
    echo "   ID: " . $adminUser['id'] . "\n";
    
} catch (PDOException $e) {
    echo "❌ Error: " . $e->getMessage();
}
?>
