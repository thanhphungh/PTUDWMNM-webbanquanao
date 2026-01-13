<?php
// ❌ KHÔNG session_start() ở đây
// File này CHỈ dùng để lấy thông báo

require_once 'db.php';

$notifications = [];
$notification_count = 0;

if (!isset($_SESSION['user'])) {
    return;
}

$uid = (int)$_SESSION['user']['id'];

// Lấy thông báo của user
$stmt = $pdo->prepare("
    SELECT id, title, is_read, created_at
    FROM notifications
    WHERE user_id = :uid
    ORDER BY is_read ASC, created_at DESC
    LIMIT 10
");
$stmt->execute(['uid' => $uid]);
$notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Đếm chưa đọc
foreach ($notifications as $n) {
    if ((int)$n['is_read'] === 0) {
        $notification_count++;
    }
}
