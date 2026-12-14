<?php
// CSV set logout — ana panelin logout'una yönlendir
// Session conn.php tarafından başlatılıyor, burada tekrar başlatmaya gerek yok
require '../conn.php';
session_unset();
session_destroy();
header("Location: ../index.php");
exit;
