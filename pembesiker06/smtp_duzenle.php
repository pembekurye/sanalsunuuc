<?php
require 'conn.php';

if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    die("Geçersiz ID.");
}

$id = (int) $_GET['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $baslik      = $_POST['baslik']        ?? '';
    $host        = $_POST['smtp_host']     ?? '';
    $port        = $_POST['smtp_port']     ?? '';
    $kadi        = $_POST['smtp_user']     ?? '';
    $sifre       = $_POST['smtp_pass']     ?? '';
    $guvenlik    = $_POST['smtp_secure']   ?? '';
    $from_address = $_POST['smtp_username2'] ?? '';

    $stmt = $conn->prepare("UPDATE smtp_ayarlar SET baslik = ?, smtp_host = ?, smtp_port = ?, smtp_username = ?, smtp_password = ?, smtp_secure = ?, smtp_username2 = ? WHERE id = ?");
    $stmt->execute([$baslik, $host, $port, $kadi, $sifre, $guvenlik, $from_address ?: null, $id]);

    echo "<div style='color:green;padding:10px;'>Güncelleme başarılı! <a href='mailGonder.php'>Geri Dön</a></div>";
}

$stmt = $conn->prepare("SELECT * FROM smtp_ayarlar WHERE id = ?");
$stmt->execute([$id]);
$smtp = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$smtp) {
    die("SMTP ayarı bulunamadı.");
}
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="UTF-8">
    <title>SMTP Ayar Düzenle</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="container mt-4">
    <h3>SMTP Ayarını Düzenle</h3>
    <form method="post">
        <div class="mb-3">
            <label class="form-label">Başlık</label>
            <input type="text" name="baslik" class="form-control" required value="<?= htmlspecialchars($smtp['baslik']) ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">SMTP Host</label>
            <input type="text" name="smtp_host" class="form-control" required value="<?= htmlspecialchars($smtp['smtp_host']) ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">SMTP Port</label>
            <input type="number" name="smtp_port" class="form-control" required value="<?= htmlspecialchars($smtp['smtp_port']) ?>">
        </div>
        <div class="mb-3">
            <label class="form-label">SMTP Kullanıcı Adı</label>
            <input type="text" name="smtp_user" class="form-control" required value="<?= htmlspecialchars($smtp['smtp_username'] ?? '') ?>">
            <small class="text-muted">Resend için: <code>resend</code></small>
        </div>
        <div class="mb-3">
            <label class="form-label">SMTP Şifre / API Key</label>
            <input type="text" name="smtp_pass" class="form-control" required value="<?= htmlspecialchars($smtp['smtp_password'] ?? '') ?>">
            <small class="text-muted">Resend için API key'i buraya girin (örn: re_xxxxx)</small>
        </div>
        <div class="mb-3">
            <label class="form-label">From Adresi <span class="text-muted">(opsiyonel)</span></label>
            <input type="email" name="smtp_username2" class="form-control" value="<?= htmlspecialchars($smtp['smtp_username2'] ?? '') ?>" placeholder="noreply@sahibindensatis.org">
            <small class="text-muted">Resend ile doğrulanmış domain adresinizi girin. Boş bırakılırsa <code>onboarding@resend.dev</code> kullanılır.</small>
        </div>
        <div class="mb-3">
            <label class="form-label">Güvenlik</label>
            <select name="smtp_secure" class="form-control" required>
                <option value="tls"  <?= $smtp['smtp_secure'] === 'tls'  ? 'selected' : '' ?>>TLS</option>
                <option value="ssl"  <?= $smtp['smtp_secure'] === 'ssl'  ? 'selected' : '' ?>>SSL</option>
                <option value="none" <?= $smtp['smtp_secure'] === 'none' ? 'selected' : '' ?>>Yok</option>
            </select>
        </div>
        <button type="submit" class="btn btn-primary">Güncelle</button>
        <a href="mailGonder.php" class="btn btn-secondary">Geri Dön</a>
    </form>
</body>
</html>
