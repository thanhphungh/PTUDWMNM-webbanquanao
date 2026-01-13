<?php
session_start();
require 'db.php';

// Kết nối MySQLi để xử lý giỏ hàng
$conn = new mysqli("localhost", "root", "", "moane_db");
if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}
include 'notifications.php';

// ✅ Xử lý thêm sản phẩm vào giỏ hàng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['product_id'])) {
    $product_id = intval($_POST['product_id']);

    if (isset($_SESSION['user'])) {
        $user_id = $_SESSION['user']['id'];

        $check = $conn->prepare("SELECT * FROM giohang WHERE user_id = ? AND sanpham_id = ?");
        $check->bind_param("ii", $user_id, $product_id);
        $check->execute();
        $check_result = $check->get_result();

        if ($check_result->num_rows > 0) {
            $update = $conn->prepare("UPDATE giohang SET soluong = soluong + 1 WHERE user_id = ? AND sanpham_id = ?");
            $update->bind_param("ii", $user_id, $product_id);
            $update->execute();
        } else {
            $insert = $conn->prepare("INSERT INTO giohang (user_id, sanpham_id, soluong) VALUES (?, ?, 1)");
            $insert->bind_param("ii", $user_id, $product_id);
            $insert->execute();
        }
    } else {
        if (!isset($_SESSION['cart'])) {
            $_SESSION['cart'] = [];
        }
        $_SESSION['cart'][] = $product_id;
    }

    $_SESSION['message'] = "Đã thêm sản phẩm vào giỏ hàng!";
    header("Location: Kid.php");
    exit;
}

// ✅ Xử lý tìm kiếm
$keyword = "";
$condition = "loai = 'Kids'";

if (isset($_GET['search']) && !empty($_GET['search'])) {
    $keyword = $conn->real_escape_string(trim($_GET['search']));
    $condition = "loai = 'Kids' AND (name LIKE '%$keyword%' OR mieuta LIKE '%$keyword%')";
}

// Thông báo popup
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
  <title>MOANE - Thời trang Trẻ em</title>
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
  <h1>Thời trang Trẻ em</h1>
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
