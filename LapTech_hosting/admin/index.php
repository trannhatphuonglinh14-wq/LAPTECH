<?php

require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/functions.php';

require_admin();

$pdo = db();
$stats = [
    'categories' => (int) $pdo->query('SELECT COUNT(*) FROM DANH_MUC')->fetchColumn(),
    'products' => (int) $pdo->query('SELECT COUNT(*) FROM SAN_PHAM')->fetchColumn(),
    'variants' => (int) $pdo->query('SELECT COUNT(*) FROM QUY_CACH_SAN_PHAM')->fetchColumn(),
    'orders' => (int) $pdo->query('SELECT COUNT(*) FROM DON_HANG')->fetchColumn(),
    'customers' => (int) $pdo->query(
        "SELECT COUNT(*)
         FROM TAI_KHOAN tk
         JOIN VAI_TRO vt ON vt.MaVaiTro = tk.MaVaiTro
         WHERE vt.TenVaiTro IN ('KHACH_THUONG', 'KHACH_VIP')"
    )->fetchColumn(),
];

$stats['promotions'] = (int) $pdo->query('SELECT COUNT(*) FROM KHUYEN_MAI')->fetchColumn();
$stats['pending_reviews'] = (int) $pdo->query('SELECT COUNT(*) FROM DANH_GIA WHERE TrangThai = 0')->fetchColumn();
$stats['pending_orders'] = (int) $pdo->query('SELECT COUNT(*) FROM DON_HANG WHERE TrangThai = 0')->fetchColumn();

$pageTitle = 'Tổng quan quản trị';
$active = 'dashboard';
require __DIR__ . '/_layout_top.php';
?>
<div class="admin-top">
    <div>
        <h1>Tổng quan</h1>
        <p class="meta">
            ADMIN quản lý sản phẩm/quy cách, khuyến mãi, đơn hàng COD, đánh giá và tài khoản khách.
        </p>
    </div>
    <a class="btn btn-primary" href="<?= e(url('admin/product_form.php')) ?>">
        + Thêm sản phẩm
    </a>
</div>

<div class="stats stats-five">
    <div class="admin-card stat">
        <small>Danh mục</small>
        <b><?= $stats['categories'] ?></b>
    </div>
    <div class="admin-card stat">
        <small>Sản phẩm</small>
        <b><?= $stats['products'] ?></b>
    </div>
    <div class="admin-card stat">
        <small>Quy cách</small>
        <b><?= $stats['variants'] ?></b>
    </div>
    <div class="admin-card stat">
        <small>Đơn hàng</small>
        <b><?= $stats['orders'] ?></b>
    </div>
    <div class="admin-card stat">
        <small>Tài khoản khách</small>
        <b><?= $stats['customers'] ?></b>
    </div>
</div>

<div class="stats stats-extra">
    <div class="admin-card stat"><small>Khuyến mãi</small><b><?= $stats['promotions'] ?></b></div>
    <div class="admin-card stat"><small>Đơn chờ xác nhận</small><b><?= $stats['pending_orders'] ?></b></div>
    <div class="admin-card stat"><small>Đánh giá chờ duyệt</small><b><?= $stats['pending_reviews'] ?></b></div>
</div>

<div class="admin-grid">
    <div class="admin-card">
        <h3>Luồng demo đề xuất</h3>
        <p>1. Trang khách → tìm sản phẩm → chọn quy cách → thêm/sửa/xóa giỏ.</p>
        <p>2. Đăng ký bằng SĐT → nhập OTP demo → đăng nhập → lưu địa chỉ → đặt COD.</p>
        <p>3. ADMIN → thêm/sửa/ẩn danh mục hoặc sản phẩm → kiểm tra thông báo kết quả.</p>
        <p>4. ADMIN → tạo khuyến mãi cho khách VIP hoặc tất cả khách → đặt thử COD.</p>
        <p>5. Khách đặt COD → đơn chờ xác nhận, chưa trừ kho → ADMIN xác nhận thủ công và trừ kho → hoàn thành đơn.</p>
        <p>6. Khách hủy đơn trước khi hoàn thành hoặc gửi yêu cầu hoàn sau khi hoàn thành; chỉ khi Admin xác nhận hoàn hàng mới cộng lại tồn kho.</p>
        <p>7. Khách gửi đánh giá cho đơn đã hoàn thành → Admin duyệt → sản phẩm hiện sao.</p>
        <p>8. ADMIN → nâng/hạ VIP, khóa/mở khách → thử đăng nhập và áp dụng ưu đãi.</p>
    </div>

    <aside class="admin-card">
        <h3>Update Web đã bổ sung</h3>
        <p class="meta">
            Đăng ký và đặt lại mật khẩu qua OTP demo, quản lý địa chỉ,
            giỏ vãng lai riêng giỏ MySQL của tài khoản, ưu đãi theo hạng khách,
            đơn hàng xác nhận thủ công, khách tự hủy/hoàn toàn bộ đơn,
            đánh giá có duyệt và bảo toàn lịch sử đơn.
        </p>
    </aside>
</div>
<?php require __DIR__ . '/_layout_bottom.php'; ?>
