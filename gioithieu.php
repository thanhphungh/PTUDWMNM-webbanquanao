<?php
session_start();
require 'db.php';

$conn = new mysqli("localhost", "root", "", "moane_db"); if ($conn->connect_error) { die("Kết nối thất bại: " . $conn->connect_error); } 

include 'notifications.php';

?>
<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Giới thiệu - MOANE</title>
  <link rel="stylesheet" href="style.css">
  <style>
    .notification-dropdown ul li.unread a { font-weight: bold; color: #d9534f; }
    .notification-dropdown ul li.unread .time { font-style: italic; color: #888; }
  </style>
</head>
<body>

<?php include 'header.php'; ?>


<main class="about-container">
  <div class="card">
    <h2>Giới thiệu về MOANE</h2>
    <p>
      MOANE là thương hiệu thời trang hiện đại, mang phong cách trẻ trung – năng động – tinh tế.
      Chúng tôi mang đến cho khách hàng những sản phẩm chất lượng cao, giá cả hợp lý và trải nghiệm mua sắm tuyệt vời.
    </p>

    <h3>Sứ mệnh</h3>
    <p>Mang đến những sản phẩm thời trang chất lượng, giúp khách hàng tự tin thể hiện phong cách riêng.</p>

    <h3>Tầm nhìn</h3>
    <p>Trở thành thương hiệu thời trang hàng đầu Việt Nam, mở rộng ra thị trường quốc tế.</p>

    <h3>Giá trị cốt lõi</h3>
    <ul>
      <li>Chất lượng</li>
      <li>Uy tín</li>
      <li>Khách hàng là trung tâm</li>
      <li>Đổi mới sáng tạo</li>
    </ul>

    <h3>Câu chuyện thương hiệu</h3>
    <p>
      MOANE được thành lập với khát vọng mang đến cho giới trẻ Việt Nam những sản phẩm thời trang
      vừa hợp xu hướng toàn cầu, vừa giữ được nét riêng biệt của văn hóa Việt. Mỗi thiết kế đều
      phản ánh tinh thần tự do, sáng tạo và sự tự tin trong phong cách sống hiện đại.
    </p>

    <h3>Sản phẩm chủ lực</h3>
    <ul>
      <li>Áo thun và sơ mi phong cách tối giản</li>
      <li>Quần jeans và quần tây đa dạng kiểu dáng</li>
      <li>Đầm và váy thiết kế tinh tế</li>
      <li>Phụ kiện thời trang: túi xách, giày dép, thắt lưng</li>
    </ul>

    <h3>Cam kết dịch vụ</h3>
    <p>
      MOANE luôn đặt trải nghiệm khách hàng lên hàng đầu. Chúng tôi cam kết:
    </p>
    <ul>
      <li>Dịch vụ chăm sóc khách hàng tận tâm</li>
      <li>Chính sách đổi trả linh hoạt</li>
      <li>Giao hàng nhanh chóng, an toàn</li>
      <li>Luôn lắng nghe và cải thiện theo phản hồi của khách hàng</li>
    </ul>

    <h3>Định hướng phát triển</h3>
    <p>
      Trong tương lai, MOANE hướng đến việc mở rộng hệ thống cửa hàng trên toàn quốc,
      phát triển mạnh mẽ kênh thương mại điện tử, và hợp tác với các nhà thiết kế quốc tế
      để mang đến những bộ sưu tập độc đáo, khẳng định vị thế thương hiệu Việt trên thị trường toàn cầu.
    </p>
  </div>
</main>
<footer>
  <p>© 2024 MOANE. Crafted with care.</p>
</footer>

<script>
document.querySelectorAll('.notification-link').forEach(link => {
  link.addEventListener('click', function(e) {
    e.preventDefault();
    const li = this.closest('li');
    const tb_id = li.getAttribute('data-id');
    const url = this.getAttribute('href');

    fetch('mark_read.php', {
      method: 'POST',
      headers: {'Content-Type': 'application/x-www-form-urlencoded'},
      body: 'tb_id=' + tb_id
    }).then(() => {
      // Bỏ nổi bật và đẩy xuống cuối danh sách
      li.classList.remove('unread');
      const ul = li.parentNode;
      ul.appendChild(li);

      // Cập nhật badge số lượng
      let badge = document.querySelector('.notification-count');
      if (badge) {
        const text = badge.textContent.trim();
        let count = text.includes('+') ? 100 : parseInt(text, 10);
        count = Math.max(0, count - 1);
        if (count > 0) {
          badge.textContent = count >= 100 ? '100+' : String(count);
        } else {
          badge.remove();
        }
      }

      // Chuyển sang trang chi tiết
      window.location.href = url;
    });
  });
});
</script>
</body>
</html>
