<?php
require_once '../config/config.php';
require_once '../models/Game.php';
requireLogin();

$gameModel = new GameModel();
$stage_id = $_GET['stage'] ?? null;

if (!$stage_id) {
    header('Location: stages.php');
    exit();
}

$db = Database::getInstance()->getConnection();
$stmt = $db->prepare("
    SELECT s.*, c.name as category_name, c.id as category_id, d.name as difficulty_name, d.pairs, d.time_limit, d.base_score
    FROM stages s
    JOIN categories c ON s.category_id = c.id
    JOIN difficulty_levels d ON s.difficulty_id = d.id
    WHERE s.id = ?
");
$stmt->execute([$stage_id]);
$stage = $stmt->fetch();

if (!$stage) {
    header('Location: stages.php');
    exit();
}

// ตรวจสอบว่ามีด่านถัดไปหรือไม่
$stmt = $db->prepare("
    SELECT id, stage_number, min_score 
    FROM stages 
    WHERE category_id = ? AND stage_number = ? AND status = 'active'
    LIMIT 1
");
$stmt->execute([$stage['category_id'], $stage['stage_number'] + 1]);
$next_stage = $stmt->fetch();

$game_mode = $_GET['mode'] ?? null;
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>เล่นเกม - Memory Game</title>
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
        .container { max-width: 900px; margin: 0 auto; }
        .card {
            background: white;
            border-radius: 15px;
            padding: 30px;
            margin-bottom: 20px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.1);
        }
        .mode-selection {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
        }
        .mode-card {
            padding: 30px;
            border: 3px solid #e9ecef;
            border-radius: 15px;
            text-align: center;
            cursor: pointer;
            transition: all 0.3s;
            text-decoration: none;
            color: #333;
        }
        .mode-card:hover {
            border-color: #667eea;
            transform: translateY(-5px);
            box-shadow: 0 5px 15px rgba(102, 126, 234, 0.3);
        }
        .mode-icon {
            font-size: 48px;
            margin-bottom: 15px;
            color: #667eea;
        }
        .mode-title {
            font-size: 20px;
            font-weight: 600;
            margin-bottom: 10px;
        }
        .mode-desc {
            font-size: 14px;
            color: #6c757d;
        }
        .game-board {
            display: grid;
            gap: 10px;
            margin: 30px 0;
        }
        .memory-card {
            aspect-ratio: 1;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 12px;
            cursor: pointer;
            position: relative;
            transform-style: preserve-3d;
            transition: transform 0.6s;
        }
        .memory-card.flip { transform: rotateY(180deg); }
        .memory-card.matched { opacity: 0.5; cursor: default; }
        .card-front, .card-back {
            position: absolute;
            width: 100%;
            height: 100%;
            backface-visibility: hidden;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 12px;
            padding: 10px;
        }
        .card-front {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            font-size: 2rem;
        }
        .card-back {
            background: white;
            transform: rotateY(180deg);
            font-weight: 600;
            color: #333;
            font-size: 1.2rem;
            border: 2px solid #e9ecef;
        }
        .card-back img {
            max-width: 80%;
            max-height: 80%;
            object-fit: contain;
        }
        .game-info {
            display: grid;
            grid-template-columns: repeat(4, 1fr);
            gap: 15px;
            margin: 20px 0;
        }
        .info-box {
            background: white;
            padding: 15px;
            border-radius: 12px;
            text-align: center;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .info-label { font-size: 14px; color: #6c757d; margin-bottom: 5px; }
        .info-value { font-size: 24px; font-weight: 700; color: #667eea; }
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
        .btn-success {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            color: white;
        }
        .btn-warning {
            background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
            color: white;
        }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(102, 126, 234, 0.4); }
        
        .item-btn {
            padding: 10px 20px;
            border-radius: 10px;
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
            color: white;
            border: none;
            cursor: pointer;
            font-family: 'Kanit', sans-serif;
            font-weight: 600;
            transition: all 0.3s;
            font-size: 14px;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }
        .item-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(67, 233, 123, 0.4);
        }
        .item-btn:disabled {
            background: #6c757d;
            cursor: not-allowed;
            opacity: 0.6;
        }
        .item-btn .count {
            background: rgba(255,255,255,0.3);
            padding: 2px 8px;
            border-radius: 10px;
            font-size: 12px;
        }

        /* Custom Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.7);
            align-items: center;
            justify-content: center;
        }
        .modal-content {
            background: white;
            padding: 40px;
            border-radius: 20px;
            max-width: 500px;
            width: 90%;
            text-align: center;
            animation: slideDown 0.3s ease-out;
        }
        @keyframes slideDown {
            from { transform: translateY(-50px); opacity: 0; }
            to { transform: translateY(0); opacity: 1; }
        }
        .modal-title {
            font-size: 32px;
            font-weight: 700;
            color: #667eea;
            margin-bottom: 20px;
        }
        .modal-stats {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 15px;
            margin: 20px 0;
        }
        .modal-stat-item {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            border-bottom: 1px solid #e9ecef;
        }
        .modal-stat-item:last-child {
            border-bottom: none;
        }
        .modal-stat-label {
            color: #6c757d;
            font-weight: 500;
        }
        .modal-stat-value {
            color: #333;
            font-weight: 700;
        }
        .modal-buttons {
            display: flex;
            gap: 10px;
            flex-wrap: wrap;
            justify-content: center;
        }
    </style>
</head>
<body>
    <div class="container">
        <?php if (!$game_mode): ?>
        <!-- Mode Selection -->
        <div class="card">
            <h2 style="text-align: center; margin-bottom: 10px;">
                ด่าน #<?php echo $stage['stage_number']; ?> - <?php echo htmlspecialchars($stage['category_name']); ?>
            </h2>
            <p style="text-align: center; color: #6c757d; margin-bottom: 30px;">
                เลือกโหมดการเล่น
            </p>

            <div class="mode-selection">
                <a href="?stage=<?php echo $stage_id; ?>&mode=word_word" class="mode-card">
                    <div class="mode-icon">📝</div>
                    <div class="mode-title">คำศัพท์ - คำศัพท์</div>
                    <div class="mode-desc">จับคู่คำศัพท์เหมือนกัน</div>
                </a>

                <a href="?stage=<?php echo $stage_id; ?>&mode=word_image" class="mode-card">
                    <div class="mode-icon">🖼️</div>
                    <div class="mode-title">คำศัพท์ - ภาพ</div>
                    <div class="mode-desc">จับคู่คำศัพท์กับภาพ</div>
                </a>

                <a href="?stage=<?php echo $stage_id; ?>&mode=image_image" class="mode-card">
                    <div class="mode-icon">🎨</div>
                    <div class="mode-title">ภาพ - ภาพ</div>
                    <div class="mode-desc">จับคู่ภาพเหมือนกัน</div>
                </a>
            </div>

            <div style="text-align: center; margin-top: 30px;">
                <a href="stages.php?category=<?php echo $stage['category_id']; ?>" class="btn btn-primary">
                    <i class="fas fa-arrow-left"></i> กลับ
                </a>
            </div>
        </div>

        <?php else: ?>
        <!-- Game Play -->
        <div class="card" style="text-align: center;">
            <h1 style="color: #667eea; margin-bottom: 10px;">
                ด่าน #<?php echo $stage['stage_number']; ?>
            </h1>
            <p style="color: #6c757d;">จับคู่การ์ดให้ครบทั้งหมด!</p>
        </div>

        <div class="game-info">
            <div class="info-box">
                <div class="info-label">⏱️ เวลา</div>
                <div class="info-value" id="timeDisplay">00:00</div>
            </div>
            <div class="info-box">
                <div class="info-label">🔢 การเคลื่อนไหว</div>
                <div class="info-value" id="movesDisplay">0</div>
            </div>
            <div class="info-box">
                <div class="info-label">✅ จับคู่แล้ว</div>
                <div class="info-value" id="matchedDisplay">0</div>
            </div>
            <div class="info-box">
                <div class="info-label">⭐ คะแนน</div>
                <div class="info-value" id="scoreDisplay">0</div>
            </div>
        </div>

        <!-- Items Bar -->
        <div class="card" style="padding: 15px;">
            <div style="display: flex; gap: 15px; align-items: center; justify-content: center; flex-wrap: wrap;" id="itemsBar">
                <div style="font-weight: 600; color: #667eea;">ไอเทม:</div>
            </div>
        </div>

        <div class="card">
            <div class="game-board" id="gameBoard"></div>
        </div>

        <div class="card" style="text-align: center;">
            <button class="btn btn-primary" onclick="window.location.href='game_play.php?stage=<?php echo $stage_id; ?>'">
                <i class="fas fa-redo"></i> เลือกโหมดใหม่
            </button>
        </div>
        <?php endif; ?>
    </div>

    <!-- Game Complete Modal -->
    <div id="gameCompleteModal" class="modal">
        <div class="modal-content">
            <div class="modal-title">🎉 ยินดีด้วย!</div>
            <div class="modal-stats">
                <div class="modal-stat-item">
                    <span class="modal-stat-label">คะแนนที่ได้:</span>
                    <span class="modal-stat-value" id="finalScore">0</span>
                </div>
                <div class="modal-stat-item">
                    <span class="modal-stat-label">เวลาที่ใช้:</span>
                    <span class="modal-stat-value" id="finalTime">00:00</span>
                </div>
                <div class="modal-stat-item">
                    <span class="modal-stat-label">จำนวนการเคลื่อนไหว:</span>
                    <span class="modal-stat-value" id="finalMoves">0</span>
                </div>
            </div>
            <div class="modal-buttons" id="modalButtons">
                <!-- Buttons will be inserted here -->
            </div>
        </div>
    </div>

    <?php if ($game_mode): ?>
    <script>
        let cards = [];
        let flippedCards = [];
        let matchedPairs = 0;
        let moves = 0;
        let score = 0;
        let gameTime = 0;
        let timerInterval = null;
        const gameMode = '<?php echo $game_mode; ?>';
        const stageId = <?php echo $stage_id; ?>;
        const categoryId = <?php echo $stage['category_id']; ?>;
        const pairs = <?php echo $stage['pairs']; ?>;
        const minScore = <?php echo $stage['min_score'] ?? 0; ?>;
        const hasNextStage = <?php echo $next_stage ? 'true' : 'false'; ?>;
        const nextStageId = <?php echo $next_stage ? $next_stage['id'] : 'null'; ?>;
        const nextStageMinScore = <?php echo $next_stage ? $next_stage['min_score'] : 0; ?>;
        
        let userItems = {};

        async function loadItems() {
            try {
                const response = await fetch('../controllers/ItemController.php?action=get_user_items');
                const data = await response.json();
                userItems = data;
                renderItems();
            } catch (error) {
                console.error('Error loading items:', error);
            }
        }

        function renderItems() {
            const itemsBar = document.getElementById('itemsBar');
            const itemButtons = itemsBar.querySelectorAll('.item-btn');
            itemButtons.forEach(btn => btn.remove());
            
            for (const [itemId, itemData] of Object.entries(userItems)) {
                if (itemData.count > 0) {
                    const btn = document.createElement('button');
                    btn.className = 'item-btn';
                    btn.innerHTML = `
                        ${getItemIcon(itemData.effect_type)}
                        ${itemData.name}
                        <span class="count">${itemData.count}</span>
                    `;
                    btn.onclick = () => useItem(itemId, itemData.effect_type);
                    itemsBar.appendChild(btn);
                }
            }
        }

        function getItemIcon(effectType) {
            const icons = {
                'show_pair': '💡',
                'freeze_time': '⏸️',
                'hint': '🔍',
                'reshuffle': '🔀'
            };
            return icons[effectType] || '🎁';
        }

        async function useItem(itemId, effectType) {
            if (userItems[itemId].count <= 0) return;
            
            switch(effectType) {
                case 'show_pair':
                    showPairHint();
                    break;
                case 'freeze_time':
                    freezeTime(10);
                    break;
                case 'hint':
                    showHint();
                    break;
                case 'reshuffle':
                    reshuffleCards();
                    break;
            }
            
            userItems[itemId].count--;
            renderItems();
            
            try {
                await fetch('../controllers/ItemController.php', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                    body: `action=use_item&item_id=${itemId}&stage_id=${stageId}`
                });
            } catch (error) {
                console.error('Error using item:', error);
            }
        }

        function showPairHint() {
            const unmatched = cards.filter(c => {
                const elem = document.querySelector(`[data-id="${c.id}"]`);
                return !elem.classList.contains('matched');
            });
            
            if (unmatched.length >= 2) {
                const firstId = unmatched[0].vocabId;
                const pair = unmatched.filter(c => c.vocabId === firstId).slice(0, 2);
                
                pair.forEach(c => {
                    const elem = document.querySelector(`[data-id="${c.id}"]`);
                    elem.classList.add('flip');
                });
                
                setTimeout(() => {
                    pair.forEach(c => {
                        const elem = document.querySelector(`[data-id="${c.id}"]`);
                        elem.classList.remove('flip');
                    });
                }, 2000);
            }
        }

        let timeFrozen = false;
        function freezeTime(seconds) {
            if (timeFrozen) return;
            timeFrozen = true;
            clearInterval(timerInterval);
            
            setTimeout(() => {
                startTimer();
                timeFrozen = false;
            }, seconds * 1000);
        }

        function showHint() {
            document.querySelectorAll('.memory-card:not(.matched)').forEach(card => {
                card.classList.add('flip');
            });
            
            setTimeout(() => {
                document.querySelectorAll('.memory-card:not(.matched)').forEach(card => {
                    card.classList.remove('flip');
                });
            }, 1500);
        }

        function reshuffleCards() {
            const unmatched = cards.filter(c => {
                const elem = document.querySelector(`[data-id="${c.id}"]`);
                return !elem.classList.contains('matched');
            });
            
            shuffleArray(unmatched);
            
            unmatched.forEach((card, index) => {
                const elem = document.querySelector(`[data-id="${card.id}"]`);
                const parent = elem.parentNode;
                const unmatchedElems = Array.from(parent.querySelectorAll('.memory-card:not(.matched)'));
                if (unmatchedElems[index]) {
                    parent.insertBefore(elem, unmatchedElems[index]);
                }
            });
        }

        async function initGame() {
            try {
                const response = await fetch(`../controllers/GameController.php?action=get_vocabulary&category=${categoryId}&limit=${pairs}`);
                const vocabulary = await response.json();
                
                if (vocabulary.length < pairs) {
                    alert('ไม่มีคำศัพท์เพียงพอ');
                    window.location.href = 'stages.php';
                    return;
                }

                createCards(vocabulary.slice(0, pairs));
                renderCards();
                startTimer();
            } catch (error) {
                console.error('Error:', error);
                alert('เกิดข้อผิดพลาด');
            }
        }

        function createCards(vocabulary) {
            cards = [];
            vocabulary.forEach((vocab, index) => {
                if (gameMode === 'word_word') {
                    cards.push({ id: index * 2, vocabId: vocab.id, content: vocab.word, type: 'word' });
                    cards.push({ id: index * 2 + 1, vocabId: vocab.id, content: vocab.word, type: 'word' });
                } else if (gameMode === 'word_image') {
                    cards.push({ id: index * 2, vocabId: vocab.id, content: vocab.word, type: 'word' });
                    cards.push({ id: index * 2 + 1, vocabId: vocab.id, content: vocab.image, type: 'image' });
                } else if (gameMode === 'image_image') {
                    cards.push({ id: index * 2, vocabId: vocab.id, content: vocab.image, type: 'image' });
                    cards.push({ id: index * 2 + 1, vocabId: vocab.id, content: vocab.image, type: 'image' });
                }
            });
            shuffleArray(cards);
        }

        function shuffleArray(array) {
            for (let i = array.length - 1; i > 0; i--) {
                const j = Math.floor(Math.random() * (i + 1));
                [array[i], array[j]] = [array[j], array[i]];
            }
        }

        function renderCards() {
            const gameBoard = document.getElementById('gameBoard');
            const cols = Math.ceil(Math.sqrt(cards.length));
            gameBoard.style.gridTemplateColumns = `repeat(${cols}, 1fr)`;
            gameBoard.innerHTML = '';

            cards.forEach(card => {
                const cardElement = document.createElement('div');
                cardElement.className = 'memory-card';
                cardElement.dataset.id = card.id;
                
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
            if (flippedCards.length >= 2 || element.classList.contains('flip') || element.classList.contains('matched')) {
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
                score += 100;
                
                document.getElementById('matchedDisplay').textContent = matchedPairs;
                document.getElementById('scoreDisplay').textContent = score;

                if (matchedPairs === cards.length / 2) {
                    endGame();
                }
            } else {
                setTimeout(() => {
                    first.element.classList.remove('flip');
                    second.element.classList.remove('flip');
                }, 500);
            }

            flippedCards = [];
        }

        function startTimer() {
            timerInterval = setInterval(() => {
                gameTime++;
                const mins = Math.floor(gameTime / 60).toString().padStart(2, '0');
                const secs = (gameTime % 60).toString().padStart(2, '0');
                document.getElementById('timeDisplay').textContent = `${mins}:${secs}`;
            }, 1000);
        }

        async function endGame() {
            clearInterval(timerInterval);
            
            const formData = new FormData();
            formData.append('action', 'save_game');
            formData.append('stage_id', stageId);
            formData.append('score', score);
            formData.append('time_used', gameTime);
            formData.append('moves_count', moves);
            formData.append('items_used', '[]');
            formData.append('completed', 1);

            try {
                await fetch('../controllers/GameController.php', {
                    method: 'POST',
                    body: formData
                });

                showGameCompleteModal();
            } catch (error) {
                console.error('Error:', error);
            }
        }

        function showGameCompleteModal() {
            const mins = Math.floor(gameTime / 60).toString().padStart(2, '0');
            const secs = (gameTime % 60).toString().padStart(2, '0');
            
            document.getElementById('finalScore').textContent = score;
            document.getElementById('finalTime').textContent = `${mins}:${secs}`;
            document.getElementById('finalMoves').textContent = moves;
            
            const modalButtons = document.getElementById('modalButtons');
            modalButtons.innerHTML = '';
            
            // ปุ่มเล่นอีกครั้ง
            const playAgainBtn = document.createElement('button');
            playAgainBtn.className = 'btn btn-primary';
            playAgainBtn.innerHTML = '<i class="fas fa-redo"></i> เล่นอีกครั้ง';
            playAgainBtn.onclick = () => window.location.reload();
            modalButtons.appendChild(playAgainBtn);
            
            // ปุ่มเล่นด่านถัดไป (ถ้ามีและคะแนนพอ)
            if (hasNextStage && score >= nextStageMinScore) {
                const nextStageBtn = document.createElement('button');
                nextStageBtn.className = 'btn btn-success';
                nextStageBtn.innerHTML = '<i class="fas fa-forward"></i> ด่านถัดไป';
                nextStageBtn.onclick = () => window.location.href = `game_play.php?stage=${nextStageId}`;
                modalButtons.appendChild(nextStageBtn);
            }
            
            // ปุ่มจบเกม
            const endBtn = document.createElement('button');
            endBtn.className = 'btn btn-warning';
            endBtn.innerHTML = '<i class="fas fa-home"></i> จบเกม';
            endBtn.onclick = () => window.location.href = `stages.php?category=${categoryId}`;
            modalButtons.appendChild(endBtn);
            
            document.getElementById('gameCompleteModal').style.display = 'flex';
        }

        window.onload = function() {
            loadItems();
            initGame();
        };
    </script>
    <?php endif; ?>
</body>
</html>
