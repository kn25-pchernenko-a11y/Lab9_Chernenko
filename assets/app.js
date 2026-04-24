(function () {
    const state = {
        rooms: [],
        bookings: [],
        scheduler: null,
    };

    const els = {
        capacityFilter: document.getElementById('capacityFilter'),
        reloadBtn: document.getElementById('reloadBtn'),
        openBookingBtn: document.getElementById('openBookingBtn'),
        openRoomBtn: document.getElementById('openRoomBtn'),
        message: document.getElementById('message'),
        scheduler: document.getElementById('scheduler'),
        bookingsTableBody: document.getElementById('bookingsTableBody'),
        roomSelectNew: document.getElementById('roomIdNew'),
        roomSelectEdit: document.getElementById('roomIdEdit'),
        bookingNewModal: document.getElementById('bookingNewModal'),
        bookingEditModal: document.getElementById('bookingEditModal'),
        roomModal: document.getElementById('roomModal'),
        roomForm: document.getElementById('roomForm'),
        newForm: document.getElementById('bookingNewForm'),
        editForm: document.getElementById('bookingEditForm'),
        deleteBookingBtn: document.getElementById('deleteBookingBtn'),
    };

    function setMessage(text) {
        els.message.textContent = text || '';
    }

    function escapeHtml(text) {
        return String(text)
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function roomStatusLabel(status) {
        switch (String(status)) {
            case 'Ready': return 'Готова';
            case 'Cleanup': return 'Прибирання';
            case 'Dirty': return 'Брудна';
            default: return status;
        }
    }

    function roomStatusClass(status) {
        switch (String(status)) {
            case 'Ready': return 'status-ready';
            case 'Cleanup': return 'status-cleanup';
            case 'Dirty': return 'status-dirty';
            default: return 'status-ready';
        }
    }

    function bookingStatusLabel(status) {
        switch (String(status)) {
            case 'New': return 'Нове';
            case 'Confirmed': return 'Підтверджено';
            case 'Arrived': return 'Прибули';
            case 'CheckedOut': return 'Перевірено';
            case 'Expired': return 'Expired';
            default: return status;
        }
    }

    function bookingBarColor(status) {
        switch (String(status)) {
            case 'New': return '#f59e0b';
            case 'Confirmed': return '#22c55e';
            case 'Arrived': return '#3b82f6';
            case 'CheckedOut': return '#6b7280';
            case 'Expired': return '#dc2626';
            default: return '#64748b';
        }
    }

    function formatDateForInput(value) {
        if (!value) return '';
        const str = String(value).trim();
        if (!str) return '';
        if (str.includes('T')) return str;
        return `${str}T00:00:00`;
    }

    function formatDateForTable(value) {
        if (!value) return '';
        return String(value).slice(0, 10);
    }

    function renderRoomOptions(rooms) {
        const options = rooms.map(room => `<option value="${room.id}">${escapeHtml(room.name)} (${room.capacity} міс.)</option>`).join('');
        if (els.roomSelectNew) els.roomSelectNew.innerHTML = options;
        if (els.roomSelectEdit) els.roomSelectEdit.innerHTML = options;
    }

    function renderRoomsPanel(rooms) {
        const rows = rooms.map(room => `
            <tr>
                <td>${escapeHtml(room.name)}</td>
                <td>${escapeHtml(room.capacity)} міс.</td>
                <td><span class="room-pill ${roomStatusClass(room.status)}">${escapeHtml(roomStatusLabel(room.status))}</span></td>
                <td>${Number(room.bookings_count ?? 0)}</td>
            </tr>
        `).join('');

        const panel = document.querySelector('.sidebar .panel');
        if (!panel) return;

        const tableWrap = panel.querySelector('.table-wrap');
        if (tableWrap) {
            tableWrap.innerHTML = `
                <table class="data-table mini-table">
                    <thead>
                        <tr>
                            <th>Кімната</th>
                            <th>Місткість</th>
                            <th>Стан</th>
                            <th>Бронювань</th>
                        </tr>
                    </thead>
                    <tbody>${rows || '<tr><td colspan="4">Немає даних</td></tr>'}</tbody>
                </table>
            `;
        }
    }

    function renderBookingsTable(bookings) {
        if (!els.bookingsTableBody) return;
        if (!bookings.length) {
            els.bookingsTableBody.innerHTML = '<tr><td colspan="8">Немає бронювань</td></tr>';
            return;
        }

        els.bookingsTableBody.innerHTML = bookings.map(item => `
            <tr data-booking-id="${item.id}">
                <td>${escapeHtml(item.id)}</td>
                <td>${escapeHtml(item.text)}</td>
                <td>${escapeHtml(item.room_name || '')}</td>
                <td>${escapeHtml(formatDateForTable(item.start))}</td>
                <td>${escapeHtml(formatDateForTable(item.end))}</td>
                <td><span class="room-pill" style="background:${bookingBarColor(item.status)}">${escapeHtml(bookingStatusLabel(item.status))}</span></td>
                <td>${Number(item.paid || 0)}%</td>
                <td><button type="button" class="row-action" data-edit-booking="${item.id}">Редагувати</button></td>
            </tr>
        `).join('');

        els.bookingsTableBody.querySelectorAll('[data-edit-booking]').forEach(btn => {
            btn.addEventListener('click', () => {
                const id = Number(btn.getAttribute('data-edit-booking'));
                const booking = state.bookings.find(b => Number(b.id) === id);
                if (booking) openEditBookingModal(booking);
            });
        });

        els.bookingsTableBody.querySelectorAll('tr[data-booking-id]').forEach(row => {
            row.addEventListener('dblclick', () => {
                const id = Number(row.getAttribute('data-booking-id'));
                const booking = state.bookings.find(b => Number(b.id) === id);
                if (booking) openEditBookingModal(booking);
            });
        });
    }

    function openModal(modal) {
        modal.classList.remove('hidden');
        modal.setAttribute('aria-hidden', 'false');
    }

    function closeModal(modal) {
        modal.classList.add('hidden');
        modal.setAttribute('aria-hidden', 'true');
    }

    function fillBookingForm(prefix, data = {}) {
        const id = document.getElementById(`bookingId${prefix}`);
        const guestName = document.getElementById(`guestName${prefix}`);
        const roomId = document.getElementById(`roomId${prefix}`);
        const startDate = document.getElementById(`startDate${prefix}`);
        const endDate = document.getElementById(`endDate${prefix}`);
        const status = document.getElementById(`status${prefix}`);
        const paid = document.getElementById(`paid${prefix}`);
        const note = document.getElementById(`note${prefix}`);

        if (id) id.value = data.id || '';
        if (guestName) guestName.value = data.text || data.guest_name || '';
        if (roomId) roomId.value = String(data.room_id || data.resource || (state.rooms[0] ? state.rooms[0].id : ''));
        if (startDate) startDate.value = formatDateForInput(data.start || data.start_date || '');
        if (endDate) endDate.value = formatDateForInput(data.end || data.end_date || '');
        if (status) status.value = data.status || 'New';
        if (paid) paid.value = String(data.paid ?? 0);
        if (note) note.value = data.note || '';
    }

    function getBookingFormData(prefix) {
        return {
            id: Number(document.getElementById(`bookingId${prefix}`).value || 0),
            guest_name: document.getElementById(`guestName${prefix}`).value.trim(),
            room_id: Number(document.getElementById(`roomId${prefix}`).value),
            start_date: document.getElementById(`startDate${prefix}`).value,
            end_date: document.getElementById(`endDate${prefix}`).value,
            status: document.getElementById(`status${prefix}`)?.value || 'New',
            paid: Number(document.getElementById(`paid${prefix}`)?.value || 0),
            note: document.getElementById(`note${prefix}`)?.value.trim() || '',
        };
    }

    async function fetchRooms() {
        const capacity = Number(els.capacityFilter.value || 0);
        const response = await $.getJSON('api/get_rooms.php', { capacity });
        return response.rooms || [];
    }

    async function fetchBookings() {
        const capacity = Number(els.capacityFilter.value || 0);
        const response = await $.getJSON('api/get_bookings.php', {
            capacity,
            start: state.scheduler.startDate.toString('yyyy-MM-dd'),
            end: state.scheduler.startDate.addDays(state.scheduler.days).toString('yyyy-MM-dd'),
        });
        return response.bookings || [];
    }

    function updateScheduler() {
        if (!state.scheduler) return;
        state.scheduler.update({
            resources: state.rooms.map(room => ({
                id: String(room.id),
                name: room.name,
                capacity: room.capacity,
                status: room.status,
            })),
            events: state.bookings,
        });
    }

    async function loadData() {
        setMessage('Завантаження даних...');
        try {
            const [rooms, bookings] = await Promise.all([fetchRooms(), fetchBookings()]);
            state.rooms = rooms;
            state.bookings = bookings;

            renderRoomOptions(rooms);
            renderRoomsPanel(rooms);
            renderBookingsTable(bookings);
            updateScheduler();

            setMessage('Дані завантажено.');
        } catch (error) {
            console.error(error);
            setMessage('Помилка завантаження даних.');
        }
    }

    async function postJson(url, payload) {
        return $.ajax({
            url,
            method: 'POST',
            data: JSON.stringify(payload),
            contentType: 'application/json; charset=utf-8',
            dataType: 'json',
        });
    }

    function openNewBookingModal(resourceId, startDate, endDate) {
        fillBookingForm('New', {
            resource: resourceId,
            start: startDate,
            end: endDate,
            status: 'New',
            paid: 0,
            note: '',
        });
        openModal(els.bookingNewModal);
    }

    function openEditBookingModal(data) {
        fillBookingForm('Edit', data);
        openModal(els.bookingEditModal);
    }

    async function submitBooking(prefix) {
        const payload = getBookingFormData(prefix);
        if (!payload.guest_name) {
            setMessage('Вкажіть ПІБ гостя.');
            return;
        }
        if (!payload.room_id) {
            setMessage('Виберіть номер.');
            return;
        }
        if (!payload.start_date || !payload.end_date) {
            setMessage('Вкажіть дати бронювання.');
            return;
        }

        try {
            const url = prefix === 'New' ? 'api/create_booking.php' : 'api/update_booking.php';
            const response = await postJson(url, payload);
            setMessage(response.message || 'Збережено.');
            closeModal(prefix === 'New' ? els.bookingNewModal : els.bookingEditModal);
            await loadData();
        } catch (error) {
            console.error(error);
            setMessage(error?.responseJSON?.message || 'Помилка збереження бронювання.');
        }
    }

    async function deleteSelectedBooking() {
        const id = Number(document.getElementById('bookingIdEdit').value || 0);
        if (!id) return;
        if (!confirm('Видалити бронювання?')) return;

        try {
            const response = await postJson('api/delete_booking.php', { id });
            setMessage(response.message || 'Бронювання видалено.');
            closeModal(els.bookingEditModal);
            await loadData();
        } catch (error) {
            console.error(error);
            setMessage(error?.responseJSON?.message || 'Помилка видалення.');
        }
    }

    async function createRoom(event) {
        event.preventDefault();

        const payload = {
            name: document.getElementById('roomName').value.trim(),
            capacity: Number(document.getElementById('roomCapacity').value || 0),
            status: document.getElementById('roomStatus').value,
        };

        try {
            const response = await postJson('api/create_room.php', payload);
            setMessage(response.message || 'Кімнату додано.');
            closeModal(els.roomModal);
            els.roomForm.reset();
            await loadData();
        } catch (error) {
            console.error(error);
            setMessage(error?.responseJSON?.message || 'Помилка додавання кімнати.');
        }
    }

    function initScheduler() {
        const today = new DayPilot.Date();
        const startDate = today.firstDayOfMonth();

        state.scheduler = new DayPilot.Scheduler('scheduler', {
            startDate,
            days: startDate.daysInMonth(),
            scale: 'Day',
            timeHeaders: [
                { groupBy: 'Month', format: 'MMMM yyyy' },
                { groupBy: 'Day', format: 'd' },
            ],
            cellWidth: 42,
            cellWidthSpec: 'Auto',
            rowMinHeight: 54,
            allowEventOverlap: false,
            showNonBusiness: false,
            treeEnabled: false,
            rowHeaderColumns: [
                { title: 'Room', display: 'name' },
                { title: 'Capacity', display: 'capacity' },
                { title: 'Status', display: 'status' },
            ],
            eventMoveHandling: 'Update',
            eventResizeHandling: 'Update',
            timeRangeSelectedHandling: 'Enabled',
            eventClickHandling: 'JavaScript',
            onBeforeRowHeaderRender: (args) => {
                args.row.columns[1].html = `${args.row.data.capacity} міс.`;
                const statusText = roomStatusLabel(args.row.data.status || 'Ready');
                const statusClass = roomStatusClass(args.row.data.status || 'Ready');
                args.row.columns[2].html = `<span class="room-pill ${statusClass}">${escapeHtml(statusText)}</span>`;
            },
            onBeforeEventRender: (args) => {
                const start = new DayPilot.Date(args.data.start);
                const end = new DayPilot.Date(args.data.end);
                const color = bookingBarColor(args.data.status || 'New');
                const note = args.data.note ? `<div class="booking-event__meta">${escapeHtml(args.data.note)}</div>` : '';

                args.data.barColor = color;
                args.data.borderColor = color;
                args.data.backColor = '#fff';
                args.data.html = `
                    <div class="booking-event">
                        <div class="booking-event__name">${escapeHtml(args.data.text)}</div>
                        <div class="booking-event__meta">${escapeHtml(args.data.room_name || '')} • ${args.data.room_capacity || ''} міс.</div>
                        <div class="booking-event__meta">${start.toString('d/M/yyyy')} - ${end.toString('d/M/yyyy')}</div>
                        <div class="booking-event__meta">Статус: ${escapeHtml(bookingStatusLabel(args.data.status || 'New'))}</div>
                        <div class="booking-event__meta">Оплачено: ${Number(args.data.paid || 0)}%</div>
                        ${note}
                    </div>
                `;
            },
            onTimeRangeSelected: (args) => {
                openNewBookingModal(args.resource, args.start.toString('yyyy-MM-dd'), args.end.toString('yyyy-MM-dd'));
                state.scheduler.clearSelection();
            },
            onEventClicked: (args) => {
                openEditBookingModal(args.e.data);
            },
            onEventMoved: async (args) => {
                const e = args.e.data;
                try {
                    await postJson('api/update_booking.php', {
                        id: Number(e.id),
                        guest_name: e.text,
                        room_id: Number(args.newResource),
                        start_date: args.newStart.toString('yyyy-MM-dd'),
                        end_date: args.newEnd.toString('yyyy-MM-dd'),
                        status: e.status,
                        paid: Number(e.paid || 0),
                        note: e.note || '',
                    });
                    setMessage('Бронювання переміщено.');
                    await loadData();
                } catch (error) {
                    console.error(error);
                    setMessage(error?.responseJSON?.message || 'Не вдалося перемістити бронювання.');
                    await loadData();
                }
            },
            onEventResized: async (args) => {
                const e = args.e.data;
                try {
                    await postJson('api/update_booking.php', {
                        id: Number(e.id),
                        guest_name: e.text,
                        room_id: Number(e.resource),
                        start_date: args.newStart.toString('yyyy-MM-dd'),
                        end_date: args.newEnd.toString('yyyy-MM-dd'),
                        status: e.status,
                        paid: Number(e.paid || 0),
                        note: e.note || '',
                    });
                    setMessage('Розмір бронювання оновлено.');
                    await loadData();
                } catch (error) {
                    console.error(error);
                    setMessage(error?.responseJSON?.message || 'Не вдалося змінити розмір бронювання.');
                    await loadData();
                }
            },
        });

        state.scheduler.init();
        loadData();
    }

    document.addEventListener('DOMContentLoaded', () => {
        initScheduler();

        els.reloadBtn.addEventListener('click', loadData);
        els.capacityFilter.addEventListener('change', loadData);

        els.openBookingBtn.addEventListener('click', () => openNewBookingModal(state.rooms[0]?.id || '', state.scheduler.startDate.toString('yyyy-MM-dd'), state.scheduler.startDate.addDays(1).toString('yyyy-MM-dd')));
        els.openRoomBtn.addEventListener('click', () => openModal(els.roomModal));

        document.querySelectorAll('.modal-close').forEach(btn => {
            btn.addEventListener('click', () => {
                const target = btn.getAttribute('data-target');
                if (target) closeModal(document.getElementById(target));
            });
        });

        els.bookingNewModal.querySelector('.modal__backdrop').addEventListener('click', () => closeModal(els.bookingNewModal));
        els.bookingEditModal.querySelector('.modal__backdrop').addEventListener('click', () => closeModal(els.bookingEditModal));
        els.roomModal.querySelector('.modal__backdrop').addEventListener('click', () => closeModal(els.roomModal));

        els.newForm.addEventListener('submit', (event) => {
            event.preventDefault();
            submitBooking('New');
        });

        els.editForm.addEventListener('submit', (event) => {
            event.preventDefault();
            submitBooking('Edit');
        });

        els.deleteBookingBtn?.addEventListener('click', deleteSelectedBooking);
        els.roomForm.addEventListener('submit', createRoom);
    });
})();
