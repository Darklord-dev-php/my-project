<?php
// Xóa phim và toàn bộ dữ liệu liên quan
session_start();
if (!isset($_SESSION['user']) || $_SESSION['phanquyen'] != 1) {
    header("Location:../login.php");
    exit();
}

require_once("../connect.php");

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if($id > 0) {
    try {
        // Bắt đầu transaction để đảm bảo tính toàn vẹn dữ liệu
        $pdo->beginTransaction();

        // Bước 1: Xóa tất cả tập phim liên quan
        $stmt1 = $pdo->prepare("DELETE FROM tap WHERE phim_id = ?");
        $stmt1->execute([$id]);

        // Bước 2: Xóa liên kết thể loại
        $stmt2 = $pdo->prepare("DELETE FROM phim_theloai WHERE phim_id = ?");
        $stmt2->execute([$id]);

        // Bước 3: Xóa phim chính
        $stmt3 = $pdo->prepare("DELETE FROM phim WHERE id = ?");
        $stmt3->execute([$id]);

        // Commit transaction
        $pdo->commit();

        // Redirect với thông báo thành công
        header("Location: list.php?msg=deleted");
        exit();

    } catch (PDOException $e) {
        // Rollback nếu có lỗi
        $pdo->rollback();

        // Redirect với thông báo lỗi
        header("Location: list.php?error=" . urlencode("Không thể xóa phim: " . $e->getMessage()));
        exit();
    }
} else {
    // ID không hợp lệ
    header("Location: list.php?error=" . urlencode("ID phim không hợp lệ"));
    exit();
}
