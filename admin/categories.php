<?php
require_once '../config/config.php';
requireAdmin();

$db = Database::getInstance()->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $image = '';
        
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $upload_dir = '../uploads/categories/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $file_ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (in_array($file_ext, $allowed_ext)) {
                $file_name = uniqid() . '.' . $file_ext;
                $upload_path = $upload_dir . $file_name;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    $image = 'uploads/categories/' . $file_name;
                }
            }
        }
        
        $stmt = $db->prepare("INSERT INTO categories (name, description, image) VALUES (?, ?, ?)");
        if ($stmt->execute([$name, $description, $image])) {
            redirect('categories.php', 'เพิ่มหมวดหมู่สำเร็จ');
        }
    }
    elseif ($action === 'edit') {
        $id = $_POST['id'];
        $name = trim($_POST['name']);
        $description = trim($_POST['description']);
        $status = $_POST['status'];
        
        $image = $_POST['current_image'] ?? '';
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $upload_dir = '../uploads/categories/';
            if (!file_exists($upload_dir)) {
                mkdir($upload_dir, 0777, true);
            }
            $file_ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            $allowed_ext = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
            if (in_array($file_ext, $allowed_ext)) {
                $file_name = uniqid() . '.' . $file_ext;
                $upload_path = $upload_dir . $file_name;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_path)) {
                    $image = 'uploads/categories/' . $file_name;
                }
            }
        }
        
        $stmt = $db->prepare("UPDATE categories SET name=?, description=?, image=?, status=? WHERE id=?");
        if ($stmt->execute([$name, $description, $image, $status, $id])) {
            redirect('categories.php', 'แก้ไขหมวดหมู่สำเร็จ');
        }
    }
    elseif ($action === 'delete') {
        $id = $_POST['id'];
        $stmt = $db->prepare("DELETE FROM categories WHERE id = ?");
        if ($stmt->execute([$id])) {
            redirect('categories.php', 'ลบหมวดหมู่สำเร็จ');
        }
    }
}

$stmt = $db->query("SELECT c.*, COUNT(v.id) as vocab_count FROM categories c LEFT JOIN vocabulary v ON c.id = v.category_id GROUP BY c.id ORDER BY c.created_at DESC");
$categories = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการหมวดหมู่ - Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Kanit', sans-serif; background: #f8f9fa; display: flex; min-height: 100vh; }
        .sidebar { width: 260px; background: linear-gradient(180deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; position: fixed; height: 100vh; overflow-y: auto; }
        .sidebar-brand { display: flex; align-items: center; gap: 12px; padding: 20px 15px; font-size: 22px; font-weight: 700; margin-bottom: 30px; border-bottom: 1px solid rgba(255,255,255,0.2); }
        .nav-menu { list-style: none; }
        .nav-link { display: flex; align-items: center; gap: 12px; padding: 12px 15px; color: rgba(255,255,255,0.8); text-decoration: none; border-radius: 10px; transition: all 0.3s; margin-bottom: 5px; }
        .nav-link:hover, .nav-link.active { background: rgba(255,255,255,0.2); color: white; }
        .main-content { margin-left: 260px; flex: 1; padding: 30px; }
        .top-bar { background: white; padding: 20px 30px; border-radius: 15px; margin-bottom: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center; }
        .page-title { font-size: 28px; font-weight: 700; color: #333; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 12px 25px; border: none; border-radius: 10px; font-size: 14px; font-weight: 600; cursor: pointer; transition: all 0.3s; font-family: 'Kanit', sans-serif; }
        .btn-primary:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4); }
        .card { background: white; border-radius: 15px; padding: 25px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .card-title { font-size: 20px; font-weight: 600; margin-bottom: 20px; color: #333; display: flex; align-items: center; gap: 10px; }
        .categories-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(300px, 1fr)); gap: 20px; }
        .category-card { background: white; border: 2px solid #e9ecef; border-radius: 12px; padding: 20px; transition: all 0.3s; }
        .category-card:hover { border-color: #667eea; transform: translateY(-5px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        .category-image { width: 100%; height: 180px; object-fit: cover; border-radius: 10px; margin-bottom: 15px; background: #f8f9fa; }
        .category-name { font-size: 18px; font-weight: 700; color: #333; margin-bottom: 8px; }
        .category-desc { font-size: 14px; color: #666; margin-bottom: 12px; }
        .category-stats { display: flex; gap: 15px; margin-bottom: 15px; }
        .stat-badge { padding: 5px 12px; border-radius: 15px; font-size: 12px; font-weight: 600; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        .badge-info { background: #d1ecf1; color: #0c5460; }
        .category-actions { display: flex; gap: 8px; }
        .btn { padding: 8px 15px; border: none; border-radius: 8px; font-size: 14px; font-weight: 500; cursor: pointer; transition: all 0.3s; font-family: 'Kanit', sans-serif; flex: 1; }
        .btn-warning { background: #ffc107; color: #000; }
        .btn-danger { background: #dc3545; color: white; }
        .btn:hover { transform: translateY(-1px); opacity: 0.9; }
        .alert { padding: 15px 20px; border-radius: 10px; margin-bottom: 20px; display: none; }
        .alert-success { background: #d4edda; color: #155724; border-left: 4px solid #28a745; display: block; }
        .alert-danger { background: #f8d7da; color: #721c24; border-left: 4px solid #dc3545; display: block; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); overflow-y: auto; }
        .modal-content { background: white; margin: 3% auto; padding: 30px; border-radius: 15px; max-width: 600px; position: relative; }
        .close { position: absolute; right: 20px; top: 20px; font-size: 28px; font-weight: bold; color: #999; cursor: pointer; }
        .close:hover { color: #333; }
        .form-group { margin-bottom: 20px; }
        .form-label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; }
        .form-control { width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-family: 'Kanit', sans-serif; font-size: 14px; transition: border 0.3s; }
        .form-control:focus { outline: none; border-color: #667eea; }
        textarea.form-control { resize: vertical; min-height: 80px; }
        select.form-control { cursor: pointer; }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-brand"><i class="fas fa-shield-halved"></i> Admin Panel</div>
        <ul class="nav-menu">
            <li><a href="admin_dashboard.php" class="nav-link"><i class="fas fa-home"></i> แดชบอร์ด</a></li>
            <li><a href="users.php" class="nav-link"><i class="fas fa-users"></i> จัดการผู้ใช้</a></li>
            <li><a href="categories.php" class="nav-link active"><i class="fas fa-folder"></i> จัดการหมวดหมู่</a></li>
            <li><a href="vocabulary.php" class="nav-link"><i class="fas fa-book"></i> จัดการคำศัพท์</a></li>
            <li><a href="difficulty.php" class="nav-link"><i class="fas fa-sliders"></i> ระดับความยาก</a></li>
            <li><a href="themes.php" class="nav-link"><i class="fas fa-palette"></i> ธีม</a></li>
            <li><a href="../controllers/AuthController.php?action=logout" class="nav-link" style="margin-top: 20px; border-top: 1px solid rgba(255,255,255,0.2); padding-top: 20px;"><i class="fas fa-sign-out-alt"></i> ออกจากระบบ</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <div class="top-bar">
            <h1 class="page-title"><i class="fas fa-folder" style="color: #667eea;"></i> จัดการหมวดหมู่</h1>
            <button class="btn-primary" onclick="openAddModal()"><i class="fas fa-plus"></i> เพิ่มหมวดหมู่</button>
        </div>

        <?php displayMessage(); ?>

        <div class="card">
            <h3 class="card-title"><i class="fas fa-list"></i> หมวดหมู่ทั้งหมด (<?php echo count($categories); ?> หมวด)</h3>
            
            <?php if (count($categories) > 0): ?>
                <div class="categories-grid">
                    <?php foreach ($categories as $cat): ?>
                        <div class="category-card">
                            <?php if ($cat['image']): ?>
                                <img src="../<?php echo htmlspecialchars($cat['image']); ?>" alt="<?php echo htmlspecialchars($cat['name']); ?>" class="category-image">
                            <?php else: ?>
                                <div class="category-image" style="display: flex; align-items: center; justify-content: center; font-size: 48px; color: #dee2e6;">
                                    <i class="fas fa-folder"></i>
                                </div>
                            <?php endif; ?>
                            
                            <div class="category-name"><?php echo htmlspecialchars($cat['name']); ?></div>
                            <div class="category-desc"><?php echo htmlspecialchars($cat['description']); ?></div>
                            
                            <div class="category-stats">
                                <span class="stat-badge badge-info">
                                    <i class="fas fa-book"></i> <?php echo $cat['vocab_count']; ?> คำศัพท์
                                </span>
                                <span class="stat-badge <?php echo $cat['status'] === 'active' ? 'badge-success' : 'badge-danger'; ?>">
                                    <?php echo $cat['status'] === 'active' ? 'ใช้งาน' : 'ระงับ'; ?>
                                </span>
                            </div>
                            
                            <div class="category-actions">
                                <button class="btn btn-warning" onclick='openEditModal(<?php echo json_encode($cat); ?>)'>
                                    <i class="fas fa-edit"></i> แก้ไข
                                </button>
                                <button class="btn btn-danger" onclick="deleteCategory(<?php echo $cat['id']; ?>, '<?php echo addslashes($cat['name']); ?>')">
                                    <i class="fas fa-trash"></i> ลบ
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; color: #999;">
                    <i class="fas fa-folder" style="font-size: 48px; margin-bottom: 15px;"></i>
                    <p>ยังไม่มีหมวดหมู่ในระบบ</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Add Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeAddModal()">&times;</span>
            <h2 style="margin-bottom: 25px; color: #667eea;"><i class="fas fa-plus-circle"></i> เพิ่มหมวดหมู่ใหม่</h2>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add">
                
                <div class="form-group">
                    <label class="form-label">ชื่อหมวดหมู่</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">คำอธิบาย</label>
                    <textarea name="description" class="form-control" rows="3" required></textarea>
                </div>
                
                <div class="form-group">
                    <label class="form-label">รูปภาพ (ถ้ามี)</label>
                    <input type="file" name="image" class="form-control" accept="image/*">
                </div>
                
                <button type="submit" class="btn-primary" style="width: 100%; padding: 15px;">
                    <i class="fas fa-save"></i> บันทึก
                </button>
            </form>
        </div>
    </div>

    <!-- Edit Modal -->
    <div id="editModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeEditModal()">&times;</span>
            <h2 style="margin-bottom: 25px; color: #667eea;"><i class="fas fa-edit"></i> แก้ไขหมวดหมู่</h2>
            <form method="POST" enctype="multipart/form-data" id="editForm">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <input type="hidden" name="current_image" id="edit_current_image">
                
                <div class="form-group">
                    <label class="form-label">ชื่อหมวดหมู่</label>
                    <input type="text" name="name" id="edit_name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">คำอธิบาย</label>
                    <textarea name="description" id="edit_description" class="form-control" rows="3" required></textarea>
                </div>
                
                <div class="form-group">
                    <label class="form-label">รูปภาพใหม่ (ถ้าต้องการเปลี่ยน)</label>
                    <input type="file" name="image" class="form-control" accept="image/*">
                    <small style="color: #666; margin-top: 5px; display: block;">ถ้าไม่เลือกไฟล์ จะใช้รูปเดิม</small>
                </div>
                
                <div class="form-group">
                    <label class="form-label">สถานะ</label>
                    <select name="status" id="edit_status" class="form-control" required>
                        <option value="active">ใช้งาน</option>
                        <option value="inactive">ระงับ</option>
                    </select>
                </div>
                
                <button type="submit" class="btn-primary" style="width: 100%; padding: 15px;">
                    <i class="fas fa-save"></i> บันทึกการแก้ไข
                </button>
            </form>
        </div>
    </div>

    <!-- Delete Form -->
    <form method="POST" id="deleteForm" style="display: none;">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" id="delete_id">
    </form>

    <script>
        function openAddModal() {
            document.getElementById('addModal').style.display = 'block';
        }

        function closeAddModal() {
            document.getElementById('addModal').style.display = 'none';
        }

        function openEditModal(category) {
            document.getElementById('edit_id').value = category.id;
            document.getElementById('edit_name').value = category.name;
            document.getElementById('edit_description').value = category.description;
            document.getElementById('edit_current_image').value = category.image || '';
            document.getElementById('edit_status').value = category.status;
            document.getElementById('editModal').style.display = 'block';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function deleteCategory(id, name) {
            if (confirm('คุณต้องการลบหมวดหมู่ "' + name + '" หรือไม่?\n\nคำเตือน: คำศัพท์ทั้งหมดในหมวดหมู่นี้จะถูกลบด้วย')) {
                document.getElementById('delete_id').value = id;
                document.getElementById('deleteForm').submit();
            }
        }

        window.onclick = function(event) {
            const addModal = document.getElementById('addModal');
            const editModal = document.getElementById('editModal');
            if (event.target == addModal) {
                closeAddModal();
            }
            if (event.target == editModal) {
                closeEditModal();
            }
        }
    </script>
</body>
</html>