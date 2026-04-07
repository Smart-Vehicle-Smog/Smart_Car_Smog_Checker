<?php
// ============================================
// Database Configuration
// Edit these values to match your XAMPP setup
// ============================================

define('DB_HOST', 'localhost');
define('DB_NAME', 'u442411629_smog');
define('DB_USER', 'u442411629_dev_smog');
define('DB_PASS', ':Z4c52w{KC!b');


function getDB() {
    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    if ($conn->connect_error) {
        http_response_code(500);
        die(json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]));
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}
