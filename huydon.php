<?php
session_start();
$conn = new mysqli("localhost", "root", "", "moane_db");
if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'])) {
    $order_id = intval($_POST['order_id']);

    // Lấy thông tin đơn hàng
    $stmt = $conn->prepare("SELECT * FROM donhang WHERE id = ?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $order = $stmt->get_result()->fetch_assoc();

    // Lấy chi tiết sản phẩm
    $stmt = $conn->prepare("SELECT sanpham.name, sanpham.image_url, chitiet_donhang.soluong, chitiet_donhang.gia 
                            FROM chitiet_donhang 
                            JOIN sanpham ON chitiet_donhang.sanpham_id = sanpham.id 
                            WHERE chitiet_donhang.donhang_id = ?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $details = $stmt->get_result();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Huỷ đơn hàng</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <header>
    <nav class="navbar">
      <div class="logo">MOANE</div>
      <ul class="nav-links">
        <li><a href="Trangchu.php">Trang chủ</a></li>
        <li><a href="Sanpham.php">Sản phẩm</a></li>
        <li><a href="Nam.php">Nam</a></li>
        <li><a href="Nu.php">Nữ</a></li>
        <li><a href="Kid.php">Trẻ em</a></li>
        <li><a href="#">Giới thiệu</a></li>
        <li><a href="#">Liên hệ</a></li>
      </ul>
      <div class="nav-actions">
        <a href="giohang.php" class="cart-menu-icon">
          <img src="images/cart-icon.png" alt="Giỏ hàng">
        </a>
      </div>
    </nav>
  </header>

  <div class="orders-container">
    <h1>Huỷ đơn hàng #<?= $order['id'] ?></h1>
    <p><strong>Ngày đặt:</strong> <?= $order['ngay_dat'] ?></p>
    <p><strong>Tổng tiền:</strong> <?= number_format($order['tong_tien'], 0, ',', '.') ?> đ</p>
    <p><strong>Trạng thái hiện tại:</strong> <?= $order['trang_thai'] ?></p>

    <table class="orders-table">
      <tr>
        <th>Ảnh</th>
        <th>Sản phẩm</th>
        <th>Số lượng</th>
        <th>Giá</th>
      </tr>
      <?php while($item = $details->fetch_assoc()) { ?>
        <tr>
          <td><img src="<?= $item['image_url'] ?>" alt="<?= $item['name'] ?>" class="order-img"></td>
          <td><?= $item['name'] ?></td>
          <td><?= $item['soluong'] ?></td>
          <td><?= number_format($item['gia'], 0, ',', '.') ?> đ</td>
        </tr>
      <?php } ?>
    </table>

    <!-- Form chọn lý do huỷ -->
    <form method="post" action="xacnhanhuy.php" class="cancel-form">
      <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
      <label for="reason">Lý do huỷ:</label>
      <select name="reason" required>
        <option value="">--Chọn lý do--</option>
        <option value="Đổi ý">Đổi ý</option>
        <option value="Giao hàng lâu">Giao hàng lâu</option>
        <option value="Tìm giá rẻ hơn">Tìm giá rẻ hơn</option>
        <option value="Khác">Khác</option>
      </select>
      <button type="submit" class="btn-cancel">Xác nhận huỷ</button>
    </form>
  </div>

  <footer>
    <p>© 2024 MOANE. Crafted with care.</p>
  </footer>

  <?php
// Xử lý khi submit form hủy
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reason'])) {
    $order_id = intval($_POST['order_id']);
    $reason   = $_POST['reason'];

    // 1. Cập nhật trạng thái đơn hàng và lưu lý do hủy
    $update_order = $conn->prepare("UPDATE donhang SET trang_thai = 'cancelled', ly_do_huy = ? WHERE id = ?");
    $update_order->bind_param("si", $reason, $order_id);
    $update_order->execute();
    $update_order->close();

    // 2. Lấy chi tiết đơn hàng
    $stmt = $conn->prepare("SELECT sanpham_id, soluong FROM chitiet_donhang WHERE donhang_id = ?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $result = $stmt->get_result();

    // 3. Cộng lại số lượng sản phẩm vào kho
    while ($row = $result->fetch_assoc()) {
        $sp_id = $row['sanpham_id'];
        $qty   = $row['soluong'];

        $update_stock = $conn->prepare("UPDATE sanpham SET soluong = soluong + ? WHERE id = ?");
        $update_stock->bind_param("ii", $qty, $sp_id);
        $update_stock->execute();
        $update_stock->close();
    }
    $stmt->close();

    $_SESSION['message'] = "Đơn hàng #$order_id đã được hủy. Số lượng sản phẩm đã được cập nhật!";
    header("Location: orders.php");
    exit;
}
?>

</body>
</html>
