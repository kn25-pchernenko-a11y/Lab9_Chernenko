<?php
declare(strict_types=1);
/** @var string $mode */
$prefix = $mode === 'edit' ? 'Edit' : 'New';
$modalId = $mode === 'edit' ? 'bookingEditModal' : 'bookingNewModal';
$formId = $mode === 'edit' ? 'bookingEditForm' : 'bookingNewForm';
$title = $mode === 'edit' ? 'Edit Reservation' : 'New Reservation';
$buttonText = $mode === 'edit' ? 'Save' : 'Save';
$deleteVisible = $mode === 'edit';
?>
<div class="modal hidden" id="<?= $modalId ?>" aria-hidden="true">
    <div class="modal__backdrop"></div>
    <div class="modal__panel modal__panel--compact">
        <div class="modal__header modal__header--big">
            <h2><?= $title ?></h2>
            <button type="button" class="icon-btn modal-close" data-target="<?= $modalId ?>">×</button>
        </div>

        <form class="modal__form booking-form" id="<?= $formId ?>">
            <input type="hidden" name="id" id="bookingId<?= $prefix ?>">

            <label>
                Name:
                <input type="text" name="guest_name" id="guestName<?= $prefix ?>" required>
            </label>

            <label>
                Start:
                <input type="datetime-local" name="start_date" id="startDate<?= $prefix ?>" step="1" required>
            </label>

            <label>
                End:
                <input type="datetime-local" name="end_date" id="endDate<?= $prefix ?>" step="1" required>
            </label>

            <label>
                Room:
                <select name="room_id" id="roomId<?= $prefix ?>" required></select>
            </label>

            <?php if ($mode === 'edit'): ?>
            <label>
                Status:
                <select name="status" id="status<?= $prefix ?>" required>
                    <option value="New">New</option>
                    <option value="Confirmed">Confirmed</option>
                    <option value="Arrived">Arrived</option>
                    <option value="CheckedOut">CheckedOut</option>
                    <option value="Expired">Expired</option>
                </select>
            </label>

            <label>
                Paid:
                <select name="paid" id="paid<?= $prefix ?>">
                    <option value="0">0%</option>
                    <option value="25">25%</option>
                    <option value="50">50%</option>
                    <option value="75">75%</option>
                    <option value="100">100%</option>
                </select>
            </label>
            <?php endif; ?>

            <label>
                Додаткова інформація:
                <textarea name="note" id="note<?= $prefix ?>" rows="3" placeholder="Телефон, побажання, примітка..."></textarea>
            </label>

            <div class="modal__actions modal__actions--left">
                <button type="submit" class="primary"><?= $buttonText ?></button>
                <?php if ($deleteVisible): ?>
                    <button type="button" class="danger booking-delete" id="deleteBookingBtn">Delete</button>
                <?php endif; ?>
                <button type="button" class="secondary modal-close" data-target="<?= $modalId ?>">Cancel</button>
            </div>
        </form>
    </div>
</div>
