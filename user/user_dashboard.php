<?php
require_once '../config/config.php';
require_once '../models/User.php';
require_once '../models/Game.php';
requireLogin();

$db = Database::getInstance()->getConnection();
$user_id = $_SESSION['user_id'];

// ดึงข้อมูลผู้ใช้
$userModel = new User();
$user = $userModel->getUserById($user_id);

// ดึงธีมที่เปิดใช้งาน
$active_theme = $db->query("SELECT * FROM themes WHERE is_active = TRUE LIMIT 1")->fetch();
if (!$active_theme) {
    // ถ้าไม่มีธีมที่เปิดใช้งาน ใช้ค่าเริ่มต้น
    $active_theme = [
        'background_color' => '#f8f9fa',
        'primary_color' => '#667eea',
        'secondary_color' => '#764ba2',
        'background_image' => ''
    ];
}

// ตรวจสอบว่ามีตาราง game_records หรือไม่
$tableCheck = $db->query("SHOW TABLES LIKE 'game_records'")->fetch();

if ($tableCheck) {
    // คะแนนรวม
    $stmt = $db->prepare("
        SELECT COALESCE(SUM(score), 0) as total_score 
        FROM game_records 
        WHERE user_id = ? AND completed = 1
    ");
    $stmt->execute([$user_id]);
    $total_score = $stmt->fetch()['total_score'];

    // จำนวนเกมที่เล่น
    $stmt = $db->prepare("
        SELECT COUNT(*) as total_games 
        FROM game_records 
        WHERE user_id = ?
    ");
    $stmt->execute([$user_id]);
    $total_games = $stmt->fetch()['total_games'];

    // จำนวนเกมที่จบ
    $stmt = $db->prepare("
        SELECT COUNT(*) as completed_games 
        FROM game_records 
        WHERE user_id = ? AND completed = 1
    ");
    $stmt->execute([$user_id]);
    $completed_games = $stmt->fetch()['completed_games'];

    // คะแนนสูงสุด
    $stmt = $db->prepare("
        SELECT COALESCE(MAX(score), 0) as best_score 
        FROM game_records 
        WHERE user_id = ? AND completed = 1
    ");
    $stmt->execute([$user_id]);
    $best_score = $stmt->fetch()['best_score'];

    // ประวัติการเล่นล่าสุด
    $stmt = $db->prepare("
        SELECT 
            gr.*,
            c.name as category_name,
            d.name as difficulty_name
        FROM game_records gr
        JOIN categories c ON gr.category_id = c.id
        JOIN difficulty_levels d ON gr.difficulty_id = d.id
        WHERE gr.user_id = ?
        ORDER BY gr.created_at DESC
        LIMIT 10
    ");
    $stmt->execute([$user_id]);
    $recent_games = $stmt->fetchAll();
    
} else {
    $total_score = 0;
    $total_games = 0;
    $completed_games = 0;
    $best_score = 0;
    $recent_games = [];
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>แดชบอร์ด - Memory Game</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        
        body {
            font-family: 'Kanit', sans-serif;
            background: <?php 
                if (!empty($active_theme['background_image'])) {
                    echo "url('../" . $active_theme['background_image'] . "') center/cover no-repeat fixed, ";
                }
                echo "linear-gradient(135deg, " . $active_theme['primary_color'] . " 0%, " . $active_theme['secondary_color'] . " 100%)";
            ?>;
            min-height: 100vh;
            padding: 20px;
        }

        .container { max-width: 1200px; margin: 0 auto; }

        .welcome-card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            text-align: center;
        }
        
        .welcome-title {
            font-size: 32px;
            font-weight: 700;
            color: #333;
            margin-bottom: 10px;
        }
        
        .welcome-subtitle {
            font-size: 18px;
            color: #6c757d;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            padding: 25px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: transform 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .stat-icon {
            width: 70px;
            height: 70px;
            margin: 0 auto 15px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 32px;
        }

        .stat-icon-1 { background: linear-gradient(135deg, #FFD700, #FFA500); }
        .stat-icon-2 { background: linear-gradient(135deg, <?php echo $active_theme['primary_color']; ?>, <?php echo $active_theme['secondary_color']; ?>); }
        .stat-icon-3 { background: linear-gradient(135deg, #4ecca3, #2ecc71); }
        .stat-icon-4 { background: linear-gradient(135deg, #f093fb, #f5576c); }

        .stat-value {
            font-size: 36px;
            font-weight: 700;
            color: #333;
            margin-bottom: 5px;
        }

        .stat-label {
            font-size: 14px;
            color: #6c757d;
            font-weight: 500;
        }

        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .action-card {
            background: white;
            padding: 30px 20px;
            border-radius: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            text-decoration: none;
            color: #333;
        }

        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .action-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 15px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 40px;
            color: white;
        }

        .action-icon-1 { background: linear-gradient(135deg, <?php echo $active_theme['primary_color']; ?>, <?php echo $active_theme['secondary_color']; ?>); }
        .action-icon-2 { background: linear-gradient(135deg, #f093fb, #f5576c); }
        .action-icon-3 { background: linear-gradient(135deg, #4facfe, #00f2fe); }
        .action-icon-4 { background: linear-gradient(135deg, #43e97b, #38f9d7); }

        .action-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .action-desc {
            font-size: 13px;
            color: #6c757d;
        }

        .game-history {
            background: white;
            padding: 25px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }

        .section-title {
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 20px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        .history-table {
            width: 100%;
            border-collapse: collapse;
        }

        .history-table th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            border-bottom: 2px solid #e9ecef;
        }

        .history-table td {
            padding: 12px;
            border-bottom: 1px solid #e9ecef;
        }

        .history-table tr:hover {
            background: #f8f9fa;
        }

        .badge {
            padding: 4px 12px;
            border-radius: 12px;
            font-size: 12px;
            font-weight: 600;
        }

        .badge-success {
            background: #d4edda;
            color: #155724;
        }

        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }

        .no-data {
            text-align: center;
            padding: 40px;
            color: #6c757d;
        }

        .logout-btn {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 12px 24px;
            background: linear-gradient(135deg, #f5576c, #f093fb);
            color: white;
            border: none;
            border-radius: 10px;
            font-family: 'Kanit', sans-serif;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 5px 15px rgba(245, 87, 108, 0.3);
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 8px;
        }

        .logout-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 20px rgba(245, 87, 108, 0.4);
        }

        @media (max-width: 768px) {
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            .actions-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <a href="../controllers/AuthController.php?action=logout" class="logout-btn">
        <i class="fas fa-sign-out-alt"></i> ออกจากระบบ
    </a>

    <div class="container">
        <div class="welcome-card">
            <h1 class="welcome-title">
                <i class="fas fa-hand-sparkles" style="color: <?php echo $active_theme['primary_color']; ?>;"></i>
                สวัสดี, <?php echo htmlspecialchars($user['full_name']); ?>!
            </h1>
            <p class="welcome-subtitle">
                ยินดีต้อนรับสู่ Memory Game - ฝึกสมองและความจำของคุณให้แข็งแรงขึ้น
            </p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon stat-icon-1">🏆</div>
                <div class="stat-value"><?php echo number_format($total_score); ?></div>
                <div class="stat-label">คะแนนรวม</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon stat-icon-2">🎮</div>
                <div class="stat-value"><?php echo $total_games; ?></div>
                <div class="stat-label">เกมที่เล่น</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon stat-icon-3">✅</div>
                <div class="stat-value"><?php echo $completed_games; ?></div>
                <div class="stat-label">จบเกม</div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon stat-icon-4">⭐</div>
                <div class="stat-value"><?php echo number_format($best_score); ?></div>
                <div class="stat-label">คะแนนสูงสุด</div>
            </div>
        </div>

        <div class="actions-grid">
            <a href="game_select.php" class="action-card">
                <div class="action-icon action-icon-1">
                    <i class="fas fa-gamepad"></i>
                </div>
                <div class="action-title">เล่นเกม</div>
                <div class="action-desc">เลือกหมวดหมู่และระดับความยากเพื่อเริ่มเกม</div>
            </a>

            <a href="history.php" class="action-card">
                <div class="action-icon action-icon-2">
                    <i class="fas fa-history"></i>
                </div>
                <div class="action-title">ประวัติการเล่น</div>
                <div class="action-desc">ดูประวัติการเล่นของคุณทั้งหมด</div>
            </a>

            <a href="leaderboard.php" class="action-card">
                <div class="action-icon action-icon-3">
                    <i class="fas fa-trophy"></i>
                </div>
                <div class="action-title">อันดับคะแนน</div>
                <div class="action-desc">ดูอันดับผู้เล่นที่มีคะแนนสูงสุด</div>
            </a>

            <a href="profile.php" class="action-card">
                <div class="action-icon action-icon-4">
                    <i class="fas fa-user"></i>
                </div>
                <div class="action-title">โปรไฟล์</div>
                <div class="action-desc">ดูและแก้ไขข้อมูลส่วนตัว</div>
            </a>
        </div>

        <div class="game-history">
            <h2 class="section-title">
                <i class="fas fa-clock-rotate-left"></i>
                ประวัติการเล่นล่าสุด
            </h2>
            
            <?php if (count($recent_games) > 0): ?>
                <div style="overflow-x: auto;">
                    <table class="history-table">
                        <thead>
                            <tr>
                                <th>วันที่</th>
                                <th>หมวดหมู่</th>
                                <th>ระดับ</th>
                                <th style="text-align: center;">คะแนน</th>
                                <th style="text-align: center;">เวลา</th>
                                <th style="text-align: center;">สถานะ</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_games as $game): ?>
                            <tr>
                                <td><?php echo date('d/m/Y H:i', strtotime($game['created_at'])); ?></td>
                                <td><?php echo htmlspecialchars($game['category_name']); ?></td>
                                <td><?php echo htmlspecialchars($game['difficulty_name']); ?></td>
                                <td style="text-align: center; font-weight: 600; color: <?php echo $active_theme['primary_color']; ?>;">
                                    <?php echo number_format($game['score']); ?>
                                </td>
                                <td style="text-align: center;">
                                    <?php echo gmdate('i:s', $game['time_used']); ?>
                                </td>
                                <td style="text-align: center;">
                                    <?php if ($game['completed']): ?>
                                        <span class="badge badge-success">✅ สำเร็จ</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">⏸️ ยังไม่จบ</span>
                                    <?php endif; ?>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <div style="text-align: center; margin-top: 20px;">
                    <a href="history.php" style="display: inline-block; padding: 12px 30px; background: linear-gradient(135deg, <?php echo $active_theme['primary_color']; ?>, <?php echo $active_theme['secondary_color']; ?>); color: white; border-radius: 10px; text-decoration: none; font-weight: 600; transition: all 0.3s;">
                        <i class="fas fa-history"></i> ดูประวัติทั้งหมด
                    </a>
                </div>
            <?php else: ?>
                <div class="no-data">
                    <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 15px; color: #ccc;"></i>
                    <p>ยังไม่มีประวัติการเล่น</p>
                    <p style="margin-top: 10px;">
                        <a href="game_select.php" style="color: <?php echo $active_theme['primary_color']; ?>; text-decoration: none; font-weight: 600;">
                            เริ่มเล่นเกมเลย! →
                        </a>
                    </p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>