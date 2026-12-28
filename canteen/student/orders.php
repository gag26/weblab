<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('student');

$userId = (int) $_SESSION['user_id'];
$stmt = $conn->prepare(
    'SELECT o.id, o.token_no, o.total, o.status, o.order_date, o.created_at, s.slot_time, f.rating
     FROM orders o
     JOIN time_slots s ON s.id = o.slot_id
     LEFT JOIN feedback f ON f.order_id = o.id
     WHERE o.user_id = ?
     ORDER BY o.created_at DESC'
);
$stmt->bind_param('i', $userId);
$stmt->execute();
$orders = $stmt->get_result();

$pageTitle = 'My Orders';
require_once __DIR__ . '/../includes/header.php';
?>
  <h1>My Orders</h1>
  <div id="ordersMessage" class="alert" hidden></div>

  <?php if ($orders->num_rows === 0): ?>
    <div class="card"><p>You have no orders yet. <a href="menu.php">Open the menu</a></p></div>
  <?php endif; ?>

  <?php while ($order = $orders->fetch_assoc()): ?>
    <div class="card order-card" data-order-id="<?php echo e($order['id']); ?>">
      <p><strong>Token <?php echo e($order['token_no']); ?></strong> · <?php echo $order['status'] === 'Collected' ? 'Delivered' : e($order['status']); ?></p>
      <p class="muted">
        <?php echo e($order['order_date']); ?> ·
        Pickup <?php echo e(date('h:i A', strtotime($order['slot_time']))); ?> ·
        ₹<?php echo e($order['total']); ?>
      </p>
      <p>
        <a href="order_status.php?id=<?php echo e($order['id']); ?>">View status</a>
        · <button type="button" class="link-btn reorder-btn">Order again</button>
      </p>

      <?php if ($order['status'] === 'Collected' && $order['rating'] === null): ?>
        <form class="rate-form">
          <label>Rate this order</label>
          <div class="stars">
            <?php for ($i = 1; $i <= 5; $i++): ?>
              <button type="button" class="star-btn" data-rating="<?php echo $i; ?>">★</button>
            <?php endfor; ?>
          </div>
          <input type="hidden" class="rating-value" value="">
          <textarea class="rating-comment" maxlength="500" placeholder="Optional comment"></textarea>
          <p><button class="btn" type="submit">Submit rating</button></p>
        </form>
      <?php elseif ($order['rating'] !== null): ?>
        <p>Your rating: <?php echo e($order['rating']); ?> / 5</p>
      <?php endif; ?>
    </div>
  <?php endwhile; ?>
<?php
$stmt->close();
require_once __DIR__ . '/../includes/footer.php';
?>
