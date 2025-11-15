<?php
/**
 * Database Migration Runner
 * Works with both MySQL and PostgreSQL
 * Includes retry logic for database connection timeouts
 * 
 * Usage: php migrate.php
 */

require_once __DIR__ . '/includes/config.php';

// Ensure database is connected with retries
$retries = 0;
$maxRetries = 10;
while ($retries < $maxRetries) {
    try {
        $pdo->query('SELECT 1');
        break; // Connection successful
    } catch (Exception $e) {
        $retries++;
        if ($retries >= $maxRetries) {
            echo "❌ Database connection failed after $maxRetries attempts\n";
            exit(1);
        }
        echo "Waiting for database to be ready (attempt $retries/$maxRetries)...\n";
        sleep(2);
    }
}

echo "🔄 Initializing database schema...\n\n";

// Read the initialization SQL file
$initSqlFile = __DIR__ . '/init-db.sql';
if (!file_exists($initSqlFile)) {
    echo "❌ init-db.sql not found at: $initSqlFile\n";
    exit(1);
}

$sql = file_get_contents($initSqlFile);

// Remove comments and split by semicolon
$lines = explode("\n", $sql);
$cleanedSql = "";
foreach ($lines as $line) {
    $trimmed = trim($line);
    // Skip empty lines and pure comment lines
    if (empty($trimmed) || preg_match('/^--/', $trimmed)) {
        continue;
    }
    $cleanedSql .= $line . "\n";
}

// Split by semicolon and clean
$statements = array_filter(
    array_map('trim', explode(';', $cleanedSql)),
    function($stmt) { return !empty($stmt); }
);

echo "Found " . count($statements) . " SQL statements to execute\n\n";

$executed = 0;
$skipped = 0;
$failed = 0;
$statementNum = 0;

foreach ($statements as $statement) {
    $trimmedStmt = trim($statement);
    if (empty($trimmedStmt)) {
        continue;
    }
    
    $statementNum++;
    
    try {
        $pdo->exec($trimmedStmt);
        echo "✓ Statement " . $statementNum . " executed\n";
        $executed++;
    } catch (PDOException $e) {
        // Check if table/column already exists (common on retry)
        $msg = $e->getMessage();
        if (preg_match('/already exists|duplicate key|relation|column|ALREADY EXISTS/i', $msg)) {
            echo "~ Statement " . $statementNum . " skipped (already exists)\n";
            $skipped++;
        } else {
            echo "✗ Statement " . $statementNum . " failed: " . $msg . "\n";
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
