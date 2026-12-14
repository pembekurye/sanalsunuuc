<?php
// sablon_duzenle.php
include 'conn.php'; // PDO bağlantısı

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Geçersiz şablon ID");
}

$id = (int)$_GET['id'];

// Şablonu veritabanından çek
$stmt = $conn->prepare("SELECT * FROM sablonlar WHERE id = :id");
$stmt->bindParam(':id', $id, PDO::PARAM_INT);
$stmt->execute();
$sablon = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$sablon) {
    die("Şablon bulunamadı");
}

$errors = [];
$success = "";

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $baslik = trim($_POST['baslik']);

    if ($baslik === '') {
        $errors[] = "Başlık boş olamaz.";
    }

    $yuklenenDosyaYolu = $sablon['sablon_yolu'];

    // Eğer yeni dosya yüklendiyse işle
    if (isset($_FILES['sablonDosya']) && $_FILES['sablonDosya']['error'] === UPLOAD_ERR_OK) {
        $allowedTypes = ['text/html'];
        $fileType = mime_content_type($_FILES['sablonDosya']['tmp_name']);
        if (!in_array($fileType, $allowedTypes)) {
            $errors[] = "Yalnızca HTML dosyası yükleyebilirsiniz.";
        } elseif ($_FILES['sablonDosya']['size'] > 2 * 1024 * 1024) {
            $errors[] = "Dosya boyutu 2MB'den büyük olamaz.";
        } else {
            // Eski dosyayı sil
            if (file_exists($sablon['sablon_yolu'])) {
                unlink($sablon['sablon_yolu']);
            }

            // Yeni dosyayı sablonlar klasörüne kaydet
            $uploadDir = __DIR__ . '/sablonlar/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $newFileName = uniqid('sablon_', true) . '.html';
            $newFilePath = $uploadDir . $newFileName;

            if (move_uploaded_file($_FILES['sablonDosya']['tmp_name'], $newFilePath)) {
                $yuklenenDosyaYolu = 'sablonlar/' . $newFileName;
            } else {
                $errors[] = "Dosya yüklenirken bir hata oluştu.";
            }
        }
    }

    if (empty($errors)) {
        // Veritabanını güncelle
        $stmt = $conn->prepare("UPDATE sablonlar SET baslik = :baslik, sablon_yolu = :sablon_yolu WHERE id = :id");
        $stmt->bindParam(':baslik', $baslik);
        $stmt->bindParam(':sablon_yolu', $yuklenenDosyaYolu);
        $stmt->bindParam(':id', $id, PDO::PARAM_INT);
        $stmt->execute();

        $success = "Şablon başarıyla güncellendi.";

        // Güncellenen bilgileri tekrar çek (isteğe bağlı)
        $sablon['baslik'] = $baslik;
        $sablon['sablon_yolu'] = $yuklenenDosyaYolu;
    }
}
?>

<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8" />
    <title>Şablon Düzenle - <?= htmlspecialchars($sablon['baslik']) ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
      iframe { width: 100%; height: 400px; border: 1px solid #ccc; margin-top: 15px; }
    </style>
</head>
<body class="container py-4">

<h2>Şablon Düzenle</h2>

<?php if ($success): ?>
    <div class="alert alert-success"><?= $success ?></div>
<?php endif; ?>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <ul>
        <?php foreach ($errors as $error): ?>
            <li><?= htmlspecialchars($error) ?></li>
        <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form action="" method="POST" enctype="multipart/form-data">
    <div class="mb-3">
        <label for="baslik" class="form-label">Şablon Başlığı</label>
        <input type="text" name="baslik" id="baslik" class="form-control" value="<?= htmlspecialchars($sablon['baslik']) ?>" required>
    </div>

    <div class="mb-3">
        <label for="sablonDosya" class="form-label">Yeni HTML Şablon Dosyası Yükle (opsiyonel)</label>
        <input type="file" name="sablonDosya" id="sablonDosya" class="form-control" accept=".html,text/html">
        <small class="form-text text-muted">Mevcut dosya: <?= htmlspecialchars($sablon['sablon_yolu']) ?></small>
    </div>

    <button type="submit" class="btn btn-primary">Güncelle</button>
    <a href="mailGonder.php" class="btn btn-secondary">Geri Dön</a>
</form>

<h4 class="mt-4">Şablon Önizleme</h4>
<?php if (file_exists($sablon['sablon_yolu'])): ?>
    <iframe src="<?= htmlspecialchars($sablon['sablon_yolu']) ?>"></iframe>
<?php else: ?>
    <p>Şablon dosyası bulunamadı.</p>
<?php endif; ?>

</body>
</html>
