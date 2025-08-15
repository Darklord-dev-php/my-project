<?php
session_start();
require_once("connect.php");
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}
$email = $_SESSION['user'];
$stmt = $pdo->prepare("SELECT id FROM user WHERE Email = ?");
$stmt->execute([$email]);
$user_row = $stmt->fetch();
$user_id = $user_row ? $user_row['id'] : 0;
$msg = '';
$so_xu = null;
$slots = [0, 0];
for ($i = 0; $i < 5; $i++) {
    $slots[] = rand(100, 500);
}
shuffle($slots);
// Kiểm tra số lượt quay hôm nay
$today = date('Y-m-d');
$count_stmt = $pdo->prepare("SELECT COUNT(*) FROM lichsu_game WHERE user_id = ? AND thong_tin_game = 'Quay số may mắn' AND DATE(thoi_gian) = ?");
$count_stmt->execute([$user_id, $today]);
$count = $count_stmt->fetchColumn();
$turns_left = 2 - $count;

$spin_result = '';
$selected_slot_index = -1;

// Xử lý quay số bằng PHP
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['spin']) && $turns_left > 0) {
    // Random một slot
    $selected_slot_index = rand(0, 6);
    $so_xu = $slots[$selected_slot_index];

    // Cập nhật xu và lưu lịch sử
    $pdo->prepare("UPDATE user SET soxu = soxu + ? WHERE id = ?")->execute([$so_xu, $user_id]);
    $pdo->prepare("INSERT INTO lichsu_game (user_id, soxu, thong_tin_game, thoi_gian) VALUES (?, ?, ?, NOW())")->execute([$user_id, $so_xu, 'Quay số may mắn']);

    $turns_left--;
    $spin_result = "Bạn vừa quay được {$so_xu} xu từ vòng quay!";
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quay số may mắn</title>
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
            margin: 0;
            padding: 20px 0;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .quayso-box {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            width: 90%;
            max-width: 500px;
            margin: 40px auto;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.2);
            border: 1px solid rgba(255, 255, 255, 0.2);
            text-align: center;
        }
        h2 {
            color: #333;
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 20px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .btn {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: #fff;
            border: none;
            padding: 15px 30px;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            width: 100%;
            margin-top: 20px;
            transition: all 0.3s ease;
            box-shadow: 0 4px 15px rgba(118, 75, 162, 0.4);
        }
        .btn:hover {
            background: linear-gradient(135deg, #5a6fd8, #5a3a7a);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(118, 75, 162, 0.6);
        }
        .btn:disabled {
            background: #ccc;
            cursor: not-allowed;
            transform: none;
            box-shadow: none;
        }
        .msg {
            color: #27ae60;
            font-size: 18px;
            margin: 20px 0;
            background: rgba(39, 174, 96, 0.1);
            padding: 15px 20px;
            border-radius: 12px;
            border-left: 4px solid #27ae60;
            font-weight: 500;
        }
        .turns-info {
            font-size: 16px;
            color: #667eea;
            margin-bottom: 20px;
            background: rgba(102, 126, 234, 0.1);
            padding: 12px 20px;
            border-radius: 12px;
            border-left: 4px solid #667eea;
            font-weight: 500;
        }
        .wheel-container {
            display: flex;
            flex-direction: column;
            align-items: center;
            margin: 30px 0;
            position: relative;
        }
        .wheel-display {
            width: 300px;
            height: 300px;
            border-radius: 50%;
            border: 6px solid #667eea;
            background: #fff;
            position: relative;
            box-shadow: 0 8px 32px rgba(102, 126, 234, 0.3);
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .wheel-slot {
            position: absolute;
            width: 80px;
            height: 30px;
            background: rgba(102, 126, 234, 0.1);
            border: 2px solid #667eea;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 600;
            font-size: 14px;
            color: #667eea;
            transition: all 0.3s ease;
        }

        .wheel-slot.selected {
            background: #667eea;
            color: white;
            transform: scale(1.1);
            box-shadow: 0 4px 15px rgba(102, 126, 234, 0.5);
        }

        .wheel-slot:nth-child(1) { top: 10px; left: 50%; transform: translateX(-50%); }
        .wheel-slot:nth-child(2) { top: 30%; right: 10px; }
        .wheel-slot:nth-child(3) { bottom: 30%; right: 10px; }
        .wheel-slot:nth-child(4) { bottom: 10px; left: 50%; transform: translateX(-50%); }
        .wheel-slot:nth-child(5) { bottom: 30%; left: 10px; }
        .wheel-slot:nth-child(6) { top: 30%; left: 10px; }
        .wheel-slot:nth-child(7) { top: 50%; left: 50%; transform: translate(-50%, -50%); }
        .pointer {
            position: absolute;
            left: 50%;
            top: -25px;
            transform: translateX(-50%);
            width: 0; height: 0;
            border-left: 15px solid transparent;
            border-right: 15px solid transparent;
            border-top: 30px solid #ff9800;
            border-bottom: none;
            z-index: 10;
            filter: drop-shadow(0 2px 4px rgba(0,0,0,0.2));
        }
        .wheel-label {
            position: absolute;
            width: 60px;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%) rotate(var(--angle));
            transform-origin: 50% 130px;
            font-size: 14px;
            font-weight: 600;
            color: #333;
            pointer-events: none;
            text-shadow: 1px 1px 2px rgba(255,255,255,0.8);
        }
        .center-xu {
            position: absolute;
            left: 50%;
            top: 50%;
            transform: translate(-50%, -50%);
            z-index: 2;
            font-size: 32px;
            font-weight: bold;
            color: #fff;
            background: linear-gradient(135deg, #667eea, #764ba2);
            border-radius: 50%;
            width: 100px;
            height: 100px;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 20px rgba(102, 126, 234, 0.4);
            border: 3px solid #fff;
            transition: all 0.3s ease;
            pointer-events: none;
            user-select: none;
        }
        .back-btn {
            display: inline-block;
            margin-top: 30px;
            padding: 12px 24px;
            background: linear-gradient(135deg, #4caf50, #45a049);
            color: #fff;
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
    </style>
</head>
<body>
    <div class="quayso-box">
        <h2>🎯 Vòng quay may mắn</h2>
        <div class="turns-info">
            🎮 Số lượt còn lại hôm nay: <span><?= $turns_left ?></span>/2
        </div>
        <div class="wheel-container">
            <div class="pointer"></div>
            <div class="wheel-display">
                <?php for ($i = 0; $i < 7; $i++): ?>
                    <div class="wheel-slot <?= $selected_slot_index === $i ? 'selected' : '' ?>">
                        <?= $slots[$i] ?> xu
                    </div>
                <?php endfor; ?>
                <div class="center-xu">
                    <?= $selected_slot_index >= 0 ? $slots[$selected_slot_index] . ' xu' : '💰' ?>
                </div>
            </div>
        </div>
        <form method="post" style="display: inline;">
            <button type="submit" name="spin" class="btn" <?= $turns_left <= 0 ? 'disabled' : '' ?>>🎯 Quay số may mắn</button>
        </form>
        <?php if (isset($spin_result)): ?>
            <div class="msg">✅ <?= $spin_result ?></div>
        <?php endif; ?>
        <a href="games.php" class="back-btn">🎮 Quay lại mini game</a>
    </div>




</body>
</html>
