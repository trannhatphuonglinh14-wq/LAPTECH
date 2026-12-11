<?php

declare(strict_types=1);
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/brand_repository.php';
require_admin();
$pdo = db();
$id = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($id === false) {
    flash('error', 'Mã danh mục không hợp lệ.');
    redirect('admin/categories.php');
}
$stmt = $pdo->prepare('SELECT dm.*, (SELECT COUNT(*) FROM SAN_PHAM sp WHERE sp.MaDanhMuc = dm.MaDanhMuc) AS SoSanPham FROM DANH_MUC dm WHERE MaDanhMuc = ?');
$stmt->execute([$id]);
$category = $stmt->fetch();
if (!$category) {
    flash('error', 'Danh mục không tồn tại.');
    redirect('admin/categories.php');
}
$brands = laptech_product_brand_options($pdo, $id);
$pageTitle = 'Chi tiết danh mục';
$active = 'categories';
require __DIR__ . '/_layout_top.php';
?>
<div class="admin-top">
    <div>
        <h1><?= e($category['TenDanhMuc']) ?></h1>
        <p class="meta">#<?= (int) $id ?> · <?= $category['NhomDanhMuc'] === 'LAPTOP' ? 'Laptop' : 'Phụ kiện' ?> · <?= $category['TrangThai'] ? 'Hiển thị' : 'Ẩn' ?></p>
        <p><?= e($category['MoTa']) ?></p>
    </div>
    <div class="admin-actions">
        <a class="btn btn-outline" href="<?= e(url('admin/products.php?category=' . $id)) ?>">Xem sản phẩm</a>
        <a class="btn btn-outline" href="<?= e(url('admin/categories.php')) ?>">← Danh sách</a>
    </div>
</div>
<div class="admin-card">
    <h2>Thương hiệu trong danh mục</h2>
    <p class="meta"><?= count($brands) ?> thương hiệu · <?= (int) $category['SoSanPham'] ?> sản phẩm. Danh sách lấy từ thông tin thương hiệu của tất cả sản phẩm trong danh mục, kể cả sản phẩm đang ẩn.</p>
    <div class="table-wrap">
        <table class="data-table">
            <thead><tr><th>STT</th><th>Thương hiệu</th><th>Tổng sản phẩm</th><th>Đang hiển thị</th></tr></thead>
            <tbody>
            <?php if (!$brands): ?><tr><td colspan="4" class="empty">Chưa có thương hiệu trong dữ liệu sản phẩm của danh mục này.</td></tr><?php endif; ?>
            <?php foreach ($brands as $i => $brand): ?>
                <tr><td><?= $i + 1 ?></td><td><b><?= e($brand['TenThuongHieu']) ?></b></td><td><?= (int) $brand['SoSanPham'] ?></td><td><?= (int) $brand['SoDangHienThi'] ?></td></tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
