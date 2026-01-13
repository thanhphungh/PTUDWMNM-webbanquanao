<?php
session_start();
require 'db.php';

// Kiểm tra quyền admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// Xử lý thêm thông báo
if (isset($_POST['add'])) {
    $title   = trim($_POST['title']);
    $content = trim($_POST['content']);
    $user_id = (int)$_POST['user_id']; // 0 = broadcast

    if ($user_id === 0) {
        // Broadcast: user_id = NULL trong notifications
        $stmt = $pdo->prepare("
          INSERT INTO notifications (user_id, title, content, created_at) 
          VALUES (NULL, ?, ?, NOW())
        ");
        $stmt->execute([$title, $content]);
        $notification_id = $pdo->lastInsertId();

        // Insert cho tất cả user
        $users = $pdo->query("SELECT id FROM users")->fetchAll(PDO::FETCH_ASSOC);
        foreach ($users as $u) {
            $stmt2 = $pdo->prepare("
              INSERT INTO thong_bao_nguoi_dung (tb_id, user_id, da_doc, ngay_xem) 
              VALUES (?, ?, 0, NULL)
            ");
            $stmt2->execute([$notification_id, $u['id']]);
        }
    } else {
        // Thông báo riêng cho user cụ thể
        $stmt = $pdo->prepare("
          INSERT INTO notifications (user_id, title, content, created_at) 
          VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$user_id, $title, $content]);
        $notification_id = $pdo->lastInsertId();

        $stmt2 = $pdo->prepare("
          INSERT INTO thong_bao_nguoi_dung (tb_id, user_id, da_doc, ngay_xem) 
          VALUES (?, ?, 0, NULL)
        ");
        $stmt2->execute([$notification_id, $user_id]);
    }

    header("Location: manage_notifications.php");
    exit;
}

// Xử lý xóa thông báo
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];

    // Xóa trong bảng thong_bao_nguoi_dung trước
    $stmt = $pdo->prepare("DELETE FROM thong_bao_nguoi_dung WHERE tb_id = ?");
    $stmt->execute([$id]);

    // Xóa trong bảng notifications
    $stmt = $pdo->prepare("DELETE FROM notifications WHERE id = ?");
    $stmt->execute([$id]);

    $pdo->prepare("DELETE FROM notification_details WHERE notification_id = ?")->execute([$id]);

    header("Location: manage_notifications.php");
    exit;
}

// Xử lý sửa thông báo
if (isset($_POST['edit'])) {
    $id      = (int)$_POST['id'];
    $title   = trim($_POST['title']);
    $content = trim($_POST['content']);

    $stmt = $pdo->prepare("UPDATE notifications SET title = ?, content = ? WHERE id = ?");
    $stmt->execute([$title, $content, $id]);

    header("Location: manage_notifications.php");
    exit;
}

// Lấy danh sách thông báo
$stmt = $pdo->query("SELECT * FROM notifications ORDER BY created_at DESC");
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Quản lý thông báo</title>
  <link rel="stylesheet" href="admin.css">
  <style>
    table { width: 100%; border-collapse: collapse; margin-top: 20px; }
    th, td { border: 1px solid #ccc; padding: 8px; text-align: left; }
    th { background: #f2f2f2; }
    .btn-delete { color: red; text-decoration: none; }
    .btn-delete:hover { text-decoration: underline; }
    form.inline { display:inline-block; margin:0; }
  </style>
</head>
<body>
<header class="navbar">
  <div class="nav-left"><a href="Trangchu.php" class="nav-link">Trang chủ</a></div>
  <div class="nav-center">
    <nav class="nav-menu">
      <a href="quanly_donhang.php" class="nav-link">Đơn hàng</a>
      <a href="quanly_sanpham.php" class="nav-link">Sản phẩm</a>
      <a href="quanly_taikhoan.php" class="nav-link">Khách hàng</a>
      <a href="danhsach_hoadon.php" class="nav-link">Danh sách hóa đơn</a>
      <a href="quanly_noibat.php" class="nav-link">Quản lý nổi bật</a>
      <a href="quanly_danhgia.php" class="nav-link">Quản lý đánh giá</a>
      <a href="manage_notifications.php" class="nav-link">Quản lý thông báo</a>
    </nav>
  </div>
  <div class="nav-right"><a href="logout.php" class="nav-link logout">Đăng xuất</a></div>
</header>

<div class="container">
  <h1>Quản lý thông báo</h1>

  <!-- Form thêm thông báo -->
  <form method="POST">
    <h3>Thêm thông báo mới</h3>
    <input type="text" name="title" placeholder="Tiêu đề" required>
    <textarea name="content" placeholder="Nội dung" required></textarea>
    <input type="number" name="user_id" placeholder="User ID (0 = tất cả)">
    <button type="submit" name="add">Thêm</button>
  </form>

  <!-- Danh sách thông báo -->
  <table>
    <tr>
      <th>ID</th>
      <th>User ID</th>
      <th>Tiêu đề</th>
      <th>Nội dung</th>
      <th>Ngày tạo</th>
      <th>Hành động</th>
    </tr>
    <?php foreach ($notifications as $noti) { ?>
      <tr>
        <td><?= $noti['id'] ?></td>
        <td><?= $noti['user_id'] ?></td>
        <td><?= htmlspecialchars($noti['title']) ?></td>
        <td><?= htmlspecialchars($noti['content']) ?></td>
        <td><?= $noti['created_at'] ?></td>
        <td>
          <!-- Form sửa -->
          <form method="POST" class="inline">
            <input type="hidden" name="id" value="<?= $noti['id'] ?>">
            <input type="text" name="title" value="<?= htmlspecialchars($noti['title']) ?>">
            <textarea name="content"><?= htmlspecialchars($noti['content']) ?></textarea>
            <button type="submit" name="edit">Sửa</button>
          </form>
          <!-- Nút xóa -->
          <a href="manage_notifications.php?delete=<?= $noti['id'] ?>" class="btn-delete" onclick="return confirm('Xóa thông báo này?')">Xóa</a>
        </td>
      </tr>
    <?php } ?>
  </table>
</div>
</body>
</html>
