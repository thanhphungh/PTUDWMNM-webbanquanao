<?php
session_start();
require 'db.php';

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

$conn = new mysqli("localhost", "root", "", "moane_db");
$email = $_SESSION['user']['email'];
$stmt = $conn->prepare("SELECT * FROM contacts WHERE email=? ORDER BY created_at DESC");
$stmt->bind_param("s", $email);
$stmt->execute();
$data = $stmt->get_result();
?>
<h2>Liên hệ của tôi</h2>
<table>
  <tr><th>Ngày gửi</th><th>Nội dung</th><th>Phản hồi từ Admin</th></tr>
  <?php while($row = $data->fetch_assoc()): ?>
    <tr>
      <td><?= date("d/m/Y H:i", strtotime($row['created_at'])) ?></td>
      <td><?= nl2br(htmlspecialchars($row['message'])) ?></td>
      <td>
        <?php if ($row['reply']): ?>
          <div style="color:green;">
            <?= nl2br(htmlspecialchars($row['reply'])) ?><br>
            <em>Phản hồi lúc <?= date("d/m/Y H:i", strtotime($row['replied_at'])) ?></em>
          </div>
        <?php else: ?>
          <span style="color:red;">⏳ Admin chưa phản hồi<br>
          <small>Vui lòng chờ, chúng tôi sẽ phản hồi sớm.</small></span>
        <?php endif; ?>
      </td>
    </tr>
  <?php endwhile; ?>
</table>
