<?php
declare(strict_types=1);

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
    header('Content-Type: application/json; charset=utf-8');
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

function room_status_label(string $status): string
{
    return match ($status) {
        'Ready' => 'Готова',
        'Cleanup' => 'Прибирання',
        'Dirty' => 'Брудна',
        default => $status,
    };
}

function booking_status_label(string $status): string
{
    return match ($status) {
        'New' => 'Нове',
        'Confirmed' => 'Підтверджено',
        'Arrived' => 'Прибули',
        'CheckedOut' => 'Перевірено',
        'Expired' => 'Expired',
        default => $status,
    };
}

function booking_status_color(string $status): string
{
    return match ($status) {
        'New' => '#f59e0b',
        'Confirmed' => '#22c55e',
        'Arrived' => '#3b82f6',
        'CheckedOut' => '#6b7280',
        'Expired' => '#dc2626',
        default => '#64748b',
    };
}

function room_status_class(string $status): string
{
    return match ($status) {
        'Ready' => 'status-ready',
        'Cleanup' => 'status-cleanup',
        'Dirty' => 'status-dirty',
        default => 'status-ready',
    };
}

function normalize_booking_date(string $value): string
{
    $value = trim($value);
    if ($value === '') {
        return '';
    }

    $value = str_replace('T', ' ', $value);

    try {
        return (new DateTimeImmutable($value))->format('Y-m-d');
    } catch (Throwable $e) {
        return '';
    }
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
