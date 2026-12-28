<?php
require_once __DIR__ . '/config/db.php';
require_once __DIR__ . '/includes/functions.php';

// Today's specials: marked special, not hidden, and not sold out.
$specials = $conn->query(
    'SELECT name, price, is_veg FROM menu_items
     WHERE is_special = 1 AND is_hidden = 0 AND is_available = 1
     ORDER BY name'
);

$pageTitle = 'Home';
require_once __DIR__ . '/includes/header.php';
?>
  <div class="card">
    <h1>Pre-order from the college canteen</h1>
    <p>Choose your food, pick a collection time, and get a token number. Pay at the counter when you collect the order.</p>
    <?php if (!is_logged_in()): ?>
      <p><a class="btn" href="login.php">Login with name and ID</a></p>
    <?php elseif (current_role() === 'student'): ?>
      <p><a class="btn" href="<?php echo e(url('student/menu.php')); ?>">View menu</a></p>
    <?php else: ?>
      <p><a class="btn" href="<?php echo e(url('admin/orders.php')); ?>">View student orders</a></p>
    <?php endif; ?>
  </div>

  <div class="card" style="margin-top: 16px;">
    <h2>Today's specials</h2>
    <?php if ($specials->num_rows === 0): ?>
      <p class="muted">No specials are available right now.</p>
    <?php else: ?>
      <ul class="special-list">
        <?php while ($row = $specials->fetch_assoc()): ?>
          <li>
            <?php echo e($row['name']); ?> —
            ₹<?php echo e($row['price']); ?>
            (<?php echo $row['is_veg'] ? 'Veg' : 'Non-veg'; ?>)
          </li>
        <?php endwhile; ?>
      </ul>
    <?php endif; ?>
  </div>
<?php require_once __DIR__ . '/includes/footer.php'; ?>
