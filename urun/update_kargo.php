<?php
include_once('../internal/db.php');
include_once('../internal/telegram.php');

header('Content-Type: application/json');
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Methods: POST");
header("Access-Control-Allow-Headers: Content-Type");

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);
    
    $ilan_kodu = $data['ilan_kodu'] ?? '';
    $takip_no  = $data['takip_no'] ?? '';
    $durum_metni = !empty($takip_no) ? $takip_no : "Kargoya Verildi";

    if (empty($ilan_kodu)) {
        echo json_encode(['success' => false, 'message' => 'İlan kodu eksik.']);
        exit;
    }

    try {
        // Önce ürün bilgilerini al ve MEVCUT DURUMU KONTROL ET
        $stmt = $conn->prepare("SELECT id, kargo_sirketi_id, kargo_sirketi, kargo_takip_kodu, ilan_urun_ismi, urun_fiyati, kargo_alici_isim FROM lists WHERE ilan_kodu = :ilan_kodu");
        $stmt->execute([':ilan_kodu' => $ilan_kodu]);
        $urun = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$urun) {
            echo json_encode(['success' => false, 'message' => 'Ürün bulunamadı.']);
            exit;
        }

        // İlanda kayıtlı kargo şirketini al, yoksa varsayılanı kullan
        $kargo_id = $urun['kargo_sirketi_id'] ?? null;
        $kargo_adi = $urun['kargo_sirketi'] ?? null;

        if ($kargo_id) {
            $stmtK = $conn->prepare("SELECT * FROM kargo_sirketleri WHERE id = :id AND aktif = 1");
            $stmtK->execute([':id' => $kargo_id]);
            $kargoRow = $stmtK->fetch(PDO::FETCH_ASSOC);
            if ($kargoRow) {
                $kargo_adi = $kargoRow['sirket_adi'];
            }
        }

        if (!$kargo_adi) {
            $stmtK = $conn->prepare("SELECT * FROM kargo_sirketleri WHERE varsayilan = 1 AND aktif = 1 LIMIT 1");
            $stmtK->execute();
            $kargoRow = $stmtK->fetch(PDO::FETCH_ASSOC);
            if ($kargoRow) {
                $kargo_id = $kargoRow['id'];
                $kargo_adi = $kargoRow['sirket_adi'];
            }
        }
        
        // EĞER ZATEN KARGOYA VERİLDİ İSE TEKRAR İŞLEM YAPMA
        if ($urun['kargo_takip_kodu'] === $durum_metni) {
            echo json_encode([
                'success' => true, 
                'message' => 'Ürün zaten kargoya verilmiş.',
                'durum' => $durum_metni,
                'sirket' => $kargo_adi
            ]);
            exit;
        }
        
        // Veritabanını güncelle
        $stmt = $conn->prepare("UPDATE lists SET 
                                kargo_takip_kodu = :durum_metni, 
                                kargo_sirketi = :kargo_sirketi,
                                kargo_sirketi_id = :kargo_id,
                                kullanici_takip_no = :kullanici_takip_no
                                WHERE ilan_kodu = :ilan_kodu");
        
        $result = $stmt->execute([
            ':durum_metni' => $durum_metni,
            ':kargo_sirketi' => $kargo_adi,
            ':kargo_id' => $kargo_id,
            ':kullanici_takip_no' => !empty($takip_no) ? $takip_no : null,
            ':ilan_kodu' => $ilan_kodu
        ]);

        if ($result && $stmt->rowCount() > 0) {

            // Adresli ilan ve takip numarası geldiyse admin kargo_takip tablosuna da ekle
            if (!empty($takip_no)) {
                $urun_id = $urun['id'];
                // Daha önce eklenmemişse ekle
                $chk = $conn->prepare("SELECT id FROM kargo_takip WHERE ilan_id = ?");
                $chk->execute([$urun_id]);
                if (!$chk->fetch()) {
                    $ins = $conn->prepare("INSERT INTO kargo_takip (ilan_id, takip_kodu, son_durum, son_guncelleme) VALUES (?, ?, ?, NOW())");
                    $ins->execute([$urun_id, $takip_no, 'Kullanıcı Ekledi']);
                }
            }
            // TELEGRAM BİLDİRİMİ GÖNDER - SADECE BİR KEZ
            global $telegram;
            
            // Fiyat formatını düzenle
            $fiyat = floatval(str_replace(',', '.', $urun['urun_fiyati']));
            $fiyat_formatted = number_format($fiyat, 2, ',', '.');
            
            $message = "🚚 <b>KARGOYA VERİLDİ!</b>\n\n";
            $message .= "━━━━━━━━━━━━━━━━━━━━━\n";
            $message .= "📦 <b>Ürün:</b> " . $urun['ilan_urun_ismi'] . "\n";
            $message .= "🆔 <b>İlan Kodu:</b> <code>" . $ilan_kodu . "</code>\n";
            $message .= "💰 <b>Fiyat:</b> <b>" . $fiyat_formatted . " TL</b>\n";
            $message .= "🚛 <b>Kargo:</b> " . $kargo_adi . "\n";
            if (!empty($takip_no)) {
                $message .= "🔢 <b>Takip No:</b> <code>" . $takip_no . "</code>\n";
            }
            $message .= "━━━━━━━━━━━━━━━━━━━━━\n";
            $message .= "👤 <b>Alıcı:</b> " . ($urun['kargo_alici_isim'] ?? 'Belirtilmemiş') . "\n";
            $message .= "━━━━━━━━━━━━━━━━━━━━━\n";
            $message .= "📅 <b>Tarih:</b> " . date('d.m.Y H:i:s') . "\n";
            
            // SADECE BİR KERE GÖNDER
            $telegram->sendMessage($message);
            
            // Log ekleyelim (hata ayıklama için)
            error_log("Telegram bildirimi gönderildi: " . $ilan_kodu . " - " . date('Y-m-d H:i:s'));
            
            echo json_encode([
                'success' => true, 
                'message' => 'Kargo durumu güncellendi ve Telegram bildirimi gönderildi.',
                'durum' => $durum_metni,
                'sirket' => $kargo_adi
            ]);
        } else {
            echo json_encode(['success' => false, 'message' => 'İlan bulunamadı veya zaten güncel.']);
        }

    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Telegram hatası: ' . $e->getMessage()]);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek metodu.']);
}
?>