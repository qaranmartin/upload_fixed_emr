<?php
// db_connect.php - MySQLi connection using config.php
require_once __DIR__.'/config.php';

$db = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME, DB_PORT);
if ($db->connect_errno) {
    error_log("DB connect error: (" . $db->connect_errno . ") " . $db->connect_error);
    if (ENV === 'development') {
        die("DB connection failed: " . $db->connect_error);
    } else {
        die("Database unavailable.");
    }
}
$db->set_charset('utf8mb4');
