<?php
// Hata raporlamayı aç
error_reporting(E_ALL);
ini_set('display_errors', 1);

require 'header.php';

header('Content-Type: application/json');

// Basit debug
error_log("Update image called with ID: " . ($_POST['id'] ?? 'null'));
error_log("File received: " . ($_FILES['image']['name'] ?? 'null'));

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['image'])) {
    $id = intval($_POST['id']);
    
    // Upload dizini
    $uploadDir = '../urun/images/';
    
    // Dizin yoksa oluştur
    if (!is_dir($uploadDir)) {
        if (!mkdir($uploadDir, 0755, true)) {
            echo json_encode(['success' => false, 'message' => 'Dizin oluşturulamadı']);
            exit;
        }
    }
    
    // Dosya bilgileri
    $fileName = uniqid() . '_' . basename($_FILES['image']['name']);
    $targetPath = $uploadDir . $fileName;
    
    // Dosya tipi kontrolü
    $allowedTypes = ['image/jpeg', 'image/jpg', 'image/png', 'image/gif'];
    $fileType = mime_content_type($_FILES['image']['tmp_name']);
    
    if (!in_array($fileType, $allowedTypes)) {
        echo json_encode(['success' => false, 'message' => 'Sadece JPG, PNG ve GIF dosyaları yüklenebilir']);
        exit;
    }
    
    // Dosya boyutu kontrolü
    if ($_FILES['image']['size'] > 5 * 1024 * 1024) {
        echo json_encode(['success' => false, 'message' => 'Dosya boyutu 5MB\'dan küçük olmalıdır']);
        exit;
    }
    
    // Dosyayı yükle
    if (move_uploaded_file($_FILES['image']['tmp_name'], $targetPath)) {
        // Veritabanını güncelle
        $imageUrl = '../urun/images/' . $fileName;
        
        try {
            $stmt = $conn->prepare("UPDATE lists SET ilan_gorseli = ? WHERE id = ?");
            $result = $stmt->execute([$imageUrl, $id]);
            
            if ($result) {
                echo json_encode(['success' => true, 'message' => 'Resim başarıyla güncellendi']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Veritabanı güncelleme başarısız']);
            }
        } catch (PDOException $e) {
            error_log("Database error: " . $e->getMessage());
            echo json_encode(['success' => false, 'message' => 'Veritabanı hatası']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Dosya yüklenirken hata oluştu']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Dosya seçilmedi veya geçersiz istek']);
}
?>