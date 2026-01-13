<?php
session_start();
$conn = new mysqli("localhost", "root", "", "moane_db");
if ($conn->connect_error) die("Kết nối thất bại: " . $conn->connect_error);

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$user_id = intval($_SESSION['user']['id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = intval($_POST['order_id']);
    $sao      = intval($_POST['sao']);
    $noidung  = trim($_POST['noidung']);

    // Kiểm tra số sao hợp lệ
    if ($sao < 1 || $sao > 5) {
        die("<p style='color:red; text-align:center;'>Số sao không hợp lệ. Vui lòng chọn từ 1 đến 5.</p>
             <p style='text-align:center;'><a href='orders.php?status=Hoàn tất'>← Quay lại</a></p>");
    }

    // Lấy sản phẩm trong đơn hàng
    $stmt = $conn->prepare("SELECT sanpham_id FROM chitiet_donhang WHERE donhang_id = ?");
    $stmt->bind_param("i", $order_id);
    $stmt->execute();
    $result = $stmt->get_result();

    while ($row = $result->fetch_assoc()) {
        $sanpham_id = $row['sanpham_id'];

        // Kiểm tra đã đánh giá chưa
        $check = $conn->prepare("SELECT id FROM danhgia WHERE sanpham_id = ? AND user_id = ?");
        $check->bind_param("ii", $sanpham_id, $user_id);
        $check->execute();
        $already = $check->get_result()->num_rows > 0;
        $check->close();

        if (!$already) {
            $stmt2 = $conn->prepare("INSERT INTO danhgia (sanpham_id, user_id, sao, noidung, ngay) VALUES (?, ?, ?, ?, NOW())");
            $stmt2->bind_param("iiis", $sanpham_id, $user_id, $sao, $noidung);
            $stmt2->execute();
            $stmt2->close();
        }
    }
    $stmt->close();

    header("Location: orders.php?status=Hoàn tất");
    exit;
}
?>
