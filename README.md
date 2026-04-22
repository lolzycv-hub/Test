# 🎮 Memory Game - ระบบเกมจับคู่ความจำ

โปรเจคเกม Memory Game แบบครบระบบ พัฒนาด้วย PHP, MySQL พร้อมระบบจัดการผู้ใช้และผู้ดูแล

## ✨ ฟีเจอร์หลัก

### 👥 ระบบผู้ใช้ (User)
- ✅ ระบบสมัครสมาชิก/เข้าสู่ระบบ (Login Protection)
- ✅ Dashboard แสดงสถิติส่วนตัว
- ✅ เลือกหมวดหมู่และระดับความยาก
- ✅ เล่นเกมจับคู่การ์ด
- ✅ ระบบคะแนนและประวัติการเล่น
- ✅ ใช้ไอเทมช่วยเหลือ 3 แบบ
- ✅ ดูอันดับคะแนน (Leaderboard)
- ✅ จัดการโปรไฟล์

### 🛡️ ระบบผู้ดูแล (Admin)
- ✅ Dashboard ภาพรวมระบบ
- ✅ จัดการผู้ใช้ (ดู/ลบ/ระงับ)
- ✅ จัดการหมวดหมู่
- ✅ จัดการคำศัพท์พร้อมรูปภาพ
- ✅ จัดการระดับความยาก
- ✅ จัดการด่าน (Stages)
- ✅ จัดการไอเทม
- ✅ จัดการธีมตามเทศกาล
- ✅ รายงานและสถิติ

## 🚀 การติดตั้ง

### ความต้องการของระบบ
- PHP 7.4 ขึ้นไป
- MySQL 5.7 ขึ้นไป
- Apache/Nginx
- XAMPP/WAMP (สำหรับ localhost)

### ขั้นตอนการติดตั้ง

1. **ติดตั้ง XAMPP**
   - ดาวน์โหลด XAMPP จาก https://www.apachefriends.org
   - ติดตั้งและเปิด Apache, MySQL

2. **วางไฟล์โปรเจค**
   ```bash
   คัดลอกโฟลเดอร์ memory_game ไปที่ C:/xampp/htdocs/
   ```

3. **สร้างฐานข้อมูล**
   - เปิด http://localhost/phpmyadmin
   - สร้างฐานข้อมูลใหม่ชื่อ `memory_game`
   - Import ไฟล์ `database/memory_game.sql`

4. **ตั้งค่าการเชื่อมต่อ**
   - เปิดไฟล์ `config/config.php`
   - แก้ไขค่าการเชื่อมต่อฐานข้อมูล (ถ้าจำเป็น)
   ```php
   define('DB_HOST', 'localhost');
   define('DB_USER', 'root');
   define('DB_PASS', '');
   define('DB_NAME', 'memory_game');
   ```

5. **เข้าใช้งานระบบ**
   - เปิดเบราว์เซอร์ไปที่ http://localhost/memory_game
   - Login ด้วยบัญชี Admin:
     - Username: `admin`
     - Password: `admin123`

## 📁 โครงสร้างโปรเจค

```
memory_game/
├── config/              # ไฟล์ตั้งค่า
│   └── config.php       # การเชื่อมต่อ DB และ functions
├── models/              # Models สำหรับจัดการข้อมูล
│   ├── User.php
│   ├── Category.php
│   ├── Vocabulary.php
│   └── Game.php
├── controllers/         # Controllers จัดการ logic
│   ├── AuthController.php
│   └── GameController.php
├── user/               # หน้าผู้ใช้
│   ├── dashboard.php
│   ├── game.php
│   ├── history.php
│   └── profile.php
├── admin/              # หน้าผู้ดูแล
│   ├── dashboard.php
│   ├── users.php
│   ├── categories.php
│   ├── vocabulary.php
│   └── ...
├── assets/             # ไฟล์ CSS, JS, รูปภาพ
│   ├── css/
│   ├── js/
│   └── images/
├── uploads/            # โฟลเดอร์สำหรับอัพโหลดไฟล์
│   └── categories/
├── database/           # SQL files
│   └── memory_game.sql
└── index.php          # หน้า Login/Register
```

## 🎯 การใช้งาน

### สำหรับผู้ใช้
1. สมัครสมาชิกหรือเข้าสู่ระบบ
2. เลือกหมวดหมู่ที่ต้องการเล่น
3. เลือกระดับความยาก (ง่าย/ปานกลาง/ยาก/ยากมาก)
4. เริ่มเล่นเกมจับคู่การ์ด
5. สะสมคะแนนและแข่งขันกับผู้เล่นอื่น

### สำหรับผู้ดูแล
1. Login ด้วยบัญชี Admin
2. เข้าสู่ Admin Dashboard
3. จัดการผู้ใช้, คำศัพท์, หมวดหมู่
4. ดูรายงานและสถิติ
5. ปรับแต่งระบบตามต้องการ

## 🔐 ความปลอดภัย

- ✅ Password Hashing (bcrypt)
- ✅ SQL Injection Protection (PDO Prepared Statements)
- ✅ XSS Protection (htmlspecialchars)
- ✅ Session Management
- ✅ Login Protection ทุกหน้า
- ✅ Role-based Access Control

## 🎨 เทคโนโลยีที่ใช้

- **Backend:** PHP 7.4+
- **Database:** MySQL 5.7+
- **Frontend:** HTML5, CSS3, JavaScript
- **UI Framework:** Custom CSS with Gradient Design
- **Icons:** Font Awesome 6
- **Fonts:** Google Fonts (Kanit)

## 📝 บัญชีทดสอบ

### Admin
- Username: `admin`
- Password: `admin123`

### User (สามารถสมัครใหม่ได้)
- สมัครสมาชิกผ่านหน้า Register

## 🐛 การแก้ไขปัญหา

### ไม่สามารถเชื่อมต่อฐานข้อมูล
- ตรวจสอบว่า MySQL ทำงานใน XAMPP
- ตรวจสอบชื่อ database ใน phpMyAdmin
- ตรวจสอบ config/config.php

### ไม่สามารถ Login ได้
- ตรวจสอบว่า import SQL สำเร็จ
- ตรวจสอบ username/password
- ลอง Clear Cache เบราว์เซอร์

### อัพโหลดรูปภาพไม่ได้
- ตรวจสอบ permission โฟลเดอร์ uploads
- chmod 777 uploads/ (Linux)

## 📞 ติดต่อ & สนับสนุน

หากพบปัญหาหรือต้องการความช่วยเหลือ:
- เปิด Issue ใน GitHub
- ส่งข้อความผ่าน Email

## 📄 License

MIT License - ใช้งานได้อย่างอิสระ

---

💡 **พัฒนาโดย:** Memory Game Team  
🎮 **เวอร์ชัน:** 1.0.0  
📅 **วันที่:** 2026-02-01