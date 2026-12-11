<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/reviews.php');
}
verify_csrf();
$id = (int) ($_POST['id'] ?? 0);
$status = filter_var($_POST['status'] ?? null, FILTER_VALIDATE_INT);
$pdo = db();

try {
    if ($id <= 0 || !in_array($status, [1, 2], true)) {
        throw new RuntimeException('Dữ liệu trạng thái đánh giá không hợp lệ.');
    }
    $stmt = $pdo->prepare(
        'SELECT dg.MaDanhGia, dg.MaTaiKhoan, dh.MaTaiKhoan AS ChuDon, dh.TrangThai AS TrangThaiDon
         FROM DANH_GIA dg
         JOIN CHI_TIET_DON_HANG ct ON ct.MaChiTiet = dg.MaChiTiet
         JOIN DON_HANG dh ON dh.MaDonHang = ct.MaDonHang
         WHERE dg.MaDanhGia = ?'
    );
    $stmt->execute([$id]);
    $review = $stmt->fetch();
    if (!$review) {
        throw new RuntimeException('Đánh giá không tồn tại.');
    }
    if ($status === 1 && ((int)$review['TrangThaiDon'] !== 2 ||
        (int)$review['ChuDon'] !== (int)$review['MaTaiKhoan'])) {
        throw new RuntimeException('Chỉ duyệt đánh giá của chủ đơn đã hoàn thành.');
    }
    $stmt = $pdo->prepare('UPDATE DANH_GIA SET TrangThai = ? WHERE MaDanhGia = ?');
    $stmt->execute([$status, $id]);
    flash('success', $status === 1 ? 'Đã duyệt đánh giá để hiển thị công khai.' : 'Đã ẩn đánh giá.');
} catch (Throwable $exception) {
    flash('error', $exception->getMessage());
}
redirect('admin/reviews.php');
