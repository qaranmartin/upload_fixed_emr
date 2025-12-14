<?php
// config.php - central configuration
declare(strict_types=1);

// =====================
// Environment settings
// =====================
define('ENV', 'development');  // change to 'production' in live server

define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'clinic');
define('DB_PORT', 3306);

// =====================
// Error reporting
// =====================
if (ENV === 'development') {
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
    error_reporting(E_ALL);
} else {
    ini_set('display_errors', '0');
    error_reporting(E_ALL & ~E_NOTICE & ~E_STRICT);
}

// =====================
// Session management
// =====================

// Only start a session if none exists
if (session_status() === PHP_SESSION_NONE) {

    // Set secure session cookie parameters BEFORE starting the session
    $secure = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off');
    $httponly = true;
    $samesite = 'Lax';  // can be 'Strict', 'Lax', or 'None' (if secure)

    // PHP >= 7.3 supports array format
    session_set_cookie_params([
        'lifetime' => 0,      // 0 = until browser closes
        'path' => '/',
        'domain' => '',       // set your domain if needed
        'secure' => $secure,
        'httponly' => $httponly,
        'samesite' => $samesite
    ]);

    // Start the session
    session_start();
}

// =====================
// Database connection
// =====================
try {
    $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";port=" . DB_PORT . ";charset=utf8mb4";
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, // throw exceptions on errors
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC, // fetch associative arrays
        PDO::ATTR_EMULATE_PREPARES => false, // use native prepares
    ];
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    // In development, show the full error
    if (ENV === 'development') {
        die("Database connection failed: " . $e->getMessage());
    } else {
        // In production, log error and show generic message
        error_log($e->getMessage());
        die("Database connection failed. Please try again later.");
    }
}
