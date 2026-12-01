<?php
require_once 'functions.php';
require_admin();

$result = $conn->query(
    "SELECT booking_date,
            COUNT(*) AS total_bookings,
            COUNT(DISTINCT room_id) AS rooms_used,
            SUM(TIMESTAMPDIFF(MINUTE, start_time, end_time)) AS minutes
     FROM bookings
     GROUP BY booking_date
     ORDER BY booking_date DESC"
);
$days = $result->fetch_all(MYSQLI_ASSOC);

$total_bookings = array_sum(array_column($days, 'total_bookings'));
$max_bookings   = $days ? max(array_column($days, 'total_bookings')) : 1;

$page_title = 'Daily Summary';
include 'header.php';
?>
        <div class="container section">
            <div class="page-head">
                <h1>Daily booking summary</h1>
                <p class="muted">Reservations grouped by date, with the rooms used and hours booked.</p>
            </div>

            <ul class="stats">
                <li class="stat"><span class="stat-value"><?php echo (int) $total_bookings; ?></span><span class="stat-label">Total bookings</span></li>
                <li class="stat"><span class="stat-value"><?php echo count($days); ?></span><span class="stat-label">Days with bookings</span></li>
                <li class="stat"><span class="stat-value"><?php echo $days ? round(array_sum(array_column($days, 'minutes')) / 60, 1) : 0; ?></span><span class="stat-label">Hours booked</span></li>
            </ul>

            <section class="card">
                <div class="table-wrap">
                    <table class="table-stack">
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Bookings</th>
                                <th>Rooms used</th>
                                <th>Hours booked</th>
                                <th>Share of busiest day</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($days): ?>
                                <?php foreach ($days as $d): ?>
                                    <tr>
                                        <td data-label="Date"><strong><?php echo e(format_date($d['booking_date'])); ?></strong></td>
                                        <td data-label="Bookings"><?php echo (int) $d['total_bookings']; ?></td>
                                        <td data-label="Rooms used"><?php echo (int) $d['rooms_used']; ?></td>
                                        <td data-label="Hours booked"><?php echo round($d['minutes'] / 60, 1); ?> h</td>
                                        <td data-label="Share of busiest day">
                                            <progress value="<?php echo (int) $d['total_bookings']; ?>" max="<?php echo (int) $max_bookings; ?>"></progress>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan="5" class="table-empty">No booking data available yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
<?php include 'footer.php'; ?>
