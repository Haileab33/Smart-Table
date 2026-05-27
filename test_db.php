<?php
// Database test script - remove after testing
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'smart_table');

$conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);

if ($conn->connect_error) {
    die("❌ Connection failed: " . $conn->connect_error);
}

echo "✅ Database connection successful!\n\n";

// Check if tables_info exists
$result = $conn->query("SHOW TABLES LIKE 'tables_info'");
if ($result->num_rows === 0) {
    die("❌ Table 'tables_info' does not exist!");
}
echo "✅ Table 'tables_info' exists\n\n";

// Check data in tables_info
$result = $conn->query("SELECT * FROM tables_info");
echo "📊 Total rows in tables_info: " . $result->num_rows . "\n\n";

if ($result->num_rows === 0) {
    die("❌ No data in tables_info! The table is empty.");
}

echo "📋 Content of tables_info:\n";
while ($row = $result->fetch_assoc()) {
    echo "  ID: {$row['id']}, Table: {$row['table_number']}, Username: {$row['username']}, Password: {$row['password']}\n";
}

echo "\n";

// Test a login query
$test_user = 'table01';
$test_pass = 'table01';
echo "🔐 Testing login with username='$test_user' and password='$test_pass':\n";

$query = "SELECT * FROM tables_info WHERE username='$test_user' AND password='$test_pass'";
echo "Query: $query\n";

$result = $conn->query($query);
if ($result === false) {
    echo "❌ Query failed: " . $conn->error . "\n";
} else {
    echo "Result rows: " . $result->num_rows . "\n";
    if ($result->num_rows > 0) {
        echo "✅ Login query would succeed!\n";
        $row = $result->fetch_assoc();
        print_r($row);
    } else {
        echo "❌ Login query found no matching records\n";
    }
}

$conn->close();
?>
