<?php
// Trang liệt kê phim theo thể loại
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}
require_once("connect.php");
$idtheloai = isset($_GET['idtheloai']) ? (int)$_GET['idtheloai'] : 0;
// Lấy tên thể loại
$stmt = $pdo->prepare("SELECT ten_theloai FROM theloai WHERE id = ?");
$stmt->execute([$idtheloai]);
$ten_tl = $stmt->fetchColumn();
if(!$ten_tl) die('Không tìm thấy thể loại!');
// Lấy danh sách phim thuộc thể loại này (chuẩn hóa many-to-many)
$stmt = $pdo->prepare("SELECT p.* FROM phim p INNER JOIN phim_theloai pt ON p.id = pt.phim_id WHERE pt.theloai_id = ?");
$stmt->execute([$idtheloai]);
$phims = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Phim thể loại: <?php echo htmlspecialchars($ten_tl); ?></title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .movie-list { display: flex; flex-wrap: wrap; gap: 32px; justify-content: center; margin: 40px auto; max-width: 1200px; }
        .movie-card { background: #fff; border-radius: 10px; box-shadow: 0 2px 16px rgba(0,0,0,0.10); width: 200px; overflow: hidden; text-align: center; }
        .movie-card img { width: 100%; height: 280px; object-fit: cover; }
        .movie-card .title { font-size: 18px; font-weight: bold; margin: 12px 0; color: #1976d2; }
        .movie-card a { text-decoration: none !important; color: inherit; }
    </style>
</head>
<body>
    <h2 style="text-align:center; margin-top:30px;">Phim thể loại: <?php echo htmlspecialchars($ten_tl); ?></h2>
    <div class="movie-list">
        <?php foreach($phims as $phim):
            $img = !empty($phim['anh']) && file_exists('img/'.$phim['anh']) ? 'img/'.$phim['anh'] : 'img/default.jpg';
        ?>
        <div class="movie-card">
            <a href="detail.php?id=<?php echo $phim['id']; ?>">
                <img src="<?php echo $img; ?>" alt="<?php echo htmlspecialchars($phim['tenphim']); ?>">
                <div class="title"><?php echo htmlspecialchars($phim['tenphim']); ?></div>
            </a>
        </div>
        <?php endforeach; ?>
        <?php if(empty($phims)): ?>
            <div style="width:100%;text-align:center;color:#d32f2f;font-size:20px;">Chưa có phim nào thuộc thể loại này.</div>
        <?php endif; ?>
    </div>
    <div style="text-align:center; margin:30px;">
        <a href="theloai.php" style="color:#1976d2;">🏷️ ← Về danh sách thể loại</a> |
        <a href="index.php" style="color:#1976d2;">🏠 Trang chủ</a>
    </div>
</body>
</html>
