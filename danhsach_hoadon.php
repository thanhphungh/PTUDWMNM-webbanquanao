<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

$stmt = $pdo->query("
    SELECT d.id, d.ngay_dat, d.printed, u.sdt AS customer_phone
    FROM donhang d
    JOIN users u ON d.user_id = u.id
    ORDER BY d.ngay_dat DESC
");
$orders = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Danh sách hoá đơn</title>
  <link rel="stylesheet" href="admin.css">
</head>
<body>
<?php include 'header_quanly.php'; ?>

<div class="admin-container">
  <h1>Danh sách hoá đơn</h1>
  <table>
    <thead>
      <tr>
        <th>Mã hoá đơn</th>
        <th>Ngày đặt</th>
        <th>SĐT khách hàng</th>
        <th>Trạng thái in</th>
        <th>Hành động</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($orders as $o) { ?>
        <tr>
          <td>#<?= $o['id'] ?></td>
          <td><?= $o['ngay_dat'] ?></td>
          <td><?= htmlspecialchars($o['customer_phone']) ?></td>
          <td><?= $o['printed'] ? '<span class="printed">Đã in</span>' : 'Chưa in' ?></td>
          <td class="crud-buttons">
            <a href="chitiet_hoadon.php?id=<?= $o['id'] ?>" class="btn-edit">Xem chi tiết</a>
          </td>
        </tr>
      <?php } ?>
    </tbody>
  </table>
</div>
</body>
</html>
