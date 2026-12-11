<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$pdo = db();
$promotions = $pdo->query(
    "SELECT km.*, COUNT(DISTINCT spkm.MaSanPham) AS SoSanPham,
            COUNT(DISTINCT ct.MaChiTiet) AS SoDongDaDung
     FROM KHUYEN_MAI km
     LEFT JOIN SAN_PHAM_KHUYEN_MAI spkm ON spkm.MaKhuyenMai = km.MaKhuyenMai
     LEFT JOIN CHI_TIET_DON_HANG ct ON ct.MaKhuyenMai = km.MaKhuyenMai
     GROUP BY km.MaKhuyenMai
     ORDER BY km.MaKhuyenMai DESC"
)->fetchAll();

$pageTitle = 'Quản lý khuyến mãi - LAPTECH';
$active = 'promotions';
require __DIR__ . '/_layout_top.php';
?>
<div class="admin-top">
    <div>
        <h1>Chương trình khuyến mãi</h1>
        <p class="meta">Giảm theo phần trăm hoặc số tiền, áp dụng theo hạng khách và từng sản phẩm. Mỗi dòng chỉ nhận một ưu đãi cao nhất.</p>
    </div>
    <a class="btn btn-primary" href="<?= e(url('admin/promotion_form.php')) ?>">+ Tạo khuyến mãi</a>
</div>
<div class="admin-card table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Chương trình</th>
                <th>Giảm giá</th>
                <th>Đối tượng</th>
                <th>Hiệu lực</th>
                <th>Sản phẩm</th>
                <th>Trạng thái</th>
                <th>Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($promotions as $promotion): ?>
                <?php
                $inTime = strtotime($promotion['NgayBatDau']) <= time()
                    && strtotime($promotion['NgayKetThuc']) >= time();
                $activeNow = (int) $promotion['TrangThai'] === 1 && $inTime;
                ?>
                <tr>
                    <td>
                        <b><?= e($promotion['TenKhuyenMai']) ?></b>
                        <div class="meta">#<?= (int) $promotion['MaKhuyenMai'] ?> · Đã áp dụng <?= (int) $promotion['SoDongDaDung'] ?> dòng đơn</div>
                    </td>
                    <td>
                        <?= $promotion['LoaiGiam'] === 'PHAN_TRAM'
                            ? e(rtrim(rtrim(number_format((float) $promotion['GiaTriGiam'], 2, '.', ''), '0'), '.')) . '%'
                            : money($promotion['GiaTriGiam']) ?>
                    </td>
                    <td><?= e(promotion_target_label($promotion['DoiTuongApDung'])) ?></td>
                    <td>
                        <div><?= e($promotion['NgayBatDau']) ?></div>
                        <div class="meta">Đến <?= e($promotion['NgayKetThuc']) ?></div>
                    </td>
                    <td><?= (int) $promotion['SoSanPham'] ?></td>
                    <td>
                        <span class="status <?= $activeNow ? 'on' : ((int)$promotion['TrangThai'] ? 'wait' : 'off') ?>">
                            <?= !$promotion['TrangThai'] ? 'Đã tắt' : ($activeNow ? 'Đang áp dụng' : 'Ngoài thời gian') ?>
                        </span>
                    </td>
                    <td>
                        <div class="admin-actions">
                            <a class="btn btn-outline btn-sm" href="<?= e(url('admin/promotion_form.php?id=' . $promotion['MaKhuyenMai'])) ?>">Sửa</a>
                            <form method="post" action="<?= e(url('admin/promotion_action.php')) ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= (int) $promotion['MaKhuyenMai'] ?>">
                                <input type="hidden" name="action" value="toggle">
                                <button class="btn btn-outline btn-sm" type="submit">
                                    <?= $promotion['TrangThai'] ? 'Tắt' : 'Bật' ?>
                                </button>
                            </form>
                            <?php if ((int) $promotion['SoDongDaDung'] === 0): ?>
                                <form method="post" action="<?= e(url('admin/promotion_action.php')) ?>" onsubmit="return confirm('Bạn muốn xóa chương trình chưa có trong đơn hàng này?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $promotion['MaKhuyenMai'] ?>">
                                    <input type="hidden" name="action" value="delete">
                                    <button class="btn btn-danger btn-sm" type="submit">Xóa</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$promotions): ?>
                <tr><td colspan="7" class="meta">Chưa có chương trình khuyến mãi.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
