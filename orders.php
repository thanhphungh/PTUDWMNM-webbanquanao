<?php
session_start();
$conn = new mysqli("localhost", "root", "", "moane_db");
if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user_id = intval($_SESSION['user']['id']);
$filter = $_GET['status'] ?? 'Tất cả';

$status_map = [
    'Tất cả' => '',
    'Chờ xác nhận' => 'Chờ xác nhận',
    'Đang xử lý' => 'Đang xử lý',
    'Đang giao' => 'Đang giao',
    'Hoàn tất' => 'Hoàn tất',
    'Đã hủy' => 'Đã hủy'
];

$where = '';
if ($filter !== 'Tất cả' && isset($status_map[$filter])) {
    $where = "AND trang_thai = '" . $conn->real_escape_string($status_map[$filter]) . "'";
}

$result = $conn->query("SELECT * FROM donhang WHERE user_id = $user_id $where ORDER BY ngay_dat DESC");

$orders = [];
while ($row = $result->fetch_assoc()) {
    $order_id = $row['id'];
    $details = [];

    $stmt = $conn->prepare("SELECT sanpham.name, sanpham.image_url, sanpham.phan_loai, sanpham.gia_goc, chitiet_donhang.soluong, chitiet_donhang.gia 
                            FROM chitiet_donhang 
                            JOIN sanpham ON chitiet_donhang.sanpham_id = sanpham.id 
                            WHERE chitiet_donhang.donhang_id = ?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $detail_result = $stmt->get_result();

    while ($detail = $detail_result->fetch_assoc()) {
        $details[] = $detail;
    }
    $stmt->close();

    $row['details'] = $details;
    $orders[] = $row;
}
foreach ($orders as &$order) {
    $order_id = $order['id'];
    $reviews = [];

    $stmt = $conn->prepare("
        SELECT dg.sanpham_id, dg.sao, dg.noidung, dg.ngay, sp.name
        FROM danhgia dg
        JOIN sanpham sp ON dg.sanpham_id = sp.id
        WHERE dg.user_id = ? AND dg.sanpham_id IN (
            SELECT sanpham_id FROM chitiet_donhang WHERE donhang_id = ?
        )
    ");
    $stmt->bind_param("ii", $user_id, $order_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($rv = $result->fetch_assoc()) {
        $reviews[] = $rv;
    }
    $stmt->close();

    $order['reviews'] = $reviews;
}

?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Đơn hàng của bạn</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'header.php'; ?>


<div class="orders-container">
  <h1>Đơn hàng của bạn</h1>

  <div class="order-tabs">
    <?php foreach ($status_map as $label => $value): ?>
      <a href="orders.php?status=<?= urlencode($label) ?>" class="tab-link <?= ($filter === $label) ? 'active' : '' ?>">
        <?= htmlspecialchars($label) ?>
      </a>
    <?php endforeach; ?>
  </div>

  <?php foreach ($orders as $order) {
    $status_class = match($order['trang_thai']) {
      'Chờ xác nhận' => 'processing',
      'Đang xử lý' => 'confirmed',
      'Đang giao' => 'shipping',
      'Hoàn tất' => 'completed',
      'Đã hủy' => 'cancelled',
      default => '',
    };
  ?>
    <div class="order-card" data-id="<?= $order['id'] ?>" data-order='<?= json_encode($order, JSON_UNESCAPED_UNICODE) ?>'>
      <div class="order-header">
        <span class="shop-name">MOANE</span>
        <span class="order-status <?= $status_class ?>"><?= htmlspecialchars($order['trang_thai']) ?></span>
      </div>

      <?php foreach ($order['details'] as $item) { ?>
        <div class="order-item">
          <img src="<?= htmlspecialchars($item['image_url']) ?>" alt="<?= htmlspecialchars($item['name']) ?>" class="item-img">
          <div class="item-info">
            <p class="item-name"><?= htmlspecialchars($item['name']) ?></p>
            <p class="item-type">Phân loại: <?= htmlspecialchars($item['phan_loai'] ?? 'Không rõ') ?></p>
            <p class="item-qty">x<?= intval($item['soluong']) ?></p>
            <p class="item-price">
              <span class="original-price"><?= number_format(($item['gia_goc'] ?? $item['gia']), 0, ',', '.') ?>₫</span>
              <span class="discount-price"><?= number_format($item['gia'], 0, ',', '.') ?>₫</span>
            </p>
          </div>
        </div>
      <?php } ?>

      <div class="order-footer">
        <p class="total-price">
          <strong>Thành tiền:</strong> <?= number_format($order['tong_tien'], 0, ',', '.') ?>₫
        </p>
        <p class="payment-method">
          <strong>Phương thức thanh toán:</strong> <?= htmlspecialchars($order['payment_method']); ?>
        </p>

        <?php if (in_array($order['trang_thai'], ['Chờ xác nhận', 'Đang xử lý'])) { ?>
          <button type="button" class="btn-cancel" onclick="openCancelModal(<?= intval($order['id']) ?>)">Huỷ đơn</button>
        <?php } ?>

<?php if ($order['trang_thai'] === 'Đã giao') { ?>
  <form method="post" action="xacnhan_nhanhang.php">
    <input type="hidden" name="order_id" value="<?= intval($order['id']) ?>">
    <button type="submit" class="btn-secondary">Đã nhận</button>
  </form>
<?php } ?>


      </div>
      <?php if ($order['trang_thai'] === 'Hoàn tất'): ?>
  <?php if (!empty($order['reviews'])): ?>
    <div class="review-display">
      <h4>Đánh giá của bạn:</h4>
      <?php foreach ($order['reviews'] as $rv): ?>
        <div class="review-item">
          <strong><?= htmlspecialchars($rv['name']) ?></strong><br>
          <span class="stars"><?= str_repeat('★', $rv['sao']) . str_repeat('☆', 5 - $rv['sao']) ?></span><br>
          <em><?= htmlspecialchars($rv['noidung']) ?></em><br>
          <small>Gửi lúc: <?= date("d/m/Y H:i", strtotime($rv['ngay'])) ?></small>
        </div>
      <?php endforeach; ?>
    </div>
  <?php else: ?>
    <div class="review-form-container">
      <form method="post" action="luu_danhgia.php" class="review-form">
        <input type="hidden" name="order_id" value="<?= intval($order['id']) ?>">

        <label>Số sao:</label>
        <div class="star-rating">
          <input type="hidden" name="sao" id="rating-value-<?= $order['id'] ?>" value="0">
          <span data-value="1">★</span>
          <span data-value="2">★</span>
          <span data-value="3">★</span>
          <span data-value="4">★</span>
          <span data-value="5">★</span>
        </div>

        <label>Nhận xét:</label>
        <textarea name="noidung" rows="3" placeholder="Viết nhận xét..." required></textarea>

        <button type="submit" class="btn-review">Gửi đánh giá</button>
      </form>
    </div>
  <?php endif; ?>
<?php endif; ?>
    </div>
  <?php } ?>
</div>
<!-- Modal huỷ đơn -->
<div id="cancelModal" class="modal" style="display:none;">
  <div class="modal-content">
    <span class="close" onclick="closeCancelModal()">&times;</span>
    <h2>Huỷ đơn hàng</h2>
    <div id="orderDetails"></div>
    <form method="post" action="xacnhanhuy.php">
      <input type="hidden" name="order_id" id="cancelOrderId">
      <label for="lydo">Chọn lý do huỷ:</label>
      <select name="lydo" id="lydo" required>
        <option value="">--Chọn lý do--</option>
        <option value="Đổi ý">Đổi ý</option>
        <option value="Giao hàng lâu">Giao hàng lâu</option>
        <option value="Tìm giá rẻ hơn">Tìm giá rẻ hơn</option>
        <option value="Chọn nhầm phương thức thanh toán">Chọn nhầm phương thức thanh toán</option>
        <option value="Khác">Khác</option>
      </select>
      <button type="submit" class="btn-cancel">Xác nhận huỷ</button>
    </form>
  </div>
</div>
<script>
  function openCancelModal(orderId) {
    document.getElementById('cancelOrderId').value = orderId;
    document.getElementById('cancelModal').style.display = 'block';
  }
  function closeCancelModal() {
    document.getElementById('cancelModal').style.display = 'none';
  }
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
