<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/product_repository.php';
require_admin();

$pdo = db();
$categories = $pdo->query('SELECT MaDanhMuc, TenDanhMuc, TrangThai FROM DANH_MUC ORDER BY TenDanhMuc, MaDanhMuc')->fetchAll();
$selectedCategory = filter_var($_GET['category'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 0]]);
$selectedCategory = $selectedCategory === false ? 0 : (int) $selectedCategory;
$validCategoryIds = array_map(static fn(array $row): int => (int) $row['MaDanhMuc'], $categories);
if ($selectedCategory !== 0 && !in_array($selectedCategory, $validCategoryIds, true)) {
    $selectedCategory = 0;
}

$sql = "SELECT
            sp.*,
            dm.TenDanhMuc, dm.NhomDanhMuc,
            (
                SELECT COUNT(*)
                FROM QUY_CACH_SAN_PHAM qc
                WHERE qc.MaSanPham = sp.MaSanPham
            ) AS SoQuyCach,
            (
                SELECT MIN(GiaBan)
                FROM QUY_CACH_SAN_PHAM qc
                WHERE qc.MaSanPham = sp.MaSanPham
                  AND qc.TrangThai = 1
            ) AS GiaTu
        FROM SAN_PHAM sp
        JOIN DANH_MUC dm ON dm.MaDanhMuc = sp.MaDanhMuc";
$params = [];
if ($selectedCategory > 0) {
    $sql .= ' WHERE sp.MaDanhMuc = ?';
    $params[] = $selectedCategory;
}
$sql .= ' ORDER BY sp.MaSanPham DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$databaseIdentity = laptech_product_database_identity($pdo);
$checkId = filter_var($_GET['check_id'] ?? 0, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$checkId = $checkId === false ? 0 : (int)$checkId;
$checkedProduct = $checkId ? laptech_product_readback($pdo, $checkId) : null;

$pageTitle = 'Quản lý sản phẩm';
$active = 'products';
require __DIR__ . '/_layout_top.php';
?>
<div class="admin-top">
    <div>
        <h1>Sản phẩm & quy cách</h1>
        <p class="meta">Thông tin chung nằm ở SAN_PHAM; giá/tồn nằm ở QUY_CACH_SAN_PHAM.</p>
        <p class="meta">CSDL đang ghi: <b><?= e($databaseIdentity['db_name']) ?></b> · <?= e($databaseIdentity['server_name']) ?>:<?= (int) $databaseIdentity['server_port'] ?> · <?= e($databaseIdentity['server_version']) ?></p>
        <p class="meta">Kết nối cấu hình: <?= e(DB_HOST) ?>:<?= (int) DB_PORT ?> · Server ID: <?= (int)$databaseIdentity['server_id'] ?></p>
    </div>
    <a class="btn btn-primary" href="<?= e(url('admin/product_form.php')) ?>">+ Thêm sản phẩm</a>
</div>

<?php if ($checkId): ?>
<section class="admin-card" style="margin-bottom:16px">
    <h3>Kiểm tra database — sản phẩm #<?= $checkId ?></h3>
    <?php if ($checkedProduct): ?>
        <p><b>Đã tìm thấy trong SAN_PHAM:</b> <?= e($checkedProduct['product']['TenSanPham']) ?> · <?= e($checkedProduct['product']['ThuongHieu']) ?></p>
        <p class="meta">Số quy cách trong QUY_CACH_SAN_PHAM: <?= count($checkedProduct['variants']) ?></p>
        <?php foreach ($checkedProduct['variants'] as $variant): ?>
            <p class="meta">#<?= (int)$variant['MaQuyCach'] ?> · <?= e($variant['TenQuyCach']) ?> · <?= money($variant['GiaBan']) ?> · Tồn: <?= (int)$variant['SoLuongTon'] ?></p>
        <?php endforeach; ?>
    <?php else: ?>
        <div class="alert error">Không tìm thấy mã sản phẩm này trong SAN_PHAM của kết nối hiện tại.</div>
    <?php endif; ?>
    <p class="meta">Chép các lệnh dưới đây vào tab SQL của phpMyAdmin trên cùng máy chủ/cổng. Nếu kết quả khác, kiểm tra lại máy chủ và database đang xem.</p>
    <textarea class="form-textarea" rows="4" readonly aria-label="SQL kiểm tra sản phẩm" onclick="this.select()"><?= e(laptech_product_lookup_sql($databaseIdentity, $checkId)) ?></textarea>
    <a class="btn btn-outline btn-sm" href="<?= e(url('admin/products.php')) ?>">Đóng kiểm tra</a>
</section>
<?php endif; ?>

<form method="get" class="admin-card" style="margin-bottom:16px;display:flex;gap:12px;align-items:end;flex-wrap:wrap">
    <div class="form-group" style="margin:0;min-width:280px">
        <label for="product-category-filter">Lọc theo danh mục</label>
        <select id="product-category-filter" class="form-select" name="category" onchange="this.form.submit()">
            <option value="0">Tất cả danh mục</option>
            <?php foreach ($categories as $category): ?>
                <option value="<?= (int) $category['MaDanhMuc'] ?>" <?= $selectedCategory === (int) $category['MaDanhMuc'] ? 'selected' : '' ?>>
                    <?= e($category['TenDanhMuc']) ?><?= $category['TrangThai'] ? '' : ' (đang ẩn)' ?>
                </option>
            <?php endforeach; ?>
        </select>
    </div>
    <?php if ($selectedCategory > 0): ?>
        <a class="btn btn-outline" href="<?= e(url('admin/products.php')) ?>">Bỏ lọc</a>
    <?php endif; ?>
    <span class="meta"><?= count($rows) ?> sản phẩm phù hợp</span>
</form>

<div class="admin-card table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Ảnh</th>
                <th>Sản phẩm</th>
                <th>Danh mục</th>
                <th>Thương hiệu</th>
                <th>Giá bán</th>
                <th>Quy cách</th>
                <th>Trạng thái</th>
                <th>Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$rows): ?><tr><td colspan="8" class="empty">Không có sản phẩm trong danh mục đã chọn.</td></tr><?php endif; ?>
            <?php foreach ($rows as $r): ?>
            <tr id="product-<?= (int)$r['MaSanPham'] ?>">
                <td><img class="thumb" src="<?= e(url(laptech_product_image($r))) ?>"></td>
                <td><b><?= e($r['TenSanPham']) ?></b><div class="meta">#<?= (int) $r['MaSanPham'] ?></div></td>
                <td><?= e($r['TenDanhMuc']) ?></td>
                <td><?= e($r['ThuongHieu'] ?: '—') ?></td>
                <td><?= $r['GiaTu'] !== null ? money($r['GiaTu']) : '--' ?></td>
                <td><?= (int) $r['SoQuyCach'] ?></td>
                <td><span class="status <?= $r['TrangThai'] ? 'on' : 'off' ?>"><?= $r['TrangThai'] ? 'Hiển thị' : 'Ẩn' ?></span></td>
                <td>
                    <div class="admin-actions">
                        <a class="btn btn-outline btn-sm" href="<?= e(url('admin/product_form.php?id=' . $r['MaSanPham'])) ?>">Sửa</a>
                        <a class="btn btn-outline btn-sm" href="<?= e(url('admin/products.php?check_id=' . $r['MaSanPham'])) ?>">Kiểm tra DB</a>
                        <a class="btn btn-outline btn-sm" href="<?= e(url('admin/variants.php?product_id=' . $r['MaSanPham'])) ?>">Quy cách</a>
                        <form method="post" action="<?= e(url('admin/product_delete.php')) ?>" onsubmit="return confirm('Xóa sản phẩm này? Nếu đã có lịch sử đơn, hệ thống sẽ chuyển sang ẩn.')">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id" value="<?= (int) $r['MaSanPham'] ?>">
                            <button class="btn btn-danger btn-sm">Xóa</button>
                        </form>
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
