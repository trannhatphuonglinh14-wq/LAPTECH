<?php

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/order_workflow.php';

require_admin();

$pdo = db();
$idInput = $_GET['id'] ?? '';
$orderId = is_string($idInput)
    ? filter_var($idInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
    : false;

$stmt = $pdo->prepare('SELECT * FROM DON_HANG WHERE MaDonHang = ?');
$stmt->execute([$orderId ?: 0]);
$order = $stmt->fetch();

if (!$order) {
    flash('error', 'Không tìm thấy đơn hàng.');
    redirect('admin/orders.php');
}

$stmt = $pdo->prepare(
    "SELECT
        ct.*,
        qc.TenQuyCach,
        qc.MauSac,
        sp.TenSanPham
     FROM CHI_TIET_DON_HANG ct
     JOIN QUY_CACH_SAN_PHAM qc ON qc.MaQuyCach = ct.MaQuyCach
     JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
     WHERE ct.MaDonHang = ?
     ORDER BY ct.MaChiTiet"
);
$stmt->execute([$orderId]);
$lines = $stmt->fetchAll();

$pageTitle = 'Chi tiết đơn #' . $orderId;
$active = 'orders';
require __DIR__ . '/_layout_top.php';
?>
<div class="admin-top">
    <div>
        <h1>Đơn hàng #<?= $orderId ?></h1>
        <p class="meta">
            <?= e($order['NgayDat']) ?> • <?= e(order_status_label((int) $order['TrangThai'])) ?>
        </p>
    </div>
    <a class="btn btn-outline" href="<?= e(url('admin/orders.php')) ?>">← Danh sách đơn</a>
</div>

<?php
$orderStatus = (int) $order['TrangThai'];
$nextStatuses = order_next_statuses($orderStatus, 'admin');
$primaryStatus = in_array(1, $nextStatuses, true) ? 1
    : (in_array(2, $nextStatuses, true) ? 2
    : (in_array(4, $nextStatuses, true) ? 4 : null));
$canCancel = in_array(3, $nextStatuses, true);
$primaryLabel = match ($primaryStatus) {
    1 => 'Xác nhận đơn hàng',
    2 => 'Đánh dấu đã hoàn thành',
    4 => 'Xác nhận hoàn hàng',
    default => '',
};
$primaryConfirm = match ($primaryStatus) {
    1 => 'Xác nhận đơn hàng này và trừ tồn kho?',
    2 => 'Đánh dấu đơn hàng này đã hoàn thành?',
    4 => 'Xác nhận yêu cầu hoàn hàng và cộng toàn bộ số lượng trở lại kho?',
    default => '',
};
?>
<?php if ($nextStatuses): ?>
    <div class="admin-card order-status-card" id="xu-ly-don">
        <h3>Xử lý đơn hàng</h3>
        <p class="meta">
            <?php if ($orderStatus === 0): ?>
                Đơn chưa trừ tồn kho. Khi Admin xác nhận, hệ thống kiểm tra lại hàng và trừ số lượng của toàn bộ đơn.
            <?php elseif ($orderStatus === 5): ?>
                Khách đã gửi yêu cầu hoàn hàng. Tồn kho vẫn đang bị trừ; chỉ nút “Xác nhận hoàn hàng” mới cộng hàng trở lại kho.
            <?php else: ?>
                Đơn đã trừ tồn kho. Hoàn thành đơn không trừ thêm; hủy hợp lệ sẽ cộng lại đúng số lượng đã trừ.
            <?php endif; ?>
        </p>
        <?php if ($primaryStatus !== null): ?>
            <form method="post" action="<?= e(url('admin/order_status.php')) ?>" class="order-primary-action"
                  onsubmit="return confirm('<?= e($primaryConfirm) ?>')">
                <?= csrf_field() ?>
                <input type="hidden" name="id" value="<?= (int) $order['MaDonHang'] ?>">
                <input type="hidden" name="status" value="<?= $primaryStatus ?>">
                <input type="hidden" name="return_to" value="detail">
                <button class="btn btn-primary" type="submit"><?= e($primaryLabel) ?></button>
            </form>
        <?php endif; ?>
        <?php if ($canCancel): ?>
            <details class="order-reversal-details" <?= $primaryStatus === null ? 'open' : '' ?>>
                <summary>Hủy đơn hàng</summary>
                <form method="post" action="<?= e(url('admin/order_status.php')) ?>"
                      onsubmit="return confirm('Hủy toàn bộ đơn hàng này?')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= (int) $order['MaDonHang'] ?>">
                    <input type="hidden" name="status" value="3">
                    <input type="hidden" name="return_to" value="detail">
                    <div class="form-group">
                        <label for="admin-order-reason">Lý do hủy đơn</label>
                        <textarea class="form-textarea" id="admin-order-reason" name="reason" rows="3" maxlength="500" required
                                  placeholder="Nhập lý do (tối đa 500 ký tự)"></textarea>
                    </div>
                    <button class="btn btn-danger" type="submit">Xác nhận hủy đơn</button>
                </form>
            </details>
        <?php endif; ?>
    </div>
<?php endif; ?>

<?php if (!empty($order['LyDoHuyHoan'])): ?>
    <div class="admin-card order-status-card">
        <h3><?= $orderStatus === 5 ? 'Khách yêu cầu hoàn hàng' : ($orderStatus === 4 ? 'Đã xác nhận hoàn hàng' : 'Đơn đã hủy') ?></h3>
        <p class="order-reason-text"><?= e($order['LyDoHuyHoan']) ?></p>
        <?php if (in_array($orderStatus, [4, 5], true)): ?>
            <p class="meta">Khách gửi yêu cầu: <?= e($order['NgayYeuCauHoan'] ?? '') ?></p>
            <?php if ($orderStatus === 4): ?><p class="meta">Admin xác nhận hoàn: <?= e($order['NgayHuyHoan'] ?? '') ?></p><?php endif; ?>
        <?php else: ?>
            <p class="meta">
                Người thực hiện: <?= ($order['NguoiHuyHoan'] ?? '') === 'ADMIN' ? 'Admin' : 'Khách hàng' ?>
                · <?= e($order['NgayHuyHoan'] ?? '') ?>
            </p>
        <?php endif; ?>
        <p class="meta"><?= $orderStatus === 5 ? 'Chưa hoàn tồn kho.' : 'Tồn kho đã được xử lý theo trạng thái đơn.' ?></p>
    </div>
<?php endif; ?>
<div class="account-grid">
    <div class="admin-card">
        <h3>Người nhận</h3>
        <p><b><?= e($order['HoTenNguoiNhan']) ?></b></p>
        <p><?= e($order['SoDienThoai']) ?></p>
        <p><?= e($order['DiaChiGiao']) ?></p>
        <?php if ($order['GhiChu']): ?>
            <p class="meta">Ghi chú: <?= e($order['GhiChu']) ?></p>
        <?php endif; ?>
        <?php if (!empty($order['NgayXacNhan'])): ?>
            <p class="meta">Admin xác nhận lúc: <?= e($order['NgayXacNhan']) ?></p>
        <?php endif; ?>
    </div>

    <div class="admin-card">
        <h3>Thanh toán</h3>
        <p>Giá gốc: <b><?= money($order['TongTienGoc']) ?></b></p>
        <p>Giảm: <b>-<?= money($order['TongGiam']) ?></b></p>
        <p class="price">COD: <?= money($order['TongTien']) ?></p>
    </div>
</div>

<div class="admin-card table-wrap account-orders">
    <table class="data-table">
        <thead>
            <tr>
                <th>Sản phẩm</th>
                <th>Quy cách</th>
                <th>SL</th>
                <th>Đơn giá gốc</th>
                <th>Giảm</th>
                <th>Đơn giá</th>
                <th>Thành tiền</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($lines as $line): ?>
                <tr>
                    <td><?= e($line['TenSanPham']) ?></td>
                    <td>
                        <?= e($line['TenQuyCach']) ?>
                        <?php if ($line['MauSac']): ?>
                            <div class="meta"><?= e($line['MauSac']) ?></div>
                        <?php endif; ?>
                    </td>
                    <td><?= (int) $line['SoLuong'] ?></td>
                    <td><?= money($line['DonGiaGoc']) ?></td>
                    <td>-<?= money($line['SoTienGiam']) ?></td>
                    <td><?= money($line['DonGia']) ?></td>
                    <td><b><?= money($line['ThanhTien']) ?></b></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
