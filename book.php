<?php
require_once 'functions.php';
require_login();
if (is_admin()) {
    redirect('admin_dashboard.php');
}

$booker_id = $_SESSION['student_id'];
$form = [
    'room_id'      => (int) ($_GET['room_id'] ?? 0),
    'booking_date' => '',
    'start_time'   => '',
    'end_time'     => '',
    'notes'        => '',
    'members'      => '',
];

// Prefill from the availability grid (?room_id=&date=&start=&end=)
$pre_date  = $_GET['date'] ?? '';
$pre_start = $_GET['start'] ?? '';
if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $pre_date) && $pre_date >= date('Y-m-d')) {
    $form['booking_date'] = $pre_date;
}
$pre_end = $_GET['end'] ?? '';
if (in_array($pre_start, array_slice(time_slots(), 0, -1), true)) {
    $default_end = from_minutes(to_minutes($pre_start) + 60);
    $form['start_time'] = $pre_start;
    if (in_array($pre_end, time_slots(), true) && $pre_end > $pre_start) {
        $form['end_time'] = $pre_end;
    } else {
        $form['end_time'] = $default_end <= CLOSE_TIME ? $default_end : CLOSE_TIME;
    }
}

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $form = array_merge($form, [
        'room_id'      => (int) ($_POST['room_id'] ?? 0),
        'booking_date' => $_POST['booking_date'] ?? '',
        'start_time'   => $_POST['start_time'] ?? '',
        'end_time'     => $_POST['end_time'] ?? '',
        'notes'        => $_POST['notes'] ?? '',
        'members'      => $_POST['members'] ?? '',
    ]);

    [$errors, $data] = validate_booking($conn, $_POST, $booker_id);

    if (!$errors) {
        $conn->begin_transaction();
        try {
            $stmt = $conn->prepare("INSERT INTO bookings (room_id, student_id, booking_date, start_time, end_time, notes) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("isssss", $data['room_id'], $booker_id, $data['booking_date'], $data['start_time'], $data['end_time'], $data['notes']);
            $stmt->execute();
            $booking_id = $conn->insert_id;
            $stmt->close();
            save_members($conn, $booking_id, $data['members']);
            $conn->commit();
            flash('success', 'Room booked successfully. See you at the library!');
            redirect('manage.php');
        } catch (mysqli_sql_exception $ex) {
            $conn->rollback();
            $errors[] = 'We could not save your booking. Please try again.';
        }
    }
    foreach ($errors as $err) {
        flash('error', $err);
    }
}

$rooms = $conn->query("SELECT room_id, room_name, location, capacity FROM rooms WHERE status = 'Available' ORDER BY room_name")->fetch_all(MYSQLI_ASSOC);
$initial_members = lookup_members($conn, parse_member_ids($form['members'], $booker_id));

$page_title    = 'Book a Room';
$page_scripts  = ['book.js'];
$action        = 'book.php';
$submit_label  = 'Book room';
$cancel_href   = 'index.php';
include 'header.php';
?>
        <div class="container section narrow">
            <div class="page-head">
                <h1>Book a discussion room</h1>
                <p class="muted">Choose a room and time, then add anyone joining your group.</p>
            </div>
            <?php include 'booking_form.php'; ?>
        </div>
<?php include 'footer.php'; ?>
