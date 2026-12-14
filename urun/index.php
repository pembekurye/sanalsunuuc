<?php
include("../botstop/func.php");
include_once('../internal/db.php');

// Kargo şirketlerini veritabanından çek
$kargo_sirketleri = [];
try {
  $stmt = $conn->prepare("SELECT * FROM kargo_sirketleri WHERE aktif = 1 ORDER BY varsayilan DESC, sirket_adi ASC");
  $stmt->execute();
  $kargo_sirketleri = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
  $kargo_sirketleri = [];
}

$request_uri = $_SERVER['REQUEST_URI'];

if (preg_match('#^/urun/([^/]+)$#', $request_uri, $matches)) {
  $ilan_kodu = $matches[1];

  $stmt = $conn->prepare("SELECT * FROM lists WHERE ilan_kodu = :ilan_kodu");
  $stmt->execute(['ilan_kodu' => $ilan_kodu]);
  $urun = $stmt->fetch(PDO::FETCH_ASSOC);

  if ($urun) {
    $urun_id = $urun['id'];
    $urun_ismi = $urun['ilan_urun_ismi'];
    $ilan_kodu = $urun['ilan_kodu'];
    $kargo_takip_kodu = $urun['kargo_takip_kodu'];
    $kargo_sirket_id = $urun['kargo_sirketi_id'] ?? null;
    $urun_gorseli = $urun['ilan_gorseli'];
    $urun_fiyati = $urun['urun_fiyati'];
    $fiyat_float = floatval(str_replace(',', '.', $urun_fiyati));
    $urun_fiyat_formatted = number_format($fiyat_float, 2, ',', '.');
    $alici_numara = $urun['kargo_numara_teslim'];
    $alici_adres = $urun['kargo_adres_teslim'];
    $alici_adsoyad = $urun['kargo_alici_isim'];
    $teslimat_tipi = (!empty($urun['teslimat_tipi']) && $urun['teslimat_tipi'] === 'kodlu') ? 'kodlu' : 'adresli';
    $kargo_takip_durum = $urun['kargo_takip_durumu'];
    $olusturma_tarihi = $urun['created_at'];
    $bank_name = $urun['bank_name'] ?? '';
    $iban_number = $urun['iban_number'] ?? '';
    $full_name = $urun['full_name'] ?? '';
    $account_name = $urun['account_name'] ?? '';
    $payment_status = $urun['payment_status'] ?? '';

    // Kargo şirketi bilgilerini al
    $kargo_sirketi = null;
    if ($kargo_sirket_id) {
      $stmt_kargo = $conn->prepare("SELECT * FROM kargo_sirketleri WHERE id = :id AND aktif = 1");
      $stmt_kargo->execute(['id' => $kargo_sirket_id]);
      $kargo_sirketi = $stmt_kargo->fetch(PDO::FETCH_ASSOC);
    }

    if (!$kargo_sirketi) {
      $stmt_default = $conn->prepare("SELECT * FROM kargo_sirketleri WHERE varsayilan = 1 AND aktif = 1 LIMIT 1");
      $stmt_default->execute();
      $kargo_sirketi = $stmt_default->fetch(PDO::FETCH_ASSOC);
    }
  } else {
    header("Location: ../index.php");
    exit;
  }
} else {
  header("Location: ../index.php");
  exit;
}

// Sayaç için gerekli değişkenler
$showCounter = false;
$counterMessage = "";
$remainingTime = "";
$counterClass = "warning";
$isTimeExpired = false;

if ($payment_status != 'completed') {
  // kargo_takip_kodu dolana kadar sayaç gösterilir (adresli ve kodlu her iki tipte de)
  if (empty($kargo_takip_kodu) || $kargo_takip_kodu === null) {
    $showCounter = true;

    $createdDate = new DateTime($olusturma_tarihi);
    $currentDate = new DateTime();
    $deadlineDate = clone $createdDate;
    $deadlineDate->modify('+3 days');

    if ($currentDate < $deadlineDate) {
      $difference = $currentDate->diff($deadlineDate);
      $remainingDays = $difference->days;
      $remainingHours = $difference->h;
      $remainingMinutes = $difference->i;

      if ($remainingDays > 0) {
        $remainingTime = "{$remainingDays}g {$remainingHours}s {$remainingMinutes}d";
      } else {
        $remainingTime = "{$remainingHours}s {$remainingMinutes}d";
      }

      $counterMessage = "Kargoyu en geç " . $deadlineDate->format('d.m.Y H:i') . " tarihine kadar " . ($teslimat_tipi === 'kodlu' ? "teslim etmelisiniz" : "vermelisiniz");
      $counterClass = $remainingDays < 1 ? "danger" : "warning";
    } else {
      $isTimeExpired = true;
      $remainingTime = "SÜRE DOLDU";
      $counterMessage = "3 günlük süre doldu! Ürün bedeli alıcıya iade edilecektir.";
      $counterClass = "danger";
    }
  }
}

$islem_tamamlandi = ($payment_status == 'completed');

// Ziyaretçi kaydı
if ($urun) {
  try {
    $ip = $_SERVER['HTTP_CF_CONNECTING_IP']
       ?? $_SERVER['HTTP_X_FORWARDED_FOR']
       ?? $_SERVER['REMOTE_ADDR']
       ?? 'bilinmiyor';
    $ip = trim(explode(',', $ip)[0]);
    $ua = substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 500);
    $ref = substr($_SERVER['HTTP_REFERER'] ?? '', 0, 500);

    $log = $conn->prepare("INSERT INTO ziyaretci_log (ilan_id, ilan_kodu, ilan_urun_ismi, ip, user_agent, referer) VALUES (?,?,?,?,?,?)");
    $log->execute([$urun_id, $ilan_kodu, $urun_ismi, $ip, $ua, $ref]);
  } catch (Exception $e) { /* sessizce geç */ }
}
?>
<!DOCTYPE html>
<html lang="tr">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=yes">
  <title><?= $urun ? htmlspecialchars($urun_ismi) : 'Sipariş' ?> - sahibinden.com</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
  <link rel="icon" type="image/x-icon" href="favicon.ico">

  <style>
    /* SAHIBINDEN.COM KLONU - GELİŞTİRİLMİŞ TEMA */
    
    * {
      margin: 0;
      padding: 0;
      box-sizing: border-box;
    }

    body {
      font-family: 'Segoe UI', Arial, Helvetica, sans-serif;
      background-color: #e9eaed;
      margin: 0;
      padding: 0;
      min-height: 100vh;
    }

    /* Header */
    #header {
      background: #2c3e50;
      height: 60px;
      width: 100%;
      border-bottom: 3px solid #FFD700;
      position: fixed;
      top: 0;
      left: 0;
      z-index: 9999;
      box-shadow: 0 2px 10px rgba(0,0,0,0.1);
    }

    .header-container {
      width: 100%;
      max-width: 1200px;
      margin: 0 auto;
      height: 60px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 0 15px;
    }

    .logo a {
      color: #fff;
      font-size: 24px;
      font-weight: bold;
      text-decoration: none;
    }

    .logo span {
      color: #FFD700;
    }

    .search-box {
      flex: 1;
      max-width: 400px;
      margin: 0 20px;
    }

    .search-box form {
      display: flex;
      height: 36px;
    }

    .search-box input {
      flex: 1;
      border: none;
      padding: 0 12px;
      font-size: 14px;
      border-radius: 3px 0 0 3px;
      background: #f5f5f5;
    }

    .search-box button {
      width: 40px;
      background: #FFD700;
      border: none;
      border-radius: 0 3px 3px 0;
      color: #333;
    }

    .header-links {
      display: flex;
      align-items: center;
    }

    .header-links a {
      color: #fff;
      text-decoration: none;
      font-size: 13px;
      margin-left: 20px;
    }

    .header-links a i {
      margin-right: 5px;
    }

    .header-links .login-btn {
      background: #FFD700;
      color: #333;
      padding: 6px 12px;
      border-radius: 3px;
      font-weight: bold;
    }

    /* Ana içerik */
    .main-wrapper {
      padding-top: 75px;
      padding-bottom: 20px;
      background-color: #e9eaed;
      min-height: calc(100vh - 60px);
    }

    .container {
      max-width: 1200px;
      margin: 0 auto;
      padding: 0 15px;
    }

    /* Breadcrumb */
    .breadcrumb {
      background: transparent;
      padding: 10px 0;
      margin-bottom: 15px;
      list-style: none;
      font-size: 12px;
    }

    .breadcrumb li {
      display: inline;
      color: #2c3e50;
    }

    .breadcrumb li a {
      color: #2c3e50;
      text-decoration: none;
    }

    .breadcrumb li+li:before {
      content: "/";
      padding: 0 5px;
      color: #999;
    }

    /* Kategori Başlık */
    .category-title {
      background: #fff;
      padding: 12px 15px;
      border: 1px solid #ddd;
      border-bottom: 2px solid #FFD700;
      margin-bottom: 20px;
      font-weight: bold;
      font-size: 18px;
      border-radius: 5px 5px 0 0;
    }

    /* İki kolonlu yapı */
    .row {
      display: flex;
      flex-wrap: wrap;
      margin: 0 -10px;
    }

    .col-main {
      flex: 0 0 66.666667%;
      max-width: 66.666667%;
      padding: 0 10px;
    }

    .col-side {
      flex: 0 0 33.333333%;
      max-width: 33.333333%;
      padding: 0 10px;
    }

    /* Ürün Kartı */
    .detail-card {
      background: #fff;
      border: 1px solid #ddd;
      margin-bottom: 20px;
      border-radius: 8px;
      overflow: hidden;
      box-shadow: 0 2px 5px rgba(0,0,0,0.05);
    }

    .card-header {
      background: #f5f5f5;
      padding: 12px 15px;
      border-bottom: 1px solid #ddd;
      font-weight: bold;
      font-size: 16px;
    }

    .card-body {
      padding: 20px;
    }

    /* Ürün Görseli */
    .product-image-wrapper {
      text-align: center;
      margin-bottom: 20px;
      border: 1px solid #eee;
      padding: 15px;
      background: #fff;
      border-radius: 8px;
    }

    .product-image-wrapper img {
      max-width: 100%;
      max-height: 300px;
      object-fit: contain;
    }

    /* Ürün Bilgileri */
    .product-title {
      font-size: 22px;
      font-weight: bold;
      color: #333;
      margin-bottom: 15px;
    }

    .product-price {
      font-size: 32px;
      font-weight: bold;
      color: #FFD700;
      margin-bottom: 15px;
      border-bottom: 1px solid #eee;
      padding-bottom: 15px;
    }

    .product-price small {
      font-size: 14px;
      font-weight: normal;
      color: #666;
    }

    .info-table {
      width: 100%;
      border-collapse: collapse;
      margin-bottom: 20px;
    }

    .info-table tr {
      border-bottom: 1px dashed #eee;
    }

    .info-table td {
      padding: 12px 0;
    }

    .info-table td:first-child {
      color: #666;
      width: 40%;
    }

    .info-table td:last-child {
      font-weight: bold;
      color: #333;
    }

    .status-badge {
      display: inline-block;
      padding: 5px 10px;
      border-radius: 20px;
      font-size: 12px;
      font-weight: bold;
    }

    .status-warning {
      background: #f39c12;
      color: #fff;
    }

    .status-secondary {
      background: #95a5a6;
      color: #fff;
    }

    .status-info {
      background: #3498db;
      color: #fff;
    }

    .status-success {
      background: #27ae60;
      color: #fff;
    }

    /* Butonlar */
    .btn-yellow {
      background: #FFD700;
      color: #333;
      border: none;
      padding: 12px 20px;
      font-size: 16px;
      font-weight: bold;
      border-radius: 5px;
      cursor: pointer;
      width: 100%;
      margin-bottom: 10px;
      transition: all 0.2s;
    }

    .btn-yellow:hover {
      background: #FFC700;
      transform: translateY(-1px);
      box-shadow: 0 3px 8px rgba(255, 215, 0, 0.3);
    }

    .btn-outline-yellow {
      background: #fff;
      color: #333;
      border: 1px solid #FFD700;
      padding: 12px 20px;
      font-size: 16px;
      font-weight: bold;
      border-radius: 5px;
      cursor: pointer;
      width: 100%;
      margin-bottom: 10px;
      transition: all 0.2s;
    }

    .btn-outline-yellow:hover {
      background: #FFD700;
      color: #333;
      transform: translateY(-1px);
      box-shadow: 0 3px 8px rgba(255, 215, 0, 0.2);
    }

    .btn-danger-outline {
      background: #fff;
      color: #e74c3c;
      border: 1px solid #e74c3c;
      padding: 10px 20px;
      font-size: 14px;
      font-weight: bold;
      border-radius: 5px;
      cursor: pointer;
      width: 100%;
      transition: all 0.2s;
    }

    .btn-danger-outline:hover {
      background: #e74c3c;
      color: #fff;
      transform: translateY(-1px);
      box-shadow: 0 3px 8px rgba(231, 76, 60, 0.2);
    }

    .btn-sm {
      padding: 8px 15px;
      font-size: 13px;
    }

    /* Güvenli Ödeme Kutusu */
    .safe-payment-box {
      background: #f0f7fa;
      border-left: 3px solid #3498db;
      padding: 15px;
      margin-bottom: 20px;
      font-size: 14px;
      border-radius: 5px;
    }

    .safe-payment-box strong {
      color: #2c3e50;
    }

    /* Alıcı Bilgileri */
    .buyer-info {
      display: flex;
      align-items: center;
      margin-bottom: 15px;
      background: #f8f9fa;
      padding: 15px;
      border-radius: 8px;
    }

    .buyer-avatar {
      width: 50px;
      height: 50px;
      background: #ecf0f1;
      border-radius: 50%;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-right: 15px;
      color: #7f8c8d;
      font-size: 20px;
    }

    .buyer-details {
      flex: 1;
    }

    .buyer-name {
      font-weight: bold;
      font-size: 16px;
      margin-bottom: 5px;
    }

    .buyer-phone, .buyer-address {
      font-size: 13px;
      color: #666;
      margin-bottom: 3px;
    }

    .buyer-address i, .buyer-phone i {
      width: 18px;
      color: #FFD700;
    }

    /* Kargo Kutusu */
    .cargo-box {
      background: #f9f9f9;
      border-left: 3px solid #FFD700;
      padding: 15px;
      margin-bottom: 20px;
      border-radius: 5px;
    }

    .cargo-header {
      display: flex;
      align-items: center;
      margin-bottom: 15px;
    }

    .cargo-logo {
      max-height: 35px;
      max-width: 100px;
      margin-right: 15px;
    }

    .cargo-code {
      background: #fff;
      border: 1px dashed #FFD700;
      padding: 12px;
      text-align: center;
      font-size: 20px;
      font-weight: bold;
      font-family: monospace;
      letter-spacing: 2px;
      margin: 15px 0;
      border-radius: 5px;
    }

    /* Sayaç */
    .countdown-box {
      background: #fff3e0;
      border: 1px solid #FFD700;
      border-radius: 5px;
      padding: 15px;
      margin-bottom: 20px;
      text-align: center;
    }

    .countdown-title {
      font-size: 14px;
      color: #666;
      margin-bottom: 5px;
    }

    .countdown-time {
      font-size: 28px;
      font-weight: bold;
      color: #e74c3c;
      font-family: monospace;
    }

    .countdown-warning {
      color: #f39c12;
    }

    .countdown-message {
      font-size: 13px;
      margin-top: 5px;
    }

    .countdown-danger {
      background: #fdeded;
      border-color: #e74c3c;
    }

    /* Ödeme Bilgi - Tamamlandı için özel stil */
    .payment-completed {
      background: #e8f5e8;
      border-left: 5px solid #1cc88a;
      padding: 20px;
      margin: 20px 0;
      border-radius: 8px;
      text-align: center;
    }

    .payment-completed i {
      font-size: 48px;
      color: #1cc88a;
      margin-bottom: 15px;
    }

    .payment-completed h3 {
      color: #1cc88a;
      font-weight: bold;
      margin-bottom: 10px;
    }

    .payment-completed p {
      color: #2c3e50;
      font-size: 16px;
      margin-bottom: 5px;
    }

    .payment-completed .info-text {
      background: #fff;
      padding: 15px;
      border-radius: 5px;
      margin-top: 15px;
      border: 1px solid #c3e6cb;
    }

    /* Ödeme Bilgi */
    .payment-info {
      background: #e8f5e8;
      border-left: 3px solid #27ae60;
      padding: 15px;
      margin: 15px 0;
      border-radius: 5px;
    }

    .payment-info strong {
      color: #27ae60;
    }

    /* Süreç Bilgi */
    .process-info {
      background: #f8f9fa;
      border: 1px solid #eee;
      padding: 15px;
      margin-top: 20px;
      font-size: 13px;
      border-radius: 5px;
    }

    .process-info ol {
      margin: 10px 0 0 20px;
    }

    .process-info li {
      margin-bottom: 5px;
    }

    /* Sidebar Kartları */
    .sidebar-card {
      background: #fff;
      border: 1px solid #ddd;
      margin-bottom: 20px;
      border-radius: 8px;
      overflow: hidden;
    }

    .sidebar-header {
      background: #f5f5f5;
      padding: 12px 15px;
      border-bottom: 1px solid #ddd;
      font-weight: bold;
    }

    .sidebar-header[style*="background"] {
      background: #FFD700 !important;
      color: #333 !important;
    }

    .sidebar-body {
      padding: 15px;
    }

    .feature-list {
      list-style: none;
      padding: 0;
    }

    .feature-list li {
      margin-bottom: 12px;
      display: flex;
      align-items: center;
    }

    .feature-list li i {
      width: 25px;
      color: #27ae60;
    }

    /* Kargo Listesi */
    .cargo-list {
      list-style: none;
      padding: 0;
    }

    .cargo-list li {
      padding: 10px 15px;
      border-bottom: 1px solid #eee;
      display: flex;
      align-items: center;
    }

    .cargo-list li:last-child {
      border-bottom: none;
    }

    .cargo-list img {
      max-height: 25px;
      max-width: 80px;
      margin-right: 10px;
    }

    /* Uyarı Kutuları */
    .alert-warning-custom {
      background: #fff3cd;
      border: 1px solid #ffeeba;
      color: #856404;
      padding: 15px;
      border-radius: 5px;
      margin-bottom: 20px;
    }

    .alert-success-custom {
      background: #d4edda;
      border: 1px solid #c3e6cb;
      color: #155724;
      padding: 15px;
      border-radius: 5px;
      margin-bottom: 20px;
    }

    .alert-info-custom {
      background: #d1ecf1;
      border: 1px solid #bee5eb;
      color: #0c5460;
      padding: 15px;
      border-radius: 5px;
      margin-bottom: 20px;
    }

    /* Modal */
    .modal {
      z-index: 99999 !important;
    }
    .modal-backdrop {
      z-index: 99998 !important;
    }
    .modal-content {
      border-radius: 8px;
      border: 1px solid #ddd;
    }

    .modal-header {
      background: #2c3e50;
      color: #fff;
      border-radius: 8px 8px 0 0;
      padding: 15px 20px;
    }

    .modal-header .btn-close {
      filter: invert(1);
    }

    .modal-title {
      font-weight: bold;
    }

    .modal-body {
      padding: 20px;
    }

    .modal-footer {
      border-top: 1px solid #eee;
      padding: 15px 20px;
    }

    /* Banka Seçim */
    .bank-grid {
      display: flex;
      flex-wrap: wrap;
      margin: 0 -5px 15px -5px;
    }

    .bank-item {
      flex: 0 0 25%;
      max-width: 25%;
      padding: 5px;
      cursor: pointer;
    }

    .bank-content {
      border: 1px solid #ddd;
      padding: 10px 5px;
      text-align: center;
      transition: all 0.2s;
      background: #fff;
      border-radius: 5px;
    }

    .bank-content:hover {
      border-color: #FFD700;
      transform: translateY(-2px);
      box-shadow: 0 2px 5px rgba(0,0,0,0.1);
    }

    .bank-item.selected .bank-content {
      border-color: #FFD700;
      background: #fff9e6;
    }

    .bank-content img {
      height: 25px;
      max-width: 100%;
      margin-bottom: 5px;
    }

    .bank-content span {
      display: block;
      font-size: 11px;
      font-weight: bold;
    }

    /* Responsive */
    @media (max-width: 768px) {
      .col-main, .col-side {
        flex: 0 0 100%;
        max-width: 100%;
      }
      
      .search-box {
        display: none;
      }
      
      .header-links a span {
        display: none;
      }
      
      .header-links a i {
        margin-right: 0;
      }
    }

    /* Yardımcı sınıflar */
    .mt-3 { margin-top: 15px; }
    .mb-2 { margin-bottom: 10px; }
    .mb-3 { margin-bottom: 15px; }
    .mb-4 { margin-bottom: 20px; }
    .text-center { text-align: center; }
    .w-100 { width: 100%; }
    .d-flex { display: flex; }
    .align-center { align-items: center; }
    .justify-between { justify-content: space-between; }
    .gap-2 { gap: 10px; }
    .small { font-size: 12px; }
    .text-muted { color: #666; }
    .text-primary { color: #FFD700; }
    .font-bold { font-weight: bold; }
    .font-mono { font-family: monospace; }
    .user-select-all { user-select: all; }
  </style>
</head>

<body>
  <!-- Header -->
  <div id="header">
    <div class="header-container">
      <div class="logo">
        <a href="/"><span>sahibinden</span>.com</a>
      </div>
      
      <div class="search-box">
        <form action="/ara" method="get">
          <input type="text" placeholder="Kelime, ilan no, mağaza veya kategori ara">
          <button type="submit"><i class="fas fa-search"></i></button>
        </form>
      </div>
      
      <div class="header-links">
        <a href="/hesabim"><i class="far fa-user"></i><span> Hesabım</span></a>
        <a href="/favorilerim"><i class="far fa-heart"></i><span> Favorilerim</span></a>
        <a href="/giris" class="login-btn"><i class="fas fa-sign-in-alt"></i><span> Giriş</span></a>
      </div>
    </div>
  </div>

  <div class="main-wrapper">
    <div class="container">
      <?php if (!$urun): ?>
        <!-- Ürün bulunamadı hatası -->
        <div class="detail-card">
          <div class="card-header">Hata</div>
          <div class="card-body text-center py-5">
            <i class="fas fa-exclamation-triangle fa-4x text-warning mb-3"></i>
            <h3>Sipariş Bulunamadı</h3>
            <p class="text-muted">İlan No: <?= htmlspecialchars($ilan_kodu) ?></p>
            <a href="/" class="btn-yellow w-100" style="max-width: 300px; margin: 20px auto 0;">Anasayfaya Dön</a>
          </div>
        </div>
      <?php else: ?>
        <!-- Breadcrumb -->
        <ul class="breadcrumb">
          <li><a href="/">sahibinden.com</a></li>
          <li><a href="/hesabim">Hesabım</a></li>
          <li><a href="/siparislerim">Siparişlerim</a></li>
          <li><?= htmlspecialchars(substr($urun_ismi, 0, 30)) ?>...</li>
        </ul>

        <!-- Kategori Başlık -->
        <div class="category-title">
          <i class="fas fa-shopping-bag me-2"></i> Satıcı Sipariş Detayı
        </div>

        <div class="row">
          <!-- Sol Ana Kolon -->
          <div class="col-main">
            <!-- Ürün Kartı -->
            <div class="detail-card">
              <div class="card-header">
                <i class="fas fa-box me-2"></i> Ürün Detayları
              </div>
              <div class="card-body">
                <h1 class="product-title"><?= htmlspecialchars($urun_ismi) ?></h1>
                
                <div class="row">
                  <div class="col-md-6">
                    <div class="product-image-wrapper">
                      <?php if (!empty($urun_gorseli)): ?>
                        <img src="<?= htmlspecialchars($urun_gorseli) ?>" alt="<?= htmlspecialchars($urun_ismi) ?>">
                      <?php else: ?>
                        <img src="https://via.placeholder.com/300x200?text=Gorsel+Yok" alt="Görsel Yok">
                      <?php endif; ?>
                    </div>
                  </div>
                  
                  <div class="col-md-6">
                    <div class="product-price">
                      <?= htmlspecialchars($urun_fiyat_formatted) ?> <small>TL</small>
                    </div>

                    <table class="info-table">
                      <tr>
                        <td><i class="fas fa-barcode me-2 text-muted"></i> İlan No</td>
                        <td><strong><?= htmlspecialchars($ilan_kodu) ?></strong></td>
                      </tr>
                      <tr>
                        <td><i class="fas fa-calendar-alt me-2 text-muted"></i> Sipariş Tarihi</td>
                        <td><?= date('d.m.Y H:i', strtotime($olusturma_tarihi)) ?></td>
                      </tr>
                      <tr>
                        <td><i class="fas fa-info-circle me-2 text-muted"></i> Sipariş Durumu</td>
                        <td>
                          <?php if ($islem_tamamlandi): ?>
                            <span class="status-badge status-success"><i class="fas fa-check-circle me-1"></i> İşlem Tamamlandı</span>
                          <?php elseif (empty($bank_name)): ?>
                            <span class="status-badge status-secondary"><i class="fas fa-clock me-1"></i> Satış Onayı Bekleniyor</span>
                          <?php elseif (!empty($bank_name) && (empty($kargo_takip_kodu) || $kargo_takip_kodu === null)): ?>
                            <span class="status-badge status-warning"><i class="fas fa-truck me-1"></i> Kargoya Verilmesi Bekleniyor</span>
                          <?php else: ?>
                            <span class="status-badge status-info"><i class="fas fa-user-clock me-1"></i> Alıcı Bekleniyor</span>
                          <?php endif; ?>
                        </td>
                      </tr>
                    </table>

                    <?php if ($islem_tamamlandi): ?>
                      <!-- İŞLEM TAMAMLANDI - ÖZEL KUTU -->
                      <div class="payment-completed">
                        <i class="fas fa-check-circle"></i>
                        <h3>✅ İŞLEM BAŞARIYLA TAMAMLANDI</h3>
                        <p>Ürün teslim edilmiş ve alıcı tarafından onaylanmıştır.</p>
                        <p><strong>Ödeme Tutarı:</strong> <?= $urun_fiyat_formatted ?> TL</p>
                        
                        <div class="info-text">
                          <p class="mb-2"><i class="fas fa-info-circle me-1"></i> <strong>Ödeme Durumu:</strong> Ödeme 3 iş günü içerisinde banka hesabınıza aktarılacaktır.</p>
                          <p class="mb-0 small text-muted"><i class="fas fa-check-circle me-1"></i> Para transferi tamamlandığında Email ile bilgilendirileceksiniz.</p>
                        </div>
                      </div>
                    <?php else: ?>
                      <!-- Normal Güvenli Ödeme Kutusu -->
                      <div class="safe-payment-box">
                        <i class="fas fa-shield-alt me-2" style="color:#3498db;"></i>
                        <strong>Güvenli Ödeme Sistemi Aktif</strong>
                        <p class="mb-0 mt-1 small">Paranız sahibinden.com güvencesinde. Ürün teslim edildikten sonra ödeme hesabınıza aktarılır.</p>
                      </div>
                    <?php endif; ?>

                    <!-- Satış Onay Butonları - Sadece işlem tamamlanmamışsa göster -->
                    <?php if (!$islem_tamamlandi): ?>
                    <div class="mt-3">
                      <?php if (empty($bank_name)): ?>
                        <button class="btn-yellow" data-bs-toggle="modal" data-bs-target="#indexIbanModal">
                          <i class="fas fa-check-circle me-2"></i> Satışı Onayla
                        </button>
                        
                        <button class="btn-danger-outline" onclick="handleRed('<?php echo htmlspecialchars($ilan_kodu); ?>')">
                          <i class="fas fa-times-circle me-2"></i> Satışı Reddet
                        </button>

                      <?php else: ?>
                        <button class="btn-outline-yellow" data-bs-toggle="modal" data-bs-target="#indexIbanModal">
                          <i class="fas fa-edit me-2"></i> Banka Bilgilerini Güncelle
                        </button>

                        <div class="safe-payment-box" style="background:#e8f5e8; border-left-color:#27ae60; margin-top:15px;">
                          <i class="fas fa-check-circle me-2" style="color:#27ae60;"></i>
                          <?php if ($teslimat_tipi === 'kodlu'): ?>
                            <strong>Satış Onaylandı!</strong> Teslim kodu aşağıda gösterilmektedir.
                          <?php else: ?>
                            <strong>Satış Onaylandı!</strong> Alıcı bilgileri aşağıda.
                          <?php endif; ?>
                        </div>
                      <?php endif; ?>
                    </div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </div>

            <!-- Alıcı Kartı - Sadece işlem tamamlanmamışsa ve onay varsa göster -->
            <?php if (!$islem_tamamlandi && !empty($bank_name)): ?>
            <div class="detail-card" id="aliciKarti">
              <div class="card-header">
                <i class="fas fa-user me-2"></i> Alıcı Bilgileri
              </div>
              <div class="card-body">
                <div class="buyer-info">
                  <div class="buyer-avatar">
                    <i class="fas fa-user"></i>
                  </div>
                  <div class="buyer-details">
                    <div class="buyer-name"><?= htmlspecialchars($alici_adsoyad) ?></div>
                    <div class="buyer-phone"><i class="fas fa-phone-alt me-1"></i> <?= htmlspecialchars($alici_numara) ?></div>
                    <?php if ($teslimat_tipi === 'kodlu'): ?>
                      <div class="buyer-address"><i class="fas fa-key me-1"></i> Teslim Kodu: <strong><?= htmlspecialchars($alici_adres) ?></strong></div>
                    <?php else: ?>
                      <div class="buyer-address"><i class="fas fa-map-marker-alt me-1"></i> <?= htmlspecialchars($alici_adres) ?></div>
                    <?php endif; ?>
                  </div>
                </div>
                <div class="alert-warning-custom mt-3 mb-0">
                  <i class="fas fa-info-circle me-2"></i>
                  <strong>Önemli:</strong> Ürünü gönderirken bu bilgileri kargo firmasına eksiksiz veriniz.
                </div>
              </div>
            </div>
            <?php endif; ?>

            <!-- Kargo Kartı - Sadece işlem tamamlanmamışsa ve onay varsa göster -->
            <?php if (!$islem_tamamlandi && !empty($bank_name)): ?>
            <div class="detail-card" id="kargoKarti">
              <div class="card-header">
                <?php if ($teslimat_tipi === 'kodlu'): ?>
                  <i class="fas fa-key me-2"></i> Kargo Teslim Kodu
                <?php else: ?>
                  <i class="fas fa-truck me-2"></i> Kargo ve Teslimat Bilgileri
                <?php endif; ?>
              </div>
              <div class="card-body">
                <!-- Sayaç -->
                <?php if ($showCounter): ?>
                  <div class="countdown-box <?= $counterClass == 'danger' ? 'countdown-danger' : '' ?>">
                    <div class="countdown-title"><i class="fas fa-hourglass-half me-1"></i> Kargoya Teslim Süresi</div>
                    <div class="countdown-time <?= $counterClass == 'warning' ? 'countdown-warning' : '' ?>"><?= $remainingTime ?></div>
                    <div class="countdown-message"><?= $counterMessage ?></div>
                  </div>
                <?php endif; ?>

                <div class="cargo-box">
                  <?php if ($kargo_sirketi): ?>
                    <div class="cargo-header">
                      <?php if (!empty($kargo_sirketi['logo_url'])): ?>
                        <img src="<?= htmlspecialchars($kargo_sirketi['logo_url']) ?>" class="cargo-logo" alt="<?= htmlspecialchars($kargo_sirketi['sirket_adi']) ?>">
                      <?php endif; ?>
                      <span><strong><?= htmlspecialchars($kargo_sirketi['sirket_adi']) ?></strong> ile gönderim yapılacak</span>
                    </div>
                  <?php endif; ?>

                  <?php if ($teslimat_tipi === 'kodlu'): ?>
                    <!-- KODLU TESLİMAT: Büyük kod kutusu -->
                    <div class="small text-muted mb-1"><i class="fas fa-key me-1"></i> Kargo Teslim Kodu</div>
                    <div class="cargo-code user-select-all"><?= htmlspecialchars($alici_adres) ?></div>
                    <div class="small text-muted mb-3">
                      <i class="fas fa-info-circle me-1"></i> Bu kodu kargo şirketine teslim ederken veriniz. Alıcı bu kodla şubeden teslim alacak.
                    </div>
                  <?php else: ?>
                    <!-- ADRESLİ TESLİMAT: Adres, ad soyad, telefon -->
                    <div class="small text-muted mb-2"><i class="fas fa-map-marker-alt me-1"></i> Teslimat Bilgileri</div>
                    <table style="width:100%; background:#fff; border-radius:6px; border:1px solid #eee; margin-bottom:12px;">
                      <tr style="border-bottom:1px solid #eee;">
                        <td style="padding:10px 12px; color:#666; width:35%; font-size:13px;"><i class="fas fa-user me-1"></i> Ad Soyad</td>
                        <td style="padding:10px 12px; font-weight:600; font-size:14px;"><?= htmlspecialchars($alici_adsoyad) ?></td>
                      </tr>
                      <tr style="border-bottom:1px solid #eee;">
                        <td style="padding:10px 12px; color:#666; font-size:13px;"><i class="fas fa-phone-alt me-1"></i> Telefon</td>
                        <td style="padding:10px 12px; font-weight:600; font-size:14px; font-family:monospace;"><?= htmlspecialchars($alici_numara) ?></td>
                      </tr>
                      <tr>
                        <td style="padding:10px 12px; color:#666; font-size:13px;"><i class="fas fa-map-marker-alt me-1"></i> Adres</td>
                        <td style="padding:10px 12px; font-weight:600; font-size:14px;"><?= htmlspecialchars($alici_adres) ?></td>
                      </tr>
                    </table>
                    <div class="small text-muted mb-3">
                      <i class="fas fa-info-circle me-1"></i> Ürünü yukarıdaki adrese gönderiniz.
                    </div>
                  <?php endif; ?>

                  <?php if ($kargo_sirketi && !empty($kargo_sirketi['sube_sorgu_url'])): ?>
                    <div class="d-flex gap-2 mt-2">
                      <?php if ($teslimat_tipi === 'kodlu'): ?>
                        <a href="<?= htmlspecialchars($kargo_sirketi['sube_sorgu_url']) ?>" target="_blank" class="btn-outline-yellow btn-sm w-100 text-center" style="padding: 8px;">
                          <i class="fas fa-map-marker-alt me-1"></i> En Yakın Şubeyi Bul
                        </a>
                      <?php endif; ?>
                      <?php if (empty($kargo_takip_kodu) || $kargo_takip_kodu === null): ?>
                        <button type="button" class="btn-yellow btn-sm w-100" onclick="kargoGuncelle()" style="padding: 8px;">
                          <i class="fas fa-check-circle me-1"></i> Kargoya Verdim
                        </button>
                      <?php else: ?>
                        <div class="w-100 text-center p-2 bg-light rounded">
                          <i class="fas fa-check-circle text-success me-1"></i> Kargo Verildi: <strong><?= htmlspecialchars($kargo_takip_kodu) ?></strong>
                        </div>
                      <?php endif; ?>
                    </div>
                  <?php else: ?>
                    <div class="mt-2">
                      <?php if (empty($kargo_takip_kodu) || $kargo_takip_kodu === null): ?>
                        <button type="button" class="btn-yellow btn-sm w-100" onclick="kargoGuncelle()" style="padding: 8px;">
                          <i class="fas fa-check-circle me-1"></i> Kargoya Verdim
                        </button>
                      <?php else: ?>
                        <div class="w-100 text-center p-2 bg-light rounded">
                          <i class="fas fa-check-circle text-success me-1"></i> Kargo Verildi: <strong><?= htmlspecialchars($kargo_takip_kodu) ?></strong>
                        </div>
                      <?php endif; ?>
                    </div>
                  <?php endif; ?>
                </div>

                <!-- Ödeme Bilgisi -->
                <div class="payment-info">
                  <i class="fas fa-lock me-2"></i>
                  <strong>Ödeme Bilgisi:</strong> Ürün bedeli <strong><?= $urun_fiyat_formatted ?> TL</strong> güvenli ödemede bloke edilmiştir.
                  <div class="mt-2 small"><i class="fas fa-clock me-1"></i> Alıcı ürünü teslim aldıktan sonra ödemeniz 24 saat içinde hesabınıza aktarılır.</div>
                </div>

                <!-- Süreç Bilgisi -->
                <div class="process-info">
                  <strong><i class="fas fa-info-circle me-2 text-primary"></i>Ödeme Süreci Adımları</strong>
                  <ol class="mt-2">
                    <?php if ($teslimat_tipi === 'kodlu'): ?>
                      <li>Kargo şirketine gidin ve teslim kodunu verin</li>
                      <li>Kargoya verdikten sonra "Kargoya Verdim" butonuna tıklayın</li>
                    <?php else: ?>
                      <li>Ürünü belirtilen adrese kargo ile gönderin</li>
                      <li>Kargoya verdikten sonra "Kargoya Verdim" butonuna tıklayın</li>
                    <?php endif; ?>
                    <li>Alıcı ürünü teslim alır ve onaylar</li>
                    <li>Ödemeniz 24 saat içinde hesabınıza aktarılır</li>
                    <li>Alıcı onaylamazsa 3 iş günü sonra otomatik onaylanır</li>
                  </ol>
                </div>
              </div>
            </div>
            <?php endif; ?>
          </div>

          <!-- Sağ Sidebar -->
          <div class="col-side">
            <!-- Güvenli Ödeme Kartı -->
            <div class="sidebar-card">
              <div class="sidebar-header" style="background:#FFD700; color:#333;">
                <i class="fas fa-shield-alt me-2"></i> Güvenli Ödeme
              </div>
              <div class="sidebar-body">
                <ul class="feature-list">
                  <li><i class="fas fa-check-circle"></i> Ödeme sahibinden.com'da bloke edildi</li>
                  <li><i class="fas fa-check-circle"></i> Ürün teslim edilince ödeme alırsınız</li>
                  <li><i class="fas fa-check-circle"></i> Komisyon: %2 (KDV dahil)</li>
                  <li><i class="fas fa-check-circle"></i> Para transferi ücretsiz</li>
                </ul>
                <div class="alert-success-custom small p-2 mt-2 mb-0">
                  <i class="fas fa-shield-alt me-1"></i> 75.000 TL'ye kadar ödeme garantisi
                </div>
              </div>
            </div>

            <!-- Diğer Kargo Firmaları -->
            <?php if (!empty($kargo_sirketleri)): ?>
            <div class="sidebar-card">
              <div class="sidebar-header">
                <i class="fas fa-truck me-2"></i> Anlaşmalı Kargo Firmaları
              </div>
              <div class="sidebar-body p-0">
                <ul class="cargo-list">
                  <?php foreach ($kargo_sirketleri as $sirket): ?>
                    <li>
                      <?php if (!empty($sirket['logo_url'])): ?>
                        <img src="<?= htmlspecialchars($sirket['logo_url']) ?>" alt="<?= htmlspecialchars($sirket['sirket_adi']) ?>">
                      <?php endif; ?>
                      <span><?= htmlspecialchars($sirket['sirket_adi']) ?></span>
                      <?php if ($sirket['varsayilan'] == 1): ?>
                        <span class="badge bg-warning ms-2">Varsayılan</span>
                      <?php endif; ?>
                    </li>
                  <?php endforeach; ?>
                </ul>
              </div>
            </div>
            <?php endif; ?>

            <!-- Yardım Kartı -->
            <div class="sidebar-card">
              <div class="sidebar-header">
                <i class="fas fa-question-circle me-2"></i> Yardım
              </div>
              <div class="sidebar-body">
                <p class="small mb-3"><i class="fas fa-info-circle me-1 text-primary"></i> Sorun yaşıyorsanız yardım merkezimizi ziyaret edin.</p>
                <a href="/yardim" class="btn-outline-yellow btn-sm w-100 text-center" style="padding: 8px;">
                  <i class="fas fa-headset me-1"></i> Yardım Merkezi
                </a>
              </div>
            </div>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </div>

  <!-- Satış Onay Modalı -->
  <?php if (!$islem_tamamlandi): ?>
  <div class="modal fade" id="indexIbanModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title"><i class="fas fa-university me-2"></i>Banka Bilgileriniz</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <form id="indexIbanForm">
          <input type="hidden" name="ilan_kodu" value="<?php echo htmlspecialchars($ilan_kodu); ?>">
          
          <div class="modal-body">
            <div class="alert-info-custom small mb-3">
              <i class="fas fa-info-circle me-1"></i> Ödemeniz bu banka hesabınıza yapılacaktır.
            </div>
            
            <div class="mb-3">
              <label class="small fw-bold mb-2">Banka Seçin</label>
              <div class="bank-grid" id="bankListContainer">
                <?php 
                $banks = [
                    ['n'=>'Ziraat Bankası', 'i'=>'ziraat.png'],
                    ['n'=>'Garanti BBVA', 'i'=>'garanti.png'],
                    ['n'=>'İş Bankası', 'i'=>'isbank.png'],
                    ['n'=>'Akbank', 'i'=>'akbank.png'],
                    ['n'=>'Yapı Kredi', 'i'=>'yapikredi.png'],
                    ['n'=>'Vakıfbank', 'i'=>'vakifbank.png'],
                    ['n'=>'Halkbank', 'i'=>'halkbank.png'],
                    ['n'=>'Finansbank', 'i'=>'qnb.png'],
                    ['n'=>'ING Bank', 'i'=>'ing.png'],
                    ['n'=>'HSBC', 'i'=>'hsbc.png'],
                    ['n'=>'Alternatif Bank', 'i'=>'alternatif.png'],
                    ['n'=>'Şekerbank', 'i'=>'sekekerbank.png'],
                    ['n'=>'Fibabanka', 'i'=>'fiba.png']
                ];
                foreach($banks as $b): ?>
                <div class="bank-item" data-bank-name="<?php echo htmlspecialchars($b['n']); ?>">
                  <div class="bank-content">
                    <img src="./assets/img/banklogos/<?php echo htmlspecialchars($b['i']); ?>" alt="<?php echo htmlspecialchars($b['n']); ?>" onerror="this.style.display='none'">
                    <span><?php echo htmlspecialchars($b['n']); ?></span>
                  </div>
                </div>
                <?php endforeach; ?>
              </div>
              <input type="hidden" name="bank_name" id="selectedBankInput" required>
            </div>

            <div class="mb-3">
              <label class="small fw-bold mb-1">Hesap Sahibi Adı Soyadı</label>
              <input type="text" class="form-control" name="account_name" placeholder="Ad Soyad" required>
            </div>

            <div class="mb-3">
              <label class="small fw-bold mb-1">IBAN Numaranız</label>
              <input type="text" class="form-control" name="iban_number" placeholder="TR12 3456 7890 1234 5678 9012" required>
              <div class="small text-muted mt-1">IBAN'ınızı boşluksuz veya boşluklu girebilirsiniz</div>
            </div>
            
            <div class="form-check mt-3">
              <input class="form-check-input" type="checkbox" id="onayCheck" required>
              <label class="form-check-label small" for="onayCheck">
                Banka bilgilerimin doğru olduğunu ve ödemenin bu hesaba yapılmasını onaylıyorum.
              </label>
            </div>
          </div>

          <div class="modal-footer">
            <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
            <button type="submit" class="btn-yellow" style="width: auto; padding: 8px 20px;">Onayla ve Kaydet</button>
          </div>
        </form>
      </div>
    </div>
  </div>
  <?php endif; ?>

  <!-- FOOTER -->
  <div style="background: #2c3e50; color: white; padding: 20px 0; margin-top: 20px;">
    <div class="container text-center">
      <p class="mb-0 small">© 2026 sahibinden.com - Tüm hakları saklıdır.</p>
    </div>
  </div>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>
  <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
  
  <script>
    document.addEventListener('DOMContentLoaded', function() {
      // Banka seçimi
      const bankItems = document.querySelectorAll('#bankListContainer .bank-item');
      const selectedBankInput = document.getElementById('selectedBankInput');
      const onayCheck = document.getElementById('onayCheck');
      
      if (bankItems.length > 0 && selectedBankInput) {
        bankItems.forEach(item => {
          item.addEventListener('click', function() {
            bankItems.forEach(b => b.classList.remove('selected'));
            this.classList.add('selected');
            selectedBankInput.value = this.getAttribute('data-bank-name');
          });
        });
      }
      
      // Form gönderimi
      const indexIbanForm = document.getElementById('indexIbanForm');
      if (indexIbanForm) {
        indexIbanForm.addEventListener('submit', function(e) {
          e.preventDefault();
          
          if(!selectedBankInput.value) {
            Swal.fire({
              icon: 'warning',
              title: 'Banka Seçilmedi',
              text: 'Lütfen bir banka seçin',
              confirmButtonColor: '#FFD700'
            });
            return;
          }
          
          if(!onayCheck.checked) {
            Swal.fire({
              icon: 'warning',
              title: 'Onay Gerekli',
              text: 'Banka bilgilerinizin doğruluğunu onaylamalısınız',
              confirmButtonColor: '#FFD700'
            });
            return;
          }
          
          const formData = new FormData(this);
          const submitButton = this.querySelector('button[type="submit"]');
          const originalText = submitButton.innerHTML;
          
          submitButton.disabled = true;
          submitButton.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Kaydediliyor...';
          
          fetch('islem.php', {
            method: 'POST',
            body: formData
          })
          .then(response => response.json())
          .then(data => {
            if(data.success) {
              Swal.fire({
                icon: 'success',
                title: 'Başarılı!',
                text: 'Banka bilgileriniz kaydedildi. Alıcı bilgileri sayfaya eklendi.',
                timer: 2000,
                showConfirmButton: false
              }).then(() => {
                const modal = bootstrap.Modal.getInstance(document.getElementById('indexIbanModal'));
                if (modal) modal.hide();
                location.reload();
              });
            } else {
              Swal.fire({
                icon: 'error',
                title: 'Hata',
                text: data.message || 'İşlem başarısız.',
                confirmButtonColor: '#FFD700'
              });
              submitButton.disabled = false;
              submitButton.innerHTML = originalText;
            }
          })
          .catch(error => {
            console.error('Error:', error);
            Swal.fire({
              icon: 'error',
              title: 'Hata',
              text: 'Bir hata oluştu. Lütfen tekrar deneyin.',
              confirmButtonColor: '#FFD700'
            });
            submitButton.disabled = false;
            submitButton.innerHTML = originalText;
          });
        });
      }
    });

    // Kargo güncelleme - Adresli ilanlar için takip numarası ister
    function kargoGuncelle() {
      <?php if ($teslimat_tipi === 'adresli'): ?>
      Swal.fire({
        title: '<i class="fas fa-truck"></i> Kargo Takip Numarası',
        html: `
          <p style="font-size:14px; color:#555; margin-bottom:15px;">Lütfen kargo takip numarasını girin.</p>
          <input id="swal_takip_no" class="swal2-input" placeholder="Örnek: 902114926588" type="text" style="font-size:18px; letter-spacing:2px; font-family:monospace;">
          <p style="font-size:12px; color:#999; margin-top:8px;">Kargo şirketinden aldığınız takip numarasını girin.</p>
        `,
        showCancelButton: true,
        confirmButtonColor: '#FFD700',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Kaydet',
        cancelButtonText: 'İptal',
        preConfirm: () => {
          const val = document.getElementById('swal_takip_no').value.trim();
          if (!val) {
            Swal.showValidationMessage('Lütfen kargo takip numarasını girin');
            return false;
          }
          return val;
        }
      }).then((result) => {
        if (result.isConfirmed) {
          Swal.fire({ title: 'Kaydediliyor...', allowOutsideClick: false, showConfirmButton: false, didOpen: () => Swal.showLoading() });

          fetch('update_kargo.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
              ilan_kodu: '<?php echo htmlspecialchars($ilan_kodu); ?>',
              takip_no: result.value
            })
          })
          .then(r => r.json())
          .then(data => {
            if (data.success) {
              Swal.fire({ icon: 'success', title: 'Kaydedildi!', text: 'Kargo takip numarası eklendi.', timer: 1500, showConfirmButton: false })
                .then(() => location.reload());
            } else {
              Swal.fire({ icon: 'error', title: 'Hata', text: data.message || 'İşlem yapılamadı.', confirmButtonColor: '#FFD700' });
            }
          })
          .catch(() => Swal.fire({ icon: 'error', title: 'Hata', text: 'Sunucu ile iletişim kurulamadı.', confirmButtonColor: '#FFD700' }));
        }
      });
      <?php else: ?>
      Swal.fire({
        title: 'Kargoya Verildi mi?',
        text: "Ürünü kargoya verdiğinizi onaylıyor musunuz?",
        icon: 'question',
        showCancelButton: true,
        confirmButtonColor: '#FFD700',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Evet, Verdim',
        cancelButtonText: 'İptal'
      }).then((result) => {
        if (result.isConfirmed) {
          Swal.fire({ title: 'İşlem yapılıyor...', allowOutsideClick: false, showConfirmButton: false, didOpen: () => Swal.showLoading() });

          fetch('update_kargo.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ ilan_kodu: '<?php echo htmlspecialchars($ilan_kodu); ?>' })
          })
          .then(r => r.json())
          .then(data => {
            if (data.success) {
              Swal.fire({ icon: 'success', title: 'Başarılı!', text: 'Kargo durumu güncellendi.', timer: 1500, showConfirmButton: false })
                .then(() => location.reload());
            } else {
              Swal.fire({ icon: 'error', title: 'Hata', text: data.message || 'İşlem yapılamadı.', confirmButtonColor: '#FFD700' });
            }
          })
          .catch(() => Swal.fire({ icon: 'error', title: 'Hata', text: 'Sunucu ile iletişim kurulamadı.', confirmButtonColor: '#FFD700' }));
        }
      });
      <?php endif; ?>
    }

    // Satış reddetme
    function handleRed(ilanKodu) {
      Swal.fire({
        title: 'Satışı Reddet',
        html: '<textarea id="reddetNedeni" class="swal2-textarea" placeholder="Reddetme nedeninizi yazın..."></textarea>',
        text: "Bu satışı reddetmek üzeresiniz. Bu işlem geri alınamaz.",
        icon: 'warning',
        showCancelButton: true,
        confirmButtonColor: '#e74c3c',
        cancelButtonColor: '#6c757d',
        confirmButtonText: 'Evet, Reddet',
        cancelButtonText: 'İptal',
        preConfirm: () => {
          const neden = document.getElementById('reddetNedeni').value;
          if (!neden) {
            Swal.showValidationMessage('Reddetme nedeninizi yazmalısınız');
          }
          return neden;
        }
      }).then((result) => {
        if (result.isConfirmed) {
          Swal.fire({
            title: 'İşlem yapılıyor...',
            allowOutsideClick: false,
            showConfirmButton: false,
            didOpen: () => {
              Swal.showLoading();
            }
          });
          
          fetch('islem.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
              action: 'reject',
              ilan_kodu: ilanKodu,
              neden: result.value
            })
          })
          .then(response => response.json())
          .then(data => {
            if (data.success) {
              Swal.fire({
                title: 'Reddedildi!',
                text: 'Satış başarıyla reddedildi.',
                icon: 'success',
                timer: 2000,
                showConfirmButton: false
              }).then(() => {
                window.location.href = '/';
              });
            } else {
              Swal.fire({
                icon: 'error',
                title: 'Hata',
                text: 'İşlem sırasında bir hata oluştu.',
                confirmButtonColor: '#FFD700'
              });
            }
          })
          .catch(error => {
            Swal.fire({
              icon: 'error',
              title: 'Hata',
              text: 'Sunucu ile iletişim kurulamadı.',
              confirmButtonColor: '#FFD700'
            });
          });
        }
      });
    }
  </script>
</body>

</html>