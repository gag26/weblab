<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('staff');

$slots = $conn->query('SELECT id, slot_time FROM time_slots ORDER BY slot_time');

$pageTitle = 'Student Orders';
require_once __DIR__ . '/../includes/header.php';
?>
  <h1>Student Orders</h1>
  <p class="muted">All orders placed by students are listed here. Prepare the food, then deliver it to the student.</p>
  <div class="toolbar">
    <select id="statusFilter">
      <option value="">All statuses</option>
      <option>Pending</option>
      <option>Preparing</option>
      <option>Ready</option>
      <option>Collected</option>
      <option>Cancelled</option>
    </select>
    <select id="slotFilter">
      <option value="">All slots</option>
      <?php while ($slot = $slots->fetch_assoc()): ?>
        <option value="<?php echo e($slot['id']); ?>"><?php echo e(date('h:i A', strtotime($slot['slot_time']))); ?></option>
      <?php endwhile; ?>
    </select>
  </div>
  <div id="adminOrdersMessage" class="alert" hidden></div>
  <div class="card">
    <table class="data-table" id="ordersTable">
      <thead>
        <tr>
          <th>Token</th>
          <th>Student</th>
          <th>Items</th>
          <th>Slot</th>
          <th>Total</th>
          <th>Status</th>
          <th>Deliver</th>
        </tr>
      </thead>
      <tbody></tbody>
    </table>
  </div>
<?php require_once __DIR__ . '/../includes/footer.php'; ?>
