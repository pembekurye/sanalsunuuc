<?php
require_once 'conn.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';
require 'PHPMailer/src/Exception.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

header('Content-Type: application/json');

if (!isset($_GET['smtp_id'])) {
    echo json_encode(['success' => false, 'error' => 'SMTP ID gönderilmedi.']);
    exit;
}

$smtp_id = (int) $_GET['smtp_id'];

$stmt = $conn->prepare("SELECT * FROM smtp_ayarlar WHERE id = ?");
$stmt->execute([$smtp_id]);
$smtp = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$smtp) {
    echo json_encode(['success' => false, 'error' => 'SMTP ayarı bulunamadı.']);
    exit;
}

$mail = new PHPMailer(true);

try {
    $mail->isSMTP();
    $mail->setLanguage('tr', __DIR__ . '/PHPMailer/language/');
    $mail->CharSet = 'UTF-8';

    $mail->Host       = $smtp['smtp_host'];
    $mail->SMTPAuth   = true;
    $mail->Username   = $smtp['smtp_username'];
    $mail->Password   = $smtp['smtp_password'];
    $mail->SMTPSecure = $smtp['smtp_secure'];
    $mail->Port       = $smtp['smtp_port'];

    // smtp_username2 varsa from adresi olarak kullan (Resend için gerekli)
    $fromAddress = !empty($smtp['smtp_username2'])
        ? $smtp['smtp_username2']
        : (filter_var($smtp['smtp_username'], FILTER_VALIDATE_EMAIL)
            ? $smtp['smtp_username']
            : 'onboarding@resend.dev');

    $mail->setFrom($fromAddress, $smtp['baslik']);
    // Test maili from adresine gönder
    $mail->addAddress($fromAddress);

    $mail->isHTML(true);
    $mail->Subject = 'SMTP Bağlantı Testi';
    $mail->Body    = '<p>Bu mail SMTP ayarlarını test etmek için gönderilmiştir.</p>';
    $mail->AltBody = 'Bu mail SMTP ayarlarını test etmek için gönderilmiştir.';

    $mail->send();

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'error' => $mail->ErrorInfo]);
}
