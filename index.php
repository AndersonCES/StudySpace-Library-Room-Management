<?php
require_once 'functions.php';

$rooms = $conn->query("SELECT * FROM rooms ORDER BY room_name");

// Menu cards depend on who is logged in
if (is_admin()) {
    $quick_links = [
        ['admin_dashboard.php', 'Manage rooms', 'Add, edit or remove study rooms.'],
        ['admin_bookings.php', 'All bookings', 'See and cancel every reservation on campus.'],
        ['summary.php', 'Daily summary', 'Bookings and usage hours for each day.'],
        ['availability.php', 'Availability', 'The room timeline for any date.'],
    ];
} elseif (is_logged_in()) {
    $quick_links = [
        ['availability.php', 'Check availability', 'See which rooms are free, hour by hour.'],
        ['book.php', 'Book a room', 'Pick a room, a time and your study group.'],
        ['manage.php', 'My bookings', 'Edit or cancel your reservations.'],
        ['about.php', 'About StudySpace', 'What this system does and who built it.'],
    ];
} else {
    $quick_links = [
        ['availability.php', 'Check availability', 'See which rooms are free, hour by hour.'],
        ['login.php', 'Log in', 'Access your bookings and reserve rooms.'],
        ['register.php', 'Register', 'Create a student account in under a minute.'],
        ['about.php', 'About StudySpace', 'What this system does and who built it.'],
    ];
}

$page_title = 'Home';
include 'header.php';
?>
        <section class="hero">
            <div class="container">
                <h1>Study rooms, sorted before you arrive.</h1>
                <p>Browse every discussion room in the Taylor's Library, book a time slot for your group, and never walk into a double booking ever again.</p>
                <div class="hero-actions">
                    <?php if (is_logged_in() && !is_admin()): ?>
                        <a href="book.php" class="btn btn-primary btn-lg">Book a room</a>
                        <a href="manage.php" class="btn btn-light btn-lg">My bookings</a>
                    <?php elseif (!is_logged_in()): ?>
                        <a href="login.php" class="btn btn-primary btn-lg">Log in to book</a>
                        <a href="availability.php" class="btn btn-light btn-lg">Check availability</a>
                    <?php else: ?>
                        <a href="admin_dashboard.php" class="btn btn-primary btn-lg">Manage rooms</a>
                        <a href="summary.php" class="btn btn-light btn-lg">Daily summary</a>
                    <?php endif; ?>
                </div>
            </div>
        </section>

        <div class="container section">
            <ul class="link-grid">
                <?php foreach ($quick_links as [$href, $title, $desc]): ?>
                    <li>
                        <a href="<?php echo e($href); ?>" class="link-card">
                            <strong><?php echo e($title); ?></strong>
                            <span><?php echo e($desc); ?></span>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>

            <section class="card" id="rooms">
                <div class="card-head">
                    <div>
                        <h2>Study rooms</h2>
                        <p class="muted">Rooms under maintenance cannot be booked.</p>
                    </div>
                    <label class="search-box" for="room-search">
                        <span class="visually-hidden">Search rooms</span>
                        <input type="search" id="room-search" placeholder="Search" data-filter-table="rooms-table">
                    </label>
                </div>

                <div class="table-wrap">
                    <table class="table-stack" id="rooms-table">
                        <thead>
                            <tr>
                                <th>Room</th>
                                <th>Capacity</th>
                                <th>Location</th>
                                <th>Equipment</th>
                                <th>Status</th>
                                <?php if (is_logged_in() && !is_admin()): ?><th><span class="visually-hidden">Action</span></th><?php endif; ?>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($rooms->num_rows > 0): ?>
                                <?php while ($row = $rooms->fetch_assoc()): ?>
                                    <tr>
                                        <td data-label="Room"><strong><?php echo e($row['room_name']); ?></strong></td>
                                        <td data-label="Capacity"><?php echo (int) $row['capacity']; ?> seats</td>
                                        <td data-label="Location"><?php echo e($row['location']); ?></td>
                                        <td data-label="Equipment"><?php echo e($row['equipment']); ?></td>
                                        <td data-label="Status">
                                            <span class="badge <?php echo $row['status'] === 'Available' ? 'badge-success' : 'badge-danger'; ?>">
                                                <?php echo e($row['status']); ?>
                                            </span>
                                        </td>
                                        <?php if (is_logged_in() && !is_admin()): ?>
                                            <td data-label="Action">
                                                <?php if ($row['status'] === 'Available'): ?>
                                                    <a href="book.php?room_id=<?php echo (int) $row['room_id']; ?>" class="btn btn-primary btn-sm">Book</a>
                                                <?php endif; ?>
                                            </td>
                                        <?php endif; ?>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr><td colspan="6" class="table-empty">No rooms have been added yet.</td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
<?php include 'footer.php'; ?>
