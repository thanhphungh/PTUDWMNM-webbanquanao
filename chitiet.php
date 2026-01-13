<?php
session_start();
require 'db.php';

$conn = new mysqli("localhost", "root", "", "moane_db");
if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}

include 'notifications.php';

$id = intval($_GET['id'] ?? 0);
if ($id <= 0) die("Sản phẩm không hợp lệ!");

// Lấy sản phẩm
$stmt = $conn->prepare("SELECT * FROM sanpham WHERE id = ?");
$stmt->bind_param("i", $id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();
if (!$product) die("Không tìm thấy sản phẩm!");

// Lấy đánh giá
$stmt = $conn->prepare("SELECT d.*, u.name FROM danhgia d 
                        JOIN users u ON d.user_id = u.id 
                        WHERE d.sanpham_id = ? ORDER BY d.ngay DESC");
$stmt->bind_param("i", $id);
$stmt->execute();
$reviews = $stmt->get_result();
$stmt->close();

// Trung bình sao
$avg_stmt = $conn->prepare("SELECT AVG(sao) as avg_sao FROM danhgia WHERE sanpham_id = ?");
$avg_stmt->bind_param("i", $id);
$avg_stmt->execute();
$avg_sao = round($avg_stmt->get_result()->fetch_assoc()['avg_sao'] ?? 0, 1);
$avg_stmt->close();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title><?= htmlspecialchars($product['name']); ?> - MOANE</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .notification-dropdown ul li.unread a { font-weight: bold; color: #d9534f; }
    .notification-dropdown ul li.unread .time { font-style: italic; color: #888; }
    .notification-dropdown ul li.read a { color: #555; }
  </style>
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

      <?php if (isset($_SESSION['user'])): ?>
        <div class="notification-wrapper">
          <a href="#" class="notification-icon">
            <img src="images/bell.png" alt="Thông báo">
            <?php if ($notification_count > 0): ?>
              <span class="notification-count">
                <?= $notification_count > 100 ? '100+' : $notification_count ?>
              </span>
            <?php endif; ?>
          </a>
          <div class="notification-dropdown">
  <h4>Thông báo</h4>
  <?php if (empty($notifications)): ?>
    <p>Không có thông báo nào</p>
  <?php else: ?>
    <ul>
      <?php foreach ($notifications as $noti): ?>
        <li class="<?= $noti['da_doc'] ? 'read' : 'unread' ?>" data-id="<?= $noti['id'] ?>">
          <a href="notification_detail.php?id=<?= htmlspecialchars($noti['id']) ?>" class="notification-link">
            <?= htmlspecialchars($noti['title']) ?>
          </a>
          <span class="time"><?= date("d/m/Y H:i", strtotime($noti['created_at'])) ?></span>
        </li>
      <?php endforeach; ?>
    </ul>
  <?php endif; ?>
</div>

        
        </div>
      <?php endif; ?>

      <?php if (isset($_SESSION['user'])): ?>
        <div class="user-menu-wrapper">
          <a href="#" class="user-icon">
            <img src="images/user-icon.png" alt="User">
          </a>
          <div class="user-dropdown">
            <span class="welcome-user">Xin chào, <?= htmlspecialchars($_SESSION['user']['name']); ?></span>
            <a href="profile.php">Tài khoản</a>
            <a href="orders.php">Đơn hàng</a>
            <a href="giohang.php">Giỏ hàng</a>
            <?php if ($_SESSION['user']['role'] === 'admin'): ?>
              <a href="admin.php">Trang Admin</a>
            <?php endif; ?>
            <a href="logout.php">Đăng xuất</a>
          </div>
        </div>
      <?php else: ?>
        <a href="register.php">Đăng ký</a>
        <a href="login.php" class="btn-outline">Đăng nhập</a>
      <?php endif; ?>
    </div>
  </nav>
</header>

<main>
  <div class="product-detail-container">
    <div class="product-image">
      <img src="<?= htmlspecialchars($product['image_url']); ?>"
           alt="<?= htmlspecialchars($product['name']); ?>"
           class="<?= ($product['soluong'] <= 0 ? 'out-of-stock-img' : ''); ?>">
      <p class="stock">Số lượng còn lại: <?= $product['soluong']; ?></p>
      <?php if ($product['soluong'] <= 0): ?>
        <span class="out-of-stock-label">Hết hàng</span>
      <?php endif; ?>
    </div>

    <div class="product-info">
      <h1><?= htmlspecialchars($product['name']); ?></h1>
      <p class="description"><?= htmlspecialchars($product['mieuta']); ?></p>
      <p class="price">Giá: <strong><?= number_format($product['gia'], 0, ',', '.'); ?> đ</strong></p>
      <p class="rating">Đánh giá trung bình: <strong><?= $avg_sao; ?>/5 ⭐</strong></p>

      <?php if ($product['soluong'] <= 0): ?>
        <p class="out-of-stock-text">Sản phẩm này đã hết hàng</p>
      <?php else: ?>
        <form method="post" action="Sanpham.php">
          <input type="hidden" name="product_id" value="<?= $product['id']; ?>">
          <button type="submit" class="btn-primary">Thêm vào giỏ</button>
        </form>
      <?php endif; ?>
    </div>
  </div>

  <section class="reviews">
    <h2>Đánh giá của người mua</h2>
    <?php if ($reviews->num_rows > 0): ?>
      <?php while($r = $reviews->fetch_assoc()): ?>
        <div class="review-card">
          <div class="review-header">
            <strong><?= htmlspecialchars($r['name']); ?></strong>
            <span class="stars"><?= str_repeat("⭐", $r['sao']); ?></span>
            <small><?= date("d/m/Y H:i", strtotime($r['ngay'])); ?></small>
          </div>
          <p><?= htmlspecialchars($r['noidung']); ?></p>

          <?php
          $rep_stmt = $conn->prepare("SELECT p.*, u.name 
                                      FROM phanhoi p 
                                      JOIN users u ON p.admin_id = u.id 
                                      WHERE p.danhgia_id = ?");
          $rep_stmt->bind_param("i", $r['id']);
          $rep_stmt->execute();
          $replies = $rep_stmt->get_result();
          while($rep = $replies->fetch_assoc()): ?>
            <div class="admin-reply">
              <strong>Phản hồi từ <?= htmlspecialchars($rep['name']); ?> (Admin):</strong>
              <p><?= htmlspecialchars($rep['noidung']); ?></p>
              <small><?= date("d/m/Y H:i", strtotime($rep['ngay'])); ?></small>
            </div>
          <?php endwhile; $rep_stmt->close(); ?>
        </div>
      <?php endwhile; ?>
    <?php else: ?>
      <p>Chưa có đánh giá nào cho sản phẩm này.</p>
    <?php endif; ?>
  </section>
</main>

<footer>
  <p>© 2024 MOANE. Crafted with care.</p>
</footer>

</body>
</html>
