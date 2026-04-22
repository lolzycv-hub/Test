<?php
require_once __DIR__ . '/../config/config.php';

class Category {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * ดึงหมวดหมู่ทั้งหมด
     */
    public function getAll($status = 'active') {
        $sql = "SELECT * FROM categories WHERE status = :status ORDER BY name";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['status' => $status]);
        return $stmt->fetchAll();
    }
    
    /**
     * ดึงหมวดหมู่ตาม ID
     */
    public function getById($id) {
        $sql = "SELECT * FROM categories WHERE id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }
    
    /**
     * เพิ่มหมวดหมู่
     */
    public function create($name, $description, $image = null) {
        $sql = "INSERT INTO categories (name, description, image, status) 
                VALUES (:name, :description, :image, 'active')";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'name' => $name,
            'description' => $description,
            'image' => $image
        ]);
    }
    
    /**
     * แก้ไขหมวดหมู่
     */
    public function update($id, $name, $description, $image = null) {
        if ($image) {
            $sql = "UPDATE categories 
                    SET name = :name, description = :description, image = :image 
                    WHERE id = :id";
            $params = [
                'id' => $id,
                'name' => $name,
                'description' => $description,
                'image' => $image
            ];
        } else {
            $sql = "UPDATE categories 
                    SET name = :name, description = :description 
                    WHERE id = :id";
            $params = [
                'id' => $id,
                'name' => $name,
                'description' => $description
            ];
        }
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }
    
    /**
     * ลบหมวดหมู่ (Soft Delete)
     */
    public function delete($id) {
        $sql = "UPDATE categories SET status = 'inactive' WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }
    
    /**
     * นับจำนวนคำศัพท์ในหมวดหมู่
     */
    public function countVocabulary($id) {
        $sql = "SELECT COUNT(*) as count FROM vocabulary 
                WHERE category_id = :id AND status = 'active'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        $result = $stmt->fetch();
        return $result['count'] ?? 0;
    }
}
?>