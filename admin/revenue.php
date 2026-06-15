<?php
require_once '../includes/header.php';
require_once '../config/db.php';

// --- CÁC BIẾN CŨ CỦA BẠN GIỮ NGUYÊN ---
$weekRevenue = $pdo->query("
    SELECT COALESCE(SUM(total_amount),0)
    FROM orders
    WHERE order_status IN ('confirmed','delivered')
    AND YEARWEEK(created_at,1)=YEARWEEK(NOW(),1)
")->fetchColumn();

$monthRevenue = $pdo->query("
    SELECT COALESCE(SUM(total_amount),0)
    FROM orders
    WHERE order_status IN ('confirmed','delivered')
    AND MONTH(created_at)=MONTH(NOW())
    AND YEAR(created_at)=YEAR(NOW())
")->fetchColumn();

$yearRevenue = $pdo->query("
    SELECT COALESCE(SUM(total_amount),0)
    FROM orders
    WHERE order_status IN ('confirmed','delivered')
    AND YEAR(created_at)=YEAR(NOW())
")->fetchColumn();

$totalRevenue = $pdo->query("
    SELECT COALESCE(SUM(total_amount),0)
    FROM orders
    WHERE order_status IN ('confirmed','delivered')
")->fetchColumn();


// --- XỬ LÝ LẤY CHI TIẾT ĐƠN HÀNG VÀ BỘ LỌC NGÀY (ĐÃ CHUẨN HÓA CẤU TRÚC LOGIC) ---
$filter = isset($_GET['filter']) ? $_GET['filter'] : '';
$start_date = !empty($_GET['start_date']) ? $_GET['start_date'] : '';
$end_date = !empty($_GET['end_date']) ? $_GET['end_date'] : '';

$detailTitle = "";
$ordersDetail = [];
$sqlDetail = null;

// Ưu tiên 1: Nếu người dùng chủ động điền Form chọn ngày để tìm kiếm nhanh
if (!empty($start_date) && !empty($end_date)) {
    $filter = 'custom'; 
    $detailTitle = "Danh sách đơn hàng từ ngày " . date('d/m/Y', strtotime($start_date)) . " đến " . date('d/m/Y', strtotime($end_date));
    
    // Sử dụng hàm date('Y-m-d') chuẩn hóa chuỗi ngày tránh lỗi lộn ngược tháng ngày trong MySQL
    $s_date = date('Y-m-d', strtotime($start_date));
    $e_date = date('Y-m-d', strtotime($end_date));
    
    $sqlDetail = "SELECT id, created_at, total_amount, order_status FROM orders 
                  WHERE order_status IN ('confirmed','delivered') 
                  AND DATE(created_at) BETWEEN '$s_date' AND '$e_date' 
                  ORDER BY created_at DESC";
} 
// Ưu tiên 2: Nếu bấm vào 4 ô Thống kê (Tổng / Tuần / Tháng / Năm)
elseif (!empty($filter)) {
    switch ($filter) {
        case 'week':
            $detailTitle = "Danh sách đơn hàng trong Tuần";
            $sqlDetail = "SELECT id, created_at, total_amount, order_status FROM orders WHERE order_status IN ('confirmed','delivered') AND YEARWEEK(created_at,1)=YEARWEEK(NOW(),1) ORDER BY created_at DESC";
            break;
        case 'month':
            $detailTitle = "Danh sách đơn hàng trong Tháng";
            $sqlDetail = "SELECT id, created_at, total_amount, order_status FROM orders WHERE order_status IN ('confirmed','delivered') AND MONTH(created_at)=MONTH(NOW()) AND YEAR(created_at)=YEAR(NOW()) ORDER BY created_at DESC";
            break;
        case 'year':
            $detailTitle = "Danh sách đơn hàng trong Năm";
            $sqlDetail = "SELECT id, created_at, total_amount, order_status FROM orders WHERE order_status IN ('confirmed','delivered') AND YEAR(created_at)=YEAR(NOW()) ORDER BY created_at DESC";
            break;
        case 'all':
            $detailTitle = "Tất cả đơn hàng thành công";
            $sqlDetail = "SELECT id, created_at, total_amount, order_status FROM orders WHERE order_status IN ('confirmed','delivered') ORDER BY created_at DESC";
            break;
    }
}

// Thực thi câu lệnh SQL lấy dữ liệu nếu có thiết lập
if ($sqlDetail !== null) {
    $ordersDetail = $pdo->query($sqlDetail)->fetchAll(PDO::FETCH_ASSOC);
}
?>

<h1>Thống kê doanh thu</h1>

<div class="card-stats">

    <a href="revenue.php?filter=all" style="text-decoration: none; color: inherit; display: block;">
        <div class="stat" style="<?= $filter == 'all' ? 'border: 2px solid #007bff;' : '' ?>">
            <div>Tổng doanh thu</div>
            <div class="val"><?= number_format($totalRevenue) ?>đ</div>
        </div>
    </a>

    <a href="revenue.php?filter=week" style="text-decoration: none; color: inherit; display: block;">
        <div class="stat" style="<?= $filter == 'week' ? 'border: 2px solid #007bff;' : '' ?>">
            <div>Doanh thu tuần</div>
            <div class="val"><?= number_format($weekRevenue) ?>đ</div>
        </div>
    </a>

    <a href="revenue.php?filter=month" style="text-decoration: none; color: inherit; display: block;">
        <div class="stat" style="<?= $filter == 'month' ? 'border: 2px solid #007bff;' : '' ?>">
            <div>Doanh thu tháng</div>
            <div class="val"><?= number_format($monthRevenue) ?>đ</div>
        </div>
    </a>

    <a href="revenue.php?filter=year" style="text-decoration: none; color: inherit; display: block;">
        <div class="stat" style="<?= $filter == 'year' ? 'border: 2px solid #007bff;' : '' ?>">
            <div>Doanh thu năm</div>
            <div class="val"><?= number_format($yearRevenue) ?>đ</div>
        </div>
    </a>

</div>

<div class="date-filter-box" style="margin-top: 20px; background: #fff; padding: 15px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
    <form method="GET" action="revenue.php" style="display: flex; gap: 15px; align-items: center; flex-wrap: wrap;">
        <div>
            <label style="font-weight: bold; margin-right: 5px;">Từ ngày:</label>
            <input type="date" name="start_date" value="<?= !empty($start_date) ? date('Y-m-d', strtotime($start_date)) : '' ?>" required style="padding: 6px; border: 1px solid #ccc; border-radius: 4px;">
        </div>
        <div>
            <label style="font-weight: bold; margin-right: 5px;">Đến ngày:</label>
            <input type="date" name="end_date" value="<?= !empty($end_date) ? date('Y-m-d', strtotime($end_date)) : '' ?>" required style="padding: 6px; border: 1px solid #ccc; border-radius: 4px;">
        </div>
        <button type="submit" style="padding: 7px 15px; background: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; font-weight: bold;">Tìm kiếm nhanh</button>
        
        <?php if(!empty($start_date) || !empty($filter)): ?>
            <a href="revenue.php" style="color: #dc3545; text-decoration: none; font-size: 14px; margin-left: 5px;">Xóa bộ lọc</a>
        <?php endif; ?>
    </form>
</div>

<?php if (!empty($filter)): ?>
    <div class="revenue-detail" style="margin-top: 20px; background: #fff; padding: 20px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
        <h3 style="margin-bottom: 15px; color: #333;"><?= htmlspecialchars($detailTitle) ?></h3>
        
        <?php if (count($ordersDetail) > 0): ?>
            <table border="1" cellspacing="0" cellpadding="10" style="width: 100%; border-collapse: collapse; text-align: left; border: 1px solid #ddd;">
                <thead>
                    <tr style="background-color: #f8f9fa;">
                        <th>Mã Đơn</th>
                        <th>Ngày / Thời Gian Mua</th>
                        <th>Số Tiền</th>
                        <th>Trạng Thái</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($ordersDetail as $order): ?>
                        <tr>
                            <td>#<?= $order['id'] ?></td>
                            <td><?= date('d/m/Y H:i', strtotime($order['created_at'])) ?></td>
                            <td><?= number_format($order['total_amount']) ?>đ</td>
                            <td><span style="color: green; font-weight: bold;"><?= $order['order_status'] ?></span></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p style="color: #666;">Không có đơn hàng nào được tìm thấy trong khoảng thời gian này.</p>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php require_once '../includes/footer.php'; ?>