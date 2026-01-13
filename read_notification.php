<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user']['id'], $_GET['id'])) {
    header("Location: login.php");
    exit;
}

$uid = (int)$_SESSION['user']['id'];
$id  = (int)$_GET['id'];

// Đánh dấu đã đọc
$stmt = $pdo->prepare("
    UPDATE notifications
    SET is_read = 1, viewed_at = NOW()
    WHERE id = ? AND user_id = ?
");
$stmt->execute([$id, $uid]);

// Chuyển sang trang chi tiết
header("Location: notification_detail.php?id=" . $id);
exit;
