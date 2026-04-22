<?php
require_once __DIR__ . '/../config/config.php';

class User {
    private $db;
    
    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }
    
    /**
     * Login
     */
    public function login($username, $password) {
        $sql = "SELECT * FROM users WHERE username = :username LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['username' => $username]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }
        
        return false;
    }
    
    /**
     * Register
     */
    public function register($username, $password, $email, $full_name) {
        $hashed_password = password_hash($password, PASSWORD_DEFAULT);
        
        $sql = "INSERT INTO users (username, password, email, full_name, role) 
                VALUES (:username, :password, :email, :full_name, 'user')";
        
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'username' => $username,
            'password' => $hashed_password,
            'email' => $email,
            'full_name' => $full_name
        ]);
    }
    
    /**
     * ตรวจสอบ username ซ้ำ
     */
    public function checkUsernameExists($username) {
        $sql = "SELECT id FROM users WHERE username = :username LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['username' => $username]);
        return $stmt->fetch() !== false;
    }
    
    /**
     * ตรวจสอบ email ซ้ำ
     */
    public function checkEmailExists($email) {
        $sql = "SELECT id FROM users WHERE email = :email LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['email' => $email]);
        return $stmt->fetch() !== false;
    }
    
    /**
     * อัพเดทเวลา login ล่าสุด
     */
    public function updateLastLogin($user_id) {
        $sql = "UPDATE users SET last_login = NOW() WHERE id = :user_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['user_id' => $user_id]);
    }
    
    /**
     * ดึงข้อมูลผู้ใช้ตาม ID
     */
    public function getUserById($user_id) {
        $sql = "SELECT * FROM users WHERE id = :user_id LIMIT 1";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $user_id]);
        return $stmt->fetch();
    }
    
    /**
     * อัพเดทโปรไฟล์
     */
    public function updateProfile($user_id, $full_name, $email) {
        $sql = "UPDATE users SET full_name = :full_name, email = :email WHERE id = :user_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'user_id' => $user_id,
            'full_name' => $full_name,
            'email' => $email
        ]);
    }
    
    /**
     * เปลี่ยนรหัสผ่าน
     */
    public function changePassword($user_id, $new_password) {
        $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
        $sql = "UPDATE users SET password = :password WHERE id = :user_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'user_id' => $user_id,
            'password' => $hashed_password
        ]);
    }
    
    /**
     * อัพเดทคะแนนรวม
     */
    public function updateTotalScore($user_id, $score) {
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
     * ดึงสถิติผู้ใช้
     */
    public function getUserStats($user_id) {
        $sql = "SELECT 
                u.total_score,
                u.games_played,
                COUNT(CASE WHEN gh.completed = 'yes' THEN 1 END) as completed_games,
                MAX(gh.score) as highest_score,
                AVG(gh.score) as average_score
                FROM users u
                LEFT JOIN game_history gh ON u.id = gh.user_id
                WHERE u.id = :user_id
                GROUP BY u.id";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $user_id]);
        return $stmt->fetch();
    }
    
    /**
     * ดึงรายชื่อผู้ใช้ทั้งหมด (สำหรับ Admin)
     */
    public function getAllUsers($search = '', $limit = 20, $offset = 0) {
        $sql = "SELECT id, username, email, full_name, role, status, 
                total_score, games_played, created_at, last_login
                FROM users 
                WHERE (username LIKE :search OR email LIKE :search OR full_name LIKE :search)
                ORDER BY created_at DESC
                LIMIT :limit OFFSET :offset";
        
        $stmt = $this->db->prepare($sql);
        $stmt->bindValue(':search', "%$search%");
        $stmt->bindValue(':limit', (int)$limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', (int)$offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }
    
    /**
     * นับจำนวนผู้ใช้ทั้งหมด
     */
    public function countUsers($search = '') {
        $sql = "SELECT COUNT(*) as total FROM users 
                WHERE (username LIKE :search OR email LIKE :search OR full_name LIKE :search)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['search' => "%$search%"]);
        $result = $stmt->fetch();
        return $result['total'];
    }
    
    /**
     * เปลี่ยนสถานะผู้ใช้
     */
    public function updateUserStatus($user_id, $status) {
        $sql = "UPDATE users SET status = :status WHERE id = :user_id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute([
            'user_id' => $user_id,
            'status' => $status
        ]);
    }
    
    /**
     * ลบผู้ใช้
     */
    public function deleteUser($user_id) {
        $sql = "DELETE FROM users WHERE id = :user_id AND role != 'admin'";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['user_id' => $user_id]);
    }
}
?>