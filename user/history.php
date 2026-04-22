<?php
require_once '../config/config.php';
requireLogin();

// ดึงข้อมูลประวัติการเล่นโดยตรงจากฐานข้อมูล
$db = Database::getInstance()->getConnection();
$user_id = $_SESSION['user_id'];

try {
    // ตรวจสอบว่ามีตาราง game_records หรือไม่
    $tableCheck = $db->query("SHOW TABLES LIKE 'game_records'")->fetch();
    
    if ($tableCheck) {
        // ดึงข้อมูลประวัติการเล่น
        $stmt = $db->prepare("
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
            LIMIT 50
        ");
        $stmt->execute([$user_id]);
        $history = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        $history = [];
    }
} catch (PDOException $e) {
    error_log("Database error: " . $e->getMessage());
    $history = [];
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ประวัติการเล่น - Memory Game</title>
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
            max-width: 1200px; 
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
            font-size: 24px;
            font-weight: 600;
            margin-bottom: 20px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .stats-summary {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 15px;
            margin-bottom: 30px;
        }
        
        .stat-card {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 20px;
            border-radius: 12px;
            text-align: center;
        }
        
        .stat-label {
            font-size: 14px;
            opacity: 0.9;
            margin-bottom: 8px;
        }
        
        .stat-value {
            font-size: 32px;
            font-weight: 700;
        }
        
        .table-container {
            overflow-x: auto;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
            min-width: 800px;
        }
        
        th, td {
            padding: 15px 12px;
            text-align: left;
            border-bottom: 1px solid #e9ecef;
        }
        
        th {
            background: #f8f9fa;
            font-weight: 600;
            color: #495057;
            position: sticky;
            top: 0;
        }
        
        tr:hover {
            background: #f8f9fa;
        }
        
        .badge {
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 12px;
            font-weight: 500;
            display: inline-block;
        }
        
        .badge-success { 
            background: #d4edda; 
            color: #155724; 
        }
        
        .badge-danger { 
            background: #f8d7da; 
            color: #721c24; 
        }
        
        .score-highlight {
            color: #667eea;
            font-weight: 700;
            font-size: 18px;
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
            
            .stats-summary {
                grid-template-columns: 1fr;
            }
            
            th, td {
                padding: 10px 8px;
                font-size: 14px;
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
                <a href="history.php" class="nav-link" style="background: rgba(102, 126, 234, 0.1); color: #667eea;">
                    <i class="fas fa-history"></i> ประวัติ
                </a>
                <a href="profile.php" class="nav-link">
                    <i class="fas fa-user"></i> โปรไฟล์
                </a>
                <a href="../controllers/AuthController.php?action=logout" class="nav-link" style="color: #dc3545;">
                    <i class="fas fa-sign-out-alt"></i> ออกจากระบบ
                </a>
            </div>
        </nav>

        <?php if (!empty($history)): ?>
        <!-- สรุปสถิติ -->
        <div class="card">
            <div class="stats-summary">
                <div class="stat-card">
                    <div class="stat-label">🎮 จำนวนเกมที่เล่น</div>
                    <div class="stat-value"><?php echo count($history); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">⭐ คะแนนรวม</div>
                    <div class="stat-value"><?php echo number_format(array_sum(array_column($history, 'score'))); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">🏆 คะแนนสูงสุด</div>
                    <div class="stat-value"><?php echo number_format(max(array_column($history, 'score'))); ?></div>
                </div>
                <div class="stat-card">
                    <div class="stat-label">📊 คะแนนเฉลี่ย</div>
                    <div class="stat-value"><?php echo number_format(array_sum(array_column($history, 'score')) / count($history)); ?></div>
                </div>
            </div>
        </div>
        <?php endif; ?>

        <!-- ตารางประวัติ -->
        <div class="card">
            <h2 class="card-title">
                <i class="fas fa-history"></i> ประวัติการเล่น
            </h2>
            
            <?php if (empty($history)): ?>
            <!-- กรณีไม่มีข้อมูล -->
            <div class="empty-state">
                <i class="fas fa-inbox"></i>
                <p>ยังไม่มีประวัติการเล่น</p>
                <a href="game.php" class="btn btn-primary">
                    <i class="fas fa-play"></i> เริ่มเล่นเกม
                </a>
            </div>
            <?php else: ?>
            <!-- กรณีมีข้อมูล -->
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th><i class="far fa-calendar"></i> วันที่</th>
                            <th><i class="fas fa-folder"></i> หมวดหมู่</th>
                            <th><i class="fas fa-signal"></i> ระดับ</th>
                            <th><i class="fas fa-star"></i> คะแนน</th>
                            <th><i class="far fa-clock"></i> เวลา</th>
                            <th><i class="fas fa-mouse-pointer"></i> การเคลื่อนไหว</th>
                            <th><i class="fas fa-check-circle"></i> สถานะ</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($history as $game): ?>
                        <tr>
                            <td><?php echo date('d/m/Y H:i', strtotime($game['played_at'])); ?></td>
                            <td><?php echo htmlspecialchars($game['category_name'] ?? 'ไม่ระบุ'); ?></td>
                            <td><?php echo htmlspecialchars($game['difficulty_name'] ?? 'ไม่ระบุ'); ?></td>
                            <td>
                                <span class="score-highlight">
                                    <?php echo number_format($game['score']); ?>
                                </span>
                            </td>
                            <td>
                                <?php 
                                $minutes = floor($game['time_spent'] / 60);
                                $seconds = $game['time_spent'] % 60;
                                echo sprintf('%02d:%02d', $minutes, $seconds);
                                ?>
                            </td>
                            <td><?php echo number_format($game['moves']); ?> ครั้ง</td>
                            <td>
                                <?php if ($game['completed'] == 1): ?>
                                    <span class="badge badge-success">
                                        <i class="fas fa-check"></i> สำเร็จ
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-danger">
                                        <i class="fas fa-times"></i> ไม่สำเร็จ
                                    </span>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>