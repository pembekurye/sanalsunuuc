<?php
// Tek seferlik çalıştır, sonra sil
include "../internal/db.php";
$stmt = $conn->query("SELECT id, takip_kodu FROM kargo_takip WHERE son_durum = 'Kullanıcı Ekledi'");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
$n = 0;
foreach ($rows as $r) {
    $conn->prepare("UPDATE kargo_takip SET son_durum = ? WHERE id = ?")
         ->execute([$r['takip_kodu'], $r['id']]);
    $n++;
}
echo "Güncellendi: $n kayıt";
?>
