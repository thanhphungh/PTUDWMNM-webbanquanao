<?php
session_start();
$conn = new mysqli("localhost", "root", "", "moane_db");
if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}

// Xử lý xoá sản phẩm khỏi giỏ hàng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_id'])) {
    $delete_id = intval($_POST['delete_id']);

    if (isset($_SESSION['user'])) {
        $user_id = $_SESSION['user']['id'];

        // Lấy số lượng sản phẩm trong giỏ
        $stmt = $conn->prepare("SELECT soluong FROM giohang WHERE user_id = ? AND sanpham_id = ?");
        $stmt->bind_param("ii", $user_id, $delete_id);
        $stmt->execute();
        $row = $stmt->get_result()->fetch_assoc();
        $stmt->close();

        if ($row) {
            $qty = $row['soluong'];

            // Cộng lại số lượng vào kho
            $update = $conn->prepare("UPDATE sanpham SET soluong = soluong + ? WHERE id = ?");
            $update->bind_param("ii", $qty, $delete_id);
            $update->execute();
            $update->close();

            // Xóa khỏi giỏ
            $delete = $conn->prepare("DELETE FROM giohang WHERE user_id = ? AND sanpham_id = ?");
            $delete->bind_param("ii", $user_id, $delete_id);
            $delete->execute();
            $delete->close();
        }
    } else {
        // Nếu chưa đăng nhập, giỏ hàng lưu trong session
        if (isset($_SESSION['cart'])) {
            $_SESSION['cart'] = array_filter($_SESSION['cart'], function($id) use ($delete_id) {
                return $id != $delete_id;
            });
        }
    }

    $_SESSION['message'] = "Đã xoá sản phẩm khỏi giỏ hàng và cập nhật số lượng tồn kho!";
    header("Location: giohang.php");
    exit;
}

$cart_items = [];
$message = $_SESSION['message'] ?? '';
unset($_SESSION['message']);

// Lấy giỏ hàng
if (isset($_SESSION['user'])) {
    $user_id = $_SESSION['user']['id'];
    $sql = "SELECT sanpham.*, giohang.soluong 
            FROM giohang 
            JOIN sanpham ON giohang.sanpham_id = sanpham.id 
            WHERE giohang.user_id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $cart_items[] = $row;
    }
} else {
    if (!empty($_SESSION["cart"])) {
        $ids = implode(",", array_map('intval', $_SESSION["cart"]));
        if (!empty($ids)) {
            $result = $conn->query("SELECT * FROM sanpham WHERE id IN ($ids)");
            while ($row = $result->fetch_assoc()) {
                $row["soluong"] = 1;
                $cart_items[] = $row;
            }
        }
    }
}

// Lấy phương thức thanh toán mặc định từ profile
$selected_payment = 'Cash';
if (isset($_SESSION['user'])) {
    $user_id = intval($_SESSION['user']['id']);
    $result = $conn->query("SELECT address, default_payment_method FROM users WHERE id = $user_id");
    if ($result && $row = $result->fetch_assoc()) {
        $selected_payment = $row['default_payment_method'] ?? 'Cash';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Giỏ hàng của bạn</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <?php if (!empty($message)) { ?>
    <div class="popup-message"><?php echo $message; ?></div>
  <?php } ?>

  <?php include 'header.php'; ?>


  <main>
    <h1>Giỏ hàng của bạn</h1>
    <?php if (empty($cart_items)) { ?>
      <p>Giỏ hàng trống.</p>
    <?php } else { ?>
      <form method="post" action="muahang.php">
        <div class="cart-container">
          <div class="cart-header">
            <input type="checkbox" onclick="toggleAll(this)"> Chọn tất cả
          </div>
          <?php foreach ($cart_items as $item) { ?>
            <div class="cart-item">
              <input type="checkbox" name="selected[]" value="<?php echo $item["id"]; ?>" checked>
              <img src="<?php echo $item["image_url"]; ?>" alt="<?php echo $item["name"]; ?>">
              <div class="cart-info">
                <div class="cart-info-left">
                  <h3><?php echo $item["name"]; ?></h3>
                  <p class="price"><?php echo number_format($item["gia"], 0, ',', '.'); ?> đ</p>
                  <div class="quantity-control">
                    <button type="button" onclick="changeQty(this, -1)">-</button>
                    <input type="number" name="quantities[<?php echo $item["id"]; ?>]" value="<?php echo $item["soluong"]; ?>" min="1">
                    <button type="button" onclick="changeQty(this, 1)">+</button>
                  </div>
                </div>
                <div class="cart-info-right">
                  <!-- Nút Xóa dùng formaction để không ảnh hưởng form mua hàng -->
                  <button type="submit" name="delete_id" value="<?php echo $item["id"]; ?>"
                          formaction="giohang.php" class="btn-delete"
                          onclick="return confirm('Xóa sản phẩm này?');">
                    Xóa
                  </button>
                </div>
              </div>
            </div>
          <?php } ?>
          <div class="cart-summary">
            <p>Tổng cộng: <span id="total">0</span> đ</p>
            <select name="payment_method" id="payment_method" required>
              <option value="Cash" <?= $selected_payment=='Cash'?'selected':'' ?>>Tiền mặt</option>
              <option value="CreditCard" <?= $selected_payment=='CreditCard'?'selected':'' ?>>Thẻ tín dụng</option>
              <option value="BankTransfer" <?= $selected_payment=='BankTransfer'?'selected':'' ?>>Chuyển khoản ngân hàng</option>
              <option value="Momo" <?= $selected_payment=='Momo'?'selected':'' ?>>Momo</option>
              <option value="ZaloPay" <?= $selected_payment=='ZaloPay'?'selected':'' ?>>ZaloPay</option>
            </select>
            <button type="submit" class="btn-buy">Mua Hàng</button>
          </div>
        </div>
      </form>
    <?php } ?>
  </main>

  <footer>
    <p>© 2024 MOANE. Crafted with care.</p>
  </footer>

 <script>
function toggleAll(source) {
  const checkboxes = document.querySelectorAll('input[name="selected[]"]');
  checkboxes.forEach(cb => cb.checked = source.checked);
  updateTotal();
}

function changeQty(btn, delta) {
  const input = btn.parentElement.querySelector('input[type="number"]');
  let value = parseInt(input.value) + delta;
  if (value < 1) value = 1;
  input.value = value;
  updateTotal();
}

function updateTotal() {
  let total = 0;
  document.querySelectorAll('.cart-item').forEach(item => {
    const checkbox = item.querySelector('input[type="checkbox"]');
    const priceText = item.querySelector('.price').innerText; 
    const price = parseInt(priceText.replace(/\D/g, '')); // loại bỏ ký tự không phải số
    const qty = parseInt(item.querySelector('input[type="number"]').value);
    if (checkbox.checked) {
      total += price * qty;
    }
  });
  document.getElementById('total').innerText = total.toLocaleString('vi-VN');
}

// Gắn sự kiện cho checkbox và input số lượng
document.querySelectorAll('input[type="checkbox"], input[type="number"]').forEach(el => {
  el.addEventListener('change', updateTotal);
});

// Tính tổng ngay khi load trang
window.onload = updateTotal;
</script>
</body>
</html>