<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['phanquyen'] != 1) {
    header("Location: ../login.php");
    exit();
}
require_once("../connect.php");

// Xử lý xóa user
if (isset($_GET['del'])) {
    $user_id = $_GET['del'];
    try {
        $pdo->prepare("DELETE FROM user WHERE id = ?")->execute([$user_id]);
        $message = "✅ Đã xóa người dùng thành công!";
    } catch (Exception $e) {
        $error = "❌ Lỗi khi xóa người dùng: " . $e->getMessage();
    }
}

// Lấy danh sách user
$stmt = $pdo->query("SELECT id, Email, soxu FROM user ORDER BY id ASC");
$users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>👥 Quản lý người dùng - Admin</title>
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
            margin-left: 280px;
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
            margin-bottom: 30px;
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

        .user-table-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .add-btn {
            background: linear-gradient(135deg, #4caf50, #45a049);
            color: white;
            padding: 12px 24px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            margin-bottom: 20px;
            display: inline-block;
            transition: all 0.3s ease;
        }

        .add-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(76, 175, 80, 0.3);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-top: 20px;
        }

        th, td {
            padding: 15px;
            text-align: left;
            border-bottom: 1px solid #e1e5e9;
        }

        th {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            font-weight: 600;
        }

        tr:hover {
            background: rgba(102, 126, 234, 0.05);
        }

        .btn {
            background: linear-gradient(135deg, #1976d2, #1565c0);
            color: white;
            padding: 8px 16px;
            border-radius: 6px;
            text-decoration: none;
            font-size: 14px;
            margin: 0 5px;
            transition: all 0.3s ease;
        }

        .btn:hover {
            transform: translateY(-1px);
            box-shadow: 0 4px 15px rgba(25, 118, 210, 0.3);
        }

        .btn.delete {
            background: linear-gradient(135deg, #f44336, #d32f2f);
        }

        .btn.delete:hover {
            box-shadow: 0 4px 15px rgba(244, 67, 54, 0.3);
        }

        .message {
            background: rgba(76, 175, 80, 0.1);
            border: 1px solid #4caf50;
            color: #2e7d32;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        .error {
            background: rgba(244, 67, 54, 0.1);
            border: 1px solid #f44336;
            color: #c62828;
            padding: 15px;
            border-radius: 10px;
            margin-bottom: 20px;
        }

        @media (max-width: 768px) {
            .admin-layout {
                flex-direction: column;
            }

            .sidebar {
                width: 100%;
                position: relative;
                height: auto;
            }

            .main-content {
                margin-left: 0;
                padding: 20px;
            }
        }
    </style>
</head>
<body>
    <div class="admin-layout">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h2>👥 Admin Panel</h2>
                <p>Xem Phim HHTQ</p>
            </div>

            <ul class="sidebar-menu">
                <li><a href="index.php"><span class="icon">📊</span>Dashboard</a></li>
                <li><a href="user_list.php" class="active"><span class="icon">👥</span>Quản lý người dùng</a></li>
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
                <h1>👥 Quản lý người dùng</h1>
                <p>Quản lý tài khoản và thông tin người dùng</p>
            </div>

            <div class="user-table-container">
                <?php if (isset($message)): ?>
                    <div class="message"><?= $message ?></div>
                <?php endif; ?>

                <?php if (isset($error)): ?>
                    <div class="error"><?= $error ?></div>
                <?php endif; ?>

                <a href="user_add.php" class="add-btn">➕ Thêm người dùng</a>

                <table>
                    <tr>
                        <th>STT</th>
                        <th>Email</th>
                        <th>Số xu</th>
                        <th>Hành động</th>
                    </tr>
                    <?php $stt=1; foreach($users as $u): ?>
                    <tr>
                        <td><?php echo $stt++; ?></td>
                        <td><?php echo htmlspecialchars($u['Email']); ?></td>
                        <td><?php echo number_format((int)$u['soxu']); ?> xu</td>
                        <td>
                            <a href="user_edit.php?id=<?php echo $u['id']; ?>" class="btn">✏️ Sửa</a>
                            <a href="user_list.php?del=<?php echo $u['id']; ?>" class="btn delete" onclick="return confirm('Bạn có chắc chắn muốn xóa user này? Hành động này không thể hoàn tác!');">🗑️ Xóa</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
    </div>
</body>
</html>
<?php
// Xử lý xóa user
if (isset($_GET['del'])) {
    $id = (int)$_GET['del'];
    // Xóa toàn bộ lịch sử liên quan user này
    $pdo->prepare("DELETE FROM lichsu_game WHERE user_id = ?")->execute([$id]);
    $pdo->prepare("DELETE FROM user WHERE id = ?")->execute([$id]);
    header("Location: user_list.php");
    exit();
}
?>
