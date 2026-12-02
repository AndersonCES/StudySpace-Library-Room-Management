<?php
// Shared by book.php and edit_booking.php.
// Expects: $action, $form (array), $rooms (array), $initial_members (array), $submit_label
?>
<form action="<?php echo e($action); ?>" method="post" class="card form-grid" id="booking-form" data-max-minutes="<?php echo (int) MAX_BOOKING_MINUTES; ?>">

    <div class="field full">
        <span class="label">Booked by</span>
        <span class="badge badge-dark"><?php echo e($_SESSION['full_name']); ?> (<?php echo e($booker_id); ?>)</span>
    </div>

    <div class="field full">
        <label for="room_id">Room</label>
        <select id="room_id" name="room_id" required>
            <option value="" disabled <?php echo (int) $form['room_id'] === 0 ? 'selected' : ''; ?>>Select a discussion room</option>
            <?php foreach ($rooms as $room): ?>
                <option value="<?php echo (int) $room['room_id']; ?>"
                        data-capacity="<?php echo (int) $room['capacity']; ?>"
                        <?php echo (int) $form['room_id'] === (int) $room['room_id'] ? 'selected' : ''; ?>>
                    <?php echo e($room['room_name'] . ' - ' . $room['location'] . ' (up to ' . $room['capacity'] . ' people)'); ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>

    <div class="field">
        <label for="booking_date">Date</label>
        <input type="date" id="booking_date" name="booking_date" value="<?php echo e($form['booking_date']); ?>" required>
    </div>

    <?php
    $slots     = time_slots();
    $start_val = substr($form['start_time'], 0, 5);
    $end_val   = substr($form['end_time'], 0, 5);
    ?>
    <div class="field-pair">
        <div class="field">
            <label for="start_time">Start time</label>
            <select id="start_time" name="start_time" required>
                <option value="" disabled <?php echo $start_val === '' ? 'selected' : ''; ?>>Select</option>
                <?php foreach (array_slice($slots, 0, -1) as $t): ?>
                    <option value="<?php echo e($t); ?>" <?php echo $t === $start_val ? 'selected' : ''; ?>><?php echo e(format_time($t)); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="end_time">End time</label>
            <select id="end_time" name="end_time" required>
                <option value="" disabled <?php echo $end_val === '' ? 'selected' : ''; ?>>Select</option>
                <?php foreach (array_slice($slots, 1) as $t): ?>
                    <option value="<?php echo e($t); ?>" <?php echo $t === $end_val ? 'selected' : ''; ?>><?php echo e(format_time($t)); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
    </div>
    <p class="hint full">Bookings run in <?php echo SLOT_MINUTES; ?>-minute steps, from <?php echo e(format_time(OPEN_TIME)); ?> to <?php echo e(format_time(CLOSE_TIME)); ?>, for up to <?php echo MAX_BOOKING_MINUTES / 60; ?> hours.</p>

    <div class="field full member-search">
        <label for="member_search">Group members (at least 1 required)</label>
        <div class="search-field">
            <input type="text" id="member_search" placeholder="Search by name or student ID" autocomplete="off">
            <div id="suggestions" class="suggestions"></div>
        </div>
        <div id="member_chips" class="chips" data-initial="<?php echo e(json_encode($initial_members)); ?>"></div>
        <input type="hidden" name="members" id="members_hidden" value="<?php echo e($form['members']); ?>">
        <p class="hint" id="capacity-note">Select a room to see its capacity.</p>
    </div>

    <div class="field full">
        <label for="notes">Notes (optional)</label>
        <textarea id="notes" name="notes" rows="3" maxlength="255" placeholder="What will you be working on?"><?php echo e($form['notes']); ?></textarea>
    </div>

    <p class="form-error full" id="form-error" role="alert" hidden></p>

    <div class="form-actions full">
        <a href="<?php echo e($cancel_href); ?>" class="btn btn-ghost">Back</a>
        <button type="submit" class="btn btn-primary"><?php echo e($submit_label); ?></button>
    </div>
</form>
