<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/helpers.php';

$capacity = isset($_GET['capacity']) ? (int)$_GET['capacity'] : 0;

$sql = "SELECT id, name, capacity, status
        FROM rooms
        WHERE (? = 0 OR capacity = ?)
        ORDER BY name";
$stmt = $pdo->prepare($sql);
$stmt->execute([$capacity, $capacity]);

json_ok([
    'result' => 'OK',
    'rooms' => $stmt->fetchAll(),
]);
