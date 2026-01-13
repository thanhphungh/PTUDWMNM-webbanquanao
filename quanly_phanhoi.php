<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// ====== Lấy dữ liệu phản hồi ======
$keyword = $_GET['keyword'] ?? '';
$stmt = $pdo->prepare("
    SELECT c.*, u.name AS user_name
    FROM contacts c
    LEFT JOIN users u ON c.user_id = u.id
    WHERE c.fullname LIKE :keyword OR c.email LIKE :keyword OR c.message LIKE :keyword
    ORDER BY c.created_at DESC
");
$stmt->execute(['keyword' => "%$keyword%"]);
$quanly_phanhoi = $stmt->fetchAll(PDO::FETCH_ASSOC);

// ====== Nếu đang phản hồi ======
$editPhanhoi = null;
if (isset($_GET['phanhoi'])) {
    $stmt = $pdo->prepare("SELECT * FROM contacts WHERE id=:id");
    $stmt->execute(['id' => (int)$_GET['phanhoi']]);
    $editPhanhoi = $stmt->fetch(PDO::FETCH_ASSOC);
}

// ====== Xử lý phản hồi ======
if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'phanhoi') {
    // Cập nhật phản hồi trong contacts
    $stmt = $pdo->prepare("
        UPDATE contacts 
        SET reply=:reply, replied_at=NOW()
        WHERE id=:id
    ");
    $stmt->execute([
        'reply' => $_POST['reply'],
        'id' => (int)$_POST['id']
    ]);

    // Tạo notification nội bộ nếu user_id khác NULL
    $stmt2 = $pdo->prepare("SELECT user_id, fullname FROM contacts WHERE id=:id");
    $stmt2->execute(['id' => (int)$_POST['id']]);
    $contact = $stmt2->fetch(PDO::FETCH_ASSOC);

    if ($contact && !empty($contact['user_id'])) {
        $stmt3 = $pdo->prepare("
            INSERT INTO notifications (user_id, title, content) 
            VALUES (:user_id, :title, :content)
        ");
        $stmt3->execute([
            'user_id' => $contact['user_id'],
            'title' => "dmin đã phản hồi liên hệ của bạn",
            'content' => "Admin đã phản hồi liên hệ của bạn: " . $_POST['reply']
        ]);
    }

    header("Location: quanly_phanhoi.php");
    exit;
}

// ====== Xoá liên hệ ======
if (isset($_GET['xoa'])) {
    $stmt = $pdo->prepare("DELETE FROM contacts WHERE id=:id");
    $stmt->execute(['id' => (int)$_GET['xoa']]);
    header("Location: quanly_phanhoi.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý phản hồi</title>
    <link rel="stylesheet" href="admin.css">
</head>
<body>

<?php include 'header_quanly.php'; ?>

<h1>Quản lý phản hồi</h1>

<!-- Form phản hồi -->
<?php if ($editPhanhoi) { ?>
<div class="admin-container">
    <h2>Phản hồi liên hệ từ <?= htmlspecialchars($editPhanhoi['fullname']) ?></h2>
    <form method="post">
        <input type="hidden" name="action" value="phanhoi">
        <input type="hidden" name="id" value="<?= (int)$editPhanhoi['id'] ?>">
        <textarea name="reply" rows="4" required><?= htmlspecialchars($editPhanhoi['reply'] ?? '') ?></textarea>
        <button type="submit" class="btn-phanhoi">Gửi phản hồi</button>
    </form>
</div>
<?php } ?>

<!-- Thanh tìm kiếm -->
<div class="search-bar">
    <form method="get">
        <input type="text" name="keyword" placeholder="Tìm theo tên, email hoặc message..." value="<?= htmlspecialchars($keyword) ?>">
        <button type="submit">Tìm kiếm</button>
    </form>
</div>

<!-- Table hiển thị -->
<table class="admin-table">
    <thead>
        <tr>
            <th>ID</th>
            <th>Họ và tên</th>
            <th>Email</th>
            <th>Message</th>
            <th>Ngày gửi</th>
            <th>Trạng thái</th>
            <th>Phản hồi</th>
            <th>Ngày trả lời</th>
            <th>Người dùng</th>
            <th>Hành động</th>
        </tr>
    </thead>
    <tbody>
    <?php foreach ($quanly_phanhoi as $ph) { ?>
        <tr>
            <td><?= (int)$ph['id'] ?></td>
            <td><?= htmlspecialchars($ph['fullname']) ?></td>
            <td><?= htmlspecialchars($ph['email']) ?></td>
            <td><?= htmlspecialchars($ph['message']) ?></td>
            <td><?= htmlspecialchars($ph['created_at']) ?></td>
            <td>
                <?= empty($ph['reply']) 
                    ? '<span class="status-unreplied">Chưa phản hồi</span>' 
                    : '<span class="status-replied">Đã phản hồi</span>' ?>
            </td>
            <td class="crud-buttons">
                <?php if (empty($ph['reply'])): ?>
                    <a href="quanly_phanhoi.php?phanhoi=<?= (int)$ph['id'] ?>"><button class="btn-phanhoi">Phản hồi</button></a>
                <?php else: ?>
                    <button class="btn-phanhoi" disabled>Đã phản hồi</button>
                <?php endif; ?>
            </td>
            <td><?= htmlspecialchars($ph['replied_at']) ?></td>
            <td><?= htmlspecialchars($ph['user_name']) ?></td>
            <td class="crud-buttons">
                <a href="quanly_phanhoi.php?xoa=<?= (int)$ph['id'] ?>" onclick="return confirm('Xoá liên hệ này?')"><button class="btn-delete">Xoá</button></a>
            </td>
        </tr>
    <?php } ?>
    </tbody>
</table>

</body>
</html>
