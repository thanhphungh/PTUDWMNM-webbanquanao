<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>MOANE - Thời trang phong cách</title>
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
        <li><a href="gioithieu.php">Giới thiệu</a></li>
        <li><a href="lienhe.php">Liên hệ</a></li>
      </ul>

      <div class="nav-actions">

        <!-- FORM TÌM KIẾM -->
        <form method="GET" action="Sanpham.php" class="search-box">
            <input type="text" name="keyword" placeholder="Search...">
        </form>

        <a href="giohang.php" class="cart-menu-icon">
          <img src="images/cart-icon.png" alt="Giỏ hàng">
        </a>

        <?php if (isset($_SESSION['user'])) { ?>
          <div class="user-menu-wrapper">
            <a href="#" class="user-icon">
              <img src="images/user-icon.png" alt="User">
            </a>
            <div class="user-dropdown">
              <span class="welcome-user">Xin chào, <?php echo htmlspecialchars($_SESSION['user']['name']); ?></span>
              <a href="profile.php">Tài khoản</a>
              <a href="orders.php">Đơn mua</a>
              <a href="giohang.php">Giỏ hàng</a>
              <?php if ($_SESSION['user']['role'] === 'admin') { ?>
                <a href="quanly_sanpham.php">Trang Admin</a>
              <?php } ?>
              <a href="logout.php">Đăng xuất</a>
            </div>
          </div>
        <?php } else { ?>
          <a href="register.php">Đăng ký</a>
          <a href="login.php" class="btn-outline">Đăng nhập</a>
        <?php } ?>
      </div>
    </nav>
  </header>

  <section class="hero">
    <div class="hero-text">
      <h1>Nâng tầm phong cách của bạn với MOANE</h1>
      <p>Khám phá những bộ sưu tập độc quyền được thiết kế riêng cho phong cách thời trang của bạn. Thiết kế mới mẻ, chất lượng cao đáp ứng sự đa dạng về kiểu dáng và đời sống.</p>
      <div class="hero-cta">
        <a href="Sanpham.php" class="btn-primary">Khám phá ngay</a>
        <a href="Sanpham.php" class="btn-link">Xem bộ sưu tập</a>
      </div>
    </div>
    <div class="section full-width-image">
        <img src="images/cuahang.jpg" alt="Ảnh cửa hàng">
    </div>


  </section>

  <section class="categories">
  <h2>DANH MỤC</h2>
  <div class="grid-3">
    <a href="Nam.php" class="card">Men's Style</a>
    <a href="Nu.php" class="card">Women's Style</a>
    <a href="Kid.php" class="card">Kids Style</a>
  </div>
</section>


  <?php
require 'db.php';
$sql = "
    SELECT s.id, s.name, s.gia, s.image_url, COUNT(cd.sanpham_id) AS total_buy
    FROM chitiet_donhang cd
    JOIN sanpham s ON cd.sanpham_id = s.id
    GROUP BY s.id, s.name, s.gia, s.image_url
    ORDER BY total_buy DESC
    LIMIT 4
";
$stmt = $pdo->query($sql);
$featured = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<section class="featured">
  <h2>Lựa chọn nổi bật</h2>
  <div class="grid-4">
    <?php foreach ($featured as $item) { ?>
      <div class="product-card">
        <img src="<?= htmlspecialchars($item['image_url']) ?>" alt="<?= htmlspecialchars($item['name']) ?>">
        <p><?= htmlspecialchars($item['name']) ?> - <?= number_format($item['gia'], 0, ',', '.') ?>₫</p>
        <p>Lượt mua: <?= $item['total_buy'] ?> lượt</p>
      </div>
    <?php } ?>
  </div>
</section>

  <footer>
    <p>© 2024 MOANE. Crafted with care.</p>
  </footer>
</body>
</html>
