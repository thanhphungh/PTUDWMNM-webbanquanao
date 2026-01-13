<?php
function render_products($conn, $condition = "1=1") {
    $sql = "SELECT * FROM sanpham WHERE $condition";
    $result = $conn->query($sql);

    if ($result->num_rows == 0) {
        echo "<p style='text-align:center; margin-top:20px;'>Không tìm thấy sản phẩm nào.</p>";
    }

    echo "<div class='product-grid'>";
    while($row = $result->fetch_assoc()) {
        // Lấy sao trung bình
        $avg_stmt = $conn->prepare("SELECT AVG(sao) as avg_sao, COUNT(*) as total FROM danhgia WHERE sanpham_id = ?");
        $avg_stmt->bind_param("i", $row['id']);
        $avg_stmt->execute();
        $avg_result = $avg_stmt->get_result()->fetch_assoc();
        $avg_stmt->close();

        $avg_sao = isset($avg_result['avg_sao']) ? round((float)$avg_result['avg_sao'], 1) : 0.0;
        $total_reviews = (int)$avg_result['total'];

        // Lấy lượt mua sản phẩm từ bảng order_items
        $buy_stmt = $conn->prepare("SELECT COUNT(*) AS total FROM chitiet_donhang WHERE sanpham_id = ?");
        $buy_stmt->bind_param("i", $row['id']);
        $buy_stmt->execute();
        $buy_result = $buy_stmt->get_result();
        $buy_row = $buy_result->fetch_assoc();
        $buy_count = $buy_row['total'] ?? 0;
        $buy_stmt->close();
        ?>
        <div class="product-item" id="product-<?php echo $row['id']; ?>">
          <div class="product-thumb">
            <img src="<?php echo htmlspecialchars($row['image_url']); ?>"
                 alt="<?php echo htmlspecialchars($row['name']); ?>"
                 class="<?php echo ($row['soluong'] <= 0 ? 'soldout-img' : ''); ?>">
            <?php if ($row['soluong'] <= 0): ?>
              <span class="soldout-badge">HẾT</span>
            <?php endif; ?>
            <span class="rating-badge">★ <?php echo $avg_sao; ?> (<?php echo $total_reviews; ?>)</span>
          </div>
          <h3><?php echo htmlspecialchars($row['name']); ?></h3>
          <p><?php echo htmlspecialchars($row['mieuta']); ?></p>
          <p>Giá: <?php echo number_format($row['gia'], 0, ',', '.'); ?> đ</p>
          <p>Lượt mua: <?php echo $buy_count; ?> lượt</p> <!-- thêm dòng này -->
          <div class="product-actions">
            <a href="chitiet.php?id=<?php echo $row['id']; ?>" class="detail-btn">Xem chi tiết</a>
            <?php if ($row['soluong'] > 0): ?>
              <form method="post" action="Sanpham.php" class="cart-form">
                <input type="hidden" name="product_id" value="<?php echo $row['id']; ?>">
                <button type="submit" class="cart-icon-btn">
                  <img src="images/cart-icon.png" alt="Thêm vào giỏ" class="cart-icon">
                </button>
              </form>
            <?php else: ?>
              <p class="soldout-text">Sản phẩm đã hết hàng</p>
            <?php endif; ?>
          </div>
        </div>
        <?php
    }
    echo "</div>";
}
?>
