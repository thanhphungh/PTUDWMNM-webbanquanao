<?php
require 'db.php';
session_start();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$id = $_GET['id'];
$stmt = $pdo->prepare("SELECT * FROM phanhoi WHERE id=:id");
$stmt->execute(['id' => $id]);
$phanhoi = $stmt->fetch();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $stmt = $pdo->prepare("UPDATE phanhoi SET noidung=:noidung WHERE id=:id");
    $stmt->execute([
        'noidung' => $_POST['noidung'],
        'id' => $id
    ]);
    header("Location: quanly_danhgia.php");
    exit;
}

?>
<style>body {
  font-family: 'Segoe UI', Arial, sans-serif;
  background: #f9f9f9;
  margin: 0;
  padding: 0;
}

/* Khung phản hồi căn giữa */
.phanhoi-wrapper {
  max-width: 600px;          /* độ rộng khung */
  margin: 80px auto;         /* căn giữa ngang + cách trên dưới */
  background: #fff;
  padding: 24px;
  border-radius: 10px;
  box-shadow: 0 4px 12px rgba(0,0,0,0.08);
}

.phanhoi-wrapper h2 {
  text-align: center;
  margin-bottom: 20px;
  color: #2c3e50;
}

.phanhoi-wrapper textarea {
  width: 100%;
  padding: 10px;
  border-radius: 6px;
  border: 1px solid #ccc;
  font-size: 14px;
}

.phanhoi-wrapper button {
  background: #3498db;
  color: white;
  padding: 8px 16px;
  border: none;
  border-radius: 6px;
  cursor: pointer;
  margin-right: 12px;
}

.phanhoi-wrapper .btn-back {
  color: #555;
  text-decoration: none;
  font-weight: 500;
}
</style>

<link rel="stylesheet" href="admin.css">
<div class="phanhoi-wrapper">
  <h2>Sửa phản hồi</h2>
  <form method="POST">
    <textarea name="noidung" rows="5" required><?= htmlspecialchars($phanhoi['noidung']) ?></textarea><br><br>
    <button type="submit">Cập nhật</button>
    <a href="quanly_danhgia.php" class="btn-back">⬅ Quay lại</a>
  </form>
</div>

</div>
