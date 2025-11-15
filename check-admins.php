<?php
require 'includes/config.php';

$stmt = $pdo->query('SELECT id, name, email, role FROM users WHERE role = "admin"');
$admins = $stmt->fetchAll();

echo "Admin Users Found: " . count($admins) . "\n\n";
foreach ($admins as $admin) {
    echo "ID: " . $admin['id'] . "\n";
    echo "Name: " . $admin['name'] . "\n";
    echo "Email: " . $admin['email'] . "\n";
    echo "---\n";
}
?>
