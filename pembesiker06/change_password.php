<?php
require 'conn.php';
header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Geçersiz istek.']);
    exit;
}

if (!isset($_SESSION['username'])) {
    echo json_encode(['success' => false, 'message' => 'Oturum bulunamadı.']);
    exit;
}

$currentPass = $_POST['current_password'] ?? '';
$newPass     = $_POST['new_password']     ?? '';

if (empty($currentPass) || empty($newPass)) {
    echo json_encode(['success' => false, 'message' => 'Tüm alanlar zorunlu.']);
    exit;
}

if (strlen($newPass) < 6) {
    echo json_encode(['success' => false, 'message' => 'Yeni şifre en az 6 karakter olmalı.']);
    exit;
}

// Mevcut şifreyi doğrula
$stmt = $conn->prepare("SELECT password FROM users_csv WHERE username = ?");
$stmt->execute([$_SESSION['username']]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// users_csv'de yoksa ana admin tablosunu dene
if (!$user) {
    $stmt2 = $conn->prepare("SELECT password FROM users WHERE username = ?");
    $stmt2->execute([$_SESSION['username']]);
    $user = $stmt2->fetch(PDO::FETCH_ASSOC);
    $table = 'users';
} else {
    $table = 'users_csv';
}

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'Kullanıcı bulunamadı.']);
    exit;
}

if (!password_verify($currentPass, $user['password'])) {
    echo json_encode(['success' => false, 'message' => 'Mevcut şifre yanlış.']);
    exit;
}

// Şifreyi güncelle
$hashed = password_hash($newPass, PASSWORD_DEFAULT);
$conn->prepare("UPDATE {$table} SET password = ? WHERE username = ?")
     ->execute([$hashed, $_SESSION['username']]);

echo json_encode(['success' => true]);
