<?php
session_start();

$conn = new mysqli("localhost", "root", "", "moane_db");
if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['order_id'], $_POST['lydo'])) {
    $order_id = intval($_POST['order_id']);
    $lydo = trim($_POST['lydo']);
    $user_id = $_SESSION['user']['id'];

    // 1. Cập nhật trạng thái đơn hàng thành "Đã hủy"
    $stmt = $conn->prepare("UPDATE donhang SET trang_thai = 'Đã hủy' WHERE id = ? AND user_id = ?");
    if (!$stmt) {
        $_SESSION['message'] = "Lỗi SQL (UPDATE): " . $conn->error;
        header("Location: orders.php");
        exit;
    }
    $stmt->bind_param("ii", $order_id, $user_id);
    if (!$stmt->execute()) {
        $_SESSION['message'] = "Không thể huỷ đơn hàng!";
        header("Location: orders.php");
        exit;
    }
    $stmt->close();

    // 2. Lưu lý do huỷ vào bảng huydon
    $stmt = $conn->prepare("INSERT INTO huydon (donhang_id, lydo) VALUES (?, ?)");
    if (!$stmt) {
        $_SESSION['message'] = "Lỗi SQL (INSERT): " . $conn->error;
        header("Location: orders.php");
        exit;
    }
    $stmt->bind_param("is", $order_id, $lydo);
    $stmt->execute();
    $stmt->close();

    // 3. Lấy chi tiết đơn hàng để cộng lại số lượng tồn kho
    $stmt = $conn->prepare("SELECT sanpham_id, soluong FROM chitiet_donhang WHERE donhang_id = ?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $sp_id = (int)$row['sanpham_id'];
        $qty   = (int)$row['soluong'];

        // Cộng lại số lượng vào kho
        $update = $conn->prepare("UPDATE sanpham SET soluong = soluong + ? WHERE id = ?");
        $update->bind_param("ii", $qty, $sp_id);
        $update->execute();
        $update->close();
    }
    $stmt->close();

    // 4. Thông báo và chuyển hướng
    $_SESSION['message'] = "Đơn hàng #$order_id đã được huỷ với lý do: $lydo. Số lượng sản phẩm đã được cập nhật!";
    header("Location: orders.php?status=" . urlencode("Đã hủy"));
    exit;

} else {
    $_SESSION['message'] = "Lỗi: Thiếu dữ liệu huỷ đơn!";
    header("Location: orders.php");
    exit;
}
?>
