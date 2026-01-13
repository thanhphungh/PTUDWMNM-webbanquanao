<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// ====== Thêm ======
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'them') {
    $stmt = $pdo->prepare("INSERT INTO users (name, email, sdt, role) VALUES (:name, :email, :sdt, :role)");
    $stmt->execute([
        'name'  => $_POST['name'],
        'email' => $_POST['email'],
        'sdt'   => $_POST['sdt'],
        'role'  => $_POST['role']
    ]);
    header("Location: quanly_taikhoan.php");
    exit;
}

// ====== Sửa ======
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'sua') {
    $stmt = $pdo->prepare("UPDATE users SET name=:name, email=:email, sdt=:sdt, role=:role WHERE id=:id");
    $stmt->execute([
        'name'  => $_POST['name'],
        'email' => $_POST['email'],
        'sdt'   => $_POST['sdt'],
        'role'  => $_POST['role'],
        'id'    => $_POST['id']
    ]);
    header("Location: quanly_taikhoan.php");
    exit;
}

// ====== Xoá ======
if (isset($_GET['xoa'])) {
    $stmt = $pdo->prepare("DELETE FROM users WHERE id=:id");
    $stmt->execute(['id' => $_GET['xoa']]);
    header("Location: quanly_taikhoan.php");
    exit;
}

// ====== Lấy dữ liệu ======
$keyword = $_GET['keyword'] ?? '';
$sql = "SELECT * FROM users WHERE name LIKE :keyword ORDER BY id DESC";
$stmt = $pdo->prepare($sql);
$stmt->execute(['keyword' => "%$keyword%"]);
$result = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Nếu đang sửa
$editUser = null;
if (isset($_GET['sua'])) {
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id=:id");
    $stmt->execute(['id' => $_GET['sua']]);
    $editUser = $stmt->fetch();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Quản lý khách hàng</title>
  <link rel="stylesheet" href="admin.css">
</head>
<body>

<?php include 'header_quanly.php'; ?>

<h1>Quản lý khách hàng</h1>

<!-- Nút hiển thị form thêm -->
<div class="crud-buttons" style="margin: 16px 0;">
  <a href="quanly_taikhoan.php?them=1"><button class="btn-add">Thêm khách hàng</button></a>
</div>

<!-- Form thêm khách hàng -->
<?php if (isset($_GET['them'])) { ?>
<div class="admin-container" style="margin: 16px 0;">
  <h2>Thêm khách hàng</h2>
  <form method="post">
    <input type="hidden" name="action" value="them">
    <input name="name" placeholder="Tên khách hàng" required>
    <input name="email" type="email" placeholder="Email" required>
    <input name="sdt" placeholder="Số điện thoại" required>
    <select name="role" required>
      <option value="">-- Chọn vai trò --</option>
      <option value="user">User</option>
      <option value="admin">Admin</option>
    </select>
    <button type="submit" class="btn-add">Thêm</button>
  </form>
</div>
<?php } ?>

<!-- Form sửa khách hàng -->
<?php if ($editUser) { ?>
<div class="admin-container" style="margin: 16px 0;">
  <h2>Sửa khách hàng #<?= htmlspecialchars($editUser['id']) ?></h2>
  <form method="post">
    <input type="hidden" name="action" value="sua">
    <input type="hidden" name="id" value="<?= $editUser['id'] ?>">
    <input name="name" value="<?= htmlspecialchars($editUser['name']) ?>" required>
    <input name="email" type="email" value="<?= htmlspecialchars($editUser['email']) ?>" required>
    <input name="sdt" value="<?= htmlspecialchars($editUser['sdt']) ?>" required>
    <select name="role" required>
      <option value="user" <?= $editUser['role']=='user'?'selected':'' ?>>User</option>
      <option value="admin" <?= $editUser['role']=='admin'?'selected':'' ?>>Admin</option>
    </select>
    <button type="submit" class="btn-edit">Cập nhật</button>
  </form>
</div>
<?php } ?>


<!-- Thanh tìm kiếm -->
<div class="search-bar">
  <form method="get">
    <input type="text" name="keyword" placeholder="Tìm theo tên khách hàng..." value="<?= htmlspecialchars($keyword) ?>">
    <button type="submit">Tìm kiếm</button>
  </form>
</div>

<table>
  <tr><th>ID</th><th>Tên khách hàng</th><th>Email</th><th>Số điện thoại</th><th>Hành động</th></tr>
  <?php foreach ($result as $row) { ?>
  <tr>
    <td><?= $row['id'] ?></td>
    <td><?= htmlspecialchars($row['name']) ?></td>
    <td><?= htmlspecialchars($row['email']) ?></td>
    <td><?= htmlspecialchars($row['sdt'] ?? 'Chưa có') ?></td>
    <td class="crud-buttons">
      <a href="quanly_taikhoan.php?sua=<?= $row['id'] ?>"><button class="btn-edit">Sửa</button></a>
      <a href="quanly_taikhoan.php?xoa=<?= $row['id'] ?>" onclick="return confirm('Xoá tài khoản này?')"><button class="btn-delete">Xoá</button></a>
    </td>
  </tr>
  <?php } ?>
</table>

</body>
</html>
