<?php
session_start();
$conn = new mysqli("localhost", "root", "", "moane_db");
if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}
$user_id = $_SESSION['user']['id'];
$user = mysqli_fetch_assoc(mysqli_query($conn, "SELECT * FROM users WHERE id=$user_id"));
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Tài khoản - MOANE</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<?php if (isset($_SESSION['message'])): ?>
  <div class="notify-fixed">
    <?= $_SESSION['message']; ?>
  </div>
<?php unset($_SESSION['message']); endif; ?>

<header>
  <nav class="navbar">
    <div class="logo">MOANE</div>
    <ul class="nav-links">
      <li><a href="Trangchu.php">Trang chủ</a></li>
      <li><a href="Sanpham.php">Sản phẩm</a></li>
      <li><a href="Nam.php">Nam</a></li>
      <li><a href="Nu.php">Nữ</a></li>
      <li><a href="Kid.php">Trẻ em</a></li>
      <li><a href="gioithieu.php">Giới thiệu</a></li>
      <li><a href="lienhe.php">Liên hệ</a></li>
    </ul>
    <div class="nav-actions">
      <form method="GET" action="Sanpham.php">
        <input type="text" name="search" placeholder="Tìm kiếm sản phẩm...">
      </form>
      <a href="giohang.php" class="cart-menu-icon">
        <img src="images/cart-icon.png" alt="Giỏ hàng">
      </a>
      <div class="user-menu-wrapper">
        <a href="#" class="user-icon">
          <img src="images/user-icon.png" alt="User">
        </a>
        <div class="user-dropdown">
          <span class="welcome-user">Xin chào, <?= htmlspecialchars($user['name']) ?></span>
          <a href="profile.php">Tài khoản</a>
          <a href="orders.php">Đơn mua</a>
          <a href="giohang.php">Giỏ hàng</a>
          <?php if ($user['role'] === 'admin') { ?>
            <a href="admin.php">Trang Admin</a>
          <?php } ?>
          <a href="logout.php">Đăng xuất</a>
        </div>
      </div>
    </div>
  </nav>
</header>

<main class="profile-container">

  <!-- CỘT TRÁI -->
  <div>
    <div class="card">
      <h2>Thông tin tài khoản</h2>
      <div class="profile-header">
        <div class="avatar-wrapper">
          <img src="<?= $user['avatar'] !== '' ? $user['avatar'] : 'images/default-avatar.png'; ?>" class="profile-avatar">
          <form action="update_profile.php" method="POST" enctype="multipart/form-data">
            <label for="avatar-upload" class="edit-avatar-btn">
              <span class="edit-avatar-icon">✏</span>
            </label>
            <input type="file" name="avatar" id="avatar-upload" accept="image/*" onchange="this.form.submit()">
          </form>
        </div>
        <h3><?= htmlspecialchars($user['name']) ?></h3>
        <p><?= htmlspecialchars($user['email']) ?></p>
      </div>
      <div class="profile-info">
        <p><strong>Email:</strong> <?= htmlspecialchars($user['email']) ?></p>
        <p><strong>Số điện thoại:</strong> <?= htmlspecialchars($user['sdt']) ?></p>
        <p><strong>Địa chỉ giao hàng:</strong> <?= htmlspecialchars($user['address']) ?></p>
        <p><strong>Ngày tạo:</strong> <?= date("d/m/Y", $user['created_at']) ?></p>
      </div>
    </div>

    <div class="card">
      <h2>Cập nhật thông tin</h2>
      <form action="update_profile.php" method="POST" class="profile-form">
        <label for="email">Email:</label>
        <input type="email" id="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>

        <label for="name">Tên đại diện:</label>
        <input type="text" id="name" name="name" value="<?= htmlspecialchars($user['name']) ?>" required>

        <label for="sdt">Số điện thoại:</label>
        <input type="text" id="sdt" name="sdt" value="<?= htmlspecialchars($user['sdt']) ?>" required>

        <label for="address">Địa chỉ giao hàng:</label>
        <input type="text" id="address" name="address" value="<?= htmlspecialchars($user['address']) ?>" required>

        <label for="default_payment_method">Phương thức thanh toán mặc định:</label>
        <select name="default_payment_method" id="default_payment_method">
          <option value="Cash" <?= $user['default_payment_method']=='Cash'?'selected':'' ?>>Tiền mặt</option>
          <option value="CreditCard" <?= $user['default_payment_method']=='CreditCard'?'selected':'' ?>>Thẻ tín dụng</option>
          <option value="BankTransfer" <?= $user['default_payment_method']=='BankTransfer'?'selected':'' ?>>Chuyển khoản ngân hàng</option>
          <option value="Momo" <?= $user['default_payment_method']=='Momo'?'selected':'' ?>>Momo</option>
          <option value="ZaloPay" <?= $user['default_payment_method']=='ZaloPay'?'selected':'' ?>>ZaloPay</option>
        </select>

        <button type="submit" class="btn-primary">Cập nhật</button>
      </form>
    </div>
  </div>

  <!-- CỘT PHẢI -->
  <div>
    <div class="card">
      <h2>Đơn hàng gần đây</h2>
      <div class="orders-list">
        <?php
        $orders = mysqli_query($conn, "SELECT * FROM donhang WHERE user_id=$user_id ORDER BY ngay_dat DESC LIMIT 5");
        if (mysqli_num_rows($orders) > 0) {
          while($order = mysqli_fetch_assoc($orders)) {
            echo "<div class='order-card'>
                    <p><strong>Mã đơn:</strong> {$order['id']}</p>
                    <p><strong>Ngày đặt:</strong> {$order['ngay_dat']}</p>
                    <p><strong>Tổng tiền:</strong> {$order['tong_tien']} VND</p>
                    <p><strong>Trạng thái:</strong> {$order['trang_thai']}</p>
                    <p><strong>Thanh toán:</strong> {$order['payment_method']}</p>
                    <a href='order_detail.php?id={$order['id']}' class='btn-link'>Xem chi tiết</a>
                  </div>";
          }
        } else {
          echo "<p>Bạn chưa có đơn hàng nào.</p>";
        }
        ?>
      </div>
    </div>

    <div class="card">
      <h2>Giỏ hàng hiện tại</h2>
      <div class="cart-list">
        <?php
        $cart = mysqli_query($conn, "SELECT g.*, s.name, s.gia 
                                     FROM giohang g 
                                     JOIN sanpham s ON g.sanpham_id=s.id 
                                     WHERE g.user_id=$user_id");
        if (mysqli_num_rows($cart) > 0) {
          while($item = mysqli_fetch_assoc($cart)) {
            echo "<div class='cart-card'>
                    <p><strong>Sản phẩm:</strong> {$item['name']}</p>
                    <p><strong>Số lượng:</strong> {$item['soluong']}</p>
                    <p><strong>Giá:</strong> {$item['gia']} VND</p>
                    <a href='giohang.php' class='btn-link'>Quản lý giỏ hàng</a>
                  </div>";
          }
        } else {
          echo "<p>Giỏ hàng của bạn đang trống.</p>";
        }
        ?>
      </div>
    </div>
  </div>

</main>

<footer>
  <p>© 2024 MOANE. Crafted with care.</p>
</footer>
<script>
  setTimeout(function() {
    const notify = document.querySelector('.notify-fixed');
    if (notify) {
      notify.style.display = 'none';
    }
  }, 4000); 
</script>

</body>
</html>
