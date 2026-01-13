<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/* Bắt buộc đăng nhập + admin */
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}
?>

<header class="navbar">
  <div class="nav-left">
    <a href="Trangchu.php" class="nav-link">Trang chủ</a>
  </div>

  <div class="nav-center">
    <nav class="nav-menu">
      <a href="quanly_donhang.php" class="nav-link">Đơn hàng</a>
      <a href="quanly_sanpham.php" class="nav-link">Sản phẩm</a>
      <a href="quanly_taikhoan.php" class="nav-link">Khách hàng</a>
      <a href="danhsach_hoadon.php" class="nav-link">Hóa đơn</a>
      <a href="quanly_noibat.php" class="nav-link">Nổi bật</a>
      <a href="quanly_danhgia.php" class="nav-link">Đánh giá</a>
      <a href="quanly_phanhoi.php" class="nav-link">Quản lý phản hồi</a>
    </nav>
  </div>

  <div class="nav-right">
    <span class="admin-name">
      👤 <?= htmlspecialchars($_SESSION['user']['name']) ?>
    </span>
    <a href="logout.php" class="nav-link logout">Đăng xuất</a>
  </div>
</header>
