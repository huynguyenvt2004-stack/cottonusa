<?php
// 1. Kết nối CSDL
require_once '../config/db.php';

// Đảm bảo biến $conn tồn tại nếu code của bạn dùng $conn thay vì $pdo
if (!isset($conn) && isset($pdo)) { $conn = $pdo; }

// 2. Kiểm tra xem có ID được gửi lên không
if (isset($_GET['id']) && is_numeric($_GET['id'])) {
    $id = $_GET['id'];
    
    try {
        // 3. Thực hiện lệnh xóa
        $stmt = $pdo->prepare("DELETE FROM posts WHERE id = ?");
        $stmt->execute([$id]);
        
        // 4. Quay lại trang danh sách bài viết sau khi xóa thành công
        header('Location: posts.php');
        exit();
        
    } catch (PDOException $e) {
        die("Lỗi khi xóa bài viết: " . $e->getMessage());
    }
} else {
    // Nếu không có ID, quay về trang danh sách
    header('Location: posts.php');
    exit();
}
?>