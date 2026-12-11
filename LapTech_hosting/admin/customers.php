<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';
require_admin();

$pdo = db();
$q = trim((string) ($_GET['q'] ?? ''));
if (text_length($q) > 80) {
    $q = function_exists('mb_substr') ? mb_substr($q, 0, 80, 'UTF-8') : substr($q, 0, 80);
}
$sql = "SELECT tk.MaTaiKhoan, tk.HoTen, tk.SoDienThoai, tk.Email,
               tk.TrangThai, tk.DaXacMinhSDT, vt.TenVaiTro,
               COUNT(DISTINCT dh.MaDonHang) AS SoDon,
               COUNT(DISTINCT dg.MaDanhGia) AS SoDanhGia
        FROM TAI_KHOAN tk
        JOIN VAI_TRO vt ON vt.MaVaiTro = tk.MaVaiTro
        LEFT JOIN DON_HANG dh ON dh.MaTaiKhoan = tk.MaTaiKhoan
        LEFT JOIN DANH_GIA dg ON dg.MaTaiKhoan = tk.MaTaiKhoan
        WHERE vt.TenVaiTro IN ('KHACH_THUONG', 'KHACH_VIP')";
$params = [];
if ($q !== '') {
    $sql .= ' AND (tk.HoTen LIKE ? OR tk.SoDienThoai LIKE ? OR tk.Email LIKE ?)';
    $like = '%' . str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $q) . '%';
    $params = [$like, $like, $like];
    $sql = str_replace('tk.HoTen LIKE ?', "tk.HoTen LIKE ? ESCAPE '!'", $sql);
    $sql = str_replace('tk.SoDienThoai LIKE ?', "tk.SoDienThoai LIKE ? ESCAPE '!'", $sql);
    $sql = str_replace('tk.Email LIKE ?', "tk.Email LIKE ? ESCAPE '!'", $sql);
}
$sql .= ' GROUP BY tk.MaTaiKhoan, vt.TenVaiTro ORDER BY tk.MaTaiKhoan DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$accounts = $stmt->fetchAll();

$pageTitle = 'Quản lý khách hàng - LAPTECH';
$active = 'customers';
require __DIR__ . '/_layout_top.php';
?>
<div class="admin-top">
    <div>
        <h1>Khách hàng và hạng thành viên</h1>
        <p class="meta">Admin được khóa/mở tài khoản và chuyển hạng KHACH_THUONG ↔ KHACH_VIP. Không đổi quyền ADMIN qua trang này.</p>
    </div>
</div>
<form method="get" class="admin-card panel-search">
    <label for="customer-q">Tìm theo tên, SĐT hoặc email</label>
    <div class="search-bar-simple">
        <input id="customer-q" name="q" class="form-control" value="<?= e($q) ?>" placeholder="Nhập từ khóa...">
        <button class="btn btn-primary">Tìm</button>
        <a href="<?= e(url('admin/customers.php')) ?>" class="btn btn-outline">Bỏ lọc</a>
    </div>
</form>
<div class="admin-card table-wrap">
    <table class="data-table">
        <thead>
            <tr>
                <th>Tài khoản</th>
                <th>Liên hệ</th>
                <th>Hạng khách</th>
                <th>Đơn / đánh giá</th>
                <th>Trạng thái</th>
                <th>Thao tác</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($accounts as $account): ?>
                <tr>
                    <td>
                        <b><?= e($account['HoTen']) ?></b>
                        <div class="meta">#<?= (int) $account['MaTaiKhoan'] ?></div>
                    </td>
                    <td>
                        <div><?= e($account['SoDienThoai']) ?></div>
                        <div class="meta"><?= e($account['Email'] ?: 'Chưa có email') ?></div>
                    </td>
                    <td>
                        <span class="status <?= $account['TenVaiTro'] === 'KHACH_VIP' ? 'on' : 'wait' ?>">
                            <?= $account['TenVaiTro'] === 'KHACH_VIP' ? 'Khách VIP' : 'Khách thường' ?>
                        </span>
                    </td>
                    <td><?= (int) $account['SoDon'] ?> đơn / <?= (int) $account['SoDanhGia'] ?> đánh giá</td>
                    <td><span class="status <?= $account['TrangThai'] ? 'on' : 'off' ?>"><?= $account['TrangThai'] ? 'Hoạt động' : 'Đã khóa' ?></span></td>
                    <td>
                        <div class="admin-actions">
                            <?php
                            $actions = [
                                $account['TenVaiTro'] === 'KHACH_VIP' ? 'regular' : 'vip' =>
                                    $account['TenVaiTro'] === 'KHACH_VIP' ? 'Hạ thường' : 'Nâng VIP',
                                $account['TrangThai'] ? 'block' : 'unblock' =>
                                    $account['TrangThai'] ? 'Khóa' : 'Mở khóa',
                            ];
                            ?>
                            <?php foreach ($actions as $action => $label): ?>
                                <form method="post" action="<?= e(url('admin/customer_action.php')) ?>" onsubmit="return confirm('Xác nhận <?= e($label) ?> tài khoản này?')">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id" value="<?= (int) $account['MaTaiKhoan'] ?>">
                                    <input type="hidden" name="action" value="<?= e($action) ?>">
                                    <button class="btn <?= $action === 'block' ? 'btn-danger' : 'btn-outline' ?> btn-sm"><?= e($label) ?></button>
                                </form>
                            <?php endforeach; ?>
                        </div>
                    </td>
                </tr>
            <?php endforeach; ?>
            <?php if (!$accounts): ?>
                <tr><td colspan="6">Không tìm thấy tài khoản khách hàng.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
