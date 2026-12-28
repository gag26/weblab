<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_api_role('staff');

$status = $_GET['status'] ?? '';
$slotId = (int) ($_GET['slot_id'] ?? 0);

// Staff can see every student order, not only today's.
$sql = 'SELECT o.id, o.token_no, o.total, o.status, o.order_date,
               u.name, u.login_id, s.slot_time, s.id AS slot_id
        FROM orders o
        JOIN users u ON u.id = o.user_id
        JOIN time_slots s ON s.id = o.slot_id
        WHERE 1=1';

if ($status !== '' && $slotId > 0) {
    $sql .= ' AND o.status = ? AND o.slot_id = ?';
    $stmt = $conn->prepare($sql . ' ORDER BY o.order_date DESC, o.token_no DESC');
    $stmt->bind_param('si', $status, $slotId);
} elseif ($status !== '') {
    $sql .= ' AND o.status = ?';
    $stmt = $conn->prepare($sql . ' ORDER BY o.order_date DESC, o.token_no DESC');
    $stmt->bind_param('s', $status);
} elseif ($slotId > 0) {
    $sql .= ' AND o.slot_id = ?';
    $stmt = $conn->prepare($sql . ' ORDER BY o.order_date DESC, o.token_no DESC');
    $stmt->bind_param('i', $slotId);
} else {
    $stmt = $conn->prepare($sql . ' ORDER BY o.order_date DESC, o.token_no DESC');
}

$stmt->execute();
$result = $stmt->get_result();

$orders = [];
$ids = [];
while ($row = $result->fetch_assoc()) {
    $id = (int) $row['id'];
    $ids[] = $id;
    $orders[$id] = [
        'id' => $id,
        'token_no' => (int) $row['token_no'],
        'total' => $row['total'],
        'status' => $row['status'],
        'order_date' => $row['order_date'],
        'name' => $row['name'],
        'login_id' => $row['login_id'],
        'slot_time' => date('h:i A', strtotime($row['slot_time'])),
        'slot_id' => (int) $row['slot_id'],
        'items' => [],
    ];
}
$stmt->close();

if (count($ids) > 0) {
    $itemSql = 'SELECT oi.order_id, m.name, oi.quantity
                FROM order_items oi
                JOIN menu_items m ON m.id = oi.item_id
                WHERE oi.order_id IN (' . implode(',', $ids) . ')
                ORDER BY oi.id';
    $itemResult = $conn->query($itemSql);
    while ($item = $itemResult->fetch_assoc()) {
        $orders[(int) $item['order_id']]['items'][] = $item['name'] . ' x' . $item['quantity'];
    }
}

json_response(['ok' => true, 'orders' => array_values($orders)]);
