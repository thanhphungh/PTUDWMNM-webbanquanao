<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once 'db.php';
require_once 'notifications.php';
?>

<header>
  <nav class="navbar">
    <div class="logo">MOANE</div>

    <ul class="nav-links">
      <li><a href="Trangchu.php">Trang chủ</a></li>
      <li><a href="Sanpham.php">Sản phẩm</a></li>
      <li><a href="Nam.php">Nam</a></li>
      <li><a href="Nu.php">Nữ</a></li>
      <li><a href="Kid.php">Trẻ em</a></li>
      <li><a href="gioithieu.php">Giới thiệu</a></li>
      <li><a href="lienhe.php">Liên hệ</a></li>
    </ul>

    <div class="nav-actions">
      <form method="GET" action="Sanpham.php" class="search-box">
        <input type="text" name="keyword" placeholder="Search...">
      </form>

      <!-- Giỏ hàng -->
      <a href="giohang.php" class="cart-menu-icon">
        <img src="images/cart-icon.png" alt="Giỏ hàng">
      </a>

      <!-- Thông báo -->
      <?php if (isset($_SESSION['user'])): ?>
        <div class="notification-wrapper">
          <a href="#" class="notification-icon">
            <img src="images/bell.png" alt="Thông báo">
            <?php if (!empty($notification_count)): ?>
              <span class="notification-count">
                <?= $notification_count > 100 ? '100+' : $notification_count ?>
              </span>
            <?php endif; ?>
          </a>

          <div class="notification-dropdown">
            <h4>Thông báo</h4>

            <?php if (empty($notifications)): ?>
              <p>Không có thông báo nào</p>
            <?php else: ?>
              <ul>
                <?php foreach ($notifications as $noti): ?>
                  <li class="<?= ((int)$noti['is_read'] === 1) ? 'read' : 'unread' ?>"
                      data-id="<?= (int)$noti['id'] ?>">

                    <a href="notification_detail.php?id=<?= (int)$noti['id'] ?>"
                       class="notification-link">
                      <?= htmlspecialchars($noti['title']) ?>
                    </a>

                    <span class="time">
                      <?= date("d/m/Y H:i", strtotime($noti['created_at'])) ?>
                    </span>
                  </li>
                <?php endforeach; ?>
              </ul>
            <?php endif; ?>
          </div>
        </div>
      <?php endif; ?>

      <!-- User -->
      <?php if (isset($_SESSION['user'])): ?>
        <div class="user-menu-wrapper">
          <a href="#" class="user-icon">
            <img src="images/user-icon.png" alt="User">
          </a>
          <div class="user-dropdown">
            <span class="welcome-user">
              Xin chào, <?= htmlspecialchars($_SESSION['user']['name']) ?>
            </span>
            <a href="profile.php">Tài khoản</a>
            <a href="orders.php">Đơn mua</a>
            <a href="giohang.php">Giỏ hàng</a>

            <?php if ($_SESSION['user']['role'] === 'admin'): ?>
              <a href="admin.php">Trang Admin</a>
            <?php endif; ?>

            <a href="logout.php">Đăng xuất</a>
          </div>
        </div>
      <?php else: ?>
        <a href="register.php">Đăng ký</a>
        <a href="login.php" class="btn-outline">Đăng nhập</a>
      <?php endif; ?>

    </div>
  </nav>
</header>

<script>
document.querySelectorAll('.notification-link').forEach(link => {
  link.addEventListener('click', function (e) {
    e.preventDefault();

    const li = this.closest('li');
    if (!li) return;

    const tb_id = li.dataset.id;
    const url = this.href;

    fetch('mark_read.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'tb_id=' + encodeURIComponent(tb_id)
    }).then(() => {
      li.classList.remove('unread');
      li.classList.add('read');

      const badge = document.querySelector('.notification-count');
      if (badge) {
        let count = badge.textContent.includes('+') ? 100 : parseInt(badge.textContent);
        count--;
        if (count > 0) badge.textContent = count >= 100 ? '100+' : count;
        else badge.remove();
      }

      window.location.href = url;
    });
  });
});
</script>
