<?php
require_once '../config/config.php';
requireAdmin();

$db = Database::getInstance()->getConnection();

// Handle item actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $name = $_POST['name'];
        $description = $_POST['description'];
        $cost = $_POST['cost'];
        $effect = $_POST['effect'];
        $effect_value = $_POST['effect_value'];
        $icon = $_POST['icon'];
        $usage_limit = $_POST['usage_limit'];
        
        $stmt = $db->prepare("INSERT INTO items (name, description, cost, effect, effect_value, icon, usage_limit) VALUES (?, ?, ?, ?, ?, ?, ?)");
        if ($stmt->execute([$name, $description, $cost, $effect, $effect_value, $icon, $usage_limit])) {
            redirect('items.php', 'เพิ่มไอเทมสำเร็จ');
        }
    } 
    elseif ($action === 'edit') {
        $id = $_POST['item_id'];
        $name = $_POST['name'];
        $description = $_POST['description'];
        $cost = $_POST['cost'];
        $effect = $_POST['effect'];
        $effect_value = $_POST['effect_value'];
        $icon = $_POST['icon'];
        $usage_limit = $_POST['usage_limit'];
        $status = $_POST['status'];
        
        $stmt = $db->prepare("UPDATE items SET name=?, description=?, cost=?, effect=?, effect_value=?, icon=?, usage_limit=?, status=? WHERE id=?");
        if ($stmt->execute([$name, $description, $cost, $effect, $effect_value, $icon, $usage_limit, $status, $id])) {
            redirect('items.php', 'แก้ไขไอเทมสำเร็จ');
        }
    } 
    elseif ($action === 'delete') {
        $id = $_POST['item_id'];
        $stmt = $db->prepare("DELETE FROM items WHERE id = ?");
        if ($stmt->execute([$id])) {
            redirect('items.php', 'ลบไอเทมสำเร็จ');
        }
    }
}

// Get all items
$stmt = $db->query("SELECT * FROM items ORDER BY cost ASC");
$items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>จัดการไอเทม - Admin</title>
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
        .badge-success { background: #d4edda; color: #155724; }
        .badge-danger { background: #f8d7da; color: #721c24; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .btn { padding: 8px 15px; border: none; border-radius: 8px; font-size: 14px; font-weight: 500; cursor: pointer; transition: all 0.3s; font-family: 'Kanit', sans-serif; margin-right: 5px; }
        .btn-warning { background: #ffc107; color: #000; }
        .btn-danger { background: #dc3545; color: white; }
        .btn:hover { transform: translateY(-1px); opacity: 0.9; }
        .alert { padding: 15px 20px; border-radius: 10px; margin-bottom: 20px; display: none; }
        .alert-success { background: #d4edda; color: #155724; border-left: 4px solid #28a745; display: block; }
        .alert-danger { background: #f8d7da; color: #721c24; border-left: 4px solid #dc3545; display: block; }
        .modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); }
        .modal-content { background: white; margin: 5% auto; padding: 30px; border-radius: 15px; max-width: 600px; position: relative; }
        .close { position: absolute; right: 20px; top: 20px; font-size: 28px; font-weight: bold; color: #999; cursor: pointer; }
        .close:hover { color: #333; }
        .form-group { margin-bottom: 20px; }
        .form-label { display: block; margin-bottom: 8px; font-weight: 600; color: #333; }
        .form-control { width: 100%; padding: 12px; border: 2px solid #e9ecef; border-radius: 8px; font-family: 'Kanit', sans-serif; font-size: 14px; transition: border 0.3s; }
        .form-control:focus { outline: none; border-color: #667eea; }
        select.form-control { cursor: pointer; }
        .item-icon-display { font-size: 32px; text-align: center; margin: 10px 0; }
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
            <h1 class="page-title"><i class="fas fa-gift" style="color: #667eea;"></i> จัดการไอเทม</h1>
            <button class="btn-primary" onclick="openAddModal()"><i class="fas fa-plus"></i> เพิ่มไอเทม</button>
        </div>

        <?php displayMessage(); ?>

        <div class="card">
            <h3 class="card-title"><i class="fas fa-list"></i> รายการไอเทมทั้งหมด (<?php echo count($items); ?> รายการ)</h3>
            
            <?php if (count($items) > 0): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>ไอคอน</th>
                            <th>ชื่อไอเทม</th>
                            <th>คำอธิบาย</th>
                            <th>ราคา</th>
                            <th>ผลกระทบ</th>
                            <th>ค่าผลกระทบ</th>
                            <th>จำกัดการใช้</th>
                            <th>สถานะ</th>
                            <th>จัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $item): ?>
                            <tr>
                                <td style="font-size: 24px; text-align: center;"><?php echo $item['icon']; ?></td>
                                <td><strong><?php echo htmlspecialchars($item['name']); ?></strong></td>
                                <td><?php echo htmlspecialchars($item['description']); ?></td>
                                <td><span class="badge badge-warning"><?php echo number_format($item['cost']); ?> คะแนน</span></td>
                                <td><?php echo htmlspecialchars($item['effect']); ?></td>
                                <td><?php echo $item['effect_value']; ?></td>
                                <td><?php echo $item['usage_limit']; ?></td>
                                <td>
                                    <?php if ($item['status'] === 'active'): ?>
                                        <span class="badge badge-success">ใช้งาน</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">ระงับ</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn btn-warning" onclick='openEditModal(<?php echo json_encode($item); ?>)'>
                                        <i class="fas fa-edit"></i> แก้ไข
                                    </button>
                                    <button class="btn btn-danger" onclick="deleteItem(<?php echo $item['id']; ?>, '<?php echo addslashes($item['name']); ?>')">
                                        <i class="fas fa-trash"></i> ลบ
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; color: #999;">
                    <i class="fas fa-gift" style="font-size: 48px; margin-bottom: 15px;"></i>
                    <p>ยังไม่มีไอเทมในระบบ</p>
                </div>
            <?php endif; ?>
        </div>
    </main>

    <!-- Add Modal -->
    <div id="addModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeAddModal()">&times;</span>
            <h2 style="margin-bottom: 25px; color: #667eea;"><i class="fas fa-plus-circle"></i> เพิ่มไอเทมใหม่</h2>
            <form method="POST">
                <input type="hidden" name="action" value="add">
                
                <div class="form-group">
                    <label class="form-label">ชื่อไอเทม</label>
                    <input type="text" name="name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">คำอธิบาย</label>
                    <textarea name="description" class="form-control" rows="3" required></textarea>
                </div>
                
                <div class="form-group">
                    <label class="form-label">ราคา (คะแนน)</label>
                    <input type="number" name="cost" class="form-control" min="0" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">ประเภทผลกระทบ</label>
                    <select name="effect" class="form-control" required>
                        <option value="reveal_pair">เปิดคู่ที่ตรงกัน</option>
                        <option value="time_bonus">ลดเวลา</option>
                        <option value="score_bonus">เพิ่มคะแนน</option>
                        <option value="hint">แสดงคำใบ้</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">ค่าผลกระทบ</label>
                    <input type="number" name="effect_value" class="form-control" min="1" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">ไอคอน (Emoji)</label>
                    <input type="text" name="icon" class="form-control" maxlength="4" required placeholder="🎁">
                </div>
                
                <div class="form-group">
                    <label class="form-label">จำกัดการใช้งาน (ต่อเกม)</label>
                    <input type="number" name="usage_limit" class="form-control" min="1" value="1" required>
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
            <h2 style="margin-bottom: 25px; color: #667eea;"><i class="fas fa-edit"></i> แก้ไขไอเทม</h2>
            <form method="POST" id="editForm">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="item_id" id="edit_item_id">
                
                <div class="form-group">
                    <label class="form-label">ชื่อไอเทม</label>
                    <input type="text" name="name" id="edit_name" class="form-control" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">คำอธิบาย</label>
                    <textarea name="description" id="edit_description" class="form-control" rows="3" required></textarea>
                </div>
                
                <div class="form-group">
                    <label class="form-label">ราคา (คะแนน)</label>
                    <input type="number" name="cost" id="edit_cost" class="form-control" min="0" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">ประเภทผลกระทบ</label>
                    <select name="effect" id="edit_effect" class="form-control" required>
                        <option value="reveal_pair">เปิดคู่ที่ตรงกัน</option>
                        <option value="time_bonus">ลดเวลา</option>
                        <option value="score_bonus">เพิ่มคะแนน</option>
                        <option value="hint">แสดงคำใบ้</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label class="form-label">ค่าผลกระทบ</label>
                    <input type="number" name="effect_value" id="edit_effect_value" class="form-control" min="1" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">ไอคอน (Emoji)</label>
                    <input type="text" name="icon" id="edit_icon" class="form-control" maxlength="4" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">จำกัดการใช้งาน (ต่อเกม)</label>
                    <input type="number" name="usage_limit" id="edit_usage_limit" class="form-control" min="1" required>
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
        <input type="hidden" name="item_id" id="delete_item_id">
    </form>

    <script>
        function openAddModal() {
            document.getElementById('addModal').style.display = 'block';
        }

        function closeAddModal() {
            document.getElementById('addModal').style.display = 'none';
        }

        function openEditModal(item) {
            document.getElementById('edit_item_id').value = item.id;
            document.getElementById('edit_name').value = item.name;
            document.getElementById('edit_description').value = item.description;
            document.getElementById('edit_cost').value = item.cost;
            document.getElementById('edit_effect').value = item.effect;
            document.getElementById('edit_effect_value').value = item.effect_value;
            document.getElementById('edit_icon').value = item.icon;
            document.getElementById('edit_usage_limit').value = item.usage_limit;
            document.getElementById('edit_status').value = item.status;
            document.getElementById('editModal').style.display = 'block';
        }

        function closeEditModal() {
            document.getElementById('editModal').style.display = 'none';
        }

        function deleteItem(id, name) {
            if (confirm('คุณต้องการลบไอเทม "' + name + '" หรือไม่?')) {
                document.getElementById('delete_item_id').value = id;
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
    ศิริพร หุ้มแพร
</body>
</html>