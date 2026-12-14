<?php require 'header.php'; ?>
<style>
:root { --accent:#6366f1; }
/* Tablo */
#ilanTable { width:100%; min-width:1200px; border-collapse:separate; border-spacing:0; font-size:12px; }
#ilanTable thead th { background:#f8fafc; color:#64748b; font-weight:600; font-size:10.5px; text-transform:uppercase; letter-spacing:.5px; padding:8px 8px; border-bottom:2px solid #e2e8f0; white-space:nowrap; position:sticky; top:0; z-index:5; }
#ilanTable tbody td { padding:7px 8px; border-bottom:1px solid #f1f5f9; vertical-align:middle; color:#334155; }
#ilanTable tbody tr:hover td { background:#fafbff; }
#ilanTable tbody tr.completed-row td { background:#f0fdf4; }
#ilanTable tbody tr.selected-row td { background:#eef2ff; }
.tbl-wrap { overflow-x:auto; -webkit-overflow-scrolling:touch; cursor:grab; user-select:none; }
.tbl-wrap.dragging { cursor:grabbing; }
/* Badges */
.b { display:inline-flex; align-items:center; gap:4px; padding:3px 9px; border-radius:20px; font-size:11.5px; font-weight:600; white-space:nowrap; }
.b-green  { background:#dcfce7; color:#16a34a; }
.b-red    { background:#fee2e2; color:#dc2626; }
.b-blue   { background:#dbeafe; color:#2563eb; }
.b-yellow { background:#fef9c3; color:#ca8a04; }
.b-gray   { background:#f1f5f9; color:#64748b; }
.b-purple { background:#ede9fe; color:#7c3aed; }
/* Action btns */
.ab { display:inline-flex; align-items:center; justify-content:center; gap:5px; padding:5px 10px; border-radius:7px; font-size:12px; font-weight:500; border:none; cursor:pointer; transition:all .15s; white-space:nowrap; }
.ab-del   { background:#fee2e2; color:#dc2626; }
.ab-del:hover { background:#fecaca; }
.ab-edit  { background:#fef9c3; color:#ca8a04; }
.ab-edit:hover { background:#fef08a; }
.ab-img   { background:#dbeafe; color:#2563eb; }
.ab-img:hover { background:#bfdbfe; }
.ab-done  { background:#dcfce7; color:#16a34a; }
.ab-done:hover:not(:disabled) { background:#bbf7d0; }
.ab-done:disabled { background:#f1f5f9; color:#94a3b8; cursor:not-allowed; }
.ab-full  { background:#ede9fe; color:#7c3aed; }
.ab-full:hover { background:#ddd6fe; }
.ab-kargo { background:#cffafe; color:#0e7490; }
.ab-kargo:hover { background:#a5f3fc; }
/* Product img */
.prod-img { width:44px; height:34px; object-fit:contain; border-radius:5px; border:1px solid #e2e8f0; }
/* Link */
.prod-link { color:#6366f1; font-size:11.5px; text-decoration:none; word-break:break-all; }
.prod-link:hover { text-decoration:underline; }
/* Cargo logo */
.cargo-logo-sm { height:22px; max-width:60px; object-fit:contain; border-radius:3px; }
/* Form card */
.form-section { background:#f8fafc; border-radius:10px; padding:18px; margin-bottom:16px; border:1px solid #e2e8f0; }
.form-section-title { font-size:12px; font-weight:700; color:#64748b; text-transform:uppercase; letter-spacing:.8px; margin-bottom:14px; display:flex; align-items:center; gap:6px; }
/* Kargo table */
#kargoTable thead th { background:#6366f1; color:#fff; }
</style>

<!-- ═══ İLAN EKLE ═══ -->
<div class="row mb-4">
  <div class="col-12">
    <div class="card">
      <div class="card-header d-flex align-items-center justify-content-between">
        <span><i class="fas fa-plus-circle" style="color:#6366f1;margin-right:8px;"></i>İlan Ekle</span>
        <button class="btn btn-sm btn-primary" type="button" data-toggle="collapse" data-target="#ilanEkleForm">
          <i class="fas fa-chevron-down"></i>
        </button>
      </div>
      <div class="collapse" id="ilanEkleForm">
        <div class="card-body">
          <?php if (isset($_SESSION['success_message'])): ?>
            <div class="alert alert-success"><?= $_SESSION['success_message']; unset($_SESSION['success_message']); ?></div>
          <?php endif; ?>
          <?php if (isset($_SESSION['error_message'])): ?>
            <div class="alert alert-danger"><?= $_SESSION['error_message']; unset($_SESSION['error_message']); ?></div>
          <?php endif; ?>

          <form method="POST" action="addfunc.php" enctype="multipart/form-data">
            <div class="row">
              <div class="col-md-6">
                <div class="form-section">
                  <div class="form-section-title"><i class="fas fa-box"></i> Ürün Bilgileri</div>
                  <div class="form-group mb-3">
                    <label>Ürün Görseli</label>
                    <input type="file" name="urungorsel" class="form-control" accept=".jpg,.png,.jpeg" required>
                  </div>
                  <div class="form-group mb-3">
                    <label>Ürün İsmi</label>
                    <input type="text" name="urunisim" class="form-control" required>
                  </div>
                  <div class="form-group mb-3">
                    <label>Fiyat <small class="text-muted">(örn: 13500 veya 13500,50)</small></label>
                    <div class="input-group">
                      <input type="text" name="ilanurunfiyat" class="form-control" required>
                      <div class="input-group-append"><span class="input-group-text">₺</span></div>
                    </div>
                  </div>
                  <div class="form-group mb-0">
                    <label>İlan Kodu</label>
                    <input type="text" name="ilankodu" class="form-control" required>
                  </div>
                </div>
              </div>
              <div class="col-md-6">
                <div class="form-section">
                  <div class="form-section-title"><i class="fas fa-truck"></i> Teslimat & Kargo</div>
                  <div class="form-group mb-3">
                    <label>Teslimat Tipi</label>
                    <div class="d-flex gap-3" style="gap:16px;">
                      <div class="form-check">
                        <input class="form-check-input" type="radio" name="teslimat_tipi" id="tip_adresli" value="adresli" checked>
                        <label class="form-check-label" for="tip_adresli"><i class="fas fa-map-marker-alt text-danger"></i> Adresli</label>
                      </div>
                      <div class="form-check">
                        <input class="form-check-input" type="radio" name="teslimat_tipi" id="tip_kodlu" value="kodlu">
                        <label class="form-check-label" for="tip_kodlu"><i class="fas fa-key text-warning"></i> Kodlu</label>
                      </div>
                    </div>
                  </div>
                  <div id="adresli_alanlar">
                    <div class="form-group mb-2">
                      <label>Kargo Adresi</label>
                      <input type="text" name="teslimkargoadres" id="teslimkargoadres" class="form-control">
                    </div>
                  </div>
                  <div id="kodlu_alanlar" style="display:none;">
                    <div class="form-group mb-2">
                      <label>Teslim Kodu</label>
                      <input type="text" name="teslim_kodu" id="teslim_kodu" class="form-control" placeholder="Alıcıya gösterilecek kod">
                    </div>
                  </div>
                  <div class="form-group mb-2">
                    <label>Alıcı Adı Soyadı</label>
                    <div class="input-group">
                      <select id="alici_sec" class="form-control" onchange="aliciDoldur(this)">
                        <option value="">— Kayıtlı alıcıdan seç —</option>
                        <?php
                          try {
                            $alicilarForm = $conn->query("SELECT * FROM alicilar ORDER BY ad_soyad ASC")->fetchAll(PDO::FETCH_ASSOC);
                            foreach ($alicilarForm as $al):
                          ?>
                          <option value="<?= $al['id'] ?>"
                            data-ad="<?= htmlspecialchars($al['ad_soyad']) ?>"
                            data-tel="<?= htmlspecialchars($al['telefon'] ?? '') ?>"
                            data-kod="<?= htmlspecialchars($al['teslim_kodu'] ?? '') ?>">
                            <?= htmlspecialchars($al['ad_soyad']) ?><?= $al['telefon'] ? ' — '.$al['telefon'] : '' ?>
                          </option>
                          <?php endforeach; } catch(Exception $e) {} ?>
                      </select>
                    </div>
                    <!-- Adres seçimi (alıcı seçilince dolar) -->
                    <select id="alici_adres_sec" class="form-control mt-1" style="display:none;" onchange="adresDoldur(this)">
                      <option value="">— Kayıtlı adres seç —</option>
                    </select>
                    <input type="text" name="teslimkargoadsoyad" id="teslimkargoadsoyad" class="form-control mt-1" placeholder="veya manuel gir">
                  </div>
                  <div class="form-group mb-2">
                    <label>Telefon</label>
                    <input type="text" name="teslimkargonumara" id="teslimkargonumara" class="form-control" placeholder="05xxxxxxxxx">
                  </div>
                  <div class="form-group mb-0">
                    <label>Kargo Şirketi</label>
                    <?php
                      $kargo_stmt = $conn->query("SELECT id, sirket_adi, varsayilan FROM kargo_sirketleri WHERE aktif = 1 ORDER BY varsayilan DESC, sirket_adi ASC");
                      $kargo_sirketleri = $kargo_stmt->fetchAll(PDO::FETCH_ASSOC);
                    ?>
                    <select name="kargo_sirketi_id" id="kargo_sirketi_id" class="form-control">
                      <option value="">-- Seçin --</option>
                      <?php foreach ($kargo_sirketleri as $ks): ?>
                        <option value="<?= $ks['id'] ?>" data-isim="<?= htmlspecialchars($ks['sirket_adi']) ?>" <?= $ks['varsayilan'] ? 'selected' : '' ?>>
                          <?= htmlspecialchars($ks['sirket_adi']) ?>
                        </option>
                      <?php endforeach; ?>
                    </select>
                    <input type="hidden" name="kargo_sirketi" id="kargo_sirketi_hidden">
                  </div>
                </div>
              </div>
            </div>
            <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> İlan Ekle</button>
          </form>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- ═══ İLAN LİSTESİ ═══ -->
<div class="row mb-4">
  <div class="col-12">
    <div class="card">
      <div class="card-header d-flex align-items-center justify-content-between flex-wrap" style="gap:8px;">
        <span><i class="fas fa-list" style="color:#6366f1;margin-right:8px;"></i>İlan Listesi</span>
        <div class="d-flex align-items-center" style="gap:8px;flex-wrap:wrap;">
          <span id="selectedCount" class="b b-purple" style="display:none;">0 seçildi</span>
          <button id="selectAllBtn" class="btn btn-sm btn-outline-primary"><i class="fas fa-check-square"></i> Tümünü Seç</button>
          <button id="deleteSelectedBtn" class="btn btn-sm btn-danger" disabled><i class="fas fa-trash"></i> Seçilenleri Sil</button>
        </div>
      </div>
      <div class="card-body p-0">
        <div class="tbl-wrap">
          <table id="ilanTable">
            <thead>
              <tr>
                <th style="width:30px;"><input type="checkbox" id="selectAll"></th>
                <th style="width:34px;">ID</th>
                <th style="width:46px;">Görsel</th>
                <th style="width:140px;">Ürün</th>
                <th style="width:70px;">Fiyat</th>
                <th style="width:90px;">İlan Kodu</th>
                <th style="width:80px;">Link</th>
                <th style="width:110px;">Kargo Takip</th>
                <th style="width:100px;">Kargo Şirketi</th>
                <th style="width:80px;">Banka</th>
                <th style="width:130px;">IBAN</th>
                <th style="width:100px;">Hesap Sahibi</th>
                <th style="width:120px;">Alıcı Adres</th>
                <th style="width:85px;">Alıcı Tel</th>
                <th style="width:100px;">Alıcı Adı</th>
                <th style="width:185px;">İşlemler</th>
              </tr>
            </thead>
            <tbody>
<?php
$domain = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? 'https' : 'http') . '://' . $_SERVER['HTTP_HOST'];
$rows = $conn->query("SELECT * FROM lists ORDER BY id DESC")->fetchAll(PDO::FETCH_ASSOC);
foreach ($rows as $row):
  $is_completed = ($row['payment_status'] ?? '') === 'completed';
  $stmtK = $conn->prepare("SELECT id, takip_kodu, son_durum FROM kargo_takip WHERE ilan_id = ?");
  $stmtK->execute([$row['id']]);
  $kargoKayit = $stmtK->fetch(PDO::FETCH_ASSOC);
  // Kodlu tipte kargo_takip tablosuna kayıt düşmez, lists.kargo_takip_kodu'na bakarak da aktif et
  if (!$kargoKayit && !empty($row['kargo_takip_kodu'])) {
    $kargoKayit = ['id' => null, 'takip_kodu' => $row['kargo_takip_kodu'], 'son_durum' => $row['kargo_takip_kodu']];
  }
  $tip = $row['teslimat_tipi'] ?? 'adresli';
  $rowClass = $is_completed ? 'completed-row' : '';
?>
              <tr class="<?= $rowClass ?>">
                <td><input type="checkbox" class="row-checkbox" value="<?= $row['id'] ?>"></td>
                <td style="color:#94a3b8;font-size:12px;"><?= $row['id'] ?></td>
                <td><img src="<?= htmlspecialchars($row['ilan_gorseli']) ?>" class="prod-img" alt=""></td>
                <td>
                  <div style="font-weight:600;font-size:13px;color:#1e293b;line-height:1.3;">
                    <?= htmlspecialchars(mb_substr($row['ilan_urun_ismi'], 0, 40)) ?>
                  </div>
                  <?php if ($is_completed): ?>
                    <span class="b b-green" style="margin-top:3px;"><i class="fas fa-check"></i> Tamamlandı</span>
                  <?php endif; ?>
                </td>
                <td style="font-weight:700;color:#6366f1;"><?= number_format(floatval($row['urun_fiyati']), 0, ',', '.') ?> ₺</td>
                <td><code style="font-size:11px;background:#f1f5f9;padding:2px 6px;border-radius:4px;"><?= htmlspecialchars($row['ilan_kodu']) ?></code></td>
                <td><a href="<?= $domain ?>/urun/<?= htmlspecialchars($row['ilan_kodu']) ?>" target="_blank" class="prod-link" title="<?= $domain ?>/urun/<?= htmlspecialchars($row['ilan_kodu']) ?>"><i class="fas fa-external-link-alt"></i> Aç</a></td>
                <td>
                  <?php if ($kargoKayit): ?>
                    <?php
                      $durum = $kargoKayit['son_durum'] ?? $kargoKayit['takip_kodu'];
                      // "Kullanıcı Ekledi" ise takip kodunu göster
                      if ($durum === 'Kullanıcı Ekledi' || empty($durum)) $durum = $kargoKayit['takip_kodu'];
                      $bc = str_contains($durum,'TESLİM') ? 'b-green' : (str_contains($durum,'İADE') ? 'b-red' : 'b-blue');
                    ?>
                    <span class="b <?= $bc ?>" style="margin-bottom:4px;display:inline-flex;font-family:monospace;"><?= htmlspecialchars($durum) ?></span><br>
                    <?php if ($tip === 'adresli' && $kargoKayit['id']): ?>
                    <button class="ab ab-kargo kargo-sorgula-btn" data-id="<?= $row['id'] ?>" data-urunadi="<?= htmlspecialchars($row['ilan_urun_ismi']) ?>" data-takipkodu="<?= $kargoKayit['takip_kodu'] ?>">
                      <i class="fas fa-search"></i> Sorgula
                    </button>
                    <?php endif; ?>
                  <?php elseif ($tip === 'adresli'): ?>
                    <span class="b b-yellow" style="margin-bottom:4px;display:inline-flex;"><i class="fas fa-clock"></i> Bekleniyor</span><br>
                    <button class="ab ab-kargo kargo-ekle-btn" data-id="<?= $row['id'] ?>" data-urunadi="<?= htmlspecialchars($row['ilan_urun_ismi']) ?>">
                      <i class="fas fa-truck"></i> Kargo Ekle
                    </button>
                  <?php else: ?>
                    <span class="b b-gray"><i class="fas fa-key"></i> Kodlu — Bekleniyor</span>
                  <?php endif; ?>
                </td>
                <td>
                  <?php if (!empty($row['kargo_sirketi_id'])): ?>
                    <?php
                      $logoStmt = $conn->prepare("SELECT logo_url FROM kargo_sirketleri WHERE id = ?");
                      $logoStmt->execute([$row['kargo_sirketi_id']]);
                      $logoUrl = $logoStmt->fetchColumn();
                    ?>
                    <div style="display:flex;align-items:center;gap:6px;">
                      <?php if ($logoUrl): ?>
                        <img src="../urun/<?= htmlspecialchars($logoUrl) ?>" class="cargo-logo-sm" alt="">
                      <?php endif; ?>
                      <span class="b b-green"><?= htmlspecialchars($row['kargo_sirketi']) ?></span>
                    </div>
                  <?php else: ?>
                    <span class="b b-red"><i class="fas fa-xmark"></i> Yok</span>
                  <?php endif; ?>
                </td>
                <td><?= !empty($row['bank_name']) ? '<span class="b b-green">'.htmlspecialchars($row['bank_name']).'</span>' : '<span class="b b-gray">—</span>' ?></td>
                <td style="font-size:11px;font-family:monospace;"><?= htmlspecialchars($row['iban_number'] ?? '—') ?></td>
                <td><?= htmlspecialchars($row['account_name'] ?? '—') ?></td>
                <td style="font-size:12px;max-width:160px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;" title="<?= htmlspecialchars($row['kargo_adres_teslim'] ?? '') ?>"><?= htmlspecialchars($row['kargo_adres_teslim'] ?? '—') ?></td>
                <td style="font-size:12px;"><?= htmlspecialchars($row['kargo_numara_teslim'] ?? '—') ?></td>
                <td style="font-size:12px;"><?= htmlspecialchars($row['kargo_alici_isim'] ?? '—') ?></td>
                <td>
                  <div style="display:flex;flex-wrap:wrap;gap:4px;">
                    <button class="ab ab-full" onclick="editIlanFull(<?= $row['id'] ?>)"><i class="fas fa-pen-to-square"></i> Düzenle</button>
                    <?php if (!$is_completed): ?>
                      <button class="ab ab-img" onclick="editImage(<?= $row['id'] ?>)"><i class="fas fa-image"></i></button>
                      <button class="ab ab-done" onclick="completeOrder(<?= $row['id'] ?>, '<?= $row['ilan_kodu'] ?>')" <?= empty($kargoKayit) ? 'disabled' : '' ?>>
                        <i class="fas fa-check-circle"></i> Tamamla
                      </button>
                    <?php endif; ?>
                    <button class="ab" style="background:#fce7f3;color:#be185d;" onclick="openMailModal('<?= htmlspecialchars($row['ilan_kodu']) ?>', '<?= htmlspecialchars(addslashes($row['ilan_urun_ismi'])) ?>')">
                      <i class="fas fa-envelope"></i> Mail
                    </button>
                    <a href="delete.php?id=<?= $row['id'] ?>" class="ab ab-del" onclick="return confirm('Silmek istediğinize emin misiniz?')"><i class="fas fa-trash"></i></a>
                  </div>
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

<!-- ═══ ALICI LİSTESİ ═══ -->
<div class="row mb-4">
  <div class="col-12">
    <div class="card">
      <div class="card-header d-flex align-items-center justify-content-between">
        <span><i class="fas fa-address-book" style="color:#6366f1;margin-right:8px;"></i>Alıcılar</span>
        <button class="btn btn-sm btn-success" data-toggle="modal" data-target="#yeniAliciModal">
          <i class="fas fa-plus"></i> Alıcı Ekle
        </button>
      </div>
      <div class="card-body p-0">
        <table class="table mb-0" id="aliciTable">
          <thead><tr><th>#</th><th>Ad Soyad</th><th>Telefon</th><th>Teslim Kodları</th><th></th></tr></thead>
          <tbody>
            <?php
            $conn->exec("CREATE TABLE IF NOT EXISTS `alicilar` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `ad_soyad` varchar(255) NOT NULL,
              `telefon` varchar(30) DEFAULT NULL,
              `teslim_kodu` varchar(255) DEFAULT NULL,
              `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
              PRIMARY KEY (`id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $conn->exec("CREATE TABLE IF NOT EXISTS `alici_kodlar` (
              `id` int(11) NOT NULL AUTO_INCREMENT,
              `alici_id` int(11) NOT NULL,
              `kod` varchar(255) NOT NULL,
              `etiket` varchar(100) DEFAULT NULL,
              `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
              PRIMARY KEY (`id`),
              KEY `idx_alici` (`alici_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
            $alicilar = $conn->query("
              SELECT a.*, COUNT(ak.id) AS kod_sayisi
              FROM alicilar a
              LEFT JOIN alici_kodlar ak ON ak.alici_id = a.id
              GROUP BY a.id
              ORDER BY a.id DESC
            ")->fetchAll(PDO::FETCH_ASSOC);
            foreach ($alicilar as $a):
            ?>
            <tr>
              <td style="color:#94a3b8;"><?= $a['id'] ?></td>
              <td style="font-weight:600;"><?= htmlspecialchars($a['ad_soyad']) ?></td>
              <td style="font-family:monospace;font-size:12px;"><?= htmlspecialchars($a['telefon'] ?? '—') ?></td>
              <td>
                <?php
                  $toplamKod = $a['kod_sayisi'];
                  if ($a['teslim_kodu'] && $toplamKod == 0) $toplamKod = 1;
                ?>
                <span class="b b-yellow" style="font-size:11px;">
                  <i class="fas fa-key"></i> <?= $toplamKod ?> kod
                </span>
              </td>
              <td>
                <button class="btn btn-sm btn-warning edit-alici"
                  data-id="<?= $a['id'] ?>"
                  data-ad="<?= htmlspecialchars($a['ad_soyad']) ?>"
                  data-tel="<?= htmlspecialchars($a['telefon'] ?? '') ?>"
                  data-kod="<?= htmlspecialchars($a['teslim_kodu'] ?? '') ?>">
                  <i class="fas fa-edit"></i> Düzenle
                </button>
                <button class="btn btn-sm btn-danger delete-alici" data-id="<?= $a['id'] ?>"><i class="fas fa-trash"></i></button>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- ═══ MAİL GÖNDER MODAL ═══ -->
<div class="modal fade" id="mailGonderModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content" style="border-radius:14px;border:none;box-shadow:0 20px 60px rgba(0,0,0,.15);">
      <div class="modal-header" style="background:#be185d;color:#fff;border-radius:14px 14px 0 0;">
        <h5 class="modal-title"><i class="fas fa-envelope"></i> Mail Gönder — <span id="mailModalIlanAdi" style="font-size:13px;opacity:.85;"></span></h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="mailModalIlanKodu">
        <div class="form-group mb-3">
          <label>Alıcı Mail Adresi</label>
          <input type="email" id="mailModalAlici" class="form-control" placeholder="ornek@mail.com" required>
        </div>
        <div class="form-group mb-3">
          <label>SMTP Seç</label>
          <select id="mailModalSmtp" class="form-control">
            <option value="">-- SMTP Seçin --</option>
            <?php foreach ($conn->query("SELECT id, baslik FROM smtp_ayarlar")->fetchAll(PDO::FETCH_ASSOC) as $s): ?>
              <option value="<?= $s['id'] ?>"><?= htmlspecialchars($s['baslik']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="form-group mb-0">
          <label>Şablon Seç</label>
          <select id="mailModalSablon" class="form-control">
            <option value="">-- Şablon Seçin --</option>
            <?php foreach ($conn->query("SELECT id, baslik, sablon_yolu FROM sablonlar")->fetchAll(PDO::FETCH_ASSOC) as $sb): ?>
              <option value="<?= htmlspecialchars($sb['sablon_yolu']) ?>"><?= htmlspecialchars($sb['baslik']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">İptal</button>
        <button type="button" class="btn btn-primary" id="mailGonderBtn" style="background:#be185d;border-color:#be185d;">
          <i class="fas fa-paper-plane"></i> Gönder
        </button>
      </div>
    </div>
  </div>
</div>

<!-- ═══ KARGO ŞİRKETLERİ ═══ -->
<div class="row mb-4">
  <div class="col-12">
    <div class="card">
      <div class="card-header d-flex align-items-center justify-content-between">
        <span><i class="fas fa-truck" style="color:#6366f1;margin-right:8px;"></i>Kargo Şirketleri</span>
        <button class="btn btn-sm btn-success" data-toggle="modal" data-target="#yeniKargoModal">
          <i class="fas fa-plus"></i> Yeni Ekle
        </button>
      </div>
      <div class="card-body p-0">
        <table class="table mb-0" id="kargoTable">
          <thead><tr><th>#</th><th>Logo</th><th>Şirket</th><th>Durum</th><th>Varsayılan</th><th></th></tr></thead>
          <tbody>
            <?php
            $kargolar = $conn->query("SELECT * FROM kargo_sirketleri ORDER BY varsayilan DESC, sirket_adi ASC");
            while ($k = $kargolar->fetch(PDO::FETCH_ASSOC)):
            ?>
            <tr data-id="<?= $k['id'] ?>">
              <td style="color:#94a3b8;"><?= $k['id'] ?></td>
              <td><img src="../urun/<?= htmlspecialchars($k['logo_url']) ?>" style="height:28px;object-fit:contain;" alt=""></td>
              <td style="font-weight:600;"><?= htmlspecialchars($k['sirket_adi']) ?></td>
              <td><?= $k['aktif'] ? '<span class="b b-green">Aktif</span>' : '<span class="b b-gray">Pasif</span>' ?></td>
              <td>
                <?php if ($k['varsayilan']): ?>
                  <span class="b b-purple"><i class="fas fa-check"></i> Varsayılan</span>
                <?php else: ?>
                  <button class="btn btn-sm btn-outline-secondary set-default" data-id="<?= $k['id'] ?>">Varsayılan Yap</button>
                <?php endif; ?>
              </td>
              <td>
                <button class="btn btn-sm btn-warning edit-cargo" data-id="<?= $k['id'] ?>"><i class="fas fa-edit"></i></button>
                <button class="btn btn-sm btn-danger delete-cargo" data-id="<?= $k['id'] ?>"><i class="fas fa-trash"></i></button>
              </td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>
</div>

<!-- ═══ MODALLER ═══ -->

<!-- ═══ YENİ ALICI MODAL ═══ -->
<div class="modal fade" id="yeniAliciModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header"><h5 class="modal-title"><i class="fas fa-user-plus"></i> Alıcı Ekle</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
      <form id="yeniAliciForm">
        <div class="modal-body">
          <div class="form-group mb-2"><label>Ad Soyad</label><input type="text" class="form-control" name="ad_soyad" required placeholder="Ahmet Yılmaz"></div>
          <div class="form-group mb-2"><label>Telefon</label><input type="text" class="form-control" name="telefon" placeholder="05xxxxxxxxx"></div>
          <div class="form-group mb-0">
            <label>Teslim Kodu <small class="text-muted">(isteğe bağlı, sonradan eklenebilir)</small></label>
            <input type="text" class="form-control" name="teslim_kodu" placeholder="D32 227 009 70">
          </div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">İptal</button><button type="submit" class="btn btn-primary">Kaydet</button></div>
      </form>
    </div>
  </div>
</div>

<!-- ═══ ALICI DÜZENLE MODAL ═══ -->
<div class="modal fade" id="duzenleAliciModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-user-edit"></i> Alıcı Düzenle — <span id="editAliciAdBaslik" style="font-size:13px;color:#6366f1;"></span></h5>
        <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <form id="duzenleAliciForm">
        <input type="hidden" name="id" id="editAliciId">
        <div class="modal-body">
          <div class="form-group mb-2"><label>Ad Soyad</label><input type="text" class="form-control" name="ad_soyad" id="editAliciAd" required></div>
          <div class="form-group mb-3"><label>Telefon</label><input type="text" class="form-control" name="telefon" id="editAliciTel"></div>

          <hr style="margin:0 0 14px;">
          <div style="font-size:12px;font-weight:700;color:#64748b;text-transform:uppercase;letter-spacing:.6px;margin-bottom:10px;">
            <i class="fas fa-key" style="color:#f59e0b;margin-right:5px;"></i> Teslim Kodları
          </div>

          <!-- Kayıtlı kodlar listesi -->
          <div id="editKodListesi" style="margin-bottom:10px;">
            <div class="text-center py-2 text-muted" style="font-size:12px;"><i class="fas fa-spinner fa-spin"></i> Yükleniyor...</div>
          </div>

          <!-- Ekstra kod ekle satırı -->
          <div style="display:flex;gap:6px;align-items:center;">
            <input type="text" id="yeniKodInput" class="form-control form-control-sm" placeholder="Yeni teslim kodu gir..." style="flex:1;">
            <input type="text" id="yeniKodEtiket" class="form-control form-control-sm" placeholder="Etiket (opsiyonel)" style="width:130px;">
            <button type="button" class="btn btn-sm btn-success" id="kodEkleBtn" style="white-space:nowrap;">
              <i class="fas fa-plus"></i> Ekle
            </button>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">İptal</button>
          <button type="submit" class="btn btn-primary">Güncelle</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- ═══ KARGO TAKIP EKLE ═══ -->
<div class="modal fade" id="kargoTakipModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content" style="border-radius:14px;border:none;box-shadow:0 20px 60px rgba(0,0,0,.15);">
      <div class="modal-header" style="background:#0e7490;color:#fff;border-radius:14px 14px 0 0;">
        <h5 class="modal-title"><i class="fas fa-truck"></i> Kargo Takip Numarası</h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <form id="kargoTakipForm">
        <input type="hidden" name="ilan_id" id="takipIlanId">
        <div class="modal-body">
          <p class="font-weight-bold mb-3" id="takipUrunAdi"></p>
          <div class="form-group">
            <label>Takip Numarası</label>
            <input type="text" class="form-control" id="takipKodu" name="takip_kodu" placeholder="Örnek: 6046700745440" required>
            <small class="text-muted">Sadece rakamları girin.</small>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-dismiss="modal">İptal</button>
          <button type="submit" class="btn btn-info"><i class="fas fa-search"></i> Sorgula ve Kaydet</button>
        </div>
      </form>
    </div>
  </div>
</div>

<!-- Kargo Detay -->
<div class="modal fade" id="kargoDetayModal" tabindex="-1" role="dialog" aria-hidden="true" data-backdrop="static">
  <div class="modal-dialog modal-xl modal-dialog-centered" role="document">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header bg-info text-white" id="kargoDetayHeader" style="border-radius:14px 14px 0 0;">
        <h5 class="modal-title" id="kargoDetayTitle"><i class="fas fa-truck"></i> Kargo Takip Detayı</h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body" id="kargoDetayBody">
        <div class="text-center py-5"><div class="spinner-border text-primary"></div><p class="mt-2">Yükleniyor...</p></div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">Kapat</button>
        <button type="button" class="btn btn-primary" id="refreshKargoBtn"><i class="fas fa-sync-alt"></i> Yenile</button>
      </div>
    </div>
  </div>
</div>

<!-- Yeni Kargo -->
<div class="modal fade" id="yeniKargoModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header"><h5 class="modal-title">Yeni Kargo Şirketi</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
      <form id="yeniKargoForm" enctype="multipart/form-data">
        <div class="modal-body">
          <div class="form-group"><label>Şirket Adı</label><input type="text" class="form-control" name="sirket_adi" required></div>
          <div class="form-group"><label>Logo</label><input type="file" class="form-control-file" name="logo" accept="image/*"></div>
          <div class="form-check mb-2"><input type="checkbox" class="form-check-input" name="aktif" id="aktifCheck" checked><label class="form-check-label" for="aktifCheck">Aktif</label></div>
          <div class="form-check"><input type="checkbox" class="form-check-input" name="varsayilan" id="varsayilanCheck"><label class="form-check-label" for="varsayilanCheck">Varsayılan</label></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">İptal</button><button type="submit" class="btn btn-primary">Kaydet</button></div>
      </form>
    </div>
  </div>
</div>

<!-- Kargo Düzenle -->
<div class="modal fade" id="duzenleKargoModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" role="document">
    <div class="modal-content" style="border-radius:14px;border:none;">
      <div class="modal-header"><h5 class="modal-title">Kargo Şirketini Düzenle</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
      <form id="duzenleKargoForm" enctype="multipart/form-data">
        <input type="hidden" name="id" id="editKargoId">
        <div class="modal-body">
          <div class="form-group"><label>Şirket Adı</label><input type="text" class="form-control" name="sirket_adi" id="editSirketAdi" required></div>
          <div class="form-group"><label>Logo</label><input type="file" class="form-control-file" name="logo" accept="image/*"><small class="text-muted">Mevcut: <span id="currentLogo"></span></small></div>
          <div class="form-check mb-2"><input type="checkbox" class="form-check-input" name="aktif" id="editAktifCheck"><label class="form-check-label" for="editAktifCheck">Aktif</label></div>
          <div class="form-check"><input type="checkbox" class="form-check-input" name="varsayilan" id="editVarsayilanCheck"><label class="form-check-label" for="editVarsayilanCheck">Varsayılan</label></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">İptal</button><button type="submit" class="btn btn-primary">Güncelle</button></div>
      </form>
    </div>
  </div>
</div>

<!-- İlan Düzenle -->
<div class="modal fade" id="ilanDuzenleModal" tabindex="-1" role="dialog" aria-hidden="true">
  <div class="modal-dialog modal-lg modal-dialog-centered" role="document">
    <div class="modal-content" style="border-radius:14px;border:none;box-shadow:0 20px 60px rgba(0,0,0,.15);">
      <div class="modal-header" style="background:#6366f1;color:#fff;border-radius:14px 14px 0 0;">
        <h5 class="modal-title"><i class="fas fa-pen-to-square"></i> İlan Düzenle <small id="ilanDuzenleBaslik" style="opacity:.7;font-size:13px;"></small></h5>
        <button type="button" class="close text-white" data-dismiss="modal"><span>&times;</span></button>
      </div>
      <div class="modal-body">
        <input type="hidden" id="duzenle_id">
        <div class="row">
          <div class="col-md-6">
            <div class="form-section">
              <div class="form-section-title"><i class="fas fa-box"></i> Ürün Bilgileri</div>
              <div class="form-group mb-2"><label>Ürün İsmi</label><input id="duzenle_isim" class="form-control"></div>
              <div class="form-group mb-2"><label>Fiyat</label><div class="input-group"><input id="duzenle_fiyat" class="form-control"><div class="input-group-append"><span class="input-group-text">₺</span></div></div></div>
              <div class="form-group mb-2"><label>İlan Kodu</label><input id="duzenle_kod" class="form-control"></div>
              <div class="form-group mb-0"><label>Görsel URL</label><input id="duzenle_gorsel" class="form-control"></div>
            </div>
          </div>
          <div class="col-md-6">
            <div class="form-section">
              <div class="form-section-title"><i class="fas fa-truck"></i> Kargo Bilgileri</div>
              <div class="form-group mb-2">
                <label>Teslimat Tipi</label>
                <div class="d-flex" style="gap:16px;">
                  <div class="form-check"><input class="form-check-input" type="radio" name="duzenle_teslimat_tipi" id="duzenle_tip_adresli" value="adresli"><label class="form-check-label" for="duzenle_tip_adresli"><i class="fas fa-map-marker-alt text-danger"></i> Adresli</label></div>
                  <div class="form-check"><input class="form-check-input" type="radio" name="duzenle_teslimat_tipi" id="duzenle_tip_kodlu" value="kodlu"><label class="form-check-label" for="duzenle_tip_kodlu"><i class="fas fa-key text-warning"></i> Kodlu</label></div>
                </div>
              </div>
              <div class="form-group mb-2">
                <label>Kargo Şirketi</label>
                <select id="duzenle_kargo_sirketi_id" class="form-control">
                  <option value="">-- Seçin --</option>
                  <?php foreach ($kargo_sirketleri ?? [] as $ks): ?>
                    <option value="<?= $ks['id'] ?>" data-isim="<?= htmlspecialchars($ks['sirket_adi']) ?>"><?= htmlspecialchars($ks['sirket_adi']) ?></option>
                  <?php endforeach; ?>
                </select>
              </div>
              <div class="form-group mb-2"><label>Alıcı Adı Soyadı</label><input id="duzenle_alici" class="form-control"></div>
              <div class="form-group mb-2"><label>Telefon</label><input id="duzenle_telefon" class="form-control" placeholder="05xxxxxxxxx"></div>
              <div class="form-group mb-0" id="duzenle_adres_grup"><label>Kargo Adresi</label><textarea id="duzenle_adres" class="form-control" rows="2"></textarea></div>
              <div class="form-group mb-0" id="duzenle_kod_grup" style="display:none;"><label><i class="fas fa-key text-warning"></i> Teslim Kodu</label><input id="duzenle_teslim_kodu" class="form-control" placeholder="Alıcıya gösterilecek kod"></div>
            </div>
          </div>
        </div>
        <div class="form-section mt-3">
          <div class="form-section-title"><i class="fas fa-university"></i> Banka Bilgileri</div>
          <div class="row">
            <div class="col-md-4"><div class="form-group mb-0"><label>Banka</label><input id="duzenle_banka" class="form-control"></div></div>
            <div class="col-md-4"><div class="form-group mb-0"><label>IBAN</label><input id="duzenle_iban" class="form-control"></div></div>
            <div class="col-md-4"><div class="form-group mb-0"><label>Hesap Sahibi</label><input id="duzenle_account_name" class="form-control"></div></div>
          </div>
        </div>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-dismiss="modal">İptal</button>
        <button type="button" class="btn btn-primary" id="ilanDuzenleKaydetBtn"><i class="fas fa-save"></i> Kaydet</button>
      </div>
    </div>
  </div>
</div>

<script>
$(document).ready(function() {

  // ── Form toggle: teslimat tipi (ilan ekle) ──
  document.querySelectorAll('input[name="teslimat_tipi"]').forEach(r => {
    r.addEventListener('change', function() {
      const adresli = this.value === 'adresli';
      document.getElementById('adresli_alanlar').style.display = adresli ? 'block' : 'none';
      document.getElementById('kodlu_alanlar').style.display   = adresli ? 'none'  : 'block';
      document.getElementById('teslimkargoadres').required = adresli;
      document.getElementById('teslim_kodu').required = !adresli;
    });
  });
  document.getElementById('teslimkargoadres').required = true;
  document.getElementById('teslim_kodu').required = false;

  // Kargo şirketi hidden
  const kargoSel = document.getElementById('kargo_sirketi_id');
  function syncKargoHidden() {
    const opt = kargoSel.options[kargoSel.selectedIndex];
    document.getElementById('kargo_sirketi_hidden').value = opt ? (opt.dataset.isim || '') : '';
  }
  kargoSel.addEventListener('change', syncKargoHidden);
  syncKargoHidden();

  // ── Toplu seçim ──
  const selectAllCb = document.getElementById('selectAll');
  const selectAllBtn = document.getElementById('selectAllBtn');
  const delSelBtn = document.getElementById('deleteSelectedBtn');
  const selCount = document.getElementById('selectedCount');

  function updateCount() {
    const n = document.querySelectorAll('.row-checkbox:checked').length;
    selCount.textContent = n + ' seçildi';
    selCount.style.display = n > 0 ? 'inline-flex' : 'none';
    delSelBtn.disabled = n === 0;
  }
  selectAllBtn.addEventListener('click', () => {
    document.querySelectorAll('.row-checkbox').forEach(cb => { cb.checked = true; cb.closest('tr').classList.add('selected-row'); });
    selectAllCb.checked = true; updateCount();
  });
  selectAllCb.addEventListener('change', function() {
    document.querySelectorAll('.row-checkbox').forEach(cb => { cb.checked = this.checked; cb.closest('tr').classList.toggle('selected-row', this.checked); });
    updateCount();
  });
  $(document).on('change', '.row-checkbox', function() {
    this.closest('tr').classList.toggle('selected-row', this.checked);
    selectAllCb.checked = [...document.querySelectorAll('.row-checkbox')].every(c => c.checked);
    updateCount();
  });
  delSelBtn.addEventListener('click', () => {
    const ids = [...document.querySelectorAll('.row-checkbox:checked')].map(c => parseInt(c.value));
    if (!ids.length) return;
    Swal.fire({ title:'Emin misiniz?', text:`${ids.length} ilan silinecek!`, icon:'warning', showCancelButton:true, confirmButtonColor:'#ef4444', confirmButtonText:'Evet, sil!', cancelButtonText:'İptal' })
      .then(r => { if (!r.isConfirmed) return;
        fetch('bulk_delete.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({ids}) })
          .then(r=>r.json()).then(d => { if(d.success) Swal.fire('Silindi!',d.message,'success').then(()=>location.reload()); else Swal.fire('Hata!',d.message,'error'); });
      });
  });

  // ── Kargo sorgula ──
  $(document).on('click', '.kargo-sorgula-btn', function() {
    const id = $(this).data('id'), takipKodu = $(this).data('takipkodu');
    $('#kargoDetayModal').modal('show');
    $('#kargoDetayBody').html('<div class="text-center py-5"><div class="spinner-border text-primary"></div><p class="mt-2">Yükleniyor...</p></div>');
    fetch('kargo_detay.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({ilan_id:id, takip_kodu:takipKodu}) })
      .then(r=>r.json()).then(d => {
        if (d.success) {
          $('#kargoDetayBody').html(d.html);
          const hdr = $('#kargoDetayHeader');
          hdr.removeClass('bg-info bg-success bg-danger text-white');
          if (d.teslim_durumu?.includes('TESLİM')) hdr.addClass('bg-success text-white');
          else if (d.teslim_durumu?.includes('İADE')) hdr.addClass('bg-danger text-white');
          else hdr.addClass('bg-info text-white');
        } else {
          $('#kargoDetayBody').html(`<div class="alert alert-danger m-3"><i class="fas fa-exclamation-triangle"></i> ${d.message||'Bilgi alınamadı'}</div>`);
        }
      }).catch(e => $('#kargoDetayBody').html(`<div class="alert alert-danger m-3">Hata: ${e.message}</div>`));
  });

  // ── Kargo ekle ──
  $(document).on('click', '.kargo-ekle-btn', function() {
    $('#takipIlanId').val($(this).data('id'));
    $('#takipUrunAdi').text($(this).data('urunadi'));
    $('#takipKodu').val('');
    $('#kargoTakipModal').modal('show');
  });

  // ── Kargo takip form ──
  $('#kargoTakipForm').submit(function(e) {
    e.preventDefault();
    const btn = $(this).find('[type=submit]').prop('disabled',true).html('<i class="fas fa-spinner fa-spin"></i> Sorgulanıyor...');
    fetch('kargo_sorgula.php', { method:'POST', body:new FormData(this) })
      .then(r=>r.json()).then(d => {
        btn.prop('disabled',false).html('<i class="fas fa-search"></i> Sorgula ve Kaydet');
        if (d.success) { $('#kargoTakipModal').modal('hide'); Swal.fire({icon:'success',title:'Kaydedildi',timer:1500}).then(()=>location.reload()); }
        else Swal.fire('Hata!', d.message, 'error');
      }).catch(e => { btn.prop('disabled',false).html('<i class="fas fa-search"></i> Sorgula ve Kaydet'); Swal.fire('Hata!',''+e,'error'); });
  });

  // ── Kargo detay yenile ──
  $('#refreshKargoBtn').click(() => $('.kargo-sorgula-btn').first().click());
  $('#kargoDetayModal').on('hidden.bs.modal', () => {
    $('#kargoDetayBody').html('<div class="text-center py-5"><div class="spinner-border text-primary"></div><p class="mt-2">Yükleniyor...</p></div>');
    $('#kargoDetayHeader').removeClass('bg-success bg-danger').addClass('bg-info text-white');
  });

  // ── İlan düzenle - teslimat tipi ──
  $('input[name="duzenle_teslimat_tipi"]').on('change', function() {
    const adresli = this.value === 'adresli';
    $('#duzenle_adres_grup').toggle(adresli);
    $('#duzenle_kod_grup').toggle(!adresli);
  });

  // ── İlan düzenle - kaydet ──
  $('#ilanDuzenleKaydetBtn').on('click', function() {
    const sel = document.getElementById('duzenle_kargo_sirketi_id');
    const opt = sel.options[sel.selectedIndex];
    const payload = {
      id: document.getElementById('duzenle_id').value,
      ilan_urun_ismi: document.getElementById('duzenle_isim').value.trim(),
      urun_fiyati: document.getElementById('duzenle_fiyat').value.trim(),
      ilan_kodu: document.getElementById('duzenle_kod').value.trim(),
      ilan_gorseli: document.getElementById('duzenle_gorsel').value.trim(),
      kargo_alici_isim: document.getElementById('duzenle_alici').value.trim(),
      kargo_numara_teslim: document.getElementById('duzenle_telefon').value.trim(),
      bank_name: document.getElementById('duzenle_banka').value.trim(),
      iban_number: document.getElementById('duzenle_iban').value.trim(),
      account_name: document.getElementById('duzenle_account_name').value.trim(),
      kargo_sirketi_id: sel.value,
      kargo_sirketi: opt ? (opt.dataset.isim||'') : '',
    };
    const btn = $(this).prop('disabled',true).html('<i class="fas fa-spinner fa-spin"></i> Kaydediliyor...');
    const teslimatTipi = document.querySelector('input[name="duzenle_teslimat_tipi"]:checked')?.value || 'adresli';
    const kargoAdres = teslimatTipi === 'adresli'
      ? document.getElementById('duzenle_adres').value.trim()
      : document.getElementById('duzenle_teslim_kodu').value.trim();
    fetch('update_full_lists.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({...payload, kargo_adres_teslim: kargoAdres, teslimat_tipi: teslimatTipi}) })
      .then(r=>r.json()).then(res => {
        if (res.success) { $('#ilanDuzenleModal').modal('hide'); Swal.fire({icon:'success',title:'Kaydedildi',timer:1200,showConfirmButton:false}).then(()=>location.reload()); }
        else Swal.fire('Hata', res.message||'Kaydedilemedi', 'error');
      }).catch(()=>Swal.fire('Hata','Sunucu hatası','error'))
      .finally(()=>btn.prop('disabled',false).html('<i class="fas fa-save"></i> Kaydet'));
  });

  // ── Kargo şirketi CRUD ──
  $(document).on('click', '.set-default', function() {
    const id = $(this).data('id');
    fetch('kargo_ekle.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:`action=set_default&id=${id}` })
      .then(r=>r.json()).then(d => { if(d.success) location.reload(); else Swal.fire('Hata',d.message,'error'); });
  });
  $(document).on('click', '.edit-cargo', function() {
    const id = $(this).data('id');
    fetch(`kargo_ekle.php?action=get&id=${id}`).then(r=>r.json()).then(d => {
      if (!d.success) return;
      $('#editKargoId').val(d.kargo.id);
      $('#editSirketAdi').val(d.kargo.sirket_adi);
      $('#currentLogo').text(d.kargo.logo_url||'—');
      $('#editAktifCheck').prop('checked', d.kargo.aktif == 1);
      $('#editVarsayilanCheck').prop('checked', d.kargo.varsayilan == 1);
      $('#duzenleKargoModal').modal('show');
    });
  });
  $(document).on('click', '.delete-cargo', function() {
    const id = $(this).data('id');
    Swal.fire({ title:'Emin misiniz?', text:'Kargo şirketi silinecek!', icon:'warning', showCancelButton:true, confirmButtonColor:'#ef4444', confirmButtonText:'Sil', cancelButtonText:'İptal' })
      .then(r => { if (!r.isConfirmed) return;
        fetch('kargo_ekle.php', { method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'}, body:`action=delete&id=${id}` })
          .then(r=>r.json()).then(d => { if(d.success) location.reload(); else Swal.fire('Hata',d.message,'error'); });
      });
  });
  $('#yeniKargoForm').submit(function(e) {
    e.preventDefault();
    const fd = new FormData(this);
    fd.append('action','add');
    fetch('kargo_ekle.php', { method:'POST', body:fd })
      .then(r=>r.json()).then(d => { if(d.success) { $('#yeniKargoModal').modal('hide'); location.reload(); } else Swal.fire('Hata',d.message,'error'); });
  });
  $('#duzenleKargoForm').submit(function(e) {
    e.preventDefault();
    const fd = new FormData(this);
    fd.append('action','update');
    fetch('kargo_ekle.php', { method:'POST', body:fd })
      .then(r=>r.json()).then(d => { if(d.success) { $('#duzenleKargoModal').modal('hide'); location.reload(); } else Swal.fire('Hata',d.message,'error'); });
  });

});

// ── editIlanFull ──
window.editIlanFull = function(id) {
  fetch(`get_ilan.php?id=${id}`).then(r=>r.json()).then(data => {
    if (!data.success) return Swal.fire('Hata', data.message||'İlan bulunamadı', 'error');
    const i = data.ilan;
    document.getElementById('duzenle_id').value = id;
    document.getElementById('ilanDuzenleBaslik').textContent = '— ' + (i.ilan_urun_ismi||'');
    document.getElementById('duzenle_isim').value = i.ilan_urun_ismi||'';
    document.getElementById('duzenle_fiyat').value = i.urun_fiyati||'';
    document.getElementById('duzenle_kod').value = i.ilan_kodu||'';
    document.getElementById('duzenle_gorsel').value = i.ilan_gorseli||'';
    document.getElementById('duzenle_alici').value = i.kargo_alici_isim||'';
    document.getElementById('duzenle_telefon').value = i.kargo_numara_teslim||'';
    const tip = i.teslimat_tipi||'adresli';
    document.querySelector(`input[name="duzenle_teslimat_tipi"][value="${tip}"]`).checked = true;
    if (tip === 'adresli') {
      document.getElementById('duzenle_adres').value = i.kargo_adres_teslim||'';
      document.getElementById('duzenle_teslim_kodu').value = '';
    } else {
      document.getElementById('duzenle_teslim_kodu').value = i.kargo_adres_teslim||'';
      document.getElementById('duzenle_adres').value = '';
    }
    document.getElementById('duzenle_adres_grup').style.display = tip === 'adresli' ? 'block' : 'none';
    document.getElementById('duzenle_kod_grup').style.display  = tip === 'kodlu'   ? 'block' : 'none';
    document.getElementById('duzenle_banka').value = i.bank_name||'';
    document.getElementById('duzenle_iban').value = i.iban_number||'';
    document.getElementById('duzenle_account_name').value = i.account_name||'';
    document.getElementById('duzenle_kargo_sirketi_id').value = i.kargo_sirketi_id||'';
    $('#ilanDuzenleModal').modal('show');
  }).catch(()=>Swal.fire('Hata','Veri çekilemedi','error'));
};

// ── editImage ──
window.editImage = function(id) {
  const input = document.createElement('input');
  input.type = 'file'; input.accept = 'image/*';
  input.onchange = function(e) {
    const file = e.target.files[0];
    if (!file) return;
    if (file.size > 5*1024*1024) return Swal.fire('Hata!','Dosya 5MB\'dan küçük olmalı','error');
    const fd = new FormData(); fd.append('id',id); fd.append('image',file);
    Swal.fire({title:'Yükleniyor...',allowOutsideClick:false,didOpen:()=>Swal.showLoading()});
    fetch('update_image.php',{method:'POST',body:fd}).then(r=>r.json()).then(d => {
      if(d.success) Swal.fire('Başarılı!','Resim güncellendi','success').then(()=>location.reload());
      else Swal.fire('Hata!',d.message,'error');
    });
  };
  input.click();
};

// ── completeOrder ──
window.completeOrder = function(id, ilanKodu) {
  Swal.fire({ title:'İşlemi Tamamla', text:'Bu işlem geri alınamaz. Devam edilsin mi?', icon:'question', showCancelButton:true, confirmButtonText:'Evet, tamamla', cancelButtonText:'İptal', confirmButtonColor:'#10b981' })
    .then(r => { if (!r.isConfirmed) return;
      fetch('islem_tamamlandi.php', { method:'POST', headers:{'Content-Type':'application/json'}, body:JSON.stringify({id:id, ilan_kodu:ilanKodu, action:'complete'}) })
        .then(r=>r.json()).then(d => { if(d.success) Swal.fire('Tamamlandı!','','success').then(()=>location.reload()); else Swal.fire('Hata!',d.message,'error'); });
    });
};
// ── Mail Gönder ──
window.openMailModal = function(ilanKodu, ilanAdi) {
  document.getElementById('mailModalIlanKodu').value = ilanKodu;
  document.getElementById('mailModalIlanAdi').textContent = ilanAdi;
  document.getElementById('mailModalAlici').value = '';
  $('#mailGonderModal').modal('show');
};

document.getElementById('mailGonderBtn').addEventListener('click', function() {
  const alici  = document.getElementById('mailModalAlici').value.trim();
  const smtp   = document.getElementById('mailModalSmtp').value;
  const sablon = document.getElementById('mailModalSablon').value;
  const ilan   = document.getElementById('mailModalIlanKodu').value;
  if (!alici || !smtp || !sablon) { Swal.fire('Uyarı','Tüm alanları doldurun','warning'); return; }
  const btn = $(this).prop('disabled',true).html('<i class="fas fa-spinner fa-spin"></i> Gönderiliyor...');
  const fd = new FormData();
  fd.append('alicimail', alici);
  fd.append('smtpSec', smtp);
  fd.append('sablonSec', sablon);
  fd.append('ilan_kodu_hidden', ilan);
  const domain = window.location.protocol + '//' + window.location.host;
  fd.append('ilan_url_hidden', domain + '/urun/' + ilan);
  fetch('mailpart1.php', { method:'POST', body:fd })
    .then(r => r.text())
    .then(() => {
      btn.prop('disabled',false).html('<i class="fas fa-paper-plane"></i> Gönder');
      $('#mailGonderModal').modal('hide');
      Swal.fire({icon:'success',title:'Mail gönderildi',timer:1500,showConfirmButton:false});
    })
    .catch(() => {
      btn.prop('disabled',false).html('<i class="fas fa-paper-plane"></i> Gönder');
      Swal.fire('Hata','Mail gönderilemedi','error');
    });
});

// ── Alıcıdan Seç ──
window.aliciDoldur = function(sel) {
  const opt = sel.options[sel.selectedIndex];
  const adresSecEl = document.getElementById('alici_adres_sec');
  if (!opt || !opt.value) {
    adresSecEl.style.display = 'none';
    adresSecEl.innerHTML = '<option value="">— Kod seç —</option>';
    return;
  }
  document.getElementById('teslimkargoadsoyad').value = opt.dataset.ad || '';
  document.getElementById('teslimkargonumara').value  = opt.dataset.tel || '';

  // Kodları AJAX ile çek
  const fd = new FormData();
  fd.append('action', 'get_kodlar');
  fd.append('alici_id', opt.value);
  fetch('alici_islem.php', { method:'POST', body:fd })
    .then(r => r.json())
    .then(d => {
      adresSecEl.innerHTML = '<option value="">— Teslim kodu seç —</option>';
      if (d.success && d.kodlar && d.kodlar.length > 0) {
        d.kodlar.forEach(k => {
          const label = (k.etiket ? '['+k.etiket+'] ' : '') + k.kod;
          const o = document.createElement('option');
          o.value = k.id;
          o.textContent = label;
          o.dataset.kod = k.kod;
          adresSecEl.appendChild(o);
        });
        adresSecEl.style.display = 'block';
        // İlk kodu otomatik seç ve doldur
        if (adresSecEl.options.length > 1) {
          adresSecEl.selectedIndex = 1;
          adresDoldur(adresSecEl);
        }
      } else {
        // Eski teslim_kodu varsa onu kullan
        if (opt.dataset.kod) {
          const tipRadio = document.querySelector('input[name="teslimat_tipi"][value="kodlu"]');
          if (tipRadio) { tipRadio.checked = true; tipRadio.dispatchEvent(new Event('change')); }
          const el = document.getElementById('teslim_kodu');
          if (el) el.value = opt.dataset.kod;
        }
        adresSecEl.style.display = 'none';
      }
    });
};

window.adresDoldur = function(sel) {
  const opt = sel.options[sel.selectedIndex];
  if (!opt || !opt.value) return;
  const kod = opt.dataset.kod || '';
  // Kodlu teslimat tipine geç
  const tipRadio = document.querySelector('input[name="teslimat_tipi"][value="kodlu"]');
  if (tipRadio) { tipRadio.checked = true; tipRadio.dispatchEvent(new Event('change')); }
  const el = document.getElementById('teslim_kodu');
  if (el) el.value = kod;
};

// ── Alıcı CRUD ──
$('#yeniAliciForm').submit(function(e) {
  e.preventDefault();
  const fd = new FormData(this); fd.append('action','add');
  fetch('alici_islem.php', { method:'POST', body:fd })
    .then(r=>r.json()).then(d => { if(d.success) { $('#yeniAliciModal').modal('hide'); location.reload(); } else Swal.fire('Hata',d.message,'error'); });
});

$('#duzenleAliciForm').submit(function(e) {
  e.preventDefault();
  const fd = new FormData(this); fd.append('action','update');
  fetch('alici_islem.php', { method:'POST', body:fd })
    .then(r=>r.json()).then(d => { if(d.success) { $('#duzenleAliciModal').modal('hide'); location.reload(); } else Swal.fire('Hata',d.message,'error'); });
});

$(document).on('click', '.edit-alici', function() {
  const aliciId = $(this).data('id');
  $('#editAliciId').val(aliciId);
  $('#editAliciAd').val($(this).data('ad'));
  $('#editAliciAdBaslik').text($(this).data('ad'));
  $('#editAliciTel').val($(this).data('tel'));
  $('#yeniKodInput').val('');
  $('#yeniKodEtiket').val('');
  $('#duzenleAliciModal').modal('show');
  loadKodlar(aliciId);
});

$(document).on('click', '.delete-alici', function() {
  const id = $(this).data('id');
  Swal.fire({ title:'Emin misiniz?', text:'Alıcı ve tüm kodları silinecek!', icon:'warning', showCancelButton:true, confirmButtonColor:'#ef4444', confirmButtonText:'Sil', cancelButtonText:'İptal' })
    .then(r => { if (!r.isConfirmed) return;
      const fd = new FormData(); fd.append('action','delete'); fd.append('id',id);
      fetch('alici_islem.php', { method:'POST', body:fd })
        .then(r=>r.json()).then(d => { if(d.success) location.reload(); else Swal.fire('Hata',d.message,'error'); });
    });
});

// ── Kod listesini yükle (düzenle modal içinde) ──
function loadKodlar(aliciId) {
  const wrap = document.getElementById('editKodListesi');
  wrap.innerHTML = '<div class="text-center py-2 text-muted" style="font-size:12px;"><i class="fas fa-spinner fa-spin"></i></div>';
  const fd = new FormData(); fd.append('action','get_kodlar'); fd.append('alici_id', aliciId);
  fetch('alici_islem.php', { method:'POST', body:fd })
    .then(r=>r.json())
    .then(d => {
      if (!d.success || !d.kodlar || d.kodlar.length === 0) {
        wrap.innerHTML = '<p class="text-muted" style="font-size:12px;margin:0;"><i class="fas fa-info-circle"></i> Henüz kod eklenmemiş.</p>';
        return;
      }
      let html = '';
      d.kodlar.forEach(k => {
        html += `<div style="display:flex;align-items:center;gap:6px;margin-bottom:6px;background:#f8fafc;border:1px solid #e2e8f0;border-radius:8px;padding:7px 10px;">
          <i class="fas fa-key" style="color:#f59e0b;font-size:12px;"></i>
          <span style="font-family:monospace;font-size:13px;font-weight:600;flex:1;">${k.kod}</span>
          ${k.etiket ? `<span style="font-size:11px;color:#94a3b8;background:#f1f5f9;padding:2px 7px;border-radius:10px;">${k.etiket}</span>` : ''}
          ${k.id > 0 ? `<button type="button" class="btn btn-xs" style="background:#fee2e2;color:#dc2626;border:none;padding:2px 7px;border-radius:6px;font-size:11px;" onclick="deleteKod(${k.id},${aliciId})"><i class="fas fa-trash"></i></button>` : ''}
        </div>`;
      });
      wrap.innerHTML = html;
    });
}

window.deleteKod = function(id, aliciId) {
  const fd = new FormData(); fd.append('action','delete_kod'); fd.append('id',id);
  fetch('alici_islem.php', { method:'POST', body:fd })
    .then(r=>r.json()).then(d => { if(d.success) loadKodlar(aliciId); else Swal.fire('Hata',d.message,'error'); });
};

document.getElementById('kodEkleBtn').addEventListener('click', function() {
  const aliciId = document.getElementById('editAliciId').value;
  const kod     = document.getElementById('yeniKodInput').value.trim();
  const etiket  = document.getElementById('yeniKodEtiket').value.trim();
  if (!kod) { document.getElementById('yeniKodInput').focus(); return; }
  const fd = new FormData();
  fd.append('action','add_kod'); fd.append('alici_id',aliciId);
  fd.append('kod',kod); fd.append('etiket',etiket);
  fetch('alici_islem.php', { method:'POST', body:fd })
    .then(r=>r.json()).then(d => {
      if (d.success) {
        document.getElementById('yeniKodInput').value = '';
        document.getElementById('yeniKodEtiket').value = '';
        loadKodlar(aliciId);
      } else Swal.fire('Hata',d.message,'error');
    });
});

// ── Sürüklemeli kaydırma ──
(function() {
  const wrap = document.querySelector('.tbl-wrap');
  if (!wrap) return;
  let isDown = false, startX, scrollLeft;
  wrap.addEventListener('mousedown', e => {
    if (e.target.closest('a,button,input,select,textarea')) return;
    isDown = true; wrap.classList.add('dragging');
    startX = e.pageX - wrap.offsetLeft;
    scrollLeft = wrap.scrollLeft;
  });
  document.addEventListener('mouseup',   () => { isDown = false; wrap.classList.remove('dragging'); });
  document.addEventListener('mouseleave',() => { isDown = false; wrap.classList.remove('dragging'); });
  document.addEventListener('mousemove', e => {
    if (!isDown) return;
    e.preventDefault();
    wrap.scrollLeft = scrollLeft - (e.pageX - wrap.offsetLeft - startX);
  });
})();
</script>

<?php require 'footer.php'; ?>