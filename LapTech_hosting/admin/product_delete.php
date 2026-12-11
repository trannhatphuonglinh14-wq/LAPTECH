<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/products.php');
}
verify_csrf();
$id = (int) ($_POST['id'] ?? 0);
$pdo = db();

try {
    if ($id <= 0) {
        throw new RuntimeException('Mã sản phẩm không hợp lệ.');
    }
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT MaSanPham FROM SAN_PHAM WHERE MaSanPham = ? FOR UPDATE');
    $stmt->execute([$id]);
    if (!$stmt->fetch()) {
        throw new RuntimeException('Sản phẩm không tồn tại.');
    }
    $stmt = $pdo->prepare(
        'SELECT COUNT(*)
         FROM CHI_TIET_DON_HANG ct
         JOIN QUY_CACH_SAN_PHAM qc ON qc.MaQuyCach = ct.MaQuyCach
         WHERE qc.MaSanPham = ?'
    );
    $stmt->execute([$id]);
    $inOrder = (int) $stmt->fetchColumn();
    $stmt = $pdo->prepare(
        'SELECT COUNT(*)
         FROM CHI_TIET_GIO_HANG ct
         JOIN QUY_CACH_SAN_PHAM qc ON qc.MaQuyCach = ct.MaQuyCach
         WHERE qc.MaSanPham = ?'
    );
    $stmt->execute([$id]);
    $inCart = (int) $stmt->fetchColumn();

    if ($inOrder > 0 || $inCart > 0) {
        $pdo->prepare('UPDATE SAN_PHAM SET TrangThai = 0 WHERE MaSanPham = ?')->execute([$id]);
        $pdo->prepare('UPDATE QUY_CACH_SAN_PHAM SET TrangThai = 0 WHERE MaSanPham = ?')
            ->execute([$id]);
        $message = 'Sản phẩm có lịch sử đơn hoặc giỏ đã lưu nên chuyển sang ẩn, không xóa dữ liệu.';
    } else {
        $pdo->prepare('DELETE FROM SAN_PHAM_KHUYEN_MAI WHERE MaSanPham = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM QUY_CACH_SAN_PHAM WHERE MaSanPham = ?')->execute([$id]);
        $pdo->prepare('DELETE FROM SAN_PHAM WHERE MaSanPham = ?')->execute([$id]);
        $message = 'Đã xóa sản phẩm chưa có lịch sử đơn và giỏ tài khoản.';
    }
    $pdo->commit();
    flash('success', $message);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash('error', $exception->getMessage());
}
redirect('admin/products.php');
