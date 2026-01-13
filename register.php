<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $name     = $_POST['name'];
  $email    = $_POST['email'];
  $password = $_POST['password'];
  $confirm  = $_POST['confirm_password'];
  $phone    = $_POST['phone'];
  $address  = $_POST['address'];

  if ($password !== $confirm) {
    echo "<script>alert('Mật khẩu không khớp');</script>";
    return;
  }

  $hashed = password_hash($password, PASSWORD_DEFAULT);

  $stmt = $pdo->prepare("INSERT INTO users (name, email, password, sdt, address, created_at) VALUES (?, ?, ?, ?, ?, UNIX_TIMESTAMP())");
  $stmt->execute([$name, $email, $hashed, $phone, $address]);

  header('Location: login.php');
  exit;
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Đăng ký - MOANE</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <main class="auth-form">
  <h2>Đăng ký</h2>
  <form method="post" action="register.php">
    <input type="text" name="name" placeholder="Tên tài khoản" required>
    <input type="password" name="password" placeholder="Mật khẩu" required>
    <input type="password" name="confirm_password" placeholder="Nhập lại mật khẩu" required>
    <input type="tel" name="phone" placeholder="Số điện thoại" required>
    <input type="email" name="email" placeholder="Email" required>
    <input type="text" name="address" placeholder="Địa chỉ" required>
    <button type="submit">ĐĂNG KÝ</button>
  </form>

  <div class="divider">HOẶC</div>

  <div class="social-login">
    <div class="g-signin2" data-onsuccess="onSignIn"></div>
  </div>

  <p class="register-link">Đã có tài khoản? <a href="login.php">Đăng nhập</a></p>
</main>

  <script>
    function onSignIn(googleUser) {
      const profile = googleUser.getBasicProfile();
      const id_token = googleUser.getAuthResponse().id_token;

      console.log("Tên:", profile.getName());
      console.log("Email:", profile.getEmail());
      console.log("Ảnh:", profile.getImageUrl());

      // Gửi token lên server để tạo tài khoản (nếu có backend)
    }
  </script>
</body>
</html>
