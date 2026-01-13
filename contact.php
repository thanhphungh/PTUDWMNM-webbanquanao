<?php
session_start();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $fullname = trim($_POST['fullname']);
    $email    = trim($_POST['email']);
    $message  = trim($_POST['message']);

    // 👉 LẤY user_id NẾU ĐÃ ĐĂNG NHẬP
    $user_id = isset($_SESSION['user']['id']) ? (int)$_SESSION['user']['id'] : NULL;

    $stmt = $pdo->prepare("
        INSERT INTO contacts 
        (fullname, email, message, user_id, created_at)
        VALUES (?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$fullname, $email, $message, $user_id]);

    header("Location: contact.php?success=1");
    exit;
}
?>
