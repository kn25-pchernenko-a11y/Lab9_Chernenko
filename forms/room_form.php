<?php
declare(strict_types=1);
?>
<div class="modal hidden" id="roomModal" aria-hidden="true">
    <div class="modal__backdrop"></div>
    <div class="modal__panel">
        <div class="modal__header">
            <h2>Нова кімната</h2>
            <button type="button" class="icon-btn modal-close" data-target="roomModal">×</button>
        </div>

        <form class="modal__form" id="roomForm">
            <label>
                Назва кімнати
                <input type="text" id="roomName" name="name" required placeholder="Напр. Room 6">
            </label>

            <div class="form-grid">
                <label>
                    Місткість
                    <input type="number" id="roomCapacity" name="capacity" min="1" max="10" value="1" required>
                </label>

                <label>
                    Стан
                    <select id="roomStatus" name="status">
                        <option value="Ready">Готова</option>
                        <option value="Cleanup">Прибирання</option>
                        <option value="Dirty">Брудна</option>
                    </select>
                </label>
            </div>

            <div class="modal__actions">
                <button type="submit" class="primary">Додати кімнату</button>
                <button type="button" class="secondary modal-close" data-target="roomModal">Скасувати</button>
            </div>
        </form>
    </div>
</div>
