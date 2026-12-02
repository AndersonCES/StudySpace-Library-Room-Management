// Booking form: member search chips, capacity check, date/time checks.
document.addEventListener('DOMContentLoaded', function () {
    const form        = document.getElementById('booking-form');
    if (!form) return;

    const searchInput = document.getElementById('member_search');
    const suggestions = document.getElementById('suggestions');
    const chipsBox    = document.getElementById('member_chips');
    const hidden      = document.getElementById('members_hidden');
    const roomSelect  = document.getElementById('room_id');
    const dateInput   = document.getElementById('booking_date');
    const startInput  = document.getElementById('start_time');
    const endInput    = document.getElementById('end_time');
    const capacityNote = document.getElementById('capacity-note');
    const formError   = document.getElementById('form-error');

    // Longest allowed booking (set by the server in booking_form.php)
    const maxMinutes = parseInt(form.dataset.maxMinutes || '120', 10);
    function toMin(t) {
        const p = t.split(':').map(Number);
        return p[0] * 60 + p[1];
    }

    let members = JSON.parse(chipsBox.dataset.initial || '[]');
    let timer = null;

    // Block past dates in the date picker
    const today = new Date();
    dateInput.min = today.getFullYear() + '-' +
        String(today.getMonth() + 1).padStart(2, '0') + '-' +
        String(today.getDate()).padStart(2, '0');

    function capacity() {
        const option = roomSelect.options[roomSelect.selectedIndex];
        return option && option.dataset.capacity ? parseInt(option.dataset.capacity, 10) : null;
    }

    function updateCapacityNote() {
        const total = members.length + 1;
        const max = capacity();
        capacityNote.classList.remove('hint-warn');
        if (members.length === 0) {
            capacityNote.textContent = 'Add at least one more person. A discussion room needs a minimum of 2 people.';
            capacityNote.classList.add('hint-warn');
        } else if (max === null) {
            capacityNote.textContent = 'Select a room to see its capacity. Participants so far: ' + total + '.';
        } else if (total > max) {
            capacityNote.textContent = total + ' participants is over this room\'s limit of ' + max + '. Remove someone or pick a bigger room.';
            capacityNote.classList.add('hint-warn');
        } else {
            capacityNote.textContent = total + ' of ' + max + ' places used (including you).';
        }
    }

    function renderChips() {
        chipsBox.textContent = '';
        if (members.length === 0) {
            const empty = document.createElement('span');
            empty.className = 'chips-empty';
            empty.textContent = 'No additional members added yet.';
            chipsBox.appendChild(empty);
        }
        members.forEach(function (member, index) {
            const chip = document.createElement('span');
            chip.className = 'chip';
            chip.textContent = member.name + ' (' + member.id + ')';

            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'chip-remove';
            remove.setAttribute('aria-label', 'Remove ' + member.name);
            remove.innerHTML = '&times;';
            remove.addEventListener('click', function () {
                members.splice(index, 1);
                renderChips();
            });
            chip.appendChild(remove);
            chipsBox.appendChild(chip);
        });
        hidden.value = members.map(function (m) { return m.id; }).join(',');
        updateCapacityNote();
    }

    function showSuggestions(list) {
        suggestions.textContent = '';
        const fresh = list.filter(function (s) {
            return !members.some(function (m) { return m.id === s.student_id; });
        });
        if (fresh.length === 0) {
            suggestions.classList.remove('open');
            return;
        }
        fresh.forEach(function (student) {
            const item = document.createElement('button');
            item.type = 'button';
            item.className = 'suggestion';
            item.textContent = student.full_name + ' (' + student.student_id + ')';
            item.addEventListener('click', function () {
                members.push({ id: student.student_id, name: student.full_name });
                renderChips();
                searchInput.value = '';
                suggestions.classList.remove('open');
            });
            suggestions.appendChild(item);
        });
        suggestions.classList.add('open');
    }

    searchInput.addEventListener('input', function () {
        clearTimeout(timer);
        const query = searchInput.value.trim();
        if (query === '') {
            suggestions.classList.remove('open');
            return;
        }
        timer = setTimeout(function () {
            fetch('search_students.php?q=' + encodeURIComponent(query))
                .then(function (response) { return response.json(); })
                .then(showSuggestions)
                .catch(function () { suggestions.classList.remove('open'); });
        }, 200);
    });

    document.addEventListener('click', function (event) {
        if (!searchInput.contains(event.target) && !suggestions.contains(event.target)) {
            suggestions.classList.remove('open');
        }
    });

    // End-time options must be later than the start time, and within the maximum length
    function syncEndTimes() {
        const start = startInput.value;
        let firstEnabled = null;
        Array.from(endInput.options).forEach(function (option) {
            if (option.value === '') return;
            option.disabled = start !== '' && (
                option.value <= start ||
                toMin(option.value) - toMin(start) > maxMinutes
            );
            if (!option.disabled && firstEnabled === null) firstEnabled = option;
        });
        const current = endInput.options[endInput.selectedIndex];
        if (start !== '' && (endInput.value === '' || current.disabled)) {
            // Suggest a one-hour booking, or the latest slot if that is not possible
            const [h, m] = start.split(':').map(Number);
            const target = String(Math.floor((h * 60 + m + 60) / 60)).padStart(2, '0') + ':' + String((m)).padStart(2, '0');
            const match = Array.from(endInput.options).find(function (o) { return o.value === target && !o.disabled; });
            const enabled = Array.from(endInput.options).filter(function (o) { return o.value !== '' && !o.disabled; });
            endInput.value = match ? match.value : (enabled.length ? enabled[enabled.length - 1].value : '');
        }
    }
    startInput.addEventListener('change', syncEndTimes);
    syncEndTimes();

    roomSelect.addEventListener('change', updateCapacityNote);

    // Client-side checks before the form is sent (the server re-checks everything)
    form.addEventListener('submit', function (event) {
        let message = '';
        if (startInput.value && endInput.value && endInput.value <= startInput.value) {
            message = 'End time must be later than the start time.';
        } else if (startInput.value && endInput.value && toMin(endInput.value) - toMin(startInput.value) > maxMinutes) {
            message = 'A booking can be at most ' + (maxMinutes / 60) + ' hours long.';
        } else if (members.length < 1) {
            message = 'Add at least one group member. A discussion room needs a minimum of 2 people.';
        } else if (capacity() !== null && members.length + 1 > capacity()) {
            message = 'Your group is larger than this room allows.';
        }
        formError.hidden = message === '';
        formError.textContent = message;
        if (message) {
            event.preventDefault();
            formError.scrollIntoView({ behavior: 'smooth', block: 'center' });
        }
    });

    renderChips();
});
