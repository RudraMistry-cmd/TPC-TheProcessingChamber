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
        // Test basic connectivity and check if all columns exist
        $result = $pdo->query('SELECT featured FROM products LIMIT 1');
        $result = $pdo->query('SELECT role FROM users LIMIT 1');
        return true;
    } catch (Throwable $e) {
        // Either table doesn't exist or column missing
        $errorMsg = $e->getMessage();
        
        // Run full initialization if tables missing
        if (preg_match('/relation.*does not exist|no such table|Table.*doesn.t exist/i', $errorMsg)) {
            return initializeTables();
        }
        
        // If any column missing, run alterations
        if (preg_match('/Unknown column|column.*does not exist|does not exist/i', $errorMsg)) {
            return alterTables();
        }
        
        return true;
    }
}

function initializeTables() {
    global $pdo;
    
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

function alterTables() {
    global $pdo;
    
    try {
        // Add missing columns if they don't exist
        $alterations = [
            "ALTER TABLE products ADD COLUMN featured INT DEFAULT 0",
            "ALTER TABLE users ADD COLUMN role VARCHAR(50) DEFAULT 'customer'",
        ];
        
        foreach ($alterations as $alteration) {
            try {
                $pdo->exec($alteration);
                error_log("Alteration executed: $alteration");
            } catch (PDOException $ex) {
                // Column already exists is fine
                if (!preg_match('/already exists|Duplicate|duplicate|ALREADY EXISTS|column.*exists/i', $ex->getMessage())) {
                    error_log('Alteration Error: ' . $ex->getMessage());
                }
            }
        }
        
        return true;
        
    } catch (Throwable $ex) {
        error_log('Table alteration failed: ' . $ex->getMessage());
        return false;
    }
}

// Call it to ensure database is ready
ensureDatabaseReady();

