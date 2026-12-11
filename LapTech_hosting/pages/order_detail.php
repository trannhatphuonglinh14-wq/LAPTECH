<?php

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/order_workflow.php';

// Liên kết của khách vãng lai chứa khóa riêng; không gửi khóa sang website khác.
header('Referrer-Policy: same-origin');
header('Cache-Control: private, no-store');

$pdo = db();
$user = current_user();
$accountId = $user && !is_admin() ? (int) $user['id'] : null;
$idInput = $_GET['id'] ?? '';
$orderId = is_string($idInput)
    ? filter_var($idInput, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
    : false;
$tokenInput = $_GET['token'] ?? '';
$guestToken = is_string($tokenInput) && preg_match('/\A[a-f0-9]{64}\z/', $tokenInput)
    ? $tokenInput : '';

$stmt = $pdo->prepare(
    'SELECT *
     FROM DON_HANG
     WHERE MaDonHang = ?'
);
$stmt->execute([$orderId ?: 0]);
$order = $stmt->fetch();

if (!$order || is_admin() || !order_customer_can_access($order, $accountId, $guestToken)) {
    http_response_code(404);
    $pageTitle = 'Không tìm thấy đơn hàng - LAPTECH';
    require __DIR__ . '/../includes/header.php';
    ?>
    <section class="section">
        <div class="container">
            <div class="empty">
                <h2>Không tìm thấy đơn hàng</h2>
                <p>Vui lòng đăng nhập đúng tài khoản hoặc mở liên kết riêng được cung cấp khi đặt hàng.</p>
                <a class="btn btn-outline" href="<?= e(url($accountId ? 'pages/account.php' : 'index.php')) ?>">Quay lại</a>
            </div>
        </div>
    </section>
    <?php
    require __DIR__ . '/../includes/footer.php';
    exit;
}

$orderStatus = (int) $order['TrangThai'];
$isGuestOrder = $order['MaTaiKhoan'] === null;
$customerNext = order_next_statuses($orderStatus, 'customer');
$canCancel = in_array(3, $customerNext, true);
$canReturn = in_array(5, $customerNext, true);
$statusDescription = match ($orderStatus) {
    0 => 'Đơn đang chờ cửa hàng xác nhận. Bạn có thể hủy đơn trong thời gian này.',
    1 => 'Đơn đã được cửa hàng xác nhận và đang được xử lý. Bạn có thể hủy trước khi đơn hoàn thành.',
    2 => 'Đơn đã hoàn thành. Nếu cần trả hàng, bạn có thể gửi yêu cầu hoàn toàn bộ đơn. Kho chỉ được cộng lại sau khi Admin xác nhận.',
    3 => 'Đơn đã hủy và sẽ không tiếp tục được xử lý.',
    4 => 'Đơn đã được Admin xác nhận hoàn hàng và tồn kho đã được hoàn lại.',
    5 => 'Yêu cầu hoàn hàng đã được gửi và đang chờ Admin xác nhận. Tồn kho chưa được cộng lại.',
    default => '',
};

$stmt = $pdo->prepare(
    "SELECT
        ct.*,
        qc.TenQuyCach,
        qc.MauSac,
        sp.TenSanPham,
        dg.MaDanhGia,
        dg.TrangThai AS TrangThaiDanhGia
     FROM CHI_TIET_DON_HANG ct
     JOIN QUY_CACH_SAN_PHAM qc ON qc.MaQuyCach = ct.MaQuyCach
     JOIN SAN_PHAM sp ON sp.MaSanPham = qc.MaSanPham
     LEFT JOIN DANH_GIA dg ON dg.MaChiTiet = ct.MaChiTiet
     WHERE ct.MaDonHang = ?
     ORDER BY ct.MaChiTiet"
);
$stmt->execute([$orderId]);
$lines = $stmt->fetchAll();

$pageTitle = 'Chi tiết đơn #' . $orderId . ' - LAPTECH';
require __DIR__ . '/../includes/header.php';
?>
<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Đơn hàng #<?= $orderId ?></h2>
                <p>
                    <?= e($order['NgayDat']) ?> •
                    <b><?= e(order_status_label((int) $order['TrangThai'])) ?></b>
                </p>
            </div>
            <a class="btn btn-outline" href="<?= e(url($isGuestOrder ? 'index.php' : 'pages/account.php#don-hang')) ?>">
                <?= $isGuestOrder ? '← Trang chủ' : '← Đơn hàng của tôi' ?>
            </a>
        </div>

        <div class="note order-workflow-note">
            <p><?= e($statusDescription) ?></p>
            <?php if ($isGuestOrder): ?>
                <p>Lưu lại liên kết trang này để xem, hủy hoặc gửi yêu cầu hoàn hàng. Đây là liên kết riêng của bạn, không chia sẻ cho người khác.</p>
            <?php endif; ?>
        </div>

        <div class="account-grid">
            <div class="admin-card">
                <h3>Thông tin nhận hàng</h3>
                <p><b><?= e($order['HoTenNguoiNhan']) ?></b></p>
                <p><?= e($order['SoDienThoai']) ?></p>
                <p><?= e($order['DiaChiGiao']) ?></p>
                <?php if ($order['GhiChu']): ?>
                    <p class="meta">Ghi chú: <?= e($order['GhiChu']) ?></p>
                <?php endif; ?>
            </div>

            <div class="admin-card">
                <h3>Tổng thanh toán</h3>
                <p>Giá gốc: <b><?= money($order['TongTienGoc']) ?></b></p>
                <p>Khuyến mãi: <b>-<?= money($order['TongGiam']) ?></b></p>
                <p class="price">COD: <?= money($order['TongTien']) ?></p>
            </div>
        </div>

        <?php if (!empty($order['LyDoHuyHoan'])): ?>
            <div class="admin-card account-orders">
                <h3><?= in_array($orderStatus, [4, 5], true) ? 'Thông tin yêu cầu hoàn hàng' : 'Thông tin hủy đơn' ?></h3>
                <p class="order-reason-text"><?= e($order['LyDoHuyHoan']) ?></p>
                <p class="meta">
                    <?= ($order['NguoiHuyHoan'] ?? '') === 'ADMIN' ? 'Cửa hàng' : 'Khách hàng' ?>
                    · <?= e($orderStatus === 5 ? ($order['NgayYeuCauHoan'] ?? '') : ($order['NgayHuyHoan'] ?? '')) ?>
                </p>
            </div>
        <?php endif; ?>

        <?php if ($canCancel || $canReturn): ?>
            <div class="admin-card account-orders order-customer-action" id="xu-ly-don">
                <h3><?= $canCancel ? 'Hủy đơn hàng' : 'Yêu cầu hoàn hàng' ?></h3>
                <p class="meta">
                    <?= $canCancel
                        ? 'Thao tác hủy áp dụng cho toàn bộ đơn hàng. Vui lòng cho cửa hàng biết lý do.'
                        : 'Yêu cầu hoàn áp dụng cho toàn bộ sản phẩm và số lượng trong đơn. Sau khi gửi, Admin sẽ xem xét và xác nhận trước khi hoàn kho.' ?>
                </p>
                <form method="post" action="<?= e(url('pages/order_action.php')) ?>"
                      onsubmit="return confirm('<?= $canCancel ? 'Bạn muốn hủy toàn bộ đơn hàng này?' : 'Bạn muốn gửi yêu cầu hoàn toàn bộ sản phẩm trong đơn hàng này?' ?>')">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id" value="<?= $orderId ?>">
                    <input type="hidden" name="action" value="<?= $canCancel ? 'cancel' : 'return' ?>">
                    <?php if ($isGuestOrder): ?>
                        <input type="hidden" name="token" value="<?= e($guestToken) ?>">
                    <?php endif; ?>
                    <div class="form-group">
                        <label for="order-reason"><?= $canCancel ? 'Lý do hủy đơn' : 'Lý do yêu cầu hoàn' ?></label>
                        <textarea class="form-textarea" id="order-reason" name="reason" rows="3" maxlength="500" required
                                  placeholder="Nhập lý do (tối đa 500 ký tự)"></textarea>
                    </div>
                    <button class="btn <?= $canCancel ? 'btn-danger' : 'btn-outline' ?>" type="submit">
                        <?= $canCancel ? 'Xác nhận hủy đơn' : 'Gửi yêu cầu hoàn hàng' ?>
                    </button>
                </form>
            </div>
        <?php endif; ?>

        <div class="admin-card table-wrap account-orders">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>Sản phẩm</th>
                        <th>Quy cách</th>
                        <th>SL</th>
                        <th>Đơn giá</th>
                        <th>Thành tiền</th>
                        <th>Đánh giá</th>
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
                            <td><?= money($line['DonGia']) ?></td>
                            <td><b><?= money($line['ThanhTien']) ?></b></td>
                            <td>
                                <?php if (!$isGuestOrder && $orderStatus === 2): ?>
                                    <?php if ($line['MaDanhGia'] !== null): ?>
                                        <span class="status <?= (int)$line['TrangThaiDanhGia'] === 1 ? 'on' : 'wait' ?>">
                                            <?= e(review_status_label((int)$line['TrangThaiDanhGia'])) ?>
                                        </span>
                                    <?php else: ?>
                                        <a class="btn btn-outline btn-sm" href="<?= e(url('pages/review.php?line_id=' . $line['MaChiTiet'])) ?>">Đánh giá</a>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <small class="meta"><?= $isGuestOrder ? 'Đơn khách vãng lai' : ($orderStatus < 2 ? 'Khi hoàn thành' : 'Đơn đã kết thúc') ?></small>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
