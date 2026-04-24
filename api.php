<?php
declare(strict_types=1);

require_once __DIR__ . '/config.php';

header('Content-Type: application/json; charset=utf-8');

function request_data(): array
{
    $raw = file_get_contents('php://input');
    if (is_string($raw) && trim($raw) !== '') {
        $decoded = json_decode($raw, true);
        if (is_array($decoded)) {
            return $decoded;
        }
    }
    return array_merge($_GET, $_POST);
}

function json_ok(array $payload): void
{
    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function json_error(string $message, int $code = 400, array $extra = []): void
{
    http_response_code($code);
    json_ok(array_merge([
        'result' => 'Error',
        'message' => $message,
    ], $extra));
}

function room_capacity_label(int $capacity): string
{
    return $capacity . ' bed' . ($capacity > 1 ? 's' : '');
}

function booking_overlaps(PDO $pdo, int $roomId, string $startDate, string $endDate, int $ignoreId = 0): bool
{
    $sql = "SELECT COUNT(*) 
            FROM bookings
            WHERE room_id = :room_id
              AND id <> :ignore_id
              AND start_date < :end_date
              AND end_date > :start_date";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        ':room_id' => $roomId,
        ':ignore_id' => $ignoreId,
        ':start_date' => $startDate,
        ':end_date' => $endDate,
    ]);

    return (int)$stmt->fetchColumn() > 0;
}

$action = (string)($_GET['action'] ?? $_POST['action'] ?? '');
$data = request_data();

switch ($action) {
    case 'rooms':
        $capacity = (int)($data['capacity'] ?? 0);

        $sql = "SELECT id, name, capacity, status
                FROM rooms
                WHERE (:capacity = 0 OR capacity = :capacity)
                ORDER BY name";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':capacity' => $capacity]);

        $rooms = [];
        foreach ($stmt->fetchAll() as $row) {
            $rooms[] = [
                'id' => (string)$row['id'],
                'name' => $row['name'],
                'capacity' => (int)$row['capacity'],
                'status' => $row['status'],
            ];
        }

        json_ok($rooms);

    case 'bookings':
        $capacity = (int)($data['capacity'] ?? 0);
        $start = (string)($data['start'] ?? date('Y-m-01'));
        $end = (string)($data['end'] ?? date('Y-m-t'));

        $sql = "SELECT b.id, b.room_id, b.guest_name, b.start_date, b.end_date, b.status, b.paid, b.note
                FROM bookings b
                INNER JOIN rooms r ON r.id = b.room_id
                WHERE (:capacity = 0 OR r.capacity = :capacity)
                  AND b.start_date < :end_date
                  AND b.end_date > :start_date
                ORDER BY b.start_date, b.id";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':capacity' => $capacity,
            ':start_date' => $start,
            ':end_date' => $end,
        ]);

        $events = [];
        foreach ($stmt->fetchAll() as $row) {
            $events[] = [
                'id' => (string)$row['id'],
                'text' => $row['guest_name'],
                'start' => $row['start_date'],
                'end' => $row['end_date'],
                'resource' => (string)$row['room_id'],
                'status' => $row['status'],
                'paid' => (int)$row['paid'],
                'note' => $row['note'] ?? '',
            ];
        }

        json_ok($events);

    case 'save_booking':
        $id = (int)($data['id'] ?? 0);
        $roomId = (int)($data['room_id'] ?? $data['resource'] ?? 0);
        $guestName = trim((string)($data['guest_name'] ?? $data['text'] ?? ''));
        $startDate = (string)($data['start_date'] ?? $data['start'] ?? '');
        $endDate = (string)($data['end_date'] ?? $data['end'] ?? '');
        $status = (string)($data['status'] ?? 'New');
        $paid = (int)($data['paid'] ?? 0);
        $note = trim((string)($data['note'] ?? ''));

        $allowedStatuses = ['New', 'Confirmed', 'Arrived', 'CheckedOut', 'Expired'];
        if ($roomId <= 0) {
            json_error('Room is required.');
        }
        if ($guestName === '') {
            json_error('Guest name is required.');
        }
        if ($startDate === '' || $endDate === '') {
            json_error('Start and end dates are required.');
        }
        if (!in_array($status, $allowedStatuses, true)) {
            json_error('Invalid booking status.');
        }
        if ($paid < 0 || $paid > 100) {
            json_error('Paid must be between 0 and 100.');
        }
        if ($startDate >= $endDate) {
            json_error('End date must be after start date.');
        }

        if (booking_overlaps($pdo, $roomId, $startDate, $endDate, $id)) {
            json_error('This reservation overlaps with an existing reservation.');
        }

        if ($id > 0) {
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
        } else {
            $stmt = $pdo->prepare("INSERT INTO bookings
                                   (room_id, guest_name, start_date, end_date, status, paid, note)
                                   VALUES
                                   (:room_id, :guest_name, :start_date, :end_date, :status, :paid, :note)");
            $stmt->execute([
                ':room_id' => $roomId,
                ':guest_name' => $guestName,
                ':start_date' => $startDate,
                ':end_date' => $endDate,
                ':status' => $status,
                ':paid' => $paid,
                ':note' => $note !== '' ? $note : null,
            ]);
            $id = (int)$pdo->lastInsertId();
        }

        json_ok([
            'result' => 'OK',
            'message' => 'Booking saved.',
            'id' => $id,
        ]);

    case 'delete_booking':
        $id = (int)($data['id'] ?? 0);
        if ($id <= 0) {
            json_error('Booking id is required.');
        }

        $stmt = $pdo->prepare("DELETE FROM bookings WHERE id = :id");
        $stmt->execute([':id' => $id]);

        json_ok([
            'result' => 'OK',
            'message' => 'Booking deleted.',
        ]);

    default:
        json_error('Unknown action.', 404);
}
