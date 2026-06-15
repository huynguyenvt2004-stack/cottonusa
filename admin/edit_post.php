<?php
require_once '../includes/header.php';
require_once '../config/db.php';

// Đảm bảo biến $conn tồn tại nếu code của bạn dùng $conn thay vì $pdo
if (!isset($conn) && isset($pdo)) { $conn = $pdo; }

$error = '';
$success = '';

// 1. Lấy thông tin bài viết cũ dựa vào ID trên URL
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: posts.php');
    exit();
}

$id = $_GET['id'];

$stmt = $pdo->prepare("SELECT * FROM posts WHERE id = ?");
$stmt->execute([$id]);
$post = $stmt->fetch();

if (!$post) {
    die("Bài viết không tồn tại!");
}

// 2. Xử lý khi người dùng nhấn nút "Cập nhật" (Submit Form)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    $status = $_POST['status'] ?? 'Bản nháp';

    if (empty($title) || empty($content)) {
        $error = 'Vui lòng điền đầy đủ tiêu đề và nội dung!';
    } else {
        try {
            // Cập nhật vào database
            $stmt_update = $pdo->prepare("UPDATE posts SET title = ?, content = ?, status = ? WHERE id = ?");
            $stmt_update->execute([$title, $content, $status, $id]);
            
            // Chuyển hướng về trang danh sách bài viết
            header('Location: posts.php');
            exit();
        } catch (PDOException $e) {
            $error = 'Có lỗi xảy ra: ' . $e->getMessage();
        }
    }
}
?>

<div class="main" style="padding: 20px; background: #fff; margin-top: 20px; border-radius: 8px;">
    <h2>Chỉnh sửa bài viết</h2>

    <?php if (!empty($error)): ?>
        <div style="color: #dc2626; background: #fee2e2; padding: 10px; border-radius: 5px; margin-bottom: 15px;">
            <?= $error ?>
        </div>
    <?php endif; ?>

    <form method="POST" action="">
        <div style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 5px; font-weight: bold;">Tiêu đề bài viết</label>
            <input type="text" name="title" value="<?= htmlspecialchars($post['title']) ?>" 
                   style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px;">
        </div>

        <div style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 5px; font-weight: bold;">Trạng thái</label>
            <select name="status" style="padding: 10px; border: 1px solid #ddd; border-radius: 5px; width: 200px;">
                <option value="Đã xuất bản" <?= $post['status'] === 'Đã xuất bản' ? 'selected' : '' ?>>Đã xuất bản</option>
                <option value="Bản nháp" <?= $post['status'] === 'Bản nháp' ? 'selected' : '' ?>>Bản nháp</option>
            </select>
        </div>

        <div style="margin-bottom: 15px;">
            <label style="display: block; margin-bottom: 5px; font-weight: bold;">Nội dung</label>
            <textarea name="content" rows="10" 
                      style="width: 100%; padding: 10px; border: 1px solid #ddd; border-radius: 5px; font-family: sans-serif;"><?= htmlspecialchars($post['content']) ?></textarea>
        </div>

        <button type="submit" style="background: #2563eb; color: #fff; border: none; padding: 10px 20px; border-radius: 5px; cursor: pointer;">
            Cập nhật bài viết
        </button>
        <a href="posts.php" style="margin-left: 10px; color: #666; text-decoration: none;">Hủy bỏ</a>
    </form>
</div>

<?php require_once '../includes/footer.php'; ?>