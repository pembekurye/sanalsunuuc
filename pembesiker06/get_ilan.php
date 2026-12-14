<?php
header('Content-Type: application/json');
require 'conn.php'; // veya senin db dosyan

$id = (int)($_GET['id'] ?? 0);
if ($id < 1) die(json_encode(['success' => false, 'message' => 'Geçersiz ID']));

$stmt = $conn->prepare("SELECT * FROM lists WHERE id = ?");
$stmt->execute([$id]);
$row = $stmt->fetch(PDO::FETCH_ASSOC);

echo json_encode([
  'success' => !!$row,
  'ilan' => $row ?: null,
  'message' => $row ? '' : 'İlan bulunamadı'
]);