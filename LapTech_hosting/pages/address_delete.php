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

$stmt = $pdo->prepare(
    'SELECT MacDinh
     FROM DIA_CHI_TAI_KHOAN
     WHERE MaDiaChi = ? AND MaTaiKhoan = ?'
);
$stmt->execute([$id, $accountId]);
$wasDefault = $stmt->fetchColumn();

$stmt = $pdo->prepare(
    'DELETE FROM DIA_CHI_TAI_KHOAN
     WHERE MaDiaChi = ? AND MaTaiKhoan = ?'
);
$stmt->execute([$id, $accountId]);

if ($wasDefault) {
    $stmt = $pdo->prepare(
        'SELECT MaDiaChi
         FROM DIA_CHI_TAI_KHOAN
         WHERE MaTaiKhoan = ?
         ORDER BY MaDiaChi DESC
         LIMIT 1'
    );
    $stmt->execute([$accountId]);
    $nextId = $stmt->fetchColumn();

    if ($nextId) {
        $stmt = $pdo->prepare(
            'UPDATE DIA_CHI_TAI_KHOAN
             SET MacDinh = 1
             WHERE MaDiaChi = ? AND MaTaiKhoan = ?'
        );
        $stmt->execute([(int) $nextId, $accountId]);
    }
}

flash('success', 'Đã xóa địa chỉ.');
redirect('pages/account.php');
