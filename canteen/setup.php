<?php
// Creates one staff account the first time it is opened.
// Open setup.php once after importing database.sql.
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

$staffName = 'Canteen Staff';
$staffId = 'STAFF01';
$message = '';
$ok = false;

$stmt = $conn->prepare('SELECT id FROM users WHERE role = ? LIMIT 1');
$role = 'staff';
$stmt->bind_param('s', $role);
$stmt->execute();
$existing = $stmt->get_result()->fetch_assoc();
$stmt->close();

if ($existing) {
    $message = 'A staff account already exists. Log in with the staff name and staff ID.';
    $ok = true;
} else {
    $insert = $conn->prepare('INSERT INTO users (name, login_id, role) VALUES (?, ?, ?)');
    $insert->bind_param('sss', $staffName, $staffId, $role);
    $insert->execute();
    $insert->close();
    $message = 'Staff account created.';
    $ok = true;
}

$counts = [];
foreach (['users', 'categories', 'menu_items', 'time_slots'] as $table) {
    $result = $conn->query('SELECT COUNT(*) AS n FROM ' . $table);
    $counts[$table] = (int) $result->fetch_assoc()['n'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Canteen Setup</title>
  <style>
    body { font-family: Arial, sans-serif; max-width: 560px; margin: 40px auto; padding: 0 16px; color: #222; }
    .box { border: 1px solid #ddd; border-radius: 8px; padding: 20px; }
    .ok { color: #0b6b3a; }
    code { background: #f4f4f4; padding: 2px 6px; }
  </style>
</head>
<body>
  <div class="box">
    <h1>Canteen setup</h1>
    <p class="<?php echo $ok ? 'ok' : ''; ?>"><?php echo e($message); ?></p>
    <p>Staff login:</p>
    <p>Name: <code><?php echo e($staffName); ?></code><br>
       Staff ID: <code><?php echo e($staffId); ?></code></p>
    <p>Rows now in the database:</p>
    <ul>
      <li>users: <?php echo $counts['users']; ?></li>
      <li>categories: <?php echo $counts['categories']; ?></li>
      <li>menu_items: <?php echo $counts['menu_items']; ?></li>
      <li>time_slots: <?php echo $counts['time_slots']; ?></li>
    </ul>
    <p><a href="login.php">Go to login</a></p>
    <p>You can delete or rename <code>setup.php</code> after this, so nobody else can open it.</p>
  </div>
</body>
</html>
