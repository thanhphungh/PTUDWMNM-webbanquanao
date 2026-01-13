<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require 'db.php';          // PDO
include 'notifications.php';

$notify = "";

// Lấy user_id nếu đã đăng nhập
$user_id = isset($_SESSION['user']) ? $_SESSION['user']['id'] : null;

// Xử lý form liên hệ
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $fullname = trim($_POST['fullname']);
    $email    = trim($_POST['email']);
    $message  = trim($_POST['message']);

    if ($fullname && $email && $message) {
        $stmt = $pdo->prepare("
            INSERT INTO contacts (fullname, email, message, user_id, created_at)
            VALUES (:fullname, :email, :message, :user_id, NOW())
        ");

        if ($stmt->execute([
            'fullname' => $fullname,
            'email'    => $email,
            'message'  => $message,
            'user_id'  => $user_id
        ])) {
            $notify = "<div class='notify-box success'>
                Cảm ơn bạn! Chúng tôi đã nhận được liên hệ.
            </div>";
        } else {
            $notify = "<div class='notify-box error'>
                Có lỗi xảy ra, vui lòng thử lại.
            </div>";
        }
    } else {
        $notify = "<div class='notify-box error'>
            Vui lòng nhập đầy đủ thông tin.
        </div>";
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Liên hệ - MOANE</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .notification-dropdown ul li.unread a { font-weight: bold; color: #d9534f; }
    .notification-dropdown ul li.unread .time { font-style: italic; color: #888; }
  </style>
</head>
<body>

<?php include 'header.php'; ?>


<main class="contact-container">
  <div class="card">
    <h2>Liên hệ với MOANE</h2>
    <p>Nếu bạn có bất kỳ câu hỏi nào, hãy gửi thông tin cho chúng tôi.</p>

    <form action="" method="POST" class="contact-form">
      <div class="form-row">
  <div class="form-group">
    <label>Họ và tên:</label>
    <input type="text" name="fullname" required>
  </div>
  <div class="form-group">
    <label>Email:</label>
    <input type="email" name="email" required>
  </div>
</div>


      <label>Nội dung:</label>
      <textarea name="message" rows="5" required></textarea>

      <button type="submit" class="btn-primary">Gửi liên hệ</button>
    </form>

    <!-- Hiển thị thông báo -->
    <?= $notify ?>
  </div>
</main>

<footer>
  <p>© 2024 MOANE. Crafted with care.</p>
</footer>

<script>
document.querySelectorAll('.notification-link')?.forEach(link => {
  link.addEventListener('click', function(e) {
    e.preventDefault();

    const li = this.closest('li');
    if (!li) return;

    const tb_id = li.getAttribute('data-id');
    const url = this.getAttribute('href');

    fetch('mark_read.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'tb_id=' + encodeURIComponent(tb_id)
    }).then(() => {
      li.classList.remove('unread');
      li.classList.add('read');

      const ul = li.parentNode;
      ul.appendChild(li);

      const badge = document.querySelector('.notification-count');
      if (badge) {
        let count = badge.textContent.includes('+') ? 100 : parseInt(badge.textContent, 10);
        count--;
        if (count > 0) badge.textContent = count >= 100 ? '100+' : count;
        else badge.remove();
      }

      window.location.href = url;
    });
  });
});
</script>


</body>
</html>
