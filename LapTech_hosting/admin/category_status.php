<?php

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect('admin/categories.php');
}

verify_csrf();

$id = (int) ($_POST['id'] ?? 0);
$status = (int) ($_POST['status'] ?? -1);

if (!in_array($status, [0, 1], true)) {
    flash('error', 'Trạng thái không hợp lệ.');
    redirect('admin/categories.php');
}

$stmt = db()->prepare(
    'UPDATE DANH_MUC
     SET TrangThai = ?
     WHERE MaDanhMuc = ?'
);
$stmt->execute([$status, $id]);

flash(
    'success',
    $status === 1
        ? 'Đã hiển thị lại danh mục.'
        : 'Đã ẩn danh mục. Sản phẩm thuộc danh mục sẽ không hiển thị ở trang bán hàng.'
);

redirect('admin/categories.php');
