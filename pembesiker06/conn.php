<?php
// 1 saatlik süre boyunca sessionun kaydedilmesi
$hour = 3600;

// Eğer session daha önce başlamadıysa, cookie parametrelerini ayarla ve session başlat
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => $hour,
        'path' => '/',
        'domain' => $_SERVER['HTTP_HOST'],
        'secure' => false,    // SSL kullanıyorsanız true yapın
        'httponly' => true,
        'samesite' => 'Lax'  // veya 'Strict' ihtiyacınıza göre
    ]);
    session_start();
}

// Veritabanı bağlantısı
$servername = "localhost";
$dbname = 'berdanada33';
$username = 'berdanada33';
$password = 'berdanada33';

// PDO veritabanı sürücüsü kullanarak veritabanı bağlantısı oluştur
try {
  $conn = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8mb4", $username, $password);
  // PDO'nun hata modunu ayarla
  $conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
  echo "Connection failed: " . $e->getMessage();
  exit;
}
?>
