<?php
require_once __DIR__ . '/../config/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_role('staff');

$from = $_GET['from'] ?? today_date();
$to = $_GET['to'] ?? today_date();
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to)) {
    exit('Invalid date range.');
}

$stmt = $conn->prepare(
    'SELECT o.order_date, o.token_no, u.name, u.login_id, s.slot_time, o.total, o.status,
            f.rating, f.comment
     FROM orders o
     JOIN users u ON u.id = o.user_id
     JOIN time_slots s ON s.id = o.slot_id
     LEFT JOIN feedback f ON f.order_id = o.id
     WHERE o.order_date BETWEEN ? AND ?
     ORDER BY o.order_date, o.token_no'
);
$stmt->bind_param('ss', $from, $to);
$stmt->execute();
$result = $stmt->get_result();

header('Content-Type: text/csv');
header('Content-Disposition: attachment; filename="canteen_report_' . $from . '_to_' . $to . '.csv"');

$out = fopen('php://output', 'w');
fputcsv($out, ['Date', 'Token', 'Student', 'Student ID', 'Slot', 'Total', 'Status', 'Rating', 'Comment']);
while ($row = $result->fetch_assoc()) {
    fputcsv($out, [
        $row['order_date'],
        $row['token_no'],
        $row['name'],
        $row['login_id'],
        $row['slot_time'],
        $row['total'],
        $row['status'],
        $row['rating'],
        $row['comment'],
    ]);
}
fclose($out);
$stmt->close();
exit;
