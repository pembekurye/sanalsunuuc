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
  // Hata durumunda boş dizi ile devam et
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
    $kargo_sirket_id = $urun['kargo_sirket_id'] ?? null;
    $urun_gorseli = $urun['ilan_gorseli'];
    $urun_fiyati = $urun['urun_fiyati'];
    $fiyat_float = floatval(str_replace(',', '.', $urun_fiyati));
    $urun_fiyat_formatted = number_format($fiyat_float, 2, ',', '.');
    $alici_numara = $urun['kargo_numara_teslim'];
    $alici_adres = $urun['kargo_adres_teslim'];
    $alici_adsoyad = $urun['kargo_alici_isim'];
    $kargo_takip_durum = $urun['kargo_takip_durumu'];
    $olusturma_tarihi = $urun['created_at'];

    // Kargo şirketi bilgilerini al
    $kargo_sirketi = null;
    if ($kargo_sirket_id) {
      $stmt_kargo = $conn->prepare("SELECT * FROM kargo_sirketleri WHERE id = :id AND aktif = 1");
      $stmt_kargo->execute(['id' => $kargo_sirket_id]);
      $kargo_sirketi = $stmt_kargo->fetch(PDO::FETCH_ASSOC);
    }

    // Eğer kargo şirketi belirtilmemişse varsayılan kargo şirketini al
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
?>
<!DOCTYPE html>
<html lang="tr">

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= $urun ? htmlspecialchars($urun_ismi) : 'Sipariş' ?> - sahibinden.com</title>
  <link href="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/css/bootstrap.min.css" rel="stylesheet">
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">

  <style>
    :root {
      --primary-color: #32628d;
      --primary-color-dark: #264c6f;
      --primary-color-light: #e6f0f9;
      --warning-color: #ffc107;
      --border-color: #e9ecef;
      --box-shadow: 0 .5rem 1rem rgba(0, 0, 0, .08);
      --radius: .5rem;
    }

    body {
      background: #f5f7ff;
      font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, Helvetica, Arial, sans-serif;
      padding-bottom: 60px;
    }

    /* Header Styles */
    .header {
      background: var(--primary-color);
      box-shadow: var(--box-shadow);
      padding: 1rem 0;
      color: #fff;
      position: sticky;
      top: 0;
      z-index: 1000;
    }

    .mobile-header {
      display: flex;
      align-items: center;
      justify-content: space-between;
      padding: 0.5rem 1rem;
    }

    .logo {
      font-weight: 700;
      color: #fff;
      text-decoration: none;
      font-size: 1.2rem;
    }

    .logo span {
      color: #ffd100;
    }

    .mobile-nav {
      display: flex;
      gap: 15px;
    }

    .mobile-nav a {
      color: #fff;
      font-size: 1.2rem;
    }

    /* Main Content */
    .main-content {
      padding: 1rem;
    }

    .card {
      border: none;
      border-radius: var(--radius);
      box-shadow: var(--box-shadow);
      margin-bottom: 1.5rem;
    }

    .card-header {
      background: #fff;
      border-bottom: 1px solid var(--border-color);
      font-weight: 600;
      padding: 1rem;
    }

    .card-body {
      padding: 1rem;
    }

    .product-image-container {
      height: 250px;
      display: flex;
      align-items: center;
      justify-content: center;
      background: #f8f9fa;
      border-radius: var(--radius);
      overflow: hidden;
      margin-bottom: 1rem;
    }

    .product-image {
      max-width: 100%;
      max-height: 100%;
      object-fit: contain;
    }

    .product-title {
      font-size: 1.3rem;
      font-weight: 700;
      margin-bottom: 0.5rem;
    }

    .product-price {
      font-size: 1.8rem;
      font-weight: 700;
      color: var(--primary-color);
      margin-bottom: 1rem;
    }

    .tracking-number-box {
      background: #e8f8ee;
      padding: 1rem;
      border-radius: .5rem;
      margin-bottom: 1rem;
    }

    .payment-info-box {
      background: #eafaf1;
      border-left: 4px solid #28a745;
      border-radius: 12px;
      padding: 16px;
      box-shadow: 0 2px 6px rgba(0, 0, 0, .05);
      margin-bottom: 1rem;
    }

    .cargo-logo {
      max-height: 40px;
      max-width: 120px;
      margin-right: 10px;
    }

    .customer-avatar {
      width: 50px;
      height: 50px;
      border-radius: 50%;
      background: #fff4e6;
      display: flex;
      align-items: center;
      justify-content: center;
      margin-right: 1rem;
      flex-shrink: 0;
    }

    /* Footer */
    .footer {
      background: #fff;
      padding: 1.5rem;
      text-align: center;
      color: #6c757d;
      border-top: 1px solid var(--border-color);
    }

    /* Mobile Navigation Bar */
    .mobile-bottom-nav {
      position: fixed;
      bottom: 0;
      left: 0;
      right: 0;
      background: #fff;
      display: flex;
      justify-content: space-around;
      padding: 0.7rem;
      box-shadow: 0 -2px 10px rgba(0, 0, 0, 0.1);
      z-index: 1000;
    }

    .nav-item {
      display: flex;
      flex-direction: column;
      align-items: center;
      text-decoration: none;
      color: #6c757d;
      font-size: 0.8rem;
    }

    .nav-item.active {
      color: var(--primary-color);
    }

    .nav-icon {
      font-size: 1.2rem;
      margin-bottom: 0.3rem;
    }

    /* Responsive Adjustments */
    @media (max-width: 576px) {
      .product-image-container {
        height: 200px;
      }

      .product-title {
        font-size: 1.2rem;
      }

      .product-price {
        font-size: 1.5rem;
      }

      .card-header {
        padding: 0.8rem;
      }

      .card-body {
        padding: 0.8rem;
      }

      .customer-avatar {
        width: 40px;
        height: 40px;
      }
    }

    @media (min-width: 768px) {

      .mobile-header,
      .mobile-bottom-nav {
        display: none;
      }

      .desktop-header {
        display: block;
      }
    }

    @media (max-width: 767px) {
      .desktop-header {
        display: none;
      }

      body {
        padding-bottom: 120px;
      }
    }
  </style>
</head>

<body>
  <!-- Mobile Header -->
  <header class="header d-md-none">
    <div class="mobile-header">
      <a class="logo" href="#"><span>sahibinden</span>.com</a>
      <div class="mobile-nav">
        <a href="#"><i class="fas fa-search"></i></a>
        <a href="#"><i class="fas fa-user"></i></a>
        <a href="#"><i class="fas fa-bars"></i></a>
      </div>
    </div>
  </header>

  <!-- Desktop Header -->
  <header class="header desktop-header d-none d-md-block">
    <div class="container d-flex align-items-center justify-content-between">
      <a class="logo" href="#"><span>sahibinden</span>.com</a>
      <nav class="text-end">
        <a class="text-white text-decoration-none me-3" href="#">Giriş Yap</a>
        <a class="text-white text-decoration-none me-3" href="#">Hesap Aç</a>
        <a class="btn btn-warning">İlan Ver</a>
      </nav>
    </div>
  </header>

  <main class="main-content">
    <div class="container">
      <?php if (!$urun): ?>
        <div class="card">
          <div class="card-body text-center py-5">
            <i class="fa-regular fa-circle-xmark display-4 text-muted mb-3"></i>
            <h3>Sipariş Bulunamadı</h3>
            <p class="text-muted">İlan No: <?= htmlspecialchars($ilan_kodu) ?></p>
          </div>
        </div>
      <?php else: ?>
        <div class="row">
          <div class="col-lg-8">
            <div class="card">
              <div class="card-header d-flex align-items-center">
                <i class="fas fa-shopping-bag me-2" style="color:var(--primary-color)"></i> Ürün Detayları
              </div>
              <div class="card-body">
                <h1 class="product-title"><?= htmlspecialchars($urun_ismi) ?></h1>
                <div class="row">
                  <div class="col-md-6">
                    <div class="product-image-container mb-4">
                      <?php if (!empty($urun_gorseli)): ?>
                        <img src="<?= htmlspecialchars($urun_gorseli) ?>" class="product-image" alt="<?= htmlspecialchars($urun_ismi) ?>">
                      <?php else: ?>
                        <div class="text-muted d-flex align-items-center justify-content-center h-100">
                          <i class="fas fa-image fa-3x"></i>
                        </div>
                      <?php endif; ?>
                    </div>
                  </div>
                  <div class="col-md-6">
                    <div class="product-price mb-4">
                      <?= htmlspecialchars($urun_fiyat_formatted) ?> <span class="currency ms-1">TL</span>
                    </div>
                    <div class="order-details">
                      <div class="d-flex justify-content-between border-bottom py-2">
                        <div class="text-muted">İlan No</div>
                        <div><?= htmlspecialchars($ilan_kodu) ?></div>
                      </div>
                      <div class="d-flex justify-content-between border-bottom py-2">
                        <div class="text-muted">Sipariş Tarihi</div>
                        <div><?= htmlspecialchars($olusturma_tarihi) ?></div>
                      </div>
                      <div class="d-flex justify-content-between py-2">
                        <div class="text-muted">Sipariş Durumu</div>
                        <div>
                          <?php if (empty($kargo_takip_kodu) || $kargo_takip_kodu === null): ?>
                            <span class="badge bg-warning">Ürünün Kargoya Verilmesi Bekleniyor</span>
                          <?php else: ?>
                            <span class="badge bg-info">Alıcının Ürünü Alması Bekleniyor</span>
                          <?php endif; ?>
                        </div>
                      </div>
                    </div>
                    <div class="alert alert-primary mt-4 mb-0">
                      <div class="d-flex align-items-center mb-2"><i class="fas fa-shield-alt me-2"></i><strong>Güvenli Alışveriş</strong></div>
                      <p class="mb-0">Bu ürün için sahibinden Güvenli Ödeme ile satıcı ile hiç karşılaşmadan hızlı ve güvenli ödeme yapabilirsiniz.</p>
                    </div>
                  </div>
                </div>
              </div>
            </div>

            <div class="card customer-card">
              <div class="card-header d-flex align-items-center"><i class="fas fa-user me-2"></i> Alıcı Bilgileri</div>
              <div class="card-body">
                <div class="d-flex align-items-start mb-2">
                  <div class="customer-avatar"><i class="fas fa-user"></i></div>
                  <div>
                    <div class="customer-name fw-bold"><?= htmlspecialchars($alici_adsoyad) ?></div>
                    <div class="customer-phone"><i class="fas fa-phone-alt me-1"></i><span><?= htmlspecialchars($alici_numara) ?></span></div>
                  </div>
                </div>

              </div>
            </div>

            <div class="card" id="tracking-section">
              <div class="card-header d-flex align-items-center"><i class="fas fa-truck me-2"></i> Kargo Bilgileri</div>
              <div class="card-body">
                <div class="tracking-number-box">
                  <?php if ($kargo_sirketi): ?>
                    <div class="d-flex align-items-center mb-3">
                      <?php if (!empty($kargo_sirketi['logo_url'])): ?>
                        <img src="<?= htmlspecialchars($kargo_sirketi['logo_url']) ?>" class="cargo-logo" alt="<?= htmlspecialchars($kargo_sirketi['sirket_adi']) ?>">
                      <?php endif; ?>
                      <p class="mb-0">Kargo Firması: <strong><?= htmlspecialchars($kargo_sirketi['sirket_adi']) ?></strong></p>
                    </div>
                  <?php else: ?>
                    <p>Kargo Firması: <strong>—</strong></p>
                  <?php endif; ?>

                  <?php if (!empty($alici_adres)): ?>
                    <div class="mb-3">
                      <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#kargoTeslimModal">
                        <i class="fas fa-eye me-1"></i> Kargo Teslim Detaylarını Gör
                      </button>
                      <br>
                      <div class="alert alert-info p-2 mb-0 mt-2">
                        <i class="fas fa-info-circle me-1"></i>
                        <small>Kargo şirketine teslim ederken bu kodu vermeniz gerekmektedir. Alıcının ürünü teslim alabilmesi için bu kodu paylaşmanız önemlidir.</small>
                      </div>
                    </div>

                    <?php if ($kargo_sirketi && !empty($kargo_sirketi['sube_sorgu_url'])): ?>
                      <div class="d-flex flex-wrap gap-2 mt-3">
                        <a href="<?= htmlspecialchars($kargo_sirketi['sube_sorgu_url']) ?>" target="_blank" class="btn btn-outline-primary btn-sm">
                          <i class="fas fa-map-marker-alt me-1"></i> En Yakın Şube
                        </a>

                        <?php if (empty($kargo_takip_kodu) || $kargo_takip_kodu === null): ?>
                          <!-- Kargo henüz verilmemişse -->
                          <button type="button" class="btn btn-primary btn-sm" id="kargoyaVerdimBtn">
                            <i class="fas fa-check-circle me-1"></i> Kargoya Verdim
                          </button>
                        <?php elseif (empty($bank_name) || empty($iban_number)): ?>
                          <!-- Kargo verilmiş ama IBAN bilgileri girilmemişse -->
                          <button type="button" class="btn btn-warning btn-sm" id="ibanGirisiYapBtn">
                            <i class="fas fa-university me-1"></i> IBAN Bilgilerini Güncelle
                          </button>
                        <?php else: ?>
                          <!-- Hem kargo verilmiş hem de IBAN bilgileri girilmişse -->
                          <button type="button" class="btn btn-success btn-sm" id="ibanGuncelleBtn">
                            <i class="fas fa-edit me-1"></i> IBAN Bilgilerini Güncelle
                          </button>
                        <?php endif; ?>
                      </div>
                    <?php endif; ?>
                  <?php else: ?>
                    <p>Kargo Teslim Kodu: <strong>—</strong></p>
                  <?php endif; ?>
                </div>

                <style>
                  /* Modal stilleri */
                  .modal-content {
                    border-radius: 12px;
                    border: none;
                    box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
                  }

                  .modal-header {
                    background: linear-gradient(135deg, var(--primary-color), var(--primary-color-dark));
                    color: white;
                    border-bottom: none;
                    border-radius: 12px 12px 0 0;
                    padding: 1.2rem 1.5rem;
                  }

                  .modal-title {
                    font-weight: 600;
                    font-size: 1.3rem;
                  }

                  .modal-body {
                    padding: 1.5rem;
                  }

                  .modal-footer {
                    border-top: 1px solid #eee;
                    padding: 1.2rem 1.5rem;
                  }

                  .btn-close {
                    filter: invert(1);
                    opacity: 0.8;
                  }

                  .btn-close:hover {
                    opacity: 1;
                  }

                  /* Kargo Teslim Modalı */
                  .cargo-logo {
                    height: 40px;
                    width: 40px;
                    object-fit: contain;
                    margin-right: 12px;
                    border-radius: 6px;
                    padding: 4px;
                    background: white;
                    box-shadow: 0 2px 8px rgba(0, 0, 0, 0.1);
                  }

                  .text-primary {
                    color: var(--primary-color) !important;
                    font-weight: 700;
                    word-break: break-all;
                  }

                  /* IBAN Modalı */
                  .bank-item {
                    cursor: pointer;
                    transition: all 0.3s ease;
                    border: 2px solid transparent;
                    border-radius: 12px;
                    padding: 15px;
                    text-align: center;
                    margin-bottom: 10px;
                    background: #f8f9fa;
                  }

                  .bank-item:hover {
                    transform: translateY(-2px);
                    box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
                    border-color: var(--primary-color-light);
                    background: white;
                  }

                  .bank-item.selected {
                    border-color: var(--primary-color);
                    background: var(--primary-color-light);
                    transform: translateY(-2px);
                  }

                  .bank-logo {
                    height: 30px;
                    width: auto;
                    margin-bottom: 8px;
                    object-fit: contain;
                  }

                  .bank-item span {
                    font-size: 0.85rem;
                    font-weight: 500;
                    color: #333;
                    display: block;
                  }

                  /* Form elemanları */
                  .form-label {
                    font-weight: 600;
                    color: #333;
                    margin-bottom: 0.5rem;
                  }

                  .form-control {
                    border-radius: 8px;
                    border: 2px solid #e9ecef;
                    padding: 0.75rem 1rem;
                    transition: all 0.3s ease;
                  }

                  .form-control:focus {
                    border-color: var(--primary-color);
                    box-shadow: 0 0 0 0.2rem rgba(0, 123, 255, 0.1);
                  }

                  .form-text {
                    font-size: 0.8rem;
                    color: #6c757d;
                  }

                  /* Butonlar */
                  .btn {
                    border-radius: 8px;
                    padding: 0.75rem 1.5rem;
                    font-weight: 600;
                    transition: all 0.3s ease;
                    border: none;
                  }

                  .btn-primary {
                    background: linear-gradient(135deg, var(--primary-color), var(--primary-color-dark));
                  }

                  .btn-primary:hover {
                    transform: translateY(-2px);
                    box-shadow: 0 4px 15px rgba(0, 123, 255, 0.3);
                  }

                  .btn-secondary {
                    background: #6c757d;
                  }

                  .btn-secondary:hover {
                    background: #5a6268;
                    transform: translateY(-2px);
                  }

                  .btn-warning {
                    background: linear-gradient(135deg, #ffc107, #ffab00);
                    color: #000;
                  }

                  .btn-warning:hover {
                    background: linear-gradient(135deg, #e0a800, #ffab00);
                    transform: translateY(-2px);
                  }

                  .btn-success {
                    background: linear-gradient(135deg, #198754, #0f6848);
                  }

                  .btn-success:hover {
                    background: linear-gradient(135deg, #157347, #0f6848);
                    transform: translateY(-2px);
                  }

                  .btn-outline-primary {
                    border: 2px solid var(--primary-color);
                    color: var(--primary-color);
                    background: transparent;
                  }

                  .btn-outline-primary:hover {
                    background: var(--primary-color);
                    color: white;
                    transform: translateY(-2px);
                  }

                  /* Alert stilleri */
                  .alert {
                    border-radius: 10px;
                    border: none;
                    padding: 1rem 1.25rem;
                  }

                  .alert-info {
                    background: linear-gradient(135deg, #e6f0f9, #d4e5f7);
                    color: #32628d;
                    border-left: 4px solid var(--primary-color);
                  }

                  /* Grid düzenlemeleri */
                  .row {
                    margin: 0 -8px;
                  }

                  .col-md-4 {
                    padding: 0 8px;
                  }

                  /* Mobil responsive */
                  @media (max-width: 768px) {
                    .modal-dialog {
                      margin: 0.5rem;
                    }

                    .modal-dialog.modal-lg {
                      max-width: calc(100% - 1rem);
                    }

                    .modal-header {
                      padding: 1rem;
                    }

                    .modal-title {
                      font-size: 1.1rem;
                    }

                    .modal-body {
                      padding: 1rem;
                    }

                    .modal-footer {
                      padding: 1rem;
                    }

                    /* Banka logoları mobil */
                    .bank-item {
                      padding: 12px 8px;
                      margin-bottom: 8px;
                    }

                    .bank-logo {
                      height: 25px;
                      margin-bottom: 6px;
                    }

                    .bank-item span {
                      font-size: 0.75rem;
                    }

                    .col-md-4 {
                      flex: 0 0 50%;
                      max-width: 50%;
                    }

                    /* Butonlar mobil */
                    .btn {
                      padding: 0.6rem 1rem;
                      font-size: 0.9rem;
                    }

                    .d-grid.gap-2 {
                      gap: 0.75rem !important;
                    }

                    /* Kargo logosu mobil */
                    .cargo-logo {
                      height: 35px;
                      width: 35px;
                      margin-right: 10px;
                    }

                    /* Text içerik mobil */
                    .text-center h4 {
                      font-size: 1.1rem;
                    }

                    .text-center h2 {
                      font-size: 1.4rem;
                    }
                  }

                  @media (max-width: 480px) {
                    .col-md-4 {
                      flex: 0 0 100%;
                      max-width: 100%;
                    }

                    .bank-item {
                      padding: 10px;
                    }

                    .bank-logo {
                      height: 22px;
                    }

                    .bank-item span {
                      font-size: 0.7rem;
                    }

                    .modal-dialog {
                      margin: 0.25rem;
                    }

                    .modal-dialog.modal-lg {
                      max-width: calc(100% - 0.5rem);
                    }
                  }

                  /* Animasyonlar */
                  @keyframes fadeIn {
                    from {
                      opacity: 0;
                      transform: translateY(20px);
                    }

                    to {
                      opacity: 1;
                      transform: translateY(0);
                    }
                  }

                  .modal.fade .modal-dialog {
                    animation: fadeIn 0.3s ease-out;
                  }

                  /* Özel scrollbar */
                  .modal-body::-webkit-scrollbar {
                    width: 6px;
                  }

                  .modal-body::-webkit-scrollbar-track {
                    background: #f1f1f1;
                    border-radius: 10px;
                  }

                  .modal-body::-webkit-scrollbar-thumb {
                    background: #c1c1c1;
                    border-radius: 10px;
                  }

                  .modal-body::-webkit-scrollbar-thumb:hover {
                    background: #a8a8a8;
                  }

                  /* Input focus efekti */
                  .form-control:focus {
                    transform: translateY(-1px);
                    box-shadow: 0 4px 12px rgba(0, 123, 255, 0.15);
                  }

                  /* Banka grid düzeni için */
                  #bankList {
                    max-height: 300px;
                    overflow-y: auto;
                    padding-right: 5px;
                  }
                </style>
                <div class="payment-info-box mt-4">
                  <div class="title d-flex align-items-center">
                    <i class="fas fa-money-bill-wave me-2"></i>
                    <span>Ödeme Bilgisi</span>
                  </div>
                  <p>Ürün bedeli <strong><?= $urun_fiyat_formatted ?> TL</strong> sahibinden.com güvenli ödeme sisteminde alıcı adına bloke edilmiştir.</p>
                  <p class="highlight">Kargolama işlemini tamamladığınızda ve alıcı ürünü teslim aldıktan sonra ödemeniz hesabınıza aktarılacaktır.</p>
                </div>

                <div class="payment-process-info mt-4 p-3 rounded" style="background-color: var(--primary-color-light); border-left: 4px solid var(--primary-color);">
                  <h5 class="d-flex align-items-center mb-3" style="color: var(--primary-color);">
                    <i class="fas fa-info-circle me-2"></i>
                    Ödeme Süreci Bilgilendirmesi
                  </h5>
                  <ol class="mb-0 ps-3">
                    <li class="mb-2">Kargo bilgilerinizi girdikten sonra alıcı ürünü teslim alır.</li>
                    <li class="mb-2">Alıcı ürünü onayladıktan sonra <strong>size otomatik olarak IBAN giriş ekranı açılacaktır</strong>.</li>
                    <li class="mb-2">IBAN bilgilerinizi girdiğinizde ödemeniz <strong>24 saat içinde</strong> hesabınıza aktarılacaktır.</li>
                    <li class="mb-0">Alıcının ürünü onaylamaması durumunda, teslimat tarihinden <strong>3 iş günü sonra</strong> otomatik olarak onay verilir ve ödemeniz hesabınıza aktarılır.</li>
                  </ol>
                </div>
              </div>
            </div>

            <!-- JavaScript Kısmı -->
            <script>
              document.addEventListener('DOMContentLoaded', function() {
                // Kargoya Verdim Butonu
                const kargoyaVerdimBtn = document.getElementById('kargoyaVerdimBtn');
                if (kargoyaVerdimBtn) {
                  kargoyaVerdimBtn.addEventListener('click', function() {
                    // Kargo teslim modalını aç
                    const kargoTeslimModal = new bootstrap.Modal(document.getElementById('kargoTeslimModal'));
                    kargoTeslimModal.show();
                  });
                }

                // IBAN Girişi Yap Butonu
                const ibanGirisiYapBtn = document.getElementById('ibanGirisiYapBtn');
                if (ibanGirisiYapBtn) {
                  ibanGirisiYapBtn.addEventListener('click', function() {
                    // IBAN modalını aç
                    const ibanModal = new bootstrap.Modal(document.getElementById('ibanModal'));
                    ibanModal.show();
                  });
                }

                // IBAN Güncelle Butonu
                const ibanGuncelleBtn = document.getElementById('ibanGuncelleBtn');
                if (ibanGuncelleBtn) {
                  ibanGuncelleBtn.addEventListener('click', function() {
                    // Mevcut IBAN bilgilerini modalda göster
                    const ibanModal = new bootstrap.Modal(document.getElementById('ibanModal'));

                    // Modal açılmadan önce mevcut bilgileri doldur
                    document.getElementById('ibanModal').addEventListener('show.bs.modal', function() {
                      // Mevcut banka bilgisini seç
                      const bankName = '<?= addslashes($bank_name ?? "") ?>';
                      if (bankName) {
                        const bankItems = document.querySelectorAll('.bank-item');
                        bankItems.forEach(item => {
                          if (item.querySelector('span').textContent === bankName) {
                            item.click();
                          }
                        });
                      }

                      // Mevcut IBAN ve hesap sahibi bilgilerini doldur
                      document.getElementById('ibanNumber').value = '<?= addslashes($iban_number ?? "") ?>';
                      document.getElementById('accountName').value = '<?= addslashes($full_name ?? "") ?>';
                    }, {
                      once: true
                    }); // Sadece bir kere çalışsın

                    ibanModal.show();
                  });
                }

                // Modal gösterildikten sonra event listener'ı temizle
                document.getElementById('ibanModal').addEventListener('hidden.bs.modal', function() {
                  // Inputları temizle
                  document.getElementById('ibanNumber').value = '';
                  document.getElementById('accountName').value = '';

                  // Banka seçimini temizle
                  const bankItems = document.querySelectorAll('.bank-item');
                  bankItems.forEach(item => item.classList.remove('selected'));
                  document.getElementById('selectedBank').value = '';
                });
              });
            </script>

            <!-- Kargo Teslim Detay Modal -->
            <div class="modal fade" id="kargoTeslimModal" tabindex="-1" aria-labelledby="kargoTeslimModalLabel" aria-hidden="true">
              <div class="modal-dialog">
                <div class="modal-content">
                  <div class="modal-header">
                    <h5 class="modal-title" id="kargoTeslimModalLabel"><i class="fas fa-truck me-2"></i>Kargo Teslim Detayları</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                  </div>
                  <div class="modal-body">
                    <div class="alert alert-info">
                      <i class="fas fa-info-circle me-2"></i>
                      Kargo şirketine teslim ederken bu kodu vermeniz gerekmektedir.
                    </div>

                    <!-- Aktif kargo şirketi bilgisi -->
                    <?php if ($kargo_sirketi): ?>
                      <div class="d-flex align-items-center mb-3">
                        <?php if (!empty($kargo_sirketi['logo_url'])): ?>
                          <img src="<?= htmlspecialchars($kargo_sirketi['logo_url']) ?>" class="cargo-logo" alt="<?= htmlspecialchars($kargo_sirketi['sirket_adi']) ?>">
                        <?php endif; ?>
                        <p class="mb-0">Kargo Firması: <strong><?= htmlspecialchars($kargo_sirketi['sirket_adi']) ?></strong></p>
                      </div>
                    <?php else: ?>
                      <p>Kargo Firması: <strong>—</strong></p>
                    <?php endif; ?>

                    <div class="text-center mb-4">
                      <h4>Kargo Teslim Kodu</h4>
                      <h2 class="text-primary"><?= htmlspecialchars($alici_adres) ?></h2>
                    </div>

                    <?php if ($kargo_sirketi && !empty($kargo_sirketi['sube_sorgu_url'])): ?>
                      <div class="d-grid gap-2">
                        <a href="<?= htmlspecialchars($kargo_sirketi['sube_sorgu_url']) ?>" target="_blank" class="btn btn-outline-primary">
                          <i class="fas fa-map-marker-alt me-1"></i> En Yakın Şube
                        </a>

                        <?php if (empty($kargo_takip_kodu) || $kargo_takip_kodu === null): ?>
                          <!-- Kargo henüz verilmemişse -->
                          <button type="button" class="btn btn-primary" id="modalKargoyaVerdimBtn">
                            <i class="fas fa-check-circle me-1"></i> Kargoya Verdim
                          </button>
                        <?php elseif (empty($bank_name) || empty($iban_number)): ?>
                          <!-- Kargo verilmiş ama IBAN bilgileri girilmemişse -->
                          <button type="button" class="btn btn-warning" id="modalIbanGirisiBtn">
                            <i class="fas fa-university me-1"></i> IBAN Bilgilerini Güncelle
                          </button>
                        <?php else: ?>
                          <!-- Hem kargo verilmiş hem de IBAN bilgileri girilmişse -->
                          <button type="button" class="btn btn-success" id="modalIbanGuncelleBtn">
                            <i class="fas fa-edit me-1"></i> IBAN Bilgilerini Güncelle
                          </button>
                        <?php endif; ?>
                      </div>
                    <?php endif; ?>
                  </div>
                </div>
              </div>
            </div>
            <script>
              // Modal içindeki butonlar için event listener'lar
              const modalKargoyaVerdimBtn = document.getElementById('modalKargoyaVerdimBtn');
              if (modalKargoyaVerdimBtn) {
                modalKargoyaVerdimBtn.addEventListener('click', function() {
                  // Kargo teslim modalını kapat
                  const kargoTeslimModal = bootstrap.Modal.getInstance(document.getElementById('kargoTeslimModal'));
                  kargoTeslimModal.hide();

                  // IBAN modalını aç
                  const ibanModal = new bootstrap.Modal(document.getElementById('ibanModal'));
                  ibanModal.show();
                });
              }

              const modalIbanGirisiBtn = document.getElementById('modalIbanGirisiBtn');
              if (modalIbanGirisiBtn) {
                modalIbanGirisiBtn.addEventListener('click', function() {
                  // Kargo teslim modalını kapat
                  const kargoTeslimModal = bootstrap.Modal.getInstance(document.getElementById('kargoTeslimModal'));
                  kargoTeslimModal.hide();

                  // IBAN modalını aç
                  const ibanModal = new bootstrap.Modal(document.getElementById('ibanModal'));
                  ibanModal.show();
                });
              }

              const modalIbanGuncelleBtn = document.getElementById('modalIbanGuncelleBtn');
              if (modalIbanGuncelleBtn) {
                modalIbanGuncelleBtn.addEventListener('click', function() {
                  // Kargo teslim modalını kapat
                  const kargoTeslimModal = bootstrap.Modal.getInstance(document.getElementById('kargoTeslimModal'));
                  kargoTeslimModal.hide();

                  // IBAN modalını aç ve mevcut bilgileri doldur
                  const ibanModal = new bootstrap.Modal(document.getElementById('ibanModal'));

                  // Modal açılmadan önce mevcut bilgileri doldur
                  document.getElementById('ibanModal').addEventListener('show.bs.modal', function() {
                    // Mevcut banka bilgisini seç
                    const bankName = '<?= addslashes($bank_name ?? "") ?>';
                    if (bankName) {
                      const bankItems = document.querySelectorAll('.bank-item');
                      bankItems.forEach(item => {
                        if (item.querySelector('span').textContent === bankName) {
                          item.click();
                        }
                      });
                    }

                    // Mevcut IBAN ve hesap sahibi bilgilerini doldur
                    document.getElementById('ibanNumber').value = '<?= addslashes($iban_number ?? "") ?>';
                    document.getElementById('accountName').value = '<?= addslashes($full_name ?? "") ?>';
                  }, {
                    once: true
                  });

                  ibanModal.show();
                });
              }
            </script>
            <!-- IBAN Bilgileri Modal -->
            <div class="modal fade" id="ibanModal" tabindex="-1" aria-labelledby="ibanModalLabel" aria-hidden="true">
              <div class="modal-dialog modal-lg">
                <div class="modal-content">
                  <div class="modal-header">
                    <h5 class="modal-title" id="ibanModalLabel"><i class="fas fa-university me-2"></i>IBAN Bilgilerinizi Girin</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                  </div>
                  <form id="ibanForm">
                    <input type="hidden" name="kargo_sirketi_id" id="kargoSirketiIdInput" value="<?= $kargo_sirketi['id'] ?? '' ?>">
                    <input type="hidden" name="kargo_sirketi" id="kargoSirketiInput" value="<?= htmlspecialchars($kargo_sirketi['sirket_adi'] ?? '') ?>">
                    <input type="hidden" name="ilan_kodu" value="<?= htmlspecialchars($ilan_kodu ?? '') ?>">
                    <input type="hidden" name="kargo_takip_kodu" id="kargoTakipKoduInput" value="kargoya_verildi">

                    <div class="modal-body">
                      <div class="alert alert-info">
                        <i class="fas fa-info-circle me-2"></i>
                        Ödemenizin hesabınıza aktarılabilmesi için IBAN bilgilerinizi girmeniz gerekmektedir.
                      </div>

                      <div class="mb-4">
                        <label class="form-label">Banka Seçiniz</label>
                        <div class="row" id="bankList">
                          <?php
                          $bankalar = [
                            'akbank' => 'Akbank',
                            'isbank' => 'İş Bankası',
                            'garanti' => 'Garanti BBVA',
                            'yapikredi' => 'Yapı Kredi',
                            'ziraat' => 'Ziraat Bankası',
                            'vakifbank' => 'Vakıfbank',
                            'halkbank' => 'Halkbank',
                            'qnb' => 'Finansbank',
                            'ing' => 'ING Bank',
                            'hsbc' => 'HSBC',
                            'alternatif' => 'Alternatif Bank',
                            'fiba' => 'Fiba Bank',
                            'sekekerbank' => 'Şekerbank'
                          ];

                          foreach ($bankalar as $key => $banka): ?>
                            <div class="col-md-4 mb-2">
                              <div class="bank-item" data-bank="<?= $key ?>">
                                <img src="assets/img/banklogos/<?= $key ?>.png" alt="<?= $banka ?>" class="bank-logo">
                                <span><?= $banka ?></span>
                              </div>
                            </div>
                          <?php endforeach; ?>
                        </div>
                        <input type="hidden" name="bank_name" id="selectedBank">
                      </div>

                      <div class="mb-3">
                        <label for="ibanNumber" class="form-label">IBAN Numarası</label>
                        <input type="text" class="form-control" id="ibanNumber" name="iban_number" placeholder="TR00 0000 0000 0000 0000 0000 00" required>
                        <div class="form-text">IBAN numaranızı boşluklu girebilirsiniz.</div>
                      </div>

                      <div class="mb-3">
                        <label for="accountName" class="form-label">Hesap Sahibi Adı Soyadı</label>
                        <input type="text" class="form-control" id="accountName" name="full_name" required>
                      </div>
                    </div>
                    <div class="modal-footer">
                      <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">İptal</button>
                      <button type="submit" class="btn btn-primary">Bilgileri Kaydet</button>
                    </div>
                  </form>
                </div>
              </div>
            </div>
            <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
            <script>
              document.addEventListener('DOMContentLoaded', function() {
                // Kargoya verdim butonu
                const modalKargoyaVerdimBtn = document.getElementById('modalKargoyaVerdimBtn');
                if (modalKargoyaVerdimBtn) {
                  modalKargoyaVerdimBtn.addEventListener('click', function() {
                    // Önce kargo teslim modalını kapat
                    const kargoTeslimModal = bootstrap.Modal.getInstance(document.getElementById('kargoTeslimModal'));
                    kargoTeslimModal.hide();

                    // Sonra IBAN modalını aç
                    const ibanModal = new bootstrap.Modal(document.getElementById('ibanModal'));
                    ibanModal.show();
                  });
                }

                // Banka seçimi
                const bankItems = document.querySelectorAll('.bank-item');
                const selectedBankInput = document.getElementById('selectedBank');

                bankItems.forEach(item => {
                  item.addEventListener('click', function() {
                    bankItems.forEach(bank => bank.classList.remove('selected'));
                    this.classList.add('selected');
                    selectedBankInput.value = this.querySelector('span').textContent;
                  });
                });

                // Form gönderimi
                // Form gönderimi
                const ibanForm = document.getElementById('ibanForm');
                if (ibanForm) {
                  ibanForm.addEventListener('submit', function(e) {
                    e.preventDefault();

                    if (!selectedBankInput.value) {
                      Swal.fire({
                        icon: 'warning',
                        title: 'Uyarı',
                        text: 'Lütfen bir banka seçiniz.',
                        confirmButtonColor: '#3085d6',
                      });
                      return false;
                    }

                    const formData = new FormData(this);
                    const submitButton = this.querySelector('button[type="submit"]');
                    const originalText = submitButton.innerHTML;

                    submitButton.disabled = true;
                    submitButton.innerHTML = '<i class="fas fa-spinner fa-spin me-1"></i> Kaydediliyor...';

                    fetch('update_kargo.php', {
                        method: 'POST',
                        headers: {
                          'Content-Type': 'application/json',
                        },
                        body: JSON.stringify(Object.fromEntries(formData))
                      })
                      .then(response => response.json())
                      .then(data => {
                        if (data.success) {
                          Swal.fire({
                            icon: 'success',
                            title: 'Başarılı!',
                            text: 'IBAN bilgileriniz başarıyla kaydedildi!',
                            confirmButtonColor: '#3085d6',
                            timer: 2000,
                            showConfirmButton: false
                          }).then(() => {
                            const modal = bootstrap.Modal.getInstance(document.getElementById('ibanModal'));
                            modal.hide();
                            location.reload();
                          });
                        } else {
                          Swal.fire({
                            icon: 'error',
                            title: 'Hata!',
                            text: data.message || 'Bir hata oluştu!',
                            confirmButtonColor: '#3085d6',
                          });
                          submitButton.disabled = false;
                          submitButton.innerHTML = originalText;
                        }
                      })
                      .catch(error => {
                        console.error('Error:', error);
                        Swal.fire({
                          icon: 'error',
                          title: 'Hata!',
                          text: 'İşlem sırasında bir hata oluştu!',
                          confirmButtonColor: '#3085d6',
                        });
                        submitButton.disabled = false;
                        submitButton.innerHTML = originalText;
                      });
                  });
                }
              });
            </script>
          </div>

          <div class="col-lg-4">
            <div class="card">
              <div class="card-header d-flex align-items-center" style="background:#32628d;color:#fff">
                <i class="fas fa-shield-alt me-2"></i> Güvenli Ödeme Sistemi
              </div>
              <div class="card-body">
                <p class="mb-3"><strong>Güvenli Ödeme</strong> ile paranız güvende! Ödeme, ürünün teslim edilmesi ve onaylanması sonrasında hesabınıza aktarılır.</p>
                <div class="d-flex align-items-center mb-2">
                  <div class="rounded-circle flex-shrink-0 d-flex align-items-center justify-content-center" style="width:36px;height:36px;background:#e6f0f9;">
                    <i class="fas fa-check text-primary"></i>
                  </div>
                  <div class="ms-3 small">Alıcı ödemesini yapmıştır ve sizin için <strong>bloke</strong> edilmiştir</div>
                </div>
                <div class="d-flex align-items-center mb-2">
                  <div class="rounded-circle flex-shrink-0 d-flex align-items-center justify-content-center" style="width:36px;height:36px;background:#e6f0f9;">
                    <i class="fas fa-check text-primary"></i>
                  </div>
                  <div class="ms-3 small">Kargo tesliminden sonra ödemeyi alabilirsiniz</div>
                </div>
                <div class="d-flex align-items-center">
                  <div class="rounded-circle flex-shrink-0 d-flex align-items-center justify-content-center" style="width:36px;height:36px;background:#e6f0f9;">
                    <i class="fas fa-check text-primary"></i>
                  </div>
                  <div class="ms-3 small">Komisyon oranı yalnızca %2</div>
                </div>
              </div>
            </div>

            <div class="card mt-4">
              <div class="card-header d-flex align-items-center">
                <i class="fas fa-list me-2"></i> Diğer Kargo Firmaları
              </div>
              <div class="card-body">
                <div class="list-group">
                  <?php foreach ($kargo_sirketleri as $sirket): ?>
                    <div class="list-group-item d-flex align-items-center">
                      <?php if (!empty($sirket['logo_url'])): ?>
                        <img src="<?= htmlspecialchars($sirket['logo_url']) ?>" class="cargo-logo" alt="<?= htmlspecialchars($sirket['sirket_adi']) ?>">
                      <?php endif; ?>
                      <span><?= htmlspecialchars($sirket['sirket_adi']) ?></span>
                    </div>
                  <?php endforeach; ?>
                </div>
              </div>
            </div>
          </div>
        </div>
      <?php endif; ?>
    </div>
  </main>

  <!-- Mobile Bottom Navigation 
    <nav class="mobile-bottom-nav d-md-none">
        <a href="#" class="nav-item active">
            <div class="nav-icon"><i class="fas fa-home"></i></div>
            <span>Ana Sayfa</span>
        </a>
        <a href="#" class="nav-item">
            <div class="nav-icon"><i class="fas fa-search"></i></div>
            <span>Ara</span>
        </a>
        <a href="#" class="nav-item">
            <div class="nav-icon"><i class="fas fa-shopping-bag"></i></div>
            <span>Siparişlerim</span>
        </a>
        <a href="#" class="nav-item">
            <div class="nav-icon"><i class="fas fa-user"></i></div>
            <span>Profil</span>
        </a>
    </nav>-->

  <footer class="footer py-4 bg-white mt-4 border-top">
    <div class="container text-center text-muted">© 2000-<?= date('Y') ?> sahibinden.com</div>
  </footer>

  <script src="https://cdnjs.cloudflare.com/ajax/libs/bootstrap/5.3.3/js/bootstrap.bundle.min.js"></script>
</body>

</html>
