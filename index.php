<?php
declare(strict_types=1);
?>
<!DOCTYPE html>
<html lang="uk">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Бронювання номерів готелю</title>
    <link rel="stylesheet" href="assets/style.css">
    <script src="https://code.jquery.com/jquery-3.7.1.min.js"></script>
    <script src="lib/daypilot-all.min.js"></script>
</head>
<body>
    <header class="topbar">
        <div>
            <div class="topbar__title">Система бронювання номерів готелю</div>
            <div class="topbar__subtitle">PHP + MySQL + HTML5 + AJAX + DayPilot</div>
        </div>
        <div class="topbar__actions">
            <button type="button" id="openBookingBtn" class="primary">Нове бронювання</button>
            <button type="button" id="openRoomBtn" class="secondary">Нова кімната</button>
        </div>
    </header>

    <main class="layout">
        <section class="controls card">
            <div class="control-group">
                <label for="capacityFilter">Показувати кімнати:</label>
                <select id="capacityFilter">
                    <option value="0">Усі</option>
                    <option value="1">1 місце</option>
                    <option value="2">2 місця</option>
                    <option value="3">3 місця</option>
                    <option value="4">4 місця</option>
                    <option value="5">5 місць</option>
                </select>
            </div>

            <div class="control-group">
                <button type="button" id="reloadBtn" class="primary">Оновити дані</button>
                <span id="message" class="message"></span>
            </div>
        </section>

        <section class="content">
            <aside class="sidebar">
                <?php require __DIR__ . '/partials/rooms.php'; ?>
                <?php require __DIR__ . '/partials/booking_statuses.php'; ?>
            </aside>

            <section class="scheduler-column">
                <section class="scheduler-card card">
                    <div class="scheduler-head">
                        <div>
                            <h2>Планувальник бронювань</h2>
                            <div class="scheduler-hint">Перетягуйте бронювання, змінюйте розмір і відкривайте редактор одним кліком</div>
                        </div>
                    </div>
                    <div id="scheduler"></div>
                </section>

                <section class="bookings-card card">
                    <div class="scheduler-head">
                        <div>
                            <h2>Бронювання у вигляді таблиці</h2>
                            <div class="scheduler-hint">Натисніть на рядок, щоб редагувати бронювання</div>
                        </div>
                    </div>
                    <div class="table-wrap">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>ID</th>
                                    <th>Гість</th>
                                    <th>Кімната</th>
                                    <th>Заїзд</th>
                                    <th>Виїзд</th>
                                    <th>Статус</th>
                                    <th>Оплата</th>
                                    <th>Дії</th>
                                </tr>
                            </thead>
                            <tbody id="bookingsTableBody">
                                <tr><td colspan="8">Завантаження...</td></tr>
                            </tbody>
                        </table>
                    </div>
                </section>
            </section>
        </section>
    </main>

    <?php require __DIR__ . '/forms/booking_new.php'; ?>
    <?php require __DIR__ . '/forms/booking_edit.php'; ?>
    <?php require __DIR__ . '/forms/room_form.php'; ?>

    <script src="assets/app.js"></script>
</body>
</html>
