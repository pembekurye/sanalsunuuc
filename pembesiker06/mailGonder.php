<?php require 'header.php'; ?>

<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header"><i class="fas fa-paper-plane" style="color:#6366f1;margin-right:8px;"></i>Mail Gönder</div>
            <div class="card-body">
                <?php if (isset($_SESSION['success_message'])): ?>
                    <div class="alert alert-success"><?= $_SESSION['success_message']; unset($_SESSION['success_message']); ?></div>
                <?php endif; ?>
                <?php if (isset($_SESSION['error_message'])): ?>
                    <div class="alert alert-danger"><?= $_SESSION['error_message']; unset($_SESSION['error_message']); ?></div>
                <?php endif; ?>

                <form method="POST" action="mailpart1.php" enctype="multipart/form-data" onsubmit="return validateForm()">
                    <div class="row">
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label>Alıcı Mail Adresi</label>
                                <input type="email" name="alicimail" class="form-control" required placeholder="ornek@mail.com">
                            </div>
                            <div class="form-group mb-3">
                                <label>İlan Seç</label>
                                <select name="ilanSec" id="ilanSec" class="form-control" required onchange="updateIlanHiddenInputs()">
                                    <option value="">-- İlan Seçin --</option>
                                    <?php
                                    $stmt = $conn->query("SELECT ilan_kodu, ilan_urun_ismi FROM lists ORDER BY created_at DESC");
                                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                        echo '<option value="' . htmlspecialchars($row['ilan_kodu']) . '">'
                                            . htmlspecialchars($row['ilan_urun_ismi']) . ' (' . htmlspecialchars($row['ilan_kodu']) . ')</option>';
                                    }
                                    ?>
                                </select>
                            </div>
                            <div class="form-group mb-3">
                                <label>SMTP Ayarı</label>
                                <select name="smtpSec" id="smtpSec" class="form-control" required onchange="toggleCustomSmtpForm(this.value)">
                                    <option value="">-- SMTP Seçin --</option>
                                    <?php
                                    $smtp_ayarlar = $conn->query("SELECT id, baslik FROM smtp_ayarlar")->fetchAll(PDO::FETCH_ASSOC);
                                    foreach ($smtp_ayarlar as $smtp):
                                    ?>
                                        <option value="<?= $smtp['id'] ?>"><?= htmlspecialchars($smtp['baslik']) ?></option>
                                    <?php endforeach; ?>
                                    <option value="custom_smtp">Kendi SMTP Ayarını Kullan</option>
                                </select>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-group mb-3">
                                <label>Şablon Seç</label>
                                <select name="sablonSec" id="sablonSec" class="form-control" required onchange="showPreview(this.value)">
                                    <option value="">-- Şablon Seçin --</option>
                                    <?php
                                    $stmt = $conn->query("SELECT id, baslik, mail_basligi, sablon_yolu FROM sablonlar");
                                    while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
                                        echo '<option value="' . htmlspecialchars($row['sablon_yolu']) . '" data-mail-basligi="' . htmlspecialchars($row['mail_basligi']) . '">' . htmlspecialchars($row['baslik']) . '</option>';
                                    }
                                    ?>
                                    <option value="custom">Kendi Şablonunu Yükle</option>
                                </select>
                            </div>
                            <div id="previewContainer" class="mb-3" style="display:none;">
                                <label>Şablon Önizleme</label>
                                <div id="previewContent" style="border:1px solid #e2e8f0;border-radius:8px;padding:12px;background:#fff;max-height:300px;overflow:auto;font-size:12px;"></div>
                            </div>
                            <div id="customTemplateContainer" style="display:none;">
                                <div class="form-group mb-2">
                                    <label>HTML Şablon Dosyası (Maks 1MB)</label>
                                    <input type="file" name="customHtml" id="customHtml" class="form-control" accept=".html">
                                </div>
                                <div class="form-group mb-2">
                                    <input type="text" name="customSablonBaslik" class="form-control" placeholder="Şablon Başlığı">
                                </div>
                                <div class="form-group mb-2">
                                    <input type="text" name="customMailBaslik" class="form-control" placeholder="Mail Başlığı">
                                </div>
                            </div>
                        </div>
                    </div>

                    <input type="hidden" id="ilan_url_hidden" name="ilan_url_hidden">
                    <input type="hidden" id="ilan_kodu_hidden" name="ilan_kodu_hidden">

                    <div class="d-flex gap-2 mt-2" style="gap:8px;">
                        <button type="button" class="btn btn-secondary" onclick="testSMTP()">
                            <i class="fas fa-plug"></i> SMTP Test
                        </button>
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-paper-plane"></i> Gönder
                        </button>
                    </div>
                </form>

                <!-- Yeni SMTP Formu -->
                <div id="customSmtpContainer" style="display:none;margin-top:20px;">
                    <hr>
                    <p style="font-size:13px;font-weight:600;color:#374151;margin-bottom:12px;">Yeni SMTP Ayarı Ekle</p>
                    <form method="POST" action="smtp_ekle.php">
                        <div class="row">
                            <div class="col-md-4 mb-2"><input name="smtp_baslik" class="form-control" placeholder="Başlık" required></div>
                            <div class="col-md-4 mb-2"><input name="smtp_host" class="form-control" placeholder="SMTP Host" required></div>
                            <div class="col-md-4 mb-2"><input name="smtp_username" class="form-control" placeholder="Kullanıcı Adı" required></div>
                            <div class="col-md-4 mb-2"><input name="smtp_password" class="form-control" placeholder="Şifre" required></div>
                            <div class="col-md-2 mb-2"><input name="smtp_port" class="form-control" placeholder="Port" required></div>
                            <div class="col-md-2 mb-2">
                                <select name="smtp_secure" class="form-control">
                                    <option value="tls">TLS</option>
                                    <option value="ssl">SSL</option>
                                </select>
                            </div>
                        </div>
                        <button type="submit" class="btn btn-sm btn-primary mt-1">Kaydet</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Mail Log -->
<div class="row mb-4">
    <div class="col-12">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><i class="fas fa-clock-rotate-left" style="color:#6366f1;margin-right:8px;"></i>Mail Gönderim Logları</span>
                <button class="btn btn-sm btn-danger" onclick="mailLogTemizle()">
                    <i class="fas fa-trash"></i> Logları Temizle
                </button>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table mb-0" id="mailLogTable">
                        <thead>
                            <tr>
                                <th>#</th>
                                <th>Alıcı</th>
                                <th>İlan Kodu</th>
                                <th>SMTP</th>
                                <th>Şablon</th>
                                <th>Durum</th>
                                <th>Tarih</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $logs = $conn->query("SELECT * FROM mail_log ORDER BY gonderim_tarihi DESC LIMIT 100")->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($logs as $log):
                            ?>
                            <tr>
                                <td style="color:#94a3b8;"><?= $log['id'] ?></td>
                                <td><?= htmlspecialchars($log['alici_mail']) ?></td>
                                <td><code style="font-size:11px;"><?= htmlspecialchars($log['ilan_kodu'] ?? '—') ?></code></td>
                                <td><?= htmlspecialchars($log['smtp_adi'] ?? '—') ?></td>
                                <td style="max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;font-size:12px;color:#64748b;">
                                    <?= htmlspecialchars(basename($log['sablon_adi'] ?? '—')) ?>
                                </td>
                                <td>
                                    <?php if ($log['durum'] === 'başarılı'): ?>
                                        <span class="badge-modern badge-success"><i class="fas fa-check"></i> Başarılı</span>
                                    <?php else: ?>
                                        <span class="badge-modern badge-danger"><i class="fas fa-xmark"></i> Hata</span>
                                    <?php endif; ?>
                                </td>
                                <td style="font-size:12px;color:#94a3b8;white-space:nowrap;">
                                    <?= date('d.m.Y H:i', strtotime($log['gonderim_tarihi'])) ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- SMTP & Şablonlar -->
<div class="row mb-4">
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header"><i class="fas fa-server" style="color:#6366f1;margin-right:8px;"></i>SMTP Ayarları</div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr><th>#</th><th>Başlık</th><th>Host</th><th>Port</th><th>Güvenlik</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($conn->query("SELECT * FROM smtp_ayarlar")->fetchAll(PDO::FETCH_ASSOC) as $smtp): ?>
                        <tr>
                            <td style="color:#94a3b8;"><?= $smtp['id'] ?></td>
                            <td><?= htmlspecialchars($smtp['baslik']) ?></td>
                            <td style="font-size:12px;color:#64748b;"><?= htmlspecialchars($smtp['smtp_host']) ?></td>
                            <td><?= $smtp['smtp_port'] ?></td>
                            <td><span class="badge-modern badge-info"><?= strtoupper($smtp['smtp_secure']) ?></span></td>
                            <td>
                                <a href="smtp_duzenle.php?id=<?= $smtp['id'] ?>" class="btn btn-sm btn-primary">Düzenle</a>
                                <a href="smtp_sil.php?id=<?= $smtp['id'] ?>" onclick="return confirm('Silmek istediğinize emin misiniz?')" class="btn btn-sm btn-danger">Sil</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-md-6 mb-4">
        <div class="card">
            <div class="card-header"><i class="fas fa-file-code" style="color:#6366f1;margin-right:8px;"></i>Şablonlar</div>
            <div class="card-body p-0">
                <table class="table mb-0">
                    <thead><tr><th>#</th><th>Başlık</th><th></th></tr></thead>
                    <tbody>
                        <?php foreach ($conn->query("SELECT id, baslik FROM sablonlar")->fetchAll(PDO::FETCH_ASSOC) as $sablon): ?>
                        <tr>
                            <td style="color:#94a3b8;"><?= $sablon['id'] ?></td>
                            <td><?= htmlspecialchars($sablon['baslik']) ?></td>
                            <td>
                                <a href="goruntule_sablon.php?id=<?= $sablon['id'] ?>" target="_blank" class="btn btn-sm btn-secondary">Önizle</a>
                                <a href="sablon_duzenle.php?id=<?= $sablon['id'] ?>" class="btn btn-sm btn-primary">Düzenle</a>
                                <a href="sablon_sil.php?id=<?= $sablon['id'] ?>" onclick="return confirm('Silmek istediğinize emin misiniz?')" class="btn btn-sm btn-danger">Sil</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?php
$domain = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http") . "://" . $_SERVER['HTTP_HOST'];
$stmt = $conn->query("SELECT ilan_kodu, ilan_urun_ismi FROM lists ORDER BY created_at DESC");
$ilanlarArr = [];
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $row['ilan_url'] = $domain . '/urun/' . $row['ilan_kodu'];
    $ilanlarArr[] = $row;
}
?>
<script>
const ilanlar = <?= json_encode($ilanlarArr, JSON_UNESCAPED_UNICODE) ?>;

function updateIlanHiddenInputs() {
    const val = document.getElementById('ilanSec').value;
    const ilan = ilanlar.find(i => i.ilan_kodu === val);
    document.getElementById('ilan_url_hidden').value = ilan ? ilan.ilan_url : '';
    document.getElementById('ilan_kodu_hidden').value = ilan ? ilan.ilan_kodu : '';
    window.secilenIlan = ilan || null;
}

function toggleCustomSmtpForm(val) {
    document.getElementById('customSmtpContainer').style.display = val === 'custom_smtp' ? 'block' : 'none';
}

function validateForm() {
    const file = document.getElementById("customHtml");
    if (file && file.files.length > 0 && file.files[0].size > 1048576) {
        alert("Dosya boyutu 1MB'den büyük olamaz.");
        return false;
    }
    return true;
}

async function showPreview(value) {
    const preview = document.getElementById("previewContainer");
    const content = document.getElementById("previewContent");
    const custom  = document.getElementById("customTemplateContainer");
    if (value === "custom") { preview.style.display="none"; custom.style.display="block"; return; }
    if (!value) { preview.style.display="none"; custom.style.display="none"; return; }
    const ilanKodu = document.getElementById("ilan_kodu_hidden").value.trim();
    const ilanUrl  = document.getElementById("ilan_url_hidden").value.trim();
    if (!ilanKodu) { content.innerHTML="<p style='color:#94a3b8;font-size:13px;'>Lütfen önce ilan seçin.</p>"; preview.style.display="block"; return; }
    try {
        const [tplRes, ilanRes] = await Promise.all([fetch(value), fetch(`ilan_bilgisi.php?ilan_kodu=${encodeURIComponent(ilanKodu)}`)]);
        let html = await tplRes.text();
        const ilan = await ilanRes.json();
        html = html.replace(/{{ilan_no}}/g, ilan.ilan_kodu||'').replace(/{{ilan_adi}}/g, ilan.ilan_urun_ismi||'').replace(/{{fiyat}}/g, ilan.urun_fiyati||'').replace(/{{ilan_url}}/g, ilanUrl);
        content.innerHTML = html;
        preview.style.display="block"; custom.style.display="none";
    } catch(e) { content.innerHTML=`<p style='color:#ef4444;font-size:13px;'>Önizleme yüklenemedi: ${e.message}</p>`; preview.style.display="block"; }
}

function testSMTP() {
    const id = document.getElementById("smtpSec").value;
    if (!id || id === 'custom_smtp') return alert("Lütfen bir SMTP ayarı seçin.");
    fetch(`smtp_test.php?smtp_id=${id}`).then(r=>r.json()).then(d=>alert(d.success?"SMTP bağlantısı başarılı":"Hata: "+d.error)).catch(()=>alert("Test sırasında hata oluştu."));
}

function mailLogTemizle() {
    Swal.fire({
        title: 'Logları temizle',
        text: 'Tüm mail logları silinecek. Emin misin?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Evet, temizle',
        cancelButtonText: 'İptal',
        confirmButtonColor: '#ef4444'
    }).then(r => {
        if (!r.isConfirmed) return;
        fetch('mail_log_temizle.php', { method: 'POST' })
            .then(r => r.json())
            .then(d => {
                if (d.success) {
                    Swal.fire({ icon:'success', title:'Temizlendi', timer:1200, showConfirmButton:false })
                        .then(() => location.reload());
                } else {
                    Swal.fire('Hata', d.message || 'Silinemedi', 'error');
                }
            });
    });
}
</script>

<?php require 'footer.php'; ?>
