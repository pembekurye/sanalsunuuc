<?php
require 'conn.php';

$username = trim($_POST['username'] ?? '');
$password = $_POST['password'] ?? '';

if (empty($username) || empty($password)) {
    header('Location: index.php?error=1');
    exit;
}

// Önce users_csv tablosunda ara (admin veya user rolü)
$stmt = $conn->prepare("SELECT id, username, password, role FROM users_csv WHERE username = ?");
$stmt->execute([$username]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

if ($user && password_verify($password, $user['password'])) {
    $_SESSION['user_id']  = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['role']     = $user['role'];
    $_SESSION['is_admin'] = ($user['role'] === 'admin');
    header('Location: dashboard.php');
    exit;
}

// Geriye dönük uyumluluk: eski users tablosu (sha256)
$stmt2 = $conn->prepare("SELECT * FROM users WHERE username = ?");
$stmt2->execute([$username]);
$oldUser = $stmt2->fetch(PDO::FETCH_ASSOC);

if ($oldUser && hash_equals($oldUser['password'], hash('sha256', $password))) {
    // Eski kullanıcıyı users_csv'ye taşı (password_hash ile)
    $hashed = password_hash($password, PASSWORD_DEFAULT);
    $check = $conn->prepare("SELECT id FROM users_csv WHERE username = ?");
    $check->execute([$username]);
    if (!$check->fetch()) {
        $ins = $conn->prepare("INSERT INTO users_csv (username, password, role) VALUES (?, ?, 'admin')");
        $ins->execute([$username, $hashed]);
        $newId = $conn->lastInsertId();
    } else {
        $newId = $conn->query("SELECT id FROM users_csv WHERE username = " . $conn->quote($username))->fetchColumn();
    }
    $_SESSION['user_id']  = $newId;
    $_SESSION['username'] = $username;
    $_SESSION['role']     = 'admin';
    $_SESSION['is_admin'] = true;
    header('Location: dashboard.php');
    exit;
}

header('Location: index.php?error=1');
exit;
