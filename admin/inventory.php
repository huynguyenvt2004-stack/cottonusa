<?php
require_once '../includes/header.php';
require_once '../config/db.php';

// Đảm bảo biến $conn tồn tại cho các file cũ (như đã hướng dẫn trong db.php)
if (!isset($conn) && isset($pdo)) { $conn = $pdo; }

$keyword = trim($_GET['keyword'] ?? '');

// Sử dụng LEFT JOIN để vẫn lấy được dữ liệu từ product_variants 
// ngay cả khi bảng 'products' chưa có đầy đủ thông tin
// Thay đoạn SQL cũ bằng đoạn này:
$sql = "
SELECT 
    pv.id,
    pv.product_code,
    pv.product_name AS name,
    pv.price,
    pv.size,
    pv.color,
    pv.stock,
    pv.sold AS sold_quantity
FROM product_variants pv
WHERE 1=1
";

// Bỏ qua phần JOIN phức tạp tạm thời để xem dữ liệu có hiện không

$params = [];
if ($keyword !== '') {
    $sql .= " AND (pv.product_code LIKE ? OR p.name LIKE ?)";
    $params[] = "%$keyword%";
    $params[] = "%$keyword%";
}

$sql .= " ORDER BY pv.stock ASC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$products = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Thống kê
$totalProducts = count($products);
$totalStock = 0;
$totalSold = 0;
$lowStock = 0;

foreach ($products as $p) {
    $totalStock += (int)($p['stock'] ?? 0);
    $totalSold += (int)($p['sold_quantity'] ?? 0);
    if (($p['stock'] ?? 0) <= 10) { $lowStock++; }
}
?>

<h1>Quản lý kho hàng</h1>

<div class="card-stats">
    <div class="stat"><div>Tổng sản phẩm</div><div class="val"><?= number_format($totalProducts) ?></div></div>
    <div class="stat"><div>Tổng tồn kho</div><div class="val"><?= number_format($totalStock) ?></div></div>
    <div class="stat"><div>Đã bán</div><div class="val"><?= number_format($totalSold) ?></div></div>
    <div class="stat"><div>Sắp hết hàng</div><div class="val" style="color:#dc2626"><?= number_format($lowStock) ?></div></div>
</div>

<form method="GET" style="margin-bottom:20px">
    <input type="text" name="keyword" placeholder="Tìm mã hoặc tên sản phẩm..." value="<?= htmlspecialchars($keyword) ?>" style="width:300px; padding:10px; border:1px solid #ddd; border-radius:8px;">
    <button class="btn btn-primary" type="submit">Tìm kiếm</button>
</form>

<table>
<thead>
    <tr>
        <th>Mã SP</th>
        <th>Tên sản phẩm</th>
        <th>Size</th>
        <th>Màu</th>
        <th>Giá</th>
        <th>Đã bán</th>
        <th>Tồn kho</th>
        <th>Trạng thái</th>
    </tr>
</thead>
<tbody>
<?php if(empty($products)): ?>
    <tr><td colspan="8" style="text-align:center;">Chưa có sản phẩm nào trong kho.</td></tr>
<?php else: foreach($products as $p): ?>
    <tr>
        <td><?= htmlspecialchars($p['product_code'] ?? '') ?></td>
        <td><?= htmlspecialchars($p['name'] ?? 'Chưa cập nhật tên') ?></td>
        <td><?= htmlspecialchars($p['size'] ?? '') ?></td>
        <td><?= htmlspecialchars($p['color'] ?? '') ?></td>
        <td><?= number_format($p['price'] ?? 0) ?>đ</td>
        <td><strong style="color:#2563eb"><?= $p['sold_quantity'] ?></strong></td>
        <td><?= $p['stock'] ?? 0 ?></td>
        <td>
            <?php if(($p['stock'] ?? 0) == 0): ?>
                <span style="background:#fee2e2; color:#dc2626; padding:4px 10px; border-radius:20px; font-size:12px;">Hết hàng</span>
            <?php elseif(($p['stock'] ?? 0) <= 10): ?>
                <span style="background:#fef3c7; color:#b45309; padding:4px 10px; border-radius:20px; font-size:12px;">Sắp hết</span>
            <?php else: ?>
                <span style="background:#dcfce7; color:#15803d; padding:4px 10px; border-radius:20px; font-size:12px;">Còn hàng</span>
            <?php endif; ?>
        </td>
    </tr>
<?php endforeach; endif; ?>
</tbody>
</table>

<?php require_once '../includes/footer.php'; ?>