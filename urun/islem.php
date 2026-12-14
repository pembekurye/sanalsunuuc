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

    if (isset($data['action']) && $data['action'] === 'reject') {
        try {
            // Önce ürün bilgilerini al
            $stmt = $conn->prepare("SELECT * FROM lists WHERE ilan_kodu = :ilan_kodu");
            $stmt->execute([':ilan_kodu' => $data['ilan_kodu']]);
            $urun = $stmt->fetch(PDO::FETCH_ASSOC);
            
            // ZATEN REDDEDİLMİŞ Mİ KONTROL ET
            if ($urun && $urun['payment_status'] === 'rejected') {
                echo json_encode(['success' => true, 'message' => 'Zaten reddedilmiş.']);
                exit;
            }
            
            $stmt = $conn->prepare("UPDATE lists SET payment_status = 'rejected' WHERE ilan_kodu = :ilan_kodu");
            $stmt->execute([':ilan_kodu' => $data['ilan_kodu']]);
            
            // REDDEDİLDİ BİLDİRİMİ - SADECE BİR KEZ
            if ($urun && $urun['payment_status'] !== 'rejected') {
                global $telegram;
                
                $fiyat = floatval(str_replace(',', '.', $urun['urun_fiyati']));
                $fiyat_formatted = number_format($fiyat, 2, ',', '.');
                
                $message = "❌ <b>SATIŞ REDDEDİLDİ!</b>\n\n";
                $message .= "━━━━━━━━━━━━━━━━━━━━━\n";
                $message .= "📦 <b>Ürün:</b> " . $urun['ilan_urun_ismi'] . "\n";
                $message .= "🆔 <b>İlan Kodu:</b> <code>" . $data['ilan_kodu'] . "</code>\n";
                $message .= "💰 <b>Fiyat:</b> " . $fiyat_formatted . " TL\n";
                $message .= "━━━━━━━━━━━━━━━━━━━━━\n";
                $message .= "👤 <b>Alıcı:</b> " . ($urun['kargo_alici_isim'] ?? 'Belirtilmemiş') . "\n";
                $message .= "━━━━━━━━━━━━━━━━━━━━━\n";
                $message .= "📅 <b>Tarih:</b> " . date('d.m.Y H:i:s') . "\n";
                
                $telegram->sendMessage($message);
                error_log("Red bildirimi gönderildi: " . $data['ilan_kodu']);
            }
            
            echo json_encode(['success' => true]);
        } catch (Exception $e) {
            echo json_encode(['success' => false, 'message' => $e->getMessage()]);
        }
        exit;
    }

    // FORM DATA isteği (IBAN Kaydı)
    $ilan_kodu    = $_POST['ilan_kodu'] ?? '';
    $bank_name    = $_POST['bank_name'] ?? '';
    $account_name = $_POST['account_name'] ?? '';
    $iban_number  = str_replace(' ', '', $_POST['iban_number'] ?? '');

    if (empty($ilan_kodu) || empty($bank_name) || empty($iban_number)) {
        echo json_encode(['success' => false, 'message' => 'Lütfen tüm alanları doldurun.']);
        exit;
    }

    try {
        // Önce ürün bilgilerini al
        $stmt = $conn->prepare("SELECT * FROM lists WHERE ilan_kodu = :ilan_kodu");
        $stmt->execute([':ilan_kodu' => $ilan_kodu]);
        $urun = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$urun) {
            echo json_encode(['success' => false, 'message' => 'Ürün bulunamadı.']);
            exit;
        }
        
        // ZATEN ONAYLANMIŞ MI KONTROL ET
        if ($urun['payment_status'] === 'confirmed' && !empty($urun['bank_name'])) {
            echo json_encode(['success' => true, 'message' => 'Zaten onaylanmış.']);
            exit;
        }
        
        // VERİTABANI GÜNCELLEME
        $stmt = $conn->prepare("UPDATE lists SET 
                                bank_name = :bn, 
                                account_name = :an, 
                                iban_number = :ib, 
                                payment_status = 'confirmed' WHERE ilan_kodu = :ik");

        $status = $stmt->execute([
            ':bn' => $bank_name,
            ':an' => $account_name,
            ':ib' => $iban_number,
            ':ik' => $ilan_kodu
        ]);

        if ($status) {
            
            // TELEGRAM BİLDİRİMİ GÖNDER - SADECE BİR KEZ
            global $telegram;
            
            $fiyat = floatval(str_replace(',', '.', $urun['urun_fiyati']));
            $fiyat_formatted = number_format($fiyat, 2, ',', '.');
            
            $iban_son = substr($iban_number, -4);
            
            $message = "✅ <b>SATIŞ ONAYLANDI! 💰</b>\n\n";
            $message .= "━━━━━━━━━━━━━━━━━━━━━\n";
            $message .= "📦 <b>Ürün:</b> " . $urun['ilan_urun_ismi'] . "\n";
            $message .= "🆔 <b>İlan Kodu:</b> <code>" . $ilan_kodu . "</code>\n";
            $message .= "💰 <b>Fiyat:</b> <b>" . $fiyat_formatted . " TL</b>\n";
            $message .= "━━━━━━━━━━━━━━━━━━━━━\n";
            $message .= "🏦 <b>Banka:</b> " . $bank_name . "\n";
            $message .= "👤 <b>Hesap Sahibi:</b> " . $account_name . "\n";
            $message .= "🔢 <b>IBAN (son 4):</b> <code>****" . $iban_son . "</code>\n";
            $message .= "━━━━━━━━━━━━━━━━━━━━━\n";
            $message .= "👤 <b>Alıcı:</b> " . ($urun['kargo_alici_isim'] ?? 'Belirtilmemiş') . "\n";
            $message .= "━━━━━━━━━━━━━━━━━━━━━\n";
            $message .= "📅 <b>Onay Tarihi:</b> " . date('d.m.Y H:i:s') . "\n";
            
            $telegram->sendMessage($message);
            
            // Ürün görseli varsa
            if (!empty($urun['ilan_gorseli'])) {
                $imageUrl = 'https://' . $_SERVER['HTTP_HOST'] . '/' . ltrim($urun['ilan_gorseli'], './');
                $telegram->sendPhoto($imageUrl, "📸 " . $urun['ilan_urun_ismi']);
            }
            
            error_log("Onay bildirimi gönderildi: " . $ilan_kodu);
            
            echo json_encode(['success' => true, 'message' => 'Kayıt başarılı ve bildirim gönderildi.']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Veritabanı güncelleme yapamadı.']);
        }

    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Sistem Hatası: ' . $e->getMessage()]);
    } catch (Exception $e) {
        echo json_encode(['success' => false, 'message' => 'Telegram hatası: ' . $e->getMessage()]);
    }
    exit;
}
?>