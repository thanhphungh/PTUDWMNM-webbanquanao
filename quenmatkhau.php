<?php
require 'db.php';
date_default_timezone_set('Asia/Ho_Chi_Minh');

$message = '';
$otp_id = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // Gửi yêu cầu
    if (isset($_POST['send_request'])) {
        $identifier = trim($_POST['identifier']);

        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ? OR sdt = ?");
        $stmt->execute([$identifier, $identifier]);
        $user = $stmt->fetch();

        if ($user) {
            $otp = rand(100000, 999999);
            $expires = time() + 300;

            $pdo->prepare("INSERT INTO reset_password (user_id, token, expires, created_at)
                           VALUES (?, ?, ?, ?)")
                ->execute([$user['id'], $otp, $expires, time()]);

            $otp_id = $pdo->lastInsertId();

            if (filter_var($identifier, FILTER_VALIDATE_EMAIL)) {
                $message = "✅ Mã OTP đã được gửi đến email.";
            } else {
                $message = "✅ Mã OTP đã được gửi đến số điện thoại.";
            }

        } else {
            $message = "❌ Không tìm thấy tài khoản!";
        }
    }

    // Gửi lại OTP
    if (isset($_POST['resend_otp'])) {
        $otp_id = $_POST['otp_id'];

        $otp = rand(100000, 999999);
        $expires = time() + 300;

        $pdo->prepare("UPDATE reset_password SET token = ?, expires = ? WHERE id = ?")
            ->execute([$otp, $expires, $otp_id]);

        $message = "✅ OTP mới đã được gửi lại.";
    }

    // Xác nhận OTP
    if (isset($_POST['otp_submit'])) {
        $otp_id = $_POST['otp_id'];
        $otp = $_POST['otp'];

        $stmt = $pdo->prepare("SELECT * FROM reset_password WHERE id = ? AND token = ?");
        $stmt->execute([$otp_id, $otp]);
        $row = $stmt->fetch();

        if ($row && $row['expires'] >= time()) {
            header("Location: reset_password.php?token=" . $row['token']);
            exit;
        } else {
            $message = "❌ Mã OTP không đúng hoặc đã hết hạn!";
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Quên mật khẩu</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>

<div class="forgot-page">
  <div class="forgot-container">
    <h2>Quên mật khẩu</h2>

    <!-- Form gửi yêu cầu -->
    <form method="post" action="">
      <input type="text" name="identifier" placeholder="Email hoặc số điện thoại" required>
      <button type="submit" name="send_request">GỬI YÊU CẦU</button>
    </form>

    <!-- Form OTP luôn hiển thị -->
    <form method="post" action="" style="margin-top:20px;">
      <input type="hidden" name="otp_id" value="<?= $otp_id ?>">

      <div class="otp-row">
        <!-- Cập nhật: thêm class otp-input -->
        <input type="text" name="otp" placeholder="Nhập mã OTP" required class="otp-input">
        <!-- Nút gửi lại OTP nhỏ hơn -->
        <button type="submit" name="resend_otp" class="resend-btn">GỬI LẠI OTP</button>
      </div>

      <button type="submit">XÁC NHẬN</button>
    </form>

    <?php if (!empty($message)): ?>
      <div class="response-message"><?= $message ?></div>
    <?php endif; ?>

    <div class="back-login">
      <a href="login.php">← Quay lại đăng nhập</a>
    </div>
  </div>
</div>

</body>
</html>
