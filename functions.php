<?php
// Shared helpers: session, database, auth guards, flash messages, booking logic.
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_start();
}
date_default_timezone_set('Asia/Kuala_Lumpur');
require_once 'connection.php';

const OPEN_TIME  = '08:00';
const CLOSE_TIME = '22:00';
const SLOT_MINUTES = 30;   // booking interval: 15, 30 or 60
const MAX_BOOKING_MINUTES = 120;   // longest single booking

/* ---------- Output & formatting ---------- */
function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function format_date(string $date): string
{
    return date('D, d M Y', strtotime($date));
}

function to_minutes(string $time): int
{
    [$h, $m] = explode(':', $time);
    return (int) $h * 60 + (int) $m;
}

function from_minutes(int $minutes): string
{
    return sprintf('%02d:%02d', intdiv($minutes, 60), $minutes % 60);
}

/** Every bookable time from opening to closing, e.g. ['08:00', '08:30', ... '22:00']. */
function time_slots(): array
{
    $slots = [];
    for ($m = to_minutes(OPEN_TIME); $m <= to_minutes(CLOSE_TIME); $m += SLOT_MINUTES) {
        $slots[] = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
    }
    return $slots;
}

function format_time(string $time): string
{
    return date('g:i A', strtotime($time));
}

function redirect(string $url): void
{
    header("Location: $url");
    exit();
}

/* ---------- Auth ---------- */
function is_logged_in(): bool
{
    return isset($_SESSION['student_id']);
}

function is_admin(): bool
{
    return !empty($_SESSION['is_admin']);
}

function require_login(): void
{
    if (!is_logged_in()) {
        flash('info', 'Please log in to continue.');
        redirect('login.php');
    }
}

function require_admin(): void
{
    require_login();
    if (!is_admin()) {
        redirect('index.php');
    }
}

/* ---------- Flash messages (rendered by header.php) ---------- */
function flash(string $type, string $message): void
{
    $_SESSION['flash'][] = ['type' => $type, 'text' => $message];
}

/* ---------- Navigation ---------- */
function nav_link(string $href, string $label, string $class = ''): string
{
    $active = basename($_SERVER['PHP_SELF']) === $href ? ' active' : '';
    $class  = trim($class . $active);
    return '<li><a href="' . e($href) . '"' . ($class ? ' class="' . e($class) . '"' : '') . '>' . e($label) . '</a></li>';
}

/* ---------- Booking queries ---------- */
/**
 * Bookings with room, booker and group members.
 * $filters: date (Y-m-d), room_id (int), q (text), when ('upcoming' | 'past')
 */
function fetch_bookings(mysqli $conn, ?string $student_id = null, array $filters = []): mysqli_result
{
    $where = [];
    $types = '';
    $params = [];

    if ($student_id !== null) {
        $where[] = 'b.student_id = ?';
        $types .= 's';
        $params[] = $student_id;
    }
    if (!empty($filters['date'])) {
        $where[] = 'b.booking_date = ?';
        $types .= 's';
        $params[] = $filters['date'];
    }
    if (!empty($filters['room_id'])) {
        $where[] = 'b.room_id = ?';
        $types .= 'i';
        $params[] = (int) $filters['room_id'];
    }
    if (!empty($filters['q'])) {
        $where[] = '(bu.full_name LIKE ? OR bu.student_id LIKE ? OR r.room_name LIKE ?)';
        $types .= 'sss';
        $like = '%' . $filters['q'] . '%';
        array_push($params, $like, $like, $like);
    }
    if (($filters['when'] ?? '') === 'upcoming') {
        $where[] = 'b.booking_date >= CURDATE()';
    } elseif (($filters['when'] ?? '') === 'past') {
        $where[] = 'b.booking_date < CURDATE()';
    }

    $sql = "SELECT b.booking_id, b.booking_date, b.start_time, b.end_time, b.notes,
                   r.room_name, bu.student_id AS booker_id, bu.full_name AS booker_name,
                   GROUP_CONCAT(CONCAT(mu.full_name, ' (', mu.student_id, ')')
                                ORDER BY mu.full_name SEPARATOR ', ') AS members
            FROM bookings b
            JOIN rooms r  ON r.room_id = b.room_id
            JOIN users bu ON bu.student_id = b.student_id
            LEFT JOIN booking_members bm ON bm.booking_id = b.booking_id
            LEFT JOIN users mu ON mu.student_id = bm.student_id"
         . ($where ? ' WHERE ' . implode(' AND ', $where) : '')
         . " GROUP BY b.booking_id, b.booking_date, b.start_time, b.end_time, b.notes,
                      r.room_name, bu.student_id, bu.full_name
            ORDER BY b.booking_date DESC, b.start_time DESC";

    $stmt = $conn->prepare($sql);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    return $stmt->get_result();
}

/** Returns [['id' => '0391102', 'name' => 'Aisyah Rahman'], ...] for valid student IDs. */
function lookup_members(mysqli $conn, array $ids): array
{
    $found = [];
    $stmt  = $conn->prepare("SELECT student_id, full_name FROM users WHERE student_id = ? AND is_admin = 0");
    foreach ($ids as $id) {
        $stmt->bind_param("s", $id);
        $stmt->execute();
        if ($row = $stmt->get_result()->fetch_assoc()) {
            $found[] = ['id' => $row['student_id'], 'name' => $row['full_name']];
        }
    }
    $stmt->close();
    return $found;
}

function parse_member_ids(string $raw, string $booker_id): array
{
    $ids = array_map('trim', explode(',', $raw));
    $ids = array_filter($ids, fn($id) => $id !== '' && $id !== $booker_id);
    return array_values(array_unique($ids));
}

/**
 * Validates a booking request (create or edit).
 * Returns [array $errors, array $data]. $exclude_id ignores the booking being edited.
 */
function validate_booking(mysqli $conn, array $in, string $booker_id, int $exclude_id = 0): array
{
    $errors = [];
    $data = [
        'room_id'      => (int) ($in['room_id'] ?? 0),
        'booking_date' => trim($in['booking_date'] ?? ''),
        'start_time'   => substr(trim($in['start_time'] ?? ''), 0, 5),
        'end_time'     => substr(trim($in['end_time'] ?? ''), 0, 5),
        'notes'        => trim($in['notes'] ?? ''),
        'members'      => parse_member_ids($in['members'] ?? '', $booker_id),
    ];

    // Date
    $date = DateTime::createFromFormat('Y-m-d', $data['booking_date']);
    if (!$date || $date->format('Y-m-d') !== $data['booking_date']) {
        $errors[] = 'Please choose a valid booking date.';
    } elseif ($data['booking_date'] < date('Y-m-d')) {
        $errors[] = 'Bookings cannot be made for a past date.';
    }

    // Times
    $start_ok = (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $data['start_time']);
    $end_ok   = (bool) preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $data['end_time']);
    if (!$start_ok || !$end_ok) {
        $errors[] = 'Please enter a valid start and end time.';
    } elseif ($data['end_time'] <= $data['start_time']) {
        $errors[] = 'End time must be later than the start time.';
    } elseif (to_minutes($data['start_time']) % SLOT_MINUTES !== 0 || to_minutes($data['end_time']) % SLOT_MINUTES !== 0) {
        $errors[] = 'Times must be in ' . SLOT_MINUTES . '-minute steps.';
    } elseif ($data['start_time'] < OPEN_TIME || $data['end_time'] > CLOSE_TIME) {
        $errors[] = 'The library is open for bookings from ' . OPEN_TIME . ' to ' . CLOSE_TIME . '.';
    } elseif (to_minutes($data['end_time']) - to_minutes($data['start_time']) > MAX_BOOKING_MINUTES) {
        $errors[] = 'A booking can be at most ' . (MAX_BOOKING_MINUTES / 60) . ' hours long.';
    } elseif ($data['booking_date'] === date('Y-m-d') && to_minutes($data['start_time']) < to_minutes(date('H:i'))) {
        $errors[] = 'That start time has already passed today.';
    }

    if (strlen($data['notes']) > 255) {
        $errors[] = 'Notes must be 255 characters or fewer.';
    }

    // Room
    $stmt = $conn->prepare("SELECT room_name, capacity FROM rooms WHERE room_id = ? AND status = 'Available'");
    $stmt->bind_param("i", $data['room_id']);
    $stmt->execute();
    $room = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    if (!$room) {
        $errors[] = 'Please select a room that is currently available.';
    }

    // A discussion room needs at least 2 people (booker + 1 member)
    if (count($data['members']) < 1) {
        $errors[] = 'A discussion room needs at least 2 people. Please add at least one group member.';
    }

    // Members must exist
    if (count(lookup_members($conn, $data['members'])) !== count($data['members'])) {
        $errors[] = 'One or more group members could not be found.';
    }

    if ($errors) {
        return [$errors, $data];
    }

    // Capacity (booker + members)
    $total = 1 + count($data['members']);
    if ($total > $room['capacity']) {
        $errors[] = "{$room['room_name']} fits {$room['capacity']} people, but you have $total participants.";
        return [$errors, $data];
    }

    // Double-booking: two ranges overlap when existing.start < new.end AND existing.end > new.start
    $stmt = $conn->prepare(
        "SELECT booking_id FROM bookings
         WHERE room_id = ? AND booking_date = ? AND start_time < ? AND end_time > ? AND booking_id <> ?"
    );
    $stmt->bind_param("isssi", $data['room_id'], $data['booking_date'], $data['end_time'], $data['start_time'], $exclude_id);
    $stmt->execute();
    if ($stmt->get_result()->num_rows > 0) {
        $errors[] = "{$room['room_name']} is already booked during that time. Please pick another slot or room.";
    }
    $stmt->close();

    return [$errors, $data];
}

function save_members(mysqli $conn, int $booking_id, array $member_ids): void
{
    $del = $conn->prepare("DELETE FROM booking_members WHERE booking_id = ?");
    $del->bind_param("i", $booking_id);
    $del->execute();
    $del->close();

    $ins = $conn->prepare("INSERT INTO booking_members (booking_id, student_id) VALUES (?, ?)");
    foreach ($member_ids as $id) {
        $ins->bind_param("is", $booking_id, $id);
        $ins->execute();
    }
    $ins->close();
}
