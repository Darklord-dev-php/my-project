<?php
require_once("../connect.php");
$msg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $soxu = (int)$_POST['soxu'];
    if ($email && $password) {
        $stmt = $pdo->prepare("INSERT INTO user (Email, password, soxu) VALUES (?, ?, ?)");
        $stmt->execute([$email, $password, $soxu]);
        header("Location: user_list.php"); exit();
    } else {
        $msg = 'Vui lòng nhập đầy đủ thông tin!';
    }
}
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Thêm người dùng</title>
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
        input[type="email"], input[type="password"], input[type="number"] {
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
        input[type="email"]:focus, input[type="password"]:focus, input[type="number"]:focus {
            border: 2px solid #764ba2;
            background: rgba(255, 255, 255, 1);
            box-shadow: 0 4px 20px rgba(118, 75, 162, 0.3);
            transform: translateY(-2px);
        }
        input::placeholder {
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
        .msg {
            color: #e74c3c;
            text-align: center;
            margin-bottom: 15px;
            font-size: 14px;
            background: rgba(231, 76, 60, 0.1);
            padding: 10px 15px;
            border-radius: 8px;
            border-left: 4px solid #e74c3c;
        }
        .back-buttons {
            display: flex;
            gap: 10px;
            margin-top: 30px;
        }
        .back {
            flex: 1;
            display: inline-block;
            text-align: center;
            color: #fff;
            text-decoration: none;
            padding: 12px 20px;
            border-radius: 12px;
            font-weight: 600;
            transition: all 0.3s ease;
        }
        .back-list {
            background: linear-gradient(135deg, #4caf50, #45a049);
            box-shadow: 0 4px 15px rgba(76, 175, 80, 0.4);
        }
        .back-list:hover {
            background: linear-gradient(135deg, #45a049, #388e3c);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(76, 175, 80, 0.6);
        }
        .back-logout {
            background: linear-gradient(135deg, #dc3545, #c82333);
            box-shadow: 0 4px 15px rgba(220, 53, 69, 0.4);
        }
        .back-logout:hover {
            background: linear-gradient(135deg, #c82333, #a71e2a);
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(220, 53, 69, 0.6);
        }
    </style>
</head>
<body>
    <div class="form-box">
        <h2>👤 Thêm người dùng mới</h2>
        <?php if($msg) echo '<div class="msg">❌ '.$msg.'</div>'; ?>
        <form method="post">
            <div class="input-group">
                <label for="email">📧 Email:</label>
                <input type="email" name="email" id="email" required placeholder="Ví dụ: user@example.com">
            </div>
            <div class="input-group">
                <label for="password">🔒 Mật khẩu:</label>
                <input type="password" name="password" id="password" required placeholder="Nhập mật khẩu">
            </div>
            <div class="input-group">
                <label for="soxu">💰 Số xu ban đầu:</label>
                <input type="number" name="soxu" id="soxu" min="0" value="0" required placeholder="Nhập số xu (mặc định: 0)">
            </div>
            <button type="submit" class="btn">➕ Thêm người dùng</button>
        </form>

        <div class="back-buttons">
            <a href="user_list.php" class="back back-list">📋 Danh sách user</a>
            <a href="../login.php?logout=1" class="back back-logout">🚪 Đăng xuất</a>
        </div>
    </div>
</body>
</html>
