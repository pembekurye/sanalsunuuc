<?php
// goruntule_sablon.php

include 'conn.php'; // PDO ile db bağlantısı

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Geçersiz şablon ID");
}

$sablon_id = (int)$_GET['id'];

$sql = "SELECT sablon_yolu, baslik FROM sablonlar WHERE id = :id";
$stmt = $conn->prepare($sql);
$stmt->bindParam(':id', $sablon_id, PDO::PARAM_INT);
$stmt->execute();

$row = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$row) {
    die("Şablon bulunamadı");
}

$filePath = $row['sablon_yolu'];

// Güvenlik için sadece belirli dizin altında izin verilebilir, örneğin "sablonlar/" klasörü
if (strpos(realpath($filePath), realpath(__DIR__ . '/sablonlar/')) !== 0) {
    die("Yetkisiz dosya erişimi");
}

$htmlContent = file_exists($filePath) ? file_get_contents($filePath) : "Şablon dosyası bulunamadı.";

?>

<!DOCTYPE html>
<html lang="tr">
<head>
  <meta charset="UTF-8" />
  <title>Şablon Önizleme - <?= htmlspecialchars($row['baslik']) ?></title>
  <style>
    body { padding: 20px; background: #fff; font-family: Arial, sans-serif; }
    .container { max-width: 900px; margin: auto; border: 1px solid #ccc; padding: 10px; background: #f9f9f9; }
  </style>
</head>
<body>
  <h2>Şablon Önizleme: <?= htmlspecialchars($row['baslik']) ?></h2>
  <div class="container">
    <?= $htmlContent ?>
  </div>
</body>
</html>
