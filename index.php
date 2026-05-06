<?php
session_start();

$start_time = $_SERVER["REQUEST_TIME_FLOAT"];
$db = new SQLite3('/var/www/data/nadu.db');

// login check
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

// total count
$total_records = $db->querySingle("SELECT COUNT(*) FROM nadu");

// DB check (initial load only)
try {
    $result_check = $db->querySingle("SELECT 1");
    $status = $result_check ? "🟢 Online" : "🔴 DB Error";
} catch (Exception $e) {
    $status = "🔴 DB Error";
}
?>

<!DOCTYPE html>
<html>
<head>
<meta charset="UTF-8">
<title>Inventory</title>
<link rel="stylesheet" href="style.css">

<style>
.top-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
}

.total-box {
    font-weight: bold;
    font-size: 18px;
    color: green;
}

.status-bar {
    font-weight: bold;
    margin-bottom: 10px;
}
</style>
</head>

<body>

<div class="status-bar">
    <div>
        <span id="netStatus">Checking...</span> |
        Server: <span id="realLatency">...</span> |
        DB: <span id="dbStatus"><?php echo $status; ?></span> |
        <span id="liveClock"></span>
    </div>
</div>

<div class="top-bar">
    <h2>උසාවිගත කිරීමට ඇති නඩු</h2>
    <div class="total-box">
        Total Records: <?php echo $total_records; ?>
    </div>
</div>

<a href="logout.php">Logout</a>

<form method="GET">

<input type="text" name="company" placeholder="සමිතියේ නම"
       value="<?= $_GET['company'] ?? '' ?>">

<input type="number" name="year" placeholder="වර්ෂය"
       value="<?= $_GET['year'] ?? '' ?>">

<input type="number" name="case_no" placeholder="නඩු අංකය"
       value="<?= $_GET['case_no'] ?? '' ?>">

<input type="number" step="0.01" name="amount" placeholder="මුදල"
       value="<?= $_GET['amount'] ?? '' ?>">

<button type="submit">Filter</button>

</form>

<a href="add.php">Add New Record</a>

<table>
<tr>
    <th>වර්ෂය</th>
    <th>නඩු අංකය</th>
    <th>සමිතියේ නම</th>
    <th>ලැබුණු දිනය</th>
    <th>මුදල</th>
    <th>Action</th>
</tr>

<?php
$company = trim($_GET['company'] ?? '');
$year = trim($_GET['year'] ?? '');
$case_no = trim($_GET['case_no'] ?? '');
$amount = trim($_GET['amount'] ?? '');

$sql = "SELECT * FROM nadu WHERE 1=1";
$params = [];

if ($company !== '') {
    $sql .= " AND company_name LIKE :company";
    $params[':company'] = "%$company%";
}

if ($year !== '') {
    $sql .= " AND year = :year";
    $params[':year'] = (int)$year;
}

if ($case_no !== '') {
    $sql .= " AND case_no = :case_no";
    $params[':case_no'] = (int)$case_no;
}

if ($amount !== '') {
    $sql .= " AND amount = :amount";
    $params[':amount'] = (float)$amount;
}

$sql .= " ORDER BY created_at DESC";

$stmt = $db->prepare($sql);

foreach ($params as $key => $value) {
    if (is_int($value)) {
        $stmt->bindValue($key, $value, SQLITE3_INTEGER);
    } elseif (is_float($value)) {
        $stmt->bindValue($key, $value, SQLITE3_FLOAT);
    } else {
        $stmt->bindValue($key, $value, SQLITE3_TEXT);
    }
}

$result = $stmt->execute();

$found = false;

while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $found = true;

    echo "<tr>
        <td>{$row['year']}</td>
        <td>{$row['case_no']}</td>
        <td>" . htmlspecialchars($row['company_name']) . "</td>
        <td>{$row['received_date']}</td>
        <td>Rs. " . number_format($row['amount'], 2) . "</td>
        <td>
            <a href='delete.php?year={$row['year']}&case_no={$row['case_no']}'>
                Delete
            </a>
        </td>
    </tr>";
}

if (!$found) {
    echo "<tr><td colspan='6'>No records found</td></tr>";
}
?>
</table>

<script>
// ----------------------
// NETWORK STATUS (instant)
// ----------------------
function updateNetworkStatus() {
    const el = document.getElementById("netStatus");

    if (navigator.onLine) {
        el.innerText = "🟢 Online";
        el.style.color = "green";
    } else {
        el.innerText = "🔴 Offline";
        el.style.color = "red";
    }
}

window.addEventListener("online", updateNetworkStatus);
window.addEventListener("offline", updateNetworkStatus);
updateNetworkStatus();


// ----------------------
// SERVER + DB CHECK
// ----------------------
async function checkServer() {
    try {
        const res = await fetch("health.php", { cache: "no-store" });
        const data = await res.json();

        const dbEl = document.getElementById("dbStatus");

        if (data.status === "ok") {
            dbEl.innerText = "🟢 OK";
            dbEl.style.color = "green";
        } else {
            dbEl.innerText = "🔴 DB Error";
            dbEl.style.color = "orange";
        }

    } catch (e) {
        document.getElementById("netStatus").innerText = "🔴 Offline";
    }
}

setInterval(checkServer, 5000);
checkServer();


// ----------------------
// LATENCY
// ----------------------
window.addEventListener("load", function () {
    let loadTime = performance.now();
    document.getElementById("realLatency").innerText =
        loadTime.toFixed(2) + " ms";
});


// ----------------------
// CLOCK
// ----------------------
function updateClock() {
    let now = new Date().toLocaleString("en-GB", { timeZone: "Asia/Colombo" });
    let date = new Date(now);

    let formatted =
        date.getFullYear() + "/" +
        String(date.getMonth() + 1).padStart(2, '0') + "/" +
        String(date.getDate()).padStart(2, '0') + " " +
        String(date.getHours()).padStart(2, '0') + ":" +
        String(date.getMinutes()).padStart(2, '0') + ":" +
        String(date.getSeconds()).padStart(2, '0');

    document.getElementById("liveClock").innerText = formatted;
}

setInterval(updateClock, 1000);
updateClock();
</script>

</body>
</html>