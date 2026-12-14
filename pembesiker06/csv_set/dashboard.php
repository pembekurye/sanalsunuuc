<?php
include('../conn.php');

// Giriş kontrolü
if (!isset($_SESSION['user_id']) && !isset($_SESSION['username'])) {
    header("Location: login.php"); exit;
}

// Ana admin session'ı varsa (user_id yok ama username var) — users_csv'den user_id bul
if (!isset($_SESSION['user_id']) && isset($_SESSION['username'])) {
    $stmt = $conn->prepare("SELECT id, role FROM users_csv WHERE username = ?");
    $stmt->execute([$_SESSION['username']]);
    $u = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($u) {
        $_SESSION['user_id'] = $u['id'];
        $_SESSION['role']    = $u['role'];
    } else {
        header("Location: login.php"); exit;
    }
}

$user_id = $_SESSION['user_id'];
$stmt = $conn->prepare("SELECT * FROM user_data_csv WHERE user_id = ?");
$stmt->execute([$user_id]);
$dataRows = $stmt->fetchAll();
$username = $_SESSION['username'];
$role     = $_SESSION['role'] ?? 'user';
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="UTF-8"/>
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no"/>
<title>CSV Yönetimi</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
<style>
:root{
  --sw:260px;--sbg:#0f0f1a;--sborder:rgba(255,255,255,.06);
  --accent:#6366f1;--alight:rgba(99,102,241,.12);--aglow:rgba(99,102,241,.3);
  --th:64px;--tp:#f1f5f9;--tm:rgba(255,255,255,.4);--bbg:#f8f9fc;--cr:14px;
  --border:#e2e8f0;--danger:#ef4444;--success:#10b981;
  --wa:#25D366;--wad:#128C7E;
}
*{box-sizing:border-box;margin:0;padding:0;}
body{font-family:'Inter',sans-serif;background:var(--bbg);color:#334155;overflow-x:hidden;}

/* SIDEBAR */
#sidebar{position:fixed;top:0;left:0;width:var(--sw);height:100vh;background:var(--sbg);border-right:1px solid var(--sborder);display:flex;flex-direction:column;z-index:1000;transition:transform .3s;overflow-y:auto;}
#sidebar::-webkit-scrollbar{width:4px;}
#sidebar::-webkit-scrollbar-thumb{background:rgba(255,255,255,.1);border-radius:4px;}
.sb-brand{display:flex;align-items:center;gap:12px;padding:24px 20px 20px;border-bottom:1px solid var(--sborder);text-decoration:none;}
.sb-icon{width:40px;height:40px;background:linear-gradient(135deg,#6366f1,#8b5cf6);border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:18px;color:#fff;flex-shrink:0;box-shadow:0 4px 12px var(--aglow);}
.sb-title{font-size:16px;font-weight:700;color:var(--tp);}
.sb-title span{display:block;font-size:10px;font-weight:400;color:var(--tm);letter-spacing:1px;text-transform:uppercase;}
.sb-sec{padding:20px 12px 8px;}
.sb-lbl{font-size:10px;font-weight:600;color:var(--tm);text-transform:uppercase;letter-spacing:1.2px;padding:0 8px;margin-bottom:6px;}
.nav-link2{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;color:rgba(255,255,255,.55);text-decoration:none;font-size:13.5px;font-weight:500;transition:all .15s;margin-bottom:2px;}
.nav-link2 i{width:18px;text-align:center;font-size:14px;}
.nav-link2:hover{background:rgba(255,255,255,.06);color:var(--tp);text-decoration:none;}
.nav-link2.active{background:var(--alight);color:#a5b4fc;}
.nav-link2.active i{color:var(--accent);}
.sb-foot{margin-top:auto;padding:16px 12px;border-top:1px solid var(--sborder);}
.sb-user{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;background:rgba(255,255,255,.04);}
.sb-av{width:34px;height:34px;background:linear-gradient(135deg,#6366f1,#8b5cf6);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:14px;color:#fff;font-weight:600;flex-shrink:0;}
.sb-uname{font-size:13px;font-weight:600;color:var(--tp);}
.sb-urole{font-size:11px;color:var(--tm);}
.sb-logout{margin-left:auto;color:rgba(255,255,255,.3);font-size:14px;text-decoration:none;transition:color .15s;}
.sb-logout:hover{color:#f87171;}

/* TOPBAR */
#topbar{position:fixed;top:0;left:var(--sw);right:0;height:var(--th);background:rgba(248,249,252,.95);backdrop-filter:blur(12px);border-bottom:1px solid #e8eaf0;display:flex;align-items:center;padding:0 28px;z-index:900;gap:12px;}
#sbToggle{display:none;background:none;border:none;font-size:18px;color:#64748b;cursor:pointer;padding:6px;border-radius:8px;}
.tb-title{font-size:16px;font-weight:600;color:#1e293b;}
.tb-right{margin-left:auto;display:flex;align-items:center;gap:8px;}
.tb-btn{width:38px;height:38px;border-radius:10px;border:1px solid var(--border);background:#fff;display:flex;align-items:center;justify-content:center;color:#64748b;font-size:14px;cursor:pointer;text-decoration:none;transition:all .15s;}
.tb-btn:hover{background:#f8fafc;color:#334155;}
.tb-user{display:flex;align-items:center;gap:8px;padding:6px 12px 6px 6px;border-radius:10px;border:1px solid var(--border);background:#fff;}
.tb-uav{width:28px;height:28px;background:linear-gradient(135deg,#6366f1,#8b5cf6);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:12px;color:#fff;font-weight:600;}

/* MAIN */
#main{margin-left:var(--sw);padding-top:var(--th);min-height:100vh;}
.pg{padding:28px;}

/* CARD */
.card{border:none;border-radius:var(--cr);box-shadow:0 1px 3px rgba(0,0,0,.06),0 4px 16px rgba(0,0,0,.04);background:#fff;margin-bottom:24px;}
.card-header{background:#fff;border-bottom:1px solid #f1f5f9;border-radius:var(--cr) var(--cr) 0 0!important;padding:16px 20px;font-weight:600;font-size:14px;color:#1e293b;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;}
.card-body{padding:20px;}

/* TABLE */
.tbl-wrap{overflow-x:auto;border-radius:10px;border:1px solid var(--border);}
table{width:100%;border-collapse:collapse;min-width:700px;}
th{background:#f8fafc;padding:11px 14px;font-weight:600;color:#64748b;font-size:11px;text-transform:uppercase;letter-spacing:.5px;border-bottom:2px solid var(--border);white-space:nowrap;}
td{padding:11px 14px;border-bottom:1px solid #f1f5f9;vertical-align:middle;font-size:13px;color:#334155;}
tr:last-child td{border-bottom:none;}
tr:hover td{background:#fafbff;}
tr.marked td{background:#f0fdf4;}

/* BTNS */
.btn{border-radius:8px;font-size:13px;font-weight:500;font-family:'Inter',sans-serif;display:inline-flex;align-items:center;gap:6px;cursor:pointer;transition:all .15s;text-decoration:none;border:1px solid transparent;padding:7px 14px;}
.btn-primary{background:#6366f1;border-color:#6366f1;color:#fff;}
.btn-primary:hover{background:#4f46e5;color:#fff;}
.btn-danger{background:#ef4444;border-color:#ef4444;color:#fff;}
.btn-danger:hover{background:#dc2626;color:#fff;}
.btn-secondary{background:#f1f5f9;border-color:var(--border);color:#64748b;}
.btn-success{background:#10b981;border-color:#10b981;color:#fff;}
.btn-sm{padding:5px 10px;font-size:12px;}

/* WHATSAPP */
.wa-btn{display:inline-flex;align-items:center;gap:6px;padding:7px 14px;background:linear-gradient(135deg,var(--wa),var(--wad));border:none;border-radius:20px;color:#fff;font-size:12px;font-weight:600;cursor:pointer;box-shadow:0 3px 8px rgba(37,211,102,.25);white-space:nowrap;}
.wa-btn.sent{background:linear-gradient(135deg,#94a3b8,#64748b);box-shadow:none;opacity:.7;pointer-events:none;}

/* ACTION */
.ab{padding:6px 11px;border-radius:7px;font-size:12px;font-weight:500;background:#f1f5f9;border:1px solid var(--border);color:#334155;cursor:pointer;display:inline-flex;align-items:center;gap:4px;transition:all .15s;}
.ab.success{background:#dcfce7;border-color:#86efac;color:#16a34a;}
.ab.danger{background:#fee2e2;border-color:#fca5a5;color:#dc2626;}

/* CHIP */
.chip{display:inline-flex;align-items:center;padding:3px 10px;background:#f1f5f9;border:1px solid var(--border);border-radius:20px;font-size:12px;color:#64748b;white-space:nowrap;}

/* IMG */
.prod-img{width:46px;height:38px;object-fit:cover;border-radius:6px;border:1px solid var(--border);}

/* DROP ZONE */
.drop-zone{padding:28px 20px;border:2px dashed rgba(99,102,241,.3);border-radius:12px;text-align:center;cursor:pointer;transition:all .3s;background:rgba(99,102,241,.03);margin-bottom:20px;}
.drop-zone:hover{border-color:#6366f1;background:rgba(99,102,241,.06);}
.drop-zone .icon{font-size:36px;margin-bottom:8px;display:block;}
.drop-zone h3{font-size:15px;font-weight:600;color:#1e293b;margin-bottom:4px;}
.drop-zone p{color:#94a3b8;font-size:13px;}
.file-input{display:none;}

/* SEARCH */
.search-box{display:flex;align-items:center;gap:8px;padding:10px 14px;background:#fff;border:1px solid var(--border);border-radius:8px;flex:1;}
.search-box input{flex:1;background:transparent;border:none;color:#334155;font-size:14px;outline:none;font-family:'Inter',sans-serif;}
.search-box input::placeholder{color:#94a3b8;}
.row-count{color:#64748b;font-size:13px;background:#f1f5f9;padding:8px 14px;border-radius:20px;white-space:nowrap;}

/* MODAL */
.mo{position:fixed;inset:0;background:rgba(0,0,0,.5);backdrop-filter:blur(4px);display:none;align-items:center;justify-content:center;z-index:2000;padding:20px;}
.mo.active{display:flex;}
.mo-box{background:#fff;border-radius:14px;width:100%;max-width:480px;max-height:90vh;overflow-y:auto;box-shadow:0 20px 60px rgba(0,0,0,.2);}
.mo-head{padding:18px 20px;border-bottom:1px solid #f1f5f9;position:sticky;top:0;background:#fff;z-index:10;}
.mo-head h3{font-size:16px;font-weight:700;color:#1e293b;margin:0;}
.mo-head p{font-size:12px;color:#94a3b8;margin:4px 0 0;}
.mo-body{padding:20px;}
.mo-foot{padding:14px 20px;border-top:1px solid #f1f5f9;display:flex;gap:8px;justify-content:flex-end;background:#fff;position:sticky;bottom:0;}

/* FORM */
.fg{margin-bottom:14px;}
.fg label{display:block;margin-bottom:5px;color:#374151;font-size:13px;font-weight:500;}
.fg input,.fg select{width:100%;padding:10px 14px;background:#fff;border:1px solid var(--border);border-radius:8px;color:#334155;font-size:13.5px;font-family:'Inter',sans-serif;transition:border-color .15s;}
.fg input:focus,.fg select:focus{outline:none;border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,.1);}

/* OVERLAY */
#sb-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,.5);z-index:999;}
@media(max-width:768px){
  #sidebar{transform:translateX(-100%);}
  #sidebar.open{transform:translateX(0);}
  #sb-overlay.open{display:block;}
  #topbar{left:0;}
  #main{margin-left:0;}
  #sbToggle{display:flex;}
  .pg{padding:16px;}
}
</style>
<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>

<div id="sb-overlay" onclick="closeSB()"></div>

<!-- SIDEBAR -->
<nav id="sidebar">
  <a class="sb-brand" href="../dashboard.php">
    <div class="sb-icon"><i class="fas fa-shield-halved"></i></div>
    <div class="sb-title">Admin Panel <span>shbndn yönetim</span></div>
  </a>
  <div class="sb-sec">
    <div class="sb-lbl">Genel</div>
    <?php if ($role === 'admin'): ?>
    <a href="../dashboard.php" class="nav-link2"><i class="fas fa-gauge-high"></i> Dashboard</a>
    <?php endif; ?>
  </div>
  <div class="sb-sec">
    <div class="sb-lbl">İşlemler</div>
    <?php if ($role === 'admin'): ?>
    <a href="../addbun.php" class="nav-link2"><i class="fas fa-box-open"></i> İlan Yönetimi</a>
    <a href="../mailGonder.php" class="nav-link2"><i class="fas fa-envelope"></i> Mail Gönder</a>
    <?php endif; ?>
    <a href="dashboard.php" class="nav-link2 active"><i class="fas fa-file-csv"></i> CSV Yöneticisi</a>
  </div>
  <div class="sb-foot">
    <div class="sb-user">
      <div class="sb-av"><?= strtoupper(substr($username,0,1)) ?></div>
      <div>
        <div class="sb-uname"><?= htmlspecialchars($username) ?></div>
        <div class="sb-urole"><?= $role === 'admin' ? 'Yönetici' : 'Kullanıcı' ?></div>
      </div>
      <a href="logout.php" class="sb-logout" title="Çıkış"><i class="fas fa-arrow-right-from-bracket"></i></a>
    </div>
  </div>
</nav>

<!-- TOPBAR -->
<div id="topbar">
  <button id="sbToggle" onclick="toggleSB()"><i class="fas fa-bars"></i></button>
  <span class="tb-title"><i class="fas fa-file-csv" style="color:#6366f1;margin-right:8px;"></i>CSV Yöneticisi</span>
  <div class="tb-right">
    <?php if ($role === 'admin'): ?>
    <a href="../dashboard.php" class="tb-btn" title="Ana Sayfa"><i class="fas fa-house"></i></a>
    <?php endif; ?>
    <div class="tb-user">
      <div class="tb-uav"><?= strtoupper(substr($username,0,1)) ?></div>
      <span style="font-size:13px;font-weight:500;color:#334155;"><?= htmlspecialchars($username) ?></span>
    </div>
  </div>
</div>

<!-- MAIN -->
<div id="main">
<div class="pg">

<!-- CSV KART -->
<div class="card">
  <div class="card-header">
    <span><i class="fas fa-file-csv" style="color:#6366f1;margin-right:8px;"></i>CSV Yöneticisi <small style="color:#94a3b8;font-weight:400;"><?= count($dataRows) ?> kayıt</small></span>
    <div style="display:flex;gap:8px;flex-wrap:wrap;">
      <?php if ($role === 'admin'): ?>
        <a href="admin_csv.php" class="btn btn-secondary btn-sm"><i class="fas fa-crown"></i> Admin</a>
      <?php endif; ?>
      <button class="btn btn-danger btn-sm" id="btnClear"><i class="fas fa-trash"></i> Temizle</button>
    </div>
  </div>
  <div class="card-body">

    <!-- DROP ZONE -->
    <div id="dropZone" class="drop-zone" tabindex="0">
      <div>
        <span class="icon">📂</span>
        <h3>CSV yüklemek için tıkla</h3>
        <p>veya sürükle bırak • .csv dosyası</p>
      </div>
      <input id="fileInput" class="file-input" type="file" accept=".csv,text/csv"/>
    </div>

    <!-- ARAMA -->
    <div style="display:flex;align-items:center;gap:10px;margin-bottom:16px;">
      <div class="search-box">
        <i class="fas fa-search" style="color:#94a3b8;"></i>
        <input id="filterInput" type="text" placeholder="İlan no, başlık, telefon, fiyat, sahibi...">
      </div>
      <div class="row-count" id="rowCount"><?= count($dataRows) ?> kayıt</div>
    </div>

    <!-- TABLO -->
    <div class="tbl-wrap">
      <table id="productTable">
        <thead>
          <tr>
            <th>İlan No</th><th>Resim</th><th>İlan Başlığı</th>
            <th>Telefon / WhatsApp</th><th>Fiyat</th><th>Sahibi</th><th>İşlemler</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($dataRows as $row):
            $phone_clean = preg_replace('/[^0-9]/', '', $row['phone'] ?? '');
            $short_title = mb_substr($row['title'] ?? '', 0, 40, 'UTF-8');
            $base_msg = "Merhaba, {$short_title} ilanınız için yazıyorum. Ürün hala satılık mı?";
            $images = explode(';', $row['images'] ?? '');
          ?>
          <tr data-row-id="<?= $row['id'] ?>">
            <td><span class="chip">#<?= htmlspecialchars($row['item_id'] ?: '—') ?></span></td>
            <td>
              <?php if (!empty($images[0])): ?>
                <img src="<?= htmlspecialchars($images[0]) ?>" class="prod-img" loading="lazy" alt="">
              <?php else: ?>
                <span class="chip"><i class="fas fa-image"></i></span>
              <?php endif; ?>
            </td>
            <td><?= htmlspecialchars(mb_substr($row['title'] ?: '—', 0, 35)) ?><?= mb_strlen($row['title'] ?? '') > 35 ? '…' : '' ?></td>
            <td>
              <?php if (!empty($row['phone'])): ?>
                <div style="display:flex;flex-direction:column;gap:6px;">
                  <span style="font-weight:600;font-size:13px;"><i class="fas fa-phone" style="color:#6366f1;margin-right:4px;"></i><?= htmlspecialchars($row['phone']) ?></span>
                  <a href="#" class="wa-btn"
                     data-phone="<?= $phone_clean ?>"
                     data-message="<?= htmlspecialchars($base_msg) ?>"
                     data-row-id="<?= $row['id'] ?>"
                     data-title="<?= htmlspecialchars(addslashes($row['title'] ?? '')) ?>">
                    <i class="fab fa-whatsapp"></i> WhatsApp
                  </a>
                </div>
              <?php else: ?>
                <span class="chip">Yok</span>
              <?php endif; ?>
            </td>
            <td>
              <?php if (!empty($row['price'])): ?>
                <span class="chip">₺<?= number_format($row['price'], 0, ',', '.') ?></span>
              <?php else: ?>
                <span class="chip">—</span>
              <?php endif; ?>
            </td>
            <td><?= htmlspecialchars(mb_substr($row['seller'] ?: '—', 0, 15)) ?></td>
            <td>
              <div style="display:flex;flex-wrap:wrap;gap:4px;">
                <?php if (!empty($row['url'])): ?>
                  <button class="ab" onclick="window.open('<?= htmlspecialchars($row['url']) ?>','_blank')"><i class="fas fa-link"></i> İlan</button>
                <?php endif; ?>
                <button class="ab success" onclick="openIlanModal(<?= $row['id'] ?>,'<?= htmlspecialchars($row['item_id']) ?>','<?= htmlspecialchars(addslashes($row['title'] ?? '')) ?>','<?= htmlspecialchars($row['price'] ?? '') ?>','<?= htmlspecialchars($images[0] ?? '') ?>')">
                  <i class="fas fa-plus"></i> İlan Ekle
                </button>
                <button class="ab danger" onclick="deleteItem(<?= $row['id'] ?>)"><i class="fas fa-trash"></i> Sil</button>
              </div>
            </td>
          </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>

  </div>
</div>

</div><!-- /pg -->
</div><!-- /main -->

<!-- İLAN EKLE MODAL -->
<div id="ilanModal" class="mo">
  <div class="mo-box">
    <div class="mo-head">
      <h3><i class="fas fa-plus" style="color:#6366f1;margin-right:6px;"></i>İlan Ekle</h3>
      <p id="moIlanAdi"></p>
    </div>
    <div class="mo-body">
      <input type="hidden" id="moItemId">
      <input type="hidden" id="moTitle">
      <input type="hidden" id="moGorsel">
      <div class="fg">
        <label>Teslimat Tipi</label>
        <div style="display:flex;gap:8px;">
          <label style="flex:1;margin:0;cursor:pointer;">
            <input type="radio" name="teslimat_tipi" id="tipiAdresli" value="adresli" checked onchange="teslimatTipiDegis()" style="width:auto;margin-right:6px;">
            <i class="fas fa-map-marker-alt" style="color:#6366f1;margin-right:4px;"></i>Adresli
          </label>
          <label style="flex:1;margin:0;cursor:pointer;">
            <input type="radio" name="teslimat_tipi" id="tipiKodlu" value="kodlu" onchange="teslimatTipiDegis()" style="width:auto;margin-right:6px;">
            <i class="fas fa-barcode" style="color:#10b981;margin-right:4px;"></i>Kodlu
          </label>
        </div>
      </div>
      <div class="fg">
        <label>Kayıtlı Alıcıdan Seç</label>
        <select id="aliciSec" onchange="aliciDoldur(this)">
          <option value="">— Seç veya manuel gir —</option>
          <?php
            try {
              $conn->exec("CREATE TABLE IF NOT EXISTS `alicilar` (`id` int(11) NOT NULL AUTO_INCREMENT,`ad_soyad` varchar(255) NOT NULL,`telefon` varchar(30) DEFAULT NULL,`teslim_kodu` varchar(255) DEFAULT NULL,`created_at` timestamp NOT NULL DEFAULT current_timestamp(),PRIMARY KEY (`id`)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
              foreach ($conn->query("SELECT * FROM alicilar ORDER BY ad_soyad ASC")->fetchAll(PDO::FETCH_ASSOC) as $al):
          ?>
          <option value="<?= $al['id'] ?>" data-ad="<?= htmlspecialchars($al['ad_soyad']) ?>" data-tel="<?= htmlspecialchars($al['telefon'] ?? '') ?>" data-kod="<?= htmlspecialchars($al['teslim_kodu'] ?? '') ?>">
            <?= htmlspecialchars($al['ad_soyad']) ?><?= $al['telefon'] ? ' — '.$al['telefon'] : '' ?>
          </option>
          <?php endforeach; } catch(Exception $e) {} ?>
        </select>
      </div>
      <!-- Alıcı seçilince kodları göster -->
      <div class="fg" id="kodSecWrap" style="display:none;">
        <label>Teslim Kodu Seç</label>
        <select id="kodSec" onchange="kodDoldur(this)">
          <option value="">— Kod seç —</option>
        </select>
      </div>
      <div class="fg">
        <label>Alıcı Adı Soyadı</label>
        <input type="text" id="moAlici" placeholder="Ahmet Yılmaz">
      </div>
      <div class="fg">
        <label>Telefon</label>
        <input type="tel" id="moTel" placeholder="05xxxxxxxxx">
      </div>
      <div class="fg">
        <label id="moAdresLabel">Kargo Adresi</label>
        <input type="text" id="moAdres" placeholder="Mahalle, Sokak, No...">
      </div>
      <div class="fg">
        <label>Ürün Fiyatı</label>
        <input type="number" id="moFiyat" placeholder="50000">
      </div>
      <div class="fg">
        <label>Kargo Şirketi</label>
        <select id="moKargoId" onchange="document.getElementById('moKargoAdi').value=this.options[this.selectedIndex].dataset.isim||''">
          <option value="">— Seçin —</option>
          <?php
            try {
              foreach ($conn->query("SELECT id, sirket_adi FROM kargo_sirketleri WHERE aktif=1 ORDER BY varsayilan DESC, sirket_adi ASC")->fetchAll(PDO::FETCH_ASSOC) as $ks):
          ?>
          <option value="<?= $ks['id'] ?>" data-isim="<?= htmlspecialchars($ks['sirket_adi']) ?>">
            <?= htmlspecialchars($ks['sirket_adi']) ?>
          </option>
          <?php endforeach; } catch(Exception $e) {} ?>
        </select>
      </div>
      <input type="hidden" id="moKargoAdi">
    </div>
    <div class="mo-foot">
      <button class="btn btn-secondary" onclick="closeModal('ilanModal')">İptal</button>
      <button class="btn btn-primary" onclick="sendToPanel()"><i class="fas fa-paper-plane"></i> Gönder</button>
    </div>
  </div>
</div>

<!-- MAİL MODAL -->
<div id="mailModal" class="mo">
  <div class="mo-box">
    <div class="mo-head">
      <h3><i class="fas fa-envelope" style="color:#6366f1;margin-right:6px;"></i>Mail Gönder</h3>
      <p id="mailIlanAdi"></p>
    </div>
    <div class="mo-body">
      <input type="hidden" id="mailIlanKodu">
      <div class="fg">
        <label>Alıcı Mail</label>
        <input type="email" id="mailAlici" placeholder="ornek@mail.com">
      </div>
      <div class="fg">
        <label>SMTP</label>
        <select id="mailSmtp">
          <option value="">— Seçin —</option>
          <?php foreach ($conn->query("SELECT id, baslik FROM smtp_ayarlar")->fetchAll(PDO::FETCH_ASSOC) as $s): ?>
          <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['baslik']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
      <div class="fg">
        <label>Şablon</label>
        <select id="mailSablon">
          <option value="">— Seçin —</option>
          <?php foreach ($conn->query("SELECT sablon_yolu, baslik FROM sablonlar")->fetchAll(PDO::FETCH_ASSOC) as $sb): ?>
          <option value="<?= htmlspecialchars($sb['sablon_yolu']) ?>"><?= htmlspecialchars($sb['baslik']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>
    </div>
    <div class="mo-foot">
      <button class="btn btn-secondary" onclick="closeModal('mailModal')">Atla</button>
      <button class="btn btn-primary" onclick="sendMail()"><i class="fas fa-paper-plane"></i> Gönder</button>
    </div>
  </div>
</div>

<script>
const USER_ID = <?= $user_id ?>;

// Sidebar
function toggleSB(){ document.getElementById('sidebar').classList.toggle('open'); document.getElementById('sb-overlay').classList.toggle('open'); }
function closeSB(){ document.getElementById('sidebar').classList.remove('open'); document.getElementById('sb-overlay').classList.remove('open'); }

// Modal
function closeModal(id){ document.getElementById(id).classList.remove('active'); }
document.querySelectorAll('.mo').forEach(m => m.addEventListener('click', function(e){ if(e.target===this) this.classList.remove('active'); }));

// İlan Ekle Modal
function openIlanModal(id, itemId, title, price, gorsel){
  document.getElementById('moItemId').value  = itemId;
  document.getElementById('moTitle').value   = title;
  document.getElementById('moIlanAdi').textContent = title;
  document.getElementById('moFiyat').value   = price || '';
  document.getElementById('moAlici').value   = '';
  document.getElementById('moTel').value     = '';
  document.getElementById('moAdres').value   = '';
  document.getElementById('aliciSec').value  = '';
  document.getElementById('moGorsel').value  = gorsel || '';
  document.getElementById('tipiAdresli').checked = true;
  teslimatTipiDegis();
  document.getElementById('ilanModal').classList.add('active');
}

function teslimatTipiDegis(){
  const kodlu = document.getElementById('tipiKodlu').checked;
  const lbl   = document.getElementById('moAdresLabel');
  const inp   = document.getElementById('moAdres');
  if(kodlu){
    lbl.textContent   = 'Teslim Kodu';
    inp.placeholder   = 'D15 412 365 37';
  } else {
    lbl.textContent   = 'Kargo Adresi';
    inp.placeholder   = 'Mahalle, Sokak, No...';
  }
}

function aliciDoldur(sel){
  const opt = sel.options[sel.selectedIndex];
  const kodWrap = document.getElementById('kodSecWrap');
  const kodSec  = document.getElementById('kodSec');
  if(!opt||!opt.value){
    kodWrap.style.display = 'none';
    return;
  }
  document.getElementById('moAlici').value = opt.dataset.ad  || '';
  document.getElementById('moTel').value   = opt.dataset.tel || '';

  // Kodları AJAX ile çek
  const fd = new FormData();
  fd.append('action','get_kodlar');
  fd.append('alici_id', opt.value);
  fetch('../alici_islem.php', { method:'POST', body:fd })
    .then(r=>r.json())
    .then(d => {
      kodSec.innerHTML = '<option value="">— Kod seç —</option>';
      if(d.success && d.kodlar && d.kodlar.length > 0){
        d.kodlar.forEach(k => {
          const o = document.createElement('option');
          o.value = k.kod;
          o.textContent = (k.etiket ? '['+k.etiket+'] ' : '') + k.kod;
          kodSec.appendChild(o);
        });
        kodWrap.style.display = 'block';
        // İlk kodu otomatik seç
        if(kodSec.options.length > 1){
          kodSec.selectedIndex = 1;
          kodDoldur(kodSec);
        }
      } else {
        // Eski teslim_kodu varsa kullan
        const kod = opt.dataset.kod || '';
        if(kod){
          document.getElementById('moAdres').value = kod;
          document.getElementById('tipiKodlu').checked = true;
          teslimatTipiDegis();
        }
        kodWrap.style.display = 'none';
      }
    });
}

function kodDoldur(sel){
  const kod = sel.value;
  if(!kod) return;
  document.getElementById('moAdres').value = kod;
  document.getElementById('tipiKodlu').checked = true;
  teslimatTipiDegis();
}

async function sendToPanel(){
  const itemId = document.getElementById('moItemId').value;
  const title  = document.getElementById('moTitle').value;
  const alici  = document.getElementById('moAlici').value.trim();
  const tel    = document.getElementById('moTel').value.trim();
  const adres  = document.getElementById('moAdres').value.trim();
  const fiyat  = document.getElementById('moFiyat').value.trim();
  const teslimatTipi = document.querySelector('input[name="teslimat_tipi"]:checked').value;
  if(!alici||!tel||!adres||!fiyat){ Swal.fire('Uyarı','Tüm alanları doldurun!','warning'); return; }
  const fd = new FormData();
  fd.append('item_id', itemId);
  fd.append('title', title);
  fd.append('kargo_alici_isim', alici);
  fd.append('kargo_numara_teslim', tel);
  fd.append('kargo_adres_teslim', adres);
  fd.append('urun_fiyati', fiyat);
  fd.append('teslimat_tipi', teslimatTipi);
  fd.append('ilan_gorseli', document.getElementById('moGorsel').value);
  fd.append('kargo_sirketi_id',  document.getElementById('moKargoId').value);
  fd.append('kargo_sirketi',     document.getElementById('moKargoAdi').value);
  try {
    const res  = await fetch('api.php?action=send_to_panel', { method:'POST', body:fd });
    const data = await res.json();
    if(data.success){
      closeModal('ilanModal');
      document.getElementById('mailIlanKodu').value = itemId;
      document.getElementById('mailIlanAdi').textContent = title;
      document.getElementById('mailAlici').value = '';
      document.getElementById('mailModal').classList.add('active');
    } else {
      Swal.fire('Hata', data.error || 'Bir hata oluştu', 'error');
    }
  } catch(e){ Swal.fire('Hata', e.message, 'error'); }
}

async function sendMail(){
  const alici  = document.getElementById('mailAlici').value.trim();
  const smtp   = document.getElementById('mailSmtp').value;
  const sablon = document.getElementById('mailSablon').value;
  const ilan   = document.getElementById('mailIlanKodu').value;
  if(!alici||!smtp||!sablon){ Swal.fire('Uyarı','Tüm alanları doldurun!','warning'); return; }
  const fd = new FormData();
  fd.append('alicimail', alici);
  fd.append('smtpSec', smtp);
  fd.append('sablonSec', sablon);
  fd.append('ilan_kodu_hidden', ilan);
  fd.append('ilan_url_hidden', window.location.protocol+'//'+window.location.hostname+'/urun/'+ilan);
  try {
    await fetch('../mailpart1.php', { method:'POST', body:fd });
    closeModal('mailModal');
    Swal.fire({icon:'success',title:'Mail gönderildi!',timer:1500,showConfirmButton:false});
  } catch(e){ Swal.fire('Hata', e.message, 'error'); }
}

async function deleteItem(id){
  const r = await Swal.fire({title:'Emin misin?',icon:'warning',showCancelButton:true,confirmButtonColor:'#ef4444',confirmButtonText:'Sil',cancelButtonText:'İptal'});
  if(!r.isConfirmed) return;
  const fd = new FormData(); fd.append('id',id);
  const res = await fetch('api.php?action=delete',{method:'POST',body:fd});
  const d = await res.json();
  if(d.success) location.reload(); else Swal.fire('Hata',d.error,'error');
}

// WhatsApp
document.querySelectorAll('.wa-btn').forEach(btn => {
  btn.addEventListener('click', function(e){
    e.preventDefault();
    if(this.classList.contains('sent')) return;
    let p = this.dataset.phone.replace(/[^0-9]/g,'');
    if(p.startsWith('0')) p = '90'+p.substring(1);
    else if(!p.startsWith('90')&&p.length===10) p = '90'+p;
    const msgs = [
      this.dataset.message,
      `Merhaba, ${this.dataset.title} duruyor mu?`,
      `Selam, ${this.dataset.title} hala satılık mı?`,
      `Merhabalar, ${this.dataset.title} için yazıyorum`,
    ];
    const msg = msgs[Math.floor(Math.random()*msgs.length)];
    window.open(`https://wa.me/${p}?text=${encodeURIComponent(msg)}`,'_blank');
    this.innerHTML = '<i class="fas fa-check"></i> Gönderildi';
    this.classList.add('sent');
    const row = document.querySelector(`tr[data-row-id="${this.dataset.rowId}"]`);
    if(row) row.classList.add('marked');
    const key = `marked_${USER_ID}`;
    let m = JSON.parse(localStorage.getItem(key)||'[]');
    if(!m.includes(this.dataset.rowId)){ m.push(this.dataset.rowId); localStorage.setItem(key,JSON.stringify(m)); }
  });
});

// İşaretli satırları yükle
(function(){
  const key = `marked_${USER_ID}`;
  const m = JSON.parse(localStorage.getItem(key)||'[]');
  m.forEach(id => {
    const row = document.querySelector(`tr[data-row-id="${id}"]`);
    if(row){ row.classList.add('marked'); const b=row.querySelector('.wa-btn'); if(b){b.innerHTML='<i class="fas fa-check"></i> Gönderildi';b.classList.add('sent');} }
  });
})();

// Filtreleme
document.getElementById('filterInput').addEventListener('input', function(){
  const q = this.value.toLowerCase();
  let n = 0;
  document.querySelectorAll('#productTable tbody tr').forEach(tr => {
    const show = tr.textContent.toLowerCase().includes(q);
    tr.style.display = show ? '' : 'none';
    if(show) n++;
  });
  document.getElementById('rowCount').textContent = n + ' kayıt';
});

// Drop Zone
const dropZone  = document.getElementById('dropZone');
const fileInput = document.getElementById('fileInput');

async function handleFiles(files){
  const file = files[0];
  if(!file||!file.name.endsWith('.csv')){ Swal.fire('Hata','CSV dosyası seç!','error'); return; }
  const reader = new FileReader();
  reader.onload = async e => {
    const fd = new FormData();
    fd.append('csv_data', e.target.result);
    fd.append('user_id', USER_ID);
    const res  = await fetch('api.php?action=upload',{method:'POST',body:fd});
    const data = await res.json();
    if(data.success){ Swal.fire({icon:'success',title:`${data.imported} kayıt yüklendi!`,timer:1500,showConfirmButton:false}).then(()=>location.reload()); }
    else Swal.fire('Hata', data.error, 'error');
  };
  reader.readAsText(file);
}

dropZone.addEventListener('dragover', e => { e.preventDefault(); dropZone.style.borderColor='#6366f1'; });
dropZone.addEventListener('dragleave', () => { dropZone.style.borderColor=''; });
dropZone.addEventListener('drop', e => { e.preventDefault(); dropZone.style.borderColor=''; if(e.dataTransfer?.files?.length) handleFiles(e.dataTransfer.files); });
dropZone.addEventListener('click', () => fileInput.click());
fileInput.addEventListener('change', e => handleFiles(e.target.files));

// Temizle
document.getElementById('btnClear').addEventListener('click', async () => {
  const r = await Swal.fire({title:'Tüm kayıtlar silinecek!',icon:'warning',showCancelButton:true,confirmButtonColor:'#ef4444',confirmButtonText:'Evet, temizle',cancelButtonText:'İptal'});
  if(!r.isConfirmed) return;
  const fd = new FormData(); fd.append('user_id', USER_ID);
  const res  = await fetch('api.php?action=clear',{method:'POST',body:fd});
  const data = await res.json();
  if(data.success){ localStorage.removeItem(`marked_${USER_ID}`); Swal.fire({icon:'success',title:`${data.deleted} kayıt silindi`,timer:1500,showConfirmButton:false}).then(()=>location.reload()); }
  else Swal.fire('Hata', data.error, 'error');
});
</script>
</body>
</html>
