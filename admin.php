<?php
session_start();

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Trang Admin</title>
  <link rel="stylesheet" href="admin.css">
</head>
<body>

<div class="admin-container">
  <h1>Trang Quản Trị Admin</h1>
  <div class="admin-buttons">
    <a href="quanly_donhang.php">Quản lý đơn hàng</a>
    <a href="quanly_sanpham.php">Quản lý sản phẩm</a>
    <a href="quanly_taikhoan.php">Quản lý tài khoản khách hàng</a>
  </div>
</div>

</body>
</html>
