<?php
// Hata raporlamayı kapat
error_reporting(0);
ini_set('display_errors', 0);

$host = 'localhost';
$db = 'berdanada33';
$user = 'berdanada33';
$pass = 'berdanada33';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $user, $pass, $options);
} catch (\PDOException $e) {
    // JSON formatında hata dön
    header('Content-Type: application/json');
    die(json_encode(['success' => false, 'error' => 'Database connection failed']));
}

session_start();
?>