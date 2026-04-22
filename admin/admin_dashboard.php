<?php
require_once '../config/config.php';
requireAdmin();

$db = Database::getInstance()->getConnection();

// Get statistics
$stats = [
    'total_users' => $db->query("SELECT COUNT(*) FROM users WHERE role = 'user'")->fetchColumn(),
    'total_games' => $db->query("SELECT COUNT(*) FROM game_records")->fetchColumn(),
    'total_vocabulary' => $db->query("SELECT COUNT(*) FROM vocabulary WHERE status = 'active'")->fetchColumn(),
    'total_categories' => $db->query("SELECT COUNT(*) FROM categories WHERE status = 'active'")->fetchColumn(),
];

// Get recent users
$recent_users = $db->query("SELECT * FROM users WHERE role = 'user' ORDER BY created_at DESC LIMIT 5")->fetchAll();

// Get recent games - แก้ไขให้ใช้ตาราง game_records
$recent_games = $db->query("
    SELECT 
        gr.id,
        gr.user_id,
        gr.score,
        gr.created_at as played_at,
        u.full_name,
        u.username
    FROM game_records gr
    LEFT JOIN users u ON gr.user_id = u.id
    ORDER BY gr.created_at DESC
    LIMIT 10
")->fetchAll();
?>
<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>ภาพรวมระบบ - Admin</title>
    <link href="https://fonts.googleapis.com/css2?family=Kanit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; }
        body { font-family: 'Kanit', sans-serif; background: #f8f9fa; display: flex; min-height: 100vh; }
        .sidebar { width: 260px; background: linear-gradient(180deg, #667eea 0%, #764ba2 100%); color: white; padding: 20px; position: fixed; height: 100vh; overflow-y: auto; }
        .sidebar-brand { display: flex; align-items: center; gap: 12px; padding: 20px 15px; font-size: 22px; font-weight: 700; margin-bottom: 30px; border-bottom: 1px solid rgba(255,255,255,0.2); }
        .nav-menu { list-style: none; }
        .nav-link { display: flex; align-items: center; gap: 12px; padding: 12px 15px; color: rgba(255,255,255,0.8); text-decoration: none; border-radius: 10px; transition: all 0.3s; margin-bottom: 5px; }
        .nav-link:hover, .nav-link.active { background: rgba(255,255,255,0.2); color: white; }
        .main-content { margin-left: 260px; flex: 1; padding: 30px; }
        .top-bar { background: white; padding: 20px 30px; border-radius: 15px; margin-bottom: 30px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); display: flex; justify-content: space-between; align-items: center; }
        .page-title { font-size: 28px; font-weight: 700; color: #333; }
        .stats-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; margin-bottom: 30px; }
        .stat-card { background: white; padding: 25px; border-radius: 15px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); position: relative; overflow: hidden; }
        .stat-card::before { content: ''; position: absolute; top: 0; left: 0; width: 100%; height: 4px; }
        .stat-card:nth-child(1)::before { background: linear-gradient(90deg, #667eea 0%, #764ba2 100%); }
        .stat-card:nth-child(2)::before { background: linear-gradient(90deg, #f093fb 0%, #f5576c 100%); }
        .stat-card:nth-child(3)::before { background: linear-gradient(90deg, #4facfe 0%, #00f2fe 100%); }
        .stat-card:nth-child(4)::before { background: linear-gradient(90deg, #43e97b 0%, #38f9d7 100%); }
        .stat-icon { width: 60px; height: 60px; border-radius: 15px; display: flex; align-items: center; justify-content: center; font-size: 28px; margin-bottom: 15px; }
        .stat-card:nth-child(1) .stat-icon { background: rgba(102, 126, 234, 0.1); color: #667eea; }
        .stat-card:nth-child(2) .stat-icon { background: rgba(240, 147, 251, 0.1); color: #f093fb; }
        .stat-card:nth-child(3) .stat-icon { background: rgba(79, 172, 254, 0.1); color: #4facfe; }
        .stat-card:nth-child(4) .stat-icon { background: rgba(67, 233, 123, 0.1); color: #43e97b; }
        .stat-value { font-size: 36px; font-weight: 700; color: #333; margin-bottom: 5px; }
        .stat-label { color: #6c757d; font-size: 14px; }
        .card { background: white; border-radius: 15px; padding: 25px; margin-bottom: 20px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); }
        .card-title { font-size: 20px; font-weight: 600; margin-bottom: 20px; color: #333; display: flex; align-items: center; gap: 10px; }
        .user-item { display: flex; align-items: center; padding: 15px; border-bottom: 1px solid #e9ecef; transition: all 0.3s; }
        .user-item:hover { background: #f8f9fa; }
        .user-item:last-child { border-bottom: none; }
        .user-avatar { width: 50px; height: 50px; border-radius: 50%; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; margin-right: 15px; }
        .user-info { flex: 1; }
        .user-name { font-weight: 600; color: #333; margin-bottom: 3px; }
        .user-username { font-size: 14px; color: #6c757d; }
        .user-date { font-size: 12px; color: #999; }
        .btn { padding: 8px 15px; border: none; border-radius: 8px; font-size: 14px; font-weight: 500; cursor: pointer; transition: all 0.3s; font-family: 'Kanit', sans-serif; text-decoration: none; display: inline-block; }
        .btn-sm { padding: 6px 12px; font-size: 13px; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .btn-info { background: #17a2b8; color: white; }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 3px 10px rgba(0,0,0,0.2); }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 9999;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.7);
            align-items: center;
            justify-content: center;
        }
        .modal-content {
            background: white;
            padding: 30px;
            border-radius: 15px;
            max-width: 900px;
            width: 90%;
            max-height: 80vh;
            overflow-y: auto;
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
            padding-bottom: 15px;
            border-bottom: 2px solid #e9ecef;
        }
        .modal-title {
            font-size: 24px;
            font-weight: 700;
            color: #333;
        }
        .close-btn {
            font-size: 28px;
            font-weight: 700;
            color: #999;
            cursor: pointer;
            background: none;
            border: none;
        }
        .close-btn:hover {
            color: #333;
        }
        table {
            width: 100%;
            border-collapse: collapse;
        }
        table th {
            background: #f8f9fa;
            padding: 12px;
            text-align: left;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #e9ecef;
        }
        table td {
            padding: 12px;
            border-bottom: 1px solid #e9ecef;
        }
        table tr:hover {
            background: #f8f9fa;
        }
        .badge {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 12px;
            font-weight: 500;
        }
        .badge-success {
            background: #d4edda;
            color: #155724;
        }
        .badge-danger {
            background: #f8d7da;
            color: #721c24;
        }
        .score-highlight {
            color: #667eea;
            font-weight: 700;
            font-size: 16px;
        }
    </style>
</head>
<body>
    <aside class="sidebar">
        <div class="sidebar-brand"><i class="fas fa-shield-halved"></i> Admin Panel</div>
        <ul class="nav-menu">
            <li><a href="admin_dashboard.php" class="nav-link active"><i class="fas fa-home"></i> แดชบอร์ด</a></li>
            <li><a href="users.php" class="nav-link"><i class="fas fa-users"></i> จัดการผู้ใช้</a></li>
            <li><a href="categories.php" class="nav-link"><i class="fas fa-folder"></i> จัดการหมวดหมู่</a></li>
            <li><a href="vocabulary.php" class="nav-link"><i class="fas fa-book"></i> จัดการคำศัพท์</a></li>
            <li><a href="difficulty.php" class="nav-link"><i class="fas fa-sliders"></i> ระดับความยาก</a></li>
            <li><a href="themes.php" class="nav-link"><i class="fas fa-palette"></i> ธีม</a></li>
            <li><a href="../controllers/AuthController.php?action=logout" class="nav-link" style="margin-top: 20px; border-top: 1px solid rgba(255,255,255,0.2); padding-top: 20px;"><i class="fas fa-sign-out-alt"></i> ออกจากระบบ</a></li>
        </ul>
    </aside>

    <main class="main-content">
        <div class="top-bar">
            <h1 class="page-title"><i class="fas fa-chart-line" style="color: #667eea;"></i> ภาพรวมระบบ</h1>
            <div style="display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-user-shield" style="color: #667eea; font-size: 20px;"></i>
                <span style="font-weight: 600;">ผู้ดูแลระบบ</span>
            </div>
        </div>

        <!-- Stats -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-users"></i></div>
                <div class="stat-value"><?php echo number_format($stats['total_users']); ?></div>
                <div class="stat-label">ผู้ใช้ทั้งหมด</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-gamepad"></i></div>
                <div class="stat-value"><?php echo number_format($stats['total_games']); ?></div>
                <div class="stat-label">เกมที่เล่นทั้งหมด</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-book"></i></div>
                <div class="stat-value"><?php echo number_format($stats['total_vocabulary']); ?></div>
                <div class="stat-label">คำศัพท์ทั้งหมด</div>
            </div>
            <div class="stat-card">
                <div class="stat-icon"><i class="fas fa-folder"></i></div>
                <div class="stat-value"><?php echo number_format($stats['total_categories']); ?></div>
                <div class="stat-label">หมวดหมู่</div>
            </div>
        </div>

        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            <!-- Recent Users -->
            <div class="card">
                <h3 class="card-title"><i class="fas fa-user-plus"></i> ผู้ใช้ใหม่ล่าสุด</h3>
                <?php if (!empty($recent_users)): ?>
                    <?php foreach ($recent_users as $user): ?>
                        <div class="user-item">
                            <div class="user-avatar">
                                <i class="fas fa-user"></i>
                            </div>
                            <div class="user-info">
                                <div class="user-name"><?php echo htmlspecialchars($user['full_name']); ?></div>
                                <div class="user-username">@<?php echo htmlspecialchars($user['username']); ?></div>
                                <div class="user-date"><?php echo date('d/m/Y', strtotime($user['created_at'])); ?></div>
                            </div>
                            <button class="btn btn-info btn-sm" onclick="showUserHistory(<?php echo $user['id']; ?>, '<?php echo htmlspecialchars($user['full_name'], ENT_QUOTES); ?>')">
                                <i class="fas fa-history"></i> ประวัติ
                            </button>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="text-align: center; color: #999; padding: 20px;">ยังไม่มีผู้ใช้</p>
                <?php endif; ?>
            </div>

            <!-- Recent Games -->
            <div class="card">
                <h3 class="card-title"><i class="fas fa-clock"></i> เกมล่าสุด</h3>
                <?php if (!empty($recent_games)): ?>
                    <div style="overflow-x: auto;">
                        <table style="font-size: 13px;">
                            <thead>
                                <tr>
                                    <th>ผู้เล่น</th>
                                    <th>คะแนน</th>
                                    <th>เวลา</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach (array_slice($recent_games, 0, 5) as $game): ?>
                                    <tr>
                                        <td><?php echo htmlspecialchars($game['full_name'] ?? $game['username'] ?? '-'); ?></td>
                                        <td><strong><?php echo number_format($game['score']); ?></strong></td>
                                        <td style="font-size: 12px; color: #6c757d;">
                                            <?php echo date('d/m/Y H:i', strtotime($game['played_at'])); ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <p style="text-align: center; color: #999; padding: 20px;">ยังไม่มีข้อมูลเกม</p>
                <?php endif; ?>
            </div>
        </div>
    </main>

    <!-- User History Modal -->
    <div id="historyModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3 class="modal-title" id="modalTitle">ประวัติการเล่น</h3>
                <button class="close-btn" onclick="closeHistoryModal()">&times;</button>
            </div>
            <div id="historyContent">
                <p style="text-align: center; color: #999; padding: 40px;">กำลังโหลด...</p>
            </div>
        </div>
    </div>

    <script>
    async function showUserHistory(userId, fullName) {
        document.getElementById('modalTitle').textContent = `ประวัติการเล่นของ ${fullName}`;
        document.getElementById('historyModal').style.display = 'flex';
        document.getElementById('historyContent').innerHTML = '<p style="text-align: center; color: #999; padding: 40px;"><i class="fas fa-spinner fa-spin"></i> กำลังโหลด...</p>';
        
        try {
            const response = await fetch(`../controllers/UserHistoryController.php?user_id=${userId}`);
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const data = await response.json();
            console.log('Response data:', data); // Debug
            
            if (data.success && data.history && data.history.length > 0) {
                let html = `
                    <div style="margin-bottom: 15px; padding: 10px; background: #f8f9fa; border-radius: 8px;">
                        <strong>ทั้งหมด ${data.total} เกม</strong>
                    </div>
                    <div style="overflow-x: auto;">
                        <table>
                            <thead>
                                <tr>
                                    <th><i class="fas fa-calendar"></i> วันที่</th>
                                    <th><i class="fas fa-folder"></i> หมวดหมู่</th>
                                    <th><i class="fas fa-signal"></i> ระดับ</th>
                                    <th><i class="fas fa-star"></i> คะแนน</th>
                                    <th><i class="fas fa-clock"></i> เวลา</th>
                                    <th><i class="fas fa-mouse-pointer"></i> การเคลื่อนไหว</th>
                                    <th><i class="fas fa-check-circle"></i> สถานะ</th>
                                </tr>
                            </thead>
                            <tbody>
                `;
                
                data.history.forEach(game => {
                    const dateObj = new Date(game.created_at);
                    const day = dateObj.getDate().toString().padStart(2, '0');
                    const month = (dateObj.getMonth() + 1).toString().padStart(2, '0');
                    const year = dateObj.getFullYear();
                    const hours = dateObj.getHours().toString().padStart(2, '0');
                    const minutes = dateObj.getMinutes().toString().padStart(2, '0');
                    
                    const formattedDate = `${day}/${month}/${year} ${hours}:${minutes}`;
                    
                    // คำนวณเวลาที่ใช้
                    const timeUsed = game.time_used || 0;
                    const mins = Math.floor(timeUsed / 60).toString().padStart(2, '0');
                    const secs = (timeUsed % 60).toString().padStart(2, '0');
                    const formattedTime = `${mins}:${secs}`;
                    
                    // สถานะ
                    const statusBadge = game.completed == 1 
                        ? '<span class="badge badge-success"><i class="fas fa-check"></i> สำเร็จ</span>'
                        : '<span class="badge badge-danger"><i class="fas fa-times"></i> ไม่สำเร็จ</span>';
                    
                    html += `
                        <tr>
                            <td>${formattedDate}</td>
                            <td>${game.category_name || '-'}</td>
                            <td>${game.difficulty_name || '-'}</td>
                            <td><span class="score-highlight">${game.score.toLocaleString()}</span></td>
                            <td>${formattedTime}</td>
                            <td>${game.moves_count || 0} ครั้ง</td>
                            <td>${statusBadge}</td>
                        </tr>
                    `;
                });
                
                html += '</tbody></table></div>';
                document.getElementById('historyContent').innerHTML = html;
            } else {
                document.getElementById('historyContent').innerHTML = `
                    <div style="text-align: center; padding: 40px; color: #999;">
                        <i class="fas fa-inbox" style="font-size: 48px; margin-bottom: 15px; opacity: 0.3;"></i>
                        <p style="font-size: 18px;">ยังไม่มีประวัติการเล่น</p>
                    </div>
                `;
            }
        } catch (error) {
            console.error('Error:', error);
            document.getElementById('historyContent').innerHTML = `
                <div style="text-align: center; padding: 40px; color: #dc3545;">
                    <i class="fas fa-exclamation-triangle" style="font-size: 48px; margin-bottom: 15px;"></i>
                    <p style="font-size: 18px;">เกิดข้อผิดพลาด</p>
                    <p style="font-size: 14px; margin-top: 10px;">${error.message}</p>
                </div>
            `;
        }
    }

    function closeHistoryModal() {
        document.getElementById('historyModal').style.display = 'none';
    }

    window.onclick = function(event) {
        const modal = document.getElementById('historyModal');
        if (event.target == modal) {
            closeHistoryModal();
        }
    }
    </script>
</body>
</html>