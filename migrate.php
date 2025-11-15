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
    echo "❌ init-db.sql not found!\n";
    exit(1);
}

$sql = file_get_contents($initSqlFile);

// Split by semicolon
$statements = array_filter(
    array_map('trim', explode(';', $sql)),
    function($stmt) { return !empty($stmt); }
);

$executed = 0;
$skipped = 0;
$failed = 0;

foreach ($statements as $statement) {
    if (empty(trim($statement))) {
        continue;
    }
    
    try {
        $pdo->exec($statement . ';');
        echo "✓ Statement executed\n";
        $executed++;
    } catch (PDOException $e) {
        // Check if table/column already exists (common on retry)
        $msg = $e->getMessage();
        if (strpos($msg, 'already exists') !== false ||
            strpos($msg, 'duplicate key') !== false ||
            strpos($msg, 'ALREADY EXISTS') !== false ||
            strpos($msg, 'relation') !== false ||
            strpos($msg, 'column') !== false) {
            echo "~ Skipped (already exists)\n";
            $skipped++;
        } else {
            echo "✗ Error: " . $msg . "\n";
            $failed++;
        }
    }
}

echo "\n";
echo "Summary: $executed executed, $skipped skipped, $failed failed\n";

if ($failed > 0) {
    exit(1);
}

echo "✅ Database initialization completed!\n";
exit(0);
?>
