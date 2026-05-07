<?php
session_start();

$start_time = $_SERVER["REQUEST_TIME_FLOAT"];
$db = new SQLite3('/var/www/data/nadu.db');

// total count
$total_records = $db->querySingle("SELECT COUNT(*) FROM nadu");

// login check
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

// DB check
$start_db = microtime(true);
$result_check = $db->querySingle("SELECT 1");
$end_db = microtime(true);

$db_latency = round(($end_db - $start_db) * 1000, 2);
$status = $result_check ? "🟢 Online" : "🔴 DB Error";
?>

<!DOCTYPE html>
<meta charset="UTF-8">
<html>
<head>
    <title>උසාවිගත කිරීමට ඇති නඩු</title>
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
    </style>
</head>
<body>

<?php
$end_time = microtime(true);
$latency = round(($end_time - $start_time) * 1000, 2);
?>

<div class="status-bar">
    <div> <?php echo $status; ?>  |
    Server: <span id="realLatency">...</span> |
    DB: <?php echo $db_latency; ?> ms |
    <span id="liveClock"></span></div><br>
</div>
<div id="messageBox" style="
    display:none;
    background:#ffebee;
    color:#b71c1c;
    padding:12px;
    margin:10px 0;
    border-radius:5px;
    font-weight:bold;
">
</div>

<div class="top-bar">
    <h2>උසාවිගත කිරීමට ඇති නඩු</h2>
    <div class="total-box">
        Total Records: <span id="recordCount"><?php echo $total_records; ?></span>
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

// build query dynamically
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

// bind values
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
?>
<?php
$found = false;

while ($row = $result->fetchArray(SQLITE3_ASSOC)) {
    $found = true;

    echo "<tr id='row-{$row['year']}-{$row['case_no']}'>
        <td>{$row['year']}</td>
        <td>{$row['case_no']}</td>
        <td>" . htmlspecialchars($row['company_name']) . "</td>
        <td>{$row['received_date']}</td>
        <td>Rs. " . number_format($row['amount'], 2) . "</td>
        <td>
            <a href='#' onclick='deleteRecord(" . $row['year'] . ", " . $row['case_no'] . "); return false;'>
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
window.addEventListener("load", function () {
    let loadTime = performance.now(); // in ms
    document.getElementById("realLatency").innerText = loadTime.toFixed(2) + " ms";
});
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

function showMessage(message) {

    let box = document.getElementById("messageBox");

    box.innerText = message;
    box.style.display = "block";
}


    window.addEventListener("offline", () => {
        showMessage("No internet connection");
    });

    let wasOffline = false;

    window.addEventListener("offline", () => {
        wasOffline = true;
        showMessage("No internet connection");
    });

    setInterval(() => {

    if (wasOffline && navigator.onLine) {
        location.reload();
    }

}, 2000);

function clearMessage() {

    let box = document.getElementById("messageBox");

    box.style.display = "none";
    box.innerText = "";
}

function deleteRecord(year, caseNo) {

    if (!navigator.onLine) {
    showMessage("No internet connection");
    return;
    }

    fetch(`delete.php?year=${year}&case_no=${caseNo}`)
    .then(response => response.text())
    .then(data => {

        data = data.trim();

        if (data !== "success") {
            showMessage(data);
            return;
        }
        clearMessage();

        let row = document.getElementById(`row-${year}-${caseNo}`);

        if (row) {
            row.remove();

            let countElement = document.getElementById("recordCount");

            let current = parseInt(countElement.innerText);

            if (current > 0) {
                countElement.innerText = current - 1;
            }
        }

    })
    .catch(error => {

        if (!navigator.onLine) {
          showMessage("No internet connection");  
        } else {
            showMessage("Server connection failed");
        }

        console.error(error);
    });
}
let wasOffline = false;

setInterval(async () => {

    try {

        await fetch("ping.php?" + Date.now());

        if (wasOffline) {
            location.reload();
        }

        wasOffline = false;

    } catch {

        wasOffline = true;
        showMessage("No internet connection");
    }

}, 3000);
</script>
</script>
</body>
</html>
