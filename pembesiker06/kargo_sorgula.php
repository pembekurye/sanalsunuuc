<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include "../internal/db.php";
include "../internal/telegram.php";
include "../internal/kargo_api.php";
header('Content-Type: application/json');
ob_start();

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') throw new Exception('Geçersiz istek metodu');

    $ilan_id    = intval($_POST['ilan_id'] ?? 0);
    $takip_kodu = preg_replace('/[^0-9A-Za-z]/', '', trim($_POST['takip_kodu'] ?? ''));

    if (!$ilan_id || strlen($takip_kodu) < 5) throw new Exception('Eksik veya geçersiz bilgi');

    // İlan + kargo şirketi bilgisini al
    $stmt = $conn->prepare("SELECT l.ilan_urun_ismi, l.ilan_kodu, l.kargo_alici_isim, l.kargo_sirketi_id,
                                   ks.sirket_adi
                            FROM lists l
                            LEFT JOIN kargo_sirketleri ks ON ks.id = l.kargo_sirketi_id
                            WHERE l.id = ?");
    $stmt->execute([$ilan_id]);
    $urun = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$urun) throw new Exception('Ürün bulunamadı');

    $alici_adi  = mb_substr($urun['kargo_alici_isim'] ?? 'Belirtilmemiş', 0, 25);
    $sirket_adi = $urun['sirket_adi'] ?? '';

    // ── Merkezi router ile kargo şirketine göre API seç ───────────────────────
    $kargoData = sorgulaKargo($sirket_adi, $takip_kodu);
    // ──────────────────────────────────────────────────────────────────────────

    // Mevcut kaydı kontrol et
    $stmt = $conn->prepare("SELECT * FROM kargo_takip WHERE takip_kodu = ?");
    $stmt->execute([$takip_kodu]);
    $mevcutKayit = $stmt->fetch(PDO::FETCH_ASSOC);

    $yeniDurum     = $kargoData['_durum']      ?? 'Bilinmiyor';
    $yeniDurumKodu = $kargoData['_durum_kodu'] ?? normalizeDurumKodu($yeniDurum);
    $teslimTarih   = $kargoData['_teslim_tarihi'] ?? null;
    $oncekiDurum   = $mevcutKayit ? $mevcutKayit['son_durum'] : null;
    $kargoJson     = json_encode($kargoData, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);

    if ($mevcutKayit) {
        try {
            $conn->prepare("UPDATE kargo_takip SET son_durum=?, son_durum_kodu=?, son_durum_json=?, teslim_durumu=?, teslim_tarihi=?, son_guncelleme=NOW(), bildirim_gonderildi=0 WHERE takip_kodu=?")
                 ->execute([$yeniDurum, $yeniDurumKodu, $kargoJson, $yeniDurum, $teslimTarih, $takip_kodu]);
        } catch (Exception $e) {
            $conn->prepare("UPDATE kargo_takip SET son_durum=?, son_durum_json=?, teslim_durumu=?, teslim_tarihi=?, son_guncelleme=NOW(), bildirim_gonderildi=0 WHERE takip_kodu=?")
                 ->execute([$yeniDurum, $kargoJson, $yeniDurum, $teslimTarih, $takip_kodu]);
        }
    } else {
        $conn->prepare("INSERT INTO kargo_takip (ilan_id, takip_kodu, son_durum, son_durum_json, teslim_durumu, teslim_tarihi, son_guncelleme) VALUES (?,?,?,?,?,?,NOW())")
             ->execute([$ilan_id, $takip_kodu, $yeniDurum, $kargoJson, $yeniDurum, $teslimTarih]);
    }

    // lists tablosundaki kargo_takip_kodu sütununu güncelle (Tamamla butonu için gerekli)
    try {
        $conn->prepare("UPDATE lists SET kargo_takip_kodu = ? WHERE id = ?")
             ->execute([$takip_kodu, $ilan_id]);
    } catch (Exception $e) { /* sütun yoksa sessizce geç */ }

    // Telegram bildirimi — sadece durum değiştiyse veya yeni kayıtsa gönder
    $durumDegisti = $oncekiDurum !== null && $oncekiDurum !== $yeniDurum;
    $yeniKayit    = !$mevcutKayit;

    if ($durumDegisti || $yeniKayit) {
        if ($yeniKayit) {
            $prefix = "🆕 <b>YENİ KARGO EKLENDİ!</b>";
        } else {
            [$emoji, $baslik] = durumEmoji($yeniDurumKodu);
            $prefix = "{$emoji} <b>{$baslik}</b>";
        }

        $mesaj  = "$prefix\n\n";
        $mesaj .= "📦 <b>Ürün:</b> "  . htmlspecialchars($urun['ilan_urun_ismi']) . "\n";
        $mesaj .= "👤 <b>Alıcı:</b> " . htmlspecialchars($alici_adi) . "\n";
        $mesaj .= "🏢 <b>Kargo:</b> " . htmlspecialchars($urun['sirket_adi'] ?? 'Bilinmiyor') . "\n";
        $mesaj .= "📮 <b>Takip:</b> <code>$takip_kodu</code>\n";
        $mesaj .= "📍 <b>Durum:</b> " . htmlspecialchars($yeniDurum) . "\n";
        if ($durumDegisti) {
            $mesaj .= "🔄 <b>Önceki:</b> " . htmlspecialchars($oncekiDurum) . "\n";
        }
        // Teslim edilemedi uyarısı
        if ($yeniDurumKodu === 'TESLIM_EDILEMEDI') {
            $mesaj .= "\n🔔 <b>Dikkat:</b> Kurye teslim edemedi. Tekrar deneme yapılacak.\n";
            $sonHareket = $kargoData['_hareketler'][0] ?? null;
            if ($sonHareket && !empty($sonHareket['aciklama'])) {
                $mesaj .= "📝 <b>Sebep:</b> " . htmlspecialchars($sonHareket['aciklama']) . "\n";
            }
        }
        // Ek bilgiler
        if (!empty($kargoData['DeliveryUnitName'])) {
            $mesaj .= "🏢 <b>Teslim Birimi:</b> " . htmlspecialchars($kargoData['DeliveryUnitName']) . "\n";
        }
        if (!empty($kargoData['_teslim_tarihi'])) {
            $mesaj .= "📅 <b>Teslim Tarihi:</b> " . htmlspecialchars($kargoData['_teslim_tarihi']) . "\n";
        }
        $mesaj .= "\n🕐 " . date('d.m.Y H:i:s');

        $telegram->sendMessage($mesaj);

        // Bildirim gönderildi olarak işaretle
        $conn->prepare("UPDATE kargo_takip SET bildirim_gonderildi = 1 WHERE takip_kodu = ?")
             ->execute([$takip_kodu]);
    }

    // HTML çıktısı
    $html = buildKargoHtml($takip_kodu, $alici_adi, $yeniDurum, $yeniDurumKodu, $kargoData, $urun['sirket_adi'] ?? '');

    ob_clean();
    echo json_encode(['success' => true, 'message' => 'Kargo bilgileri kaydedildi', 'html' => $html, 'teslim_durumu' => $yeniDurum, 'durum_kodu' => $yeniDurumKodu]);

} catch (PDOException $e) {
    ob_clean(); echo json_encode(['success' => false, 'message' => 'DB hatası: ' . $e->getMessage()]);
} catch (Exception $e) {
    ob_clean(); echo json_encode(['success' => false, 'message' => 'Hata: ' . $e->getMessage()]);
}
ob_end_flush();

// ═══════════════════════════════════════════════════════════════
// HTML BUILDER — tüm kargo şirketleri için ortak
// ═══════════════════════════════════════════════════════════════
function buildKargoHtml(string $takip_kodu, string $alici, string $durum, string $durumKodu, array $d, string $sirket): string {
    // Renk
    $renkMap = [
        'TESLIM'           => '#dcfce7;color:#16a34a',
        'IADE'             => '#fee2e2;color:#dc2626',
        'TESLIM_EDILEMEDI' => '#fff7ed;color:#ea580c',
        'DAGITIMDA'        => '#dbeafe;color:#2563eb',
        'TRANSFER'         => '#f3e8ff;color:#7c3aed',
        'BEKLEMEDE'        => '#f1f5f9;color:#475569',
    ];
    $bc = $renkMap[$durumKodu] ?? '#f1f5f9;color:#475569';

    $h = '<div style="font-family:Inter,sans-serif;font-size:13px;">';

    // Başlık
    $h .= '<div style="display:flex;align-items:center;gap:12px;margin-bottom:16px;padding:14px;background:#f8fafc;border-radius:10px;">';
    $h .= '<div style="flex:1;"><div style="font-weight:700;font-size:15px;color:#1e293b;">' . htmlspecialchars($sirket) . '</div>';
    $h .= '<div style="color:#94a3b8;font-size:12px;margin-top:2px;">Takip No: <code>' . htmlspecialchars($takip_kodu) . '</code></div></div>';
    $h .= '<span style="padding:6px 14px;border-radius:20px;font-weight:700;font-size:13px;background:' . $bc . ';">' . htmlspecialchars($durum) . '</span>';
    $h .= '</div>';

    // Teslim edilemedi uyarısı
    if ($durumKodu === 'TESLIM_EDILEMEDI') {
        $h .= '<div style="background:#fff7ed;border:1px solid #fed7aa;border-radius:8px;padding:12px;margin-bottom:14px;font-size:13px;color:#9a3412;">';
        $h .= '⚠️ <b>Teslim Edilemedi:</b> Kurye adresinizde teslim edemedi. Kargo şubesine gidebilir veya yeni teslimat randevusu alabilirsiniz.';
        $sonHareket = $d['_hareketler'][0] ?? null;
        if ($sonHareket && !empty($sonHareket['aciklama'])) {
            $h .= '<br><small>' . htmlspecialchars($sonHareket['aciklama']) . '</small>';
        }
        $h .= '</div>';
    }

    // Detay alanları — şirkete göre
    $s = strtolower($sirket);
    $fields = [];

    if (str_contains($s, 'aras')) {
        $fields = [
            'Gönderici'      => $d['SenderAccountAddressName']   ?? '-',
            'Alıcı'          => $d['ReceiverAccountAddressName'] ?? '-',
            'Çıkış'          => trim(($d['SourceTown']??'') . ' / ' . ($d['SourceCity']??''), ' /'),
            'Teslimat'       => trim(($d['DeliveryTown']??'') . ' / ' . ($d['DeliveryCity']??''), ' /'),
            'Teslim Şubesi'  => $d['DeliveryUnitName']           ?? '-',
            'Waybill Tarihi' => $d['WaybillDate']                ?? '-',
            'Plan. Teslim'   => $d['PlannedDeliveryDate']        ?? '-',
            'Teslim Tarihi'  => !empty($d['DeliveryDate']) ? $d['DeliveryDate'] : '-',
            'Parça'          => $d['PieceCount']                 ?? '-',
            'Ödeme'          => $d['LovPayorTypeName']           ?? '-',
        ];
    } elseif (str_contains($s, 'mng') || str_contains($s, 'dhl')) {
        $fields = [
            'Durum'          => $d['_durum']         ?? '-',
            'Teslim Tarihi'  => $d['_teslim_tarihi'] ?? '-',
        ];
    } elseif (str_contains($s, 'sürat') || str_contains($s, 'surat')) {
        $fields = [
            'Durum'          => $d['KargoDurumu']    ?? $d['_durum']         ?? '-',
            'Teslim Tarihi'  => $d['TeslimTarihi']   ?? $d['_teslim_tarihi'] ?? '-',
        ];
    } elseif (str_contains($s, 'ptt') || str_contains($s, 'hepsijet')
           || str_contains($s, 'sendeo') || str_contains($s, 'pamukkale')
           || str_contains($s, 'kargoist') || str_contains($s, 'trendyol')
           || str_contains($s, 'kolay') || str_contains($s, 'bringo')) {
        $fields = [
            'Durum'          => $d['_durum']         ?? '-',
            'Teslim Tarihi'  => $d['_teslim_tarihi'] ?? '-',
        ];
    } else {
        // Yurtiçi
        $fields = [
            'Alıcı (Kargo)'  => $d['Receiver']             ?? '-',
            'Gönderici'      => $d['Sender']                ?? '-',
            'Teslim Birimi'  => $d['DeliveryUnitName']      ?? '-',
            'Şube Tel'       => $d['DeliveryUnitTel']       ?? '-',
            'Çıkış Şubesi'   => $d['DepartureUnitName']     ?? '-',
            'Çıkış'          => trim(($d['DepartureCityName']??'') . ' / ' . ($d['DepartureCountyName']??''), ' /'),
            'Teslim'         => trim(($d['DeliveryCityName']??'') . ' / ' . ($d['DeliveryCountyName']??''), ' /'),
            'Gönderi Tarihi' => $d['ShipmentDate']          ?? '-',
            'Teslim Tarihi'  => $d['DeliveryDate']          ?? '-',
            'Tahmini Teslim' => $d['EstimatedDeliveryDate'] ?? '-',
            'Teslim Alan'    => $d['DeliveredTo']           ?? '-',
        ];
    }

    if (!empty($fields)) {
        $h .= '<div style="display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-bottom:16px;">';
        foreach ($fields as $label => $val) {
            if ($val === '-' || $val === '' || $val === ' / ') continue;
            $h .= '<div style="background:#f8fafc;border-radius:8px;padding:10px;">';
            $h .= '<div style="font-size:11px;color:#94a3b8;font-weight:600;text-transform:uppercase;letter-spacing:.5px;">' . $label . '</div>';
            $h .= '<div style="font-weight:600;color:#1e293b;margin-top:3px;">' . htmlspecialchars($val) . '</div>';
            $h .= '</div>';
        }
        $h .= '</div>';
    }

    // Hareket geçmişi
    $hareketler = $d['_hareketler'] ?? [];
    if (!empty($hareketler)) {
        $h .= '<div style="font-weight:700;color:#1e293b;margin-bottom:8px;font-size:13px;">';
        $h .= '<i class="fas fa-route" style="color:#6366f1;margin-right:6px;"></i>Hareket Geçmişi</div>';
        $h .= '<div style="max-height:240px;overflow-y:auto;">';
        foreach ($hareketler as $hk) {
            $hkDurumKodu = normalizeDurumKodu($hk['durum'] . ' ' . $hk['aciklama']);
            $hkRenk = match($hkDurumKodu) {
                'TESLIM'           => '#16a34a',
                'IADE'             => '#dc2626',
                'TESLIM_EDILEMEDI' => '#ea580c',
                'DAGITIMDA'        => '#2563eb',
                default            => '#64748b',
            };
            $h .= '<div style="display:flex;gap:10px;padding:9px 0;border-bottom:1px solid #f1f5f9;">';
            $h .= '<div style="width:120px;flex-shrink:0;font-size:11px;color:#94a3b8;">' . htmlspecialchars($hk['tarih'] ?? '') . '</div>';
            $h .= '<div style="flex:1;">';
            $h .= '<div style="font-weight:600;font-size:12px;color:' . $hkRenk . ';">' . htmlspecialchars($hk['durum'] ?? '') . '</div>';
            if (!empty($hk['aciklama'])) {
                $h .= '<div style="font-size:11px;color:#64748b;margin-top:1px;">' . htmlspecialchars($hk['aciklama']) . '</div>';
            }
            if (!empty($hk['konum'])) {
                $h .= '<div style="font-size:10px;color:#94a3b8;margin-top:1px;">📍 ' . htmlspecialchars($hk['konum']) . '</div>';
            }
            $h .= '</div></div>';
        }
        $h .= '</div>';
    }

    // Ham JSON
    $h .= '<details style="margin-top:10px;"><summary style="cursor:pointer;font-size:12px;color:#94a3b8;">Ham JSON</summary>';
    $h .= '<pre style="max-height:180px;overflow:auto;background:#1e293b;color:#e2e8f0;padding:12px;border-radius:8px;font-size:11px;margin-top:6px;">';
    $h .= htmlspecialchars(json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    $h .= '</pre></details>';

    $h .= '</div>';
    return $h;
}

?>
