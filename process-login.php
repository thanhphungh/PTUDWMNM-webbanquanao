<?php
require 'db.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
  $email = $_POST['email'];
  $password = $_POST['password'];

  $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
  $stmt->execute([$email]);
  $user = $stmt->fetch();

  if ($user && password_verify($password, $user['password'])) {
    echo "Đăng nhập thành công! Xin chào " . $user['name'];
  } else {
    echo "Sai email hoặc mật khẩu!";
  }
}
?>
