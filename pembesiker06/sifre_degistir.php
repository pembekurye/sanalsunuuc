<?php
require 'conn.php';
if (!isset($_SESSION['username'])) {
    header('Location: index.php');
    exit();
}

$mesaj = '';
$hata  = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mevcut  = $_POST['mevcut_sifre'] ?? '';
    $yeni    = $_POST['yeni_sifre']   ?? '';
    $tekrar  = $_POST['tekrar_sifre'] ?? '';

    if (empty($mevcut) || empty($yeni) || empty($tekrar)) {
        $hata = 'Tüm alanları doldurun.';
    } elseif ($yeni !== $tekrar) {
        $hata = 'Yeni şifreler eşleşmiyor.';
    } elseif (strlen($yeni) < 6) {
        $hata = 'Yeni şifre en az 6 karakter olmalı.';
    } else {
        $stmt = $conn->prepare("SELECT password FROM users WHERE username = :u");
        $stmt->execute([':u' => $_SESSION['username']]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($user && hash_equals($user['password'], hash('sha256', $mevcut))) {
            $conn->prepare("UPDATE users SET password = :p WHERE username = :u")
                 ->execute([':p' => hash('sha256', $yeni), ':u' => $_SESSION['username']]);
            $mesaj = 'Şifre başarıyla değiştirildi.';
        } else {
            $hata = 'Mevcut şifre yanlış.';
        }
    }
}
?>
<?php require 'header.php'; ?>

<div class="row justify-content-center">
  <div class="col-md-5 col-lg-4">
    <div class="card" style="border-radius:16px;box-shadow:0 4px 24px rgba(0,0,0,.08);">
      <div class="card-body" style="padding:32px;">

        <div style="text-align:center;margin-bottom:28px;">
          <div style="width:56px;height:56px;background:linear-gradient(135deg,#6366f1,#8b5cf6);border-radius:16px;display:inline-flex;align-items:center;justify-content:center;font-size:24px;color:#fff;box-shadow:0 4px 14px rgba(99,102,241,.35);margin-bottom:14px;">
            <i class="fas fa-key"></i>
          </div>
          <h5 style="font-weight:700;color:#1e293b;margin:0;">Şifre Değiştir</h5>
          <p style="font-size:13px;color:#94a3b8;margin-top:4px;">Hesabın için yeni bir şifre belirle</p>
        </div>

        <?php if ($mesaj): ?>
          <div style="background:#dcfce7;border:1px solid #bbf7d0;border-radius:10px;padding:12px 16px;color:#16a34a;font-size:13px;margin-bottom:20px;display:flex;align-items:center;gap:8px;">
            <i class="fas fa-circle-check"></i> <?= htmlspecialchars($mesaj) ?>
          </div>
        <?php endif; ?>
        <?php if ($hata): ?>
          <div style="background:#fee2e2;border:1px solid #fecaca;border-radius:10px;padding:12px 16px;color:#dc2626;font-size:13px;margin-bottom:20px;display:flex;align-items:center;gap:8px;">
            <i class="fas fa-circle-exclamation"></i> <?= htmlspecialchars($hata) ?>
          </div>
        <?php endif; ?>

        <form method="POST">
          <div style="margin-bottom:16px;">
            <label style="font-size:12px;font-weight:600;color:#64748b;text-transform:uppercase;letter-spacing:.6px;display:block;margin-bottom:6px;">Mevcut Şifre</label>
            <div style="position:relative;">
              <i class="fas fa-lock" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#cbd5e1;font-size:13px;"></i>
              <input type="password" name="mevcut_sifre" class="form-control" required
                style="padding-left:36px;border-radius:10px;border-color:#e2e8f0;font-size:14px;">
            </div>
          </div>
          <div style="margin-bottom:16px;">
            <label style="font-size:12px;font-weight:600;color:#64748b;text-transform:uppercase;letter-spacing:.6px;display:block;margin-bottom:6px;">Yeni Şifre</label>
            <div style="position:relative;">
              <i class="fas fa-lock-open" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#cbd5e1;font-size:13px;"></i>
              <input type="password" name="yeni_sifre" id="yeni_sifre" class="form-control" required minlength="6"
                style="padding-left:36px;border-radius:10px;border-color:#e2e8f0;font-size:14px;">
            </div>
            <div id="strengthBar" style="height:3px;border-radius:4px;margin-top:6px;background:#e2e8f0;overflow:hidden;">
              <div id="strengthFill" style="height:100%;width:0;transition:width .3s,background .3s;border-radius:4px;"></div>
            </div>
            <div id="strengthLabel" style="font-size:11px;color:#94a3b8;margin-top:3px;"></div>
          </div>
          <div style="margin-bottom:24px;">
            <label style="font-size:12px;font-weight:600;color:#64748b;text-transform:uppercase;letter-spacing:.6px;display:block;margin-bottom:6px;">Yeni Şifre (Tekrar)</label>
            <div style="position:relative;">
              <i class="fas fa-lock-open" style="position:absolute;left:12px;top:50%;transform:translateY(-50%);color:#cbd5e1;font-size:13px;"></i>
              <input type="password" name="tekrar_sifre" id="tekrar_sifre" class="form-control" required minlength="6"
                style="padding-left:36px;border-radius:10px;border-color:#e2e8f0;font-size:14px;">
            </div>
            <div id="matchMsg" style="font-size:11px;margin-top:3px;"></div>
          </div>
          <button type="submit" class="btn btn-primary btn-block"
            style="border-radius:10px;padding:12px;font-weight:600;font-size:14px;background:linear-gradient(135deg,#6366f1,#8b5cf6);border:none;box-shadow:0 4px 14px rgba(99,102,241,.35);">
            <i class="fas fa-save" style="margin-right:6px;"></i> Şifreyi Güncelle
          </button>
        </form>

      </div>
    </div>
  </div>
</div>

<script>
const yeniInput   = document.getElementById('yeni_sifre');
const tekrarInput = document.getElementById('tekrar_sifre');
const fill        = document.getElementById('strengthFill');
const label       = document.getElementById('strengthLabel');
const matchMsg    = document.getElementById('matchMsg');

yeniInput.addEventListener('input', function() {
  const v = this.value;
  let score = 0;
  if (v.length >= 6)  score++;
  if (v.length >= 10) score++;
  if (/[A-Z]/.test(v)) score++;
  if (/[0-9]/.test(v)) score++;
  if (/[^A-Za-z0-9]/.test(v)) score++;
  const levels = [
    { w:'0%',   bg:'#e2e8f0', txt:'' },
    { w:'25%',  bg:'#ef4444', txt:'Çok zayıf' },
    { w:'50%',  bg:'#f59e0b', txt:'Zayıf' },
    { w:'75%',  bg:'#3b82f6', txt:'İyi' },
    { w:'90%',  bg:'#10b981', txt:'Güçlü' },
    { w:'100%', bg:'#10b981', txt:'Çok güçlü' },
  ];
  const l = levels[Math.min(score, 5)];
  fill.style.width = l.w;
  fill.style.background = l.bg;
  label.textContent = l.txt;
  label.style.color = l.bg;
  checkMatch();
});

tekrarInput.addEventListener('input', checkMatch);

function checkMatch() {
  if (!tekrarInput.value) { matchMsg.textContent = ''; return; }
  if (yeniInput.value === tekrarInput.value) {
    matchMsg.textContent = '✓ Şifreler eşleşiyor';
    matchMsg.style.color = '#10b981';
  } else {
    matchMsg.textContent = '✗ Şifreler eşleşmiyor';
    matchMsg.style.color = '#ef4444';
  }
}
</script>

<?php require 'footer.php'; ?>
