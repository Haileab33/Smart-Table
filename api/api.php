<?php
require_once '../includes/db.php';
header('Content-Type: application/json');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Origin: *');

$action = $_REQUEST['action'] ?? '';

switch ($action) {

  // ── AUTH ──────────────────────────────────────────────
  case 'table_login':
    $user = sanitize($conn, $_POST['username']);
    $pass = sanitize($conn, $_POST['password']);
    $r = $conn->query("SELECT * FROM tables_info WHERE username='$user' AND password='$pass'");
    if ($r->num_rows === 1) {
      $t = $r->fetch_assoc();
      $_SESSION['table_id']     = $t['id'];
      $_SESSION['table_number'] = $t['table_number'];
      $_SESSION['role']         = 'table';
      // mark occupied
      $conn->query("UPDATE tables_info SET status='occupied' WHERE id={$t['id']}");
      echo json_encode(['ok'=>true,'table'=>$t['table_number']]);
    } else {
      echo json_encode(['ok'=>false,'msg'=>'Invalid credentials']);
    }
    break;

  case 'admin_login':
    $user = sanitize($conn, $_POST['username']);
    $pass = sanitize($conn, $_POST['password']);
    $r = $conn->query("SELECT * FROM admin_users WHERE username='$user' AND password='$pass'");
    if ($r->num_rows === 1) {
      $a = $r->fetch_assoc();
      $_SESSION['admin_id']   = $a['id'];
      $_SESSION['admin_user'] = $a['username'];
      $_SESSION['admin_role'] = $a['role'];
      $_SESSION['role']       = 'admin';
      echo json_encode(['ok'=>true,'role'=>$a['role']]);
    } else {
      echo json_encode(['ok'=>false,'msg'=>'Invalid credentials']);
    }
    break;

  case 'logout':
    if (isset($_SESSION['table_id'])) {
      $tid = intval($_SESSION['table_id']);
      $conn->query("UPDATE tables_info SET status='available' WHERE id=$tid");
    }
    session_destroy();
    echo json_encode(['ok'=>true]);
    break;

  // ── MENU ──────────────────────────────────────────────
  case 'get_menu':
    $r = $conn->query("SELECT * FROM menu_items WHERE available=1 ORDER BY category, name");
    $items = [];
    while ($row = $r->fetch_assoc()) $items[] = $row;
    echo json_encode($items);
    break;

  // ── ORDERS ────────────────────────────────────────────
  case 'place_order':
    if (!isset($_SESSION['table_id'])) { echo json_encode(['ok'=>false,'msg'=>'Not logged in']); break; }
    $tid   = intval($_SESSION['table_id']);
    $items = json_decode($_POST['items'], true);
    $notes = sanitize($conn, $_POST['notes'] ?? '');
    if (empty($items)) { echo json_encode(['ok'=>false,'msg'=>'No items']); break; }

    // create order
    $conn->query("INSERT INTO orders (table_id, notes) VALUES ($tid, '$notes')");
    $oid = $conn->insert_id;

    $total = 0;
    foreach ($items as $item) {
      $mid = intval($item['id']);
      $qty = intval($item['qty']);
      $req = sanitize($conn, $item['special_request'] ?? '');
      // get price
      $pr = $conn->query("SELECT price FROM menu_items WHERE id=$mid");
      $price = $pr->fetch_assoc()['price'];
      $sub = $price * $qty;
      $total += $sub;
      $conn->query("INSERT INTO order_items (order_id,menu_item_id,quantity,unit_price,special_request) VALUES ($oid,$mid,$qty,$price,'$req')");
    }
    $conn->query("UPDATE orders SET total_amount=$total WHERE id=$oid");
    // notification to admin (NOT to table - table_id should be NULL for admin notifications)
    $tnum = intval($_SESSION['table_number']);
    $conn->query("INSERT INTO notifications (table_id,message,type) VALUES (NULL,'New order from Table $tnum','order')");

    echo json_encode(['ok'=>true,'order_id'=>$oid,'total'=>$total]);
    break;

  case 'get_my_orders':
    if (!isset($_SESSION['table_id'])) { echo json_encode([]); break; }
    $tid = intval($_SESSION['table_id']);
    $r = $conn->query("SELECT o.*, 
      GROUP_CONCAT(CONCAT(m.name,'×',oi.quantity) SEPARATOR ', ') AS item_summary,
      GROUP_CONCAT(CONCAT(oi.id,'::',m.name,'::',oi.quantity,'::',oi.unit_price) SEPARATOR '||') AS items_detail
      FROM orders o
      JOIN order_items oi ON oi.order_id=o.id
      JOIN menu_items m ON m.id=oi.menu_item_id
      WHERE o.table_id=$tid AND o.status != 'cancelled'
      AND DATE(o.created_at)=CURDATE()
      GROUP BY o.id
      ORDER BY o.created_at DESC");
    $rows = [];
    while ($row = $r->fetch_assoc()) $rows[] = $row;
    echo json_encode($rows);
    break;

  case 'get_order_details':
    $oid = intval($_REQUEST['order_id']);
    $r = $conn->query("SELECT oi.*, m.name, m.name_am, m.image_emoji
      FROM order_items oi JOIN menu_items m ON m.id=oi.menu_item_id
      WHERE oi.order_id=$oid");
    $rows = [];
    while ($row = $r->fetch_assoc()) $rows[] = $row;
    echo json_encode($rows);
    break;

  case 'set_payment':
    if (!isset($_SESSION['table_id'])) { echo json_encode(['ok'=>false]); break; }
    $oid    = intval($_POST['order_id']);
    $method = sanitize($conn, $_POST['method']);
    $conn->query("UPDATE orders SET payment_method='$method' WHERE id=$oid AND table_id={$_SESSION['table_id']}");
    echo json_encode(['ok'=>true]);
    break;

  // ── WAITER CALL ───────────────────────────────────────
  case 'call_waiter':
    if (!isset($_SESSION['table_id'])) { echo json_encode(['ok'=>false]); break; }
    $tid  = intval($_SESSION['table_id']);
    $tnum = intval($_SESSION['table_number']);
    $conn->query("INSERT INTO waiter_calls (table_id) VALUES ($tid)");
    $conn->query("INSERT INTO notifications (table_id,message,type) VALUES (NULL,'⚑ Table $tnum is calling the waiter!','waiter')");
    echo json_encode(['ok'=>true]);
    break;

  // ── NOTIFICATIONS (for table) ─────────────────────────
  case 'get_notifications':
    if (!isset($_SESSION['table_id'])) { echo json_encode([]); break; }
    $tid = intval($_SESSION['table_id']);
    $r = $conn->query("SELECT * FROM notifications WHERE table_id=$tid AND is_read=0 ORDER BY created_at DESC");
    $rows = [];
    while ($row = $r->fetch_assoc()) $rows[] = $row;
    // mark read
    $conn->query("UPDATE notifications SET is_read=1 WHERE table_id=$tid AND is_read=0");
    echo json_encode($rows);
    break;

  // ── FEEDBACK ──────────────────────────────────────────
  case 'submit_feedback':
    if (!isset($_SESSION['table_id'])) { echo json_encode(['ok'=>false]); break; }
    $tid   = intval($_SESSION['table_id']);
    $oid   = intval($_POST['order_id']);
    $mid   = intval($_POST['menu_item_id']);
    $rat   = intval($_POST['rating']);
    $com   = sanitize($conn, $_POST['comment'] ?? '');
    if ($rat < 1 || $rat > 5) { echo json_encode(['ok'=>false,'msg'=>'Invalid rating']); break; }
    $conn->query("INSERT INTO feedback (order_id,table_id,menu_item_id,rating,comment) VALUES ($oid,$tid,$mid,$rat,'$com')");
    echo json_encode(['ok'=>true]);
    break;

  // ── ADMIN: GET ALL ORDERS ─────────────────────────────
  case 'admin_get_orders':
    if (!isset($_SESSION['admin_id'])) { echo json_encode(['ok'=>false,'msg'=>'Unauthorized']); break; }
    $r = $conn->query("SELECT o.*, t.table_number,
      GROUP_CONCAT(CONCAT(m.name,'×',oi.quantity) SEPARATOR '|') AS items_raw,
      GROUP_CONCAT(CONCAT(oi.id,'::',m.name,'::',oi.quantity,'::',oi.unit_price,'::',IFNULL(oi.special_request,'')) SEPARATOR '||') AS items_detail
      FROM orders o
      JOIN tables_info t ON t.id=o.table_id
      JOIN order_items oi ON oi.order_id=o.id
      JOIN menu_items m ON m.id=oi.menu_item_id
      WHERE o.status != 'cancelled' AND (o.status != 'served' OR o.payment_status = 'unpaid')
      GROUP BY o.id
      ORDER BY o.created_at DESC");
    $rows = [];
    while ($row = $r->fetch_assoc()) $rows[] = $row;
    echo json_encode($rows);
    break;

  case 'admin_update_status':
    if (!isset($_SESSION['admin_id'])) { echo json_encode(['ok'=>false]); break; }
    $oid    = intval($_POST['order_id']);
    $status = sanitize($conn, $_POST['status']);
    $allowed = ['received','cooking','ready','served','cancelled'];
    if (!in_array($status, $allowed)) { echo json_encode(['ok'=>false]); break; }

    $extra = '';
    if ($status === 'cooking') {
      $extra = ", prep_time_start=NOW()";
    }
    $conn->query("UPDATE orders SET status='$status'$extra WHERE id=$oid");

    // notify table
    $r = $conn->query("SELECT table_id, table_number FROM orders o JOIN tables_info t ON t.id=o.table_id WHERE o.id=$oid");
    if ($r->num_rows) {
      $row = $r->fetch_assoc();
      $msgs = ['received'=>'Order received!','cooking'=>'Your food is being prepared 👨‍🍳','ready'=>'Your order is ready! 🎉','served'=>'Enjoy your meal! 😊','cancelled'=>'Order cancelled'];
      $msg = $msgs[$status] ?? "Order status: $status";
      $conn->query("INSERT INTO notifications (table_id,message,type) VALUES ({$row['table_id']},'$msg','status')");
    }
    echo json_encode(['ok'=>true]);
    break;

  case 'admin_set_prep_time':
    if (!isset($_SESSION['admin_id'])) { echo json_encode(['ok'=>false]); break; }
    $oid  = intval($_POST['order_id']);
    $mins = intval($_POST['minutes']);
    $conn->query("UPDATE orders SET prep_time_set=$mins, prep_time_start=NOW() WHERE id=$oid");
    echo json_encode(['ok'=>true]);
    break;

  case 'admin_mark_paid':
    if (!isset($_SESSION['admin_id'])) { echo json_encode(['ok'=>false]); break; }
    $oid = intval($_POST['order_id']);
    $conn->query("UPDATE orders SET payment_status='paid' WHERE id=$oid");
    echo json_encode(['ok'=>true]);
    break;

  case 'admin_send_notification':
    if (!isset($_SESSION['admin_id'])) { echo json_encode(['ok'=>false]); break; }
    $tid = intval($_POST['table_id']);
    $msg = sanitize($conn, $_POST['message']);
    $conn->query("INSERT INTO notifications (table_id,message,type) VALUES ($tid,'$msg','admin')");
    echo json_encode(['ok'=>true]);
    break;

  case 'admin_get_notifications':
    if (!isset($_SESSION['admin_id'])) { echo json_encode([]); break; }
    $r = $conn->query("SELECT n.*, t.table_number FROM notifications n LEFT JOIN tables_info t ON t.id=n.table_id WHERE n.is_read=0 ORDER BY n.created_at DESC LIMIT 50");
    $rows = [];
    while ($row = $r->fetch_assoc()) $rows[] = $row;
    echo json_encode($rows);
    break;

  case 'admin_ack_notification':
    if (!isset($_SESSION['admin_id'])) { echo json_encode(['ok'=>false]); break; }
    $conn->query("UPDATE notifications SET is_read=1 WHERE id=" . intval($_POST['id']));
    $conn->query("UPDATE waiter_calls SET status='acknowledged' WHERE status='pending' AND table_id=" . intval($_POST['table_id'] ?? 0));
    echo json_encode(['ok'=>true]);
    break;

  case 'admin_get_tables':
    if (!isset($_SESSION['admin_id'])) { echo json_encode([]); break; }
    $r = $conn->query("SELECT t.*, 
      COUNT(DISTINCT o.id) AS active_orders,
      SUM(CASE WHEN o.status NOT IN ('served','cancelled') THEN o.total_amount ELSE 0 END) AS pending_revenue,
      MAX(o.status) AS latest_status
      FROM tables_info t
      LEFT JOIN orders o ON o.table_id=t.id AND DATE(o.created_at)=CURDATE()
      GROUP BY t.id
      ORDER BY t.table_number");
    $rows = [];
    while ($row = $r->fetch_assoc()) $rows[] = $row;
    echo json_encode($rows);
    break;

  case 'admin_add_table':
    if (!isset($_SESSION['admin_id']) || ($_SESSION['admin_role'] ?? 'waiter') !== 'manager') {
      echo json_encode(['ok'=>false,'msg'=>'Manager access required']); break;
    }
    // find next table number
    $r = $conn->query("SELECT MAX(table_number) AS maxnum FROM tables_info");
    $max = 0;
    if ($r->num_rows) { $row = $r->fetch_assoc(); $max = intval($row['maxnum']); }
    $num = $max + 1;
    $user = 'table' . str_pad($num, 2, '0', STR_PAD_LEFT);
    $pass = $user;
    $conn->query("INSERT INTO tables_info (table_number, username, password, status) VALUES ($num, '$user', '$pass', 'available')");
    echo json_encode(['ok'=>true, 'table_number'=>$num, 'username'=>$user, 'password'=>$pass]);
    break;

  case 'admin_set_table_status':
    if (!isset($_SESSION['admin_id'])) { echo json_encode(['ok'=>false]); break; }
    $tid  = intval($_POST['table_id']);
    $stat = sanitize($conn, $_POST['status']);
    $conn->query("UPDATE tables_info SET status='$stat' WHERE id=$tid");
    echo json_encode(['ok'=>true]);
    break;

  case 'admin_sales_report':
    if (!isset($_SESSION['admin_id'])) { echo json_encode(['ok'=>false,'msg'=>'Unauthorized']); break; }
    if (($_SESSION['admin_role'] ?? 'waiter') !== 'manager') {
      echo json_encode(['ok'=>false,'msg'=>'Manager access required']);
      break;
    }
    $date = sanitize($conn, $_POST['date'] ?? date('Y-m-d'));
    $r = $conn->query("SELECT t.table_number,
      COUNT(DISTINCT o.id) AS total_orders,
      SUM(o.total_amount) AS revenue,
      SUM(CASE WHEN m.category='food' THEN oi.unit_price*oi.quantity ELSE 0 END) AS food_rev,
      SUM(CASE WHEN m.category='drink' THEN oi.unit_price*oi.quantity ELSE 0 END) AS drink_rev,
      SUM(CASE WHEN m.category='dessert' THEN oi.unit_price*oi.quantity ELSE 0 END) AS dessert_rev,
      SUM(CASE WHEN o.payment_method='cbe' THEN o.total_amount ELSE 0 END) AS cbe_rev,
      SUM(CASE WHEN o.payment_method='telebirr' THEN o.total_amount ELSE 0 END) AS telebirr_rev,
      SUM(CASE WHEN o.payment_method='cash' THEN o.total_amount ELSE 0 END) AS cash_rev
      FROM tables_info t
      LEFT JOIN orders o ON o.table_id=t.id AND DATE(o.created_at)='$date' AND o.status='served'
      LEFT JOIN order_items oi ON oi.order_id=o.id
      LEFT JOIN menu_items m ON m.id=oi.menu_item_id
      GROUP BY t.id
      ORDER BY t.table_number");
    $rows = [];
    while ($row = $r->fetch_assoc()) $rows[] = $row;
    echo json_encode($rows);
    break;

  case 'admin_get_feedback':
    if (!isset($_SESSION['admin_id'])) { echo json_encode([]); break; }
    $filter_table  = isset($_POST['table_id']) && $_POST['table_id'] ? intval($_POST['table_id']) : null;
    $filter_rating = isset($_POST['rating'])   && $_POST['rating']   ? intval($_POST['rating'])   : null;
    $where = '1=1';
    if ($filter_table)  $where .= " AND f.table_id=$filter_table";
    if ($filter_rating) $where .= " AND f.rating=$filter_rating";
    $r = $conn->query("SELECT f.*, t.table_number, m.name AS dish_name
      FROM feedback f
      JOIN tables_info t ON t.id=f.table_id
      JOIN menu_items m ON m.id=f.menu_item_id
      WHERE $where
      ORDER BY f.created_at DESC LIMIT 100");
    $rows = [];
    while ($row = $r->fetch_assoc()) $rows[] = $row;
    echo json_encode($rows);
    break;

  // ── ADMIN: MENU MANAGEMENT ────────────────────────────
  case 'admin_get_all_menu':
    if (!isset($_SESSION['admin_id'])) { echo json_encode(['ok'=>false,'msg'=>'Unauthorized']); break; }
    $r = $conn->query("SELECT * FROM menu_items ORDER BY category, name");
    $items = [];
    while ($row = $r->fetch_assoc()) $items[] = $row;
    echo json_encode($items);
    break;

  case 'admin_add_menu_item':
    if (!isset($_SESSION['admin_id'])) { echo json_encode(['ok'=>false,'msg'=>'Unauthorized']); break; }
    $name      = sanitize($conn, $_POST['name']);
    $name_am   = sanitize($conn, $_POST['name_am'] ?? '');
    $category  = sanitize($conn, $_POST['category']);
    $price     = floatval($_POST['price']);
    $ingredients   = sanitize($conn, $_POST['ingredients'] ?? '');
    $ingredients_am = sanitize($conn, $_POST['ingredients_am'] ?? '');
    $prep_time = intval($_POST['prep_time'] ?? 10);
    $description    = sanitize($conn, $_POST['description'] ?? '');
    $description_am = sanitize($conn, $_POST['description_am'] ?? '');
    $emoji     = sanitize($conn, $_POST['image_emoji'] ?? '🍽️');
    $conn->query("INSERT INTO menu_items (name,name_am,category,price,ingredients,ingredients_am,prep_time,description,description_am,image_emoji) VALUES ('$name','$name_am','$category',$price,'$ingredients','$ingredients_am',$prep_time,'$description','$description_am','$emoji')");
    echo json_encode(['ok'=>true, 'id'=>$conn->insert_id]);
    break;

  case 'admin_update_menu_item':
    if (!isset($_SESSION['admin_id'])) { echo json_encode(['ok'=>false,'msg'=>'Unauthorized']); break; }
    $id        = intval($_POST['id']);
    $name      = sanitize($conn, $_POST['name']);
    $name_am   = sanitize($conn, $_POST['name_am'] ?? '');
    $category  = sanitize($conn, $_POST['category']);
    $price     = floatval($_POST['price']);
    $ingredients   = sanitize($conn, $_POST['ingredients'] ?? '');
    $ingredients_am = sanitize($conn, $_POST['ingredients_am'] ?? '');
    $prep_time = intval($_POST['prep_time'] ?? 10);
    $description    = sanitize($conn, $_POST['description'] ?? '');
    $description_am = sanitize($conn, $_POST['description_am'] ?? '');
    $emoji     = sanitize($conn, $_POST['image_emoji'] ?? '🍽️');
    $available = isset($_POST['available']) ? intval($_POST['available']) : 1;
    $conn->query("UPDATE menu_items SET name='$name',name_am='$name_am',category='$category',price=$price,ingredients='$ingredients',ingredients_am='$ingredients_am',prep_time=$prep_time,description='$description',description_am='$description_am',image_emoji='$emoji',available=$available WHERE id=$id");
    echo json_encode(['ok'=>true]);
    break;

  case 'admin_delete_menu_item':
    if (!isset($_SESSION['admin_id'])) { echo json_encode(['ok'=>false,'msg'=>'Unauthorized']); break; }
    $id = intval($_POST['id']);
    // Delete associated image file
    $r = $conn->query("SELECT image_url FROM menu_items WHERE id=$id");
    if ($r->num_rows) {
      $img = $r->fetch_assoc()['image_url'];
      if ($img) {
        $path = __DIR__ . '/../' . $img;
        if (file_exists($path)) @unlink($path);
      }
    }
    $conn->query("DELETE FROM menu_items WHERE id=$id");
    echo json_encode(['ok'=>true]);
    break;

  case 'admin_upload_image':
    if (!isset($_SESSION['admin_id'])) { echo json_encode(['ok'=>false,'msg'=>'Unauthorized']); break; }
    $id = intval($_POST['id']);
    if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
      echo json_encode(['ok'=>false,'msg'=>'Upload failed']);
      break;
    }
    $allowed = ['image/jpeg','image/png','image/webp','image/gif'];
    $exts    = ['image/jpeg'=>'jpg','image/png'=>'png','image/webp'=>'webp','image/gif'=>'gif'];
    $type    = $_FILES['image']['type'];
    if (!in_array($type, $allowed)) {
      echo json_encode(['ok'=>false,'msg'=>'Only JPG, PNG, WebP, GIF allowed']);
      break;
    }
    $ext = $exts[$type];
    $filename = 'menu_' . $id . '_' . time() . '.' . $ext;
    $upload_dir = __DIR__ . '/../uploads/menu/';
    $dest = $upload_dir . $filename;
    if (!move_uploaded_file($_FILES['image']['tmp_name'], $dest)) {
      echo json_encode(['ok'=>false,'msg'=>'Failed to save file']);
      break;
    }
    $url = 'uploads/menu/' . $filename;
    // Delete old image
    $r = $conn->query("SELECT image_url FROM menu_items WHERE id=$id");
    if ($r->num_rows) {
      $old = $r->fetch_assoc()['image_url'];
      if ($old) {
        $old_path = __DIR__ . '/../' . $old;
        if (file_exists($old_path)) @unlink($old_path);
      }
    }
    $conn->query("UPDATE menu_items SET image_url='$url' WHERE id=$id");
    echo json_encode(['ok'=>true, 'url'=>$url]);
    break;

  case 'admin_delete_image':
    if (!isset($_SESSION['admin_id'])) { echo json_encode(['ok'=>false,'msg'=>'Unauthorized']); break; }
    $id = intval($_POST['id']);
    $r = $conn->query("SELECT image_url FROM menu_items WHERE id=$id");
    if ($r->num_rows) {
      $img = $r->fetch_assoc()['image_url'];
      if ($img) {
        $path = __DIR__ . '/../' . $img;
        if (file_exists($path)) @unlink($path);
      }
      $conn->query("UPDATE menu_items SET image_url=NULL WHERE id=$id");
    }
    echo json_encode(['ok'=>true]);
    break;

  case 'admin_get_served_orders':
    if (!isset($_SESSION['admin_id'])) { echo json_encode(['ok'=>false]); break; }
    if (($_SESSION['admin_role'] ?? 'waiter') !== 'manager') {
      echo json_encode(['ok'=>false,'msg'=>'Manager access required']);
      break;
    }
    $r = $conn->query("SELECT o.*, t.table_number,
      GROUP_CONCAT(CONCAT(oi.id,'::',m.name,'::',oi.quantity,'::',oi.unit_price) SEPARATOR '||') AS items_detail
      FROM orders o
      JOIN tables_info t ON t.id=o.table_id
      JOIN order_items oi ON oi.order_id=o.id
      JOIN menu_items m ON m.id=oi.menu_item_id
      WHERE o.status='served' AND DATE(o.created_at)=CURDATE()
      GROUP BY o.id
      ORDER BY o.updated_at DESC LIMIT 50");
    $rows = [];
    while ($row = $r->fetch_assoc()) $rows[] = $row;
    echo json_encode($rows);
    break;

  case 'check_session':
    if (isset($_SESSION['table_id'])) {
      echo json_encode(['logged_in'=>true,'role'=>'table','table'=>$_SESSION['table_number']]);
    } elseif (isset($_SESSION['admin_id'])) {
      if (!isset($_SESSION['admin_role'])) {
        $aid = intval($_SESSION['admin_id']);
        $rr = $conn->query("SELECT role FROM admin_users WHERE id=$aid");
        if ($rr && $rr->num_rows) {
          $_SESSION['admin_role'] = $rr->fetch_assoc()['role'];
        }
      }
      echo json_encode([
        'logged_in'=>true,
        'role'=>'admin',
        'user'=>$_SESSION['admin_user'],
        'admin_role'=>$_SESSION['admin_role'] ?? 'waiter'
      ]);
    } else {
      echo json_encode(['logged_in'=>false]);
    }
    break;

  default:
    echo json_encode(['error'=>'Unknown action']);
}

$conn->close();
?>
