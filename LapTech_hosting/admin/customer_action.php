<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/customers.php');
}
verify_csrf();
$id = (int) ($_POST['id'] ?? 0);
$action = (string) ($_POST['action'] ?? '');
$pdo = db();
try {
    if ($id <= 0 || !in_array($action, ['vip', 'regular', 'block', 'unblock'], true)) {
        throw new RuntimeException('Yêu cầu cập nhật tài khoản không hợp lệ.');
    }
    $pdo->beginTransaction();
    $stmt = $pdo->prepare(
        'SELECT tk.MaTaiKhoan, vt.TenVaiTro
         FROM TAI_KHOAN tk
         JOIN VAI_TRO vt ON vt.MaVaiTro = tk.MaVaiTro
         WHERE tk.MaTaiKhoan = ? FOR UPDATE'
    );
    $stmt->execute([$id]);
    $customer = $stmt->fetch();
    if (!$customer || !in_array($customer['TenVaiTro'], ['KHACH_THUONG', 'KHACH_VIP'], true)) {
        throw new RuntimeException('Chỉ được cập nhật tài khoản khách, không được sửa Admin.');
    }
    if (in_array($action, ['block', 'unblock'], true)) {
        $pdo->prepare('UPDATE TAI_KHOAN SET TrangThai = ? WHERE MaTaiKhoan = ?')
            ->execute([$action === 'unblock' ? 1 : 0, $id]);
        $message = $action === 'unblock' ? 'Đã mở khóa tài khoản.' : 'Đã khóa tài khoản khách.';
    } else {
        $roleName = $action === 'vip' ? 'KHACH_VIP' : 'KHACH_THUONG';
        $stmt = $pdo->prepare('SELECT MaVaiTro FROM VAI_TRO WHERE TenVaiTro = ?');
        $stmt->execute([$roleName]);
        $roleId = $stmt->fetchColumn();
        if (!$roleId) {
            throw new RuntimeException('Cấu hình vai trò khách hàng bị thiếu.');
        }
        $pdo->prepare('UPDATE TAI_KHOAN SET MaVaiTro = ? WHERE MaTaiKhoan = ?')->execute([(int)$roleId, $id]);
        $message = 'Đã cập nhật hạng khách thành ' . $roleName . '.';
    }
    $pdo->commit();
    flash('success', $message);
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    flash('error', $exception->getMessage());
}
redirect('admin/customers.php');
