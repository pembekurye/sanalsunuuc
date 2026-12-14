<?php
session_start();
require_once 'conn.php'; // PDO bağlantısı
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';
require 'PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

// Fonksiyon: SMTP ayarlarını getir
function getSMTPSettings($conn, $smtp_id)
{
    $stmt = $conn->prepare("SELECT * FROM smtp_ayarlar WHERE id = ?");
    $stmt->execute([$smtp_id]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

// Fonksiyon: Şablon içeriğini dosyadan al
function getTemplateContent($path)
{
    $fullPath = __DIR__ . '/' . $path;
    if (file_exists($fullPath)) {
        return file_get_contents($fullPath);
    }
    return null;
}

// Fonksiyon: Şablon verisini SQL'den al (başlık + dosya yolu)
function getTemplateData($conn, $sablon_yolu)
{
    $stmt = $conn->prepare("SELECT mail_basligi, sablon_yolu FROM sablonlar WHERE sablon_yolu = ?");
    $stmt->execute([$sablon_yolu]);
    return $stmt->fetch(PDO::FETCH_ASSOC);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $alicimail = $_POST['alicimail'] ?? '';
    $sablonSec = $_POST['sablonSec'] ?? '';
    $smtpSec   = $_POST['smtpSec'] ?? '';
    $mailBaslik = '';
    $mailIcerik = '';

    // Temel kontrol
    if (!$alicimail || !$sablonSec || !$smtpSec) {
        $_SESSION['error_message'] = 'Lütfen tüm alanları doldurun.';
        header('Location: ' . $_SERVER['HTTP_REFERER']);
        exit;
    }

    // SMTP ayarlarını al
    $smtp = getSMTPSettings($conn, $smtpSec);
    if (!$smtp) {
        $_SESSION['error_message'] = 'SMTP ayarları alınamadı.';
        header('Location: ' . $_SERVER['HTTP_REFERER']);
        exit;
    }

    if ($sablonSec === 'custom') {
        // Kullanıcı kendi şablonunu yüklemiş
        if (isset($_FILES['customHtml']) && $_FILES['customHtml']['error'] === 0) {
            $allowed_ext = ['html'];
            $file_ext = strtolower(pathinfo($_FILES['customHtml']['name'], PATHINFO_EXTENSION));
            if (!in_array($file_ext, $allowed_ext)) {
                $_SESSION['error_message'] = 'Sadece .html dosyaları yükleyebilirsiniz.';
                header('Location: ' . $_SERVER['HTTP_REFERER']);
                exit;
            }
            if ($_FILES['customHtml']['size'] > 1048576) {
                $_SESSION['error_message'] = 'Dosya boyutu 1MB geçemez.';
                header('Location: ' . $_SERVER['HTTP_REFERER']);
                exit;
            }

            $uploadDir = __DIR__ . '/sablonlar/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            $uniqueName = uniqid('custom_sablon_', true) . '.html';
            $uploadPath = $uploadDir . $uniqueName;

            if (move_uploaded_file($_FILES['customHtml']['tmp_name'], $uploadPath)) {
                $mailIcerik       = file_get_contents($uploadPath);
                $mailBaslik       = trim($_POST['customMailBaslik']) ?: 'Yeni Mail';
                $mailSablonBaslik = trim($_POST['customSablonBaslik']) ?: 'Yeni Sablon';

                $stmtInsert = $conn->prepare("INSERT INTO sablonlar (baslik, mail_basligi, sablon_yolu) VALUES (?, ?, ?)");
                $stmtInsert->execute([$mailSablonBaslik, $mailBaslik, 'sablonlar/' . $uniqueName]);

                $sablonSec = 'sablonlar/' . $uniqueName;
            } else {
                $_SESSION['error_message'] = 'Dosya yüklenirken hata oluştu.';
                header('Location: ' . $_SERVER['HTTP_REFERER']);
                exit;
            }
        } else {
            $_SESSION['error_message'] = 'Şablon dosyası yüklenemedi.';
            header('Location: ' . $_SERVER['HTTP_REFERER']);
            exit;
        }
    } else {
        $templateData = getTemplateData($conn, $sablonSec);
        if ($templateData) {
            $mailIcerik = getTemplateContent($templateData['sablon_yolu']);
            if (!$mailIcerik) {
                $_SESSION['error_message'] = 'Şablon dosyası bulunamadı.';
                header('Location: ' . $_SERVER['HTTP_REFERER']);
                exit;
            }
            $mailBaslik = $templateData['mail_basligi'];
            $ilanKodu   = $_POST['ilan_kodu_hidden'] ?? '';
            $ilanUrl    = $_POST['ilan_url_hidden'] ?? '';

            $ilanAdi  = '';
            $ilanFiyat = '';
            if (!empty($ilanKodu)) {
                $stmtIlan = $conn->prepare("SELECT ilan_urun_ismi, urun_fiyati FROM lists WHERE ilan_kodu = ?");
                $stmtIlan->execute([$ilanKodu]);
                $ilan = $stmtIlan->fetch(PDO::FETCH_ASSOC);

                if ($ilan) {
                    $ilanAdi  = $ilan['ilan_urun_ismi'];
                    $rawFiyat = $ilan['urun_fiyati'];

                    $virgulPozisyon = strpos($rawFiyat, ',');
                    if ($virgulPozisyon !== false) {
                        $rawFiyat = substr($rawFiyat, 0, $virgulPozisyon);
                    }
                    $ilanFiyat = number_format((int)$rawFiyat, 0, ',', '.');
                }
            }

            if ($mailIcerik) {
                $mailIcerik = str_replace('{{ilan_no}}',  htmlspecialchars($ilanKodu),  $mailIcerik);
                $mailIcerik = str_replace('{{ilan_adi}}', htmlspecialchars($ilanAdi),   $mailIcerik);
                $mailIcerik = str_replace('{{fiyat}}',    htmlspecialchars($ilanFiyat), $mailIcerik);
                $mailIcerik = str_replace('{{ilan_url}}', htmlspecialchars($ilanUrl),   $mailIcerik);
            }
        } else {
            $_SESSION['error_message'] = 'Şablon bulunamadı.';
            header('Location: ' . $_SERVER['HTTP_REFERER']);
            exit;
        }
    }

    // PHPMailer ile mail gönder
    try {
        $mail = new PHPMailer(true);
        $mail->setLanguage('tr', __DIR__ . '/PHPMailer/language/');
        $mail->CharSet = 'UTF-8';

        $mail->isSMTP();
        $mail->Host       = $smtp['smtp_host'];
        $mail->SMTPAuth   = true;
        $mail->Username   = $smtp['smtp_username'];
        $mail->Password   = $smtp['smtp_password'];
        $mail->SMTPSecure = $smtp['smtp_secure'];
        $mail->Port       = $smtp['smtp_port'];

        // smtp_username2 varsa from adresi olarak kullan (Resend için gerekli)
        // yoksa smtp_username geçerli email mi kontrol et, değilse onboarding@resend.dev
        $fromAddress = !empty($smtp['smtp_username2'])
            ? $smtp['smtp_username2']
            : (filter_var($smtp['smtp_username'], FILTER_VALIDATE_EMAIL)
                ? $smtp['smtp_username']
                : 'onboarding@resend.dev');

        $mail->setFrom($fromAddress, $smtp['baslik']);
        $mail->addAddress($alicimail);

        $mail->isHTML(true);
        $mail->Subject = $mailBaslik;
        $mail->Body    = $mailIcerik;
        $mail->AltBody = strip_tags(str_replace(['<br>', '<br/>', '<br />'], "\n", $mailIcerik));

        $mail->send();

        $ilanKoduKaydet = $_POST['ilan_kodu_hidden'] ?? '';
        $stmtLog = $conn->prepare("INSERT INTO mail_log (alici_mail, sablon_adi, smtp_adi, baslik, durum, ilan_kodu, gonderim_tarihi) VALUES (?, ?, ?, ?, 'başarılı', ?, NOW())");
        $stmtLog->execute([$alicimail, $sablonSec, $smtp['baslik'], $mailBaslik, $ilanKoduKaydet]);

        $_SESSION['success_message'] = 'Mail başarıyla gönderildi.';
    } catch (Exception $e) {
        $ilanKoduKaydet = $_POST['ilan_kodu_hidden'] ?? '';
        $stmtLog = $conn->prepare("INSERT INTO mail_log (alici_mail, sablon_adi, smtp_adi, baslik, durum, hata_mesaji, ilan_kodu, gonderim_tarihi) VALUES (?, ?, ?, ?, 'hata', ?, ?, NOW())");
        $stmtLog->execute([$alicimail, $sablonSec, $smtp['baslik'], $mailBaslik, $mail->ErrorInfo, $ilanKoduKaydet]);

        $_SESSION['error_message'] = 'Mail gönderilemedi: ' . $mail->ErrorInfo;
    }

    header('Location: ' . $_SERVER['HTTP_REFERER']);
    exit;
}
