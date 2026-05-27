<?php
// Check session configuration and status
echo "=== SESSION CONFIGURATION ===\n\n";
echo "PHP Version: " . phpversion() . "\n";
echo "Session Save Path: " . session_save_path() . "\n";
echo "Session Name: " . ini_get('session.name') . "\n";
echo "Session Auto Start: " . ini_get('session.auto_start') . "\n";
echo "Session Cache Limiter: " . ini_get('session.cache_limiter') . "\n";

// Check if session path is writable
$save_path = session_save_path();
if ($save_path && file_exists($save_path)) {
    echo "Session Path Exists: ✅ YES\n";
    echo "Session Path Writable: " . (is_writable($save_path) ? "✅ YES" : "❌ NO") . "\n";
} else {
    echo "Session Path Exists: ❌ NO\n";
    echo "Session Path: '$save_path'\n";
}

echo "\n=== STARTING SESSION ===\n";
session_start();

echo "Session Started: ✅\n";
echo "Session ID: " . session_id() . "\n";

// Test setting session variable
$_SESSION['test'] = 'Hello World';
echo "Set \$_SESSION['test'] = 'Hello World'\n";

// Try to create a session file
$test_file = $save_path . DIRECTORY_SEPARATOR . 'sess_' . session_id();
if (file_exists($test_file)) {
    echo "Session File Created: ✅ YES\n";
    echo "Session File Path: $test_file\n";
} else {
    echo "Session File Created: ❌ NO\n";
    echo "Expected Path: $test_file\n";
}
?>
