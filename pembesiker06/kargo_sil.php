<?php
header('Content-Type: application/json');

// Veritabanı bağlantısı
include "../internal/db.php";

$id = $_POST['id'] ?? 0;

try {
    // Önce varsayılan olup olmadığını kontrol et
    $kargo = $conn->query("SELECT varsayilan FROM kargo_sirketleri WHERE id = $id")->fetch();
    
    if($kargo && $kargo['varsayilan']) {
        echo json_encode(['success' => false, 'message' => 'Varsayılan kargo şirketi silinemez!']);
        exit;
    }
    
    // Kargo sil
    $conn->query("DELETE FROM kargo_sirketleri WHERE id = $id");
    echo json_encode(['success' => true]);
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>