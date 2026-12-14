<?php
header('Content-Type: application/json');

// Veritabanı bağlantısı
include "../internal/db.php";

$id = $_POST['id'] ?? 0;

try {
    // Önce tüm kargoları varsayılan olmaktan çıkar
    $conn->query("UPDATE kargo_sirketleri SET varsayilan = 0");
    
    // Sonra seçilen kargoyu varsayılan yap
    $conn->query("UPDATE kargo_sirketleri SET varsayilan = 1 WHERE id = $id");
    
    echo json_encode(['success' => true]);
} catch(PDOException $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>