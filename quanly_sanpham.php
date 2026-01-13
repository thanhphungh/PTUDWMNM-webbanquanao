<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// Thư mục upload
$uploadDir = __DIR__ . '/uploads';
$uploadUrl = 'uploads';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

// Upload ảnh an toàn
function handleUploadImage($fieldName, $uploadDir, $uploadUrl) {
    if (!isset($_FILES[$fieldName]) || $_FILES[$fieldName]['error'] === UPLOAD_ERR_NO_FILE) return null;
    if ($_FILES[$fieldName]['error'] !== UPLOAD_ERR_OK) return null;

    $tmpName  = $_FILES[$fieldName]['tmp_name'];
    $origName = basename($_FILES[$fieldName]['name']);
    $fileSize = $_FILES[$fieldName]['size'];

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime  = finfo_file($finfo, $tmpName);
    finfo_close($finfo);

    $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
    if (!isset($allowed[$mime])) return null;
    if ($fileSize > 2 * 1024 * 1024) return null; // 2MB

    $ext = $allowed[$mime];
    $safeBase = preg_replace('/[^a-zA-Z0-9_-]/', '_', pathinfo($origName, PATHINFO_FILENAME));
    $filename = $safeBase . '_' . uniqid() . '.' . $ext;

    $destPath = rtrim($uploadDir, '/\\') . DIRECTORY_SEPARATOR . $filename;
    if (!move_uploaded_file($tmpName, $destPath)) return null;

    return rtrim($uploadUrl, '/\\') . '/' . $filename;
}

// ====== Thêm ======
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'them') {
    $imagePath = handleUploadImage('image_url', $uploadDir, $uploadUrl);

    $stmt = $pdo->prepare("
        INSERT INTO sanpham (name, gia, loai, mieuta, image_url, soluong)
        VALUES (:name, :gia, :loai, :mieuta, :image_url, :soluong)
    ");
    $stmt->execute([
        'name'      => $_POST['name'],
        'gia'       => $_POST['gia'],
        'loai'      => $_POST['loai'],
        'mieuta'    => $_POST['mieuta'],
        'image_url' => $imagePath,
        'soluong'   => (int)$_POST['soluong']
    ]);
    header("Location: quanly_sanpham.php");
    exit;
}

// ====== Sửa ======
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'sua') {
    $newImagePath   = handleUploadImage('image_url', $uploadDir, $uploadUrl);
    $finalImagePath = $newImagePath ?: ($_POST['current_image_url'] ?? null);

    $stmt = $pdo->prepare("
        UPDATE sanpham
        SET name=:name, gia=:gia, loai=:loai, mieuta=:mieuta, image_url=:image_url, soluong=:soluong
        WHERE id=:id
    ");
    $stmt->execute([
        'name'      => $_POST['name'],
        'gia'       => $_POST['gia'],
        'loai'      => $_POST['loai'],
        'mieuta'    => $_POST['mieuta'],
        'image_url' => $finalImagePath,
        'soluong'   => (int)$_POST['soluong'],
        'id'        => (int)$_POST['id']
    ]);
    header("Location: quanly_sanpham.php");
    exit;
}

// ====== Xoá ======
if (isset($_GET['xoa'])) {
    // Xoá file ảnh vật lý nếu có
    $stmt = $pdo->prepare("SELECT image_url FROM sanpham WHERE id=:id");
    $stmt->execute(['id' => (int)$_GET['xoa']]);
    $old = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($old && !empty($old['image_url'])) {
        $path = __DIR__ . '/' . $old['image_url'];
        if (is_file($path)) @unlink($path);
    }

    $stmt = $pdo->prepare("DELETE FROM sanpham WHERE id=:id");
    $stmt->execute(['id' => (int)$_GET['xoa']]);
    header("Location: quanly_sanpham.php");
    exit;
}

// ====== Lấy dữ liệu ======
$keyword = $_GET['keyword'] ?? '';
$stmt = $pdo->prepare("SELECT * FROM sanpham WHERE name LIKE :keyword ORDER BY id DESC");
$stmt->execute(['keyword' => "%$keyword%"]);
$result = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ====== Nếu đang sửa ======
$editSanpham = null;
if (isset($_GET['sua'])) {
    $stmt = $pdo->prepare("SELECT * FROM sanpham WHERE id=:id");
    $stmt->execute(['id' => (int)$_GET['sua']]);
    $editSanpham = $stmt->fetch(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Quản lý sản phẩm</title>
  <link rel="stylesheet" href="admin.css">
  <style>
    .product-img { width: 60px; height: 60px; object-fit: cover; border-radius: 6px; border: 1px solid #ddd; }
    .search-bar { margin: 16px 0; }
    table { width: 100%; border-collapse: collapse; }
    th, td { padding: 8px; border-bottom: 1px solid #eee; text-align: left; vertical-align: top; }
    .status-instock { color: green; font-weight: bold; }
    .status-outstock { color: red; font-weight: bold; }
    .crud-buttons button { margin-right: 6px; }
    .admin-container input, .admin-container select, .admin-container textarea { display:block; margin:8px 0; width: 100%; max-width: 480px; }
  </style>
</head>
<body>

<?php include 'header_quanly.php'; ?>

<h1>Quản lý sản phẩm</h1>

<div class="crud-buttons" style="margin: 16px 0;">
  <a href="quanly_sanpham.php?them=1"><button class="btn-add">Thêm sản phẩm</button></a>
</div>

<?php if (isset($_GET['them'])) { ?>
<div class="admin-container" style="margin: 16px 0;">
  <h2>Thêm sản phẩm</h2>
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="action" value="them">
    <input name="name" placeholder="Tên sản phẩm" required>
    <input name="gia" type="number" placeholder="Giá" required>
    <select name="loai" required>
      <option value="">-- Chọn loại --</option>
      <option value="Women">Nữ</option>
      <option value="Men">Nam</option>
      <option value="Kids">Trẻ em</option>
    </select>
    <textarea name="mieuta" placeholder="Miêu tả sản phẩm" rows="3" required></textarea>
    <input name="soluong" type="number" placeholder="Số lượng" min="0" required>
    <input type="file" name="image_url" accept="image/png,image/jpeg,image/webp">
    <button type="submit" class="btn-add">Thêm</button>
  </form>
</div>
<?php } ?>

<?php if ($editSanpham) { ?>
<div class="admin-container" style="margin: 16px 0;">
  <h2>Sửa sản phẩm #<?= htmlspecialchars($editSanpham['id']) ?></h2>
  <form method="post" enctype="multipart/form-data">
    <input type="hidden" name="action" value="sua">
    <input type="hidden" name="id" value="<?= (int)$editSanpham['id'] ?>">
    <input type="hidden" name="current_image_url" value="<?= htmlspecialchars($editSanpham['image_url'] ?? '') ?>">
    <input name="name" value="<?= htmlspecialchars($editSanpham['name']) ?>" required>
    <input name="gia" type="number" value="<?= htmlspecialchars($editSanpham['gia']) ?>" required>
    <select name="loai" required>
      <option value="Women" <?= ($editSanpham['loai'] ?? '')==='Women'?'selected':'' ?>>Nữ</option>
      <option value="Men"    <?= ($editSanpham['loai'] ?? '')==='Men'?'selected':'' ?>>Nam</option>
      <option value="Kids"   <?= ($editSanpham['loai'] ?? '')==='Kids'?'selected':'' ?>>Trẻ em</option>
    </select>
    <textarea name="mieuta" rows="3" required><?= htmlspecialchars($editSanpham['mieuta'] ?? '') ?></textarea>
    <input name="soluong" type="number" value="<?= htmlspecialchars((string)($editSanpham['soluong'] ?? 0)) ?>" min="0" required>
    <div style="margin:8px 0;">
      <?php if (!empty($editSanpham['image_url'])) { ?>
        <img src="<?= htmlspecialchars($editSanpham['image_url']) ?>" class="product-img" alt="Ảnh hiện tại">
      <?php } else { ?>
        <span>Chưa có ảnh</span>
      <?php } ?>
    </div>
    <label>Chọn ảnh mới (tùy chọn):</label>
    <input type="file" name="image_url" accept="image/png,image/jpeg,image/webp">
    <button type="submit" class="btn-edit">Cập nhật</button>
  </form>
</div>
<?php } ?>

<!-- Thanh tìm kiếm -->
<div class="search-bar">
  <form method="get">
    <input type="text" name="keyword" placeholder="Tìm theo tên sản phẩm..." value="<?= htmlspecialchars($keyword) ?>">
    <button type="submit">Tìm kiếm</button>
  </form>
</div>

<table>
  <tr>
    <th>ID</th>
    <th>Ảnh</th>
    <th>Tên sản phẩm</th>
    <th>Miêu tả</th>
    <th>Giá</th>
    <th>Loại</th>
    <th>Tồn kho</th>
    <th>Hành động</th>
  </tr>
  <?php foreach ($result as $row) { ?>
  <tr>
    <td><?= (int)$row['id'] ?></td>
    <td>
      <?php if (!empty($row['image_url'])) { ?>
        <img src="<?= htmlspecialchars($row['image_url']) ?>" class="product-img" alt="<?= htmlspecialchars($row['name']) ?>">
      <?php } else { ?>
        <span>Không có ảnh</span>
      <?php } ?>
    </td>
    <td><?= htmlspecialchars($row['name']) ?></td>
    <td><?= htmlspecialchars($row['mieuta'] ?? '') ?></td>
    <td><?= number_format((float)$row['gia'], 0, ',', '.') ?>₫</td>
    <td><?= htmlspecialchars($row['loai']) ?></td>
    <td>
      <?php if ((int)$row['soluong'] > 0): ?>
        <span class="status-instock">Còn hàng (<?= (int)$row['soluong'] ?>)</span>
      <?php else: ?>
        <span class="status-outstock">Hết hàng</span>
      <?php endif; ?>
    </td>
    <td class="crud-buttons">
      <a href="quanly_sanpham.php?sua=<?= (int)$row['id'] ?>"><button class="btn-edit">Sửa</button></a>
      <a href="quanly_sanpham.php?xoa=<?= (int)$row['id'] ?>" onclick="return confirm('Xoá sản phẩm này?')"><button class="btn-delete">Xoá</button></a>
    </td>
  </tr>
  <?php } ?>
</table>

</body>
</html>
