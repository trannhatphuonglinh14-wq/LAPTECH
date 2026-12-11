<?php

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/order_workflow.php';

require_customer();

$pdo = db();
$accountId = (int) current_user()['id'];

$stmt = $pdo->prepare(
    "SELECT tk.*, vt.TenVaiTro
     FROM TAI_KHOAN tk
     JOIN VAI_TRO vt ON vt.MaVaiTro = tk.MaVaiTro
     WHERE tk.MaTaiKhoan = ?"
);
$stmt->execute([$accountId]);
$account = $stmt->fetch();

$stmt = $pdo->prepare(
    'SELECT *
     FROM DIA_CHI_TAI_KHOAN
     WHERE MaTaiKhoan = ?
     ORDER BY MacDinh DESC, MaDiaChi DESC'
);
$stmt->execute([$accountId]);
$addresses = $stmt->fetchAll();

$stmt = $pdo->prepare(
    'SELECT *
     FROM DON_HANG
     WHERE MaTaiKhoan = ?
     ORDER BY NgayDat DESC, MaDonHang DESC'
);
$stmt->execute([$accountId]);
$orders = $stmt->fetchAll();

$pageTitle = 'Tài khoản - LAPTECH';
require __DIR__ . '/../includes/header.php';
?>
<section class="section">
    <div class="container">
        <div class="section-head">
            <div>
                <h2>Xin chào, <?= e($account['HoTen']) ?></h2>
                <p>
                    Vai trò hiện tại:
                    <b><?= e($account['TenVaiTro']) ?></b>
                </p>
            </div>
        </div>

        <div class="account-grid">
            <div class="admin-card">
                <div class="card-title-row">
                    <div>
                        <h3>Thông tin tài khoản</h3>
                        <p class="meta">Số điện thoại là thông tin đăng ký chính.</p>
                    </div>
                    <a class="btn btn-outline btn-sm" href="<?= e(url('pages/profile.php')) ?>">
                        Sửa thông tin
                    </a>
                </div>

                <dl class="profile-list">
                    <div>
                        <dt>Họ tên</dt>
                        <dd><?= e($account['HoTen']) ?></dd>
                    </div>
                    <div>
                        <dt>Số điện thoại</dt>
                        <dd>
                            <?= e($account['SoDienThoai']) ?>
                            <span class="status on">Đã xác minh</span>
                        </dd>
                    </div>
                    <div>
                        <dt>Email</dt>
                        <dd><?= e($account['Email'] ?: 'Chưa bổ sung') ?></dd>
                    </div>
                </dl>
            </div>

            <div class="admin-card" id="dia-chi">
                <div class="card-title-row">
                    <div>
                        <h3>Địa chỉ đã lưu</h3>
                        <p class="meta">Có thể lưu nhiều địa chỉ và chọn nhanh khi đặt hàng.</p>
                    </div>
                    <a class="btn btn-primary btn-sm" href="<?= e(url('pages/address_form.php')) ?>">
                        + Thêm địa chỉ
                    </a>
                </div>

                <?php if (!$addresses): ?>
                    <div class="empty compact">
                        Chưa có địa chỉ nào được lưu.
                    </div>
                <?php else: ?>
                    <div class="address-list">
                        <?php foreach ($addresses as $address): ?>
                            <div class="address-card">
                                <div>
                                    <b><?= e($address['TenNguoiNhan']) ?></b>
                                    <?php if ($address['MacDinh']): ?>
                                        <span class="status on">Mặc định</span>
                                    <?php endif; ?>
                                    <div class="meta">
                                        <?= e($address['SoDienThoai']) ?>
                                    </div>
                                    <div><?= e($address['DiaChi']) ?></div>
                                </div>

                                <div class="admin-actions">
                                    <a
                                        class="btn btn-outline btn-sm"
                                        href="<?= e(url('pages/address_form.php?id=' . $address['MaDiaChi'])) ?>"
                                    >
                                        Sửa
                                    </a>

                                    <?php if (!$address['MacDinh']): ?>
                                        <form method="post" action="<?= e(url('pages/address_default.php')) ?>">
                                            <?= csrf_field() ?>
                                            <input type="hidden" name="id" value="<?= (int) $address['MaDiaChi'] ?>">
                                            <button class="btn btn-outline btn-sm">Đặt mặc định</button>
                                        </form>
                                    <?php endif; ?>

                                    <form
                                        method="post"
                                        action="<?= e(url('pages/address_delete.php')) ?>"
                                        onsubmit="return confirm('Xóa địa chỉ này?')"
                                    >
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="id" value="<?= (int) $address['MaDiaChi'] ?>">
                                        <button class="btn btn-danger btn-sm">Xóa</button>
                                    </form>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="admin-card account-orders" id="don-hang">
            <div class="card-title-row">
                <div>
                    <h3>Đơn hàng của tôi</h3>
                    <p class="meta">Đơn đã đặt bằng tài khoản này. Bạn có thể hủy trước khi hoàn thành hoặc gửi yêu cầu hoàn sau khi đơn đã hoàn thành.</p>
                </div>
            </div>

            <?php if (!$orders): ?>
                <div class="empty">Chưa có đơn nào gắn với tài khoản này.</div>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Mã đơn</th>
                                <th>Ngày đặt</th>
                                <th>Tổng tiền</th>
                                <th>Trạng thái</th>
                                <th>Thao tác</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($orders as $order): ?>
                                <tr>
                                    <td>#<?= (int) $order['MaDonHang'] ?></td>
                                    <td><?= e($order['NgayDat']) ?></td>
                                    <td><b><?= money($order['TongTien']) ?></b></td>
                                    <td><?= e(order_status_label((int) $order['TrangThai'])) ?></td>
                                    <td>
                                        <div class="admin-actions order-account-actions">
                                        <a
                                            class="btn btn-outline btn-sm"
                                            href="<?= e(url('pages/order_detail.php?id=' . $order['MaDonHang'])) ?>"
                                        >
                                            Xem chi tiết
                                        </a>
                                        <?php $customerNext = order_next_statuses((int) $order['TrangThai'], 'customer'); ?>
                                        <?php if (in_array(3, $customerNext, true) || in_array(5, $customerNext, true)): ?>
                                            <a class="btn btn-outline btn-sm"
                                               href="<?= e(url('pages/order_detail.php?id=' . (int) $order['MaDonHang'] . '#xu-ly-don')) ?>">
                                                <?= in_array(3, $customerNext, true) ? 'Hủy đơn' : 'Yêu cầu hoàn' ?>
                                            </a>
                                        <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
