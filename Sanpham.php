<?php
session_start();
require 'db.php';

// Kết nối MySQLi để xử lý giỏ hàng
$conn = new mysqli("localhost", "root", "", "moane_db");
if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
} 

include 'notifications.php';

// ✅ Xử lý thêm giỏ hàng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    $product_id = (int)$_POST['product_id'];
    $quantity = 1;

    if (isset($_SESSION['user'])) {
        $user_id = $_SESSION['user']['id'];

        $check = $conn->prepare("SELECT soluong FROM giohang WHERE user_id = ? AND sanpham_id = ?");
        $check->bind_param("ii", $user_id, $product_id);
        $check->execute();
        $result_check = $check->get_result();

        if ($result_check->num_rows > 0) {
            $update = $conn->prepare("UPDATE giohang SET soluong = soluong + ? WHERE user_id = ? AND sanpham_id = ?");
            $update->bind_param("iii", $quantity, $user_id, $product_id);
            $update->execute();
        } else {
            $insert = $conn->prepare("INSERT INTO giohang (user_id, sanpham_id, soluong) VALUES (?, ?, ?)");
            $insert->bind_param("iii", $user_id, $product_id, $quantity);
            $insert->execute();
        }

        $_SESSION['message'] = "Thêm giỏ hàng thành công!";
        header("Location: Sanpham.php");
        exit;
    } else {
        $_SESSION['message'] = "Vui lòng đăng nhập để thêm sản phẩm vào giỏ hàng!";
        header("Location: login.php");
        exit;
    }
}

// ✅ Xử lý tìm kiếm
$keyword = "";
$condition = "1=1"; // mặc định hiển thị tất cả

if (!empty($_GET['keyword'])) {
    $keyword = $conn->real_escape_string($_GET['keyword']);
    $condition = "name LIKE '%$keyword%' OR mieuta LIKE '%$keyword%'";
}

// ✅ Thông báo popup
$message = "";
if (isset($_SESSION['message'])) {
    $message = $_SESSION['message'];
    unset($_SESSION['message']);
}

// include file chung render sản phẩm
include 'product_list.php';
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>MOANE - Sản phẩm</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .notification-dropdown ul li.unread a { font-weight: bold; color: #d9534f; }
    .notification-dropdown ul li.unread .time { font-style: italic; color: #888; }
  </style>
</head>
<body>

<?php if (!empty($message)): ?>
  <div class="popup-message"><?= htmlspecialchars($message) ?></div>
<?php endif; ?>

<?php include 'header.php'; ?>


<main>
  <h1>Sản phẩm </h1>
  <?php render_products($conn, $condition); ?>
</main>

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
      // Bỏ nổi bật và đẩy xuống cuối danh sách
      li.classList.remove('unread');
      const ul = li.parentNode;
      ul.appendChild(li);

      // Cập nhật badge số lượng
      let badge = document.querySelector('.notification-count');
      if (badge) {
        const text = badge.textContent.trim();
        let count = text.includes('+') ? 100 : parseInt(text, 10);
        count = Math.max(0, count - 1);
        if (count > 0) {
          badge.textContent = count >= 100 ? '100+' : String(count);
        } else {
          badge.remove();
        }
      }

      // Chuyển sang trang chi tiết
      window.location.href = url;
    });
  });
});
</script>
</body>
</html>