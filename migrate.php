<?php
/**
 * Database Migration Runner
 * Works with both MySQL and PostgreSQL
 * 
 * Usage: php migrate.php
 */

require_once __DIR__ . '/includes/config.php';

// Get all migration files
$migrationsDir = __DIR__ . '/migrations';
$migrations = glob($migrationsDir . '/*.sql');
sort($migrations);

if (empty($migrations)) {
    echo "No migrations found.\n";
    exit(0);
}

echo "Running database migrations...\n\n";

$executed = 0;
$failed = 0;

foreach ($migrations as $migrationFile) {
    $migrationName = basename($migrationFile);
    $sql = file_get_contents($migrationFile);
    
    // Skip empty files
    if (empty(trim($sql))) {
        continue;
    }
    
    try {
        // Split SQL by semicolon for multiple statements
        $statements = array_filter(
            array_map('trim', explode(';', $sql)),
            function($stmt) { return !empty($stmt); }
        );
        
        foreach ($statements as $statement) {
            if (!empty(trim($statement))) {
                $pdo->exec($statement . ';');
            }
        }
        
        echo "✓ $migrationName\n";
        $executed++;
    } catch (PDOException $e) {
        // Check if table already exists (common on retry)
        if (strpos($e->getMessage(), 'already exists') !== false ||
            strpos($e->getMessage(), 'duplicate key') !== false ||
            strpos($e->getMessage(), 'ALREADY EXISTS') !== false) {
            echo "~ $migrationName (already applied)\n";
            $executed++;
        } else {
            echo "✗ $migrationName\n";
            echo "  Error: " . $e->getMessage() . "\n";
            $failed++;
        }
    }
}

echo "\n";
echo "Summary: $executed executed, $failed failed\n";

if ($failed > 0) {
    exit(1);
}

echo "Migrations completed successfully!\n";
exit(0);
?>
