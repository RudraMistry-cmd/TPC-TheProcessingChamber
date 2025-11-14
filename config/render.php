<?php
/**
 * Render-specific configuration
 * This file ensures the app works properly on Render's environment
 */

// Render sets the port via PORT environment variable
$port = getenv('PORT') ?: '10000';

// Render uses specific domain format
$host = '0.0.0.0';

// For Render, we need to handle the HTTPS properly
if (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && $_SERVER['HTTP_X_FORWARDED_PROTO'] === 'https') {
    $_SERVER['HTTPS'] = 'on';
}

// Render hostname
if (getenv('RENDER_EXTERNAL_HOSTNAME')) {
    define('RENDER_HOST', getenv('RENDER_EXTERNAL_HOSTNAME'));
} else {
    define('RENDER_HOST', 'localhost:' . $port);
}

// Return configuration
return [
    'host' => $host,
    'port' => $port,
];
