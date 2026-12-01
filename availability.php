<?php
require_once 'functions.php';

// Selected date (defaults to today)
$today = date('Y-m-d');
$date  = $_GET['date'] ?? $today;
$parsed = DateTime::createFromFormat('Y-m-d', $date);
if (!$parsed || $parsed->format('Y-m-d') !== $date) {
    $date = $today;
}
$prev_date = date('Y-m-d', strtotime("$date -1 day"));
$next_date = date('Y-m-d', strtotime("$date +1 day"));

$can_book   = is_logged_in() && !is_admin();
$open_hour  = (int) substr(OPEN_TIME, 0, 2);
$close_hour = (int) substr(CLOSE_TIME, 0, 2);
$slots      = array_slice(time_slots(), 0, -1);   // start time of every cell
$per_hour   = max(1, intdiv(60, SLOT_MINUTES));
$now_min    = to_minutes(date('H:i'));

$rooms = $conn->query("SELECT room_id, room_name, capacity, location, status FROM rooms ORDER BY room_name")->fetch_all(MYSQLI_ASSOC);

// Booked ranges per room for the chosen date, in minutes since midnight
$booked = [];
$stmt = $conn->prepare("SELECT room_id, start_time, end_time FROM bookings WHERE booking_date = ?");
$stmt->bind_param("s", $date);
$stmt->execute();
$res = $stmt->get_result();
while ($b = $res->fetch_assoc()) {
    $booked[$b['room_id']][] = [to_minutes($b['start_time']), to_minutes($b['end_time'])];
}
$stmt->close();

function is_busy(array $ranges, int $slot_start): bool
{
    foreach ($ranges as [$start, $end]) {
        if ($start < $slot_start + SLOT_MINUTES && $end > $slot_start) {
            return true;
        }
    }
    return false;
}

// A state per room per slot: free / busy / maint (maintenance) / off (already past)
$rows = [];
foreach ($rooms as $room) {
    $maintenance = $room['status'] !== 'Available';
    $cells = [];
    foreach ($slots as $slot) {
        $minute = to_minutes($slot);
        $past   = $date < $today || ($date === $today && $minute < $now_min);

        if ($maintenance) {
            $cells[$slot] = 'maint';
        } elseif ($past) {
            $cells[$slot] = 'off';
        } elseif (is_busy($booked[$room['room_id']] ?? [], $minute)) {
            $cells[$slot] = 'busy';
        } else {
            $cells[$slot] = 'free';
        }
    }
    $rows[] = ['room' => $room, 'maintenance' => $maintenance, 'cells' => $cells];
}

$page_title = 'Room Availability';
include 'header.php';
?>
        <div class="container section">
            <div class="page-head">
                <h1>Room availability</h1>
                <p class="muted">See when each room is free.<?php echo $can_book ? ' Select a free time to start a booking.' : ''; ?></p>
            </div>

            <section class="card">
                <div class="card-head">
                    <h2><?php echo e(date('l, j F Y', strtotime($date))); ?></h2>

                    <form action="availability.php" method="get" class="date-nav">
                        <a href="availability.php?date=<?php echo e($prev_date); ?>" class="icon-btn" aria-label="Previous day">&larr;</a>
                        <label class="visually-hidden" for="date">Choose a date</label>
                        <input type="date" id="date" name="date" value="<?php echo e($date); ?>" data-autosubmit>
                        <a href="availability.php?date=<?php echo e($next_date); ?>" class="icon-btn" aria-label="Next day">&rarr;</a>
                        <?php if ($date !== $today): ?>
                            <a href="availability.php" class="btn btn-outline btn-sm">Today</a>
                        <?php endif; ?>
                        <noscript><button type="submit" class="btn btn-outline btn-sm">Go</button></noscript>
                    </form>
                </div>

                <div class="table-wrap">
                    <table class="avail-table">
                        <colgroup>
                            <col class="col-room">
                            <col span="<?php echo count($slots); ?>">
                        </colgroup>
                        <thead>
                            <tr>
                                <th scope="col"><span class="visually-hidden">Room</span></th>
                                <?php for ($h = $open_hour; $h < $close_hour; $h++): ?>
                                    <th scope="col" colspan="<?php echo $per_hour; ?>"><?php echo e(date('g A', strtotime(sprintf('%02d:00', $h)))); ?></th>
                                <?php endfor; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rows as $row): ?>
                                <?php $room = $row['room']; ?>
                                <tr>
                                    <th scope="row">
                                        <?php echo e($room['room_name']); ?>
                                        <small><?php echo (int) $room['capacity']; ?> people<?php echo $row['maintenance'] ? ' &middot; maintenance' : ''; ?></small>
                                    </th>
                                    <?php foreach ($row['cells'] as $slot => $state): ?>
                                        <?php
                                        $class      = 'slot slot-' . $state;
                                        $label      = $room['room_name'] . ', ' . format_time($slot);
                                        ?>
                                        <?php if ($state === 'free' && $can_book): ?>
                                            <td class="<?php echo e($class); ?>"><a href="book.php?room_id=<?php echo (int) $room['room_id']; ?>&amp;date=<?php echo e($date); ?>&amp;start=<?php echo e($slot); ?>&amp;end=<?php echo e(from_minutes(min(to_minutes($slot) + 60, to_minutes(CLOSE_TIME)))); ?>" aria-label="Book <?php echo e($label); ?>"></a></td>
                                        <?php else: ?>
                                            <td class="<?php echo e($class); ?>"><span class="visually-hidden"><?php echo ['free' => 'Free', 'busy' => 'Booked', 'maint' => 'Under maintenance', 'off' => 'Unavailable'][$state]; ?>, <?php echo e($label); ?></span></td>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <ul class="legend">
                    <li><span class="legend-swatch slot-free"></span> Free</li>
                    <li><span class="legend-swatch slot-busy"></span> Booked</li>
                    <li><span class="legend-swatch slot-maint"></span> Maintenance</li>
                    <li><span class="legend-swatch slot-off"></span> Past</li>
                    <?php if (!is_logged_in()): ?>
                        <li class="legend-note"><a href="login.php">Log in</a> to book a free time.</li>
                    <?php endif; ?>
                </ul>
            </section>
        </div>
<?php include 'footer.php'; ?>
