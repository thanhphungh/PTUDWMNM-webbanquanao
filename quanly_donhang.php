<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// ====== Thêm đơn hàng ======
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'them') {
    $trangthai = $_POST['trang_thai'] ?? 'Chờ xác nhận';

    $stmt = $pdo->prepare("
        INSERT INTO donhang (user_id, tong_tien, trang_thai, ngay_dat)
        VALUES (:uid, :tong, :trangthai, NOW())
    ");
    $stmt->execute([
        'uid'       => $_POST['user_id'],
        'tong'      => $_POST['tong_tien'],
        'trangthai' => $trangthai,
    ]);
    header("Location: quanly_donhang.php");
    exit;
}

// ====== Sửa đơn hàng ======
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'sua') {
    // Cập nhật trạng thái đơn hàng
    $stmt = $pdo->prepare("UPDATE donhang SET trang_thai = :trangthai WHERE id = :id");
    $stmt->execute([
        'trangthai' => $_POST['trang_thai'],
        'id'        => $_POST['id'],
    ]);

    // Lấy user_id của đơn hàng vừa sửa
    $stmt = $pdo->prepare("SELECT user_id FROM donhang WHERE id = :id");
    $stmt->execute(['id' => $_POST['id']]);
    $order = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($order) {
        $user_id    = $order['user_id'];
        $order_id   = $_POST['id'];
        $new_status = $_POST['trang_thai'];

        // Nội dung thông báo rõ ràng theo trạng thái
        switch ($new_status) {
            case 'Hoàn tất':
                $title = "Đơn hàng #$order_id đã hoàn tất";
                break;
            case 'Đã hủy':
                $title = "Đơn hàng #$order_id đã bị hủy";
                break;
            default:
                $title = "Đơn hàng #$order_id đã được cập nhật: $new_status";
                break;
        }
        $content = "Trạng thái đơn hàng của bạn đã chuyển sang: $new_status";

        // Thêm vào bảng notifications
        $stmt = $pdo->prepare("
            INSERT INTO notifications (user_id, title, content, created_at)
            VALUES (:uid, :title, :content, NOW())
        ");
        $stmt->execute([
            'uid'     => $user_id,
            'title'   => $title,
            'content' => $content,
        ]);
        $notification_id = $pdo->lastInsertId();

        // Thêm vào bảng thong_bao_nguoi_dung
        $stmt2 = $pdo->prepare("
            INSERT INTO notifications (id, user_id)
            VALUES (:id, :uid)
        ");
        $stmt2->execute([
            'id' => $notification_id,
            'uid'   => $user_id,
        ]);
    }

    header("Location: quanly_donhang.php");
    exit;
}

// ====== Lấy dữ liệu danh sách đơn hàng ======
$keyword = $_GET['keyword'] ?? '';
$sql = "
    SELECT d.*, u.name AS customer_name
    FROM donhang d
    JOIN users u ON d.user_id = u.id
    WHERE u.name LIKE :keyword
    ORDER BY d.ngay_dat DESC
";
$stmt = $pdo->prepare($sql);
$stmt->execute(['keyword' => "%$keyword%"]);
$result = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ====== Nếu đang sửa ======
$editDonhang = null;
if (isset($_GET['sua'])) {
    $stmt = $pdo->prepare("SELECT * FROM donhang WHERE id = :id");
    $stmt->execute(['id' => $_GET['sua']]);
    $editDonhang = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Quản lý đơn hàng</title>
  <link rel="stylesheet" href="admin.css">
</head>
<body>

<?php include 'header_quanly.php'; ?>


<h1>Quản lý đơn hàng</h1>

<!-- Nút thêm đơn hàng -->
<div class="crud-buttons" style="margin: 16px 0;">
  <a href="quanly_donhang.php?them=1"><button class="btn-add">Thêm đơn hàng</button></a>
</div>

<!-- Form thêm -->
<?php if (isset($_GET['them'])) { ?>
<div class="admin-container" style="margin: 16px 0;">
  <h2>Thêm đơn hàng</h2>
  <form method="post">
    <input type="hidden" name="action" value="them">
    <input name="user_id" type="number" placeholder="ID khách hàng" required>
    <input name="tong_tien" type="number" placeholder="Tổng tiền" required>
    <select name="trang_thai" required>
      <option value="Chờ xác nhận">Chờ xác nhận</option>
      <option value="Đang xử lý">Đang xử lý</option>
      <option value="Đang giao">Đang giao</option>
      <option value="Đa giao">Đã giao</option>
      <option value="Hoàn tất">Hoàn tất</option>
      <option value="Đã hủy">Đã hủy</option>
    </select>
    <button type="submit" class="btn-add">Thêm</button>
  </form>
</div>
<?php } ?>

<!-- Form sửa -->
<?php if ($editDonhang) { ?>
<div class="admin-container" style="margin: 16px 0;">
  <h2>Sửa đơn hàng #<?= htmlspecialchars($editDonhang['id']) ?></h2>
  <form method="post">
    <input type="hidden" name="action" value="sua">
    <input type="hidden" name="id" value="<?= htmlspecialchars($editDonhang['id']) ?>">
    <select name="trang_thai" required>
      <option value="Chờ xác nhận" <?= $editDonhang['trang_thai']=='Chờ xác nhận'?'selected':'' ?>>Chờ xác nhận</option>
      <option value="Đang xử lý" <?= $editDonhang['trang_thai']=='Đang xử lý'?'selected':'' ?>>Đang xử lý</option>
      <option value="Đang giao" <?= $editDonhang['trang_thai']=='Đang giao'?'selected':'' ?>>Đang giao</option>
      <option value="Đã giao" <?= $editDonhang['trang_thai']=='Đã giao'?'selected':'' ?>>Đã giao</option>
      <option value="Hoàn tất" <?= $editDonhang['trang_thai']=='Hoàn tất'?'selected':'' ?>>Hoàn tất</option>
      <option value="Đã hủy" <?= $editDonhang['trang_thai']=='Đã hủy'?'selected':'' ?>>Đã hủy</option>
    </select>
    <button type="submit" class="btn-edit">Cập nhật</button>
  </form>
</div>
<?php } ?>

<!-- Thanh tìm kiếm -->
<div class="search-bar" style="margin: 16px 0;">
  <form method="get">
    <input type="text" name="keyword" placeholder="Tìm theo tên khách hàng..." value="<?= htmlspecialchars($keyword) ?>">
    <button type="submit">Tìm kiếm</button>
  </form>
</div>

<table>
  <tr>
    <th>ID</th>
    <th>Khách hàng</th>
    <th>Ngày đặt</th>
    <th>Tổng tiền</th>
    <th>Trạng thái</th>
    <th>Phương thức thanh toán</th>
    <th>Hành động</th>
  </tr>
  
  <?php foreach ($result as $row) { ?>
  <tr>
    <td><?= htmlspecialchars($row['id']) ?></td>
    <td><?= htmlspecialchars($row['customer_name']) ?></td>
    <td><?= htmlspecialchars($row['ngay_dat']) ?></td>
    <td><?= number_format($row['tong_tien'], 0, ',', '.') ?>₫</td>
    <td><?= htmlspecialchars($row['trang_thai']) ?></td>
    <td><?= htmlspecialchars($row['payment_method']) ?></td>
    <td class="crud-buttons">
      <a href="quanly_donhang.php?sua=<?= $row['id'] ?>"><button class="btn-edit">Sửa</button></a>
      <a href="quanly_donhang.php?xoa=<?= $row['id'] ?>" onclick="return confirm('Xoá đơn hàng này?')"><button class="btn-delete">Xoá</button></a>
    </td>
  </tr>
  <?php } ?>
</table>

</body>
</html>
