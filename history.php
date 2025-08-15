<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

require_once("connect.php");

// Lấy user_id từ session
if (is_array($_SESSION['user'])) {
    $user_id = $_SESSION['user']['id'];
} else {
    // Nếu session lưu email, lấy id từ database
    $stmt = $pdo->prepare("SELECT id FROM user WHERE email = ?");
    $stmt->execute([$_SESSION['user']]);
    $user_row = $stmt->fetch();
    $user_id = $user_row ? $user_row['id'] : 0;
}

// Lấy thông tin user
$stmt = $pdo->prepare("SELECT * FROM user WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch();

// Xác định loại lịch sử cần hiển thị
$type = isset($_GET['type']) ? $_GET['type'] : 'phim';

$history = [];
$page_title = '';

if ($type === 'xu') {
    // Lịch sử nhận xu từ bảng lichsu_game
    $page_title = '💰 Lịch sử nhận xu';
    try {
        $xu_history_sql = "SELECT
            lg.soxu,
            lg.thong_tin_game,
            lg.thoi_gian
        FROM lichsu_game lg
        WHERE lg.user_id = ?
        ORDER BY lg.thoi_gian DESC
        LIMIT 20";

        $stmt = $pdo->prepare($xu_history_sql);
        $stmt->execute([$user_id]);
        $history = $stmt->fetchAll();
    } catch (PDOException $e) {
        // Nếu bảng không tồn tại, tạo bảng
        if (strpos($e->getMessage(), "doesn't exist") !== false) {
            $create_table_sql = "CREATE TABLE lichsu_game (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                soxu INT NOT NULL,
                thong_tin_game VARCHAR(255) NOT NULL,
                thoi_gian DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

            $pdo->exec($create_table_sql);

            // Thêm dữ liệu mẫu
            $stmt = $pdo->prepare("INSERT INTO lichsu_game (user_id, soxu, thong_tin_game) VALUES (?, ?, ?)");
            $stmt->execute([1, 100, 'Quay số may mắn']);
            $stmt->execute([1, 50, 'Game 2D']);
            $stmt->execute([1, 200, 'Quay số may mắn']);

            // Thử lại truy vấn
            $stmt = $pdo->prepare($xu_history_sql);
            $stmt->execute([$user_id]);
            $history = $stmt->fetchAll();
        } else {
            $history = [];
        }
    }
} else {
    // Lịch sử xem phim (mặc định)
    $page_title = '📺 Lịch sử xem phim';
    try {
        $history_sql = "SELECT
            lsx.thoi_gian,
            p.id as phim_id,
            p.tenphim,
            p.anh,
            t.id as tap_id,
            t.ten_tap,
            GROUP_CONCAT(DISTINCT tl.ten_theloai SEPARATOR ', ') as theloai_names
        FROM lich_su_xem lsx
        JOIN phim p ON lsx.phim_id = p.id
        JOIN tap t ON lsx.tap_id = t.id
        LEFT JOIN phim_theloai pt ON p.id = pt.phim_id
        LEFT JOIN theloai tl ON pt.theloai_id = tl.id
        WHERE lsx.user_id = ?
        GROUP BY lsx.id, lsx.thoi_gian, p.id, p.tenphim, p.anh, t.id, t.ten_tap
        ORDER BY lsx.thoi_gian DESC
        LIMIT 10";

        $stmt = $pdo->prepare($history_sql);
        $stmt->execute([$user_id]);
        $history = $stmt->fetchAll();
    } catch (PDOException $e) {
        // Nếu bảng không tồn tại, tạo bảng
        if (strpos($e->getMessage(), "doesn't exist") !== false) {
            $create_table_sql = "CREATE TABLE lich_su_xem (
                id INT AUTO_INCREMENT PRIMARY KEY,
                user_id INT NOT NULL,
                phim_id INT NOT NULL,
                tap_id INT NOT NULL,
                thoi_gian DATETIME DEFAULT CURRENT_TIMESTAMP,
                FOREIGN KEY (user_id) REFERENCES user(id) ON DELETE CASCADE,
                FOREIGN KEY (phim_id) REFERENCES phim(id) ON DELETE CASCADE,
                FOREIGN KEY (tap_id) REFERENCES tap(id) ON DELETE CASCADE,
                UNIQUE KEY unique_user_tap (user_id, tap_id)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

            $pdo->exec($create_table_sql);

            // Thử lại truy vấn
            $stmt = $pdo->prepare($history_sql);
            $stmt->execute([$user_id]);
            $history = $stmt->fetchAll();
        } else {
            $history = [];
        }
    }
}
?>

<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>📚 Lịch sử - Xem Phim HHTQ</title>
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



        .container {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 300px 1fr;
            gap: 30px;
            padding: 0 20px 30px;
            min-height: calc(100vh - 120px);
        }

        .sidebar {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            height: fit-content;
            position: sticky;
            top: 20px;
        }

        .sidebar h3 {
            color: #333;
            margin-bottom: 20px;
            font-size: 20px;
            text-align: center;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .nav-menu {
            list-style: none;
            padding: 0;
        }

        .nav-menu li {
            margin-bottom: 10px;
        }

        .nav-menu a {
            display: flex;
            align-items: center;
            padding: 15px 20px;
            color: #555;
            text-decoration: none;
            border-radius: 12px;
            transition: all 0.3s ease;
            font-weight: 500;
        }

        .nav-menu a:hover,
        .nav-menu a.active {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            transform: translateX(5px);
        }



        .nav-menu a .icon {
            margin-right: 12px;
            font-size: 18px;
            width: 20px;
            text-align: center;
        }

        .main-content {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
        }

        .main-content h2 {
            color: #333;
            margin-bottom: 25px;
            font-size: 24px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .history-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 20px;
        }

        .history-item {
            background: rgba(255, 255, 255, 0.8);
            border-radius: 15px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border: 2px solid transparent;
        }

        .history-item:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
            border-color: #667eea;
        }

        .movie-poster {
            width: 100%;
            height: 150px;
            object-fit: cover;
            border-radius: 10px;
            margin-bottom: 15px;
        }

        .movie-title {
            font-size: 16px;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            line-height: 1.3;
        }

        .movie-info {
            font-size: 14px;
            color: #666;
            margin-bottom: 5px;
        }

        .watch-time {
            font-size: 12px;
            color: #999;
            margin-bottom: 15px;
        }

        .watch-again-btn {
            display: inline-block;
            padding: 8px 16px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            text-decoration: none;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .watch-again-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        .empty-state {
            text-align: center;
            padding: 60px 20px;
            color: #666;
        }

        .empty-state .icon {
            font-size: 64px;
            margin-bottom: 20px;
            opacity: 0.5;
        }

        .empty-state h3 {
            font-size: 20px;
            margin-bottom: 10px;
            color: #333;
        }

        .empty-state p {
            font-size: 16px;
            margin-bottom: 20px;
        }

        .empty-state a {
            display: inline-block;
            padding: 12px 24px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            text-decoration: none;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .empty-state a:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.4);
        }

        .xu-history-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 15px;
        }

        .xu-history-item {
            background: rgba(255, 255, 255, 0.8);
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 4px 15px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            border-left: 4px solid #4caf50;
        }

        .xu-history-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 6px 20px rgba(76, 175, 80, 0.3);
        }

        .xu-amount {
            font-size: 20px;
            font-weight: 700;
            color: #4caf50;
            margin-bottom: 8px;
        }

        .xu-source {
            font-size: 16px;
            color: #333;
            margin-bottom: 8px;
            font-weight: 500;
        }

        .xu-time {
            font-size: 14px;
            color: #666;
        }

        @media (max-width: 768px) {
            .container {
                grid-template-columns: 1fr;
                gap: 20px;
                padding: 0 15px 20px;
            }
            
            .sidebar {
                position: relative;
                top: 0;
            }
            
            .history-grid {
                grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
                gap: 15px;
            }

            .xu-history-grid {
                grid-template-columns: 1fr;
                gap: 12px;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Sidebar Menu -->
        <div class="sidebar">
            <h3>📚 Lựa chọn</h3>
            <ul class="nav-menu">
                <li><a href="index.php"><span class="icon">🏠</span>Trang chủ</a></li>
                <li><a href="?type=xu" <?= $type === 'xu' ? 'class="active"' : '' ?>><span class="icon">💰</span>Lịch sử nhận xu</a></li>
                <li><a href="?type=phim" <?= $type === 'phim' ? 'class="active"' : '' ?>><span class="icon">📺</span>Lịch sử xem phim</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <h2><?= htmlspecialchars($page_title) ?></h2>
            
            <?php if (empty($history)): ?>
                <div class="empty-state">
                    <?php if ($type === 'xu'): ?>
                        <div class="icon">💰</div>
                        <h3>Chưa có lịch sử nhận xu</h3>
                        <p>Bạn chưa nhận xu nào. Hãy chơi game để kiếm xu!</p>
                        <a href="games.php">🎮 Chơi game ngay</a>
                    <?php else: ?>
                        <div class="icon">📺</div>
                        <h3>Chưa có lịch sử xem phim</h3>
                        <p>Bạn chưa xem phim nào. Hãy bắt đầu khám phá thế giới phim ảnh!</p>
                        <a href="index.php">🎬 Xem phim ngay</a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <?php if ($type === 'xu'): ?>
                    <!-- Hiển thị lịch sử nhận xu -->
                    <div class="xu-history-grid">
                        <?php foreach ($history as $item): ?>
                            <div class="xu-history-item">
                                <div class="xu-amount">+<?= $item['soxu'] ?> xu</div>
                                <div class="xu-source">🎮 <?= htmlspecialchars($item['thong_tin_game']) ?></div>
                                <div class="xu-time">🕒 <?= date('d/m/Y H:i', strtotime($item['thoi_gian'])) ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <!-- Hiển thị lịch sử xem phim -->
                    <div class="history-grid">
                        <?php foreach ($history as $item): ?>
                            <div class="history-item">
                                <?php
                                $poster_path = !empty($item['anh']) ? 'img/' . $item['anh'] : 'img/default-poster.jpg';
                                ?>
                                <img src="<?= htmlspecialchars($poster_path) ?>" alt="<?= htmlspecialchars($item['tenphim']) ?>" class="movie-poster">

                                <div class="movie-title"><?= htmlspecialchars($item['tenphim']) ?></div>
                                <div class="movie-info">📺 <?= htmlspecialchars($item['ten_tap']) ?></div>
                                <?php if ($item['theloai_names']): ?>
                                    <div class="movie-info">🏷️ <?= htmlspecialchars($item['theloai_names']) ?></div>
                                <?php endif; ?>
                                <div class="watch-time">🕒 <?= date('d/m/Y H:i', strtotime($item['thoi_gian'])) ?></div>

                                <a href="detail.php?id=<?= $item['phim_id'] ?>&tap=<?= $item['tap_id'] ?>" class="watch-again-btn">
                                    ▶️ Xem lại
                                </a>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
