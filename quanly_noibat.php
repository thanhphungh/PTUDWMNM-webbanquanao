<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$stmt = $pdo->query("SELECT * FROM featured_products ORDER BY created_at DESC");
$featured = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Quản lý sản phẩm nổi bật</title>
  <link rel="stylesheet" href="admin.css">
</head>
<body>
<?php include 'header_quanly.php'; ?>

<div class="admin-container">
  <h1>Quản lý sản phẩm nổi bật</h1>
  <div class="admin-buttons">
    <a href="them_noibat.php" class="btn-add">➕ Thêm sản phẩm nổi bật</a>
  </div>

  <table>
    <thead>
      <tr>
        <th>ID</th>
        <th>Tên sản phẩm</th>
        <th>Giá</th>
        <th>Ảnh</th>
        <th>Hành động</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($featured as $f) { ?>
        <tr>
          <td><?= $f['id'] ?></td>
          <td><?= htmlspecialchars($f['product_name']) ?></td>
          <td><?= number_format($f['price'], 0, ',', '.') ?>₫</td>
          <td><img src="<?= htmlspecialchars($f['image_url']) ?>" alt="" width="80"></td>
          <td class="crud-buttons">
            <a href="sua_noibat.php?id=<?= $f['id'] ?>" class="btn-edit">✏️ Sửa</a>
            <a href="xoa_noibat.php?id=<?= $f['id'] ?>" class="btn-delete" onclick="return confirm('Xoá sản phẩm này?')">🗑️ Xoá</a>
          </td>
        </tr>
      <?php } ?>
    </tbody>
  </table>
</div>
</body>
</html>
