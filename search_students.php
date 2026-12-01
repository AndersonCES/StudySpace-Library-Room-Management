<?php
require_once 'functions.php';

header('Content-Type: application/json');

if (!is_logged_in()) {
    http_response_code(401);
    echo '[]';
    exit();
}

$q = trim($_GET['q'] ?? '');
$response = [];

if ($q !== '') {
    $term = '%' . $q . '%';
    $me   = $_SESSION['student_id'];
    $stmt = $conn->prepare(
        "SELECT student_id, full_name FROM users
         WHERE is_admin = 0 AND student_id <> ? AND (student_id LIKE ? OR full_name LIKE ?)
         ORDER BY full_name LIMIT 5"
    );
    $stmt->bind_param("sss", $me, $term, $term);
    $stmt->execute();
    $response = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
}

echo json_encode($response);
