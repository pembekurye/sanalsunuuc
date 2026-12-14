<?php
require 'conn.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $urunismi = $_POST['urunisim'];
    $urunfiyati = $_POST['ilanurunfiyat'];
    $ilankodu = $_POST['ilankodu'];
    $teslimat_tipi = $_POST['teslimat_tipi'] ?? 'adresli'; // 'adresli' veya 'kodlu'
    $kargo_sirketi_id = !empty($_POST['kargo_sirketi_id']) ? intval($_POST['kargo_sirketi_id']) : null;
    $kargo_sirketi = !empty($_POST['kargo_sirketi']) ? trim($_POST['kargo_sirketi']) : null;

    if ($teslimat_tipi === 'kodlu') {
        $kargoadres = $_POST['teslim_kodu'] ?? '';
        $kardoadsoyad = $_POST['teslimkargoadsoyad'] ?? '';
        $kargonumara = $_POST['teslimkargonumara'] ?? '';
    } else {
        $kargoadres = $_POST['teslimkargoadres'] ?? '';
        $kardoadsoyad = $_POST['teslimkargoadsoyad'] ?? '';
        $kargonumara = $_POST['teslimkargonumara'] ?? '';
    }

    function temizleEtkinlikIsmi($isim)
    {
        $turkce_harfler = ['Ç', 'Ğ', 'İ', 'Ö', 'Ş', 'Ü'];
        $duz_harfler = ['C', 'G', 'I', 'O', 'S', 'U'];
        $isim = str_replace($turkce_harfler, $duz_harfler, $isim);
        $turkce_kucuk = ['ç', 'ğ', 'ı', 'ö', 'ş', 'ü'];
        $duz_kucuk = ['c', 'g', 'i', 'o', 's', 'u'];
        $isim = str_replace($turkce_kucuk, $duz_kucuk, $isim);
        $isim = preg_replace('/[^a-zA-Z0-9]/', '_', $isim);
        return $isim;
    }

    $temizisim = temizleEtkinlikIsmi($urunismi);
    $upload_dir = '../urun/images/';
    $ilan_gorsel = '';

    if (isset($_FILES['urungorsel']) && $_FILES['urungorsel']['error'] == 0) {
        $filename = $_FILES['urungorsel']['name'];
        $uzanti = strtolower(pathinfo($filename, PATHINFO_EXTENSION));

        if (!in_array($uzanti, ['jpg', 'jpeg', 'png'])) {
            $_SESSION['error_message'] = "Sanatçı görseli sadece .jpg, .jpeg veya .png olabilir!";
            header("Location: addbun.php");
            exit;
        }

        $yeni_dosya_adi = $temizisim . '_' . $ilankodu . '.' . $uzanti;
        $hedef_yol = $upload_dir . $yeni_dosya_adi;

        if (move_uploaded_file($_FILES['urungorsel']['tmp_name'], $hedef_yol)) {
            // Burada sadece web yolu kaydediyoruz:
            $ilan_gorsel = '../urun/images/' . $yeni_dosya_adi;
        } else {
            $_SESSION['error_message'] = "Dosya yüklenirken hata oluştu!";
            header("Location: addbun.php");
            exit;
        }
    }

    $stmt = $conn->prepare("INSERT INTO lists (ilan_urun_ismi, ilan_kodu, ilan_gorseli, kargo_adres_teslim, kargo_numara_teslim, urun_fiyati, kargo_alici_isim, teslimat_tipi, kargo_sirketi, kargo_sirketi_id) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
    if ($stmt->execute([
        $urunismi,
        $ilankodu,
        $ilan_gorsel,
        $kargoadres,
        $kargonumara,
        $urunfiyati,
        $kardoadsoyad,
        $teslimat_tipi,
        $kargo_sirketi,
        $kargo_sirketi_id
    ])) {
        $_SESSION['success_message'] = 'Ürün başarıyla eklendi!';
    } else {
        $_SESSION['error_message'] = 'Ürün eklenirken bir hata oluştu!';
    }

    header("Location: addbun.php");
    exit;
}
?>
