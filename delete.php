<?php
include 'db.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

// get values safely
$year = (int) $_GET['year'];
$case_no = (int) $_GET['case_no'];

$stmt = $conn->prepare("
    DELETE FROM nadu 
    WHERE year = :year AND case_no = :case_no
");

$stmt->bindValue(':year', $year, SQLITE3_INTEGER);
$stmt->bindValue(':case_no', $case_no, SQLITE3_INTEGER);

$stmt->execute();

header("Location: index.php");
exit();
?>