<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

if (!isset($_GET['id'])) {
    header("Location: danhsach_hoadon.php");
    exit;
}

$order_id = intval($_GET['id']);

// Đánh dấu đã in
if (isset($_GET['mark_printed'])) {
    $stmt = $pdo->prepare("UPDATE donhang SET printed = 1 WHERE id = :id");
    $stmt->execute(['id' => $order_id]);
    header("Location: danhsach_hoadon.php");
    exit;
}

// Xoá hoá đơn
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM chitiet_donhang WHERE donhang_id = :id");
    $stmt->execute(['id' => $order_id]);
    $stmt = $pdo->prepare("DELETE FROM donhang WHERE id = :id");
    $stmt->execute(['id' => $order_id]);
    header("Location: danhsach_hoadon.php");
    exit;
}

// Lấy thông tin hoá đơn
$stmt = $pdo->prepare("
    SELECT d.*, u.sdt AS customer_phone
    FROM donhang d
    JOIN users u ON d.user_id = u.id
    WHERE d.id = :id
");
$stmt->execute(['id' => $order_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    die("Không tìm thấy hoá đơn!");
}

// Lấy chi tiết sản phẩm
$stmt = $pdo->prepare("
    SELECT s.name, cd.soluong, cd.gia
    FROM chitiet_donhang cd
    JOIN sanpham s ON cd.sanpham_id = s.id
    WHERE cd.donhang_id = :id
");
$stmt->execute(['id' => $order_id]);
$details = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Chi tiết hoá đơn #<?= htmlspecialchars($order['id']) ?></title>
   <link rel="stylesheet" href="admin.css">
</head>
<body>
  <div class="container">
    <h1>MOANE</h1>
    <h2>Chi tiết hoá đơn #<?= htmlspecialchars($order['id']) ?></h2>
    <p>Địa chỉ: 123 Nguyễn Huệ, Vĩnh Long — SĐT cửa hàng: 0123 456 789</p>

    <div class="section">
      <h3>Thông tin khách hàng</h3>
      <p><strong>Số điện thoại:</strong> <?= htmlspecialchars($order['customer_phone']) ?></p>
    </div>

    <div class="section">
      <h3>Thông tin hoá đơn</h3>
      <p><strong>Ngày đặt:</strong> <?= htmlspecialchars($order['ngay_dat']) ?></p>
      <p><strong>Phương thức thanh toán:</strong> <?= htmlspecialchars($order['payment_method']) ?></p>
      <p><strong>Trạng thái:</strong> <?= htmlspecialchars($order['trang_thai']) ?></p>
    </div>

    <div class="section">
      <h3>Sản phẩm</h3>
      <?php foreach ($details as $item) { ?>
        <p class="product">- <?= htmlspecialchars($item['name']) ?> | SL: <?= htmlspecialchars($item['soluong']) ?> | Giá: <?= number_format($item['gia'], 0, ',', '.') ?>₫</p>
      <?php } ?>
    </div>

    <p class="total">Tổng tiền: <?= number_format($order['tong_tien'], 0, ',', '.') ?>₫</p>

    <div class="signature">
      <div>
        <p><strong>Khách hàng</strong></p>
        <p>(Ký và ghi rõ họ tên)</p>
      </div>
      <div>
        <p><strong>Đại diện cửa hàng</strong></p>
        <p>(Ký và ghi rõ họ tên)</p>
      </div>
    </div>

    <div class="btn-group">
      <button class="btn" onclick="printAndReload()">🖨️ In hoá đơn</button>
      <a href="chitiet_hoadon.php?id=<?= $order['id'] ?>&mark_printed=1" class="btn">✅ Đánh dấu đã in</a>
      <a href="chitiet_hoadon.php?id=<?= $order['id'] ?>&delete=1" class="btn btn-delete" onclick="return confirm('Xoá hoá đơn này?')">🗑️ Xoá hoá đơn</a>
    </div>
  </div>

  <script>
    function printAndReload() {
      window.print();
      setTimeout(function() {
        window.location.href = "danhsach_hoadon.php";
      }, 500);
    }
  </script>
</body>

</html>
