<?php
require_once '../config/config.php';
require_once '../models/Game.php';
requireLogin();

// ⭐ เพิ่มการตรวจสอบ error และแสดงข้อความ
$errorMessage = '';
if (isset($_GET['error'])) {
    switch ($_GET['error']) {
        case 'missing_params':
            $errorMessage = 'กรุณาเลือกหมวดหมู่และระดับความยาก';
            break;
        case 'invalid_category':
            $errorMessage = 'หมวดหมู่ที่เลือกไม่ถูกต้อง กรุณาเลือกใหม่';
            break;
        case 'invalid_difficulty':
            $errorMessage = 'ระดับความยากที่เลือกไม่ถูกต้อง กรุณาเลือกใหม่';
            break;
    }
}

$gameModel = new GameModel();
$categories = $gameModel->getCategories();

// ดึงระดับความยาก
$db = Database::getInstance()->getConnection();
$difficulties = $db->query("SELECT * FROM difficulty_levels ORDER BY id")->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เลือกเกม - Memory Game</title>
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
        .container { max-width: 1000px; margin: 0 auto; }
        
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
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .back-btn {
            padding: 10px 20px;
            background: #f8f9fa;
            border-radius: 10px;
            text-decoration: none;
            color: #495057;
            font-weight: 500;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .back-btn:hover { background: #e9ecef; color: #667eea; }

        .card {
            background: white;
            border-radius: 15px;
            padding: 40px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .card-title {
            font-size: 28px;
            font-weight: 700;
            text-align: center;
            margin-bottom: 10px;
            color: #333;
        }
        .card-subtitle {
            text-align: center;
            color: #6c757d;
            margin-bottom: 40px;
            font-size: 16px;
        }

        /* ⭐ เพิ่ม style สำหรับ error message */
        .error-message {
            background: #f8d7da;
            color: #721c24;
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 30px;
            text-align: center;
            border: 2px solid #f5c6cb;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            font-weight: 500;
            animation: slideDown 0.3s ease-out;
        }

        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .selection-section {
            margin-bottom: 40px;
        }
        .section-title {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 20px;
            color: #333;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .section-number {
            width: 35px;
            height: 35px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
            font-weight: 700;
        }

        .options-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(180px, 1fr));
            gap: 15px;
        }
        .option-card {
            padding: 25px 20px;
            border: 3px solid #e9ecef;
            border-radius: 12px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            background: white;
        }
        .option-card:hover {
            border-color: #667eea;
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.2);
        }
        .option-card.selected {
            border-color: #667eea;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.2);
        }
        .option-icon {
            font-size: 40px;
            margin-bottom: 12px;
            height: 60px;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .option-icon img {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 8px;
        }
        .option-title {
            font-size: 18px;
            font-weight: 600;
            margin-bottom: 8px;
            color: #333;
        }
        .option-desc {
            font-size: 13px;
            color: #6c757d;
            line-height: 1.4;
        }
        .difficulty-badge {
            display: inline-block;
            padding: 4px 12px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 600;
            margin-top: 8px;
        }
        .difficulty-easy { background: #d4edda; color: #155724; }
        .difficulty-medium { background: #fff3cd; color: #856404; }
        .difficulty-hard { background: #f8d7da; color: #721c24; }

        .start-btn {
            width: 100%;
            max-width: 400px;
            margin: 0 auto;
            display: block;
            padding: 18px 40px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-size: 20px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            box-shadow: 0 5px 20px rgba(102, 126, 234, 0.4);
        }
        .start-btn:hover:not(:disabled) {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.5);
        }
        .start-btn:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        @media (max-width: 768px) {
            .card { padding: 25px; }
            .options-grid { grid-template-columns: 1fr; }
        }
    </style>
</head>
<body>
    <div class="container">
        <nav class="navbar">
            <div class="navbar-brand">
                <i class="fas fa-brain"></i> Memory Game
            </div>
            <a href="user_dashboard.php" class="back-btn">
                <i class="fas fa-arrow-left"></i> กลับหน้าหลัก
            </a>
        </nav>

        <div class="card">
            <h1 class="card-title">
                <i class="fas fa-gamepad"></i> เริ่มเกมใหม่
            </h1>
            <p class="card-subtitle">เลือกหมวดหมู่และระดับความยากที่คุณต้องการ</p>

            <!-- ⭐ แสดง error message ถ้ามี -->
            <?php if ($errorMessage): ?>
            <div class="error-message">
                <i class="fas fa-exclamation-circle" style="font-size: 20px;"></i>
                <strong><?php echo $errorMessage; ?></strong>
            </div>
            <?php endif; ?>

            <!-- เลือกหมวดหมู่ -->
            <div class="selection-section">
                <div class="section-title">
                    <span class="section-number">1</span>
                    เลือกหมวดหมู่
                </div>
                <div class="options-grid" id="categories">
                    <?php foreach ($categories as $cat): ?>
                    <div class="option-card" data-category="<?php echo $cat['id']; ?>" onclick="selectCategory(<?php echo $cat['id']; ?>)">
                        <div class="option-icon">
                            <?php if (!empty($cat['image']) && file_exists('../' . $cat['image'])): ?>
                                <img src="../<?php echo htmlspecialchars($cat['image']); ?>" alt="<?php echo htmlspecialchars($cat['name']); ?>">
                            <?php else: ?>
                                <?php 
                                // Fallback emoji ถ้าไม่มีรูป
                                $icons = ['🐾', '🎨', '🏆', '🌟', '🎭', '🎪'];
                                echo $icons[($cat['id'] - 1) % count($icons)];
                                ?>
                            <?php endif; ?>
                        </div>
                        <div class="option-title"><?php echo htmlspecialchars($cat['name']); ?></div>
                        <div class="option-desc"><?php echo htmlspecialchars($cat['description'] ?? 'หมวดหมู่ที่น่าสนใจ'); ?></div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- เลือกระดับความยาก -->
            <div class="selection-section">
                <div class="section-title">
                    <span class="section-number">2</span>
                    เลือกระดับความยาก
                </div>
                <div class="options-grid" id="difficulties">
                    <?php foreach ($difficulties as $diff): 
                        $diffClass = '';
                        $diffIcon = '';
                        if ($diff['id'] == 1) {
                            $diffClass = 'difficulty-easy';
                            $diffIcon = '😊';
                        } elseif ($diff['id'] == 2) {
                            $diffClass = 'difficulty-medium';
                            $diffIcon = '😐';
                        } else {
                            $diffClass = 'difficulty-hard';
                            $diffIcon = '😰';
                        }
                    ?>
                    <div class="option-card" data-difficulty="<?php echo $diff['id']; ?>" onclick="selectDifficulty(<?php echo $diff['id']; ?>)">
                        <div class="option-icon"><?php echo $diffIcon; ?></div>
                        <div class="option-title"><?php echo htmlspecialchars($diff['name']); ?></div>
                        <div class="option-desc">
                            <?php echo $diff['pairs']; ?> คู่<br>
                            เวลา: <?php echo gmdate('i:s', $diff['time_limit']); ?> นาที
                        </div>
                        <div class="difficulty-badge <?php echo $diffClass; ?>">
                            คะแนนฐาน: <?php echo number_format($diff['base_score']); ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <!-- ปุ่มเริ่มเกม -->
            <button class="start-btn" id="startBtn" disabled onclick="startGame()">
                <i class="fas fa-play-circle"></i> เริ่มเล่นเกม
            </button>
        </div>
    </div>

    <script>
        let selectedCategory = null;
        let selectedDifficulty = null;

        function selectCategory(categoryId) {
            selectedCategory = categoryId;
            
            // Remove selected class from all
            document.querySelectorAll('[data-category]').forEach(el => {
                el.classList.remove('selected');
            });
            
            // Add selected class to clicked
            document.querySelector(`[data-category="${categoryId}"]`).classList.add('selected');
            
            checkCanStart();
        }

        function selectDifficulty(difficultyId) {
            selectedDifficulty = difficultyId;
            
            // Remove selected class from all
            document.querySelectorAll('[data-difficulty]').forEach(el => {
                el.classList.remove('selected');
            });
            
            // Add selected class to clicked
            document.querySelector(`[data-difficulty="${difficultyId}"]`).classList.add('selected');
            
            checkCanStart();
        }

        function checkCanStart() {
            const startBtn = document.getElementById('startBtn');
            if (selectedCategory && selectedDifficulty) {
                startBtn.disabled = false;
            } else {
                startBtn.disabled = true;
            }
        }

        function startGame() {
            if (selectedCategory && selectedDifficulty) {
                window.location.href = `play_game.php?category=${selectedCategory}&difficulty=${selectedDifficulty}`;
            }
        }
    </script>
</body>
</html>