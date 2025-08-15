<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Đăng ký tài khoản</title>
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
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
        }

        .register-box {
            background: rgba(255, 255, 255, 0.95);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            box-shadow: 0 15px 35px rgba(0, 0, 0, 0.1);
            padding: 40px;
            width: 100%;
            max-width: 400px;
            text-align: center;
        }

        .register-box h2 {
            color: #333;
            margin-bottom: 30px;
            font-size: 28px;
            background: linear-gradient(135deg, #667eea, #764ba2);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .input-group {
            margin-bottom: 20px;
            text-align: left;
        }

        .input-group label {
            display: block;
            margin-bottom: 8px;
            color: #555;
            font-weight: 600;
        }

        .input-group input {
            width: 100%;
            padding: 15px;
            border: 2px solid #e1e5e9;
            border-radius: 10px;
            font-size: 16px;
            transition: all 0.3s ease;
            background: rgba(255, 255, 255, 0.8);
        }

        .input-group input:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
            background: rgba(255, 255, 255, 1);
        }

        .register-btn {
            width: 100%;
            padding: 15px;
            background: linear-gradient(135deg, #4caf50, #45a049);
            color: white;
            border: none;
            border-radius: 10px;
            font-size: 16px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 10px;
        }

        .register-btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 8px 25px rgba(76, 175, 80, 0.3);
        }

        .login-link {
            margin-top: 20px;
            color: #666;
        }

        .login-link a {
            color: #667eea;
            text-decoration: none;
            font-weight: 600;
        }

        .login-link a:hover {
            text-decoration: underline;
        }

        .error {
            background: rgba(244, 67, 54, 0.1);
            color: #d32f2f;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #f44336;
        }

        .success {
            background: rgba(39, 174, 96, 0.1);
            color: #388e3c;
            padding: 12px;
            border-radius: 8px;
            margin-bottom: 20px;
            border-left: 4px solid #27ae60;
        }

        #bgvid {
            position: fixed;
            z-index: -1;
            left: 0;
            top: 0;
            width: 100vw;
            height: 100vh;
            object-fit: cover;
        }

        @media (max-width: 480px) {
            .register-box {
                padding: 30px 20px;
                margin: 10px;
            }
        }
    </style>
</head>
<body>
<video id="bgvid" autoplay loop muted playsinline style="position:fixed;z-index:-1;left:0;top:0;width:100vw;height:100vh;object-fit:cover;">
    <source src="video/Thế Giới Hoàn Mỹ Tập 1 Việt Sub _ HH3D.ts" type="video/mp2t">
</video>
<div class="register-box">
    <h2>📝 ĐĂNG KÝ</h2>
    <?php
    require_once("connect.php");
    $error_email = $error_pass = $error_repass = '';
    $success = '';
    if(isset($_POST['register'])){
        $email = trim($_POST['email']);
        $pass = trim($_POST['mk']);
        $repass = trim($_POST['repass']);
        // Kiểm tra định dạng email
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error_email = 'Email không hợp lệ <span style="font-weight:bold">!</span>';
        }
        // Kiểm tra mật khẩu
        if(strlen($pass) < 8 || !preg_match('/[A-Za-z]/', $pass) || !preg_match('/[0-9]/', $pass)) {
            $error_pass = 'Mật khẩu phải từ 8 ký tự, gồm chữ và số <span style="font-weight:bold">!</span>';
        }
        // Kiểm tra nhập lại mật khẩu
        if($pass !== $repass) {
            $error_repass = 'Mật khẩu nhập lại không khớp <span style="font-weight:bold">!</span>';
        }
        // Kiểm tra email đã tồn tại chưa
        if(!$error_email && !$error_pass && !$error_repass) {
            $stmt = $pdo->prepare("SELECT * FROM user WHERE Email = ?");
            $stmt->execute([$email]);
            if($stmt->fetch()){
                $error_email = "Email đã tồn tại!";
            } else {
                // Thêm tài khoản mới, mặc định phân quyền là user (0)
                $stmt = $pdo->prepare("INSERT INTO user (`Email`, `password`, `phanquyen`) VALUES (?, ?, 0)");
                if($stmt->execute([$email, $pass])){
                    $success = "Đăng ký thành công! <a href='login.php'>Đăng nhập ngay</a>";
                } else {
                    $error_email = "Đăng ký thất bại!";
                }
            }
        }
    }
    ?>
    <?php if($error_email) echo '<div class="error">'.$error_email.'</div>'; ?>
    <?php if($error_pass) echo '<div class="error">'.$error_pass.'</div>'; ?>
    <?php if($error_repass) echo '<div class="error">'.$error_repass.'</div>'; ?>
    <?php if($success) echo '<div class="success">'.$success.'</div>'; ?>

    <form action="" method="POST" style="width: 100%;">
        <div class="input-group">
            <label for="email">📧 Email:</label>
            <input type="email" name="email" id="email" required placeholder="Nhập email của bạn">
        </div>

        <div class="input-group">
            <label for="mk">🔒 Mật khẩu:</label>
            <input type="password" name="mk" id="mk" required placeholder="Nhập mật khẩu của bạn">
        </div>

        <div class="input-group">
            <label for="repass">🔐 Nhập lại mật khẩu:</label>
            <input type="password" name="repass" id="repass" required placeholder="Nhập lại mật khẩu">
        </div>

        <input type="submit" value="Đăng ký" name="register" class="register-btn">
    </form>

    <div class="login-link">
        <a href="login.php">Quay lại đăng nhập</a>
    </div>
</div>
</body>
</html>
