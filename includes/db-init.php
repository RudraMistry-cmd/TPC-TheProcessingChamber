<?php
/**
 * Database initialization helper
 * Runs migrations silently without outputting to the page
 */

function ensureDatabaseReady() {
    global $pdo;
    static $checked = false;
    
    if ($checked) return true;
    $checked = true;
    
    try {
        // Test basic connectivity
        $pdo->query('SELECT 1 FROM users LIMIT 1');
        return true;
    } catch (Throwable $e) {
        // Tables don't exist, run migrations
        try {
            $initSqlFile = __DIR__ . '/../init-db.sql';
            if (!file_exists($initSqlFile)) {
                error_log('init-db.sql not found');
                return false;
            }
            
            $sql = file_get_contents($initSqlFile);
            
            // Remove comments and split by semicolon
            $lines = explode("\n", $sql);
            $cleanedSql = "";
            foreach ($lines as $line) {
                $trimmed = trim($line);
                if (empty($trimmed) || preg_match('/^--/', $trimmed)) {
                    continue;
                }
                $cleanedSql .= $line . "\n";
            }
            
            // Split by semicolon and execute
            $statements = array_filter(
                array_map('trim', explode(';', $cleanedSql)),
                function($stmt) { return !empty($stmt); }
            );
            
            $executed = 0;
            foreach ($statements as $statement) {
                $trimmedStmt = trim($statement);
                if (empty($trimmedStmt)) continue;
                
                try {
                    $pdo->exec($trimmedStmt);
                    $executed++;
                } catch (PDOException $ex) {
                    // Table already exists, that's ok
                    if (!preg_match('/already exists|duplicate key|relation|ALREADY EXISTS/i', $ex->getMessage())) {
                        error_log('SQL Error: ' . $ex->getMessage());
                    }
                }
            }
            
            error_log("Database initialized: $executed statements executed");
            return true;
            
        } catch (Throwable $ex) {
            error_log('Database initialization failed: ' . $ex->getMessage());
            return false;
        }
    }
}

// Call it to ensure database is ready
ensureDatabaseReady();
