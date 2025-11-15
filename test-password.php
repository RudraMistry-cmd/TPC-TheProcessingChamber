<?php
require 'includes/config.php';
$stmt = $pdo->query('SELECT id, email, password FROM users WHERE role = "admin" LIMIT 1');
$user = $stmt->fetch();
if ($user) {
    echo "Admin User Found:\n";
    echo "ID: " . $user['id'] . "\n";
    echo "Email: " . $user['email'] . "\n";
    echo "Password Hash: " . $user['password'] . "\n\n";
    echo "Testing password_verify:\n";
    echo "Admin@123: " . (password_verify('Admin@123', $user['password']) ? 'MATCH ✓' : 'NO MATCH ✗') . "\n";
} else {
    echo 'No admin user found';
}
?>
