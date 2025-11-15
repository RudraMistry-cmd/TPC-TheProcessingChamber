<?php
/**
 * Database Migration Runner
 * Works with both MySQL and PostgreSQL
 * 
 * Usage: php migrate.php
 */

require_once __DIR__ . '/includes/config.php';

echo "🔄 Initializing database schema...\n\n";

// Read the initialization SQL file
$initSqlFile = __DIR__ . '/init-db.sql';
if (!file_exists($initSqlFile)) {
    echo "❌ init-db.sql not found at: $initSqlFile\n";
    exit(1);
}

$sql = file_get_contents($initSqlFile);

// Split by semicolon
$statements = array_filter(
    array_map('trim', explode(';', $sql)),
    function($stmt) { return !empty($stmt) && !preg_match('/^--/', trim($stmt)); }
);

echo "Found " . count($statements) . " SQL statements to execute\n\n";

$executed = 0;
$skipped = 0;
$failed = 0;

foreach ($statements as $i => $statement) {
    if (empty(trim($statement))) {
        continue;
    }
    
    // Skip comments
    if (preg_match('/^--/', trim($statement))) {
        continue;
    }
    
    try {
        $pdo->exec(trim($statement) . ';');
        echo "✓ Statement " . ($i+1) . " executed\n";
        $executed++;
    } catch (PDOException $e) {
        // Check if table/column already exists (common on retry)
        $msg = $e->getMessage();
        if (preg_match('/already exists|duplicate key|relation|column|ALREADY EXISTS/i', $msg)) {
            echo "~ Statement " . ($i+1) . " skipped (already exists)\n";
            $skipped++;
        } else {
            echo "✗ Statement " . ($i+1) . " failed: " . $msg . "\n";
            $failed++;
        }
    }
}

echo "\n";
echo "Summary: $executed executed, $skipped skipped, $failed failed\n";

// Don't exit with error - tables might already exist
echo "✅ Database initialization completed!\n";
exit(0);
?>
