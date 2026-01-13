<?php
$conn = new mysqli("localhost", "root", "", "moane_db");
if ($conn->connect_error) {
    die("Kết nối thất bại: " . $conn->connect_error);
}

// Truy vấn doanh thu theo tháng (chỉ đơn hoàn tất)
$sql = "
  SELECT 
    DATE_FORMAT(ngay_dat, '%Y-%m') AS thang,
    SUM(tong_tien) AS doanh_thu
  FROM donhang
  WHERE trang_thai = 'Hoàn tất'
  GROUP BY thang
  ORDER BY thang ASC
";

$result = $conn->query($sql);

// Chuẩn bị dữ liệu cho biểu đồ
$labels = [];
$data = [];
while ($row = $result->fetch_assoc()) {
    $labels[] = $row['thang'];
    $data[] = $row['doanh_thu'];
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
  <meta charset="UTF-8">
  <title>Thống kê doanh thu</title>
  <link rel="stylesheet" href="admin.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
  <style>
    .stats-container {
      max-width: 900px;
      margin: 40px auto;
      background: #fff;
      padding: 30px;
      border-radius: 8px;
      box-shadow: 0 4px 10px rgba(0,0,0,0.1);
      text-align: center;
    }
    .chart-container { max-width: 800px; margin: 30px auto; }
    h1 { color: #2c3e50; margin-bottom: 20px; }
  </style>
</head>
<body>
<header class="navbar">
  <div class="nav-left"><a href="Trangchu.php" class="nav-link">Trang chủ</a></div>
  <div class="nav-center">
    <nav class="nav-menu">
      <a href="quanly_donhang.php" class="nav-link">Đơn hàng</a>
      <a href="quanly_sanpham.php" class="nav-link">Sản phẩm</a>
      <a href="quanly_taikhoan.php" class="nav-link">Khách hàng</a>
      <a href="danhsach_hoadon.php" class="nav-link">Danh sách hóa đơn</a>
      <a href="quanly_noibat.php" class="nav-link">Quản lý nổi bật</a>
      <a href="quanly_danhgia.php" class="nav-link">Quản lý đánh giá</a>
      <a href="thongke.php" class="nav-link">Thống kê doanh thu</a>
    </nav>
  </div>
  <div class="nav-right"><a href="logout.php" class="nav-link logout">Đăng xuất</a></div>
</header>

<div class="stats-container">
  <h1>Thống kê doanh thu theo tháng</h1>

  <table>
    <thead>
      <tr>
        <th>Tháng</th>
        <th>Doanh thu (VNĐ)</th>
      </tr>
    </thead>
    <tbody>
      <?php foreach ($labels as $i => $thang): ?>
        <tr>
          <td><?= $thang ?></td>
          <td><?= number_format($data[$i], 0, ',', '.') ?> đ</td>
        </tr>
      <?php endforeach; ?>
    </tbody>
  </table>

  <div class="chart-container">
    <canvas id="doanhThuChart"></canvas>
  </div>
</div>

<script>
  const ctx = document.getElementById('doanhThuChart').getContext('2d');
  const doanhThuChart = new Chart(ctx, {
    type: 'bar',
    data: {
      labels: <?= json_encode($labels) ?>,
      datasets: [{
        label: 'Doanh thu (VNĐ)',
        data: <?= json_encode($data) ?>,
        backgroundColor: '#4caf50',
        borderRadius: 4
      }]
    },
    options: {
      responsive: true,
      plugins: {
        title: {
          display: true,
          text: 'Biểu đồ doanh thu theo tháng',
          font: { size: 18 }
        },
        tooltip: {
          callbacks: {
            label: function(context) {
              let value = context.raw;
              return new Intl.NumberFormat('vi-VN').format(value) + ' đ';
            }
          }
        },
        legend: { display: false }
      },
      scales: {
        y: {
          ticks: {
            callback: function(value) {
              return new Intl.NumberFormat('vi-VN').format(value) + ' đ';
            }
          },
          beginAtZero: true
        }
      }
    }
  });
</script>
</body>
</html>
