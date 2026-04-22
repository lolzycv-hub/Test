-- ฐานข้อมูล Memory Game
-- สร้างเมื่อ: 2026-02-01

CREATE DATABASE IF NOT EXISTS memory_game CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE memory_game;

-- ตารางผู้ใช้
CREATE TABLE users (
    id INT PRIMARY KEY AUTO_INCREMENT,
    username VARCHAR(50) UNIQUE NOT NULL,
    password VARCHAR(255) NOT NULL,
    email VARCHAR(100) UNIQUE NOT NULL,
    full_name VARCHAR(100),
    role ENUM('user', 'admin') DEFAULT 'user',
    total_score INT DEFAULT 0,
    games_played INT DEFAULT 0,
    status ENUM('active', 'suspended') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_login TIMESTAMP NULL,
    INDEX idx_username (username),
    INDEX idx_email (email),
    INDEX idx_role (role)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ตารางหมวดหมู่
CREATE TABLE categories (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    image VARCHAR(255),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ตารางระดับความยาก
CREATE TABLE difficulty_levels (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(50) NOT NULL,
    pairs INT NOT NULL,
    time_limit INT NOT NULL,
    base_score INT DEFAULT 100,
    description TEXT,
    INDEX idx_name (name)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ตารางคำศัพท์
CREATE TABLE vocabulary (
    id INT PRIMARY KEY AUTO_INCREMENT,
    category_id INT NOT NULL,
    word VARCHAR(100) NOT NULL,
    translation VARCHAR(100),
    image VARCHAR(255),
    audio VARCHAR(255),
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
    INDEX idx_category (category_id),
    INDEX idx_status (status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ตารางด่าน
CREATE TABLE stages (
    id INT PRIMARY KEY AUTO_INCREMENT,
    category_id INT NOT NULL,
    difficulty_id INT NOT NULL,
    stage_number INT NOT NULL,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    min_score INT DEFAULT 0,
    status ENUM('active', 'inactive') DEFAULT 'active',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
    FOREIGN KEY (difficulty_id) REFERENCES difficulty_levels(id) ON DELETE CASCADE,
    INDEX idx_category_difficulty (category_id, difficulty_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ตารางประวัติการเล่น
CREATE TABLE game_history (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    category_id INT NOT NULL,
    difficulty_id INT NOT NULL,
    stage_id INT,
    score INT DEFAULT 0,
    moves INT DEFAULT 0,
    time_spent INT DEFAULT 0,
    items_used JSON,
    completed ENUM('yes', 'no') DEFAULT 'no',
    played_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES categories(id) ON DELETE CASCADE,
    FOREIGN KEY (difficulty_id) REFERENCES difficulty_levels(id) ON DELETE CASCADE,
    FOREIGN KEY (stage_id) REFERENCES stages(id) ON DELETE SET NULL,
    INDEX idx_user (user_id),
    INDEX idx_played_at (played_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ตารางไอเทม
CREATE TABLE items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    description TEXT,
    cost INT DEFAULT 0,
    effect VARCHAR(50),
    icon VARCHAR(255),
    status ENUM('active', 'inactive') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ตารางไอเทมของผู้ใช้
CREATE TABLE user_items (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    item_id INT NOT NULL,
    quantity INT DEFAULT 0,
    acquired_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (item_id) REFERENCES items(id) ON DELETE CASCADE,
    UNIQUE KEY unique_user_item (user_id, item_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ตารางธีม
CREATE TABLE themes (
    id INT PRIMARY KEY AUTO_INCREMENT,
    name VARCHAR(100) NOT NULL,
    start_date DATE,
    end_date DATE,
    background_color VARCHAR(50),
    card_style JSON,
    status ENUM('active', 'inactive') DEFAULT 'active'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ข้อมูลเริ่มต้น: Admin
INSERT INTO users (username, password, email, full_name, role, status) VALUES
('admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@memorygame.com', 'ผู้ดูแลระบบ', 'admin', 'active');
-- รหัสผ่าน: admin123

-- ข้อมูลเริ่มต้น: ระดับความยาก
INSERT INTO difficulty_levels (name, pairs, time_limit, base_score, description) VALUES
('ง่าย', 6, 120, 100, 'เหมาะสำหรับผู้เริ่มต้น - จับคู่ 6 คู่'),
('ปานกลาง', 10, 180, 200, 'ระดับกลาง - จับคู่ 10 คู่'),
('ยาก', 15, 240, 300, 'ท้าทาย! - จับคู่ 15 คู่'),
('ยากมาก', 20, 300, 500, 'สำหรับผู้เชี่ยวชาญ - จับคู่ 20 คู่');

-- ข้อมูลเริ่มต้น: หมวดหมู่
INSERT INTO categories (name, description, status) VALUES
('สัตว์', 'คำศัพท์เกี่ยวกับสัตว์ต่างๆ', 'active'),
('ผลไม้', 'คำศัพท์เกี่ยวกับผลไม้', 'active'),
('สี', 'คำศัพท์เกี่ยวกับสีต่างๆ', 'active'),
('ตัวเลข', 'คำศัพท์เกี่ยวกับตัวเลข', 'active'),
('อาชีพ', 'คำศัพท์เกี่ยวกับอาชีพต่างๆ', 'active');

-- ข้อมูลเริ่มต้น: คำศัพท์ (สัตว์)
INSERT INTO vocabulary (category_id, word, translation, status) VALUES
(1, 'Dog', 'สุนัข', 'active'),
(1, 'Cat', 'แมว', 'active'),
(1, 'Bird', 'นก', 'active'),
(1, 'Fish', 'ปลา', 'active'),
(1, 'Elephant', 'ช้าง', 'active'),
(1, 'Tiger', 'เสือ', 'active'),
(1, 'Monkey', 'ลิง', 'active'),
(1, 'Rabbit', 'กระต่าย', 'active'),
(1, 'Bear', 'หมี', 'active'),
(1, 'Lion', 'สิงโต', 'active');

-- ข้อมูลเริ่มต้น: ไอเทม
INSERT INTO items (name, description, cost, effect, status) VALUES
('เปิดการ์ด 2 ใบ', 'เปิดดูการ์ด 2 ใบชั่วคราว', 50, 'reveal_two', 'active'),
('แช่แข็งเวลา', 'หยุดเวลาชั่วคราว 10 วินาที', 100, 'freeze_time', 'active'),
('ลบคู่ผิด', 'ลบการ์ดคู่ที่จับผิดออก 1 คู่', 150, 'remove_wrong', 'active');