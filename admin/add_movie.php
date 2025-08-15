<?php
// Trang thêm phim mới cho admin
session_start();
if (!isset($_SESSION['user']) || $_SESSION['phanquyen'] != 1) {
    header("Location:../login.php");
    exit();
}
require_once("../connect.php");
$error = '';
$selected_theloai = []; // Lưu thể loại đã chọn khi có lỗi

// Danh sách từ khóa cấm (nội dung nhạy cảm)
$banned_keywords = [
    // Từ khóa tiếng Việt
    'sex', 'xxx', 'porn', 'nude', 'naked', 'adult', 'erotic', 'hentai',
    'phim sex', 'phim người lớn', 'phim cấp 3', 'phim 18+', 'phim khiêu dâm',
    'cấp ba', 'khiêu dâm', 'khỏa thân', 'tình dục', 'erotica',
    // Từ khóa bạo lực
    'giết người', 'sát hại', 'tra tấn', 'bạo lực', 'máu me',
    'murder', 'kill', 'violence', 'torture', 'blood',
    // Từ khóa ma túy
    'ma túy', 'cocaine', 'heroin', 'drug', 'marijuana', 'weed',
    // Từ khóa chính trị nhạy cảm
    'chính trị', 'cách mạng', 'biểu tình', 'protest', 'revolution'
];

// Hàm kiểm tra nội dung
function checkInappropriateContent($text, $banned_keywords) {
    $text_lower = mb_strtolower($text, 'UTF-8');
    foreach ($banned_keywords as $keyword) {
        if (strpos($text_lower, mb_strtolower($keyword, 'UTF-8')) !== false) {
            return $keyword;
        }
    }
    return false;
}

// Lấy danh sách thể loại
$theloaiList = $pdo->query("SELECT * FROM theloai ORDER BY ten_theloai ASC")->fetchAll();
if(isset($_POST['add'])){
    $tenphim = trim($_POST['tenphim']);
    $selected_theloai = $_POST['theloai'] ?? []; // Lưu thể loại đã chọn

    if(empty($tenphim)) {
        $error = '❌ Vui lòng nhập tên phim!';
    } else {
        // Kiểm tra nội dung không phù hợp
        $banned_word = checkInappropriateContent($tenphim, $banned_keywords);
        if ($banned_word) {
            $error = "❌ Tên phim chứa nội dung không phù hợp: '{$banned_word}'. Vui lòng thay đổi tên phim!";
        }

        if (empty($error)) {
            $anh = '';
            // Xử lý upload ảnh
            if(isset($_FILES['anh']) && $_FILES['anh']['error'] == 0){
                $allowed_types = ['jpg', 'jpeg', 'png', 'gif', 'webp'];
                $ext = strtolower(pathinfo($_FILES['anh']['name'], PATHINFO_EXTENSION));

                if (!in_array($ext, $allowed_types)) {
                    $error = '❌ Chỉ cho phép upload ảnh định dạng: JPG, JPEG, PNG, GIF, WEBP!';
                } else if ($_FILES['anh']['size'] > 5 * 1024 * 1024) { // 5MB limit cho ảnh
                    $error = '❌ Kích thước ảnh không được vượt quá 5MB!';
                } else {
                    $anh = uniqid('phim_') . '.' . $ext;
                    if (!move_uploaded_file($_FILES['anh']['tmp_name'], '../img/' . $anh)) {
                        $error = '❌ Lỗi khi upload ảnh!';
                    }
                }
            }

            if (empty($error)) {
                // Thêm phim
                $stmt = $pdo->prepare("INSERT INTO phim (tenphim, anh) VALUES (?, ?)");
                if($stmt->execute([$tenphim, $anh])){
                    $idphim = $pdo->lastInsertId();
                    // Thêm liên kết vào bảng phim_theloai
                    if(!empty($selected_theloai)){
                        $insert = $pdo->prepare("INSERT INTO phim_theloai (phim_id, theloai_id) VALUES (?, ?)");
                        foreach($selected_theloai as $tlid){
                            $insert->execute([$idphim, (int)$tlid]);
                        }
                    }
                    // Điều hướng sang trang thêm tập cho phim vừa tạo
                    header("Location: tap.php?idphim=" . $idphim . "&msg=movie_added");
                    exit();
                } else {
                    $error = '❌ Thêm phim thất bại!';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thêm phim mới</title>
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
            margin: 40px auto;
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
        input[type="text"], input[type="file"], textarea {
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
            font-family: inherit;
        }
        input[type="text"]:focus, input[type="file"]:focus, textarea:focus {
            border: 2px solid #764ba2;
            background: rgba(255, 255, 255, 1);
            box-shadow: 0 4px 20px rgba(118, 75, 162, 0.3);
            transform: translateY(-2px);
        }
        input[type="text"]::placeholder {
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
        .theloai-group {
            margin-bottom: 20px;
            background: rgba(102, 126, 234, 0.05);
            padding: 20px;
            border-radius: 12px;
            border: 2px solid #e1e5e9;
        }
        .theloai-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 10px;
            margin-top: 10px;
        }
        .theloai-item {
            display: flex;
            align-items: center;
            padding: 10px 15px;
            background: rgba(255, 255, 255, 0.8);
            border-radius: 8px;
            transition: all 0.3s ease;
            border: 1px solid rgba(102, 126, 234, 0.2);
        }
        .theloai-item:hover {
            background: rgba(102, 126, 234, 0.1);
            transform: translateY(-1px);
        }
        .theloai-item input[type="checkbox"] {
            width: auto;
            margin-right: 10px;
            transform: scale(1.2);
        }
        .theloai-item label {
            display: inline;
            font-weight: 500;
            margin-bottom: 0;
            cursor: pointer;
            flex: 1;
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
            margin-top: 20px;
        }
        .back-btn:hover {
            background: linear-gradient(135deg, #45a049, #388e3c);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(76, 175, 80, 0.6);
        }
    </style>
</head>
<body>
    <div class="form-box">
        <h2>🎬 Thêm phim mới</h2>
        <?php if($error) echo '<div class="error">❌ '.$error.'</div>'; ?>
        <form method="post" enctype="multipart/form-data" id="addForm">
            <div class="input-group">
                <label for="tenphim">🎭 Tên phim:</label>
                <input type="text" name="tenphim" id="tenphim" required placeholder="Ví dụ: Thế Giới Hoàn Mỹ" value="<?php echo isset($_POST['tenphim']) ? htmlspecialchars($_POST['tenphim']) : ''; ?>">
                <small style="color: #666; font-size: 12px; margin-top: 5px; display: block;">
                    ⚠️ Không được chứa nội dung nhạy cảm, bạo lực, hoặc không phù hợp
                </small>
            </div>

            <div class="theloai-group">
                <label>🏷️ Thể loại phim:</label>
                <?php if (!empty($selected_theloai)):
                    // Hiển thị thể loại đã chọn
                    $selected_names = [];
                    foreach($theloaiList as $tl) {
                        if(in_array($tl['id'], $selected_theloai)) {
                            $selected_names[] = $tl['ten_theloai'];
                        }
                    }
                    if(!empty($selected_names)):
                ?>
                    <div style="margin: 10px 0; padding: 10px; background: rgba(76, 175, 80, 0.1); border-radius: 8px; border-left: 4px solid #4caf50;">
                        <strong>✅ Đã chọn:</strong> <?php echo htmlspecialchars(implode(', ', $selected_names)); ?>
                    </div>
                <?php endif; endif; ?>
                <div class="theloai-grid">
                    <?php foreach($theloaiList as $tl):
                        $checked = in_array($tl['id'], $selected_theloai) ? 'checked' : '';
                    ?>
                        <div class="theloai-item">
                            <input type="checkbox" name="theloai[]" value="<?php echo $tl['id']; ?>" id="theloai_<?php echo $tl['id']; ?>" <?php echo $checked; ?>>
                            <label for="theloai_<?php echo $tl['id']; ?>"><?php echo htmlspecialchars($tl['ten_theloai']); ?></label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <div class="input-group">
                <label for="anh">🖼️ Ảnh minh họa:</label>
                <input type="file" name="anh" id="anh" accept="image/*" required>
                <small style="color: #666; font-size: 12px; margin-top: 5px; display: block;">
                    📏 Chỉ chấp nhận: JPG, JPEG, PNG, GIF, WEBP. Tối đa 5MB
                </small>
            </div>

            <button type="submit" name="add" class="btn">➕ Thêm phim mới</button>
        </form>

        <div style="text-align:center; margin-top:30px;">
            <a href="movie_manager.php" class="back-btn">🏠 Về danh sách phim</a>
        </div>
    </div>

</body>
</html>
