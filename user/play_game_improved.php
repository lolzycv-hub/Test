<?php
require_once '../config/config.php';
require_once '../models/Game.php';
requireLogin();

$gameModel = new GameModel();
$category_id = $_GET['category'] ?? null;
$difficulty_id = $_GET['difficulty'] ?? null;

if (!$category_id || !$difficulty_id) {
    header('Location: game_select.php');
    exit();
}

$db = Database::getInstance()->getConnection();

// ดึงข้อมูลหมวดหมู่
$stmt = $db->prepare("SELECT * FROM categories WHERE id = ?");
$stmt->execute([$category_id]);
$category = $stmt->fetch();

// ดึงข้อมูลระดับความยาก
$stmt = $db->prepare("SELECT * FROM difficulty_levels WHERE id = ?");
$stmt->execute([$difficulty_id]);
$difficulty = $stmt->fetch();

if (!$category || !$difficulty) {
    header('Location: game_select.php');
    exit();
}

// หาระดับความยากถัดไป
$stmt = $db->prepare("SELECT * FROM difficulty_levels WHERE id > ? ORDER BY id ASC LIMIT 1");
$stmt->execute([$difficulty_id]);
$next_difficulty = $stmt->fetch();

// ดึงไอเทมของผู้เล่น
$user_id = $_SESSION['user_id'];
$stmt = $db->prepare("
    SELECT ui.*, i.name, i.description, i.effect AS effect_type, i.icon
    FROM user_items ui
    JOIN items i ON ui.item_id = i.id
    WHERE ui.user_id = ? AND ui.quantity > 0 AND i.status = 'active'
    ORDER BY i.name
");
$stmt->execute([$user_id]);
$user_items = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เล่นเกม - <?php echo htmlspecialchars($category['name']); ?> - Memory Game</title>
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
        
        .game-header {
            background: white;
            padding: 20px 30px;
            border-radius: 15px;
            margin-bottom: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }
        .game-info {
            display: flex;
            align-items: center;
            gap: 20px;
        }
        .game-title {
            font-size: 24px;
            font-weight: 700;
            color: #667eea;
        }
        .game-badge {
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
        }
        
        .game-controls {
            display: flex;
            gap: 10px;
        }
        .control-btn {
            padding: 10px 20px;
            border: none;
            border-radius: 10px;
            font-family: 'Kanit', sans-serif;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .btn-pause {
            background: #ffc107;
            color: #000;
        }
        .btn-quit {
            background: #dc3545;
            color: white;
        }
        .control-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        
        .stats-bar {
            display: flex;
            gap: 25px;
            align-items: center;
            flex-wrap: wrap;
        }
        .stat-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 16px;
        }
        .stat-icon {
            color: #667eea;
            font-size: 20px;
        }
        .stat-value {
            font-weight: 700;
            color: #333;
        }

        /* Items Panel */
        .items-panel {
            background: white;
            padding: 15px 20px;
            border-radius: 15px;
            margin-bottom: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .items-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .items-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
            gap: 10px;
        }
        .item-card {
            background: linear-gradient(135deg, #f8f9fa 0%, #e9ecef 100%);
            border: 2px solid #dee2e6;
            border-radius: 12px;
            padding: 12px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            position: relative;
        }
        .item-card:hover:not(.item-disabled) {
            border-color: #667eea;
            transform: translateY(-3px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }
        .item-card.item-disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        .item-card.item-used {
            background: #d4edda;
            border-color: #28a745;
        }
        .item-icon {
            font-size: 32px;
            margin-bottom: 5px;
        }
        .item-name {
            font-size: 12px;
            font-weight: 600;
            color: #333;
            margin-bottom: 3px;
        }
        .item-quantity {
            font-size: 11px;
            color: #6c757d;
        }

        .game-board-container {
            background: white;
            padding: 30px;
            border-radius: 15px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .game-board {
            display: grid;
            gap: 15px;
            margin: 0 auto;
            max-width: 800px;
        }
        .memory-card {
            aspect-ratio: 1;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 12px;
            cursor: pointer;
            position: relative;
            transform-style: preserve-3d;
            transition: transform 0.3s;
        }
        .memory-card.flip {
            transform: rotateY(180deg);
        }
        .memory-card.matched {
            opacity: 0.6;
            cursor: not-allowed;
        }
        .memory-card.revealed {
            background: linear-gradient(135deg, #ffd700 0%, #ff6b6b 100%);
            animation: glow 0.5s ease-in-out;
        }
        @keyframes glow {
            0%, 100% { box-shadow: 0 0 5px rgba(255, 215, 0, 0.5); }
            50% { box-shadow: 0 0 20px rgba(255, 215, 0, 0.8); }
        }
        .card-front, .card-back {
            position: absolute;
            width: 100%;
            height: 100%;
            backface-visibility: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            font-size: 2em;
            font-weight: bold;
        }
        .card-front {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .card-back {
            background: white;
            transform: rotateY(180deg);
            border: 3px solid #667eea;
            color: #333;
            padding: 10px;
            word-wrap: break-word;
            overflow: hidden;
        }
        .card-back img {
            max-width: 100%;
            max-height: 100%;
            object-fit: contain;
        }

        /* Modal Overlay */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.85);
            align-items: center;
            justify-content: center;
            z-index: 1000;
            animation: fadeIn 0.3s ease;
        }
        .modal-overlay.active {
            display: flex;
        }
        @keyframes fadeIn {
            from { opacity: 0; }
            to { opacity: 1; }
        }

        /* Enhanced Score Popup */
        .score-popup {
            background: white;
            border-radius: 25px;
            padding: 45px 40px;
            max-width: 550px;
            width: 92%;
            text-align: center;
            box-shadow: 0 25px 70px rgba(0,0,0,0.4);
            animation: popupBounce 0.6s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            position: relative;
            overflow: hidden;
        }
        @keyframes popupBounce {
            0% {
                transform: scale(0.3) translateY(-100px) rotate(-10deg);
                opacity: 0;
            }
            60% {
                transform: scale(1.05) translateY(10px) rotate(2deg);
                opacity: 1;
            }
            80% {
                transform: scale(0.97) translateY(-5px) rotate(-1deg);
            }
            100% {
                transform: scale(1) translateY(0) rotate(0);
            }
        }

        /* Decorative Background */
        .popup-bg-decoration {
            position: absolute;
            top: -50px;
            right: -50px;
            width: 200px;
            height: 200px;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1) 0%, rgba(118, 75, 162, 0.1) 100%);
            border-radius: 50%;
            z-index: 0;
        }
        .popup-bg-decoration:nth-child(2) {
            top: auto;
            bottom: -80px;
            left: -80px;
            right: auto;
            width: 250px;
            height: 250px;
        }

        .popup-content {
            position: relative;
            z-index: 1;
        }

        .popup-icon {
            font-size: 90px;
            margin-bottom: 20px;
            animation: iconPop 0.6s ease;
            display: inline-block;
        }
        @keyframes iconPop {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.2); }
        }

        .popup-title {
            font-size: 40px;
            font-weight: 800;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 8px;
            text-shadow: 0 2px 10px rgba(102, 126, 234, 0.2);
        }

        .popup-subtitle {
            font-size: 18px;
            color: #6c757d;
            margin-bottom: 25px;
        }

        /* Star Rating */
        .stars-container {
            display: flex;
            justify-content: center;
            gap: 12px;
            margin: 25px 0;
        }
        .star {
            font-size: 55px;
            color: #ddd;
            transition: all 0.3s ease;
            animation: starFloat 2s ease-in-out infinite;
        }
        .star.filled {
            color: #ffd700;
            text-shadow: 0 0 20px rgba(255, 215, 0, 0.6);
        }
        .star:nth-child(1) { animation-delay: 0s; }
        .star:nth-child(2) { animation-delay: 0.2s; }
        .star:nth-child(3) { animation-delay: 0.4s; }
        @keyframes starFloat {
            0%, 100% { transform: translateY(0px); }
            50% { transform: translateY(-8px); }
        }

        /* Difficulty Info */
        .difficulty-badge {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.15) 0%, rgba(118, 75, 162, 0.15) 100%);
            padding: 12px 24px;
            border-radius: 50px;
            margin-bottom: 25px;
            border: 2px solid rgba(102, 126, 234, 0.3);
        }
        .difficulty-name {
            font-size: 16px;
            font-weight: 700;
            color: #667eea;
        }

        /* Stats Grid */
        .stats-grid {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 18px;
            padding: 25px;
            margin: 25px 0;
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }
        .stat-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 14px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.15);
        }
        .stat-row:last-child {
            border-bottom: none;
        }
        .stat-label {
            display: flex;
            align-items: center;
            gap: 10px;
            color: rgba(255, 255, 255, 0.9);
            font-size: 16px;
            font-weight: 500;
        }
        .stat-label i {
            font-size: 20px;
        }
        .stat-value {
            color: white;
            font-size: 24px;
            font-weight: 800;
            text-shadow: 0 2px 4px rgba(0,0,0,0.2);
        }

        /* Action Buttons */
        .popup-buttons {
            display: flex;
            flex-direction: column;
            gap: 12px;
            margin-top: 30px;
        }
        .popup-btn {
            padding: 18px 25px;
            border: none;
            border-radius: 14px;
            font-family: 'Kanit', sans-serif;
            font-size: 17px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 10px;
            position: relative;
            overflow: hidden;
        }
        .popup-btn::before {
            content: '';
            position: absolute;
            top: 50%;
            left: 50%;
            width: 0;
            height: 0;
            border-radius: 50%;
            background: rgba(255, 255, 255, 0.3);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }
        .popup-btn:hover::before {
            width: 300px;
            height: 300px;
        }
        .popup-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 25px rgba(0,0,0,0.25);
        }
        .popup-btn:active {
            transform: translateY(-1px);
        }
        .popup-btn i {
            font-size: 19px;
            z-index: 1;
        }
        .popup-btn span {
            z-index: 1;
        }

        .btn-next-difficulty {
            background: linear-gradient(135deg, #f39c12 0%, #e74c3c 100%);
            color: white;
        }
        .btn-next-level {
            background: linear-gradient(135deg, #27ae60 0%, #229954 100%);
            color: white;
        }
        .btn-play-again {
            background: linear-gradient(135deg, #3498db 0%, #2980b9 100%);
            color: white;
        }
        .btn-select-game {
            background: linear-gradient(135deg, #9b59b6 0%, #8e44ad 100%);
            color: white;
        }
        .btn-home {
            background: #95a5a6;
            color: white;
        }

        /* Pause Modal - Simpler Style */
        .pause-modal .modal-content {
            background: white;
            padding: 40px;
            border-radius: 20px;
            max-width: 450px;
            width: 90%;
            text-align: center;
            animation: slideDown 0.3s;
        }
        @keyframes slideDown {
            from { transform: translateY(-100px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .pause-icon {
            font-size: 80px;
            margin-bottom: 20px;
        }
        .pause-title {
            font-size: 32px;
            font-weight: 700;
            color: #333;
            margin-bottom: 15px;
        }
        .pause-text {
            color: #6c757d;
            margin-bottom: 30px;
            font-size: 16px;
        }
        .pause-buttons {
            display: flex;
            gap: 12px;
        }
        .btn {
            flex: 1;
            padding: 16px 20px;
            border: none;
            border-radius: 12px;
            font-family: 'Kanit', sans-serif;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
        }
        .btn-success {
            background: #28a745;
            color: white;
        }
        .btn-warning {
            background: #ffc107;
            color: #000;
        }
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }

        @media (max-width: 768px) {
            .game-header {
                flex-direction: column;
                align-items: flex-start;
            }
            .stats-bar {
                width: 100%;
                justify-content: space-between;
            }
            .items-grid {
                grid-template-columns: repeat(auto-fill, minmax(100px, 1fr));
            }
            .score-popup {
                padding: 35px 25px;
            }
            .popup-title {
                font-size: 32px;
            }
            .star {
                font-size: 45px;
            }
            .popup-btn {
                font-size: 15px;
                padding: 16px 20px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <div class="game-header">
            <div class="game-info">
                <div class="game-title">
                    <i class="fas fa-brain"></i> <?php echo htmlspecialchars($category['name']); ?>
                </div>
                <span class="game-badge"><?php echo htmlspecialchars($difficulty['name']); ?></span>
            </div>
            
            <div class="game-controls">
                <button class="control-btn btn-pause" onclick="togglePause()">
                    <i class="fas fa-pause" id="pauseIcon"></i>
                    <span id="pauseText">หยุดชั่วคราว</span>
                </button>
                <button class="control-btn btn-quit" onclick="confirmQuit()">
                    <i class="fas fa-times"></i> เลิกเล่น
                </button>
            </div>
        </div>

        <div class="game-header">
            <div class="stats-bar">
                <div class="stat-item">
                    <i class="fas fa-clock stat-icon"></i>
                    <div>
                        <div style="font-size: 12px; color: #6c757d;">เวลา</div>
                        <div class="stat-value" id="timeDisplay">00:00</div>
                    </div>
                </div>
                <div class="stat-item">
                    <i class="fas fa-hand-pointer stat-icon"></i>
                    <div>
                        <div style="font-size: 12px; color: #6c757d;">การเคลื่อนไหว</div>
                        <div class="stat-value" id="movesDisplay">0</div>
                    </div>
                </div>
                <div class="stat-item">
                    <i class="fas fa-check-circle stat-icon"></i>
                    <div>
                        <div style="font-size: 12px; color: #6c757d;">จับคู่แล้ว</div>
                        <div class="stat-value"><span id="matchedDisplay">0</span> / <?php echo $difficulty['pairs']; ?></div>
                    </div>
                </div>
                <div class="stat-item">
                    <i class="fas fa-trophy stat-icon"></i>
                    <div>
                        <div style="font-size: 12px; color: #6c757d;">คะแนน</div>
                        <div class="stat-value" id="scoreDisplay">0</div>
                    </div>
                </div>
            </div>
        </div>

        <?php if (count($user_items) > 0): ?>
        <div class="items-panel">
            <div class="items-title">
                <i class="fas fa-magic"></i> ไอเทมช่วยเหลือ
            </div>
            <div class="items-grid">
                <?php foreach ($user_items as $item): ?>
                <div class="item-card" 
                     data-item-id="<?php echo $item['item_id']; ?>"
                     data-effect-type="<?php echo $item['effect_type']; ?>"
                     onclick="useItem(<?php echo $item['item_id']; ?>, '<?php echo htmlspecialchars($item['effect_type']); ?>')">
                    <div class="item-icon"><?php echo $item['icon'] ?? '🎁'; ?></div>
                    <div class="item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                    <div class="item-quantity">มี <?php echo $item['quantity']; ?> ชิ้น</div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="game-board-container">
            <div class="game-board" id="gameBoard"></div>
        </div>
    </div>

    <!-- Pause Modal -->
    <div id="pauseModal" class="modal-overlay pause-modal">
        <div class="modal-content">
            <div class="pause-icon">⏸️</div>
            <h2 class="pause-title">หยุดเล่นชั่วคราว</h2>
            <p class="pause-text">เกมถูกหยุดชั่วคราว</p>
            <div class="pause-buttons">
                <button class="btn btn-success" onclick="togglePause()">
                    <i class="fas fa-play"></i> เล่นต่อ
                </button>
                <button class="btn btn-warning" onclick="closePauseAndQuit()">
                    <i class="fas fa-home"></i> เลิกเล่น
                </button>
            </div>
        </div>
    </div>

    <!-- Enhanced Score Popup -->
    <div id="scoreModal" class="modal-overlay">
        <div class="score-popup">
            <div class="popup-bg-decoration"></div>
            <div class="popup-bg-decoration"></div>
            
            <div class="popup-content">
                <div class="popup-icon" id="popupIcon">🎉</div>
                <h1 class="popup-title">ยินดีด้วย!</h1>
                <p class="popup-subtitle">คุณทำได้สำเร็จ</p>

                <!-- Star Rating -->
                <div class="stars-container" id="starsContainer">
                    <span class="star">⭐</span>
                    <span class="star">⭐</span>
                    <span class="star">⭐</span>
                </div>

                <!-- Difficulty Badge -->
                <div class="difficulty-badge">
                    <i class="fas fa-layer-group"></i>
                    <span class="difficulty-name">ระดับ: <?php echo htmlspecialchars($difficulty['name']); ?></span>
                </div>

                <!-- Stats -->
                <div class="stats-grid">
                    <div class="stat-row">
                        <div class="stat-label">
                            <i class="fas fa-trophy"></i>
                            <span>คะแนนที่ได้</span>
                        </div>
                        <div class="stat-value" id="finalScore">0</div>
                    </div>
                    <div class="stat-row">
                        <div class="stat-label">
                            <i class="fas fa-clock"></i>
                            <span>เวลาที่ใช้</span>
                        </div>
                        <div class="stat-value" id="finalTime">00:00</div>
                    </div>
                    <div class="stat-row">
                        <div class="stat-label">
                            <i class="fas fa-hand-pointer"></i>
                            <span>จำนวนการเคลื่อนไหว</span>
                        </div>
                        <div class="stat-value" id="finalMoves">0</div>
                    </div>
                </div>

                <!-- Action Buttons -->
                <div class="popup-buttons">
                    <?php if ($next_difficulty): ?>
                    <button class="popup-btn btn-next-difficulty" onclick="nextDifficulty()">
                        <i class="fas fa-arrow-up"></i>
                        <span>ความยากถัดไป: <?php echo htmlspecialchars($next_difficulty['name']); ?></span>
                    </button>
                    <?php endif; ?>
                    
                    <button class="popup-btn btn-play-again" onclick="playAgain()">
                        <i class="fas fa-redo"></i>
                        <span>เล่นอีกครั้ง</span>
                    </button>
                    
                    <button class="popup-btn btn-select-game" onclick="selectNewGame()">
                        <i class="fas fa-gamepad"></i>
                        <span>เลือกเกมใหม่</span>
                    </button>
                    
                    <button class="popup-btn btn-home" onclick="goHome()">
                        <i class="fas fa-home"></i>
                        <span>กลับหน้าหลัก</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <script>
        const categoryId = <?php echo $category_id; ?>;
        const difficultyId = <?php echo $difficulty_id; ?>;
        const pairs = <?php echo $difficulty['pairs']; ?>;
        const baseScore = <?php echo $difficulty['base_score']; ?>;
        const timeLimit = <?php echo $difficulty['time_limit']; ?>;
        const nextDifficultyId = <?php echo $next_difficulty ? $next_difficulty['id'] : 'null'; ?>;
        
        let cards = [];
        let flippedCards = [];
        let matchedPairs = 0;
        let moves = 0;
        let score = 0;
        let gameTime = 0;
        let timerInterval;
        let isPaused = false;
        let usedItems = [];
        let revealedCards = new Set();

        async function initGame() {
            try {
                const response = await fetch(`../controllers/GameController.php?action=get_items&category_id=${categoryId}&pairs=${pairs}`);
                const vocabs = await response.json();
                
                if (!response.ok || vocabs.error) {
                    throw new Error(vocabs.message || 'ไม่สามารถโหลดข้อมูลได้');
                }
                
                createCards(vocabs);
                renderBoard();
                startTimer();
            } catch (error) {
                console.error('Error initializing game:', error);
                alert('เกิดข้อผิดพลาดในการโหลดเกม: ' + error.message);
                window.location.href = 'game_select.php';
            }
        }

        function createCards(vocabs) {
            cards = [];
            let id = 0;
            
            vocabs.forEach(vocab => {
                cards.push({
                    id: id++,
                    vocabId: vocab.id,
                    type: 'text',
                    content: vocab.word
                });
                
                if (vocab.image && vocab.image.trim() !== '') {
                    cards.push({
                        id: id++,
                        vocabId: vocab.id,
                        type: 'image',
                        content: vocab.image.startsWith('uploads/') ? '../' + vocab.image : vocab.image
                    });
                } else {
                    cards.push({
                        id: id++,
                        vocabId: vocab.id,
                        type: 'text',
                        content: vocab.translation
                    });
                }
            });
            
            shuffleCards();
        }

        function shuffleCards() {
            for (let i = cards.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [cards[i], cards[j]] = [cards[j], cards[i]];
            }
        }

        function renderBoard() {
            const gameBoard = document.getElementById('gameBoard');
            gameBoard.innerHTML = '';
            
            const totalCards = cards.length;
            let columns;
            if (totalCards <= 12) columns = 3;
            else if (totalCards <= 20) columns = 4;
            else if (totalCards <= 30) columns = 5;
            else columns = 6;
            
            gameBoard.style.gridTemplateColumns = `repeat(${columns}, 1fr)`;
            
            cards.forEach(card => {
                const cardElement = document.createElement('div');
                cardElement.className = 'memory-card';
                cardElement.dataset.id = card.id;
                cardElement.dataset.vocabId = card.vocabId;
                
                if (revealedCards.has(card.id)) {
                    cardElement.classList.add('revealed', 'flip');
                }
                
                let backContent = card.type === 'image' 
                    ? `<img src="${card.content}" alt="card">`
                    : card.content;
                
                cardElement.innerHTML = `
                    <div class="card-front">❓</div>
                    <div class="card-back">${backContent}</div>
                `;
                cardElement.addEventListener('click', () => flipCard(card, cardElement));
                gameBoard.appendChild(cardElement);
            });
        }

        function flipCard(card, element) {
            if (isPaused || flippedCards.length >= 2 || element.classList.contains('flip') || element.classList.contains('matched')) {
                return;
            }

            element.classList.add('flip');
            flippedCards.push({ card, element });

            if (flippedCards.length === 2) {
                moves++;
                document.getElementById('movesDisplay').textContent = moves;
                setTimeout(checkMatch, 800);
            }
        }

        function checkMatch() {
            const [first, second] = flippedCards;

            if (first.card.vocabId === second.card.vocabId) {
                first.element.classList.add('matched');
                second.element.classList.add('matched');
                matchedPairs++;
                
                const timeBonus = Math.max(0, Math.floor((timeLimit - gameTime) / 10));
                const movesPenalty = Math.max(0, moves * 5);
                score += (baseScore + timeBonus - movesPenalty);
                
                document.getElementById('matchedDisplay').textContent = matchedPairs;
                document.getElementById('scoreDisplay').textContent = score;

                if (matchedPairs === pairs) {
                    setTimeout(endGame, 500);
                }
            } else {
                setTimeout(() => {
                    if (!revealedCards.has(first.card.id)) {
                        first.element.classList.remove('flip');
                    }
                    if (!revealedCards.has(second.card.id)) {
                        second.element.classList.remove('flip');
                    }
                }, 500);
            }

            flippedCards = [];
        }

        function startTimer() {
            timerInterval = setInterval(() => {
                if (!isPaused) {
                    gameTime++;
                    const mins = Math.floor(gameTime / 60).toString().padStart(2, '0');
                    const secs = (gameTime % 60).toString().padStart(2, '0');
                    document.getElementById('timeDisplay').textContent = `${mins}:${secs}`;
                }
            }, 1000);
        }

        function togglePause() {
            isPaused = !isPaused;
            const modal = document.getElementById('pauseModal');
            const icon = document.getElementById('pauseIcon');
            const text = document.getElementById('pauseText');
            
            if (isPaused) {
                modal.classList.add('active');
                icon.className = 'fas fa-play';
                text.textContent = 'เล่นต่อ';
            } else {
                modal.classList.remove('active');
                icon.className = 'fas fa-pause';
                text.textContent = 'หยุดชั่วคราว';
            }
        }

        function confirmQuit() {
            if (confirm('คุณต้องการเลิกเล่นหรือไม่? (ผลการเล่นจะไม่ถูกบันทึก)')) {
                window.location.href = 'user_dashboard.php';
            }
        }

        function closePauseAndQuit() {
            if (confirm('คุณต้องการเลิกเล่นหรือไม่? (ผลการเล่นจะไม่ถูกบันทึก)')) {
                window.location.href = 'user_dashboard.php';
            }
        }

        async function useItem(itemId, effectType) {
            if (isPaused) {
                alert('ไม่สามารถใช้ไอเทมขณะหยุดเกมได้');
                return;
            }

            const itemCard = document.querySelector(`[data-item-id="${itemId}"]`);
            if (itemCard.classList.contains('item-used')) {
                alert('คุณได้ใช้ไอเทมนี้ไปแล้ว');
                return;
            }

            switch(effectType) {
                case 'reveal_two':
                    revealRandomPair(1);
                    break;
                case 'freeze_time':
                    gameTime = Math.max(0, gameTime - 10);
                    break;
                case 'remove_wrong':
                    alert('ไอเทมนี้ยังไม่รองรับในโหมดนี้');
                    return;
                default:
                    alert('ไอเทมนี้ยังไม่รองรับ');
                    return;
            }

            itemCard.classList.add('item-used');
            itemCard.classList.add('item-disabled');
            usedItems.push(itemId);

            await fetch('../controllers/ItemController.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `action=use_item&item_id=${itemId}`
            });
        }

        function revealRandomPair(count = 1) {
            const unmatchedCards = cards.filter(card => {
                const element = document.querySelector(`[data-id="${card.id}"]`);
                return !element.classList.contains('matched') && !revealedCards.has(card.id);
            });

            if (unmatchedCards.length < 2) return;

            const groups = {};
            unmatchedCards.forEach(card => {
                if (!groups[card.vocabId]) groups[card.vocabId] = [];
                groups[card.vocabId].push(card);
            });

            const completePairs = Object.values(groups).filter(group => group.length >= 2);
            if (completePairs.length === 0) return;

            for (let i = 0; i < Math.min(count, completePairs.length); i++) {
                const randomPair = completePairs[Math.floor(Math.random() * completePairs.length)];
                randomPair.slice(0, 2).forEach(card => {
                    revealedCards.add(card.id);
                    const element = document.querySelector(`[data-id="${card.id}"]`);
                    element.classList.add('revealed', 'flip');
                    setTimeout(() => element.classList.remove('revealed'), 2000);
                });
            }
        }

        async function endGame() {
            clearInterval(timerInterval);
            
            const formData = new FormData();
            formData.append('action', 'save_free_game');
            formData.append('category_id', categoryId);
            formData.append('difficulty_id', difficultyId);
            formData.append('score', score);
            formData.append('time_used', gameTime);
            formData.append('moves_count', moves);

            try {
                await fetch('../controllers/GameController.php', {
                    method: 'POST',
                    body: formData
                });
            } catch (error) {
                console.error('Error:', error);
            }
            
            showScorePopup();
        }

        function showScorePopup() {
            const mins = Math.floor(gameTime / 60).toString().padStart(2, '0');
            const secs = (gameTime % 60).toString().padStart(2, '0');
            
            document.getElementById('finalScore').textContent = score;
            document.getElementById('finalTime').textContent = `${mins}:${secs}`;
            document.getElementById('finalMoves').textContent = moves;
            
            // Calculate star rating
            const maxScore = baseScore * pairs;
            const scorePercentage = (score / maxScore) * 100;
            let stars = 1;
            if (scorePercentage >= 80) stars = 3;
            else if (scorePercentage >= 50) stars = 2;
            
            // Animate stars
            const starElements = document.querySelectorAll('.star');
            starElements.forEach((star, index) => {
                setTimeout(() => {
                    if (index < stars) {
                        star.classList.add('filled');
                    }
                }, index * 200);
            });
            
            document.getElementById('scoreModal').classList.add('active');
        }

        function playAgain() {
            window.location.reload();
        }

        function nextDifficulty() {
            if (nextDifficultyId) {
                window.location.href = `play_game_improve.php?category=${categoryId}&difficulty=${nextDifficultyId}`;
            } else {
                alert('คุณผ่านระดับความยากสูงสุดแล้ว!');
                selectNewGame();
            }
        }

        function selectNewGame() {
            window.location.href = 'game_select.php';
        }

        function goHome() {
            window.location.href = 'user_dashboard.php';
        }

        window.onload = function() {
            initGame();
        };
    </script>
</body>
</html>