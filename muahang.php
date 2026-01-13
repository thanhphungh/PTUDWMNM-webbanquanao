<?php
session_start();
$conn = new mysqli("localhost", "root", "", "moane_db");
if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['selected'])) {
    $selected = $_POST['selected'];

    if (!isset($_SESSION['user'])) {
        $_SESSION['message'] = "Bạn cần đăng nhập để mua hàng!";
        header("Location: login.php");
        exit;
    }

    $user_id = $_SESSION['user']['id'];

    // Lấy thông tin user từ profile (dùng cột address)
    $result = $conn->query("SELECT address, sdt, default_payment_method FROM users WHERE id = $user_id");
    $user = $result->fetch_assoc();

    // Kiểm tra địa chỉ và số điện thoại
    if (empty($user['address']) || empty($user['sdt'])) {
        $_SESSION['message'] = "Vui lòng cập nhật địa chỉ và số điện thoại trong profile trước khi mua hàng!";
        header("Location: profile.php");
        exit;
    }

    $tong_tien = 0;
    $sanpham_data = [];

    // Tính tổng tiền và lưu thông tin sản phẩm với số lượng
    foreach ($selected as $product_id) {
        $soluong = intval($_POST['quantities'][$product_id] ?? 1);

        $stmt = $conn->prepare("SELECT gia, soluong FROM sanpham WHERE id = ?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();
        $result = $stmt->get_result()->fetch_assoc();

        $gia = $result['gia'];
        $ton_kho = $result['soluong'];

        // Kiểm tra tồn kho
        if ($soluong > $ton_kho) {
            $_SESSION['message'] = "Sản phẩm ID $product_id không đủ số lượng trong kho!";
            header("Location: giohang.php");
            exit;
        }

        $tong_tien += $gia * $soluong;
        $sanpham_data[] = ['id' => $product_id, 'gia' => $gia, 'soluong' => $soluong];
    }

    // Lấy phương thức thanh toán từ form, mặc định là từ profile
    $payment_method = $_POST['payment_method'] ?? $user['default_payment_method'];

    // Nếu khác với profile thì cập nhật lại profile
    if ($payment_method !== $user['default_payment_method']) {
        $stmt = $conn->prepare("UPDATE users SET default_payment_method = ? WHERE id = ?");
        $stmt->bind_param("si", $payment_method, $user_id);
        $stmt->execute();
    }

    // Tạo đơn hàng
    $stmt = $conn->prepare("INSERT INTO donhang (user_id, tong_tien, trang_thai, payment_method, ngay_dat) 
                            VALUES (?, ?, 'Chờ xác nhận', ?, NOW())");
    $stmt->bind_param("ids", $user_id, $tong_tien, $payment_method);
    $stmt->execute();
    $donhang_id = $stmt->insert_id;

    // Thêm chi tiết đơn hàng và trừ tồn kho
    foreach ($sanpham_data as $sp) {
        // Thêm chi tiết đơn hàng
        $stmt = $conn->prepare("INSERT INTO chitiet_donhang (donhang_id, sanpham_id, soluong, gia) 
                                VALUES (?, ?, ?, ?)");
        $stmt->bind_param("iiid", $donhang_id, $sp['id'], $sp['soluong'], $sp['gia']);
        $stmt->execute();

        // Trừ tồn kho
        $stmt = $conn->prepare("UPDATE sanpham SET soluong = soluong - ? WHERE id = ?");
        $stmt->bind_param("ii", $sp['soluong'], $sp['id']);
        $stmt->execute();
    }

    // Xóa giỏ hàng sau khi mua
    $stmt = $conn->prepare("DELETE FROM giohang WHERE user_id = ?");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();

    $_SESSION['message'] = "Đơn hàng đã được tạo thành công!";
    header("Location: orders.php");
    exit;
} else {
    $_SESSION['message'] = "Không có sản phẩm nào được chọn!";
    header("Location: giohang.php");
    exit;
}
?>
