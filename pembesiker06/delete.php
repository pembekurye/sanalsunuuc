<?php
  require 'conn.php';

  // Silinecek kaydın ID'si
  $id = $_GET['id'];

  // Kaydı sil
  $sql = "DELETE FROM lists WHERE id = :id";
  $stmt = $conn->prepare($sql);
  $stmt->bindParam(':id', $id);
  $stmt->execute();

  // Ana sayfaya yönlendir
  header('Location: addbun.php');
?>
