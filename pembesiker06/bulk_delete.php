<?php
require 'conn.php'; // bağlantı dosyan

header('Content-Type: application/json');

try {
  $data = json_decode(file_get_contents('php://input'), true);
  if (!isset($data['ids']) || !is_array($data['ids'])) {
    throw new Exception('Geçersiz veri gönderildi.');
  }

  $ids = array_map('intval', $data['ids']);
  if (empty($ids)) {
    throw new Exception('Silinecek ID bulunamadı.');
  }

  $placeholders = implode(',', array_fill(0, count($ids), '?'));
  $stmt = $conn->prepare("DELETE FROM lists WHERE id IN ($placeholders)");
  $stmt->execute($ids);

  echo json_encode([
    'success' => true,
    'message' => count($ids) . ' ilan başarıyla silindi.'
  ]);
} catch (Exception $e) {
  echo json_encode([
    'success' => false,
    'message' => $e->getMessage()
  ]);
}
