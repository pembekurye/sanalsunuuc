#!/usr/bin/php
<?php
/**
 * kargo_takip_cron.php
 * Kargo durumlarını periyodik kontrol eder, değişiklik varsa Telegram bildirimi gönderir.
 *
 * Özellikler:
 *  - Tüm kargo şirketleri: Yurtiçi, Aras, MNG/DHL, Sürat, PTT
 *  - Teslim edilemedi dahil tüm durum tipleri için ayrı bildirim
 *  - Teslim/iade/teslim edilemedi → cron'dan çıkar (tekrar sorgulamaz)
 *  - Hata sayacı: 3 üst üste hata → 1 saat beklet
 *  - Cron kilidi: aynı anda iki cron çalışmasını önler
 */

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);

// ── Kilit ────────────────────────────────────────────────────────────────────
$lockFile = sys_get_temp_dir() . '/kargo_cron.lock';
$lockFp   = fopen($lockFile, 'c');
if (!flock($lockFp, LOCK_EX | LOCK_NB)) {
    echo "[" . date('Y-m-d H:i:s') . "] Başka bir cron çalışıyor, çıkılıyor.\n";
    exit(0);
}

$startTime = microtime(true);
echo "[" . date('Y-m-d H:i:s') . "] Kargo takip cron başlatılıyor...\n";

include __DIR__ . "/db.php";
include __DIR__ . "/telegram.php";
include __DIR__ . "/kargo_api.php";

// ── Hata tablosu ─────────────────────────────────────────────────────────────
try {
    $conn->exec("CREATE TABLE IF NOT EXISTS `kargo_takip_hata` (
        `takip_kodu`  VARCHAR(50) PRIMARY KEY,
        `hata_sayisi` INT DEFAULT 0,
        `son_hata`    TIMESTAMP NULL,
        `bekle_kadar` TIMESTAMP NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
} catch (Exception $e) {
    error_log("Hata tablosu oluşturulamadı: " . $e->getMessage());
}

// ── Sonlanmış durum kodları — bunlar tekrar sorgulanmaz ──────────────────────
// TESLIM_EDILEMEDI tekrar denenebilir (kurye tekrar gidebilir), bu yüzden listede yok
$SONLANAN_KODLAR = ['TESLIM', 'IADE'];

try {
    $stmt = $conn->prepare("
        SELECT kt.*, l.ilan_urun_ismi, l.ilan_kodu, l.kargo_alici_isim,
               ks.sirket_adi,
               COALESCE(kth.hata_sayisi, 0) AS hata_sayisi,
               kth.bekle_kadar
        FROM kargo_takip kt
        JOIN lists l ON kt.ilan_id = l.id
        LEFT JOIN kargo_sirketleri ks ON ks.id = l.kargo_sirketi_id
        LEFT JOIN kargo_takip_hata kth ON kth.takip_kodu = kt.takip_kodu
        WHERE
            (kt.son_durum_kodu IS NULL
             OR kt.son_durum_kodu NOT IN ('TESLIM','IADE'))
            AND (kt.son_guncelleme IS NULL
                 OR kt.son_guncelleme < DATE_SUB(NOW(), INTERVAL 15 MINUTE))
            AND (kth.bekle_kadar IS NULL OR kth.bekle_kadar < NOW())
        ORDER BY kt.son_guncelleme ASC
        LIMIT 50
    ");
    $stmt->execute();
    $kayitlar = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    // son_durum_kodu sütunu henüz yoksa eski sorguya düş
    $stmt = $conn->prepare("
        SELECT kt.*, l.ilan_urun_ismi, l.ilan_kodu, l.kargo_alici_isim,
               ks.sirket_adi,
               COALESCE(kth.hata_sayisi, 0) AS hata_sayisi,
               kth.bekle_kadar
        FROM kargo_takip kt
        JOIN lists l ON kt.ilan_id = l.id
        LEFT JOIN kargo_sirketleri ks ON ks.id = l.kargo_sirketi_id
        LEFT JOIN kargo_takip_hata kth ON kth.takip_kodu = kt.takip_kodu
        WHERE
            (kt.son_durum IS NULL
             OR (kt.son_durum NOT LIKE '%TESLİM EDİLDİ%' AND kt.son_durum NOT LIKE '%İADE%'))
            AND (kt.son_guncelleme IS NULL
                 OR kt.son_guncelleme < DATE_SUB(NOW(), INTERVAL 15 MINUTE))
            AND (kth.bekle_kadar IS NULL OR kth.bekle_kadar < NOW())
        ORDER BY kt.son_guncelleme ASC
        LIMIT 50
    ");
    $stmt->execute();
    $kayitlar = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// son_durum_kodu sütununu ekle (yoksa)
try {
    $conn->exec("ALTER TABLE kargo_takip ADD COLUMN IF NOT EXISTS son_durum_kodu VARCHAR(30) DEFAULT NULL");
} catch (Exception $e) { /* sessiz */ }

$toplam        = count($kayitlar);
$bildirimSayac = 0;
$hataSayac     = 0;
$degisimler    = [];

echo "Toplam $toplam kayıt kontrol edilecek.\n";

foreach ($kayitlar as $kayit) {
    $takip_kodu  = $kayit['takip_kodu'];
    $oncekiDurum = $kayit['son_durum'];
    $sirket_adi  = $kayit['sirket_adi'] ?? '';

    echo "  → [{$takip_kodu}] [{$sirket_adi}] Sorgulanıyor...\n";

    try {
        $kargoData = sorgulaKargo($sirket_adi, $takip_kodu);

        $yeniDurum     = $kargoData['_durum']         ?? 'Bilinmiyor';
        $yeniDurumKodu = $kargoData['_durum_kodu']    ?? normalizeDurumKodu($yeniDurum);
        $teslimTarih   = $kargoData['_teslim_tarihi'] ?? null;
        $kargoJson     = json_encode($kargoData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

        echo "  ✅ Durum: $yeniDurum [$yeniDurumKodu]\n";

        // DB güncelle
        try {
            $conn->prepare("UPDATE kargo_takip SET
                son_durum       = ?,
                son_durum_kodu  = ?,
                son_durum_json  = ?,
                teslim_durumu   = ?,
                teslim_tarihi   = ?,
                son_guncelleme  = NOW()
                WHERE id = ?")
                ->execute([$yeniDurum, $yeniDurumKodu, $kargoJson, $yeniDurum, $teslimTarih, $kayit['id']]);
        } catch (Exception $e) {
            // son_durum_kodu sütunu yoksa eski sorgu
            $conn->prepare("UPDATE kargo_takip SET
                son_durum      = ?,
                son_durum_json = ?,
                teslim_durumu  = ?,
                teslim_tarihi  = ?,
                son_guncelleme = NOW()
                WHERE id = ?")
                ->execute([$yeniDurum, $kargoJson, $yeniDurum, $teslimTarih, $kayit['id']]);
        }

        // Hata sayacını sıfırla
        $conn->prepare("INSERT INTO kargo_takip_hata (takip_kodu, hata_sayisi, son_hata, bekle_kadar)
                        VALUES (?, 0, NULL, NULL)
                        ON DUPLICATE KEY UPDATE hata_sayisi=0, son_hata=NULL, bekle_kadar=NULL")
             ->execute([$takip_kodu]);

        // Durum değiştiyse bildirim gönder
        if ($oncekiDurum !== null && $oncekiDurum !== $yeniDurum) {
            $degisimler[] = compact('kayit', 'takip_kodu', 'oncekiDurum', 'yeniDurum', 'yeniDurumKodu', 'kargoData');

            $mesaj = buildTelegramMesaj($kayit, $takip_kodu, $oncekiDurum, $yeniDurum, $yeniDurumKodu, $kargoData);
            if ($telegram->sendMessage($mesaj)) {
                $bildirimSayac++;
                echo "  📱 Telegram bildirimi gönderildi!\n";
            } else {
                echo "  ⚠️ Telegram bildirimi gönderilemedi!\n";
            }
        }

    } catch (Exception $e) {
        $hataSayac++;
        echo "  ❌ Hata [{$takip_kodu}]: " . $e->getMessage() . "\n";
        error_log("Kargo cron [{$takip_kodu}]: " . $e->getMessage());

        $yeniHataSayisi = intval($kayit['hata_sayisi']) + 1;
        $bekleKadar     = $yeniHataSayisi >= 3
            ? date('Y-m-d H:i:s', strtotime('+1 hour'))
            : null;

        if ($yeniHataSayisi >= 3) {
            echo "  ⏸️ [{$takip_kodu}] 3 hata → 1 saat beklemeye alındı.\n";
        }

        $conn->prepare("INSERT INTO kargo_takip_hata (takip_kodu, hata_sayisi, son_hata, bekle_kadar)
                        VALUES (?, ?, NOW(), ?)
                        ON DUPLICATE KEY UPDATE hata_sayisi=?, son_hata=NOW(), bekle_kadar=?")
             ->execute([$takip_kodu, $yeniHataSayisi, $bekleKadar, $yeniHataSayisi, $bekleKadar]);
    }

    sleep(1);
}

$elapsed = round(microtime(true) - $startTime, 2);
echo "[" . date('Y-m-d H:i:s') . "] Tamamlandı. $toplam kontrol, $bildirimSayac bildirim, $hataSayac hata. ({$elapsed}s)\n";

flock($lockFp, LOCK_UN);
fclose($lockFp);

// ═══════════════════════════════════════════════════════════════════════════════
// TELEGRAM MESAJ BUILDER
// ═══════════════════════════════════════════════════════════════════════════════
function buildTelegramMesaj(
    array  $kayit,
    string $takip_kodu,
    string $oncekiDurum,
    string $yeniDurum,
    string $yeniDurumKodu,
    array  $kargoData
): string {
    [$emoji, $baslik] = durumEmoji($yeniDurumKodu);

    $mesaj  = "{$emoji} <b>{$baslik}</b> <i>(Otomatik Takip)</i>\n\n";
    $mesaj .= "📦 <b>Ürün:</b> " . htmlspecialchars($kayit['ilan_urun_ismi']) . "\n";
    $mesaj .= "🔢 <b>İlan:</b> "  . htmlspecialchars($kayit['ilan_kodu']) . "\n";

    if (!empty($kayit['kargo_alici_isim'])) {
        $mesaj .= "👤 <b>Alıcı:</b> " . htmlspecialchars(mb_substr($kayit['kargo_alici_isim'], 0, 30)) . "\n";
    }
    if (!empty($kayit['sirket_adi'])) {
        $mesaj .= "🏢 <b>Kargo:</b> " . htmlspecialchars($kayit['sirket_adi']) . "\n";
    }

    $mesaj .= "📮 <b>Takip No:</b> <code>{$takip_kodu}</code>\n\n";
    $mesaj .= "🔄 <b>Durum Değişimi:</b>\n";
    $mesaj .= "⏪ <b>Önceki:</b> " . htmlspecialchars($oncekiDurum) . "\n";
    $mesaj .= "⏩ <b>Yeni:</b> "   . htmlspecialchars($yeniDurum) . "\n";

    // Teslim edilemedi ise son hareketi göster
    if ($yeniDurumKodu === 'TESLIM_EDILEMEDI') {
        $mesaj .= "\n🔔 <b>Dikkat:</b> Kurye teslim edemedi. Tekrar deneme yapılacak.\n";
        $sonHareket = $kargoData['_hareketler'][0] ?? null;
        if ($sonHareket && !empty($sonHareket['aciklama'])) {
            $mesaj .= "📝 <b>Sebep:</b> " . htmlspecialchars($sonHareket['aciklama']) . "\n";
        }
    }

    // Ek bilgiler — şirkete göre
    $sirket = strtolower($kayit['sirket_adi'] ?? '');

    if (str_contains($sirket, 'aras')) {
        if (!empty($kargoData['DeliveryUnitName'])) {
            $mesaj .= "\n🏢 <b>Teslim Şubesi:</b> " . htmlspecialchars($kargoData['DeliveryUnitName']) . "\n";
        }
        if (!empty($kargoData['DeliveryTown']) && !empty($kargoData['DeliveryCity'])) {
            $mesaj .= "📍 <b>Teslim Yeri:</b> " . htmlspecialchars($kargoData['DeliveryTown'] . '/' . $kargoData['DeliveryCity']) . "\n";
        }
        if (!empty($kargoData['PlannedDeliveryDate'])) {
            $mesaj .= "📅 <b>Plan. Teslim:</b> " . htmlspecialchars($kargoData['PlannedDeliveryDate']) . "\n";
        }
        if (!empty($kargoData['DeliveryDate'])) {
            $mesaj .= "✅ <b>Teslim Tarihi:</b> " . htmlspecialchars($kargoData['DeliveryDate']) . "\n";
        }
    } else {
        // Yurtiçi, MNG, Sürat, PTT
        if (!empty($kargoData['DeliveryUnitName'])) {
            $mesaj .= "\n🏢 <b>Teslim Birimi:</b> " . htmlspecialchars($kargoData['DeliveryUnitName']) . "\n";
        }
        if (!empty($kargoData['DeliveryCountyName']) && !empty($kargoData['DeliveryCityName'])) {
            $mesaj .= "📍 <b>Teslim Yeri:</b> " . htmlspecialchars($kargoData['DeliveryCountyName'] . '/' . $kargoData['DeliveryCityName']) . "\n";
        }
        if (!empty($kargoData['_teslim_tarihi'])) {
            $mesaj .= "📅 <b>Teslim Tarihi:</b> " . htmlspecialchars($kargoData['_teslim_tarihi']) . "\n";
        }
        if (!empty($kargoData['DeliveredTo'])) {
            $mesaj .= "🖊️ <b>Teslim Alan:</b> " . htmlspecialchars($kargoData['DeliveredTo']) . "\n";
        }
    }

    // Son hareket (varsa)
    if (!empty($kargoData['_hareketler'])) {
        $son = $kargoData['_hareketler'][0];
        if (!empty($son['konum'])) {
            $mesaj .= "📌 <b>Son Konum:</b> " . htmlspecialchars($son['konum']) . "\n";
        }
    }

    $mesaj .= "\n🕐 " . date('d.m.Y H:i:s');
    return $mesaj;
}
