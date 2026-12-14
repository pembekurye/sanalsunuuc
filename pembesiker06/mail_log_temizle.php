<?php
header('Content-Type: application/json');
require 'conn.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    die(json_encode(['success' => false, 'message' => 'Geçersiz istek']));
}

try {
    $conn->exec("TRUNCATE TABLE mail_log");
    echo json_encode(['success' => true]);
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
