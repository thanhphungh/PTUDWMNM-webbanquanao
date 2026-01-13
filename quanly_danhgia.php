<?php
require 'db.php';
session_start();

// Kiểm tra quyền admin
if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// Lấy danh sách đánh giá và phản hồi
$stmt = $pdo->query("
    SELECT d.id AS dg_id, d.noidung AS dg_noidung, d.sao, d.ngay, 
           u.name AS user_name, s.name AS sanpham_name,
           p.id AS phanhoi_id, p.noidung AS phanhoi_noidung, a.username AS admin_name
    FROM danhgia d
    JOIN users u ON d.user_id = u.id
    JOIN sanpham s ON d.sanpham_id = s.id
    LEFT JOIN phanhoi p ON d.id = p.danhgia_id
    LEFT JOIN admins a ON p.admin_id = a.id
    ORDER BY d.ngay DESC
");
$rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Quản lý đánh giá</title>
  <link rel="stylesheet" href="admin.css">
</head>
<body>

<?php include 'header_quanly.php'; ?>

<h2 style="text-align:center; margin:20px 0;">Quản lý đánh giá sản phẩm</h2>
<table border="1" cellpadding="8" cellspacing="0" style="margin:auto; width:90%; background:#fff;">
  <tr style="background:#000; color:#fff;">
    <th>Sản phẩm</th>
    <th>Người dùng</th>
    <th>Đánh giá</th>
    <th>Sao</th>
    <th>Phản hồi của Admin</th>
    <th>Hành động</th>
  </tr>
  <?php foreach ($rows as $r) { ?>
    <tr>
      <td><?= htmlspecialchars($r['sanpham_name']) ?></td>
      <td><?= htmlspecialchars($r['user_name']) ?></td>
      <td><?= htmlspecialchars($r['dg_noidung']) ?></td>
      <td><?= $r['sao'] ?>⭐</td>
      <td>
        <?php if ($r['phanhoi_noidung']) { ?>
          <strong><?= htmlspecialchars($r['admin_name']) ?>:</strong> <?= htmlspecialchars($r['phanhoi_noidung']) ?>
        <?php } else { ?>
          <em>Chưa phản hồi</em>
        <?php } ?>
      </td>
      <td>
        <?php if ($r['phanhoi_noidung']) { ?>
          <a href="sua_phanhoi.php?id=<?= $r['phanhoi_id'] ?>">Sửa</a> |
          <a href="xoa_phanhoi.php?id=<?= $r['phanhoi_id'] ?>" onclick="return confirm('Xóa phản hồi này?')">Xóa</a>
        <?php } else { ?>
          <a href="phanhoi_danhgia.php?id=<?= $r['dg_id'] ?>">Phản hồi</a>
        <?php } ?>
      </td>
    </tr>
  <?php } ?>
</table>

</body>
</html>
