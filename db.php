<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

try {
    $conn = new SQLite3('/var/www/data/nadu.db');
} catch (Exception $e) {
    die("Database connection failed: " . $e->getMessage());
}
?>