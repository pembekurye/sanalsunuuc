<?php
// sablon_sil.php
include 'conn.php'; // PDO bağlantısı

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Geçersiz şablon ID");
}

$id = (int)$_GET['id'];

try {
    // Önce şablon dosyasını al (silmeden önce dosyayı da silmek için)
    $stmt = $conn->prepare("SELECT sablon_yolu FROM sablonlar WHERE id = :id");
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();
    $sablon = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$sablon) {
        die("Şablon bulunamadı");
    }

    // Şablon dosyası varsa sil (isteğe bağlı)
    $filePath = $sablon['sablon_yolu'];
    if ($filePath && file_exists($filePath)) {
        unlink($filePath);
    }

    // Şablonu veritabanından sil
    $stmt = $conn->prepare("DELETE FROM sablonlar WHERE id = :id");
    $stmt->bindParam(':id', $id, PDO::PARAM_INT);
    $stmt->execute();

    // Başarılıysa geri yönlendir (örneğin sablon liste sayfasına)
    header("Location: mailGonder.php?msg=Silindi");
    exit;

} catch (PDOException $e) {
    echo "Hata: " . $e->getMessage();
}
