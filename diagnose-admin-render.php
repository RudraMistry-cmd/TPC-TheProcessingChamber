<?php
/**
 * diagnose-admin-render.php
 * Check what's actually in Render's database
 * Access: https://tpc-theprocessingchamber.onrender.com/diagnose-admin-render.php?token=DIAG_TOKEN
 */

$token = $_GET['token'] ?? '';
if ($token !== md5('DIAGNOSE_ADMIN_RENDER')) {
    http_response_code(403);
    die('Unauthorized');
}

require_once 'includes/config.php';

try {
    // Check all users
    $stmt = $pdo->query('SELECT id, name, email, role, password FROM users ORDER BY id');
    $users = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo "Total Users: " . count($users) . "\n\n";
    
    foreach ($users as $user) {
        echo "ID: " . $user['id'] . "\n";
        echo "Name: " . $user['name'] . "\n";
        echo "Email: " . $user['email'] . "\n";
        echo "Role: " . $user['role'] . "\n";
        echo "Password Hash: " . substr($user['password'], 0, 20) . "...\n";
        
        // Test password
        $testPass = 'Admin@123';
        $match = password_verify($testPass, $user['password']);
        echo "Password 'Admin@123' match: " . ($match ? '✓ YES' : '✗ NO') . "\n";
        echo "---\n\n";
    }
    
} catch (Exception $e) {
    echo "Error: " . $e->getMessage();
}
?>
