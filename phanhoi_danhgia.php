<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Phản hồi đánh giá</title>
  <link rel="stylesheet" href="admin.css">

</head>
<body>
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

<header class="navbar">
  <div class="nav-left"><a href="Trangchu.php" class="nav-link">Trang chủ</a></div>
  <div class="nav-center">
    <nav class="nav-menu">
      <a href="quanly_donhang.php" class="nav-link">Đơn hàng</a>
      <a href="quanly_sanpham.php" class="nav-link">Sản phẩm</a>
      <a href="quanly_taikhoan.php" class="nav-link">Khách hàng</a>
      <a href="danhsach_hoadon.php" class="nav-link">Danh sách hóa đơn</a>
      <a href="quanly_noibat.php" class="nav-link">Quản lý nổi bật</a>
      <a href="quanly_danhgia.php" class="nav-link">Quản lý đánh giá</a>
    </nav>
  </div>
  <div class="nav-right"><a href="logout.php" class="nav-link logout">Đăng xuất</a></div>
</header>
<?php
require 'db.php';
session_start();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$danhgia_id = $_GET['id'] ?? null;
$admin_id = $_SESSION['user']['id'];
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $noidung = trim($_POST['noidung']);
    if ($noidung) {
        $stmt = $pdo->prepare("INSERT INTO phanhoi (danhgia_id, admin_id, noidung) VALUES (:dg_id, :admin_id, :noidung)");
        $stmt->execute([
            'dg_id' => $danhgia_id,
            'admin_id' => $admin_id,
            'noidung' => $noidung
        ]);
        header("Location: quanly_danhgia.php");
        exit;
    } else {
        $error = "Vui lòng nhập nội dung phản hồi.";
    }
}
?>

<div class="phanhoi-wrapper">
  <h2>Phản hồi đánh giá</h2>
  <?php if (!empty($error)) echo "<p style='color:red;'>$error</p>"; ?>
  <form method="POST">
    <label for="noidung">Nội dung phản hồi:</label><br>
    <textarea name="noidung" rows="5" required></textarea><br><br>
    <button type="submit">Gửi phản hồi</button>
    <a href="quanly_danhgia.php" class="btn-back">⬅ Quay lại</a>
  </form>
</div>

</body>
</html>
