<?php

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/brand_repository.php';

require_admin();

$pdo = db();
$rows = $pdo->query(
    "SELECT dm.*,
        (SELECT COUNT(*) FROM SAN_PHAM sp WHERE sp.MaDanhMuc = dm.MaDanhMuc) AS SoSanPham
     FROM DANH_MUC dm ORDER BY dm.MaDanhMuc"
)->fetchAll();
$brandCounts = [];
foreach (laptech_product_brand_options($pdo) as $brand) {
    $categoryId = (int)$brand['MaDanhMuc'];
    $brandCounts[$categoryId] = ($brandCounts[$categoryId] ?? 0) + 1;
}
foreach ($rows as &$row) $row['SoThuongHieu'] = $brandCounts[(int)$row['MaDanhMuc']] ?? 0;
unset($row);

$pageTitle = 'Quản lý danh mục';
$active = 'categories';
require __DIR__ . '/_layout_top.php';
?>
<div class="admin-top">
    <div>
        <h1>Quản lý danh mục</h1>
        <p class="meta">
            Thêm, sửa và ẩn/hiện danh mục theo đúng quy trình trong luận văn.
        </p>
    </div>

    <a class="btn btn-primary" href="<?= e(url('admin/category_form.php')) ?>">
        + Thêm danh mục
    </a>
</div>

<div class="admin-card table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Mã</th>
                <th>Tên danh mục</th>
                <th>Mô tả</th>
                <th>Sản phẩm</th>
                <th>Thương hiệu</th>
                <th>Trạng thái</th>
                <th>Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td>#<?= (int) $row['MaDanhMuc'] ?></td>
                    <td><b><?= e($row['TenDanhMuc']) ?></b></td>
                    <td><?= e($row['MoTa']) ?></td>
                    <td><?= (int) $row['SoSanPham'] ?></td>
                    <td><?= (int) $row['SoThuongHieu'] ?></td>
                    <td>
                        <span class="status <?= $row['TrangThai'] ? 'on' : 'off' ?>">
                            <?= $row['TrangThai'] ? 'Hiển thị' : 'Ẩn' ?>
                        </span>
                    </td>
                    <td>
                        <div class="admin-actions">
                            <a class="btn btn-outline btn-sm" href="<?= e(url('admin/category_detail.php?id=' . $row['MaDanhMuc'])) ?>">Chi tiết</a>
                            <a
                                class="btn btn-outline btn-sm"
                                href="<?= e(url('admin/category_form.php?id=' . $row['MaDanhMuc'])) ?>"
                            >
                                Sửa
                            </a>

                            <form method="post" action="<?= e(url('admin/category_status.php')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $row['MaDanhMuc'] ?>">
                                <input
                                    type="hidden"
                                    name="status"
                                    value="<?= $row['TrangThai'] ? 0 : 1 ?>"
                                >
                                <button class="btn btn-outline btn-sm">
                                    <?= $row['TrangThai'] ? 'Ẩn' : 'Hiện' ?>
                                </button>
                            </form>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
