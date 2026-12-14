<?php
require 'conn.php';
if (!isset($_SESSION['username'])) {
    header('Location: index.php');
    exit();
}
// Sadece admin rolü ana panele girebilir
if (empty($_SESSION['is_admin']) || ($_SESSION['role'] ?? '') !== 'admin') {
    session_destroy();
    header('Location: index.php');
    exit();
}
$username = $_SESSION['username'];
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Admin Panel</title>

    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/toastr@2.1.4/build/toastr.min.css" rel="stylesheet">
    <link href="https://cdn.datatables.net/1.13.6/css/dataTables.bootstrap4.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">

    <style>
        :root {
            --sidebar-width: 260px;
            --sidebar-bg: #0f0f1a;
            --sidebar-border: rgba(255,255,255,0.06);
            --accent: #6366f1;
            --accent-light: rgba(99,102,241,0.12);
            --accent-glow: rgba(99,102,241,0.3);
            --topbar-h: 64px;
            --text-primary: #f1f5f9;
            --text-muted: rgba(255,255,255,0.4);
            --body-bg: #f8f9fc;
            --card-radius: 14px;
        }

        * { box-sizing: border-box; }

        body {
            font-family: 'Inter', sans-serif;
            background: var(--body-bg);
            margin: 0;
            overflow-x: hidden;
        }

        /* ── SIDEBAR ── */
        #sidebar {
            position: fixed;
            top: 0; left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: var(--sidebar-bg);
            border-right: 1px solid var(--sidebar-border);
            display: flex;
            flex-direction: column;
            z-index: 1000;
            transition: transform 0.3s ease;
            overflow-y: auto;
            overflow-x: hidden;
        }
        #sidebar::-webkit-scrollbar { width: 4px; }
        #sidebar::-webkit-scrollbar-track { background: transparent; }
        #sidebar::-webkit-scrollbar-thumb { background: rgba(255,255,255,0.1); border-radius: 4px; }

        .sidebar-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 24px 20px 20px;
            border-bottom: 1px solid var(--sidebar-border);
            text-decoration: none;
        }
        .sidebar-brand-icon {
            width: 40px; height: 40px;
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 18px; color: white;
            flex-shrink: 0;
            box-shadow: 0 4px 12px var(--accent-glow);
        }
        .sidebar-brand-text {
            font-size: 16px;
            font-weight: 700;
            color: var(--text-primary);
            letter-spacing: -0.3px;
        }
        .sidebar-brand-text span {
            display: block;
            font-size: 10px;
            font-weight: 400;
            color: var(--text-muted);
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        .sidebar-section {
            padding: 20px 12px 8px;
        }
        .sidebar-section-label {
            font-size: 10px;
            font-weight: 600;
            color: var(--text-muted);
            text-transform: uppercase;
            letter-spacing: 1.2px;
            padding: 0 8px;
            margin-bottom: 6px;
        }

        .nav-item-link {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 10px;
            color: rgba(255,255,255,0.55);
            text-decoration: none;
            font-size: 13.5px;
            font-weight: 500;
            transition: all 0.15s;
            margin-bottom: 2px;
            cursor: pointer;
            border: none;
            background: none;
            width: 100%;
            text-align: left;
        }
        .nav-item-link i {
            width: 18px;
            text-align: center;
            font-size: 14px;
            flex-shrink: 0;
        }
        .nav-item-link:hover {
            background: rgba(255,255,255,0.06);
            color: var(--text-primary);
            text-decoration: none;
        }
        .nav-item-link.active {
            background: var(--accent-light);
            color: #a5b4fc;
        }
        .nav-item-link.active i { color: var(--accent); }

        .nav-collapse-toggle .chevron {
            margin-left: auto;
            font-size: 11px;
            transition: transform 0.2s;
        }
        .nav-collapse-toggle.open .chevron { transform: rotate(90deg); }

        .nav-sub {
            display: none;
            padding-left: 12px;
            margin-bottom: 4px;
        }
        .nav-sub.open { display: block; }
        .nav-sub a {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 8px 12px;
            border-radius: 8px;
            color: rgba(255,255,255,0.45);
            font-size: 13px;
            text-decoration: none;
            transition: all 0.15s;
            margin-bottom: 1px;
            border-left: 2px solid transparent;
        }
        .nav-sub a i {
            width: 16px;
            text-align: center;
            font-size: 13px;
            flex-shrink: 0;
        }
        .nav-sub a:hover {
            color: var(--text-primary);
            background: rgba(255,255,255,0.05);
            border-left-color: rgba(99,102,241,0.4);
            text-decoration: none;
        }
        .nav-sub a.active {
            color: #a5b4fc;
            background: var(--accent-light);
            border-left-color: var(--accent);
        }

        .sidebar-footer {
            margin-top: auto;
            padding: 16px 12px;
            border-top: 1px solid var(--sidebar-border);
        }
        .sidebar-user {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 12px;
            border-radius: 10px;
            background: rgba(255,255,255,0.04);
        }
        .sidebar-user-avatar {
            width: 34px; height: 34px;
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            border-radius: 10px;
            display: flex; align-items: center; justify-content: center;
            font-size: 14px; color: white; font-weight: 600;
            flex-shrink: 0;
        }
        .sidebar-user-name {
            font-size: 13px;
            font-weight: 600;
            color: var(--text-primary);
        }
        .sidebar-user-role {
            font-size: 11px;
            color: var(--text-muted);
        }
        .sidebar-user-logout {
            margin-left: auto;
            color: rgba(255,255,255,0.3);
            font-size: 14px;
            cursor: pointer;
            transition: color 0.15s;
            text-decoration: none;
        }
        .sidebar-user-logout:hover { color: #f87171; }

        /* ── TOPBAR ── */
        #topbar {
            position: fixed;
            top: 0;
            left: var(--sidebar-width);
            right: 0;
            height: var(--topbar-h);
            background: rgba(248,249,252,0.9);
            backdrop-filter: blur(12px);
            border-bottom: 1px solid #e8eaf0;
            display: flex;
            align-items: center;
            padding: 0 28px;
            z-index: 900;
            gap: 12px;
        }

        #sidebarToggle {
            display: none;
            background: none;
            border: none;
            font-size: 18px;
            color: #64748b;
            cursor: pointer;
            padding: 6px;
            border-radius: 8px;
        }
        #sidebarToggle:hover { background: #f1f5f9; }

        .topbar-title {
            font-size: 16px;
            font-weight: 600;
            color: #1e293b;
        }

        .topbar-right {
            margin-left: auto;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .topbar-btn {
            width: 38px; height: 38px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            background: white;
            display: flex; align-items: center; justify-content: center;
            color: #64748b;
            font-size: 14px;
            cursor: pointer;
            transition: all 0.15s;
            text-decoration: none;
        }
        .topbar-btn:hover { background: #f8fafc; border-color: #cbd5e1; color: #334155; }

        .topbar-user {
            display: flex;
            align-items: center;
            gap: 8px;
            padding: 6px 12px 6px 6px;
            border-radius: 10px;
            border: 1px solid #e2e8f0;
            background: white;
            cursor: pointer;
            transition: all 0.15s;
        }
        .topbar-user:hover { border-color: #cbd5e1; }
        .topbar-user-avatar {
            width: 28px; height: 28px;
            background: linear-gradient(135deg, #6366f1, #8b5cf6);
            border-radius: 8px;
            display: flex; align-items: center; justify-content: center;
            font-size: 12px; color: white; font-weight: 600;
        }
        .topbar-user-name {
            font-size: 13px;
            font-weight: 500;
            color: #334155;
        }

        /* ── MAIN CONTENT ── */
        #main-content {
            margin-left: var(--sidebar-width);
            padding-top: var(--topbar-h);
            min-height: 100vh;
        }
        .page-content {
            padding: 28px;
        }

        /* ── CARDS ── */
        .card {
            border: none;
            border-radius: var(--card-radius);
            box-shadow: 0 1px 3px rgba(0,0,0,0.06), 0 4px 16px rgba(0,0,0,0.04);
        }
        .card-header {
            background: white;
            border-bottom: 1px solid #f1f5f9;
            border-radius: var(--card-radius) var(--card-radius) 0 0 !important;
            padding: 16px 20px;
            font-weight: 600;
            font-size: 14px;
            color: #1e293b;
        }
        .card-body { padding: 20px; }

        /* ── STAT CARDS ── */
        .stat-card {
            background: white;
            border-radius: var(--card-radius);
            padding: 20px;
            box-shadow: 0 1px 3px rgba(0,0,0,0.06), 0 4px 16px rgba(0,0,0,0.04);
            display: flex;
            align-items: center;
            gap: 16px;
        }
        .stat-icon {
            width: 48px; height: 48px;
            border-radius: 12px;
            display: flex; align-items: center; justify-content: center;
            font-size: 20px;
            flex-shrink: 0;
        }
        .stat-icon.purple { background: rgba(99,102,241,0.1); color: #6366f1; }
        .stat-icon.green  { background: rgba(16,185,129,0.1); color: #10b981; }
        .stat-icon.orange { background: rgba(245,158,11,0.1); color: #f59e0b; }
        .stat-icon.red    { background: rgba(239,68,68,0.1);  color: #ef4444; }
        .stat-icon.blue   { background: rgba(59,130,246,0.1); color: #3b82f6; }
        .stat-value { font-size: 24px; font-weight: 700; color: #1e293b; line-height: 1; }
        .stat-label { font-size: 12px; color: #94a3b8; margin-top: 4px; font-weight: 500; }

        /* ── TABLES ── */
        .table { font-size: 13.5px; }
        .table thead th {
            background: #f8fafc;
            border-bottom: 1px solid #e2e8f0;
            color: #64748b;
            font-weight: 600;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 12px 16px;
            white-space: nowrap;
        }
        .table tbody td {
            padding: 12px 16px;
            border-bottom: 1px solid #f1f5f9;
            color: #334155;
            vertical-align: middle;
        }
        .table tbody tr:hover td { background: #fafbff; }
        .table tbody tr:last-child td { border-bottom: none; }

        /* ── BADGES ── */
        .badge-modern {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 10px;
            border-radius: 20px;
            font-size: 11.5px;
            font-weight: 600;
        }
        .badge-success { background: #dcfce7; color: #16a34a; }
        .badge-warning { background: #fef9c3; color: #ca8a04; }
        .badge-danger  { background: #fee2e2; color: #dc2626; }
        .badge-info    { background: #dbeafe; color: #2563eb; }
        .badge-gray    { background: #f1f5f9; color: #64748b; }

        /* ── BUTTONS ── */
        .btn { border-radius: 8px; font-size: 13px; font-weight: 500; font-family: 'Inter', sans-serif; }
        .btn-primary { background: #6366f1; border-color: #6366f1; }
        .btn-primary:hover { background: #4f46e5; border-color: #4f46e5; }
        .btn-sm { padding: 5px 12px; font-size: 12px; }

        /* ── FORMS ── */
        .form-control, .form-select {
            border-radius: 8px;
            border-color: #e2e8f0;
            font-size: 13.5px;
            font-family: 'Inter', sans-serif;
        }
        .form-control:focus { border-color: #6366f1; box-shadow: 0 0 0 3px rgba(99,102,241,0.1); }
        label { font-size: 13px; font-weight: 500; color: #374151; }

        /* ── OVERLAY ── */
        #sidebar-overlay {
            display: none;
            position: fixed;
            inset: 0;
            background: rgba(0,0,0,0.5);
            z-index: 999;
        }

        /* ── RESPONSIVE ── */
        @media (max-width: 768px) {
            #sidebar {
                transform: translateX(-100%);
            }
            #sidebar.open {
                transform: translateX(0);
            }
            #sidebar-overlay.open { display: block; }
            #topbar { left: 0; }
            #main-content { margin-left: 0; }
            #sidebarToggle { display: flex; }
            .page-content { padding: 16px; }
        }
    </style>

    <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/toastr@2.1.4/toastr.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/jquery.dataTables.min.js"></script>
    <script src="https://cdn.datatables.net/1.13.6/js/dataTables.bootstrap4.min.js"></script>
</head>
<body>

<div id="sidebar-overlay"></div>

<?php
// Hangi menü grubu açık olacak
$urunPages   = ['addbun.php', 'duzenleaddfunc.php'];
$mailPages   = ['mailGonder.php'];
$ayarPages   = ['telegram_ayar.php'];
// csv_set sayfaları bu header'ı kullanmıyor ama CSV linki için kontrol
$isCsvPage   = strpos($_SERVER['PHP_SELF'], 'csv_set') !== false;
?>

<!-- SIDEBAR -->
<nav id="sidebar">
    <a class="sidebar-brand" href="dashboard.php">
        <div class="sidebar-brand-icon"><i class="fas fa-shield-halved"></i></div>
        <div class="sidebar-brand-text">
            Admin Panel
            <span>shbndn yönetim</span>
        </div>
    </a>

    <div class="sidebar-section">
        <div class="sidebar-section-label">Genel</div>
        <a href="dashboard.php" class="nav-item-link <?= $current_page === 'dashboard.php' ? 'active' : '' ?>">
            <i class="fas fa-gauge-high"></i> Dashboard
        </a>
    </div>

    <div class="sidebar-section">
        <div class="sidebar-section-label">İşlemler</div>

        <!-- Ürün İşlemleri -->
        <div class="nav-item-link nav-collapse-toggle <?= in_array($current_page, $urunPages) ? 'open' : '' ?>"
             onclick="toggleNav(this, 'nav-urun')">
            <i class="fas fa-box-open"></i> Ürün İşlemleri
            <i class="fas fa-chevron-right chevron"></i>
        </div>
        <div class="nav-sub <?= in_array($current_page, $urunPages) ? 'open' : '' ?>" id="nav-urun">
            <a href="addbun.php" class="<?= $current_page === 'addbun.php' ? 'active' : '' ?>">
                <i class="fas fa-list"></i> İlan Yönetimi
            </a>
        </div>

        <!-- Mail İşlemleri -->
        <div class="nav-item-link nav-collapse-toggle <?= in_array($current_page, $mailPages) ? 'open' : '' ?>"
             onclick="toggleNav(this, 'nav-mail')">
            <i class="fas fa-envelope"></i> Mail İşlemleri
            <i class="fas fa-chevron-right chevron"></i>
        </div>
        <div class="nav-sub <?= in_array($current_page, $mailPages) ? 'open' : '' ?>" id="nav-mail">
            <a href="mailGonder.php" class="<?= $current_page === 'mailGonder.php' ? 'active' : '' ?>">
                <i class="fas fa-paper-plane"></i> Mail Gönder
            </a>
        </div>

        <!-- CSV Yöneticisi -->
        <a href="./csv_set/dashboard.php" class="nav-item-link <?= $isCsvPage ? 'active' : '' ?>">
            <i class="fas fa-file-csv"></i> CSV Yöneticisi
        </a>
        <!-- Ayarlar -->
        <div class="nav-item-link nav-collapse-toggle <?= in_array($current_page, $ayarPages) ? 'open' : '' ?>"
             onclick="toggleNav(this, 'nav-ayarlar')">
            <i class="fas fa-gear"></i> Ayarlar
            <i class="fas fa-chevron-right chevron"></i>
        </div>
        <div class="nav-sub <?= in_array($current_page, $ayarPages) ? 'open' : '' ?>" id="nav-ayarlar">
            <a href="telegram_ayar.php" class="<?= $current_page === 'telegram_ayar.php' ? 'active' : '' ?>">
                <i class="fab fa-telegram" style="color:#229ED9;"></i> Telegram Ayarları
            </a>
            <a href="./csv_set/admin_csv.php">
                <i class="fas fa-users-cog"></i> Kullanıcı Yönetimi
            </a>
        </div>
    </div>

    <div class="sidebar-footer">
        <div class="sidebar-user">
            <div class="sidebar-user-avatar"><?= strtoupper(substr($username, 0, 1)) ?></div>
            <div>
                <div class="sidebar-user-name"><?= htmlspecialchars($username) ?></div>
                <div class="sidebar-user-role">Yönetici</div>
            </div>
            <a href="#" class="sidebar-user-logout" data-toggle="modal" data-target="#logoutModal" title="Çıkış Yap">
                <i class="fas fa-arrow-right-from-bracket"></i>
            </a>
        </div>
    </div>
</nav>

<!-- TOPBAR -->
<div id="topbar">
    <button id="sidebarToggle" onclick="toggleSidebar()">
        <i class="fas fa-bars"></i>
    </button>
    <span class="topbar-title">
        <?php
        $titles = [
            'dashboard.php'      => 'Dashboard',
            'addbun.php'         => 'İlan Yönetimi',
            'mailGonder.php'     => 'Mail Gönder',
            'telegram_ayar.php'  => 'Telegram Ayarları',
            'admin_csv.php'      => 'Kullanıcı Yönetimi',
        ];
        echo $titles[$current_page] ?? 'Admin Panel';
        ?>
    </span>
    <div class="topbar-right">
        <a href="dashboard.php" class="topbar-btn" title="Ana Sayfa"><i class="fas fa-house"></i></a>
        <a href="#" class="topbar-btn" data-toggle="modal" data-target="#logoutModal" title="Çıkış Yap">
            <i class="fas fa-arrow-right-from-bracket"></i>
        </a>
        <div class="topbar-user" onclick="$('#changePassModal').modal('show')" style="cursor:pointer;" title="Şifre Değiştir">
            <div class="topbar-user-avatar"><?= strtoupper(substr($username, 0, 1)) ?></div>
            <span class="topbar-user-name"><?= htmlspecialchars($username) ?></span>
            <i class="fas fa-key" style="font-size:11px;color:#94a3b8;margin-left:4px;"></i>
        </div>
    </div>
</div>

<!-- MAIN -->
<div id="main-content">
<div class="page-content">

<script>
function toggleNav(el, id) {
    el.classList.toggle('open');
    document.getElementById(id).classList.toggle('open');
}
function toggleSidebar() {
    document.getElementById('sidebar').classList.toggle('open');
    document.getElementById('sidebar-overlay').classList.toggle('open');
}
document.getElementById('sidebar-overlay').addEventListener('click', function() {
    document.getElementById('sidebar').classList.remove('open');
    this.classList.remove('open');
});
</script>
