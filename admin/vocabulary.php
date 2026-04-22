<?php
require_once '../config/config.php';
requireAdmin();

$db = Database::getInstance()->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $category_id = $_POST['category_id'];
        $word = trim($_POST['word']);
        $translation = trim($_POST['translation']);
        $image = '';
        
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $upload_dir = '../uploads/vocabulary/';
            if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
            $file_ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                $file_name = uniqid() . '.' . $file_ext;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $file_name)) {
                    $image = 'uploads/vocabulary/' . $file_name;
                }
            }
        }
        
        $stmt = $db->prepare("INSERT INTO vocabulary (category_id, word, translation, image) VALUES (?, ?, ?, ?)");
        if ($stmt->execute([$category_id, $word, $translation, $image])) {
            redirect('vocabulary.php', 'เพิ่มคำศัพท์สำเร็จ');
        }
    }
    elseif ($action === 'edit') {
        $id = $_POST['id'];
        $category_id = $_POST['category_id'];
        $word = trim($_POST['word']);
        $translation = trim($_POST['translation']);
        $image = $_POST['current_image'] ?? '';
        
        if (isset($_FILES['image']) && $_FILES['image']['error'] === 0) {
            $upload_dir = '../uploads/vocabulary/';
            if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
            $file_ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
            if (in_array($file_ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'])) {
                $file_name = uniqid() . '.' . $file_ext;
                if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $file_name)) {
                    $image = 'uploads/vocabulary/' . $file_name;
                }
            }
        }
        
        $stmt = $db->prepare("UPDATE vocabulary SET category_id=?, word=?, translation=?, image=? WHERE id=?");
        if ($stmt->execute([$category_id, $word, $translation, $image, $id])) {
            redirect('vocabulary.php', 'แก้ไขคำศัพท์สำเร็จ');
        }
    }
    elseif ($action === 'delete') {
        $id = $_POST['vocab_id'];
        $stmt = $db->prepare("DELETE FROM vocabulary WHERE id = ?");
        if ($stmt->execute([$id])) {
            redirect('vocabulary.php', 'ลบคำศัพท์สำเร็จ');
        }
    }
}

// Get filter
$category_filter = $_GET['category'] ?? '';
$search = $_GET['search'] ?? '';

// Build query
$query = "SELECT v.*, c.name as category_name FROM vocabulary v LEFT JOIN categories c ON v.category_id = c.id WHERE 1=1";
$params = [];

if ($category_filter) {
    $query .= " AND v.category_id = ?";
    $params[] = $category_filter;
}

if ($search) {
    $query .= " AND (v.word LIKE ? OR v.translation LIKE ?)";
    $params[] = "%$search%";
    $params[] = "%$search%";
}

$query .= " ORDER BY v.id DESC";
$stmt = $db->prepare($query);
$stmt->execute($params);
$vocabularies = $stmt->fetchAll();

// Get categories for filter and form
$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการคำศัพท์ - Admin</title>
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
        .filters { display: flex; gap: 15px; margin-bottom: 20px; flex-wrap: wrap; }
        .filter-group { flex: 1; min-width: 200px; }
        .filter-label { display: block; margin-bottom: 5px; font-weight: 600; color: #333; font-size: 14px; }
        .filter-input { width: 100%; padding: 10px; border: 2px solid #e9ecef; border-radius: 8px; font-family: 'Kanit', sans-serif; }
        .table { width: 100%; border-collapse: collapse; }
        .table th { background: #f8f9fa; padding: 15px; text-align: left; font-weight: 600; color: #333; border-bottom: 2px solid #e9ecef; }
        .table td { padding: 15px; border-bottom: 1px solid #e9ecef; vertical-align: middle; }
        .table tr:hover { background: #f8f9fa; }
        .vocab-img { width: 60px; height: 60px; object-fit: cover; border-radius: 8px; background: #f8f9fa; }
        .badge { padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 500; display: inline-block; }
        .badge-info { background: #d1ecf1; color: #0c5460; }
        .badge-success { background: #d4edda; color: #155724; }
        .btn { padding: 8px 15px; border: none; border-radius: 8px; font-size: 14px; font-weight: 500; cursor: pointer; transition: all 0.3s; font-family: 'Kanit', sans-serif; margin-right: 5px; }
        .btn-warning { background: #ffc107; color: #000; }
        .btn-danger { background: #dc3545; color: white; }
        .btn:hover { transform: translateY(-1px); opacity: 0.9; }
        .alert { padding: 15px 20px; border-radius: 10px; margin-bottom: 20px; display: none; }
        .alert-success { background: #d4edda; color: #155724; border-left: 4px solid #28a745; display: block; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); overflow-y: auto; }
        .modal-content { background: white; margin: 3% auto; padding: 30px; border-radius: 15px; max-width: 600px; position: relative; }
        .close { position: absolute; right: 20px; top: 20px; font-size: 28px; font-weight: bold; color: #999; cursor: pointer; }
        .close:hover { color: #333; }
        .form-group { margin-bottom: 20px; }
        .form-label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; }
        .form-control { width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-family: 'Kanit', sans-serif; font-size: 14px; transition: border 0.3s; }
        .form-control:focus { outline: none; border-color: #667eea; }
        select.form-control { cursor: pointer; }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-brand"><i class="fas fa-shield-halved"></i> Admin Panel</div>
        <ul class="nav-menu">
            <li><a href="admin_dashboard.php" class="nav-link"><i class="fas fa-home"></i> แดชบอร์ด</a></li>
            <li><a href="users.php" class="nav-link"><i class="fas fa-users"></i> จัดการผู้ใช้</a></li>
            <li><a href="categories.php" class="nav-link"><i class="fas fa-folder"></i> จัดการหมวดหมู่</a></li>
            <li><a href="vocabulary.php" class="nav-link active"><i class="fas fa-book"></i> จัดการคำศัพท์</a></li>
            <li><a href="difficulty.php" class="nav-link"><i class="fas fa-sliders"></i> ระดับความยาก</a></li>
        
            <li><a href="themes.php" class="nav-link"><i class="fas fa-palette"></i> ธีม</a></li>
            <li><a href="../controllers/AuthController.php?action=logout" class="nav-link" style="margin-top: 20px; border-top: 1px solid rgba(255,255,255,0.2); padding-top: 20px;"><i class="fas fa-sign-out-alt"></i> ออกจากระบบ</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <div class="top-bar">
            <h1 class="page-title"><i class="fas fa-book" style="color: #667eea;"></i> จัดการคำศัพท์</h1>
            <button class="btn-primary" onclick="openAddModal()"><i class="fas fa-plus"></i> เพิ่มคำศัพท์</button>
        </div>

        <?php displayMessage(); ?>

        <div class="card">
            <h3 class="card-title"><i class="fas fa-filter"></i> ค้นหาและกรอง</h3>
            <form method="GET" class="filters">
                <div class="filter-group">
                    <label class="filter-label">หมวดหมู่</label>
                    <select name="category" class="filter-input" onchange="this.form.submit()">
                        <option value="">ทั้งหมด</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>" <?php echo $category_filter == $cat['id'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="filter-group">
                    <label class="filter-label">ค้นหา</label>
                    <input type="text" name="search" class="filter-input" placeholder="ค้นหาคำศัพท์..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                <div class="filter-group" style="display: flex; align-items: flex-end;">
                    <button type="submit" class="btn-primary" style="width: 100%;"><i class="fas fa-search"></i> ค้นหา</button>
                </div>
            </form>
        </div>

        <div class="card">
            <h3 class="card-title"><i class="fas fa-list"></i> คำศัพท์ทั้งหมด (<?php echo count($vocabularies); ?> คำ)</h3>
            
            <?php if (count($vocabularies) > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>รูป</th>
                            <th>รูป</th>
                            <th>คำศัพท์</th>
                            <th>คำแปล</th>
                            <th>หมวดหมู่</th>
                            <th>สถานะ</th>
                            <th>จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($vocabularies as $vocab): ?>
                            <tr>
                                <td><?php echo $vocab['id']; ?></td>
                                <td>
                                    <?php if ($vocab['image']): ?>
                                        <img src="../<?php echo htmlspecialchars($vocab['image']); ?>" class="vocab-img" alt="<?php echo htmlspecialchars($vocab['word']); ?>">
                                    <?php else: ?>
                                        <div class="vocab-img" style="display: flex; align-items: center; justify-content: center; color: #dee2e6;">
                                            <i class="fas fa-image"></i>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td><strong><?php echo htmlspecialchars($vocab['word']); ?></strong></td>
                                <td><?php echo htmlspecialchars($vocab['translation']); ?></td>
                                <td><span class="badge badge-info"><?php echo htmlspecialchars($vocab['category_name']); ?></span></td>
                                <td><span class="badge badge-success">ใช้งาน</span></td>
                                <td>
                                    <button class="btn btn-warning" onclick='openEditModal(<?php echo json_encode($vocab); ?>)'>
                                        <i class="fas fa-edit"></i> แก้ไข
                                    </button>
                                    <button class="btn btn-danger" onclick="deleteVocab(<?php echo $vocab['id']; ?>, '<?php echo addslashes($vocab['word']); ?>')">
                                        <i class="fas fa-trash"></i> ลบ
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; color: #999;">
                    <i class="fas fa-book" style="font-size: 48px; margin-bottom: 15px;"></i>
                    <p>ไม่พบคำศัพท์</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Add Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeAddModal()">&times;</span>
            <h2 style="margin-bottom: 25px; color: #667eea;"><i class="fas fa-plus-circle"></i> เพิ่มคำศัพท์ใหม่</h2>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add">
                
                <div class="form-group">
                    <label class="form-label">หมวดหมู่</label>
                    <select name="category_id" class="form-control" required>
                        <option value="">เลือกหมวดหมู่</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">คำศัพท์ (อังกฤษ)</label>
                    <input type="text" name="word" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">คำแปล (ไทย)</label>
                    <input type="text" name="translation" class="form-control" required>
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
            <h2 style="margin-bottom: 25px; color: #667eea;"><i class="fas fa-edit"></i> แก้ไขคำศัพท์</h2>
            <form method="POST" enctype="multipart/form-data" id="editForm">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                <input type="hidden" name="current_image" id="edit_current_image">
                
                <div class="form-group">
                    <label class="form-label">หมวดหมู่</label>
                    <select name="category_id" id="edit_category_id" class="form-control" required>
                        <option value="">เลือกหมวดหมู่</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">คำศัพท์ (อังกฤษ)</label>
                    <input type="text" name="word" id="edit_word" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">คำแปล (ไทย)</label>
                    <input type="text" name="translation" id="edit_translation" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">รูปภาพใหม่ (ถ้าต้องการเปลี่ยน)</label>
                    <input type="file" name="image" class="form-control" accept="image/*">
                    <small style="color: #666; margin-top: 5px; display: block;">ถ้าไม่เลือกไฟล์ จะใช้รูปเดิม</small>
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
        <input type="hidden" name="vocab_id" id="delete_vocab_id">
    </form>

    <script>
        function openAddModal() {
            document.getElementById('addModal').style.display = 'block';
        }

        function closeAddModal() {
            document.getElementById('addModal').style.display = 'none';
        }

        function openEditModal(vocab) {
            document.getElementById('edit_id').value = vocab.id;
            document.getElementById('edit_category_id').value = vocab.category_id;
            document.getElementById('edit_word').value = vocab.word;
            document.getElementById('edit_translation').value = vocab.translation;
            document.getElementById('edit_current_image').value = vocab.image || '';
            document.getElementById('editModal').style.display = 'block';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function deleteVocab(id, word) {
            if (confirm('คุณต้องการลบคำศัพท์ "' + word + '" หรือไม่?')) {
                document.getElementById('delete_vocab_id').value = id;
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