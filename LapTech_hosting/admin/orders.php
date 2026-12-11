<?php

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/order_workflow.php';

require_admin();

$pdo = db();
$rows = $pdo->query(
    'SELECT *
     FROM DON_HANG
     ORDER BY NgayDat DESC, MaDonHang DESC'
)->fetchAll();

$pageTitle = 'Quản lý đơn hàng';
$active = 'orders';
require __DIR__ . '/_layout_top.php';
?>
<div class="admin-top">
    <div>
        <h1>Đơn hàng COD</h1>
        <p class="meta">
            Đơn mới chờ Admin xác nhận. Khách hoàn hàng phải gửi yêu cầu; chỉ khi Admin xác nhận hoàn thì tồn kho mới được cộng lại.
        </p>
    </div>
</div>

<div class="admin-card table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Mã</th>
                <th>Người nhận</th>
                <th>Ngày</th>
                <th>Tổng</th>
                <th>Trạng thái</th>
                <th>Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!$rows): ?>
                <tr><td colspan="6" class="empty">Chưa có đơn hàng nào.</td></tr>
            <?php endif; ?>
            <?php foreach ($rows as $row): ?>
                <tr>
                    <td>#<?= (int) $row['MaDonHang'] ?></td>
                    <td>
                        <b><?= e($row['HoTenNguoiNhan']) ?></b>
                        <div class="meta"><?= e($row['SoDienThoai']) ?></div>
                    </td>
                    <td><?= e($row['NgayDat']) ?></td>
                    <td><?= money($row['TongTien']) ?></td>
                    <td><?= e(order_status_label((int) $row['TrangThai'])) ?></td>
                    <td>
                        <div class="admin-actions order-actions">
                            <a
                                class="btn btn-outline btn-sm"
                                href="<?= e(url('admin/order_detail.php?id=' . $row['MaDonHang'])) ?>"
                            >
                                Chi tiết
                            </a>

                            <?php
                            $nextStatuses = order_next_statuses((int) $row['TrangThai'], 'admin');
                            $primaryStatus = in_array(1, $nextStatuses, true) ? 1
                                : (in_array(2, $nextStatuses, true) ? 2 : null);
                            ?>
                            <?php if ($primaryStatus !== null): ?>
                                <form method="post" action="<?= e(url('admin/order_status.php')) ?>"
                                      onsubmit="return confirm('<?= $primaryStatus === 1 ? 'Xác nhận đơn này và trừ tồn kho?' : 'Đánh dấu đơn này đã hoàn thành?' ?>')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $row['MaDonHang'] ?>">
                                    <input type="hidden" name="status" value="<?= $primaryStatus ?>">
                                    <button class="btn btn-primary btn-sm" type="submit"><?= $primaryStatus === 1 ? 'Xác nhận đơn' : 'Hoàn thành' ?></button>
                                </form>
                            <?php endif; ?>
                            <?php if (in_array(3, $nextStatuses, true)): ?>
                                <a class="btn btn-outline btn-sm" href="<?= e(url('admin/order_detail.php?id=' . (int) $row['MaDonHang'] . '#xu-ly-don')) ?>">Hủy đơn</a>
                            <?php elseif (in_array(4, $nextStatuses, true)): ?>
                                <form method="post" action="<?= e(url('admin/order_status.php')) ?>" onsubmit="return confirm('Xác nhận hoàn hàng và cộng lại tồn kho cho đơn này?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $row['MaDonHang'] ?>">
                                    <input type="hidden" name="status" value="4">
                                    <button class="btn btn-primary btn-sm" type="submit">Xác nhận hoàn hàng</button>
                                </form>
                            <?php elseif ($primaryStatus === null): ?>
                                <span class="meta">Đã kết thúc</span>
                            <?php endif; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
