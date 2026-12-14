<?php
// İlan bilgileri (veritabanından çekiliyormuş gibi)
$ilanKodu = 'ABC123';
$ilanUrl = 'https://site.com/ilan/ABC123';

$ilan = [
    'ilan_urun_ismi' => 'Örnek Ürün',
    'ilan_fiyati' => '53600,00'
];

// Fiyatı düzenle
$rawFiyat = $ilan['ilan_fiyati'];
$virgulPozisyon = strpos($rawFiyat, ',');
if ($virgulPozisyon !== false) {
    $rawFiyat = substr($rawFiyat, 0, $virgulPozisyon);
}
$ilanFiyat = number_format((int)$rawFiyat, 0, ',', '.');

// Şablon dosyasını oku
$sablonDosya = 'sahibinden.html';
if (!file_exists($sablonDosya)) {
    die('Şablon dosyası bulunamadı.');
}

$mailIcerik = file_get_contents($sablonDosya);

// Şablondaki yer tutucuları değiştir
$mailIcerik = str_replace('{{ilan_no}}', htmlspecialchars($ilanKodu), $mailIcerik);
$mailIcerik = str_replace('{{ilan_adi}}', htmlspecialchars($ilan['ilan_urun_ismi']), $mailIcerik);
$mailIcerik = str_replace('{{fiyat}}', htmlspecialchars($ilanFiyat), $mailIcerik);
$mailIcerik = str_replace('{{ilan_url}}', htmlspecialchars($ilanUrl), $mailIcerik);

// Sonuç
echo $mailIcerik;
