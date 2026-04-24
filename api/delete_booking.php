<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$data = request_data();
$id = (int)($data['id'] ?? 0);

if ($id <= 0) {
    json_error('ID бронювання не вказано.');
}

$stmt = $pdo->prepare("DELETE FROM bookings WHERE id = :id");
$stmt->execute([':id' => $id]);

json_ok([
    'result' => 'OK',
    'message' => 'Бронювання видалено.',
]);
