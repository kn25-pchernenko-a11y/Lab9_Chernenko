<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$capacity = isset($_GET['capacity']) ? (int)$_GET['capacity'] : 0;
$start = (string)($_GET['start'] ?? date('Y-m-01'));
$end = (string)($_GET['end'] ?? date('Y-m-t'));

$sql = "SELECT b.id, b.room_id, b.guest_name, b.start_date, b.end_date, b.status, b.paid, b.note,
               r.name AS room_name, r.capacity AS room_capacity
        FROM bookings b
        INNER JOIN rooms r ON r.id = b.room_id
        WHERE (? = 0 OR r.capacity = ?)
          AND b.start_date < ?
          AND b.end_date > ?
        ORDER BY b.start_date, b.id";
$stmt = $pdo->prepare($sql);
$stmt->execute([$capacity, $capacity, $end, $start]);

$bookings = [];
foreach ($stmt->fetchAll() as $row) {
    $bookings[] = [
        'id' => (string)$row['id'],
        'text' => $row['guest_name'],
        'start' => $row['start_date'],
        'end' => $row['end_date'],
        'resource' => (string)$row['room_id'],
        'room_name' => $row['room_name'],
        'room_capacity' => (int)$row['room_capacity'],
        'status' => $row['status'],
        'paid' => (int)$row['paid'],
        'note' => $row['note'] ?? '',
    ];
}

json_ok([
    'result' => 'OK',
    'bookings' => $bookings,
]);
