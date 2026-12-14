<?php
header('Content-Type: application/json');
require 'conn.php';

$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (!$data || empty($data['id'])) {
  die(json_encode(['success' => false, 'message' => 'Geçersiz veri']));
}

$id = (int)$data['id'];
$updates = [];
$params = [];

$fields = ['ilan_urun_ismi','urun_fiyati','ilan_kodu','ilan_gorseli','kargo_adres_teslim','kargo_alici_isim','kargo_numara_teslim','bank_name','iban_number','account_name','kargo_sirketi','kargo_sirketi_id','teslimat_tipi'];

foreach ($fields as $f) {
  if (isset($data[$f])) {
    $updates[] = "$f = ?";
    $params[] = $data[$f];
  }
}

if (empty($updates)) {
  die(json_encode(['success' => false, 'message' => 'Değişiklik yok']));
}

$params[] = $id;
$sql = "UPDATE lists SET " . implode(', ', $updates) . " WHERE id = ?";
$stmt = $conn->prepare($sql);
$ok = $stmt->execute($params);

echo json_encode([
  'success' => $ok,
  'message' => $ok ? 'Güncellendi' : 'Hata oluştu'
]);