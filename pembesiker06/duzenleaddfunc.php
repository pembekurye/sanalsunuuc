<?php
session_start();
require 'conn.php';

// Etkinlik Duzenle
if (isset($_POST['etkinlikduzenle'])) {
    $etkinlik_id = $_POST['id']; // Bungalov ID'si
    $etkinliktarih = $_POST['etkinliktarih'];
    $etkinlikisim = $_POST['etkinlikisim'];
    $etkinlikdetay = $_POST['etkinlikdetay'];
    $etkinlikmekan = $_POST['etkinlikmekan'];

    $upload_dir = '../img/etkinlik/';

    // Etkinlik görseli işlemi
    $etkinlikgorsel_yolu = null;
    if (isset($_FILES['etkinlikgorsel']) && $_FILES['etkinlikgorsel']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['etkinlikgorsel'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'png', 'jpeg'])) {
            $filename = uniqid('etkinlik_') . '.' . $ext;
            $target = $upload_dir . $filename;
            if (move_uploaded_file($file['tmp_name'], $target)) {
                $etkinlikgorsel_yolu = $target;
            }
        }
    }

    // Etkinlik güncelleme sorgusu (görsel değiştiyse ona göre)
    $sql = "UPDATE events SET etkinliktarih = :tarih, etkinlikisim = :isim, etkinlikdetay = :detay, etkinlikmekan = :mekan";
    $params = [
        ':tarih' => $etkinliktarih,
        ':isim' => $etkinlikisim,
        ':detay' => $etkinlikdetay,
        ':mekan' => $etkinlikmekan,
        ':id' => $etkinlik_id
    ];
    if ($etkinlikgorsel_yolu) {
        $sql .= ", etkinlikgorsel = :gorsel";
        $params[':gorsel'] = $etkinlikgorsel_yolu;
    }
    $sql .= " WHERE id = :id";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);


    $_SESSION['success_message'] = 'Etkinlik başarıyla güncellendi!';
    header("Location: addbun.php?id=$etkinlik_id");
    exit;
}
// Artist Duzenle
if (isset($_POST['artistduzenle'])) {
    $artist_id = $_POST['artist_id'];
    $sanatciadi = $_POST['sanatciadi'];
    $upload_dir = '../img/etkinlik/';
    $artistgorselyolu = null;
    function temizleEtkinlikIsmi($isim)
    {
        // Türkçe harfleri dönüştür
        $turkce_harfler = ['Ç', 'Ğ', 'İ', 'Ö', 'Ş', 'Ü'];
        $duz_harfler = ['C', 'G', 'I', 'O', 'S', 'U'];

        $isim = str_replace($turkce_harfler, $duz_harfler, $isim);

        // Küçük Türkçe harfleri dönüştür
        $turkce_kucuk = ['ç', 'ğ', 'ı', 'ö', 'ş', 'ü'];
        $duz_kucuk = ['c', 'g', 'i', 'o', 's', 'u'];

        $isim = str_replace($turkce_kucuk, $duz_kucuk, $isim);

        // Özel karakterleri kaldır ve boşlukları yerine alt çizgi koy
        $isim = preg_replace('/[^a-zA-Z0-9]/', '_', $isim);

        return $isim;
    }

    // Örnek kullanım
    $temizisim = temizleEtkinlikIsmi($sanatciadi);

    if (isset($_FILES['sanatciresim']) && $_FILES['sanatciresim']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['sanatciresim'];
        $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        if (in_array($ext, ['jpg', 'png', 'jpeg'])) {
            $filename = $temizisim . '_' . uniqid('') . '.' . $ext;
            $target = $upload_dir . $filename;
            if (move_uploaded_file($file['tmp_name'], $target)) {
                $artistgorselyolu = $target;
            }
        }
    }

    // SQL güncellemesi
    $sql = "UPDATE artists SET sanatciadi = :sanatciadi";
    $params = [
        ':sanatciadi' => $sanatciadi,
        ':id' => $artist_id
    ];
    if ($artistgorselyolu) {
        $sql .= ", sanatciresim = :gorsel";
        $params[':gorsel'] = $artistgorselyolu;
    }
    $sql .= " WHERE id = :id";

    $stmt = $conn->prepare($sql);
    $stmt->execute($params);

    $_SESSION['success_message'] = 'Etkinlik başarıyla güncellendi!';
    header("Location: addbun.php?id=$artist_id");
    exit;
} elseif (isset($_POST['artistekle'])) {
    $sanatciadlari = $_POST['sanatciadi'] ?? [];
    $etkinlik_id = $_POST['etkinlik_id'] ?? null;
    $etkinlikisim = $_POST['etkinlikisim'] ?? '';

    if (!$etkinlik_id) {
        $_SESSION['error_message'] = "Etkinlik ID bulunamadı!";
        header("Location: addbun.php");
        exit;
    }

    $sanatciresimler = $_FILES['sanatciresim'] ?? null;
    $upload_dir_2 = '../img/etkinlik/';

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

    $temizisim = temizleEtkinlikIsmi($etkinlikisim);

    // Dosya uzantılarını kontrol et
    foreach ($sanatciresimler['name'] as $filename) {
        $uzanti = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        if (!in_array($uzanti, ['jpg', 'png'])) {
            $_SESSION['error_message'] = "Sanatçı görseli sadece .jpg veya .png olabilir!";
            header("Location: addbun.php?id=" . $etkinlik_id);
            exit;
        }
    }

    $adet = min(count($sanatciadlari), count($sanatciresimler['name']));
    for ($i = 0; $i < $adet; $i++) {
        $ad = trim($sanatciadlari[$i]);
        if ($ad === '') continue;

        $resim = $sanatciresimler['name'][$i];
        $tmp_name = $sanatciresimler['tmp_name'][$i];

        if (empty($resim) || empty($tmp_name)) continue;

        $uzanti = strtolower(pathinfo($resim, PATHINFO_EXTENSION));
        $dosyaadi = $temizisim . '_' . uniqid() . '.' . $uzanti;
        $hedef_yol = $upload_dir_2 . $dosyaadi;

        if (!move_uploaded_file($tmp_name, $hedef_yol)) {
            $_SESSION['error_message'] = "Sanatçı resmi yüklenirken hata oluştu: $resim";
            header("Location: addbun.php?id=" . $etkinlik_id);
            exit;
        }

        $stmt2 = $conn->prepare("INSERT INTO artists (etkinlik_id, sanatciadi, sanatciresim) VALUES (?, ?, ?)");
        if (!$stmt2) {
            $hata = $conn->errorInfo();
            $_SESSION['error_message'] = "PDO prepare hatası: " . $hata[2];
            header("Location: addbun.php?id=" . $etkinlik_id);
            exit;
        }

        if (!$stmt2->execute([$etkinlik_id, $ad, $hedef_yol])) {
            $_SESSION['error_message'] = "Sanatçı eklenirken hata oluştu: $ad";
            header("Location: addbun.php?id=" . $etkinlik_id);
            exit;
        }
    }

    $_SESSION['success_message'] = 'Etkinlik ve sanatçılar başarıyla eklendi!';
    header("Location: addbun.php?id=" . $etkinlik_id);
    exit;
} elseif (isset($_POST['biletekle'])) {
    // Tekli bilet ekleme işlemi
    $etkinlik_id = $_POST['etkinlik_id'] ?? '';
    $bilet_adi = trim($_POST['bilet_ismi'] ?? '');
    $bilet_fiyati = trim($_POST['bilet_fiyati'] ?? '');
    $bilet_kategori = htmlspecialchars($_POST['bilet_kategori']) ?? '';
    $bilet_durum = $_POST['bilet_durum'] ?? '';

    if ($bilet_adi === '' || $bilet_fiyati === '') {
        $_SESSION['error_message'] = "Bilet adı veya fiyatı boş olamaz.";
        header("Location: addbun.php?id=" . $etkinlik_id);
        exit;
    }

    $stmt = $conn->prepare("INSERT INTO biletler (etkinlik_id, biletismi, biletfiyati, kategori, bilet_durum) VALUES (?, ?, ?, ?, ?)");
    if ($stmt->execute([$etkinlik_id, $bilet_adi, $bilet_fiyati, $bilet_kategori, $bilet_durum])) {
        $_SESSION['success_message'] = 'Bilet başarıyla eklendi!';
    } else {
        $_SESSION['error_message'] = 'Bilet eklenirken hata oluştu.';
    }

    header("Location: addbun.php?id=" . $etkinlik_id);
    exit;
} elseif (isset($_POST['biletduzenle'])) {
    $etkinlik_id = $_POST['etkinlik_id'] ?? '';
    $bilet_idler = $_POST['bilet_id'] ?? [];
    $bilet_isimleri = $_POST['bilet_ismi'] ?? [];
    $bilet_fiyatlari = $_POST['bilet_fiyati'] ?? [];
    $bilet_kategoriler = $_POST['bilet_kategori'] ?? [];
    $bilet_durumlar = $_POST['bilet_durum'] ?? [];

    $hata_var = false;

    foreach ($bilet_idler as $index => $bilet_id) {
        $isim = trim($bilet_isimleri[$index] ?? '');
        $fiyat = trim($bilet_fiyatlari[$index] ?? '');
        $kategori = htmlspecialchars($bilet_kategoriler[$index] ?? '');
        $durum = $bilet_durumlar[$index] ?? '';

        if ($isim === '' || $fiyat === '') {
            $hata_var = true;
            continue;
        }

        // Güncelleme işlemi
        $stmt = $conn->prepare("UPDATE biletler SET biletismi = ?, biletfiyati = ?, kategori = ?, bilet_durum = ? WHERE id = ? AND etkinlik_id = ?");
        $stmt->execute([$isim, $fiyat, $kategori, $durum, $bilet_id, $etkinlik_id]);
    }

    if ($hata_var) {
        $_SESSION['error_message'] = 'Bazı biletlerde boş alanlar vardı, bu yüzden güncellenmedi.';
    } else {
        $_SESSION['success_message'] = 'Tüm biletler başarıyla güncellendi.';
    }

    header("Location: addbun.php?id=" . $etkinlik_id);
    exit;
} else {
    echo "Hiçbir form tanınmadı.";
}
