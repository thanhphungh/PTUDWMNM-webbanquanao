<?php
session_start();
require 'db.php';
$conn = new mysqli("localhost", "root", "", "moane_db");
if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}

// Lấy id đơn hàng từ URL
$order_id = intval($_GET['id'] ?? 0);
if ($order_id <= 0) {
    die("Đơn hàng không hợp lệ!");
}

// Lấy thông tin đơn hàng
$stmt = $conn->prepare("SELECT d.*, u.name 
                        FROM donhang d 
                        JOIN users u ON d.user_id = u.id 
                        WHERE d.id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$order) {
    die("Không tìm thấy đơn hàng!");
}

// Lấy chi tiết sản phẩm trong đơn hàng
$stmt = $conn->prepare("SELECT cd.*, s.name, s.image_url, s.gia 
                        FROM chitiet_donhang cd
                        JOIN sanpham s ON cd.sanpham_id = s.id
                        WHERE cd.donhang_id = ?");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$items = $stmt->get_result();
$stmt->close();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Chi tiết đơn hàng #<?= $order['id']; ?> - MOANE</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<header>
  <nav class="navbar">
    <div class="logo">MOANE</div>
    <ul class="nav-links">
      <li><a href="Trangchu.php">Trang chủ</a></li>
      <li><a href="Sanpham.php">Sản phẩm</a></li>
      <li><a href="orders.php" class="active">Đơn hàng</a></li>
    </ul>
  </nav>
</header>

<main>
  <h1>Chi tiết đơn hàng #<?= $order['id']; ?></h1>
  <p><strong>Khách hàng:</strong> <?= htmlspecialchars($order['name']); ?></p>
  <p><strong>Ngày đặt:</strong> <?= date("d/m/Y H:i", strtotime($order['ngay_dat'])); ?></p>
  <p><strong>Trạng thái:</strong> <?= htmlspecialchars($order['trang_thai']); ?></p>
  <p><strong>Phương thức thanh toán:</strong> <?= htmlspecialchars($order['payment_method']); ?></p>
  <p><strong>Tổng tiền:</strong> <?= number_format($order['tong_tien'], 0, ',', '.'); ?>₫</p>

  <h2>Sản phẩm trong đơn</h2>
  <table class="order-table">
    <thead>
      <tr>
        <th>Ảnh</th>
        <th>Tên sản phẩm</th>
        <th>Giá</th>
        <th>Số lượng</th>
        <th>Thành tiền</th>
      </tr>
    </thead>
    <tbody>
      <?php while($item = $items->fetch_assoc()): ?>
        <tr>
          <td><img src="<?= htmlspecialchars($item['image_url']); ?>" alt="<?= htmlspecialchars($item['name']); ?>" width="60"></td>
          <td><?= htmlspecialchars($item['name']); ?></td>
          <td><?= number_format($item['gia'], 0, ',', '.'); ?>₫</td>
          <td><?= $item['soluong']; ?></td>
          <td><?= number_format($item['gia'] * $item['soluong'], 0, ',', '.'); ?>₫</td>
        </tr>
      <?php endwhile; ?>
    </tbody>
  </table>
</main>

<footer>
  <p>© 2024 MOANE. Crafted with care.</p>
</footer>

</body>
</html>
