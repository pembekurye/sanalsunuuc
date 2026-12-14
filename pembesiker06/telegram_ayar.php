<?php
require 'header.php';
include '../internal/db.php';

// ── Tablo oluştur (yoksa) ─────────────────────────────────────────────────────
$conn->exec("CREATE TABLE IF NOT EXISTS `telegram_ayarlar` (
    `id`          INT AUTO_INCREMENT PRIMARY KEY,
    `bot_token`   VARCHAR(255) NOT NULL,
    `chat_id`     VARCHAR(100) NOT NULL,
    `aciklama`    VARCHAR(255) DEFAULT NULL,
    `aktif`       TINYINT(1) DEFAULT 1,
    `varsayilan`  TINYINT(1) DEFAULT 0,
    `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// ── POST işlemleri ────────────────────────────────────────────────────────────
$mesaj = '';
$mesajTip = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'ekle') {
        $token     = trim($_POST['bot_token'] ?? '');
        $chat      = trim($_POST['chat_id'] ?? '');
        $aciklama  = trim($_POST['aciklama'] ?? '');
        $varsayilan = isset($_POST['varsayilan']) ? 1 : 0;

        if (empty($token) || empty($chat)) {
            $mesaj = 'Bot token ve Chat ID zorunludur.';
            $mesajTip = 'danger';
        } else {
            if ($varsayilan) {
                $conn->exec("UPDATE telegram_ayarlar SET varsayilan = 0");
            }
            $conn->prepare("INSERT INTO telegram_ayarlar (bot_token, chat_id, aciklama, aktif, varsayilan) VALUES (?,?,?,1,?)")
                 ->execute([$token, $chat, $aciklama ?: null, $varsayilan]);
            $mesaj = 'Bot başarıyla eklendi.';
            $mesajTip = 'success';
        }
    }

    if ($action === 'guncelle') {
        $id        = intval($_POST['id'] ?? 0);
        $token     = trim($_POST['bot_token'] ?? '');
        $chat      = trim($_POST['chat_id'] ?? '');
        $aciklama  = trim($_POST['aciklama'] ?? '');
        $aktif     = isset($_POST['aktif']) ? 1 : 0;
        $varsayilan = isset($_POST['varsayilan']) ? 1 : 0;

        if ($varsayilan) {
            $conn->exec("UPDATE telegram_ayarlar SET varsayilan = 0");
        }
        $conn->prepare("UPDATE telegram_ayarlar SET bot_token=?, chat_id=?, aciklama=?, aktif=?, varsayilan=? WHERE id=?")
             ->execute([$token, $chat, $aciklama ?: null, $aktif, $varsayilan, $id]);
        $mesaj = 'Bot güncellendi.';
        $mesajTip = 'success';
    }

    if ($action === 'sil') {
        $id = intval($_POST['id'] ?? 0);
        $conn->prepare("DELETE FROM telegram_ayarlar WHERE id=?")->execute([$id]);
        $mesaj = 'Bot silindi.';
        $mesajTip = 'warning';
    }

    if ($action === 'varsayilan') {
        $id = intval($_POST['id'] ?? 0);
        $conn->exec("UPDATE telegram_ayarlar SET varsayilan = 0");
        $conn->prepare("UPDATE telegram_ayarlar SET varsayilan = 1 WHERE id=?")->execute([$id]);
        $mesaj = 'Varsayılan bot güncellendi.';
        $mesajTip = 'success';
    }

    if ($action === 'test') {
        header('Content-Type: application/json');
        $id = intval($_POST['id'] ?? 0);
        $row = $conn->prepare("SELECT * FROM telegram_ayarlar WHERE id=?");
        $row->execute([$id]);
        $bot = $row->fetch(PDO::FETCH_ASSOC);

        if (!$bot) {
            echo json_encode(['ok' => false, 'error' => 'Bot bulunamadı']);
            exit;
        }

        // telegram.php'yi include etmeden doğrudan test et
        $tg = new class($bot['bot_token'], $bot['chat_id']) {
            private $token, $chat;
            public function __construct($t, $c) { $this->token = $t; $this->chat = $c; }
            public function getMe(): array {
                $ch = curl_init("https://api.telegram.org/bot{$this->token}/getMe");
                curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER=>true, CURLOPT_SSL_VERIFYPEER=>false, CURLOPT_TIMEOUT=>10]);
                $r = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
                return ['code' => $code, 'data' => json_decode($r, true)];
            }
            public function sendTest(): array {
                $url = "https://api.telegram.org/bot{$this->token}/sendMessage";
                $ch  = curl_init($url);
                curl_setopt_array($ch, [
                    CURLOPT_RETURNTRANSFER => true,
                    CURLOPT_SSL_VERIFYPEER => false,
                    CURLOPT_TIMEOUT        => 10,
                    CURLOPT_POST           => true,
                    CURLOPT_POSTFIELDS     => http_build_query([
                        'chat_id'    => $this->chat,
                        'text'       => "✅ <b>Test Mesajı</b>\n\nBot bağlantısı başarılı!\n🕐 " . date('d.m.Y H:i:s'),
                        'parse_mode' => 'HTML',
                    ]),
                ]);
                $r = curl_exec($ch); $code = curl_getinfo($ch, CURLINFO_HTTP_CODE); curl_close($ch);
                return ['code' => $code, 'data' => json_decode($r, true)];
            }
        };

        $meResult = $tg->getMe();
        if ($meResult['code'] !== 200 || !($meResult['data']['ok'] ?? false)) {
            echo json_encode(['ok' => false, 'error' => 'Bot token geçersiz veya API erişilemiyor.', 'detail' => $meResult['data']]);
            exit;
        }

        $sendResult = $tg->sendTest();
        if ($sendResult['code'] === 200 && ($sendResult['data']['ok'] ?? false)) {
            $botInfo = $meResult['data']['result'];
            echo json_encode([
                'ok'       => true,
                'bot_name' => $botInfo['first_name'] ?? '',
                'username' => $botInfo['username'] ?? '',
            ]);
        } else {
            $errDesc = $sendResult['data']['description'] ?? 'Bilinmiyor';
            echo json_encode(['ok' => false, 'error' => "Mesaj gönderilemedi: $errDesc", 'detail' => $sendResult['data']]);
        }
        exit;
    }
}

// ── Botları listele ───────────────────────────────────────────────────────────
$botlar = $conn->query("SELECT * FROM telegram_ayarlar ORDER BY varsayilan DESC, id ASC")->fetchAll(PDO::FETCH_ASSOC);

// ── Log istatistikleri ────────────────────────────────────────────────────────
$logStats = ['sent' => 0, 'failed' => 0, 'bugun' => 0];
try {
    $conn->exec("CREATE TABLE IF NOT EXISTS `telegram_log` (
        `id`         INT AUTO_INCREMENT PRIMARY KEY,
        `durum`      ENUM('sent','failed') NOT NULL,
        `chat_id`    VARCHAR(50),
        `mesaj`      TEXT,
        `hata`       TEXT,
        `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        INDEX idx_durum (durum),
        INDEX idx_tarih (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    $logStats['sent']   = $conn->query("SELECT COUNT(*) FROM telegram_log WHERE durum='sent'")->fetchColumn();
    $logStats['failed'] = $conn->query("SELECT COUNT(*) FROM telegram_log WHERE durum='failed'")->fetchColumn();
    $logStats['bugun']  = $conn->query("SELECT COUNT(*) FROM telegram_log WHERE DATE(created_at)=CURDATE()")->fetchColumn();
    $sonLoglar = $conn->query("SELECT * FROM telegram_log ORDER BY created_at DESC LIMIT 20")->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    $sonLoglar = [];
}
?>

<style>
.tg-card { background:#fff; border-radius:14px; box-shadow:0 1px 3px rgba(0,0,0,.06),0 4px 16px rgba(0,0,0,.04); margin-bottom:24px; }
.tg-card-header { padding:16px 20px; border-bottom:1px solid #f1f5f9; font-weight:700; font-size:14px; color:#1e293b; display:flex; align-items:center; gap:10px; }
.tg-card-body { padding:20px; }
.bot-row { display:flex; align-items:center; gap:12px; padding:14px; border:1px solid #e2e8f0; border-radius:10px; margin-bottom:10px; background:#fafbff; transition:border-color .15s; }
.bot-row:hover { border-color:#6366f1; }
.bot-row.varsayilan { border-color:#6366f1; background:#f5f3ff; }
.bot-avatar { width:42px;height:42px;border-radius:12px;background:linear-gradient(135deg,#229ED9,#1a7fb5);display:flex;align-items:center;justify-content:center;color:#fff;font-size:20px;flex-shrink:0; }
.bot-info { flex:1; min-width:0; }
.bot-name { font-weight:700; font-size:14px; color:#1e293b; }
.bot-token { font-size:11px; color:#94a3b8; font-family:monospace; overflow:hidden; text-overflow:ellipsis; white-space:nowrap; max-width:280px; }
.bot-chat { font-size:12px; color:#6366f1; font-weight:600; }
.stat-mini { text-align:center; padding:16px; background:#f8fafc; border-radius:10px; }
.stat-mini-val { font-size:24px; font-weight:700; color:#1e293b; }
.stat-mini-lbl { font-size:11px; color:#94a3b8; margin-top:2px; }
.log-row { display:flex; align-items:flex-start; gap:10px; padding:10px 0; border-bottom:1px solid #f1f5f9; }
.log-row:last-child { border-bottom:none; }
.log-dot { width:8px;height:8px;border-radius:50%;flex-shrink:0;margin-top:4px; }
.log-dot.sent { background:#10b981; }
.log-dot.failed { background:#ef4444; }
</style>

<?php if ($mesaj): ?>
<div class="alert alert-<?= $mesajTip ?> alert-dismissible fade show" role="alert">
    <?= htmlspecialchars($mesaj) ?>
    <button type="button" class="close" data-dismiss="alert"><span>&times;</span></button>
</div>
<?php endif; ?>

<!-- İstatistikler -->
<div class="row mb-4">
    <div class="col-md-4 mb-3">
        <div class="stat-mini">
            <div class="stat-mini-val text-success"><?= $logStats['sent'] ?></div>
            <div class="stat-mini-lbl">Toplam Gönderilen</div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="stat-mini">
            <div class="stat-mini-val text-danger"><?= $logStats['failed'] ?></div>
            <div class="stat-mini-lbl">Başarısız</div>
        </div>
    </div>
    <div class="col-md-4 mb-3">
        <div class="stat-mini">
            <div class="stat-mini-val" style="color:#6366f1;"><?= $logStats['bugun'] ?></div>
            <div class="stat-mini-lbl">Bugün Gönderilen</div>
        </div>
    </div>
</div>

<div class="row">
    <!-- Sol: Bot Listesi -->
    <div class="col-lg-7">
        <div class="tg-card">
            <div class="tg-card-header">
                <i class="fab fa-telegram" style="color:#229ED9;font-size:18px;"></i>
                Telegram Botları
                <button class="btn btn-primary btn-sm ml-auto" data-toggle="modal" data-target="#modalEkle">
                    <i class="fas fa-plus mr-1"></i> Bot Ekle
                </button>
            </div>
            <div class="tg-card-body">
                <?php if (empty($botlar)): ?>
                    <div style="text-align:center;padding:40px;color:#94a3b8;">
                        <i class="fab fa-telegram fa-3x mb-3" style="color:#e2e8f0;"></i>
                        <p>Henüz bot eklenmemiş.</p>
                        <button class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalEkle">
                            <i class="fas fa-plus mr-1"></i> İlk Botu Ekle
                        </button>
                    </div>
                <?php else: ?>
                    <?php foreach ($botlar as $bot): ?>
                    <div class="bot-row <?= $bot['varsayilan'] ? 'varsayilan' : '' ?>">
                        <div class="bot-avatar"><i class="fab fa-telegram"></i></div>
                        <div class="bot-info">
                            <div class="bot-name">
                                <?= htmlspecialchars($bot['aciklama'] ?: 'Bot #' . $bot['id']) ?>
                                <?php if ($bot['varsayilan']): ?>
                                    <span class="badge badge-modern badge-info ml-1" style="font-size:10px;">Varsayılan</span>
                                <?php endif; ?>
                                <?php if (!$bot['aktif']): ?>
                                    <span class="badge badge-modern badge-gray ml-1" style="font-size:10px;">Pasif</span>
                                <?php endif; ?>
                            </div>
                            <div class="bot-token" title="<?= htmlspecialchars($bot['bot_token']) ?>">
                                🔑 <?= htmlspecialchars(substr($bot['bot_token'], 0, 20)) ?>...
                            </div>
                            <div class="bot-chat">💬 Chat: <?= htmlspecialchars($bot['chat_id']) ?></div>
                        </div>
                        <div class="d-flex flex-column gap-1" style="gap:6px;">
                            <button class="btn btn-sm btn-outline-primary" onclick="testBot(<?= $bot['id'] ?>, this)" title="Test Et">
                                <i class="fas fa-paper-plane"></i>
                            </button>
                            <button class="btn btn-sm btn-outline-secondary" onclick="duzenle(<?= htmlspecialchars(json_encode($bot)) ?>)" title="Düzenle">
                                <i class="fas fa-pen"></i>
                            </button>
                            <?php if (!$bot['varsayilan']): ?>
                            <form method="post" style="display:inline;">
                                <input type="hidden" name="action" value="varsayilan">
                                <input type="hidden" name="id" value="<?= $bot['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-success" title="Varsayılan Yap">
                                    <i class="fas fa-star"></i>
                                </button>
                            </form>
                            <form method="post" style="display:inline;" onsubmit="return confirm('Bu botu silmek istediğinize emin misiniz?')">
                                <input type="hidden" name="action" value="sil">
                                <input type="hidden" name="id" value="<?= $bot['id'] ?>">
                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Sil">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <!-- Sağ: Son Loglar -->
    <div class="col-lg-5">
        <div class="tg-card">
            <div class="tg-card-header">
                <i class="fas fa-list-check" style="color:#6366f1;"></i>
                Son Gönderimler
            </div>
            <div class="tg-card-body" style="max-height:500px;overflow-y:auto;">
                <?php if (empty($sonLoglar)): ?>
                    <p style="color:#94a3b8;text-align:center;padding:20px;">Henüz log yok.</p>
                <?php else: ?>
                    <?php foreach ($sonLoglar as $log): ?>
                    <div class="log-row">
                        <div class="log-dot <?= $log['durum'] ?>"></div>
                        <div style="flex:1;min-width:0;">
                            <div style="font-size:12px;font-weight:600;color:<?= $log['durum']==='sent' ? '#16a34a' : '#dc2626' ?>;">
                                <?= $log['durum'] === 'sent' ? '✅ Gönderildi' : '❌ Başarısız' ?>
                                <span style="color:#94a3b8;font-weight:400;margin-left:6px;font-size:11px;">
                                    <?= date('d.m H:i', strtotime($log['created_at'])) ?>
                                </span>
                            </div>
                            <div style="font-size:11px;color:#64748b;margin-top:2px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                                <?= htmlspecialchars(mb_substr(strip_tags($log['mesaj'] ?? ''), 0, 60)) ?>
                            </div>
                            <?php if ($log['hata']): ?>
                            <div style="font-size:10px;color:#ef4444;margin-top:2px;">
                                <?= htmlspecialchars(mb_substr($log['hata'], 0, 80)) ?>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Bot Ekle -->
<div class="modal fade" id="modalEkle" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content" style="border-radius:14px;border:none;">
            <div class="modal-header" style="border-bottom:1px solid #f1f5f9;">
                <h5 class="modal-title"><i class="fab fa-telegram" style="color:#229ED9;"></i> Yeni Bot Ekle</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form method="post">
                <input type="hidden" name="action" value="ekle">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Bot Token <span class="text-danger">*</span></label>
                        <input type="text" name="bot_token" class="form-control" placeholder="1234567890:AAE..." required>
                        <small class="text-muted">@BotFather'dan alınan token</small>
                    </div>
                    <div class="form-group">
                        <label>Chat ID <span class="text-danger">*</span></label>
                        <input type="text" name="chat_id" class="form-control" placeholder="-1001234567890" required>
                        <small class="text-muted">Grup için negatif değer (örn: -1001234567890)</small>
                    </div>
                    <div class="form-group">
                        <label>Açıklama</label>
                        <input type="text" name="aciklama" class="form-control" placeholder="Kargo Bildirimleri">
                    </div>
                    <div class="form-check">
                        <input type="checkbox" name="varsayilan" class="form-check-input" id="ekleVarsayilan">
                        <label class="form-check-label" for="ekleVarsayilan">Varsayılan bot olarak ayarla</label>
                    </div>
                </div>
                <div class="modal-footer" style="border-top:1px solid #f1f5f9;">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-plus mr-1"></i> Ekle</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal: Bot Düzenle -->
<div class="modal fade" id="modalDuzenle" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content" style="border-radius:14px;border:none;">
            <div class="modal-header" style="border-bottom:1px solid #f1f5f9;">
                <h5 class="modal-title"><i class="fas fa-pen" style="color:#6366f1;"></i> Bot Düzenle</h5>
                <button type="button" class="close" data-dismiss="modal"><span>&times;</span></button>
            </div>
            <form method="post">
                <input type="hidden" name="action" value="guncelle">
                <input type="hidden" name="id" id="duzenleId">
                <div class="modal-body">
                    <div class="form-group">
                        <label>Bot Token <span class="text-danger">*</span></label>
                        <input type="text" name="bot_token" id="duzenleToken" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Chat ID <span class="text-danger">*</span></label>
                        <input type="text" name="chat_id" id="duzenleChat" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Açıklama</label>
                        <input type="text" name="aciklama" id="duzenleAciklama" class="form-control">
                    </div>
                    <div class="form-check mb-2">
                        <input type="checkbox" name="aktif" class="form-check-input" id="duzenleAktif">
                        <label class="form-check-label" for="duzenleAktif">Aktif</label>
                    </div>
                    <div class="form-check">
                        <input type="checkbox" name="varsayilan" class="form-check-input" id="duzenleVarsayilan">
                        <label class="form-check-label" for="duzenleVarsayilan">Varsayılan</label>
                    </div>
                </div>
                <div class="modal-footer" style="border-top:1px solid #f1f5f9;">
                    <button type="button" class="btn btn-secondary" data-dismiss="modal">İptal</button>
                    <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Kaydet</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
function duzenle(bot) {
    document.getElementById('duzenleId').value       = bot.id;
    document.getElementById('duzenleToken').value    = bot.bot_token;
    document.getElementById('duzenleChat').value     = bot.chat_id;
    document.getElementById('duzenleAciklama').value = bot.aciklama || '';
    document.getElementById('duzenleAktif').checked      = bot.aktif == 1;
    document.getElementById('duzenleVarsayilan').checked = bot.varsayilan == 1;
    $('#modalDuzenle').modal('show');
}

function testBot(id, btn) {
    const orig = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i>';

    fetch('telegram_ayar.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'action=test&id=' + id
    })
    .then(r => r.json())
    .then(data => {
        if (data.ok) {
            Swal.fire({
                icon: 'success',
                title: 'Test Başarılı!',
                html: `Bot <b>@${data.username}</b> (${data.bot_name}) çalışıyor.<br>Test mesajı gönderildi.`,
                confirmButtonColor: '#6366f1'
            });
        } else {
            Swal.fire({
                icon: 'error',
                title: 'Test Başarısız',
                text: data.error || 'Bilinmeyen hata',
                confirmButtonColor: '#6366f1'
            });
        }
    })
    .catch(() => {
        Swal.fire({ icon: 'error', title: 'Bağlantı hatası', confirmButtonColor: '#6366f1' });
    })
    .finally(() => {
        btn.disabled = false;
        btn.innerHTML = orig;
    });
}
</script>

<?php require 'footer.php'; ?>
