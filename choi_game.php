<?php
session_start();
require_once("connect.php");
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}
$user_id = $_SESSION['user']['id'];
$so_xu = rand(5, 20); // Số xu random mỗi lần chơi game

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Cộng xu cho user
    $pdo->prepare("UPDATE users SET xu = xu + ? WHERE id = ?")->execute([$so_xu, $user_id]);
    // Lưu lịch sử
    $pdo->prepare("INSERT INTO lichsu_game (user_id, so_xu, thong_tin_game) VALUES (?, ?, ?)")
        ->execute([$user_id, $so_xu, "Chơi game nhận xu"]);
}
// Lấy số xu mới
$stmt = $pdo->prepare("SELECT xu FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$xu_moi = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Chơi game nhận xu</title>
    <style>
        body { font-family: Arial; background: #f7f7f7; }
        .game-box { background: #fff; width: 400px; margin: 40px auto; padding: 32px; border-radius: 10px; box-shadow: 0 2px 16px rgba(0,0,0,0.12); text-align: center; }
        .btn { background: #1976d2; color: #fff; border: none; padding: 12px 0; border-radius: 5px; font-size: 18px; cursor: pointer; width: 100%; margin-top: 18px; }
        .btn:hover { background: #125ea7; }
        .xu { color: #1976d2; font-size: 22px; font-weight: bold; }
    </style>
</head>
<body>
    <div class="game-box">
        <h2>Chơi game nhận xu</h2>
        <?php if ($_SERVER['REQUEST_METHOD'] === 'POST'): ?>
            <p>Bạn vừa nhận được <span class="xu"><?php echo $so_xu; ?></span> xu!</p>
        <?php endif; ?>
        <p>Tổng số xu hiện tại: <span class="xu"><?php echo $xu_moi; ?></span></p>
        <form method="post">
            <button type="submit" class="btn">Chơi lại để nhận xu mới</button>
        </form>
    </div>
</body>
</html>
