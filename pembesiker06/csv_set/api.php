<?php
// Hata raporlamayı kapat
error_reporting(0);
ini_set('display_errors', 0);

/**
 * UPDATED API.PHP
 * - action=list_users     (Chrome eklentisi dropdown için)
 * - action=upload_json    (Chrome eklentisi tek ilan JSON kaydı için)
 * Mevcut action'lar korunmuştur: upload, delete, clear, send_to_panel
 *
 * Güvenlik:
 * - list_users ve upload_json sadece X-API-KEY ile çalışır.
 *   Aşağıdaki EXT_API_KEY değerini değiştir.
 */
define('EXT_API_KEY', 'x9K_2026_secure_71Lp');

// Önce session'ı başlatalım
$hour = 3600;
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => $hour,
        'path' => '/',
        'domain' => $_SERVER['HTTP_HOST'],
        'secure' => false,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}

// Doğrudan bağlantı bilgilerini burada tanımlayalım
$servername = "localhost";
$dbname = 'berdanada33';
$username = 'berdanada33';
$password = 'berdanada33';

try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8mb4", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'error' => 'Database connection failed: ' . $e->getMessage()]);
    exit;
}

// Sadece JSON çıktısı
header('Content-Type: application/json');

// CORS headers (gerekirse domain ile kısıtla)
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-API-KEY');

// Preflight request
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

$action = $_GET['action'] ?? '';

// Header okuma helper (bazı sunucularda getallheaders yok)
function getHeaderValue($name) {
    $nameLower = strtolower($name);
    if (function_exists('getallheaders')) {
        $headers = getallheaders();
        foreach ($headers as $k => $v) {
            if (strtolower($k) === $nameLower) return $v;
        }
    }
    $serverKey = 'HTTP_' . strtoupper(str_replace('-', '_', $name));
    return $_SERVER[$serverKey] ?? '';
}

function requireExtKey() {
    $key = getHeaderValue('X-API-KEY');
    if (!$key || $key !== EXT_API_KEY) {
        http_response_code(401);
        echo json_encode(['success' => false, 'error' => 'Unauthorized']);
        exit;
    }
}

// CSV temizleme fonksiyonu
function cleanCSVValue($value) {
    $value = preg_replace('/İlan ve alışverişte ilk adres sahibinden\\.com\\\'da/', '', $value);
    $value = preg_replace('/\\s+- İlan ve alışverişte ilk adres sahibinden\\.com\\\'da/', '', $value);
    $value = html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    $value = preg_replace('/\\s+/', ' ', $value);
    return trim($value);
}

// Telefon numarası temizleme fonksiyonu
function cleanPhone($phone) {
    if (empty($phone)) return null;

    $phone = preg_replace('/[^0-9]/', '', $phone);

    if (strlen($phone) == 10 && substr($phone, 0, 1) == '0') {
        return $phone;
    } elseif (strlen($phone) == 11 && substr($phone, 0, 2) == '90') {
        return '0' . substr($phone, 2);
    } elseif (strlen($phone) == 10 && substr($phone, 0, 1) != '0') {
        return '0' . $phone;
    }

    return $phone;
}

// Fiyat temizleme fonksiyonu
function cleanPrice($price) {
    if (empty($price)) return null;

    $price = str_replace(['₺', 'TL', 'tl', '.'], '', $price);
    $price = str_replace(',', '.', $price);
    $price = preg_replace('/[^0-9.]/', '', $price);

    if (substr_count($price, '.') > 1) {
        $lastDotPos = strrpos($price, '.');
        $price = str_replace('.', '', substr($price, 0, $lastDotPos)) . substr($price, $lastDotPos);
    }

    return $price ? (float)$price : null;
}

try {
    // Input verilerini al (JSON + form-data)
    $rawBody = file_get_contents('php://input');
    $input = json_decode($rawBody, true) ?? [];
    $post_data = $_POST;

    switch ($action) {

        // ✅ Chrome eklentisi: kullanıcı listesi
        case 'list_users':
            requireExtKey();
            if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
                throw new Exception('Geçersiz istek methodu');
            }

            $stmt = $pdo->query("SELECT id, username FROM users_csv ORDER BY username ASC");
            $users = $stmt->fetchAll(PDO::FETCH_ASSOC);

            echo json_encode(['success' => true, 'users' => $users]);
            break;

        // ✅ Chrome eklentisi: tek ilanı JSON ile kaydet
        case 'upload_json':
            requireExtKey();
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Geçersiz istek methodu');
            }

            $user_id = intval($input['user_id'] ?? 0);
            if ($user_id <= 0) {
                throw new Exception('Eksik parametre: user_id');
            }

            $url   = trim($input['url'] ?? '');
            $title = trim($input['title'] ?? '');
            $item_id = trim($input['id'] ?? ''); // Flask tarafı "id" döndürüyor
            $phone = cleanPhone($input['phone'] ?? '');
            $images = trim($input['image'] ?? ($input['images'] ?? '')); // Flask "image", panelde "images"
            $price = cleanPrice($input['price'] ?? '');
            $seller = trim($input['seller'] ?? '');

            if (empty($url)) {
                throw new Exception('Eksik parametre: url');
            }

            // URL'den sonraki gereksiz kısımları temizle (varsa)
            $url = preg_replace('/,.*$/', '', $url);

            // Aynı URL + user_id varsa update, yoksa insert
            $stmt = $pdo->prepare("SELECT id FROM user_data_csv WHERE user_id = ? AND url = ?");
            $stmt->execute([$user_id, $url]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                $stmt = $pdo->prepare("UPDATE user_data_csv SET title = ?, item_id = ?, phone = ?, images = ?, price = ?, seller = ? WHERE id = ?");
                $stmt->execute([
                    $title,
                    $item_id,
                    $phone,
                    $images,
                    $price,
                    $seller,
                    $existing['id']
                ]);
                echo json_encode(['success' => true, 'mode' => 'update', 'row_id' => intval($existing['id'])]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO user_data_csv (user_id, url, title, item_id, phone, images, price, seller) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                $stmt->execute([
                    $user_id,
                    $url,
                    $title,
                    $item_id,
                    $phone,
                    $images,
                    $price,
                    $seller
                ]);
                echo json_encode(['success' => true, 'mode' => 'insert', 'row_id' => intval($pdo->lastInsertId())]);
            }
            break;

        // Mevcut: CSV upload (panel tarafı için)
        case 'upload':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Geçersiz istek methodu');
            }

            $user_id = $post_data['user_id'] ?? $input['user_id'] ?? 0;
            $csv_data = $post_data['csv_data'] ?? $input['csv_data'] ?? '';

            if (empty($user_id) || empty($csv_data)) {
                throw new Exception('Eksik parametreler: user_id veya csv_data');
            }

            $lines = explode("\n", $csv_data);
            $imported = 0;
            $errors = [];

            foreach ($lines as $index => $line) {
                $line = trim($line);
                if (empty($line)) continue;

                try {
                    if (strpos($line, "\t") !== false) {
                        $cols = explode("\t", $line);
                    } else {
                        $cols = str_getcsv($line);
                    }

                    if (count($cols) < 7) {
                        $errors[] = "Satır " . ($index + 1) . ": Eksik sütunlar (" . count($cols) . "/7)";
                        continue;
                    }

                    for ($i = 0; $i < count($cols); $i++) {
                        $cols[$i] = cleanCSVValue($cols[$i]);
                    }

                    $price = cleanPrice(trim($cols[5]));
                    $phone = cleanPhone(trim($cols[3]));

                    $url = trim($cols[0]);
                    if (empty($url)) {
                        $errors[] = "Satır " . ($index + 1) . ": URL boş";
                        continue;
                    }

                    $url = preg_replace('/,.*$/', '', $url);

                    $stmt = $pdo->prepare("SELECT id FROM user_data_csv WHERE user_id = ? AND url = ?");
                    $stmt->execute([$user_id, $url]);
                    $existing = $stmt->fetch(PDO::FETCH_ASSOC);

                    if ($existing) {
                        $stmt = $pdo->prepare("UPDATE user_data_csv SET title = ?, item_id = ?, phone = ?, images = ?, price = ?, seller = ? WHERE id = ?");
                        $stmt->execute([
                            trim($cols[1]),
                            trim($cols[2]),
                            $phone,
                            trim($cols[4]),
                            $price,
                            trim($cols[6]),
                            $existing['id']
                        ]);
                    } else {
                        $stmt = $pdo->prepare("INSERT INTO user_data_csv (user_id, url, title, item_id, phone, images, price, seller) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
                        $stmt->execute([
                            $user_id,
                            $url,
                            trim($cols[1]),
                            trim($cols[2]),
                            $phone,
                            trim($cols[4]),
                            $price,
                            trim($cols[6])
                        ]);
                    }

                    $imported++;
                } catch (Exception $e) {
                    $errors[] = "Satır " . ($index + 1) . ": " . $e->getMessage();
                }
            }

            echo json_encode([
                'success' => true,
                'imported' => $imported,
                'errors' => $errors,
                'total_rows' => max(0, count($lines) - 1)
            ]);
            break;

        case 'delete':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Geçersiz istek methodu');
            }

            $id = $post_data['id'] ?? $input['id'] ?? 0;
            $user_id = $_SESSION['user_id'] ?? ($post_data['user_id'] ?? $input['user_id'] ?? 0);

            if (empty($id) || empty($user_id)) {
                throw new Exception('Eksik parametreler: id veya user_id');
            }

            $stmt = $pdo->prepare("DELETE FROM user_data_csv WHERE id = ? AND user_id = ?");
            $stmt->execute([$id, $user_id]);

            echo json_encode(['success' => true, 'deleted' => $stmt->rowCount()]);
            break;

        case 'clear':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Geçersiz istek methodu');
            }

            $user_id = $post_data['user_id'] ?? $input['user_id'] ?? 0;

            if (empty($user_id)) {
                throw new Exception('Eksik parametreler: user_id');
            }

            $stmt = $pdo->prepare("DELETE FROM user_data_csv WHERE user_id = ?");
            $stmt->execute([$user_id]);

            echo json_encode(['success' => true, 'deleted' => $stmt->rowCount()]);
            break;

        case 'send_to_panel':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Geçersiz istek methodu');
            }

            $item_id             = $post_data['item_id']             ?? $input['item_id']             ?? '';
            $title               = $post_data['title']               ?? $input['title']               ?? '';
            $kargo_adres_teslim  = $post_data['kargo_adres_teslim']  ?? $input['kargo_adres_teslim']  ?? '';
            $kargo_numara_teslim = $post_data['kargo_numara_teslim'] ?? $input['kargo_numara_teslim'] ?? '';
            $urun_fiyati         = $post_data['urun_fiyati']         ?? $input['urun_fiyati']         ?? '';
            $kargo_alici_isim    = $post_data['kargo_alici_isim']    ?? $input['kargo_alici_isim']    ?? '';
            $ilan_gorseli_raw    = $post_data['ilan_gorseli']        ?? $input['ilan_gorseli']        ?? '';
            $kargo_sirketi_id    = intval($post_data['kargo_sirketi_id'] ?? $input['kargo_sirketi_id'] ?? 0) ?: null;
            $kargo_sirketi       = trim($post_data['kargo_sirketi']  ?? $input['kargo_sirketi']  ?? '');
            $teslimat_tipi       = trim($post_data['teslimat_tipi']  ?? $input['teslimat_tipi']  ?? 'adresli');
            if (!in_array($teslimat_tipi, ['adresli', 'kodlu'])) $teslimat_tipi = 'adresli';

            // Görsel: ilk URL'yi al (noktalı virgülle ayrılmış olabilir)
            $ilan_gorseli = '';
            if (!empty($ilan_gorseli_raw)) {
                $parts = explode(';', $ilan_gorseli_raw);
                $ilan_gorseli = trim($parts[0]);
            }

            if (empty($item_id) || empty($title) || empty($kargo_adres_teslim) || empty($kargo_numara_teslim) || empty($urun_fiyati) || empty($kargo_alici_isim)) {
                throw new Exception('Tüm alanlar zorunludur: ilan_kodu, başlık, kargo_adres_teslim, kargo_numara_teslim, urun_fiyati, kargo_alici_isim');
            }

            $kargo_numara_teslim = cleanPhone($kargo_numara_teslim);
            $urun_fiyati         = cleanPrice($urun_fiyati);

            $stmt = $pdo->prepare("SELECT id FROM lists WHERE ilan_kodu = ?");
            $stmt->execute([$item_id]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);

            if ($existing) {
                $stmt = $pdo->prepare("UPDATE lists SET
                    ilan_urun_ismi = ?,
                    kargo_adres_teslim = ?,
                    kargo_numara_teslim = ?,
                    urun_fiyati = ?,
                    kargo_alici_isim = ?,
                    teslimat_tipi = ?,
                    kargo_sirketi_id = COALESCE(NULLIF(?, 0), kargo_sirketi_id),
                    kargo_sirketi = CASE WHEN ? != '' THEN ? ELSE kargo_sirketi END,
                    ilan_gorseli = CASE WHEN ? != '' THEN ? ELSE ilan_gorseli END,
                    created_at = NOW()
                    WHERE ilan_kodu = ?");
                $stmt->execute([
                    $title, $kargo_adres_teslim, $kargo_numara_teslim,
                    $urun_fiyati, $kargo_alici_isim, $teslimat_tipi,
                    $kargo_sirketi_id, $kargo_sirketi, $kargo_sirketi,
                    $ilan_gorseli, $ilan_gorseli,
                    $item_id
                ]);
            } else {
                $stmt = $pdo->prepare("INSERT INTO lists (ilan_urun_ismi, ilan_kodu, ilan_gorseli, kargo_adres_teslim, kargo_numara_teslim, urun_fiyati, kargo_alici_isim, teslimat_tipi, kargo_sirketi_id, kargo_sirketi, created_at)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
                $stmt->execute([
                    $title, $item_id, $ilan_gorseli,
                    $kargo_adres_teslim, $kargo_numara_teslim,
                    $urun_fiyati, $kargo_alici_isim, $teslimat_tipi,
                    $kargo_sirketi_id, $kargo_sirketi
                ]);
            }

            echo json_encode([
                'success'  => true,
                'message'  => 'İlan başarıyla panele gönderildi',
                'ilan_kodu'=> $item_id,
                'updated'  => $existing ? true : false
            ]);
            break;

        // WATI API üzerinden WhatsApp template mesajı gönder
        case 'send_whatsapp':
            if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
                throw new Exception('Geçersiz istek methodu');
            }

            $phone  = trim($post_data['phone'] ?? $input['phone'] ?? '');
            $row_id = intval($post_data['row_id'] ?? $input['row_id'] ?? 0);

            if (empty($phone)) {
                throw new Exception('Eksik parametre: phone');
            }

            // Telefonu uluslararası formata çevir (90XXXXXXXXXX)
            $cleanPhone = preg_replace('/[^0-9]/', '', $phone);
            if (strlen($cleanPhone) === 11 && substr($cleanPhone, 0, 2) === '90') {
                // zaten doğru
            } elseif (strlen($cleanPhone) === 11 && substr($cleanPhone, 0, 1) === '0') {
                $cleanPhone = '90' . substr($cleanPhone, 1);
            } elseif (strlen($cleanPhone) === 10) {
                $cleanPhone = '90' . $cleanPhone;
            }

            // WATI API bilgileri
            $wati_token    = 'eyJhbGciOiJIUzI1NiIsInR5cCI6IkpXVCJ9.eyJ1bmlxdWVfbmFtZSI6InBhdGlsYW5kMjI0QGdtYWlsLmNvbSIsIm5hbWVpZCI6InBhdGlsYW5kMjI0QGdtYWlsLmNvbSIsImVtYWlsIjoicGF0aWxhbmQyMjRAZ21haWwuY29tIiwiYXV0aF90aW1lIjoiMDMvMzEvMjAyNiAwNTo1OToxMSIsInRlbmFudF9pZCI6IjEwMTIxODg5IiwiZGJfbmFtZSI6Im10LXByb2QtVGVuYW50cyIsImh0dHA6Ly9zY2hlbWFzLm1pY3Jvc29mdC5jb20vd3MvMjAwOC8wNi9pZGVudGl0eS9jbGFpbXMvcm9sZSI6IkFETUlOSVNUUkFUT1IiLCJleHAiOjI1MzQwMjMwMDgwMCwiaXNzIjoiQ2xhcmVfQUkiLCJhdWQiOiJDbGFyZV9BSSJ9.ejhylrU9Oz0RklHdODJwf3MFQet7EghcyOE7cYD1ORg';
            $wati_endpoint = 'https://live-mt-server.wati.io/10121889';

            // Sabit template
            $template_name = 'merhaba';

            $url = $wati_endpoint . '/api/v1/sendTemplateMessage?whatsappNumber=' . $cleanPhone;

            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_POST           => true,
                CURLOPT_POSTFIELDS     => json_encode([
                    'template_name' => $template_name,
                    'broadcast_name' => 'csv_blast_' . time(),
                    'parameters'    => [],
                ]),
                CURLOPT_HTTPHEADER     => [
                    'Authorization: Bearer ' . $wati_token,
                    'Content-Type: application/json',
                    'Accept: application/json',
                ],
                CURLOPT_TIMEOUT        => 15,
                CURLOPT_SSL_VERIFYPEER => false,
            ]);

            $response   = curl_exec($ch);
            $httpCode   = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $curlError  = curl_error($ch);
            curl_close($ch);

            if ($curlError) {
                throw new Exception('CURL hatası: ' . $curlError);
            }

            $watiResult = json_decode($response, true);
            $success    = ($httpCode === 200);

            echo json_encode([
                'success'   => $success,
                'http_code' => $httpCode,
                'template'  => $template_name,
                'wati'      => $watiResult,
                'phone'     => $cleanPhone,
            ]);
            break;

        default:
            throw new Exception('Geçersiz action: ' . $action);
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

exit();
?>
