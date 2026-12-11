<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$pdo = db();
$filter = (string) ($_GET['status'] ?? 'all');
$statuses = ['all', '0', '1', '2'];
if (!in_array($filter, $statuses, true)) {
    $filter = 'all';
}
$sql = "SELECT dg.*, tk.HoTen, tk.SoDienThoai, sp.TenSanPham,
               qc.TenQuyCach, dh.MaDonHang, dh.TrangThai AS TrangThaiDon
        FROM DANH_GIA dg
        JOIN TAI_KHOAN tk ON tk.MaTaiKhoan = dg.MaTaiKhoan
        JOIN CHI_TIET_DON_HANG ct ON ct.MaChiTiet = dg.MaChiTiet
        JOIN DON_HANG dh ON dh.MaDonHang = ct.MaDonHang
        JOIN QUY_CACH_SAN_PHAM qc ON qc.MaQuyCach = ct.MaQuyCach
        JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham";
$params = [];
if ($filter !== 'all') {
    $sql .= ' WHERE dg.TrangThai = ?';
    $params[] = (int) $filter;
}
$sql .= ' ORDER BY dg.NgayDanhGia DESC, dg.MaDanhGia DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reviews = $stmt->fetchAll();

$pageTitle = 'Duyệt đánh giá - LAPTECH';
$active = 'reviews';
require __DIR__ . '/_layout_top.php';
?>
<div class="admin-top">
    <div>
        <h1>Đánh giá khách hàng</h1>
        <p class="meta">Admin chỉ duyệt, ẩn hoặc từ chối; không chỉnh sửa nội dung và số sao của khách.</p>
    </div>
</div>
<nav class="search-filter-chips panel-filters" aria-label="Lọc trạng thái đánh giá">
    <?php foreach (['all' => 'Tất cả', '0' => 'Chờ duyệt', '1' => 'Đang hiển thị', '2' => 'Đã ẩn'] as $status => $label): ?>
        <a class="filter-chip <?= $filter === (string) $status ? 'active' : '' ?>" href="<?= e(url('admin/reviews.php?status=' . $status)) ?>"><?= e($label) ?></a>
    <?php endforeach; ?>
</nav>
<div class="admin-card table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Khách hàng / đơn</th>
                <th>Sản phẩm</th>
                <th>Đánh giá</th>
                <th>Trạng thái</th>
                <th>Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($reviews as $review): ?>
                <tr>
                    <td>
                        <b><?= e($review['HoTen']) ?></b>
                        <div class="meta"><?= e($review['SoDienThoai']) ?></div>
                        <a class="meta" href="<?= e(url('admin/order_detail.php?id=' . $review['MaDonHang'])) ?>">Đơn #<?= (int) $review['MaDonHang'] ?></a>
                    </td>
                    <td>
                        <b><?= e($review['TenSanPham']) ?></b>
                        <div class="meta"><?= e($review['TenQuyCach']) ?></div>
                    </td>
                    <td class="review-cell">
                        <b class="review-stars"><?= str_repeat('★', (int) $review['SoSao']) ?></b>
                        <p><?= nl2br(e($review['NoiDung'] ?? '')) ?></p>
                        <div class="meta"><?= e($review['NgayDanhGia']) ?></div>
                    </td>
                    <td><span class="status <?= (int)$review['TrangThai'] === 1 ? 'on' : ((int)$review['TrangThai'] === 0 ? 'wait' : 'off') ?>"><?= e(review_status_label((int) $review['TrangThai'])) ?></span></td>
                    <td>
                        <div class="admin-actions">
                            <?php foreach ([1 => 'Duyệt', 2 => 'Ẩn'] as $status => $label): ?>
                                <?php if ((int) $review['TrangThai'] !== $status): ?>
                                    <form method="post" action="<?= e(url('admin/review_action.php')) ?>">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $review['MaDanhGia'] ?>">
                                        <input type="hidden" name="status" value="<?= $status ?>">
                                        <button class="btn btn-outline btn-sm" type="submit"><?= e($label) ?></button>
                                    </form>
                                <?php endif; ?>
                            <?php endforeach; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$reviews): ?>
                <tr><td colspan="5">Chưa có đánh giá phù hợp bộ lọc.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
