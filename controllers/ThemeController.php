<?php
require_once '../config/config.php';

$action = $_POST['action'] ?? '';

if ($action === 'set_theme') {
    requireLogin();
    
    $theme_id = $_POST['theme_id'] ?? 1;
    $_SESSION['theme_id'] = $theme_id;
    
    // Optionally save to database
    $db = Database::getInstance()->getConnection();
    $stmt = $db->prepare("UPDATE users SET theme_id = ? WHERE id = ?");
    $stmt->execute([$theme_id, $_SESSION['user_id']]);
    
    echo json_encode(['success' => true]);
    exit();
}
?>