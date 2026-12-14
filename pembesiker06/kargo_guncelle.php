<?php
header('Content-Type: application/json');

// Veritabanı bağlantısı
include "../internal/db.php";

// Form verilerini al
$id = $_POST['id'] ?? 0;
$sirket_adi = $_POST['sirket_adi'] ?? '';
$aktif = isset($_POST['aktif']) ? 1 : 0;
$varsayilan = isset($_POST['varsayilan']) ? 1 : 0;

// Logo yükleme
$logo_update = '';
$params = [':sirket_adi' => $sirket_adi, ':aktif' => $aktif, ':varsayilan' => $varsayilan, ':id' => $id];

if(isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
    $uploadDir = '../urun/assets/img/kargo-logos/';
    if(!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    $fileName = uniqid() . '_' . basename($_FILES['logo']['name']);
    $targetPath = $uploadDir . $fileName;
    
    if(move_uploaded_file($_FILES['logo']['tmp_name'], $targetPath)) {
        $logo_update = ', logo_url = :logo_url';
        $params[':logo_url'] = $targetPath;
    }
}

// Varsayılan ayarlanıyorsa diğerlerini varsayılan olmaktan çıkar
if($varsayilan) {
    $stmt = $conn->prepare("UPDATE kargo_sirketleri SET varsayilan = 0 WHERE id != :id");
    $stmt->execute([':id' => $id]);
}

// Kargo güncelle
try {
    $sql = "UPDATE kargo_sirketleri SET 
            sirket_adi = :sirket_adi, 
            aktif = :aktif, 
            varsayilan = :varsayilan
            $logo_update 
            WHERE id = :id";
    
    $stmt = $conn->prepare($sql);
    $stmt->execute($params);
    
    echo json_encode(['success' => true]);
} catch(PDOException $e) {
    echo json_encode([
        'success' => false, 
        'message' => 'Veritabanı hatası: ' . $e->getMessage(),
        'error_details' => $e->getTraceAsString()
    ]);
}
?>