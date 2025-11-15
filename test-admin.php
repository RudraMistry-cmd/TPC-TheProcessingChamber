<?php
require 'includes/config.php';

echo "Testing admin user...\n";

// Check if role column exists
try {
    $stmt = $pdo->prepare('SELECT * FROM users WHERE role = ? LIMIT 1');
    $stmt->execute(['admin']);
    $admin = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($admin) {
        echo "✓ Admin found: " . $admin['email'] . "\n";
        echo "  Name: " . $admin['name'] . "\n";
        echo "  Role: " . $admin['role'] . "\n";
    } else {
        echo "✗ No admin user found\n";
    }
} catch (PDOException $e) {
    echo "✗ Error: " . $e->getMessage() . "\n";
}

// Check all users
echo "\nAll users:\n";
$stmt = $pdo->prepare('SELECT id, name, email, role FROM users');
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);
foreach ($users as $u) {
    echo "  - " . $u['email'] . " (role: " . ($u['role'] ?? 'NULL') . ")\n";
}
