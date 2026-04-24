<?php
declare(strict_types=1);

$config = require __DIR__ . '/../config.php';

$db = $config['db'];

$dsn = sprintf(
    'mysql:host=%s;port=%d;dbname=%s;charset=%s',
    $db['host'],
    (int)$db['port'],
    $db['dbname'],
    $db['charset']
);

try {
    $pdo = new PDO(
        $dsn,
        $db['user'],
        $db['pass'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (Throwable $e) {
    http_response_code(500);
    echo '<h1>Помилка підключення до бази даних</h1>';
    echo '<p>Перевірте файл <code>config.php</code> та імпорт <code>db.sql</code>.</p>';
    exit;
}
