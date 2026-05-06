<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$conn = new SQLite3('/var/www/data/nadu.db');

if (!$conn) {
    die("Database connection failed");
}
?>