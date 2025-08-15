<?php
session_start();
require_once "connect.php";
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}
// Lấy id user từ email trong session
$email = $_SESSION['user'];
$stmt = $pdo->prepare("SELECT id FROM user WHERE Email = ?");
$stmt->execute([$email]);
$user_row = $stmt->fetch();
$user_id = $user_row ? $user_row['id'] : 0;
// Danh sách trò chơi mẫu
$games = [
    ['id' => 1, 'name' => 'Quay số may mắn'],
    ['id' => 2, 'name' => 'Đoán số', 'xu' => 15],
    ['id' => 3, 'name' => 'Trắc nghiệm nhanh', 'xu' => 20],
    ['id' => 4, 'name' => 'Mini Survival (Sinh tồn 2D)', 'link' => 'game_sinhton.html'],
];
// Xử lý nhận xu khi chọn game
$msg = '';
if (isset($_GET['play']) && $_GET['play'] == 1) { // Chỉ xử lý cho Quay số may mắn
    // Vòng quay: 7 ô, 2 ô là 0 xu, 5 ô còn lại random 100-500 xu
    $slots = [0, 0];
    for ($i = 0; $i < 5; $i++) {
        $slots[] = rand(100, 500);
    }
    shuffle($slots);
    $so_xu = $slots[array_rand($slots)];
    $pdo->prepare("UPDATE user SET soxu = soxu + ? WHERE id = ?")->execute([$so_xu, $user_id]);
    $pdo->prepare("INSERT INTO lichsu_game (user_id, soxu, thong_tin_game) VALUES (?, ?, ?)")->execute([$user_id, $so_xu, 'Quay số may mắn']);
    $msg = "Bạn vừa quay được <b>" . $so_xu . " xu</b> từ trò chơi: Quay số may mắn!";
} elseif (isset($_GET['play']) && $_GET['play'] != 1) {
    $msg = "Chức năng này đang phát triển!";
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>🎮 Trò chơi kiếm xu - Xem Phim HHTQ</title>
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

        /* Back Button */
        .back-btn {
            position: fixed;
            top: 100px;
            left: 30px;
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            color: #333;
            padding: 15px 20px;
            border-radius: 15px;
            text-decoration: none;
            font-weight: 600;
            box-shadow: 0 8px 25px rgba(0, 0, 0, 0.1);
            transition: all 0.3s ease;
            z-index: 1000;
        }

        .back-btn:hover {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 12px 35px rgba(102, 126, 234, 0.3);
        }

        /* Main Container */
        .container {
            max-width: 1200px;
            margin: 40px auto;
            padding: 0 20px;
        }

        .page-header {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            margin-bottom: 40px;
        }

        .page-title {
            font-size: 36px;
            font-weight: 700;
            color: #333;
            margin-bottom: 15px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .page-subtitle {
            color: #666;
            font-size: 18px;
        }

        /* Message */
        .message {
            background: linear-gradient(135deg, #4caf50, #45a049);
            color: white;
            padding: 20px;
            border-radius: 15px;
            text-align: center;
            margin-bottom: 30px;
            box-shadow: 0 8px 25px rgba(76, 175, 80, 0.3);
            animation: slideIn 0.5s ease;
        }

        @keyframes slideIn {
            from { opacity: 0; transform: translateY(-20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        /* Games Grid */
        .games-container {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .games-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 25px;
            margin-top: 30px;
        }

        .game-card {
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            border-radius: 20px;
            padding: 30px;
            text-align: center;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            position: relative;
            overflow: hidden;
        }

        .game-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: -100%;
            width: 100%;
            height: 100%;
            background: linear-gradient(135deg, #667eea, #764ba2);
            transition: all 0.5s ease;
            z-index: -1;
        }

        .game-card:hover::before {
            left: 0;
        }

        .game-card:hover {
            color: white;
            transform: translateY(-10px);
            box-shadow: 0 20px 50px rgba(102, 126, 234, 0.3);
            border-color: rgba(255, 255, 255, 0.3);
        }

        .game-icon {
            font-size: 64px;
            margin-bottom: 20px;
            display: block;
        }

        .game-name {
            font-size: 22px;
            font-weight: 700;
            margin-bottom: 15px;
        }

        .game-reward {
            background: #ffc107;
            color: #333;
            padding: 8px 16px;
            border-radius: 20px;
            font-weight: 600;
            margin-bottom: 20px;
            display: inline-block;
        }

        .game-btn {
            background: linear-gradient(135deg, #4caf50, #45a049);
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 15px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
            font-size: 16px;
        }

        .game-btn:hover {
            background: linear-gradient(135deg, #45a049, #388e3c);
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(76, 175, 80, 0.4);
        }

        .game-btn.special {
            background: linear-gradient(135deg, #ff9800, #f57c00);
        }

        .game-btn.special:hover {
            background: linear-gradient(135deg, #f57c00, #ef6c00);
            box-shadow: 0 8px 25px rgba(255, 152, 0, 0.4);
        }

        /* Responsive */
        @media (max-width: 768px) {
            .back-btn {
                position: relative;
                top: auto;
                left: auto;
                margin: 20px;
                display: inline-block;
            }

            .container {
                margin: 20px auto;
                padding: 0 15px;
            }

            .page-header,
            .games-container {
                padding: 25px;
            }

            .page-title {
                font-size: 28px;
            }

            .games-grid {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            nav a {
                margin: 0 10px;
                padding: 8px 16px;
                font-size: 14px;
            }
        }
    </style>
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
            <h1 class="page-title">🎮 Trò chơi kiếm xu</h1>
            <p class="page-subtitle">Chơi game vui vẻ và nhận xu để xem phim miễn phí!</p>
        </div>

        <!-- Success Message -->
        <?php if($msg): ?>
            <div class="message">✅ <?= $msg ?></div>
        <?php endif; ?>

        <!-- Games Grid -->
        <div class="games-container">
            <div class="games-grid">
                <?php
                $game_icons = ['🎯', '🔢', '🧠', '🎮'];
                $game_descriptions = [
                    'Quay vòng may mắn và nhận xu ngẫu nhiên',
                    'Đoán số để thắng xu',
                    'Trả lời câu hỏi nhanh',
                    'Sinh tồn trong thế giới 2D'
                ];

                foreach($games as $index => $g):
                ?>
                    <div class="game-card">
                        <span class="game-icon"><?= $game_icons[$g['id']-1] ?></span>
                        <div class="game-name"><?= htmlspecialchars($g['name']) ?></div>

                        <?php if(isset($g['xu'])): ?>
                            <div class="game-reward">💰 Thưởng: <?= $g['xu'] ?> xu</div>
                        <?php else: ?>
                            <div class="game-reward">💰 Thưởng: 100-500 xu</div>
                        <?php endif; ?>

                        <p style="color: #666; margin-bottom: 20px; font-size: 14px;">
                            <?= $game_descriptions[$g['id']-1] ?>
                        </p>

                        <?php if(isset($g['link'])): ?>
                            <a href="<?= $g['link'] ?>" class="game-btn special" target="_blank">
                                🎮 Chơi ngay
                            </a>
                        <?php elseif($g['id'] == 1): ?>
                            <a href="quayso.php" class="game-btn">
                                🎯 Quay số may mắn
                            </a>
                        <?php else: ?>
                            <a href="games.php?play=<?= $g['id'] ?>" class="game-btn">
                                🎮 Chơi ngay
                            </a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</body>
</html>
