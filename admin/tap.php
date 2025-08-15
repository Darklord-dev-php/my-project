<?php
// Quản lý tập phim cho admin: thêm/sửa/xóa tập theo phim
session_start();
if (!isset($_SESSION['user']) || $_SESSION['phanquyen'] != 1) {
    header("Location:../login.php");
    exit();
}
require_once("../connect.php");

$idphim = isset($_GET['idphim']) ? (int)$_GET['idphim'] : 0;
$action = $_GET['action'] ?? '';
$error = '';
// Lấy thông tin phim
$phim = $pdo->prepare("SELECT * FROM phim WHERE id = ?");
$phim->execute([$idphim]);
$phim = $phim->fetch();
if(!$phim) die('Không tìm thấy phim!');
// Lấy danh sách tập (phải lấy trước để dùng count($taps) khi upload)
$taps = $pdo->prepare("SELECT * FROM tap WHERE phim_id = ? ORDER BY id ASC");
$taps->execute([$idphim]);
$taps = $taps->fetchAll();
// Thêm tập mới
$error = '';
$success = '';

// Kiểm tra thông báo từ add_movie
if (isset($_GET['msg']) && $_GET['msg'] === 'movie_added') {
    $success = '🎉 Phim "' . htmlspecialchars($phim['tenphim']) . '" đã được thêm thành công! Bây giờ hãy thêm các tập phim.';
}

if(isset($_POST['add_tap'])){
    $tentap = trim($_POST['tentap']);
    $xu = (int)$_POST['xu'];
    $video_file = '';

    // Xử lý upload video file
    if(isset($_FILES['video_file'])) {
        $file_error = $_FILES['video_file']['error'];

        // Kiểm tra lỗi upload
        if ($file_error !== UPLOAD_ERR_OK) {
            $upload_errors = [
                UPLOAD_ERR_INI_SIZE => 'File quá lớn (vượt quá upload_max_filesize)',
                UPLOAD_ERR_FORM_SIZE => 'File quá lớn (vượt quá MAX_FILE_SIZE)',
                UPLOAD_ERR_PARTIAL => 'File chỉ upload được một phần',
                UPLOAD_ERR_NO_FILE => 'Không có file nào được upload',
                UPLOAD_ERR_NO_TMP_DIR => 'Thiếu thư mục tạm',
                UPLOAD_ERR_CANT_WRITE => 'Không thể ghi file vào disk',
                UPLOAD_ERR_EXTENSION => 'Extension PHP đã dừng upload'
            ];
            $error = '❌ Lỗi upload: ' . ($upload_errors[$file_error] ?? 'Lỗi không xác định');
        } else {
            $allowed_video_types = ['mp4', 'avi', 'mkv', 'mov', 'wmv', 'flv', 'webm'];
            $video_ext = strtolower(pathinfo($_FILES['video_file']['name'], PATHINFO_EXTENSION));
            $video_size = $_FILES['video_file']['size'];
            $max_size = 1.2 * 1024 * 1024 * 1024; // 1.2GB

            if (!in_array($video_ext, $allowed_video_types)) {
                $error = '❌ Chỉ cho phép upload video định dạng: MP4, AVI, MKV, MOV, WMV, FLV, WEBM!';
            } else if ($video_size > $max_size) {
                $error = '❌ Kích thước video không được vượt quá 1.2GB! (File hiện tại: ' . round($video_size/(1024*1024*1024), 2) . 'GB)';
            } else {
                // Tạo tên folder từ tên phim (loại bỏ ký tự đặc biệt)
                $safe_movie_name = preg_replace('/[^a-zA-Z0-9\s\-_]/', '', $phim['tenphim']);
                $safe_movie_name = preg_replace('/\s+/', '_', trim($safe_movie_name));
                $safe_movie_name = substr($safe_movie_name, 0, 50); // Giới hạn độ dài

                // Đường dẫn tới thư mục videos/tên_phim (không có ID)
                $base_videos_dir = dirname(__DIR__) . '/videos/';
                $movie_dir = $base_videos_dir . $safe_movie_name . '/';

                // Tạo thư mục videos nếu chưa có
                if (!is_dir($base_videos_dir)) {
                    if (!mkdir($base_videos_dir, 0755, true)) {
                        $error = '❌ Không tạo được thư mục videos! Đường dẫn: ' . $base_videos_dir;
                    }
                }

                // Tạo thư mục cho phim nếu chưa có
                if (empty($error) && !is_dir($movie_dir)) {
                    if (!mkdir($movie_dir, 0755, true)) {
                        $error = '❌ Không tạo được thư mục cho phim! Đường dẫn: ' . $movie_dir;
                    }
                }

                if (empty($error)) {
                    // Tạo tên file với tên tập
                    $safe_tap_name = preg_replace('/[^a-zA-Z0-9\s\-_]/', '', $tentap);
                    $safe_tap_name = preg_replace('/\s+/', '_', trim($safe_tap_name));
                    $video_filename = $safe_tap_name . '_' . time() . '.' . $video_ext;
                    $video_path = $movie_dir . $video_filename;

                    if (move_uploaded_file($_FILES['video_file']['tmp_name'], $video_path)) {
                        // Lưu đường dẫn tương đối từ root project
                        $video_file = 'videos/' . $safe_movie_name . '/' . $video_filename;
                    } else {
                        $error = '❌ Lỗi khi upload video! Không ghi được file vào: ' . $video_path;
                    }
                }
            }
        }
    } else {
        $error = '❌ Vui lòng chọn file video để upload!';
    }

    // Chỉ thêm vào database nếu không có lỗi và có file
    if (empty($error) && !empty($video_file)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO tap (phim_id, ten_tap, video_file, xu) VALUES (?, ?, ?, ?)");
            if($stmt->execute([$idphim, $tentap, $video_file, $xu])){
                // Refresh danh sách tập
                $taps = $pdo->prepare("SELECT * FROM tap WHERE phim_id = ? ORDER BY id ASC");
                $taps->execute([$idphim]);
                $taps = $taps->fetchAll();
                $success = '✅ Thêm tập thành công! File: ' . $video_file;
            } else {
                $error = '❌ Thêm tập thất bại! Lỗi database.';
            }
        } catch (PDOException $e) {
            $error = '❌ Lỗi database: ' . $e->getMessage();
        }
    }
}
// Xóa tập
if(isset($_GET['del'])){
    $idt = (int)$_GET['del'];
    $pdo->prepare("DELETE FROM tap WHERE id = ?")->execute([$idt]);
    header("Location: tap.php?idphim=$idphim&action=add");
    exit();
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý tập phim</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            margin: 0;
            padding: 20px 0;
        }
        .form-box {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            width: 90%;
            max-width: 500px;
            margin: 30px auto;
            padding: 40px;
            border-radius: 20px;
            box-shadow: 0 8px 32px rgba(0,0,0,0.2);
            border: 1px solid rgba(255, 255, 255, 0.2);
        }
        h2 {
            text-align: center;
            color: #333;
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 30px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        .input-group {
            position: relative;
            margin-bottom: 20px;
            width: 100%;
        }
        label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 500;
            font-size: 14px;
        }
        input[type="text"], input[type="number"], input[type="file"] {
            width: 100%;
            padding: 15px 20px;
            border: 2px solid #e1e5e9;
            border-radius: 12px;
            font-size: 16px;
            background: rgba(255, 255, 255, 0.9);
            color: #333;
            outline: none;
            transition: all 0.3s ease;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            box-sizing: border-box;
        }
        input[type="text"]:focus, input[type="number"]:focus, input[type="file"]:focus {
            border: 2px solid #764ba2;
            background: rgba(255, 255, 255, 1);
            box-shadow: 0 4px 20px rgba(118, 75, 162, 0.3);
            transform: translateY(-2px);
        }
        input[type="text"]::placeholder, input[type="number"]::placeholder {
            color: #999;
            font-style: italic;
        }
        .btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: #fff;
            border: none;
            border-radius: 12px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
            box-shadow: 0 4px 15px rgba(118, 75, 162, 0.4);
        }
        .btn:hover {
            background: linear-gradient(135deg, #5a6fd8, #5a3a7a);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(118, 75, 162, 0.6);
        }
        .error {
            color: #e74c3c;
            text-align: center;
            margin-bottom: 15px;
            font-size: 14px;
            background: rgba(231, 76, 60, 0.1);
            padding: 10px 15px;
            border-radius: 8px;
            border-left: 4px solid #e74c3c;
        }

        .success {
            color: #27ae60;
            text-align: center;
            margin-bottom: 15px;
            font-size: 14px;
            background: rgba(39, 174, 96, 0.1);
            padding: 10px 15px;
            border-radius: 8px;
            border-left: 4px solid #27ae60;
        }
        table {
            border-collapse: collapse;
            width: 95%;
            max-width: 1000px;
            margin: 30px auto;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 12px;
            overflow: hidden;
            box-shadow: 0 8px 32px rgba(0,0,0,0.15);
        }
        th, td {
            border: 1px solid #e1e5e9;
            padding: 12px 15px;
            text-align: center;
            vertical-align: middle;
        }
        th {
            background: linear-gradient(135deg, #667eea, #764ba2);
            color: #fff;
            font-weight: 600;
            font-size: 14px;
        }
        tr:nth-child(even) {
            background: rgba(102, 126, 234, 0.05);
        }
        tr:hover {
            background: rgba(102, 126, 234, 0.1);
            transition: all 0.3s ease;
        }
        .del-btn {
            background: linear-gradient(135deg, #dc3545, #c82333);
            color: #fff;
            border: none;
            border-radius: 8px;
            padding: 8px 16px;
            cursor: pointer;
            font-size: 13px;
            font-weight: 600;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        .del-btn:hover {
            background: linear-gradient(135deg, #c82333, #a71e2a);
            transform: translateY(-1px);
            box-shadow: 0 4px 15px rgba(220, 53, 69, 0.4);
        }
        .back-btn {
            display: inline-block;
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
        a {
            text-decoration: none !important;
        }
        a:hover {
            text-decoration: none !important;
        }
    </style>
</head>
<body>
    <div class="form-box">
        <h2>📺 Thêm tập cho phim: <?php echo htmlspecialchars($phim['tenphim']); ?></h2>
        <?php if($error) echo '<div class="error">❌ '.$error.'</div>'; ?>
        <?php if($success) echo '<div class="success">✅ '.$success.'</div>'; ?>
        <form method="post" enctype="multipart/form-data">
            <div class="input-group">
                <label for="tentap">🎬 Tên tập:</label>
                <input type="text" name="tentap" id="tentap" required placeholder="Ví dụ: Tập 1 - Khởi đầu">
            </div>
            <div class="input-group">
                <label for="xu">💰 Số xu cần thiết:</label>
                <input type="number" name="xu" id="xu" min="0" value="0" required placeholder="Nhập số xu (0 = miễn phí)">
            </div>
            <div class="input-group">
                <label for="video_file">📤 Upload file video:</label>
                <input type="file" name="video_file" id="video_file" accept="video/*">
                <small style="color: #666; font-size: 12px; margin-top: 5px; display: block;">
                    📏 Định dạng: MP4, AVI, MKV, MOV, WMV, FLV, WEBM. Tối đa 1.2GB
                </small>
                <div id="upload-progress" style="display: none; margin-top: 10px;">
                    <div style="background: #f0f0f0; border-radius: 10px; overflow: hidden;">
                        <div id="progress-bar" style="height: 20px; background: linear-gradient(135deg, #4caf50, #45a049); width: 0%; transition: width 0.3s ease;"></div>
                    </div>
                    <small id="progress-text" style="color: #666; margin-top: 5px; display: block;">Đang upload...</small>
                </div>
            </div>
            <button type="submit" name="add_tap" class="btn" id="submit-btn">➕ Thêm tập mới</button>
        </form>


    </div>
    <table>
        <tr>
            <th>📋 STT</th>
            <th>🎬 Tên tập</th>
            <th>📁 Video file</th>
            <th>💰 Xu</th>
            <th>🗑️ Thao tác</th>
        </tr>
        <?php if (empty($taps)): ?>
        <tr>
            <td colspan="5" style="padding: 30px; color: #666; font-style: italic;">
                📺 Chưa có tập nào. Hãy thêm tập đầu tiên!
            </td>
        </tr>
        <?php else: ?>
            <?php foreach($taps as $index => $t): ?>
            <tr>
                <td><strong><?php echo $index + 1; ?></strong></td>
                <td style="text-align: left; font-weight: 500;"><?php echo htmlspecialchars($t['ten_tap']); ?></td>
                <td style="font-family: monospace; font-size: 12px; color: #666; max-width: 200px; word-break: break-all;">
                    <?php
                    if (!empty($t['video_file'])) {
                        $filename = basename($t['video_file']);
                        if (strlen($filename) > 30) {
                            $filename = substr($filename, 0, 30) . '...';
                        }
                        // Hiển thị icon video phù hợp
                        $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
                        $icon = '🎬';
                        echo $icon . ' ' . htmlspecialchars($filename);
                    } else {
                        echo '❌ Chưa có video';
                    }
                    ?>
                </td>
                <td>
                    <?php if ((int)$t['xu'] == 0): ?>
                        <span style="color: #9c27b0; font-weight: 600;">🆓 Miễn phí</span>
                    <?php else: ?>
                        <span style="color: #f57c00; font-weight: 600;"><?php echo (int)$t['xu']; ?> xu</span>
                    <?php endif; ?>
                </td>
                <td>
                    <a href="tap_edit.php?id=<?php echo $t['id']; ?>" class="btn" style="background: #28a745; padding: 6px 12px; margin-right: 5px; font-size: 12px;">
                        ✏️ Sửa
                    </a>
                    <a href="tap.php?idphim=<?php echo $idphim; ?>&del=<?php echo $t['id']; ?>"
                       class="del-btn"
                       onclick="return confirm('⚠️ Bạn có chắc muốn xóa tập này?\n\nTập: <?php echo htmlspecialchars($t['ten_tap']); ?>\nHành động này không thể hoàn tác!')">
                        🗑️ Xóa
                    </a>
                </td>
            </tr>
            <?php endforeach; ?>
        <?php endif; ?>
    </table>
    <div style="text-align:center; margin:30px;">
        <a href="movie_manager.php" class="back-btn">🏠 Về danh sách phim</a>
    </div>
</body>
</html>