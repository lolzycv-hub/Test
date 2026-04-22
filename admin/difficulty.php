<?php
require_once '../config/config.php';
requireAdmin();

$db = Database::getInstance()->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $name = trim($_POST['name']);
        $pairs = intval($_POST['pairs']);
        $time_limit = intval($_POST['time_limit']);
        $base_score = intval($_POST['base_score']);
        $description = trim($_POST['description']);
        
        $stmt = $db->prepare("INSERT INTO difficulty_levels (name, pairs, time_limit, base_score, description) VALUES (?, ?, ?, ?, ?)");
        if ($stmt->execute([$name, $pairs, $time_limit, $base_score, $description])) {
            redirect('difficulty.php', 'เพิ่มระดับความยากสำเร็จ');
        }
    }
    elseif ($action === 'edit') {
        $id = $_POST['id'];
        $name = trim($_POST['name']);
        $pairs = intval($_POST['pairs']);
        $time_limit = intval($_POST['time_limit']);
        $base_score = intval($_POST['base_score']);
        $description = trim($_POST['description']);
        
        $stmt = $db->prepare("UPDATE difficulty_levels SET name=?, pairs=?, time_limit=?, base_score=?, description=? WHERE id=?");
        if ($stmt->execute([$name, $pairs, $time_limit, $base_score, $description, $id])) {
            redirect('difficulty.php', 'แก้ไขระดับความยากสำเร็จ');
        }
    }
    elseif ($action === 'delete') {
        $id = $_POST['level_id'];
        $stmt = $db->prepare("DELETE FROM difficulty_levels WHERE id = ?");
        if ($stmt->execute([$id])) {
            redirect('difficulty.php', 'ลบระดับความยากสำเร็จ');
        }
    }
}

$stmt = $db->query("SELECT * FROM difficulty_levels ORDER BY pairs ASC");
$levels = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการระดับความยาก - Admin</title>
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
        .table { width: 100%; border-collapse: collapse; }
        .table th { background: #f8f9fa; padding: 15px; text-align: left; font-weight: 600; color: #333; border-bottom: 2px solid #e9ecef; }
        .table td { padding: 15px; border-bottom: 1px solid #e9ecef; vertical-align: middle; }
        .table tr:hover { background: #f8f9fa; }
        .badge { padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 500; display: inline-block; }
        .badge-primary { background: #cfe2ff; color: #084298; }
        .badge-success { background: #d1e7dd; color: #0a3622; }
        .badge-warning { background: #fff3cd; color: #664d03; }
        .btn { padding: 8px 15px; border: none; border-radius: 8px; font-size: 14px; font-weight: 500; cursor: pointer; transition: all 0.3s; font-family: 'Kanit', sans-serif; margin-right: 5px; }
        .btn-edit { background: #ffc107; color: #000; }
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
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-brand"><i class="fas fa-shield-halved"></i> Admin Panel</div>
        <ul class="nav-menu">
            <li><a href="admin_dashboard.php" class="nav-link"><i class="fas fa-home"></i> แดชบอร์ด</a></li>
            <li><a href="users.php" class="nav-link"><i class="fas fa-users"></i> จัดการผู้ใช้</a></li>
            <li><a href="categories.php" class="nav-link"><i class="fas fa-folder"></i> จัดการหมวดหมู่</a></li>
            <li><a href="vocabulary.php" class="nav-link"><i class="fas fa-book"></i> จัดการคำศัพท์</a></li>
            <li><a href="difficulty.php" class="nav-link active"><i class="fas fa-sliders"></i> ระดับความยาก</a></li>
           
            <li><a href="themes.php" class="nav-link"><i class="fas fa-palette"></i> ธีม</a></li>
            <li><a href="../controllers/AuthController.php?action=logout" class="nav-link" style="margin-top: 20px; border-top: 1px solid rgba(255,255,255,0.2); padding-top: 20px;"><i class="fas fa-sign-out-alt"></i> ออกจากระบบ</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <div class="top-bar">
            <h1 class="page-title"><i class="fas fa-sliders" style="color: #667eea;"></i> จัดการระดับความยาก</h1>
            <button class="btn-primary" onclick="openAddModal()"><i class="fas fa-plus"></i> เพิ่มระดับ</button>
        </div>

        <?php displayMessage(); ?>

        <div class="card">
            <h3 class="card-title"><i class="fas fa-list"></i> ระดับความยากทั้งหมด (<?php echo count($levels); ?> ระดับ)</h3>
            
            <?php if (count($levels) > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>ชื่อระดับ</th>
                            <th>จำนวนคู่</th>
                            <th>เวลา (วินาที)</th>
                            <th>คะแนนพื้นฐาน</th>
                            <th>คำอธิบาย</th>
                            <th>จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($levels as $level): ?>
                            <tr>
                                <td><?php echo $level['id']; ?></td>
                                <td><strong><?php echo htmlspecialchars($level['name']); ?></strong> 
                                    <span class="badge badge-primary"><?php echo $level['pairs']; ?> คู่</span>
                                </td>
                                <td><span class="badge badge-success"><?php echo $level['pairs']; ?> คู่</span></td>
                                <td><?php echo $level['time_limit']; ?> วินาที</td>
                                <td><span class="badge badge-warning"><?php echo number_format($level['base_score']); ?> คะแนน</span></td>
                                <td><?php echo htmlspecialchars($level['description']); ?></td>
                                <td>
                                    <button class="btn btn-edit" onclick='openEditModal(<?php echo json_encode($level); ?>)'>
                                        <i class="fas fa-edit"></i> แก้ไข
                                    </button>
                                    <button class="btn btn-danger" onclick="deleteLevel(<?php echo $level['id']; ?>, '<?php echo addslashes($level['name']); ?>')">
                                        <i class="fas fa-trash"></i> ลบ
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; color: #999;">
                    <i class="fas fa-sliders" style="font-size: 48px; margin-bottom: 15px;"></i>
                    <p>ยังไม่มีระดับความยากในระบบ</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Add Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeAddModal()">&times;</span>
            <h2 style="margin-bottom: 25px; color: #667eea;"><i class="fas fa-plus-circle"></i> เพิ่มระดับความยากใหม่</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                
                <div class="form-group">
                    <label class="form-label">ชื่อระดับ</label>
                    <input type="text" name="name" class="form-control" required placeholder="เช่น ง่าย, ปานกลาง, ยาก">
                </div>
                
                <div class="form-group">
                    <label class="form-label">จำนวนคู่การ์ด</label>
                    <input type="number" name="pairs" class="form-control" min="1" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">เวลาจำกัด (วินาที)</label>
                    <input type="number" name="time_limit" class="form-control" min="0" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">คะแนนพื้นฐาน</label>
                    <input type="number" name="base_score" class="form-control" min="0" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">คำอธิบาย</label>
                    <textarea name="description" class="form-control" rows="3" required></textarea>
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
            <h2 style="margin-bottom: 25px; color: #667eea;"><i class="fas fa-edit"></i> แก้ไขระดับความยาก</h2>
            <form method="POST" id="editForm">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="id" id="edit_id">
                
                <div class="form-group">
                    <label class="form-label">ชื่อระดับ</label>
                    <input type="text" name="name" id="edit_name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">จำนวนคู่การ์ด</label>
                    <input type="number" name="pairs" id="edit_pairs" class="form-control" min="1" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">เวลาจำกัด (วินาที)</label>
                    <input type="number" name="time_limit" id="edit_time_limit" class="form-control" min="0" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">คะแนนพื้นฐาน</label>
                    <input type="number" name="base_score" id="edit_base_score" class="form-control" min="0" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">คำอธิบาย</label>
                    <textarea name="description" id="edit_description" class="form-control" rows="3" required></textarea>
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
        <input type="hidden" name="level_id" id="delete_level_id">
    </form>

    <script>
        function openAddModal() {
            document.getElementById('addModal').style.display = 'block';
        }

        function closeAddModal() {
            document.getElementById('addModal').style.display = 'none';
        }

        function openEditModal(level) {
            document.getElementById('edit_id').value = level.id;
            document.getElementById('edit_name').value = level.name;
            document.getElementById('edit_pairs').value = level.pairs;
            document.getElementById('edit_time_limit').value = level.time_limit;
            document.getElementById('edit_base_score').value = level.base_score;
            document.getElementById('edit_description').value = level.description;
            document.getElementById('editModal').style.display = 'block';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function deleteLevel(id, name) {
            if (confirm('คุณต้องการลบระดับ "' + name + '" หรือไม่?')) {
                document.getElementById('delete_level_id').value = id;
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