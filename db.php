<?php
// start session once
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// connect to SQLite
$conn = new SQLite3('nadu.db');

// check connection
if (!$conn) {
    die("Database connection failed");
}
?>