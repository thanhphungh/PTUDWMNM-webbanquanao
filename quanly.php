<?php
session_start();
// Chặn nếu không phải admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: Trangchu.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Quản lý - MOANE</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header>
    <h1>Khu vực Quản lý</h1>
  </header>

  <main>
    <h2>Chọn mục quản lý</h2>
    <div class="manage-options">
      <a href="admin/admin.php?section=user" class="btn-manage">Quản lý User</a>
      <a href="admin/admin.php?section=product" class="btn-manage">Quản lý Sản phẩm</a>
    </div>
  </main>

  <footer>
    <p>© 2024 MOANE. Crafted with care.</p>
  </footer>
</body>
</html>
