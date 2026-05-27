<?php
require_once '../includes/db.php';
header('Content-Type: application/json');

echo json_encode([
    'message' => 'Testing login endpoint',
    'session_status' => 'Session started',
    'session_id' => session_id(),
    'session_save_path' => session_save_path(),
    'post_data' => $_POST,
    'request_data' => $_REQUEST
]);

// Simulate login
$action = $_REQUEST['action'] ?? 'none';
echo "\nAction: $action\n";

if ($action === 'table_login') {
    $user = sanitize($conn, $_POST['username'] ?? '');
    $pass = sanitize($conn, $_POST['password'] ?? '');
    echo "\nUsername: $user\n";
    echo "Password: $pass\n";
    
    $query = "SELECT * FROM tables_info WHERE username='$user' AND password='$pass'";
    echo "Query: $query\n";
    
    $r = $conn->query($query);
    echo "Query success: " . ($r ? "yes" : "no") . "\n";
    
    if ($r) {
        echo "Rows found: " . $r->num_rows . "\n";
        if ($r->num_rows === 1) {
            $t = $r->fetch_assoc();
            $_SESSION['table_id']     = $t['id'];
            $_SESSION['table_number'] = $t['table_number'];
            $_SESSION['role']         = 'table';
            echo "Session variables set:\n";
            echo "  table_id: " . $_SESSION['table_id'] . "\n";
            echo "  table_number: " . $_SESSION['table_number'] . "\n";
            echo "  role: " . $_SESSION['role'] . "\n";
            echo json_encode(['ok'=>true, 'table'=>$t['table_number'], 'msg'=>'Login successful']);
        } else {
            echo json_encode(['ok'=>false, 'msg'=>'Invalid credentials']);
        }
    } else {
        echo json_encode(['ok'=>false, 'msg'=>'Query error: ' . $conn->error]);
    }
}

$conn->close();
?>
