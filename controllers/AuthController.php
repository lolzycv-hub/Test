<?php
require_once '../config/config.php';
require_once '../models/User.php';

class AuthController {
    private $userModel;
    
    public function __construct() {
        $this->userModel = new User();
    }
    
    public function login() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(SITE_URL . '/index.php');
        }
        
        $username = sanitize($_POST['username']);
        $password = $_POST['password'];
        
        if (empty($username) || empty($password)) {
            setFlashMessage('error', 'กรุณากรอกชื่อผู้ใช้และรหัสผ่าน');
            redirect(SITE_URL . '/index.php');
        }
        
        $user = $this->userModel->login($username, $password);
        
        if ($user) {
            // ตรวจสอบสถานะบัญชี
            if ($user['status'] === 'suspended') {
                setFlashMessage('error', 'บัญชีของคุณถูกระงับการใช้งาน กรุณาติดต่อผู้ดูแลระบบ');
                redirect(SITE_URL . '/index.php');
            }
            
            // บันทึก session
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['email'] = $user['email'];
            
            // อัพเดทเวลา login ล่าสุด
            $this->userModel->updateLastLogin($user['id']);
            
            // Redirect ตาม role
            if ($user['role'] === 'admin') {
                setFlashMessage('success', 'ยินดีต้อนรับ คุณ ' . $user['full_name']);
                redirect(SITE_URL . '/admin/admin_dashboard.php');
            } else {
                setFlashMessage('success', 'เข้าสู่ระบบสำเร็จ');
                redirect(SITE_URL . '/user/user_dashboard.php');
            }
        } else {
            setFlashMessage('error', 'ชื่อผู้ใช้หรือรหัสผ่านไม่ถูกต้อง');
            redirect(SITE_URL . '/index.php');
        }
    }
    
    public function register() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            redirect(SITE_URL . '/index.php');
        }
        
        $full_name = sanitize($_POST['full_name']);
        $email = sanitize($_POST['email']);
        $username = sanitize($_POST['username']);
        $password = $_POST['password'];
        $confirm_password = $_POST['confirm_password'];
        
        // Validation
        $errors = [];
        
        if (empty($full_name)) {
            $errors[] = 'กรุณากรอกชื่อ-นามสกุล';
        }
        
        if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'กรุณากรอกอีเมลที่ถูกต้อง';
        }
        
        if (empty($username) || strlen($username) < 4) {
            $errors[] = 'ชื่อผู้ใช้ต้องมีอย่างน้อย 4 ตัวอักษร';
        }
        
        if (empty($password) || strlen($password) < 6) {
            $errors[] = 'รหัสผ่านต้องมีอย่างน้อย 6 ตัวอักษร';
        }
        
        if ($password !== $confirm_password) {
            $errors[] = 'รหัสผ่านไม่ตรงกัน';
        }
        
        // ตรวจสอบ username ซ้ำ
        if ($this->userModel->checkUsernameExists($username)) {
            $errors[] = 'ชื่อผู้ใช้นี้ถูกใช้งานแล้ว';
        }
        
        // ตรวจสอบ email ซ้ำ
        if ($this->userModel->checkEmailExists($email)) {
            $errors[] = 'อีเมลนี้ถูกใช้งานแล้ว';
        }
        
        if (!empty($errors)) {
            setFlashMessage('error', implode('<br>', $errors));
            redirect(SITE_URL . '/index.php');
        }
        
        // สร้างบัญชี
        $result = $this->userModel->register($username, $password, $email, $full_name);
        
        if ($result) {
            setFlashMessage('success', 'สมัครสมาชิกสำเร็จ กรุณาเข้าสู่ระบบ');
            redirect(SITE_URL . '/index.php');
        } else {
            setFlashMessage('error', 'เกิดข้อผิดพลาด กรุณาลองใหม่อีกครั้ง');
            redirect(SITE_URL . '/index.php');
        }
    }
    
    public function logout() {
        session_destroy();
        redirect(SITE_URL . '/index.php');
    }
}

// Handle requests
if (isset($_POST['action'])) {
    $controller = new AuthController();
    
    switch ($_POST['action']) {
        case 'login':
            $controller->login();
            break;
        case 'register':
            $controller->register();
            break;
        default:
            redirect(SITE_URL . '/index.php');
    }
} elseif (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $controller = new AuthController();
    $controller->logout();
} else {
    redirect(SITE_URL . '/index.php');
}
?>