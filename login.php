<?php
session_start();
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $identifier = $_POST['identifier'];
  $password = $_POST['password'];

  $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? OR name = ?");
  $stmt->execute([$identifier, $identifier]);
  $user = $stmt->fetch();

  if ($user && password_verify($password, $user['password'])) {
    $_SESSION['user'] = [
      'id'    => $user['id'],
      'name'  => $user['name'],
      'role'  => $user['role']  
    ];

    if ($user['role'] === 'admin') {
      header('Location: admin.php');
    } else {
      header('Location: Trangchu.php');
    }
    exit;
  } else {
    $error_message = "Sai tên tài khoản, email hoặc mật khẩu!";
  }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Đăng nhập - MOANE</title>
  <link rel="stylesheet" href="style.css">
</head>
<body>
  <main class="login-container">
    <h2>Đăng nhập</h2>

    <?php if (isset($error_message)): ?>
      <p style="color: red;"><?php echo $error_message; ?></p>
    <?php endif; ?>

    <form class="login-form" method="post" action="login.php">
      <input type="text" name="identifier" placeholder="Email hoặc tên tài khoản" required>
      <input type="password" name="password" placeholder="Mật khẩu" required>
      <button type="submit">ĐĂNG NHẬP</button>
      <a href="quenmatkhau.php" class="forgot">Quên mật khẩu</a>
    </form>

    <div class="divider">HOẶC</div>

    <div class="social-login">
      <a href="google-login.php" class="google-login-button">Đăng nhập bằng Google</a>
    </div>

    <p class="register-link">Bạn mới biết đến MOANE? <a href="register.php">Đăng ký</a></p>
  </main>
</body>
</html>
