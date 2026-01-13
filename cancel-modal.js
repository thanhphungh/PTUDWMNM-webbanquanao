function openCancelModal(orderId) {
  const card = document.querySelector('.order-card[data-id="' + orderId + '"]');
  const orderData = JSON.parse(card.getAttribute('data-order'));
  const details = orderData.details;

  let html = `<p><strong>Đơn hàng #${orderData.id}</strong></p>`;
  html += `<p><strong>Ngày đặt:</strong> ${orderData.ngay_dat}</p>`;
  html += `<p><strong>Trạng thái:</strong> ${orderData.trang_thai}</p>`;
  html += `<p><strong>Tổng tiền:</strong> ${Number(orderData.tong_tien).toLocaleString()}₫</p>`;
  html += `<div style="margin-top:10px;">`;

  details.forEach(item => {
    html += `
      <div style="display:flex; gap:10px; margin-bottom:8px;">
        <img src="${item.image_url}" alt="${item.name}" style="width:60px; height:60px; object-fit:cover; border-radius:6px;">
        <div>
          <p><strong>${item.name}</strong></p>
          <p>Phân loại: ${item.phan_loai ?? 'Không rõ'}</p>
          <p>Số lượng: x${item.soluong}</p>
          <p>Giá: ${Number(item.gia).toLocaleString()}₫</p>
        </div>
      </div>
    `;
  });

  html += `</div>`;

  document.getElementById('cancelOrderId').value = orderId;
  document.getElementById('orderDetails').innerHTML = html;
  document.getElementById('cancelModal').style.display = 'block';
}

function closeCancelModal() {
  document.getElementById('cancelModal').style.display = 'none';
}
