<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('student');

$today = today_date();
$now = now_time();

// Count today's active orders in each slot. Cancelled orders free the slot.
$slotSql = 'SELECT s.id, s.slot_time, s.max_orders,
              (SELECT COUNT(*) FROM orders o
               WHERE o.slot_id = s.id AND o.order_date = ? AND o.status <> \'Cancelled\') AS used_orders
            FROM time_slots s
            WHERE s.is_active = 1
            ORDER BY s.slot_time';
$slotStmt = $conn->prepare($slotSql);
$slotStmt->bind_param('s', $today);
$slotStmt->execute();
$slots = $slotStmt->get_result();

$pageTitle = 'Cart';
require_once __DIR__ . '/../includes/header.php';
?>
  <h1>Cart</h1>
  <div id="cartMessage" class="alert" hidden></div>

  <div class="card" id="emptyCart">
    <p>Your cart is empty. <a href="menu.php">Go to the menu</a></p>
  </div>

  <div class="card" id="cartPanel" hidden>
    <div id="cartList"></div>
    <p class="cart-total">Total: <span id="cartTotal">₹0.00</span></p>
    <p class="muted">Prices shown here are for display. The bill is calculated again on the server.</p>

    <form id="placeOrderForm" data-action="<?php echo e(url('api/place_order.php')); ?>">
      <label for="slot_id">Pickup slot</label>
      <select id="slot_id" name="slot_id" required>
        <option value="">Choose a slot</option>
        <?php while ($slot = $slots->fetch_assoc()): ?>
          <?php
            $past = $slot['slot_time'] < $now;
            $full = (int) $slot['used_orders'] >= (int) $slot['max_orders'];
            $label = date('h:i A', strtotime($slot['slot_time']));
            $disabled = $past || $full;
            if ($past) {
                $label .= ' (past)';
            } elseif ($full) {
                $label .= ' (full)';
            } else {
                $left = (int) $slot['max_orders'] - (int) $slot['used_orders'];
                $label .= ' (' . $left . ' left)';
            }
          ?>
          <option value="<?php echo e($slot['id']); ?>" <?php echo $disabled ? 'disabled' : ''; ?>>
            <?php echo e($label); ?>
          </option>
        <?php endwhile; ?>
      </select>
      <p class="muted">Pay at the counter when you collect the order.</p>
      <p><button class="btn" type="submit">Place order</button></p>
    </form>
  </div>
<?php
$slotStmt->close();
require_once __DIR__ . '/../includes/footer.php';
?>
