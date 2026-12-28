<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('staff');

$today = today_date();

$stmt = $conn->prepare('SELECT COUNT(*) AS n FROM orders WHERE order_date = ?');
$stmt->bind_param('s', $today);
$stmt->execute();
$todayOrders = (int) $stmt->get_result()->fetch_assoc()['n'];
$stmt->close();

$stmt = $conn->prepare('SELECT COUNT(*) AS n FROM orders WHERE order_date = ? AND status = ?');
$pending = 'Pending';
$stmt->bind_param('ss', $today, $pending);
$stmt->execute();
$pendingCount = (int) $stmt->get_result()->fetch_assoc()['n'];
$stmt->close();

$stmt = $conn->prepare('SELECT COALESCE(SUM(total), 0) AS revenue FROM orders WHERE order_date = ? AND status = ?');
$collected = 'Collected';
$stmt->bind_param('ss', $today, $collected);
$stmt->execute();
$revenue = $stmt->get_result()->fetch_assoc()['revenue'];
$stmt->close();

// Top 5 items by quantity sold today, ignoring cancelled orders.
$topStmt = $conn->prepare(
    'SELECT m.name, SUM(oi.quantity) AS qty
     FROM order_items oi
     JOIN orders o ON o.id = oi.order_id
     JOIN menu_items m ON m.id = oi.item_id
     WHERE o.order_date = ? AND o.status <> \'Cancelled\'
     GROUP BY m.id, m.name
     ORDER BY qty DESC
     LIMIT 5'
);
$topStmt->bind_param('s', $today);
$topStmt->execute();
$topItems = $topStmt->get_result()->fetch_all(MYSQLI_ASSOC);
$topStmt->close();

// Orders that still need to be prepared or delivered.
$openStmt = $conn->prepare(
    'SELECT o.id, o.token_no, o.status, o.total, u.name, u.login_id, s.slot_time
     FROM orders o
     JOIN users u ON u.id = o.user_id
     JOIN time_slots s ON s.id = o.slot_id
     WHERE o.status IN (\'Pending\', \'Preparing\', \'Ready\')
     ORDER BY o.order_date DESC, o.token_no DESC'
);
$openStmt->execute();
$openOrders = $openStmt->get_result();

$maxQty = 1;
foreach ($topItems as $item) {
    $maxQty = max($maxQty, (int) $item['qty']);
}

$pageTitle = 'Dashboard';
require_once __DIR__ . '/../includes/header.php';
?>
  <h1>Dashboard</h1>
  <p><a class="btn" href="orders.php">Open all student orders</a></p>
  <div class="stat-grid">
    <div class="card"><p class="muted">Today's orders</p><p class="stat"><?php echo $todayOrders; ?></p></div>
    <div class="card"><p class="muted">Pending</p><p class="stat"><?php echo $pendingCount; ?></p></div>
    <div class="card"><p class="muted">Revenue collected</p><p class="stat">₹<?php echo e($revenue); ?></p></div>
  </div>

  <div class="card" style="margin-top: 16px;">
    <h2>Orders to deliver</h2>
    <?php if ($openOrders->num_rows === 0): ?>
      <p class="muted">No student orders are waiting.</p>
    <?php else: ?>
      <table class="data-table">
        <thead>
          <tr><th>Token</th><th>Student</th><th>Slot</th><th>Status</th><th>Total</th></tr>
        </thead>
        <tbody>
          <?php while ($order = $openOrders->fetch_assoc()): ?>
            <tr>
              <td><?php echo e($order['token_no']); ?></td>
              <td><?php echo e($order['name']); ?> (<?php echo e($order['login_id']); ?>)</td>
              <td><?php echo e(date('h:i A', strtotime($order['slot_time']))); ?></td>
              <td><?php echo e($order['status']); ?></td>
              <td>₹<?php echo e($order['total']); ?></td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
      <p><a href="orders.php">Prepare and deliver these orders</a></p>
    <?php endif; ?>
  </div>

  <div class="card" style="margin-top: 16px;">
    <h2>Top 5 items today</h2>
    <?php if (count($topItems) === 0): ?>
      <p class="muted">No item sales yet today.</p>
    <?php else: ?>
      <?php foreach ($topItems as $item): ?>
        <?php $width = round(((int) $item['qty'] / $maxQty) * 100); ?>
        <div class="bar-row">
          <span><?php echo e($item['name']); ?></span>
          <div class="bar-track"><div class="bar-fill" style="width: <?php echo $width; ?>%;"></div></div>
          <span><?php echo e($item['qty']); ?></span>
        </div>
      <?php endforeach; ?>
    <?php endif; ?>
  </div>
<?php
$openStmt->close();
require_once __DIR__ . '/../includes/footer.php';
?>
