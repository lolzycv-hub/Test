<?php
// config.php - Configuration and Database class
session_start();

// Database configuration
define('DB_HOST', 'localhost');
define('DB_NAME', 'memory_game');
define('DB_USER', 'root');
define('DB_PASS', '');
define('SITE_URL', '/memory_game'); // URL prefix ของ project บน XAMPP

// Database class with singleton pattern
class Database {
    private static $instance = null;
    private $connection;
    
    private function __construct() {
        try {
            $this->connection = new PDO(
                "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
                DB_USER,
                DB_PASS,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch(PDOException $e) {
            die("Connection failed: " . $e->getMessage());
        }
    }
    
    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }
    
    public function getConnection() {
        return $this->connection;
    }
}

// ✅ เพิ่ม: ตรวจสอบว่า login แล้วหรือไม่
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// ✅ เพิ่ม: ตรวจสอบว่าเป็น admin หรือไม่
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// Helper function to require admin authentication
function requireAdmin() {
    if (!isLoggedIn() || !isAdmin()) {
        header("Location: ../index.php");
        exit();
    }
}

// Helper function to require user authentication
function requireLogin() {
    if (!isLoggedIn()) {
        header("Location: ../index.php");
        exit();
    }
}

// Helper function for safe redirect
function redirect($url, $message = '', $type = 'success') {
    if ($message) {
        $_SESSION['message'] = $message;
        $_SESSION['message_type'] = $type;
    }
    header("Location: $url");
    exit();
}

// Helper function to display messages
function displayMessage() {
    if (isset($_SESSION['message'])) {
        $type = $_SESSION['message_type'] ?? 'success';
        $alertClass = $type === 'success' ? 'alert-success' : 'alert-danger';
        echo '<div class="alert ' . $alertClass . '" style="display: block;">';
        echo '<i class="fas fa-' . ($type === 'success' ? 'check' : 'exclamation') . '-circle"></i> ';
        echo htmlspecialchars($_SESSION['message']);
        echo '</div>';
        unset($_SESSION['message']);
        unset($_SESSION['message_type']);
    }
}

// ✅ เพิ่ม: บันทึก flash message ใน session
function setFlashMessage($type, $message) {
    $_SESSION['flash_' . $type] = $message;
}

// ✅ เพิ่ม: ดึง flash message จาก session (แล้วลบทิ้ง)
function getFlashMessage($type) {
    if (isset($_SESSION['flash_' . $type])) {
        $msg = $_SESSION['flash_' . $type];
        unset($_SESSION['flash_' . $type]);
        return $msg;
    }
    return null;
}

// ✅ เพิ่ม: Sanitize input เพื่อป้องกัน XSS
function sanitize($input) {
    return htmlspecialchars(strip_tags(trim($input)), ENT_QUOTES, 'UTF-8');
}
?>