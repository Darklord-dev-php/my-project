<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}
require_once "connect.php";
// Lấy số xu hiện tại của user
$user = $_SESSION['user'];
$stmt = $pdo->prepare("SELECT soxu FROM user WHERE Email = ?");
$stmt->execute([$user]);
$row = $stmt->fetch();
$soxu = $row ? (int)$row['soxu'] : 0;
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xem Phim HHTQ</title>
    <link rel="stylesheet" href="css/style.css">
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
            color: #fff;
        }

        /* Navigation */
        nav {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            padding: 20px 0;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border-bottom: 1px solid rgba(255, 255, 255, 0.2);
            text-align: center;
        }

        nav a {
            color: #333;
            text-decoration: none;
            margin: 0 25px;
            font-weight: 600;
            transition: all 0.3s ease;
            padding: 12px 24px;
            border-radius: 10px;
            display: inline-block;
        }

        nav a:hover {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }

        /* Header Section */
        .header-section {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 15px;
            padding: 10px;
            text-align: center;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin: 15px;
        }

        .site-title {
            font-size: 24px;
            font-weight: 700;
            color: #333;
            margin-bottom: 10px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .site-subtitle {
            color: #666;
            font-size: 14px;
            margin-bottom: 20px;
        }

        .user-info {
            display: flex;
            justify-content: center;
            gap: 20px;
            flex-wrap: wrap;
        }

        .info-card {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            color: #333;
            padding: 12px 20px;
            border-radius: 10px;
            font-weight: 600;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            font-size: 14px;
        }

        .info-card.coins {
            background: linear-gradient(135deg, #ffc107, #ff9800);
            color: white;
        }

        .info-card.user {
            background: linear-gradient(135deg, #4caf50, #45a049);
            color: white;
        }

        .info-card:hover {
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
        }

        /* Search & Title Combined */
        .search-title-container {
            margin: 20px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 12px;
            padding: 20px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .combined-title {
            font-size: 18px;
            font-weight: 700;
            color: #333;
            margin-bottom: 15px;
            text-align: center;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .search-form {
            display: flex;
            gap: 10px;
            max-width: 400px;
            margin: 0 auto;
        }

        .search-input {
            flex: 1;
            padding: 10px 14px;
            border: 2px solid rgba(102, 126, 234, 0.2);
            border-radius: 8px;
            font-size: 14px;
            outline: none;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.8);
            cursor: pointer;
        }

        .search-input:focus {
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            background: white;
        }

        .search-input::placeholder {
            color: #999;
        }

        .search-btn {
            padding: 10px 16px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border: none;
            border-radius: 8px;
            font-size: 13px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            white-space: nowrap;
        }

        .search-btn:hover {
            background: linear-gradient(135deg, #5a6fd8, #5a3a7a);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }

        /* Movie Grid */
        .movies-container {
            margin: 20px;
        }

        .movie-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 20px;
            padding: 25px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .movie-card {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 12px;
            overflow: hidden;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            position: relative;
            max-width: 250px;
            margin: 0 auto;
        }

        .movie-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, rgba(102, 126, 234, 0.1), rgba(118, 75, 162, 0.1));
            transition: all 0.5s ease;
            z-index: 1;
        }

        .movie-card:hover::before {
            left: 0;
        }

        .movie-card:hover {
            transform: translateY(-8px);
            box-shadow: 0 15px 40px rgba(102, 126, 234, 0.3);
            border-color: rgba(102, 126, 234, 0.3);
        }

        .movie-poster {
            width: 100%;
            height: 240px;
            object-fit: cover;
            transition: all 0.3s ease;
        }

        .movie-card:hover .movie-poster {
            transform: scale(1.05);
        }

        .movie-info {
            padding: 15px;
            position: relative;
            z-index: 2;
        }

        .movie-title {
            font-size: 16px;
            font-weight: 700;
            color: #333;
            margin-bottom: 8px;
            text-decoration: none;
            transition: all 0.3s ease;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }

        .movie-title:hover {
            color: #667eea;
        }

        .movie-genre {
            font-size: 14px;
            color: #666;
            background: rgba(102, 126, 234, 0.1);
            padding: 5px 12px;
            border-radius: 20px;
            display: inline-block;
            text-decoration: none;
            transition: all 0.3s ease;
        }

        .movie-genre:hover {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
        }

        /* Responsive */
        @media (max-width: 768px) {
            .header-section,
            .movies-container,
            .search-title-container {
                margin: 15px;
                padding: 15px;
            }

            .site-title {
                font-size: 20px;
            }

            .user-info {
                flex-direction: column;
                align-items: center;
                gap: 15px;
            }

            .search-form {
                flex-direction: column;
                gap: 10px;
            }

            .search-btn {
                padding: 10px 16px;
            }

            .movie-grid {
                grid-template-columns: repeat(auto-fill, minmax(160px, 1fr));
                gap: 15px;
                padding: 15px;
            }

            nav a {
                margin: 0 8px;
                padding: 6px 12px;
                font-size: 13px;
            }
        }

        @media (max-width: 480px) {
            .movie-grid {
                grid-template-columns: 1fr;
            }

            .header-section {
                padding: 25px;
            }
        }
    </style>


    </style>
</head>
<body>
    <!-- Navigation -->
    <nav>
        <a href="index.php">🏠 Trang Chủ</a>
        <a href="theloai.php">🏷️ Thể Loại</a>
        <a href="games.php">🎮 Chơi Game</a>
        <a href="history.php">📚 Lịch Sử</a>
        <?php if(isset($_SESSION['phanquyen']) && $_SESSION['phanquyen'] == 1): ?>
            <a href="admin/index.php">⚙️ Admin</a>
        <?php endif; ?>
        <a href="logout.php" style="color: #d32f2f;">🚪 Đăng Xuất</a>
    </nav>

    <!-- Header Section -->
    <div class="header-section">
        <h1 class="site-title">🎬 Xem Phim HHTQ</h1>
        <p class="site-subtitle">Thưởng thức những bộ phim hay nhất với chất lượng cao</p>

        <div class="user-info">
            <div class="info-card user">
                👤 Xin chào, <strong><?php echo htmlspecialchars($_SESSION['user']); ?></strong>
            </div>
            <div class="info-card coins">
                💰 Xu hiện có: <strong><?php echo number_format($soxu); ?></strong>
            </div>
        </div>
    </div>

    <!-- Combined Search & Title Section -->
    <div class="search-title-container">
        <h2 class="combined-title">🎬 Danh sách phim</h2>
        <form method="GET" action="search.php" class="search-form">
            <input
                type="text"
                name="q"
                class="search-input"
                placeholder="🔍 Tìm kiếm phim..."
                readonly
                onclick="window.location.href='search.php'"
            >
            <button type="button" class="search-btn" onclick="window.location.href='search.php'">
                Tìm kiếm
            </button>
        </form>
    </div>

    <div class="movies-container">
        <!-- Movie Grid -->
        <div class="movie-grid">
            <?php
            // Lấy danh sách phim từ CSDL
            $sql = "SELECT * FROM phim ORDER BY id DESC";
            $stmt = $pdo->prepare($sql);
            $stmt->execute();
            $phims = $stmt->fetchAll();
            // Lấy thể loại cho tất cả phim (1 lần)
            $phim_ids = array_column($phims, 'id');
            $theloai_map = [];
            if ($phim_ids) {
                $in = str_repeat('?,', count($phim_ids) - 1) . '?';
                $sql2 = "SELECT pt.phim_id, tl.ten_theloai FROM phim_theloai pt JOIN theloai tl ON pt.theloai_id = tl.id WHERE pt.phim_id IN ($in)";
                $stmt2 = $pdo->prepare($sql2);
                $stmt2->execute($phim_ids);
                foreach($stmt2->fetchAll() as $row) {
                    $theloai_map[$row['phim_id']][] = $row['ten_theloai'];
                }
            }
            foreach ($phims as $phim) {
                $img = !empty($phim['anh']) && file_exists('img/'.$phim['anh']) ? 'img/'.$phim['anh'] : 'img/default.jpg';
                $movie_name = $phim['tenphim'];
                $theloais = $theloai_map[$phim['id']] ?? [];
                ?>
                <div class="movie-card">
                    <a href="detail.php?id=<?= $phim['id'] ?>">
                        <img src="<?= $img ?>" alt="<?= htmlspecialchars($movie_name) ?>" class="movie-poster">
                    </a>
                    <div class="movie-info">
                        <a href="detail.php?id=<?= $phim['id'] ?>" class="movie-title">
                            <?= htmlspecialchars($movie_name) ?>
                        </a>
                        <?php if ($theloais): ?>
                            <div class="movie-genre">
                                🏷️ <?= htmlspecialchars(implode(', ', $theloais)) ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
                <?php
            }
            ?>
        </div>
    </div>
</div>

</body>
</html>
