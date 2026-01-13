<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user']) || $_SESSION['user']['role'] !== 'admin') {
    header("Location: login.php");
    exit;
}

// Lấy id liên hệ
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
if ($id <= 0) {
    exit('Liên hệ không hợp lệ');
}

// Lấy thông tin liên hệ
$stmt = $pdo->prepare("SELECT * FROM contacts WHERE id = ?");
$stmt->execute([$id]);
$contact = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$contact) {
    exit('Không tìm thấy liên hệ');
}

// Xử lý phản hồi
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $reply = trim($_POST['reply']);

    if ($reply !== '') {

        // 1️⃣ Cập nhật phản hồi vào contacts
        $stmt = $pdo->prepare("
            UPDATE contacts 
            SET reply = ?, replied_at = NOW()
            WHERE id = ?
        ");
        $stmt->execute([$reply, $id]);

        // 2️⃣ Gửi email cho khách
        if (!empty($contact['email'])) {
            $to = $contact['email'];
            $subject = "Phản hồi từ MOANE";
            $headers = "From: no-reply@moane.com\r\n";
            $headers .= "Content-Type: text/plain; charset=UTF-8";
            mail($to, $subject, $reply, $headers);
        }

        // 3️⃣ 🔔 TẠO THÔNG BÁO CHO USER (QUAN TRỌNG NHẤT)
        if (!empty($contact['user_id'])) {
            $title = "Admin đã phản hồi liên hệ của bạn";
            $summary = mb_substr($reply, 0, 100);

            $stmt = $pdo->prepare("
                INSERT INTO notifications 
                (user_id, title, summary, content, is_read, created_at)
                VALUES (?, ?, ?, ?, 0, NOW())
            ");
            $stmt->execute([
                $contact['user_id'],
                $title,
                $summary,
                $reply
            ]);
        }

        header("Location: admin_contacts.php");
        exit;
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Trả lời liên hệ</title>
</head>
<body>

<h2>Trả lời liên hệ</h2>

<p><strong>Họ tên:</strong> <?= htmlspecialchars($contact['fullname']) ?></p>
<p><strong>Email:</strong> <?= htmlspecialchars($contact['email']) ?></p>
<p><strong>Nội dung khách gửi:</strong><br>
<?= nl2br(htmlspecialchars($contact['message'])) ?></p>

<form method="POST">
    <label>Phản hồi:</label><br>
    <textarea name="reply" rows="6" cols="60" required></textarea><br><br>
    <button type="submit">Gửi phản hồi</button>
</form>

</body>
</html>
