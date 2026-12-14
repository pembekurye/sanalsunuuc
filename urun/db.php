<?php

// Veritabanı bağlantısı
$servername = "localhost";
$dbname = 'sahibind28_2366';
$username = 'sahibind28_2366';
$password = 'sahibind28_2366';

// PDO veritabanı sürücüsü kullanarak veritabanı bağlantısı oluştur
try {
    $conn = new PDO(
        "mysql:host=$servername;dbname=$dbname;charset=utf8mb4",  // charset eklendi
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"  // Bağlantı açılırken utf8mb4 kullanılması
        ]
    );
} catch(PDOException $e) {
    echo "Connection failed: " . $e->getMessage();
    exit;
}
?>