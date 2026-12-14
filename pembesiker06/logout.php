<?php 
session_start(); // session başlatma
session_unset(); // tüm session değişkenlerini temizleme
session_destroy(); // sessionları yok etme

// kullanıcıyı index.php sayfasına yönlendirme
header("Location: index.php");
exit();
?>
