<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_api_role('student');

$orderId = (int) ($_GET['id'] ?? 0);
$userId = (int) $_SESSION['user_id'];

$stmt = $conn->prepare('SELECT id, token_no, status FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
$stmt->bind_param('ii', $orderId, $userId);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    json_response(['ok' => false, 'error' => 'Order not found.'], 404);
}

json_response([
    'ok' => true,
    'token_no' => (int) $order['token_no'],
    'status' => $order['status'],
]);
