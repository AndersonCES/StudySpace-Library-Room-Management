<?php
require_once 'functions.php';
require_login();
if (is_admin()) {
    redirect('admin_bookings.php');
}

$student_id = $_SESSION['student_id'];

// Cancel (own bookings only)
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delete_id'])) {
    $delete_id = (int) $_POST['delete_id'];
    $stmt = $conn->prepare("DELETE FROM bookings WHERE booking_id = ? AND student_id = ?");
    $stmt->bind_param("is", $delete_id, $student_id);
    $stmt->execute();
    if ($stmt->affected_rows > 0) {
        flash('success', 'Your booking was cancelled.');
    } else {
        flash('error', 'That booking could not be cancelled.');
    }
    $stmt->close();
    redirect('manage.php');
}

$when   = in_array($_GET['when'] ?? '', ['upcoming', 'past'], true) ? $_GET['when'] : '';
$result = fetch_bookings($conn, $student_id, ['when' => $when]);
$today  = date('Y-m-d');

$page_title = 'My Bookings';
include 'header.php';
?>
        <div class="container section">
            <div class="page-head">
                <h1>My bookings</h1>
                <p class="muted">Reservations made under Student ID <strong><?php echo e($student_id); ?></strong>.</p>
            </div>

            <section class="card">
                <nav class="tabs" aria-label="Filter bookings">
                    <a href="manage.php" class="<?php echo $when === '' ? 'active' : ''; ?>">All</a>
                    <a href="manage.php?when=upcoming" class="<?php echo $when === 'upcoming' ? 'active' : ''; ?>">Upcoming</a>
                    <a href="manage.php?when=past" class="<?php echo $when === 'past' ? 'active' : ''; ?>">Past</a>
                </nav>

                <div class="table-wrap">
                    <table class="table-stack">
                        <thead>
                            <tr>
                                <th>Room</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Group members</th>
                                <th>Notes</th>
                                <th>Status</th>
                                <th><span class="visually-hidden">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <?php $upcoming = $row['booking_date'] >= $today; ?>
                                    <tr>
                                        <td data-label="Room"><strong><?php echo e($row['room_name']); ?></strong></td>
                                        <td data-label="Date"><?php echo e(format_date($row['booking_date'])); ?></td>
                                        <td data-label="Time"><?php echo e(format_time($row['start_time']) . ' - ' . format_time($row['end_time'])); ?></td>
                                        <td data-label="Group members"><?php echo e($row['members'] ?: 'None'); ?></td>
                                        <td data-label="Notes"><?php echo e($row['notes'] ?: '-'); ?></td>
                                        <td data-label="Status">
                                            <span class="badge <?php echo $upcoming ? 'badge-success' : 'badge-muted'; ?>"><?php echo $upcoming ? 'Upcoming' : 'Past'; ?></span>
                                        </td>
                                        <td data-label="Actions" class="table-actions">
                                            <?php if ($upcoming): ?>
                                                <a href="edit_booking.php?id=<?php echo (int) $row['booking_id']; ?>" class="btn btn-outline btn-sm">Edit</a>
                                            <?php endif; ?>
                                            <form action="manage.php" method="post" class="inline-form" data-confirm="Cancel this booking? This cannot be undone.">
                                                <input type="hidden" name="delete_id" value="<?php echo (int) $row['booking_id']; ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">Cancel</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="7" class="table-empty">No bookings found. <a href="book.php">Book a room</a>.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
<?php include 'footer.php'; ?>
