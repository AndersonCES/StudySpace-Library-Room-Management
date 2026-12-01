<?php
require_once 'functions.php';
require_admin();

/** Cleans and validates room form input. Returns [errors, data]. */
function validate_room(mysqli $conn, array $in, int $exclude_id = 0): array
{
    $data = [
        'room_name' => trim($in['room_name'] ?? ''),
        'capacity'  => (int) ($in['capacity'] ?? 0),
        'location'  => trim($in['location'] ?? ''),
        'equipment' => trim($in['equipment'] ?? ''),
        'status'    => $in['status'] ?? '',
    ];
    $errors = [];

    if ($data['room_name'] === '' || strlen($data['room_name']) > 100) {
        $errors[] = 'Room name is required (max 100 characters).';
    }
    if ($data['capacity'] < 1 || $data['capacity'] > 50) {
        $errors[] = 'Capacity must be between 1 and 50.';
    }
    if ($data['location'] === '' || $data['equipment'] === '') {
        $errors[] = 'Location and equipment are required.';
    }
    if (!in_array($data['status'], ['Available', 'Maintenance'], true)) {
        $errors[] = 'Please choose a valid status.';
    }

    if (!$errors) {
        $stmt = $conn->prepare("SELECT 1 FROM rooms WHERE room_name = ? AND room_id <> ?");
        $stmt->bind_param("si", $data['room_name'], $exclude_id);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'A room with that name already exists.';
        }
        $stmt->close();
    }
    return [$errors, $data];
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action  = $_POST['action'] ?? '';
    $room_id = (int) ($_POST['room_id'] ?? 0);

    if ($action === 'add' || $action === 'update') {
        [$errors, $d] = validate_room($conn, $_POST, $action === 'update' ? $room_id : 0);
        if ($errors) {
            foreach ($errors as $err) {
                flash('error', $err);
            }
            redirect($action === 'update' ? "admin_dashboard.php?edit=$room_id" : 'admin_dashboard.php');
        }
        if ($action === 'add') {
            $stmt = $conn->prepare("INSERT INTO rooms (room_name, capacity, location, equipment, status) VALUES (?, ?, ?, ?, ?)");
            $stmt->bind_param("sisss", $d['room_name'], $d['capacity'], $d['location'], $d['equipment'], $d['status']);
            $stmt->execute();
            flash('success', "Room \"{$d['room_name']}\" added.");
        } else {
            $stmt = $conn->prepare("UPDATE rooms SET room_name = ?, capacity = ?, location = ?, equipment = ?, status = ? WHERE room_id = ?");
            $stmt->bind_param("sisssi", $d['room_name'], $d['capacity'], $d['location'], $d['equipment'], $d['status'], $room_id);
            $stmt->execute();
            flash('success', "Room \"{$d['room_name']}\" updated.");
        }
        $stmt->close();
    } elseif ($action === 'delete') {
        $stmt = $conn->prepare("SELECT COUNT(*) AS n FROM bookings WHERE room_id = ?");
        $stmt->bind_param("i", $room_id);
        $stmt->execute();
        $in_use = (int) $stmt->get_result()->fetch_assoc()['n'];
        $stmt->close();

        if ($in_use > 0) {
            flash('error', "This room has $in_use booking(s). Cancel them first, or set the room to Maintenance instead.");
        } else {
            $stmt = $conn->prepare("DELETE FROM rooms WHERE room_id = ?");
            $stmt->bind_param("i", $room_id);
            $stmt->execute();
            flash($stmt->affected_rows > 0 ? 'success' : 'error',
                  $stmt->affected_rows > 0 ? 'Room deleted.' : 'That room could not be found.');
            $stmt->close();
        }
    }
    redirect('admin_dashboard.php');
}

// Load room for the edit form (GET only, read-only)
$edit_room = null;
if (isset($_GET['edit'])) {
    $stmt = $conn->prepare("SELECT * FROM rooms WHERE room_id = ?");
    $edit_id = (int) $_GET['edit'];
    $stmt->bind_param("i", $edit_id);
    $stmt->execute();
    $edit_room = $stmt->get_result()->fetch_assoc();
    $stmt->close();
}
$room_form = $edit_room ?: ['room_id' => 0, 'room_name' => '', 'capacity' => '', 'location' => '', 'equipment' => '', 'status' => 'Available'];

$rooms = $conn->query(
    "SELECT r.*, COUNT(b.booking_id) AS booking_count
     FROM rooms r LEFT JOIN bookings b ON b.room_id = r.room_id
     GROUP BY r.room_id, r.room_name, r.capacity, r.location, r.equipment, r.status
     ORDER BY r.room_name"
)->fetch_all(MYSQLI_ASSOC);

$available = count(array_filter($rooms, fn($r) => $r['status'] === 'Available'));

$page_title = 'Manage Rooms';
include 'header.php';
?>
        <div class="container section">
            <div class="page-head">
                <h1>Manage study rooms</h1>
                <p class="muted">Add, update or remove rooms across the library.</p>
            </div>

            <ul class="stats">
                <li class="stat"><span class="stat-value"><?php echo count($rooms); ?></span><span class="stat-label">Total rooms</span></li>
                <li class="stat"><span class="stat-value"><?php echo $available; ?></span><span class="stat-label">Available now</span></li>
                <li class="stat"><span class="stat-value"><?php echo count($rooms) - $available; ?></span><span class="stat-label">Under maintenance</span></li>
            </ul>

            <form action="admin_dashboard.php" method="post" class="card form-grid" id="room-form">
                <h2 class="full"><?php echo $edit_room ? 'Edit room #' . (int) $room_form['room_id'] : 'Add a new room'; ?></h2>
                <input type="hidden" name="action" value="<?php echo $edit_room ? 'update' : 'add'; ?>">
                <input type="hidden" name="room_id" value="<?php echo (int) $room_form['room_id']; ?>">

                <div class="field">
                    <label for="room_name">Room name</label>
                    <input type="text" id="room_name" name="room_name" value="<?php echo e($room_form['room_name']); ?>" placeholder="e.g. Discussion Room 3.1" maxlength="100" required>
                </div>
                <div class="field">
                    <label for="capacity">Capacity (people)</label>
                    <input type="number" id="capacity" name="capacity" value="<?php echo e($room_form['capacity']); ?>" min="1" max="50" placeholder="e.g. 6" required>
                </div>
                <div class="field">
                    <label for="location">Location</label>
                    <input type="text" id="location" name="location" value="<?php echo e($room_form['location']); ?>" placeholder="e.g. Level 3, Library" maxlength="100" required>
                </div>
                <div class="field">
                    <label for="equipment">Equipment</label>
                    <input type="text" id="equipment" name="equipment" value="<?php echo e($room_form['equipment']); ?>" placeholder="e.g. Whiteboard, TV display" maxlength="255" required>
                </div>
                <div class="field">
                    <label for="status">Status</label>
                    <select id="status" name="status">
                        <option value="Available" <?php echo $room_form['status'] === 'Available' ? 'selected' : ''; ?>>Available</option>
                        <option value="Maintenance" <?php echo $room_form['status'] === 'Maintenance' ? 'selected' : ''; ?>>Maintenance</option>
                    </select>
                </div>

                <div class="form-actions full">
                    <?php if ($edit_room): ?>
                        <a href="admin_dashboard.php" class="btn btn-ghost">Cancel</a>
                        <button type="submit" class="btn btn-primary">Save changes</button>
                    <?php else: ?>
                        <button type="submit" class="btn btn-primary">Add room</button>
                    <?php endif; ?>
                </div>
            </form>

            <section class="card">
                <h2>Room inventory</h2>
                <div class="table-wrap">
                    <table class="table-stack">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Capacity</th>
                                <th>Location</th>
                                <th>Equipment</th>
                                <th>Bookings</th>
                                <th>Status</th>
                                <th><span class="visually-hidden">Actions</span></th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($rooms as $r): ?>
                                <tr>
                                    <td data-label="ID">#<?php echo (int) $r['room_id']; ?></td>
                                    <td data-label="Name"><strong><?php echo e($r['room_name']); ?></strong></td>
                                    <td data-label="Capacity"><?php echo (int) $r['capacity']; ?> pax</td>
                                    <td data-label="Location"><?php echo e($r['location']); ?></td>
                                    <td data-label="Equipment"><?php echo e($r['equipment']); ?></td>
                                    <td data-label="Bookings"><?php echo (int) $r['booking_count']; ?></td>
                                    <td data-label="Status">
                                        <span class="badge <?php echo $r['status'] === 'Available' ? 'badge-success' : 'badge-danger'; ?>"><?php echo e($r['status']); ?></span>
                                    </td>
                                    <td data-label="Actions" class="table-actions">
                                        <a href="admin_dashboard.php?edit=<?php echo (int) $r['room_id']; ?>#room-form" class="btn btn-outline btn-sm">Edit</a>
                                        <form action="admin_dashboard.php" method="post" class="inline-form" data-confirm="Delete this room permanently?">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="room_id" value="<?php echo (int) $r['room_id']; ?>">
                                            <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
<?php include 'footer.php'; ?>
