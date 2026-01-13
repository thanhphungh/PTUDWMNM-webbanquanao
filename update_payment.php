<?php
session_start();
$conn = new mysqli("localhost", "root", "", "moane_db");
if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_SESSION['user'])) {
    $order_id = intval($_POST['order_id']);
    $payment_method = $_POST['payment_method'];
    $user_id = $_SESSION['user']['id'];

    $stmt = $conn->prepare("UPDATE donhang SET payment_method=? WHERE id=? AND user_id=?");
    $stmt->bind_param("sii", $payment_method, $order_id, $user_id);
    if ($stmt->execute()) {
        $_SESSION['message'] = "Phương thức thanh toán đã được cập nhật!";
    } else {
        $_SESSION['message'] = "Có lỗi xảy ra khi cập nhật.";
    }
    header("Location: orders.php");
    exit;
}
?>
