<?php
// ilan_bilgisi.php
header('Content-Type: application/json');

require 'conn.php'; // PDO bağlantın

if (!isset($_GET['ilan_kodu'])) {
    echo json_encode(['error' => 'İlan kodu belirtilmedi']);
    exit;
}

$ilan_kodu = $_GET['ilan_kodu'];

$stmt = $conn->prepare("SELECT ilan_kodu, ilan_urun_ismi, urun_fiyati FROM lists WHERE ilan_kodu = ?");
$stmt->execute([$ilan_kodu]);
$ilan = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$ilan) {
    echo json_encode(['error' => 'İlan bulunamadı']);
    exit;
}

// Örnek fiyat yoksa 0 yap
if (!isset($ilan['urun_fiyati']) || trim($ilan['urun_fiyati']) === '') {
    $ilan['urun_fiyati'] = 'Belirtilmedi';
} else {
    // Öncelikle sonu ",00" ise kaldır
    $fiyat = $ilan['urun_fiyati'];
    $fiyat = preg_replace('/,00$/', '', $fiyat);

    // Eğer içinde virgül varsa (örneğin 35000,50 gibi), virgülü nokta yap ya da kaldırmak isteyebilirsin
    // Burada sadece sondaki virgülü kaldırdık, sen istersen virgül kullanımını değiştirebilirsin.

    // Şimdi sadece rakamları alalım (virgül noktayı değiştirmek için)
    $fiyat = str_replace(',', '.', $fiyat); // Eğer ondalık ayırıcı varsa nokta yap

    // Ondalık kısmı da dikkate almak istersen float yap
    $fiyatFloat = floatval($fiyat);

    // Binlik ayırıcılı format (virgül yerine nokta)
    $ilan['urun_fiyati'] = number_format($fiyatFloat, 0, ',', '.'); // Örn: 35000 -> 35.000
}
// İlan URL’yi burada da oluşturabilirsin
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? "https" : "http";
$domain = $protocol . "://" . $_SERVER['HTTP_HOST'];
$ilan['ilan_url'] = $domain . '/urun/' . $ilan['ilan_kodu'];

echo json_encode($ilan);
