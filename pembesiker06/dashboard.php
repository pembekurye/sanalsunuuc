<?php
require 'header.php';

// Ziyaretci_log tablosunu yoksa oluştur
$conn->exec("CREATE TABLE IF NOT EXISTS `ziyaretci_log` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ilan_id` int(10) UNSIGNED DEFAULT NULL,
  `ilan_kodu` varchar(255) DEFAULT NULL,
  `ilan_urun_ismi` varchar(255) DEFAULT NULL,
  `ip` varchar(45) NOT NULL,
  `user_agent` text DEFAULT NULL,
  `referer` varchar(500) DEFAULT NULL,
  `ziyaret_tarihi` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ilan_kodu` (`ilan_kodu`),
  KEY `idx_ip` (`ip`),
  KEY `idx_tarih` (`ziyaret_tarihi`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

// İstatistikler
$total     = $conn->query("SELECT COUNT(*) FROM lists")->fetchColumn();
$confirmed = $conn->query("SELECT COUNT(*) FROM lists WHERE payment_status = 'confirmed'")->fetchColumn();
$kargoda   = $conn->query("SELECT COUNT(*) FROM lists WHERE kargo_takip_kodu IS NOT NULL AND kargo_takip_kodu != ''")->fetchColumn();
$bugun_ziyaret = $conn->query("SELECT COUNT(*) FROM ziyaretci_log WHERE DATE(ziyaret_tarihi) = CURDATE()")->fetchColumn();

// Son ziyaretçiler
$son_ziyaretler = $conn->query("
    SELECT z.*, l.ilan_urun_ismi
    FROM ziyaretci_log z
    LEFT JOIN lists l ON l.id = z.ilan_id
    ORDER BY z.ziyaret_tarihi DESC
    LIMIT 50
")->fetchAll(PDO::FETCH_ASSOC);

// İlana göre ziyaret sayısı (top 5)
$top_ilanlar = $conn->query("
    SELECT ilan_kodu, ilan_urun_ismi, COUNT(*) as ziyaret
    FROM ziyaretci_log
    WHERE ziyaret_tarihi >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY ilan_kodu, ilan_urun_ismi
    ORDER BY ziyaret DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

// IP'ye göre en çok ziyaret (top 5)
$top_ipler = $conn->query("
    SELECT ip, COUNT(*) as ziyaret, MAX(ziyaret_tarihi) as son_ziyaret
    FROM ziyaretci_log
    WHERE ziyaret_tarihi >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    GROUP BY ip
    ORDER BY ziyaret DESC
    LIMIT 5
")->fetchAll(PDO::FETCH_ASSOC);

// Saatlik ziyaret (son 24 saat)
$saatlik = $conn->query("
    SELECT HOUR(ziyaret_tarihi) as saat, COUNT(*) as adet
    FROM ziyaretci_log
    WHERE ziyaret_tarihi >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
    GROUP BY HOUR(ziyaret_tarihi)
    ORDER BY saat ASC
")->fetchAll(PDO::FETCH_ASSOC);
$saatlik_map = array_column($saatlik, 'adet', 'saat');

function timeAgo($datetime) {
    $diff = time() - strtotime($datetime);
    if ($diff < 60) return $diff . 's önce';
    if ($diff < 3600) return floor($diff/60) . 'dk önce';
    if ($diff < 86400) return floor($diff/3600) . 'sa önce';
    return date('d.m H:i', strtotime($datetime));
}

function parseUA($ua) {
    if (!$ua) return ['device' => 'Bilinmiyor', 'icon' => 'fa-question', 'browser' => ''];
    $device = 'Masaüstü'; $icon = 'fa-desktop';
    if (preg_match('/Mobile|Android|iPhone|iPad/i', $ua)) { $device = 'Mobil'; $icon = 'fa-mobile-screen'; }
    elseif (preg_match('/Tablet/i', $ua)) { $device = 'Tablet'; $icon = 'fa-tablet-screen-button'; }
    $browser = '';
    if (preg_match('/Chrome\/(\d+)/i', $ua, $m)) $browser = 'Chrome '.$m[1];
    elseif (preg_match('/Firefox\/(\d+)/i', $ua, $m)) $browser = 'Firefox '.$m[1];
    elseif (preg_match('/Safari\/(\d+)/i', $ua, $m)) $browser = 'Safari';
    elseif (preg_match('/Edge\/(\d+)/i', $ua, $m)) $browser = 'Edge '.$m[1];
    return compact('device','icon','browser');
}
?>

<style>
.dash-stat { background:#fff; border-radius:14px; padding:20px; box-shadow:0 1px 3px rgba(0,0,0,.06),0 4px 16px rgba(0,0,0,.04); display:flex; align-items:center; gap:16px; }
.dash-stat-icon { width:48px;height:48px;border-radius:12px;display:flex;align-items:center;justify-content:center;font-size:20px;flex-shrink:0; }
.dash-stat-icon.purple{background:rgba(99,102,241,.1);color:#6366f1}
.dash-stat-icon.green{background:rgba(16,185,129,.1);color:#10b981}
.dash-stat-icon.blue{background:rgba(59,130,246,.1);color:#3b82f6}
.dash-stat-icon.orange{background:rgba(245,158,11,.1);color:#f59e0b}
.dash-stat-val{font-size:26px;font-weight:700;color:#1e293b;line-height:1}
.dash-stat-lbl{font-size:12px;color:#94a3b8;margin-top:4px;font-weight:500}

.visitor-row { display:flex; align-items:center; gap:12px; padding:11px 0; border-bottom:1px solid #f1f5f9; }
.visitor-row:last-child { border-bottom:none; }
.visitor-ip { font-size:13px; font-weight:600; color:#1e293b; font-family:monospace; min-width:120px; }
.visitor-ilan { font-size:12px; color:#6366f1; font-weight:500; flex:1; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; }
.visitor-time { font-size:11px; color:#94a3b8; white-space:nowrap; }
.visitor-device { width:28px;height:28px;border-radius:8px;background:#f1f5f9;display:flex;align-items:center;justify-content:center;font-size:12px;color:#64748b;flex-shrink:0; }

.bar-wrap { display:flex; align-items:flex-end; gap:3px; height:60px; }
.bar { flex:1; background:#e0e7ff; border-radius:4px 4px 0 0; min-width:8px; transition:background .2s; position:relative; }
.bar:hover { background:#6366f1; }
.bar[title]:hover::after { content:attr(title); position:absolute; bottom:calc(100% + 4px); left:50%; transform:translateX(-50%); background:#1e293b; color:#fff; font-size:10px; padding:2px 6px; border-radius:4px; white-space:nowrap; pointer-events:none; }

.top-ilan-row { display:flex; align-items:center; gap:10px; padding:9px 0; border-bottom:1px solid #f1f5f9; }
.top-ilan-row:last-child { border-bottom:none; }
.top-ilan-num { width:22px;height:22px;border-radius:6px;background:#f1f5f9;display:flex;align-items:center;justify-content:center;font-size:11px;font-weight:700;color:#64748b;flex-shrink:0; }
.top-ilan-num.gold{background:#fef9c3;color:#ca8a04}
.top-ilan-name { font-size:13px;color:#334155;flex:1;overflow:hidden;text-overflow:ellipsis;white-space:nowrap; }
.top-ilan-cnt { font-size:12px;font-weight:700;color:#6366f1;white-space:nowrap; }

.live-dot { width:8px;height:8px;border-radius:50%;background:#10b981;display:inline-block;margin-right:6px;animation:pulse 1.5s infinite; }
@keyframes pulse { 0%,100%{opacity:1;transform:scale(1)} 50%{opacity:.5;transform:scale(1.3)} }
</style>

<!-- Stat Cards -->
<div class="row mb-4">
    <div class="col-xl-3 col-md-6 mb-3">
        <div class="dash-stat">
            <div class="dash-stat-icon purple"><i class="fas fa-list"></i></div>
            <div><div class="dash-stat-val"><?= $total ?></div><div class="dash-stat-lbl">Toplam İlan</div></div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 mb-3">
        <div class="dash-stat">
            <div class="dash-stat-icon green"><i class="fas fa-circle-check"></i></div>
            <div><div class="dash-stat-val"><?= $confirmed ?></div><div class="dash-stat-lbl">Ödeme Onaylı</div></div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 mb-3">
        <div class="dash-stat">
            <div class="dash-stat-icon blue"><i class="fas fa-truck"></i></div>
            <div><div class="dash-stat-val"><?= $kargoda ?></div><div class="dash-stat-lbl">Kargoya Verildi</div></div>
        </div>
    </div>
    <div class="col-xl-3 col-md-6 mb-3">
        <div class="dash-stat">
            <div class="dash-stat-icon orange"><i class="fas fa-eye"></i></div>
            <div><div class="dash-stat-val"><?= $bugun_ziyaret ?></div><div class="dash-stat-lbl">Bugünkü Ziyaret</div></div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Son Ziyaretçiler -->
    <div class="col-lg-8 mb-4">
        <div class="card">
            <div class="card-header d-flex align-items-center justify-content-between">
                <span><span class="live-dot"></span>Son Ziyaretçiler</span>
                <span style="font-size:12px;color:#94a3b8;"><?= count($son_ziyaretler) ?> kayıt</span>
            </div>
            <div class="card-body p-0" style="max-height:480px;overflow-y:auto;">
                <?php if (empty($son_ziyaretler)): ?>
                    <div style="padding:40px;text-align:center;color:#94a3b8;">
                        <i class="fas fa-eye-slash fa-2x mb-2"></i><br>Henüz ziyaretçi yok
                    </div>
                <?php else: ?>
                <div style="padding:0 16px;">
                <?php foreach ($son_ziyaretler as $z):
                    $ua = parseUA($z['user_agent']);
                ?>
                    <div class="visitor-row">
                        <div class="visitor-device" title="<?= htmlspecialchars($ua['device']) ?>">
                            <i class="fas <?= $ua['icon'] ?>"></i>
                        </div>
                        <div class="visitor-ip"><?= htmlspecialchars($z['ip']) ?></div>
                        <div class="visitor-ilan" title="<?= htmlspecialchars($z['ilan_urun_ismi'] ?? $z['ilan_kodu']) ?>">
                            <i class="fas fa-tag" style="font-size:10px;margin-right:4px;"></i>
                            <?= htmlspecialchars(mb_substr($z['ilan_urun_ismi'] ?? $z['ilan_kodu'] ?? '—', 0, 40)) ?>
                        </div>
                        <?php if ($ua['browser']): ?>
                        <span style="font-size:11px;color:#cbd5e1;white-space:nowrap;"><?= htmlspecialchars($ua['browser']) ?></span>
                        <?php endif; ?>
                        <div class="visitor-time" title="<?= date('d.m.Y H:i:s', strtotime($z['ziyaret_tarihi'])) ?>">
                            <?= date('H:i', strtotime($z['ziyaret_tarihi'])) ?>
                            <span style="color:#cbd5e1;margin-left:3px;"><?= timeAgo($z['ziyaret_tarihi']) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
                </div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Sağ Kolon -->
    <div class="col-lg-4">

        <!-- Son 24 Saat Grafik -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-chart-bar" style="color:#6366f1;margin-right:8px;"></i>Son 24 Saat
            </div>
            <div class="card-body">
                <?php
                $max = max(array_values($saatlik_map) ?: [1]);
                ?>
                <div class="bar-wrap">
                <?php for ($h = 0; $h < 24; $h++):
                    $cnt = $saatlik_map[$h] ?? 0;
                    $pct = $max > 0 ? round(($cnt / $max) * 100) : 0;
                ?>
                    <div class="bar" style="height:<?= max($pct, 4) ?>%" title="<?= $h ?>:00 — <?= $cnt ?> ziyaret"></div>
                <?php endfor; ?>
                </div>
                <div style="display:flex;justify-content:space-between;margin-top:6px;font-size:10px;color:#cbd5e1;">
                    <span>00:00</span><span>06:00</span><span>12:00</span><span>18:00</span><span>23:00</span>
                </div>
            </div>
        </div>

        <!-- En Çok Ziyaret Alan İlanlar -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-fire" style="color:#f59e0b;margin-right:8px;"></i>En Çok Ziyaret (7 gün)
            </div>
            <div class="card-body">
                <?php if (empty($top_ilanlar)): ?>
                    <p style="color:#94a3b8;font-size:13px;text-align:center;">Veri yok</p>
                <?php else: ?>
                <?php foreach ($top_ilanlar as $i => $t): ?>
                    <div class="top-ilan-row">
                        <div class="top-ilan-num <?= $i === 0 ? 'gold' : '' ?>"><?= $i+1 ?></div>
                        <div class="top-ilan-name" title="<?= htmlspecialchars($t['ilan_urun_ismi']) ?>">
                            <?= htmlspecialchars(mb_substr($t['ilan_urun_ismi'] ?? $t['ilan_kodu'], 0, 35)) ?>
                        </div>
                        <div class="top-ilan-cnt"><?= $t['ziyaret'] ?>x</div>
                    </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

        <!-- En Aktif IP'ler -->
        <div class="card mb-4">
            <div class="card-header">
                <i class="fas fa-network-wired" style="color:#6366f1;margin-right:8px;"></i>En Aktif IP'ler (7 gün)
            </div>
            <div class="card-body">
                <?php if (empty($top_ipler)): ?>
                    <p style="color:#94a3b8;font-size:13px;text-align:center;">Veri yok</p>
                <?php else: ?>
                <?php foreach ($top_ipler as $ip): ?>
                    <div class="top-ilan-row">
                        <div style="font-size:12px;font-weight:600;color:#1e293b;font-family:monospace;flex:1;">
                            <?= htmlspecialchars($ip['ip']) ?>
                        </div>
                        <div style="font-size:11px;color:#94a3b8;margin-right:8px;"><?= timeAgo($ip['son_ziyaret']) ?></div>
                        <div class="top-ilan-cnt"><?= $ip['ziyaret'] ?>x</div>
                    </div>
                <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>

    </div>
</div>

<?php require 'footer.php'; ?>
