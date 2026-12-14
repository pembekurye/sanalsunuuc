<?php
session_start();
require_once 'conn.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $baslik    = $_POST['smtp_baslik']   ?? '';
    $host      = $_POST['smtp_host']     ?? '';
    $username  = $_POST['smtp_username'] ?? '';
    $password  = $_POST['smtp_password'] ?? '';
    $port      = $_POST['smtp_port']     ?? '';
    $secure    = $_POST['smtp_secure']   ?? '';
    $username2 = $_POST['smtp_username2'] ?? ''; // From adresi (Resend için)

    if (!$baslik || !$host || !$username || !$password || !$port || !$secure) {
        $_SESSION['error_message'] = 'Lütfen tüm alanları doldurun.';
        header('Location: ' . $_SERVER['HTTP_REFERER']);
        exit;
    }

    $stmt   = $conn->prepare("INSERT INTO smtp_ayarlar (baslik, smtp_host, smtp_username, smtp_password, smtp_port, smtp_secure, smtp_username2) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $result = $stmt->execute([$baslik, $host, $username, $password, $port, $secure, $username2 ?: null]);

    if ($result) {
        $_SESSION['success_message'] = 'SMTP ayarı başarıyla eklendi.';
    } else {
        $_SESSION['error_message'] = 'SMTP ayarı eklenirken hata oluştu.';
    }

    header('Location: ' . $_SERVER['HTTP_REFERER']);
    exit;
}
