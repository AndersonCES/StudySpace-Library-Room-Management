<?php
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$host = "localhost";
$user = "root";
$pass = "";
$db   = "studyspace";

try {
    $conn = new mysqli($host, $user, $pass, $db);
    $conn->set_charset("utf8mb4");
} catch (mysqli_sql_exception $ex) {
    die("Database connection failed. Check connection.php and make sure schema.sql has been imported.");
}
$conn->query("SET time_zone = '+08:00'");
