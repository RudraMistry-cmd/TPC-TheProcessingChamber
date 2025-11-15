<?php
require 'includes/config.php';

echo "Adding missing columns...\n";

$alterations = [
    "ALTER TABLE products ADD COLUMN image_url VARCHAR(255)",
    "ALTER TABLE accessory_products ADD COLUMN image_url VARCHAR(255)",
];

foreach ($alterations as $sql) {
    try {
        $pdo->exec($sql);
        echo "✓ " . substr($sql, 0, 50) . "...\n";
    } catch (Exception $e) {
        if (strpos($e->getMessage(), 'Duplicate') !== false || strpos($e->getMessage(), 'already') !== false) {
            echo "~ Column already exists\n";
        } else {
            echo "Error: " . $e->getMessage() . "\n";
        }
    }
}

echo "Done!\n";
