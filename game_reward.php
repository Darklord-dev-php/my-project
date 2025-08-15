<?php
// Nhận điểm từ game_sinhton.html và cộng xu cho user
session_start();
require_once("connect.php");
if (!isset($_SESSION['user'])) {
    echo 'Bạn cần đăng nhập!';
    exit();
}
$email = $_SESSION['user'];
$stmt = $pdo->prepare("SELECT id FROM user WHERE Email = ?");
$stmt->execute([$email]);
$user_row = $stmt->fetch();
$user_id = $user_row ? $user_row['id'] : 0;
if (!$user_id) {
    echo 'Không tìm thấy user!';
    exit();
}
$score = isset($_POST['score']) ? (int)$_POST['score'] : 0;
if ($score <= 0) {
    echo 'Điểm không hợp lệ!';
    exit();
}
// Quy đổi: mỗi 5 điểm = 1 xu, tối đa 100 xu/lượt
$xu = min(floor($score / 5), 100);
if ($xu > 0) {
    $pdo->prepare("UPDATE user SET soxu = soxu + ? WHERE id = ?")->execute([$xu, $user_id]);
    $pdo->prepare("INSERT INTO lichsu_game (user_id, soxu, thong_tin_game) VALUES (?, ?, ?)")->execute([$user_id, $xu, 'Mini Survival Game']);
    echo "Bạn nhận được $xu xu!";
} else {
    echo 'Điểm quá thấp, không nhận được xu!';
}
