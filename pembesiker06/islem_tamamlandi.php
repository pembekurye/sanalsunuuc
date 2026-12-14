<?php
// JSON endpoint - header.php kullanma
include_once('conn.php');

header('Content-Type: application/json');

// Sadece POST isteklerini kabul et
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Sadece POST isteği kabul edilir.']);
    exit;
}

// JSON verisini al
$input = json_decode(file_get_contents('php://input'), true);

if (!$input || !isset($input['id']) || !isset($input['ilan_kodu']) || !isset($input['action'])) {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek.']);
    exit;
}

$id = intval($input['id']);
$ilan_kodu = $input['ilan_kodu'];
$action = $input['action'];

try {
    if ($action === 'complete') {
        // İlanı güncelle
        $updateStmt = $conn->prepare("UPDATE lists SET 
            payment_status = 'completed',
            kargo_takip_durumu = 'teslim_edildi',
            updated_at = NOW() 
            WHERE id = ? AND ilan_kodu = ?");
        
        $success = $updateStmt->execute([$id, $ilan_kodu]);

        if ($success) {
            echo json_encode([
                'success' => true, 
                'message' => 'İşlem başarıyla tamamlandı. Ödeme 3 iş günü içinde satıcıya aktarılacak.'
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'Veritabanı güncelleme hatası.']);
        }
    } else {
        echo json_encode(['success' => false, 'message' => 'Geçersiz işlem.']);
    }
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Veritabanı hatası: ' . $e->getMessage()]);
}
?>