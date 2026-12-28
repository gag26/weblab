<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_api_role('student');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Invalid request.'], 405);
}
csrf_verify();

$body = json_decode(file_get_contents('php://input'), true);
$orderId = (int) ($body['order_id'] ?? 0);
$rating = (int) ($body['rating'] ?? 0);
$comment = trim($body['comment'] ?? '');
$userId = (int) $_SESSION['user_id'];

if ($rating < 1 || $rating > 5) {
    json_response(['ok' => false, 'error' => 'Rating must be from 1 to 5.'], 400);
}
if (strlen($comment) > 500) {
    json_response(['ok' => false, 'error' => 'Comment must be 500 characters or less.'], 400);
}

$stmt = $conn->prepare('SELECT id, status FROM orders WHERE id = ? AND user_id = ? LIMIT 1');
$stmt->bind_param('ii', $orderId, $userId);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    json_response(['ok' => false, 'error' => 'Order not found.'], 404);
}
if ($order['status'] !== 'Collected') {
    json_response(['ok' => false, 'error' => 'You can rate only a collected order.'], 400);
}

$exists = $conn->prepare('SELECT id FROM feedback WHERE order_id = ? LIMIT 1');
$exists->bind_param('i', $orderId);
$exists->execute();
$already = $exists->get_result()->fetch_assoc();
$exists->close();

if ($already) {
    json_response(['ok' => false, 'error' => 'This order is already rated.'], 400);
}

$insert = $conn->prepare('INSERT INTO feedback (order_id, rating, comment) VALUES (?, ?, ?)');
$insert->bind_param('iis', $orderId, $rating, $comment);
$insert->execute();
$insert->close();

json_response(['ok' => true]);
