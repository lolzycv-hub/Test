<?php
require_once '../config/config.php';
requireAdmin();

$db = Database::getInstance()->getConnection();

try {
    // เริ่ม transaction
    $db->beginTransaction();
    
    // สร้างตารางชั่วคราว
    $db->exec("CREATE TEMPORARY TABLE temp_vocab AS SELECT * FROM vocabulary ORDER BY created_at");
    
    // ลบข้อมูลเดิม
    $db->exec("DELETE FROM vocabulary");
    
    // Reset AUTO_INCREMENT
    $db->exec("ALTER TABLE vocabulary AUTO_INCREMENT = 1");
    
    // ใส่ข้อมูลกลับโดยไม่ระบุ id
    $db->exec("INSERT INTO vocabulary (category_id, word, translation, image, audio, status, created_at) 
               SELECT category_id, word, translation, image, audio, status, created_at FROM temp_vocab");
    
    // Drop ตารางชั่วคราว
    $db->exec("DROP TEMPORARY TABLE temp_vocab");
    
    $db->commit();
    
    redirect('vocabulary.php', 'รีเซ็ต ID สำเร็จ');
} catch (Exception $e) {
    $db->rollBack();
    redirect('vocabulary.php', 'เกิดข้อผิดพลาด: ' . $e->getMessage(), 'error');
}