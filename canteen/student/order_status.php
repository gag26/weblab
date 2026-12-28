<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('student');

$orderId = (int) ($_GET['id'] ?? 0);
$userId = (int) $_SESSION['user_id'];

$stmt = $conn->prepare(
    'SELECT o.id, o.token_no, o.total, o.status, o.order_date, s.slot_time
     FROM orders o
     JOIN time_slots s ON s.id = o.slot_id
     WHERE o.id = ? AND o.user_id = ?
     LIMIT 1'
);
$stmt->bind_param('ii', $orderId, $userId);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    set_flash('error', 'Order not found.');
    redirect(url('student/orders.php'));
}

$pageTitle = 'Order Status';
require_once __DIR__ . '/../includes/header.php';
?>
  <div class="card" id="statusCard" data-order-id="<?php echo e($order['id']); ?>"
       data-status-url="<?php echo e(url('api/order_status.php?id=' . $order['id'])); ?>">
    <h1>Order status</h1>
    <p>Token number: <strong><?php echo e($order['token_no']); ?></strong></p>
    <p>Status: <strong id="orderStatus"><?php echo $order['status'] === 'Collected' ? 'Delivered' : e($order['status']); ?></strong></p>
    <p>Pickup: <?php echo e(date('h:i A', strtotime($order['slot_time']))); ?></p>
    <p>Total: ₹<?php echo e($order['total']); ?></p>
    <p class="muted">This page refreshes every 5 seconds. Pay at the counter and show this token number.</p>
    <p><a href="orders.php">My Orders</a> · <a href="menu.php">Back to menu</a></p>
  </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
