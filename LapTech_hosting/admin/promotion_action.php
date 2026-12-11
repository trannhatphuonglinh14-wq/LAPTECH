<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/promotions.php');
}
verify_csrf();
$id = (int) ($_POST['id'] ?? 0);
$action = (string) ($_POST['action'] ?? '');
$pdo = db();

try {
    if ($id <= 0 || !in_array($action, ['toggle', 'delete'], true)) {
        throw new RuntimeException('Yêu cầu không hợp lệ.');
    }
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT TrangThai FROM KHUYEN_MAI WHERE MaKhuyenMai = ? FOR UPDATE');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        throw new RuntimeException('Khuyến mãi không tồn tại.');
    }
    if ($action === 'toggle') {
        $pdo->prepare('UPDATE KHUYEN_MAI SET TrangThai = ? WHERE MaKhuyenMai = ?')
            ->execute([(int) $row['TrangThai'] === 1 ? 0 : 1, $id]);
        $message = 'Đã thay đổi trạng thái chương trình.';
    } else {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM CHI_TIET_DON_HANG WHERE MaKhuyenMai = ?');
        $stmt->execute([$id]);
        if ((int) $stmt->fetchColumn() > 0) {
            $pdo->prepare('UPDATE KHUYEN_MAI SET TrangThai = 0 WHERE MaKhuyenMai = ?')->execute([$id]);
            $message = 'Khuyến mãi đã dùng trong đơn cũ nên chỉ được tắt, không xóa lịch sử.';
        } else {
            $pdo->prepare('DELETE FROM SAN_PHAM_KHUYEN_MAI WHERE MaKhuyenMai = ?')->execute([$id]);
            $pdo->prepare('DELETE FROM KHUYEN_MAI WHERE MaKhuyenMai = ?')->execute([$id]);
            $message = 'Đã xóa khuyến mãi chưa có lịch sử đơn.';
        }
    }
    $pdo->commit();
    flash('success', $message);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash('error', $exception->getMessage());
}
redirect('admin/promotions.php');
