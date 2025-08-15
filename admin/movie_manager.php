<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['phanquyen'] != 1) {
    header("Location: ../login.php");
    exit();
}
require_once("../connect.php");

// Xử lý xóa phim
if (isset($_GET['del'])) {
    $movie_id = $_GET['del'];
    try {
        // Xóa các liên kết thể loại
        $pdo->prepare("DELETE FROM phim_theloai WHERE phim_id = ?")->execute([$movie_id]);
        // Xóa các tập phim
        $pdo->prepare("DELETE FROM tap WHERE phim_id = ?")->execute([$movie_id]);
        // Xóa phim
        $pdo->prepare("DELETE FROM phim WHERE id = ?")->execute([$movie_id]);
        $message = "✅ Đã xóa phim thành công!";
    } catch (Exception $e) {
        $error = "❌ Lỗi khi xóa phim: " . $e->getMessage();
    }
}

// Lấy danh sách phim với thể loại
$movies = $pdo->query("SELECT p.id, p.tenphim, p.anh, GROUP_CONCAT(tl.ten_theloai SEPARATOR ', ') as theloai_names
                       FROM phim p
                       LEFT JOIN phim_theloai pt ON p.id = pt.phim_id
                       LEFT JOIN theloai tl ON pt.theloai_id = tl.id
                       GROUP BY p.id, p.tenphim, p.anh
                       ORDER BY p.id DESC")->fetchAll();

// Xử lý thông báo từ URL
if (isset($_GET['msg']) && $_GET['msg'] == 'added') {
    $message = "✅ Đã thêm phim thành công!";
}
if (isset($_GET['msg']) && $_GET['msg'] == 'updated') {
    $message = "✅ Đã cập nhật phim thành công!";
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎬 Quản lý phim - Admin</title>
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
            backdrop-filter: blur(10px);
            box-shadow: 2px 0 10px rgba(0, 0, 0, 0.1);
            padding: 20px 0;
            position: fixed;
            height: 100vh;
            overflow-y: auto;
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
            padding: 0 10px;
        }

        .sidebar-menu li {
            margin-bottom: 5px;
        }

        .sidebar-menu a {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            color: #555;
            text-decoration: none;
            border-radius: 10px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .sidebar-menu a:hover,
        .sidebar-menu a.active {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            transform: translateX(5px);
        }

        .sidebar-menu a .icon {
            margin-right: 12px;
            font-size: 18px;
            width: 20px;
            text-align: center;
        }

        /* Main Content */
        .main-content {
            flex: 1;
            margin-left: 280px;
            padding: 30px;
        }

        .page-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 25px 30px;
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            margin-bottom: 30px;
        }

        .page-header h1 {
            color: #333;
            font-size: 28px;
            margin-bottom: 10px;
        }

        .page-header p {
            color: #666;
            font-size: 16px;
        }

        /* Table Container */
        .table-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.1);
            overflow: hidden;
        }

        .table-header {
            padding: 20px 30px;
            border-bottom: 2px solid #e1e5e9;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .table-header h3 {
            color: #333;
            font-size: 20px;
        }

        .btn {
            padding: 10px 20px;
            border: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            transition: all 0.3s ease;
            display: inline-block;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        .btn-primary:hover {
            background: linear-gradient(135deg, #5a6fd8, #6a4190);
            transform: translateY(-2px);
        }

        .btn-edit {
            background: linear-gradient(135deg, #4caf50, #45a049);
            color: white;
            padding: 8px 16px;
            font-size: 12px;
        }

        .btn-edit:hover {
            background: linear-gradient(135deg, #45a049, #388e3c);
        }

        .btn-delete {
            background: linear-gradient(135deg, #f44336, #d32f2f);
            color: white;
            padding: 8px 16px;
            font-size: 12px;
        }

        .btn-delete:hover {
            background: linear-gradient(135deg, #d32f2f, #b71c1c);
        }

        /* Table */
        table {
            width: 100%;
            border-collapse: collapse;
        }

        th, td {
            padding: 15px 20px;
            text-align: left;
            border-bottom: 1px solid #e1e5e9;
        }

        th {
            background: rgba(102, 126, 234, 0.1);
            color: #333;
            font-weight: 600;
            text-transform: uppercase;
            font-size: 12px;
            letter-spacing: 1px;
        }

        tr:hover {
            background: rgba(102, 126, 234, 0.05);
        }

        .movie-poster {
            width: 60px;
            height: 80px;
            object-fit: cover;
            border-radius: 8px;
            box-shadow: 0 2px 8px rgba(0, 0, 0, 0.2);
        }

        .movie-title {
            font-weight: 600;
            color: #333;
            max-width: 200px;
        }

        .movie-description {
            max-width: 300px;
            color: #666;
            font-size: 14px;
            line-height: 1.4;
        }

        .movie-categories {
            color: #667eea;
            font-size: 13px;
            font-weight: 500;
        }

        .actions {
            display: flex;
            gap: 8px;
        }

        /* Messages */
        .message {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 20px;
            font-weight: 500;
        }

        .message.success {
            background: rgba(76, 175, 80, 0.1);
            border: 1px solid #4caf50;
            color: #2e7d32;
        }

        .message.error {
            background: rgba(244, 67, 54, 0.1);
            border: 1px solid #f44336;
            color: #c62828;
        }

        /* Logout Button */
        .logout-btn {
            position: absolute;
            bottom: 20px;
            left: 20px;
            right: 20px;
            background: linear-gradient(135deg, #f44336, #d32f2f);
            color: white;
            padding: 15px;
            border: none;
            border-radius: 10px;
            text-decoration: none;
            text-align: center;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .logout-btn:hover {
            background: linear-gradient(135deg, #d32f2f, #b71c1c);
            transform: translateY(-2px);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .sidebar {
                width: 100%;
                height: auto;
                position: relative;
            }

            .main-content {
                margin-left: 0;
                padding: 20px;
            }

            .admin-layout {
                flex-direction: column;
            }

            .table-header {
                flex-direction: column;
                gap: 15px;
                align-items: stretch;
            }

            table {
                font-size: 14px;
            }

            th, td {
                padding: 10px;
            }

            .actions {
                flex-direction: column;
            }

            .movie-title,
            .movie-description {
                max-width: none;
            }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>🎬 Admin Panel</h2>
                <p>Xem Phim HHTQ</p>
            </div>

            <ul class="sidebar-menu">
                <li><a href="index.php"><span class="icon">📊</span>Dashboard</a></li>
                <li><a href="user_list.php"><span class="icon">👥</span>Quản lý người dùng</a></li>
                <li><a href="movie_manager.php" class="active"><span class="icon">🎬</span>Quản lý phim</a></li>
                <li><a href="theloai_manager.php"><span class="icon">🏷️</span>Quản lý thể loại</a></li>
            </ul>

            <a href="logout.php" class="logout-btn">
                🚪 Đăng xuất
            </a>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="page-header">
                <h1>🎬 Quản lý phim</h1>
                <p>Quản lý danh sách phim và thông tin chi tiết</p>
            </div>

            <?php if (isset($message)): ?>
                <div class="message success"><?php echo $message; ?></div>
            <?php endif; ?>

            <?php if (isset($error)): ?>
                <div class="message error"><?php echo $error; ?></div>
            <?php endif; ?>

            <div class="table-container">
                <div class="table-header">
                    <h3>📋 Danh sách phim</h3>
                    <a href="add_movie.php" class="btn btn-primary">
                        ➕ Thêm phim mới
                    </a>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>STT</th>
                            <th>Poster</th>
                            <th>Tên phim</th>
                            <th>Thể loại</th>
                            <th>Hành động</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $stt = 1; foreach($movies as $movie): ?>
                        <tr>
                            <td><?php echo $stt++; ?></td>
                            <td>
                                <?php if ($movie['anh']): ?>
                                    <img src="../img/<?php echo htmlspecialchars($movie['anh']); ?>"
                                         alt="<?php echo htmlspecialchars($movie['tenphim']); ?>"
                                         class="movie-poster">
                                <?php else: ?>
                                    <div style="width: 60px; height: 80px; background: #f0f0f0; border-radius: 8px; display: flex; align-items: center; justify-content: center; color: #999; font-size: 12px;">
                                        🎬
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="movie-title">
                                    <?php echo htmlspecialchars($movie['tenphim']); ?>
                                </div>
                            </td>
                            <td>
                                <div class="movie-categories">
                                    <?php echo $movie['theloai_names'] ?: '<span style="color: #999;">Chưa phân loại</span>'; ?>
                                </div>
                            </td>
                            <td>
                                <div class="actions">
                                    <a href="edit_movie.php?id=<?php echo $movie['id']; ?>" class="btn btn-edit">
                                        ✏️ Sửa
                                    </a>
                                    <a href="tap.php?idphim=<?php echo $movie['id']; ?>" class="btn btn-primary" style="background: linear-gradient(135deg, #ff9800, #f57c00); font-size: 12px;">
                                        📺 Tập
                                    </a>
                                    <a href="movie_manager.php?del=<?php echo $movie['id']; ?>"
                                       class="btn btn-delete"
                                       onclick="return confirm('⚠️ Bạn có chắc chắn muốn xóa phim này?\n\nHành động này sẽ xóa:\n- Phim\n- Tất cả tập phim\n- Liên kết thể loại\n\nKhông thể hoàn tác!');">
                                        🗑️ Xóa
                                    </a>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
