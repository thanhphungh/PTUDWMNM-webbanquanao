<?php
session_start();
$conn = new mysqli("localhost", "root", "", "moane_db");
if ($conn->connect_error) die("Kết nối thất bại: " . $conn->connect_error);

$order_id = intval($_GET['order_id']);
$user_id = $_SESSION['user']['id'] ?? 0;

// Kiểm tra đơn hàng thuộc về user
$stmt = $conn->prepare("SELECT id FROM donhang WHERE id = ? AND user_id = ?");
$stmt->bind_param("ii", $order_id, $user_id);
$stmt->execute();
$check = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$check) {
    echo "<p style='color:red; text-align:center;'>Bạn không có quyền đánh giá đơn hàng này.</p>";
    echo "<p style='text-align:center;'><a href='orders.php' class='btn-back'>← Quay lại đơn hàng</a></p>";
    exit;
}

// Lấy sản phẩm từ đơn hàng
$stmt = $conn->prepare("SELECT sp.id, sp.name, sp.image_url, sp.gia, sp.mieuta 
                        FROM chitiet_donhang cd 
                        JOIN sanpham sp ON cd.sanpham_id = sp.id 
                        WHERE cd.donhang_id = ? LIMIT 1");
$stmt->bind_param("i", $order_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
$stmt->close();

if (!$product) {
    echo "<p style='color:red; text-align:center;'>Không tìm thấy sản phẩm trong đơn hàng!</p>";
    echo "<p style='text-align:center;'><a href='orders.php' class='btn-back'>← Quay lại đơn hàng</a></p>";
    exit;
}

// Kiểm tra người dùng đã đánh giá sản phẩm này chưa
$stmt = $conn->prepare("SELECT id FROM danhgia WHERE sanpham_id = ? AND user_id = ?");
$stmt->bind_param("ii", $product['id'], $user_id);
$stmt->execute();
$reviewed = $stmt->get_result()->num_rows > 0;
$stmt->close();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Đánh giá sản phẩm</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="review-form-container">
  <div style="text-align:left; margin-bottom:10px;">
    <a href="orders.php" class="btn-back">← Quay lại đơn hàng</a>
  </div>

  <h2>Đánh giá sản phẩm</h2>
  <div class="product-info">
    <img src="<?= htmlspecialchars($product['image_url']) ?>" alt="<?= htmlspecialchars($product['name']) ?>" style="max-width:200px; display:block; margin:0 auto;">
    <h3><?= htmlspecialchars($product['name']) ?></h3>
    <p>Giá: <strong><?= number_format($product['gia'], 0, ',', '.') ?> đ</strong></p>
    <p>Mô tả: <?= nl2br(htmlspecialchars($product['mieuta'])) ?></p>
  </div>

  <?php if ($reviewed): ?>
    <p style="color:gray; text-align:center;">Bạn đã đánh giá sản phẩm này rồi. Không thể đánh giá lại.</p>
  <?php else: ?>
    <form method="post" action="luu_danhgia.php" class="review-form">
      <input type="hidden" name="sanpham_id" value="<?= $product['id'] ?>">
      <input type="hidden" name="order_id" value="<?= $order_id ?>">

      <label for="rating">Số sao:</label>
      <div class="star-rating">
        <input type="hidden" name="sao" id="rating-value" value="0">
        <span data-value="1">★</span>
        <span data-value="2">★</span>
        <span data-value="3">★</span>
        <span data-value="4">★</span>
        <span data-value="5">★</span>
      </div>

      <label for="comment">Nhận xét:</label>
      <textarea name="noidung" id="comment" rows="4" placeholder="Viết nhận xét của bạn..." required style="resize:none;"></textarea>

      <button type="submit" class="btn-submit">Gửi đánh giá</button>
    </form>
  <?php endif; ?>
</div>

<script>
function initStarRating(container) {
  const stars = container.querySelectorAll("span");
  const input = container.querySelector("input");

  stars.forEach(star => {
    star.addEventListener("mouseover", () => {
      let v = star.dataset.value;
      stars.forEach(s => s.classList.toggle("active", s.dataset.value <= v));
    });

    star.addEventListener("click", () => {
      let v = star.dataset.value;
      input.value = v;
      stars.forEach(s => s.classList.toggle("selected", s.dataset.value <= v));
    });
  });

  container.addEventListener("mouseleave", () => {
    let selected = input.value;
    stars.forEach(s => {
      s.classList.remove("active");
      s.classList.toggle("selected", s.dataset.value <= selected);
    });
  });
}

document.querySelectorAll(".star-rating").forEach(initStarRating);
</script>

</body>
</html>
