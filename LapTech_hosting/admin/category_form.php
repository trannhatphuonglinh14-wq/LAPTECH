<?php

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

$pdo = db();
$id = (int) ($_GET['id'] ?? 0);
$errors = [];
$category = [
    'TenDanhMuc' => '',
    'NhomDanhMuc' => 'PHU_KIEN',
    'MoTa' => '',
    'TrangThai' => 1,
];

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM DANH_MUC WHERE MaDanhMuc = ?');
    $stmt->execute([$id]);
    $found = $stmt->fetch();

    if (!$found) {
        flash('error', 'Danh mục không tồn tại.');
        redirect('admin/categories.php');
    }

    $category = $found;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();

    $id = (int) ($_POST['id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $status = (int) ($_POST['status'] ?? 1);
    $kind = $_POST['category_kind'] ?? '';
    if (!in_array($kind, ['LAPTOP', 'PHU_KIEN'], true)) {
        $errors[] = 'Nhóm danh mục không hợp lệ.';
        $kind = 'PHU_KIEN';
    }

    if ($name === '') {
        $errors[] = 'Tên danh mục không được để trống.';
    }

    if (text_length($name) > 255 || text_length($description) > 255) {
        $errors[] = 'Tên hoặc mô tả vượt quá 255 ký tự.';
    }

    if (!in_array($status, [0, 1], true)) {
        $errors[] = 'Trạng thái danh mục không hợp lệ.';
    }

    if (!$errors) {
        if ($id > 0) {
            $stmt = $pdo->prepare(
                'UPDATE DANH_MUC
                 SET TenDanhMuc = ?, MoTa = ?, TrangThai = ?, NhomDanhMuc = ?
                 WHERE MaDanhMuc = ?'
            );
            $stmt->execute([
                $name,
                $description !== '' ? $description : null,
                $status,
                $kind,
                $id,
            ]);
            flash('success', 'Đã sửa danh mục thành công.');
        } else {
            $stmt = $pdo->prepare(
                'INSERT INTO DANH_MUC (TenDanhMuc, MoTa, TrangThai, NhomDanhMuc)
                 VALUES (?, ?, ?, ?)'
            );
            $stmt->execute([
                $name,
                $description !== '' ? $description : null,
                $status,
                $kind,
            ]);
            $newCategoryId = (int) $pdo->lastInsertId();
            flash('success', 'Đã thêm danh mục. Bạn có thể thêm thương hiệu cho danh mục ngay bên dưới.');
            redirect('admin/category_detail.php?id=' . $newCategoryId);
        }

        redirect('admin/categories.php');
    }

    $category = [
        'TenDanhMuc' => $name,
        'NhomDanhMuc' => $kind,
        'MoTa' => $description,
        'TrangThai' => $status,
    ];
}

$pageTitle = $id > 0 ? 'Sửa danh mục' : 'Thêm danh mục';
$active = 'categories';
require __DIR__ . '/_layout_top.php';
?>
<div class="admin-top">
    <h1><?= $id > 0 ? 'Sửa danh mục' : 'Thêm danh mục' ?></h1>
</div>

<form method="post" class="admin-card" style="max-width: 760px;">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">

    <?php foreach ($errors as $error): ?>
        <div class="alert error"><?= e($error) ?></div>
    <?php endforeach; ?>

    <div class="form-group">
        <label>Tên danh mục</label>
        <input
            class="form-control"
            name="name"
            value="<?= e($category['TenDanhMuc']) ?>"
            required
        >
    </div>

    <div class="form-group">
        <label for="category-kind">Nhóm danh mục (bộ lọc)</label>
        <select id="category-kind" class="form-select" name="category_kind">
            <option value="LAPTOP" <?= $category['NhomDanhMuc'] === 'LAPTOP' ? 'selected' : '' ?>>Laptop</option>
            <option value="PHU_KIEN" <?= $category['NhomDanhMuc'] === 'PHU_KIEN' ? 'selected' : '' ?>>Phụ kiện</option>
        </select>
    </div>
    <div class="form-group">
        <label>Mô tả</label>
        <textarea class="form-textarea" name="description"><?= e($category['MoTa']) ?></textarea>
    </div>

    <div class="form-group">
        <label>Trạng thái</label>
        <select class="form-select" name="status">
            <option value="1" <?= $category['TrangThai'] ? 'selected' : '' ?>>Hiển thị</option>
            <option value="0" <?= !$category['TrangThai'] ? 'selected' : '' ?>>Ẩn</option>
        </select>
    </div>

    <div class="form-actions">
        <button class="btn btn-primary">Lưu danh mục</button>
        <a class="btn btn-outline" href="<?= e(url('admin/categories.php')) ?>">Hủy</a>
    </div>
</form>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
