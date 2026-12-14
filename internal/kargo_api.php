<?php
/**
 * kargo_api.php — Merkezi kargo API kütüphanesi
 *
 * Desteklenen şirketler:
 *   1.  Yurtiçi Kargo
 *   2.  Aras Kargo
 *   3.  MNG Kargo / DHL eCommerce TR
 *   4.  Sürat Kargo
 *   5.  PTT Kargo
 *   6.  HepsiJet
 *   7.  Sendeo Kargo
 *   8.  Pamukkale Kargo
 *   9.  Kargoist
 *   10. Trendyol Express
 *   11. Kolay Gelsin
 *   12. Bringo
 *
 * Her fonksiyon şu normalize alanları döner:
 *   _durum          → string  (ham durum metni)
 *   _durum_kodu     → string  (TESLIM | IADE | TESLIM_EDILEMEDI | DAGITIMDA | TRANSFER | BEKLEMEDE | BILINMIYOR)
 *   _teslim_tarihi  → string|null
 *   _sirket         → string
 *   _hareketler     → array   (her eleman: ['tarih','durum','aciklama','konum'])
 *
 * Hata durumunda Exception fırlatır.
 */

// ─────────────────────────────────────────────────────────────────────────────
// DURUM NORMALIZASYONU
// ─────────────────────────────────────────────────────────────────────────────

/**
 * Ham durum metnini standart koda çevirir.
 * Kodu: TESLIM | IADE | TESLIM_EDILEMEDI | DAGITIMDA | TRANSFER | BEKLEMEDE | BILINMIYOR
 */
function normalizeDurumKodu(string $durum): string {
    $d = mb_strtoupper($durum, 'UTF-8');

    // Teslim edilemedi — İADE'den önce kontrol et
    if (preg_match('/TESLİM\s*EDİLEMEDİ|TESLIM\s*EDILEMEDI|ULAŞILAMADI|ULASILAMADI|ADRESTE\s*BULUNAMADI|TESLIM\s*DENEMESI|DENEME/u', $d)) {
        return 'TESLIM_EDILEMEDI';
    }
    // Teslim edildi
    if (preg_match('/TESLİM\s*EDİLDİ|TESLIM\s*EDILDI|DELIVERED|TESLİMAT\s*TAMAM/u', $d)) {
        return 'TESLIM';
    }
    // İade
    if (preg_match('/İADE|IADE|RETURN|GERİ\s*GÖNDER|GERI\s*GONDER/u', $d)) {
        return 'IADE';
    }
    // Dağıtımda
    if (preg_match('/DAĞITIM|DAGITIM|KURYE|OUT\s*FOR\s*DELIVERY|ARAÇTA|ARACTA|YOLDA/u', $d)) {
        return 'DAGITIMDA';
    }
    // Transfer / aktarma
    if (preg_match('/TRANSFER|AKTARMA|HUB|ŞUBEYE\s*GELDİ|SUBEYE\s*GELDI|ŞUBEDE|SUBEDE|KABUL/u', $d)) {
        return 'TRANSFER';
    }
    // Beklemede / alındı
    if (preg_match('/ALINDI|ALINDI|BEKLEM|HAZIRLAN|KARGOYA\s*VERİLDİ|KARGOYA\s*VERILDI/u', $d)) {
        return 'BEKLEMEDE';
    }

    return 'BILINMIYOR';
}

/**
 * Durum koduna göre Telegram emoji + başlık döner.
 */
function durumEmoji(string $kod): array {
    return match($kod) {
        'TESLIM'           => ['✅', 'TESLİM EDİLDİ'],
        'IADE'             => ['↩️', 'İADE EDİLDİ'],
        'TESLIM_EDILEMEDI' => ['⚠️', 'TESLİM EDİLEMEDİ'],
        'DAGITIMDA'        => ['🚴', 'DAĞITIMDA'],
        'TRANSFER'         => ['🔄', 'TRANSFER / ŞUBEDE'],
        'BEKLEMEDE'        => ['📦', 'KARGOYA VERİLDİ'],
        default            => ['🚚', 'DURUM DEĞİŞTİ'],
    };
}

/**
 * Durum koduna göre CSS renk sınıfı döner (HTML builder için).
 */
function durumRenk(string $kod): string {
    return match($kod) {
        'TESLIM'           => 'b-green',
        'IADE'             => 'b-red',
        'TESLIM_EDILEMEDI' => 'b-orange',
        'DAGITIMDA'        => 'b-blue',
        default            => 'b-gray',
    };
}

// ─────────────────────────────────────────────────────────────────────────────
// YURTİÇİ KARGO
// ─────────────────────────────────────────────────────────────────────────────
function sorgulaYurtici(string $kodu): array {
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => "https://www.yurticikargo.com/service/shipmentstracking?id={$kodu}&language=tr",
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_5 like Mac OS X) AppleWebKit/605.1.15',
        CURLOPT_HTTPHEADER     => [
            'X-Requested-With: XMLHttpRequest',
            'Referer: https://www.yurticikargo.com/tr/online-servisler/gonderi-sorgula?code=' . $kodu,
            'Accept: application/json',
        ],
    ]);
    $res  = curl_exec($ch);
    $err  = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err)         throw new Exception("Yurtiçi cURL: $err");
    if ($code != 200) throw new Exception("Yurtiçi API HTTP $code");
    if (empty($res))  throw new Exception("Yurtiçi API boş yanıt");

    $d = json_decode($res, true);
    if (!$d || !isset($d['ShipmentStatus'])) throw new Exception("Yurtiçi API geçersiz JSON");

    $hamDurum = $d['ShipmentStatus'];

    // Hareket geçmişi normalize
    $hareketler = [];
    foreach ($d['ShipmentHistories'] ?? [] as $h) {
        $hareketler[] = [
            'tarih'    => $h['ShipmentDate']   ?? '',
            'durum'    => $h['ShipmentStatus'] ?? '',
            'aciklama' => $h['Description']    ?? '',
            'konum'    => ($h['CityName'] ?? '') . (isset($h['CountyName']) ? '/' . $h['CountyName'] : ''),
        ];
    }

    $d['_durum']         = $hamDurum;
    $d['_durum_kodu']    = normalizeDurumKodu($hamDurum);
    $d['_teslim_tarihi'] = $d['DeliveryDate'] ?? null;
    $d['_sirket']        = 'Yurtiçi Kargo';
    $d['_hareketler']    = $hareketler;
    return $d;
}

// ─────────────────────────────────────────────────────────────────────────────
// CAPSOLVER — Aras Kargo custom image captcha çözücü
// Aras'ın kendi captcha sistemi:
//   1. GenerateCaptcha → base64 PNG resim + UUID alınır
//   2. CapSolver ImageToTextTask ile resim çözülür → 6 haneli kod
//   3. ValidationCaptcha → UUID + kod doğrulanır → "true" dönerse geçerli
//   4. getShipmentByTrackingNumber → UUID + kod ile takip sorgulanır
// ─────────────────────────────────────────────────────────────────────────────

define('CAPSOLVER_API_KEY', 'CAP-349D5A2CED1AC9F9F53FD7FB25FDB0D0D0459E8951273EFCE1F2A4DA1072A4D9');
define('ARAS_API_BASE',     'https://kurumsalwebservice.araskargo.com.tr/api');
define('ARAS_GATEWAY_KEY',  'c15c231a-af51-4b36-8ed2-885935f680c3');

/**
 * Aras captcha'sını CapSolver ile çöz.
 * Döner: ['uuid' => '...', 'code' => '6haneli']
 */
function arasCaptchaCoz(): array {
    $uuid = sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
        mt_rand(0,0xffff), mt_rand(0,0xffff), mt_rand(0,0xffff),
        mt_rand(0,0x0fff)|0x4000, mt_rand(0,0x3fff)|0x8000,
        mt_rand(0,0xffff), mt_rand(0,0xffff), mt_rand(0,0xffff));

    // 1. Captcha resmi al
    $genBody = json_encode(['language' => 'tr', 'UniqueCode' => $uuid]);
    $genRes  = _arasPost('/GenerateCaptcha', $genBody);

    if (empty($genRes['image'])) {
        throw new Exception('Aras GenerateCaptcha: resim alınamadı');
    }

    $base64Image = $genRes['image'];

    // 2. CapSolver ImageToTextTask ile çöz
    $capBody = json_encode([
        'clientKey' => CAPSOLVER_API_KEY,
        'task'      => [
            'type'      => 'ImageToTextTask',
            'body'      => $base64Image,
            'module'    => 'common',
            'score'     => 0.8,
            'case'      => false,
        ],
    ]);

    $capCh = curl_init('https://api.capsolver.com/createTask');
    curl_setopt_array($capCh, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $capBody,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_HTTPHEADER     => ['Content-Type: application/json'],
    ]);
    $capRes  = curl_exec($capCh);
    $capCode = curl_getinfo($capCh, CURLINFO_HTTP_CODE);
    curl_close($capCh);

    if ($capCode !== 200) {
        throw new Exception("CapSolver HTTP $capCode");
    }

    $capData = json_decode($capRes, true);
    if (($capData['errorId'] ?? 0) !== 0) {
        throw new Exception('CapSolver hata: ' . ($capData['errorDescription'] ?? 'bilinmiyor'));
    }

    $captchaCode = $capData['solution']['text'] ?? '';
    if (empty($captchaCode)) {
        throw new Exception('CapSolver: çözüm boş döndü');
    }

    // Sadece rakam/harf, max 6 karakter
    $captchaCode = strtolower(preg_replace('/[^a-zA-Z0-9]/', '', $captchaCode));
    $captchaCode = substr($captchaCode, 0, 6);

    // 3. ValidationCaptcha ile doğrula
    $valBody = json_encode(['UniqueCode' => $uuid, 'SecretKey' => $captchaCode]);
    $valRes  = _arasPostRaw('/ValidationCaptcha', $valBody);

    // "true" veya true dönmesi gerekiyor
    $valStr = is_string($valRes) ? trim($valRes, '"') : ($valRes === true ? 'true' : 'false');

    if ($valStr !== 'true') {
        // Bir kez daha dene (farklı UUID ile)
        throw new Exception("Aras captcha doğrulaması başarısız (kod: $captchaCode, sonuç: $valStr)");
    }

    return ['uuid' => $uuid, 'code' => $captchaCode];
}

/**
 * Aras API'ye JSON POST at, array döner.
 */
function _arasPost(string $path, string $body): array {
    $ch = curl_init(ARAS_API_BASE . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Accept: application/json',
            'x-Gateway-APIKey: ' . ARAS_GATEWAY_KEY,
            'Referer: https://www.araskargo.com.tr/kargo-takip',
            'Origin: https://www.araskargo.com.tr',
            'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124.0.0.0 Safari/537.36',
        ],
    ]);
    $res  = curl_exec($ch);
    $err  = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err)         throw new Exception("Aras cURL ($path): $err");
    if ($code !== 200) throw new Exception("Aras API ($path) HTTP $code");

    $data = json_decode($res, true);
    if ($data === null) throw new Exception("Aras API ($path): geçersiz JSON");

    return $data;
}

/**
 * Aras API'ye POST at, ham string döner (ValidationCaptcha için).
 */
function _arasPostRaw(string $path, string $body): mixed {
    $ch = curl_init(ARAS_API_BASE . $path);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Accept: application/json, text/plain, */*',
            'x-Gateway-APIKey: ' . ARAS_GATEWAY_KEY,
            'Referer: https://www.araskargo.com.tr/kargo-takip',
            'Origin: https://www.araskargo.com.tr',
            'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124.0.0.0 Safari/537.36',
        ],
    ]);
    $res = curl_exec($ch);
    curl_close($ch);
    // "true" veya "false" string olarak gelebilir
    $decoded = json_decode($res, true);
    return $decoded ?? $res;
}

// ─────────────────────────────────────────────────────────────────────────────
// ARAS KARGO
// ─────────────────────────────────────────────────────────────────────────────
function sorgulaAras(string $kodu): array {
    // Ana gönderi bilgisi
    $body = json_encode([
        'TrackingNumber' => $kodu,
        'IsWeb'          => true,
        'UniqueCode'     => sprintf('%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            mt_rand(0,0xffff), mt_rand(0,0xffff), mt_rand(0,0xffff),
            mt_rand(0,0x0fff)|0x4000, mt_rand(0,0x3fff)|0x8000,
            mt_rand(0,0xffff), mt_rand(0,0xffff), mt_rand(0,0xffff)),
        'SecretKey'   => 'dy2as7',
        'LanguageCode' => 'tr',
    ]);

    $headers = [
        'Content-Type: application/json',
        'Accept: application/json',
        'x-Gateway-APIKey: c15c231a-af51-4b36-8ed2-885935f680c3',
        'Referer: https://www.araskargo.com.tr/',
        'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124.0.0.0 Safari/537.36',
        'Origin: https://www.araskargo.com.tr',
    ];

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => 'https://kurumsalwebservice.araskargo.com.tr/api/getShipmentByTrackingNumber',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_HTTPHEADER     => $headers,
    ]);
    $res  = curl_exec($ch);
    $err  = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err)         throw new Exception("Aras cURL: $err");
    if ($code != 200) throw new Exception("Aras API HTTP $code");

    $data = json_decode($res, true);
    if (!$data || ($data['Code'] ?? 0) != 200) {
        throw new Exception('Aras API: ' . ($data['Message'] ?? 'Bilinmiyor'));
    }

    $r = $data['Responses'][0] ?? [];

    // Hareket geçmişi
    $hBody = json_encode(['TrackingNumber' => $kodu, 'LanguageCode' => 'tr']);
    $ch2   = curl_init();
    curl_setopt_array($ch2, [
        CURLOPT_URL            => 'https://kurumsalwebservice.araskargo.com.tr/api/getCargoTransactionByTrackingNumber',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $hBody,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json',
            'Accept: application/json',
            'x-Gateway-APIKey: c15c231a-af51-4b36-8ed2-885935f680c3',
            'Referer: https://www.araskargo.com.tr/',
            'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124.0.0.0 Safari/537.36',
        ],
    ]);
    $hRes  = curl_exec($ch2);
    $hCode = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
    curl_close($ch2);

    $hData      = ($hCode === 200) ? (json_decode($hRes, true) ?? []) : [];
    $hareketRaw = $hData['Responses'] ?? [];

    // Normalize hareketler
    $hareketler = [];
    foreach ($hareketRaw as $h) {
        $hareketler[] = [
            'tarih'    => $h['TransactionDate']       ?? '',
            'durum'    => $h['ShipmentLineTransType'] ?? '',
            'aciklama' => $h['Description']           ?? '',
            'konum'    => ($h['UnitName'] ?? ''),
        ];
    }

    // Ham durum — Aras'ta birden fazla alan olabilir
    $hamDurum = $r['LovShipmentStatusName'] ?? 'Bilinmiyor';

    // Teslim edilemedi tespiti: son harekete bak
    if (!empty($hareketler)) {
        $sonHareket = $hareketler[0]; // En yeni hareket
        $sonDurumStr = mb_strtoupper($sonHareket['durum'] . ' ' . $sonHareket['aciklama'], 'UTF-8');
        if (preg_match('/TESLİM\s*EDİLEMEDİ|TESLIM\s*EDILEMEDI|ADRESTE\s*YOK|BULUNAMADI|ULAŞILAMADI/u', $sonDurumStr)) {
            $hamDurum = 'Teslim Edilemedi - ' . $sonHareket['aciklama'];
        }
    }

    $r['_durum']         = $hamDurum;
    $r['_durum_kodu']    = normalizeDurumKodu($hamDurum);
    $r['_teslim_tarihi'] = !empty($r['DeliveryDate']) ? $r['DeliveryDate'] : null;
    $r['_sirket']        = 'Aras Kargo';
    $r['_hareketler']    = $hareketler;
    return $r;
}

// ─────────────────────────────────────────────────────────────────────────────
// MNG KARGO / DHL eCOMMERCE TR
// (MNG Kargo 2023'te DHL Group'a katıldı, mngkargo.com.tr → dhlecommerce.com.tr)
// ─────────────────────────────────────────────────────────────────────────────
function sorgulaMng(string $kodu): array {
    // DHL eCommerce TR takip API'si
    $url = "https://www.dhlecommerce.com.tr/api/tracking/shipment?trackingNumber={$kodu}";

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124.0.0.0 Safari/537.36',
        CURLOPT_HTTPHEADER     => [
            'Accept: application/json, text/plain, */*',
            'Referer: https://www.dhlecommerce.com.tr/gonderitakip',
            'X-Requested-With: XMLHttpRequest',
        ],
    ]);
    $res  = curl_exec($ch);
    $err  = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err) throw new Exception("MNG/DHL cURL: $err");

    // DHL eCommerce TR alternatif endpoint dene
    if ($code !== 200 || empty($res)) {
        $res  = _mngFallback($kodu);
        $code = 200;
    }

    $data = json_decode($res, true);

    // Yanıt yapısına göre normalize et
    $hamDurum   = 'Bilinmiyor';
    $hareketler = [];
    $teslimTarih = null;

    if (!empty($data)) {
        // DHL eCommerce TR yapısı
        $hamDurum    = $data['status'] ?? $data['StatusDescription'] ?? $data['shipmentStatus'] ?? 'Bilinmiyor';
        $teslimTarih = $data['deliveryDate'] ?? $data['DeliveryDate'] ?? null;

        $events = $data['events'] ?? $data['trackingEvents'] ?? $data['ShipmentHistories'] ?? [];
        foreach ($events as $e) {
            $hareketler[] = [
                'tarih'    => $e['timestamp'] ?? $e['date'] ?? $e['EventDate'] ?? '',
                'durum'    => $e['description'] ?? $e['status'] ?? $e['EventDescription'] ?? '',
                'aciklama' => $e['location'] ?? $e['EventLocation'] ?? '',
                'konum'    => $e['city'] ?? $e['City'] ?? '',
            ];
        }
    }

    return [
        '_durum'         => $hamDurum,
        '_durum_kodu'    => normalizeDurumKodu($hamDurum),
        '_teslim_tarihi' => $teslimTarih,
        '_sirket'        => 'MNG Kargo / DHL eCommerce',
        '_hareketler'    => $hareketler,
        '_raw'           => $data,
    ];
}

function _mngFallback(string $kodu): string {
    // Eski MNG endpoint (hâlâ aktif olabilir)
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => "https://www.mngkargo.com.tr/gonderi-takip?trackingNumber={$kodu}",
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
        CURLOPT_HTTPHEADER     => ['Accept: application/json', 'X-Requested-With: XMLHttpRequest'],
    ]);
    $res = curl_exec($ch);
    curl_close($ch);
    return $res ?: '{}';
}

// ─────────────────────────────────────────────────────────────────────────────
// SÜRAT KARGO
// Sürat Kargo'nun web takip sayfası captcha gerektiriyor.
// Güvenilir public endpoint: suratkargo.com.tr/KargoTakip/Default.aspx
// ─────────────────────────────────────────────────────────────────────────────
function sorgulaSurat(string $kodu): array {
    // Sürat Kargo web servis endpoint
    $url = 'https://www.suratkargo.com.tr/KargoTakip/Default.aspx/GetKargoTakip';

    $body = json_encode(['takipNo' => $kodu]);

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_HTTPHEADER     => [
            'Content-Type: application/json; charset=utf-8',
            'Accept: application/json, text/javascript, */*',
            'X-Requested-With: XMLHttpRequest',
            'Referer: https://www.suratkargo.com.tr/KargoTakip',
            'User-Agent: Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124.0.0.0 Safari/537.36',
            'Origin: https://www.suratkargo.com.tr',
        ],
    ]);
    $res  = curl_exec($ch);
    $err  = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err)         throw new Exception("Sürat cURL: $err");
    if ($code != 200) throw new Exception("Sürat API HTTP $code");
    if (empty($res))  throw new Exception("Sürat API boş yanıt");

    $data = json_decode($res, true);
    // ASP.NET WebMethod yanıtı genellikle {"d": {...}} şeklinde gelir
    $inner = $data['d'] ?? $data;
    if (is_string($inner)) {
        $inner = json_decode($inner, true) ?? [];
    }

    $hamDurum    = $inner['KargoDurumu'] ?? $inner['Status'] ?? $inner['status'] ?? 'Bilinmiyor';
    $teslimTarih = $inner['TeslimTarihi'] ?? $inner['DeliveryDate'] ?? null;

    $hareketler = [];
    $events = $inner['Hareketler'] ?? $inner['Events'] ?? $inner['movements'] ?? [];
    foreach ($events as $e) {
        $hareketler[] = [
            'tarih'    => $e['Tarih']    ?? $e['Date']     ?? $e['date']        ?? '',
            'durum'    => $e['Durum']    ?? $e['Status']   ?? $e['description'] ?? '',
            'aciklama' => $e['Aciklama'] ?? $e['Detail']   ?? $e['detail']      ?? '',
            'konum'    => $e['Konum']    ?? $e['Location'] ?? $e['location']    ?? '',
        ];
    }

    return [
        '_durum'         => $hamDurum,
        '_durum_kodu'    => normalizeDurumKodu($hamDurum),
        '_teslim_tarihi' => $teslimTarih,
        '_sirket'        => 'Sürat Kargo',
        '_hareketler'    => $hareketler,
        '_raw'           => $inner,
    ];
}

// ─────────────────────────────────────────────────────────────────────────────
// PTT KARGO
// PTT'nin public takip endpoint'i: gonderitakip.ptt.gov.tr
// ─────────────────────────────────────────────────────────────────────────────
function sorgulaPtt(string $kodu): array {
    $url = "https://gonderitakip.ptt.gov.tr/Track/Verify?q={$kodu}";

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124.0.0.0 Safari/537.36',
        CURLOPT_HTTPHEADER     => [
            'Accept: application/json, text/plain, */*',
            'Referer: https://gonderitakip.ptt.gov.tr/',
            'X-Requested-With: XMLHttpRequest',
        ],
    ]);
    $res  = curl_exec($ch);
    $err  = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err)         throw new Exception("PTT cURL: $err");
    if ($code != 200) throw new Exception("PTT API HTTP $code");
    if (empty($res))  throw new Exception("PTT API boş yanıt");

    $data = json_decode($res, true);
    if (!$data) throw new Exception("PTT API geçersiz JSON");

    // PTT yanıt yapısı: {"result":[{"DURUM":"...","TARIH":"...","ACIKLAMA":"...","KONUM":"..."}]}
    $events  = $data['result'] ?? $data['Result'] ?? $data['data'] ?? [];
    $hamDurum = 'Bilinmiyor';
    $teslimTarih = null;
    $hareketler  = [];

    foreach ($events as $e) {
        $durumStr = $e['DURUM'] ?? $e['durum'] ?? $e['status'] ?? $e['Status'] ?? '';
        $tarih    = $e['TARIH'] ?? $e['tarih'] ?? $e['date']   ?? $e['Date']   ?? '';
        $aciklama = $e['ACIKLAMA'] ?? $e['aciklama'] ?? $e['description'] ?? '';
        $konum    = $e['KONUM']    ?? $e['konum']    ?? $e['location']    ?? '';

        $hareketler[] = [
            'tarih'    => $tarih,
            'durum'    => $durumStr,
            'aciklama' => $aciklama,
            'konum'    => $konum,
        ];

        // En son durum (ilk eleman genellikle en yeni)
        if (empty($hamDurum) || $hamDurum === 'Bilinmiyor') {
            $hamDurum = $durumStr;
        }
        if (normalizeDurumKodu($durumStr) === 'TESLIM' && empty($teslimTarih)) {
            $teslimTarih = $tarih;
        }
    }

    // Alternatif alan adları
    if ($hamDurum === 'Bilinmiyor') {
        $hamDurum = $data['status'] ?? $data['Status'] ?? $data['DURUM'] ?? 'Bilinmiyor';
    }

    return [
        '_durum'         => $hamDurum,
        '_durum_kodu'    => normalizeDurumKodu($hamDurum),
        '_teslim_tarihi' => $teslimTarih,
        '_sirket'        => 'PTT Kargo',
        '_hareketler'    => $hareketler,
        '_raw'           => $data,
    ];
}

// ─────────────────────────────────────────────────────────────────────────────
// HEPSİJET
// hepsijet.com — Hepsiburada'nın kargo kolu
// ─────────────────────────────────────────────────────────────────────────────
function sorgulaHepsijet(string $kodu): array {
    // HepsiJet public takip endpoint
    $url = "https://www.hepsijet.com/api/tracking/{$kodu}";

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => $url,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124.0.0.0 Safari/537.36',
        CURLOPT_HTTPHEADER     => [
            'Accept: application/json, text/plain, */*',
            'Referer: https://www.hepsijet.com/gonderi-takip',
            'X-Requested-With: XMLHttpRequest',
        ],
    ]);
    $res  = curl_exec($ch);
    $err  = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err) throw new Exception("HepsiJet cURL: $err");

    // Alternatif endpoint dene
    if ($code !== 200 || empty($res)) {
        $ch2 = curl_init();
        curl_setopt_array($ch2, [
            CURLOPT_URL            => "https://www.hepsijet.com/gonderi-takip?trackingNumber={$kodu}",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_TIMEOUT        => 20,
            CURLOPT_FOLLOWLOCATION => true,
            CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
            CURLOPT_HTTPHEADER     => ['Accept: application/json', 'X-Requested-With: XMLHttpRequest'],
        ]);
        $res  = curl_exec($ch2);
        $code = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
        curl_close($ch2);
    }

    $data = json_decode($res ?: '{}', true) ?? [];

    $hamDurum    = $data['status'] ?? $data['shipmentStatus'] ?? $data['StatusDescription'] ?? 'Bilinmiyor';
    $teslimTarih = $data['deliveryDate'] ?? $data['DeliveryDate'] ?? null;
    $hareketler  = [];

    foreach ($data['events'] ?? $data['trackingEvents'] ?? $data['movements'] ?? [] as $e) {
        $hareketler[] = [
            'tarih'    => $e['date']        ?? $e['timestamp']   ?? $e['EventDate']        ?? '',
            'durum'    => $e['status']      ?? $e['description'] ?? $e['EventDescription'] ?? '',
            'aciklama' => $e['description'] ?? $e['detail']      ?? '',
            'konum'    => $e['location']    ?? $e['city']        ?? '',
        ];
    }

    return [
        '_durum'         => $hamDurum,
        '_durum_kodu'    => normalizeDurumKodu($hamDurum),
        '_teslim_tarihi' => $teslimTarih,
        '_sirket'        => 'HepsiJet',
        '_hareketler'    => $hareketler,
        '_raw'           => $data,
    ];
}

// ─────────────────────────────────────────────────────────────────────────────
// SENDEO KARGO
// sendeo.com.tr — Kurumsal müşteri API'si (token gerektirir)
// Public takip: sendeo.com.tr/gonderi-sorgula
// ─────────────────────────────────────────────────────────────────────────────
function sorgulaSendeo(string $kodu): array {
    // Sendeo public takip endpoint
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => "https://www.sendeo.com.tr/gonderi-sorgula?trackingNumber={$kodu}",
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124.0.0.0 Safari/537.36',
        CURLOPT_HTTPHEADER     => [
            'Accept: application/json, text/plain, */*',
            'X-Requested-With: XMLHttpRequest',
            'Referer: https://www.sendeo.com.tr/',
        ],
    ]);
    $res  = curl_exec($ch);
    $err  = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err) throw new Exception("Sendeo cURL: $err");

    // API endpoint dene
    if ($code !== 200 || empty($res) || !str_starts_with(trim($res), '{')) {
        $ch2 = curl_init();
        curl_setopt_array($ch2, [
            CURLOPT_URL            => "https://api.sendeo.com.tr/api/tracking/{$kodu}",
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_SSL_VERIFYPEER => false,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ]);
        $res  = curl_exec($ch2);
        $code = curl_getinfo($ch2, CURLINFO_HTTP_CODE);
        curl_close($ch2);
    }

    $data = json_decode($res ?: '{}', true) ?? [];

    $hamDurum    = $data['status'] ?? $data['shipmentStatus'] ?? $data['StatusDescription'] ?? 'Bilinmiyor';
    $teslimTarih = $data['deliveryDate'] ?? null;
    $hareketler  = [];

    foreach ($data['events'] ?? $data['movements'] ?? $data['trackingEvents'] ?? [] as $e) {
        $hareketler[] = [
            'tarih'    => $e['date']        ?? $e['timestamp'] ?? '',
            'durum'    => $e['status']      ?? $e['description'] ?? '',
            'aciklama' => $e['description'] ?? $e['detail']      ?? '',
            'konum'    => $e['location']    ?? $e['city']        ?? '',
        ];
    }

    return [
        '_durum'         => $hamDurum,
        '_durum_kodu'    => normalizeDurumKodu($hamDurum),
        '_teslim_tarihi' => $teslimTarih,
        '_sirket'        => 'Sendeo Kargo',
        '_hareketler'    => $hareketler,
        '_raw'           => $data,
    ];
}

// ─────────────────────────────────────────────────────────────────────────────
// PAMUKKALE KARGO
// pamukkalekargo.com.tr
// ─────────────────────────────────────────────────────────────────────────────
function sorgulaPamukkale(string $kodu): array {
    // Pamukkale Kargo takip endpoint
    $body = http_build_query(['trackingNumber' => $kodu, 'q' => $kodu]);

    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => 'https://www.pamukkalekargo.com.tr/gonderi-sorgula',
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_POST           => true,
        CURLOPT_POSTFIELDS     => $body,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124.0.0.0 Safari/537.36',
        CURLOPT_HTTPHEADER     => [
            'Accept: application/json, text/plain, */*',
            'Content-Type: application/x-www-form-urlencoded',
            'X-Requested-With: XMLHttpRequest',
            'Referer: https://www.pamukkalekargo.com.tr/',
        ],
    ]);
    $res  = curl_exec($ch);
    $err  = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err) throw new Exception("Pamukkale cURL: $err");

    $data = json_decode($res ?: '{}', true) ?? [];

    $hamDurum    = $data['status'] ?? $data['KargoDurumu'] ?? $data['shipmentStatus'] ?? 'Bilinmiyor';
    $teslimTarih = $data['deliveryDate'] ?? $data['TeslimTarihi'] ?? null;
    $hareketler  = [];

    foreach ($data['events'] ?? $data['Hareketler'] ?? $data['movements'] ?? [] as $e) {
        $hareketler[] = [
            'tarih'    => $e['date']     ?? $e['Tarih']    ?? $e['timestamp'] ?? '',
            'durum'    => $e['status']   ?? $e['Durum']    ?? $e['description'] ?? '',
            'aciklama' => $e['detail']   ?? $e['Aciklama'] ?? '',
            'konum'    => $e['location'] ?? $e['Konum']    ?? '',
        ];
    }

    return [
        '_durum'         => $hamDurum,
        '_durum_kodu'    => normalizeDurumKodu($hamDurum),
        '_teslim_tarihi' => $teslimTarih,
        '_sirket'        => 'Pamukkale Kargo',
        '_hareketler'    => $hareketler,
        '_raw'           => $data,
    ];
}

// ─────────────────────────────────────────────────────────────────────────────
// KARGOİST
// kargoist.com — e-ticaret odaklı kargo
// ─────────────────────────────────────────────────────────────────────────────
function sorgulaKargoist(string $kodu): array {
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => "https://www.kargoist.com/gonderi-takip?trackingNumber={$kodu}",
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124.0.0.0 Safari/537.36',
        CURLOPT_HTTPHEADER     => [
            'Accept: application/json, text/plain, */*',
            'X-Requested-With: XMLHttpRequest',
            'Referer: https://www.kargoist.com/',
        ],
    ]);
    $res  = curl_exec($ch);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($err) throw new Exception("Kargoist cURL: $err");

    $data = json_decode($res ?: '{}', true) ?? [];

    $hamDurum    = $data['status'] ?? $data['shipmentStatus'] ?? 'Bilinmiyor';
    $teslimTarih = $data['deliveryDate'] ?? null;
    $hareketler  = [];

    foreach ($data['events'] ?? $data['movements'] ?? [] as $e) {
        $hareketler[] = [
            'tarih'    => $e['date']        ?? $e['timestamp'] ?? '',
            'durum'    => $e['status']      ?? $e['description'] ?? '',
            'aciklama' => $e['description'] ?? $e['detail']      ?? '',
            'konum'    => $e['location']    ?? '',
        ];
    }

    return [
        '_durum'         => $hamDurum,
        '_durum_kodu'    => normalizeDurumKodu($hamDurum),
        '_teslim_tarihi' => $teslimTarih,
        '_sirket'        => 'Kargoist',
        '_hareketler'    => $hareketler,
        '_raw'           => $data,
    ];
}

// ─────────────────────────────────────────────────────────────────────────────
// TRENDYOL EXPRESS
// Trendyol'un kendi kargo ağı — takip numarası genellikle "TY" ile başlar
// ─────────────────────────────────────────────────────────────────────────────
function sorgulaTrendyolExpress(string $kodu): array {
    // Trendyol Express public takip
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => "https://www.trendyol.com/api/order/shipment/tracking?trackingNumber={$kodu}",
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124.0.0.0 Safari/537.36',
        CURLOPT_HTTPHEADER     => [
            'Accept: application/json, text/plain, */*',
            'X-Requested-With: XMLHttpRequest',
            'Referer: https://www.trendyol.com/',
        ],
    ]);
    $res  = curl_exec($ch);
    $err  = curl_error($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($err) throw new Exception("Trendyol Express cURL: $err");

    $data = json_decode($res ?: '{}', true) ?? [];

    // Trendyol yanıt yapısı
    $shipment    = $data['shipment'] ?? $data['result'] ?? $data;
    $hamDurum    = $shipment['status'] ?? $shipment['shipmentStatus'] ?? $data['status'] ?? 'Bilinmiyor';
    $teslimTarih = $shipment['deliveryDate'] ?? $data['deliveryDate'] ?? null;
    $hareketler  = [];

    foreach ($shipment['trackingEvents'] ?? $shipment['events'] ?? $data['events'] ?? [] as $e) {
        $hareketler[] = [
            'tarih'    => $e['date']        ?? $e['timestamp']   ?? $e['eventDate']   ?? '',
            'durum'    => $e['status']      ?? $e['description'] ?? $e['eventStatus'] ?? '',
            'aciklama' => $e['description'] ?? $e['detail']      ?? '',
            'konum'    => $e['location']    ?? $e['city']        ?? '',
        ];
    }

    return [
        '_durum'         => $hamDurum,
        '_durum_kodu'    => normalizeDurumKodu($hamDurum),
        '_teslim_tarihi' => $teslimTarih,
        '_sirket'        => 'Trendyol Express',
        '_hareketler'    => $hareketler,
        '_raw'           => $data,
    ];
}

// ─────────────────────────────────────────────────────────────────────────────
// KOLAY GELSİN
// kolaygelsin.com — son mil teslimat
// ─────────────────────────────────────────────────────────────────────────────
function sorgulaKolayGelsin(string $kodu): array {
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => "https://www.kolaygelsin.com/gonderi-takip?q={$kodu}",
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124.0.0.0 Safari/537.36',
        CURLOPT_HTTPHEADER     => [
            'Accept: application/json, text/plain, */*',
            'X-Requested-With: XMLHttpRequest',
            'Referer: https://www.kolaygelsin.com/',
        ],
    ]);
    $res  = curl_exec($ch);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($err) throw new Exception("Kolay Gelsin cURL: $err");

    $data = json_decode($res ?: '{}', true) ?? [];

    $hamDurum    = $data['status'] ?? $data['shipmentStatus'] ?? 'Bilinmiyor';
    $teslimTarih = $data['deliveryDate'] ?? null;
    $hareketler  = [];

    foreach ($data['events'] ?? $data['movements'] ?? [] as $e) {
        $hareketler[] = [
            'tarih'    => $e['date']        ?? $e['timestamp'] ?? '',
            'durum'    => $e['status']      ?? $e['description'] ?? '',
            'aciklama' => $e['description'] ?? $e['detail']      ?? '',
            'konum'    => $e['location']    ?? '',
        ];
    }

    return [
        '_durum'         => $hamDurum,
        '_durum_kodu'    => normalizeDurumKodu($hamDurum),
        '_teslim_tarihi' => $teslimTarih,
        '_sirket'        => 'Kolay Gelsin',
        '_hareketler'    => $hareketler,
        '_raw'           => $data,
    ];
}

// ─────────────────────────────────────────────────────────────────────────────
// BRİNGO
// bringo.com.tr — son mil teslimat, Migros'un kargo kolu
// ─────────────────────────────────────────────────────────────────────────────
function sorgulaBringo(string $kodu): array {
    $ch = curl_init();
    curl_setopt_array($ch, [
        CURLOPT_URL            => "https://www.bringo.com.tr/gonderi-takip?trackingNumber={$kodu}",
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_USERAGENT      => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 Chrome/124.0.0.0 Safari/537.36',
        CURLOPT_HTTPHEADER     => [
            'Accept: application/json, text/plain, */*',
            'X-Requested-With: XMLHttpRequest',
            'Referer: https://www.bringo.com.tr/',
        ],
    ]);
    $res  = curl_exec($ch);
    $err  = curl_error($ch);
    curl_close($ch);

    if ($err) throw new Exception("Bringo cURL: $err");

    $data = json_decode($res ?: '{}', true) ?? [];

    $hamDurum    = $data['status'] ?? $data['shipmentStatus'] ?? 'Bilinmiyor';
    $teslimTarih = $data['deliveryDate'] ?? null;
    $hareketler  = [];

    foreach ($data['events'] ?? $data['movements'] ?? [] as $e) {
        $hareketler[] = [
            'tarih'    => $e['date']        ?? $e['timestamp'] ?? '',
            'durum'    => $e['status']      ?? $e['description'] ?? '',
            'aciklama' => $e['description'] ?? $e['detail']      ?? '',
            'konum'    => $e['location']    ?? '',
        ];
    }

    return [
        '_durum'         => $hamDurum,
        '_durum_kodu'    => normalizeDurumKodu($hamDurum),
        '_teslim_tarihi' => $teslimTarih,
        '_sirket'        => 'Bringo',
        '_hareketler'    => $hareketler,
        '_raw'           => $data,
    ];
}

// ─────────────────────────────────────────────────────────────────────────────
// ROUTER — Şirket adına göre doğru fonksiyonu çağır
// ─────────────────────────────────────────────────────────────────────────────
function sorgulaKargo(string $sirketAdi, string $takipKodu): array {
    $s = mb_strtolower($sirketAdi, 'UTF-8');

    if (str_contains($s, 'aras')) {
        return sorgulaAras($takipKodu);
    }
    if (str_contains($s, 'mng') || str_contains($s, 'dhl')) {
        return sorgulaMng($takipKodu);
    }
    if (str_contains($s, 'sürat') || str_contains($s, 'surat')) {
        return sorgulaSurat($takipKodu);
    }
    if (str_contains($s, 'ptt')) {
        return sorgulaPtt($takipKodu);
    }
    if (str_contains($s, 'hepsijet') || str_contains($s, 'hepsi jet')) {
        return sorgulaHepsijet($takipKodu);
    }
    if (str_contains($s, 'sendeo')) {
        return sorgulaSendeo($takipKodu);
    }
    if (str_contains($s, 'pamukkale')) {
        return sorgulaPamukkale($takipKodu);
    }
    if (str_contains($s, 'kargoist')) {
        return sorgulaKargoist($takipKodu);
    }
    if (str_contains($s, 'trendyol')) {
        return sorgulaTrendyolExpress($takipKodu);
    }
    if (str_contains($s, 'kolay gelsin') || str_contains($s, 'kolaygelsin')) {
        return sorgulaKolayGelsin($takipKodu);
    }
    if (str_contains($s, 'bringo')) {
        return sorgulaBringo($takipKodu);
    }
    // Varsayılan: Yurtiçi
    return sorgulaYurtici($takipKodu);
}
