<?php
require_once __DIR__ . '/../config/config.php';

class GameModel {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * ดึงหมวดหมู่ทั้งหมด
     */
    public function getCategories() {
        $sql = "SELECT * FROM categories WHERE status = 'active' ORDER BY name";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * ดึงระดับความยากทั้งหมด
     */
    public function getDifficultyLevels() {
        $sql = "SELECT * FROM difficulty_levels ORDER BY pairs";
        $stmt = $this->db->prepare($sql);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * ดึงด่านตามหมวดหมู่และระดับ
     */
    public function getStages($category_id = null, $difficulty_id = null) {
        $sql = "SELECT s.*, c.name as category_name, d.name as difficulty_name 
                FROM stages s
                LEFT JOIN categories c ON s.category_id = c.id
                LEFT JOIN difficulty_levels d ON s.difficulty_id = d.id
                WHERE s.status = 'active'";
        
        $params = [];
        
        if ($category_id) {
            $sql .= " AND s.category_id = :category_id";
            $params['category_id'] = $category_id;
        }
        
        if ($difficulty_id) {
            $sql .= " AND s.difficulty_id = :difficulty_id";
            $params['difficulty_id'] = $difficulty_id;
        }
        
        $sql .= " ORDER BY s.stage_number";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
    
    /**
     * ดึงข้อมูลด่านตาม ID
     */
    public function getStageById($stage_id) {
        $sql = "SELECT s.*, c.name as category_name, d.name as difficulty_name,
                d.pairs, d.time_limit, d.base_score
                FROM stages s
                LEFT JOIN categories c ON s.category_id = c.id
                LEFT JOIN difficulty_levels d ON s.difficulty_id = d.id
                WHERE s.id = :stage_id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['stage_id' => $stage_id]);
        return $stmt->fetch();
    }
    
    /**
     * ดึงคำศัพท์สำหรับเกม
     */
    public function getVocabularyForGame($category_id, $difficulty_id, $limit = 8) {
        $sql = "SELECT * FROM vocabulary 
                WHERE category_id = :category_id 
                AND status = 'active'
                ORDER BY RAND() 
                LIMIT :limit";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':category_id', $category_id, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * บันทึกประวัติการเล่น
     */
    public function saveGameHistory($user_id, $category_id, $difficulty_id, $stage_id, $score, $time_used, $moves, $items_used, $completed) {
        $sql = "INSERT INTO game_history 
                (user_id, category_id, difficulty_id, stage_id, score, time_spent, moves, items_used, completed) 
                VALUES 
                (:user_id, :category_id, :difficulty_id, :stage_id, :score, :time_spent, :moves, :items_used, :completed)";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'user_id' => $user_id,
            'category_id' => $category_id,
            'difficulty_id' => $difficulty_id,
            'stage_id' => $stage_id,
            'score' => $score,
            'time_spent' => $time_used,
            'moves' => $moves,
            'items_used' => $items_used,
            'completed' => $completed
        ]);
    }
    
    /**
     * อัพเดทคะแนนผู้ใช้
     */
    public function updateUserScore($user_id, $score) {
        $sql = "UPDATE users SET 
                total_score = total_score + :score,
                games_played = games_played + 1
                WHERE id = :user_id";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'user_id' => $user_id,
            'score' => $score
        ]);
    }
    
    /**
     * ดึงจำนวนครั้งที่เล่นในแต่ละด่าน
     */
    public function getPlayCount($user_id, $stage_id) {
        $sql = "SELECT COUNT(*) as count FROM game_history 
                WHERE user_id = :user_id AND stage_id = :stage_id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $user_id, 'stage_id' => $stage_id]);
        $result = $stmt->fetch();
        return $result['count'] ?? 0;
    }
    
    /**
     * ดึงคะแนนสูงสุดของผู้ใช้ในด่าน
     */
    public function getUserHighScore($user_id, $stage_id) {
        $sql = "SELECT MAX(score) as high_score FROM game_history 
                WHERE user_id = :user_id AND stage_id = :stage_id AND completed = 'yes'";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $user_id, 'stage_id' => $stage_id]);
        $result = $stmt->fetch();
        return $result['high_score'] ?? 0;
    }
    
    /**
     * ดึงประวัติการเล่นของผู้ใช้ - แก้ไขให้ดึงข้อมูลครบถ้วน
     * ใช้ NOW() แทน created_at เนื่องจากตารางอาจไม่มี timestamp column
     */
    public function getUserGameHistory($user_id, $limit = 20) {
        $sql = "SELECT 
                    gh.id,
                    gh.score,
                    gh.time_spent,
                    gh.moves,
                    gh.completed,
                    NOW() as played_at,
                    c.name as category_name,
                    d.name as difficulty_name,
                    s.stage_number,
                    s.name as stage_name
                FROM game_history gh
                LEFT JOIN categories c ON gh.category_id = c.id
                LEFT JOIN difficulty_levels d ON gh.difficulty_id = d.id
                LEFT JOIN stages s ON gh.stage_id = s.id
                WHERE gh.user_id = :user_id
                ORDER BY gh.id DESC
                LIMIT :limit";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':user_id', $user_id, PDO::PARAM_INT);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
    
    /**
     * ดึง Leaderboard
     */
    public function getLeaderboard($limit = 10) {
        $sql = "SELECT u.id, u.username, u.full_name, u.total_score, u.games_played,
                ROUND(u.total_score / NULLIF(u.games_played, 0), 2) as avg_score
                FROM users u
                WHERE u.role = 'user' AND u.status = 'active'
                ORDER BY u.total_score DESC
                LIMIT :limit";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->execute();
        
        return $stmt->fetchAll();
    }
}
?>