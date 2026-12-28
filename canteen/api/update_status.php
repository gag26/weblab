<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_api_role('staff');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Invalid request.'], 405);
}
csrf_verify();

$body = json_decode(file_get_contents('php://input'), true);
$orderId = (int) ($body['order_id'] ?? 0);
$newStatus = $body['status'] ?? '';

$stmt = $conn->prepare('SELECT id, status FROM orders WHERE id = ? LIMIT 1');
$stmt->bind_param('i', $orderId);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    json_response(['ok' => false, 'error' => 'Order not found.'], 404);
}
if (!allowed_status_change($order['status'], $newStatus)) {
    json_response(['ok' => false, 'error' => 'That status change is not allowed.'], 400);
}

$update = $conn->prepare('UPDATE orders SET status = ? WHERE id = ? AND status = ?');
$update->bind_param('sis', $newStatus, $orderId, $order['status']);
$update->execute();
$changed = $update->affected_rows;
$update->close();

if ($changed < 1) {
    json_response(['ok' => false, 'error' => 'Status was not updated.'], 400);
}

json_response(['ok' => true]);
