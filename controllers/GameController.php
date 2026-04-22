<?php
/**
 * GameController.php (ปรับปรุงให้ตรงกับโครงสร้างฐานข้อมูลจริง)
 * วางไฟล์นี้แทนที่ไฟล์เดิมที่: controllers/GameController.php
 */

require_once __DIR__ . '/../config/config.php';

// ตั้งค่า header สำหรับ JSON response
header('Content-Type: application/json; charset=utf-8');
header('Access-Control-Allow-Origin: *');

// ตรวจสอบว่า login แล้ว
if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode([
        'error' => 'Not authenticated', 
        'message' => 'กรุณาเข้าสู่ระบบ'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

try {
    $db = Database::getInstance()->getConnection();
    $action = $_GET['action'] ?? $_POST['action'] ?? '';
    
    switch ($action) {
        /**
         * ดึงข้อมูลคำศัพท์สำหรับเกม
         * GET params: category_id, pairs
         */
        case 'get_items':
            $category_id = (int)($_GET['category_id'] ?? 0);
            $pairs = (int)($_GET['pairs'] ?? 6);
            
            if ($category_id <= 0) {
                http_response_code(400);
                echo json_encode([
                    'error' => 'Invalid category',
                    'message' => 'รหัสหมวดหมู่ไม่ถูกต้อง'
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
            
            if ($pairs <= 0 || $pairs > 20) {
                http_response_code(400);
                echo json_encode([
                    'error' => 'Invalid pairs',
                    'message' => 'จำนวนคู่ไม่ถูกต้อง (ต้องอยู่ระหว่าง 1-20)'
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
            
            // ⭐ ตรวจสอบว่า category มีอยู่จริงหรือไม่
            $stmt = $db->prepare("SELECT COUNT(*) FROM categories WHERE id = ? AND status = 'active'");
            $stmt->execute([$category_id]);
            if ($stmt->fetchColumn() == 0) {
                http_response_code(400);
                echo json_encode([
                    'error' => 'Category not found',
                    'message' => 'ไม่พบหมวดหมู่ที่เลือก หรือหมวดหมู่ถูกปิดใช้งาน',
                    'redirect' => 'game.php?error=invalid_category'
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
            
            // ดึงคำศัพท์จากหมวดหมู่ที่เลือก (ตรงกับโครงสร้างฐานข้อมูลจริง)
            $stmt = $db->prepare("
                SELECT 
                    id, 
                    word, 
                    translation,
                    image,
                    audio,
                    COALESCE(image, '') as image_path
                FROM vocabulary 
                WHERE category_id = ? 
                  AND status = 'active'
                ORDER BY RAND()
                LIMIT ?
            ");
            $stmt->execute([$category_id, $pairs]);
            $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // ตรวจสอบว่ามีคำศัพท์เพียงพอ
            if (count($items) < $pairs) {
                http_response_code(400);
                echo json_encode([
                    'error' => 'Not enough vocabulary',
                    'message' => "หมวดหมู่นี้มีคำศัพท์ไม่เพียงพอ (ต้องการ {$pairs} คำ แต่มีเพียง " . count($items) . " คำ)",
                    'available' => count($items),
                    'required' => $pairs
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
            
            echo json_encode($items, JSON_UNESCAPED_UNICODE);
            break;
            
        /**
         * บันทึกผลการเล่นเกมแบบอิสระ (Free Play)
         * POST params: category_id, difficulty_id, score, time_used, moves_count
         */
        case 'save_free_game':
            $user_id = $_SESSION['user_id'];
            $category_id = (int)($_POST['category_id'] ?? 0);
            $difficulty_id = (int)($_POST['difficulty_id'] ?? 0);
            $score = (int)($_POST['score'] ?? 0);
            $time_used = (int)($_POST['time_used'] ?? 0);
            $moves_count = (int)($_POST['moves_count'] ?? 0);
            
            if ($category_id <= 0 || $difficulty_id <= 0) {
                http_response_code(400);
                echo json_encode([
                    'error' => 'Invalid parameters',
                    'message' => 'ข้อมูลไม่ถูกต้อง'
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
            
            // ⭐ ตรวจสอบว่า category มีอยู่จริง
            $stmt = $db->prepare("SELECT COUNT(*) FROM categories WHERE id = ?");
            $stmt->execute([$category_id]);
            if ($stmt->fetchColumn() == 0) {
                http_response_code(400);
                echo json_encode([
                    'error' => 'Category not found',
                    'message' => 'ไม่พบหมวดหมู่ที่เลือก'
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
            
            // ⭐ ตรวจสอบว่า difficulty มีอยู่จริง
            $stmt = $db->prepare("SELECT COUNT(*) FROM difficulty_levels WHERE id = ?");
            $stmt->execute([$difficulty_id]);
            if ($stmt->fetchColumn() == 0) {
                http_response_code(400);
                echo json_encode([
                    'error' => 'Difficulty not found',
                    'message' => 'ไม่พบระดับความยากที่เลือก'
                ], JSON_UNESCAPED_UNICODE);
                exit();
            }
            
            // ตรวจสอบว่ามีตาราง game_records หรือไม่
            $tableCheck = $db->query("SHOW TABLES LIKE 'game_records'")->fetch();
            
            if (!$tableCheck) {
                // ถ้าไม่มีตาราง ให้สร้างตารางใหม่
                $db->exec("
                    CREATE TABLE IF NOT EXISTS game_records (
                        id INT AUTO_INCREMENT PRIMARY KEY,
                        user_id INT NOT NULL,
                        category_id INT NOT NULL,
                        difficulty_id INT NOT NULL,
                        score INT DEFAULT 0,
                        time_used INT DEFAULT 0,
                        moves_count INT DEFAULT 0,
                        completed TINYINT(1) DEFAULT 1,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
                        FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
                        FOREIGN KEY (difficulty_id) REFERENCES difficulty_levels(id) ON DELETE CASCADE
                    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
                ");
            }
            
            // บันทึกลงฐานข้อมูล
            $stmt = $db->prepare("
                INSERT INTO game_records 
                (user_id, category_id, difficulty_id, score, time_used, moves_count, completed, created_at) 
                VALUES (?, ?, ?, ?, ?, ?, 1, NOW())
            ");
            
            $success = $stmt->execute([
                $user_id, 
                $category_id, 
                $difficulty_id, 
                $score, 
                $time_used, 
                $moves_count
            ]);
            
            if ($success) {
                echo json_encode([
                    'success' => true,
                    'record_id' => $db->lastInsertId(),
                    'message' => 'บันทึกผลสำเร็จ'
                ], JSON_UNESCAPED_UNICODE);
            } else {
                throw new Exception('Failed to save game record');
            }
            break;
            
        /**
         * ดึงข้อมูลหมวดหมู่พร้อมจำนวนคำศัพท์
         */
        case 'get_categories_with_count':
            $stmt = $db->query("
                SELECT 
                    c.id,
                    c.name,
                    c.description,
                    c.status,
                    COUNT(v.id) as vocabulary_count
                FROM categories c
                LEFT JOIN vocabulary v ON c.id = v.category_id AND v.status = 'active'
                WHERE c.status = 'active'
                GROUP BY c.id, c.name, c.description, c.status
                ORDER BY c.name
            ");
            
            $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($categories, JSON_UNESCAPED_UNICODE);
            break;
            
        /**
         * ดึงสถิติการเล่นของผู้ใช้
         */
        case 'get_user_stats':
            $user_id = $_SESSION['user_id'];
            
            // ตรวจสอบว่ามีตาราง game_records
            $tableCheck = $db->query("SHOW TABLES LIKE 'game_records'")->fetch();
            
            if (!$tableCheck) {
                echo json_encode([
                    'total_games' => 0,
                    'total_score' => 0,
                    'avg_score' => 0,
                    'best_time' => 0,
                    'categories_played' => 0
                ], JSON_UNESCAPED_UNICODE);
                break;
            }
            
            $stmt = $db->prepare("
                SELECT 
                    COUNT(*) as total_games,
                    COALESCE(SUM(score), 0) as total_score,
                    COALESCE(AVG(score), 0) as avg_score,
                    COALESCE(MIN(time_used), 0) as best_time,
                    COUNT(DISTINCT category_id) as categories_played
                FROM game_records
                WHERE user_id = ?
            ");
            $stmt->execute([$user_id]);
            
            $stats = $stmt->fetch(PDO::FETCH_ASSOC);
            echo json_encode($stats, JSON_UNESCAPED_UNICODE);
            break;
            
        /**
         * ดึงอันดับคะแนนสูงสุด
         */
        case 'get_leaderboard':
            $limit = (int)($_GET['limit'] ?? 10);
            
            // ตรวจสอบว่ามีตาราง game_records
            $tableCheck = $db->query("SHOW TABLES LIKE 'game_records'")->fetch();
            
            if (!$tableCheck) {
                echo json_encode([], JSON_UNESCAPED_UNICODE);
                break;
            }
            
            $stmt = $db->prepare("
                SELECT 
                    u.username,
                    u.full_name,
                    MAX(gr.score) as best_score,
                    COUNT(gr.id) as total_games
                FROM users u
                JOIN game_records gr ON u.id = gr.user_id
                WHERE u.role = 'user'
                GROUP BY u.id, u.username, u.full_name
                ORDER BY best_score DESC, total_games DESC
                LIMIT ?
            ");
            $stmt->execute([$limit]);
            
            $leaderboard = $stmt->fetchAll(PDO::FETCH_ASSOC);
            echo json_encode($leaderboard, JSON_UNESCAPED_UNICODE);
            break;
            
        default:
            http_response_code(400);
            echo json_encode([
                'error' => 'Invalid action',
                'message' => "Action '{$action}' ไม่ถูกต้อง"
            ], JSON_UNESCAPED_UNICODE);
            break;
    }
    
} catch (PDOException $e) {
    // Database error
    http_response_code(500);
    echo json_encode([
        'error' => 'Database error',
        'message' => 'เกิดข้อผิดพลาดในการเชื่อมต่อฐานข้อมูล',
        'details' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    // General error
    http_response_code(400);
    echo json_encode([
        'error' => 'Error',
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>