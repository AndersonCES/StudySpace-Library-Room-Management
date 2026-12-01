<?php
require_once 'functions.php';
require_login();
if (is_admin()) {
    redirect('admin_bookings.php');
}

$booker_id  = $_SESSION['student_id'];
$booking_id = (int) ($_GET['id'] ?? 0);

// Only the owner of a booking may edit it
$stmt = $conn->prepare("SELECT * FROM bookings WHERE booking_id = ? AND student_id = ?");
$stmt->bind_param("is", $booking_id, $booker_id);
$stmt->execute();
$booking = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$booking) {
    flash('error', 'That booking could not be found.');
    redirect('manage.php');
}

$member_ids = [];
$res = $conn->query("SELECT student_id FROM booking_members WHERE booking_id = " . (int) $booking_id);
while ($m = $res->fetch_assoc()) {
    $member_ids[] = $m['student_id'];
}

$form = [
    'room_id'      => (int) $booking['room_id'],
    'booking_date' => $booking['booking_date'],
    'start_time'   => $booking['start_time'],
    'end_time'     => $booking['end_time'],
    'notes'        => (string) $booking['notes'],
    'members'      => implode(',', $member_ids),
];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $form = array_merge($form, [
        'room_id'      => (int) ($_POST['room_id'] ?? 0),
        'booking_date' => $_POST['booking_date'] ?? '',
        'start_time'   => $_POST['start_time'] ?? '',
        'end_time'     => $_POST['end_time'] ?? '',
        'notes'        => $_POST['notes'] ?? '',
        'members'      => $_POST['members'] ?? '',
    ]);

    [$errors, $data] = validate_booking($conn, $_POST, $booker_id, $booking_id);

    if (!$errors) {
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("UPDATE bookings SET room_id = ?, booking_date = ?, start_time = ?, end_time = ?, notes = ? WHERE booking_id = ? AND student_id = ?");
            $stmt->bind_param("issssis", $data['room_id'], $data['booking_date'], $data['start_time'], $data['end_time'], $data['notes'], $booking_id, $booker_id);
            $stmt->execute();
            $stmt->close();
            save_members($conn, $booking_id, $data['members']);
            $conn->commit();
            flash('success', 'Booking updated successfully.');
            redirect('manage.php');
        } catch (mysqli_sql_exception $ex) {
            $conn->rollback();
            $errors[] = 'We could not update your booking. Please try again.';
        }
    }
    foreach ($errors as $err) {
        flash('error', $err);
    }
}

$rooms = $conn->query("SELECT room_id, room_name, location, capacity FROM rooms WHERE status = 'Available' ORDER BY room_name")->fetch_all(MYSQLI_ASSOC);
$initial_members = lookup_members($conn, parse_member_ids($form['members'], $booker_id));

$page_title    = 'Edit Booking';
$page_scripts  = ['book.js'];
$action        = 'edit_booking.php?id=' . $booking_id;
$submit_label  = 'Save changes';
$cancel_href   = 'manage.php';
include 'header.php';
?>
        <div class="container section narrow">
            <div class="page-head">
                <h1>Edit booking #<?php echo $booking_id; ?></h1>
                <p class="muted">Change the room, time or group members for this reservation.</p>
            </div>
            <?php include 'booking_form.php'; ?>
        </div>
<?php include 'footer.php'; ?>
