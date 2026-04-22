<?php
require_once '../config/config.php';
requireAdmin();

$db = Database::getInstance()->getConnection();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';
    
    if ($action === 'add') {
        $name = trim($_POST['name']);
        $start_date = $_POST['start_date'] ?: NULL;
        $end_date = $_POST['end_date'] ?: NULL;
        $background_color = $_POST['background_color'];
        $primary_color = $_POST['primary_color'];
        $secondary_color = $_POST['secondary_color'];
        
        // Handle background image upload
        $background_image = '';
        if (isset($_FILES['background_image']) && $_FILES['background_image']['error'] === 0) {
            $upload_dir = '../uploads/themes/';
            if (!file_exists($upload_dir)) mkdir($upload_dir, 0777, true);
            
            $file_ext = strtolower(pathinfo($_FILES['background_image']['name'], PATHINFO_EXTENSION));
            if (in_array($file_ext, ['jpg', 'jpeg', 'png', 'webp'])) {
                $file_name = uniqid() . '.' . $file_ext;
                if (move_uploaded_file($_FILES['background_image']['tmp_name'], $upload_dir . $file_name)) {
                    $background_image = 'uploads/themes/' . $file_name;
                }
            }
        }
        
        try {
            $stmt = $db->prepare("INSERT INTO themes (name, start_date, end_date, background_color, background_image, primary_color, secondary_color, is_active, status) VALUES (?, ?, ?, ?, ?, ?, ?, FALSE, 'active')");
            $stmt->execute([$name, $start_date, $end_date, $background_color, $background_image, $primary_color, $secondary_color]);
            redirect('themes.php', 'เพิ่มธีมสำเร็จ!');
        } catch (PDOException $e) {
            $error = 'Error: ' . $e->getMessage();
        }
        
    } elseif ($action === 'activate') {
        $theme_id = $_POST['theme_id'];
        try {
            $db->exec("UPDATE themes SET is_active = FALSE");
            $stmt = $db->prepare("UPDATE themes SET is_active = TRUE WHERE id = ?");
            $stmt->execute([$theme_id]);
            redirect('themes.php', 'เปิดใช้งานธีมสำเร็จ!');
        } catch (PDOException $e) {
            $error = 'Error: ' . $e->getMessage();
        }
        
    } elseif ($action === 'delete') {
        $theme_id = $_POST['theme_id'];
        try {
            $stmt = $db->prepare("DELETE FROM themes WHERE id = ? AND is_active = FALSE");
            $stmt->execute([$theme_id]);
            
            if ($stmt->rowCount() > 0) {
                redirect('themes.php', 'ลบธีมสำเร็จ');
            } else {
                redirect('themes.php', 'ไม่สามารถลบธีมที่กำลังใช้งานได้', 'error');
            }
        } catch (PDOException $e) {
            redirect('themes.php', 'เกิดข้อผิดพลาด: ' . $e->getMessage(), 'error');
        }
    } elseif ($action === 'edit') {
    $id = $_POST['id'];
    $primary_color = $_POST['primary_color'];
    $secondary_color = $_POST['secondary_color'];
    $background_color = $_POST['background_color'];
    $card_front_color = $_POST['card_front_color'];
    $card_back_color = $_POST['card_back_color'];
    
    try {
        $stmt = $db->prepare("UPDATE themes SET primary_color = ?, secondary_color = ?, background_color = ?, card_front_color = ?, card_back_color = ? WHERE id = ?");
        $stmt->execute([$primary_color, $secondary_color, $background_color, $card_front_color, $card_back_color, $id]);
        redirect('themes.php', 'อัพเดทธีมสำเร็จ');
    } catch (PDOException $e) {
        $error = 'เกิดข้อผิดพลาด: ' . $e->getMessage();
    }
    }
}

$themes = $db->query("SELECT * FROM themes ORDER BY is_active DESC, created_at DESC")->fetchAll();
$active_theme = $db->query("SELECT * FROM themes WHERE is_active = TRUE LIMIT 1")->fetch();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <title>จัดการธีม - Admin</title>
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
        .top-bar { background: white; padding: 20px 30px; border-radius: 15px; margin-bottom: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .page-title { font-size: 28px; font-weight: 700; color: #333; }
        .card { background: white; border-radius: 15px; padding: 25px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .card-title { font-size: 20px; font-weight: 600; margin-bottom: 20px; color: #333; }
        .form-group { margin-bottom: 20px; }
        .form-label { display: block; margin-bottom: 8px; font-weight: 500; color: #333; }
        .form-control { width: 100%; padding: 12px 15px; border: 2px solid #e9ecef; border-radius: 10px; font-size: 16px; font-family: 'Kanit', sans-serif; }
        .btn { padding: 12px 25px; border: none; border-radius: 10px; font-size: 16px; font-weight: 500; cursor: pointer; font-family: 'Kanit', sans-serif; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .btn-success { background: #28a745; color: white; }
        .btn-danger { background: #dc3545; color: white; }
        .btn-sm { padding: 8px 15px; font-size: 14px; }
        .grid-3 { display: grid; grid-template-columns: repeat(3, 1fr); gap: 20px; }
        .theme-card { border: 3px solid #e9ecef; border-radius: 15px; padding: 20px; transition: all 0.3s; position: relative; overflow: hidden; }
        .theme-card.active { border-color: #28a745; box-shadow: 0 5px 20px rgba(40, 167, 69, 0.3); }
        .theme-preview { height: 150px; border-radius: 10px; margin-bottom: 15px; display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; font-size: 18px; background-size: cover; background-position: center; }
        .color-swatch { 
            display: inline-block; 
            width: 40px; 
            height: 40px; 
            border-radius: 50%; 
            border: 3px solid #fff; 
            box-shadow: 0 3px 8px rgba(0,0,0,0.3), inset 0 1px 3px rgba(0,0,0,0.1); 
        }
        @media (max-width: 1024px) { .grid-3 { grid-template-columns: repeat(2, 1fr); } }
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
            <li><a href="themes.php" class="nav-link active"><i class="fas fa-palette"></i> ธีม</a></li>
            
            <li><a href="../controllers/AuthController.php?action=logout" class="nav-link" style="margin-top: 20px; border-top: 1px solid rgba(255,255,255,0.2); padding-top: 20px;"><i class="fas fa-sign-out-alt"></i> ออกจากระบบ</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <div class="top-bar"><h1 class="page-title"><i class="fas fa-palette" style="color: #667eea;"></i> จัดการธีม</h1></div>

        <?php displayMessage(); ?>

        <?php if ($active_theme): ?>
        <div class="card" style="background: linear-gradient(135deg, <?php echo $active_theme['primary_color']; ?> 0%, <?php echo $active_theme['secondary_color']; ?> 100%); color: white;">
            <h3 style="margin-bottom: 10px;"><i class="fas fa-check-circle"></i> ธีมที่ใช้งานอยู่: <?php echo htmlspecialchars($active_theme['name']); ?></h3>
            <p>ธีมนี้กำลังแสดงในหน้าผู้ใช้</p>
        </div>
        <?php endif; ?>

        <div class="card">
            <h3 class="card-title"><i class="fas fa-plus-circle"></i> เพิ่มธีมใหม่</h3>
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="action" value="add">
                
                <div class="grid-3">
                    <div class="form-group">
                        <label class="form-label">ชื่อธีม *</label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label class="form-label">วันที่เริ่ม</label>
                        <input type="date" name="start_date" class="form-control">
                    </div>
                    <div class="form-group">
                        <label class="form-label">วันที่สิ้นสุด</label>
                        <input type="date" name="end_date" class="form-control">
                    </div>
                </div>

                <div class="grid-3">
                    <div class="form-group">
                        <label class="form-label">สีพื้นหลัง *</label>
                        <input type="color" name="background_color" class="form-control" value="#f8f9fa">
                    </div>
                    <div class="form-group">
                        <label class="form-label">สีหลัก *</label>
                        <input type="color" name="primary_color" class="form-control" value="#667eea">
                    </div>
                    <div class="form-group">
                        <label class="form-label">สีรอง *</label>
                        <input type="color" name="secondary_color" class="form-control" value="#764ba2">
                    </div>
                </div>

                <button type="submit" class="btn btn-primary"><i class="fas fa-plus"></i> เพิ่มธีม</button>
            </form>
        </div>

        <div class="card">
            <h3 class="card-title"><i class="fas fa-palette"></i> ธีมทั้งหมด (<?php echo count($themes); ?> ธีม)</h3>
            
            <?php if (count($themes) > 0): ?>
                <div class="grid-3">
                    <?php foreach ($themes as $theme): ?>
                        <div class="theme-card <?php echo $theme['is_active'] ? 'active' : ''; ?>">
                            <?php if ($theme['is_active']): ?>
                                <div style="position: absolute; top: 15px; right: 15px; background: #28a745; color: white; padding: 5px 12px; border-radius: 20px; font-size: 12px;">
                                    ✓ กำลังใช้งาน
                                </div>
                            <?php endif; ?>
                            
                            <div class="theme-preview" style="background: linear-gradient(135deg, <?php echo $theme['primary_color']; ?> 0%, <?php echo $theme['secondary_color']; ?> 100%)<?php echo $theme['background_image'] ? ', url(../' . $theme['background_image'] . ')' : ''; ?>;">
                                <?php echo htmlspecialchars($theme['name']); ?>
                            </div>
                            
                            <h4 style="margin-bottom: 10px;"><?php echo htmlspecialchars($theme['name']); ?></h4>
                            
                            <div style="margin-bottom: 15px; display: flex; gap: 8px; flex-wrap: wrap;">
                                <div style="text-align: center;">
                                    <span class="color-swatch" style="background: <?php echo $theme['background_color']; ?>;" title="สีพื้นหลัง"></span>
                                    <div style="font-size: 10px; color: #666; margin-top: 3px;">พื้นหลัง</div>
                                    <div style="font-size: 9px; color: #999;"><?php echo strtoupper($theme['background_color']); ?></div>
                                </div>
                                <div style="text-align: center;">
                                    <span class="color-swatch" style="background: <?php echo $theme['primary_color']; ?>;" title="สีหลัก"></span>
                                    <div style="font-size: 10px; color: #666; margin-top: 3px;">สีหลัก</div>
                                    <div style="font-size: 9px; color: #999;"><?php echo strtoupper($theme['primary_color']); ?></div>
                                </div>
                                <div style="text-align: center;">
                                    <span class="color-swatch" style="background: <?php echo $theme['secondary_color']; ?>;" title="สีรอง"></span>
                                    <div style="font-size: 10px; color: #666; margin-top: 3px;">สีรอง</div>
                                    <div style="font-size: 9px; color: #999;"><?php echo strtoupper($theme['secondary_color']); ?></div>
                                </div>
                            </div>
                            
                            <?php if ($theme['start_date'] || $theme['end_date']): ?>
                                <div style="font-size: 13px; color: #666; margin-bottom: 15px;">
                                    📅 <?php echo $theme['start_date'] ? date('d/m/Y', strtotime($theme['start_date'])) : '-'; ?> 
                                    ถึง 
                                    <?php echo $theme['end_date'] ? date('d/m/Y', strtotime($theme['end_date'])) : '-'; ?>
                                </div>
                            <?php endif; ?>

                            <div>
                                <?php if (!$theme['is_active']): ?>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="action" value="activate">
                                        <input type="hidden" name="theme_id" value="<?php echo $theme['id']; ?>">
                                        <button type="submit" class="btn btn-success btn-sm">เปิดใช้งาน</button>
                                    </form>
                                    
                                    <form method="POST" style="display: inline;" onsubmit="return confirm('คุณต้องการลบธีมนี้หรือไม่?')">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="theme_id" value="<?php echo $theme['id']; ?>">
                                        <button type="submit" class="btn btn-danger btn-sm"><i class="fas fa-trash"></i> ลบ</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 40px; color: #999;">
                    <i class="fas fa-palette" style="font-size: 48px; margin-bottom: 15px;"></i>
                    <p>ยังไม่มีธีมในระบบ</p>
                </div>
            <?php endif; ?>
        </div>
    </main>
    <div id="editModal" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.5); z-index:9999; align-items:center; justify-content:center;">
    <div style="background:white; padding:30px; border-radius:15px; max-width:600px; width:90%;">
        <h3 style="margin-bottom:20px;">แก้ไขธีม</h3>
        <form method="POST">
            <input type="hidden" name="action" value="edit">
            <input type="hidden" name="id" id="edit_id">
            
            <div class="form-group">
                <label class="form-label">สีหลัก</label>
                <input type="color" name="primary_color" id="edit_primary_color" class="form-control" style="height:50px;">
            </div>
            
            <div class="form-group">
                <label class="form-label">สีรอง</label>
                <input type="color" name="secondary_color" id="edit_secondary_color" class="form-control" style="height:50px;">
            </div>
            
            <div class="form-group">
                <label class="form-label">สีพื้นหลัง</label>
                <input type="color" name="background_color" id="edit_background_color" class="form-control" style="height:50px;">
            </div>
            
            <div class="form-group">
                <label class="form-label">สีหน้าการ์ด</label>
                <input type="color" name="card_front_color" id="edit_card_front_color" class="form-control" style="height:50px;">
            </div>
            
            <div class="form-group">
                <label class="form-label">สีหลังการ์ด</label>
                <input type="color" name="card_back_color" id="edit_card_back_color" class="form-control" style="height:50px;">
            </div>
            
            <div style="display:flex; gap:10px; margin-top:20px;">
                <button type="submit" class="btn btn-primary">บันทึก</button>
                <button type="button" class="btn btn-danger" onclick="closeEditModal()">ยกเลิก</button>
            </div>
        </form>
    </div>
</div>

<script>
function editTheme(id, primary, secondary, background, cardFront, cardBack) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_primary_color').value = primary;
    document.getElementById('edit_secondary_color').value = secondary;
    document.getElementById('edit_background_color').value = background;
    document.getElementById('edit_card_front_color').value = cardFront;
    document.getElementById('edit_card_back_color').value = cardBack;
    document.getElementById('editModal').style.display = 'flex';
}

function closeEditModal() {
    document.getElementById('editModal').style.display = 'none';
}
</script>
</body>
</html>