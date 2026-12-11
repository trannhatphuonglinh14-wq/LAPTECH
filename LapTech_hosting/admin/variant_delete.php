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
$productId = (int) ($_POST['product_id'] ?? 0);

try {
    if ($id <= 0) {
        throw new RuntimeException('Mã quy cách không hợp lệ.');
    }
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT MaSanPham FROM QUY_CACH_SAN_PHAM WHERE MaQuyCach = ? FOR UPDATE');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        throw new RuntimeException('Quy cách không tồn tại.');
    }
    $productId = (int) $row['MaSanPham'];
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM CHI_TIET_DON_HANG WHERE MaQuyCach = ?');
    $stmt->execute([$id]);
    $inOrder = (int) $stmt->fetchColumn();
    $stmt = $pdo->prepare('SELECT COUNT(*) FROM CHI_TIET_GIO_HANG WHERE MaQuyCach = ?');
    $stmt->execute([$id]);
    $inCart = (int) $stmt->fetchColumn();

    if ($inOrder > 0 || $inCart > 0) {
        // Không làm biến mất dòng giỏ đã lưu; giỏ sẽ báo quy cách ngừng bán.
        $pdo->prepare('UPDATE QUY_CACH_SAN_PHAM SET TrangThai = 0 WHERE MaQuyCach = ?')
            ->execute([$id]);
        $message = 'Quy cách có trong lịch sử đơn hoặc giỏ đã lưu nên chỉ chuyển sang ẩn.';
    } else {
        $pdo->prepare('DELETE FROM QUY_CACH_SAN_PHAM WHERE MaQuyCach = ?')->execute([$id]);
        $message = 'Đã xóa quy cách không có lịch sử đơn và giỏ tài khoản.';
    }
    $pdo->commit();
    flash('success', $message);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash('error', $exception->getMessage());
}
redirect('admin/variants.php?product_id=' . $productId);
