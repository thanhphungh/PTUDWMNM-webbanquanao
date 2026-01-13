<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// Nếu chưa chọn đơn hàng thì hiển thị danh sách để chọn
if (!isset($_GET['id'])) {
    $stmt = $pdo->query("
        SELECT d.id, d.ngay_dat, d.printed, u.sdt AS customer_phone
        FROM donhang d
        JOIN users u ON d.user_id = u.id
        ORDER BY d.ngay_dat DESC
    ");
    $orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
    ?>
    <!DOCTYPE html>
    <html lang="vi">
    <head>
      <meta charset="UTF-8">
      <title>Chọn đơn hàng để in</title>
      <style>
        body { font-family: 'Segoe UI', Arial, sans-serif; margin: 40px; background: #f9f9f9; }
        h1 { text-align: center; color: #2c3e50; }
        ul { list-style: none; padding: 0; max-width: 600px; margin: 20px auto; }
        li { background: #fff; padding: 12px; margin: 8px 0; border-radius: 6px; box-shadow: 0 2px 4px rgba(0,0,0,0.1); }
        a { text-decoration: none; color: #2c3e50; font-weight: bold; }
        a:hover { color: #27ae60; }
        .printed { color: #27ae60; font-size: 13px; }
      </style>
    </head>
    <body>
      <h1>Chọn đơn hàng để in hoá đơn</h1>
      <ul>
        <?php foreach ($orders as $o) { ?>
          <li>
            <a href="invoice.php?id=<?= $o['id'] ?>">
              Đơn hàng #<?= $o['id'] ?> — Ngày đặt: <?= $o['ngay_dat'] ?> — KH: <?= htmlspecialchars($o['customer_phone']) ?>
            </a>
            <?php if ($o['printed']) { ?><span class="printed"> (Đã in)</span><?php } ?>
          </li>
        <?php } ?>
      </ul>
    </body>
    </html>
    <?php
    exit;
}

// Nếu đã chọn id thì hiển thị hoá đơn
$order_id = intval($_GET['id']);

// Đánh dấu đã in -> quay về danh sách
if (isset($_GET['mark_printed'])) {
    $stmt = $pdo->prepare("UPDATE donhang SET printed = 1 WHERE id = :id");
    $stmt->execute(['id' => $order_id]);
    header("Location: invoice.php");
    exit;
}

// Xoá đơn hàng -> quay về danh sách
if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM chitiet_donhang WHERE donhang_id = :id");
    $stmt->execute(['id' => $order_id]);
    $stmt = $pdo->prepare("DELETE FROM donhang WHERE id = :id");
    $stmt->execute(['id' => $order_id]);
    header("Location: invoice.php");
    exit;
}

// Lấy thông tin đơn hàng + khách hàng
$stmt = $pdo->prepare("
    SELECT d.*, u.sdt AS customer_phone
    FROM donhang d
    JOIN users u ON d.user_id = u.id
    WHERE d.id = :id
");
$stmt->execute(['id' => $order_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    die("Không tìm thấy đơn hàng!");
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
  <title>Hoá đơn #<?= htmlspecialchars($order['id']) ?></title>
  <style>
  </style>
</head>
<body>
  <h1>MOANE</h1>
  <h2>Hoá đơn đơn hàng #<?= htmlspecialchars($order['id']) ?></h2>
  <p style="text-align:center;">Địa chỉ: 123 Nguyễn Huệ, Vĩnh Long — SĐT cửa hàng: 0123 456 789</p>

  <div class="section">
    <h3>Thông tin khách hàng</h3>
    <p><strong>Số điện thoại:</strong> <?= htmlspecialchars($order['customer_phone']) ?></p>
  </div>

  <div class="section">
    <h3>Thông tin đơn hàng</h3>
    <p><strong>Ngày đặt:</strong> <?= htmlspecialchars($order['ngay_dat']) ?></p>
    <p><strong>Phương thức thanh toán:</strong> <?= htmlspecialchars($order['payment_method']) ?></p>
    <p><strong>Trạng thái:</strong> <?= htmlspecialchars($order['trang_thai']) ?></p>
  </div>

  <div class="section">
    <h3>Sản phẩm</h3>
    <?php foreach ($details as $item) { ?>
      <p class="product">- <?= htmlspecialchars($item['name']) ?> | Số lượng: <?= htmlspecialchars($item['soluong']) ?> | Giá: <?= number_format($item['gia'], 0, ',', '.') ?>₫</p>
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
    <a href="invoice.php?id=<?= $order['id'] ?>&mark_printed=1" class="btn">✅ Đánh dấu đã in</a>
    <a href="invoice.php?id=<?= $order['id'] ?>&delete=1" class="btn btn-delete" onclick="return confirm('Xoá hoá đơn này?')">🗑️ Xoá hoá đơn</a>
  </div>

  <script>
    function printAndReload() {
      window.print();
      // Sau khi in xong, quay lại trang hoá đơn
      setTimeout(function() {
        window.location.href = "invoice.php?id=<?= $order['id'] ?>";
      }, 500);
    }
    </script>
    </body>
    </html> 