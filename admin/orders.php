<?php 
require_once '../includes/header.php'; 
require_once '../config/db.php'; 
?>

<?php
// Xử lý cập nhật trạng thái đơn hàng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_status'])) {
    $stmt = $pdo->prepare("UPDATE orders SET order_status = ? WHERE id = ?");
    $stmt->execute([$_POST['status'], (int)$_POST['order_id']]);
    header('Location: orders.php');
    exit;
}

// Xử lý xóa đơn hàng
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_order'])) {
    $pdo->beginTransaction();
    try {
        $pdo->prepare("DELETE FROM order_items WHERE order_id = ?")->execute([(int)$_POST['order_id']]);
        $pdo->prepare("DELETE FROM orders WHERE id = ?")->execute([(int)$_POST['order_id']]);
        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
    }
    header('Location: orders.php');
    exit;
}

// Phân trang
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// Đếm tổng số đơn hàng
$total = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$totalPages = ceil($total / $limit);

// Lấy danh sách đơn hàng có phân trang
$sql = "
    SELECT o.*, 
            (SELECT IFNULL(SUM(quantity), 0) FROM order_items WHERE order_id = o.id) as item_count
    FROM orders o 
    ORDER BY o.created_at DESC
    LIMIT $limit OFFSET $offset
";
$orders = $pdo->query($sql)->fetchAll();
?>

<h1>Quản lý đơn hàng</h1>

<?php if (empty($orders)): ?>
    <p style="padding:20px;background:#fff;border-radius:8px;text-align:center;color:#666">Chưa có đơn hàng nào</p>
<?php else: ?>

<table>
    <thead>
        <tr><th>Mã đơn</th><th>Khách hàng</th><th>Tổng tiền</th><th>Số lượng SP</th><th>Trạng thái</th><th>Ngày đặt</th><th>Thao tác</th></tr>
    </thead>
    <tbody>
        <?php foreach ($orders as $order): ?>
        <?php 
        $stmt_items = $pdo->prepare("
            SELECT * FROM order_items WHERE order_id = ?
        ");
        $stmt_items->execute([(int)$order['id']]);
        $order_items = $stmt_items->fetchAll(PDO::FETCH_ASSOC);
        ?>
        <tr>
            <td><strong><?= htmlspecialchars($order['order_code']) ?></strong></td>
            <td>
                <?= htmlspecialchars($order['user_name']) ?><br>
                <small style="color:#888"><?= htmlspecialchars($order['user_phone']) ?></small>
                <?php if (!empty($order['user_email'])): ?>
                    <br><small style="color:#888"><?= htmlspecialchars($order['user_email']) ?></small>
                <?php endif; ?>
            </td>
            <td><?= number_format($order['total_amount']) ?>đ</td>
            <td><?= $order['item_count'] ?></td>
            <td>
                <span class="badge badge-<?= $order['order_status'] ?>">
                    <?php 
                    $statusLabels = [
                        'pending' => 'Chờ xử lý',
                        'confirmed' => 'Đã xác nhận',
                        'delivered' => 'Đã giao',
                        'cancelled' => 'Đã hủy'
                    ];
                    echo $statusLabels[$order['order_status']] ?? $order['order_status'];
                    ?>
                </span>
            </td>
            <td><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
            <td>
                <button type="button" class="btn-view-detail" 
                        data-code="<?= htmlspecialchars($order['order_code']) ?>"
                        data-customer="<?= htmlspecialchars($order['user_name']) ?>"
                        data-phone="<?= htmlspecialchars($order['user_phone']) ?>"
                        data-email="<?= htmlspecialchars($order['user_email'] ?? '') ?>"
                        data-total="<?= number_format($order['total_amount']) ?>đ"
                        data-count="<?= $order['item_count'] ?>"
                        data-items="<?= htmlspecialchars(json_encode($order_items), ENT_QUOTES, 'UTF-8') ?>"
                        style="background: none; border: none; cursor: pointer; padding: 0; margin-right: 8px; vertical-align: middle; display: inline-flex; align-items: center;"
                        title="Xem chi tiết">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" fill="none" stroke="#4a5568" stroke-linecap="round" stroke-linejoin="round" stroke-width="2" viewBox="0 0 24 24">
                        <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                        <circle cx="12" cy="12" r="3"/>
                    </svg>
                </button>

                <form method="POST" style="display: inline-block; margin-right: 5px;">
                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                    <select name="status" onchange="this.form.submit()" style="padding:4px;border-radius:4px;border:1px solid #ddd">
                        <option value="pending" <?= $order['order_status'] == 'pending' ? 'selected' : '' ?>>Chờ xử lý</option>
                        <option value="confirmed" <?= $order['order_status'] == 'confirmed' ? 'selected' : '' ?>>Đã xác nhận</option>
                        <option value="delivered" <?= $order['order_status'] == 'delivered' ? 'selected' : '' ?>>Đã giao</option>
                        <option value="cancelled" <?= $order['order_status'] == 'cancelled' ? 'selected' : '' ?>>Đã hủy</option>
                    </select>
                    <input type="hidden" name="update_status" value="1">
                </form>
                <form method="POST" style="display: inline-block;" onsubmit="return confirm('Xóa đơn hàng <?= htmlspecialchars($order['order_code']) ?>?')">
                    <input type="hidden" name="order_id" value="<?= $order['id'] ?>">
                    <input type="hidden" name="delete_order" value="1">
                    <button type="submit" class="btn btn-danger" style="padding:4px 8px;font-size:12px">Xóa</button>
                </form>
            </td>
         </tr>
        <?php endforeach; ?>
    </tbody>
</table>

<?php if ($totalPages > 1): ?>
<div style="margin-top:20px;display:flex;justify-content:center;gap:8px;flex-wrap:wrap">
    <?php if ($page > 1): ?>
        <a href="?page=<?= $page-1 ?>" class="btn" style="background:#f0f0f0;text-decoration:none">&laquo; Trước</a>
    <?php endif; ?>
    
    <?php for ($i = 1; $i <= $totalPages; $i++): ?>
        <?php if ($i == $page): ?>
            <span class="btn btn-primary" style="background:#222"><?= $i ?></span>
        <?php else: ?>
            <a href="?page=<?= $i ?>" class="btn" style="background:#f0f0f0;text-decoration:none"><?= $i ?></a>
        <?php endif; ?>
    <?php endfor; ?>
    
    <?php if ($page < $totalPages): ?>
        <a href="?page=<?= $page+1 ?>" class="btn" style="background:#f0f0f0;text-decoration:none">Sau &raquo;</a>
    <?php endif; ?>
</div>
<?php endif; ?>

<?php endif; ?>

<div id="orderDetailModal" style="display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.5); align-items: center; justify-content: center;">
    <div style="background: #fff; width: 550px; border-radius: 16px; padding: 24px; box-shadow: 0 4px 20px rgba(0,0,0,0.15); position: relative; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;">
        
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; border-bottom: 1px solid #eee; padding-bottom: 12px;">
            <h3 style="font-size: 16px; color: #333; font-weight: 600;">Chi tiết khách hàng <span id="modalTitleName" style="color: #c62828;"></span></h3>
            <span id="closeModalBtn" style="cursor: pointer; font-size: 22px; color: #aaa; font-weight: bold; line-height: 1;">&times;</span>
        </div>

        <div style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 10px; background: #fafafa; padding: 15px; border-radius: 12px; margin-bottom: 20px; text-align: center;">
            <div>
                <div style="font-size: 12px; color: #777;">Tổng đơn hàng</div>
                <div id="modalOrderCount" style="font-size: 15px; font-weight: bold; color: #333; margin-top: 4px;">1</div>
            </div>
            <div>
                <div style="font-size: 12px; color: #777;">Tổng chi tiêu</div>
                <div id="modalTotalSpend" style="font-size: 15px; font-weight: bold; color: #16a34a; margin-top: 4px;">0đ</div>
            </div>
            <div>
                <div style="font-size: 12px; color: #777;">Trung bình/đơn</div>
                <div id="modalAvgSpend" style="font-size: 14px; font-weight: bold; color: #333; margin-top: 4px;">0đ</div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1.1fr 0.9fr; gap: 20px;">
            <div>
                <h4 style="font-size: 13px; color: #555; margin-bottom: 12px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600;">Thông tin cá nhân</h4>
                <div style="font-size: 13px; color: #333; line-height: 22px;">
                    <p style="margin-bottom: 6px;"><strong>Email:</strong> <span id="modalEmail" style="color:#666;"></span></p>
                    <p style="margin-bottom: 6px;"><strong>Điện thoại:</strong> <span id="modalPhone"></span></p>
                    <p style="margin-bottom: 6px;"><strong>Trạng thái:</strong> <span style="background: #dcfce7; color: #166534; font-size: 11px; padding: 2px 8px; border-radius: 20px; font-weight: 500;">Hoạt động</span></p>
                </div>
            </div>
            
            <div>
                <h4 style="font-size: 13px; color: #555; margin-bottom: 12px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600;">Đơn hàng vừa đặt</h4>
                <div style="background: #f8f9fa; padding: 12px; border-radius: 8px; font-size: 13px;">
                    <div style="display: flex; justify-content: space-between; margin-bottom: 6px; font-weight: 600; color: #1a1a2e;">
                        <span id="modalOrderCode"></span>
                    </div>
                    <div style="display: flex; justify-content: space-between; color: #16a34a; font-weight: 600; margin-top: 4px;">
                        <span>Thành tiền:</span>
                        <span id="modalShortPrice"></span>
                    </div>
                    <div style="font-size: 11px; color: #888; margin-top: 6px;">
                        Số lượng mặt hàng: <span id="modalItemCount" style="font-weight:bold; color:#333;"></span>
                    </div>
                </div>
            </div>
        </div>

        <div style="margin-top: 24px; border-top: 1px solid #eee; padding-top: 16px;">
            <h4 style="font-size: 13px; color: #555; margin-bottom: 12px; text-transform: uppercase; letter-spacing: 0.5px; font-weight: 600;">Danh sách sản phẩm mua</h4>
            <div style="max-height: 180px; overflow-y: auto;">
                <table style="width: 100%; border-collapse: collapse; font-size: 13px; text-align: left;">
                    <thead>
                        <tr style="color: #7f8c8d; border-bottom: 1px solid #eee;">
                            <th style="padding: 6px 0; font-weight: 500;">Sản phẩm</th>
                            <th style="padding: 6px 0; font-weight: 500; text-align: center; width: 60px;">Size</th>
                            <th style="padding: 6px 0; font-weight: 500; text-align: center; width: 60px;">Màu</th>
                            <th style="padding: 6px 0; font-weight: 500; text-align: center; width: 40px;">SL</th>
                            <th style="padding: 6px 0; font-weight: 500; text-align: right; width: 90px;">Giá</th>
                        </tr>
                    </thead>
                    <tbody id="modalProductRows">
                        </tbody>
                </table>
            </div>
        </div>

        <div style="margin-top: 16px; text-align: right; border-top: 1px solid #eee; padding-top: 12px;">
            <button id="footerCloseBtn" style="padding: 8px 18px; background: #fff; border: 1px solid #dcdcdc; border-radius: 8px; cursor: pointer; font-size: 13px; font-weight: 500; color: #333; transition: all 0.2s;">Đóng</button>
        </div>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const modal = document.getElementById("orderDetailModal");
    const closeBtn = document.getElementById("closeModalBtn");
    const footerCloseBtn = document.getElementById("footerCloseBtn");
    const productRowsContainer = document.getElementById("modalProductRows");

    // Bắt sự kiện khi click vào nút icon con mắt
    document.querySelectorAll(".btn-view-detail").forEach(button => {
        button.addEventListener("click", function() {
            // Lấy dữ liệu lưu trong thuộc tính HTML data-*
            const code = this.getAttribute("data-code");
            const customer = this.getAttribute("data-customer");
            const phone = this.getAttribute("data-phone");
            const email = this.getAttribute("data-email");
            const total = this.getAttribute("data-total");
            const count = this.getAttribute("data-count");
            
            const items = JSON.parse(this.getAttribute("data-items") || "[]");

            // Tiến hành cập nhật giao diện Modal thông tin chung
            document.getElementById("modalTitleName").innerText = customer;
            document.getElementById("modalPhone").innerText = phone ? phone : "Chưa cập nhật";
            document.getElementById("modalEmail").innerText = email ? email : "Không có";
            
            document.getElementById("modalTotalSpend").innerText = total;
            document.getElementById("modalAvgSpend").innerText = total; // Giả định đơn đầu
            document.getElementById("modalOrderCode").innerText = code;
            document.getElementById("modalShortPrice").innerText = total;
            document.getElementById("modalItemCount").innerText = count;

            productRowsContainer.innerHTML = "";
            if (items.length === 0) {
                productRowsContainer.innerHTML = `<tr><td colspan="5" style="text-align:center; padding:15px; color:#999; font-style:italic;">Không tìm thấy chi tiết sản phẩm</td></tr>`;
            } else {
                items.forEach(item => {
                    const name = item.product_name || "Sản phẩm";
                    const size = item.size || "-";
                    const color = item.color || "-";
                    const qty = item.quantity || 1;
                    
                    // CHI TIẾT SỬA TẠI ĐÂY: Nhân đơn giá (unit_price) với số lượng (qty) để ra thành tiền
                    const lineTotalPrice = (item.unit_price || 0) * qty;
                    const price = lineTotalPrice ? new Intl.NumberFormat('vi-VN').format(lineTotalPrice) + 'đ' : "0đ";

                    const tr = document.createElement("tr");
                    tr.style.borderBottom = "1px solid #f9f9f9";
                    tr.innerHTML = `
                        <td style="padding: 10px 0; color: #2c3e50; font-weight: 500;">${name}</td>
                        <td style="padding: 10px 0; color: #3498db; text-align: center;">${size}</td>
                        <td style="padding: 10px 0; color: #2c3e50; text-align: center;">${color}</td>
                        <td style="padding: 10px 0; color: #3498db; text-align: center; font-weight: 600;">${qty}</td>
                        <td style="padding: 10px 0; color: #3498db; text-align: right; font-weight: 600;">${price}</td>
                    `;
                    productRowsContainer.appendChild(tr);
                });
            }

            modal.style.display = "flex";
        });
    });

    function hideModal() {
        modal.style.display = "none";
    }

    closeBtn.addEventListener("click", hideModal);
    footerCloseBtn.addEventListener("click", hideModal);

    window.addEventListener("click", function(event) {
        if (event.target === modal) {
            hideModal();
        }
    });
});
</script>

<?php require_once '../includes/footer.php'; ?>