<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('staff');

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_verify();
    $action = $_POST['action'] ?? '';
    $slotTime = $_POST['slot_time'] ?? '';
    $maxOrders = (int) ($_POST['max_orders'] ?? 0);
    $isActive = isset($_POST['is_active']) ? 1 : 0;
    $id = (int) ($_POST['id'] ?? 0);

    if (!preg_match('/^\d{2}:\d{2}$/', $slotTime) || $maxOrders < 1) {
        $error = 'Enter a valid time and a maximum of at least 1.';
    } else {
        $slotTimeDb = $slotTime . ':00';
        if ($action === 'add') {
            $stmt = $conn->prepare('INSERT INTO time_slots (slot_time, max_orders, is_active) VALUES (?, ?, ?)');
            $stmt->bind_param('sii', $slotTimeDb, $maxOrders, $isActive);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Slot added.');
            redirect(url('admin/slots.php'));
        }
        if ($action === 'update' && $id > 0) {
            $stmt = $conn->prepare('UPDATE time_slots SET slot_time=?, max_orders=?, is_active=? WHERE id=?');
            $stmt->bind_param('siii', $slotTimeDb, $maxOrders, $isActive, $id);
            $stmt->execute();
            $stmt->close();
            set_flash('success', 'Slot updated.');
            redirect(url('admin/slots.php'));
        }
    }
}

$slots = $conn->query('SELECT * FROM time_slots ORDER BY slot_time');

$pageTitle = 'Slot Management';
require_once __DIR__ . '/../includes/header.php';
?>
  <h1>Slot Management</h1>
  <?php if ($error !== ''): ?>
    <div class="alert alert-error"><?php echo e($error); ?></div>
  <?php endif; ?>

  <div class="card">
    <h2>Add slot</h2>
    <form method="post" id="slotForm">
      <?php echo csrf_field(); ?>
      <input type="hidden" name="action" value="add">
      <label for="slot_time">Pickup time</label>
      <input type="time" id="slot_time" name="slot_time" required>
      <label for="max_orders">Maximum orders</label>
      <input type="number" id="max_orders" name="max_orders" min="1" value="10" required>
      <label><input type="checkbox" name="is_active" checked> Active</label>
      <p><button class="btn" type="submit">Add slot</button></p>
    </form>
  </div>

  <div class="card" style="margin-top: 16px;">
    <table class="data-table">
      <thead>
        <tr><th>Time</th><th>Max orders</th><th>Active</th><th>Save</th></tr>
      </thead>
      <tbody>
        <?php while ($slot = $slots->fetch_assoc()): ?>
          <?php $formId = 'slotForm' . $slot['id']; ?>
          <tr>
            <td>
              <form method="post" id="<?php echo e($formId); ?>">
                <?php echo csrf_field(); ?>
                <input type="hidden" name="action" value="update">
                <input type="hidden" name="id" value="<?php echo e($slot['id']); ?>">
              </form>
              <input type="time" name="slot_time" form="<?php echo e($formId); ?>" value="<?php echo e(substr($slot['slot_time'], 0, 5)); ?>" required>
            </td>
            <td><input type="number" name="max_orders" form="<?php echo e($formId); ?>" min="1" value="<?php echo e($slot['max_orders']); ?>" required></td>
            <td><input type="checkbox" name="is_active" form="<?php echo e($formId); ?>" <?php echo $slot['is_active'] ? 'checked' : ''; ?>></td>
            <td><button class="btn" type="submit" form="<?php echo e($formId); ?>">Update</button></td>
          </tr>
        <?php endwhile; ?>
      </tbody>
    </table>
  </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
