<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once '../conn.php';

$isAdmin = (!empty($_SESSION['is_admin']) && $_SESSION['is_admin']) || (($_SESSION['role'] ?? '') === 'admin');
if (!isset($_SESSION['username'])) { header('Location: login.php'); exit; }
if (!$isAdmin) { header('Location: dashboard.php'); exit; }

$username = $_SESSION['username'];
$msg = ''; $msgType = 'success';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    switch ($action) {
        case 'add_user':
            $u = trim($_POST['username'] ?? ''); $p = trim($_POST['password'] ?? ''); $r = $_POST['role'] ?? 'user';
            if (!$u || !$p) { $msg = 'Kullanici adi ve sifre zorunlu.'; $msgType = 'danger'; break; }
            $chk = $conn->prepare("SELECT id FROM users_csv WHERE username=?"); $chk->execute([$u]);
            if ($chk->fetch()) { $msg = 'Bu kullanici adi zaten mevcut.'; $msgType = 'danger'; break; }
            $conn->prepare("INSERT INTO users_csv (username,password,role) VALUES (?,?,?)")->execute([$u, password_hash($p, PASSWORD_DEFAULT), $r]);
            $msg = 'Kullanici eklendi.'; break;
        case 'change_password':
            $id = intval($_POST['user_id'] ?? 0); $p = trim($_POST['new_password'] ?? '');
            if ($id && $p) { $conn->prepare("UPDATE users_csv SET password=? WHERE id=?")->execute([password_hash($p, PASSWORD_DEFAULT), $id]); $msg = 'Sifre guncellendi.'; }
            break;
        case 'change_role':
            $id = intval($_POST['user_id'] ?? 0); $r = $_POST['new_role'] ?? 'user';
            if ($id && in_array($r, ['admin','user'])) { $conn->prepare("UPDATE users_csv SET role=? WHERE id=?")->execute([$r, $id]); $msg = 'Rol guncellendi.'; }
            break;
        case 'delete_user':
            $id = intval($_POST['user_id'] ?? 0);
            if ($id) { $conn->prepare("DELETE FROM user_data_csv WHERE user_id=?")->execute([$id]); $conn->prepare("DELETE FROM users_csv WHERE id=?")->execute([$id]); $msg = 'Kullanici silindi.'; }
            break;
        case 'bulk_delete':
            $ids = array_filter(array_map('intval', $_POST['ids'] ?? []));
            if ($ids) { $ph = implode(',', array_fill(0, count($ids), '?')); $conn->prepare("DELETE FROM user_data_csv WHERE user_id IN ($ph)")->execute(array_values($ids)); $conn->prepare("DELETE FROM users_csv WHERE id IN ($ph)")->execute(array_values($ids)); $msg = count($ids).' kullanici silindi.'; }
            break;
        case 'clear_csv':
            $id = intval($_POST['user_id'] ?? 0);
            if ($id) { $stmt = $conn->prepare("DELETE FROM user_data_csv WHERE user_id=?"); $stmt->execute([$id]); $msg = $stmt->rowCount().' CSV kaydi temizlendi.'; }
            break;
    }
}

$users = $conn->query("SELECT u.*, (SELECT COUNT(*) FROM user_data_csv WHERE user_id=u.id) AS csv_count FROM users_csv u ORDER BY u.id ASC")->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="tr">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
<title>Kullanici Yonetimi — Admin Panel</title>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
<link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/sweetalert2@11/dist/sweetalert2.min.css" rel="stylesheet">
<style>
:root{--sidebar-width:260px;--sidebar-bg:#0f0f1a;--sidebar-border:rgba(255,255,255,0.06);--accent:#6366f1;--accent-light:rgba(99,102,241,0.12);--accent-glow:rgba(99,102,241,0.3);--topbar-h:64px;--text-primary:#f1f5f9;--text-muted:rgba(255,255,255,0.4);--body-bg:#f8f9fc;--card-radius:14px;}
*{box-sizing:border-box;}
body{font-family:'Inter',sans-serif;background:var(--body-bg);margin:0;overflow-x:hidden;}
#sidebar{position:fixed;top:0;left:0;width:var(--sidebar-width);height:100vh;background:var(--sidebar-bg);border-right:1px solid var(--sidebar-border);display:flex;flex-direction:column;z-index:1000;transition:transform .3s ease;overflow-y:auto;overflow-x:hidden;}
#sidebar::-webkit-scrollbar{width:4px;}
#sidebar::-webkit-scrollbar-thumb{background:rgba(255,255,255,0.1);border-radius:4px;}
.sidebar-brand{display:flex;align-items:center;gap:12px;padding:24px 20px 20px;border-bottom:1px solid var(--sidebar-border);text-decoration:none;}
.sidebar-brand-icon{width:40px;height:40px;background:linear-gradient(135deg,#6366f1,#8b5cf6);border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:18px;color:#fff;flex-shrink:0;box-shadow:0 4px 12px var(--accent-glow);}
.sidebar-brand-text{font-size:16px;font-weight:700;color:var(--text-primary);}
.sidebar-brand-text span{display:block;font-size:10px;font-weight:400;color:var(--text-muted);letter-spacing:1px;text-transform:uppercase;}
.sidebar-section{padding:20px 12px 8px;}
.sidebar-section-label{font-size:10px;font-weight:600;color:var(--text-muted);text-transform:uppercase;letter-spacing:1.2px;padding:0 8px;margin-bottom:6px;}
.nav-item-link{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;color:rgba(255,255,255,0.55);text-decoration:none;font-size:13.5px;font-weight:500;transition:all .15s;margin-bottom:2px;cursor:pointer;border:none;background:none;width:100%;text-align:left;}
.nav-item-link i{width:18px;text-align:center;font-size:14px;flex-shrink:0;}
.nav-item-link:hover{background:rgba(255,255,255,0.06);color:var(--text-primary);text-decoration:none;}
.nav-item-link.active{background:var(--accent-light);color:#a5b4fc;}
.nav-item-link.active i{color:var(--accent);}
.nav-collapse-toggle .chevron{margin-left:auto;font-size:11px;transition:transform .2s;}
.nav-collapse-toggle.open .chevron{transform:rotate(90deg);}
.nav-sub{display:none;padding-left:12px;margin-bottom:4px;}
.nav-sub.open{display:block;}
.nav-sub a{display:flex;align-items:center;gap:9px;padding:8px 12px;border-radius:8px;color:rgba(255,255,255,0.45);font-size:13px;text-decoration:none;transition:all .15s;margin-bottom:1px;border-left:2px solid transparent;}
.nav-sub a i{width:16px;text-align:center;font-size:13px;flex-shrink:0;}
.nav-sub a:hover{color:var(--text-primary);background:rgba(255,255,255,0.05);border-left-color:rgba(99,102,241,0.4);text-decoration:none;}
.nav-sub a.active{color:#a5b4fc;background:var(--accent-light);border-left-color:var(--accent);}
.sidebar-footer{margin-top:auto;padding:16px 12px;border-top:1px solid var(--sidebar-border);}
.sidebar-user{display:flex;align-items:center;gap:10px;padding:10px 12px;border-radius:10px;background:rgba(255,255,255,0.04);}
.sidebar-user-avatar{width:34px;height:34px;background:linear-gradient(135deg,#6366f1,#8b5cf6);border-radius:10px;display:flex;align-items:center;justify-content:center;font-size:14px;color:#fff;font-weight:600;flex-shrink:0;}
.sidebar-user-name{font-size:13px;font-weight:600;color:var(--text-primary);}
.sidebar-user-role{font-size:11px;color:var(--text-muted);}
.sidebar-user-logout{margin-left:auto;color:rgba(255,255,255,0.3);font-size:14px;cursor:pointer;transition:color .15s;text-decoration:none;}
.sidebar-user-logout:hover{color:#f87171;}
#topbar{position:fixed;top:0;left:var(--sidebar-width);right:0;height:var(--topbar-h);background:rgba(248,249,252,0.9);backdrop-filter:blur(12px);border-bottom:1px solid #e8eaf0;display:flex;align-items:center;padding:0 28px;z-index:900;gap:12px;}
#sidebarToggle{display:none;background:none;border:none;font-size:18px;color:#64748b;cursor:pointer;padding:6px;border-radius:8px;}
.topbar-title{font-size:16px;font-weight:600;color:#1e293b;}
.topbar-right{margin-left:auto;display:flex;align-items:center;gap:8px;}
.topbar-btn{width:38px;height:38px;border-radius:10px;border:1px solid #e2e8f0;background:#fff;display:flex;align-items:center;justify-content:center;color:#64748b;font-size:14px;cursor:pointer;transition:all .15s;text-decoration:none;}
.topbar-btn:hover{background:#f8fafc;border-color:#cbd5e1;color:#334155;}
.topbar-user{display:flex;align-items:center;gap:8px;padding:6px 12px 6px 6px;border-radius:10px;border:1px solid #e2e8f0;background:#fff;}
.topbar-user-avatar{width:28px;height:28px;background:linear-gradient(135deg,#6366f1,#8b5cf6);border-radius:8px;display:flex;align-items:center;justify-content:center;font-size:12px;color:#fff;font-weight:600;}
.topbar-user-name{font-size:13px;font-weight:500;color:#334155;}
#main-content{margin-left:var(--sidebar-width);padding-top:var(--topbar-h);min-height:100vh;}
.page-content{padding:28px;}
.card{border:none;border-radius:var(--card-radius);box-shadow:0 1px 3px rgba(0,0,0,0.06),0 4px 16px rgba(0,0,0,0.04);}
.card-header{background:#fff;border-bottom:1px solid #f1f5f9;border-radius:var(--card-radius) var(--card-radius) 0 0!important;padding:16px 20px;font-weight:600;font-size:14px;color:#1e293b;display:flex;align-items:center;justify-content:space-between;flex-wrap:wrap;gap:8px;}
.card-body{padding:20px;}
.table{font-size:13.5px;}
.table thead th{background:#f8fafc;border-bottom:1px solid #e2e8f0;color:#64748b;font-weight:600;font-size:12px;text-transform:uppercase;letter-spacing:.5px;padding:12px 16px;white-space:nowrap;}
.table tbody td{padding:12px 16px;border-bottom:1px solid #f1f5f9;color:#334155;vertical-align:middle;}
.table tbody tr:hover td{background:#fafbff;}
.table tbody tr:last-child td{border-bottom:none;}
.badge-modern{display:inline-flex;align-items:center;gap:4px;padding:4px 10px;border-radius:20px;font-size:11.5px;font-weight:600;}
.badge-success{background:#dcfce7;color:#16a34a;}
.badge-warning{background:#fef9c3;color:#ca8a04;}
.badge-danger{background:#fee2e2;color:#dc2626;}
.badge-info{background:#dbeafe;color:#2563eb;}
.badge-gray{background:#f1f5f9;color:#64748b;}
.btn{border-radius:8px;font-size:13px;font-weight:500;font-family:'Inter',sans-serif;}
.btn-primary{background:#6366f1;border-color:#6366f1;}
.btn-primary:hover{background:#4f46e5;border-color:#4f46e5;}
.btn-sm{padding:5px 12px;font-size:12px;}
.form-control:focus{border-color:#6366f1;box-shadow:0 0 0 3px rgba(99,102,241,0.1);}
label{font-size:13px;font-weight:500;color:#374151;}
#sidebar-overlay{display:none;position:fixed;inset:0;background:rgba(0,0,0,0.5);z-index:999;}
@media(max-width:768px){#sidebar{transform:translateX(-100%);}#sidebar.open{transform:translateX(0);}#sidebar-overlay.open{display:block;}#topbar{left:0;}#main-content{margin-left:0;}#sidebarToggle{display:flex;}.page-content{padding:16px;}}
</style>
<script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@4.6.2/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
</head>
<body>
<div id="sidebar-overlay"></div>
<nav id="sidebar">
  <a class="sidebar-brand" href="../dashboard.php">
    <div class="sidebar-brand-icon"><i class="fas fa-shield-halved"></i></div>
    <div class="sidebar-brand-text">Admin Panel <span>shbndn yonetim</span></div>
  </a>
  <div class="sidebar-section">
    <div class="sidebar-section-label">Genel</div>
    <a href="../dashboard.php" class="nav-item-link"><i class="fas fa-gauge-high"></i> Dashboard</a>
  </div>
  <div class="sidebar-section">
    <div class="sidebar-section-label">Islemler</div>
    <div class="nav-item-link nav-collapse-toggle" onclick="toggleNav(this,'nav-urun')">
      <i class="fas fa-box-open"></i> Urun Islemleri <i class="fas fa-chevron-right chevron"></i>
    </div>
    <div class="nav-sub" id="nav-urun">
      <a href="../addbun.php"><i class="fas fa-list"></i> Ilan Yonetimi</a>
    </div>
    <div class="nav-item-link nav-collapse-toggle" onclick="toggleNav(this,'nav-mail')">
      <i class="fas fa-envelope"></i> Mail Islemleri <i class="fas fa-chevron-right chevron"></i>
    </div>
    <div class="nav-sub" id="nav-mail">
      <a href="../mailGonder.php"><i class="fas fa-paper-plane"></i> Mail Gonder</a>
    </div>
    <a href="dashboard.php" class="nav-item-link"><i class="fas fa-file-csv"></i> CSV Yoneticisi</a>
    <div class="nav-item-link nav-collapse-toggle open" onclick="toggleNav(this,'nav-ayar')">
      <i class="fas fa-gear"></i> Ayarlar <i class="fas fa-chevron-right chevron"></i>
    </div>
    <div class="nav-sub open" id="nav-ayar">
      <a href="../telegram_ayar.php"><i class="fab fa-telegram" style="color:#229ED9;"></i> Telegram Ayarlari</a>
      <a href="admin_csv.php" class="active"><i class="fas fa-users-cog"></i> Kullanici Yonetimi</a>
    </div>
  </div>
  <div class="sidebar-footer">
    <div class="sidebar-user">
      <div class="sidebar-user-avatar"><?php echo strtoupper(substr($username,0,1)); ?></div>
      <div>
        <div class="sidebar-user-name"><?php echo htmlspecialchars($username); ?></div>
        <div class="sidebar-user-role">Yonetici</div>
      </div>
      <a href="logout.php" class="sidebar-user-logout" title="Cikis"><i class="fas fa-arrow-right-from-bracket"></i></a>
    </div>
  </div>
</nav>

<div id="topbar">
  <button id="sidebarToggle" onclick="toggleSidebar()"><i class="fas fa-bars"></i></button>
  <span class="topbar-title"><i class="fas fa-users-cog" style="color:#6366f1;margin-right:8px;"></i>Kullanici Yonetimi</span>
  <div class="topbar-right">
    <a href="../dashboard.php" class="topbar-btn" title="Ana Sayfa"><i class="fas fa-house"></i></a>
    <a href="logout.php" class="topbar-btn" title="Cikis"><i class="fas fa-arrow-right-from-bracket"></i></a>
    <div class="topbar-user">
      <div class="topbar-user-avatar"><?php echo strtoupper(substr($username,0,1)); ?></div>
      <span class="topbar-user-name"><?php echo htmlspecialchars($username); ?></span>
    </div>
  </div>
</div>

<div id="main-content">
<div class="page-content">
<?php if ($msg): ?>
<div class="alert alert-<?php echo $msgType === 'danger' ? 'danger' : 'success'; ?> alert-dismissible fade show" style="border-radius:10px;font-size:13px;" role="alert">
  <i class="fas fa-<?php echo $msgType === 'danger' ? 'circle-exclamation' : 'circle-check'; ?> mr-2"></i>
  <?php echo htmlspecialchars($msg); ?>
  <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
</div>
<?php endif; ?>

<div class="card mb-4">
  <div class="card-header"><i class="fas fa-user-plus mr-2" style="color:#6366f1;"></i>Yeni Kullanici Ekle</div>
  <div class="card-body">
    <form method="POST" class="form-inline flex-wrap" style="gap:10px;">
      <input type="hidden" name="action" value="add_user">
      <input type="text" class="form-control mb-2" name="username" placeholder="Kullanici adi" required style="min-width:180px;">
      <input type="password" class="form-control mb-2" name="password" placeholder="Sifre" required style="min-width:160px;">
      <select class="form-control mb-2" name="role" style="min-width:120px;">
        <option value="user">Kullanici</option>
        <option value="admin">Admin</option>
      </select>
      <button type="submit" class="btn btn-primary mb-2"><i class="fas fa-plus mr-1"></i>Ekle</button>
    </form>
  </div>
</div>

<div class="card">
  <div class="card-header">
    <span><i class="fas fa-users mr-2" style="color:#6366f1;"></i>Kullanicilar <span class="badge-modern badge-info ml-2"><?php echo count($users); ?></span></span>
    <button type="button" id="bulkDeleteBtn" class="btn btn-danger btn-sm" style="display:none;" onclick="submitBulkDelete()">
      <i class="fas fa-trash mr-1"></i>Secilenler Sil
    </button>
  </div>
  <div class="card-body p-0">
    <form id="bulkForm" method="POST">
      <input type="hidden" name="action" value="bulk_delete">
      <div class="table-responsive">
        <table class="table mb-0">
          <thead>
            <tr>
              <th style="width:40px;"><input type="checkbox" id="selectAll" title="Tumunu sec"></th>
              <th>ID</th><th>Kullanici Adi</th><th>Rol</th><th>CSV Kayit</th><th>Islemler</th>
            </tr>
          </thead>
          <tbody>
          <?php if (empty($users)): ?>
            <tr><td colspan="6" class="text-center text-muted py-4"><i class="fas fa-users-slash mr-2"></i>Henuz kullanici yok.</td></tr>
          <?php else: ?>
          <?php foreach ($users as $u): ?>
            <tr>
              <td><input type="checkbox" name="ids[]" value="<?php echo intval($u['id']); ?>" class="row-check"></td>
              <td><span class="badge-modern badge-gray">#<?php echo intval($u['id']); ?></span></td>
              <td style="font-weight:600;color:#1e293b;"><?php echo htmlspecialchars($u['username']); ?></td>
              <td>
                <?php if ($u['role'] === 'admin'): ?>
                  <span class="badge-modern badge-danger"><i class="fas fa-shield-halved"></i> Admin</span>
                <?php else: ?>
                  <span class="badge-modern badge-info"><i class="fas fa-user"></i> Kullanici</span>
                <?php endif; ?>
              </td>
              <td><span class="badge-modern badge-success"><i class="fas fa-file-csv"></i> <?php echo intval($u['csv_count']); ?> kayit</span></td>
              <td>
                <div class="d-flex flex-wrap" style="gap:4px;">
                  <button type="button" class="btn btn-primary btn-sm" onclick="openCsvModal(<?php echo intval($u['id']); ?>,'<?php echo htmlspecialchars(addslashes($u['username'])); ?>')">
                    <i class="fas fa-upload mr-1"></i>CSV Yukle
                  </button>
                  <button type="button" class="btn btn-secondary btn-sm" onclick="openPassModal(<?php echo intval($u['id']); ?>,'<?php echo htmlspecialchars(addslashes($u['username'])); ?>')">
                    <i class="fas fa-key mr-1"></i>Sifre
                  </button>
                  <button type="button" class="btn btn-warning btn-sm" onclick="openRoleModal(<?php echo intval($u['id']); ?>,'<?php echo htmlspecialchars(addslashes($u['username'])); ?>','<?php echo htmlspecialchars($u['role']); ?>')">
                    <i class="fas fa-user-tag mr-1"></i>Rol
                  </button>
                  <form method="POST" style="display:inline;" onsubmit="return confirm('CSV verileri silinecek. Emin misiniz?')">
                    <input type="hidden" name="action" value="clear_csv">
                    <input type="hidden" name="user_id" value="<?php echo intval($u['id']); ?>">
                    <button type="submit" class="btn btn-outline-warning btn-sm"><i class="fas fa-broom mr-1"></i>CSV Temizle</button>
                  </form>
                  <form method="POST" style="display:inline;" onsubmit="return confirm('Kullanici ve tum verileri silinecek!')">
                    <input type="hidden" name="action" value="delete_user">
                    <input type="hidden" name="user_id" value="<?php echo intval($u['id']); ?>">
                    <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash mr-1"></i>Sil</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endforeach; ?>
          <?php endif; ?>
          </tbody>
        </table>
      </div>
    </form>
  </div>
</div>
<!-- Sifre Modal -->
<div class="modal fade" id="passModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content" style="border-radius:14px;border:none;box-shadow:0 20px 60px rgba(0,0,0,0.15);">
      <div class="modal-header" style="border-bottom:1px solid #f1f5f9;padding:20px 24px 16px;">
        <h5 class="modal-title" style="font-weight:700;color:#1e293b;"><i class="fas fa-key mr-2" style="color:#6366f1;"></i>Sifre Degistir — <span id="passUsername"></span></h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <form method="POST">
        <input type="hidden" name="action" value="change_password">
        <input type="hidden" name="user_id" id="passUserId">
        <div class="modal-body" style="padding:20px 24px;">
          <div class="form-group">
            <label>Yeni Sifre</label>
            <input type="password" class="form-control" name="new_password" placeholder="Yeni sifre" required>
          </div>
        </div>
        <div class="modal-footer" style="border-top:1px solid #f1f5f9;padding:16px 24px;">
          <button type="button" class="btn btn-light" data-dismiss="modal">Iptal</button>
          <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i>Kaydet</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Rol Modal -->
<div class="modal fade" id="roleModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content" style="border-radius:14px;border:none;box-shadow:0 20px 60px rgba(0,0,0,0.15);">
      <div class="modal-header" style="border-bottom:1px solid #f1f5f9;padding:20px 24px 16px;">
        <h5 class="modal-title" style="font-weight:700;color:#1e293b;"><i class="fas fa-user-tag mr-2" style="color:#f59e0b;"></i>Rol Degistir — <span id="roleUsername"></span></h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <form method="POST">
        <input type="hidden" name="action" value="change_role">
        <input type="hidden" name="user_id" id="roleUserId">
        <div class="modal-body" style="padding:20px 24px;">
          <div class="form-group">
            <label>Yeni Rol</label>
            <select class="form-control" name="new_role" id="newRoleSelect">
              <option value="user">Kullanici</option>
              <option value="admin">Admin</option>
            </select>
          </div>
        </div>
        <div class="modal-footer" style="border-top:1px solid #f1f5f9;padding:16px 24px;">
          <button type="button" class="btn btn-light" data-dismiss="modal">Iptal</button>
          <button type="submit" class="btn btn-warning"><i class="fas fa-save mr-1"></i>Kaydet</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- CSV Upload Modal -->
<div class="modal fade" id="csvModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
    <div class="modal-content" style="border-radius:14px;border:none;box-shadow:0 20px 60px rgba(0,0,0,0.15);">
      <div class="modal-header" style="border-bottom:1px solid #f1f5f9;padding:20px 24px 16px;">
        <h5 class="modal-title" style="font-weight:700;color:#1e293b;"><i class="fas fa-file-csv mr-2" style="color:#10b981;"></i>CSV Yukle — <span id="csvModalUser" style="color:#6366f1;"></span></h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body" style="padding:24px;">
        <div class="alert alert-info" style="font-size:12px;border-radius:8px;padding:10px 14px;">
          <i class="fas fa-info-circle mr-1"></i><strong>CSV Formati:</strong> URL, Baslik, IlanID, Telefon, Gorseller, Fiyat, Satici
        </div>
        <div id="dropZone" style="border:2px dashed #cbd5e1;border-radius:12px;padding:40px 20px;text-align:center;cursor:pointer;transition:all .2s;background:#f8fafc;margin-bottom:16px;">
          <i class="fas fa-cloud-upload-alt" style="font-size:36px;color:#94a3b8;display:block;margin-bottom:10px;"></i>
          <p style="color:#64748b;font-size:14px;margin:0;">CSV dosyasini buraya surukle veya <label for="csvFileInput" style="color:#6366f1;cursor:pointer;font-weight:600;">dosya sec</label></p>
          <input type="file" id="csvFileInput" accept=".csv,.txt" style="display:none;">
        </div>
        <div id="csvProgressWrap" style="display:none;margin-bottom:16px;">
          <div style="display:flex;justify-content:space-between;font-size:12px;color:#64748b;margin-bottom:6px;">
            <span id="csvProgressLabel">Yukleniyor...</span><span id="csvProgressPct">0%</span>
          </div>
          <div class="progress" style="height:8px;border-radius:8px;">
            <div id="csvProgressBar" class="progress-bar bg-success" role="progressbar" style="width:0%;border-radius:8px;"></div>
          </div>
        </div>
        <div id="csvResult" style="display:none;"></div>
      </div>
      <div class="modal-footer" style="border-top:1px solid #f1f5f9;padding:16px 24px;">
        <button type="button" class="btn btn-light" data-dismiss="modal">Kapat</button>
        <button type="button" id="csvStartBtn" class="btn btn-primary" disabled onclick="startCsvUpload()">
          <i class="fas fa-upload mr-1"></i>Yuklemeyi Baslat
        </button>
      </div>
    </div>
  </div>
</div>

</div></div>
<script>
function toggleNav(el,id){el.classList.toggle('open');document.getElementById(id).classList.toggle('open');}
function toggleSidebar(){document.getElementById('sidebar').classList.toggle('open');document.getElementById('sidebar-overlay').classList.toggle('open');}
document.getElementById('sidebar-overlay').addEventListener('click',function(){document.getElementById('sidebar').classList.remove('open');this.classList.remove('open');});

document.getElementById('selectAll').addEventListener('change',function(){
  document.querySelectorAll('.row-check').forEach(cb=>cb.checked=this.checked);toggleBulkBtn();
});
document.querySelectorAll('.row-check').forEach(cb=>cb.addEventListener('change',toggleBulkBtn));
function toggleBulkBtn(){
  var n=document.querySelectorAll('.row-check:checked').length;
  var btn=document.getElementById('bulkDeleteBtn');
  btn.style.display=n>0?'inline-flex':'none';
  if(n>0)btn.innerHTML='<i class="fas fa-trash mr-1"></i>'+n+' Kullaniciy Sil';
}
function submitBulkDelete(){
  var n=document.querySelectorAll('.row-check:checked').length;
  if(!confirm(n+' kullanici ve tum CSV verileri silinecek. Emin misiniz?'))return;
  document.getElementById('bulkForm').submit();
}

function openPassModal(id,uname){
  document.getElementById('passUserId').value=id;
  document.getElementById('passUsername').textContent=uname;
  $('#passModal').modal('show');
}
function openRoleModal(id,uname,role){
  document.getElementById('roleUserId').value=id;
  document.getElementById('roleUsername').textContent=uname;
  document.getElementById('newRoleSelect').value=role;
  $('#roleModal').modal('show');
}

var csvTargetUserId=null, csvParsedLines=[];
function openCsvModal(id,uname){
  csvTargetUserId=id; csvParsedLines=[];
  document.getElementById('csvModalUser').textContent=uname;
  document.getElementById('csvFileInput').value='';
  document.getElementById('csvProgressWrap').style.display='none';
  document.getElementById('csvResult').style.display='none';
  document.getElementById('csvResult').innerHTML='';
  document.getElementById('csvStartBtn').disabled=true;
  resetDZ();
  $('#csvModal').modal('show');
}
function resetDZ(){var dz=document.getElementById('dropZone');dz.style.borderColor='#cbd5e1';dz.style.background='#f8fafc';}
var dz=document.getElementById('dropZone');
dz.addEventListener('dragover',function(e){e.preventDefault();this.style.borderColor='#6366f1';this.style.background='#eef2ff';});
dz.addEventListener('dragleave',resetDZ);
dz.addEventListener('drop',function(e){e.preventDefault();resetDZ();if(e.dataTransfer.files[0])handleCsvFile(e.dataTransfer.files[0]);});
dz.addEventListener('click',function(){document.getElementById('csvFileInput').click();});
document.getElementById('csvFileInput').addEventListener('change',function(){if(this.files[0])handleCsvFile(this.files[0]);});

function handleCsvFile(file){
  if(!file.name.match(/\.(csv|txt)$/i)){alert('Lutfen .csv dosyasi secin.');return;}
  var reader=new FileReader();
  reader.onload=function(e){
    var lines=e.target.result.split(/\r?\n/).map(l=>l.trim()).filter(l=>l.length>0);
    if(!lines.length){alert('Dosya bos.');return;}
    csvParsedLines=lines;
    document.getElementById('csvStartBtn').disabled=false;
    document.getElementById('csvResult').style.display='block';
    document.getElementById('csvResult').innerHTML='<div class="alert alert-success" style="font-size:13px;border-radius:8px;padding:10px 14px;"><i class="fas fa-check-circle mr-1"></i><strong>'+lines.length+' satir</strong> okundu. Yuklemeyi Baslat butonuna tikla.</div>';
  };
  reader.readAsText(file,'UTF-8');
}

function parseCSVLine(line){
  var r=[],cur='',inQ=false;
  for(var i=0;i<line.length;i++){var c=line[i];if(c==='"'){if(inQ&&line[i+1]==='"'){cur+='"';i++;}else{inQ=!inQ;}}else if(c===','&&!inQ){r.push(cur.trim());cur='';}else{cur+=c;}}
  r.push(cur.trim());return r;
}

async function startCsvUpload(){
  if(!csvTargetUserId||!csvParsedLines.length)return;
  document.getElementById('csvStartBtn').disabled=true;
  document.getElementById('csvProgressWrap').style.display='block';
  var total=csvParsedLines.length,imported=0,errors=[];
  for(var i=0;i<total;i++){
    var cols=parseCSVLine(csvParsedLines[i]);
    var pct=Math.round(((i+1)/total)*100);
    document.getElementById('csvProgressBar').style.width=pct+'%';
    document.getElementById('csvProgressPct').textContent=pct+'%';
    document.getElementById('csvProgressLabel').textContent='Yukleniyor... ('+(i+1)+'/'+total+')';
    if(cols.length<1||!cols[0]){errors.push('Satir '+(i+1)+': URL bos');continue;}
    var payload={user_id:csvTargetUserId,url:cols[0]||'',title:cols[1]||'',id:cols[2]||'',phone:cols[3]||'',images:cols[4]||'',price:cols[5]||'',seller:cols[6]||''};
    try{
      var res=await fetch('api.php?action=upload_json',{method:'POST',headers:{'Content-Type':'application/json','X-API-KEY':'x9K_2026_secure_71Lp'},body:JSON.stringify(payload)});
      var d=await res.json();
      if(d.success)imported++;else errors.push('Satir '+(i+1)+': '+(d.error||'hata'));
    }catch(ex){errors.push('Satir '+(i+1)+': '+ex.message);}
  }
  document.getElementById('csvProgressLabel').textContent='Tamamlandi!';
  var html='<div class="alert alert-'+(errors.length===0?'success':'warning')+'" style="font-size:13px;border-radius:8px;padding:12px 16px;"><i class="fas fa-'+(errors.length===0?'check-circle':'exclamation-triangle')+' mr-1"></i><strong>'+imported+'/'+total+'</strong> kayit yuklendi.';
  if(errors.length>0)html+='<hr style="margin:8px 0;"><div style="max-height:100px;overflow-y:auto;font-size:12px;">'+errors.map(e=>'<div>&#9888; '+e+'</div>').join('')+'</div>';
  html+='</div>';
  document.getElementById('csvResult').style.display='block';
  document.getElementById('csvResult').innerHTML=html;
  document.getElementById('csvStartBtn').disabled=false;
}

$('#csvModal').on('hidden.bs.modal',function(){csvParsedLines=[];csvTargetUserId=null;document.getElementById('csvFileInput').value='';document.getElementById('csvProgressWrap').style.display='none';document.getElementById('csvResult').style.display='none';document.getElementById('csvResult').innerHTML='';document.getElementById('csvStartBtn').disabled=true;resetDZ();});
</script>
</body>
</html>
