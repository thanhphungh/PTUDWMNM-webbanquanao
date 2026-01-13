<?php
session_start();
require 'db.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// Lấy ID sản phẩm nổi bật cần sửa
if (!isset($_GET['id'])) {
    header("Location: quanly_noibat.php");
    exit;
}
$id = intval($_GET['id']);

// Lấy dữ liệu hiện tại
$stmt = $pdo->prepare("SELECT * FROM featured_products WHERE id = :id");
$stmt->execute(['id' => $id]);
$product = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$product) {
    die("Không tìm thấy sản phẩm nổi bật!");
}

// Xử lý khi submit form
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['product_name']);
    $price = floatval($_POST['price']);
    $image_url = $product['image_url']; // giữ ảnh cũ nếu không upload mới

    // Nếu có upload ảnh mới
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $target_dir = "uploads/";
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $filename = time() . "_" . basename($_FILES["image"]["name"]);
        $target_file = $target_dir . $filename;

        if (move_uploaded_file($_FILES["image"]["tmp_name"], $target_file)) {
            $image_url = $target_file;
        }
    }

    if ($name && $price) {
        $stmt = $pdo->prepare("UPDATE featured_products SET product_name = :name, price = :price, image_url = :image WHERE id = :id");
        $stmt->execute([
            'name' => $name,
            'price' => $price,
            'image' => $image_url,
            'id' => $id
        ]);
        header("Location: quanly_noibat.php");
        exit;
    } else {
        $error = "Vui lòng nhập đầy đủ thông tin!";
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Sửa sản phẩm nổi bật</title>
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
  <h1>Sửa sản phẩm nổi bật</h1>

  <?php if (!empty($error)) { ?>
    <p style="color:red;"><?= htmlspecialchars($error) ?></p>
  <?php } ?>

  <form method="POST" enctype="multipart/form-data" class="form-edit">
    <div>
      <label>Tên sản phẩm:</label><br>
      <input type="text" name="product_name" value="<?= htmlspecialchars($product['product_name']) ?>" required>
    </div>
    <div>
      <label>Giá:</label><br>
      <input type="number" step="0.01" name="price" value="<?= htmlspecialchars($product['price']) ?>" required>
    </div>
    <div>
      <label>Ảnh hiện tại:</label><br>
      <img src="<?= htmlspecialchars($product['image_url']) ?>" alt="" width="120"><br>
      <label>Chọn ảnh mới (nếu muốn thay):</label><br>
      <input type="file" name="image" accept="image/*">
    </div>
    <div style="margin-top:15px;">
      <button type="submit" class="btn-edit">✏️ Cập nhật</button>
      <a href="quanly_noibat.php" class="btn-delete">⬅ Quay lại</a>
    </div>
  </form>
</div>
</body>
</html>
