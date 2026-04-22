<?php
require_once '../config/config.php';
requireLogin();

$db = Database::getInstance()->getConnection();
$user_id = $_SESSION['user_id'];

// Get category from URL
$category_id = $_GET['category'] ?? null;

if (!$category_id) {
    header('Location: game_select.php');
    exit();
}

// Get category info
$stmt = $db->prepare("SELECT * FROM categories WHERE id = ? AND status = 'active'");
$stmt->execute([$category_id]);
$category = $stmt->fetch();

if (!$category) {
    header('Location: game_select.php');
    exit();
}

// Get all stages for this category
$stmt = $db->prepare("
    SELECT s.*, d.name as difficulty_name, d.pairs, d.time_bonus
    FROM stages s
    JOIN difficulty_levels d ON s.difficulty_id = d.id
    WHERE s.category_id = ?
    ORDER BY s.stage_number ASC
");
$stmt->execute([$category_id]);
$stages = $stmt->fetchAll();

// Get user's progress for each stage
$stmt = $db->prepare("
    SELECT stage_id, MAX(score) as best_score, MIN(time_used) as best_time, 
           CASE WHEN MAX(score) >= s.required_score THEN 1 ELSE 0 END as passed
    FROM game_records gr
    JOIN stages s ON gr.stage_id = s.id
    WHERE gr.user_id = ? AND s.category_id = ?
    GROUP BY stage_id
");
$stmt->execute([$user_id, $category_id]);
$progress = [];
foreach ($stmt->fetchAll() as $row) {
    $progress[$row['stage_id']] = $row;
}
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เลือกด่าน - <?php echo htmlspecialchars($category['name']); ?></title>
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
        
        .header {
            background: white;
            padding: 25px 30px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .header-title {
            font-size: 32px;
            font-weight: 700;
            color: #667eea;
            display: flex;
            align-items: center;
            gap: 15px;
        }
        .btn-back {
            background: #6c757d;
            color: white;
            padding: 12px 25px;
            border: none;
            border-radius: 10px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            font-family: 'Kanit', sans-serif;
            text-decoration: none;
            display: inline-block;
        }
        .btn-back:hover {
            background: #5a6268;
            transform: translateY(-2px);
        }

        .stages-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 25px;
        }

        .stage-card {
            background: white;
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            transition: all 0.3s;
            position: relative;
            overflow: hidden;
        }
        .stage-card.locked {
            opacity: 0.7;
            background: #f8f9fa;
        }
        .stage-card:not(.locked):hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .stage-number {
            position: absolute;
            top: 15px;
            right: 15px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 20px;
            font-weight: 700;
        }
        .stage-number.locked {
            background: #6c757d;
        }

        .stage-name {
            font-size: 22px;
            font-weight: 700;
            color: #333;
            margin-bottom: 15px;
        }

        .stage-info {
            margin-bottom: 20px;
        }
        .info-item {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-bottom: 10px;
            color: #666;
            font-size: 14px;
        }
        .info-icon {
            color: #667eea;
            font-size: 16px;
            width: 20px;
        }

        .stage-stats {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 15px;
        }
        .stat-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 8px;
            font-size: 14px;
        }
        .stat-label {
            color: #666;
        }
        .stat-value {
            font-weight: 600;
            color: #333;
        }

        .stage-status {
            text-align: center;
            padding: 12px;
            border-radius: 10px;
            font-weight: 600;
            margin-bottom: 15px;
        }
        .status-passed {
            background: #d4edda;
            color: #155724;
        }
        .status-failed {
            background: #fff3cd;
            color: #856404;
        }
        .status-locked {
            background: #e2e3e5;
            color: #383d41;
        }

        .btn-play {
            width: 100%;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 15px;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            font-family: 'Kanit', sans-serif;
        }
        .btn-play:hover:not(:disabled) {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4);
        }
        .btn-play:disabled {
            background: #6c757d;
            cursor: not-allowed;
        }

        .empty-state {
            background: white;
            border-radius: 15px;
            padding: 60px 30px;
            text-align: center;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .empty-state i {
            font-size: 64px;
            color: #667eea;
            margin-bottom: 20px;
        }
        .empty-state h3 {
            font-size: 24px;
            color: #333;
            margin-bottom: 10px;
        }
        .empty-state p {
            color: #666;
            margin-bottom: 25px;
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="header">
            <div class="header-title">
                <i class="fas fa-layer-group"></i>
                เลือกด่าน - <?php echo htmlspecialchars($category['name']); ?>
            </div>
            <a href="game_select.php" class="btn-back">
                <i class="fas fa-arrow-left"></i> กลับ
            </a>
        </div>

        <?php if (count($stages) > 0): ?>
            <div class="stages-grid">
                <?php 
                $can_play_next = true; // ด่านแรกเล่นได้เสมอ
                foreach ($stages as $index => $stage): 
                    $stage_id = $stage['id'];
                    $user_progress = $progress[$stage_id] ?? null;
                    $is_passed = $user_progress && $user_progress['passed'];
                    $is_locked = !$can_play_next;
                    
                    // ถ้าผ่านด่านนี้แล้ว ด่านถัดไปจะปลดล็อค
                    if ($is_passed) {
                        $can_play_next = true;
                    } else {
                        $can_play_next = false;
                    }
                ?>
                    <div class="stage-card <?php echo $is_locked ? 'locked' : ''; ?>">
                        <div class="stage-number <?php echo $is_locked ? 'locked' : ''; ?>">
                            <?php if ($is_locked): ?>
                                <i class="fas fa-lock"></i>
                            <?php else: ?>
                                <?php echo $stage['stage_number']; ?>
                            <?php endif; ?>
                        </div>

                        <div class="stage-name"><?php echo htmlspecialchars($stage['stage_name']); ?></div>

                        <div class="stage-info">
                            <div class="info-item">
                                <i class="fas fa-signal info-icon"></i>
                                <span><?php echo htmlspecialchars($stage['difficulty_name']); ?> (<?php echo $stage['pairs']; ?> คู่)</span>
                            </div>
                            <div class="info-item">
                                <i class="fas fa-trophy info-icon"></i>
                                <span>คะแนนขั้นต่ำ: <?php echo number_format($stage['required_score']); ?></span>
                            </div>
                            <?php if ($stage['time_limit']): ?>
                                <div class="info-item">
                                    <i class="fas fa-clock info-icon"></i>
                                    <span>เวลาจำกัด: <?php echo $stage['time_limit']; ?> วินาที</span>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if ($user_progress): ?>
                            <div class="stage-stats">
                                <div class="stat-row">
                                    <span class="stat-label">คะแนนสูงสุด:</span>
                                    <span class="stat-value"><?php echo number_format($user_progress['best_score']); ?></span>
                                </div>
                                <div class="stat-row">
                                    <span class="stat-label">เวลาที่ดีที่สุด:</span>
                                    <span class="stat-value">
                                        <?php 
                                        $mins = floor($user_progress['best_time'] / 60);
                                        $secs = $user_progress['best_time'] % 60;
                                        echo sprintf('%02d:%02d', $mins, $secs); 
                                        ?>
                                    </span>
                                </div>
                            </div>

                            <div class="stage-status <?php echo $is_passed ? 'status-passed' : 'status-failed'; ?>">
                                <?php if ($is_passed): ?>
                                    <i class="fas fa-check-circle"></i> ผ่านด่านแล้ว
                                <?php else: ?>
                                    <i class="fas fa-times-circle"></i> ยังไม่ผ่านด่าน
                                <?php endif; ?>
                            </div>
                        <?php elseif ($is_locked): ?>
                            <div class="stage-status status-locked">
                                <i class="fas fa-lock"></i> ล็อกด่าน - ผ่านด่านก่อนหน้าก่อน
                            </div>
                        <?php endif; ?>

                        <button class="btn-play" 
                                onclick="playStage(<?php echo $stage_id; ?>, <?php echo $category_id; ?>, <?php echo $stage['difficulty_id']; ?>)"
                                <?php echo $is_locked ? 'disabled' : ''; ?>>
                            <?php if ($is_locked): ?>
                                <i class="fas fa-lock"></i> ล็อกด่าน
                            <?php else: ?>
                                <i class="fas fa-play"></i> <?php echo $user_progress ? 'เล่นอีกครั้ง' : 'เริ่มเล่น'; ?>
                            <?php endif; ?>
                        </button>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty-state">
                <i class="fas fa-layer-group"></i>
                <h3>ยังไม่มีด่านในหมวดหมู่นี้</h3>
                <p>กรุณาติดต่อผู้ดูแลระบบเพื่อเพิ่มด่าน</p>
                <a href="game_select.php" class="btn-back">
                    <i class="fas fa-arrow-left"></i> กลับไปเลือกหมวดหมู่
                </a>
            </div>
        <?php endif; ?>
    </div>

    <script>
        function playStage(stageId, categoryId, difficultyId) {
            window.location.href = `play_game.php?category=${categoryId}&difficulty=${difficultyId}&stage=${stageId}`;
        }
    </script>
</body>
</html>