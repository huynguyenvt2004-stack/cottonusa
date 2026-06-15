<?php
// admin/posts.php
include '../config/db.php'; // Đảm bảo đường dẫn này kết nối đến CSDL thành công

$total_posts = 0;
$published_posts = 0;
$draft_posts = 0;
$posts = [];


// 1. LẤY DỮ LIỆU ĐỔ RA BẢNG & KHỐI THỐNG KÊ
if (isset($conn)) {
    try {
        $total_posts = $conn->query("SELECT COUNT(*) FROM posts")->fetchColumn();
        $published_posts = $conn->query("SELECT COUNT(*) FROM posts WHERE status = 'Đã xuất bản' OR status = 'published'")->fetchColumn();
        $draft_posts = $conn->query("SELECT COUNT(*) FROM posts WHERE status = 'Bản nháp' OR status = 'draft'")->fetchColumn();

        $stmt_list = $conn->query("SELECT * FROM posts ORDER BY id DESC");
        $posts = $stmt_list->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Tự động bỏ qua lỗi cấu trúc bảng cũ
    }
}

// 2. XỬ LÝ KHI BẤM NÚT "THÊM MỚI" (XUẤT BẢN)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action_add'])) {
    $title = isset($_POST['title']) ? trim($_POST['title']) : '';
    $category = $_POST['category'] ?? 'Xu hướng';
    $status = $_POST['status'] ?? 'Bản nháp';
    $summary = isset($_POST['summary']) ? trim($_POST['summary']) : '';
    $content = isset($_POST['content']) ? trim($_POST['content']) : '';
    $created_at = !empty($_POST['created_at']) ? $_POST['created_at'] : date('Y-m-d H:i:s');
    
    // Xử lý upload ảnh đại diện bài viết
    $image_name = 'default-blog.jpg'; 
    if (isset($_FILES['image']) && $_FILES['image']['error'] == 0) {
        $target_dir = "../images/"; 
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        $file_extension = pathinfo($_FILES["image"]["name"], PATHINFO_EXTENSION);
        $image_name = time() . '_' . uniqid() . '.' . $file_extension; 
        $target_file = $target_dir . $image_name;
        move_uploaded_file($_FILES["image"]["tmp_name"], $target_file);
    }

    if (isset($conn) && !empty($title)) {
        try {
            // Câu lệnh SQL linh hoạt, tự động tương thích kể cả bảng của bạn chưa cập nhật đủ trường summary/content
            $sql = "INSERT INTO posts (title, image, category, status, created_at, author) VALUES (?, ?, ?, ?, ?, ?)";
            $params = [$title, $image_name, $category, $status, $created_at, 'Admin'];

            // Kiểm tra xem bảng posts thực tế trong CSDL của bạn có cột summary và content không
            $check_columns = $conn->query("SHOW COLUMNS FROM posts LIKE 'summary'")->fetch();
            if ($check_columns) {
                $sql = "INSERT INTO posts (title, image, category, status, summary, content, created_at, author) VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $params = [$title, $image_name, $category, $status, $summary, $content, $created_at, 'Admin'];
            }

            $stmt = $conn->prepare($sql);
            $stmt->execute($params);
            
            // Đăng thành công thì tự động load lại trang để hiển thị bài viết mới luôn
            header("Location: posts.php");
            exit();
        } catch (PDOException $e) {
            echo "<script>alert('Lỗi lưu Database: " . addslashes($e->getMessage()) . "');</script>";
        }
    } else {
        echo "<script>alert('Vui lòng điền tiêu đề bài viết!');</script>";
    }
}

include '../includes/header.php'; 
?>

<div class="main">
    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 24px;">
        <h1>Quản lý bài viết</h1>
        <button onclick="openModal()" class="btn btn-primary" style="border: none; cursor: pointer; background: #1d4ed8; color: white; padding: 10px 20px; border-radius: 8px; font-weight: 500; font-size: 14px;">+ Thêm bài viết</button>
    </div>

    <div class="card-stats" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; margin-bottom: 32px;">
        <div class="stat" style="background: #fff; padding: 20px; border-radius: 12px; border: 1px solid #e5e5e5;">
            <div style="color: #666; font-size: 14px;">Tổng bài viết</div>
            <div class="val" style="font-size: 24px; font-weight: bold; margin-top: 5px; color: #1a1a2e;"><?= $total_posts ?></div>
        </div>
        <div class="stat" style="background: #fff; padding: 20px; border-radius: 12px; border: 1px solid #e5e5e5;">
            <div style="color: #666; font-size: 14px;">Đã xuất bản</div>
            <div class="val" style="font-size: 24px; font-weight: bold; color: #16a34a; margin-top: 5px;"><?= $published_posts ?></div>
        </div>
        <div class="stat" style="background: #fff; padding: 20px; border-radius: 12px; border: 1px solid #e5e5e5;">
            <div style="color: #666; font-size: 14px;">Bản nháp</div>
            <div class="val" style="font-size: 24px; font-weight: bold; color: #ea580c; margin-top: 5px;"><?= $draft_posts ?></div>
        </div>
    </div>

    <table style="width: 100%; border-collapse: collapse; background: #ffffff; border-radius: 16px; overflow: hidden; border: 1px solid #e5e5e5;">
        <thead>
            <tr style="background: #f8f9fa;">
                <th style="padding: 16px; text-align: left; font-size: 13px; color: #555; font-weight: 600; border-bottom: 1px solid #e5e5e5;">Hình ảnh</th>
                <th style="padding: 16px; text-align: left; font-size: 13px; color: #555; font-weight: 600; border-bottom: 1px solid #e5e5e5;">Tiêu đề</th>
                <th style="padding: 16px; text-align: left; font-size: 13px; color: #555; font-weight: 600; border-bottom: 1px solid #e5e5e5;">Tác giả</th>
                <th style="padding: 16px; text-align: left; font-size: 13px; color: #555; font-weight: 600; border-bottom: 1px solid #e5e5e5;">Danh mục</th>
                <th style="padding: 16px; text-align: left; font-size: 13px; color: #555; font-weight: 600; border-bottom: 1px solid #e5e5e5;">Trạng thái</th>
                <th style="padding: 16px; text-align: left; font-size: 13px; color: #555; font-weight: 600; border-bottom: 1px solid #e5e5e5;">Ngày xuất bản</th>
                <th style="padding: 16px; text-align: left; font-size: 13px; color: #555; font-weight: 600; border-bottom: 1px solid #e5e5e5;">Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($posts)): ?>
                <tr>
                    <td colspan="7" style="text-align: center; padding: 50px 20px; color: #888; font-style: italic; font-size: 15px;">
                        📭 Chưa có bài viết nào được đăng. Khi bạn thêm bài viết mới, danh sách sẽ hiển thị tại đây!
                    </td>
                </tr>
            <?php else: ?>
                <?php foreach ($posts as $post): ?>
                    <tr style="border-bottom: 1px solid #f0f0f0;">
                        <td style="padding: 16px;">
                            <img src="../images/<?= htmlspecialchars($post['image'] ?? 'default-blog.jpg') ?>" alt="" style="width: 60px; height: 40px; object-fit: cover; border-radius: 4px;">
                        </td>
                        <td style="padding: 16px;"><strong><?= htmlspecialchars($post['title']) ?></strong></td>
                        <td style="padding: 16px;"><?= htmlspecialchars($post['author'] ?? 'Admin') ?></td>
                        <td style="padding: 16px;">
                            <span style="background: #dbeafe; color: #1e40af; padding: 4px 10px; border-radius: 12px; font-size: 12px;"><?= htmlspecialchars($post['category'] ?? 'Chung') ?></span>
                        </td>
                        <td style="padding: 16px;">
                            <?php if ($post['status'] == 'Đã xuất bản' || $post['status'] == 'published'): ?>
                                <span style="background: #dcfce7; color: #166534; padding: 4px 10px; border-radius: 12px; font-size: 12px;">Đã xuất bản</span>
                            <?php else: ?>
                                <span style="background: #fef3c7; color: #92400e; padding: 4px 10px; border-radius: 12px; font-size: 12px;">Bản nháp</span>
                            <?php endif; ?>
                        </td>
                        <td style="padding: 16px;"><?= date('d/m/Y', strtotime($post['created_at'])) ?></td>
                        <td style="padding: 16px;">
                            <a href="edit_post.php?id=<?= $post['id'] ?>" style="color: #1d4ed8; text-decoration: none; margin-right: 12px;">✏️ Sửa</a>
                            <a href="delete_post.php?id=<?= $post['id'] ?>" style="color: #dc2626; text-decoration: none;" onclick="return confirm('Xóa bài viết này?')">🗑️ Xóa</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<div id="addPostModal" style="display: none; position: fixed; z-index: 9999; left: 0; top: 0; width: 100%; height: 100%; background-color: rgba(0,0,0,0.4); font-family: sans-serif;">
    <div style="background-color: #ffffff; margin: 4% auto; padding: 24px; border-radius: 16px; width: 620px; max-height: 85vh; overflow-y: auto; box-shadow: 0 4px 20px rgba(0,0,0,0.15); position: relative;">
        
        <span onclick="closeModal()" style="position: absolute; right: 20px; top: 16px; font-size: 24px; color: #aaa; cursor: pointer; font-weight: bold;">&times;</span>
        <h2 style="margin-top: 0; margin-bottom: 24px; font-size: 18px; font-weight: 600; color: #111827;">Thêm bài viết mới</h2>
        
        <form action="posts.php" method="POST" enctype="multipart/form-data">
            <input type="hidden" name="action_add" value="1">
            
            <div style="margin-bottom: 16px;">
                <label style="display: block; font-size: 14px; margin-bottom: 6px; color: #374151;"><span style="color: red;">*</span> Tiêu đề</label>
                <input type="text" name="title" placeholder="Nhập tiêu đề bài viết" required style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 8px; box-sizing: border-box; font-size: 14px;">
            </div>
            
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                <div>
                    <label style="display: block; font-size: 14px; margin-bottom: 6px; color: #374151;"><span style="color: red;">*</span> Danh mục</label>
                    <select name="category" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; background: #fff;">
                        <option value="Xu hướng">Xu hướng</option>
                        <option value="Hướng dẫn">Hướng dẫn</option>
                        <option value="Bộ sưu tập">Bộ sưu tập</option>
                    </select>
                </div>
                <div>
                    <label style="display: block; font-size: 14px; margin-bottom: 6px; color: #374151;"><span style="color: red;">*</span> Trạng thái</label>
                    <select name="status" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; background: #fff;">
                        <option value="Đã xuất bản">Đã xuất bản</option>
                        <option value="Bản nháp">Bản nháp</option>
                    </select>
                </div>
            </div>

            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 16px; margin-bottom: 16px;">
                <div>
                    <label style="display: block; font-size: 14px; margin-bottom: 6px; color: #374151;">Ảnh đại diện</label>
                    <input type="file" name="image" accept="image/*" style="width: 100%; font-size: 13px;">
                </div>
                <div>
                    <label style="display: block; font-size: 14px; margin-bottom: 6px; color: #374151;"><span style="color: red;">*</span> Ngày xuất bản</label>
                    <input type="date" name="created_at" value="<?= date('Y-m-d') ?>" style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; box-sizing: border-box;">
                </div>
            </div>

            <div style="margin-bottom: 16px;">
                <label style="display: block; font-size: 14px; margin-bottom: 6px; color: #374151;"><span style="color: red;">*</span> Tóm tắt</label>
                <textarea name="summary" required placeholder="Nhập tóm tắt bài viết ngắn gọn..." style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 8px; height: 60px; font-size: 14px; box-sizing: border-box; resize: vertical;"></textarea>
            </div>

            <div style="margin-bottom: 24px;">
                <label style="display: block; font-size: 14px; margin-bottom: 6px; color: #374151;"><span style="color: red;">*</span> Nội dung bài viết</label>
                <textarea name="content" required placeholder="Nhập nội dung chi tiết của bài viết tại đây..." style="width: 100%; padding: 10px; border: 1px solid #d1d5db; border-radius: 8px; height: 120px; font-size: 14px; box-sizing: border-box; resize: vertical;"></textarea>
            </div>

            <div style="display: flex; justify-content: flex-start; gap: 12px;">
                <button type="submit" name="action_add" style="background: #1d4ed8; color: white; border: none; padding: 10px 20px; border-radius: 8px; font-weight: 500; cursor: pointer; font-size: 14px;">Thêm mới</button>
                <button type="button" onclick="closeModal()" style="background: #ffffff; color: #374151; border: 1px solid #d1d5db; padding: 10px 20px; border-radius: 8px; font-weight: 500; cursor: pointer; font-size: 14px;">Hủy</button>
            </div>
        </form>
    </div>
</div>

<script>
function openModal() { document.getElementById('addPostModal').style.display = 'block'; }
function closeModal() { document.getElementById('addPostModal').style.display = 'none'; }
window.onclick = function(e) {
    var modal = document.getElementById('addPostModal');
    if (e.target == modal) { modal.style.display = 'none'; }
}
</script>

<?php include '../includes/footer.php'; ?>