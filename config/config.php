<?php
// FILE: /config/config.php

/**
 * SplashInventory - Main Configuration File
 * Loads environment variables and defines application constants
 */

// Load environment variables from .env file
function loadEnv($path) {
    if (!file_exists($path)) {
        return;
    }

    $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) {
            continue;
        }

        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);

        if (!array_key_exists($name, $_ENV)) {
            $_ENV[$name] = $value;
        }
    }
}

// Load .env file
loadEnv(__DIR__ . '/../.env');

// Application Constants
define('APP_NAME', $_ENV['APP_NAME'] ?? 'SplashInventory');
define('APP_ENV', $_ENV['APP_ENV'] ?? 'production');
define('APP_URL', $_ENV['APP_URL'] ?? 'http://localhost');
define('APP_TIMEZONE', $_ENV['APP_TIMEZONE'] ?? 'UTC');

// Database Configuration
define('DB_HOST', $_ENV['DB_HOST'] ?? 'localhost');
define('DB_PORT', $_ENV['DB_PORT'] ?? '3306');
define('DB_NAME', $_ENV['DB_NAME'] ?? 'splash_inventory');
define('DB_USER', $_ENV['DB_USER'] ?? 'root');
define('DB_PASS', $_ENV['DB_PASS'] ?? '');

// Security
define('SESSION_LIFETIME', $_ENV['SESSION_LIFETIME'] ?? 7200);
define('CSRF_TOKEN_NAME', $_ENV['CSRF_TOKEN_NAME'] ?? 'csrf_token');

// File Upload
define('MAX_UPLOAD_SIZE', $_ENV['MAX_UPLOAD_SIZE'] ?? 10485760); // 10MB
define('ALLOWED_UPLOAD_TYPES', $_ENV['ALLOWED_UPLOAD_TYPES'] ?? 'csv,pdf,docx,xlsx,png,jpg,jpeg');
define('UPLOAD_PATH', __DIR__ . '/../storage/uploads/');

// Pagination
define('ITEMS_PER_PAGE', $_ENV['ITEMS_PER_PAGE'] ?? 20);

// API
define('API_RATE_LIMIT', $_ENV['API_RATE_LIMIT'] ?? 1000);

// Paths
define('ROOT_PATH', dirname(__DIR__));
define('APP_PATH', ROOT_PATH . '/app');
define('PUBLIC_PATH', ROOT_PATH . '/public');
define('STORAGE_PATH', ROOT_PATH . '/storage');

// Set timezone
date_default_timezone_set(APP_TIMEZONE);

// Error reporting based on environment
if (APP_ENV === 'development') {
    error_reporting(E_ALL);
    ini_set('display_errors', 1);
} else {
    error_reporting(0);
    ini_set('display_errors', 0);
}
