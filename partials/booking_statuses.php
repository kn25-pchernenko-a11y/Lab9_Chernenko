<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/helpers.php';

$statuses = [
    'New' => ['label' => booking_status_label('New'), 'color' => booking_status_color('New')],
    'Confirmed' => ['label' => booking_status_label('Confirmed'), 'color' => booking_status_color('Confirmed')],
    'Arrived' => ['label' => booking_status_label('Arrived'), 'color' => booking_status_color('Arrived')],
    'CheckedOut' => ['label' => booking_status_label('CheckedOut'), 'color' => booking_status_color('CheckedOut')],
    'Expired' => ['label' => booking_status_label('Expired'), 'color' => booking_status_color('Expired')],
];
?>
<div class="panel">
    <h3>Стани бронювання</h3>
    <div class="status-list">
        <?php foreach ($statuses as $item): ?>
            <div class="status-item">
                <span class="status-bar" style="background: <?= htmlspecialchars($item['color']) ?>"></span>
                <span><?= htmlspecialchars($item['label']) ?></span>
            </div>
        <?php endforeach; ?>
    </div>
</div>
