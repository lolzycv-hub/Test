<?php
require_once __DIR__ . '/../config/config.php';

class Vocabulary {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * ดึงคำศัพท์ทั้งหมด
     */
    public function getAll($category_id = null, $status = 'active') {
        $sql = "SELECT v.*, c.name as category_name 
                FROM vocabulary v
                LEFT JOIN categories c ON v.category_id = c.id
                WHERE v.status = :status";
        
        $params = ['status' => $status];
        
        if ($category_id) {
            $sql .= " AND v.category_id = :category_id";
            $params['category_id'] = $category_id;
        }
        
        $sql .= " ORDER BY v.created_at DESC";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * ดึงคำศัพท์ตาม ID
     */
    public function getById($id) {
        $sql = "SELECT * FROM vocabulary WHERE id = :id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $id]);
        return $stmt->fetch();
    }
    
    /**
     * เพิ่มคำศัพท์
     */
    public function create($category_id, $word, $translation, $image = null, $audio = null) {
        $sql = "INSERT INTO vocabulary (category_id, word, translation, image, audio, status) 
                VALUES (:category_id, :word, :translation, :image, :audio, 'active')";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'category_id' => $category_id,
            'word' => $word,
            'translation' => $translation,
            'image' => $image,
            'audio' => $audio
        ]);
    }
    
    /**
     * แก้ไขคำศัพท์
     */
    public function update($id, $category_id, $word, $translation, $image = null, $audio = null) {
        if ($image && $audio) {
            $sql = "UPDATE vocabulary 
                    SET category_id = :category_id, word = :word, translation = :translation, 
                        image = :image, audio = :audio 
                    WHERE id = :id";
            $params = [
                'id' => $id,
                'category_id' => $category_id,
                'word' => $word,
                'translation' => $translation,
                'image' => $image,
                'audio' => $audio
            ];
        } elseif ($image) {
            $sql = "UPDATE vocabulary 
                    SET category_id = :category_id, word = :word, translation = :translation, image = :image 
                    WHERE id = :id";
            $params = [
                'id' => $id,
                'category_id' => $category_id,
                'word' => $word,
                'translation' => $translation,
                'image' => $image
            ];
        } elseif ($audio) {
            $sql = "UPDATE vocabulary 
                    SET category_id = :category_id, word = :word, translation = :translation, audio = :audio 
                    WHERE id = :id";
            $params = [
                'id' => $id,
                'category_id' => $category_id,
                'word' => $word,
                'translation' => $translation,
                'audio' => $audio
            ];
        } else {
            $sql = "UPDATE vocabulary 
                    SET category_id = :category_id, word = :word, translation = :translation 
                    WHERE id = :id";
            $params = [
                'id' => $id,
                'category_id' => $category_id,
                'word' => $word,
                'translation' => $translation
            ];
        }
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute($params);
    }
    
    /**
     * ลบคำศัพท์ (Soft Delete)
     */
    public function delete($id) {
        $sql = "UPDATE vocabulary SET status = 'inactive' WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['id' => $id]);
    }
    
    /**
     * ดึงคำศัพท์แบบสุ่มสำหรับเกม
     */
    public function getRandomForGame($category_id, $limit = 8) {
        $sql = "SELECT * FROM vocabulary 
                WHERE category_id = :category_id AND status = 'active'
                ORDER BY RAND()
                LIMIT :limit";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':category_id', $category_id, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * ค้นหาคำศัพท์
     */
    public function search($keyword) {
        $sql = "SELECT v.*, c.name as category_name 
                FROM vocabulary v
                LEFT JOIN categories c ON v.category_id = c.id
                WHERE (v.word LIKE :keyword OR v.translation LIKE :keyword) 
                AND v.status = 'active'
                ORDER BY v.word";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['keyword' => "%$keyword%"]);
        return $stmt->fetchAll();
    }
    
    /**
     * นับจำนวนคำศัพท์ในหมวดหมู่
     */
    public function countByCategory($category_id) {
        $sql = "SELECT COUNT(*) as count FROM vocabulary 
                WHERE category_id = :category_id AND status = 'active'";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['category_id' => $category_id]);
        $result = $stmt->fetch();
        return $result['count'] ?? 0;
    }
}
?>