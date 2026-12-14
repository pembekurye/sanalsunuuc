<?php
require 'conn.php';
header('Content-Type: application/json');

// ── Tabloları oluştur (yoksa) ─────────────────────────────────────────────
$conn->exec("CREATE TABLE IF NOT EXISTS `alicilar` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ad_soyad` varchar(255) NOT NULL,
  `telefon` varchar(30) DEFAULT NULL,
  `teslim_kodu` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

// Teslim kodları tablosu (1 alıcıya birden fazla kod)
$conn->exec("CREATE TABLE IF NOT EXISTS `alici_kodlar` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `alici_id` int(11) NOT NULL,
  `kod` varchar(255) NOT NULL,
  `etiket` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_alici` (`alici_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$action = $_POST['action'] ?? ($_GET['action'] ?? '');

try {
    switch ($action) {

        // ── Alıcı Ekle ────────────────────────────────────────────────────
        case 'add':
            $ad  = trim($_POST['ad_soyad'] ?? '');
            $tel = trim($_POST['telefon'] ?? '');
            $kod = trim($_POST['teslim_kodu'] ?? '');
            if (!$ad) throw new Exception('Ad soyad zorunlu');
            $stmt = $conn->prepare("INSERT INTO alicilar (ad_soyad, telefon, teslim_kodu) VALUES (?, ?, ?)");
            $stmt->execute([$ad, $tel ?: null, $kod ?: null]);
            $alici_id = $conn->lastInsertId();
            // İlk kod da geldiyse alici_kodlar'a ekle
            if ($kod) {
                $conn->prepare("INSERT INTO alici_kodlar (alici_id, kod, etiket) VALUES (?,?,?)")
                     ->execute([$alici_id, $kod, 'Varsayılan']);
            }
            echo json_encode(['success' => true, 'id' => $alici_id]);
            break;

        // ── Alıcı Güncelle ────────────────────────────────────────────────
        case 'update':
            $id  = intval($_POST['id'] ?? 0);
            $ad  = trim($_POST['ad_soyad'] ?? '');
            $tel = trim($_POST['telefon'] ?? '');
            $kod = trim($_POST['teslim_kodu'] ?? '');
            if (!$id || !$ad) throw new Exception('Eksik parametre');
            $conn->prepare("UPDATE alicilar SET ad_soyad=?, telefon=?, teslim_kodu=? WHERE id=?")
                 ->execute([$ad, $tel ?: null, $kod ?: null, $id]);
            echo json_encode(['success' => true]);
            break;

        // ── Alıcı Sil ─────────────────────────────────────────────────────
        case 'delete':
            $id = intval($_POST['id'] ?? 0);
            if (!$id) throw new Exception('Eksik id');
            $conn->prepare("DELETE FROM alici_kodlar WHERE alici_id=?")->execute([$id]);
            $conn->prepare("DELETE FROM alicilar WHERE id=?")->execute([$id]);
            echo json_encode(['success' => true]);
            break;

        // ── Alıcı Listesi ─────────────────────────────────────────────────
        case 'list':
            $rows = $conn->query("SELECT * FROM alicilar ORDER BY ad_soyad ASC")->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode(['success' => true, 'alicilar' => $rows]);
            break;

        // ── Alıcının Kodlarını Getir ──────────────────────────────────────
        case 'get_kodlar':
            $id = intval($_POST['alici_id'] ?? $_GET['alici_id'] ?? 0);
            if (!$id) throw new Exception('Eksik alici_id');
            // alici_kodlar tablosundaki kodlar
            $stmt = $conn->prepare("SELECT * FROM alici_kodlar WHERE alici_id=? ORDER BY id ASC");
            $stmt->execute([$id]);
            $kodlar = $stmt->fetchAll(PDO::FETCH_ASSOC);
            // Geriye dönük: alicilar.teslim_kodu varsa ve alici_kodlar'da yoksa ekle
            $alici = $conn->prepare("SELECT * FROM alicilar WHERE id=?");
            $alici->execute([$id]);
            $alici = $alici->fetch(PDO::FETCH_ASSOC);
            if ($alici['teslim_kodu'] && empty($kodlar)) {
                $kodlar = [['id' => 0, 'alici_id' => $id, 'kod' => $alici['teslim_kodu'], 'etiket' => 'Varsayılan']];
            }
            echo json_encode(['success' => true, 'kodlar' => $kodlar, 'alici' => $alici]);
            break;

        // ── Kod Ekle ──────────────────────────────────────────────────────
        case 'add_kod':
            $alici_id = intval($_POST['alici_id'] ?? 0);
            $kod      = trim($_POST['kod'] ?? '');
            $etiket   = trim($_POST['etiket'] ?? '');
            if (!$alici_id || !$kod) throw new Exception('Eksik parametre');
            $stmt = $conn->prepare("INSERT INTO alici_kodlar (alici_id, kod, etiket) VALUES (?,?,?)");
            $stmt->execute([$alici_id, $kod, $etiket ?: null]);
            $newId = $conn->lastInsertId();
            // alicilar.teslim_kodu boşsa bunu da güncelle (geriye dönük)
            $chk = $conn->prepare("SELECT teslim_kodu FROM alicilar WHERE id=?");
            $chk->execute([$alici_id]);
            $chkRow = $chk->fetch(PDO::FETCH_ASSOC);
            if (empty($chkRow['teslim_kodu'])) {
                $conn->prepare("UPDATE alicilar SET teslim_kodu=? WHERE id=?")->execute([$kod, $alici_id]);
            }
            echo json_encode(['success' => true, 'id' => $newId]);
            break;

        // ── Kod Sil ───────────────────────────────────────────────────────
        case 'delete_kod':
            $id = intval($_POST['id'] ?? 0);
            if (!$id) throw new Exception('Eksik id');
            $conn->prepare("DELETE FROM alici_kodlar WHERE id=?")->execute([$id]);
            echo json_encode(['success' => true]);
            break;

        default:
            throw new Exception('Geçersiz action');
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
