<?php
require_once 'functions.php';
require_admin();

// Admin can cancel any booking
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST['delete_id'])) {
    $delete_id = (int) $_POST['delete_id'];
    $stmt = $conn->prepare("DELETE FROM bookings WHERE booking_id = ?");
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    flash($stmt->affected_rows > 0 ? 'success' : 'error',
          $stmt->affected_rows > 0 ? 'Booking cancelled.' : 'That booking could not be found.');
    $stmt->close();
    redirect('admin_bookings.php');
}

$filters = [
    'date'    => preg_match('/^\d{4}-\d{2}-\d{2}$/', $_GET['date'] ?? '') ? $_GET['date'] : '',
    'room_id' => (int) ($_GET['room_id'] ?? 0),
    'q'       => trim($_GET['q'] ?? ''),
];
$is_filtered = $filters['date'] !== '' || $filters['room_id'] > 0 || $filters['q'] !== '';
$rooms  = $conn->query("SELECT room_id, room_name FROM rooms ORDER BY room_name")->fetch_all(MYSQLI_ASSOC);
$result = fetch_bookings($conn, null, $filters);

$page_title = 'All Bookings';
include 'header.php';
?>
        <div class="container section">
            <div class="page-head">
                <h1>All campus bookings</h1>
                <p class="muted">Every reservation made by students, newest date first.</p>
            </div>

            <section class="card">
                <form action="admin_bookings.php" method="get" class="filter-bar">
                    <div class="field">
                        <label for="q">Search</label>
                        <input type="search" id="q" name="q" value="<?php echo e($filters['q']); ?>" placeholder="Student name, ID or room">
                    </div>
                    <div class="field">
                        <label for="filter_room">Room</label>
                        <select id="filter_room" name="room_id">
                            <option value="">All rooms</option>
                            <?php foreach ($rooms as $room): ?>
                                <option value="<?php echo (int) $room['room_id']; ?>" <?php echo $filters['room_id'] === (int) $room['room_id'] ? 'selected' : ''; ?>><?php echo e($room['room_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="field">
                        <label for="filter_date">Date</label>
                        <input type="date" id="filter_date" name="date" value="<?php echo e($filters['date']); ?>">
                    </div>
                    <div class="filter-actions">
                        <button type="submit" class="btn btn-primary">Filter</button>
                        <?php if ($is_filtered): ?><a href="admin_bookings.php" class="btn btn-ghost">Reset</a><?php endif; ?>
                    </div>
                </form>
                <p class="hint"><?php echo (int) $result->num_rows; ?> booking(s) shown.</p>

                <div class="table-wrap">
                    <table class="table-stack">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Room</th>
                                <th>Booked by</th>
                                <th>Date</th>
                                <th>Time</th>
                                <th>Group members</th>
                                <th>Notes</th>
                                <th><span class="visually-hidden">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($result->num_rows > 0): ?>
                                <?php while ($row = $result->fetch_assoc()): ?>
                                    <tr>
                                        <td data-label="ID">#<?php echo (int) $row['booking_id']; ?></td>
                                        <td data-label="Room"><strong><?php echo e($row['room_name']); ?></strong></td>
                                        <td data-label="Booked by"><?php echo e($row['booker_name']); ?><br><small class="muted"><?php echo e($row['booker_id']); ?></small></td>
                                        <td data-label="Date"><?php echo e(format_date($row['booking_date'])); ?></td>
                                        <td data-label="Time"><?php echo e(format_time($row['start_time']) . ' - ' . format_time($row['end_time'])); ?></td>
                                        <td data-label="Group members"><?php echo e($row['members'] ?: 'None'); ?></td>
                                        <td data-label="Notes"><?php echo e($row['notes'] ?: '-'); ?></td>
                                        <td data-label="Actions" class="table-actions">
                                            <form action="admin_bookings.php" method="post" class="inline-form" data-confirm="Cancel this student's booking?">
                                                <input type="hidden" name="delete_id" value="<?php echo (int) $row['booking_id']; ?>">
                                                <button type="submit" class="btn btn-danger btn-sm">Cancel</button>
                                            </form>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="8" class="table-empty"><?php echo $is_filtered ? 'No bookings match your filters.' : 'No bookings in the system yet.'; ?></td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
<?php include 'footer.php'; ?>
