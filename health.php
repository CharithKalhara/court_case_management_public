<?php
try {
    $db = new SQLite3('/var/www/data/nadu.db');
    $ok = $db->querySingle("SELECT 1");

    echo json_encode([
        "status" => $ok ? "ok" : "error"
    ]);
} catch (Exception $e) {
    echo json_encode([
        "status" => "error"
    ]);
}