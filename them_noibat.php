<?php
session_start();
require 'db.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['product_name']);
    $price = floatval($_POST['price']);

    // Xử lý upload ảnh
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $target_dir = "uploads/";
        // Tạo thư mục nếu chưa có
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $filename = time() . "_" . basename($_FILES["image"]["name"]);
        $target_file = $target_dir . $filename;

        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            $image_url = $target_file;

            // Lưu vào DB
            $stmt = $pdo->prepare("INSERT INTO featured_products (product_name, price, image_url) VALUES (:name, :price, :image)");
            $stmt->execute([
                'name' => $name,
                'price' => $price,
                'image' => $image_url
            ]);
            header("Location: quanly_noibat.php");
            exit;
        } else {
            $error = "Không thể upload ảnh!";
        }
    } else {
        $error = "Vui lòng chọn ảnh!";
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Thêm sản phẩm nổi bật</title>
  <link rel="stylesheet" href="admin.css">
</head>
<body>
<header class="navbar">
  <div class="nav-left"><a href="Trangchu.php" class="nav-link">Trang chủ</a></div>
  <div class="nav-center">
    <nav class="nav-menu">
      <a href="quanly_sanpham.php" class="nav-link">Quản lý sản phẩm</a>
      <a href="quanly_donhang.php" class="nav-link">Quản lý đơn hàng</a>
      <a href="quanly_taikhoan.php" class="nav-link">Quản lý khách hàng</a>
      <a href="danhsach_hoadon.php" class="nav-link">Danh sách hoá đơn</a>
    </nav>
  </div>
  <div class="nav-right"><a href="logout.php" class="nav-link logout">Đăng xuất</a></div>
</header>

<div class="admin-container">
  <h1>Thêm sản phẩm nổi bật</h1>

  <?php if (!empty($error)) { ?>
    <p style="color:red;"><?= htmlspecialchars($error) ?></p>
  <?php } ?>

  <form method="POST" enctype="multipart/form-data" class="form-add">
    <div>
      <label>Tên sản phẩm:</label><br>
      <input type="text" name="product_name" required>
    </div>
    <div>
      <label>Giá:</label><br>
      <input type="number" step="0.01" name="price" required>
    </div>
    <div>
      <label>Ảnh sản phẩm:</label><br>
      <input type="file" name="image" accept="image/*" required>
    </div>
    <div style="margin-top:15px;">
      <button type="submit" class="btn-add">➕ Thêm</button>
      <a href="quanly_noibat.php" class="btn-delete">⬅ Quay lại</a>
    </div>
  </form>
</div>
</body>
</html>
