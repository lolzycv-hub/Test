<?php
/**
 * ItemController.php
 * จัดการการใช้ไอเทมในเกม
 * วางไฟล์นี้ที่: controllers/ItemController.php
 */

require_once __DIR__ . '/../config/config.php';

header('Content-Type: application/json; charset=utf-8');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    echo json_encode(['error' => 'Not authenticated'], JSON_UNESCAPED_UNICODE);
    exit();
}

try {
    $db = Database::getInstance()->getConnection();
    $action = $_POST['action'] ?? $_GET['action'] ?? '';
    $user_id = $_SESSION['user_id'];
    
    switch ($action) {
        case 'use_item':
            $item_id = (int)($_POST['item_id'] ?? 0);
            
            if ($item_id <= 0) {
                throw new Exception('Invalid item ID');
            }
            
            // Check if user has this item
            $stmt = $db->prepare("
                SELECT quantity 
                FROM user_items 
                WHERE user_id = ? AND item_id = ?
            ");
            $stmt->execute([$user_id, $item_id]);
            $userItem = $stmt->fetch();
            
            if (!$userItem || $userItem['quantity'] <= 0) {
                throw new Exception('คุณไม่มีไอเทมนี้');
            }
            
            // Decrease quantity
            $stmt = $db->prepare("
                UPDATE user_items 
                SET quantity = quantity - 1 
                WHERE user_id = ? AND item_id = ? AND quantity > 0
            ");
            $success = $stmt->execute([$user_id, $item_id]);
            
            if ($success && $stmt->rowCount() > 0) {
                echo json_encode([
                    'success' => true,
                    'message' => 'ใช้ไอเทมสำเร็จ',
                    'remaining' => $userItem['quantity'] - 1
                ], JSON_UNESCAPED_UNICODE);
            } else {
                throw new Exception('ไม่สามารถใช้ไอเทมได้');
            }
            break;
            
        default:
            throw new Exception('Invalid action');
    }
    
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode([
        'error' => 'Database error',
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'error' => 'Error',
        'message' => $e->getMessage()
    ], JSON_UNESCAPED_UNICODE);
}
?>