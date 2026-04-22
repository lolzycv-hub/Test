<?php
require_once '../config/config.php';
require_once '../models/Game.php';
requireLogin();

$gameModel = new GameModel();
$category_id = $_GET['category'] ?? null;
$difficulty_id = $_GET['difficulty'] ?? null;
$stage_id = $_GET['stage'] ?? null;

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

// ดึงข้อมูลด่านถ้ามี
$stage = null;
$next_stage = null;
$stage_number = 0;
if ($stage_id) {
    $stmt = $db->prepare("SELECT * FROM stages WHERE id = ? AND status = 'active'");
    $stmt->execute([$stage_id]);
    $stage = $stmt->fetch();
    
    if ($stage) {
        $stage_number = $stage['stage_number'];
        // หาด่านถัดไปในหมวดหมู่เดียวกัน
        $stmt = $db->prepare("
            SELECT * FROM stages 
            WHERE category_id = ? AND difficulty_id = ? AND stage_number > ? AND status = 'active'
            ORDER BY stage_number ASC 
            LIMIT 1
        ");
        $stmt->execute([$category_id, $difficulty_id, $stage['stage_number']]);
        $next_stage = $stmt->fetch();
    }
}

// ถ้าไม่มีด่านถัดไปในหมวดหมู่และระดับความยากเดียวกัน ให้หาระดับความยากถัดไป
$next_difficulty = null;
if (!$next_stage) {
    $stmt = $db->prepare("SELECT * FROM difficulty_levels WHERE id > ? ORDER BY id ASC LIMIT 1");
    $stmt->execute([$difficulty_id]);
    $next_difficulty = $stmt->fetch();
}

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
    <title><?php echo $stage ? 'ด่าน ' . $stage_number : 'เล่นเกม'; ?> - <?php echo htmlspecialchars($category['name']); ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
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
            flex-wrap: wrap;
        }
        .game-title {
            font-size: 24px;
            font-weight: 700;
            color: #667eea;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .game-badge {
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            background: rgba(102, 126, 234, 0.1);
            color: #667eea;
        }
        .stage-badge {
            padding: 6px 15px;
            border-radius: 20px;
            font-size: 14px;
            font-weight: 600;
            background: rgba(231, 76, 60, 0.1);
            color: #e74c3c;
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

        /* Enhanced Score Popup - ปรับขนาดให้เล็กลงและพอดี */
        .score-popup {
            background: linear-gradient(to bottom, #ffffff 0%, #f8f9fa 100%);
            border-radius: 25px;
            padding: 35px 30px;
            max-width: 450px;
            width: 90%;
            text-align: center;
            box-shadow: 0 30px 90px rgba(0,0,0,0.5);
            animation: popupBounce 0.7s cubic-bezier(0.68, -0.55, 0.265, 1.55);
            position: relative;
            overflow: hidden;
            border: 3px solid rgba(255, 255, 255, 0.3);
        }
        @keyframes popupBounce {
            0% {
                transform: scale(0.2) translateY(-150px) rotate(-15deg);
                opacity: 0;
            }
            60% {
                transform: scale(1.08) translateY(15px) rotate(3deg);
                opacity: 1;
            }
            80% {
                transform: scale(0.95) translateY(-8px) rotate(-2deg);
            }
            100% {
                transform: scale(1) translateY(0) rotate(0);
            }
        }

        /* Confetti Animation Background */
        .popup-bg-decoration {
            position: absolute;
            width: 100%;
            height: 100%;
            top: 0;
            left: 0;
            pointer-events: none;
            overflow: hidden;
            z-index: 0;
        }
        .confetti {
            position: absolute;
            width: 10px;
            height: 10px;
            background: #ffd700;
            animation: confettiFall 3s linear infinite;
            opacity: 0;
        }
        @keyframes confettiFall {
            0% { 
                top: -10%; 
                opacity: 1; 
                transform: translateX(0) rotate(0deg); 
            }
            100% { 
                top: 110%; 
                opacity: 0; 
                transform: translateX(100px) rotate(720deg); 
            }
        }

        /* Gradient Circles */
        .gradient-circle {
            position: absolute;
            border-radius: 50%;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.15) 0%, rgba(118, 75, 162, 0.15) 100%);
            z-index: 0;
            animation: float 6s ease-in-out infinite;
        }
        .gradient-circle:nth-child(1) {
            width: 250px;
            height: 250px;
            top: -80px;
            right: -80px;
            animation-delay: 0s;
        }
        .gradient-circle:nth-child(2) {
            width: 200px;
            height: 200px;
            bottom: -60px;
            left: -60px;
            animation-delay: 1s;
        }
        .gradient-circle:nth-child(3) {
            width: 150px;
            height: 150px;
            top: 50%;
            left: -40px;
            animation-delay: 2s;
        }
        @keyframes float {
            0%, 100% { transform: translateY(0px) scale(1); }
            50% { transform: translateY(-20px) scale(1.05); }
        }

        .popup-content {
            position: relative;
            z-index: 1;
        }

        /* Trophy Icon with Animation */
        .popup-icon {
            font-size: 70px;
            margin-bottom: 15px;
            animation: iconBounce 1s ease infinite;
            display: inline-block;
            filter: drop-shadow(0 10px 20px rgba(255, 193, 7, 0.5));
        }
        @keyframes iconBounce {
            0%, 100% { transform: translateY(0) rotate(0deg); }
            25% { transform: translateY(-15px) rotate(-5deg); }
            50% { transform: translateY(0) rotate(0deg); }
            75% { transform: translateY(-8px) rotate(5deg); }
        }

        .popup-title {
            font-size: 36px;
            font-weight: 900;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 50%, #f39c12 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 8px;
            text-shadow: 0 3px 15px rgba(102, 126, 234, 0.3);
            letter-spacing: 1px;
        }

        .popup-subtitle {
            font-size: 16px;
            color: #6c757d;
            margin-bottom: 20px;
            font-weight: 500;
        }

        /* Stats Grid - ปรับปรุงให้สวยขึ้น */
        .stats-grid {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 18px;
            padding: 20px 18px;
            margin: 20px 0;
            box-shadow: 0 15px 40px rgba(102, 126, 234, 0.4);
            position: relative;
            overflow: hidden;
        }
        .stats-grid::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: linear-gradient(45deg, transparent 30%, rgba(255,255,255,0.1) 50%, transparent 70%);
            animation: shimmer 3s infinite;
        }
        @keyframes shimmer {
            0% { transform: translateX(-100%); }
            100% { transform: translateX(100%); }
        }

        .stat-row {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 0;
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            position: relative;
            z-index: 1;
        }
        .stat-row:last-child {
            border-bottom: none;
        }
        .stat-label {
            display: flex;
            align-items: center;
            gap: 10px;
            color: rgba(255, 255, 255, 0.95);
            font-size: 15px;
            font-weight: 600;
        }
        .stat-label i {
            font-size: 18px;
            width: 25px;
            text-align: center;
        }
        .stat-value {
            color: white;
            font-size: 22px;
            font-weight: 900;
            text-shadow: 0 2px 8px rgba(0,0,0,0.3);
            letter-spacing: 0.5px;
        }
        .stat-value.penalty {
            color: #ff6b6b;
            font-size: 18px;
        }

        /* Action Buttons - ปรับปรุงให้สวยและใช้งานง่ายขึ้น */
        .popup-buttons {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 10px;
            margin-top: 25px;
        }
        .popup-buttons .btn-home {
            grid-column: 1 / -1;
        }
        .popup-btn {
            padding: 14px 20px;
            border: none;
            border-radius: 12px;
            font-family: 'Kanit', sans-serif;
            font-size: 15px;
            font-weight: 700;
            cursor: pointer;
            transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
            box-shadow: 0 4px 15px rgba(0,0,0,0.15);
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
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
            background: rgba(255, 255, 255, 0.4);
            transform: translate(-50%, -50%);
            transition: width 0.6s, height 0.6s;
        }
        .popup-btn:hover::before {
            width: 400px;
            height: 400px;
        }
        .popup-btn:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.25);
        }
        .popup-btn:active {
            transform: translateY(-1px);
            box-shadow: 0 4px 12px rgba(0,0,0,0.2);
        }
        .popup-btn i {
            font-size: 16px;
            z-index: 1;
        }
        .popup-btn span {
            z-index: 1;
        }

        /* Button Colors - ปรับสีให้สวยและโดดเด่นขึ้น */
        .btn-play-again {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        .btn-play-again:hover {
            background: linear-gradient(135deg, #5568d3 0%, #6a3f91 100%);
        }
        .btn-next-stage {
            background: linear-gradient(135deg, #2ecc71 0%, #27ae60 100%);
            color: white;
        }
        .btn-next-stage:hover {
            background: linear-gradient(135deg, #29b765 0%, #229954 100%);
        }
        .btn-home {
            background: linear-gradient(135deg, #ffd93d 0%, #f39c12 100%);
            color: #333;
            font-weight: 800;
        }
        .btn-home:hover {
            background: linear-gradient(135deg, #ffc107 0%, #e67e22 100%);
        }

        /* Responsive adjustments */
        @media (max-width: 600px) {
            .score-popup {
                padding: 30px 20px;
            }
            .popup-title {
                font-size: 28px;
            }
            .popup-icon {
                font-size: 60px;
            }
            .popup-buttons {
                grid-template-columns: 1fr;
            }
            .popup-buttons .btn-home {
                grid-column: 1;
            }
        }

        /* Pause Modal */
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
            from {
                transform: translateY(-100px);
                opacity: 0;
            }
            to {
                transform: translateY(0);
                opacity: 1;
            }
        }
        .pause-title {
            font-size: 32px;
            font-weight: 700;
            color: #667eea;
            margin-bottom: 30px;
        }
        .pause-buttons {
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .pause-btn {
            padding: 15px 25px;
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
            gap: 10px;
        }
        .pause-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .btn-resume {
            background: #28a745;
            color: white;
        }
        .btn-pause-quit {
            background: #dc3545;
            color: white;
        }

        /* Custom Alert Modal */
        .custom-alert {
            background: white;
            padding: 35px 40px;
            border-radius: 20px;
            max-width: 450px;
            width: 90%;
            text-align: center;
            animation: popIn 0.3s ease;
        }
        @keyframes popIn {
            from {
                transform: scale(0.8);
                opacity: 0;
            }
            to {
                transform: scale(1);
                opacity: 1;
            }
        }
        .alert-icon {
            font-size: 60px;
            margin-bottom: 20px;
        }
        .alert-title {
            font-size: 24px;
            font-weight: 700;
            color: #333;
            margin-bottom: 10px;
        }
        .alert-message {
            font-size: 16px;
            color: #6c757d;
            margin-bottom: 25px;
        }
        .alert-buttons {
            display: flex;
            gap: 10px;
            justify-content: center;
        }
        .alert-btn {
            padding: 12px 30px;
            border: none;
            border-radius: 10px;
            font-family: 'Kanit', sans-serif;
            font-size: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s;
        }
        .alert-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.2);
        }
        .btn-alert-ok {
            background: #667eea;
            color: white;
        }
        .btn-alert-cancel {
            background: #6c757d;
            color: white;
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Game Header -->
        <div class="game-header">
            <div class="game-info">
                <div class="game-title">
                    <i class="fas fa-gamepad"></i>
                    <?php echo htmlspecialchars($category['name']); ?>
                </div>
                <div class="game-badge"><?php echo htmlspecialchars($difficulty['name']); ?></div>
                <?php if ($stage): ?>
                    <div class="stage-badge">ด่าน <?php echo $stage_number; ?></div>
                <?php endif; ?>
            </div>
            <div class="game-controls">
                <button class="control-btn btn-pause" onclick="togglePause()">
                    <i class="fas fa-pause" id="pauseIcon"></i>
                    <span id="pauseText">หยุดชั่วคราว</span>
                </button>
                <button class="control-btn btn-quit" onclick="confirmQuit()">
                    <i class="fas fa-times"></i>
                    <span>ออกจากเกม</span>
                </button>
            </div>
        </div>

        <!-- Game Stats Bar -->
        <div class="game-header">
            <div class="stats-bar">
                <div class="stat-item">
                    <i class="fas fa-trophy stat-icon"></i>
                    <span>คะแนน: <span class="stat-value" id="scoreDisplay">0</span></span>
                </div>
                <div class="stat-item">
                    <i class="fas fa-clock stat-icon"></i>
                    <span>เวลา: <span class="stat-value" id="timeDisplay">00:00</span></span>
                </div>
                <div class="stat-item">
                    <i class="fas fa-hand-pointer stat-icon"></i>
                    <span>จำนวนการเคลื่อนไหว: <span class="stat-value" id="movesDisplay">0</span></span>
                </div>
                <div class="stat-item">
                    <i class="fas fa-check-double stat-icon"></i>
                    <span>คู่ที่จับคู่แล้ว: <span class="stat-value" id="matchedDisplay">0</span></span>
                </div>
            </div>
        </div>

        <!-- Items Panel -->
        <?php if (!empty($user_items)): ?>
        <div class="items-panel">
            <div class="items-title">
                <i class="fas fa-magic"></i>
                ไอเทมของคุณ
            </div>
            <div class="items-grid">
                <?php foreach ($user_items as $item): ?>
                    <div class="item-card" 
                         data-item-id="<?php echo $item['item_id']; ?>"
                         onclick="useItem(<?php echo $item['item_id']; ?>, '<?php echo $item['effect_type']; ?>')">
                        <div class="item-icon"><?php echo $item['icon']; ?></div>
                        <div class="item-name"><?php echo htmlspecialchars($item['name']); ?></div>
                        <div class="item-quantity">จำนวน: <?php echo $item['quantity']; ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
        <?php endif; ?>

        <!-- Game Board -->
        <div class="game-board-container">
            <div class="game-board" id="gameBoard"></div>
        </div>
    </div>

    <!-- Pause Modal -->
    <div class="modal-overlay pause-modal" id="pauseModal">
        <div class="modal-content">
            <div class="pause-title">
                <i class="fas fa-pause-circle"></i> หยุดชั่วคราว
            </div>
            <div class="pause-buttons">
                <button class="pause-btn btn-resume" onclick="togglePause()">
                    <i class="fas fa-play"></i>
                    <span>เล่นต่อ</span>
                </button>
                <button class="pause-btn btn-pause-quit" onclick="closePauseAndQuit()">
                    <i class="fas fa-times"></i>
                    <span>ออกจากเกม</span>
                </button>
            </div>
        </div>
    </div>

    <!-- Score Modal - ปรับปรุงให้สวยงามเหมือนตัวอย่าง -->
    <div class="modal-overlay" id="scoreModal">
        <div class="score-popup">
            <!-- Background Decorations -->
            <div class="popup-bg-decoration">
                <div class="gradient-circle"></div>
                <div class="gradient-circle"></div>
                <div class="gradient-circle"></div>
            </div>

            <div class="popup-content">
                <!-- Trophy Icon -->
                <div class="popup-icon">🎉</div>
                
                <!-- Title -->
                <div class="popup-title">ยินดีด้วย!</div>
                <div class="popup-subtitle">คุณผ่านด่านนี้แล้ว</div>

                <!-- Stats Display -->
                <div class="stats-grid">
                    <div class="stat-row">
                        <div class="stat-label">
                            <i class="fas fa-trophy"></i>
                            <span>คะแนน</span>
                        </div>
                        <div class="stat-value" id="finalScore">0</div>
                    </div>
                    <div class="stat-row">
                        <div class="stat-label">
                            <i class="fas fa-clock"></i>
                            <span>เวลา</span>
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
                    <button class="popup-btn btn-play-again" onclick="playAgain()">
                        <i class="fas fa-redo"></i>
                        <span>เล่นอีกครั้ง</span>
                    </button>
                    <?php if ($next_difficulty): ?>
                    <button class="popup-btn btn-next-stage" onclick="nextDifficulty()">
                        <i class="fas fa-level-up-alt"></i>
                        <span>ระดับถัดไป</span>
                    </button>
                    <?php endif; ?>
                    <button class="popup-btn btn-home" onclick="goHome()">
                        <i class="fas fa-home"></i>
                        <span>จบเกม</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Custom Alert Modal -->
    <div class="modal-overlay" id="customAlertModal">
        <div class="custom-alert">
            <div class="alert-icon" id="alertIcon"></div>
            <div class="alert-title" id="alertTitle"></div>
            <div class="alert-message" id="alertMessage"></div>
            <div class="alert-buttons">
                <button class="alert-btn btn-alert-ok" onclick="closeCustomAlert()">ตกลง</button>
            </div>
        </div>
    </div>

    <script>
        const categoryId = <?php echo $category_id; ?>;
        const difficultyId = <?php echo $difficulty_id; ?>;
        const stageId = <?php echo $stage_id ? $stage_id : 'null'; ?>;
        const nextStageId = <?php echo $next_stage ? $next_stage['id'] : 'null'; ?>;
        const nextDifficultyId = <?php echo $next_difficulty ? $next_difficulty['id'] : 'null'; ?>;
        const pairs = <?php echo $difficulty['pairs']; ?>;
        const baseScore = <?php echo $difficulty['base_score']; ?>;
        const timeLimit = <?php echo $difficulty['time_limit']; ?>;

        let cards = [];
        let flippedCards = [];
        let matchedPairs = 0;
        let moves = 0;
        let score = 0;
        let gameTime = 0;
        let timerInterval = null;
        let isPaused = false;
        let usedItems = [];
        let revealedCards = new Set();

        async function initGame() {
            try {
                // ใช้ GET method สำหรับ get_items API
                const response = await fetch(`../controllers/GameController.php?action=get_items&category_id=${categoryId}&pairs=${pairs}`);
                const vocabs = await response.json();
                
                if (!response.ok || vocabs.error) {
                    // ถ้ามี error ให้แสดง popup และ redirect กลับ
                    showCustomAlert(
                        vocabs.message || 'ไม่สามารถโหลดข้อมูลเกมได้',
                        'เกิดข้อผิดพลาด',
                        '❌'
                    );
                    setTimeout(() => {
                        window.location.href = 'game_select.php';
                    }, 2000);
                    return;
                }
                
                // สร้างการ์ดจาก vocabulary ที่ได้
                createGameBoard(vocabs);
                startTimer();
            } catch (error) {
                console.error('Error initializing game:', error);
                showCustomAlert(
                    'เกิดข้อผิดพลาดในการโหลดเกม กรุณาลองใหม่อีกครั้ง',
                    'เกิดข้อผิดพลาด',
                    '❌'
                );
                setTimeout(() => {
                    window.location.href = 'game_select.php';
                }, 2000);
            }
        }

        function createGameBoard(vocabs) {
            const gameBoard = document.getElementById('gameBoard');
            cards = [];
            let cardId = 0;

            // สร้างคู่การ์ดจาก vocabulary
            vocabs.forEach(vocab => {
                // การ์ดใบแรก - คำศัพท์ (word)
                cards.push({
                    id: cardId++,
                    vocabId: vocab.id,
                    content: vocab.word,
                    type: 'text'
                });
                
                // การ์ดใบที่สอง - รูปภาพหรือคำแปล
                if (vocab.image && vocab.image.trim() !== '') {
                    // ถ้ามีรูปภาพ ใช้รูปภาพ
                    const imagePath = vocab.image.startsWith('uploads/') 
                        ? '../' + vocab.image 
                        : vocab.image;
                    cards.push({
                        id: cardId++,
                        vocabId: vocab.id,
                        content: imagePath,
                        type: 'image'
                    });
                } else {
                    // ถ้าไม่มีรูปภาพ ใช้คำแปล
                    cards.push({
                        id: cardId++,
                        vocabId: vocab.id,
                        content: vocab.translation,
                        type: 'text'
                    });
                }
            });

            // สับการ์ด
            cards.sort(() => Math.random() - 0.5);

            // กำหนดจำนวนคอลัมน์ตามจำนวนการ์ด
            const totalCards = cards.length;
            let columns;
            if (totalCards <= 12) columns = 3;
            else if (totalCards <= 20) columns = 4;
            else if (totalCards <= 30) columns = 5;
            else columns = 6;
            
            gameBoard.style.gridTemplateColumns = `repeat(${columns}, 1fr)`;

            // สร้าง HTML สำหรับการ์ดแต่ละใบ
            gameBoard.innerHTML = '';
            cards.forEach(card => {
                const cardElement = document.createElement('div');
                cardElement.className = 'memory-card';
                cardElement.dataset.id = card.id;
                
                const cardFront = document.createElement('div');
                cardFront.className = 'card-front';
                cardFront.innerHTML = '<i class="fas fa-question"></i>';
                
                const cardBack = document.createElement('div');
                cardBack.className = 'card-back';
                if (card.type === 'image') {
                    cardBack.innerHTML = `<img src="${card.content}" alt="card image">`;
                } else {
                    cardBack.textContent = card.content;
                }
                
                cardElement.appendChild(cardFront);
                cardElement.appendChild(cardBack);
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
                showCustomAlert('ไม่สามารถใช้ไอเทมขณะหยุดเกมได้', 'ไม่สามารถใช้ไอเทม', '⚠️');
                return;
            }

            const itemCard = document.querySelector(`[data-item-id="${itemId}"]`);
            if (itemCard.classList.contains('item-used')) {
                showCustomAlert('คุณได้ใช้ไอเทมนี้ไปแล้ว', 'ไม่สามารถใช้ไอเทม', '⚠️');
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
                    showCustomAlert('ไอเทมนี้ยังไม่รองรับในโหมดนี้', 'ไอเทมไม่รองรับ', 'ℹ️');
                    return;
                default:
                    showCustomAlert('ไอเทมนี้ยังไม่รองรับ', 'ไอเทมไม่รองรับ', 'ℹ️');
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
            
            try {
                // บันทึกผลการเล่นลงฐานข้อมูล
                const formData = new FormData();
                formData.append('action', 'save_free_game');
                formData.append('category_id', categoryId);
                formData.append('difficulty_id', difficultyId);
                formData.append('score', score);
                formData.append('time_used', gameTime);
                formData.append('moves_count', moves);

                await fetch('../controllers/GameController.php', {
                    method: 'POST',
                    body: formData
                });
            } catch (error) {
                console.error('Error saving game:', error);
                // ไม่แสดง error ให้ผู้เล่นเห็น เพราะเกมจบแล้ว
            }
            
            // แสดงป็อปอัพยินดีด้วย
            showScorePopup();
        }

        function showScorePopup() {
            const mins = Math.floor(gameTime / 60).toString().padStart(2, '0');
            const secs = (gameTime % 60).toString().padStart(2, '0');
            
            document.getElementById('finalScore').textContent = score.toLocaleString();
            document.getElementById('finalTime').textContent = `${mins}:${secs}`;
            document.getElementById('finalMoves').textContent = moves.toLocaleString();
            
            document.getElementById('scoreModal').classList.add('active');
        }

        function playAgain() {
            window.location.reload();
        }

        function nextDifficulty() {
            if (nextDifficultyId) {
                window.location.href = `play_game.php?category=${categoryId}&difficulty=${nextDifficultyId}`;
            } else {
                showCustomAlert('คุณผ่านระดับความยากสูงสุดแล้ว!', 'ยินดีด้วย!', '🏆');
                setTimeout(() => goHome(), 2000);
            }
        }

        function goHome() {
            window.location.href = 'user_dashboard.php';
        }

        function showCustomAlert(message, title, icon) {
            document.getElementById('alertIcon').textContent = icon;
            document.getElementById('alertTitle').textContent = title;
            document.getElementById('alertMessage').textContent = message;
            document.getElementById('customAlertModal').classList.add('active');
        }

        function closeCustomAlert() {
            document.getElementById('customAlertModal').classList.remove('active');
        }

        window.onload = function() {
            initGame();
        };
    </script>
</body>
</html>