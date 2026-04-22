# 📖 คู่มือการติดตั้ง Memory Game

## 📋 สิ่งที่ต้องเตรียม

### 1. ซอฟต์แวร์ที่จำเป็น
- ✅ XAMPP (PHP 7.4+ และ MySQL 5.7+)
- ✅ Web Browser (Chrome, Firefox, Edge)
- ✅ Text Editor (VS Code, Sublime Text, Notepad++)

---

## 🚀 ขั้นตอนการติดตั้ง (Windows)

### ขั้นตอนที่ 1: ติดตั้ง XAMPP

1. ดาวน์โหลด XAMPP
   - เปิด https://www.apachefriends.org/download.html
   - เลือกเวอร์ชัน PHP 7.4 ขึ้นไป
   - ดาวน์โหลดไฟล์ติดตั้ง

2. ติดตั้ง XAMPP
   - รันไฟล์ติดตั้งที่ดาวน์โหลด
   - เลือก Component: Apache, MySQL, PHP, phpMyAdmin
   - เลือกโฟลเดอร์ติดตั้ง (แนะนำ C:\xampp)
   - กด Install และรอจนเสร็จ

3. เปิด XAMPP Control Panel
   - เปิดโปรแกรม XAMPP Control Panel
   - คลิก Start ที่ Apache
   - คลิก Start ที่ MySQL
   - ตรวจสอบว่าทั้งสองมีสถานะเป็นสีเขียว

### ขั้นตอนที่ 2: วางไฟล์โปรเจค

1. แตกไฟล์โปรเจค
   - แตกไฟล์ memory_game.zip
   - จะได้โฟลเดอร์ชื่อ `memory_game`

2. ย้ายโฟลเดอร์เข้า htdocs
   ```
   คัดลอกโฟลเดอร์ memory_game ไปวางที่:
   C:\xampp\htdocs\memory_game
   ```

3. ตรวจสอบโครงสร้างไฟล์
   ```
   C:\xampp\htdocs\memory_game\
   ├── config/
   ├── models/
   ├── controllers/
   ├── user/
   ├── admin/
   ├── database/
   └── index.php
   ```

### ขั้นตอนที่ 3: สร้างฐานข้อมูล

1. เปิด phpMyAdmin
   - เปิดเบราว์เซอร์
   - ไปที่ http://localhost/phpmyadmin
   - ถ้าขึ้นให้ login: username `root` password เว้นว่าง

2. สร้าง Database
   - คลิกแท็บ "Databases"
   - ในช่อง "Create database" พิมพ์: `memory_game`
   - Collation เลือก: `utf8mb4_unicode_ci`
   - คลิก "Create"

3. Import ไฟล์ SQL
   - คลิกที่ database `memory_game` ที่เพิ่งสร้าง
   - คลิกแท็บ "Import"
   - คลิก "Choose File"
   - เลือกไฟล์: `C:\xampp\htdocs\memory_game\database\memory_game.sql`
   - คลิก "Go" ที่ด้านล่าง
   - รอจนขึ้นข้อความ "Import has been successfully finished"

4. ตรวจสอบตาราง
   - คลิกที่ database `memory_game`
   - ตรวจสอบว่ามีตารางดังนี้:
     * users
     * categories
     * difficulty_levels
     * vocabulary
     * stages
     * game_history
     * items
     * user_items
     * themes

### ขั้นตอนที่ 4: ตั้งค่า Config (ถ้าจำเป็น)

1. เปิดไฟล์ `config/config.php`
2. ตรวจสอบการตั้งค่า:
   ```php
   define('DB_HOST', 'localhost');      // ไม่ต้องแก้
   define('DB_USER', 'root');           // ไม่ต้องแก้
   define('DB_PASS', '');               // ไม่ต้องแก้ (เว้นว่าง)
   define('DB_NAME', 'memory_game');    // ไม่ต้องแก้
   ```
3. ถ้าคุณตั้งรหัสผ่าน MySQL ไว้ ให้แก้ที่ DB_PASS

### ขั้นตอนที่ 5: ทดสอบระบบ

1. เปิดเว็บไซต์
   - เปิดเบราว์เซอร์
   - ไปที่ http://localhost/memory_game

2. ทดสอบ Login Admin
   - Username: `admin`
   - Password: `admin123`
   - กด "เข้าสู่ระบบ"
   - ควรเข้าสู่ Admin Dashboard

3. ทดสอบสมัครสมาชิก
   - Logout จาก Admin
   - คลิก "สมัครสมาชิก"
   - กรอกข้อมูล
   - ลองเข้าสู่ระบบใหม่

---

## 🐧 การติดตั้งบน Linux/Mac

### Ubuntu/Debian

```bash
# ติดตั้ง Apache, PHP, MySQL
sudo apt update
sudo apt install apache2 php mysql-server php-mysql

# Clone/Copy โปรเจค
sudo cp -r memory_game /var/www/html/

# ตั้งค่า Permission
sudo chown -R www-data:www-data /var/www/html/memory_game
sudo chmod -R 755 /var/www/html/memory_game
sudo chmod -R 777 /var/www/html/memory_game/uploads

# สร้าง Database
mysql -u root -p
CREATE DATABASE memory_game CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE memory_game;
SOURCE /var/www/html/memory_game/database/memory_game.sql;
EXIT;

# เปิดเว็บไซต์
http://localhost/memory_game
```

### macOS (ใช้ MAMP)

1. ดาวน์โหลด MAMP จาก https://www.mamp.info
2. ติดตั้งและเปิด MAMP
3. วางโฟลเดอร์ที่ `/Applications/MAMP/htdocs/`
4. เปิด http://localhost:8888/memory_game

---

## 🔧 การแก้ไขปัญหา

### ❌ ปัญหา: Database Connection Error

**อาการ:** ขึ้นข้อความ "Connection failed"

**วิธีแก้:**
1. ตรวจสอบ MySQL ทำงานใน XAMPP Control Panel
2. ตรวจสอบชื่อ database ใน phpMyAdmin
3. ตรวจสอบ config/config.php
4. ลอง restart Apache และ MySQL

### ❌ ปัญหา: หน้าเว็บแสดงโค้ด PHP

**อาการ:** เห็นโค้ด PHP แทนที่จะเป็นหน้าเว็บ

**วิธีแก้:**
1. ตรวจสอบว่า Apache ทำงาน
2. ตรวจสอบว่าไฟล์มีนามสกุล .php
3. เข้าผ่าน localhost ไม่ใช่เปิดไฟล์โดยตรง

### ❌ ปัญหา: Import SQL ไม่ได้

**อาการ:** เกิด Error ตอน Import

**วิธีแก้:**
1. ตรวจสอบว่าสร้าง database แล้ว
2. ตรวจสอบ Collation เป็น utf8mb4_unicode_ci
3. ลอง Import ทีละส่วน
4. เพิ่ม max_execution_time ใน php.ini

### ❌ ปัญหา: ไม่สามารถ Login ได้

**อาการ:** กรอก admin/admin123 แล้ว Login ไม่ได้

**วิธีแก้:**
1. ตรวจสอบว่า Import SQL สำเร็จ
2. เช็คในตาราง users ว่ามี admin อยู่
3. ลอง Clear Cache เบราว์เซอร์
4. ลอง Reset รหัสผ่านใน phpMyAdmin

### ❌ ปัญหา: อัพโหลดรูปภาพไม่ได้

**อาการ:** แจ้งว่าอัพโหลดไม่สำเร็จ

**วิธีแก้:**
1. ตรวจสอบ Permission โฟลเดอร์ uploads
   - Windows: คลิกขวา > Properties > Security
   - Linux: `chmod 777 uploads -R`
2. ตรวจสอบขนาดไฟล์ (ต้องไม่เกิน 5MB)
3. ตรวจสอบนามสกุลไฟล์ (jpg, png, gif เท่านั้น)

---

## 📊 ตรวจสอบการติดตั้ง

### Checklist

- [ ] XAMPP ติดตั้งและทำงานแล้ว
- [ ] Apache และ MySQL เปิดใช้งาน (สีเขียว)
- [ ] โฟลเดอร์ memory_game อยู่ใน htdocs
- [ ] Database memory_game ถูกสร้างแล้ว
- [ ] Import SQL สำเร็จ (มีตาราง 9 ตาราง)
- [ ] เปิด http://localhost/memory_game ได้
- [ ] Login ด้วย admin/admin123 ได้
- [ ] สมัครสมาชิกใหม่ได้
- [ ] เข้าสู่ Dashboard ได้

---

## 🎓 Tips สำหรับผู้เริ่มต้น

### เทคนิคการใช้งาน XAMPP

1. **เปิด XAMPP อัตโนมัติ**
   - ตั้งให้ XAMPP เปิดตอน Start Windows
   - Config > คลิก Checkbox "Autostart"

2. **เปลี่ยน Port Apache**
   - ถ้า Port 80 ถูกใช้แล้ว (Skype, IIS)
   - Config > httpd.conf
   - แก้ `Listen 80` เป็น `Listen 8080`

3. **ตั้งรหัสผ่าน MySQL**
   ```sql
   ALTER USER 'root'@'localhost' IDENTIFIED BY 'รหัสผ่านใหม่';
   ```

### เทคนิคการแก้ไขโค้ด

1. **เปลี่ยนสีธีม**
   - แก้ไฟล์ index.php
   - ค้นหา `#667eea` และ `#764ba2`
   - เปลี่ยนเป็นสีที่ต้องการ

2. **เพิ่มฟิลด์ในฟอร์ม**
   - แก้ database: เพิ่ม Column ในตาราง
   - แก้ Model: เพิ่ม logic
   - แก้ View: เพิ่ม input field

---

## 🎉 สำเร็จ!

หลังจากติดตั้งเสร็จ คุณสามารถ:
- ✅ Login เข้าระบบได้
- ✅ สมัครสมาชิกใหม่ได้
- ✅ เล่นเกมได้
- ✅ จัดการระบบผ่าน Admin ได้

**ขอให้สนุกกับการเล่น Memory Game!** 🎮

---

💡 **หมายเหตุ:** ถ้ายังติดปัญหา กรุณาตรวจสอบ Log File:
- Apache Error Log: `C:\xampp\apache\logs\error.log`
- PHP Error Log: ดูใน phpMyAdmin > Variables > error_log