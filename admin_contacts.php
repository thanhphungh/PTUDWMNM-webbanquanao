<?php
session_start();
require 'db.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "moane_db");
if ($conn->connect_error) { die("Kết nối thất bại: " . $conn->connect_error); }

$result = $conn->query("SELECT * FROM contacts ORDER BY created_at DESC");
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Quản lý liên hệ</title>
  <link rel="stylesheet" href="admin.css">
</head>
<body>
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
      <a href="thongke.php">Thống kê doanh thu</a>
      <a href="admin_contacts.php" class="nav-link">Tiếp nhận liên hệ</a>
    </nav>
  </div>
  <div class="nav-right"><a href="logout.php" class="nav-link logout">Đăng xuất</a></div>
</header>
<h2>Danh sách liên hệ khách hàng</h2>
<table border="1" cellpadding="10">
  <tr>
    <th>ID</th>
    <th>Họ tên</th>
    <th>Email</th>
    <th>Nội dung</th>
    <th>Phản hồi</th>
    <th>Thao tác</th>
  </tr>
  <?php while($row = $result->fetch_assoc()): ?>
    <tr>
      <td><?= $row['id'] ?></td>
      <td><?= htmlspecialchars($row['fullname']) ?></td>
      <td><?= htmlspecialchars($row['email']) ?></td>
      <td><?= nl2br(htmlspecialchars($row['message'])) ?></td>
      <td>
        <?php if ($row['reply']): ?>
          <strong>Đã trả lời:</strong><br>
          <?= nl2br(htmlspecialchars($row['reply'])) ?><br>
          <em><?= $row['replied_at'] ?></em>
        <?php else: ?>
          <span style="color:red">Chưa trả lời</span>
        <?php endif; ?>
      </td>
      <td>
        <a href="reply_contact.php?id=<?= $row['id'] ?>">Trả lời</a>
      </td>
    </tr>
  <?php endwhile; ?>
</table>
</body>
</html>
