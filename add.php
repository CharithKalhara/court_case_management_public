<?php
include 'db.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $year = (int) $_POST['year'];
    $case_no = (int) $_POST['case_no'];
    $samithiya = $_POST['samithiya'];
    $date = $_POST['received_date'];
    $amount = $_POST['amount'];

    $stmt = $conn->prepare("
        INSERT INTO nadu (year, case_no, company_name, received_date, amount)
        VALUES (:year, :case_no, :company, :date, :amount)
    ");

    $stmt->bindValue(':year', $year, SQLITE3_INTEGER);
    $stmt->bindValue(':case_no', $case_no, SQLITE3_INTEGER);
    $stmt->bindValue(':company', $samithiya, SQLITE3_TEXT);
    $stmt->bindValue(':date', $date, SQLITE3_TEXT);
    $stmt->bindValue(':amount', $amount, SQLITE3_FLOAT);

    $stmt->execute();

    header("Location: index.php");
    exit();
}
?>

<link rel="stylesheet" href="style.css">
<form method="POST">

    <input name="year" type="number" placeholder="වර්ෂය" required><br><br>

    <input name="case_no" type="number" placeholder="නඩු අංකය" required><br><br>

    <input name="samithiya" placeholder="සමිතියේ නම" required><br><br>

    <input name="received_date" type="date" required><br><br>

    <input name="amount" type="number" step="0.01" placeholder="මුදල" required><br><br>

    <button type="submit">එකතු කරන්න</button>

</form>