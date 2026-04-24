<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$capacityFilter = isset($_GET['capacity']) ? (int)$_GET['capacity'] : 0;

$sql = "SELECT r.id, r.name, r.capacity, r.status,
               COUNT(b.id) AS bookings_count
        FROM rooms r
        LEFT JOIN bookings b ON b.room_id = r.id
        WHERE (? = 0 OR r.capacity = ?)
        GROUP BY r.id, r.name, r.capacity, r.status
        ORDER BY r.name";
$stmt = $pdo->prepare($sql);
$stmt->execute([$capacityFilter, $capacityFilter]);
$rooms = $stmt->fetchAll();
?>
<div class="panel">
    <h3>Кімнати та їх стан</h3>
    <div class="table-wrap">
        <table class="data-table mini-table">
            <thead>
                <tr>
                    <th>Кімната</th>
                    <th>Місткість</th>
                    <th>Стан</th>
                    <th>Бронювань</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($rooms as $room): ?>
                    <tr>
                        <td><?= htmlspecialchars($room['name']) ?></td>
                        <td><?= (int)$room['capacity'] ?> міс.</td>
                        <td><span class="room-pill <?= room_status_class((string)$room['status']) ?>"><?= htmlspecialchars(room_status_label((string)$room['status'])) ?></span></td>
                        <td><?= (int)$room['bookings_count'] ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
