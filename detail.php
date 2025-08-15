<?php
session_start();
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit();
}

require_once("connect.php");
// Lấy id phim từ URL (dạng chuỗi, ví dụ: phim1, phim2, ...)
$id = isset($_GET['id']) ? $_GET['id'] : '';
$tap = isset($_GET['tap']) ? (int)$_GET['tap'] : 1;
if ($tap < 1) $tap = 1;
// Lấy thông tin phim từ CSDL (nếu có)
$stmt = $pdo->prepare("SELECT * FROM phim WHERE id = ?");
$stmt->execute([$id]);
$phim = $stmt->fetch();
$tenphim = $phim ? $phim['tenphim'] : 'Phim không tồn tại';
$poster = $phim ? "img/{$phim['anh']}" : '';

// Lấy danh sách tập từ CSDL
$ds_tap = [];
$tap_stmt = $pdo->prepare("SELECT * FROM tap WHERE phim_id = ? ORDER BY id ASC");
$tap_stmt->execute([$id]);
while($row = $tap_stmt->fetch()) {
    $ds_tap[] = $row;
}
// Lấy thông tin tập hiện tại
$current_tap = isset($ds_tap[$tap-1]) ? $ds_tap[$tap-1] : null;
$video = '';
if ($current_tap) {
    // Ưu tiên video_link nếu có, fallback về video_url
    if (!empty($current_tap['video_link'])) {
        $video = $current_tap['video_link'];
    } elseif (!empty($current_tap['video_url'])) {
        $video = $current_tap['video_url'];
    }
}
$xu_tap = $current_tap ? (int)$current_tap['xu'] : 0;
$user = $_SESSION['user'];
$phanquyen = isset($_SESSION['phanquyen']) ? $_SESSION['phanquyen'] : 0;
$not_enough_xu = false;
$current_user_xu = 0;

if ($current_tap && !isset($_SESSION['watched'][$id][$tap])) {
    // Lấy user_id để ghi lịch sử
    $user_id_stmt = $pdo->prepare("SELECT id FROM user WHERE Email = ?");
    $user_id_stmt->execute([$user]);
    $user_data = $user_id_stmt->fetch();
    $user_id = $user_data ? $user_data['id'] : 0;

    if ($phanquyen == 1) {
        // Admin xem không cần xu, vẫn đánh dấu đã xem
        $_SESSION['watched'][$id][$tap] = true;

        // Ghi lịch sử xem cho admin (tránh duplicate)
        if ($user_id > 0) {
            $pdo->prepare("INSERT INTO lich_su_xem (user_id, phim_id, tap_id, thoi_gian) VALUES (?, ?, ?, NOW())
                          ON DUPLICATE KEY UPDATE thoi_gian = NOW()")
                ->execute([$user_id, $id, $current_tap['id']]);
        }
    } else {
        // Lấy số xu hiện tại của user
        $user_stmt = $pdo->prepare("SELECT soxu FROM user WHERE Email = ?");
        $user_stmt->execute([$user]);
        $user_row = $user_stmt->fetch();
        $current_user_xu = $user_row ? (int)$user_row['soxu'] : 0;

        if ($current_user_xu >= $xu_tap) {
            // Trừ xu và đánh dấu đã xem
            $pdo->prepare("UPDATE user SET soxu = soxu - ? WHERE Email = ?")->execute([$xu_tap, $user]);
            $_SESSION['watched'][$id][$tap] = true;

            // Ghi lịch sử xem (tránh duplicate)
            if ($user_id > 0) {
                $pdo->prepare("INSERT INTO lich_su_xem (user_id, phim_id, tap_id, thoi_gian) VALUES (?, ?, ?, NOW())
                              ON DUPLICATE KEY UPDATE thoi_gian = NOW()")
                    ->execute([$user_id, $id, $current_tap['id']]);
            }
        } else if ($xu_tap > 0) {
            // Không đủ xu, đặt flag để hiển thị thông báo
            $not_enough_xu = true;
            $video = ''; // Không cho xem video
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title><?php echo htmlspecialchars($tenphim); ?> - Tập <?php echo $tap; ?></title>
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

        /* Main Container */
        .detail-container {
            max-width: 1400px;
            margin: 40px auto;
            padding: 0 20px;
            display: grid;
            grid-template-columns: 1fr 350px;
            gap: 30px;
        }

        /* Video Section */
        .video-box {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }

        .movie-header {
            margin-bottom: 30px;
            text-align: center;
        }

        .movie-title {
            font-size: 32px;
            font-weight: 700;
            color: #333;
            margin-bottom: 10px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .episode-title {
            font-size: 20px;
            color: #666;
            font-weight: 500;
        }

        .video-container {
            position: relative;
            background: #000;
            border-radius: 15px;
            overflow: hidden;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.3);
            margin-bottom: 30px;
            transition: all 0.3s ease;
        }

        .video-container:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 50px rgba(0, 0, 0, 0.4);
        }

        .video-container video,
        .video-container iframe {
            width: 100%;
            height: auto;
            min-height: 500px;
            display: block;
        }

        .xu-info {
            background: linear-gradient(135deg, #ffc107, #ff9800);
            color: #333;
            padding: 15px 25px;
            border-radius: 15px;
            text-align: center;
            font-weight: 600;
            margin-bottom: 20px;
            box-shadow: 0 4px 15px rgba(255, 193, 7, 0.3);
        }

        .error-message {
            background: linear-gradient(135deg, #f44336, #d32f2f);
            color: white;
            padding: 25px;
            border-radius: 15px;
            text-align: center;
            margin-bottom: 20px;
            box-shadow: 0 8px 25px rgba(244, 67, 54, 0.3);
        }

        .error-message h3 {
            margin-bottom: 15px;
            font-size: 20px;
        }

        .error-actions {
            display: flex;
            gap: 15px;
            justify-content: center;
            flex-wrap: wrap;
            margin-top: 20px;
        }

        .error-actions a {
            background: rgba(255, 255, 255, 0.2);
            color: white;
            padding: 12px 24px;
            border-radius: 10px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
        }

        .error-actions a:hover {
            background: rgba(255, 255, 255, 0.3);
            transform: translateY(-2px);
        }

        /* Episode List Sidebar */
        .episode-list {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(20px);
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 8px 32px rgba(0, 0, 0, 0.1);
            border: 1px solid rgba(255, 255, 255, 0.2);
            height: fit-content;
        }

        .episode-list h3 {
            color: #333;
            font-size: 20px;
            margin-bottom: 20px;
            text-align: center;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .episode-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(80px, 1fr));
            gap: 12px;
            max-height: 600px;
            overflow-y: auto;
        }

        .episode-link {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            padding: 15px 10px;
            border-radius: 12px;
            background: linear-gradient(135deg, #f8f9fa, #e9ecef);
            color: #333;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s ease;
            border: 2px solid transparent;
            text-align: center;
            min-height: 70px;
        }

        .episode-link:hover {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.3);
        }

        .episode-link.active {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: white;
            border-color: #fff;
            box-shadow: 0 8px 25px rgba(102, 126, 234, 0.5);
        }

        .xu-badge {
            display: block;
            background: #ffc107;
            color: #333;
            border-radius: 6px;
            padding: 3px 8px;
            font-size: 10px;
            margin-top: 5px;
            font-weight: bold;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .detail-container {
                grid-template-columns: 1fr;
                gap: 20px;
            }

            .episode-list {
                order: -1;
            }

            .episode-grid {
                grid-template-columns: repeat(auto-fit, minmax(100px, 1fr));
                max-height: 300px;
            }
        }

        @media (max-width: 768px) {
            nav a {
                margin: 0 10px;
                padding: 8px 16px;
                font-size: 14px;
            }

            .detail-container {
                margin: 20px auto;
                padding: 0 15px;
            }

            .video-box,
            .episode-list {
                padding: 20px;
            }

            .movie-title {
                font-size: 24px;
            }

            .episode-title {
                font-size: 16px;
            }

            .video-container video,
            .video-container iframe {
                min-height: 300px;
            }
        }
    </style>
</head>
<body>
    <!-- Nền gradient đẹp -->
    <div style="position:fixed;z-index:-1;left:0;top:0;width:100vw;height:100vh;background:linear-gradient(135deg, #667eea 0%, #764ba2 100%);"></div>

    <nav>
        <a href="index.php">Trang Chủ</a>
        <a href="theloai.php">Thể Loại</a>
        <a href="phimmoi.php">Phim Mới</a>
        <a href="games.php" style="color:#1976d2;font-weight:bold;">Chơi game</a>
        <a href="logout.php" style="float:right;color:#d32f2f;font-weight:bold;">Đăng xuất</a>
    </nav>

    <div class="detail-container">
        <div class="video-box">
            <div class="movie-header">
                <h1 class="movie-title"><?php echo htmlspecialchars($tenphim); ?></h1>
                <p class="episode-title">📺 Tập <?php echo $tap; ?></p>
            </div>

            <?php if($not_enough_xu): ?>
                <div class="error-message">
                    <h3>⚠️ Không đủ xu để xem tập này!</h3>
                    <p>
                        <strong>Tập <?= $tap ?>:</strong> Cần <strong><?= $xu_tap ?> xu</strong><br>
                        <strong>Xu hiện tại:</strong> <strong><?= $current_user_xu ?> xu</strong><br>
                        <strong>Còn thiếu:</strong> <strong><?= ($xu_tap - $current_user_xu) ?> xu</strong>
                    </p>
                    <div class="error-actions">
                        <a href="games.php">🎮 Chơi game kiếm xu</a>
                        <a href="index.php">🏠 Về trang chủ</a>
                    </div>
                </div>
            <?php elseif($video): ?>
                <?php 
                // Nếu là iframe, render trực tiếp
                if (preg_match('/^<iframe/i', trim($video))) {
                    echo $video;
                    echo '<div style="margin-top:15px; color:#e67e22; font-weight:bold; text-align:center;">💰 Tập này tốn '.(int)$xu_tap.' xu</div>';
                }
                // Nếu là link http/https, phát trực tiếp
                // Kiểm tra nếu là YouTube link
                else if (preg_match('/(?:youtube\.com\/watch\?v=|youtu\.be\/)([a-zA-Z0-9_-]+)/', $video, $matches)) {
                    $youtube_id = $matches[1];
                ?>
                    <div class="video-container" style="position:relative;background:#000;border-radius:12px;overflow:hidden;box-shadow:0 8px 32px rgba(0,0,0,0.3);max-width:900px;margin:0 auto;">
                        <iframe id="mainVideo"
                                src="https://www.youtube.com/embed/<?php echo htmlspecialchars($youtube_id); ?>?autoplay=0&controls=1&rel=0"
                                width="100%"
                                height="500"
                                frameborder="0"
                                allowfullscreen
                                style="border-radius:12px;aspect-ratio:16/9;">
                        </iframe>
                    </div>
                    <?php if($xu_tap > 0): ?>
                        <div class="xu-info">💰 Tập này tốn <?php echo $xu_tap; ?> xu</div>
                    <?php endif; ?>
                <?php
                }
                // Nếu là link http/https khác, phát trực tiếp
                else if (preg_match('/^https?:\/\//i', $video)) {
                ?>
                    <div class="video-container" style="position:relative;background:#000;border-radius:12px;overflow:hidden;box-shadow:0 8px 32px rgba(0,0,0,0.3);max-width:900px;margin:0 auto;">
                        <video controls preload="auto" style="width:100%;height:auto;display:block;aspect-ratio:16/9;">
                            <source src="<?php echo htmlspecialchars($video); ?>" type="video/mp4">
                            <p style="color:#fff;text-align:center;padding:20px;background:#333;">⚠️ Trình duyệt không hỗ trợ video này.</p>
                        </video>
                    </div>
                    <?php if($xu_tap > 0): ?>
                        <div class="xu-info">💰 Tập này tốn <?php echo $xu_tap; ?> xu</div>
                    <?php endif; ?>
                <?php
                } else {
                    // Sử dụng đường dẫn video mới từ database
                    $video_path = $video; // video_file đã chứa đường dẫn đầy đủ như 'videos/Ten_Phim/file.mp4'
                    $file_exists = file_exists($video_path);
                    if($file_exists): ?>
                        <div class="video-container">
                            <video controls preload="auto">
                                <source src="<?php echo htmlspecialchars($video_path); ?>" type="video/mp4">
                                <p style="color:#fff;text-align:center;padding:20px;background:#333;">⚠️ Trình duyệt không hỗ trợ video này.</p>
                            </video>
                        </div>
                        <?php if($xu_tap > 0): ?>
                            <div class="xu-info">💰 Tập này tốn <?php echo $xu_tap; ?> xu</div>
                        <?php endif; ?>
                    <?php else: ?>
                        <div style="background:#ffebee;border:2px solid #f44336;color:#d32f2f;padding:20px;border-radius:10px;margin:10px 0;text-align:center;">
                            <h3 style="margin:0 0 10px 0;">⚠️ File video không tồn tại!</h3>
                            <p style="margin:5px 0;">Đường dẫn: <code><?php echo htmlspecialchars($video_path); ?></code></p>
                        </div>
                    <?php endif; ?>
                <?php } ?>
            <?php else: ?>
                <div style="background:#ffebee;border:2px solid #f44336;color:#d32f2f;padding:20px;border-radius:10px;margin:10px 0;text-align:center;">
                    <h3 style="margin:0 0 10px 0;">⚠️ Không tìm thấy tập phim!</h3>
                    <p style="margin:5px 0;">Vui lòng liên hệ admin để thêm tập này.</p>
                </div>
            <?php endif; ?>
        </div>
        
        <div class="episode-list">
            <h3 style="text-align:center;margin-bottom:20px;color:#fff;font-size:24px;">📺 Danh sách tập</h3>
            <div class="episode-grid">
                <?php foreach ($ds_tap as $i => $row): ?>
                    <a class="episode-link<?php if($tap==($i+1)) echo ' active'; ?>" href="detail.php?id=<?php echo $id; ?>&tap=<?php echo $i+1; ?>">
                        <div style="font-size:16px;margin-bottom:8px;">Tập <?php echo $i+1; ?></div>
                        <div style="font-size:12px;opacity:0.8;"><?php echo htmlspecialchars($row['ten_tap']); ?></div>
                        <span class="xu-badge"><?php echo (int)$row['xu']; ?> xu</span>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </div>


</body>
</html>
