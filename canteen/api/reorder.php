<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_api_role('student');

$orderId = (int) ($_GET['id'] ?? 0);
$userId = (int) $_SESSION['user_id'];

$check = $conn->prepare('SELECT id FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
$check->bind_param('ii', $orderId, $userId);
$check->execute();
$order = $check->get_result()->fetch_assoc();
$check->close();

if (!$order) {
    json_response(['ok' => false, 'error' => 'Order not found.'], 404);
}

// Use current menu prices. Skip hidden or sold-out items.
$stmt = $conn->prepare(
    'SELECT m.id, m.name, m.price, oi.quantity, m.is_available, m.is_hidden
     FROM order_items oi
     JOIN menu_items m ON m.id = oi.item_id
     WHERE oi.order_id = ?'
);
$stmt->bind_param('i', $orderId);
$stmt->execute();
$result = $stmt->get_result();

$items = [];
$skipped = [];
while ($row = $result->fetch_assoc()) {
    if ((int) $row['is_hidden'] || !(int) $row['is_available']) {
        $skipped[] = $row['name'];
        continue;
    }
    $items[] = [
        'id' => (int) $row['id'],
        'name' => $row['name'],
        'price' => (float) $row['price'],
        'quantity' => (int) $row['quantity'],
    ];
}
$stmt->close();

if (count($items) === 0) {
    json_response(['ok' => false, 'error' => 'None of those items are available now.'], 400);
}

json_response(['ok' => true, 'items' => $items, 'skipped' => $skipped]);
