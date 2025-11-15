<?php
/**
 * Alter table migration - adds missing columns
 * This runs after init-db.sql to handle schema updates
 */

require_once __DIR__ . '/includes/config.php';

echo "🔄 Running table alterations...\n\n";

$alterations = [
    // Add featured column to products if it doesn't exist
    "ALTER TABLE products ADD COLUMN IF NOT EXISTS featured INT DEFAULT 0",
    // Add role column to users if it doesn't exist
    "ALTER TABLE users ADD COLUMN IF NOT EXISTS role VARCHAR(50) DEFAULT 'customer'",
];

$executed = 0;
$skipped = 0;
$failed = 0;

foreach ($alterations as $i => $statement) {
    if (empty(trim($statement))) continue;
    
    $statementNum = $i + 1;
    
    try {
        $pdo->exec($statement);
        echo "✓ Alteration $statementNum executed\n";
        $executed++;
    } catch (PDOException $e) {
        $msg = $e->getMessage();
        // Column already exists is fine
        if (preg_match('/already exists|Duplicate|duplicate|ALREADY EXISTS|column.*exists/i', $msg)) {
            echo "~ Alteration $statementNum skipped (already exists)\n";
            $skipped++;
        } else {
            echo "✗ Alteration $statementNum failed: " . $msg . "\n";
            $failed++;
        }
    } catch (Exception $e) {
        echo "✗ Alteration $statementNum failed: " . $e->getMessage() . "\n";
        $failed++;
    }
}

echo "\n";
echo "Summary: $executed executed, $skipped skipped, $failed failed\n";
echo "✅ Table alterations completed!\n";

// Don't exit - let the page continue loading
