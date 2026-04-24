<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$data = request_data();

$id = (int)($data['id'] ?? 0);
$roomId = (int)($data['room_id'] ?? 0);
$guestName = trim((string)($data['guest_name'] ?? ''));
$startDate = normalize_booking_date((string)($data['start_date'] ?? ''));
$endDate = normalize_booking_date((string)($data['end_date'] ?? ''));
$status = (string)($data['status'] ?? 'New');
$paid = (int)($data['paid'] ?? 0);
$note = trim((string)($data['note'] ?? ''));

$allowedStatuses = ['New', 'Confirmed', 'Arrived', 'CheckedOut', 'Expired'];

if ($id <= 0) {
    json_error('ID бронювання не вказано.');
}
if ($roomId <= 0) {
    json_error('Виберіть номер.');
}
if ($guestName === '') {
    json_error('Вкажіть ПІБ гостя.');
}
if ($startDate === '' || $endDate === '') {
    json_error('Вкажіть дати бронювання.');
}
if (!in_array($status, $allowedStatuses, true)) {
    json_error('Некоректний статус бронювання.');
}
if ($paid < 0 || $paid > 100) {
    json_error('Поле "Оплачено" має бути від 0 до 100.');
}
if ($startDate >= $endDate) {
    json_error('Дата виїзду має бути пізніше за дату заїзду.');
}
if (booking_overlaps($pdo, $roomId, $startDate, $endDate, $id)) {
    json_error('Бронювання накладається на вже існуюче.');
}

$stmt = $pdo->prepare("UPDATE bookings
    SET room_id = :room_id,
        guest_name = :guest_name,
        start_date = :start_date,
        end_date = :end_date,
        status = :status,
        paid = :paid,
        note = :note
    WHERE id = :id");
$stmt->execute([
    ':room_id' => $roomId,
    ':guest_name' => $guestName,
    ':start_date' => $startDate,
    ':end_date' => $endDate,
    ':status' => $status,
    ':paid' => $paid,
    ':note' => $note !== '' ? $note : null,
    ':id' => $id,
]);

json_ok([
    'result' => 'OK',
    'message' => 'Бронювання оновлено.',
]);
