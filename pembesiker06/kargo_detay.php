<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

include "../internal/db.php";
include "../internal/kargo_api.php";
header('Content-Type: application/json');

try {
    $input      = json_decode(file_get_contents('php://input'), true);
    $ilan_id    = intval($input['ilan_id'] ?? 0);
    $takip_kodu = preg_replace('/[^0-9A-Za-z]/', '', trim($input['takip_kodu'] ?? ''));

    if (!$ilan_id || strlen($takip_kodu) < 5) throw new Exception('Eksik bilgi');

    $stmt = $conn->prepare("SELECT l.ilan_urun_ismi, l.kargo_alici_isim, ks.sirket_adi
                            FROM lists l
                            LEFT JOIN kargo_sirketleri ks ON ks.id = l.kargo_sirketi_id
                            WHERE l.id = ?");
    $stmt->execute([$ilan_id]);
    $urun = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$urun) throw new Exception('Ürün bulunamadı');

    $sirket_adi = $urun['sirket_adi'] ?? '';
    $kargoData  = sorgulaKargo($sirket_adi, $takip_kodu);

    $yeniDurum     = $kargoData['_durum']      ?? 'Bilinmiyor';
    $yeniDurumKodu = $kargoData['_durum_kodu'] ?? normalizeDurumKodu($yeniDurum);

    // DB güncelle
    try {
        $conn->prepare("UPDATE kargo_takip SET son_durum=?, son_durum_kodu=?, son_guncelleme=NOW() WHERE takip_kodu=?")
             ->execute([$yeniDurum, $yeniDurumKodu, $takip_kodu]);
    } catch (Exception $e) {
        $conn->prepare("UPDATE kargo_takip SET son_durum=?, son_guncelleme=NOW() WHERE takip_kodu=?")
             ->execute([$yeniDurum, $takip_kodu]);
    }

    $html = buildDetayHtml($urun, $takip_kodu, $yeniDurum, $yeniDurumKodu, $kargoData, $sirket_adi);
    echo json_encode(['success' => true, 'html' => $html, 'teslim_durumu' => $yeniDurum, 'durum_kodu' => $yeniDurumKodu]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

// ─────────────────────────────────────────────────────────────
function buildDetayHtml(array $urun, string $kodu, string $durum, string $durumKodu, array $d, string $sirket): string {
    $renkMap = [
        'TESLIM'           => ['b-green',  'fa-check-circle'],
        'IADE'             => ['b-red',    'fa-exclamation-triangle'],
        'TESLIM_EDILEMEDI' => ['b-orange', 'fa-times-circle'],
        'DAGITIMDA'        => ['b-blue',   'fa-truck'],
        'TRANSFER'         => ['b-purple', 'fa-exchange-alt'],
        'BEKLEMEDE'        => ['b-gray',   'fa-box'],
    ];
    [$bc, $ic] = $renkMap[$durumKodu] ?? ['b-blue', 'fa-truck'];

    $h = '<style>
        .cd-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(180px,1fr));gap:10px;margin-bottom:16px;}
        .cd-item{background:#f8fafc;border-radius:8px;padding:12px;}
        .cd-lbl{font-size:10px;font-weight:700;color:#94a3b8;text-transform:uppercase;letter-spacing:.6px;}
        .cd-val{font-size:13px;font-weight:600;color:#1e293b;margin-top:3px;}
        .tl-item{display:flex;gap:12px;padding:10px 0;border-bottom:1px solid #f1f5f9;}
        .tl-item:last-child{border-bottom:none;}
        .tl-date{width:120px;flex-shrink:0;font-size:11px;color:#94a3b8;}
        .tl-body .tl-type{font-weight:600;font-size:12px;}
        .tl-body .tl-desc{font-size:11px;color:#64748b;margin-top:2px;}
        .tl-body .tl-loc{font-size:10px;color:#94a3b8;margin-top:1px;}
        .b{display:inline-flex;align-items:center;gap:4px;padding:5px 12px;border-radius:20px;font-size:12px;font-weight:700;}
        .b-green{background:#dcfce7;color:#16a34a;}
        .b-red{background:#fee2e2;color:#dc2626;}
        .b-orange{background:#fff7ed;color:#ea580c;}
        .b-blue{background:#dbeafe;color:#2563eb;}
        .b-purple{background:#f3e8ff;color:#7c3aed;}
        .b-gray{background:#f1f5f9;color:#475569;}
    </style>';

    // Header
    $h .= '<div style="display:flex;align-items:center;justify-content:space-between;margin-bottom:16px;padding:14px;background:#f8fafc;border-radius:10px;">';
    $h .= '<div><div style="font-weight:700;font-size:15px;">' . htmlspecialchars($urun['ilan_urun_ismi']) . '</div>';
    $h .= '<div style="font-size:12px;color:#94a3b8;margin-top:2px;">' . htmlspecialchars($sirket) . ' · Takip: <code>' . htmlspecialchars($kodu) . '</code></div></div>';
    $h .= '<span class="b ' . $bc . '"><i class="fas ' . $ic . '"></i> ' . htmlspecialchars($durum) . '</span>';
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
            'Gönderici'      => $d['SenderAccountAddressName']   ?? '',
            'Alıcı'          => $d['ReceiverAccountAddressName'] ?? '',
            'Çıkış'          => trim(($d['SourceTown']??'') . '/' . ($d['SourceCity']??''), '/'),
            'Teslimat'       => trim(($d['DeliveryTown']??'') . '/' . ($d['DeliveryCity']??''), '/'),
            'Teslim Şubesi'  => $d['DeliveryUnitName']           ?? '',
            'Waybill Tarihi' => $d['WaybillDate']                ?? '',
            'Plan. Teslim'   => $d['PlannedDeliveryDate']        ?? '',
            'Teslim Tarihi'  => $d['DeliveryDate']               ?? '',
            'Parça'          => $d['PieceCount']                 ?? '',
            'Ödeme'          => $d['LovPayorTypeName']           ?? '',
        ];
    } elseif (str_contains($s, 'ptt') || str_contains($s, 'mng') || str_contains($s, 'dhl')
           || str_contains($s, 'sürat') || str_contains($s, 'surat')
           || str_contains($s, 'hepsijet') || str_contains($s, 'sendeo')
           || str_contains($s, 'pamukkale') || str_contains($s, 'kargoist')
           || str_contains($s, 'trendyol') || str_contains($s, 'kolay')
           || str_contains($s, 'bringo')) {
        $fields = [
            'Durum'         => $d['_durum']         ?? '',
            'Teslim Tarihi' => $d['_teslim_tarihi'] ?? '',
        ];
    } else {
        // Yurtiçi
        $fields = [
            'Alıcı (Kargo)'  => $d['Receiver']             ?? '',
            'Gönderici'      => $d['Sender']                ?? '',
            'Teslim Birimi'  => $d['DeliveryUnitName']      ?? '',
            'Şube Tel'       => $d['DeliveryUnitTel']       ?? '',
            'Çıkış Şubesi'   => $d['DepartureUnitName']     ?? '',
            'Çıkış'          => trim(($d['DepartureCityName']??'') . '/' . ($d['DepartureCountyName']??''), '/'),
            'Teslim'         => trim(($d['DeliveryCityName']??'') . '/' . ($d['DeliveryCountyName']??''), '/'),
            'Gönderi Tarihi' => $d['ShipmentDate']          ?? '',
            'Teslim Tarihi'  => $d['DeliveryDate']          ?? '',
            'Tahmini Teslim' => $d['EstimatedDeliveryDate'] ?? '',
            'Teslim Alan'    => $d['DeliveredTo']           ?? '',
            'Ürün Tipi'      => $d['ProductName']           ?? '',
        ];
    }

    $h .= '<div class="cd-grid">';
    foreach ($fields as $l => $v) {
        if (empty($v) || $v === '/') continue;
        $h .= '<div class="cd-item"><div class="cd-lbl">' . $l . '</div><div class="cd-val">' . htmlspecialchars($v) . '</div></div>';
    }
    $h .= '</div>';

    // Hareket geçmişi
    $hareketler = $d['_hareketler'] ?? [];
    if (!empty($hareketler)) {
        $h .= '<div style="font-weight:700;font-size:13px;margin-bottom:8px;"><i class="fas fa-route" style="color:#6366f1;margin-right:6px;"></i>Hareket Geçmişi</div>';
        $h .= '<div style="max-height:260px;overflow-y:auto;">';
        foreach ($hareketler as $hk) {
            $hkKod  = normalizeDurumKodu(($hk['durum'] ?? '') . ' ' . ($hk['aciklama'] ?? ''));
            $hkRenk = match($hkKod) {
                'TESLIM'           => '#16a34a',
                'IADE'             => '#dc2626',
                'TESLIM_EDILEMEDI' => '#ea580c',
                'DAGITIMDA'        => '#2563eb',
                default            => '#334155',
            };
            $h .= '<div class="tl-item">';
            $h .= '<div class="tl-date">' . htmlspecialchars($hk['tarih'] ?? '') . '</div>';
            $h .= '<div class="tl-body">';
            $h .= '<div class="tl-type" style="color:' . $hkRenk . ';">' . htmlspecialchars($hk['durum'] ?? '') . '</div>';
            if (!empty($hk['aciklama'])) {
                $h .= '<div class="tl-desc">' . htmlspecialchars($hk['aciklama']) . '</div>';
            }
            if (!empty($hk['konum'])) {
                $h .= '<div class="tl-loc">📍 ' . htmlspecialchars($hk['konum']) . '</div>';
            }
            $h .= '</div></div>';
        }
        $h .= '</div>';
    }

    // Ham JSON
    $h .= '<details style="margin-top:8px;"><summary style="cursor:pointer;font-size:12px;color:#94a3b8;">Ham JSON</summary>';
    $h .= '<pre style="max-height:180px;overflow:auto;background:#1e293b;color:#e2e8f0;padding:12px;border-radius:8px;font-size:11px;margin-top:6px;">';
    $h .= htmlspecialchars(json_encode($d, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
    $h .= '</pre></details>';

    return $h;
}
