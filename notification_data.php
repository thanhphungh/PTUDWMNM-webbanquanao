<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require 'db.php'; // phải tạo biến $pdo

$notifications = [];
$notification_count = 0;

if (isset($_SESSION['user']['id'])) {
    $uid = (int)$_SESSION['user']['id'];

    // Lấy thông báo của đúng user
    $stmt = $pdo->prepare("
        SELECT 
            id,
            title,
            summary,
            is_read,
            created_at
        FROM notifications
        WHERE user_id = :uid
        ORDER BY is_read ASC, created_at DESC
    ");
    $stmt->execute(['uid' => $uid]);
    $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Đếm thông báo chưa đọc
    foreach ($notifications as $noti) {
        if ((int)$noti['is_read'] === 0) {
            $notification_count++;
        }
    }
}
