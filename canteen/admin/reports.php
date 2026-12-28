<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('staff');

$from = $_GET['from'] ?? today_date();
$to = $_GET['to'] ?? today_date();
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from)) {
    $from = today_date();
}
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    $to = today_date();
}

$salesStmt = $conn->prepare(
    'SELECT o.order_date, COUNT(*) AS orders_count,
            SUM(CASE WHEN o.status = \'Collected\' THEN o.total ELSE 0 END) AS revenue,
            SUM(CASE WHEN o.status = \'Cancelled\' THEN 1 ELSE 0 END) AS cancelled
     FROM orders o
     WHERE o.order_date BETWEEN ? AND ?
     GROUP BY o.order_date
     ORDER BY o.order_date'
);
$salesStmt->bind_param('ss', $from, $to);
$salesStmt->execute();
$sales = $salesStmt->get_result();

$itemStmt = $conn->prepare(
    'SELECT m.name, SUM(oi.quantity) AS qty, SUM(oi.quantity * oi.price_at_order) AS amount
     FROM order_items oi
     JOIN orders o ON o.id = oi.order_id
     JOIN menu_items m ON m.id = oi.item_id
     WHERE o.order_date BETWEEN ? AND ? AND o.status <> \'Cancelled\'
     GROUP BY m.id, m.name
     ORDER BY qty DESC'
);
$itemStmt->bind_param('ss', $from, $to);
$itemStmt->execute();
$itemSales = $itemStmt->get_result();

$feedStmt = $conn->prepare(
    'SELECT f.rating, f.comment, f.created_at, o.token_no, u.name
     FROM feedback f
     JOIN orders o ON o.id = f.order_id
     JOIN users u ON u.id = o.user_id
     WHERE DATE(f.created_at) BETWEEN ? AND ?
     ORDER BY f.created_at DESC'
);
$feedStmt->bind_param('ss', $from, $to);
$feedStmt->execute();
$feedback = $feedStmt->get_result();

$pageTitle = 'Reports';
require_once __DIR__ . '/../includes/header.php';
?>
  <h1>Reports</h1>
  <form class="toolbar" method="get" id="reportForm">
    <label>From <input type="date" name="from" value="<?php echo e($from); ?>" required></label>
    <label>To <input type="date" name="to" value="<?php echo e($to); ?>" required></label>
    <button class="btn" type="submit">View</button>
    <a class="btn" href="export.php?from=<?php echo e($from); ?>&to=<?php echo e($to); ?>">Export CSV</a>
  </form>

  <div class="card">
    <h2>Sales by day</h2>
    <table class="data-table">
      <thead><tr><th>Date</th><th>Orders</th><th>Cancelled</th><th>Collected revenue</th></tr></thead>
      <tbody>
        <?php if ($sales->num_rows === 0): ?>
          <tr><td colspan="4">No orders in this range.</td></tr>
        <?php endif; ?>
        <?php while ($row = $sales->fetch_assoc()): ?>
          <tr>
            <td><?php echo e($row['order_date']); ?></td>
            <td><?php echo e($row['orders_count']); ?></td>
            <td><?php echo e($row['cancelled']); ?></td>
            <td>₹<?php echo e($row['revenue']); ?></td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>

  <div class="card" style="margin-top: 16px;">
    <h2>Item sales</h2>
    <table class="data-table">
      <thead><tr><th>Item</th><th>Quantity</th><th>Amount</th></tr></thead>
      <tbody>
        <?php if ($itemSales->num_rows === 0): ?>
          <tr><td colspan="3">No item sales in this range.</td></tr>
        <?php endif; ?>
        <?php while ($row = $itemSales->fetch_assoc()): ?>
          <tr>
            <td><?php echo e($row['name']); ?></td>
            <td><?php echo e($row['qty']); ?></td>
            <td>₹<?php echo e($row['amount']); ?></td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>

  <div class="card" style="margin-top: 16px;">
    <h2>Feedback</h2>
    <table class="data-table">
      <thead><tr><th>Student</th><th>Token</th><th>Rating</th><th>Comment</th></tr></thead>
      <tbody>
        <?php if ($feedback->num_rows === 0): ?>
          <tr><td colspan="4">No feedback in this range.</td></tr>
        <?php endif; ?>
        <?php while ($row = $feedback->fetch_assoc()): ?>
          <tr>
            <td><?php echo e($row['name']); ?></td>
            <td><?php echo e($row['token_no']); ?></td>
            <td><?php echo e($row['rating']); ?> / 5</td>
            <td><?php echo e($row['comment']); ?></td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
<?php
$salesStmt->close();
$itemStmt->close();
$feedStmt->close();
require_once __DIR__ . '/../includes/footer.php';
?>
