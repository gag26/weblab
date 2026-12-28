<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';

if (!is_logged_in() || current_role() !== 'student') {
    json_response(['ok' => false, 'error' => 'Please log in as a student.'], 401);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'Invalid request.'], 405);
}

csrf_verify();

$body = json_decode(file_get_contents('php://input'), true);
$slotId = (int) ($body['slot_id'] ?? 0);
$items = $body['items'] ?? [];

if ($slotId < 1 || !is_array($items) || count($items) === 0) {
    json_response(['ok' => false, 'error' => 'Cart or pickup slot is missing.'], 400);
}

// Keep only valid item ids and quantities. Prices always come from the database.
$qtyById = [];
foreach ($items as $row) {
    $itemId = (int) ($row['id'] ?? 0);
    $qty = (int) ($row['quantity'] ?? 0);
    if ($itemId < 1 || $qty < 1 || $qty > 20) {
        json_response(['ok' => false, 'error' => 'Invalid item quantity.'], 400);
    }
    $qtyById[$itemId] = ($qtyById[$itemId] ?? 0) + $qty;
}

$today = today_date();
$now = now_time();
$userId = (int) $_SESSION['user_id'];

$conn->begin_transaction();

try {
    // Lock the slot row so two students cannot overfill it.
    $slotStmt = $conn->prepare('SELECT id, slot_time, max_orders, is_active FROM time_slots WHERE id = ? FOR UPDATE');
    $slotStmt->bind_param('i', $slotId);
    $slotStmt->execute();
    $slot = $slotStmt->get_result()->fetch_assoc();
    $slotStmt->close();

    if (!$slot || !(int) $slot['is_active']) {
        throw new Exception('That pickup slot is not available.');
    }
    if ($slot['slot_time'] < $now) {
        throw new Exception('That pickup slot has already passed.');
    }

    $countStmt = $conn->prepare(
        'SELECT COUNT(*) AS used_orders FROM orders
         WHERE slot_id = ? AND order_date = ? AND status <> \'Cancelled\' FOR UPDATE'
    );
    $countStmt->bind_param('is', $slotId, $today);
    $countStmt->execute();
    $used = (int) $countStmt->get_result()->fetch_assoc()['used_orders'];
    $countStmt->close();

    if ($used >= (int) $slot['max_orders']) {
        throw new Exception('That pickup slot is full.');
    }

    // Lock today's orders so two students cannot get the same token number.
    $tokenStmt = $conn->prepare('SELECT token_no FROM orders WHERE order_date = ? FOR UPDATE');
    $tokenStmt->bind_param('s', $today);
    $tokenStmt->execute();
    $tokenResult = $tokenStmt->get_result();
    $maxToken = 0;
    while ($tokenRow = $tokenResult->fetch_assoc()) {
        $maxToken = max($maxToken, (int) $tokenRow['token_no']);
    }
    $tokenStmt->close();
    $tokenNo = $maxToken + 1;

    $total = 0;
    $orderLines = [];
    $itemStmt = $conn->prepare(
        'SELECT id, price, is_available, is_hidden FROM menu_items WHERE id = ? FOR UPDATE'
    );

    foreach ($qtyById as $itemId => $qty) {
        $itemStmt->bind_param('i', $itemId);
        $itemStmt->execute();
        $menuItem = $itemStmt->get_result()->fetch_assoc();
        if (!$menuItem || (int) $menuItem['is_hidden'] || !(int) $menuItem['is_available']) {
            throw new Exception('One of the items is sold out or unavailable.');
        }
        $price = (float) $menuItem['price'];
        $total += $price * $qty;
        $orderLines[] = ['id' => $itemId, 'qty' => $qty, 'price' => $price];
    }
    $itemStmt->close();

    $status = 'Pending';
    $orderStmt = $conn->prepare(
        'INSERT INTO orders (user_id, slot_id, order_date, token_no, total, status)
         VALUES (?, ?, ?, ?, ?, ?)'
    );
    $orderStmt->bind_param('iisids', $userId, $slotId, $today, $tokenNo, $total, $status);
    $orderStmt->execute();
    $orderId = $orderStmt->insert_id;
    $orderStmt->close();

    $lineStmt = $conn->prepare(
        'INSERT INTO order_items (order_id, item_id, quantity, price_at_order) VALUES (?, ?, ?, ?)'
    );
    foreach ($orderLines as $line) {
        $lineStmt->bind_param('iiid', $orderId, $line['id'], $line['qty'], $line['price']);
        $lineStmt->execute();
    }
    $lineStmt->close();

    $conn->commit();
    json_response([
        'ok' => true,
        'token_no' => $tokenNo,
        'redirect' => url('student/order_status.php?id=' . $orderId),
    ]);
} catch (Exception $e) {
    $conn->rollback();
    json_response(['ok' => false, 'error' => $e->getMessage()], 400);
}
