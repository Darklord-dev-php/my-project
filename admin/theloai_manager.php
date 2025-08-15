<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['phanquyen'] != 1) {
    header("Location: ../login.php");
    exit();
}
require_once("../connect.php");
$error = '';
$msg = '';

// Thêm thể loại
if(isset($_POST['add'])){
    $ten_theloai = trim($_POST['ten_theloai']);
    if($ten_theloai == ''){
        $error = 'Tên thể loại không được để trống!';
    } else {
        $stmt = $pdo->prepare("INSERT INTO theloai (ten_theloai) VALUES (?)");
        if($stmt->execute([$ten_theloai])){
            $msg = 'Đã thêm thể loại mới!';
        } else {
            $error = 'Thêm thể loại thất bại!';
        }
    }
}

// Xóa thể loại
if(isset($_GET['delete'])){
    $id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM theloai WHERE id = ?")->execute([$id]);
    $msg = 'Đã xóa thể loại!';
}

// Lấy danh sách thể loại
$theloaiList = $pdo->query("SELECT * FROM theloai ORDER BY ten_theloai ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🏷️ Quản lý thể loại - Admin</title>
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

        .category-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .add-form {
            background: rgba(102, 126, 234, 0.1);
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            border: 1px solid rgba(102, 126, 234, 0.2);
        }

        .add-form h3 {
            color: #333;
            margin-bottom: 20px;
            font-size: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 600;
        }

        .form-group input {
            width: 100%;
            padding: 12px 15px;
            border: 2px solid #e1e5e9;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
        }

        .form-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }

        .btn {
            background: linear-gradient(135deg, #4caf50, #45a049);
            color: white;
            padding: 12px 24px;
            border: none;
            border-radius: 10px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(76, 175, 80, 0.3);
        }

        .btn.delete {
            background: linear-gradient(135deg, #f44336, #d32f2f);
        }

        .btn.delete:hover {
            box-shadow: 0 8px 25px rgba(244, 67, 54, 0.3);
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
                <h2>🏷️ Admin Panel</h2>
                <p>Xem Phim HHTQ</p>
            </div>

            <ul class="sidebar-menu">
                <li><a href="index.php"><span class="icon">📊</span>Dashboard</a></li>
                <li><a href="user_list.php"><span class="icon">👥</span>Quản lý người dùng</a></li>
                <li><a href="movie_manager.php"><span class="icon">🎬</span>Quản lý phim</a></li>
                <li><a href="theloai_manager.php" class="active"><span class="icon">🏷️</span>Quản lý thể loại</a></li>
            </ul>

            <a href="../logout.php" class="logout-btn">
                🚪 Đăng xuất
            </a>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <div class="content-header">
                <h1>🏷️ Quản lý thể loại</h1>
                <p>Thêm, sửa, xóa các thể loại phim</p>
            </div>

            <div class="category-container">
                <?php if($msg): ?>
                    <div class="message"><?= $msg ?></div>
                <?php endif; ?>

                <?php if($error): ?>
                    <div class="error"><?= $error ?></div>
                <?php endif; ?>

                <div class="add-form">
                    <h3>➕ Thêm thể loại mới</h3>
                    <form method="post">
                        <div class="form-group">
                            <label for="ten_theloai">Tên thể loại:</label>
                            <input type="text" name="ten_theloai" id="ten_theloai" placeholder="Nhập tên thể loại..." required>
                        </div>
                        <button type="submit" name="add" class="btn">➕ Thêm thể loại</button>
                    </form>
                </div>

                <table>
                    <tr>
                        <th>STT</th>
                        <th>Tên thể loại</th>
                        <th>Hành động</th>
                    </tr>
                    <?php $stt = 1; foreach($theloaiList as $tl): ?>
                    <tr>
                        <td><?php echo $stt++; ?></td>
                        <td><?php echo htmlspecialchars($tl['ten_theloai']); ?></td>
                        <td>
                            <a href="?delete=<?php echo $tl['id']; ?>" class="btn delete" onclick="return confirm('Bạn có chắc chắn muốn xóa thể loại này?');">🗑️ Xóa</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </table>
            </div>
        </div>
    </div>
</body>
</html>
