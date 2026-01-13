<?php
session_start();
$conn = new mysqli("localhost", "root", "", "moane_db");
if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}

$user_id = $_SESSION['user']['id'];

// Lấy dữ liệu từ form
$email   = $_POST['email'];
$name    = $_POST['name'];
$sdt     = $_POST['sdt'];
$address = $_POST['address'];
$default_payment_method = $_POST['default_payment_method'];

// Xử lý upload avatar nếu có
$avatar = $_SESSION['user']['avatar']; // giữ avatar cũ
if (!empty($_FILES['avatar']['name'])) {
    $target_dir = "uploads/";
    if (!is_dir($target_dir)) {
        mkdir($target_dir, 0777, true);
    }
    $target_file = $target_dir . basename($_FILES["avatar"]["name"]);
    if (move_uploaded_file($_FILES["avatar"]["tmp_name"], $target_file)) {
        $avatar = $target_file;
    }
}

// Cập nhật vào bảng users
$stmt = $conn->prepare("UPDATE users 
                        SET email=?, name=?, sdt=?, address=?, default_payment_method=?, avatar=? 
                        WHERE id=?");
$stmt->bind_param("ssssssi", $email, $name, $sdt, $address, $default_payment_method, $avatar, $user_id);

if ($stmt->execute()) {
    $_SESSION['message'] = "Cập nhật thông tin thành công!";
    // Cập nhật lại session user để hiển thị ngay
    $_SESSION['user']['name'] = $name;
    $_SESSION['user']['email'] = $email;
    $_SESSION['user']['sdt'] = $sdt;
    $_SESSION['user']['address'] = $address;
    $_SESSION['user']['default_payment_method'] = $default_payment_method;
    $_SESSION['user']['avatar'] = $avatar;
} else {
    $_SESSION['message'] = "Có lỗi xảy ra khi cập nhật!";
}

header("Location: profile.php");
exit;
?>
