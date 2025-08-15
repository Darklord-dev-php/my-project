<?php
// Trang liệt kê các thể loại phim lấy từ bảng theloai
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}
require_once("connect.php");
// Lấy danh sách thể loại từ bảng theloai
$theloais = $pdo->query("SELECT * FROM theloai ORDER BY ten_theloai ASC")->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🏷️ Thể loại phim - Xem Phim HHTQ</title>
    <link rel="stylesheet" href="css/style.css">
    <link rel="stylesheet" href="css/theloai.css">



</head>
<body>
    <!-- Navigation -->
    <nav>
        <a href="index.php">🏠 Trang Chủ</a>
        <a href="theloai.php">🏷️ Thể Loại</a>
        <a href="games.php">🎮 Chơi Game</a>
        <a href="history.php">📚 Lịch Sử</a>
        <a href="logout.php" style="color: #d32f2f;">🚪 Đăng Xuất</a>
    </nav>

    <div class="container">
        <!-- Page Header -->
        <div class="page-header">
            <h1 class="page-title">🏷️ Thể loại phim</h1>
            <p class="page-subtitle">Khám phá các thể loại phim đa dạng và hấp dẫn</p>
        </div>

        <!-- Category Grid -->
        <div class="category-container">
            <div class="category-grid">
                <?php
                $category_icons = [
                    'Hành động' => '⚔️',
                    'Tình cảm' => '💕',
                    'Kinh dị' => '👻',
                    'Hài hước' => '😂',
                    'Phiêu lưu' => '🗺️',
                    'Khoa học viễn tưởng' => '🚀',
                    'Tâm lý' => '🧠',
                    'Chiến tranh' => '⚔️',
                    'Hoạt hình' => '🎨',
                    'Tài liệu' => '📚'
                ];

                foreach($theloais as $tl):
                    $icon = $category_icons[$tl['ten_theloai']] ?? '🎬';
                ?>
                    <a class="category-card" href="theloai_phim.php?idtheloai=<?= $tl['id'] ?>">
                        <span class="category-icon"><?= $icon ?></span>
                        <div class="category-name"><?= htmlspecialchars($tl['ten_theloai']) ?></div>
                        <div class="category-desc">Khám phá phim <?= htmlspecialchars($tl['ten_theloai']) ?></div>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</body>
</html>
