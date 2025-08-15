<?php
session_start();
require_once("../connect.php");

// Lấy thống kê
$stats = [];

// Đếm số người dùng
$stmt = $pdo->query("SELECT COUNT(*) as total FROM user");
$stats['users'] = $stmt->fetch()['total'];

// Đếm số phim
$stmt = $pdo->query("SELECT COUNT(*) as total FROM phim");
$stats['movies'] = $stmt->fetch()['total'];

// Đếm số thể loại
$stmt = $pdo->query("SELECT COUNT(*) as total FROM theloai");
$stats['categories'] = $stmt->fetch()['total'];

// Đếm số tập phim
$stmt = $pdo->query("SELECT COUNT(*) as total FROM tap");
$stats['episodes'] = $stmt->fetch()['total'];
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Trang quản trị</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
        }

        .admin-layout {
            display: flex;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            width: 280px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            box-shadow: 2px 0 20px rgba(0, 0, 0, 0.1);
            padding: 30px 0;
            border-right: 1px solid rgba(255, 255, 255, 0.2);
        }

        .sidebar-header {
            text-align: center;
            padding: 0 20px 30px;
            border-bottom: 2px solid #e1e5e9;
            margin-bottom: 20px;
        }

        .sidebar-header h2 {
            color: #333;
            font-size: 24px;
            margin-bottom: 5px;
        }

        .sidebar-header p {
            color: #666;
            font-size: 14px;
        }

        .sidebar-menu {
            list-style: none;
            padding: 0 15px;
        }

        .sidebar-menu li {
            margin-bottom: 10px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 15px 20px;
            color: #555;
            text-decoration: none;
            border-radius: 12px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            transform: translateX(5px);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
        }

        .sidebar-menu .icon {
            font-size: 18px;
            width: 20px;
            text-align: center;
        }

        /* Logout Button */
        .logout-btn {
            position: absolute;
            bottom: 20px;
            left: 20px;
            right: 20px;
            background: linear-gradient(135deg, #f44336, #d32f2f);
            color: white;
            text-decoration: none;
            padding: 12px 20px;
            border-radius: 8px;
            text-align: center;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background: linear-gradient(135deg, #d32f2f, #b71c1c);
            transform: translateY(-2px);
        }

        /* Main Content */
        .main-content {
            flex: 1;
            padding: 40px;
            background: rgba(255, 255, 255, 0.05);
        }



        .content-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .content-header h1 {
            color: #333;
            font-size: 36px;
            font-weight: 700;
            margin-bottom: 15px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .content-header p {
            color: #666;
            font-size: 18px;
            margin-bottom: 30px;
        }

        .welcome-stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-top: 30px;
        }

        .stat-card {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            padding: 25px;
            border-radius: 15px;
            text-align: center;
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.3);
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.4);
        }

        .stat-card.users {
            background: linear-gradient(135deg, #4caf50, #45a049);
            box-shadow: 0 4px 15px rgba(76, 175, 80, 0.3);
        }

        .stat-card.movies {
            background: linear-gradient(135deg, #ff9800, #f57c00);
            box-shadow: 0 4px 15px rgba(255, 152, 0, 0.3);
        }

        .stat-card.categories {
            background: linear-gradient(135deg, #e91e63, #c2185b);
            box-shadow: 0 4px 15px rgba(233, 30, 99, 0.3);
        }

        .stat-card.episodes {
            background: linear-gradient(135deg, #9c27b0, #7b1fa2);
            box-shadow: 0 4px 15px rgba(156, 39, 176, 0.3);
        }

        .stat-card .number {
            font-size: 32px;
            font-weight: 700;
            margin-bottom: 5px;
        }

        .stat-card .label {
            font-size: 14px;
            opacity: 0.9;
        }

        .quick-actions {
            margin-top: 40px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }

        .quick-actions h3 {
            color: #333;
            margin-bottom: 25px;
            font-size: 24px;
        }

        .action-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 20px;
        }

        .action-card {
            display: flex;
            flex-direction: column;
            align-items: center;
            padding: 25px;
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 15px;
            text-decoration: none;
            color: #333;
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .action-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            border-color: #667eea;
        }

        .action-icon {
            font-size: 36px;
            margin-bottom: 15px;
        }

        .action-title {
            font-size: 16px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .action-desc {
            font-size: 14px;
            color: #666;
            text-align: center;
        }

        @media (max-width: 768px) {
            .admin-layout {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                padding: 20px 0;
            }

            .sidebar-menu {
                display: flex;
                overflow-x: auto;
                padding: 0 15px;
                gap: 10px;
            }

            .sidebar-menu li {
                margin-bottom: 0;
                flex-shrink: 0;
            }

            .main-content {
                padding: 20px;
            }

            .content-header h1 {
                font-size: 28px;
            }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>⚙️ Admin Panel</h2>
                <p>Xem Phim HHTQ</p>
            </div>

            <ul class="sidebar-menu">
                <li><a href="index.php" class="active"><span class="icon">📊</span>Dashboard</a></li>
                <li><a href="user_list.php"><span class="icon">👥</span>Quản lý người dùng</a></li>
                <li><a href="movie_manager.php"><span class="icon">🎬</span>Quản lý phim</a></li>
                <li><a href="theloai_manager.php"><span class="icon">🏷️</span>Quản lý thể loại</a></li>
            </ul>

            <a href="../logout.php" class="logout-btn">
                🚪 Đăng xuất
            </a>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="content-header">
                <h1>📊 Dashboard Quản Trị</h1>
                <p>Tổng quan hệ thống website xem phim</p>

                <div class="welcome-stats">
                    <div class="stat-card users">
                        <div class="number"><?= number_format($stats['users']) ?></div>
                        <div class="label">👥 Người dùng</div>
                    </div>
                    <div class="stat-card movies">
                        <div class="number"><?= number_format($stats['movies']) ?></div>
                        <div class="label">🎬 Phim</div>
                    </div>
                    <div class="stat-card categories">
                        <div class="number"><?= number_format($stats['categories']) ?></div>
                        <div class="label">🏷️ Thể loại</div>
                    </div>
                    <div class="stat-card episodes">
                        <div class="number"><?= number_format($stats['episodes']) ?></div>
                        <div class="label">📺 Tập phim</div>
                    </div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <h3>⚡ Thao tác nhanh</h3>
                <div class="action-grid">
                    <a href="add_movie.php" class="action-card">
                        <span class="action-icon">➕</span>
                        <span class="action-title">Thêm phim mới</span>
                        <span class="action-desc">Thêm phim và tập phim</span>
                    </a>
                    <a href="user_list.php" class="action-card">
                        <span class="action-icon">👥</span>
                        <span class="action-title">Quản lý user</span>
                        <span class="action-desc">Xem danh sách người dùng</span>
                    </a>
                    <a href="theloai_manager.php" class="action-card">
                        <span class="action-icon">🏷️</span>
                        <span class="action-title">Quản lý thể loại</span>
                        <span class="action-desc">Thêm/sửa thể loại phim</span>
                    </a>
                    <a href="movie_manager.php" class="action-card">
                        <span class="action-icon">📋</span>
                        <span class="action-title">Danh sách phim</span>
                        <span class="action-desc">Xem tất cả phim</span>
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
