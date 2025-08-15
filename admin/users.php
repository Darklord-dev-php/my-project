<?php
session_start();
if (!isset($_SESSION['user']) || $_SESSION['phanquyen'] != 1) {
    header('Location: ../login.php');
    exit();
}
require_once '../connect.php';
// Lấy danh sách người dùng
$users = $pdo->query('SELECT * FROM user')->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Quản lý người dùng</title>
    <style>
        table { border-collapse: collapse; width: 90%; margin: 30px auto; }
        th, td { border: 1px solid #ccc; padding: 8px 12px; text-align: center; }
        th { background: #1976d2; color: #fff; }
        tr:nth-child(even) { background: #f7f7f7; }
        .action-btn { padding: 4px 12px; border-radius: 4px; border: none; cursor: pointer; }
        .edit { background: #4caf50; color: #fff; }
        .delete { background: #d32f2f; color: #fff; }
    </style>
</head>
<body>
    <h2 style="text-align:center;">Quản lý người dùng</h2>
    <table>
        <tr>
            <th>ID</th>
            <th>Tên đăng nhập</th>
            <th>Phân quyền</th>
            <th>Số xu</th>
            <th>Hành động</th>
        </tr>
        <?php foreach($users as $u): ?>
        <tr>
            <td><?= $u['id'] ?></td>
            <td><?= htmlspecialchars($u['user']) ?></td>
            <td><?= $u['phanquyen'] == 1 ? 'Admin' : 'User' ?></td>
            <td><?= $u['soxu'] ?? 0 ?></td>
            <td>
                <a href="edit_user.php?id=<?= $u['id'] ?>" class="action-btn edit">Sửa</a>
                <a href="delete_user.php?id=<?= $u['id'] ?>" class="action-btn delete" onclick="return confirm('Bạn có chắc chắn muốn xóa người dùng này? Hành động này không thể hoàn tác!')">Xóa</a>
            </td>
        </tr>
        <?php endforeach; ?>
    </table>
    <div style="text-align:center; margin-top:20px;">
        <a href="add_user.php" style="padding:8px 20px; background:#1976d2; color:#fff; border-radius:5px; text-decoration:none;">Thêm người dùng</a>
        <a href="../index.php" style="margin-left:20px;">Về trang chủ</a>
    </div>
</body>
</html>
