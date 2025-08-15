<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}
require_once("connect.php");
$q = isset($_GET['q']) ? trim($_GET['q']) : '';
$phims = [];
$theloai_map = [];
if ($q !== '') {
    $stmt = $pdo->prepare("SELECT DISTINCT phim.* FROM phim WHERE phim.tenphim LIKE ? COLLATE utf8mb4_unicode_ci ORDER BY phim.id DESC");
    $stmt->execute(['%' . $q . '%']);
    $phims = $stmt->fetchAll();

    // Lấy thể loại cho các phim tìm được
    if (!empty($phims)) {
        $phim_ids = array_column($phims, 'id');
        $placeholders = str_repeat('?,', count($phim_ids) - 1) . '?';
        $stmt = $pdo->prepare("SELECT pt.phim_id, tl.ten_theloai FROM phim_theloai pt JOIN theloai tl ON pt.theloai_id = tl.id WHERE pt.phim_id IN ($placeholders)");
        $stmt->execute($phim_ids);
        $theloai_results = $stmt->fetchAll();

        foreach ($theloai_results as $tl) {
            if (!isset($theloai_map[$tl['phim_id']])) {
                $theloai_map[$tl['phim_id']] = [];
            }
            $theloai_map[$tl['phim_id']][] = $tl['ten_theloai'];
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tìm kiếm phim | Xem Phim HHTQ</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            margin: 0;
            padding: 20px 0;
        }

        .search-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            width: 90%;
            max-width: 600px;
            margin: 40px auto 30px auto;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.2);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        h1 {
            text-align: center;
            color: #333;
            font-size: 28px;
            font-weight: 700;
            margin-bottom: 30px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .search-box {
            display: flex;
            gap: 15px;
            margin-bottom: 25px;
        }

        .search-box input[type="text"] {
            flex: 1;
            padding: 15px 20px;
            border-radius: 12px;
            border: 2px solid rgba(102, 126, 234, 0.2);
            font-size: 16px;
            background: rgba(255, 255, 255, 0.9);
            transition: all 0.3s ease;
            font-family: inherit;
        }

        .search-box input[type="text"]:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            background: #fff;
        }

        .search-box button {
            padding: 15px 25px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: #fff;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(118, 75, 162, 0.4);
        }

        .search-box button:hover {
            background: linear-gradient(135deg, #5a6fd8, #5a3a7a);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(118, 75, 162, 0.6);
        }

        .back-btn {
            display: inline-block;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #4caf50, #45a049);
            color: #fff;
            padding: 12px 24px;
            border-radius: 12px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(76, 175, 80, 0.4);
        }

        .back-btn:hover {
            background: linear-gradient(135deg, #45a049, #388e3c);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(76, 175, 80, 0.6);
        }

        .movie-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 30px;
            margin: 40px auto 0 auto;
            max-width: 1200px;
            padding: 0 20px;
        }

        .movie-card {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 15px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.15);
            overflow: hidden;
            text-align: center;
            transition: all 0.3s ease;
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .movie-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 12px 40px rgba(0,0,0,0.25);
        }

        .movie-card .cover-box {
            width: 100%;
            height: 280px;
            overflow: hidden;
            position: relative;
        }

        .movie-card img {
            width: 100%;
            height: 100%;
            object-fit: cover;
            display: block;
            transition: transform 0.3s ease;
        }

        .movie-card:hover img {
            transform: scale(1.05);
        }

        .movie-card .info {
            padding: 20px 15px;
            background: rgba(255, 255, 255, 0.9);
        }

        .movie-card .title {
            font-size: 16px;
            font-weight: 600;
            color: #333;
            margin-bottom: 8px;
            text-decoration: none;
            display: block;
            line-height: 1.4;
        }

        .movie-card .theloai {
            font-size: 14px;
            color: #667eea;
            font-weight: 500;
            text-decoration: none;
        }

        .no-results {
            text-align: center;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            padding: 40px;
            border-radius: 20px;
            margin: 40px auto;
            max-width: 500px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.15);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .no-results h3 {
            color: #f44336;
            font-size: 24px;
            margin-bottom: 15px;
        }

        .no-results p {
            color: #666;
            font-size: 16px;
            margin: 0;
        }

        @media (max-width: 768px) {
            .search-container {
                margin: 20px auto;
                padding: 30px 20px;
            }

            .search-box {
                flex-direction: column;
                gap: 15px;
            }

            .movie-list {
                grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
                gap: 20px;
                padding: 0 15px;
            }

            .movie-card .cover-box {
                height: 240px;
            }
        }
    </style>
</head>
<body>
    <div class="search-container">
        <a href="index.php" class="back-btn">🏠 Quay lại trang chủ</a>
        <h1>🔍 Tìm kiếm phim</h1>
        <form class="search-box" method="get" action="search.php">
            <input type="text" name="q" placeholder="🎬 Nhập tên phim để tìm kiếm..." autofocus value="<?php echo isset($_GET['q']) ? htmlspecialchars($_GET['q']) : ''; ?>">
            <button type="submit">🔍 Tìm kiếm</button>
        </form>
        <?php if($q !== ''): ?>
            <div style="text-align: center; color: #666; font-size: 16px; margin-top: 15px;">
                📝 Kết quả tìm kiếm cho: "<strong style="color: #667eea;"><?php echo htmlspecialchars($q); ?></strong>"
            </div>
        <?php endif; ?>
    </div>
    <?php if($q !== ''): ?>
        <?php if(count($phims) > 0): ?>
            <div class="movie-list">
                <?php foreach ($phims as $phim):
                    $img = !empty($phim['anh']) && file_exists('img/'.$phim['anh']) ? 'img/'.$phim['anh'] : 'img/default.jpg';
                    $movie_name = $phim['tenphim'];
                ?>
                <div class="movie-card">
                    <a href="detail.php?id=<?php echo $phim['id']; ?>" style="text-decoration: none;">
                        <div class="cover-box">
                            <img src="<?php echo $img; ?>" alt="<?php echo htmlspecialchars($movie_name); ?>">
                        </div>
                        <div class="info">
                            <div class="title"><?php echo htmlspecialchars($movie_name); ?></div>
                            <?php
                            $theloais = $theloai_map[$phim['id']] ?? [];
                            if (!empty($theloais)): ?>
                                <div class="theloai">🏷️ <?php echo htmlspecialchars(implode(', ', $theloais)); ?></div>
                            <?php endif; ?>
                        </div>
                    </a>
                </div>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="no-results">
                <h3>😔 Không tìm thấy kết quả</h3>
                <p>Không có phim nào phù hợp với từ khóa "<strong><?php echo htmlspecialchars($q); ?></strong>"</p>
                <p style="margin-top: 15px; color: #999;">💡 Thử tìm kiếm với từ khóa khác hoặc kiểm tra lại chính tả</p>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</body>
</html>
