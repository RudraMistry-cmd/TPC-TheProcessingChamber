<?php
require 'includes/config.php';

// Check if featured column exists
try {
    $result = $pdo->query('SELECT featured FROM products LIMIT 1');
    echo "✓ featured column exists in products table\n";
} catch (PDOException $e) {
    echo "✗ featured column missing: " . $e->getMessage() . "\n";
    
    // Try to add it
    try {
        $pdo->exec("ALTER TABLE products ADD COLUMN featured INT DEFAULT 0");
        echo "✓ Added featured column\n";
    } catch (PDOException $e2) {
        if (strpos($e2->getMessage(), 'already exists') !== false || strpos($e2->getMessage(), 'Duplicate') !== false) {
            echo "~ featured column already exists\n";
        } else {
            echo "✗ Failed to add featured column: " . $e2->getMessage() . "\n";
        }
    }
}

echo "\nAll products:\n";
$result = $pdo->query('SELECT COUNT(*) as cnt FROM products');
$row = $result->fetch(PDO::FETCH_ASSOC);
echo "Total products: " . $row['cnt'] . "\n";
