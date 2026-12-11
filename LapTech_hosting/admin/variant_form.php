<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/product_filter.php';
require_admin();

$pdo = db();
$id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
$productId = (int) ($_POST['product_id'] ?? $_GET['product_id'] ?? 0);
$variant = [
    'TenQuyCach' => '',
    'CPU' => null, 'RAMGB' => null, 'OCungGB' => null,
    'MauSac' => '',
    'GiaBan' => '1000000',
    'SoLuongTon' => 0,
    'TrangThai' => 1,
];
$errors = [];

if ($id > 0) {
    $stmt = $pdo->prepare('SELECT * FROM QUY_CACH_SAN_PHAM WHERE MaQuyCach = ?');
    $stmt->execute([$id]);
    $existing = $stmt->fetch();
    if (!$existing) {
        flash('error', 'Quy cách cần sửa không tồn tại.');
        redirect('admin/products.php');
    }
    $variant = $existing;
    $productId = (int) $existing['MaSanPham'];
}
$stmt = $pdo->prepare('SELECT sp.MaSanPham, sp.TenSanPham, dm.NhomDanhMuc FROM SAN_PHAM sp JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc WHERE sp.MaSanPham = ?');
$stmt->execute([$productId]);
$product = $stmt->fetch();
if (!$product) {
    flash('error', 'Sản phẩm không tồn tại.');
    redirect('admin/products.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $variant['TenQuyCach'] = trim((string) ($_POST['variant_name'] ?? ''));
    $variant['MauSac'] = trim((string) ($_POST['color'] ?? ''));
    $variant['GiaBan'] = trim((string) ($_POST['price'] ?? ''));
    $stock = filter_var($_POST['stock'] ?? null, FILTER_VALIDATE_INT);
    $oldStock = filter_var($_POST['old_stock'] ?? null, FILTER_VALIDATE_INT);
    $status = (string) ($_POST['status'] ?? '');
    $price = filter_var($variant['GiaBan'], FILTER_VALIDATE_FLOAT);
    $variant['SoLuongTon'] = $stock !== false ? $stock : 0;
    $variant['TrangThai'] = $status;
    $spec = laptech_filter_admin_specs($_POST, $errors);
    if (laptech_filter_kind($product) !== 'laptop') {
        $spec = ['CPU' => null, 'RAMGB' => null, 'OCungGB' => null];
    }
    $variant = array_replace($variant, $spec);

    if ($variant['TenQuyCach'] === '' || text_length($variant['TenQuyCach']) > 255) {
        $errors[] = 'Tên quy cách phải có từ 1 đến 255 ký tự.';
    }
    if (text_length($variant['MauSac']) > 100) {
        $errors[] = 'Màu sắc tối đa 100 ký tự.';
    }
    if ($price === false || $price <= 0 || $price > 999999999999.99) {
        $errors[] = 'Giá bán phải là số dương hợp lệ.';
    }
    if ($stock === false || $stock < 0 || $stock > 100000000) {
        $errors[] = 'Số lượng tồn phải là số nguyên không âm.';
    }
    if (!in_array($status, ['0', '1'], true)) {
        $errors[] = 'Trạng thái không hợp lệ.';
    }
    if ($id > 0 && ($oldStock === false || $oldStock < 0)) {
        $errors[] = 'Không xác định được tồn kho lúc mở biểu mẫu, vui lòng tải lại.';
    }

    if (!$errors) {
        try {
            $pdo->beginTransaction();
            if ($id > 0) {
                // Ngăn ghi đè kết quả đặt/hủy đơn diễn ra sau khi Admin mở biểu mẫu.
                $stmt = $pdo->prepare(
                    'SELECT MaSanPham, SoLuongTon
                     FROM QUY_CACH_SAN_PHAM WHERE MaQuyCach = ? FOR UPDATE'
                );
                $stmt->execute([$id]);
                $current = $stmt->fetch();
                if (!$current || (int)$current['MaSanPham'] !== $productId) {
                    throw new RuntimeException('Quy cách đã thay đổi hoặc không còn tồn tại.');
                }
                if ((int)$current['SoLuongTon'] !== $oldStock) {
                    throw new RuntimeException('Tồn kho đã thay đổi do thao tác khác hoặc đơn hàng. Hãy tải lại biểu mẫu trước khi sửa.');
                }
                $stmt = $pdo->prepare(
                    'UPDATE QUY_CACH_SAN_PHAM
                     SET TenQuyCach = ?, MauSac = ?, GiaBan = ?, SoLuongTon = ?, TrangThai = ?, CPU = ?, RAMGB = ?, OCungGB = ?
                     WHERE MaQuyCach = ?'
                );
                $stmt->execute([
                    $variant['TenQuyCach'], $variant['MauSac'] ?: null,
                    round((float)$price, 2), $stock, (int)$status,
                    $variant['CPU'], $variant['RAMGB'], $variant['OCungGB'], $id,
                ]);
                $message = 'Đã sửa quy cách. Giá mới không làm thay đổi đơn cũ.';
            } else {
                $stmt = $pdo->prepare(
                    'INSERT INTO QUY_CACH_SAN_PHAM
                     (MaSanPham, TenQuyCach, MauSac, GiaBan, SoLuongTon, TrangThai, CPU, RAMGB, OCungGB)
                     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
                );
                $stmt->execute([
                    $productId, $variant['TenQuyCach'], $variant['MauSac'] ?: null,
                    round((float)$price, 2), $stock, (int)$status,
                    $variant['CPU'], $variant['RAMGB'], $variant['OCungGB'],
                ]);
                $message = 'Đã thêm quy cách với giá và tồn kho riêng.';
            }
            $pdo->commit();
            flash('success', $message);
            redirect('admin/variants.php?product_id=' . $productId);
        } catch (Throwable $exception) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $errors[] = $exception->getMessage();
        }
    }
}

$pageTitle = $id ? 'Sửa quy cách' : 'Thêm quy cách';
$active = 'products';
require __DIR__ . '/_layout_top.php';
?>
<div class="admin-top">
    <div>
        <h1><?= $id ? 'Sửa quy cách' : 'Thêm quy cách' ?></h1>
        <p class="meta">Sản phẩm: <?= e($product['TenSanPham']) ?>. Giá và tồn được quản lý theo đúng quy cách.</p>
    </div>
    <a class="btn btn-outline" href="<?= e(url('admin/variants.php?product_id=' . $productId)) ?>">← Danh sách</a>
</div>
<?php foreach ($errors as $error): ?><div class="alert error"><?= e($error) ?></div><?php endforeach; ?>
<form method="post" class="admin-card form-large">
    <?= csrf_field() ?>
    <input type="hidden" name="id" value="<?= $id ?>">
    <input type="hidden" name="product_id" value="<?= $productId ?>">
    <?php if ($id > 0): ?>
        <input type="hidden" name="old_stock" value="<?= (int) ($existing['SoLuongTon'] ?? 0) ?>">
    <?php endif; ?>
    <div class="form-row">
        <div class="form-group">
            <label for="variant-name">Tên quy cách</label>
            <input id="variant-name" class="form-control" name="variant_name" maxlength="255" required value="<?= e($variant['TenQuyCach']) ?>">
        </div>
        <div class="form-group">
            <label for="color">Màu sắc</label>
            <input id="color" class="form-control" name="color" maxlength="100" value="<?= e($variant['MauSac']) ?>">
        </div>
    </div>
    <div class="form-row">
        <div class="form-group">
            <label for="variant-price">Giá bán hiện tại (VNĐ)</label>
            <input id="variant-price" class="form-control" name="price" type="number" min="0.01" step="0.01" required value="<?= e((string)$variant['GiaBan']) ?>">
        </div>
        <div class="form-group">
            <label for="variant-stock">Số lượng tồn có thể bán</label>
            <input id="variant-stock" class="form-control" name="stock" type="number" min="0" step="1" required value="<?= (int)$variant['SoLuongTon'] ?>">
        </div>
    </div>
    <?php if (laptech_filter_kind($product) === 'laptop'): ?>
        <h3>Cấu hình laptop</h3>
        <?php $filterOptions = laptech_filter_options(); $specValues = $variant; require __DIR__ . '/_filter_specs.php'; ?>
    <?php endif; ?>
    <div class="form-group">
        <label for="variant-status">Trạng thái bán</label>
        <select id="variant-status" class="form-select" name="status">
            <option value="1" <?= $variant['TrangThai'] == 1 ? 'selected' : '' ?>>Đang bán</option>
            <option value="0" <?= $variant['TrangThai'] == 0 ? 'selected' : '' ?>>Ẩn / ngừng bán</option>
        </select>
    </div>
    <?php if ($id > 0): ?>
        <div class="note">Nếu tồn kho vừa thay đổi do có đơn mới hoặc hủy đơn, hệ thống sẽ yêu cầu tải lại để tránh ghi đè.</div>
    <?php endif; ?>
    <div class="form-actions">
        <button class="btn btn-primary">Lưu quy cách</button>
        <a class="btn btn-outline" href="<?= e(url('admin/variants.php?product_id=' . $productId)) ?>">Hủy</a>
    </div>
</form>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
