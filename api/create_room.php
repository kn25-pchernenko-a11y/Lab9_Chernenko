<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$data = request_data();

$name = trim((string)($data['name'] ?? ''));
$capacity = (int)($data['capacity'] ?? 0);
$status = (string)($data['status'] ?? 'Ready');

$allowedStatuses = ['Ready', 'Cleanup', 'Dirty'];

if ($name === '') {
    json_error('Вкажіть назву кімнати.');
}
if ($capacity < 1) {
    json_error('Місткість має бути не меншою за 1.');
}
if (!in_array($status, $allowedStatuses, true)) {
    json_error('Некоректний стан кімнати.');
}

$stmt = $pdo->prepare("INSERT INTO rooms (name, capacity, status) VALUES (:name, :capacity, :status)");
$stmt->execute([
    ':name' => $name,
    ':capacity' => $capacity,
    ':status' => $status,
]);

json_ok([
    'result' => 'OK',
    'message' => 'Кімнату додано.',
    'id' => (int)$pdo->lastInsertId(),
]);
