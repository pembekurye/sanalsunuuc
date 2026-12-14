<?php
header('Content-Type: application/json');
include "../internal/db.php";

$action = $_POST['action'] ?? ($_GET['action'] ?? 'add');
$id     = intval($_POST['id'] ?? $_GET['id'] ?? 0);

try {
    // ── GET ──────────────────────────────────────────────────
    if ($action === 'get') {
        $stmt = $conn->prepare("SELECT * FROM kargo_sirketleri WHERE id = ?");
        $stmt->execute([$id]);
        $k = $stmt->fetch(PDO::FETCH_ASSOC);
        if (!$k) throw new Exception('Bulunamadı');
        echo json_encode(['success' => true, 'kargo' => $k]);
        exit;
    }

    // ── SET DEFAULT ──────────────────────────────────────────
    if ($action === 'set_default') {
        $conn->exec("UPDATE kargo_sirketleri SET varsayilan = 0");
        $conn->prepare("UPDATE kargo_sirketleri SET varsayilan = 1 WHERE id = ?")->execute([$id]);
        echo json_encode(['success' => true]);
        exit;
    }

    // ── DELETE ───────────────────────────────────────────────
    if ($action === 'delete') {
        $conn->prepare("DELETE FROM kargo_sirketleri WHERE id = ?")->execute([$id]);
        echo json_encode(['success' => true]);
        exit;
    }

    // ── UPDATE ───────────────────────────────────────────────
    if ($action === 'update') {
        $sirket_adi = trim($_POST['sirket_adi'] ?? '');
        $aktif      = isset($_POST['aktif'])      ? 1 : 0;
        $varsayilan = isset($_POST['varsayilan']) ? 1 : 0;

        $logo_url = null;
        if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
            $uploadDir = '../urun/assets/img/kargo-logos/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            $fileName  = uniqid() . '_' . basename($_FILES['logo']['name']);
            if (move_uploaded_file($_FILES['logo']['tmp_name'], $uploadDir . $fileName)) {
                $logo_url = 'assets/img/kargo-logos/' . $fileName;
            }
        }

        if ($varsayilan) $conn->exec("UPDATE kargo_sirketleri SET varsayilan = 0");

        if ($logo_url) {
            $conn->prepare("UPDATE kargo_sirketleri SET sirket_adi=?, aktif=?, varsayilan=?, logo_url=? WHERE id=?")
                 ->execute([$sirket_adi, $aktif, $varsayilan, $logo_url, $id]);
        } else {
            $conn->prepare("UPDATE kargo_sirketleri SET sirket_adi=?, aktif=?, varsayilan=? WHERE id=?")
                 ->execute([$sirket_adi, $aktif, $varsayilan, $id]);
        }
        echo json_encode(['success' => true]);
        exit;
    }

    // ── ADD (varsayılan) ─────────────────────────────────────
    $sirket_adi = trim($_POST['sirket_adi'] ?? '');
    $aktif      = isset($_POST['aktif'])      ? 1 : 0;
    $varsayilan = isset($_POST['varsayilan']) ? 1 : 0;

    $logo_url = null;
    if (isset($_FILES['logo']) && $_FILES['logo']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = '../urun/assets/img/kargo-logos/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
        $fileName  = uniqid() . '_' . basename($_FILES['logo']['name']);
        if (move_uploaded_file($_FILES['logo']['tmp_name'], $uploadDir . $fileName)) {
            $logo_url = 'assets/img/kargo-logos/' . $fileName;
        }
    }

    if ($varsayilan) $conn->exec("UPDATE kargo_sirketleri SET varsayilan = 0");

    $conn->prepare("INSERT INTO kargo_sirketleri (sirket_adi, logo_url, aktif, varsayilan) VALUES (?,?,?,?)")
         ->execute([$sirket_adi, $logo_url, $aktif, $varsayilan]);

    echo json_encode(['success' => true]);

} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
