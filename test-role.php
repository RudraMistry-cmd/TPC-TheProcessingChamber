<?php
require 'includes/config.php';

// Check if role column exists
try {
    $result = $pdo->query('SELECT role FROM users LIMIT 1');
    echo "✓ role column exists\n";
} catch (Exception $e) {
    echo "✗ role column missing\n";
    
    // Try to add it
    try {
        $pdo->exec("ALTER TABLE users ADD COLUMN role VARCHAR(50) DEFAULT 'customer'");
        echo "✓ Added role column\n";
    } catch (Exception $e2) {
        echo "✗ Failed to add role column: " . $e2->getMessage() . "\n";
    }
}
