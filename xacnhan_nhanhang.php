<?php
session_start();
$conn = new mysqli("localhost", "root", "", "moane_db");
if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'])) {
    $order_id = intval($_POST['order_id']);
    $user_id  = intval($_SESSION['user']['id']);

    // Cập nhật trạng thái đơn hàng thành Hoàn tất
    $stmt = $conn->prepare("UPDATE donhang SET trang_thai = 'Hoàn tất' WHERE id = ? AND user_id = ?");
    $stmt->bind_param("ii", $order_id, $user_id);
    $stmt->execute();
    $stmt->close();

    // Thêm thông báo cho khách hàng
    $title   = "Đơn hàng #$order_id đã hoàn tất";
    $content = "Bạn đã xác nhận đã nhận hàng. Cảm ơn bạn đã mua sắm tại MOANE!";

    // Insert vào bảng notifications
    $stmt = $conn->prepare("INSERT INTO notifications (user_id, title, content, created_at) VALUES (?, ?, ?, NOW())");
    $stmt->bind_param("iss", $user_id, $title, $content);
    $stmt->execute();
    $notification_id = $stmt->insert_id;
    $stmt->close();

    // Insert vào bảng thong_bao_nguoi_dung
    $stmt = $conn->prepare("INSERT INTO thong_bao_nguoi_dung (tb_id, user_id, da_doc, ngay_xem, order_id) VALUES (?, ?, 0, NULL, ?)");
    $stmt->bind_param("iii", $notification_id, $user_id, $order_id);
    $stmt->execute();
    $stmt->close();

    header("Location: orders.php?status=Hoàn tất");
    exit;
}
?>
