<?php
require_once '../config/config.php';
requireAdmin();

$db = Database::getInstance()->getConnection();

// Handle stage actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $category_id = $_POST['category_id'];
        $difficulty_id = $_POST['difficulty_id'];
        $stage_number = $_POST['stage_number'];
        $stage_name = $_POST['stage_name'];
        $required_score = $_POST['required_score'];
        $time_limit = $_POST['time_limit'];
        
        $stmt = $db->prepare("INSERT INTO stages (category_id, difficulty_id, stage_number, stage_name, required_score, time_limit) VALUES (?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$category_id, $difficulty_id, $stage_number, $stage_name, $required_score, $time_limit])) {
            redirect('stages.php', 'เพิ่มด่านสำเร็จ');
        }
    } 
    elseif ($action === 'edit') {
        $id = $_POST['stage_id'];
        $category_id = $_POST['category_id'];
        $difficulty_id = $_POST['difficulty_id'];
        $stage_number = $_POST['stage_number'];
        $stage_name = $_POST['stage_name'];
        $required_score = $_POST['required_score'];
        $time_limit = $_POST['time_limit'];
        
        $stmt = $db->prepare("UPDATE stages SET category_id=?, difficulty_id=?, stage_number=?, stage_name=?, required_score=?, time_limit=? WHERE id=?");
        if ($stmt->execute([$category_id, $difficulty_id, $stage_number, $stage_name, $required_score, $time_limit, $id])) {
            redirect('stages.php', 'แก้ไขด่านสำเร็จ');
        }
    } 
    elseif ($action === 'delete') {
        $id = $_POST['stage_id'];
        $stmt = $db->prepare("DELETE FROM stages WHERE id = ?");
        if ($stmt->execute([$id])) {
            redirect('stages.php', 'ลบด่านสำเร็จ');
        }
    }
}

// Get all stages with category and difficulty info
$stmt = $db->query("
    SELECT s.*, c.name as category_name, d.name as difficulty_name, d.pairs
    FROM stages s
    LEFT JOIN categories c ON s.category_id = c.id
    LEFT JOIN difficulty_levels d ON s.difficulty_id = d.id
    ORDER BY s.category_id, s.difficulty_id, s.stage_number
");
$stages = $stmt->fetchAll();

// Get categories for form
$categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();

// Get difficulty levels for form
$difficulties = $db->query("SELECT * FROM difficulty_levels ORDER BY pairs")->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการด่าน - Admin</title>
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
        .info-box { background: #e7f3ff; border-left: 4px solid #2196F3; padding: 15px 20px; border-radius: 8px; margin-bottom: 20px; }
        .info-box i { color: #2196F3; margin-right: 10px; }
        .table { width: 100%; border-collapse: collapse; }
        .table th { background: #f8f9fa; padding: 15px; text-align: left; font-weight: 600; color: #333; border-bottom: 2px solid #e9ecef; }
        .table td { padding: 15px; border-bottom: 1px solid #e9ecef; vertical-align: middle; }
        .table tr:hover { background: #f8f9fa; }
        .badge { padding: 6px 12px; border-radius: 20px; font-size: 12px; font-weight: 500; display: inline-block; }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        .badge-primary { background: #cfe2ff; color: #084298; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-info { background: #d1ecf1; color: #0c5460; }
        .btn { padding: 8px 15px; border: none; border-radius: 8px; font-size: 14px; font-weight: 500; cursor: pointer; transition: all 0.3s; font-family: 'Kanit', sans-serif; margin-right: 5px; }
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
            <li><a href="vocabulary.php" class="nav-link"><i class="fas fa-book"></i> จัดการคำศัพท์</a></li>
            <li><a href="difficulty.php" class="nav-link"><i class="fas fa-sliders"></i> ระดับความยาก</a></li>
            
            <li><a href="themes.php" class="nav-link"><i class="fas fa-palette"></i> ธีม</a></li>
            <li><a href="../controllers/AuthController.php?action=logout" class="nav-link" style="margin-top: 20px; border-top: 1px solid rgba(255,255,255,0.2); padding-top: 20px;"><i class="fas fa-sign-out-alt"></i> ออกจากระบบ</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <div class="top-bar">
            <h1 class="page-title"><i class="fas fa-layer-group" style="color: #667eea;"></i> จัดการด่าน</h1>
            <button class="btn-primary" onclick="openAddModal()"><i class="fas fa-plus"></i> เพิ่มด่าน</button>
        </div>

        <?php displayMessage(); ?>

        <div class="info-box">
            <i class="fas fa-info-circle"></i>
            <strong>หมายเหตุ:</strong> ด่าน (Stages) คือระบบการจัดเกมแบบมีขั้นตอน ผู้เล่นต้องผ่านด่านก่อนหน้าจึงจะเล่นด่านถัดไปได้ 
            แต่ละด่านจะมีคะแนนขั้นต่ำที่ต้องทำได้และเวลาจำกัด
        </div>

        <div class="card">
            <h3 class="card-title"><i class="fas fa-list"></i> รายการด่านทั้งหมด (<?php echo count($stages); ?> ด่าน)</h3>
            
            <?php if (count($stages) > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>ด่านที่</th>
                            <th>ชื่อด่าน</th>
                            <th>หมวดหมู่</th>
                            <th>ระดับ</th>
                            <th>คู่การ์ด</th>
                            <th>คะแนนขั้นต่ำ</th>
                            <th>เวลาจำกัด</th>
                            <th>จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($stages as $stage): ?>
                            <tr>
                                <td><span class="badge badge-primary">Stage <?php echo $stage['stage_number']; ?></span></td>
                                <td><strong><?php echo htmlspecialchars($stage['stage_name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($stage['category_name']); ?></td>
                                <td><?php echo htmlspecialchars($stage['difficulty_name']); ?></td>
                                <td><span class="badge badge-info"><?php echo $stage['pairs']; ?> คู่</span></td>
                                <td><span class="badge badge-warning"><?php echo number_format($stage['required_score']); ?> คะแนน</span></td>
                                <td><?php echo $stage['time_limit'] ? $stage['time_limit'] . ' วินาที' : 'ไม่จำกัด'; ?></td>
                                <td>
                                    <button class="btn btn-warning" onclick='openEditModal(<?php echo json_encode($stage); ?>)'>
                                        <i class="fas fa-edit"></i> แก้ไข
                                    </button>
                                    <button class="btn btn-danger" onclick="deleteStage(<?php echo $stage['id']; ?>, '<?php echo addslashes($stage['stage_name']); ?>')">
                                        <i class="fas fa-trash"></i> ลบ
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; color: #999;">
                    <i class="fas fa-layer-group" style="font-size: 48px; margin-bottom: 15px;"></i>
                    <p>ยังไม่มีด่านในระบบ</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Add Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeAddModal()">&times;</span>
            <h2 style="margin-bottom: 25px; color: #667eea;"><i class="fas fa-plus-circle"></i> เพิ่มด่านใหม่</h2>
            <form method="POST">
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
                    <label class="form-label">ระดับความยาก</label>
                    <select name="difficulty_id" class="form-control" required>
                        <option value="">เลือกระดับความยาก</option>
                        <?php foreach ($difficulties as $diff): ?>
                            <option value="<?php echo $diff['id']; ?>"><?php echo htmlspecialchars($diff['name']); ?> (<?php echo $diff['pairs']; ?> คู่)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">ลำดับด่าน</label>
                    <input type="number" name="stage_number" class="form-control" min="1" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">ชื่อด่าน</label>
                    <input type="text" name="stage_name" class="form-control" required placeholder="เช่น ด่านฝึกหัด, ด่านมือใหม่">
                </div>
                
                <div class="form-group">
                    <label class="form-label">คะแนนขั้นต่ำที่ต้องทำได้</label>
                    <input type="number" name="required_score" class="form-control" min="0" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">เวลาจำกัด (วินาที)</label>
                    <input type="number" name="time_limit" class="form-control" min="0" placeholder="0 = ไม่จำกัดเวลา">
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
            <h2 style="margin-bottom: 25px; color: #667eea;"><i class="fas fa-edit"></i> แก้ไขด่าน</h2>
            <form method="POST" id="editForm">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="stage_id" id="edit_stage_id">
                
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
                    <label class="form-label">ระดับความยาก</label>
                    <select name="difficulty_id" id="edit_difficulty_id" class="form-control" required>
                        <option value="">เลือกระดับความยาก</option>
                        <?php foreach ($difficulties as $diff): ?>
                            <option value="<?php echo $diff['id']; ?>"><?php echo htmlspecialchars($diff['name']); ?> (<?php echo $diff['pairs']; ?> คู่)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">ลำดับด่าน</label>
                    <input type="number" name="stage_number" id="edit_stage_number" class="form-control" min="1" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">ชื่อด่าน</label>
                    <input type="text" name="stage_name" id="edit_stage_name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">คะแนนขั้นต่ำที่ต้องทำได้</label>
                    <input type="number" name="required_score" id="edit_required_score" class="form-control" min="0" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">เวลาจำกัด (วินาที)</label>
                    <input type="number" name="time_limit" id="edit_time_limit" class="form-control" min="0">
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
        <input type="hidden" name="stage_id" id="delete_stage_id">
    </form>

    <script>
        function openAddModal() {
            document.getElementById('addModal').style.display = 'block';
        }

        function closeAddModal() {
            document.getElementById('addModal').style.display = 'none';
        }

        function openEditModal(stage) {
            document.getElementById('edit_stage_id').value = stage.id;
            document.getElementById('edit_category_id').value = stage.category_id;
            document.getElementById('edit_difficulty_id').value = stage.difficulty_id;
            document.getElementById('edit_stage_number').value = stage.stage_number;
            document.getElementById('edit_stage_name').value = stage.stage_name;
            document.getElementById('edit_required_score').value = stage.required_score;
            document.getElementById('edit_time_limit').value = stage.time_limit;
            document.getElementById('editModal').style.display = 'block';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function deleteStage(id, name) {
            if (confirm('คุณต้องการลบด่าน "' + name + '" หรือไม่?')) {
                document.getElementById('delete_stage_id').value = id;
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