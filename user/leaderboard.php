<?php
require_once '../config/config.php';
requireLogin();

// ดึงข้อมูล Leaderboard โดยตรงจากฐานข้อมูล
$db = Database::getInstance()->getConnection();

try {
    // ตรวจสอบว่ามีตาราง game_records หรือไม่
    $tableCheck = $db->query("SHOW TABLES LIKE 'game_records'")->fetch();
    
    if ($tableCheck) {
        // ดึงอันดับคะแนนสูงสุดของแต่ละผู้เล่น
        $stmt = $db->query("
            SELECT 
                u.id,
                u.username,
                u.full_name,
                COALESCE(MAX(gr.score), 0) as best_score,
                COALESCE(COUNT(gr.id), 0) as total_games,
                COALESCE(SUM(gr.score), 0) as total_score
            FROM users u
            LEFT JOIN game_records gr ON u.id = gr.user_id
            WHERE u.role = 'user'
            GROUP BY u.id, u.username, u.full_name
            ORDER BY best_score DESC, total_games DESC
            LIMIT 50
        ");
        $leaderboard = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $leaderboard = [];
    }
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $leaderboard = [];
}

// หา ranking ของผู้ใช้ปัจจุบัน
$currentUserId = $_SESSION['user_id'];
$currentUserRank = 0;
foreach ($leaderboard as $index => $user) {
    if ($user['id'] == $currentUserId) {
        $currentUserRank = $index + 1;
        break;
    }
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>อันดับคะแนน - Memory Game</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { 
            margin: 0; 
            padding: 0; 
            box-sizing: border-box; 
        }
        
        body {
            font-family: 'Kanit', sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container { 
            max-width: 1000px; 
            margin: 0 auto; 
        }
        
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
        
        .navbar-brand { 
            font-size: 24px; 
            font-weight: 700; 
            color: #667eea; 
        }
        
        .navbar-menu { 
            display: flex; 
            gap: 15px; 
            align-items: center; 
        }
        
        .nav-link {
            padding: 10px 20px;
            border-radius: 10px;
            text-decoration: none;
            color: #495057;
            font-weight: 500;
            transition: all 0.3s;
        }
        
        .nav-link:hover { 
            background: #f8f9fa; 
            color: #667eea; 
        }
        
        .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        
        .card-title {
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 30px;
            color: #333;
            text-align: center;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
        }
        
        .leaderboard-item {
            display: flex;
            align-items: center;
            padding: 20px;
            margin-bottom: 15px;
            border-radius: 12px;
            background: #f8f9fa;
            transition: all 0.3s;
            border-left: 4px solid transparent;
        }
        
        .leaderboard-item:hover {
            transform: translateX(5px);
            box-shadow: 0 3px 10px rgba(0,0,0,0.1);
        }
        
        .leaderboard-item.current-user {
            background: rgba(102, 126, 234, 0.1);
            border-left-color: #667eea;
        }
        
        .leaderboard-item.rank-1 {
            background: linear-gradient(135deg, #ffd700 0%, #ffed4e 100%);
            border-left-color: #ffd700;
        }
        
        .leaderboard-item.rank-2 {
            background: linear-gradient(135deg, #c0c0c0 0%, #e8e8e8 100%);
            border-left-color: #c0c0c0;
        }
        
        .leaderboard-item.rank-3 {
            background: linear-gradient(135deg, #cd7f32 0%, #e6a85c 100%);
            border-left-color: #cd7f32;
        }
        
        .rank-badge {
            width: 60px;
            height: 60px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
            font-weight: 700;
            margin-right: 20px;
            flex-shrink: 0;
        }
        
        .rank-badge.gold {
            background: linear-gradient(135deg, #ffd700, #ffed4e);
            color: #8b6914;
        }
        
        .rank-badge.silver {
            background: linear-gradient(135deg, #c0c0c0, #e8e8e8);
            color: #555;
        }
        
        .rank-badge.bronze {
            background: linear-gradient(135deg, #cd7f32, #e6a85c);
            color: #5c3d1f;
        }
        
        .rank-badge.normal {
            background: white;
            color: #667eea;
            border: 2px solid #e9ecef;
        }
        
        .user-info {
            flex: 1;
        }
        
        .user-name {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }
        
        .user-stats {
            font-size: 14px;
            color: #6c757d;
        }
        
        .user-stats i {
            margin-right: 5px;
        }
        
        .score-display {
            font-size: 32px;
            font-weight: 700;
            color: #667eea;
        }
        
        .trophy-icon {
            font-size: 40px;
            margin-left: 15px;
        }
        
        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #6c757d;
        }
        
        .empty-state i {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.3;
        }
        
        .empty-state p {
            font-size: 18px;
            margin-bottom: 20px;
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
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        
        @media (max-width: 768px) {
            .navbar {
                flex-direction: column;
                gap: 15px;
            }
            
            .leaderboard-item {
                padding: 15px;
            }
            
            .rank-badge {
                width: 50px;
                height: 50px;
                font-size: 20px;
                margin-right: 15px;
            }
            
            .user-name {
                font-size: 16px;
            }
            
            .score-display {
                font-size: 24px;
            }
            
            .trophy-icon {
                font-size: 30px;
                margin-left: 10px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Navbar -->
        <nav class="navbar">
            <div class="navbar-brand">
                <i class="fas fa-brain"></i> Memory Game
            </div>
            <div class="navbar-menu">
                <a href="user_dashboard.php" class="nav-link">
                    <i class="fas fa-home"></i> หน้าหลัก
                </a>
                <a href="game.php" class="nav-link">
                    <i class="fas fa-gamepad"></i> เล่นเกม
                </a>
                <a href="history.php" class="nav-link">
                    <i class="fas fa-history"></i> ประวัติ
                </a>
                <a href="leaderboard.php" class="nav-link" style="background: rgba(102, 126, 234, 0.1); color: #667eea;">
                    <i class="fas fa-trophy"></i> อันดับคะแนน
                </a>
                
                <a href="../controllers/AuthController.php?action=logout" class="nav-link" style="color: #dc3545;">
                    <i class="fas fa-sign-out-alt"></i> ออกจากระบบ
                </a>
            </div>
        </nav>

        <!-- Leaderboard -->
        <div class="card">
            <h2 class="card-title">
                 🏆 อันดับคะแนนสูงสุด
            </h2>
            
            <?php if (empty($leaderboard)): ?>
            <!-- กรณีไม่มีข้อมูล -->
            <div class="empty-state">
                <i class="fas fa-trophy"></i>
                <p>ยังไม่มีข้อมูลอันดับคะแนน</p>
                <a href="game.php" class="btn btn-primary">
                    <i class="fas fa-play"></i> เริ่มเล่นเกม
                </a>
            </div>
            <?php else: ?>
            <!-- กรณีมีข้อมูล -->
            <?php foreach ($leaderboard as $index => $user): ?>
                <?php 
                $rank = $index + 1;
                $isCurrentUser = ($user['id'] == $currentUserId);
                $rankClass = '';
                $badgeClass = 'normal';
                $trophyIcon = '';
                
                if ($rank == 1) {
                    $rankClass = 'rank-1';
                    $badgeClass = 'gold';
                    $trophyIcon = '🥇';
                } elseif ($rank == 2) {
                    $rankClass = 'rank-2';
                    $badgeClass = 'silver';
                    $trophyIcon = '🥈';
                } elseif ($rank == 3) {
                    $rankClass = 'rank-3';
                    $badgeClass = 'bronze';
                    $trophyIcon = '🥉';
                }
                
                $itemClass = $rankClass;
                if ($isCurrentUser) {
                    $itemClass .= ' current-user';
                }
                ?>
                
                <div class="leaderboard-item <?php echo $itemClass; ?>">
                    <div class="rank-badge <?php echo $badgeClass; ?>">
                        <?php echo $rank; ?>
                    </div>
                    
                    <div class="user-info">
                        <div class="user-name">
                            <?php echo htmlspecialchars($user['full_name'] ?? $user['username']); ?>
                            <?php if ($isCurrentUser): ?>
                                <span style="color: #667eea; font-size: 14px;">(คุณ)</span>
                            <?php endif; ?>
                        </div>
                        <div class="user-stats">
                            <i class="fas fa-gamepad"></i> เล่นไป <?php echo number_format($user['total_games']); ?> เกม | 
                            <i class="fas fa-chart-line"></i> คะแนนรวม <?php echo number_format($user['total_score']); ?>
                        </div>
                    </div>
                    
                    <div class="score-display">
                        <?php echo number_format($user['best_score']); ?>
                    </div>
                    
                    <?php if ($trophyIcon): ?>
                    <div class="trophy-icon">
                        <?php echo $trophyIcon; ?>
                    </div>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
            <?php endif; ?>
        </div>
        
        <?php if ($currentUserRank > 0): ?>
        <!-- แสดงอันดับของผู้ใช้ปัจจุบัน -->
        <div class="card" style="text-align: center; padding: 20px;">
            <p style="color: #6c757d; margin-bottom: 10px;">อันดับของคุณ</p>
            <h3 style="color: #667eea; font-size: 36px; font-weight: 700;">
                #<?php echo $currentUserRank; ?>
            </h3>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>