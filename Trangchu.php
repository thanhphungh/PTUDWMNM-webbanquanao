<?php
session_start(); 
require 'db.php'; 

$conn = new mysqli("localhost", "root", "", "moane_db");
if ($conn->connect_error) { die("Kết nối thất bại: " . $conn->connect_error); } 

include 'notifications.php';

// Lấy sản phẩm nổi bật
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

// ✅ Xử lý thêm sản phẩm vào giỏ hàng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    $product_id = intval($_POST['product_id']);
    if (isset($_SESSION['user'])) {
        $user_id = $_SESSION['user']['id'];
        $check = $conn->prepare("SELECT * FROM giohang WHERE user_id = ? AND sanpham_id = ?");
        $check->bind_param("ii", $user_id, $product_id);
        $check->execute();
        if ($check->get_result()->num_rows > 0) {
            $update = $conn->prepare("UPDATE giohang SET soluong = soluong + 1 WHERE user_id = ? AND sanpham_id = ?");
            $update->bind_param("ii", $user_id, $product_id);
            $update->execute();
        } else {
            $insert = $conn->prepare("INSERT INTO giohang (user_id, sanpham_id, soluong) VALUES (?, ?, 1)");
            $insert->bind_param("ii", $user_id, $product_id);
            $insert->execute();
        }
    } else {
        if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
        $_SESSION['cart'][] = $product_id;
    }
    header("Location: Trangchu.php");
    exit;
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>MOANE - Thời trang phong cách</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<?php include 'header.php'; ?>


<!-- HERO -->
<section class="hero">
  <div class="hero-text">
    <h1>Nâng tầm phong cách của bạn với MOANE</h1>
    <p>Khám phá những bộ sưu tập độc quyền được thiết kế riêng cho phong cách thời trang của bạn. Thiết kế mới mẻ, chất lượng cao đáp ứng sự đa dạng về kiểu dáng và đời sống.</p>
    <div class="hero-cta">
      <a href="Sanpham.php" class="btn-primary">Khám phá ngay</a>
    </div>
  </div>
  <div class="section full-width-image">
    <img src="images/cuahang.jpg" alt="Ảnh cửa hàng">
  </div>
</section>

<!-- DANH MỤC -->
<section class="categories">
  <h2>DANH MỤC</h2>
  <div class="grid-3">
    <a href="Nam.php" class="card">Men's Style</a>
    <a href="Nu.php" class="card">Women's Style</a>
    <a href="Kid.php" class="card">Kids Style</a>
  </div>
</section>

<!-- LỰA CHỌN NỔI BẬT -->
<section class="featured">
  <h2>Lựa chọn nổi bật</h2>
  <div class="product-grid">
    <?php foreach ($featured as $item): ?>
      <div class="product-card">
        <img src="<?= htmlspecialchars($item['image_url']) ?>" alt="<?= htmlspecialchars($item['name']) ?>">
        <h3><?= htmlspecialchars($item['name']) ?></h3>
        <p class="price"><?= number_format($item['gia'], 0, ',', '.') ?>đ</p>
        <p>Lượt mua: <?= $item['total_buy'] ?> lượt</p>
        <div class="product-actions">
  
</div>
      </div>
    <?php endforeach; ?>
  </div>
</section>

<footer>
  <p>© 2024 MOANE. Crafted with care.</p>
</footer>

<script>
document.querySelectorAll('.notification-link').forEach(link => {
  link.addEventListener('click', function(e) {
    e.preventDefault();
    const li = this.closest('li');
    const tb_id = li.getAttribute('data-id');
    const url = this.getAttribute('href');

    fetch('mark_read.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'tb_id=' + tb_id
    }).then(() => {
      li.classList.remove('unread');
      li.classList.add('read');

      // Đưa thông báo đã đọc xuống cuối danh sách
      const ul = li.parentNode;
      ul.appendChild(li);

      // Cập nhật badge số lượng
      let badge = document.querySelector('.notification-count');
      if (badge) {
let text = badge.textContent.trim();
let count = text.includes('+') ? 100 : parseInt(text);

        if (count > 1) {
          badge.textContent = count - 1;
        } else {
          badge.remove();
        }
      }

      window.location.href = url;
    });
  });
});
</script>

</body>
</html>
