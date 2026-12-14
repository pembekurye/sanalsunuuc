<?php
require 'conn.php'; // header.php yerine conn.php
header('Content-Type: application/json');

try {
    // POST verilerini kontrol et
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Sadece POST istekleri kabul edilir');
    }
    
    if (!isset($_POST['id']) || !isset($_POST['kargo_adres_teslim'])) {
        throw new Exception('Eksik parametreler');
    }
    
    $id = intval($_POST['id']);
    $kargo_adres_teslim = trim($_POST['kargo_adres_teslim']);
    
    if ($id <= 0) {
        throw new Exception('Geçersiz ID');
    }
    
    // Update işlemi
    $stmt = $conn->prepare("UPDATE lists SET kargo_adres_teslim = ? WHERE id = ?");
    $stmt->execute([$kargo_adres_teslim, $id]);
    
    if ($stmt->rowCount() > 0) {
        echo json_encode([
            'success' => true, 
            'message' => 'Kargo adresi başarıyla güncellendi'
        ]);
    } else {
        echo json_encode([
            'success' => false, 
            'message' => 'Güncelleme yapılamadı veya değişiklik yok'
        ]);
    }
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Hata: ' . $e->getMessage()
    ]);
}
?>