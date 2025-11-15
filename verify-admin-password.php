<?php
require 'includes/config.php';

$stmt = $pdo->prepare('SELECT id, email, password FROM users WHERE id = 7');
$stmt->execute();
$user = $stmt->fetch();

if ($user) {
    echo "User: " . $user['email'] . "\n";
    echo "Password Hash: " . $user['password'] . "\n\n";
    
    $password = 'Admin@123';
    $match = password_verify($password, $user['password']);
    echo "Testing 'Admin@123': " . ($match ? '✓ MATCH' : '✗ NO MATCH') . "\n";
    
    if (!$match) {
        echo "\nUpdating password...\n";
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $updateStmt = $pdo->prepare("UPDATE users SET password = ? WHERE id = 7");
        $updateStmt->execute([$hash]);
        echo "Password updated!\n";
        
        // Verify again
        $verify = $pdo->prepare('SELECT password FROM users WHERE id = 7');
        $verify->execute();
        $newUser = $verify->fetch();
        echo "New verification: " . (password_verify($password, $newUser['password']) ? '✓ MATCH' : '✗ FAIL') . "\n";
    }
}
?>
