<?php
/**
 * UserHistoryController.php
 * Controller สำหรับดึงประวัติการเล่นของผู้ใช้ (สำหรับ Admin)
 * วางไฟล์นี้ที่: controllers/UserHistoryController.php
 */

require_once __DIR__ . '/../config/config.php';

// ตั้งค่า header สำหรับ JSON response
header('Content-Type: application/json; charset=utf-8');

// ตรวจสอบว่าเป็น admin
if (!isset($_SESSION['user_id']) || $_SESSION['role'] !== 'admin') {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'ไม่มีสิทธิ์เข้าถึง'
    ], JSON_UNESCAPED_UNICODE);
    exit();
}

try {
    $db = Database::getInstance()->getConnection();
    $user_id = (int)($_GET['user_id'] ?? 0);
    
    if ($user_id <= 0) {
        throw new Exception('รหัสผู้ใช้ไม่ถูกต้อง');
    }
    
    // ตรวจสอบว่ามีตาราง game_records หรือไม่
    $tableCheck = $db->query("SHOW TABLES LIKE 'game_records'")->fetch();
    
    if (!$tableCheck) {
        echo json_encode([
            'success' => true,
            'history' => [],
            'message' => 'ยังไม่มีข้อมูลในระบบ'
        ], JSON_UNESCAPED_UNICODE);
        exit();
    }
    
    // ดึงประวัติการเล่นของผู้ใช้จาก game_records
    $stmt = $db->prepare("
        SELECT 
            gr.id,
            gr.score,
            gr.time_used,
            gr.moves_count,
            gr.completed,
            gr.created_at,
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
    
    echo json_encode([
        'success' => true,
        'history' => $history,
        'total' => count($history)
    ], JSON_UNESCAPED_UNICODE);
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'เกิดข้อผิดพลาดในการเชื่อมต่อฐานข้อมูล',
        'error' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
    
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>