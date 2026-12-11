<?php

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

require_customer();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('pages/account.php');
}

verify_csrf();

$pdo = db();
$accountId = (int) current_user()['id'];
$id = (int) ($_POST['id'] ?? 0);

$pdo->beginTransaction();

try {
    $stmt = $pdo->prepare(
        'SELECT COUNT(*)
         FROM DIA_CHI_TAI_KHOAN
         WHERE MaDiaChi = ? AND MaTaiKhoan = ?'
    );
    $stmt->execute([$id, $accountId]);

    if ((int) $stmt->fetchColumn() === 0) {
        throw new RuntimeException('Địa chỉ không tồn tại.');
    }

    $pdo->prepare(
        'UPDATE DIA_CHI_TAI_KHOAN
         SET MacDinh = 0
         WHERE MaTaiKhoan = ?'
    )->execute([$accountId]);

    $pdo->prepare(
        'UPDATE DIA_CHI_TAI_KHOAN
         SET MacDinh = 1
         WHERE MaDiaChi = ? AND MaTaiKhoan = ?'
    )->execute([$id, $accountId]);

    $pdo->commit();
    flash('success', 'Đã đặt địa chỉ mặc định.');
} catch (Throwable $exception) {
    $pdo->rollBack();
    flash('error', $exception->getMessage());
}

redirect('pages/account.php');
