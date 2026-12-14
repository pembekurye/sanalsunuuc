<?php
require 'conn.php'; // Adjust this line to match your actual DB connection file

function getLatestLogId($conn) {
    $query = $conn->query("SELECT MAX(id) as latest_id FROM 3dlogs");
    $result = $query->fetch(PDO::FETCH_ASSOC);
    return $result['latest_id'];
}

$latestLogId = getLatestLogId($conn);
echo json_encode(['latest_id' => $latestLogId]);
?>