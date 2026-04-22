<?php
require_once '../config/config.php';
require_once '../models/User.php';
requireLogin();

$userModel = new User();
$user = $userModel->getUserById($_SESSION['user_id']);

// Handle profile update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    if ($_POST['action'] === 'update_profile') {
        $full_name = sanitize($_POST['full_name']);
        $email = sanitize($_POST['email']);
        
        if ($userModel->updateProfile($_SESSION['user_id'], $full_name, $email)) {
            $_SESSION['full_name'] = $full_name;
            $_SESSION['email'] = $email;
            setFlashMessage('success', 'อัพเดทข้อมูลสำเร็จ');
        } else {
            setFlashMessage('error', 'เกิดข้อผิดพลาด');
        }
        redirect(SITE_URL . '/user/profile.php');
    }
    
    if ($_POST['action'] === 'change_password') {
        $current = $_POST['current_password'];
        $new = $_POST['new_password'];
        $confirm = $_POST['confirm_password'];
        
        if ($new !== $confirm) {
            setFlashMessage('error', 'รหัสผ่านใหม่ไม่ตรงกัน');
        } elseif (strlen($new) < 6) {
            setFlashMessage('error', 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร');
        } elseif (password_verify($current, $user['password'])) {
            if ($userModel->changePassword($_SESSION['user_id'], $new)) {
                setFlashMessage('success', 'เปลี่ยนรหัสผ่านสำเร็จ');
            } else {
                setFlashMessage('error', 'เกิดข้อผิดพลาด');
            }
        } else {
            setFlashMessage('error', 'รหัสผ่านปัจจุบันไม่ถูกต้อง');
        }
        redirect(SITE_URL . '/user/profile.php');
    }
}

$success = getFlashMessage('success');
$error = getFlashMessage('error');
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>โปรไฟล์ - Memory Game</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: 'Kanit', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        .container { max-width: 1200px; margin: 0 auto; }
        .navbar {
            background: white;
            padding: 15px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .navbar-brand { font-size: 24px; font-weight: 700; color: #667eea; }
        .navbar-menu { display: flex; gap: 15px; align-items: center; }
        .nav-link {
            padding: 10px 20px;
            border-radius: 10px;
            text-decoration: none;
            color: #495057;
            font-weight: 500;
            transition: all 0.3s;
        }
        .nav-link:hover { background: #f8f9fa; color: #667eea; }
        .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .card-title {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 20px;
            color: #333;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-label {
            display: block;
            margin-bottom: 8px;
            color: #333;
            font-weight: 500;
        }
        .form-control {
            width: 100%;
            padding: 12px;
            border: 2px solid #e9ecef;
            border-radius: 10px;
            font-family: 'Kanit', sans-serif;
            font-size: 15px;
        }
        .form-control:focus {
            outline: none;
            border-color: #667eea;
        }
        .btn {
            padding: 12px 30px;
            border: none;
            border-radius: 10px;
            font-family: 'Kanit', sans-serif;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .alert {
            padding: 12px 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }
        .alert-success {
            background: #d4edda;
            color: #155724;
        }
        .alert-error {
            background: #f8d7da;
            color: #721c24;
        }
        
        /* Table Styles */
        .table-responsive {
            overflow-x: auto;
            -webkit-overflow-scrolling: touch;
        }
        .game-table {
            width: 100%;
            border-collapse: collapse;
            min-width: 900px;
        }
        .game-table thead tr {
            background: #f8f9fa;
        }
        .game-table th {
            padding: 12px;
            text-align: left;
            border-bottom: 2px solid #e9ecef;
            font-weight: 600;
            white-space: nowrap;
        }
        .game-table td {
            padding: 12px;
            border-bottom: 1px solid #e9ecef;
            white-space: nowrap;
        }
        .game-table tbody tr:hover {
            background: #f8f9fa;
        }
        .status-badge {
            padding: 4px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 500;
        }
        .status-success {
            background: #d4edda;
            color: #155724;
        }
        .status-fail {
            background: #f8d7da;
            color: #721c24;
        }
        .score-value {
            font-weight: 600;
            color: #667eea;
        }
        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #6c757d;
        }
        .empty-state i {
            font-size: 48px;
            margin-bottom: 15px;
            opacity: 0.5;
        }
    </style>
</head>
<body>
    <div class="container">
        <nav class="navbar">
            <div class="navbar-brand"><i class="fas fa-brain"></i> Memory Game</div>
            <div class="navbar-menu">
                <a href="user_dashboard.php" class="nav-link"><i class="fas fa-home"></i> หน้าหลัก</a>
                <a href="game.php" class="nav-link"><i class="fas fa-gamepad"></i> เล่นเกม</a>
                <a href="profile.php" class="nav-link" style="background: rgba(102, 126, 234, 0.1); color: #667eea;"><i class="fas fa-user"></i> โปรไฟล์</a>
                <a href="../controllers/AuthController.php?action=logout" class="nav-link" style="color: #dc3545;"><i class="fas fa-sign-out-alt"></i> ออกจากระบบ</a>
            </div>
        </nav>

        <?php if ($success): ?>
        <div class="alert alert-success">
            <i class="fas fa-check-circle"></i> <?php echo htmlspecialchars($success); ?>
        </div>
        <?php endif; ?>

        <?php if ($error): ?>
        <div class="alert alert-error">
            <i class="fas fa-exclamation-circle"></i> <?php echo htmlspecialchars($error); ?>
        </div>
        <?php endif; ?>

        <div class="card">
            <h2 class="card-title"><i class="fas fa-user"></i> ข้อมูลส่วนตัว</h2>
            <form method="POST" style="max-width: 600px;">
                <input type="hidden" name="action" value="update_profile">
                
                <div class="form-group">
                    <label class="form-label">ชื่อผู้ใช้</label>
                    <input type="text" class="form-control" value="<?php echo htmlspecialchars($user['username']); ?>" disabled>
                </div>

                <div class="form-group">
                    <label class="form-label">ชื่อ-นามสกุล</label>
                    <input type="text" name="full_name" class="form-control" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                </div>

                <div class="form-group">
                    <label class="form-label">อีเมล</label>
                    <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-save"></i> บันทึกข้อมูล
                </button>
            </form>
        </div>

        <div class="card">
            <h2 class="card-title"><i class="fas fa-lock"></i> เปลี่ยนรหัสผ่าน</h2>
            <form method="POST" style="max-width: 600px;">
                <input type="hidden" name="action" value="change_password">
                
                <div class="form-group">
                    <label class="form-label">รหัสผ่านปัจจุบัน</label>
                    <input type="password" name="current_password" class="form-control" required>
                </div>

                <div class="form-group">
                    <label class="form-label">รหัสผ่านใหม่</label>
                    <input type="password" name="new_password" class="form-control" required minlength="6">
                </div>

                <div class="form-group">
                    <label class="form-label">ยืนยันรหัสผ่านใหม่</label>
                    <input type="password" name="confirm_password" class="form-control" required>
                </div>

                <button type="submit" class="btn btn-primary">
                    <i class="fas fa-key"></i> เปลี่ยนรหัสผ่าน
                </button>
            </form>
        </div>

        <!-- Game History Section -->
        <div class="card">
            <h2 class="card-title"><i class="fas fa-history"></i> ประวัติการเล่น 10 ครั้งล่าสุด</h2>
            
            <?php
            // ⭐ ดึงข้อมูลจาก game_records แทน game_history
            $db_profile = Database::getInstance()->getConnection();
            $history = [];
            
            try {
                // ตรวจสอบว่ามีตาราง game_records หรือไม่
                $tableCheck = $db_profile->query("SHOW TABLES LIKE 'game_records'")->fetch();
                
                if ($tableCheck) {
                    // ดึงข้อมูลประวัติการเล่น 10 ครั้งล่าสุด
                    $stmt = $db_profile->prepare("
                        SELECT 
                            gr.id,
                            gr.score,
                            gr.time_used as time_spent,
                            gr.moves_count as moves,
                            gr.completed,
                            gr.created_at as played_at,
                            c.name as category_name,
                            d.name as difficulty_name
                        FROM game_records gr
                        LEFT JOIN categories c ON gr.category_id = c.id
                        LEFT JOIN difficulty_levels d ON gr.difficulty_id = d.id
                        WHERE gr.user_id = ?
                        ORDER BY gr.created_at DESC
                        LIMIT 10
                    ");
                    $stmt->execute([$_SESSION['user_id']]);
                    $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
            } catch (PDOException $e) {
                error_log("Database error: " . $e->getMessage());
                $history = [];
            }
            ?>
            
            <?php if (!empty($history)): ?>
            <div class="table-responsive">
                <table class="game-table">
                    <thead>
                        <tr>
                            <th><i class="fas fa-calendar"></i> วันที่</th>
                            <th><i class="fas fa-folder"></i> หมวดหมู่</th>
                            <th><i class="fas fa-layer-group"></i> ระดับ</th>
                            <th style="text-align: center;"><i class="fas fa-star"></i> คะแนน</th>
                            <th style="text-align: center;"><i class="fas fa-clock"></i> เวลา</th>
                            <th style="text-align: center;"><i class="fas fa-mouse-pointer"></i> การเคลื่อนไหว</th>
                            <th style="text-align: center;"><i class="fas fa-check-circle"></i> สถานะ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($history as $game): ?>
                        <tr>
                            <td>
                                <?php 
                                if (isset($game['played_at']) && !empty($game['played_at'])) {
                                    echo date('d/m/Y H:i', strtotime($game['played_at']));
                                } else {
                                    echo '-';
                                }
                                ?>
                            </td>
                            <td><?php echo htmlspecialchars($game['category_name'] ?? '-'); ?></td>
                            <td><?php echo htmlspecialchars($game['difficulty_name'] ?? '-'); ?></td>
                            <td style="text-align: center;">
                                <span class="score-value">
                                    <?php echo isset($game['score']) ? number_format($game['score']) : '0'; ?>
                                </span>
                            </td>
                            <td style="text-align: center;">
                                <?php 
                                if (isset($game['time_spent'])) {
                                    $minutes = floor($game['time_spent'] / 60);
                                    $seconds = $game['time_spent'] % 60;
                                    echo sprintf('%02d:%02d', $minutes, $seconds);
                                } else {
                                    echo '-';
                                }
                                ?>
                            </td>
                            <td style="text-align: center;">
                                <?php echo number_format($game['moves'] ?? 0); ?> ครั้ง
                            </td>
                            <td style="text-align: center;">
                                <?php if (isset($game['completed']) && $game['completed'] == 1): ?>
                                    <span class="status-badge status-success">✓ สำเร็จ</span>
                                <?php else: ?>
                                    <span class="status-badge status-fail">✗ ไม่สำเร็จ</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            
            <div style="text-align: center; margin-top: 20px;">
                <a href="history.php" class="btn btn-primary">
                    <i class="fas fa-history"></i> ดูประวัติทั้งหมด
                </a>
            </div>
            <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <p style="font-size: 18px; margin-top: 10px;">ยังไม่มีประวัติการเล่น</p>
                <p style="color: #999; margin-top: 5px;">เริ่มเล่นเกมเพื่อบันทึกประวัติ</p>
                <a href="game.php" class="btn btn-primary" style="margin-top: 15px; display: inline-block;">
                    <i class="fas fa-gamepad"></i> เริ่มเล่นเกม
                </a>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>