<?php

$pageTitle = 'Giỏ hàng - LAPTECH';
require __DIR__ . '/../includes/header.php';
?>
<section class="container cart-layout">
    <div class="cart-panel">
        <div class="section-head">
            <div>
                <h2><?= current_user() && !is_admin() ? 'Giỏ hàng tài khoản' : 'Giỏ hàng khách vãng lai' ?></h2>
                <p id="cart-lines">0 sản phẩm</p>
            </div>
            <a href="<?= e(url('index.php')) ?>" class="link-red">
                + Tiếp tục mua
            </a>
        </div>

        <div class="cart-sync-note">
            <?php if (current_user() && !is_admin()): ?>
                Giỏ này được lưu riêng trong MySQL theo tài khoản và vẫn còn khi bạn đăng xuất,
                đóng trình duyệt hoặc đăng nhập trên thiết bị khác.
            <?php else: ?>
                Giỏ khách được lưu riêng trên trình duyệt. Khi đăng nhập, bạn được chọn
                có gộp vào giỏ tài khoản hay không. Giá và tồn sẽ được kiểm tra lại.
            <?php endif; ?>
        </div>

        <?php if (current_user() && !is_admin() && (int) ($_GET['skipped'] ?? 0) > 0): ?>
            <div class="alert error">
                Có <?= (int) $_GET['skipped'] ?> dòng giỏ khách không hợp lệ hoặc đã bị xóa,
                nên không thể chuyển vào tài khoản. Vui lòng kiểm tra lại giỏ.
            </div>
        <?php endif; ?>

        <div id="cart-items"></div>
    </div>

    <aside class="summary-panel">
        <h3>Tóm tắt đơn</h3>

        <div class="summary-line">
            <span>Tạm tính</span>
            <b id="cart-total">0₫</b>
        </div>

        <p class="meta">
            Giá và khuyến mãi sẽ được máy chủ kiểm tra lần cuối khi xác nhận COD.
        </p>

        <a
            id="checkout-button"
            href="<?= e(url('pages/checkout.php')) ?>"
            class="btn btn-primary"
            style="width: 100%; margin-top: 10px;"
        >
            Tiến hành đặt COD
        </a>
    </aside>
</section>
<?php require __DIR__ . '/../includes/footer.php'; ?>
