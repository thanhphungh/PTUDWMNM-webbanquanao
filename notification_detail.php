<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user']['id'])) {
    header("Location: login.php");
    exit;
}

$uid = (int)$_SESSION['user']['id'];
$id  = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    http_response_code(404);
    echo "Không tìm thấy thông báo.";
    exit;
}

// 🔔 LẤY THÔNG BÁO CỦA ĐÚNG USER
$stmt = $pdo->prepare("
    SELECT 
        id,
        title,
        content,
        created_at,
        is_read
    FROM notifications
    WHERE id = :id AND user_id = :uid
");
$stmt->execute([
    'id'  => $id,
    'uid' => $uid
]);

$notification = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$notification) {
    http_response_code(403);
    echo "Thông báo không tồn tại hoặc bạn không có quyền xem.";
    exit;
}

// ✅ ĐÁNH DẤU ĐÃ ĐỌC (NẾU CHƯA)
if ((int)$notification['is_read'] === 0) {
    $update = $pdo->prepare("
        UPDATE notifications
        SET is_read = 1, viewed_at = NOW()
        WHERE id = :id AND user_id = :uid
    ");
    $update->execute([
        'id'  => $id,
        'uid' => $uid
    ]);
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Chi tiết thông báo</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .notification-detail {
        max-width: 700px;
        margin: 40px auto;
        background: #fff;
        padding: 20px;
        border-radius: 10px;
        box-shadow: 0 4px 12px rgba(0,0,0,0.1);
    }
    .notification-detail h1 {
        font-size: 22px;
        margin-bottom: 12px;
        color: #333;
    }
    .notification-detail p {
        font-size: 15px;
        color: #555;
        margin-bottom: 10px;
        line-height: 1.6;
    }
    .notification-detail .time {
        font-size: 13px;
        color: #888;
        margin-top: 8px;
        display: block;
    }
    .back-btn {
        display: inline-block;
        margin-top: 16px;
        font-size: 14px;
        color: #333;
        text-decoration: none;
        padding: 6px 12px;
        border: 1px solid #ccc;
        border-radius: 6px;
        background: #f9f9f9;
    }
    .back-btn:hover {
        background: #eee;
    }
  </style>
</head>
<body>

  <div class="notification-detail">
    <h1><?= htmlspecialchars($notification['title']) ?></h1>

    <?php if (!empty($notification['content'])): ?>
      <p><?= nl2br(htmlspecialchars($notification['content'])) ?></p>
    <?php endif; ?>

    <span class="time">
        Ngày tạo: <?= date("d/m/Y H:i", strtotime($notification['created_at'])) ?>
    </span>

    <a href="notifications.php" class="back-btn">← Quay lại</a>
  </div>

</body>
</html>
