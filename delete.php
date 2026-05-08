<?php
include 'db.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($_SESSION['user'])) {
    echo "Session expired";
    exit();
}

$year = isset($_GET['year']) ? (int)$_GET['year'] : 0;
$case_no = isset($_GET['case_no']) ? (int)$_GET['case_no'] : 0;

if ($year <= 0 || $case_no <= 0) {
    echo "Invalid record";
    exit();
}

$stmt = $conn->prepare("
    DELETE FROM nadu
    WHERE year = :year AND case_no = :case_no
");

$stmt->bindValue(':year', $year, SQLITE3_INTEGER);
$stmt->bindValue(':case_no', $case_no, SQLITE3_INTEGER);

$result = $stmt->execute();

if ($result) {
    echo "success";
} else {
    echo "Database delete failed";
}
?>