<?php
// Database configuration - edit these values for your XAMPP setup
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'smart_table');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    http_response_code(500);
    die(json_encode(['error' => 'Database connection failed: ' . $conn->connect_error]));
}

$conn->set_charset('utf8mb4');

function sanitize($conn, $val) {
    return $conn->real_escape_string(trim($val));
}

// Configure sessions for Windows XAMPP
ini_set('session.gc_maxlifetime', 3600);
ini_set('session.gc_probability', 1);
ini_set('session.gc_divisor', 100);

// Use session files in project directory if default path doesn't work
$session_path = __DIR__ . '/../sessions';
if (!file_exists($session_path)) {
    @mkdir($session_path, 0777, true);
}
if (is_writable($session_path)) {
    session_save_path($session_path);
}

session_start();
?>
