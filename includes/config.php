<?php
/**
 * Application configuration
 *
 * This file centralizes environment and bootstrap logic for the site.
 * It is intentionally simple and procedural so developers can quickly
 * find and adjust database credentials, site constants and startup behavior.
 *
 * Notes for maintainers:
 * - This runs early on every page via `require_once` from headers.
 * - Keep debugging flags minimal in production.
 */

// -----------------------------
// PHP environment / debugging
// -----------------------------
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

// Ensure session is available to all pages.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Google OAuth / GSI client id.
// By default the project client id is defined here for convenience in local dev.
// You can override it with an environment variable named GOOGLE_CLIENT_ID (useful for CI/production).
// Important: make sure the OAuth client in Google Cloud Console has the exact origin
// (scheme + host + optional port) registered under "Authorized JavaScript origins".
// For example, for local XAMPP testing add all origins you use:
//   http://localhost
//   http://127.0.0.1
// If you access the site on a custom port include it, e.g. http://localhost:8080
// Also make sure the OAuth client is of type "Web application" and any server callback
// URLs (for Gmail admin connect) are present under "Authorized redirect URIs", e.g.
//   http://localhost/the-processing-chamber/auth/gmail-callback.php
//   http://localhost/the-processing-chamber/auth/google-callback.php

// We'll resolve the Google OAuth credentials after the PDO connection so we can
// prefer DB-stored credentials (DB-first). This is useful on systems where
// editing files is inconvenient and operators prefer to manage secrets via the DB.

// -----------------------------
// Database configuration
// -----------------------------
// Prefer environment variables for credentials so secrets are not stored in VCS.
// If environment variables are not provided, fall back to safe local defaults.
define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_PORT', getenv('DB_PORT') ?: '3306');  // Default to MySQL port
define('DB_NAME', getenv('DB_NAME') ?: 'processing_chamber');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');

// Auto-detect database type:
// - If DB_TYPE env var is set, use it (Render)
// - If DB_PORT is 5432, it's PostgreSQL (Render)
// - Otherwise use MySQL (local XAMPP)
$detectedPort = getenv('DB_PORT') ?: '3306';
if (getenv('DB_TYPE')) {
    define('DB_TYPE', getenv('DB_TYPE'));
} elseif ($detectedPort == '5432') {
    define('DB_TYPE', 'pgsql');
} else {
    define('DB_TYPE', 'mysql');
}

// -----------------------------
// Site configuration
// -----------------------------
define('SITE_NAME', 'The Processing Chamber');
// Allow overriding the public site URL via environment variable for deployed hosts
define('SITE_URL', getenv('SITE_URL') ?: 'http://localhost/the-processing-chamber');

// Default timezone for date functions
date_default_timezone_set('Asia/Kolkata');

// -----------------------------
// PDO (MySQL) connection
// -----------------------------
// Fail fast if the PDO MySQL extension is not enabled.
if (!extension_loaded('pdo_mysql')) {
    die("PDO MySQL extension is not enabled. Please enable it in your php.ini file.");
}

try {
    // Create a shared PDO instance for the app. Keep attributes explicit.
    // Support both PostgreSQL and MySQL connections
    if (DB_TYPE === 'pgsql') {
        // PostgreSQL connection string
        $dsn = "pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME;
    } else {
        // MySQL connection string (fallback)
        $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME;
    }
    
    $pdo = new PDO(
        $dsn,
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_TIMEOUT => 10,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_PERSISTENT => true
        ]
    );

} catch (PDOException $e) {
    // Retry once if connection fails
    if (strpos($e->getMessage(), 'gone away') !== false || 
        strpos($e->getMessage(), 'Connection refused') !== false ||
        strpos($e->getMessage(), 'No such file') !== false) {
        
        sleep(2);
        
        try {
            if (DB_TYPE === 'pgsql') {
                $dsn = "pgsql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME;
            } else {
                $dsn = "mysql:host=" . DB_HOST . ";port=" . DB_PORT . ";dbname=" . DB_NAME;
            }
            
            $pdo = new PDO(
                $dsn,
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_TIMEOUT => 10,
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_PERSISTENT => true
                ]
            );
        } catch (PDOException $retryE) {
            die("Database connection failed (retry): " . $retryE->getMessage());
        }
    } else {
        die("Database connection failed: " . $e->getMessage());
    }
} catch (Exception $e) {
    die("Database error: " . $e->getMessage());
}

// -----------------------------
// Resolve Google OAuth client credentials (finalize constants)
// Priority: DB (`oauth_clients`) first, then environment variables, then
// legacy `oauth_senders`, finally fall back to a local placeholder.
// -----------------------------

// Include helper functions that handle DB-first resolution.
require_once __DIR__ . '/oauth.php';

try {
    $oauth = get_oauth_client('google');
    $db_client_id = $oauth['client_id'] ?? '';
    $db_client_secret = $oauth['client_secret'] ?? '';
} catch (Exception $e) {
    $db_client_id = '';
    $db_client_secret = '';
}

// Environment vars as fallback
$env_client_id = getenv('GOOGLE_CLIENT_ID') ?: '';
$env_client_secret = getenv('GOOGLE_CLIENT_SECRET') ?: '';

// Final resolved values (DB first, then env)
$final_client_id = $db_client_id ?: $env_client_id;
$final_client_secret = $db_client_secret ?: $env_client_secret;

// Detect if we're on Render (production)
$isRender = !empty(getenv('RENDER')) || !empty(getenv('RENDER_EXTERNAL_HOSTNAME'));

if (!defined('GOOGLE_CLIENT_ID')) {
    // On Render, require explicit Google Client ID
    if ($isRender && !$final_client_id) {
        define('GOOGLE_CLIENT_ID', '');
        error_log('WARNING: GOOGLE_CLIENT_ID not set on Render. Google Sign-In will not work.');
    } else {
        // Localhost fallback for local development
        define('GOOGLE_CLIENT_ID', $final_client_id ?: '264001304223-1qk2ehs1djsgg9dve0j8jagaj9c77non.apps.googleusercontent.com');
    }
}

if (!defined('GOOGLE_CLIENT_SECRET')) {
    define('GOOGLE_CLIENT_SECRET', $final_client_secret ?: '');
}


